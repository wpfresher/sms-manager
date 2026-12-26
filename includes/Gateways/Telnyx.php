<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Telnyx Messaging API (v2).
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Telnyx extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'telnyx';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Telnyx';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Global SMS through the Telnyx Messaging API.', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://portal.telnyx.com/';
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
				'description' => __( 'A V2 API key from Auth → API Keys in the Telnyx portal.', 'sms-manager' ),
			),
			array(
				'id'          => 'from',
				'label'       => __( 'From number or sender ID', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'A Telnyx number in international format, or an alphanumeric sender ID used with a messaging profile.', 'sms-manager' ),
			),
			array(
				'id'          => 'messaging_profile_id',
				'label'       => __( 'Messaging profile ID (optional)', 'sms-manager' ),
				'type'        => 'text',
				'required'    => false,
				'description' => __( 'Required only when you send from an alphanumeric sender ID.', 'sms-manager' ),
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
			'from' => $this->get_setting( 'from' ),
			'to'   => $to,
			'text' => $message,
		);

		if ( '' !== $this->get_setting( 'messaging_profile_id' ) ) {
			$payload['messaging_profile_id'] = $this->get_setting( 'messaging_profile_id' );
		}

		$report_url = $this->get_report_url( $args );
		if ( '' !== $report_url ) {
			$payload['webhook_url'] = $report_url;
		}

		$response = $this->request(
			'https://api.telnyx.com/v2/messages',
			array(
				'body'    => wp_json_encode( $payload ),
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $this->get_setting( 'api_key' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = (array) $response['data'];

		if ( $response['code'] < 200 || $response['code'] >= 300 ) {
			$error = isset( $data['errors'][0] ) ? (array) $data['errors'][0] : array();
			$text  = isset( $error['detail'] ) ? $error['detail'] : ( isset( $error['title'] ) ? $error['title'] : 'HTTP ' . $response['code'] );

			return $this->error( $text, isset( $error['code'] ) ? $error['code'] : $response['code'] );
		}

		return array( 'id' => isset( $data['data']['id'] ) ? (string) $data['data']['id'] : '' );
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
		$message = isset( $params['data']['payload'] ) ? (array) $params['data']['payload'] : array();
		$error   = isset( $message['errors'][0] ) ? (array) $message['errors'][0] : array();

		return array(
			$this->report(
				isset( $message['id'] ) ? $message['id'] : '',
				isset( $message['to'][0]['status'] ) ? $message['to'][0]['status'] : '',
				array( 'delivered' ),
				array( 'sending_failed', 'delivery_failed' ),
				isset( $error['detail'] ) ? $error['detail'] : ( isset( $error['title'] ) ? $error['title'] : '' ),
				isset( $error['code'] ) ? $error['code'] : ''
			),
		);
	}
}
