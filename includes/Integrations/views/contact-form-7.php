<?php
/**
 * SMS tab of the Contact Form 7 form editor.
 *
 * @var array    $settings The settings of the form.
 * @var string[] $fields   Fields a visitor can type a phone number in.
 * @var string[] $tags     The mail tags of the form.
 *
 * @since 2.2.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
<h2><?php esc_html_e( 'SMS', 'sms-manager' ); ?></h2>
<fieldset>
	<legend>
		<?php
		printf(
			/* translators: %s: list of mail tags */
			esc_html__( 'SMS Manager texts these messages when the form is sent. You can use these mail tags: %s', 'sms-manager' ),
			'<br>' . wp_kses_post( implode( ' ', array_map( array( '\SMSManager\Integrations\ContactForm7', 'tag_html' ), $tags ) ) )
		);
		?>
	</legend>
	<?php if ( ! smsm_is_enabled() ) : ?>
		<p><strong><?php esc_html_e( 'SMS sending is turned off, so no automatic SMS are sent.', 'sms-manager' ); ?></strong> <a href="<?php echo esc_url( smsm_admin_url( 'settings' ) ); ?>"><?php esc_html_e( 'Turn it on', 'sms-manager' ); ?></a></p>
	<?php endif; ?>
	<input type="hidden" name="smsm_cf7[saved]" value="1">
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'SMS to you', 'sms-manager' ); ?></th>
			<td><label><input type="checkbox" name="smsm_cf7[admin]" value="yes" <?php checked( $settings['admin'], 'yes' ); ?>> <?php esc_html_e( 'Text me when someone sends this form', 'sms-manager' ); ?></label></td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-cf7-recipients"><?php esc_html_e( 'Your phone numbers', 'sms-manager' ); ?></label></th>
			<td>
				<textarea id="smsm-cf7-recipients" name="smsm_cf7[recipients]" rows="2" class="regular-text" placeholder="+15005550006"><?php echo esc_textarea( $settings['recipients'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One number per line, in international format. Leave it empty to use the admin phone numbers of SMS Manager.', 'sms-manager' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-cf7-admin-message"><?php esc_html_e( 'Message to you', 'sms-manager' ); ?></label></th>
			<td><textarea id="smsm-cf7-admin-message" name="smsm_cf7[admin_message]" rows="3" class="large-text"><?php echo esc_textarea( $settings['admin_message'] ); ?></textarea></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'SMS to the visitor', 'sms-manager' ); ?></th>
			<td><label><input type="checkbox" name="smsm_cf7[visitor]" value="yes" <?php checked( $settings['visitor'], 'yes' ); ?>> <?php esc_html_e( 'Text the person who sent this form', 'sms-manager' ); ?></label></td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-cf7-phone-field"><?php esc_html_e( 'Phone field', 'sms-manager' ); ?></label></th>
			<td>
				<select id="smsm-cf7-phone-field" name="smsm_cf7[phone_field]">
					<option value=""><?php esc_html_e( 'Choose a field', 'sms-manager' ); ?></option>
					<?php foreach ( $fields as $smsm_field ) : ?>
						<option value="<?php echo esc_attr( $smsm_field ); ?>" <?php selected( $settings['phone_field'], $smsm_field ); ?>><?php echo esc_html( $smsm_field ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'The field of the form that holds the visitor\'s number. Save the form after adding a field to see it here.', 'sms-manager' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="smsm-cf7-visitor-message"><?php esc_html_e( 'Message to the visitor', 'sms-manager' ); ?></label></th>
			<td>
				<textarea id="smsm-cf7-visitor-message" name="smsm_cf7[visitor_message]" rows="3" class="large-text"><?php echo esc_textarea( $settings['visitor_message'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Anyone can type any number here, so a form texts up to 30 visitors per hour, and each number once in 10 minutes. Links typed by the visitor are removed.', 'sms-manager' ); ?></p>
			</td>
		</tr>
	</table>
</fieldset>
