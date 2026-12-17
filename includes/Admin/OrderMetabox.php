<?php

namespace SMSManager\Admin;

use SMSManager\Admin\ListTables\LogsTable;
use SMSManager\Logs;
use SMSManager\Notifications\WooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The "Send SMS" box on the order screen, for both HPOS and post-based order storage.
 *
 * Sends a free-text message or a status template to the customer straight away, and lists the SMS
 * already sent for the order.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class OrderMetabox {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ), 30 );
		add_action( 'wp_ajax_smsm_order_send', array( $this, 'ajax_send' ) );
	}

	/**
	 * Get the order screen ID.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function get_screen_id() {
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			return wc_get_page_screen_id( 'shop-order' );
		}

		return 'shop_order';
	}

	/**
	 * Register the box.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function add_meta_box() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		add_meta_box( 'smsm-order-sms', __( 'Send SMS', 'sms-manager' ), array( $this, 'render' ), $this->get_screen_id(), 'side', 'default' );
	}

	/**
	 * Render the box.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order The post (legacy storage) or the order (HPOS).
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$statuses = WooCommerce::get_statuses();
		$history  = Logs::query(
			array(
				'object_type' => 'order',
				'object_id'   => $order->get_id(),
				'per_page'    => 5,
			)
		);
		$labels   = Logs::get_statuses();
		$phone    = $order->get_billing_phone();
		?>
		<div class="smsm-order-box" data-order="<?php echo esc_attr( $order->get_id() ); ?>">
			<?php if ( '' === $phone ) : ?>
				<p><?php esc_html_e( 'This order has no billing phone number.', 'sms-manager' ); ?></p>
			<?php else : ?>
				<p class="smsm-order-box__to">
					<?php
					/* translators: %s: phone number */
					printf( esc_html__( 'To: %s', 'sms-manager' ), '<strong>' . esc_html( smsm_format_phone_number( $phone, $order->get_billing_country() ) ) . '</strong>' );
					?>
				</p>
				<p>
					<label for="smsm-order-template" class="screen-reader-text"><?php esc_html_e( 'Template', 'sms-manager' ); ?></label>
					<select id="smsm-order-template" class="smsm-order-box__template widefat">
						<option value=""><?php esc_html_e( 'Use a template…', 'sms-manager' ); ?></option>
						<?php foreach ( $statuses as $status => $label ) : ?>
							<?php $item = WooCommerce::get_notification( 'customer', $status ); ?>
							<option value="<?php echo esc_attr( WooCommerce::render( $item['template'], $order ) ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="smsm-order-message" class="screen-reader-text"><?php esc_html_e( 'Message', 'sms-manager' ); ?></label>
					<textarea id="smsm-order-message" class="smsm-order-box__message widefat smsm-template" rows="4" data-counter="smsm-order-counter" placeholder="<?php esc_attr_e( 'Write a message to the customer', 'sms-manager' ); ?>"></textarea>
					<span class="smsm-counter" id="smsm-order-counter" aria-live="polite"></span>
				</p>
				<p>
					<button type="button" class="button smsm-order-box__send"><?php esc_html_e( 'Send SMS', 'sms-manager' ); ?></button>
				</p>
				<p class="smsm-order-box__result" role="status" aria-live="polite"></p>
			<?php endif; ?>

			<?php if ( ! empty( $history ) ) : ?>
				<h4><?php esc_html_e( 'Recent SMS', 'sms-manager' ); ?></h4>
				<ul class="smsm-order-box__history">
					<?php foreach ( $history as $row ) : ?>
						<li>
							<span class="smsm-status smsm-status--<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( isset( $labels[ $row->status ] ) ? $labels[ $row->status ] : $row->status ); ?></span>
							<?php echo esc_html( LogsTable::get_context_label( $row->context ) ); ?>
							<br><small><?php echo esc_html( get_date_from_gmt( $row->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></small>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( current_user_can( smsm_get_capability() ) ) : ?>
					<p><a href="<?php echo esc_url( smsm_admin_url( 'logs', array( 'order_id' => $order->get_id() ) ) ); ?>"><?php esc_html_e( 'View in the SMS log', 'sms-manager' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Send the message from the box.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function ajax_send() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to send SMS.', 'sms-manager' ) ), 403 );
		}

		check_ajax_referer( 'smsm_order_sms', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$message  = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$order    = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'The order was not found.', 'sms-manager' ) ), 404 );
		}

		$result = WooCommerce::send_to_customer( $order, $message, 'manual', '', true );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => smsm_is_test_mode() ? __( 'Test mode: written to the SMS log, not sent.', 'sms-manager' ) : __( 'SMS sent.', 'sms-manager' ),
			)
		);
	}
}
