<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * A gateway for any SMS provider with an HTTP API.
 *
 * The store owner enters the URL, method, parameters and headers from the provider's docs, using
 * {to}, {to_digits}, {message} and {sender} as placeholders.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class CustomHttp extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'custom-http';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return __( 'Custom HTTP gateway', 'sms-manager' );
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Connect any SMS provider that has an HTTP API by entering its URL and parameters.', 'sms-manager' );
	}

	/**
	 * Get the region.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_region() {
		return __( 'Any', 'sms-manager' );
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
				'id'          => 'url',
				'label'       => __( 'API URL', 'sms-manager' ),
				'type'        => 'url',
				'required'    => true,
				'description' => __( 'The send endpoint from your provider\'s docs. Must use https.', 'sms-manager' ),
			),
			array(
				'id'          => 'method',
				'label'       => __( 'Method', 'sms-manager' ),
				'type'        => 'select',
				'required'    => true,
				'default'     => 'POST',
				'options'     => array(
					'POST' => 'POST',
					'GET'  => 'GET',
				),
				'description' => '',
			),
			array(
				'id'          => 'body_format',
				'label'       => __( 'Body format', 'sms-manager' ),
				'type'        => 'select',
				'required'    => true,
				'default'     => 'form',
				'options'     => array(
					'form' => __( 'Form fields', 'sms-manager' ),
					'json' => 'JSON',
				),
				'description' => __( 'Ignored for GET requests, which send the parameters in the URL.', 'sms-manager' ),
			),
			array(
				'id'          => 'params',
				'label'       => __( 'Parameters', 'sms-manager' ),
				'type'        => 'textarea',
				'required'    => true,
				'default'     => "to={to}\nmessage={message}\nfrom={sender}",
				'description' => __( 'One name=value per line. Placeholders: {to} (+ and digits), {to_digits} (digits only), {message}, {sender}.', 'sms-manager' ),
			),
			array(
				'id'          => 'headers',
				'label'       => __( 'Headers (optional)', 'sms-manager' ),
				'type'        => 'textarea',
				'required'    => false,
				'description' => __( 'One Name: value per line, for example Authorization: Bearer YOUR_KEY. Stored encrypted.', 'sms-manager' ),
				'secret'      => true,
			),
			array(
				'id'          => 'sender',
				'label'       => __( 'Sender', 'sms-manager' ),
				'type'        => 'text',
				'required'    => false,
				'description' => __( 'Replaces {sender}.', 'sms-manager' ),
			),
			array(
				'id'          => 'success_text',
				'label'       => __( 'Success text (optional)', 'sms-manager' ),
				'type'        => 'text',
				'required'    => false,
				'description' => __( 'When set, the response body must contain this text. Otherwise any 2xx response counts as sent.', 'sms-manager' ),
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
		$url = $this->get_setting( 'url' );

		if ( 0 !== strpos( $url, 'https://' ) ) {
			return $this->error( __( 'The API URL must start with https://.', 'sms-manager' ) );
		}

		$replace = array(
			'{to}'        => $to,
			'{to_digits}' => $this->digits( $to ),
			'{message}'   => $message,
			'{sender}'    => $this->get_setting( 'sender' ),
		);

		$params = array();
		foreach ( self::parse_lines( $this->get_setting( 'params' ), '=' ) as $name => $value ) {
			$params[ $name ] = strtr( $value, $replace );
		}

		$headers = array();
		foreach ( self::parse_lines( $this->get_setting( 'headers' ), ':' ) as $name => $value ) {
			$headers[ $name ] = strtr( $value, $replace );
		}

		$method = 'GET' === $this->get_setting( 'method' ) ? 'GET' : 'POST';
		$args   = array(
			'method'  => $method,
			'headers' => $headers,
		);

		if ( 'GET' === $method ) {
			$url = add_query_arg( array_map( 'rawurlencode', $params ), $url );
		} elseif ( 'json' === $this->get_setting( 'body_format' ) ) {
			$args['body']                    = wp_json_encode( $params );
			$args['headers']['Content-Type'] = 'application/json';
		} else {
			$args['body'] = $params;
		}

		$response = $this->request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$success_text = $this->get_setting( 'success_text' );
		$ok           = $response['code'] >= 200 && $response['code'] < 300 && ( '' === $success_text || false !== strpos( $response['body'], $success_text ) );

		if ( ! $ok ) {
			return $this->error( wp_html_excerpt( $response['body'], 200, '…' ), $response['code'] );
		}

		$data = (array) $response['data'];
		foreach ( array( 'id', 'message_id', 'messageId', 'sid' ) as $key ) {
			if ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
				return array( 'id' => (string) $data[ $key ] );
			}
		}

		return array( 'id' => '' );
	}

	/**
	 * Parse "name=value" or "Name: value" lines.
	 *
	 * @param string $text      The text.
	 * @param string $separator The separator between name and value.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public static function parse_lines( $text, $separator ) {
		$pairs = array();

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$position = strpos( $line, $separator );
			if ( false === $position ) {
				continue;
			}

			$name = trim( substr( $line, 0, $position ) );
			if ( '' !== $name ) {
				$pairs[ $name ] = trim( substr( $line, $position + 1 ) );
			}
		}

		return $pairs;
	}
}
