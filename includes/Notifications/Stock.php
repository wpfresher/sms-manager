<?php

namespace SMSManager\Notifications;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * WooCommerce stock alerts: an SMS to the admins when a product is low in stock or out of stock.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class Stock extends Alerts {

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( 'woocommerce_low_stock', array( __CLASS__, 'on_low_stock' ), 20 );
		add_action( 'woocommerce_no_stock', array( __CLASS__, 'on_no_stock' ), 20 );
	}

	/**
	 * Get the alerts.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_alerts() {
		return array(
			'low_stock'    => array(
				'label'       => __( 'Low stock', 'sms-manager' ),
				'description' => __( 'When an order takes a product down to its low stock threshold.', 'sms-manager' ),
				'template'    => __( 'Low stock: {product_name} has {stock_quantity} left.', 'sms-manager' ),
				'to_admin'    => true,
			),
			'out_of_stock' => array(
				'label'       => __( 'Out of stock', 'sms-manager' ),
				'description' => __( 'When an order takes the last of a product.', 'sms-manager' ),
				'template'    => __( 'Out of stock: {product_name}.', 'sms-manager' ),
				'to_admin'    => true,
			),
		);
	}

	/**
	 * Get the merge tags.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_merge_tags() {
		return array(
			'{product_name}'   => __( 'Product name, with the variation', 'sms-manager' ),
			'{product_sku}'    => __( 'SKU', 'sms-manager' ),
			'{stock_quantity}' => __( 'Number left in stock', 'sms-manager' ),
			'{product_url}'    => __( 'Link to the product', 'sms-manager' ),
			'{site_name}'      => __( 'Store name', 'sms-manager' ),
			'{site_url}'       => __( 'Store URL', 'sms-manager' ),
		);
	}

	/**
	 * A product is low in stock.
	 *
	 * @param \WC_Product $product The product.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function on_low_stock( $product ) {
		self::alert( 'low_stock', $product );
	}

	/**
	 * A product is out of stock.
	 *
	 * @param \WC_Product $product The product.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function on_no_stock( $product ) {
		self::alert( 'out_of_stock', $product );
	}

	/**
	 * Send a stock alert.
	 *
	 * WooCommerce repeats its stock action on every order below the threshold, so a product sends
	 * each alert once a day at most.
	 *
	 * @param string      $id      The alert ID.
	 * @param \WC_Product $product The product.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	protected static function alert( $id, $product ) {
		if ( ! $product instanceof \WC_Product || ! self::is_on( $id ) ) {
			return;
		}

		$key = 'smsm_stock_' . $id . '_' . $product->get_id();
		if ( get_transient( $key ) ) {
			return;
		}

		$message = self::render(
			$id,
			array(
				'{product_name}'   => smsm_to_plain_text( $product->get_name() ),
				'{product_sku}'    => $product->get_sku(),
				'{stock_quantity}' => (string) wc_stock_amount( $product->get_stock_quantity() ),
				'{product_url}'    => $product->get_permalink(),
			),
			$product
		);

		if ( self::send_to_admins( $id, $message, 'product', $product->get_id() ) > 0 ) {
			/**
			 * Filter how long a product waits before it sends the same stock alert again.
			 *
			 * @param int         $seconds Seconds. Default one day. 0 sends every alert.
			 * @param \WC_Product $product The product.
			 *
			 * @since 2.2.0
			 */
			$wait = (int) apply_filters( 'smsm_stock_alert_interval', DAY_IN_SECONDS, $product );

			if ( $wait > 0 ) {
				set_transient( $key, 1, $wait );
			}
		}
	}
}
