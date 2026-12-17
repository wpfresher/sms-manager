<?php
/**
 * Gateways screen.
 *
 * @var \SMSManager\Gateways\Gateway[] $gateways The gateways.
 * @var string                         $active   The active gateway ID.
 *
 * @since 2.0.0
 * @package SMSManager
 */

use SMSManager\Admin\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_redirect = smsm_admin_url( 'gateways' );
?>
<div class="wrap smsm-wrap">
	<?php Admin::header( __( 'Gateways', 'sms-manager' ) ); ?>

	<p><?php esc_html_e( 'SMS are sent through your own account with an SMS provider, so you pay the provider\'s rates and nothing else. Choose a gateway, enter its credentials, save, then send a test SMS.', 'sms-manager' ); ?></p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smsm-gateways">
		<input type="hidden" name="action" value="smsm_save_gateways">
		<?php wp_nonce_field( 'smsm_save_gateways' ); ?>

		<div class="smsm-card">
			<label class="smsm-toggle">
				<input type="checkbox" name="test_mode" value="yes" <?php checked( smsm_is_test_mode() ); ?>>
				<strong><?php esc_html_e( 'Test mode', 'sms-manager' ); ?></strong>
			</label>
			<p class="description"><?php esc_html_e( 'Write every SMS to the log instead of sending it. Use it to try the plugin without a gateway account or SMS costs.', 'sms-manager' ); ?></p>
		</div>

		<fieldset class="smsm-gateway-list">
			<legend class="screen-reader-text"><?php esc_html_e( 'Active gateway', 'sms-manager' ); ?></legend>
			<?php foreach ( $gateways as $smsm_id => $smsm_gateway ) : ?>
				<label class="smsm-gateway-option<?php echo $smsm_id === $active ? ' is-active' : ''; ?>">
					<input type="radio" name="gateway" value="<?php echo esc_attr( $smsm_id ); ?>" <?php checked( $smsm_id, $active ); ?> data-gateway="<?php echo esc_attr( $smsm_id ); ?>">
					<span class="smsm-gateway-option__name"><?php echo esc_html( $smsm_gateway->get_name() ); ?></span>
					<span class="smsm-gateway-option__region"><?php echo esc_html( $smsm_gateway->get_region() ); ?></span>
					<?php if ( $smsm_gateway->is_configured() ) : ?>
						<span class="smsm-gateway-option__ready"><?php esc_html_e( 'Set up', 'sms-manager' ); ?></span>
					<?php endif; ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<?php foreach ( $gateways as $smsm_id => $smsm_gateway ) : ?>
			<div class="smsm-card smsm-gateway-settings" data-gateway-settings="<?php echo esc_attr( $smsm_id ); ?>"<?php echo $smsm_id === $active ? '' : ' hidden'; ?>>
				<h2><?php echo esc_html( $smsm_gateway->get_name() ); ?></h2>
				<p><?php echo esc_html( $smsm_gateway->get_description() ); ?>
					<?php if ( $smsm_gateway->get_website() ) : ?>
						<a href="<?php echo esc_url( $smsm_gateway->get_website() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the provider console', 'sms-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sms-manager' ); ?></span></a>
					<?php endif; ?>
				</p>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $smsm_gateway->get_fields() as $smsm_field ) {
						Admin::render_gateway_field( $smsm_gateway, $smsm_field );
					}
					?>
				</table>
			</div>
		<?php endforeach; ?>

		<?php
		/**
		 * Fires below the gateway settings.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_gateways_after' );
		?>

		<?php submit_button( __( 'Save gateways', 'sms-manager' ) ); ?>
	</form>

	<div class="smsm-card">
		<h2><?php esc_html_e( 'Send a test SMS', 'sms-manager' ); ?></h2>
		<p><?php esc_html_e( 'Save your gateway first. The test uses the saved settings, and the result appears here and in the SMS log.', 'sms-manager' ); ?></p>
		<?php require __DIR__ . '/test-form.php'; ?>
	</div>
</div>
