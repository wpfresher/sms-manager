<?php
/**
 * Setup wizard.
 *
 * @var array                          $steps    Step => label.
 * @var string                         $step     The current step.
 * @var \SMSManager\Gateways\Gateway[] $gateways The gateways.
 * @var string                         $active   The active gateway.
 * @var array                          $statuses Order statuses.
 *
 * @since 2.0.0
 * @package SMSManager
 */

use SMSManager\Admin\Admin;
use SMSManager\Notifications\WooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_keys  = array_keys( $steps );
$smsm_index = array_search( $step, $smsm_keys, true );
$smsm_next  = isset( $smsm_keys[ $smsm_index + 1 ] ) ? smsm_admin_url( 'setup', array( 'step' => $smsm_keys[ $smsm_index + 1 ] ) ) : smsm_admin_url();
?>
<div class="wrap smsm-wrap smsm-wizard">
	<h1 class="smsm-title"><?php esc_html_e( 'Set up SMS Manager', 'sms-manager' ); ?></h1>
	<hr class="wp-header-end">

	<ol class="smsm-steps">
		<?php foreach ( $steps as $smsm_key => $smsm_label ) : ?>
			<?php $smsm_i = array_search( $smsm_key, $smsm_keys, true ); ?>
			<li class="<?php echo $smsm_key === $step ? 'is-current' : ( $smsm_i < $smsm_index ? 'is-done' : '' ); ?>"<?php echo $smsm_key === $step ? ' aria-current="step"' : ''; ?>><?php echo esc_html( $smsm_label ); ?></li>
		<?php endforeach; ?>
	</ol>

	<div class="smsm-card smsm-wizard__card">
		<?php if ( 'gateway' === $step ) : ?>
			<h2><?php esc_html_e( 'How should SMS be sent?', 'sms-manager' ); ?></h2>
			<p><?php esc_html_e( 'Pick your SMS provider and paste the credentials from its console. No account yet? Choose test mode: messages go to the SMS log, nothing is sent or charged, and you can add a gateway later.', 'sms-manager' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smsm-gateways">
				<input type="hidden" name="action" value="smsm_save_gateways">
				<input type="hidden" name="smsm_return" value="<?php echo esc_url( $smsm_next ); ?>">
				<?php wp_nonce_field( 'smsm_save_gateways' ); ?>

				<fieldset class="smsm-gateway-list">
					<legend class="screen-reader-text"><?php esc_html_e( 'Gateway', 'sms-manager' ); ?></legend>
					<label class="smsm-gateway-option<?php echo smsm_is_test_mode() ? ' is-active' : ''; ?>">
						<input type="radio" name="gateway" value="" data-gateway="" data-test-mode="1" <?php checked( smsm_is_test_mode() || '' === $active ); ?>>
						<span class="smsm-gateway-option__name"><?php esc_html_e( 'Test mode', 'sms-manager' ); ?></span>
						<span class="smsm-gateway-option__region"><?php esc_html_e( 'No account needed', 'sms-manager' ); ?></span>
					</label>
					<?php foreach ( $gateways as $smsm_id => $smsm_gateway ) : ?>
						<label class="smsm-gateway-option<?php echo ! smsm_is_test_mode() && $smsm_id === $active ? ' is-active' : ''; ?>">
							<input type="radio" name="gateway" value="<?php echo esc_attr( $smsm_id ); ?>" data-gateway="<?php echo esc_attr( $smsm_id ); ?>" <?php checked( ! smsm_is_test_mode() && $smsm_id === $active ); ?>>
							<span class="smsm-gateway-option__name"><?php echo esc_html( $smsm_gateway->get_name() ); ?></span>
							<span class="smsm-gateway-option__region"><?php echo esc_html( $smsm_gateway->get_region() ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<input type="checkbox" name="test_mode" value="yes" class="smsm-wizard-test-mode screen-reader-text" tabindex="-1" aria-hidden="true" <?php checked( smsm_is_test_mode() || '' === $active ); ?>>

				<?php foreach ( $gateways as $smsm_id => $smsm_gateway ) : ?>
					<div class="smsm-gateway-settings" data-gateway-settings="<?php echo esc_attr( $smsm_id ); ?>"<?php echo ! smsm_is_test_mode() && $smsm_id === $active ? '' : ' hidden'; ?>>
						<p><?php echo esc_html( $smsm_gateway->get_description() ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							foreach ( $smsm_gateway->get_fields() as $smsm_field ) {
								Admin::render_gateway_field( $smsm_gateway, $smsm_field );
							}
							?>
						</table>
					</div>
				<?php endforeach; ?>

				<p class="smsm-wizard__actions">
					<?php submit_button( __( 'Save and continue', 'sms-manager' ), 'primary', 'submit', false ); ?>
					<a href="<?php echo esc_url( $smsm_next ); ?>" class="button-link"><?php esc_html_e( 'Skip this step', 'sms-manager' ); ?></a>
				</p>
			</form>

		<?php elseif ( 'test' === $step ) : ?>
			<h2><?php esc_html_e( 'Send yourself a test SMS', 'sms-manager' ); ?></h2>
			<p>
				<?php
				echo smsm_is_test_mode()
					? esc_html__( 'Test mode is on, so the message is written to the SMS log instead of your phone.', 'sms-manager' )
					: esc_html__( 'Enter your own mobile number. If it arrives, your gateway works.', 'sms-manager' );
				?>
			</p>
			<?php
			$smsm_redirect = smsm_admin_url( 'setup', array( 'step' => 'test' ) );
			require __DIR__ . '/test-form.php';
			?>
			<p class="smsm-wizard__actions">
				<a href="<?php echo esc_url( $smsm_next ); ?>" class="button button-primary"><?php esc_html_e( 'Continue', 'sms-manager' ); ?></a>
				<a href="<?php echo esc_url( smsm_admin_url( 'setup' ) ); ?>" class="button-link"><?php esc_html_e( 'Back', 'sms-manager' ); ?></a>
			</p>

		<?php else : ?>
			<h2><?php esc_html_e( 'Which SMS should go out?', 'sms-manager' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="smsm_wizard_finish">
				<?php wp_nonce_field( 'smsm_wizard_finish' ); ?>

				<?php if ( empty( $statuses ) ) : ?>
					<p><?php esc_html_e( 'Order SMS need WooCommerce. Activate WooCommerce, then choose the order statuses on the Notifications screen.', 'sms-manager' ); ?></p>
				<?php else : ?>
					<fieldset>
						<legend><strong><?php esc_html_e( 'Text the customer when an order is:', 'sms-manager' ); ?></strong></legend>
						<?php foreach ( $statuses as $smsm_status => $smsm_label ) : ?>
							<?php $smsm_item = WooCommerce::get_notification( 'customer', $smsm_status ); ?>
							<label class="smsm-wizard__choice"><input type="checkbox" name="statuses[]" value="<?php echo esc_attr( $smsm_status ); ?>" <?php checked( $smsm_item['enabled'], 'yes' ); ?>> <?php echo esc_html( $smsm_label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
					<p>
						<label for="smsm-admin-phone"><strong><?php esc_html_e( 'Text me about new orders (optional)', 'sms-manager' ); ?></strong></label><br>
						<input type="tel" id="smsm-admin-phone" name="admin_phone" class="regular-text" placeholder="+15005550006" autocomplete="tel">
					</p>
					<p class="description"><?php esc_html_e( 'Each message uses a ready-made template you can edit later under Notifications.', 'sms-manager' ); ?></p>
				<?php endif; ?>

				<p><label><input type="checkbox" name="login" value="yes" <?php checked( smsm_is_login_enabled() ); ?>> <?php esc_html_e( 'Let customers log in with an SMS code', 'sms-manager' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Adds a login by SMS to the WordPress and My Account login forms. Codes go only to numbers in your own country until you allow more under Settings → Login & OTP.', 'sms-manager' ); ?></p>

				<p><label><input type="checkbox" name="enabled" value="yes" checked> <?php esc_html_e( 'Turn SMS sending on', 'sms-manager' ); ?></label></p>

				<p class="smsm-wizard__actions">
					<?php submit_button( __( 'Finish setup', 'sms-manager' ), 'primary', 'submit', false ); ?>
					<a href="<?php echo esc_url( smsm_admin_url() ); ?>" class="button-link"><?php esc_html_e( 'Skip and go to the dashboard', 'sms-manager' ); ?></a>
				</p>
			</form>
		<?php endif; ?>
	</div>
</div>
