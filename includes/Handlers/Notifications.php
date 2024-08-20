<?php

namespace SMSManager\Handlers;

use Twilio\Rest\Client;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifications class.
 * This class is used to handle SMS notifications with Twilio.
 *
 * @since 1.0.0
 * @package SMSManager
 */
class Notifications {
	/**
	 * Constructor.
	 */
	public function __construct() {
		// Register woocommerce order action to send SMS.
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_sms_order_actions' ) );

		// Handle woocommerce order action to send SMS.
		add_action( 'woocommerce_order_action_smsm_send_order_sms', array( __CLASS__, 'send_order_sms' ) );

		// Add action to send order SMS notification when order is completed.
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

		// Admin notification if the SMS settings are not enabled.
		if ( 'yes' !== smsm_get_settings( 'sms_is_enabled', 'no' ) ) {
			smsm_sms_manager()->flash_notice( __( 'SMS notification is not enabled. Please configure the SMS settings to send the SMS notifications.', 'sms-manager' ), 'error' );
			return;
		}

		// Send SMS notification.
		self::send_notification( $order );
	}

	/**
	 * Handle woocommerce order action to send SMS.
	 *
	 * @param \WC_Order|int $order The order object or the order ID.
	 *
	 * @since 1.0.0
	 */
	public static function send_notification( $order ) {

		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order );
		}

		var_dump( $order );
		wp_die();

		// Get the customer phone number.
		$phone = $order->get_billing_phone();

		// Get the order total.
		$total = $order->get_total();

		// Get the order status.
		$status = $order->get_status();

		// Get the order number.
		$order_number = $order->get_order_number();

		// Get the order date.
		$date = $order->get_date_created();

		// Get the order items.
		$items = $order->get_items();

		// Prepare the message.
		$message = sprintf(
			/* translators: 1: Order number, 2: Order date, 3: Order status, 4: Order total */
			__( 'Your order #%1$s has been received on %2$s and is currently %3$s. The total amount is %4$s.', 'sms-manager' ),
			$order_number,
			$date,
			$status,
			$total
		);

		// Send the SMS.
		self::send_sms( $phone, $message );
	}

	/**
	 * Send SMS notification.
	 *
	 * @param string $phone The phone number.
	 * @param string $message The message.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function send_sms( $phone, $message ) {
		// Get Twilio SID.
		$sid = smsm_get_settings( 'twilio_sid' );

		// Get Twilio token.
		$token = smsm_get_settings( 'twilio_token' );

		// Get Twilio phone number.
		$twilio_number = smsm_get_settings( 'twilio_phone_number' );

		// Initialize Twilio client.
		$client = new Client( $sid, $token );

		// Send the SMS.
		$client->messages->create(
			$phone,
			array(
				'from' => $twilio_number,
				'body' => $message,
			)
		);
	}
}
