<?php
/**
 * WordPress and stock alerts, and the Contact Form 7 SMS when that plugin is active.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Logs;
use SMSManager\Notifications\Stock;
use SMSManager\Notifications\WordPress;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways', 'smsm_notifications' ) );
$start  = smsm_t_max_log_id();
$users  = array();

smsm_update_options( array( 'enabled' => 'yes', 'test_mode' => 'yes', 'send_in_background' => 'no' ) );
$save = function ( $alerts, $phones = '+15005550006' ) {
	update_option( 'smsm_notifications', array( 'admin_phones' => $phones, 'alerts' => $alerts ) );
};
$rows = function ( $context ) use ( $start ) {
	return array_values( array_filter( Logs::query( array( 'per_page' => 200 ) ), function ( $r ) use ( $context, $start ) { return $r->id > $start && $context === $r->context; } ) );
};
$new_user = function ( $name, $meta = array() ) use ( &$users ) {
	$id = wp_insert_user( array( 'user_login' => 'smsmt_' . $name, 'user_pass' => wp_generate_password(), 'user_email' => "smsmt_{$name}@example.com", 'first_name' => ucfirst( $name ), 'display_name' => ucfirst( $name ) . ' T', 'role' => 'subscriber' ) );
	foreach ( $meta as $k => $v ) {
		update_user_meta( $id, $k, $v );
	}
	return $users[] = $id;
};

echo "New user\n";
$save( array() );
$new_user( 'off' );
smsm_t_equals( 0, count( $rows( 'new_user' ) ), 'off by default' );

$save( array( 'new_user' => array( 'enabled' => 'yes' ) ) );
$id  = $new_user( 'ann' );
$got = $rows( 'new_user' );
smsm_t_equals( 1, count( $got ), 'admins get an SMS' );
smsm_t_equals( '+15005550006', $got[0]->recipient, 'falls back to the admin numbers' );
smsm_t_assert( false !== strpos( $got[0]->message, 'Ann T (smsmt_ann@example.com)' ), 'default template: ' . $got[0]->message );
smsm_t_equals( $id, $got[0]->object_id, 'linked to the user' );

$save( array( 'new_user' => array( 'enabled' => 'yes', 'template' => '{username} is a {user_role}', 'recipients' => "+15005550007\n+15005550008" ) ) );
$new_user( 'bob' );
$got = $rows( 'new_user' );
smsm_t_equals( 3, count( $got ), 'own recipients' );
smsm_t_equals( 'smsmt_bob is a Subscriber', $got[0]->message, 'own template and tags' );
add_filter( 'smsm_new_user_alerts', '__return_false' );
$new_user( 'cat' );
remove_filter( 'smsm_new_user_alerts', '__return_false' );
smsm_t_equals( 3, count( $rows( 'new_user' ) ), 'filter stops it' );
smsm_t_equals( 'Tags inside values stay: {site_name}', strtr( WordPress::render( 'new_user', array( '{username}' => 'Tags inside values stay: {site_name}', '{user_role}' => '' ), null ), array( ' is a' => '' ) ), 'values are not replaced again' );

echo "Welcome\n";
$save( array( 'welcome' => array( 'enabled' => 'yes' ) ) );
$id      = $new_user( 'dan', array( 'billing_phone' => '07700 900123', 'billing_country' => 'GB' ) );
$pending = function_exists( 'as_has_scheduled_action' ) ? as_has_scheduled_action( WordPress::WELCOME_HOOK, array( 'user_id' => $id ), 'sms-manager' ) : (bool) wp_next_scheduled( WordPress::WELCOME_HOOK, array( 'user_id' => $id ) );
smsm_t_assert( $pending, 'welcome SMS scheduled' );
smsm_t_equals( 0, count( $rows( 'welcome' ) ), 'not sent at once' );
do_action( WordPress::WELCOME_HOOK, $id );
$got = $rows( 'welcome' );
smsm_t_equals( '+447700900123', $got[0]->recipient, 'billing phone with its country' );
smsm_t_assert( 0 === strpos( $got[0]->message, 'Hi Dan, welcome to ' ), $got[0]->message );
do_action( WordPress::WELCOME_HOOK, $id );
smsm_t_equals( 1, count( $rows( 'welcome' ) ), 'never twice' );
$id = $new_user( 'eve' );
smsm_t_equals( null, WordPress::send_welcome( $id ), 'no phone, no SMS' );
smsm_t_equals( null, WordPress::send_welcome( 999999999 ), 'deleted user' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( WordPress::WELCOME_HOOK, array(), 'sms-manager' );
}
wp_unschedule_hook( WordPress::WELCOME_HOOK );

if ( smsm_is_woocommerce_active() ) {
	echo "Stock\n";
	$product = new WC_Product_Simple();
	$product->set_name( 'Mug & plate' );
	$product->set_sku( 'SMSMT-1' );
	$product->set_regular_price( 5 );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( 4 );
	$product->set_low_stock_amount( 3 );
	$product->save();
	$pid  = $product->get_id();
	$sell = function ( $qty ) use ( $pid ) {
		$order = wc_create_order();
		$order->add_product( wc_get_product( $pid ), $qty );
		$order->save();
		wc_reduce_stock_levels( $order->get_id() );
		$order->delete( true );
	};
	$save( array( 'low_stock' => array( 'enabled' => 'yes', 'template' => '{product_name} ({product_sku}): {stock_quantity}' ), 'out_of_stock' => array( 'enabled' => 'yes' ) ) );
	$sell( 1 );
	smsm_t_equals( 'Mug & plate (SMSMT-1): 3', $rows( 'low_stock' )[0]->message, 'low stock SMS' );
	$sell( 1 );
	smsm_t_equals( 1, count( $rows( 'low_stock' ) ), 'once a day per product' );
	$sell( 2 );
	smsm_t_equals( 'Out of stock: Mug & plate.', $rows( 'out_of_stock' )[0]->message, 'out of stock SMS' );
	delete_transient( 'smsm_stock_low_stock_' . $pid );
	delete_transient( 'smsm_stock_out_of_stock_' . $pid );
	$save( array() );
	do_action( 'woocommerce_low_stock', wc_get_product( $pid ) );
	smsm_t_equals( 1, count( $rows( 'low_stock' ) ), 'off: nothing sent' );
	$product->delete( true );
}

if ( defined( 'WPCF7_VERSION' ) ) {
	echo "Contact Form 7\n";
	$cf7  = \SMSManager\Integrations\ContactForm7::class;
	$form = WPCF7_ContactForm::get_template();
	$form->set_title( 'SMSM test' );
	$props = $form->get_properties();
	$props['form'] = "[text* your-name]\n[tel your-phone]\n[textarea your-message]\n[submit]";
	$props['mail']['active'] = true;
	$props['additional_settings'] = 'skip_mail: on';
	$props['smsm_sms'] = array( 'admin' => 'yes', 'recipients' => '', 'admin_message' => '[your-name]: [your-message]', 'visitor' => 'yes', 'phone_field' => 'your-phone', 'visitor_message' => 'Thanks [your-name]' );
	$form->set_properties( $props );
	$fid = $form->save();
	$save( array() );

	smsm_t_equals( array( 'your-phone', 'your-name' ), $cf7::get_phone_fields( $form ), 'phone fields, tel first' );
	$submit = function ( $values ) use ( $fid ) {
		$_POST = array( '_wpcf7' => $fid, '_wpcf7_unit_tag' => 'wpcf7-f' . $fid . '-o1' ) + $values;
		$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
		$_SERVER['HTTP_USER_AGENT'] = 'Test';
		$form = WPCF7_ContactForm::get_instance( $fid );
		smsm_t_equals( 'Thanks [your-name]', $form->prop( 'smsm_sms' )['visitor_message'], 'settings are stored with the form' );
		// One submission per request in Contact Form 7, so reset its singleton.
		$ref = new ReflectionProperty( 'WPCF7_Submission', 'instance' );
		$ref->setAccessible( true );
		$ref->setValue( null, null );
		$result = $form->submit();
		$_POST  = array();
		return $result['status'];
	};

	smsm_t_equals( 'validation_failed', $submit( array( 'your-name' => '', 'your-phone' => '+447700900123', 'your-message' => 'x' ) ), 'invalid form' );
	smsm_t_equals( 0, count( $rows( 'cf7_admin' ) ), 'invalid form sends nothing' );
	smsm_t_equals( 'mail_sent', $submit( array( 'your-name' => 'Zoe www.bad.example/x', 'your-phone' => '+447700900123', 'your-message' => 'Call me' ) ), 'valid form' );
	smsm_t_equals( 'Zoe www.bad.example/x: Call me', $rows( 'cf7_admin' )[0]->message, 'SMS to the admin' );
	smsm_t_equals( 'Thanks Zoe', $rows( 'cf7_visitor' )[0]->message, 'links are removed for the visitor' );
	$submit( array( 'your-name' => 'Zoe', 'your-phone' => '+447700900123', 'your-message' => str_repeat( 'long ', 200 ) ) );
	smsm_t_equals( 1, count( $rows( 'cf7_visitor' ) ), 'same number once in 10 minutes' );
	smsm_t_assert( mb_strlen( $rows( 'cf7_admin' )[0]->message ) <= 459, 'long messages are cut' );
	add_filter( 'smsm_cf7_hourly_limit', function () { return 1; } );
	$submit( array( 'your-name' => 'Zoe', 'your-phone' => '+447700900124', 'your-message' => 'x' ) );
	smsm_t_equals( 1, count( $rows( 'cf7_visitor' ) ), 'hourly limit' );
	remove_all_filters( 'smsm_cf7_hourly_limit' );
	delete_transient( 'smsm_cf7_' . $fid . '_' . gmdate( 'YmdH' ) );
	smsm_t_equals( $form->prop( 'smsm_sms' )['phone_field'], WPCF7_ContactForm::get_instance( $fid )->copy()->prop( 'smsm_sms' )['phone_field'], 'copied with the form' );
	wp_delete_post( $fid, true );
} else {
	echo "Contact Form 7 is not active, skipped.\n";
}

require_once ABSPATH . 'wp-admin/includes/user.php';
array_map( 'wp_delete_user', $users );
smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
