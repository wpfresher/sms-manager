<?php

namespace SMSManager\Admin;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The Login & OTP and Checkout tabs of the Settings screen.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class LoginSettings {

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		add_filter( 'smsm_settings_tabs', array( $this, 'add_tabs' ), 5 );
		add_action( 'smsm_settings_tab_login', array( $this, 'render_login' ) );
		add_action( 'smsm_settings_tab_checkout', array( $this, 'render_checkout' ) );
		add_action( 'admin_post_smsm_save_login', array( $this, 'save_login' ) );
		add_action( 'admin_post_smsm_save_checkout', array( $this, 'save_checkout' ) );
	}

	/**
	 * Add the tabs.
	 *
	 * @param array $tabs Tab ID => label.
	 *
	 * @since 2.1.0
	 * @return array
	 */
	public function add_tabs( $tabs ) {
		$tabs['login'] = __( 'Login & OTP', 'sms-manager' );

		if ( smsm_is_woocommerce_active() ) {
			$tabs['checkout'] = __( 'Checkout', 'sms-manager' );
		}

		return $tabs;
	}

	/**
	 * Render the Login & OTP tab.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function render_login() {
		require __DIR__ . '/views/settings-login.php';
	}

	/**
	 * Render the Checkout tab.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function render_checkout() {
		require __DIR__ . '/views/settings-checkout.php';
	}

	/**
	 * Get the on/off settings of the Login & OTP tab.
	 *
	 * @since 2.1.0
	 * @return string[]
	 */
	protected static function get_switches() {
		return array( 'enabled', 'wp_login', 'my_account', 'password_login', 'reset', 'registration', 'register_phone', 'billing_phone', 'privileged', 'webotp' );
	}

	/**
	 * Get the number settings, with their lowest and highest value.
	 *
	 * @since 2.1.0
	 * @return array Key => array( label, minimum, maximum, description ).
	 */
	public static function get_numbers() {
		return array(
			'code_length'  => array( __( 'Digits in a code', 'sms-manager' ), 4, 8, '' ),
			'expiry'       => array( __( 'Code expires after (minutes)', 'sms-manager' ), 1, 30, '' ),
			'max_attempts' => array( __( 'Wrong codes allowed', 'sms-manager' ), 3, 10, __( 'After that, the visitor needs a new code.', 'sms-manager' ) ),
			'resend'       => array( __( 'Wait before a new code (seconds)', 'sms-manager' ), 30, 600, '' ),
			'phone_limit'  => array( __( 'Codes per number and hour', 'sms-manager' ), 1, 50, __( 'A number can get twice as many in a day.', 'sms-manager' ) ),
			'ip_limit'     => array( __( 'Codes per IP address and hour', 'sms-manager' ), 1, 1000, __( 'Raise it when many customers share one address, such as an office.', 'sms-manager' ) ),
			'hourly_cap'   => array( __( 'Codes per hour for the whole site', 'sms-manager' ), 0, 100000, __( 'Codes stop and you get an email when the site reaches it. 0 turns the cap off.', 'sms-manager' ) ),
		);
	}

	/**
	 * Check the capability, then the nonce.
	 *
	 * @param string $action The nonce action.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected function verify_request( $action ) {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( $action );
	}

	/**
	 * Go back to a tab with a notice.
	 *
	 * @param string $tab The tab.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected function back( $tab ) {
		sms_manager()->flash_notice( __( 'Settings saved.', 'sms-manager' ) );
		wp_safe_redirect( smsm_admin_url( 'settings', array( 'tab' => $tab ) ) );
		exit;
	}

	/**
	 * Save the Login & OTP tab.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save_login() {
		$this->verify_request( 'smsm_save_login' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$values = array();
		foreach ( self::get_switches() as $key ) {
			$values[ $key ] = isset( $_POST[ $key ] ) ? 'yes' : 'no';
		}

		foreach ( self::get_numbers() as $key => $number ) {
			$values[ $key ] = min( $number[2], max( $number[1], isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0 ) );
		}

		$values['message']        = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$values['redirect']       = isset( $_POST['redirect'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect'] ) ), '' ) : '';
		$values['turnstile_site'] = isset( $_POST['turnstile_site'] ) ? sanitize_text_field( wp_unslash( $_POST['turnstile_site'] ) ) : '';

		if ( isset( $_POST['all_countries'] ) ) {
			$values['countries'] = array( '*' );
		} else {
			$countries           = isset( $_POST['countries'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['countries'] ) ) : array();
			$values['countries'] = array_values( array_intersect( $countries, array_keys( Phone::get_country_list() ) ) );
		}

		// An empty secret keeps the saved one; an empty site key removes both.
		$secret = isset( $_POST['turnstile_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['turnstile_secret'] ) ) : '';
		if ( '' === $values['turnstile_site'] ) {
			$values['turnstile_secret'] = '';
		} elseif ( '' !== $secret ) {
			$values['turnstile_secret'] = smsm_encrypt( $secret );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// The defaults stay out of the database, so a later translation or default applies.
		if ( \SMSManager\Login\Otp::get_default_message() === $values['message'] ) {
			$values['message'] = '';
		}

		/**
		 * Filter the Login & OTP settings before they are saved.
		 *
		 * @param array $values The sanitized values.
		 *
		 * @since 2.1.0
		 */
		smsm_update_login_options( (array) apply_filters( 'smsm_sanitize_login_settings', $values ) );

		$this->back( 'login' );
	}

	/**
	 * Save the Checkout tab.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save_checkout() {
		$this->verify_request( 'smsm_save_checkout' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$label = isset( $_POST['checkout_label'] ) ? sanitize_text_field( wp_unslash( $_POST['checkout_label'] ) ) : '';

		smsm_update_options(
			array(
				'checkout_optin'    => isset( $_POST['checkout_optin'] ) ? 'yes' : 'no',
				'checkout_validate' => isset( $_POST['checkout_validate'] ) ? 'yes' : 'no',
				'checkout_label'    => \SMSManager\Checkout::get_default_label() === $label ? '' : $label,
			)
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->back( 'checkout' );
	}
}
