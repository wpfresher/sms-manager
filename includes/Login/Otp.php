<?php

namespace SMSManager\Login;

use SMSManager\Phone;
use SMSManager\Sender;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * One-time codes: creates, sends and checks them.
 *
 * Every request is a row in {prefix}smsm_otp, which also feeds the rate limits. The table holds no
 * personal data: phone numbers, IP addresses, codes and tokens are stored as keyed hashes.
 *
 * A code that is entered correctly is exchanged for a token. The token proves, once and for 15
 * minutes, that the visitor controls the number, so a form can be submitted after the check.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Otp {

	/**
	 * How long a verified number can be used, in seconds.
	 *
	 * @var int
	 * @since 2.1.0
	 */
	const TOKEN_LIFETIME = 900;

	/**
	 * How many days rows are kept for the dashboard figures.
	 *
	 * @var int
	 * @since 2.1.0
	 */
	const KEEP_DAYS = 30;

	/**
	 * Get the table name.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'smsm_otp';
	}

	/**
	 * Get the CREATE TABLE statement for dbDelta().
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_schema() {
		global $wpdb;

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  expires_at datetime NOT NULL,
  phone_hash varchar(64) NOT NULL DEFAULT '',
  ip_hash varchar(64) NOT NULL DEFAULT '',
  purpose varchar(32) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT '',
  reason varchar(32) NOT NULL DEFAULT '',
  attempts smallint(5) unsigned NOT NULL DEFAULT 0,
  code_hash varchar(64) NOT NULL DEFAULT '',
  token_hash varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY phone_created (phone_hash,created_at),
  KEY ip_created (ip_hash,created_at),
  KEY status_created (status,created_at)
) {$collate};";
	}

	/**
	 * Hash a value with the site's key, so the table holds nothing readable.
	 *
	 * @param string $value The value.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function hash( $value ) {
		return hash_hmac( 'sha256', (string) $value, 'smsm-otp|' . wp_salt( 'auth' ) );
	}

	/**
	 * Create a code and send it.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose What the code is for, for example `login`.
	 * @param array  $args    {
	 *     Optional arguments.
	 *
	 *     @type bool   $send         False records the request without sending anything. The visitor sees the
	 *                                same result, so the form never tells whether a number has an account.
	 *     @type bool   $defer        Send after the response, so its timing tells nothing either.
	 *     @type bool   $skip_country Don't check the allowed countries (numbers already linked to a user).
	 *     @type bool   $skip_cap     Don't count against the site-wide hourly cap.
	 *     @type string $message      Message template. Default from the settings.
	 * }
	 *
	 * @since 2.1.0
	 * @return array|\WP_Error { resend: int seconds until a new code can be requested, expires: int seconds }
	 */
	public static function request( $phone, $purpose, $args = array() ) {
		$args    = wp_parse_args(
			$args,
			array(
				'send'         => true,
				'defer'        => false,
				'skip_country' => false,
				'skip_cap'     => false,
				'message'      => '',
			)
		);
		$phone   = (string) $phone;
		$purpose = sanitize_key( $purpose );

		if ( ! Phone::is_valid( $phone ) ) {
			return new \WP_Error( 'smsm_invalid_phone', __( 'Enter a valid mobile number.', 'sms-manager' ) );
		}

		$length = min( 8, max( 4, absint( smsm_get_login_option( 'code_length' ) ) ) );
		$code   = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$code .= (string) random_int( 0, 9 );
		}

		$id = RateLimiter::reserve(
			$phone,
			$purpose,
			$args,
			array(
				'status'    => $args['send'] ? 'sent' : 'ignored',
				'code_hash' => self::hash( $code . '|' . $phone . '|' . $purpose ),
			)
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		$result = array(
			'resend'  => self::get_resend_delay(),
			'expires' => self::get_expiry() * MINUTE_IN_SECONDS,
		);

		if ( ! $args['send'] ) {
			if ( $args['defer'] && ! self::can_finish_request() ) {
				// Without a way to answer first, take about as long as a gateway does.
				usleep( wp_rand( 300, 1100 ) * 1000 );
			}

			return $result;
		}

		$deliver = function () use ( $id, $phone, $purpose, $code, $args ) {
			return self::deliver( $id, $phone, $purpose, $code, $args['message'] );
		};

		if ( $args['defer'] ) {
			add_action(
				'shutdown',
				function () use ( $deliver ) {
					if ( function_exists( 'fastcgi_finish_request' ) ) {
						fastcgi_finish_request();
					} elseif ( function_exists( 'litespeed_finish_request' ) ) {
						litespeed_finish_request();
					}

					$deliver();
				},
				0
			);

			return $result;
		}

		$sent = $deliver();

		return is_wp_error( $sent ) ? $sent : $result;
	}

	/**
	 * Whether the server can answer the visitor before the request ends.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	protected static function can_finish_request() {
		return function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' );
	}

	/**
	 * Send a code.
	 *
	 * @param int    $id       The row ID.
	 * @param string $phone    E.164 phone number.
	 * @param string $purpose  The purpose.
	 * @param string $code     The code.
	 * @param string $template Message template, or empty for the one in the settings.
	 *
	 * @since 2.1.0
	 * @return int|\WP_Error The log ID, or an error the visitor may see.
	 */
	protected static function deliver( $id, $phone, $purpose, $code, $template = '' ) {
		$result = Sender::send(
			$phone,
			self::get_message( $code, $purpose, $template ),
			array(
				'context'   => 'otp_' . $purpose,
				'sensitive' => true,
				'force'     => true,
				'data'      => array( 'code' => $code ),
			)
		);

		if ( is_wp_error( $result ) ) {
			self::update( $id, array( 'status' => 'failed' ) );

			// The log holds the gateway's own error; visitors get a short one.
			return new \WP_Error( 'smsm_otp_not_sent', __( 'We could not send the code. Please try again later or use another way to log in.', 'sms-manager' ) );
		}

		if ( smsm_is_test_mode() ) {
			self::remember_test_code( $phone, $purpose, $code );
		}

		return $result;
	}

	/**
	 * Build the message.
	 *
	 * @param string $code     The code.
	 * @param string $purpose  The purpose.
	 * @param string $template The template, or empty for the one in the settings.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_message( $code, $purpose, $template = '' ) {
		$template = '' === trim( $template ) ? (string) smsm_get_login_option( 'message' ) : $template;
		$template = '' === trim( $template ) ? self::get_default_message() : $template;

		// A message without the code would be useless.
		if ( false === strpos( $template, '{code}' ) ) {
			$template .= ' {code}';
		}

		$message = strtr(
			$template,
			array(
				'{code}'      => $code,
				'{minutes}'   => (string) self::get_expiry(),
				'{site_name}' => smsm_to_plain_text( get_bloginfo( 'name' ) ),
			)
		);

		if ( 'yes' === smsm_get_login_option( 'webotp' ) ) {
			// The last line lets Chrome on Android and Safari fill the code in: "@domain #code".
			$message .= "\n\n@" . wp_parse_url( home_url(), PHP_URL_HOST ) . ' #' . $code;
		}

		/**
		 * Filter the message that carries a one-time code.
		 *
		 * @param string $message The message.
		 * @param string $code    The code.
		 * @param string $purpose The purpose.
		 *
		 * @since 2.1.0
		 */
		return (string) apply_filters( 'smsm_otp_message', $message, $code, $purpose );
	}

	/**
	 * Get the default message.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_default_message() {
		return __( '{code} is your {site_name} code. It expires in {minutes} minutes. Never share it.', 'sms-manager' );
	}

	/**
	 * Check a code. A correct code can be used once and returns a token.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose The purpose the code was requested for.
	 * @param string $code    The code the visitor entered.
	 *
	 * @since 2.1.0
	 * @return string|\WP_Error The token.
	 */
	public static function verify( $phone, $purpose, $code ) {
		global $wpdb;

		$purpose = sanitize_key( $purpose );
		$code    = preg_replace( '/\D+/', '', (string) $code );
		$now     = current_time( 'mysql', true );
		$wrong   = new \WP_Error( 'smsm_otp_wrong', __( 'That code is wrong or has expired. Check it, or ask for a new one.', 'sms-manager' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE phone_hash = %s AND purpose = %s AND status IN ('sent','ignored') ORDER BY id DESC LIMIT 1", self::table(), self::hash( $phone ), $purpose ) );

		if ( ! $row || $row->expires_at <= $now || '' === $code ) {
			return $wrong;
		}

		// Count the attempt first, in one statement, so parallel guesses cannot pass the limit.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$counted = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET attempts = attempts + 1 WHERE id = %d AND attempts < %d', self::table(), $row->id, max( 1, absint( smsm_get_login_option( 'max_attempts' ) ) ) ) );

		if ( ! $counted ) {
			return new \WP_Error( 'smsm_otp_attempts', __( 'Too many wrong codes. Ask for a new one.', 'sms-manager' ) );
		}

		if ( 'sent' !== $row->status || ! hash_equals( $row->code_hash, self::hash( $code . '|' . $phone . '|' . $purpose ) ) ) {
			return $wrong;
		}

		$token = wp_generate_password( 40, false );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'verified', token_hash = %s, expires_at = %s WHERE id = %d AND status = 'sent'", self::table(), self::hash( $token ), gmdate( 'Y-m-d H:i:s', time() + self::TOKEN_LIFETIME ), $row->id ) );

		return $claimed ? $token : $wrong;
	}

	/**
	 * Check a token without using it up.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose The purpose.
	 * @param string $token   The token.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	public static function check_token( $phone, $purpose, $token ) {
		global $wpdb;

		if ( '' === (string) $token ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE phone_hash = %s AND purpose = %s AND status = 'verified' AND token_hash = %s AND expires_at > %s LIMIT 1", self::table(), self::hash( $phone ), sanitize_key( $purpose ), self::hash( $token ), current_time( 'mysql', true ) ) );
	}

	/**
	 * Use a token. It works once.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose The purpose.
	 * @param string $token   The token.
	 *
	 * @since 2.1.0
	 * @return bool Whether the token was valid.
	 */
	public static function use_token( $phone, $purpose, $token ) {
		global $wpdb;

		if ( '' === (string) $token ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (bool) $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'used' WHERE phone_hash = %s AND purpose = %s AND status = 'verified' AND token_hash = %s AND expires_at > %s", self::table(), self::hash( $phone ), sanitize_key( $purpose ), self::hash( $token ), current_time( 'mysql', true ) ) );
	}

	/**
	 * Get how long a code is valid.
	 *
	 * @since 2.1.0
	 * @return int Minutes.
	 */
	public static function get_expiry() {
		return min( 30, max( 1, absint( smsm_get_login_option( 'expiry' ) ) ) );
	}

	/**
	 * Get how long to wait before a new code can be requested.
	 *
	 * @since 2.1.0
	 * @return int Seconds.
	 */
	public static function get_resend_delay() {
		return max( 30, absint( smsm_get_login_option( 'resend' ) ) );
	}

	/**
	 * Insert a row.
	 *
	 * @param array $data Column => value.
	 *
	 * @since 2.1.0
	 * @return int The row ID, 0 on failure.
	 */
	public static function insert( $data ) {
		global $wpdb;

		$data = array_merge(
			array(
				'created_at' => current_time( 'mysql', true ),
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + self::get_expiry() * MINUTE_IN_SECONDS ),
			),
			$data
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, no WP API.
		return $wpdb->insert( self::table(), $data ) ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Update a row.
	 *
	 * @param int   $id   The row ID.
	 * @param array $data Column => value.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected static function update( $id, $data ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Count sent codes and blocked requests, for the dashboard.
	 *
	 * @param int $days Days back from now.
	 *
	 * @since 2.1.0
	 * @return array { sent: int, verified: int, blocked: int }
	 */
	public static function get_stats( $days = 30 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i WHERE created_at >= %s GROUP BY status', self::table(), gmdate( 'Y-m-d H:i:s', time() - absint( $days ) * DAY_IN_SECONDS ) ) );
		$counts = wp_list_pluck( (array) $rows, 'total', 'status' );
		$get    = function ( $status ) use ( $counts ) {
			return isset( $counts[ $status ] ) ? (int) $counts[ $status ] : 0;
		};

		return array(
			'sent'     => $get( 'sent' ) + $get( 'verified' ) + $get( 'used' ),
			'verified' => $get( 'verified' ) + $get( 'used' ),
			'blocked'  => $get( 'blocked' ),
		);
	}

	/**
	 * Delete old rows. Runs with the daily log purge.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public static function purge() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s LIMIT 10000', self::table(), gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ) );
	}

	/**
	 * Keep the codes of test mode for the Login & OTP screen, since they are never sent and the log masks them.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $purpose The purpose.
	 * @param string $code    The code.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected static function remember_test_code( $phone, $purpose, $code ) {
		$codes   = self::get_test_codes();
		$codes[] = array(
			'phone'   => $phone,
			'purpose' => $purpose,
			'code'    => $code,
			'expires' => time() + self::get_expiry() * MINUTE_IN_SECONDS,
		);

		set_transient( 'smsm_test_codes', array_slice( $codes, -5 ), self::get_expiry() * MINUTE_IN_SECONDS );
	}

	/**
	 * Get the codes created in test mode that are still valid.
	 *
	 * @since 2.1.0
	 * @return array[] { phone, purpose, code, expires }
	 */
	public static function get_test_codes() {
		$codes = get_transient( 'smsm_test_codes' );

		return array_values(
			array_filter(
				is_array( $codes ) ? $codes : array(),
				function ( $item ) {
					return isset( $item['expires'] ) && $item['expires'] > time();
				}
			)
		);
	}
}
