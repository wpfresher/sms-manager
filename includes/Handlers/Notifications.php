<?php

namespace SMSManager\Handlers;

use SMSManager\Notifications\WooCommerce;
use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The 1.x notifications class.
 *
 * Kept so code written for 1.x keeps working. It no longer registers hooks: order SMS are sent by
 * Notifications\WooCommerce, numbers are formatted by Phone and messages go through Sender.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use SMSManager\Notifications\WooCommerce, SMSManager\Phone and smsm_send_sms().
 * @package SMSManager
 */
class Notifications {

	/**
	 * Send the order SMS for the order's current status.
	 *
	 * @param \WC_Order|int $order The order object or the order ID.
	 *
	 * @since 1.0.0
	 * @deprecated 2.0.0
	 * @return bool|\WP_Error|null
	 */
	public static function send_notification( $order ) {
		_deprecated_function( __METHOD__, '2.0.0', 'SMSManager\Notifications\WooCommerce::send_order_sms()' );

		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order );
		if ( ! $order instanceof \WC_Order ) {
			return null;
		}

		$result = WooCommerce::send_order_sms( $order, $order->get_status(), 'customer', true );

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Send an SMS now.
	 *
	 * @param string $to The phone number.
	 * @param string $message The message.
	 *
	 * @since 1.0.0
	 * @deprecated 2.0.0
	 * @return bool|\WP_Error
	 */
	public static function send_sms( $to, $message ) {
		_deprecated_function( __METHOD__, '2.0.0', 'smsm_send_sms()' );

		$result = smsm_send_sms( $to, $message, array( 'immediate' => true ) );

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Format a phone number to E.164.
	 *
	 * @param string $phone_number Phone number.
	 * @param string $country Country code.
	 *
	 * @since 1.0.0
	 * @deprecated 2.0.0
	 * @return string
	 */
	public static function format_phone_number( $phone_number, $country ) {
		_deprecated_function( __METHOD__, '2.0.0', 'smsm_format_phone_number()' );

		return Phone::format( $phone_number, $country );
	}

	/**
	 * Get a country calling code.
	 *
	 * @param string $country Country code.
	 *
	 * @since 1.0.0
	 * @deprecated 2.0.0
	 * @return string
	 */
	public static function get_country_calling_code( $country ) {
		_deprecated_function( __METHOD__, '2.0.0', 'SMSManager\Phone::get_calling_code()' );

		return Phone::get_calling_code( $country );
	}
}
