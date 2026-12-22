<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Asks for a verified number on the registration forms of WordPress and My Account.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Registration {

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		if ( 'yes' !== smsm_get_login_option( 'register_phone' ) ) {
			return;
		}

		add_action( 'register_form', array( $this, 'print_field' ) );
		add_filter( 'registration_errors', array( $this, 'check' ) );
		add_action( 'register_new_user', array( $this, 'save' ) );

		add_action( 'woocommerce_register_form', array( $this, 'print_field' ) );
		add_filter( 'woocommerce_process_registration_errors', array( $this, 'check' ) );
		add_action( 'woocommerce_created_customer', array( $this, 'save' ) );
	}

	/**
	 * Read the number and the token from the submitted form.
	 *
	 * @since 2.1.0
	 * @return array { 0: string E.164 phone number, 1: string token }
	 */
	protected function read() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress has no nonce on its registration form; WooCommerce checks its own before these hooks. The token is the proof.
		$phone = isset( $_POST['smsm_phone_verified'] ) ? sanitize_text_field( wp_unslash( $_POST['smsm_phone_verified'] ) ) : '';
		$token = isset( $_POST['smsm_phone_token'] ) ? sanitize_text_field( wp_unslash( $_POST['smsm_phone_token'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return array( Phone::format( $phone ), $token );
	}

	/**
	 * Print the phone field.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function print_field() {
		list( $phone, $token ) = $this->read();

		$form = Form::get(
			array(
				'purpose' => 'register',
				'phone'   => $phone,
				'token'   => $token,
			)
		);

		echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
	}

	/**
	 * Stop the registration without a verified number.
	 *
	 * @param \WP_Error $errors The errors.
	 *
	 * @since 2.1.0
	 * @return \WP_Error
	 */
	public function check( $errors ) {
		list( $phone, $token ) = $this->read();

		if ( ! Otp::check_token( $phone, 'register', $token ) ) {
			$errors->add( 'smsm_phone_unverified', __( 'Verify your mobile number with the code we send by SMS.', 'sms-manager' ) );
		} elseif ( Users::find( $phone, false ) ) {
			$errors->add( 'smsm_phone_taken', __( 'This number is already linked to another account.', 'sms-manager' ) );
		}

		return $errors;
	}

	/**
	 * Link the number to the new user.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save( $user_id ) {
		// Accounts made with a login code already have their number, and checkout has no such field.
		if ( Handler::$creating ) {
			return;
		}

		list( $phone, $token ) = $this->read();

		if ( Otp::use_token( $phone, 'register', $token ) ) {
			Users::set_phone( $user_id, $phone );
		}
	}
}
