<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Sends queued messages in the background.
 *
 * Uses Action Scheduler (bundled with WooCommerce) in the `sms-manager` group, and falls back to
 * WP-Cron single events when Action Scheduler is not available. Also purges old log rows daily.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Queue {

	/**
	 * Hook that sends one queued message.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	const SEND_HOOK = 'smsm_send_queued_sms';

	/**
	 * Daily log purge hook.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	const PURGE_HOOK = 'smsm_purge_logs';

	/**
	 * Action Scheduler group.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	const GROUP = 'sms-manager';

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( self::SEND_HOOK, array( __CLASS__, 'run' ) );
		add_action( self::PURGE_HOOK, array( __CLASS__, 'purge' ) );
		add_action( 'init', array( __CLASS__, 'schedule_purge' ), 20 );
	}

	/**
	 * Queue a message.
	 *
	 * @param int $log_id The log row ID.
	 * @param int $delay  Seconds to wait.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function push( $log_id, $delay = 0 ) {
		self::schedule( self::SEND_HOOK, array( 'log_id' => absint( $log_id ) ), $delay );
	}

	/**
	 * Run a hook in the background.
	 *
	 * @param string $hook  The hook.
	 * @param array  $args  The hook arguments.
	 * @param int    $delay Seconds to wait.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function schedule( $hook, $args, $delay = 0 ) {
		if ( function_exists( 'as_schedule_single_action' ) && function_exists( 'as_enqueue_async_action' ) ) {
			if ( $delay > 0 ) {
				as_schedule_single_action( time() + $delay, $hook, $args, self::GROUP );
			} else {
				as_enqueue_async_action( $hook, $args, self::GROUP );
			}

			return;
		}

		wp_schedule_single_event( time() + max( 0, (int) $delay ), $hook, $args );
	}

	/**
	 * Send one queued message.
	 *
	 * @param int $log_id The log row ID.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function run( $log_id ) {
		Sender::process( absint( $log_id ) );
	}

	/**
	 * Schedule the daily purge.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function schedule_purge() {
		if ( ! wp_next_scheduled( self::PURGE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PURGE_HOOK );
		}
	}

	/**
	 * Delete log rows older than the retention setting.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function purge() {
		/**
		 * Filter how many days log rows are kept. 0 keeps them forever.
		 *
		 * @param int $days The retention period in days.
		 *
		 * @since 2.0.0
		 */
		$days = (int) apply_filters( 'smsm_log_retention_days', absint( smsm_get_option( 'log_retention' ) ) );

		Logs::purge( $days );
		Login\Otp::purge();
	}

	/**
	 * Remove every scheduled event of the plugin.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function unschedule_all() {
		wp_clear_scheduled_hook( self::PURGE_HOOK );
		wp_unschedule_hook( self::SEND_HOOK );
		wp_unschedule_hook( Notifications\WordPress::WELCOME_HOOK );

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( '', array(), self::GROUP );
		}
	}
}
