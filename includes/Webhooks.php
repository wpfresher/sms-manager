<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Delivery reports: the gateways call a signed address when a message is delivered or fails, and the
 * log entry is updated.
 *
 * Most gateways take the address with each message, so there is nothing to set up. A gateway that only
 * knows one address for the whole account (needs_report_url()) gets the address of log ID 0 and its
 * messages are found by the message ID.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class Webhooks {

	/**
	 * REST namespace.
	 *
	 * @var string
	 * @since 2.2.0
	 */
	const REST_NAMESPACE = 'sms-manager/v1';

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Whether the gateways can reach this site and delivery reports are wanted.
	 *
	 * Some gateways refuse a message with an address they cannot reach, so local sites send none.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public static function is_available() {
		$host   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$public = false !== strpos( $host, '.' ) && ! preg_match( '/\.(test|local|localhost|invalid|example|internal|lan)$/', $host );

		if ( $public && filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$public = false !== filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}

		/**
		 * Filter whether gateways are asked to send delivery reports to this site.
		 *
		 * @param bool $available Whether reports are on. Default: when the site has a public address.
		 *
		 * @since 2.2.0
		 */
		return (bool) apply_filters( 'smsm_delivery_reports_enabled', $public );
	}

	/**
	 * Get the signed address for the reports of a message.
	 *
	 * @param string $gateway The gateway ID.
	 * @param int    $log_id  The log row ID, 0 for the address of the whole account.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function get_url( $gateway, $log_id = 0 ) {
		$log_id = absint( $log_id );

		return rest_url( self::REST_NAMESPACE . '/delivery/' . $gateway . '/' . $log_id . '/' . self::sign( $gateway, $log_id ) );
	}

	/**
	 * Sign an address. Kept short: Vonage accepts up to 100 characters.
	 *
	 * @param string $gateway The gateway ID.
	 * @param int    $log_id  The log row ID.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	protected static function sign( $gateway, $log_id ) {
		return substr( hash_hmac( 'sha256', 'delivery|' . $gateway . '|' . absint( $log_id ), smsm_get_encryption_key() ), 0, 24 );
	}

	/**
	 * Register the address.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/delivery/(?P<smsm_gateway>[a-z0-9_-]+)/(?P<smsm_log>\d+)/(?P<smsm_signature>[a-f0-9]{24})',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'check_signature' ),
				'show_in_index'       => false,
			)
		);
	}

	/**
	 * Check that the address was made by this site.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function check_signature( $request ) {
		$params = $request->get_url_params();

		return hash_equals( self::sign( $params['smsm_gateway'], $params['smsm_log'] ), (string) $params['smsm_signature'] );
	}

	/**
	 * Read a report and update the log.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response
	 */
	public function handle( $request ) {
		$params  = $request->get_url_params();
		$gateway = smsm_gateways()->get( $params['smsm_gateway'] );
		$log_id  = absint( $params['smsm_log'] );

		if ( $gateway && $gateway->supports_delivery_reports() ) {
			foreach ( $gateway->get_delivery_reports( array_diff_key( $request->get_params(), $params ) ) as $report ) {
				$row = $log_id ? Logs::get( $log_id ) : Logs::find_by_message_id( $gateway->get_id(), isset( $report['id'] ) ? (string) $report['id'] : '' );

				if ( $row ) {
					self::update_status( $row, $gateway, $report );
				}
			}
		}

		// Always answer 200: gateways repeat a report when they get an error.
		return new \WP_REST_Response( array( 'received' => true ) );
	}

	/**
	 * Write a report to the log.
	 *
	 * @param object                       $row     The log row.
	 * @param \SMSManager\Gateways\Gateway $gateway The gateway.
	 * @param array                        $report  { id: string, status: delivered|failed, error: string, code: string }.
	 *
	 * @since 2.2.0
	 * @return bool Whether the log changed.
	 */
	public static function update_status( $row, $gateway, $report ) {
		$status = isset( $report['status'] ) ? $report['status'] : '';

		// Reports can come late, twice or in the wrong order, and a retry may have used another gateway.
		if ( ! in_array( $status, array( 'delivered', 'failed' ), true ) || $status === $row->status || ( '' !== $row->gateway && $row->gateway !== $gateway->get_id() ) ) {
			return false;
		}

		$is_answered = '' !== $row->gateway;

		if ( 'delivered' === $status ) {
			// A message can be delivered although the gateway did not answer in time. A reported failure is final.
			$allowed = 'sent' === $row->status || 'queued' === $row->status || ( 'failed' === $row->status && ! $is_answered );
		} else {
			$allowed = $is_answered && in_array( $row->status, array( 'sent', 'delivered' ), true );
		}

		if ( ! $allowed ) {
			return false;
		}

		$error = '';
		$data  = array(
			'status'  => $status,
			'gateway' => $gateway->get_id(),
		);

		if ( '' === $row->gateway_message_id && ! empty( $report['id'] ) ) {
			$data['gateway_message_id'] = substr( sanitize_text_field( (string) $report['id'] ), 0, 191 );
		}

		if ( 'failed' === $status ) {
			$error         = $gateway->get_report_error( $report );
			$data['error'] = $error;
		} elseif ( ! $is_answered ) {
			$data['error'] = null;
		}

		Logs::update( $row->id, $data );

		/**
		 * Fires when a gateway reports that a message was delivered or failed after it was accepted.
		 *
		 * @param int                          $log_id  The log row ID.
		 * @param string                       $status  delivered or failed.
		 * @param \SMSManager\Gateways\Gateway $gateway The gateway.
		 * @param string                       $error   Why it failed.
		 *
		 * @since 2.2.0
		 */
		do_action( 'smsm_delivery_status_updated', $row->id, $status, $gateway, $error );

		return true;
	}
}
