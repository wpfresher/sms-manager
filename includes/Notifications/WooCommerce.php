<?php

namespace SMSManager\Notifications;

use SMSManager\Logs;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * WooCommerce order SMS: one template per order status for the customer and for the store admins,
 * plus an SMS when a customer note is added to an order.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class WooCommerce {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
		add_action( 'woocommerce_new_customer_note', array( __CLASS__, 'on_customer_note' ), 20 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_order_action' ) );
		add_action( 'woocommerce_order_action_smsm_send_order_sms', array( __CLASS__, 'handle_order_action' ) );
		add_action( 'smsm_message_sent', array( __CLASS__, 'add_sent_note' ), 10, 2 );
		add_action( 'smsm_message_failed', array( __CLASS__, 'add_failed_note' ), 10, 2 );
		add_action( 'smsm_delivery_status_updated', array( __CLASS__, 'add_undelivered_note' ), 10, 4 );
	}

	/**
	 * Get the order statuses SMS can be sent for, including custom statuses.
	 *
	 * @since 2.0.0
	 * @return array Status without the wc- prefix => label.
	 */
	public static function get_statuses() {
		$statuses = array();

		foreach ( wc_get_order_statuses() as $key => $label ) {
			$short              = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
			$statuses[ $short ] = $label;
		}

		// Drafts are created by the block checkout before the customer pays; never text them.
		unset( $statuses['checkout-draft'] );

		return $statuses;
	}

	/**
	 * Get the default customer template for a status.
	 *
	 * @param string $status The status.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_default_template( $status ) {
		switch ( $status ) {
			case 'pending':
				return __( 'Hi {billing_first_name}, we received order #{order_number}. It is waiting for payment.', 'sms-manager' );
			case 'processing':
				return __( 'Hi {billing_first_name}, thank you for order #{order_number} ({order_total}). We are getting it ready.', 'sms-manager' );
			case 'on-hold':
				return __( 'Hi {billing_first_name}, order #{order_number} is on hold. We will be in touch soon.', 'sms-manager' );
			case 'completed':
				return smsm_get_default_message();
			case 'cancelled':
				return __( 'Order #{order_number} from {site_name} has been cancelled.', 'sms-manager' );
			case 'refunded':
				return __( 'Order #{order_number} from {site_name} has been refunded.', 'sms-manager' );
			case 'failed':
				return __( 'Payment for order #{order_number} failed. Please try again or contact {site_name}.', 'sms-manager' );
			default:
				return __( 'Your order #{order_number} from {site_name} is now {order_status}.', 'sms-manager' );
		}
	}

	/**
	 * Get the default admin template for a status.
	 *
	 * @param string $status The status.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_default_admin_template( $status ) {
		if ( 'processing' === $status || 'on-hold' === $status ) {
			return __( 'New order #{order_number} from {billing_first_name} {billing_last_name}: {order_total}.', 'sms-manager' );
		}

		return __( 'Order #{order_number} is now {order_status}.', 'sms-manager' );
	}

	/**
	 * Get the default customer note template.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_default_note_template() {
		return __( 'Update on order #{order_number}: {customer_note}', 'sms-manager' );
	}

	/**
	 * Get the settings of one notification, with defaults.
	 *
	 * @param string $recipient customer or admin.
	 * @param string $status    The order status.
	 *
	 * @since 2.0.0
	 * @return array { enabled: yes|no, template: string }
	 */
	public static function get_notification( $recipient, $status ) {
		$settings = smsm_get_notification_settings();
		$saved    = isset( $settings[ $recipient ][ $status ] ) && is_array( $settings[ $recipient ][ $status ] ) ? $settings[ $recipient ][ $status ] : array();

		return wp_parse_args(
			$saved,
			array(
				'enabled'  => 'no',
				'template' => 'admin' === $recipient ? self::get_default_admin_template( $status ) : self::get_default_template( $status ),
			)
		);
	}

	/**
	 * Get the merge tags available in order messages.
	 *
	 * @since 2.0.0
	 * @return array Tag => description.
	 */
	public static function get_merge_tags() {
		/**
		 * Filter the merge tags shown in the template editor. Add the value with `smsm_order_sms_replacements`.
		 *
		 * @param array $tags Tag => description.
		 *
		 * @since 2.0.0
		 */
		return apply_filters(
			'smsm_merge_tags',
			array(
				'{order_number}'       => __( 'Order number', 'sms-manager' ),
				'{order_status}'       => __( 'Order status', 'sms-manager' ),
				'{order_total}'        => __( 'Total with currency', 'sms-manager' ),
				'{total_amount}'       => __( 'Total without currency', 'sms-manager' ),
				'{order_date}'         => __( 'Order date', 'sms-manager' ),
				'{billing_first_name}' => __( 'First name', 'sms-manager' ),
				'{billing_last_name}'  => __( 'Last name', 'sms-manager' ),
				'{billing_phone}'      => __( 'Billing phone', 'sms-manager' ),
				'{payment_method}'     => __( 'Payment method', 'sms-manager' ),
				'{shipping_method}'    => __( 'Shipping method', 'sms-manager' ),
				'{order_items_count}'  => __( 'Number of items', 'sms-manager' ),
				'{customer_note}'      => __( 'Customer note (note SMS only)', 'sms-manager' ),
				'{view_order_url}'     => __( 'Link to the order in My Account', 'sms-manager' ),
				'{site_name}'          => __( 'Store name', 'sms-manager' ),
				'{site_url}'           => __( 'Store URL', 'sms-manager' ),
			)
		);
	}

	/**
	 * Get the merge tag values for an order.
	 *
	 * @param \WC_Order $order The order.
	 * @param array     $extra Extra tag => value pairs.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function get_replacements( $order, $extra = array() ) {
		$date_created = $order->get_date_created();

		$replacements = array_merge(
			array(
				'{order_number}'       => $order->get_order_number(),
				'{order_status}'       => wc_get_order_status_name( $order->get_status() ),
				'{order_total}'        => smsm_to_plain_text( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
				'{total_amount}'       => $order->get_total(),
				'{order_date}'         => $date_created ? wc_format_datetime( $date_created, wc_date_format() . ' ' . wc_time_format() ) : '',
				'{billing_first_name}' => $order->get_billing_first_name(),
				'{billing_last_name}'  => $order->get_billing_last_name(),
				'{billing_phone}'      => $order->get_billing_phone(),
				'{payment_method}'     => $order->get_payment_method_title(),
				'{shipping_method}'    => $order->get_shipping_method(),
				'{order_items_count}'  => $order->get_item_count(),
				'{customer_note}'      => '',
				'{view_order_url}'     => $order->get_customer_id() ? $order->get_view_order_url() : '',
				'{site_name}'          => smsm_to_plain_text( get_bloginfo( 'name' ) ),
				'{site_url}'           => home_url( '/' ),
			),
			$extra
		);

		/**
		 * Filter the merge tag values of an order SMS.
		 *
		 * @param array     $replacements Tag => value.
		 * @param \WC_Order $order        The order.
		 *
		 * @since 1.4.0
		 */
		return apply_filters( 'smsm_order_sms_replacements', $replacements, $order );
	}

	/**
	 * Build the message from a template.
	 *
	 * @param string    $template The template.
	 * @param \WC_Order $order    The order.
	 * @param array     $extra    Extra tag => value pairs.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function render( $template, $order, $extra = array() ) {
		$replacements = self::get_replacements( $order, $extra );
		$message      = smsm_to_plain_text( str_replace( array_keys( $replacements ), array_map( 'strval', array_values( $replacements ) ), (string) $template ) );

		/**
		 * Filter the order SMS message before it is sent.
		 *
		 * @param string    $message The message.
		 * @param \WC_Order $order   The order.
		 *
		 * @since 1.4.0
		 */
		return (string) apply_filters( 'smsm_order_sms_message', $message, $order );
	}

	/**
	 * Get the store admin numbers that receive admin SMS.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	public static function get_admin_phones() {
		$settings = smsm_get_notification_settings();
		$phones   = isset( $settings['admin_phones'] ) ? (string) $settings['admin_phones'] : '';
		$phones   = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', $phones ) ) );

		return array_values( array_unique( $phones ) );
	}

	/**
	 * Send the SMS for a status change.
	 *
	 * @param int       $order_id The order ID.
	 * @param string    $from     The old status.
	 * @param string    $to       The new status.
	 * @param \WC_Order $order    The order.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function on_status_changed( $order_id, $from, $to, $order = null ) {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order || ! smsm_is_enabled() ) {
			return;
		}

		self::send_order_sms( $order, $to, 'customer' );
		self::send_order_sms( $order, $to, 'admin' );
	}

	/**
	 * Send the SMS when a customer note is added.
	 *
	 * @param array $args { order_id: int, customer_note: string }.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function on_customer_note( $args ) {
		$settings = smsm_get_notification_settings();
		$note     = isset( $settings['customer_note'] ) && is_array( $settings['customer_note'] ) ? $settings['customer_note'] : array();

		if ( ! smsm_is_enabled() || empty( $note['enabled'] ) || 'yes' !== $note['enabled'] || empty( $args['order_id'] ) ) {
			return;
		}

		$order = wc_get_order( $args['order_id'] );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		if ( \SMSManager\Checkout::has_declined( $order ) ) {
			return;
		}

		$template = ! empty( $note['template'] ) ? $note['template'] : self::get_default_note_template();
		$message  = self::render( $template, $order, array( '{customer_note}' => isset( $args['customer_note'] ) ? smsm_to_plain_text( $args['customer_note'] ) : '' ) );

		self::send_to_customer( $order, $message, 'order_note', '' );
	}

	/**
	 * Send the SMS of a status to the customer or to the store admins.
	 *
	 * @param \WC_Order $order     The order.
	 * @param string    $status    The order status, without wc-.
	 * @param string    $recipient customer or admin.
	 * @param bool      $force     Send even when the notification is turned off, now (used by the order action).
	 *
	 * @since 2.0.0
	 * @return int|\WP_Error|null The log ID, an error, or null when nothing was sent.
	 */
	public static function send_order_sms( $order, $status, $recipient = 'customer', $force = false ) {
		$notification = self::get_notification( $recipient, $status );

		if ( ! $force && 'yes' !== $notification['enabled'] ) {
			return null;
		}

		// The customer did not agree to SMS at checkout. SMS sent by hand still work.
		if ( ! $force && 'customer' === $recipient && \SMSManager\Checkout::has_declined( $order ) ) {
			return null;
		}

		/**
		 * Filter the template used for an order SMS. Pro uses it for conditional rules.
		 *
		 * @param string    $template  The template.
		 * @param \WC_Order $order     The order.
		 * @param string    $status    The order status.
		 * @param string    $recipient customer or admin.
		 *
		 * @since 2.0.0
		 */
		$template = (string) apply_filters( 'smsm_order_sms_template', $notification['template'], $order, $status, $recipient );

		if ( '' === trim( $template ) ) {
			return null;
		}

		$message = self::render( $template, $order );

		if ( 'admin' === $recipient ) {
			$result = null;
			foreach ( self::get_admin_phones() as $phone ) {
				$result = smsm_send_sms(
					$phone,
					$message,
					array(
						'country'     => WC()->countries ? WC()->countries->get_base_country() : '',
						'context'     => 'admin_' . $status,
						'object_type' => 'order',
						'object_id'   => $order->get_id(),
						'dedupe_key'  => 'order:' . $order->get_id() . ':' . $status . ':admin:' . $phone,
					)
				);
			}

			return $result;
		}

		return self::send_to_customer( $order, $message, 'order_' . $status, $force ? '' : $status, $force );
	}

	/**
	 * Send a message to the order's customer.
	 *
	 * @param \WC_Order $order     The order.
	 * @param string    $message   The message.
	 * @param string    $context   The log context.
	 * @param string    $dedupe    Status used in the dedupe key; empty for no dedupe.
	 * @param bool      $immediate Send now.
	 *
	 * @since 2.0.0
	 * @return int|\WP_Error
	 */
	public static function send_to_customer( $order, $message, $context, $dedupe = '', $immediate = false ) {
		$phone   = $order->get_billing_phone();
		$country = $order->get_billing_country();

		if ( '' === $phone && method_exists( $order, 'get_shipping_phone' ) ) {
			$phone   = $order->get_shipping_phone();
			$country = $order->get_shipping_country() ? $order->get_shipping_country() : $country;
		}

		if ( '' === trim( (string) $phone ) ) {
			$error = new \WP_Error( 'smsm_missing_phone', __( 'The order has no billing phone number.', 'sms-manager' ) );
			$order->add_order_note( esc_html( $error->get_error_message() ) );

			return $error;
		}

		$result = smsm_send_sms(
			$phone,
			$message,
			array(
				'country'     => $country,
				'context'     => $context,
				'object_type' => 'order',
				'object_id'   => $order->get_id(),
				'dedupe_key'  => '' === $dedupe ? '' : 'order:' . $order->get_id() . ':' . $dedupe . ':customer',
				'immediate'   => $immediate,
				'force'       => $immediate,
			)
		);

		// Send failures add their note through smsm_message_failed; these are rejected before sending.
		if ( is_wp_error( $result ) && in_array( $result->get_error_code(), array( 'smsm_invalid_phone', 'smsm_empty_message' ), true ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: error message */
					esc_html__( 'SMS not sent: %s', 'sms-manager' ),
					esc_html( $result->get_error_message() )
				)
			);
		}

		return $result;
	}

	/**
	 * Add the manual send action to the order actions.
	 *
	 * @param array $actions The order actions.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function add_order_action( $actions ) {
		$actions['smsm_send_order_sms'] = __( 'Send order SMS to customer', 'sms-manager' );

		return $actions;
	}

	/**
	 * Send the template of the order's current status from the order actions.
	 *
	 * @param \WC_Order $order The order.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function handle_order_action( $order ) {
		$result = self::send_order_sms( $order, $order->get_status(), 'customer', true );

		if ( is_wp_error( $result ) ) {
			sms_manager()->flash_notice(
				sprintf(
					/* translators: %s: error message */
					__( 'SMS was not sent: %s', 'sms-manager' ),
					$result->get_error_message()
				),
				'error'
			);
		} elseif ( $result ) {
			sms_manager()->flash_notice( __( 'SMS sent to the customer.', 'sms-manager' ) );
		}
	}

	/**
	 * Add an order note when an order SMS is sent.
	 *
	 * @param int                          $log_id  The log ID.
	 * @param \SMSManager\Gateways\Gateway $gateway The gateway.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function add_sent_note( $log_id, $gateway ) {
		$row   = Logs::get( $log_id );
		$order = $row && 'order' === $row->object_type ? wc_get_order( $row->object_id ) : null;

		if ( $order instanceof \WC_Order ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: phone number, 2: gateway name */
					esc_html__( 'SMS sent to %1$s via %2$s.', 'sms-manager' ),
					esc_html( $row->recipient ),
					esc_html( $gateway->get_name() )
				)
			);
		}
	}

	/**
	 * Add an order note when the gateway reports that an order SMS was not delivered.
	 *
	 * @param int                          $log_id  The log ID.
	 * @param string                       $status  delivered or failed.
	 * @param \SMSManager\Gateways\Gateway $gateway The gateway.
	 * @param string                       $error   The error.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function add_undelivered_note( $log_id, $status, $gateway, $error ) {
		if ( 'failed' === $status ) {
			self::add_failed_note( $log_id, $error );
		}
	}

	/**
	 * Add an order note when an order SMS failed.
	 *
	 * @param int    $log_id The log ID.
	 * @param string $error  The error.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function add_failed_note( $log_id, $error ) {
		$row   = Logs::get( $log_id );
		$order = $row && 'order' === $row->object_type ? wc_get_order( $row->object_id ) : null;

		if ( $order instanceof \WC_Order ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: phone number, 2: error message */
					esc_html__( 'SMS to %1$s failed: %2$s', 'sms-manager' ),
					esc_html( $row->recipient ),
					esc_html( $error )
				)
			);
		}
	}
}
