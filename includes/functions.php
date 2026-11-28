<?php

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Get settings option.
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
 * Get the default settings.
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
 * Check whether WooCommerce is active.
 *
 * @since 1.4.0
 * @return bool
 */
function smsm_is_woocommerce_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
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

	return smsm_encryption_prefix() . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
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

	$decoded = base64_decode( substr( $value, strlen( smsm_encryption_prefix() ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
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
