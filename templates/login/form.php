<?php
/**
 * The phone and code form.
 *
 * Copy it to `sms-manager/login/form.php` in your theme to change it. Keep the `data-smsm` attributes:
 * the script finds the parts of the form by them.
 *
 * @var array $args {
 *     @type string $id          Unique ID of this form.
 *     @type string $purpose     What the code is for.
 *     @type bool   $is_field    Whether the form is a field of another form.
 *     @type bool   $verified    Whether the number has been verified already.
 *     @type string $title       Heading, may be empty.
 *     @type string $description Text, may be empty.
 *     @type string $redirect    Page to open after logging in, may be empty.
 *     @type array  $countries   Country => { name, code }.
 *     @type string $country     The selected country.
 *     @type string $national    The number to start with.
 *     @type string $phone       The verified number, may be empty.
 *     @type string $token       Its token, may be empty.
 *     @type int    $length      Digits of the code.
 *     @type string $turnstile   Cloudflare Turnstile site key, may be empty.
 *     @type string $class       Extra CSS class.
 * }
 *
 * @since 2.1.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_id = $args['id'];
?>
<div class="smsm-login <?php echo esc_attr( $args['class'] ); ?>" id="<?php echo esc_attr( $smsm_id ); ?>" role="group" aria-label="<?php echo esc_attr( '' !== $args['title'] ? $args['title'] : __( 'SMS code', 'sms-manager' ) ); ?>" data-smsm="form" data-purpose="<?php echo esc_attr( $args['purpose'] ); ?>" data-redirect="<?php echo esc_url( $args['redirect'] ); ?>">
	<?php if ( '' !== $args['title'] ) : ?>
		<h2 class="smsm-login__title"><?php echo esc_html( $args['title'] ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== $args['description'] ) : ?>
		<p class="smsm-login__description" data-smsm="description"><?php echo esc_html( $args['description'] ); ?></p>
	<?php endif; ?>

	<div class="smsm-login__step" data-smsm="step-phone"<?php echo $args['verified'] ? ' hidden' : ''; ?>>
		<p class="smsm-login__field"<?php echo count( $args['countries'] ) < 2 ? ' hidden' : ''; ?>>
			<label for="<?php echo esc_attr( $smsm_id ); ?>-country"><?php esc_html_e( 'Country', 'sms-manager' ); ?></label>
			<select id="<?php echo esc_attr( $smsm_id ); ?>-country" data-smsm="country" autocomplete="country">
				<?php foreach ( $args['countries'] as $smsm_country => $smsm_item ) : ?>
					<option value="<?php echo esc_attr( $smsm_country ); ?>" <?php selected( $args['country'], $smsm_country ); ?>><?php echo esc_html( $smsm_item['name'] . ' (+' . $smsm_item['code'] . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="smsm-login__field">
			<label for="<?php echo esc_attr( $smsm_id ); ?>-phone"><?php esc_html_e( 'Mobile number', 'sms-manager' ); ?></label>
			<input type="tel" id="<?php echo esc_attr( $smsm_id ); ?>-phone" class="input input-text" data-smsm="phone" value="<?php echo esc_attr( $args['national'] ); ?>" autocomplete="tel" inputmode="tel" aria-describedby="<?php echo esc_attr( $smsm_id ); ?>-message">
		</p>
		<?php if ( '' !== $args['turnstile'] ) : ?>
			<div class="smsm-login__turnstile" data-smsm="turnstile" data-sitekey="<?php echo esc_attr( $args['turnstile'] ); ?>"></div>
		<?php endif; ?>
		<p class="smsm-login__actions">
			<button type="button" class="button button-secondary wp-element-button smsm-login__button" data-smsm="send"><?php esc_html_e( 'Send code', 'sms-manager' ); ?></button>
		</p>
	</div>

	<div class="smsm-login__step" data-smsm="step-code" hidden>
		<p class="smsm-login__field">
			<label for="<?php echo esc_attr( $smsm_id ); ?>-code"><?php esc_html_e( 'Code from the SMS', 'sms-manager' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $smsm_id ); ?>-code" class="input input-text smsm-login__code" data-smsm="code" inputmode="numeric" pattern="[0-9]*" maxlength="<?php echo esc_attr( $args['length'] ); ?>" autocomplete="one-time-code" aria-describedby="<?php echo esc_attr( $smsm_id ); ?>-message">
		</p>
		<p class="smsm-login__actions">
			<button type="button" class="button button-primary wp-element-button smsm-login__button" data-smsm="verify"><?php echo 'login' === $args['purpose'] ? esc_html__( 'Log in', 'sms-manager' ) : esc_html__( 'Verify', 'sms-manager' ); ?></button>
		</p>
		<p class="smsm-login__links">
			<button type="button" class="smsm-login__link" data-smsm="resend"><?php esc_html_e( 'Send a new code', 'sms-manager' ); ?></button>
			<button type="button" class="smsm-login__link" data-smsm="back"><?php esc_html_e( 'Change the number', 'sms-manager' ); ?></button>
		</p>
	</div>

	<?php if ( 'login' === $args['purpose'] ) : ?>
		<div class="smsm-login__step" data-smsm="step-register" hidden>
			<p class="smsm-login__description"><?php esc_html_e( 'Your number is new here. Enter your email address to create an account.', 'sms-manager' ); ?></p>
			<p class="smsm-login__field">
				<label for="<?php echo esc_attr( $smsm_id ); ?>-name"><?php esc_html_e( 'First name (optional)', 'sms-manager' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $smsm_id ); ?>-name" class="input input-text" data-smsm="name" autocomplete="given-name">
			</p>
			<p class="smsm-login__field">
				<label for="<?php echo esc_attr( $smsm_id ); ?>-email"><?php esc_html_e( 'Email address', 'sms-manager' ); ?></label>
				<input type="email" id="<?php echo esc_attr( $smsm_id ); ?>-email" class="input input-text" data-smsm="email" autocomplete="email" aria-describedby="<?php echo esc_attr( $smsm_id ); ?>-message">
			</p>
			<p class="smsm-login__actions">
				<button type="button" class="button button-primary wp-element-button smsm-login__button" data-smsm="register"><?php esc_html_e( 'Create account', 'sms-manager' ); ?></button>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( $args['is_field'] ) : ?>
		<input type="hidden" name="smsm_phone_verified" data-smsm="verified-phone" value="<?php echo $args['verified'] ? esc_attr( $args['phone'] ) : ''; ?>">
		<input type="hidden" name="smsm_phone_token" data-smsm="token" value="<?php echo $args['verified'] ? esc_attr( $args['token'] ) : ''; ?>">
	<?php endif; ?>

	<p class="smsm-login__message<?php echo $args['verified'] ? ' is-success' : ''; ?>" id="<?php echo esc_attr( $smsm_id ); ?>-message" data-smsm="message" role="status" aria-live="polite" tabindex="-1">
		<?php
		if ( $args['verified'] ) {
			/* translators: %s: phone number */
			echo esc_html( sprintf( __( '%s is verified.', 'sms-manager' ), $args['phone'] ) );
		}
		?>
	</p>
	<noscript><?php esc_html_e( 'Turn on JavaScript to use SMS codes.', 'sms-manager' ); ?></noscript>
</div>
