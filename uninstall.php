<?php
/**
 * Uninstalling SMS Manager.
 *
 * Data is only removed when the site owner has opted in through
 * Settings → SMS Manager → Remove Data on Uninstall.
 *
 * @since 1.4.0
 * @package SMSManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'smsm_delete_data_on_uninstall' ) ) {
	return;
}

delete_option( 'smsm_sms_manager' );
delete_option( 'smsm_version' );
delete_option( 'smsm_flash_notices' );
delete_option( 'smsm_delete_data_on_uninstall' );
