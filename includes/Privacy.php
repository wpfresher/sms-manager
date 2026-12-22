<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Personal data tools: the SMS log holds phone numbers and message text.
 *
 * Adds an exporter and an eraser to Tools → Export/Erase Personal Data, and suggested text for the
 * privacy policy. A person's numbers are found from their user profile and their orders.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Privacy {

	/**
	 * Rows handled per batch.
	 *
	 * @var int
	 * @since 2.0.0
	 */
	const BATCH = 100;

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['sms-manager'] = array(
			'exporter_friendly_name' => __( 'SMS Manager log', 'sms-manager' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['sms-manager'] = array(
			'eraser_friendly_name' => __( 'SMS Manager log', 'sms-manager' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Get the E.164 numbers that belong to an email address.
	 *
	 * @param string $email The email address.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	public static function get_phones( $email ) {
		$phones = array();
		$user   = get_user_by( 'email', $email );

		if ( $user ) {
			$phone = get_user_meta( $user->ID, 'billing_phone', true );
			if ( $phone ) {
				$phones[] = smsm_format_phone_number( $phone, get_user_meta( $user->ID, 'billing_country', true ) );
			}

			$phones[] = Login\Users::get_phone( $user->ID );
		}

		if ( smsm_is_woocommerce_active() ) {
			$orders = wc_get_orders(
				array(
					'billing_email' => $email,
					'limit'         => 200,
					'return'        => 'objects',
				)
			);

			foreach ( $orders as $order ) {
				if ( $order instanceof \WC_Order && $order->get_billing_phone() ) {
					$phones[] = smsm_format_phone_number( $order->get_billing_phone(), $order->get_billing_country() );
				}
			}
		}

		/**
		 * Filter the numbers that belong to an email address, for the privacy tools.
		 *
		 * @param string[] $phones The numbers.
		 * @param string   $email  The email address.
		 *
		 * @since 2.0.0
		 */
		return array_values( array_unique( array_filter( (array) apply_filters( 'smsm_privacy_phones', $phones, $email ) ) ) );
	}

	/**
	 * Export the log rows of an email address.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The batch.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function export( $email, $page = 1 ) {
		$rows  = Logs::get_by_recipients( self::get_phones( $email ), self::BATCH, $page );
		$items = array();
		$user  = get_user_by( 'email', $email );
		$phone = $user ? Login\Users::get_phone( $user->ID ) : '';

		if ( '' !== $phone && 1 === (int) $page ) {
			$items[] = array(
				'group_id'    => 'user',
				'group_label' => __( 'User', 'sms-manager' ),
				'item_id'     => 'user-' . $user->ID,
				'data'        => array(
					array(
						'name'  => __( 'Login number', 'sms-manager' ),
						'value' => $phone,
					),
				),
			);
		}

		foreach ( $rows as $row ) {
			$items[] = array(
				'group_id'    => 'sms-manager',
				'group_label' => __( 'SMS messages', 'sms-manager' ),
				'item_id'     => 'smsm-log-' . $row->id,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'sms-manager' ),
						'value' => get_date_from_gmt( $row->created_at ),
					),
					array(
						'name'  => __( 'Phone number', 'sms-manager' ),
						'value' => $row->recipient,
					),
					array(
						'name'  => __( 'Message', 'sms-manager' ),
						'value' => $row->message,
					),
					array(
						'name'  => __( 'Status', 'sms-manager' ),
						'value' => $row->status,
					),
				),
			);
		}

		return array(
			'data' => $items,
			'done' => count( $rows ) < self::BATCH,
		);
	}

	/**
	 * Erase the log rows of an email address.
	 *
	 * Always reads the first batch, because the previous batch has been deleted.
	 *
	 * @param string $email The email address.
	 * @param int    $page  The batch (unused).
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function erase( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by the eraser API.
		$rows    = Logs::get_by_recipients( self::get_phones( $email ), self::BATCH, 1 );
		$deleted = Logs::delete( wp_list_pluck( $rows, 'id' ) );
		$done    = count( $rows ) < self::BATCH;
		$user    = get_user_by( 'email', $email );

		// Last, because the number is needed to find the log rows.
		if ( $done && $user && delete_user_meta( $user->ID, Login\Users::META_KEY ) ) {
			++$deleted;
		}

		return array(
			'items_removed'  => $deleted,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $done,
		);
	}

	/**
	 * Add suggested privacy policy text.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p>' . esc_html__( 'When we send you a text message about your order, your phone number and the message are passed to our SMS provider so they can deliver it. We keep a log of the messages we send, with the phone number, the message and the delivery status, for a limited time to resolve delivery problems.', 'sms-manager' ) . '</p>';

		if ( smsm_is_login_enabled() ) {
			$content .= '<p>' . esc_html__( 'When you log in or register with your phone number, we send you a one-time code by SMS and store your verified number with your account. To prevent abuse we keep a record of code requests for 30 days, in which your phone number and IP address are stored only as hashes.', 'sms-manager' ) . '</p>';
		}

		if ( Login\Handler::is_turnstile_enabled() ) {
			$content .= '<p>' . esc_html__( 'The form that sends codes is protected by Cloudflare Turnstile, which processes your IP address and browser details to tell people and bots apart.', 'sms-manager' ) . '</p>';
		}

		wp_add_privacy_policy_content( __( 'SMS Manager', 'sms-manager' ), wp_kses_post( wpautop( $content, false ) ) );
	}
}
