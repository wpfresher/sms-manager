<?php

namespace SMSManager;

use SMSManager\Rest\Controller;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Sends SMS and reads the SMS log.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class Cli {

	/**
	 * Sends an SMS.
	 *
	 * ## OPTIONS
	 *
	 * <phone>
	 * : The phone number, in international format or national with --country.
	 *
	 * <message>
	 * : The message.
	 *
	 * [--country=<code>]
	 * : Two-letter country code of a national number.
	 *
	 * [--gateway=<id>]
	 * : Use this gateway instead of the active one.
	 *
	 * [--background]
	 * : Queue the SMS instead of sending it now.
	 *
	 * [--porcelain]
	 * : Print only the ID of the log entry.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp sms send +447700900123 "Your table is ready."
	 *     Success: SMS sent to +447700900123 (log entry 12, status sent).
	 *
	 * @param array $args       Arguments.
	 * @param array $assoc_args Options.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function send( $args, $assoc_args ) {
		$this->deliver( $args[0], $args[1], $assoc_args, 'wp_cli' );
	}

	/**
	 * Sends a test SMS, to check the gateway.
	 *
	 * ## OPTIONS
	 *
	 * <phone>
	 * : The phone number.
	 *
	 * [--country=<code>]
	 * : Two-letter country code of a national number.
	 *
	 * [--gateway=<id>]
	 * : Test this gateway instead of the active one.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp sms test +447700900123
	 *     Success: SMS sent to +447700900123 (log entry 13, status sent).
	 *
	 * @param array $args       Arguments.
	 * @param array $assoc_args Options.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function test( $args, $assoc_args ) {
		$this->deliver( $args[0], smsm_get_test_message(), $assoc_args, 'test' );
	}

	/**
	 * Lists the SMS log, newest first.
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : queued, sent, delivered, failed, test or skipped.
	 *
	 * [--gateway=<id>]
	 * : Only SMS of this gateway.
	 *
	 * [--search=<text>]
	 * : Search in the number and the message.
	 *
	 * [--limit=<number>]
	 * : How many entries to list.
	 * ---
	 * default: 20
	 * ---
	 *
	 * [--fields=<fields>]
	 * : Fields to show, separated by commas.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - ids
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp sms logs --status=failed --format=csv
	 *
	 * @param array $args       Arguments.
	 * @param array $assoc_args Options.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public function logs( $args, $assoc_args ) {
		$status = isset( $assoc_args['status'] ) ? $assoc_args['status'] : '';

		if ( '' !== $status && ! array_key_exists( $status, Logs::get_statuses() ) ) {
			\WP_CLI::error( sprintf( 'Unknown status "%1$s". Use one of: %2$s.', $status, implode( ', ', array_keys( Logs::get_statuses() ) ) ) );
		}

		$query = array(
			'status'   => $status,
			'gateway'  => isset( $assoc_args['gateway'] ) ? $assoc_args['gateway'] : '',
			'search'   => isset( $assoc_args['search'] ) ? $assoc_args['search'] : '',
			'per_page' => max( 1, absint( $assoc_args['limit'] ) ),
		);

		if ( 'count' === $assoc_args['format'] ) {
			\WP_CLI::line( (string) Logs::query( array_merge( $query, array( 'count' => true ) ) ) );
			return;
		}

		$rows = array_map( array( Controller::class, 'prepare' ), Logs::query( $query ) );

		if ( 'ids' === $assoc_args['format'] ) {
			\WP_CLI::line( implode( ' ', wp_list_pluck( $rows, 'id' ) ) );
			return;
		}

		$fields = isset( $assoc_args['fields'] ) ? explode( ',', $assoc_args['fields'] ) : array( 'id', 'created_at', 'to', 'message', 'status', 'gateway', 'error' );
		\WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array_map( 'trim', $fields ) );
	}

	/**
	 * Send an SMS and print the result.
	 *
	 * @param string $phone   The number.
	 * @param string $message The message.
	 * @param array  $options The options.
	 * @param string $context The log context.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	protected function deliver( $phone, $message, $options, $context ) {
		$gateway = isset( $options['gateway'] ) ? $options['gateway'] : '';

		if ( '' !== $gateway && ! smsm_gateways()->get( $gateway ) ) {
			\WP_CLI::error( sprintf( 'Unknown gateway "%1$s". Use one of: %2$s.', $gateway, implode( ', ', array_keys( smsm_gateways()->get_all() ) ) ) );
		}

		$result = smsm_send_sms(
			$phone,
			$message,
			array(
				'country'   => isset( $options['country'] ) ? $options['country'] : smsm_get_default_country(),
				'gateway'   => $gateway,
				'context'   => $context,
				'immediate' => empty( $options['background'] ),
				'force'     => true,
			)
		);

		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result );
		}

		if ( ! empty( $options['porcelain'] ) ) {
			\WP_CLI::line( (string) $result );
			return;
		}

		$row  = Logs::get( $result );
		$text = 'queued' === $row->status ? 'SMS to %1$s queued (log entry %2$d).' : ( 'test' === $row->status ? 'Test mode is on: the SMS to %1$s was written to the log and not sent (log entry %2$d).' : 'SMS sent to %1$s (log entry %2$d, status %3$s).' );
		\WP_CLI::success( sprintf( $text, $row->recipient, $row->id, $row->status ) );
	}
}
