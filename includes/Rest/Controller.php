<?php

namespace SMSManager\Rest;

use SMSManager\Logs;
use SMSManager\Webhooks;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * REST API: send an SMS and read the log. Only for users who can manage SMS Manager.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class Controller {

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the routes.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			Webhooks::REST_NAMESPACE,
			'/send',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'send' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'to'         => array(
						'description'       => __( 'Phone number, in international format or national with a country.', 'sms-manager' ),
						'type'              => 'string',
						'required'          => true,
						'minLength'         => 1,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'message'    => array(
						'description'       => __( 'The message.', 'sms-manager' ),
						'type'              => 'string',
						'required'          => true,
						'minLength'         => 1,
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'country'    => array(
						'description'       => __( 'Two-letter country code of a national number.', 'sms-manager' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'gateway'    => array(
						'description'       => __( 'Gateway ID, to use another gateway than the active one.', 'sms-manager' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'background' => array(
						'description' => __( 'Queue the SMS instead of sending it now.', 'sms-manager' ),
						'type'        => 'boolean',
						'default'     => false,
					),
				),
			)
		);

		register_rest_route(
			Webhooks::REST_NAMESPACE,
			'/logs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_logs' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'status'    => array(
						'type'    => 'string',
						'enum'    => array_merge( array( '' ), array_keys( Logs::get_statuses() ) ),
						'default' => '',
					),
					'gateway'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'search'    => array(
						'description'       => __( 'Search in the number and the message.', 'sms-manager' ),
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'date_from' => self::date_arg(),
					'date_to'   => self::date_arg(),
					'page'      => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page'  => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 20,
					),
				),
			)
		);

		register_rest_route(
			Webhooks::REST_NAMESPACE,
			'/logs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_log' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Schema of a date argument.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	protected static function date_arg() {
		return array(
			'description' => __( 'Date in the site\'s time zone, YYYY-MM-DD.', 'sms-manager' ),
			'type'        => 'string',
			'pattern'     => '^(\d{4}-\d{2}-\d{2})?$',
			'default'     => '',
		);
	}

	/**
	 * Whether the user can manage SMS Manager.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( smsm_get_capability() );
	}

	/**
	 * Send an SMS.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function send( $request ) {
		$gateway = $request['gateway'];

		if ( '' !== $gateway && ! smsm_gateways()->get( $gateway ) ) {
			return new \WP_Error( 'smsm_unknown_gateway', __( 'There is no gateway with this ID.', 'sms-manager' ), array( 'status' => 400 ) );
		}

		$result = smsm_send_sms(
			$request['to'],
			$request['message'],
			array(
				'country'   => '' !== $request['country'] ? $request['country'] : smsm_get_default_country(),
				'gateway'   => $gateway,
				'context'   => 'rest_api',
				'immediate' => ! $request['background'],
				'force'     => true,
			)
		);

		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 'smsm_send_failed' === $result->get_error_code() ? 502 : 400 ) );

			return $result;
		}

		return new \WP_REST_Response( self::prepare( Logs::get( $result ) ), 201 );
	}

	/**
	 * List the log.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response
	 */
	public function get_logs( $request ) {
		$args = array();
		foreach ( array( 'status', 'gateway', 'search', 'date_from', 'date_to', 'page', 'per_page' ) as $key ) {
			$args[ $key ] = $request[ $key ];
		}

		$total    = Logs::query( array_merge( $args, array( 'count' => true ) ) );
		$response = new \WP_REST_Response( array_map( array( __CLASS__, 'prepare' ), Logs::query( $args ) ) );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) ceil( $total / $request['per_page'] ) );

		return $response;
	}

	/**
	 * Get one log entry.
	 *
	 * @param \WP_REST_Request $request The request.
	 *
	 * @since 2.2.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_log( $request ) {
		$row = Logs::get( $request['id'] );

		return $row ? new \WP_REST_Response( self::prepare( $row ) ) : new \WP_Error( 'smsm_not_found', __( 'The SMS was not found.', 'sms-manager' ), array( 'status' => 404 ) );
	}

	/**
	 * Get a log row as shown by the REST API, WP-CLI and the abilities. Dates are in UTC.
	 *
	 * @param object $row The log row.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function prepare( $row ) {
		return array(
			'id'                 => $row->id,
			'created_at'         => mysql_to_rfc3339( $row->created_at ) . 'Z',
			'updated_at'         => mysql_to_rfc3339( $row->updated_at ) . 'Z',
			'to'                 => $row->recipient,
			'message'            => $row->message,
			'status'             => $row->status,
			'gateway'            => $row->gateway,
			'gateway_message_id' => $row->gateway_message_id,
			'error'              => (string) $row->error,
			'attempts'           => $row->attempts,
			'segments'           => $row->segments,
			'context'            => $row->context,
			'object_type'        => $row->object_type,
			'object_id'          => $row->object_id,
		);
	}
}
