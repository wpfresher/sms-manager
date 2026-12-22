<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Answers the requests of the phone and code form.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Handler {

	/**
	 * Whether an account is being created from a verified number right now.
	 *
	 * @var bool
	 * @since 2.1.0
	 */
	public static $creating = false;

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		foreach ( array( 'nonce', 'send', 'verify', 'register' ) as $action ) {
			add_action( 'wp_ajax_smsm_otp_' . $action, array( $this, $action ) );
			add_action( 'wp_ajax_nopriv_smsm_otp_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Get the purposes that only prove a number, for a form that is submitted later with the token.
	 *
	 * @since 2.1.0
	 * @return string[]
	 */
	public static function get_token_purposes() {
		$purposes = array();

		if ( smsm_is_login_enabled() && 'yes' === smsm_get_login_option( 'register_phone' ) ) {
			$purposes[] = 'register';
		}

		/**
		 * Filter the purposes a visitor can verify a number for. A correct code returns a token, which the
		 * form around it checks with SMSManager\Login\Otp::use_token().
		 *
		 * @param string[] $purposes The purposes.
		 *
		 * @since 2.1.0
		 */
		return array_values( array_unique( array_map( 'sanitize_key', (array) apply_filters( 'smsm_otp_purposes', $purposes ) ) ) );
	}

	/**
	 * Whether Cloudflare Turnstile is set up.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	public static function is_turnstile_enabled() {
		return '' !== (string) smsm_get_login_option( 'turnstile_site' ) && '' !== smsm_decrypt( (string) smsm_get_login_option( 'turnstile_secret' ) );
	}

	/**
	 * Send a fresh nonce. Cached pages can hold an expired one.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'smsm_login' ) ) );
	}

	/**
	 * Check the nonce and read the purpose and the number.
	 *
	 * @since 2.1.0
	 * @return array { 0: string purpose, 1: string E.164 phone number }
	 */
	protected function read_request() {
		nocache_headers();

		if ( ! check_ajax_referer( 'smsm_login', 'nonce', false ) ) {
			$this->fail( new \WP_Error( 'smsm_nonce', __( 'The page has expired. Please try again.', 'sms-manager' ) ), 403 );
		}

		$purpose = isset( $_POST['purpose'] ) ? sanitize_key( wp_unslash( $_POST['purpose'] ) ) : '';
		$allowed = self::get_token_purposes();

		if ( is_user_logged_in() ) {
			if ( smsm_is_phone_linking_enabled() ) {
				$allowed[] = 'link';
			}
		} elseif ( smsm_is_login_enabled() ) {
			$allowed[] = 'login';
			if ( 'yes' === smsm_get_login_option( 'reset' ) ) {
				$allowed[] = 'reset';
			}
		}

		if ( ! in_array( $purpose, $allowed, true ) ) {
			$this->fail( new \WP_Error( 'smsm_purpose', __( 'This is not available right now. Reload the page and try again.', 'sms-manager' ) ) );
		}

		$country = isset( $_POST['country'] ) ? strtoupper( sanitize_key( wp_unslash( $_POST['country'] ) ) ) : '';
		$phone   = Phone::format( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '', $country );

		return array( $purpose, $phone );
	}

	/**
	 * Answer with an error.
	 *
	 * @param \WP_Error $error  The error.
	 * @param int|null  $status HTTP status.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected function fail( $error, $status = null ) {
		$data = (array) $error->get_error_data();

		wp_send_json_error(
			array(
				'code'    => $error->get_error_code(),
				'message' => $error->get_error_message(),
				'wait'    => isset( $data['wait'] ) ? absint( $data['wait'] ) : 0,
			),
			$status
		);
	}

	/**
	 * Send a code.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function send() {
		list( $purpose, $phone ) = $this->read_request();

		if ( ! Phone::is_valid( $phone ) ) {
			$this->fail( new \WP_Error( 'smsm_invalid_phone', __( 'Enter a valid mobile number.', 'sms-manager' ) ) );
		}

		$human = $this->check_turnstile();
		if ( is_wp_error( $human ) ) {
			$this->fail( $human );
		}

		$args = array();

		if ( 'login' === $purpose || 'reset' === $purpose ) {
			$user     = Users::find( $phone );
			$register = 'login' === $purpose && 'yes' === smsm_get_login_option( 'registration' );

			$args['send'] = $user ? Users::can_use_otp( $user ) : $register;
			// Without registration, only numbers with an account get a code. Answer the same way, and as fast, for all.
			$args['defer'] = ! $register;
		}

		$result = Otp::request( $phone, $purpose, $args );

		if ( is_wp_error( $result ) ) {
			$this->fail( $result );
		}

		if ( ! empty( $args['defer'] ) ) {
			/* translators: %s: phone number */
			$result['message'] = sprintf( __( 'If an account uses %s, we have sent it a code by SMS.', 'sms-manager' ), $phone );
		} else {
			/* translators: %s: phone number */
			$result['message'] = sprintf( __( 'We have sent a code to %s.', 'sms-manager' ), $phone );
		}

		$result['phone'] = $phone;

		wp_send_json_success( $result );
	}

	/**
	 * Check a code, then do what it was requested for.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function verify() {
		list( $purpose, $phone ) = $this->read_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in read_request().
		$token = Otp::verify( $phone, $purpose, isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '' );

		if ( is_wp_error( $token ) ) {
			$this->fail( $token );
		}

		if ( 'login' === $purpose ) {
			$user = Users::find( $phone );

			if ( $user ) {
				Otp::use_token( $phone, $purpose, $token );
				$this->log_in( $user, $phone );
			}

			// The number is new. The form asks for the account details and sends the token back.
			wp_send_json_success(
				array(
					'step'  => 'register',
					'token' => $token,
				)
			);
		}

		if ( 'reset' === $purpose ) {
			Otp::use_token( $phone, $purpose, $token );
			$user = Users::find( $phone );
			$key  = $user && Users::can_use_otp( $user ) ? get_password_reset_key( $user ) : new \WP_Error( 'smsm_reset', __( 'The password of this account can\'t be reset by SMS.', 'sms-manager' ) );

			if ( is_wp_error( $key ) ) {
				$this->fail( $key );
			}

			wp_send_json_success( array( 'redirect' => self::get_reset_url( $user, $key ) ) );
		}

		if ( 'link' === $purpose ) {
			Otp::use_token( $phone, $purpose, $token );
			$linked = Users::set_phone( get_current_user_id(), $phone );

			if ( is_wp_error( $linked ) ) {
				$this->fail( $linked );
			}

			wp_send_json_success(
				array(
					'step'    => 'done',
					/* translators: %s: phone number */
					'message' => sprintf( __( '%s is now your login number.', 'sms-manager' ), $phone ),
				)
			);
		}

		wp_send_json_success(
			array(
				'step'    => 'done',
				'token'   => $token,
				'phone'   => $phone,
				/* translators: %s: phone number */
				'message' => sprintf( __( '%s is verified.', 'sms-manager' ), $phone ),
			)
		);
	}

	/**
	 * Create an account for a verified number.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function register() {
		list( $purpose, $phone ) = $this->read_request();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in read_request().
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( 'login' !== $purpose || 'yes' !== smsm_get_login_option( 'registration' ) || ! Otp::check_token( $phone, 'login', $token ) ) {
			$this->fail( new \WP_Error( 'smsm_register', __( 'Your number has to be checked again. Go back and ask for a new code.', 'sms-manager' ) ) );
		}

		if ( ! is_email( $email ) ) {
			$this->fail( new \WP_Error( 'smsm_email', __( 'Enter a valid email address.', 'sms-manager' ) ) );
		}

		if ( email_exists( $email ) ) {
			$this->fail( new \WP_Error( 'smsm_email', __( 'An account already uses this email address. Log in with your password, then add your number to your account.', 'sms-manager' ) ) );
		}

		// Use the token up before creating anything, so one check can create one account only.
		if ( Users::find( $phone, false ) || ! Otp::use_token( $phone, 'login', $token ) ) {
			$this->fail( new \WP_Error( 'smsm_register', __( 'Your number has to be checked again. Go back and ask for a new code.', 'sms-manager' ) ) );
		}

		$user_id = self::create_user( $phone, $email, $name );
		if ( is_wp_error( $user_id ) ) {
			$this->fail( $user_id );
		}

		$this->log_in( get_userdata( $user_id ), $phone );
	}

	/**
	 * Create the user.
	 *
	 * @param string $phone E.164 phone number.
	 * @param string $email Email address.
	 * @param string $name  First name, may be empty.
	 *
	 * @since 2.1.0
	 * @return int|\WP_Error The user ID.
	 */
	public static function create_user( $phone, $email, $name = '' ) {
		$password       = wp_generate_password( 24 );
		self::$creating = true;

		if ( smsm_is_woocommerce_active() ) {
			$user_id = wc_create_new_customer( $email, wc_create_new_customer_username( $email, array( 'first_name' => $name ) ), $password, array( 'first_name' => $name ) );
		} else {
			$base     = sanitize_user( strstr( $email, '@', true ), true );
			$base     = '' === $base ? 'user' : $base;
			$username = $base;
			while ( username_exists( $username ) ) {
				$username = $base . wp_rand( 100, 99999 );
			}

			$user_id = wp_insert_user(
				array(
					'user_login' => $username,
					'user_email' => $email,
					'user_pass'  => $password,
					'first_name' => $name,
					'role'       => get_option( 'default_role', 'subscriber' ),
				)
			);

			if ( ! is_wp_error( $user_id ) ) {
				wp_new_user_notification( $user_id, null, 'both' );
			}
		}

		self::$creating = false;

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		$linked = Users::set_phone( $user_id, $phone );

		return is_wp_error( $linked ) ? $linked : $user_id;
	}

	/**
	 * Log a user in and answer with the page to open.
	 *
	 * @param \WP_User $user  The user.
	 * @param string   $phone The number that was verified.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected function log_in( $user, $phone ) {
		if ( ! Users::can_use_otp( $user ) ) {
			$this->fail( new \WP_Error( 'smsm_not_allowed', __( 'This account can\'t log in with an SMS code. Use your password.', 'sms-manager' ) ) );
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter, so plugins that block users keep working.
		$allowed = apply_filters( 'wp_authenticate_user', $user, '' );
		if ( is_wp_error( $allowed ) ) {
			$this->fail( $allowed );
		}

		// Logging in with a billing phone proves it, so make it the login number.
		if ( '' === Users::get_phone( $user->ID ) ) {
			Users::set_phone( $user->ID, $phone );
		}

		wp_set_current_user( $user->ID, $user->user_login );
		wp_set_auth_cookie( $user->ID, true );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core action, fired by wp_signon().
		do_action( 'wp_login', $user->user_login, $user );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in read_request().
		$requested = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';

		wp_send_json_success( array( 'redirect' => self::get_redirect( $user, $requested ) ) );
	}

	/**
	 * Get the page to open after logging in.
	 *
	 * @param \WP_User $user      The user.
	 * @param string   $requested The page the form asks for.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_redirect( $user, $requested = '' ) {
		if ( smsm_is_woocommerce_active() && ! user_can( $user, 'edit_posts' ) ) {
			$default = wc_get_page_permalink( 'myaccount' );
		} else {
			$default = user_can( $user, 'read' ) ? admin_url() : home_url( '/' );
		}

		$setting = (string) smsm_get_login_option( 'redirect' );
		$url     = '' !== $requested ? $requested : ( '' !== $setting ? $setting : $default );

		/**
		 * Filter the page opened after logging in with an SMS code.
		 *
		 * @param string   $url       The URL.
		 * @param \WP_User $user      The user.
		 * @param string   $requested The page the form asked for, may be empty.
		 *
		 * @since 2.1.0
		 */
		return wp_validate_redirect( (string) apply_filters( 'smsm_login_redirect', $url, $user, $requested ), $default );
	}

	/**
	 * Get the page to choose a new password.
	 *
	 * @param \WP_User $user The user.
	 * @param string   $key  The reset key.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	protected static function get_reset_url( $user, $key ) {
		if ( smsm_is_woocommerce_active() && ! user_can( $user, 'edit_posts' ) && wc_get_page_id( 'myaccount' ) > 0 ) {
			return add_query_arg(
				array(
					'key' => $key,
					'id'  => $user->ID,
				),
				wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) )
			);
		}

		return network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
	}

	/**
	 * Check the Cloudflare Turnstile answer, when it is set up.
	 *
	 * @since 2.1.0
	 * @return true|\WP_Error
	 */
	protected function check_turnstile() {
		if ( ! self::is_turnstile_enabled() ) {
			return true;
		}

		$failed = new \WP_Error( 'smsm_turnstile', __( 'The security check failed. Please try again.', 'sms-manager' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in read_request().
		$answer = isset( $_POST['turnstile'] ) ? sanitize_text_field( wp_unslash( $_POST['turnstile'] ) ) : '';

		if ( '' === $answer ) {
			return $failed;
		}

		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => smsm_decrypt( (string) smsm_get_login_option( 'turnstile_secret' ) ),
					'response' => $answer,
				),
			)
		);
		$data     = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) && ! empty( $data['success'] ) ? true : $failed;
	}
}
