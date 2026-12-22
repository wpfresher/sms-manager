<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * SMS consent and phone validation at checkout, for the block and the classic checkout.
 *
 * The answer is stored on the order. With the checkbox turned on, order SMS go only to customers who
 * ticked it. Orders without an answer, such as orders made in the admin, are not affected.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Checkout {

	/**
	 * Order meta key of the answer: yes or no.
	 *
	 * @var string
	 * @since 2.1.0
	 */
	const META_KEY = '_smsm_sms_optin';

	/**
	 * Field ID in the block checkout.
	 *
	 * @var string
	 * @since 2.1.0
	 */
	const FIELD_ID = 'sms-manager/sms-optin';

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		if ( 'yes' === smsm_get_option( 'checkout_optin' ) ) {
			if ( did_action( 'woocommerce_init' ) ) {
				self::register_block_field();
			} else {
				add_action( 'woocommerce_init', array( __CLASS__, 'register_block_field' ) );
			}

			add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'print_field' ) );
			add_action( 'woocommerce_checkout_create_order', array( $this, 'save_classic' ) );
			add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'save_block' ), 5 );
		}

		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'show_in_admin' ) );

		if ( 'yes' === smsm_get_option( 'checkout_validate' ) ) {
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_classic' ), 10, 2 );
			add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_block' ), 10, 2 );
		}
	}

	/**
	 * Get the checkbox label.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_label() {
		$label = trim( (string) smsm_get_option( 'checkout_label' ) );

		return '' === $label ? self::get_default_label() : $label;
	}

	/**
	 * Get the default checkbox label.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public static function get_default_label() {
		return __( 'Text me updates about this order', 'sms-manager' );
	}

	/**
	 * Whether the customer of an order left the checkbox empty.
	 *
	 * @param \WC_Order $order The order.
	 *
	 * @since 2.1.0
	 * @return bool
	 */
	public static function has_declined( $order ) {
		return 'yes' === smsm_get_option( 'checkout_optin' ) && 'no' === $order->get_meta( self::META_KEY );
	}

	/**
	 * Register the checkbox of the block checkout.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public static function register_block_field() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => self::FIELD_ID,
				'label'    => self::get_label(),
				'location' => 'order',
				'type'     => 'checkbox',
			)
		);
	}

	/**
	 * Print the checkbox of the classic checkout.
	 *
	 * @param \WC_Checkout $checkout The checkout.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function print_field( $checkout ) {
		woocommerce_form_field(
			'smsm_sms_optin',
			array(
				'type'     => 'checkbox',
				'label'    => esc_html( self::get_label() ),
				'required' => false,
				'class'    => array( 'form-row-wide' ),
			),
			$checkout->get_value( 'smsm_sms_optin' )
		);
	}

	/**
	 * Save the answer of the classic checkout.
	 *
	 * @param \WC_Order $order The order, saved by WooCommerce after this hook.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save_classic( $order ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the checkout nonce.
		$order->update_meta_data( self::META_KEY, empty( $_POST['smsm_sms_optin'] ) ? 'no' : 'yes' );
	}

	/**
	 * Save the answer of the block checkout, before the payment changes the order status.
	 *
	 * @param \WC_Order $order The order.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save_block( $order ) {
		$order->update_meta_data( self::META_KEY, wc_string_to_bool( $order->get_meta( '_wc_other/' . self::FIELD_ID ) ) ? 'yes' : 'no' );
		$order->save_meta_data();
	}

	/**
	 * Show the answer on the order screen.
	 *
	 * @param \WC_Order $order The order.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function show_in_admin( $order ) {
		$answer = $order->get_meta( self::META_KEY );

		if ( '' !== $answer ) {
			echo '<p><strong>' . esc_html__( 'SMS updates:', 'sms-manager' ) . '</strong> ' . ( 'yes' === $answer ? esc_html__( 'agreed at checkout', 'sms-manager' ) : esc_html__( 'not agreed at checkout', 'sms-manager' ) ) . '</p>';
		}
	}

	/**
	 * Get the error for a billing phone that cannot receive SMS. An empty phone is left to WooCommerce.
	 *
	 * @param string $phone   The phone.
	 * @param string $country The billing country.
	 *
	 * @since 2.1.0
	 * @return string The message, or empty.
	 */
	public static function get_phone_error( $phone, $country ) {
		if ( '' === trim( (string) $phone ) || Phone::is_valid( Phone::format( $phone, $country ) ) ) {
			return '';
		}

		return __( 'The phone number is not valid for the billing country. Check it, or enter it with the country code, for example +15005550006.', 'sms-manager' );
	}

	/**
	 * Check the phone on the classic checkout.
	 *
	 * @param array     $data   The posted data.
	 * @param \WP_Error $errors The errors.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function validate_classic( $data, $errors ) {
		$error = self::get_phone_error( isset( $data['billing_phone'] ) ? $data['billing_phone'] : '', isset( $data['billing_country'] ) ? $data['billing_country'] : '' );

		// WooCommerce reports numbers with letters itself.
		if ( '' !== $error && ! in_array( 'billing_phone_validation', $errors->get_error_codes(), true ) ) {
			$errors->add( 'smsm_invalid_phone', esc_html( $error ), array( 'id' => 'billing_phone' ) );
		}
	}

	/**
	 * Check the phone on the block checkout.
	 *
	 * @param \WC_Order        $order   The order.
	 * @param \WP_REST_Request $request The request.
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the phone is not valid.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function validate_block( $order, $request ) {
		// PUT and PATCH save the draft while the customer is still typing.
		if ( 'POST' !== $request->get_method() ) {
			return;
		}

		$error = self::get_phone_error( $order->get_billing_phone(), $order->get_billing_country() );

		if ( '' !== $error ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'smsm_invalid_phone', esc_html( $error ), 400 );
		}
	}
}
