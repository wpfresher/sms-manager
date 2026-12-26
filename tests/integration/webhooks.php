<?php
/**
 * Delivery reports: the address in each request, the signature, and what each gateway's report does to the log.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Logs;
use SMSManager\Webhooks;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways', 'smsm_notifications' ) );
$start  = smsm_t_max_log_id();
wp_set_current_user( 0 );

$call = function ( $url, $params, $json = false, $method = 'POST' ) {
	$path    = str_replace( untrailingslashit( rest_url() ), '', $url );
	$request = new WP_REST_Request( $method, $path );
	if ( $json ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $params ) );
	} elseif ( 'GET' === $method ) {
		$request->set_query_params( $params );
	} else {
		$request->set_body_params( $params );
	}
	return rest_do_request( $request )->get_status();
};

$cases = array(
	'twilio'     => array(
		'settings'  => array( 'account_sid' => 'AC1', 'auth_token' => 't', 'from' => '+15005550006' ),
		'ok'        => array( 201, '{"sid":"ID1"}' ),
		'url'       => function ( $b ) { return $b['StatusCallback']; },
		'pending'   => array( 'MessageSid' => 'ID1', 'MessageStatus' => 'sent' ),
		'delivered' => array( 'MessageSid' => 'ID1', 'MessageStatus' => 'delivered' ),
		'failed'    => array( 'MessageSid' => 'ID1', 'MessageStatus' => 'undelivered', 'ErrorCode' => '30003' ),
		'error'     => '30003',
	),
	'vonage'     => array(
		'settings'  => array( 'api_key' => 'k', 'api_secret' => 's', 'from' => 'Shop' ),
		'ok'        => array( 200, '{"messages":[{"status":"0","message-id":"ID1"}]}' ),
		'url'       => function ( $b ) { return $b['callback']; },
		'json'      => true,
		'pending'   => array( 'messageId' => 'ID1', 'status' => 'accepted', 'err-code' => '0' ),
		'delivered' => array( 'messageId' => 'ID1', 'status' => 'delivered', 'err-code' => '0' ),
		'failed'    => array( 'messageId' => 'ID1', 'status' => 'rejected', 'err-code' => '6' ),
		'error'     => 'code 6',
	),
	'plivo'      => array(
		'settings'  => array( 'auth_id' => 'MA1', 'auth_token' => 't', 'from' => '+15005550006' ),
		'ok'        => array( 202, '{"message_uuid":["ID1"]}' ),
		'url'       => function ( $b ) { return json_decode( $b, true )['url']; },
		'pending'   => array( 'MessageUUID' => 'ID1', 'Status' => 'queued' ),
		'delivered' => array( 'MessageUUID' => 'ID1', 'Status' => 'delivered', 'ErrorCode' => '000' ),
		'failed'    => array( 'MessageUUID' => 'ID1', 'Status' => 'undelivered', 'ErrorCode' => '30' ),
		'error'     => 'code 30',
	),
	'telnyx'     => array(
		'settings'  => array( 'api_key' => 'k', 'from' => '+15005550006' ),
		'ok'        => array( 200, '{"data":{"id":"ID1"}}' ),
		'url'       => function ( $b ) { return json_decode( $b, true )['webhook_url']; },
		'json'      => true,
		'pending'   => array( 'data' => array( 'event_type' => 'message.sent', 'payload' => array( 'id' => 'ID1', 'to' => array( array( 'status' => 'sent' ) ) ) ) ),
		'delivered' => array( 'data' => array( 'event_type' => 'message.finalized', 'payload' => array( 'id' => 'ID1', 'to' => array( array( 'status' => 'delivered' ) ) ) ) ),
		'failed'    => array( 'data' => array( 'event_type' => 'message.finalized', 'payload' => array( 'id' => 'ID1', 'to' => array( array( 'status' => 'delivery_failed' ) ), 'errors' => array( array( 'code' => '40008', 'title' => 'Undeliverable' ) ) ) ) ),
		'error'     => 'Undeliverable (code 40008)',
	),
	'textlocal'  => array(
		'settings'  => array( 'region' => 'in', 'api_key' => 'k', 'sender' => 'TXTLCL' ),
		'ok'        => array( 200, '{"status":"success","messages":[{"id":"ID1"}]}' ),
		'url'       => function ( $b ) { return $b['receipt_url']; },
		'pending'   => array( 'number' => '447700900123', 'status' => '?' ),
		'delivered' => array( 'number' => '447700900123', 'status' => 'D' ),
		'failed'    => array( 'number' => '447700900123', 'status' => 'I' ),
		'error'     => 'Invalid number',
	),
	'clickatell' => array(
		'settings'  => array( 'api_key' => 'k' ),
		'ok'        => array( 202, '{"messages":[{"apiMessageId":"ID1","accepted":true}]}' ),
		'url'       => function () { return Webhooks::get_url( 'clickatell' ); },
		'json'      => true,
		'pending'   => array( 'event' => array( 'messageStatusUpdate' => array( array( 'messageId' => 'ID1', 'status' => 'SENT_TO_SUPPLIER', 'statusCode' => 4 ) ) ) ),
		'delivered' => array( 'event' => array( 'messageStatusUpdate' => array( array( 'messageId' => 'ID1', 'status' => 'DEVICE_ACK', 'statusCode' => 5 ) ) ) ),
		'failed'    => array( 'event' => array( 'messageStatusUpdate' => array( array( 'messageId' => 'ID1', 'status' => 'DELIVERY_FAILURE', 'statusCode' => 23 ) ) ) ),
		'error'     => 'code 23',
	),
);

$send = function ( $id, $case, $args = array() ) {
	update_option( 'smsm_gateways', array( $id => array_map( 'smsm_encrypt', array_intersect_key( $case['settings'], array_flip( array( 'auth_token', 'api_key', 'api_secret' ) ) ) ) + $case['settings'] ) );
	smsm_update_options( array( 'enabled' => 'yes', 'test_mode' => 'no', 'gateway' => $id ) );
	smsm_gateways()->reset();
	smsm_t_mock_http( function () use ( $case ) { return $case['ok']; } );
	return smsm_send_sms( '+447700900123', 'Hello', $args + array( 'immediate' => true ) );
};

echo "No address on a local site\n";
$log = $send( 'twilio', $cases['twilio'] );
smsm_t_assert( ! Webhooks::is_available(), 'local host has no reports' );
smsm_t_assert( ! isset( smsm_t_last_request()['args']['body']['StatusCallback'] ), 'no StatusCallback' );

add_filter( 'smsm_delivery_reports_enabled', '__return_true' );

foreach ( $cases as $id => $case ) {
	echo ucfirst( $id ) . "\n";
	$json = ! empty( $case['json'] );
	// Remove earlier rows: Clickatell finds a message by its ID.
	smsm_t_delete_logs_since( $start );

	$log = $send( $id, $case );
	$url = $case['url']( smsm_t_last_request()['args']['body'] );
	smsm_t_equals( 'sent', Logs::get( $log )->status, 'sent first' );
	smsm_t_equals( 200, $call( $url, $case['pending'], $json ), 'pending report accepted' );
	smsm_t_equals( 'sent', Logs::get( $log )->status, 'pending changes nothing' );
	$call( $url, $case['delivered'], $json );
	smsm_t_equals( 'delivered', Logs::get( $log )->status, 'delivered' );
	smsm_t_equals( null, Logs::get( $log )->error, 'no error' );

	smsm_t_delete_logs_since( $start );
	$log = $send( $id, $case );
	$url = $case['url']( smsm_t_last_request()['args']['body'] );
	$call( $url, $case['failed'], $json );
	$row = Logs::get( $log );
	smsm_t_equals( 'failed', $row->status, 'failed' );
	smsm_t_assert( false !== strpos( (string) $row->error, $case['error'] ), 'reason: ' . $row->error );
	$call( $url, $case['delivered'], $json );
	smsm_t_equals( 'failed', Logs::get( $log )->status, 'a reported failure is final' );
	smsm_t_equals( 'failed', Logs::get( $log )->status, 'still failed' );
}

echo "Signature\n";
$log  = $send( 'twilio', $cases['twilio'] );
$url  = Webhooks::get_url( 'twilio', $log );
$ok   = $cases['twilio']['delivered'];
smsm_t_equals( 401, $call( substr( $url, 0, -24 ) . str_repeat( 'a', 24 ), $ok ), 'wrong signature refused' );
smsm_t_equals( 401, $call( str_replace( '/' . $log . '/', '/' . ( $log - 1 ) . '/', $url ), $ok ), 'signature of another message refused' );
smsm_t_equals( 401, $call( str_replace( '/twilio/', '/vonage/', $url ), $ok ), 'signature of another gateway refused' );
smsm_t_equals( 'sent', Logs::get( $log )->status, 'log unchanged' );
smsm_t_equals( 200, $call( $url, $ok, false, 'GET' ), 'GET works too' );
smsm_t_equals( 'delivered', Logs::get( $log )->status, 'GET updates the log' );
smsm_t_assert( strlen( Webhooks::get_url( 'vonage', 1234567 ) ) <= 100, 'address fits in 100 characters' );

echo "Order of events\n";
smsm_t_mock_http( function () { return array( 500, '{}' ); } );
$log = Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'x', 'status' => 'queued' ) );
$call( Webhooks::get_url( 'twilio', $log ), $cases['twilio']['failed'] );
smsm_t_equals( 'queued', Logs::get( $log )->status, 'a failure while queued is left to the retries' );
$call( Webhooks::get_url( 'twilio', $log ), $ok );
smsm_t_equals( 'delivered', Logs::get( $log )->status, 'delivered although the gateway did not answer' );
Logs::finish_queued( $log, 'sent' );
smsm_t_equals( 'delivered', Logs::get( $log )->status, 'sending does not undo an early report' );
$log = Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'x', 'status' => 'sent', 'gateway' => 'vonage' ) );
$call( Webhooks::get_url( 'twilio', $log ), $ok );
smsm_t_equals( 'sent', Logs::get( $log )->status, 'report of a gateway that did not send it is ignored' );
smsm_t_equals( 200, $call( Webhooks::get_url( 'twilio', 999999999 ), $ok ), 'deleted log entry is fine' );
smsm_t_equals( 200, $call( Webhooks::get_url( 'twilio', $log ), array( 'MessageStatus' => array( 'x' ) ) ), 'odd parameters are fine' );
smsm_t_equals( 200, $call( Webhooks::get_url( 'telnyx', $log ), array( 'data' => 'x' ), true ), 'odd JSON is fine' );
smsm_t_equals( 200, $call( Webhooks::get_url( 'clickatell' ), array( 'event' => array( 'messageStatusUpdate' => array( 'x' ) ) ), true ), 'odd list is fine' );

if ( smsm_is_woocommerce_active() ) {
	echo "Order note\n";
	$order = wc_create_order();
	$order->save();
	$log = $send( 'twilio', $cases['twilio'], array( 'object_type' => 'order', 'object_id' => $order->get_id() ) );
	$call( Webhooks::get_url( 'twilio', $log ), $cases['twilio']['failed'] );
	$notes = implode( "\n", wp_list_pluck( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ), 'content' ) );
	smsm_t_assert( false !== strpos( $notes, 'failed: Twilio' ), 'order note when not delivered' );
	$order->delete( true );
}

remove_filter( 'smsm_delivery_reports_enabled', '__return_true' );
smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
