<?php
/**
 * Notifications screen.
 *
 * @var bool   $has_woocommerce Whether WooCommerce is active.
 * @var array  $statuses        Order statuses.
 * @var array  $merge_tags      Merge tags.
 * @var array  $tabs            Tab ID => label.
 * @var string $alerts_class    The class with the alerts of the tab, empty for the order tabs.
 * @var array  $settings        Notification settings.
 * @var string $tab             The current tab.
 *
 * @since 2.0.0
 * @package SMSManager
 */

use SMSManager\Notifications\WooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

\SMSManager\Admin\Admin::header(
	__( 'Notifications', 'sms-manager' ),
	array( 'subtitle' => __( 'Choose which events send an SMS, and what each message says.', 'sms-manager' ) )
);
?>

	<?php if ( ! $has_woocommerce ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'Order and stock SMS need WooCommerce. Install and activate WooCommerce to set them up.', 'sms-manager' ); ?></p></div>
	<?php endif; ?>

	<nav class="nav-tab-wrapper smsm-tabs">
		<?php foreach ( $tabs as $smsm_key => $smsm_label ) : ?>
			<a href="<?php echo esc_url( smsm_admin_url( 'notifications', array( 'tab' => $smsm_key ) ) ); ?>" class="nav-tab<?php echo $smsm_key === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $smsm_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smsm-notifications">
		<input type="hidden" name="action" value="smsm_save_notifications">
		<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
		<?php wp_nonce_field( 'smsm_save_notifications' ); ?>

		<div class="smsm-tags" role="group" aria-label="<?php esc_attr_e( 'Merge tags', 'sms-manager' ); ?>">
			<span class="smsm-tags__label"><?php esc_html_e( 'Insert a merge tag:', 'sms-manager' ); ?></span>
			<?php foreach ( $merge_tags as $smsm_tag => $smsm_description ) : ?>
				<button type="button" class="button button-small smsm-tag" data-tag="<?php echo esc_attr( $smsm_tag ); ?>" title="<?php echo esc_attr( $smsm_description ); ?>"><?php echo esc_html( $smsm_tag ); ?></button>
			<?php endforeach; ?>
		</div>

		<?php if ( '' !== $alerts_class ) : ?>
			<?php require __DIR__ . '/alerts.php'; ?>
		<?php elseif ( 'other' === $tab ) : ?>
			<?php
			$smsm_note = isset( $settings['customer_note'] ) && is_array( $settings['customer_note'] ) ? $settings['customer_note'] : array();
			$smsm_text = ! empty( $smsm_note['template'] ) ? $smsm_note['template'] : WooCommerce::get_default_note_template();
			?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Customer note SMS', 'sms-manager' ); ?></th>
					<td>
						<label><input type="checkbox" name="customer_note_enabled" value="yes" <?php checked( isset( $smsm_note['enabled'] ) ? $smsm_note['enabled'] : 'no', 'yes' ); ?>> <?php esc_html_e( 'Text the customer when you add a note to customer on an order.', 'sms-manager' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="smsm-note-template"><?php esc_html_e( 'Message', 'sms-manager' ); ?></label></th>
					<td>
						<textarea id="smsm-note-template" name="customer_note_template" rows="3" class="large-text smsm-template" data-counter="smsm-note-counter" data-preview="smsm-note-preview"><?php echo esc_textarea( $smsm_text ); ?></textarea>
						<span class="smsm-counter" id="smsm-note-counter" aria-live="polite"></span>
						<p class="smsm-preview" id="smsm-note-preview"></p>
						<p class="description"><?php esc_html_e( '{customer_note} is replaced with the note text.', 'sms-manager' ); ?></p>
					</td>
				</tr>
			</table>
		<?php else : ?>
			<?php if ( 'admin' === $tab ) : ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="smsm-admin-phones"><?php esc_html_e( 'Admin phone numbers', 'sms-manager' ); ?></label></th>
						<td>
							<textarea id="smsm-admin-phones" name="admin_phones" rows="3" class="regular-text" placeholder="+15005550006"><?php echo esc_textarea( isset( $settings['admin_phones'] ) ? $settings['admin_phones'] : '' ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One number per line, in international format. Every number gets the admin SMS turned on below.', 'sms-manager' ); ?></p>
						</td>
					</tr>
				</table>
			<?php else : ?>
				<p><?php esc_html_e( 'Choose which order statuses text the customer\'s billing phone, and what each message says.', 'sms-manager' ); ?></p>
			<?php endif; ?>

			<table class="widefat striped smsm-status-table">
				<thead>
					<tr>
						<th scope="col" class="smsm-col-send"><?php esc_html_e( 'Send', 'sms-manager' ); ?></th>
						<th scope="col" class="smsm-col-status"><?php esc_html_e( 'Order status', 'sms-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Message', 'sms-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $statuses as $smsm_status => $smsm_label ) : ?>
						<?php
						$smsm_item = WooCommerce::get_notification( $tab, $smsm_status );
						$smsm_id   = 'smsm-' . $tab . '-' . sanitize_html_class( $smsm_status );
						?>
						<tr>
							<td class="smsm-col-send">
								<input type="checkbox" id="<?php echo esc_attr( $smsm_id ); ?>-enabled" name="notifications[<?php echo esc_attr( $smsm_status ); ?>][enabled]" value="yes" <?php checked( $smsm_item['enabled'], 'yes' ); ?>>
							</td>
							<td class="smsm-col-status"><label for="<?php echo esc_attr( $smsm_id ); ?>-enabled"><strong><?php echo esc_html( $smsm_label ); ?></strong></label></td>
							<td>
								<label class="screen-reader-text" for="<?php echo esc_attr( $smsm_id ); ?>-template">
									<?php
									/* translators: %s: order status */
									printf( esc_html__( 'Message for %s', 'sms-manager' ), esc_html( $smsm_label ) );
									?>
								</label>
								<textarea id="<?php echo esc_attr( $smsm_id ); ?>-template" name="notifications[<?php echo esc_attr( $smsm_status ); ?>][template]" rows="2" class="large-text smsm-template" data-counter="<?php echo esc_attr( $smsm_id ); ?>-counter" data-preview="<?php echo esc_attr( $smsm_id ); ?>-preview"><?php echo esc_textarea( $smsm_item['template'] ); ?></textarea>
								<span class="smsm-counter" id="<?php echo esc_attr( $smsm_id ); ?>-counter" aria-live="polite"></span>
								<p class="smsm-preview" id="<?php echo esc_attr( $smsm_id ); ?>-preview" hidden></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php
		/**
		 * Fires below the notification settings of a tab.
		 *
		 * @param string $tab The tab: customer, admin, other, stock or the WordPress tab.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_notifications_after', $tab );
		?>

		<?php submit_button( __( 'Save notifications', 'sms-manager' ) ); ?>
	</form>
<?php \SMSManager\Admin\Admin::footer(); ?>
