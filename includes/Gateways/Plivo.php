<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Plivo Messaging API.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Plivo extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'plivo';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Plivo';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Global SMS through the Plivo Messaging API.', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://console.plivo.com/';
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
				'id'          => 'auth_id',
				'label'       => __( 'Auth ID', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'Shown on the Overview page of the Plivo console.', 'sms-manager' ),
			),
			array(
				'id'          => 'auth_token',
				'label'       => __( 'Auth Token', 'sms-manager' ),
				'type'        => 'password',
				'required'    => true,
				'description' => '',
			),
			array(
				'id'          => 'from',
				'label'       => __( 'Sender', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'A Plivo number in international format or an approved sender ID.', 'sms-manager' ),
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
		$auth_id = $this->get_setting( 'auth_id' );
		$payload = array(
			'src'  => $this->get_setting( 'from' ),
			'dst'  => $this->digits( $to ),
			'text' => $message,
		);

		$report_url = $this->get_report_url( $args );
		if ( '' !== $report_url ) {
			$payload['url']    = $report_url;
			$payload['method'] = 'POST';
		}

		$response = $this->request(
			'https://api.plivo.com/v1/Account/' . rawurlencode( $auth_id ) . '/Message/',
			array(
				'body'    => wp_json_encode( $payload ),
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Basic ' . base64_encode( $auth_id . ':' . $this->get_setting( 'auth_token' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication.
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = (array) $response['data'];

		if ( 202 !== $response['code'] && 200 !== $response['code'] ) {
			return $this->error( isset( $data['error'] ) ? ( is_string( $data['error'] ) ? $data['error'] : wp_json_encode( $data['error'] ) ) : 'HTTP ' . $response['code'], $response['code'] );
		}

		return array( 'id' => isset( $data['message_uuid'][0] ) ? (string) $data['message_uuid'][0] : '' );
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
	 * Read the delivery reports in a request of the gateway.
	 *
	 * @param array $params The request parameters.
	 *
	 * @since 2.2.0
	 * @return array[]
	 */
	public function get_delivery_reports( $params ) {
		return array(
			$this->report(
				isset( $params['MessageUUID'] ) ? $params['MessageUUID'] : '',
				isset( $params['Status'] ) ? $params['Status'] : '',
				array( 'delivered', 'read' ),
				array( 'undelivered', 'failed', 'rejected' ),
				'',
				isset( $params['ErrorCode'] ) && '000' !== $params['ErrorCode'] ? $params['ErrorCode'] : ''
			),
		);
	}
}
