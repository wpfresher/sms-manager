<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Vonage (formerly Nexmo) SMS API.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Vonage extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'vonage';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Vonage';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Global SMS through the Vonage (Nexmo) SMS API.', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://dashboard.nexmo.com/';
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
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'Shown at the top of your Vonage API dashboard.', 'sms-manager' ),
			),
			array(
				'id'          => 'api_secret',
				'label'       => __( 'API secret', 'sms-manager' ),
				'type'        => 'password',
				'required'    => true,
				'description' => '',
			),
			array(
				'id'          => 'from',
				'label'       => __( 'Sender', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'A Vonage virtual number or an alphanumeric sender ID (up to 11 characters, where allowed).', 'sms-manager' ),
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
		$body = array(
			'api_key'    => $this->get_setting( 'api_key' ),
			'api_secret' => $this->get_setting( 'api_secret' ),
			'from'       => $this->get_setting( 'from' ),
			'to'         => $this->digits( $to ),
			'text'       => $message,
		);

		if ( 'unicode' === smsm_count_segments( $message )['encoding'] ) {
			$body['type'] = 'unicode';
		}

		// Vonage takes up to 100 characters.
		$report_url = $this->get_report_url( $args );
		if ( '' !== $report_url && strlen( $report_url ) <= 100 ) {
			$body['callback'] = $report_url;
		}

		$response = $this->request( 'https://rest.nexmo.com/sms/json', array( 'body' => $body ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$first = isset( $response['data']['messages'][0] ) ? (array) $response['data']['messages'][0] : array();

		if ( 200 !== $response['code'] || ! isset( $first['status'] ) || '0' !== (string) $first['status'] ) {
			return $this->error( isset( $first['error-text'] ) ? $first['error-text'] : 'HTTP ' . $response['code'], isset( $first['status'] ) ? $first['status'] : $response['code'] );
		}

		return array( 'id' => isset( $first['message-id'] ) ? (string) $first['message-id'] : '' );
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
				isset( $params['messageId'] ) ? $params['messageId'] : '',
				isset( $params['status'] ) ? $params['status'] : '',
				array( 'delivered' ),
				array( 'expired', 'failed', 'rejected' ),
				'',
				isset( $params['err-code'] ) ? $params['err-code'] : ''
			),
		);
	}
}
