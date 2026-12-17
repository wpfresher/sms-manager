<?php
/**
 * Sender, queue, log, phone formatting and segment counting.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Logs;
use SMSManager\Sender;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways', 'smsm_sent_count' ) );
$start  = smsm_t_max_log_id();

echo "Phone formatting\n";
smsm_t_equals( '+447700900123', smsm_format_phone_number( '07700 900-123', 'GB' ), 'UK trunk 0 dropped' );
smsm_t_equals( '+390612345678', smsm_format_phone_number( '06 1234 5678', 'IT' ), 'Italy keeps 0' );
smsm_t_equals( '+8801712345678', smsm_format_phone_number( '01712-345678', 'BD' ), 'Bangladesh' );
smsm_t_equals( '+8801712345678', smsm_format_phone_number( '8801712345678', 'BD' ), 'calling code without +' );
smsm_t_equals( '+15005550006', smsm_format_phone_number( '0015005550006', 'GB' ), '00 prefix' );
smsm_t_assert( smsm_is_valid_phone_number( '+447700900123' ), 'valid E.164' );
smsm_t_assert( ! smsm_is_valid_phone_number( '+12' ), 'too short rejected' );
smsm_t_assert( ! smsm_is_valid_phone_number( '7700900123' ), 'no + rejected' );

echo "Segments\n";
smsm_t_equals( array( 'encoding' => 'gsm', 'characters' => 160, 'segments' => 1, 'per_segment' => 160 ), smsm_count_segments( str_repeat( 'a', 160 ) ), '160 GSM = 1' );
smsm_t_equals( 2, smsm_count_segments( str_repeat( 'a', 161 ) )['segments'], '161 GSM = 2' );
smsm_t_equals( 2, smsm_count_segments( str_repeat( '€', 80 ) )['characters'] / 80, 'euro counts as 2' );
smsm_t_equals( 'unicode', smsm_count_segments( 'Hi 😀' )['encoding'], 'emoji is unicode' );
smsm_t_equals( 2, smsm_count_segments( str_repeat( 'অ', 71 ) )['segments'], '71 unicode = 2' );

echo "Disabled\n";
smsm_update_options( array( 'enabled' => 'no', 'test_mode' => 'yes' ) );
$r = smsm_send_sms( '+447700900123', 'x' );
smsm_t_equals( 'smsm_disabled', is_wp_error( $r ) ? $r->get_error_code() : '', 'refused while off' );
smsm_t_assert( ! is_wp_error( smsm_send_sms( '+447700900123', 'forced', array( 'force' => true, 'immediate' => true ) ) ), 'force sends while off' );

echo "Test mode\n";
smsm_update_options( array( 'enabled' => 'yes', 'test_mode' => 'yes', 'send_in_background' => 'yes' ) );
$id  = smsm_send_sms( '07700900123', 'Test mode message', array( 'country' => 'GB', 'immediate' => true ) );
$row = Logs::get( $id );
smsm_t_equals( 'test', $row->status, 'logged as test' );
smsm_t_equals( '+447700900123', $row->recipient, 'formatted recipient stored' );
smsm_t_equals( 'test', $row->gateway, 'test gateway recorded' );

echo "Invalid number\n";
$r = smsm_send_sms( '123', 'x', array( 'immediate' => true ) );
smsm_t_equals( 'smsm_invalid_phone', is_wp_error( $r ) ? $r->get_error_code() : '', 'invalid number refused' );
$rows = Logs::query( array( 'status' => 'failed', 'per_page' => 1 ) );
smsm_t_assert( ! empty( $rows ) && false !== strpos( $rows[0]->error, 'not a valid' ), 'invalid number flagged in the log' );

echo "Dedupe\n";
$a = smsm_send_sms( '+447700900123', 'dupe', array( 'dedupe_key' => 'test:dupe:' . $start, 'immediate' => true ) );
$b = smsm_send_sms( '+447700900123', 'dupe', array( 'dedupe_key' => 'test:dupe:' . $start, 'immediate' => true ) );
smsm_t_assert( is_int( $a ), 'first sent' );
smsm_t_equals( 'smsm_duplicate', is_wp_error( $b ) ? $b->get_error_code() : '', 'second skipped' );

echo "Sensitive\n";
$id  = smsm_send_sms( '+447700900123', 'Your code is 123456', array( 'sensitive' => true ) );
$row = Logs::get( $id );
smsm_t_equals( 'Your code is ••••••', $row->message, 'code masked in the log' );
smsm_t_equals( 'test', $row->status, 'sensitive sent immediately' );
smsm_t_assert( is_wp_error( Sender::resend( $id ) ), 'sensitive cannot be resent' );

echo "Background queue and retries\n";
smsm_update_options( array( 'test_mode' => 'no', 'gateway' => 'twilio' ) );
update_option( 'smsm_gateways', array( 'twilio' => array( 'account_sid' => 'AC1', 'auth_token' => smsm_encrypt( 't' ), 'from' => '+15005550006' ) ) );
smsm_gateways()->reset();
smsm_t_mock_http( function () { return array( 500, '{"code":20500,"message":"Internal Server Error"}' ); } );

$id  = smsm_send_sms( '+447700900123', 'Queued message' );
$row = Logs::get( $id );
smsm_t_equals( 'queued', $row->status, 'queued, not sent in the request' );
smsm_t_equals( 0, count( $GLOBALS['smsm_t_requests'] ), 'no HTTP during the request' );
smsm_t_assert( function_exists( 'as_next_scheduled_action' ) ? false !== as_next_scheduled_action( \SMSManager\Queue::SEND_HOOK, array( 'log_id' => $id ), 'sms-manager' ) : (bool) wp_next_scheduled( \SMSManager\Queue::SEND_HOOK, array( 'log_id' => $id ) ), 'job scheduled' );

\SMSManager\Queue::run( $id );
$row = Logs::get( $id );
smsm_t_equals( 'queued', $row->status, 'attempt 1 failed, still queued' );
smsm_t_equals( 1, $row->attempts, 'attempt counted' );
smsm_t_assert( false !== strpos( (string) $row->error, '20500' ), 'gateway error kept' );
\SMSManager\Queue::run( $id );
\SMSManager\Queue::run( $id );
$row = Logs::get( $id );
smsm_t_equals( 'failed', $row->status, 'failed after 3 attempts' );
smsm_t_equals( 3, $row->attempts, '3 attempts' );

smsm_t_mock_http( function () { return array( 201, '{"sid":"SMok"}' ); } );
$count = absint( get_option( 'smsm_sent_count', 0 ) );
$new   = Sender::resend( $id );
$row   = Logs::get( $new );
smsm_t_equals( 'sent', $row->status, 'resend sent' );
smsm_t_equals( 'SMok', $row->gateway_message_id, 'gateway id stored' );
smsm_t_equals( $count + 1, absint( get_option( 'smsm_sent_count' ) ), 'sent counter increments' );

echo "Failover hook (used by Pro)\n";
add_filter(
	'smsm_gateway_chain',
	function ( $chain ) {
		$plivo = smsm_gateways()->get( 'plivo' );
		$plivo->set_settings( array( 'auth_id' => 'MA', 'auth_token' => 't', 'from' => '+1' ) );
		$chain[] = $plivo;
		return $chain;
	}
);
smsm_t_mock_http( function ( $url ) { return false !== strpos( $url, 'twilio' ) ? array( 500, '{"message":"down"}' ) : array( 202, '{"message_uuid":["pl-1"]}' ); } );
$id  = smsm_send_sms( '+447700900123', 'Failover', array( 'immediate' => true ) );
$row = Logs::get( $id );
smsm_t_equals( 'plivo', $row->gateway, 'second gateway delivered' );
smsm_t_assert( false !== strpos( (string) $row->error, 'down' ), 'first gateway error recorded' );
remove_all_filters( 'smsm_gateway_chain' );

echo "Purge\n";
global $wpdb;
$old = Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'old', 'status' => 'sent', 'created_at' => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ) ) );
Logs::purge( 30 );
smsm_t_assert( null === Logs::get( $old ), 'rows older than retention purged' );

remove_all_filters( 'pre_http_request' );
smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
