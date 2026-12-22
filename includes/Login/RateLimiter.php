<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Limits how many codes can be requested, to stop SMS pumping: bots that request codes for expensive
 * numbers to earn a share of the SMS price.
 *
 * On by default: allowed countries, a wait between codes, limits per number and per IP address, and
 * a site-wide hourly cap that emails the site owner when it is reached.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class RateLimiter {

	/**
	 * Statuses of requests that count against the limits. `ignored` counts too, so the limits behave
	 * the same for numbers without an account.
	 *
	 * @var string
	 * @since 2.1.0
	 */
	const COUNTED = "'sent','ignored','verified','used','failed'";

	/**
	 * Get the visitor's IP address.
	 *
	 * Only REMOTE_ADDR is trusted, because visitors can forge the proxy headers.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filter the visitor's IP address. Use it behind a proxy or CDN that does not set REMOTE_ADDR.
		 *
		 * @param string $ip The IP address.
		 *
		 * @since 2.1.0
		 */
		$ip = (string) apply_filters( 'smsm_client_ip', $ip );

		// One IPv6 customer has a whole /64, so count the network and not the address.
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			$ip     = false === $packed ? $ip : bin2hex( substr( $packed, 0, 8 ) );
		}

		return $ip;
	}

	/**
	 * Get the countries codes can be sent to.
	 *
	 * @since 2.1.0
	 * @return string[] Two-letter country codes, or `*` for every country.
	 */
	public static function get_countries() {
		$countries = array_filter( (array) smsm_get_login_option( 'countries' ) );

		return empty( $countries ) ? array( Phone::get_default_country() ) : array_values( $countries );
	}

	/**
	 * Whether codes can be sent to a number.
	 *
	 * @param string $phone E.164 phone number.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	public static function is_country_allowed( $phone ) {
		$allowed = self::get_countries();

		return in_array( '*', $allowed, true ) || array_intersect( Phone::get_countries( $phone ), $allowed );
	}

	/**
	 * Check the limits and record the request in one step.
	 *
	 * The check and the insert share a database lock, so parallel requests cannot pass the limits together.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose The purpose.
	 * @param array  $args    See Otp::request().
	 * @param array  $row     Columns of the new row.
	 *
	 * @since 2.1.0
	 * @return int|\WP_Error The row ID.
	 */
	public static function reserve( $phone, $purpose, $args, $row ) {
		global $wpdb;

		$lock = substr( 'smsm_otp_' . md5( DB_NAME . Otp::table() ), 0, 64 );
		$row  = array_merge(
			array(
				'phone_hash' => Otp::hash( $phone ),
				'ip_hash'    => Otp::hash( 'ip|' . self::get_ip() ),
				'purpose'    => $purpose,
			),
			$row
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Named lock.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
			return new \WP_Error( 'smsm_otp_busy', __( 'The site is busy. Please try again in a moment.', 'sms-manager' ) );
		}

		$error = self::check( $phone, $args, $row );
		$id    = is_wp_error( $error ) ? 0 : Otp::insert( $row );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Named lock.
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		return $id ? $id : new \WP_Error( 'smsm_otp_failed', __( 'The code could not be created. Please try again.', 'sms-manager' ) );
	}

	/**
	 * Check every limit.
	 *
	 * @param string $phone E.164 phone number.
	 * @param array  $args  See Otp::request().
	 * @param array  $row   The row that would be inserted.
	 *
	 * @since 2.1.0
	 * @return true|\WP_Error
	 */
	protected static function check( $phone, $args, $row ) {
		if ( empty( $args['skip_country'] ) && ! self::is_country_allowed( $phone ) ) {
			return self::block( $row, 'country', __( 'We can\'t send codes to numbers in this country.', 'sms-manager' ) );
		}

		$last = self::get_last_time( $row['phone_hash'] );
		$wait = $last ? $last + Otp::get_resend_delay() - time() : 0;
		if ( $wait > 0 ) {
			return new \WP_Error(
				'smsm_otp_wait',
				/* translators: %d: number of seconds */
				sprintf( _n( 'Wait %d second before you ask for a new code.', 'Wait %d seconds before you ask for a new code.', $wait, 'sms-manager' ), $wait ),
				array( 'wait' => $wait )
			);
		}

		$limit = max( 1, absint( smsm_get_login_option( 'phone_limit' ) ) );
		$later = __( 'Too many codes were requested. Please try again later.', 'sms-manager' );

		if ( self::count( 'phone_hash', $row['phone_hash'], HOUR_IN_SECONDS ) >= $limit || self::count( 'phone_hash', $row['phone_hash'], DAY_IN_SECONDS ) >= 2 * $limit ) {
			return self::block( $row, 'phone', $later );
		}

		if ( self::count( 'ip_hash', $row['ip_hash'], HOUR_IN_SECONDS ) >= max( 1, absint( smsm_get_login_option( 'ip_limit' ) ) ) ) {
			return self::block( $row, 'ip', $later );
		}

		$cap = absint( smsm_get_login_option( 'hourly_cap' ) );
		if ( empty( $args['skip_cap'] ) && $cap > 0 && self::count_sent() >= $cap ) {
			self::alert( $cap );

			return self::block( $row, 'cap', $later );
		}

		/**
		 * Filter whether a code can be sent. Return a WP_Error to stop it.
		 *
		 * @param true|\WP_Error $allowed Whether the code can be sent.
		 * @param string         $phone   E.164 phone number.
		 * @param string         $purpose The purpose.
		 *
		 * @since 2.1.0
		 */
		$allowed = apply_filters( 'smsm_otp_allowed', true, $phone, $row['purpose'] );

		return is_wp_error( $allowed ) ? self::block( $row, 'filter', $allowed->get_error_message() ) : true;
	}

	/**
	 * Record a blocked request and return the error.
	 *
	 * @param array  $row     The row.
	 * @param string $reason  Which limit was reached.
	 * @param string $message The message for the visitor.
	 *
	 * @since 2.1.0
	 * @return \WP_Error
	 */
	protected static function block( $row, $reason, $message ) {
		// Stop writing after 50 an hour per address, so an attack cannot fill the table.
		if ( self::count( 'ip_hash', $row['ip_hash'], HOUR_IN_SECONDS, "'blocked'" ) < 50 ) {
			Otp::insert(
				array_merge(
					$row,
					array(
						'status'    => 'blocked',
						'reason'    => $reason,
						'code_hash' => '',
					)
				)
			);
		}

		return new \WP_Error( 'smsm_otp_blocked', $message, array( 'reason' => $reason ) );
	}

	/**
	 * Count requests of a number or an address.
	 *
	 * @param string $column   phone_hash or ip_hash.
	 * @param string $value    The hash.
	 * @param int    $seconds  How far back to look.
	 * @param string $statuses Quoted statuses, one of the constants of this class.
	 *
	 * @since 2.1.0
	 * @return int
	 */
	protected static function count( $column, $value, $seconds, $statuses = self::COUNTED ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table; $statuses is a literal from this class.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE %i = %s AND created_at > %s AND status IN ({$statuses})", Otp::table(), $column, $value, gmdate( 'Y-m-d H:i:s', time() - $seconds ) ) );
	}

	/**
	 * Count the codes sent by the whole site in the last hour.
	 *
	 * @since 2.1.0
	 * @return int
	 */
	protected static function count_sent() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('sent','verified','used','failed') AND created_at > %s", Otp::table(), gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ) );
	}

	/**
	 * Get when a number last requested a code.
	 *
	 * @param string $phone_hash The hash.
	 *
	 * @since 2.1.0
	 * @return int Unix time, 0 when never.
	 */
	protected static function get_last_time( $phone_hash ) {
		global $wpdb;

		// Failed messages don't count here, so a visitor can try again right after a gateway error.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$time = $wpdb->get_var( $wpdb->prepare( "SELECT created_at FROM %i WHERE phone_hash = %s AND status IN ('sent','ignored','verified','used') ORDER BY id DESC LIMIT 1", Otp::table(), $phone_hash ) );

		return $time ? (int) strtotime( $time . ' UTC' ) : 0;
	}

	/**
	 * Email the site owner once an hour when the hourly cap is reached.
	 *
	 * @param int $cap The cap.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected static function alert( $cap ) {
		if ( get_transient( 'smsm_otp_alert' ) ) {
			return;
		}

		set_transient( 'smsm_otp_alert', 'yes', HOUR_IN_SECONDS );

		wp_mail(
			get_option( 'admin_email' ),
			sprintf(
				/* translators: %s: site name */
				__( '[%s] The hourly limit of login codes was reached', 'sms-manager' ),
				wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES )
			),
			sprintf(
				/* translators: 1: number of codes, 2: settings URL */
				__( "Your site sent %1\$d login codes in the last hour, which is the limit you set. New codes are paused until the number drops.\n\nIf you did not expect this many logins, someone may be abusing the form. Check the allowed countries and the limits here:\n%2\$s", 'sms-manager' ),
				$cap,
				smsm_admin_url( 'settings', array( 'tab' => 'login' ) )
			)
		);
	}
}
