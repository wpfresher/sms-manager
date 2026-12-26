<?php

namespace SMSManager\Notifications;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Base for alerts that are not about an order. Each alert has a switch, a template and recipients.
 *
 * Saved in the `alerts` key of the notification settings: alert ID => { enabled, template, recipients }.
 *
 * @since 2.2.0
 * @package SMSManager
 */
abstract class Alerts {

	/**
	 * Get the alerts.
	 *
	 * @since 2.2.0
	 * @return array Alert ID => { label, description, template, to_admin: bool }.
	 */
	abstract public static function get_alerts();

	/**
	 * Get the merge tags.
	 *
	 * @since 2.2.0
	 * @return array Tag => description.
	 */
	abstract public static function get_merge_tags();

	/**
	 * Get the settings of an alert, with defaults.
	 *
	 * @param string $id The alert ID.
	 *
	 * @since 2.2.0
	 * @return array { enabled: yes|no, template: string, recipients: string }
	 */
	public static function get_alert( $id ) {
		$settings = smsm_get_notification_settings();
		$saved    = isset( $settings['alerts'][ $id ] ) && is_array( $settings['alerts'][ $id ] ) ? $settings['alerts'][ $id ] : array();
		$alerts   = static::get_alerts();
		$default  = isset( $alerts[ $id ] ) ? $alerts[ $id ]['template'] : '';

		if ( isset( $saved['template'] ) && '' === trim( $saved['template'] ) ) {
			unset( $saved['template'] );
		}

		return wp_parse_args(
			$saved,
			array(
				'enabled'    => 'no',
				'template'   => $default,
				'recipients' => '',
			)
		);
	}

	/**
	 * Whether an alert is on.
	 *
	 * @param string $id The alert ID.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	public static function is_on( $id ) {
		return smsm_is_enabled() && 'yes' === static::get_alert( $id )['enabled'];
	}

	/**
	 * Get the numbers that get an alert: its own, or the admin phone numbers.
	 *
	 * @param string $id The alert ID.
	 *
	 * @since 2.2.0
	 * @return string[]
	 */
	public static function get_recipients( $id ) {
		$phones = smsm_parse_phone_list( static::get_alert( $id )['recipients'] );

		return empty( $phones ) ? WooCommerce::get_admin_phones() : $phones;
	}

	/**
	 * Build the message of an alert.
	 *
	 * @param string $id           The alert ID.
	 * @param array  $replacements Tag => value.
	 * @param mixed  $subject      The user or product.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function render( $id, $replacements, $subject ) {
		$replacements = array_merge(
			$replacements,
			array(
				'{site_name}' => smsm_to_plain_text( get_bloginfo( 'name' ) ),
				'{site_url}'  => home_url( '/' ),
			)
		);

		/**
		 * Filter the merge tag values of an alert.
		 *
		 * @param array               $replacements Tag => value.
		 * @param string              $id           The alert ID, for example `new_user` or `low_stock`.
		 * @param \WP_User|\WC_Product $subject      The user or product.
		 *
		 * @since 2.2.0
		 */
		$replacements = (array) apply_filters( 'smsm_alert_replacements', $replacements, $id, $subject );

		return smsm_to_plain_text( strtr( static::get_alert( $id )['template'], array_map( 'strval', $replacements ) ) );
	}

	/**
	 * Send an alert to its recipients.
	 *
	 * @param string $id      The alert ID.
	 * @param string $message The message.
	 * @param string $type    The object type.
	 * @param int    $object_id The object ID.
	 *
	 * @since 2.2.0
	 * @return int How many messages were accepted.
	 */
	protected static function send_to_admins( $id, $message, $type, $object_id ) {
		$sent = 0;

		foreach ( static::get_recipients( $id ) as $phone ) {
			$result = smsm_send_sms(
				$phone,
				$message,
				array(
					'country'     => smsm_get_default_country(),
					'context'     => $id,
					'object_type' => $type,
					'object_id'   => $object_id,
					'dedupe_key'  => $type . ':' . $object_id . ':' . $id . ':' . $phone,
				)
			);

			if ( ! is_wp_error( $result ) ) {
				++$sent;
			}
		}

		return $sent;
	}
}
