<?php

namespace SMSManager;

use SMSManager\Rest\Controller;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers what an AI agent may do with SMS Manager through the Abilities API of WordPress 6.9 and
 * later. An agent reaches them through a connector plugin, with the permissions of the user it signs
 * in as. Does nothing on older versions.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class Abilities {

	/**
	 * Ability category and namespace.
	 *
	 * @var string
	 * @since 2.2.0
	 */
	const CATEGORY = 'sms-manager';

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register' ) );
		add_filter( 'sokket_ability_is_sensitive', array( $this, 'mark_personal' ), 10, 2 );
	}

	/**
	 * Tell Sokket that the log holds personal data, so that a connection never gets it without the
	 * consent of the site owner.
	 *
	 * @param bool   $sensitive Whether the ability returns personal data.
	 * @param string $name      Ability name.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function mark_personal( $sensitive, $name ) {
		return $sensitive || self::CATEGORY . '/get-logs' === $name;
	}

	/**
	 * Register the category.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function register_category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'SMS Manager', 'sms-manager' ),
					'description' => __( 'The SMS gateway, the SMS log and test SMS.', 'sms-manager' ),
				)
			);
		}
	}

	/**
	 * Register the abilities.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$this->add(
			'get-status',
			__( 'Get the SMS status', 'sms-manager' ),
			__( 'Returns whether SMS sending and test mode are on, the active gateway and whether it is set up, and the number of SMS per status in the last 30 days.', 'sms-manager' ),
			array(),
			array(),
			array(
				'enabled'            => array( 'type' => 'boolean' ),
				'test_mode'          => array( 'type' => 'boolean' ),
				'gateway'            => array( 'type' => 'string' ),
				'gateway_name'       => array( 'type' => 'string' ),
				'gateway_configured' => array( 'type' => 'boolean' ),
				'delivery_reports'   => array( 'type' => 'boolean' ),
				'last_30_days'       => array(
					'type'                 => 'object',
					'additionalProperties' => array( 'type' => 'integer' ),
				),
			),
			true
		);

		$this->add(
			'get-logs',
			__( 'Get the SMS log', 'sms-manager' ),
			__( 'Lists the SMS in the log, newest first, with the number, message, status and the error of the gateway. The numbers and messages are personal data.', 'sms-manager' ),
			array(
				'status'   => array(
					'type'    => 'string',
					'enum'    => array_merge( array( '' ), array_keys( Logs::get_statuses() ) ),
					'default' => '',
				),
				'search'   => array(
					'type'        => 'string',
					'description' => __( 'Search in the number and the message.', 'sms-manager' ),
					'default'     => '',
				),
				'page'     => array(
					'type'    => 'integer',
					'minimum' => 1,
					'default' => 1,
				),
				'per_page' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 50,
					'default' => 20,
				),
			),
			array(),
			array(
				'total' => array( 'type' => 'integer' ),
				'items' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'object' ),
				),
			),
			true
		);

		$this->add(
			'send-test-sms',
			__( 'Send a test SMS', 'sms-manager' ),
			__( 'Sends the standard test SMS to one number, to check the gateway. The gateway may charge for it. In test mode it is only written to the log.', 'sms-manager' ),
			array(
				'phone' => array(
					'type'        => 'string',
					'minLength'   => 1,
					'description' => __( 'Phone number in international format, for example +447700900123.', 'sms-manager' ),
				),
			),
			array( 'phone' ),
			array(
				'log_id' => array( 'type' => 'integer' ),
				'status' => array( 'type' => 'string' ),
				'to'     => array( 'type' => 'string' ),
			),
			false
		);
	}

	/**
	 * Register one ability. `get-status` runs get_status().
	 *
	 * @param string   $name        Name without the namespace.
	 * @param string   $label       Label.
	 * @param string   $description Description.
	 * @param array    $properties  Input properties.
	 * @param string[] $required    Required properties.
	 * @param array    $output      Output properties.
	 * @param bool     $is_readonly Whether it changes nothing.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	protected function add( $name, $label, $description, $properties, $required, $output, $is_readonly ) {
		$input = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);

		if ( $required ) {
			$input['required'] = $required;
		} else {
			$input['default'] = array();
		}

		wp_register_ability(
			self::CATEGORY . '/' . $name,
			array(
				'label'               => $label,
				'description'         => $description,
				'category'            => self::CATEGORY,
				'input_schema'        => $input,
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => $output,
				),
				'execute_callback'    => function ( $input = array() ) use ( $name, $properties ) {
					$input = (array) $input;
					foreach ( $properties as $key => $property ) {
						if ( ! isset( $input[ $key ] ) && isset( $property['default'] ) ) {
							$input[ $key ] = $property['default'];
						}
					}

					return call_user_func( array( $this, str_replace( '-', '_', $name ) ), $input );
				},
				'permission_callback' => function () {
					return current_user_can( 'manage_options' ) && current_user_can( smsm_get_capability() );
				},
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => $is_readonly,
						'destructive' => false,
						'idempotent'  => $is_readonly,
					),
					'show_in_rest' => true,
					// Connector plugins offer abilities with this flag as MCP tools.
					'mcp'          => array(
						'public' => true,
						'type'   => 'tool',
					),
				),
			)
		);
	}

	/**
	 * Get the state of the plugin.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function get_status() {
		$gateway = smsm_gateways()->get_active();

		return array(
			'enabled'            => smsm_is_enabled(),
			'test_mode'          => smsm_is_test_mode(),
			'gateway'            => $gateway ? $gateway->get_id() : '',
			'gateway_name'       => $gateway ? $gateway->get_name() : '',
			'gateway_configured' => $gateway ? $gateway->is_configured() : false,
			'delivery_reports'   => $gateway && $gateway->supports_delivery_reports() && Webhooks::is_available(),
			'last_30_days'       => Logs::count_by_status( 30 ),
		);
	}

	/**
	 * Get the log.
	 *
	 * @param array $input The input.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function get_logs( $input ) {
		return array(
			'total' => Logs::query( array_merge( $input, array( 'count' => true ) ) ),
			'items' => array_map( array( Controller::class, 'prepare' ), Logs::query( $input ) ),
		);
	}

	/**
	 * Send the test SMS.
	 *
	 * @param array $input The input.
	 *
	 * @since 2.2.0
	 * @return array|\WP_Error
	 */
	public function send_test_sms( $input ) {
		$result = smsm_send_sms(
			sanitize_text_field( $input['phone'] ),
			smsm_get_test_message(),
			array(
				'country'   => smsm_get_default_country(),
				'context'   => 'test',
				'immediate' => true,
				'force'     => true,
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$row = Logs::get( $result );

		return array(
			'log_id' => $row->id,
			'status' => $row->status,
			'to'     => $row->recipient,
		);
	}
}
