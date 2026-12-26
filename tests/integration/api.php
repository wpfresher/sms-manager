<?php
/**
 * REST API, abilities and Site Health.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Logs;
use SMSManager\SiteHealth;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways' ) );
$start  = smsm_t_max_log_id();
$admin  = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
$editor = wp_insert_user( array( 'user_login' => 'smsmt_editor', 'user_pass' => wp_generate_password(), 'user_email' => 'smsmt_editor@example.com', 'role' => 'editor' ) );

smsm_update_options( array( 'enabled' => 'no', 'test_mode' => 'yes', 'send_in_background' => 'yes', 'gateway' => 'twilio' ) );
$rest = function ( $method, $path, $params = array() ) {
	$request = new WP_REST_Request( $method, '/sms-manager/v1/' . $path );
	'GET' === $method ? $request->set_query_params( $params ) : $request->set_body_params( $params );
	return rest_do_request( $request );
};

echo "Permissions\n";
foreach ( array( 0 => 401, $editor => 403 ) as $user => $code ) {
	wp_set_current_user( $user );
	smsm_t_equals( $code, $rest( 'POST', 'send', array( 'to' => '+447700900123', 'message' => 'x' ) )->get_status(), "send refused for user {$user}" );
	smsm_t_equals( $code, $rest( 'GET', 'logs' )->get_status(), "logs refused for user {$user}" );
	smsm_t_equals( $code, $rest( 'GET', 'logs/1' )->get_status(), "log entry refused for user {$user}" );
}
smsm_t_equals( $start, smsm_t_max_log_id(), 'nothing was logged' );

echo "REST\n";
wp_set_current_user( $admin );
$response = $rest( 'POST', 'send', array( 'to' => '+447700900123', 'message' => 'From REST' ) );
smsm_t_equals( 201, $response->get_status(), 'sent' );
smsm_t_equals( 'test', $response->get_data()['status'], 'status in the response' );
$id = $response->get_data()['id'];
smsm_t_equals( 'queued', $rest( 'POST', 'send', array( 'to' => '+447700900123', 'message' => 'Later', 'background' => true ) )->get_data()['status'], 'background' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( \SMSManager\Queue::SEND_HOOK, array( 'log_id' => $id + 1 ), 'sms-manager' );
}
smsm_t_equals( 400, $rest( 'POST', 'send', array( 'to' => '123', 'message' => 'x' ) )->get_status(), 'bad number' );
smsm_t_equals( 400, $rest( 'POST', 'send', array( 'to' => '+447700900123' ) )->get_status(), 'no message' );
smsm_t_equals( 'smsm_unknown_gateway', $rest( 'POST', 'send', array( 'to' => '+447700900123', 'message' => 'x', 'gateway' => 'nope' ) )->get_data()['code'], 'unknown gateway' );
$response = $rest( 'GET', 'logs', array( 'search' => 'From REST', 'status' => 'test', 'per_page' => 1 ) );
smsm_t_equals( $id, $response->get_data()[0]['id'], 'log entry found' );
smsm_t_equals( '1', $response->get_headers()['X-WP-Total'], 'total header' );
smsm_t_equals( 400, $rest( 'GET', 'logs', array( 'status' => 'nope' ) )->get_status(), 'bad status' );
smsm_t_equals( 400, $rest( 'GET', 'logs', array( 'date_from' => 'today' ) )->get_status(), 'bad date' );
smsm_t_equals( 'From REST', $rest( 'GET', 'logs/' . $id )->get_data()['message'], 'one entry' );
smsm_t_equals( 404, $rest( 'GET', 'logs/999999999' )->get_status(), 'missing entry' );

if ( function_exists( 'wp_get_ability' ) ) {
	echo "Abilities\n";
	wp_set_current_user( $editor );
	smsm_t_assert( is_wp_error( wp_get_ability( 'sms-manager/get-logs' )->execute( array() ) ), 'editors are refused' );
	wp_set_current_user( $admin );
	$status = wp_get_ability( 'sms-manager/get-status' )->execute( array() );
	smsm_t_equals( array( false, true, 'twilio' ), array( $status['enabled'], $status['test_mode'], $status['gateway'] ), 'get-status' );
	$logs = wp_get_ability( 'sms-manager/get-logs' )->execute( array( 'search' => 'From REST' ) );
	smsm_t_equals( $id, $logs['items'][0]['id'], 'get-logs' );
	$sent = wp_get_ability( 'sms-manager/send-test-sms' )->execute( array( 'phone' => '+447700900123' ) );
	smsm_t_equals( 'test', $sent['status'], 'send-test-sms' );
	smsm_t_assert( is_wp_error( wp_get_ability( 'sms-manager/send-test-sms' )->execute( array( 'phone' => '1' ) ) ), 'bad number' );
	smsm_t_assert( is_wp_error( wp_get_ability( 'sms-manager/send-test-sms' )->execute( array( 'phone' => '+447700900123', 'message' => 'x' ) ) ), 'no free text' );
	smsm_t_assert( apply_filters( 'sokket_ability_is_sensitive', false, 'sms-manager/get-logs' ), 'log is personal data for Sokket' );
	smsm_t_assert( ! apply_filters( 'sokket_ability_is_sensitive', false, 'sms-manager/get-status' ), 'status is not' );
}

echo "Site Health\n";
$health = new SiteHealth();
smsm_t_assert( isset( $health->add_tests( array() )['direct']['smsm_queue'] ), 'checks registered' );
smsm_t_equals( 'good', $health->test_gateway()['status'], 'sending off' );
smsm_update_options( array( 'enabled' => 'yes' ) );
smsm_t_equals( 'recommended', $health->test_gateway()['status'], 'test mode' );
smsm_update_options( array( 'test_mode' => 'no', 'gateway' => '' ) );
smsm_t_equals( 'critical', $health->test_gateway()['status'], 'no gateway' );
smsm_update_options( array( 'gateway' => 'twilio' ) );
update_option( 'smsm_gateways', array( 'twilio' => array( 'account_sid' => 'AC1', 'auth_token' => 't', 'from' => '+15005550006' ) ) );
smsm_gateways()->reset();
$counts = Logs::count_by_status( 1 );
for ( $i = 0; $i <= $counts['sent'] + $counts['delivered']; $i++ ) {
	Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'x', 'status' => 'failed' ) );
}
smsm_t_assert( 'good' !== $health->test_gateway()['status'], 'many failures' );
for ( $i = 0; $i < $counts['failed'] + 10; $i++ ) {
	Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'x', 'status' => 'delivered' ) );
}
smsm_t_equals( 'good', $health->test_gateway()['status'], 'working gateway' );
$waiting = Logs::count_waiting( HOUR_IN_SECONDS );
$row     = Logs::insert( array( 'recipient' => '+447700900123', 'message' => 'x', 'status' => 'queued', 'updated_at' => gmdate( 'Y-m-d H:i:s', time() - 2 * HOUR_IN_SECONDS ) ) );
smsm_t_equals( $waiting + 1, Logs::count_waiting( HOUR_IN_SECONDS ), 'late SMS counted' );
smsm_t_equals( 'recommended', $health->test_queue()['status'], 'late SMS' );
smsm_t_equals( 'smsm_https', $health->test_https()['test'], 'HTTPS check runs' );

require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $editor );
smsm_t_delete_logs_since( $start );
smsm_t_restore( $backup );
smsm_t_done();
