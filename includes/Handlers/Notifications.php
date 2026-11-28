<?php

namespace SMSManager\Handlers;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifications class.
 * This class is used to sending SMS notifications with Twilio.
 *
 * @since 1.0.0
 * @package SMSManager
 */
class Notifications {
	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register woocommerce order action to send SMS notification.
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_sms_order_actions' ) );

		// Handle woocommerce order action to send SMS notification.
		add_action( 'woocommerce_order_action_smsm_send_order_sms', array( __CLASS__, 'send_order_sms' ) );

		// Add action to send order SMS notification when order status is completed.
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'send_notification' ), PHP_INT_MAX );
	}

	/**
	 * Register woocommerce order action to send SMS.
	 *
	 * @param array $actions The order actions.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public static function add_sms_order_actions( $actions ) {
		$actions['smsm_send_order_sms'] = __( 'Send order SMS to customer', 'sms-manager' );

		return $actions;
	}

	/**
	 * Send SMS notification when order action is triggered.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function send_order_sms( $order ) {

		// Return & display admin notice if the SMS settings are not enabled.
		if ( 'yes' !== smsm_get_settings( 'sms_is_enabled', 'no' ) ) {
			sms_manager()->flash_notice( __( 'SMS notification is not enabled. Please configure the SMS settings to send the SMS notifications.', 'sms-manager' ), 'error' );
			return;
		}

		// Send SMS notification.
		$result = self::send_notification( $order );

		if ( is_wp_error( $result ) ) {
			sms_manager()->flash_notice(
				sprintf(
					/* translators: 1: error message */
					__( 'SMS was not sent: %s', 'sms-manager' ),
					$result->get_error_message()
				),
				'error'
			);
		} elseif ( true === $result ) {
			sms_manager()->flash_notice( __( 'SMS sent to the customer.', 'sms-manager' ) );
		}
	}

	/**
	 * Handle woocommerce order action to send SMS.
	 *
	 * @param \WC_Order|int $order The order object or the order ID.
	 *
	 * @since 1.0.0
	 * @return bool|\WP_Error|null True when sent, WP_Error on failure, null when SMS is disabled or the order is missing.
	 */
	public static function send_notification( $order ) {

		// Return if the SMS settings are not enabled.
		if ( 'yes' !== smsm_get_settings( 'sms_is_enabled', 'no' ) ) {
			return null;
		}

		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof \WC_Order ) {
			return null;
		}

		// Get the customer phone number and country.
		$customer_phone   = $order->get_billing_phone();
		$customer_country = $order->get_billing_country();

		// Get the SMS content.
		$content = smsm_get_settings( 'text_message', smsm_get_default_message() );

		if ( empty( $customer_phone ) ) {
			return new \WP_Error( 'smsm_missing_phone', __( 'The order has no billing phone number.', 'sms-manager' ) );
		}

		if ( empty( $content ) ) {
			return new \WP_Error( 'smsm_missing_message', __( 'The SMS message is empty.', 'sms-manager' ) );
		}

		// Format the phone number.
		$to = self::format_phone_number( $customer_phone, $customer_country );

		// Get the order date.
		$date_created = $order->get_date_created();
		$date         = $date_created ? wc_format_datetime( $date_created, wc_date_format() . ' ' . wc_time_format() ) : '';

		// Replacements for the available content placeholders.
		$replacements = apply_filters(
			'smsm_order_sms_replacements',
			array(
				'{order_number}'       => $order->get_order_number(),
				'{order_status}'       => wc_get_order_status_name( $order->get_status() ),
				'{order_total}'        => self::to_plain_text( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
				'{total_amount}'       => $order->get_total(),
				'{order_date}'         => $date,
				'{billing_first_name}' => $order->get_billing_first_name(),
				'{billing_last_name}'  => $order->get_billing_last_name(),
				'{site_name}'          => self::to_plain_text( get_bloginfo( 'name' ) ),
			),
			$order
		);

		// Replace the placeholders. SMS is plain text, so strip any markup.
		$message = self::to_plain_text( str_replace( array_keys( $replacements ), array_values( $replacements ), $content ) );

		/**
		 * Filter the order SMS message before it is sent.
		 *
		 * @param string    $message The message.
		 * @param \WC_Order $order   The order.
		 *
		 * @since 1.4.0
		 */
		$message = apply_filters( 'smsm_order_sms_message', $message, $order );

		// Send the SMS.
		$result = self::send_sms( $to, $message );

		// Based on the result add a note to the order.
		if ( is_wp_error( $result ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: error message */
					__( 'Failed to send SMS notification. Error: %s', 'sms-manager' ),
					esc_html( $result->get_error_message() )
				)
			);
		} else {
			$order->add_order_note(
				sprintf(
					/* translators: 1: customer phone number */
					__( 'SMS notification sent successfully. Customer phone number: %s', 'sms-manager' ),
					esc_html( $to )
				)
			);
		}

		return $result;
	}

	/**
	 * Convert a string to plain SMS text.
	 *
	 * @param string $text The text.
	 *
	 * @since 1.4.0
	 * @return string
	 */
	protected static function to_plain_text( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		// Non-breaking spaces (e.g. from wc_price) would force Unicode encoding and shorter SMS segments.
		return trim( str_replace( array( "\xC2\xA0", "\xE2\x80\xAF" ), ' ', $text ) );
	}

	/**
	 * Send SMS notification.
	 *
	 * @param string $to The phone number.
	 * @param string $message The message.
	 *
	 * @since 1.0.0
	 * @return bool|\WP_Error
	 */
	public static function send_sms( $to, $message ) {
		// Get Twilio SID, auth token and phone number.
		$twilio_sid    = smsm_get_settings( 'twilio_sid' );
		$twilio_token  = smsm_decrypt( smsm_get_settings( 'twilio_token', '' ) );
		$twilio_number = smsm_get_settings( 'twilio_phone_number' );

		// If any of the required fields are empty return.
		if ( empty( $twilio_sid ) || empty( $twilio_token ) || empty( $twilio_number ) ) {
			return new \WP_Error( 'twilio_error', __( 'Twilio settings are not configured properly.', 'sms-manager' ) );
		}

		// Twilio API URL.
		$url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $twilio_sid ) . '/Messages.json';

		// Body for the POST request.
		$body = array(
			'From' => $twilio_number,
			'To'   => $to,
			'Body' => $message,
		);

		// Authentication.
		$auth = base64_encode( $twilio_sid . ':' . $twilio_token ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		// Twilio API arguments.
		$args = array(
			'timeout' => 15,
			'body'    => $body,
			'headers' => array(
				'Authorization' => 'Basic ' . $auth,
			),
		);

		// Send the POST request.
		$response = wp_remote_post( $url, $args );

		// If there is an error return the error.
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// Get the response code.
		$response_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 201 !== $response_code ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( is_array( $data ) && ! empty( $data['message'] ) ) {
				return new \WP_Error(
					'twilio-error',
					sprintf(
						/* translators: 1: Twilio error message, 2: Twilio error code */
						__( 'Twilio returned an error: %1$s (code %2$s)', 'sms-manager' ),
						sanitize_text_field( $data['message'] ),
						isset( $data['code'] ) ? sanitize_text_field( (string) $data['code'] ) : $response_code
					)
				);
			}

			return new \WP_Error(
				'twilio-error',
				sprintf( /* translators: 1: response code */
					__( 'Failed to send SMS notification. Twilio API returned an error with response code: %s', 'sms-manager' ),
					esc_html( $response_code )
				)
			);
		}

		return true;
	}

	/**
	 * Format a phone number to the international E.164 format.
	 *
	 * Removes spaces, dashes, brackets and dots, converts a leading 00 to +, and
	 * removes the national trunk prefix 0 before adding the country calling code.
	 *
	 * @param string $phone_number Phone number.
	 * @param string $country Country code.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function format_phone_number( $phone_number, $country ) {
		$phone_number = trim( (string) $phone_number );
		$has_plus     = 0 === strpos( $phone_number, '+' );
		$digits       = preg_replace( '/\D+/', '', $phone_number );

		if ( '' === $digits ) {
			$formatted = '';
		} elseif ( $has_plus ) {
			$formatted = '+' . $digits;
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$formatted = '+' . substr( $digits, 2 );
		} else {
			$country_code = self::get_country_calling_code( (string) $country );

			if ( empty( $country_code ) ) {
				$formatted = $digits;
			} else {
				// Italy, San Marino and Vatican City keep the leading zero in international format.
				$national  = in_array( strtoupper( (string) $country ), array( 'IT', 'SM', 'VA' ), true ) ? $digits : ltrim( $digits, '0' );
				$formatted = '+' . $country_code . $national;
			}
		}

		/**
		 * Filter the formatted phone number.
		 *
		 * @param string $formatted    The formatted phone number.
		 * @param string $phone_number The original phone number.
		 * @param string $country      The country code.
		 *
		 * @since 1.4.0
		 */
		return apply_filters( 'smsm_formatted_phone_number', $formatted, $phone_number, $country );
	}

	/**
	 * Get country calling code.
	 *
	 * @param string $country Country code.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_country_calling_code( $country ) {
		$country = strtoupper( $country );
		$code    = array(
			'AC' => '247',
			'AD' => '376',
			'AE' => '971',
			'AF' => '93',
			'AG' => '1268',
			'AI' => '1264',
			'AL' => '355',
			'AM' => '374',
			'AO' => '244',
			'AQ' => '672',
			'AR' => '54',
			'AS' => '1684',
			'AT' => '43',
			'AU' => '61',
			'AW' => '297',
			'AX' => '358',
			'AZ' => '994',
			'BA' => '387',
			'BB' => '1246',
			'BD' => '880',
			'BE' => '32',
			'BF' => '226',
			'BG' => '359',
			'BH' => '973',
			'BI' => '257',
			'BJ' => '229',
			'BL' => '590',
			'BM' => '1441',
			'BN' => '673',
			'BO' => '591',
			'BQ' => '599',
			'BR' => '55',
			'BS' => '1242',
			'BT' => '975',
			'BW' => '267',
			'BY' => '375',
			'BZ' => '501',
			'CA' => '1',
			'CC' => '61',
			'CD' => '243',
			'CF' => '236',
			'CG' => '242',
			'CH' => '41',
			'CI' => '225',
			'CK' => '682',
			'CL' => '56',
			'CM' => '237',
			'CN' => '86',
			'CO' => '57',
			'CR' => '506',
			'CU' => '53',
			'CV' => '238',
			'CW' => '599',
			'CX' => '61',
			'CY' => '357',
			'CZ' => '420',
			'DE' => '49',
			'DJ' => '253',
			'DK' => '45',
			'DM' => '1767',
			'DO' => '1809',
			'DZ' => '213',
			'EC' => '593',
			'EE' => '372',
			'EG' => '20',
			'EH' => '212',
			'ER' => '291',
			'ES' => '34',
			'ET' => '251',
			'EU' => '388',
			'FI' => '358',
			'FJ' => '679',
			'FK' => '500',
			'FM' => '691',
			'FO' => '298',
			'FR' => '33',
			'GA' => '241',
			'GB' => '44',
			'GD' => '1473',
			'GE' => '995',
			'GF' => '594',
			'GG' => '44',
			'GH' => '233',
			'GI' => '350',
			'GL' => '299',
			'GM' => '220',
			'GN' => '224',
			'GP' => '590',
			'GQ' => '240',
			'GR' => '30',
			'GT' => '502',
			'GU' => '1671',
			'GW' => '245',
			'GY' => '592',
			'HK' => '852',
			'HN' => '504',
			'HR' => '385',
			'HT' => '509',
			'HU' => '36',
			'ID' => '62',
			'IE' => '353',
			'IL' => '972',
			'IM' => '44',
			'IN' => '91',
			'IO' => '246',
			'IQ' => '964',
			'IR' => '98',
			'IS' => '354',
			'IT' => '39',
			'JE' => '44',
			'JM' => '1',
			'JO' => '962',
			'JP' => '81',
			'KE' => '254',
			'KG' => '996',
			'KH' => '855',
			'KI' => '686',
			'KM' => '269',
			'KN' => '1869',
			'KP' => '850',
			'KR' => '82',
			'KW' => '965',
			'KY' => '1345',
			'KZ' => '7',
			'LA' => '856',
			'LB' => '961',
			'LC' => '1758',
			'LI' => '423',
			'LK' => '94',
			'LR' => '231',
			'LS' => '266',
			'LT' => '370',
			'LU' => '352',
			'LV' => '371',
			'LY' => '218',
			'MA' => '212',
			'MC' => '377',
			'MD' => '373',
			'ME' => '382',
			'MF' => '590',
			'MG' => '261',
			'MH' => '692',
			'MK' => '389',
			'ML' => '223',
			'MM' => '95',
			'MN' => '976',
			'MO' => '853',
			'MP' => '1670',
			'MQ' => '596',
			'MR' => '222',
			'MS' => '1664',
			'MT' => '356',
			'MU' => '230',
			'MV' => '960',
			'MW' => '265',
			'MX' => '52',
			'MY' => '60',
			'MZ' => '258',
			'NA' => '264',
			'NC' => '687',
			'NE' => '227',
			'NF' => '672',
			'NG' => '234',
			'NI' => '505',
			'NL' => '31',
			'NO' => '47',
			'NP' => '977',
			'NR' => '674',
			'NU' => '683',
			'NZ' => '64',
			'OM' => '968',
			'PA' => '507',
			'PE' => '51',
			'PF' => '689',
			'PG' => '675',
			'PH' => '63',
			'PK' => '92',
			'PL' => '48',
			'PM' => '508',
			'PR' => '1787',
			'PS' => '970',
			'PT' => '351',
			'PW' => '680',
			'PY' => '595',
			'QA' => '974',
			'QN' => '374',
			'QS' => '252',
			'QY' => '90',
			'RE' => '262',
			'RO' => '40',
			'RS' => '381',
			'RU' => '7',
			'RW' => '250',
			'SA' => '966',
			'SB' => '677',
			'SC' => '248',
			'SD' => '249',
			'SE' => '46',
			'SG' => '65',
			'SH' => '290',
			'SI' => '386',
			'SJ' => '47',
			'SK' => '421',
			'SL' => '232',
			'SM' => '378',
			'SN' => '221',
			'SO' => '252',
			'SR' => '597',
			'SS' => '211',
			'ST' => '239',
			'SV' => '503',
			'SX' => '1721',
			'SY' => '963',
			'SZ' => '268',
			'TA' => '290',
			'TC' => '1649',
			'TD' => '235',
			'TG' => '228',
			'TH' => '66',
			'TJ' => '992',
			'TK' => '690',
			'TL' => '670',
			'TM' => '993',
			'TN' => '216',
			'TO' => '676',
			'TR' => '90',
			'TT' => '1868',
			'TV' => '688',
			'TW' => '886',
			'TZ' => '255',
			'UA' => '380',
			'UG' => '256',
			'UK' => '44',
			'US' => '1',
			'UY' => '598',
			'UZ' => '998',
			'VA' => '39',
			'VC' => '1784',
			'VE' => '58',
			'VG' => '1284',
			'VI' => '1340',
			'VN' => '84',
			'VU' => '678',
			'WF' => '681',
			'WS' => '685',
			'XC' => '991',
			'XD' => '888',
			'XG' => '881',
			'XL' => '883',
			'XN' => '857',
			'XP' => '878',
			'XR' => '979',
			'XS' => '808',
			'XT' => '800',
			'XV' => '882',
			'YE' => '967',
			'YT' => '262',
			'ZA' => '27',
			'ZM' => '260',
			'ZW' => '263',
		);

		return isset( $code[ $country ] ) ? $code[ $country ] : '';
	}
}
