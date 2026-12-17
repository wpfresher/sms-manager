<?php
/**
 * Settings screen.
 *
 * @var array  $tabs The tabs.
 * @var string $tab  The current tab.
 *
 * @since 2.0.0
 * @package SMSManager
 */

use SMSManager\Admin\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_retention = absint( smsm_get_option( 'log_retention' ) );
?>
<?php
Admin::header(
	__( 'Settings', 'sms-manager' ),
	array( 'subtitle' => __( 'Options for sending, the SMS log and your data.', 'sms-manager' ) )
);
?>

	<?php if ( count( $tabs ) > 1 ) : ?>
		<nav class="nav-tab-wrapper smsm-tabs">
			<?php foreach ( $tabs as $smsm_key => $smsm_label ) : ?>
				<a href="<?php echo esc_url( smsm_admin_url( 'settings', array( 'tab' => $smsm_key ) ) ); ?>" class="nav-tab<?php echo $smsm_key === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $smsm_label ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( 'general' !== $tab ) : ?>
		<?php
		/**
		 * Render a custom Settings tab.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_settings_tab_' . $tab );
		?>
	<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="smsm_save_settings">
		<?php wp_nonce_field( 'smsm_save_settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'SMS sending', 'sms-manager' ); ?></th>
				<td>
					<label><input type="checkbox" name="enabled" value="yes" <?php checked( smsm_is_enabled() ); ?>> <?php esc_html_e( 'Send automatic SMS', 'sms-manager' ); ?></label>
					<p class="description"><?php esc_html_e( 'The main switch. When it is off, no automatic SMS are sent. Test SMS and SMS you send by hand from an order still work.', 'sms-manager' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Background sending', 'sms-manager' ); ?></th>
				<td>
					<label><input type="checkbox" name="send_in_background" value="yes" <?php checked( smsm_get_option( 'send_in_background' ), 'yes' ); ?>> <?php esc_html_e( 'Send automatic SMS in the background', 'sms-manager' ); ?></label>
					<p class="description"><?php esc_html_e( 'Recommended. Checkout and order updates don\'t wait for the gateway, and failed messages are retried up to 3 times. Uses Action Scheduler when WooCommerce is active, otherwise WP-Cron.', 'sms-manager' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smsm-log-retention"><?php esc_html_e( 'Keep the SMS log for', 'sms-manager' ); ?></label></th>
				<td>
					<select id="smsm-log-retention" name="log_retention">
						<?php foreach ( Admin::get_retention_options() as $smsm_days ) : ?>
							<option value="<?php echo esc_attr( $smsm_days ); ?>" <?php selected( $smsm_retention, $smsm_days ); ?>>
								<?php
								echo 0 === $smsm_days
									? esc_html__( 'Forever', 'sms-manager' )
									/* translators: %d: number of days */
									: esc_html( sprintf( _n( '%d day', '%d days', $smsm_days, 'sms-manager' ), $smsm_days ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Older entries are deleted once a day. The log holds phone numbers, so keep it only as long as you need it.', 'sms-manager' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Remove data on uninstall', 'sms-manager' ); ?></th>
				<td>
					<label><input type="checkbox" name="delete_data_on_uninstall" value="yes" <?php checked( get_option( 'smsm_delete_data_on_uninstall', 'no' ), 'yes' ); ?>> <?php esc_html_e( 'Delete all SMS Manager settings and the SMS log when the plugin is deleted.', 'sms-manager' ); ?></label>
				</td>
			</tr>
			<?php
			/**
			 * Fires at the end of the general settings table.
			 *
			 * @since 2.0.0
			 */
			do_action( 'smsm_settings_general_after' );
			?>
		</table>
		<?php submit_button(); ?>
	</form>
	<?php endif; ?>
<?php Admin::footer(); ?>
