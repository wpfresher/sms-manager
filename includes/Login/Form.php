<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Renders the phone and code form.
 *
 * The form is a group of fields without a <form> element, so it can also sit inside the login,
 * registration and checkout forms of WordPress and WooCommerce. src/js/login.js runs it.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Form {

	/**
	 * Get the form.
	 *
	 * @param array $args {
	 *     Optional. Arguments.
	 *
	 *     @type string $purpose     login, reset, link, register, or a purpose added with `smsm_otp_purposes`.
	 *     @type string $title       Heading.
	 *     @type string $description Text under the heading.
	 *     @type string $redirect    Where to go after logging in.
	 *     @type string $phone       E.164 number to start with.
	 *     @type string $token       Token of a number that was verified before the page was loaded again.
	 *     @type string $class       Extra CSS class.
	 * }
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get( $args = array() ) {
		static $count = 0;

		$args = wp_parse_args(
			$args,
			array(
				'purpose'     => 'login',
				'title'       => '',
				'description' => '',
				'redirect'    => '',
				'phone'       => '',
				'token'       => '',
				'class'       => '',
			)
		);

		self::enqueue();

		++$count;
		$args['id']        = 'smsm-login-' . $count;
		$args['countries'] = self::get_countries();
		$args['country']   = Phone::get_default_country();
		$args['national']  = '';
		$args['turnstile'] = Handler::is_turnstile_enabled() ? (string) smsm_get_login_option( 'turnstile_site' ) : '';
		$args['length']    = min( 8, max( 4, absint( smsm_get_login_option( 'code_length' ) ) ) );

		// A purpose that only checks the number hands its result to the form around it.
		$args['is_field'] = in_array( $args['purpose'], Handler::get_token_purposes(), true );

		if ( '' !== $args['phone'] ) {
			$found = array_values( array_intersect( Phone::get_countries( $args['phone'] ), array_keys( $args['countries'] ) ) );

			if ( ! empty( $found ) ) {
				$args['country']  = in_array( $args['country'], $found, true ) ? $args['country'] : $found[0];
				$args['national'] = $args['phone'];
			}
		}

		if ( ! isset( $args['countries'][ $args['country'] ] ) ) {
			$args['country'] = (string) key( $args['countries'] );
		}

		$args['verified'] = $args['is_field'] && '' !== $args['token'] && Otp::check_token( $args['phone'], $args['purpose'], $args['token'] );

		/**
		 * Filter the arguments of the phone and code form.
		 *
		 * @param array $args The arguments.
		 *
		 * @since 2.1.0
		 */
		$args = (array) apply_filters( 'smsm_login_form_args', $args );

		ob_start();
		smsm_get_template( 'login/form.php', $args );

		return (string) ob_get_clean();
	}

	/**
	 * Get the countries offered in the form.
	 *
	 * @since 2.1.0
	 * @return array Country => { name: string, code: string }.
	 */
	public static function get_countries() {
		$list    = Phone::get_country_list();
		$allowed = RateLimiter::get_countries();

		return in_array( '*', $allowed, true ) ? $list : array_intersect_key( $list, array_flip( $allowed ) );
	}

	/**
	 * Load the assets of the form. Only pages with a form call it.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public static function enqueue() {
		if ( wp_script_is( 'smsm-login', 'enqueued' ) ) {
			return;
		}

		$asset = SMSM_ASSETS_PATH . 'js/login.asset.php';
		$asset = file_exists( $asset ) ? require $asset : array(
			'dependencies' => array(),
			'version'      => SMSM_VERSION,
		);

		$css = SMSM_ASSETS_PATH . 'css/login.asset.php';
		$css = file_exists( $css ) ? require $css : array( 'version' => SMSM_VERSION );

		wp_enqueue_style( 'smsm-login', SMSM_ASSETS_URL . 'css/login.css', array(), $css['version'] );
		wp_style_add_data( 'smsm-login', 'rtl', 'replace' );
		wp_enqueue_script( 'smsm-login', SMSM_ASSETS_URL . 'js/login.js', $asset['dependencies'], $asset['version'], true );

		wp_localize_script(
			'smsm-login',
			'smsmLogin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smsm_login' ),
				'i18n'    => array(
					'phone'  => __( 'Enter your mobile number.', 'sms-manager' ),
					'code'   => __( 'Enter the code from the SMS.', 'sms-manager' ),
					'email'  => __( 'Enter your email address.', 'sms-manager' ),
					'error'  => __( 'Something went wrong. Please try again.', 'sms-manager' ),
					'resend' => __( 'Send a new code', 'sms-manager' ),
					/* translators: %d: number of seconds */
					'wait'   => __( 'Send a new code in %d s', 'sms-manager' ),
				),
			)
		);

		if ( Handler::is_turnstile_enabled() ) {
			// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves one current version and rejects extra parameters.
			wp_enqueue_script( 'smsm-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, true );
		}
	}
}
