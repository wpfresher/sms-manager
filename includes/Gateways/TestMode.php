<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Test mode: records messages in the SMS log without sending them.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class TestMode extends Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	protected $id = 'test';

	/**
	 * Get the gateway name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_name() {
		return __( 'Test mode', 'sms-manager' );
	}

	/**
	 * Get the description.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_description() {
		return __( 'Messages are written to the SMS log and never sent. Nothing is charged.', 'sms-manager' );
	}

	/**
	 * Get the settings fields.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_fields() {
		return array();
	}

	/**
	 * Whether the gateway sends real messages.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function is_live() {
		return false;
	}

	/**
	 * Pretend to send.
	 *
	 * @param string $to      E.164 phone number.
	 * @param string $message The message.
	 * @param array  $args    Extra arguments.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function send( $to, $message, $args = array() ) {
		return array( 'id' => 'test-' . wp_generate_password( 12, false ) );
	}
}
