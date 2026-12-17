<?php
/**
 * SMS log screen.
 *
 * @var \SMSManager\Admin\ListTables\LogsTable $table The list table.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
<div class="wrap smsm-wrap">
	<?php \SMSManager\Admin\Admin::header( __( 'SMS Log', 'sms-manager' ) ); ?>

	<p>
		<?php
		$smsm_days = absint( smsm_get_option( 'log_retention' ) );
		echo esc_html(
			0 === $smsm_days
				? __( 'Every SMS is recorded here with the gateway\'s response. Entries are kept forever.', 'sms-manager' )
				: sprintf(
					/* translators: %d: number of days */
					_n( 'Every SMS is recorded here with the gateway\'s response. Entries are kept for %d day.', 'Every SMS is recorded here with the gateway\'s response. Entries are kept for %d days.', $smsm_days, 'sms-manager' ),
					$smsm_days
				)
		);
		?>
	</p>

	<?php $table->views(); ?>

	<form method="get" id="smsm-log-filters">
		<input type="hidden" name="page" value="smsm-logs">
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Keeps the status filter when searching.
		$smsm_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		?>
		<?php if ( '' !== $smsm_status ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $smsm_status ); ?>">
		<?php endif; ?>
		<?php $table->search_box( __( 'Search SMS', 'sms-manager' ), 'smsm-log-search' ); ?>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="smsm_log_action">
		<?php $table->display(); ?>
	</form>

	<?php
	/**
	 * Fires below the SMS log.
	 *
	 * @since 2.0.0
	 */
	do_action( 'smsm_logs_after' );
	?>
</div>
