<?php
/**
 * The alerts of the Stock and WordPress tabs.
 *
 * @var string $alerts_class The class with the alerts.
 *
 * @since 2.2.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_admin_phones = implode( ', ', \SMSManager\Notifications\WooCommerce::get_admin_phones() );

foreach ( call_user_func( array( $alerts_class, 'get_alerts' ) ) as $smsm_alert_id => $smsm_alert ) :
	$smsm_item = call_user_func( array( $alerts_class, 'get_alert' ), $smsm_alert_id );
	$smsm_id   = 'smsm-alert-' . $smsm_alert_id;
	$smsm_name = 'alerts[' . $smsm_alert_id . ']';
	?>
	<div class="smsm-card">
		<label class="smsm-toggle">
			<input type="checkbox" name="<?php echo esc_attr( $smsm_name ); ?>[enabled]" value="yes" <?php checked( $smsm_item['enabled'], 'yes' ); ?>>
			<strong><?php echo esc_html( $smsm_alert['label'] ); ?></strong>
		</label>
		<p class="description"><?php echo esc_html( $smsm_alert['description'] ); ?></p>
		<table class="form-table" role="presentation">
			<?php if ( $smsm_alert['to_admin'] ) : ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $smsm_id ); ?>-recipients"><?php esc_html_e( 'Send to', 'sms-manager' ); ?></label></th>
					<td>
						<textarea id="<?php echo esc_attr( $smsm_id ); ?>-recipients" name="<?php echo esc_attr( $smsm_name ); ?>[recipients]" rows="2" class="regular-text" placeholder="+15005550006"><?php echo esc_textarea( $smsm_item['recipients'] ); ?></textarea>
						<p class="description">
							<?php
							esc_html_e( 'One number per line, in international format.', 'sms-manager' );
							echo ' ';
							if ( '' !== $smsm_admin_phones ) {
								/* translators: %s: phone numbers */
								printf( esc_html__( 'Leave it empty to use the admin phone numbers: %s', 'sms-manager' ), esc_html( $smsm_admin_phones ) );
							} elseif ( smsm_is_woocommerce_active() ) {
								esc_html_e( 'Leave it empty to use the admin phone numbers from the Admin SMS tab. There are none yet.', 'sms-manager' );
							} else {
								esc_html_e( 'Without a number, this SMS is not sent.', 'sms-manager' );
							}
							?>
						</p>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( $smsm_id ); ?>-template"><?php esc_html_e( 'Message', 'sms-manager' ); ?></label></th>
				<td>
					<textarea id="<?php echo esc_attr( $smsm_id ); ?>-template" name="<?php echo esc_attr( $smsm_name ); ?>[template]" rows="2" class="large-text smsm-template" data-counter="<?php echo esc_attr( $smsm_id ); ?>-counter" data-preview="<?php echo esc_attr( $smsm_id ); ?>-preview"><?php echo esc_textarea( $smsm_item['template'] ); ?></textarea>
					<span class="smsm-counter" id="<?php echo esc_attr( $smsm_id ); ?>-counter" aria-live="polite"></span>
					<p class="smsm-preview" id="<?php echo esc_attr( $smsm_id ); ?>-preview" hidden></p>
				</td>
			</tr>
		</table>
	</div>
<?php endforeach; ?>
