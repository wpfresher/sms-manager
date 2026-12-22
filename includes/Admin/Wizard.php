<?php

namespace SMSManager\Admin;

use SMSManager\Notifications\WooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * A three-step setup wizard: gateway (or test mode), a test SMS, then which SMS to send.
 *
 * Opens once after the plugin is installed for the first time (never after an update) and can be
 * run again from the dashboard. Every step can be skipped. It only contacts the gateway the store
 * owner chose, when they send the test SMS.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Wizard {

	/**
	 * Admin page slug.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	const PAGE = 'smsm-setup';

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 20 );
		add_action( 'admin_head', array( $this, 'hide_menu_item' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_post_smsm_wizard_finish', array( $this, 'finish' ) );
	}

	/**
	 * Register the wizard page.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function register_page() {
		add_submenu_page( 'sms-manager', __( 'SMS Manager setup', 'sms-manager' ), __( 'Setup', 'sms-manager' ), smsm_get_capability(), self::PAGE, array( $this, 'render' ) );
	}

	/**
	 * Keep the wizard out of the menu; it is reached by link.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function hide_menu_item() {
		remove_submenu_page( 'sms-manager', self::PAGE );
	}

	/**
	 * Open the wizard once after a first-time install.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function maybe_redirect() {
		if ( 'yes' !== get_transient( 'smsm_setup_redirect' ) ) {
			return;
		}

		// Leave bulk activations, AJAX and background requests alone; try again on the next page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() || isset( $_GET['activate-multi'] ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		if ( ! current_user_can( smsm_get_capability() ) ) {
			return;
		}

		delete_transient( 'smsm_setup_redirect' );

		wp_safe_redirect( smsm_admin_url( 'setup' ) );
		exit;
	}

	/**
	 * Get the wizard steps.
	 *
	 * @since 2.0.0
	 * @return array Step => label.
	 */
	public static function get_steps() {
		return array(
			'gateway'  => __( 'Gateway', 'sms-manager' ),
			'test'     => __( 'Test SMS', 'sms-manager' ),
			'features' => __( 'Features', 'sms-manager' ),
		);
	}

	/**
	 * Render the wizard.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'sms-manager' ) );
		}

		$steps = self::get_steps();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only step switch.
		$step     = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'gateway';
		$step     = isset( $steps[ $step ] ) ? $step : 'gateway';
		$gateways = smsm_gateways()->get_all();
		$active   = (string) smsm_get_option( 'gateway' );
		$statuses = smsm_is_woocommerce_active() ? WooCommerce::get_statuses() : array();

		require __DIR__ . '/views/wizard.php';
	}

	/**
	 * Save the last step and turn sending on.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function finish() {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( 'smsm_wizard_finish' );

		$settings = smsm_get_notification_settings();

		if ( smsm_is_woocommerce_active() ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys are checked against the order statuses.
			$chosen = isset( $_POST['statuses'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['statuses'] ) ) : array();

			foreach ( array_keys( WooCommerce::get_statuses() ) as $status ) {
				$current                         = WooCommerce::get_notification( 'customer', $status );
				$current['enabled']              = in_array( $status, $chosen, true ) ? 'yes' : 'no';
				$settings['customer'][ $status ] = $current;
			}

			$phone = isset( $_POST['admin_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['admin_phone'] ) ) : '';
			if ( '' !== $phone ) {
				$phone = smsm_format_phone_number( $phone, WC()->countries ? WC()->countries->get_base_country() : '' );

				if ( smsm_is_valid_phone_number( $phone ) ) {
					$settings['admin_phones']        = $phone;
					$settings['admin']['processing'] = array(
						'enabled'  => 'yes',
						'template' => WooCommerce::get_default_admin_template( 'processing' ),
					);
				}
			}
		}

		update_option( 'smsm_notifications', $settings );
		smsm_update_options( array( 'enabled' => isset( $_POST['enabled'] ) ? 'yes' : 'no' ) );
		smsm_update_login_options( array( 'enabled' => isset( $_POST['login'] ) ? 'yes' : 'no' ) );
		update_option( 'smsm_setup_done', 'yes', false );

		sms_manager()->flash_notice( __( 'SMS Manager is set up. You can change everything later on these screens.', 'sms-manager' ) );
		wp_safe_redirect( smsm_admin_url() );
		exit;
	}
}
