<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Installer class.
 *
 * Sets up default options and the log table on activation, and runs the upgrade routines between
 * versions. Every routine is safe to run more than once.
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
		$is_new = false === get_option( 'smsm_version', false ) && false === get_option( 'smsm_sms_manager', false );

		add_option( 'smsm_delete_data_on_uninstall', 'no' );
		add_option( 'smsm_installed_at', time(), '', false );

		self::create_tables();
		self::update();

		if ( $is_new ) {
			// Open the setup wizard once after a first-time install, never after an update.
			set_transient( 'smsm_setup_redirect', 'yes', MINUTE_IN_SECONDS * 5 );
		}
	}

	/**
	 * Run the upgrade routines when the stored version is older than the plugin version.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function maybe_update() {
		if ( version_compare( get_option( 'smsm_version', '0.0.0' ), SMSM_VERSION, '<' ) ) {
			self::create_tables();
			self::update();
		}
	}

	/**
	 * Create or update the custom tables.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function create_tables() {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( Logs::get_schema() );
		dbDelta( Login\Otp::get_schema() );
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

		if ( version_compare( $version, '2.0.0', '<' ) ) {
			self::update_2_0_0();
		}

		update_option( 'smsm_version', SMSM_VERSION );
	}

	/**
	 * 1.4.0: encrypt the stored Twilio token.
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

	/**
	 * 2.0.0: move the 1.x settings to the new structure.
	 *
	 * The Twilio credentials become the Twilio gateway settings, the message becomes the Completed
	 * template, and SMS stays on or off as it was. Only the Completed SMS is turned on for upgrades,
	 * so stores don't start sending new messages after updating. The 1.x option is kept for one major
	 * version. New installs get the Processing and Completed customer SMS turned on.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected static function update_2_0_0() {
		$legacy  = get_option( 'smsm_sms_manager', false );
		$options = get_option( 'smsm_settings', false );

		if ( false === $options ) {
			$options = smsm_get_default_options();

			if ( is_array( $legacy ) ) {
				$options['enabled'] = isset( $legacy['sms_is_enabled'] ) && 'yes' === $legacy['sms_is_enabled'] ? 'yes' : 'no';

				if ( ! empty( $legacy['twilio_sid'] ) ) {
					$options['gateway'] = 'twilio';
				}
			}

			update_option( 'smsm_settings', $options );
		}

		$gateways = get_option( 'smsm_gateways', array() );
		$gateways = is_array( $gateways ) ? $gateways : array();

		if ( is_array( $legacy ) && ! isset( $gateways['twilio'] ) && ( ! empty( $legacy['twilio_sid'] ) || ! empty( $legacy['twilio_token'] ) ) ) {
			$token = isset( $legacy['twilio_token'] ) ? (string) $legacy['twilio_token'] : '';

			$gateways['twilio'] = array(
				'account_sid' => isset( $legacy['twilio_sid'] ) ? (string) $legacy['twilio_sid'] : '',
				'auth_token'  => smsm_is_encrypted( $token ) ? $token : smsm_encrypt( $token ),
				'from'        => isset( $legacy['twilio_phone_number'] ) ? (string) $legacy['twilio_phone_number'] : '',
			);

			update_option( 'smsm_gateways', $gateways );
		}

		if ( false === get_option( 'smsm_notifications', false ) ) {
			$notifications = array(
				'customer'      => array(),
				'admin'         => array(),
				'admin_phones'  => '',
				'customer_note' => array(
					'enabled'  => 'no',
					'template' => '',
				),
			);

			if ( is_array( $legacy ) ) {
				$notifications['customer']['completed'] = array(
					'enabled'  => 'yes',
					'template' => ! empty( $legacy['text_message'] ) ? (string) $legacy['text_message'] : smsm_get_default_message(),
				);
			} else {
				$notifications['customer']['processing'] = array(
					'enabled'  => 'yes',
					'template' => Notifications\WooCommerce::get_default_template( 'processing' ),
				);
				$notifications['customer']['completed']  = array(
					'enabled'  => 'yes',
					'template' => smsm_get_default_message(),
				);
			}

			update_option( 'smsm_notifications', $notifications );
		}

		add_option( 'smsm_installed_at', time(), '', false );
		add_option( 'smsm_sent_count', 0, '', false );
	}
}
