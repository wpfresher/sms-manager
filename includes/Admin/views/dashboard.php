<?php
/**
 * Dashboard screen.
 *
 * @var array                             $counts  Messages by status in the last 30 days.
 * @var \SMSManager\Gateways\Gateway|null $gateway The active gateway.
 * @var object[]                          $recent  The latest log rows.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_statuses = \SMSManager\Logs::get_statuses();
$smsm_redirect = smsm_admin_url();
?>
<?php
\SMSManager\Admin\Admin::header(
	__( 'Dashboard', 'sms-manager' ),
	array(
		'subtitle' => __( 'An overview of the SMS sent in the last 30 days.', 'sms-manager' ),
		'sidebar'  => false,
	)
);
?>

	<div class="smsm-stats">
		<div class="smsm-card smsm-stat"><span class="smsm-stat__num"><?php echo esc_html( number_format_i18n( $counts['sent'] + $counts['delivered'] ) ); ?></span><span class="smsm-stat__label"><?php esc_html_e( 'Sent in the last 30 days', 'sms-manager' ); ?></span></div>
		<div class="smsm-card smsm-stat"><span class="smsm-stat__num smsm-stat__num--failed"><?php echo esc_html( number_format_i18n( $counts['failed'] ) ); ?></span><span class="smsm-stat__label"><?php esc_html_e( 'Failed', 'sms-manager' ); ?></span></div>
		<div class="smsm-card smsm-stat"><span class="smsm-stat__num"><?php echo esc_html( number_format_i18n( $counts['queued'] ) ); ?></span><span class="smsm-stat__label"><?php esc_html_e( 'Waiting in the queue', 'sms-manager' ); ?></span></div>
		<div class="smsm-card smsm-stat"><span class="smsm-stat__num"><?php echo esc_html( number_format_i18n( $counts['test'] ) ); ?></span><span class="smsm-stat__label"><?php esc_html_e( 'Recorded in test mode', 'sms-manager' ); ?></span></div>
	</div>

	<div class="smsm-columns">
		<div class="smsm-card">
			<h2><?php esc_html_e( 'Status', 'sms-manager' ); ?></h2>
			<ul class="smsm-checklist">
				<li class="<?php echo smsm_is_enabled() ? 'is-ok' : 'is-todo'; ?>">
					<?php smsm_is_enabled() ? esc_html_e( 'SMS sending is on.', 'sms-manager' ) : esc_html_e( 'SMS sending is off.', 'sms-manager' ); ?>
					<a href="<?php echo esc_url( smsm_admin_url( 'settings' ) ); ?>"><?php esc_html_e( 'Settings', 'sms-manager' ); ?></a>
				</li>
				<li class="<?php echo smsm_is_test_mode() || ( $gateway && $gateway->is_configured() ) ? 'is-ok' : 'is-todo'; ?>">
					<?php
					if ( smsm_is_test_mode() ) {
						esc_html_e( 'Test mode is on: messages are logged, not sent.', 'sms-manager' );
					} elseif ( $gateway && $gateway->is_configured() ) {
						/* translators: %s: gateway name */
						printf( esc_html__( 'Sending through %s.', 'sms-manager' ), '<strong>' . esc_html( $gateway->get_name() ) . '</strong>' );
					} else {
						esc_html_e( 'No gateway is set up yet.', 'sms-manager' );
					}
					?>
					<a href="<?php echo esc_url( smsm_admin_url( 'gateways' ) ); ?>"><?php esc_html_e( 'Gateways', 'sms-manager' ); ?></a>
				</li>
				<li class="<?php echo smsm_is_woocommerce_active() ? 'is-ok' : 'is-todo'; ?>">
					<?php smsm_is_woocommerce_active() ? esc_html_e( 'WooCommerce is active: order SMS are available.', 'sms-manager' ) : esc_html_e( 'WooCommerce is not active, so order SMS are not sent.', 'sms-manager' ); ?>
					<?php if ( smsm_is_woocommerce_active() ) : ?>
						<a href="<?php echo esc_url( smsm_admin_url( 'notifications' ) ); ?>"><?php esc_html_e( 'Notifications', 'sms-manager' ); ?></a>
					<?php endif; ?>
				</li>
				<li class="<?php echo smsm_is_login_enabled() ? 'is-ok' : 'is-todo'; ?>">
					<?php
					if ( smsm_is_login_enabled() ) {
						$smsm_codes = \SMSManager\Login\Otp::get_stats( 30 );
						printf(
							/* translators: 1: codes sent, 2: codes entered correctly, 3: requests blocked */
							esc_html__( 'Login codes in the last 30 days: %1$s sent, %2$s used, %3$s requests blocked.', 'sms-manager' ),
							esc_html( number_format_i18n( $smsm_codes['sent'] ) ),
							esc_html( number_format_i18n( $smsm_codes['verified'] ) ),
							esc_html( number_format_i18n( $smsm_codes['blocked'] ) )
						);
					} else {
						esc_html_e( 'Login with an SMS code is off.', 'sms-manager' );
					}
					?>
					<a href="<?php echo esc_url( smsm_admin_url( 'settings', array( 'tab' => 'login' ) ) ); ?>"><?php esc_html_e( 'Login & OTP', 'sms-manager' ); ?></a>
				</li>
			</ul>
			<p><a href="<?php echo esc_url( smsm_admin_url( 'setup' ) ); ?>" class="button"><?php esc_html_e( 'Run the setup wizard', 'sms-manager' ); ?></a></p>
		</div>

		<div class="smsm-card">
			<h2><?php esc_html_e( 'Send a test SMS', 'sms-manager' ); ?></h2>
			<?php require __DIR__ . '/test-form.php'; ?>
		</div>
	</div>

	<div class="smsm-card">
		<h2><?php esc_html_e( 'Latest messages', 'sms-manager' ); ?></h2>
		<?php if ( empty( $recent ) ) : ?>
			<p><?php esc_html_e( 'No SMS yet. Send a test SMS to see it here.', 'sms-manager' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Date', 'sms-manager' ); ?></th><th><?php esc_html_e( 'To', 'sms-manager' ); ?></th><th><?php esc_html_e( 'Message', 'sms-manager' ); ?></th><th><?php esc_html_e( 'Status', 'sms-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $recent as $smsm_row ) : ?>
						<tr>
							<td><?php echo esc_html( get_date_from_gmt( $smsm_row->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
							<td><?php echo esc_html( $smsm_row->recipient ); ?></td>
							<td><?php echo esc_html( wp_html_excerpt( $smsm_row->message, 80, '…' ) ); ?></td>
							<td><span class="smsm-status smsm-status--<?php echo esc_attr( $smsm_row->status ); ?>"><?php echo esc_html( isset( $smsm_statuses[ $smsm_row->status ] ) ? $smsm_statuses[ $smsm_row->status ] : $smsm_row->status ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><a href="<?php echo esc_url( smsm_admin_url( 'logs' ) ); ?>"><?php esc_html_e( 'View the full log', 'sms-manager' ); ?></a></p>
		<?php endif; ?>
	</div>

	<?php
	/**
	 * Fires at the end of the dashboard.
	 *
	 * @since 2.0.0
	 */
	do_action( 'smsm_dashboard_after' );
	?>
<?php \SMSManager\Admin\Admin::footer(); ?>
