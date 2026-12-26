<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The SMS log: one row per message, in the {prefix}smsm_logs table.
 *
 * Dates are stored in UTC (`Y-m-d H:i:s`) and shown in the site's time zone.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Logs {

	/**
	 * Statuses a message can have.
	 *
	 * @since 2.0.0
	 * @return array Status => label.
	 */
	public static function get_statuses() {
		return array(
			'queued'    => __( 'Queued', 'sms-manager' ),
			'sent'      => __( 'Sent', 'sms-manager' ),
			'delivered' => __( 'Delivered', 'sms-manager' ),
			'failed'    => __( 'Failed', 'sms-manager' ),
			'test'      => __( 'Test', 'sms-manager' ),
			'skipped'   => __( 'Skipped', 'sms-manager' ),
		);
	}

	/**
	 * Get the table name.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'smsm_logs';
	}

	/**
	 * Get the CREATE TABLE statement for dbDelta().
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_schema() {
		global $wpdb;

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  recipient varchar(32) NOT NULL DEFAULT '',
  message text NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'queued',
  gateway varchar(64) NOT NULL DEFAULT '',
  gateway_message_id varchar(191) NOT NULL DEFAULT '',
  error text NULL,
  attempts smallint(5) unsigned NOT NULL DEFAULT 0,
  segments smallint(5) unsigned NOT NULL DEFAULT 0,
  context varchar(64) NOT NULL DEFAULT '',
  object_type varchar(32) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  dedupe_key varchar(191) NOT NULL DEFAULT '',
  meta longtext NULL,
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY status_created (status,created_at),
  KEY recipient (recipient),
  KEY object (object_type,object_id),
  KEY dedupe_key (dedupe_key),
  KEY gateway_message_id (gateway_message_id)
) {$collate};";
	}

	/**
	 * Insert a log row.
	 *
	 * @param array $data Column => value.
	 *
	 * @since 2.0.0
	 * @return int The new row ID, 0 on failure.
	 */
	public static function insert( $data ) {
		global $wpdb;

		$now  = current_time( 'mysql', true );
		$data = array_merge(
			array(
				'created_at' => $now,
				'updated_at' => $now,
				'status'     => 'queued',
				'message'    => '',
			),
			self::prepare( $data )
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table, no WP API.
		$inserted = $wpdb->insert( self::table(), $data );

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Update a log row.
	 *
	 * @param int   $id   The row ID.
	 * @param array $data Column => value.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$data               = self::prepare( $data );
		$data['updated_at'] = current_time( 'mysql', true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return false !== $wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Set the status of a queued row. A delivery report that came first is kept.
	 *
	 * @param int    $id     The row ID.
	 * @param string $status The status.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function finish_queued( $id, $status ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$wpdb->update(
			self::table(),
			array( 'status' => $status ),
			array(
				'id'     => absint( $id ),
				'status' => 'queued',
			)
		);
	}

	/**
	 * Count the messages that have waited in the queue for longer than some time.
	 *
	 * @param int $seconds The time. Messages waiting for a retry count from their last attempt.
	 *
	 * @since 2.2.0
	 * @return int
	 */
	public static function count_waiting( $seconds ) {
		global $wpdb;

		$before = gmdate( 'Y-m-d H:i:s', time() - absint( $seconds ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s AND updated_at < %s', self::table(), 'queued', $before ) );
	}

	/**
	 * Get a log row.
	 *
	 * @param int $id The row ID.
	 *
	 * @since 2.0.0
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), absint( $id ) ) );

		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * Delete log rows.
	 *
	 * @param int[] $ids Row IDs.
	 *
	 * @since 2.0.0
	 * @return int Rows deleted.
	 */
	public static function delete( $ids ) {
		global $wpdb;

		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( empty( $ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table; placeholders built from the ID count.
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE id IN ({$placeholders})", array_merge( array( self::table() ), $ids ) ) );
	}

	/**
	 * Query log rows.
	 *
	 * @param array $args {
	 *     Optional. Query arguments.
	 *     @type string $status      Status or empty for all.
	 *     @type string $gateway     Gateway ID or empty for all.
	 *     @type string $search      Search in recipient and message.
	 *     @type string $object_type Related object type.
	 *     @type int    $object_id   Related object ID.
	 *     @type string $date_from   Y-m-d, site time.
	 *     @type string $date_to     Y-m-d, site time.
	 *     @type int    $per_page    Rows per page. Default 20.
	 *     @type int    $page        Page number. Default 1.
	 *     @type bool   $count       Return the row count instead of rows.
	 * }
	 *
	 * @since 2.0.0
	 * @return object[]|int
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status'      => '',
				'gateway'     => '',
				'search'      => '',
				'object_type' => '',
				'object_id'   => 0,
				'date_from'   => '',
				'date_to'     => '',
				'per_page'    => 20,
				'page'        => 1,
				'count'       => false,
			)
		);

		$where  = array( '1=1' );
		$values = array( self::table() );

		if ( '' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}

		if ( '' !== $args['gateway'] ) {
			$where[]  = 'gateway = %s';
			$values[] = $args['gateway'];
		}

		if ( '' !== $args['object_type'] ) {
			$where[]  = 'object_type = %s';
			$values[] = $args['object_type'];
		}

		if ( $args['object_id'] ) {
			$where[]  = 'object_id = %d';
			$values[] = absint( $args['object_id'] );
		}

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '( recipient LIKE %s OR message LIKE %s )';
			$values[] = $like;
			$values[] = $like;
		}

		if ( '' !== $args['date_from'] ) {
			$where[]  = 'created_at >= %s';
			$values[] = get_gmt_from_date( $args['date_from'] . ' 00:00:00' );
		}

		if ( '' !== $args['date_to'] ) {
			$where[]  = 'created_at <= %s';
			$values[] = get_gmt_from_date( $args['date_to'] . ' 23:59:59' );
		}

		$where = implode( ' AND ', $where );

		if ( $args['count'] ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Custom table; $where holds only placeholders.
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where}", $values ) );
		}

		$per_page = max( 1, absint( $args['per_page'] ) );
		$offset   = ( max( 1, absint( $args['page'] ) ) - 1 ) * $per_page;
		$values[] = $per_page;
		$values[] = $offset;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Custom table; $where holds only placeholders.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $values ) );

		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Count messages by status since a date.
	 *
	 * @param int $days Number of days back from now.
	 *
	 * @since 2.0.0
	 * @return array Status => count.
	 */
	public static function count_by_status( $days = 30 ) {
		global $wpdb;

		$since = gmdate( 'Y-m-d H:i:s', time() - absint( $days ) * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i WHERE created_at >= %s GROUP BY status', self::table(), $since ) );
		$counts = array_fill_keys( array_keys( self::get_statuses() ), 0 );

		foreach ( (array) $rows as $row ) {
			$counts[ $row->status ] = (int) $row->total;
		}

		return $counts;
	}

	/**
	 * Find a recent message with the same dedupe key that was not a failure.
	 *
	 * @param string $key     The dedupe key.
	 * @param int    $seconds How far back to look.
	 *
	 * @since 2.0.0
	 * @return int The row ID, or 0.
	 */
	public static function find_duplicate( $key, $seconds = 600 ) {
		global $wpdb;

		if ( '' === (string) $key ) {
			return 0;
		}

		$since = gmdate( 'Y-m-d H:i:s', time() - absint( $seconds ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE dedupe_key = %s AND created_at >= %s AND status NOT IN ('failed','skipped') ORDER BY id DESC LIMIT 1", self::table(), $key, $since ) );
	}

	/**
	 * Find a row by the message ID its gateway returned.
	 *
	 * @param string $gateway    The gateway ID.
	 * @param string $message_id The gateway's message ID.
	 *
	 * @since 2.1.0
	 * @return object|null
	 */
	public static function find_by_message_id( $gateway, $message_id ) {
		global $wpdb;

		if ( '' === (string) $message_id ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE gateway_message_id = %s AND gateway = %s ORDER BY id DESC LIMIT 1', self::table(), $message_id, $gateway ) );

		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * Delete rows older than the retention period.
	 *
	 * @param int $days Keep rows from the last this many days. 0 keeps everything.
	 *
	 * @since 2.0.0
	 * @return int Rows deleted.
	 */
	public static function purge( $days ) {
		global $wpdb;

		$days = absint( $days );
		if ( 0 === $days ) {
			return 0;
		}

		$before = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no WP API.
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s LIMIT 5000', self::table(), $before ) );
	}

	/**
	 * Get rows sent to one of the given numbers, for the privacy exporter and eraser.
	 *
	 * @param string[] $phones E.164 numbers.
	 * @param int      $limit  Rows per batch.
	 * @param int      $page   Batch number.
	 *
	 * @since 2.0.0
	 * @return object[]
	 */
	public static function get_by_recipients( $phones, $limit = 100, $page = 1 ) {
		global $wpdb;

		$phones = array_values( array_filter( array_map( 'strval', (array) $phones ) ) );
		if ( empty( $phones ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $phones ), '%s' ) );
		$values       = array_merge( array( self::table() ), $phones, array( absint( $limit ), ( max( 1, absint( $page ) ) - 1 ) * absint( $limit ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Custom table; placeholders built from the number count.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE recipient IN ({$placeholders}) ORDER BY id ASC LIMIT %d OFFSET %d", $values ) );

		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Drop the table. Used by uninstall.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function drop_table() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own table on opted-in uninstall.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) );
	}

	/**
	 * Keep only known columns and encode meta.
	 *
	 * @param array $data Column => value.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected static function prepare( $data ) {
		$columns = array( 'created_at', 'updated_at', 'recipient', 'message', 'status', 'gateway', 'gateway_message_id', 'error', 'attempts', 'segments', 'context', 'object_type', 'object_id', 'dedupe_key', 'meta' );
		$data    = array_intersect_key( (array) $data, array_flip( $columns ) );

		if ( isset( $data['meta'] ) && ! is_string( $data['meta'] ) ) {
			$data['meta'] = wp_json_encode( $data['meta'] );
		}

		return $data;
	}

	/**
	 * Cast a database row.
	 *
	 * @param object $row The row.
	 *
	 * @since 2.0.0
	 * @return object
	 */
	protected static function hydrate( $row ) {
		$row->id        = (int) $row->id;
		$row->attempts  = (int) $row->attempts;
		$row->segments  = (int) $row->segments;
		$row->object_id = (int) $row->object_id;
		$meta           = json_decode( (string) $row->meta, true );
		$row->meta      = is_array( $meta ) ? $meta : array();

		return $row;
	}
}
