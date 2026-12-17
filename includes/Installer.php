<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Installer class.
 *
 * Sets up default options on activation and runs the upgrade routines between versions.
 *
 * @since 1.4.0
 * @package SMSManager
 */
class Installer {

	/**
	 * Run the installer on plugin activation.
	 *
	 * Existing settings are kept. Only missing keys are filled with their defaults.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function install() {
		$settings = get_option( 'smsm_sms_manager', array() );
		$settings = wp_parse_args( is_array( $settings ) ? $settings : array(), smsm_get_default_settings() );

		update_option( 'smsm_sms_manager', $settings );
		add_option( 'smsm_delete_data_on_uninstall', 'no' );

		self::update();
	}

	/**
	 * Run the upgrade routines when the stored version is older than the plugin version.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function maybe_update() {
		if ( version_compare( get_option( 'smsm_version', '0.0.0' ), SMSM_VERSION, '<' ) ) {
			self::update();
		}
	}

	/**
	 * Run the upgrade routines and store the current version.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	protected static function update() {
		$version = get_option( 'smsm_version', '0.0.0' );

		if ( version_compare( $version, '1.4.0', '<' ) ) {
			self::update_1_4_0();
		}

		update_option( 'smsm_version', SMSM_VERSION );
	}

	/**
	 * 1.4.0: encrypt the stored Twilio token and remove the old global flash notices option.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	protected static function update_1_4_0() {
		$settings = get_option( 'smsm_sms_manager', array() );

		if ( is_array( $settings ) && ! empty( $settings['twilio_token'] ) && ! smsm_is_encrypted( $settings['twilio_token'] ) ) {
			$settings['twilio_token'] = smsm_encrypt( $settings['twilio_token'] );
			update_option( 'smsm_sms_manager', $settings );
		}

		add_option( 'smsm_delete_data_on_uninstall', 'no' );
	}
}
