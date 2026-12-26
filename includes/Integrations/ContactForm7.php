<?php

namespace SMSManager\Integrations;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Contact Form 7: an SMS to the admins and to the person who sends a form, set up per form on an
 * SMS tab of the form editor. The form's own mail tags work in the messages.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class ContactForm7 {

	/**
	 * Name of the form property that holds the settings. Copied when a form is duplicated.
	 *
	 * @var string
	 * @since 2.2.0
	 */
	const PROPERTY = 'smsm_sms';

	/**
	 * Longest message, in characters: three SMS. Visitors decide what a form contains.
	 *
	 * @var int
	 * @since 2.2.0
	 */
	const MAX_LENGTH = 459;

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_filter( 'wpcf7_pre_construct_contact_form_properties', array( __CLASS__, 'add_property' ) );
		add_filter( 'wpcf7_editor_panels', array( __CLASS__, 'add_panel' ) );
		add_action( 'wpcf7_save_contact_form', array( __CLASS__, 'save' ) );
		add_action( 'wpcf7_submit', array( __CLASS__, 'on_submit' ), 20, 2 );
	}

	/**
	 * Get the default settings of a form.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'admin'           => 'no',
			'recipients'      => '',
			'admin_message'   => '',
			'visitor'         => 'no',
			'phone_field'     => '',
			'visitor_message' => '',
		);
	}

	/**
	 * Register the form property.
	 *
	 * @param array $properties The properties.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function add_property( $properties ) {
		return array_merge( array( self::PROPERTY => array() ), (array) $properties );
	}

	/**
	 * Get the settings of a form.
	 *
	 * @param \WPCF7_ContactForm $form The form.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function get_settings( $form ) {
		$settings = $form->prop( self::PROPERTY );

		return array_merge( self::get_defaults(), is_array( $settings ) ? $settings : array() );
	}

	/**
	 * Add the SMS tab to the form editor.
	 *
	 * @param array $panels The panels.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public static function add_panel( $panels ) {
		if ( current_user_can( smsm_get_capability() ) ) {
			$panels['smsm-panel'] = array(
				'title'    => __( 'SMS', 'sms-manager' ),
				'callback' => array( __CLASS__, 'render_panel' ),
			);
		}

		return $panels;
	}

	/**
	 * Get the fields a visitor can type a phone number in.
	 *
	 * @param \WPCF7_ContactForm $form The form.
	 *
	 * @since 2.2.0
	 * @return string[]
	 */
	public static function get_phone_fields( $form ) {
		$names = array();

		foreach ( $form->scan_form_tags() as $tag ) {
			if ( ! empty( $tag->name ) && in_array( $tag->basetype, array( 'tel', 'text', 'number' ), true ) ) {
				$names[ 'tel' === $tag->basetype ? 'tel' : 'other' ][] = $tag->name;
			}
		}

		return array_values( array_unique( array_merge( isset( $names['tel'] ) ? $names['tel'] : array(), isset( $names['other'] ) ? $names['other'] : array() ) ) );
	}

	/**
	 * Print the SMS tab.
	 *
	 * @param \WPCF7_ContactForm $form The form.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function render_panel( $form ) {
		$settings = self::get_settings( $form );
		$fields   = self::get_phone_fields( $form );
		$tags     = array_map(
			function ( $name ) {
				return '[' . $name . ']';
			},
			(array) $form->collect_mail_tags()
		);

		require __DIR__ . '/views/contact-form-7.php';
	}

	/**
	 * Get the markup of a mail tag, like the Mail tab prints it.
	 *
	 * @param string $tag The tag.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function tag_html( $tag ) {
		return '<span class="mailtag code">' . esc_html( $tag ) . '</span>';
	}

	/**
	 * Save the SMS tab. Contact Form 7 has checked the nonce and the capability to edit the form.
	 *
	 * @param \WPCF7_ContactForm $form The form.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function save( $form ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by Contact Form 7.
		// Editors may edit forms, but only those who manage SMS Manager decide what sends SMS.
		if ( ! isset( $_POST['smsm_cf7'] ) || ! is_array( $_POST['smsm_cf7'] ) || ! current_user_can( smsm_get_capability() ) ) {
			return;
		}

		$posted = array_map( 'sanitize_textarea_field', wp_unslash( $_POST['smsm_cf7'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$values = array_merge( self::get_defaults(), array_intersect_key( $posted, self::get_defaults() ) );

		$values['admin']      = isset( $posted['admin'] ) ? 'yes' : 'no';
		$values['visitor']    = isset( $posted['visitor'] ) ? 'yes' : 'no';
		$values['recipients'] = implode( "\n", smsm_parse_phone_list( $values['recipients'] ) );

		$form->set_properties( array( self::PROPERTY => $values ) );
	}

	/**
	 * Send the SMS of a form after a valid submission.
	 *
	 * @param \WPCF7_ContactForm $form   The form.
	 * @param array              $result The result.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	public static function on_submit( $form, $result ) {
		$status = isset( $result['status'] ) ? $result['status'] : '';

		// The form was valid and not spam. The SMS also goes out when the email could not be sent.
		if ( ! in_array( $status, array( 'mail_sent', 'mail_failed' ), true ) || ! smsm_is_enabled() || ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}

		$settings = self::get_settings( $form );

		if ( 'yes' === $settings['admin'] && '' !== trim( $settings['admin_message'] ) ) {
			$phones = smsm_parse_phone_list( $settings['recipients'] );
			$phones = empty( $phones ) ? \SMSManager\Notifications\WooCommerce::get_admin_phones() : $phones;

			foreach ( $phones as $phone ) {
				self::send( $form, $phone, self::render( $settings['admin_message'] ), 'cf7_admin' );
			}
		}

		if ( 'yes' === $settings['visitor'] && '' !== $settings['phone_field'] && '' !== trim( $settings['visitor_message'] ) ) {
			$submission = \WPCF7_Submission::get_instance();
			$phone      = $submission ? $submission->get_posted_data( $settings['phone_field'] ) : '';
			$phone      = is_string( $phone ) ? smsm_format_phone_number( $phone, smsm_get_default_country() ) : '';

			if ( '' !== $phone && self::is_within_limit( $form ) ) {
				self::send( $form, $phone, self::render( $settings['visitor_message'], true ), 'cf7_visitor', 'cf7:visitor:' . $phone );
			}
		}
	}

	/**
	 * Whether a form may text another visitor. Stops bots that send forms to run up the SMS bill.
	 *
	 * @param \WPCF7_ContactForm $form The form.
	 *
	 * @since 2.2.0
	 * @return bool
	 */
	protected static function is_within_limit( $form ) {
		/**
		 * Filter how many SMS a form sends to visitors per hour. 0 removes the limit.
		 *
		 * @param int                $limit The limit.
		 * @param \WPCF7_ContactForm $form  The form.
		 *
		 * @since 2.2.0
		 */
		$limit = (int) apply_filters( 'smsm_cf7_hourly_limit', 30, $form );

		if ( $limit <= 0 ) {
			return true;
		}

		$key   = 'smsm_cf7_' . $form->id() . '_' . gmdate( 'YmdH' );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Replace the mail tags of a message.
	 *
	 * @param string $template   The template.
	 * @param bool   $strip_urls Remove links from what the visitor typed, so that the form cannot be used
	 *                           to text links to other people.
	 *
	 * @since 2.2.0
	 * @return string
	 */
	public static function render( $template, $strip_urls = false ) {
		$strip = function ( $replaced ) {
			return is_string( $replaced ) ? trim( preg_replace( '~(?:https?://|www\.)\S+|\b[\w-]+(?:\.[\w-]+)+/\S*~iu', '', $replaced ) ) : $replaced;
		};

		if ( $strip_urls ) {
			add_filter( 'wpcf7_mail_tag_replaced', $strip, 99 );
		}

		$message = smsm_to_plain_text( wpcf7_mail_replace_tags( $template ) );

		if ( $strip_urls ) {
			remove_filter( 'wpcf7_mail_tag_replaced', $strip, 99 );
		}

		return mb_strlen( $message ) > self::MAX_LENGTH ? rtrim( mb_substr( $message, 0, self::MAX_LENGTH - 3 ) ) . '...' : $message;
	}

	/**
	 * Send one SMS.
	 *
	 * @param \WPCF7_ContactForm $form    The form.
	 * @param string             $phone   The number.
	 * @param string             $message The message.
	 * @param string             $context The log context.
	 * @param string             $dedupe  Dedupe key.
	 *
	 * @since 2.2.0
	 * @return void
	 */
	protected static function send( $form, $phone, $message, $context, $dedupe = '' ) {
		smsm_send_sms(
			$phone,
			$message,
			array(
				'country'     => smsm_get_default_country(),
				'context'     => $context,
				'object_type' => 'cf7_form',
				'object_id'   => $form->id(),
				'dedupe_key'  => $dedupe,
			)
		);
	}
}
