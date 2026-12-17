<?php

namespace SMSManager\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Admin class.
 *
 * @since 1.0.0
 * @package SMSManager
 */
class Admin {
	/**
	 * Constructor.
	 */
	public function __construct() {
		// Create admin settings page under WordPress settings menu.
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );

		// Register settings.
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// Add a settings link to the plugins list.
		add_filter( 'plugin_action_links_' . plugin_basename( SMSM_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Add settings page under WordPress settings menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'SMS Manager', 'sms-manager' ),
			__( 'SMS Manager', 'sms-manager' ),
			'manage_options',
			'sms-manager',
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Add action links to the plugin.
	 *
	 * @param array $links The plugin action links.
	 *
	 * @since 1.4.0
	 * @return array
	 */
	public function action_links( $links ) {
		$action_links = array(
			'settings' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'options-general.php?page=sms-manager' ) ),
				esc_html__( 'Settings', 'sms-manager' )
			),
		);

		return array_merge( $action_links, $links );
	}

	/**
	 * Render settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SMS Manager', 'sms-manager' ); ?></h1>
			<?php if ( ! smsm_is_woocommerce_active() ) : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'WooCommerce is not active. Order SMS notifications are sent only when WooCommerce is installed and active.', 'sms-manager' ); ?></p>
				</div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Configure the SMS settings to enable SMS notifications. Currently, only Twilio is supported.', 'sms-manager' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php
				settings_fields( 'sms_manager' );
				do_settings_sections( 'sms_manager' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		register_setting( 'sms_manager', 'smsm_sms_manager', array( $this, 'sanitize_settings' ) );
		register_setting(
			'sms_manager',
			'smsm_delete_data_on_uninstall',
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => array( $this, 'sanitize_yes_no' ),
			)
		);

		// Add settings section.
		add_settings_section(
			'smsm_general_settings',
			__( 'SMS Settings', 'sms-manager' ),
			array( $this, 'general_settings' ),
			'sms_manager'
		);

		// Add settings field to enable SMS notifications.
		add_settings_field(
			'smsm_sms_is_enabled',
			__( 'Enable SMS Notifications', 'sms-manager' ),
			array( $this, 'sms_is_enabled' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-sms-is-enabled' )
		);

		// Twilio SID field.
		add_settings_field(
			'smsm_twilio_sid',
			__( 'Twilio Account SID', 'sms-manager' ),
			array( $this, 'twilio_sid' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-twilio-sid' )
		);

		// Twilio token field.
		add_settings_field(
			'smsm_twilio_token',
			__( 'Twilio Auth Token', 'sms-manager' ),
			array( $this, 'twilio_token' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-twilio-token' )
		);

		// Twilio phone number field.
		add_settings_field(
			'smsm_twilio_phone_number',
			__( 'Twilio Phone Number', 'sms-manager' ),
			array( $this, 'twilio_phone_number' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-twilio-phone-number' )
		);

		// Text message field.
		add_settings_field(
			'smsm_text_message',
			__( 'Text Message', 'sms-manager' ),
			array( $this, 'text_message' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-text-message' )
		);

		// Delete data on uninstall field.
		add_settings_field(
			'smsm_delete_data_on_uninstall',
			__( 'Remove Data on Uninstall', 'sms-manager' ),
			array( $this, 'delete_data_on_uninstall' ),
			'sms_manager',
			'smsm_general_settings',
			array( 'label_for' => 'smsm-delete-data-on-uninstall' )
		);
	}

	/**
	 * Display general settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function general_settings() {
		echo '<p>' . esc_html__( 'SMS notifications are sent to the customer\'s billing phone when an order is marked as completed, or manually from the order actions.', 'sms-manager' ) . '</p>';
	}

	/**
	 * Display the SMS is enabled field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function sms_is_enabled() {
		$sms_is_enabled = smsm_get_settings( 'sms_is_enabled' );
		?>
		<label>
			<input type="checkbox" name="smsm_sms_manager[sms_is_enabled]" id="smsm-sms-is-enabled" value="yes" <?php checked( $sms_is_enabled, 'yes' ); ?> />
			<?php esc_html_e( 'Enable to send SMS notifications.', 'sms-manager' ); ?>
		</label>
		<?php
	}

	/**
	 * Display Twilio SID field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function twilio_sid() {
		$twilio_sid = smsm_get_settings( 'twilio_sid' );
		?>
		<input type="text" name="smsm_sms_manager[twilio_sid]" id="smsm-twilio-sid" value="<?php echo esc_attr( $twilio_sid ); ?>" class="regular-text" autocomplete="off" />
		<p class="description"><?php esc_html_e( 'Enter your Twilio Account SID.', 'sms-manager' ); ?></p>
		<?php
	}

	/**
	 * Display Twilio token field.
	 *
	 * The saved token is never printed back into the page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function twilio_token() {
		$has_token = '' !== (string) smsm_get_settings( 'twilio_token', '' );
		?>
		<input type="password" name="smsm_sms_manager[twilio_token]" id="smsm-twilio-token" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo $has_token ? esc_attr( str_repeat( '•', 16 ) ) : ''; ?>" />
		<p class="description">
			<?php
			if ( $has_token ) {
				esc_html_e( 'A token is saved. Leave this field blank to keep it, or enter a new token to replace it.', 'sms-manager' );
			} else {
				esc_html_e( 'Enter your Twilio Auth Token. It is stored encrypted.', 'sms-manager' );
			}
			?>
		</p>
		<?php
	}

	/**
	 * Display Twilio phone number field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function twilio_phone_number() {
		$twilio_phone_number = smsm_get_settings( 'twilio_phone_number' );
		?>
		<input type="text" name="smsm_sms_manager[twilio_phone_number]" id="smsm-twilio-phone-number" value="<?php echo esc_attr( $twilio_phone_number ); ?>" class="regular-text" />
		<p class="description"><?php esc_html_e( 'Enter your Twilio phone number in international format, for example +15005550006.', 'sms-manager' ); ?></p>
		<?php
	}

	/**
	 * Display text message field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function text_message() {
		$text_message = smsm_get_settings( 'text_message' );
		$text_message = ! empty( $text_message ) ? $text_message : smsm_get_default_message();
		?>
		<textarea name="smsm_sms_manager[text_message]" id="smsm-text-message" class="regular-text" rows="4"><?php echo esc_textarea( $text_message ); ?></textarea>
		<p class="description">
			<?php
			printf(
				/* translators: %s: list of placeholders */
				esc_html__( 'Enter the text message to be sent. Available placeholders: %s', 'sms-manager' ),
				'<code>{order_number}</code> <code>{order_status}</code> <code>{order_total}</code> <code>{total_amount}</code> <code>{order_date}</code> <code>{billing_first_name}</code> <code>{billing_last_name}</code> <code>{site_name}</code>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Display the delete data on uninstall field.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public function delete_data_on_uninstall() {
		?>
		<label>
			<input type="checkbox" name="smsm_delete_data_on_uninstall" id="smsm-delete-data-on-uninstall" value="yes" <?php checked( get_option( 'smsm_delete_data_on_uninstall', 'no' ), 'yes' ); ?> />
			<?php esc_html_e( 'Delete all SMS Manager settings when the plugin is deleted.', 'sms-manager' ); ?>
		</label>
		<?php
	}

	/**
	 * Sanitize a yes/no value.
	 *
	 * @param mixed $value The value.
	 *
	 * @since 1.4.0
	 * @return string
	 */
	public function sanitize_yes_no( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $settings Settings to sanitize.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function sanitize_settings( $settings ) {
		$settings           = is_array( $settings ) ? $settings : array();
		$sanitized_settings = array();

		// Sanitize SMS is enabled.
		$sanitized_settings['sms_is_enabled'] = isset( $settings['sms_is_enabled'] ) ? $this->sanitize_yes_no( $settings['sms_is_enabled'] ) : 'no';

		// Sanitize Twilio SID.
		$sanitized_settings['twilio_sid'] = isset( $settings['twilio_sid'] ) ? sanitize_text_field( $settings['twilio_sid'] ) : '';

		// Sanitize Twilio token. A blank field keeps the saved token. New tokens are stored encrypted.
		$token = isset( $settings['twilio_token'] ) ? trim( sanitize_text_field( $settings['twilio_token'] ) ) : '';
		if ( '' === $token ) {
			$sanitized_settings['twilio_token'] = (string) smsm_get_settings( 'twilio_token', '' );
		} else {
			$sanitized_settings['twilio_token'] = smsm_encrypt( $token );
		}

		// Sanitize Twilio phone number.
		$sanitized_settings['twilio_phone_number'] = isset( $settings['twilio_phone_number'] ) ? sanitize_text_field( $settings['twilio_phone_number'] ) : '';

		// Sanitize text message.
		$sanitized_settings['text_message'] = isset( $settings['text_message'] ) ? sanitize_textarea_field( $settings['text_message'] ) : '';

		return $sanitized_settings;
	}
}
