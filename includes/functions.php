<?php
/**
 * Plugin Functions.
 *
 * Global helper functions available once the plugin has booted.
 *
 * @since 1.0.0
 * @package SMSManager
 */

use SMSManager\Gateways\Registry;
use SMSManager\Phone;
use SMSManager\Sender;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Get a value from the 1.x settings option.
 *
 * Kept for one major version so code written for 1.x keeps working. New code reads
 * smsm_get_option(), smsm_get_gateway_settings() and smsm_get_notification_settings().
 *
 * @param string $option Option name.
 * @param mixed  $default_value Default value.
 *
 * @since 1.0.0
 * @return mixed|null
 */
function smsm_get_settings( $option, $default_value = null ) {
	$options = get_option( 'smsm_sms_manager', array() );

	return is_array( $options ) && isset( $options[ $option ] ) ? $options[ $option ] : $default_value;
}

/**
 * Get the 1.x default settings.
 *
 * @since 1.4.0
 * @return array
 */
function smsm_get_default_settings() {
	return apply_filters(
		'smsm_default_settings',
		array(
			'sms_is_enabled'      => 'no',
			'twilio_sid'          => '',
			'twilio_token'        => '',
			'twilio_phone_number' => '',
			'text_message'        => smsm_get_default_message(),
		)
	);
}

/**
 * Get the default SMS message.
 *
 * @since 1.4.0
 * @return string
 */
function smsm_get_default_message() {
	return __( 'Your order#{order_number} is {order_status}. Thank you for shopping with us.', 'sms-manager' );
}

/**
 * Get the default general settings.
 *
 * @since 2.0.0
 * @return array
 */
function smsm_get_default_options() {
	/**
	 * Filter the default general settings.
	 *
	 * @param array $defaults The default settings.
	 *
	 * @since 2.0.0
	 */
	return apply_filters(
		'smsm_default_options',
		array(
			'enabled'            => 'no',
			'gateway'            => '',
			'test_mode'          => 'no',
			'log_retention'      => 30,
			'send_in_background' => 'yes',
			'checkout_optin'     => 'no',
			'checkout_label'     => '',
			'checkout_validate'  => 'no',
		)
	);
}

/**
 * Get a general setting.
 *
 * @param string $key The setting key.
 * @param mixed  $default_value Value returned when the setting is missing.
 *
 * @since 2.0.0
 * @return mixed
 */
function smsm_get_option( $key, $default_value = null ) {
	$options  = get_option( 'smsm_settings', array() );
	$options  = is_array( $options ) ? $options : array();
	$defaults = smsm_get_default_options();

	if ( array_key_exists( $key, $options ) ) {
		return $options[ $key ];
	}

	return null === $default_value && array_key_exists( $key, $defaults ) ? $defaults[ $key ] : $default_value;
}

/**
 * Update general settings.
 *
 * @param array $values Key => value pairs to merge into the saved settings.
 *
 * @since 2.0.0
 * @return void
 */
function smsm_update_options( $values ) {
	$options = get_option( 'smsm_settings', array() );
	$options = is_array( $options ) ? $options : array();

	update_option( 'smsm_settings', array_merge( smsm_get_default_options(), $options, $values ) );
}

/**
 * Whether SMS sending is switched on.
 *
 * @since 2.0.0
 * @return bool
 */
function smsm_is_enabled() {
	return 'yes' === smsm_get_option( 'enabled' );
}

/**
 * Whether test mode is on. In test mode messages are logged, never sent.
 *
 * @since 2.0.0
 * @return bool
 */
function smsm_is_test_mode() {
	return 'yes' === smsm_get_option( 'test_mode' );
}

/**
 * Get the default Login & OTP settings.
 *
 * @since 2.1.0
 * @return array
 */
function smsm_get_default_login_options() {
	/**
	 * Filter the default Login & OTP settings.
	 *
	 * @param array $defaults The default settings.
	 *
	 * @since 2.1.0
	 */
	return apply_filters(
		'smsm_default_login_options',
		array(
			'enabled'          => 'no',
			'wp_login'         => 'yes',
			'my_account'       => 'yes',
			'password_login'   => 'yes',
			'reset'            => 'yes',
			'registration'     => 'no',
			'register_phone'   => 'no',
			'billing_phone'    => 'no',
			'privileged'       => 'no',
			'redirect'         => '',
			'message'          => '',
			'webotp'           => 'no',
			'countries'        => array(),
			'code_length'      => 6,
			'expiry'           => 5,
			'max_attempts'     => 5,
			'resend'           => 60,
			'phone_limit'      => 5,
			'ip_limit'         => 20,
			'hourly_cap'       => 100,
			'turnstile_site'   => '',
			'turnstile_secret' => '',
		)
	);
}

/**
 * Get a Login & OTP setting.
 *
 * @param string $key The setting key.
 *
 * @since 2.1.0
 * @return mixed
 */
function smsm_get_login_option( $key ) {
	$options  = get_option( 'smsm_login', array() );
	$defaults = smsm_get_default_login_options();

	if ( is_array( $options ) && array_key_exists( $key, $options ) ) {
		return $options[ $key ];
	}

	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
}

/**
 * Save Login & OTP settings. Keys that are not passed keep their value.
 *
 * @param array $values The settings.
 *
 * @since 2.1.0
 * @return void
 */
function smsm_update_login_options( $values ) {
	$options = get_option( 'smsm_login', array() );

	update_option( 'smsm_login', array_merge( is_array( $options ) ? $options : array(), $values ) );
}

/**
 * Whether phone login is switched on.
 *
 * @since 2.1.0
 * @return bool
 */
function smsm_is_login_enabled() {
	return 'yes' === smsm_get_login_option( 'enabled' );
}

/**
 * Whether users can add and verify a phone number in their profile.
 *
 * @since 2.1.0
 * @return bool
 */
function smsm_is_phone_linking_enabled() {
	/**
	 * Filter whether users can verify a phone number. Pro turns it on for two-factor login.
	 *
	 * @param bool $enabled Whether it is on. Default: when phone login is on.
	 *
	 * @since 2.1.0
	 */
	return (bool) apply_filters( 'smsm_phone_linking_enabled', smsm_is_login_enabled() );
}

/**
 * Print a template. Themes can override it in `sms-manager/` in the theme folder.
 *
 * @param string $name The template path, for example `login/form.php`.
 * @param array  $args Variables for the template, available as `$args`.
 *
 * @since 2.1.0
 * @return void
 */
function smsm_get_template( $name, $args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Used by the template.
	$file = locate_template( 'sms-manager/' . $name );
	$file = $file ? $file : SMSM_PATH . 'templates/' . $name;

	/**
	 * Filter the path of a template.
	 *
	 * @param string $file The full path.
	 * @param string $name The template name.
	 *
	 * @since 2.1.0
	 */
	$file = (string) apply_filters( 'smsm_locate_template', $file, $name );

	if ( is_readable( $file ) ) {
		include $file;
	}
}

/**
 * The capability needed to manage SMS Manager.
 *
 * @since 2.0.0
 * @return string
 */
function smsm_get_capability() {
	/**
	 * Filter the capability needed to manage SMS Manager.
	 *
	 * @param string $capability The capability. Default manage_options.
	 *
	 * @since 2.0.0
	 */
	return apply_filters( 'smsm_capability', 'manage_options' );
}

/**
 * Get the saved settings of a gateway, with secrets decrypted.
 *
 * @param string $gateway_id The gateway ID.
 *
 * @since 2.0.0
 * @return array
 */
function smsm_get_gateway_settings( $gateway_id ) {
	$all = get_option( 'smsm_gateways', array() );

	return is_array( $all ) && isset( $all[ $gateway_id ] ) && is_array( $all[ $gateway_id ] ) ? $all[ $gateway_id ] : array();
}

/**
 * Get the gateway registry.
 *
 * @since 2.0.0
 * @return Registry
 */
function smsm_gateways() {
	return Registry::instance();
}

/**
 * Get the notification settings.
 *
 * @since 2.0.0
 * @return array
 */
function smsm_get_notification_settings() {
	$settings = get_option( 'smsm_notifications', array() );

	return is_array( $settings ) ? $settings : array();
}

/**
 * Get the country used to format a national number when nothing else tells it.
 *
 * @since 2.2.0
 * @return string Two-letter country code, or empty without WooCommerce.
 */
function smsm_get_default_country() {
	return function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '';
}

/**
 * Split a list of phone numbers and remove duplicates.
 *
 * Numbers are separated by new lines, commas or semicolons, and by spaces before a + sign.
 *
 * @param string $text The list.
 *
 * @since 2.2.0
 * @return string[]
 */
function smsm_parse_phone_list( $text ) {
	$phones = preg_split( '/[\r\n,;]+|\s+(?=\+)/', (string) $text );

	return array_values( array_unique( array_filter( array_map( 'trim', $phones ) ) ) );
}

/**
 * Get the text of the test SMS.
 *
 * @since 2.2.0
 * @return string
 */
function smsm_get_test_message() {
	return sprintf(
		/* translators: %s: site name */
		__( 'This is a test SMS from %s. SMS Manager is working.', 'sms-manager' ),
		smsm_to_plain_text( get_bloginfo( 'name' ) )
	);
}

/**
 * Send an SMS.
 *
 * Messages are queued and sent in the background unless `immediate` is true. Every message is
 * recorded in the SMS log.
 *
 * @param string $to      Phone number. Numbers without a leading + are formatted with `country`.
 * @param string $message The message text.
 * @param array  $args    {
 *     Optional arguments.
 *
 *     @type string $country     Two-letter country code used to format a national number.
 *     @type string $context     What triggered the message, for example `order_completed`.
 *     @type string $object_type The related object type, for example `order`.
 *     @type int    $object_id   The related object ID.
 *     @type string $dedupe_key  Messages with the same key sent in the last 10 minutes are skipped.
 *     @type bool   $immediate   Send now instead of in the background.
 *     @type bool   $sensitive   Mask digits in the log (for codes). Implies immediate.
 *     @type string $gateway     Send through this gateway instead of the active one.
 *     @type array  $data        Values for the gateways that are never stored. Immediate messages only.
 * }
 *
 * @since 2.0.0
 * @return int|\WP_Error The log ID, or an error.
 */
function smsm_send_sms( $to, $message, $args = array() ) {
	return Sender::send( $to, $message, $args );
}

/**
 * Format a phone number to E.164.
 *
 * @param string $phone   The phone number.
 * @param string $country Two-letter country code.
 *
 * @since 2.0.0
 * @return string
 */
function smsm_format_phone_number( $phone, $country = '' ) {
	return Phone::format( $phone, $country );
}

/**
 * Check whether a phone number is a valid E.164 number.
 *
 * @param string $phone The phone number.
 *
 * @since 2.0.0
 * @return bool
 */
function smsm_is_valid_phone_number( $phone ) {
	return Phone::is_valid( $phone );
}

/**
 * Mask a phone number for display, keeping the country code and the last 3 digits.
 *
 * @param string $phone The phone number.
 *
 * @since 2.0.0
 * @return string
 */
function smsm_mask_phone_number( $phone ) {
	$phone = (string) $phone;
	$len   = strlen( $phone );

	if ( $len <= 6 ) {
		return $phone;
	}

	return substr( $phone, 0, 3 ) . str_repeat( '•', $len - 6 ) . substr( $phone, -3 );
}

/**
 * Count the SMS segments a message needs.
 *
 * GSM-7 messages hold 160 characters (153 per part when split), Unicode messages 70 (67 per part).
 *
 * @param string $text The message.
 *
 * @since 2.0.0
 * @return array { encoding: gsm|unicode, characters: int, segments: int, per_segment: int }
 */
function smsm_count_segments( $text ) {
	$text = (string) $text;

	// GSM 03.38 basic set and the extension characters (which count as two).
	$basic    = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
	$extended = '^{}\\[~]|€';
	$chars    = function_exists( 'mb_str_split' ) ? mb_str_split( $text ) : preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$chars    = is_array( $chars ) ? $chars : array();
	$is_gsm   = true;
	$length   = 0;

	foreach ( $chars as $char ) {
		if ( false !== mb_strpos( $extended, $char ) ) {
			$length += 2;
		} elseif ( false !== mb_strpos( $basic, $char ) ) {
			++$length;
		} else {
			$is_gsm = false;
			break;
		}
	}

	if ( ! $is_gsm ) {
		// UTF-16 code units: characters outside the BMP (emoji) count as two.
		$length = (int) ( strlen( mb_convert_encoding( $text, 'UTF-16BE', 'UTF-8' ) ) / 2 );
	}

	$single = $is_gsm ? 160 : 70;
	$multi  = $is_gsm ? 153 : 67;

	if ( 0 === $length ) {
		$segments = 0;
	} elseif ( $length <= $single ) {
		$segments = 1;
	} else {
		$segments = (int) ceil( $length / $multi );
	}

	return array(
		'encoding'    => $is_gsm ? 'gsm' : 'unicode',
		'characters'  => $length,
		'segments'    => $segments,
		'per_segment' => $segments > 1 ? $multi : $single,
	);
}

/**
 * Convert a string to plain SMS text.
 *
 * Strips markup and entities, and replaces non-breaking spaces that would otherwise force
 * Unicode encoding and shorter segments.
 *
 * @param string $text The text.
 *
 * @since 2.0.0
 * @return string
 */
function smsm_to_plain_text( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return trim( str_replace( array( "\xC2\xA0", "\xE2\x80\xAF" ), ' ', $text ) );
}

/**
 * Check whether WooCommerce is active.
 *
 * @since 1.4.0
 * @return bool
 */
function smsm_is_woocommerce_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
}

/**
 * Whether SMS Manager Pro is active.
 *
 * @since 2.0.0
 * @return bool
 */
function smsm_is_pro_active() {
	return defined( 'SMSM_PRO_VERSION' );
}

/**
 * Get the URL of an SMS Manager admin page.
 *
 * @param string $page The page: dashboard, notifications, gateways, logs, settings or setup.
 * @param array  $args Extra query arguments.
 *
 * @since 2.0.0
 * @return string
 */
function smsm_admin_url( $page = 'dashboard', $args = array() ) {
	$slug = 'dashboard' === $page ? 'sms-manager' : 'smsm-' . $page;

	return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Prefix that marks an encrypted value.
 *
 * @since 1.4.0
 * @return string
 */
function smsm_encryption_prefix() {
	return 'smsm_enc:';
}

/**
 * Check whether a value is encrypted by the plugin.
 *
 * @param string $value The value.
 *
 * @since 1.4.0
 * @return bool
 */
function smsm_is_encrypted( $value ) {
	return is_string( $value ) && 0 === strpos( $value, smsm_encryption_prefix() );
}

/**
 * Get the encryption key.
 *
 * Uses the SMSM_ENCRYPTION_KEY constant when it is defined in wp-config.php,
 * otherwise it is derived from the site's authentication salts.
 *
 * @since 1.4.0
 * @return string 32 byte binary key.
 */
function smsm_get_encryption_key() {
	$secret = defined( 'SMSM_ENCRYPTION_KEY' ) && SMSM_ENCRYPTION_KEY ? SMSM_ENCRYPTION_KEY : wp_salt( 'auth' );

	return hash( 'sha256', 'sms-manager|' . $secret, true );
}

/**
 * Encrypt a secret before storing it.
 *
 * Falls back to the plain value when the sodium extension is not available.
 *
 * @param string $value The plain value.
 *
 * @since 1.4.0
 * @return string
 */
function smsm_encrypt( $value ) {
	$value = (string) $value;

	if ( '' === $value || smsm_is_encrypted( $value ) || ! function_exists( 'sodium_crypto_secretbox' ) ) {
		return $value;
	}

	try {
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $value, $nonce, smsm_get_encryption_key() );
	} catch ( \Exception $e ) {
		return $value;
	}

	return smsm_encryption_prefix() . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary ciphertext stored as text.
}

/**
 * Decrypt a stored secret.
 *
 * Values that were saved before encryption existed are returned as they are.
 *
 * @param string $value The stored value.
 *
 * @since 1.4.0
 * @return string The plain value, or an empty string when it cannot be decrypted.
 */
function smsm_decrypt( $value ) {
	$value = (string) $value;

	if ( ! smsm_is_encrypted( $value ) ) {
		return $value;
	}

	if ( ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
		return '';
	}

	$decoded = base64_decode( substr( $value, strlen( smsm_encryption_prefix() ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Binary ciphertext stored as text.
	if ( false === $decoded || strlen( $decoded ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}

	try {
		$plain = sodium_crypto_secretbox_open(
			substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			smsm_get_encryption_key()
		);
	} catch ( \Exception $e ) {
		return '';
	}

	return false === $plain ? '' : $plain;
}
