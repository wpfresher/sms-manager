<?php
/**
 * Login & OTP tab of the Settings screen.
 *
 * @since 2.1.0
 * @package SMSManager
 */

use SMSManager\Admin\LoginSettings;
use SMSManager\Login\Handler;
use SMSManager\Login\Otp;
use SMSManager\Login\RateLimiter;
use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_countries = RateLimiter::get_countries();
$smsm_all       = in_array( '*', $smsm_countries, true );
$smsm_message   = (string) smsm_get_login_option( 'message' );
$smsm_codes     = smsm_is_test_mode() ? Otp::get_test_codes() : array();
$smsm_switch    = function ( $key, $label, $description = '' ) {
	printf(
		'<p><label><input type="checkbox" name="%1$s" value="yes" %2$s> %3$s</label></p>',
		esc_attr( $key ),
		checked( smsm_get_login_option( $key ), 'yes', false ),
		esc_html( $label )
	);
	if ( '' !== $description ) {
		echo '<p class="description">' . esc_html( $description ) . '</p>';
	}
};
?>
<?php if ( smsm_is_test_mode() ) : ?>
	<div class="smsm-card">
		<h2><?php esc_html_e( 'Codes from test mode', 'sms-manager' ); ?></h2>
		<?php if ( empty( $smsm_codes ) ) : ?>
			<p><?php esc_html_e( 'In test mode no SMS is sent. Ask for a code on your login form and it appears here until it expires.', 'sms-manager' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Phone', 'sms-manager' ); ?></th><th><?php esc_html_e( 'For', 'sms-manager' ); ?></th><th><?php esc_html_e( 'Code', 'sms-manager' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( array_reverse( $smsm_codes ) as $smsm_item ) : ?>
						<tr>
							<td><?php echo esc_html( $smsm_item['phone'] ); ?></td>
							<td><?php echo esc_html( \SMSManager\Admin\ListTables\LogsTable::get_context_label( 'otp_' . $smsm_item['purpose'] ) ); ?></td>
							<td><code><?php echo esc_html( $smsm_item['code'] ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="smsm_save_login">
	<?php wp_nonce_field( 'smsm_save_login' ); ?>

	<h2><?php esc_html_e( 'Phone login', 'sms-manager' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Login by SMS', 'sms-manager' ); ?></th>
			<td>
				<?php $smsm_switch( 'enabled', __( 'Let users log in with a code sent to their phone', 'sms-manager' ), __( 'Codes are always sent right away, also when automatic SMS are off.', 'sms-manager' ) ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Show it on', 'sms-manager' ); ?></th>
			<td>
				<?php
				$smsm_switch( 'wp_login', __( 'The WordPress login screen', 'sms-manager' ) );
				if ( smsm_is_woocommerce_active() ) {
					$smsm_switch( 'my_account', __( 'My Account and the checkout login', 'sms-manager' ) );
				}
				?>
				<p class="description">
					<?php
					/* translators: %s: shortcode */
					printf( esc_html__( 'On any other page, use the SMS Login block or the %s shortcode.', 'sms-manager' ), '<code>[smsm_login]</code>' );
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Also allow', 'sms-manager' ); ?></th>
			<td>
				<?php
				$smsm_switch( 'password_login', __( 'Phone number and password, in the normal login form', 'sms-manager' ) );
				$smsm_switch( 'reset', __( 'Resetting the password with a code', 'sms-manager' ) );
				$smsm_switch( 'billing_phone', __( 'Logging in with the billing phone', 'sms-manager' ), __( 'For customers who have not verified a number yet. Billing phones were never checked, so a typo or a recycled number can open the account to someone else.', 'sms-manager' ) );
				$smsm_switch( 'privileged', __( 'SMS login for administrators, shop managers and editors', 'sms-manager' ), __( 'Off is safer: SMS can be intercepted, and these accounts control the site.', 'sms-manager' ) );
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Registration', 'sms-manager' ); ?></th>
			<td>
				<?php
				$smsm_switch( 'registration', __( 'Create an account when a new number logs in', 'sms-manager' ), __( 'Asks for an email address after the code. Works even when registration is off elsewhere.', 'sms-manager' ) );
				$smsm_switch( 'register_phone', __( 'Require a verified number on the registration forms', 'sms-manager' ) );
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-redirect"><?php esc_html_e( 'Page after login', 'sms-manager' ); ?></label></th>
			<td>
				<input type="url" id="smsm-redirect" name="redirect" class="regular-text" value="<?php echo esc_attr( smsm_get_login_option( 'redirect' ) ); ?>">
				<p class="description"><?php esc_html_e( 'A page of this site. Leave empty for My Account, or the dashboard for staff.', 'sms-manager' ); ?></p>
			</td>
		</tr>
	</table>

	<h2><?php esc_html_e( 'The code', 'sms-manager' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="smsm-message"><?php esc_html_e( 'Message', 'sms-manager' ); ?></label></th>
			<td>
				<textarea id="smsm-message" name="message" rows="2" class="large-text"><?php echo esc_textarea( '' === $smsm_message ? Otp::get_default_message() : $smsm_message ); ?></textarea>
				<p class="description">
					<?php
					/* translators: %s: merge tags */
					printf( esc_html__( 'Use %s. Codes are never written to the SMS log.', 'sms-manager' ), '<code>{code}</code> <code>{minutes}</code> <code>{site_name}</code>' );
					?>
				</p>
				<?php $smsm_switch( 'webotp', __( 'Add the line that lets phones fill the code in', 'sms-manager' ), __( 'Adds your domain and the code at the end, which can make the message longer. Check first that your gateway accepts it.', 'sms-manager' ) ); ?>
			</td>
		</tr>
		<?php foreach ( LoginSettings::get_numbers() as $smsm_key => $smsm_number ) : ?>
			<?php if ( 'max_attempts' === $smsm_key || 'code_length' === $smsm_key || 'expiry' === $smsm_key ) : ?>
				<tr>
					<th scope="row"><label for="smsm-<?php echo esc_attr( $smsm_key ); ?>"><?php echo esc_html( $smsm_number[0] ); ?></label></th>
					<td>
						<input type="number" id="smsm-<?php echo esc_attr( $smsm_key ); ?>" name="<?php echo esc_attr( $smsm_key ); ?>" class="small-text" min="<?php echo esc_attr( $smsm_number[1] ); ?>" max="<?php echo esc_attr( $smsm_number[2] ); ?>" value="<?php echo esc_attr( smsm_get_login_option( $smsm_key ) ); ?>">
						<?php if ( '' !== $smsm_number[3] ) : ?>
							<p class="description"><?php echo esc_html( $smsm_number[3] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</table>

	<h2><?php esc_html_e( 'Protection against abuse', 'sms-manager' ); ?></h2>
	<p><?php esc_html_e( 'Bots request codes for expensive numbers to earn a share of the SMS price. These limits keep your bill under control.', 'sms-manager' ); ?></p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="smsm-countries"><?php esc_html_e( 'Countries', 'sms-manager' ); ?></label></th>
			<td>
				<select id="smsm-countries" name="countries[]" multiple size="8" class="smsm-countries">
					<?php foreach ( Phone::get_country_list() as $smsm_country => $smsm_item ) : ?>
						<option value="<?php echo esc_attr( $smsm_country ); ?>" <?php selected( in_array( $smsm_country, $smsm_countries, true ) ); ?>><?php echo esc_html( $smsm_item['name'] . ' (+' . $smsm_item['code'] . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Codes go only to numbers in these countries. Hold Ctrl or Cmd to choose several.', 'sms-manager' ); ?></p>
				<p><label><input type="checkbox" name="all_countries" value="yes" <?php checked( $smsm_all ); ?>> <?php esc_html_e( 'Allow every country (not recommended)', 'sms-manager' ); ?></label></p>
			</td>
		</tr>
		<?php foreach ( LoginSettings::get_numbers() as $smsm_key => $smsm_number ) : ?>
			<?php if ( in_array( $smsm_key, array( 'resend', 'phone_limit', 'ip_limit', 'hourly_cap' ), true ) ) : ?>
				<tr>
					<th scope="row"><label for="smsm-<?php echo esc_attr( $smsm_key ); ?>"><?php echo esc_html( $smsm_number[0] ); ?></label></th>
					<td>
						<input type="number" id="smsm-<?php echo esc_attr( $smsm_key ); ?>" name="<?php echo esc_attr( $smsm_key ); ?>" class="small-text" min="<?php echo esc_attr( $smsm_number[1] ); ?>" max="<?php echo esc_attr( $smsm_number[2] ); ?>" value="<?php echo esc_attr( smsm_get_login_option( $smsm_key ) ); ?>">
						<?php if ( '' !== $smsm_number[3] ) : ?>
							<p class="description"><?php echo esc_html( $smsm_number[3] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><label for="smsm-turnstile-site"><?php esc_html_e( 'Cloudflare Turnstile site key', 'sms-manager' ); ?></label></th>
			<td>
				<input type="text" id="smsm-turnstile-site" name="turnstile_site" class="regular-text" autocomplete="off" value="<?php echo esc_attr( smsm_get_login_option( 'turnstile_site' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Optional. A free check that keeps bots out. When both keys are set, the form loads a script from Cloudflare.', 'sms-manager' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-turnstile-secret"><?php esc_html_e( 'Cloudflare Turnstile secret key', 'sms-manager' ); ?></label></th>
			<td>
				<input type="password" id="smsm-turnstile-secret" name="turnstile_secret" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo Handler::is_turnstile_enabled() ? esc_attr( str_repeat( '•', 16 ) ) : ''; ?>">
				<p class="description"><?php esc_html_e( 'Stored encrypted. Leave blank to keep the saved key.', 'sms-manager' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
	/**
	 * Fires at the end of the Login & OTP form.
	 *
	 * @since 2.1.0
	 */
	do_action( 'smsm_settings_login_after' );

	submit_button();
	?>
</form>
