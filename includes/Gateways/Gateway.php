<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Base class for SMS gateways.
 *
 * A gateway describes its settings fields and sends one message. Everything else (queueing,
 * retries, logging, failover) is handled by Sender, so a gateway only has to talk to its API.
 * Pro and third-party code add gateways through the `smsm_register_gateways` filter.
 *
 * @since 2.0.0
 * @package SMSManager
 */
abstract class Gateway {

	/**
	 * Gateway ID. Lowercase letters, numbers and dashes.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = '';

	/**
	 * Saved settings, secrets decrypted. Loaded on first use.
	 *
	 * @var array|null
	 * @since 2.0.0
	 */
	protected $settings = null;

	/**
	 * Get the gateway ID.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Get the gateway name shown in the admin.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * Get a one-line description shown under the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return '';
	}

	/**
	 * Get the URL of the gateway's website, where the store owner finds the credentials.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_website() {
		return '';
	}

	/**
	 * Get the region the gateway is known for, used to group gateways in the admin.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_region() {
		return __( 'Global', 'sms-manager' );
	}

	/**
	 * Get the settings fields.
	 *
	 * Each field: id, label, type (text, password, select, textarea, url), description, required,
	 * options (select only), default. Password fields are stored encrypted.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	abstract public function get_fields();

	/**
	 * Send one message.
	 *
	 * @param string $to      E.164 phone number.
	 * @param string $message Plain text message.
	 * @param array  $args    Extra arguments from Sender (log_id, context).
	 *
	 * @since 2.0.0
	 * @return array|\WP_Error Array with `id` (the gateway's message ID, may be empty) on success.
	 */
	abstract public function send( $to, $message, $args = array() );

	/**
	 * Get the saved settings with defaults and decrypted secrets.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_settings() {
		if ( null === $this->settings ) {
			$saved          = smsm_get_gateway_settings( $this->id );
			$this->settings = array();

			foreach ( $this->get_fields() as $field ) {
				$value = isset( $saved[ $field['id'] ] ) ? $saved[ $field['id'] ] : ( isset( $field['default'] ) ? $field['default'] : '' );

				if ( self::is_secret_field( $field ) ) {
					$value = smsm_decrypt( $value );
				}

				$this->settings[ $field['id'] ] = $value;
			}
		}

		return $this->settings;
	}

	/**
	 * Whether a field holds a secret, which is stored encrypted and never printed back.
	 *
	 * @param array $field The field.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function is_secret_field( $field ) {
		return 'password' === $field['type'] || ! empty( $field['secret'] );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key The field ID.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_setting( $key ) {
		$settings = $this->get_settings();

		return isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
	}

	/**
	 * Replace the settings in memory, used by tests and the connection check before saving.
	 *
	 * @param array $settings Plain settings.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function set_settings( $settings ) {
		$this->settings = (array) $settings;
	}

	/**
	 * Whether every required field has a value.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function is_configured() {
		foreach ( $this->get_fields() as $field ) {
			if ( ! empty( $field['required'] ) && '' === $this->get_setting( $field['id'] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether the gateway sends real messages. Test mode returns false.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function is_live() {
		return true;
	}

	/**
	 * Send an HTTP request to the gateway API.
	 *
	 * @param string $url  The URL.
	 * @param array  $args wp_remote_request() arguments.
	 *
	 * @since 2.0.0
	 * @return array|\WP_Error { code: int, body: string, data: array|null }
	 */
	protected function request( $url, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'method'  => 'POST',
				'timeout' => 15,
				'headers' => array(),
			)
		);

		$args['headers'] = array_merge( array( 'Accept' => 'application/json' ), (array) $args['headers'] );

		/**
		 * Filter the HTTP request sent to a gateway.
		 *
		 * @param array   $args    wp_remote_request() arguments.
		 * @param string  $url     The URL.
		 * @param Gateway $gateway The gateway.
		 *
		 * @since 2.0.0
		 */
		$args     = apply_filters( 'smsm_gateway_request_args', $args, $url, $this );
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => $body,
			'data' => is_array( $data ) ? $data : null,
		);
	}

	/**
	 * Build a gateway error.
	 *
	 * @param string     $message The gateway's error message.
	 * @param string|int $code    The gateway's error or HTTP code.
	 *
	 * @since 2.0.0
	 * @return \WP_Error
	 */
	protected function error( $message, $code = '' ) {
		$message = sanitize_text_field( (string) $message );
		$message = '' === $message ? __( 'Unknown error.', 'sms-manager' ) : $message;

		return new \WP_Error(
			'smsm_gateway_error',
			'' === (string) $code
				? sprintf(
					/* translators: 1: gateway name, 2: error message */
					__( '%1$s: %2$s', 'sms-manager' ),
					$this->get_name(),
					$message
				)
				: sprintf(
					/* translators: 1: gateway name, 2: error message, 3: error code */
					__( '%1$s: %2$s (code %3$s)', 'sms-manager' ),
					$this->get_name(),
					$message,
					sanitize_text_field( (string) $code )
				)
		);
	}

	/**
	 * Remove the + from an E.164 number, for APIs that want digits only.
	 *
	 * @param string $phone The phone number.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function digits( $phone ) {
		return preg_replace( '/\D+/', '', (string) $phone );
	}
}
