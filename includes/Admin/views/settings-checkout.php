<?php
/**
 * Checkout tab of the Settings screen.
 *
 * @since 2.1.0
 * @package SMSManager
 */

use SMSManager\Checkout;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="smsm_save_checkout">
	<?php wp_nonce_field( 'smsm_save_checkout' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'SMS consent', 'sms-manager' ); ?></th>
			<td>
				<label><input type="checkbox" name="checkout_optin" value="yes" <?php checked( smsm_get_option( 'checkout_optin' ), 'yes' ); ?>> <?php esc_html_e( 'Ask customers at checkout if they want SMS updates', 'sms-manager' ); ?></label>
				<p class="description"><?php esc_html_e( 'Adds an unticked checkbox to the checkout. Customers who leave it empty get no automatic order SMS. The answer is saved on the order.', 'sms-manager' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-checkout-label"><?php esc_html_e( 'Checkbox text', 'sms-manager' ); ?></label></th>
			<td><input type="text" id="smsm-checkout-label" name="checkout_label" class="large-text" value="<?php echo esc_attr( Checkout::get_label() ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Phone check', 'sms-manager' ); ?></th>
			<td>
				<label><input type="checkbox" name="checkout_validate" value="yes" <?php checked( smsm_get_option( 'checkout_validate' ), 'yes' ); ?>> <?php esc_html_e( 'Stop orders with a phone number that does not exist in the billing country', 'sms-manager' ); ?></label>
				<p class="description"><?php esc_html_e( 'Checks the length and the first digits. No SMS is sent. An empty phone is allowed unless WooCommerce requires it.', 'sms-manager' ); ?></p>
			</td>
		</tr>
	</table>
	<?php submit_button(); ?>
</form>
