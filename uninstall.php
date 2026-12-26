<?php
/**
 * Uninstalling SMS Manager.
 *
 * Data is only removed when the site owner has opted in through
 * SMS Manager → Settings → Remove data on uninstall.
 *
 * @since 1.4.0
 * @package SMSManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'smsm_delete_data_on_uninstall' ) ) {
	return;
}

global $wpdb;

// The plugin's own tables.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Opted-in removal of the plugin's table.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'smsm_logs' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Opted-in removal of the plugin's table.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'smsm_otp' ) );

$smsm_options = array(
	'smsm_sms_manager',
	'smsm_settings',
	'smsm_gateways',
	'smsm_notifications',
	'smsm_login',
	'smsm_version',
	'smsm_flash_notices',
	'smsm_installed_at',
	'smsm_sent_count',
	'smsm_setup_done',
	'smsm_delete_data_on_uninstall',
);

foreach ( $smsm_options as $smsm_option ) {
	delete_option( $smsm_option );
}

// SMS settings of the Contact Form 7 forms.
delete_post_meta_by_key( '_smsm_sms' );

delete_transient( 'smsm_setup_redirect' );
delete_transient( 'smsm_otp_alert' );
delete_transient( 'smsm_test_codes' );

foreach ( array( 'smsm_test_phone', 'smsm_dismissed_upsells', 'smsm_review_notice', 'smsm_sale_notice', 'smsm_logs_per_page', 'smsm_phone' ) as $smsm_meta_key ) {
	delete_metadata( 'user', 0, $smsm_meta_key, '', true );
}

wp_clear_scheduled_hook( 'smsm_purge_logs' );
wp_unschedule_hook( 'smsm_send_queued_sms' );
wp_unschedule_hook( 'smsm_send_welcome_sms' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( '', array(), 'sms-manager' );
}
