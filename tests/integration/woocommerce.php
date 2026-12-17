<?php
/**
 * WooCommerce order SMS: status templates, admin SMS, customer notes, order notes, dedupe.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Logs;

if ( ! smsm_is_woocommerce_active() ) {
	echo "WooCommerce is not active, skipped.\n";
	return;
}

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways', 'smsm_notifications' ) );
$start  = smsm_t_max_log_id();

smsm_update_options( array( 'enabled' => 'yes', 'test_mode' => 'yes', 'send_in_background' => 'no' ) );
update_option(
	'smsm_notifications',
	array(
		'customer'      => array(
			'processing' => array( 'enabled' => 'yes', 'template' => 'Hi {billing_first_name}, #{order_number} {order_status} {order_total} via {payment_method}' ),
			'completed'  => array( 'enabled' => 'yes', 'template' => 'Done #{order_number}' ),
			'on-hold'    => array( 'enabled' => 'no', 'template' => 'On hold' ),
		),
		'admin'         => array(
			'processing' => array( 'enabled' => 'yes', 'template' => 'New order #{order_number}' ),
		),
		'admin_phones'  => "+15005550006\n+15005550007",
		'customer_note' => array( 'enabled' => 'yes', 'template' => 'Note: {customer_note}' ),
	)
);

$order = wc_create_order();
$order->set_billing_first_name( 'Alex' );
$order->set_billing_phone( '07700 900123' );
$order->set_billing_country( 'GB' );
$order->set_payment_method_title( 'Cash on delivery' );
$order->set_total( 12.5 );
$order->save();
$order_id = $order->get_id();

$rows = function () use ( $order_id ) {
	return Logs::query( array( 'object_type' => 'order', 'object_id' => $order_id, 'per_page' => 50 ) );
};

echo "Processing\n";
$order->update_status( 'processing' );
$all       = $rows();
$customer  = array_values( array_filter( $all, function ( $r ) { return 'order_processing' === $r->context; } ) );
$admin     = array_values( array_filter( $all, function ( $r ) { return 'admin_processing' === $r->context; } ) );
smsm_t_equals( 1, count( $customer ), 'one customer SMS' );
smsm_t_equals( '+447700900123', $customer[0]->recipient, 'billing phone formatted with billing country' );
smsm_t_assert( 0 === strpos( $customer[0]->message, 'Hi Alex, #' . $order->get_order_number() . ' Processing ' ), 'merge tags replaced: ' . $customer[0]->message );
smsm_t_assert( false !== strpos( $customer[0]->message, 'via Cash on delivery' ), 'payment method tag' );
smsm_t_assert( false === strpos( $customer[0]->message, "\xC2\xA0" ), 'no non-breaking space' );
smsm_t_equals( 2, count( $admin ), 'admin SMS to both numbers' );

echo "Disabled status\n";
$before = count( $rows() );
$order->update_status( 'on-hold' );
smsm_t_equals( $before, count( $rows() ), 'on-hold off: nothing sent' );

echo "Dedupe\n";
$order->update_status( 'completed' );
$order->update_status( 'processing' );
$order->update_status( 'completed' );
$completed = array_filter( $rows(), function ( $r ) { return 'order_completed' === $r->context; } );
smsm_t_equals( 1, count( $completed ), 'completed twice within 10 minutes sends once' );

echo "Customer note\n";
$order->add_order_note( 'Your parcel left the warehouse.', 1 );
$note = array_values( array_filter( $rows(), function ( $r ) { return 'order_note' === $r->context; } ) );
smsm_t_equals( 'Note: Your parcel left the warehouse.', isset( $note[0] ) ? $note[0]->message : '', 'note SMS with the note text' );

echo "Order notes\n";
$notes = wc_get_order_notes( array( 'order_id' => $order_id ) );
$texts = implode( "\n", wp_list_pluck( $notes, 'content' ) );
smsm_t_assert( false !== strpos( $texts, 'SMS sent to +447700900123 via Test mode.' ), 'sent note added' );

echo "Order action\n";
\SMSManager\Notifications\WooCommerce::handle_order_action( wc_get_order( $order_id ) );
$manual = array_filter( $rows(), function ( $r ) { return 'order_completed' === $r->context; } );
smsm_t_equals( 2, count( $manual ), 'order action sends even inside the dedupe window' );
delete_option( 'smsm_flash_notices' );

echo "Missing phone\n";
$no_phone = wc_create_order();
$no_phone->save();
$result = \SMSManager\Notifications\WooCommerce::send_order_sms( $no_phone, 'processing', 'customer' );
smsm_t_equals( 'smsm_missing_phone', is_wp_error( $result ) ? $result->get_error_code() : '', 'missing phone reported' );

echo "Deprecated 1.x class\n";
smsm_t_equals( '+447700900123', @\SMSManager\Handlers\Notifications::format_phone_number( '07700900123', 'GB' ), '1.x format_phone_number still works' );

$order->delete( true );
$no_phone->delete( true );
smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
