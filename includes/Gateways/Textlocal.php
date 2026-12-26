<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Textlocal (India and UK accounts).
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Textlocal extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'textlocal';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Textlocal';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'SMS for India and the UK through Textlocal. Indian accounts need a DLT-approved sender and template.', 'sms-manager' );
	}

	/**
	 * Get the region.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_region() {
		return __( 'India and UK', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://www.textlocal.in/';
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
				'id'          => 'region',
				'label'       => __( 'Account region', 'sms-manager' ),
				'type'        => 'select',
				'required'    => true,
				'default'     => 'in',
				'options'     => array(
					'in' => __( 'India (textlocal.in)', 'sms-manager' ),
					'uk' => __( 'United Kingdom (txtlocal.co.uk)', 'sms-manager' ),
				),
				'description' => '',
			),
			array(
				'id'          => 'api_key',
				'label'       => __( 'API key', 'sms-manager' ),
				'type'        => 'password',
				'required'    => true,
				'description' => __( 'Create one under Settings → API Keys in your Textlocal account.', 'sms-manager' ),
			),
			array(
				'id'          => 'sender',
				'label'       => __( 'Sender name', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'Your approved sender name, for example TXTLCL. In India it must match your DLT registration.', 'sms-manager' ),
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
		$url = 'uk' === $this->get_setting( 'region' ) ? 'https://api.txtlocal.com/send/' : 'https://api.textlocal.in/send/';

		$body = array(
			'apikey'  => $this->get_setting( 'api_key' ),
			'numbers' => $this->digits( $to ),
			'message' => $message,
			'sender'  => $this->get_setting( 'sender' ),
		);

		if ( 'unicode' === smsm_count_segments( $message )['encoding'] ) {
			$body['unicode'] = 'true';
		}

		$report_url = $this->get_report_url( $args );
		if ( '' !== $report_url ) {
			$body['receipt_url'] = $report_url;
		}

		$response = $this->request( $url, array( 'body' => $body ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = (array) $response['data'];

		if ( 200 !== $response['code'] || ! isset( $data['status'] ) || 'success' !== $data['status'] ) {
			$error = isset( $data['errors'][0] ) ? (array) $data['errors'][0] : array();

			return $this->error( isset( $error['message'] ) ? $error['message'] : 'HTTP ' . $response['code'], isset( $error['code'] ) ? $error['code'] : $response['code'] );
		}

		return array( 'id' => isset( $data['messages'][0]['id'] ) ? (string) $data['messages'][0]['id'] : ( isset( $data['batch_id'] ) ? (string) $data['batch_id'] : '' ) );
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
		$status = isset( $params['status'] ) && is_string( $params['status'] ) ? strtoupper( $params['status'] ) : '';
		$errors = array(
			'U' => __( 'Undelivered', 'sms-manager' ),
			'I' => __( 'Invalid number', 'sms-manager' ),
			'E' => __( 'Expired', 'sms-manager' ),
			'B' => __( 'Blocked, for example by the Do Not Disturb register', 'sms-manager' ),
		);

		// The receipt holds no message ID: the address tells which message it is.
		return array( $this->report( '', $status, array( 'd' ), array( 'u', 'i', 'e', 'b' ), isset( $errors[ $status ] ) ? $errors[ $status ] : '' ) );
	}
}
