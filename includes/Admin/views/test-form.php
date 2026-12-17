<?php
/**
 * The "Send a test SMS" form.
 *
 * @var string $smsm_redirect The URL to return to.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_test_phone = (string) get_user_meta( get_current_user_id(), 'smsm_test_phone', true );
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smsm-test-form">
	<input type="hidden" name="action" value="smsm_send_test">
	<input type="hidden" name="redirect" value="<?php echo esc_url( $smsm_redirect ); ?>">
	<?php wp_nonce_field( 'smsm_send_test' ); ?>
	<p>
		<label for="smsm-test-phone"><?php esc_html_e( 'Phone number', 'sms-manager' ); ?></label><br>
		<input type="tel" id="smsm-test-phone" name="test_phone" value="<?php echo esc_attr( $smsm_test_phone ); ?>" class="regular-text" placeholder="+15005550006" required autocomplete="tel">
	</p>
	<p class="description"><?php esc_html_e( 'Use international format with the country code. Numbers without + use the store country.', 'sms-manager' ); ?></p>
	<p>
		<label for="smsm-test-message"><?php esc_html_e( 'Message (optional)', 'sms-manager' ); ?></label><br>
		<textarea id="smsm-test-message" name="test_message" rows="2" class="large-text smsm-template" data-counter="smsm-test-counter"></textarea>
		<span class="smsm-counter" id="smsm-test-counter" aria-live="polite"></span>
	</p>
	<?php submit_button( __( 'Send test SMS', 'sms-manager' ), 'secondary', 'submit', false ); ?>
</form>
