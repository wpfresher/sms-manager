<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Clickatell Platform (One API).
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Clickatell extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'clickatell';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Clickatell';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Global SMS through the Clickatell Platform HTTP API.', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://portal.clickatell.com/';
	}

	/**
	 * Get the settings fields.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_fields() {
		return array(
			array(
				'id'          => 'api_key',
				'label'       => __( 'API key', 'sms-manager' ),
				'type'        => 'password',
				'required'    => true,
				'description' => __( 'The API key of an HTTP or REST integration in the Clickatell portal.', 'sms-manager' ),
			),
			array(
				'id'          => 'from',
				'label'       => __( 'Sender (optional)', 'sms-manager' ),
				'type'        => 'text',
				'required'    => false,
				'description' => __( 'Your two-way number or sender ID. Leave blank to use the integration default.', 'sms-manager' ),
			),
		);
	}

	/**
	 * Send one message.
	 *
	 * @param string $to      E.164 phone number.
	 * @param string $message The message.
	 * @param array  $args    Extra arguments.
	 *
	 * @since 2.0.0
	 * @return array|\WP_Error
	 */
	public function send( $to, $message, $args = array() ) {
		$payload = array(
			'content' => $message,
			'to'      => array( $this->digits( $to ) ),
		);

		if ( '' !== $this->get_setting( 'from' ) ) {
			$payload['from'] = $this->get_setting( 'from' );
		}

		$response = $this->request(
			'https://platform.clickatell.com/messages',
			array(
				'body'    => wp_json_encode( $payload ),
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => $this->get_setting( 'api_key' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data  = (array) $response['data'];
		$first = isset( $data['messages'][0] ) ? (array) $data['messages'][0] : array();

		if ( ( 202 !== $response['code'] && 200 !== $response['code'] ) || empty( $first['accepted'] ) ) {
			$error = isset( $first['errorDescription'] ) ? $first['errorDescription'] : ( isset( $data['errorDescription'] ) ? $data['errorDescription'] : 'HTTP ' . $response['code'] );
			$code  = isset( $first['errorCode'] ) ? $first['errorCode'] : ( isset( $data['errorCode'] ) ? $data['errorCode'] : $response['code'] );

			return $this->error( $error, $code );
		}

		return array( 'id' => isset( $first['apiMessageId'] ) ? (string) $first['apiMessageId'] : '' );
	}

	/**
	 * Whether the gateway reports if a message was delivered.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function supports_delivery_reports() {
		return true;
	}

	/**
	 * Clickatell knows one address per integration, set in its portal.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function needs_report_url() {
		return true;
	}

	/**
	 * Read the delivery reports in a request of the gateway.
	 *
	 * @param array $params The request parameters.
	 *
	 * @since 2.2.0
	 * @return array[]
	 */
	public function get_delivery_reports( $params ) {
		$updates = isset( $params['event']['messageStatusUpdate'] ) ? $params['event']['messageStatusUpdate'] : array( $params );
		$reports = array();

		foreach ( (array) $updates as $update ) {
			if ( ! is_array( $update ) ) {
				continue;
			}

			$reports[] = $this->report(
				isset( $update['messageId'] ) ? $update['messageId'] : '',
				isset( $update['status'] ) ? $update['status'] : '',
				array( 'device_ack', 'delivered', 'received_by_recipient', 'read' ),
				array( 'expired', 'stopped_by_user', 'stopped_by', 'delivery_failure', 'insufficient_account_balance', 'volume_limit', 'volume_limit_daily', 'volume_limit_monthly', 'recipient_does_not_exist', 'excessive_messages_sent_to_recipient', 'routing_error' ),
				isset( $update['statusDescription'] ) ? $update['statusDescription'] : '',
				isset( $update['statusCode'] ) ? $update['statusCode'] : ''
			);
		}

		return $reports;
	}
}
