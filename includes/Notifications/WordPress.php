<?php

namespace SMSManager\Notifications;

use SMSManager\Login\Users;
use SMSManager\Queue;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * WordPress alerts: an SMS to the admins when someone registers, and a welcome SMS to the new user.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class WordPress extends Alerts {

	/**
	 * Hook that sends the welcome SMS.
	 *
	 * @var string
	 * @since 2.2.0
	 */
	const WELCOME_HOOK = 'smsm_send_welcome_sms';

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_action( 'user_register', array( __CLASS__, 'on_user_register' ), 20 );
		add_action( self::WELCOME_HOOK, array( __CLASS__, 'send_welcome' ) );
	}

	/**
	 * Get the alerts.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_alerts() {
		return array(
			'new_user' => array(
				'label'       => __( 'New user, to the admins', 'sms-manager' ),
				'description' => __( 'Text you when someone registers or an account is created. Imports don\'t send SMS.', 'sms-manager' ),
				'template'    => __( 'New user on {site_name}: {display_name} ({user_email}).', 'sms-manager' ),
				'to_admin'    => true,
			),
			'welcome'  => array(
				'label'       => __( 'Welcome SMS, to the new user', 'sms-manager' ),
				'description' => __( 'Text the new user a minute after the account is created, when it has a login number or a billing phone.', 'sms-manager' ),
				'template'    => __( 'Hi {first_name}, welcome to {site_name}!', 'sms-manager' ),
				'to_admin'    => false,
			),
		);
	}

	/**
	 * Get the merge tags.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_merge_tags() {
		return array(
			'{first_name}'   => __( 'First name, or the display name', 'sms-manager' ),
			'{last_name}'    => __( 'Last name', 'sms-manager' ),
			'{display_name}' => __( 'Display name', 'sms-manager' ),
			'{username}'     => __( 'Username', 'sms-manager' ),
			'{user_email}'   => __( 'Email address', 'sms-manager' ),
			'{user_role}'    => __( 'Role', 'sms-manager' ),
			'{site_name}'    => __( 'Site name', 'sms-manager' ),
			'{site_url}'     => __( 'Site URL', 'sms-manager' ),
		);
	}

	/**
	 * Get the merge tag values of a user.
	 *
	 * @param \WP_User $user The user.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	protected static function get_replacements( $user ) {
		$roles = array_intersect_key( wp_roles()->get_names(), array_flip( $user->roles ) );

		return array(
			'{first_name}'   => '' !== (string) $user->first_name ? $user->first_name : $user->display_name,
			'{last_name}'    => $user->last_name,
			'{display_name}' => $user->display_name,
			'{username}'     => $user->user_login,
			'{user_email}'   => $user->user_email,
			'{user_role}'    => implode( ', ', array_map( 'translate_user_role', $roles ) ),
		);
	}

	/**
	 * Text the admins, and plan the welcome SMS.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function on_user_register( $user_id ) {
		$user = get_userdata( $user_id );

		if ( ! $user || ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
			return;
		}

		/**
		 * Filter whether a new user sends SMS. Return false for accounts created in bulk.
		 *
		 * @param bool     $send Whether to send.
		 * @param \WP_User $user The new user.
		 *
		 * @since 2.2.0
		 */
		if ( ! apply_filters( 'smsm_new_user_alerts', true, $user ) ) {
			return;
		}

		if ( self::is_on( 'new_user' ) ) {
			self::send_to_admins( 'new_user', self::render( 'new_user', self::get_replacements( $user ), $user ), 'user', $user->ID );
		}

		if ( self::is_on( 'welcome' ) ) {
			// The forms and the checkout save the phone number just after the account.
			Queue::schedule( self::WELCOME_HOOK, array( 'user_id' => $user->ID ), MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Send the welcome SMS.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.2.0
	 * @return int|\WP_Error|null The log ID, an error, or null when there is nothing to send.
	 */
	public static function send_welcome( $user_id ) {
		$user = get_userdata( absint( $user_id ) );

		if ( ! $user || ! self::is_on( 'welcome' ) ) {
			return null;
		}

		$phone   = Users::get_phone( $user->ID );
		$country = '';

		if ( '' === $phone ) {
			$phone   = (string) get_user_meta( $user->ID, 'billing_phone', true );
			$country = (string) get_user_meta( $user->ID, 'billing_country', true );
			$country = '' === $country ? smsm_get_default_country() : $country;
		}

		if ( '' === trim( $phone ) ) {
			return null;
		}

		return smsm_send_sms(
			$phone,
			self::render( 'welcome', self::get_replacements( $user ), $user ),
			array(
				'country'     => $country,
				'context'     => 'welcome',
				'object_type' => 'user',
				'object_id'   => $user->ID,
				'dedupe_key'  => 'user:' . $user->ID . ':welcome',
			)
		);
	}
}
