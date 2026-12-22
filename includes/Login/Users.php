<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Links phone numbers to users.
 *
 * A verified number is stored in E.164 in the `smsm_phone` user meta, and belongs to one user only.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Users {

	/**
	 * User meta key of the verified number.
	 *
	 * @var string
	 * @since 2.1.0
	 */
	const META_KEY = 'smsm_phone';

	/**
	 * Get the verified number of a user.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.1.0
	 * @return string E.164 phone number, or empty.
	 */
	public static function get_phone( $user_id ) {
		return (string) get_user_meta( $user_id, self::META_KEY, true );
	}

	/**
	 * Find the user of a number.
	 *
	 * @param string $phone         E.164 phone number.
	 * @param bool   $check_billing Also look at billing phones when the setting allows it.
	 *
	 * @since 2.1.0
	 * @return \WP_User|null
	 */
	public static function find( $phone, $check_billing = true ) {
		if ( ! Phone::is_valid( $phone ) ) {
			return null;
		}

		$ids = self::query( self::META_KEY, array( $phone ) );
		if ( ! empty( $ids ) ) {
			$user = get_userdata( $ids[0] );

			return $user ? $user : null;
		}

		if ( ! $check_billing || 'yes' !== smsm_get_login_option( 'billing_phone' ) ) {
			return null;
		}

		// Billing phones are free text, so look for the common ways to write the number and compare them formatted.
		$matches = array();
		foreach ( self::query( 'billing_phone', self::get_variants( $phone ) ) as $id ) {
			$billing = Phone::format( get_user_meta( $id, 'billing_phone', true ), get_user_meta( $id, 'billing_country', true ) );

			// A user with a verified number logs in with that one only.
			if ( $billing === $phone && '' === self::get_phone( $id ) ) {
				$matches[] = $id;
			}
		}

		// Two accounts with the same billing phone: there is no telling whose it is.
		if ( 1 !== count( $matches ) ) {
			return null;
		}

		$user = get_userdata( $matches[0] );

		return $user ? $user : null;
	}

	/**
	 * Get the user IDs with one of the values in a meta key.
	 *
	 * @param string   $key    The meta key.
	 * @param string[] $values The values.
	 *
	 * @since 2.1.0
	 * @return int[]
	 */
	protected static function query( $key, $values ) {
		return array_map(
			'absint',
			get_users(
				array(
					'blog_id'      => 0,
					'meta_key'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed key, runs only on login requests.
					'meta_value'   => $values, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same.
					'meta_compare' => 'IN',
					'number'       => 5,
					'orderby'      => 'ID',
					'fields'       => 'ID',
				)
			)
		);
	}

	/**
	 * Get the common ways to write a number.
	 *
	 * @param string $phone E.164 phone number.
	 *
	 * @since 2.1.0
	 * @return string[]
	 */
	protected static function get_variants( $phone ) {
		$digits   = substr( $phone, 1 );
		$variants = array( $phone, $digits, '00' . $digits );

		foreach ( Phone::get_countries( $phone ) as $country ) {
			$code       = Phone::get_calling_code( $country );
			$national   = 0 === strpos( $digits, $code ) ? substr( $digits, strlen( $code ) ) : $digits;
			$variants[] = $national;
			$variants[] = '0' . $national;
		}

		return array_values( array_unique( $variants ) );
	}

	/**
	 * Link a verified number to a user.
	 *
	 * The billing phone follows the verified number.
	 *
	 * @param int    $user_id The user ID.
	 * @param string $phone   E.164 phone number, or empty to remove the link.
	 *
	 * @since 2.1.0
	 * @return true|\WP_Error
	 */
	public static function set_phone( $user_id, $phone ) {
		if ( '' === (string) $phone ) {
			delete_user_meta( $user_id, self::META_KEY );

			return true;
		}

		if ( ! Phone::is_valid( $phone ) ) {
			return new \WP_Error( 'smsm_invalid_phone', __( 'Enter a valid mobile number.', 'sms-manager' ) );
		}

		$owner = self::find( $phone, false );
		if ( $owner && (int) $owner->ID !== (int) $user_id ) {
			return new \WP_Error( 'smsm_phone_taken', __( 'This number is already linked to another account.', 'sms-manager' ) );
		}

		update_user_meta( $user_id, self::META_KEY, $phone );
		update_user_meta( $user_id, 'billing_phone', $phone );

		/**
		 * Fires after a verified number is linked to a user.
		 *
		 * @param int    $user_id The user ID.
		 * @param string $phone   E.164 phone number.
		 *
		 * @since 2.1.0
		 */
		do_action( 'smsm_phone_verified', $user_id, $phone );

		return true;
	}

	/**
	 * Whether a user can log in, or reset the password, with an SMS code.
	 *
	 * An SMS code alone is weaker than a password, so users who can manage the site or its content are
	 * left out unless the setting says otherwise.
	 *
	 * @param \WP_User $user The user.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	public static function can_use_otp( $user ) {
		$privileged = false;
		foreach ( array( 'manage_options', 'manage_woocommerce', 'edit_users', 'edit_others_posts', 'unfiltered_html' ) as $capability ) {
			if ( user_can( $user, $capability ) ) {
				$privileged = true;
				break;
			}
		}

		$allowed = ! $privileged || 'yes' === smsm_get_login_option( 'privileged' );

		/**
		 * Filter whether a user can log in or reset the password with an SMS code.
		 *
		 * @param bool     $allowed Whether it is allowed.
		 * @param \WP_User $user    The user.
		 *
		 * @since 2.1.0
		 */
		return (bool) apply_filters( 'smsm_user_can_use_otp', $allowed, $user );
	}
}
