<?php
/**
 * Upgrade from 1.3.2 (plain token) and 1.4.0 (encrypted token) to 2.0.0.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

$names  = array( 'smsm_sms_manager', 'smsm_settings', 'smsm_gateways', 'smsm_notifications', 'smsm_version', 'smsm_delete_data_on_uninstall' );
$backup = smsm_t_backup( $names );

$run = function () {
	$method = new ReflectionMethod( \SMSManager\Installer::class, 'update' );
	$method->setAccessible( true );
	$method->invoke( null );
	smsm_gateways()->reset();
};

foreach ( array( '1.3.2' => 'PLAINTOKEN123', '1.4.0' => smsm_encrypt( 'ENCTOKEN456' ) ) as $from => $token ) {
	echo "Upgrade from {$from}\n";
	foreach ( array( 'smsm_settings', 'smsm_gateways', 'smsm_notifications' ) as $name ) {
		delete_option( $name );
	}
	update_option( 'smsm_version', $from );
	update_option(
		'smsm_sms_manager',
		array(
			'sms_is_enabled'      => 'yes',
			'twilio_sid'          => 'AC123',
			'twilio_token'        => $token,
			'twilio_phone_number' => '+15005550006',
			'text_message'        => 'Order {order_number} done',
		)
	);

	$run();

	$expected_token = '1.3.2' === $from ? 'PLAINTOKEN123' : 'ENCTOKEN456';
	$twilio         = smsm_gateways()->get( 'twilio' );
	$stored         = get_option( 'smsm_gateways' );
	$notifications  = get_option( 'smsm_notifications' );

	smsm_t_equals( SMSM_VERSION, get_option( 'smsm_version' ), 'version stored' );
	smsm_t_equals( 'yes', smsm_get_option( 'enabled' ), 'sending stays on' );
	smsm_t_equals( 'twilio', smsm_get_option( 'gateway' ), 'Twilio is the active gateway' );
	smsm_t_equals( 'AC123', $twilio->get_setting( 'account_sid' ), 'SID carried over' );
	smsm_t_equals( $expected_token, $twilio->get_setting( 'auth_token' ), 'token carried over and readable' );
	smsm_t_assert( smsm_is_encrypted( $stored['twilio']['auth_token'] ), 'token stored encrypted' );
	smsm_t_equals( '+15005550006', $twilio->get_setting( 'from' ), 'from number carried over' );
	smsm_t_equals( 'Order {order_number} done', $notifications['customer']['completed']['template'], 'message becomes the Completed template' );
	smsm_t_equals( 'yes', $notifications['customer']['completed']['enabled'], 'Completed SMS on' );
	smsm_t_assert( ! isset( $notifications['customer']['processing'] ), 'no new statuses turned on for upgrades' );
	smsm_t_assert( is_array( get_option( 'smsm_sms_manager' ) ), '1.x option kept' );

	// Running it again changes nothing.
	update_option( 'smsm_version', $from );
	update_option( 'smsm_notifications', array_merge( $notifications, array( 'admin_phones' => '+15005550007' ) ) );
	$run();
	smsm_t_equals( '+15005550007', get_option( 'smsm_notifications' )['admin_phones'], 'second run keeps edited settings (idempotent)' );
}

echo "Fresh install\n";
foreach ( array( 'smsm_settings', 'smsm_gateways', 'smsm_notifications', 'smsm_sms_manager' ) as $name ) {
	delete_option( $name );
}
update_option( 'smsm_version', '0.0.0' );
$run();
$notifications = get_option( 'smsm_notifications' );
smsm_t_equals( 'no', smsm_get_option( 'enabled' ), 'sending off until set up' );
smsm_t_equals( 'yes', $notifications['customer']['processing']['enabled'], 'Processing SMS on for new installs' );
smsm_t_equals( 'yes', $notifications['customer']['completed']['enabled'], 'Completed SMS on for new installs' );

global $wpdb;
smsm_t_equals( \SMSManager\Logs::table(), $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', \SMSManager\Logs::table() ) ), 'log table exists' );

smsm_t_restore( $backup );
smsm_t_done();
