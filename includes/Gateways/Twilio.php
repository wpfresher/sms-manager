<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Twilio Programmable Messaging.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Twilio extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'twilio';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return 'Twilio';
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Global SMS through your Twilio account. Send from a Twilio number or a Messaging Service.', 'sms-manager' );
	}

	/**
	 * Get the website.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return 'https://console.twilio.com/';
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
				'id'          => 'account_sid',
				'label'       => __( 'Account SID', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'Starts with AC. Shown on your Twilio Console dashboard.', 'sms-manager' ),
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
				'label'       => __( 'From number or Messaging Service SID', 'sms-manager' ),
				'type'        => 'text',
				'required'    => true,
				'description' => __( 'A Twilio number in international format, for example +15005550006, an alphanumeric sender ID, or a Messaging Service SID that starts with MG.', 'sms-manager' ),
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
		$sid  = $this->get_setting( 'account_sid' );
		$from = $this->get_setting( 'from' );
		$body = array(
			'To'   => $to,
			'Body' => $message,
		);

		if ( 0 === strpos( $from, 'MG' ) ) {
			$body['MessagingServiceSid'] = $from;
		} else {
			$body['From'] = $from;
		}

		$report_url = $this->get_report_url( $args );
		if ( '' !== $report_url ) {
			$body['StatusCallback'] = $report_url;
		}

		$response = $this->request(
			'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $sid ) . '/Messages.json',
			array(
				'body'    => $body,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $sid . ':' . $this->get_setting( 'auth_token' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication.
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( 201 !== $response['code'] && 200 !== $response['code'] ) {
			$data = (array) $response['data'];

			return $this->error( isset( $data['message'] ) ? $data['message'] : 'HTTP ' . $response['code'], isset( $data['code'] ) ? $data['code'] : $response['code'] );
		}

		return array( 'id' => isset( $response['data']['sid'] ) ? (string) $response['data']['sid'] : '' );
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
				isset( $params['MessageSid'] ) ? $params['MessageSid'] : '',
				isset( $params['MessageStatus'] ) ? $params['MessageStatus'] : '',
				array( 'delivered', 'read' ),
				array( 'undelivered', 'failed', 'canceled' ),
				'',
				isset( $params['ErrorCode'] ) ? $params['ErrorCode'] : ''
			),
		);
	}
}
