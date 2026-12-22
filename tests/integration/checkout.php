<?php
/**
 * Checkout: SMS consent and phone validation.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Checkout;
use SMSManager\Notifications\WooCommerce;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_notifications' ) );
$start  = smsm_t_max_log_id();

smsm_update_options( array( 'enabled' => 'yes', 'test_mode' => 'yes', 'send_in_background' => 'no', 'checkout_optin' => 'yes' ) );
update_option( 'smsm_notifications', array(
	'customer'      => array( 'processing' => array( 'enabled' => 'yes', 'template' => 'Hi #{order_number}' ) ),
	'admin'         => array( 'processing' => array( 'enabled' => 'yes', 'template' => 'New #{order_number}' ) ),
	'admin_phones'  => '+15005550007',
	'customer_note' => array( 'enabled' => 'yes', 'template' => '{customer_note}' ),
) );

$checkout = ( new ReflectionClass( Checkout::class ) )->newInstanceWithoutConstructor();
$make     = function () {
	$order = wc_create_order();
	$order->set_billing_phone( '+15005550006' );
	$order->set_billing_country( 'US' );
	return $order;
};

echo "Consent\n";
$order = $make();
unset( $_POST['smsm_sms_optin'] );
$checkout->save_classic( $order );
$order->save();
smsm_t_equals( 'no', $order->get_meta( Checkout::META_KEY ), 'an empty box is stored as no' );
smsm_t_equals( null, WooCommerce::send_order_sms( $order, 'processing', 'customer' ), 'no automatic SMS without consent' );
smsm_t_assert( null !== WooCommerce::send_order_sms( $order, 'processing', 'admin' ), 'the store still gets its SMS' );
smsm_t_assert( is_int( WooCommerce::send_order_sms( $order, 'processing', 'customer', true ) ), 'an SMS sent by hand works' );
$before = smsm_t_max_log_id();
$order->add_order_note( 'Private news', 1 );
smsm_t_equals( $before, smsm_t_max_log_id(), 'no SMS for customer notes without consent' );
$order->delete( true );

$order = $make();
$_POST['smsm_sms_optin'] = '1';
$checkout->save_classic( $order );
$order->save();
smsm_t_assert( is_int( WooCommerce::send_order_sms( $order, 'processing', 'customer' ) ), 'SMS with consent' );
$order->delete( true );
unset( $_POST['smsm_sms_optin'] );

$order = $make();
$order->save();
smsm_t_assert( is_int( WooCommerce::send_order_sms( $order, 'processing', 'customer' ) ), 'orders without an answer are not affected' );
$order->update_meta_data( '_wc_other/' . Checkout::FIELD_ID, '1' );
$checkout->save_block( $order );
smsm_t_equals( 'yes', $order->get_meta( Checkout::META_KEY ), 'the block checkout answer is stored' );
$order->update_meta_data( Checkout::META_KEY, 'no' );
smsm_update_options( array( 'checkout_optin' => 'no' ) );
smsm_t_assert( ! Checkout::has_declined( $order ), 'the answer is ignored while the checkbox is off' );

echo "\nPhone check\n";
$errors = new WP_Error();
$checkout->validate_classic( array( 'billing_phone' => '12345', 'billing_country' => 'US' ), $errors );
smsm_t_equals( array( 'smsm_invalid_phone' ), $errors->get_error_codes(), 'the classic checkout stops a wrong number' );
$errors = new WP_Error();
$checkout->validate_classic( array( 'billing_phone' => '500 555 0006', 'billing_country' => 'US' ), $errors );
$checkout->validate_classic( array( 'billing_phone' => '01711-111111', 'billing_country' => 'BD' ), $errors );
$checkout->validate_classic( array( 'billing_phone' => '', 'billing_country' => 'US' ), $errors );
smsm_t_equals( array(), $errors->get_error_codes(), 'good and empty numbers pass' );

$order->set_billing_phone( '12345' );
$throws = function ( $method ) use ( $checkout, $order ) {
	try {
		$checkout->validate_block( $order, new WP_REST_Request( $method ) );
	} catch ( Exception $e ) {
		return true;
	}
	return false;
};
smsm_t_assert( $throws( 'POST' ), 'the block checkout stops a wrong number' );
smsm_t_assert( ! $throws( 'PUT' ), 'but not while typing' );
$order->delete( true );

smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
