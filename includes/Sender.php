<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Sends messages: validates the number, writes the log row, queues it and tries the gateways.
 *
 * A message is tried on every gateway in the chain (one gateway in the free plugin; Pro adds
 * failover) within the same job. Background jobs are retried up to 3 times with a growing delay.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Sender {

	/**
	 * How many times a background message is tried before it is marked failed.
	 *
	 * @var int
	 * @since 2.0.0
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * Queue and send a message. See smsm_send_sms() for the arguments.
	 *
	 * @param string $to      Phone number.
	 * @param string $message The message.
	 * @param array  $args    Arguments.
	 *
	 * @since 2.0.0
	 * @return int|\WP_Error The log ID, or an error.
	 */
	public static function send( $to, $message, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'country'     => '',
				'context'     => 'manual',
				'object_type' => '',
				'object_id'   => 0,
				'dedupe_key'  => '',
				'immediate'   => false,
				'sensitive'   => false,
				'gateway'     => '',
				'force'       => false,
				'data'        => array(),
			)
		);

		if ( ! smsm_is_enabled() && ! $args['force'] ) {
			return new \WP_Error( 'smsm_disabled', __( 'SMS sending is turned off in SMS Manager → Settings.', 'sms-manager' ) );
		}

		$message = trim( (string) $message );
		if ( '' === $message ) {
			return new \WP_Error( 'smsm_empty_message', __( 'The SMS message is empty.', 'sms-manager' ) );
		}

		$phone = Phone::format( $to, $args['country'] );

		if ( '' !== $args['dedupe_key'] && Logs::find_duplicate( $args['dedupe_key'] ) ) {
			return new \WP_Error( 'smsm_duplicate', __( 'The same SMS was already sent a moment ago.', 'sms-manager' ) );
		}

		/**
		 * Filter a message before it is queued. Return a WP_Error to stop it.
		 *
		 * @param array $data { to: string, message: string, args: array }.
		 *
		 * @since 2.0.0
		 */
		$data = apply_filters(
			'smsm_before_send',
			array(
				'to'      => $phone,
				'message' => $message,
				'args'    => $args,
			)
		);

		$row = array(
			'recipient'   => $phone,
			'context'     => sanitize_key( $args['context'] ),
			'object_type' => sanitize_key( $args['object_type'] ),
			'object_id'   => absint( $args['object_id'] ),
			'dedupe_key'  => substr( (string) $args['dedupe_key'], 0, 191 ),
			'meta'        => array(
				'sensitive' => (bool) $args['sensitive'],
				'gateway'   => sanitize_key( $args['gateway'] ),
			),
		);

		if ( is_wp_error( $data ) ) {
			Logs::insert(
				array_merge(
					$row,
					array(
						'message' => self::loggable( $message, $args['sensitive'] ),
						'status'  => 'skipped',
						'error'   => $data->get_error_message(),
					)
				)
			);

			return $data;
		}

		$phone   = (string) $data['to'];
		$message = (string) $data['message'];

		$row['recipient'] = $phone;
		$row['message']   = self::loggable( $message, $args['sensitive'] );
		$row['segments']  = smsm_count_segments( $message )['segments'];

		if ( ! Phone::is_valid( $phone ) ) {
			$error = new \WP_Error(
				'smsm_invalid_phone',
				sprintf(
					/* translators: %s: phone number */
					__( '%s is not a valid international phone number.', 'sms-manager' ),
					'' === $phone ? __( 'The phone number', 'sms-manager' ) : $phone
				)
			);

			Logs::insert(
				array_merge(
					$row,
					array(
						'status' => 'failed',
						'error'  => $error->get_error_message(),
					)
				)
			);

			return $error;
		}

		$log_id = Logs::insert( $row );
		if ( ! $log_id ) {
			return new \WP_Error( 'smsm_log_failed', __( 'The SMS could not be saved to the log.', 'sms-manager' ) );
		}

		$immediate = $args['immediate'] || $args['sensitive'] || 'yes' !== smsm_get_option( 'send_in_background' );

		if ( $immediate ) {
			$result = self::process( $log_id, $message, false, (array) $args['data'] );

			return is_wp_error( $result ) ? $result : $log_id;
		}

		Queue::push( $log_id );

		return $log_id;
	}

	/**
	 * Try to send a logged message.
	 *
	 * @param int         $log_id     The log row ID.
	 * @param string|null $message    The real message, when the log holds a masked copy.
	 * @param bool        $background Whether this runs from the queue (failed attempts are retried).
	 * @param array       $data       Values passed to the gateways and never stored, such as a one-time code.
	 *
	 * @since 2.0.0
	 * @return true|\WP_Error
	 */
	public static function process( $log_id, $message = null, $background = true, $data = array() ) {
		$row = Logs::get( $log_id );

		if ( ! $row || 'queued' !== $row->status ) {
			return new \WP_Error( 'smsm_not_queued', __( 'This SMS is not waiting to be sent.', 'sms-manager' ) );
		}

		$message  = null === $message ? $row->message : (string) $message;
		$args     = array(
			'log_id'      => $row->id,
			'context'     => $row->context,
			'object_type' => $row->object_type,
			'object_id'   => $row->object_id,
			'gateway'     => isset( $row->meta['gateway'] ) ? $row->meta['gateway'] : '',
			'data'        => $data,
		);
		$chain    = smsm_gateways()->get_chain( $row->recipient, $args );
		$attempts = $row->attempts + 1;
		$errors   = array();

		if ( empty( $chain ) ) {
			$errors[] = __( 'No SMS gateway is set up. Choose one in SMS Manager → Gateways, or turn on test mode.', 'sms-manager' );
		}

		foreach ( $chain as $gateway ) {
			if ( ! $gateway->is_configured() ) {
				$errors[] = sprintf(
					/* translators: %s: gateway name */
					__( '%s is missing required settings.', 'sms-manager' ),
					$gateway->get_name()
				);
				continue;
			}

			$result = $gateway->send( $row->recipient, $message, $args );

			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
				continue;
			}

			Logs::update(
				$row->id,
				array(
					'gateway'            => $gateway->get_id(),
					'gateway_message_id' => isset( $result['id'] ) ? substr( (string) $result['id'], 0, 191 ) : '',
					'attempts'           => $attempts,
					'error'              => empty( $errors ) ? null : implode( ' | ', $errors ),
				)
			);
			Logs::finish_queued( $row->id, $gateway->is_live() ? 'sent' : 'test' );

			if ( $gateway->is_live() ) {
				update_option( 'smsm_sent_count', absint( get_option( 'smsm_sent_count', 0 ) ) + 1, false );
			}

			/**
			 * Fires after a message is sent (or recorded in test mode).
			 *
			 * @param int                          $log_id  The log row ID.
			 * @param \SMSManager\Gateways\Gateway $gateway The gateway that sent it.
			 * @param array                        $result  The gateway result.
			 *
			 * @since 2.0.0
			 */
			do_action( 'smsm_message_sent', $row->id, $gateway, $result );

			return true;
		}

		$error = implode( ' | ', $errors );

		if ( $background && $attempts < self::MAX_ATTEMPTS ) {
			Logs::update(
				$row->id,
				array(
					'attempts' => $attempts,
					'error'    => $error,
				)
			);

			// Wait 1 minute after the first failure and 5 after the second.
			Queue::push( $row->id, 1 === $attempts ? MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS );

			return new \WP_Error( 'smsm_retry', $error );
		}

		Logs::update(
			$row->id,
			array(
				'status'   => 'failed',
				'attempts' => $attempts,
				'error'    => $error,
			)
		);

		/**
		 * Fires when a message failed on every gateway and will not be retried.
		 *
		 * @param int    $log_id The log row ID.
		 * @param string $error  The errors.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_message_failed', $row->id, $error );

		return new \WP_Error( 'smsm_send_failed', $error );
	}

	/**
	 * Send a logged message again, as a new log row.
	 *
	 * @param int $log_id The log row ID.
	 *
	 * @since 2.0.0
	 * @return int|\WP_Error The new log ID.
	 */
	public static function resend( $log_id ) {
		$row = Logs::get( $log_id );

		if ( ! $row ) {
			return new \WP_Error( 'smsm_not_found', __( 'The SMS was not found.', 'sms-manager' ) );
		}

		if ( ! empty( $row->meta['sensitive'] ) ) {
			return new \WP_Error( 'smsm_sensitive', __( 'Messages with a code cannot be sent again.', 'sms-manager' ) );
		}

		return self::send(
			$row->recipient,
			$row->message,
			array(
				'context'     => $row->context,
				'object_type' => $row->object_type,
				'object_id'   => $row->object_id,
				'immediate'   => true,
				'force'       => true,
			)
		);
	}

	/**
	 * Get the copy of a message stored in the log. Codes in sensitive messages are masked.
	 *
	 * @param string $message   The message.
	 * @param bool   $sensitive Whether the message holds a code.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected static function loggable( $message, $sensitive ) {
		return $sensitive ? preg_replace( '/\d/', '•', $message ) : $message;
	}
}
