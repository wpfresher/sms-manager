<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Site Health checks: the gateway, background sending and HTTPS. They read the settings and the log,
 * and send no request to the gateway.
 *
 * @since 2.2.0
 * @package SMSManager
 */
class SiteHealth {

	/**
	 * Constructor.
	 *
	 * @since 2.2.0
	 */
	public function __construct() {
		add_filter( 'site_status_tests', array( $this, 'add_tests' ) );
	}

	/**
	 * Add the checks.
	 *
	 * @param array $tests The Site Health tests.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function add_tests( $tests ) {
		$tests['direct']['smsm_gateway'] = array(
			'label' => __( 'SMS gateway', 'sms-manager' ),
			'test'  => array( $this, 'test_gateway' ),
		);
		$tests['direct']['smsm_queue']   = array(
			'label' => __( 'SMS background sending', 'sms-manager' ),
			'test'  => array( $this, 'test_queue' ),
		);
		$tests['direct']['smsm_https']   = array(
			'label' => __( 'HTTPS for SMS delivery reports', 'sms-manager' ),
			'test'  => array( $this, 'test_https' ),
		);

		return $tests;
	}

	/**
	 * Build a result.
	 *
	 * @param string $test        The test ID.
	 * @param string $status      good, recommended or critical.
	 * @param string $label       The headline.
	 * @param string $description The explanation.
	 * @param string $page        The SMS Manager page that helps.
	 * @param string $link        The text of the link.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	protected function result( $test, $status, $label, $description, $page = '', $link = '' ) {
		return array(
			'label'       => $label,
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'SMS Manager', 'sms-manager' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'actions'     => '' === $page ? '' : '<p><a href="' . esc_url( smsm_admin_url( $page ) ) . '">' . esc_html( $link ) . '</a></p>',
			'test'        => $test,
		);
	}

	/**
	 * Check that a gateway is set up and accepts messages.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function test_gateway() {
		$gateway = smsm_gateways()->get_active();
		$name    = $gateway ? $gateway->get_name() : '';

		if ( ! smsm_is_enabled() ) {
			return $this->result( 'smsm_gateway', 'good', __( 'SMS sending is turned off', 'sms-manager' ), __( 'No automatic SMS are sent, so the gateway is not checked.', 'sms-manager' ), 'settings', __( 'Open the settings', 'sms-manager' ) );
		}

		if ( smsm_is_test_mode() ) {
			return $this->result( 'smsm_gateway', 'recommended', __( 'SMS are not sent because test mode is on', 'sms-manager' ), __( 'Every SMS is written to the log instead of being sent. Turn test mode off when your messages are ready.', 'sms-manager' ), 'gateways', __( 'Open the gateways', 'sms-manager' ) );
		}

		if ( ! $gateway || ! $gateway->is_configured() ) {
			return $this->result( 'smsm_gateway', 'critical', __( 'SMS cannot be sent because no gateway is set up', 'sms-manager' ), __( 'SMS sending is on, but there is no gateway, or it is missing required settings.', 'sms-manager' ), 'gateways', __( 'Set up a gateway', 'sms-manager' ) );
		}

		$counts = Logs::count_by_status( 1 );
		$failed = $counts['failed'];
		$sent   = $counts['sent'] + $counts['delivered'];

		if ( $failed > 0 && $failed >= $sent ) {
			return $this->result(
				'smsm_gateway',
				0 === $sent ? 'critical' : 'recommended',
				/* translators: %s: gateway name */
				sprintf( __( 'Many SMS through %s failed in the last 24 hours', 'sms-manager' ), $name ),
				/* translators: 1: number of failed SMS, 2: number of sent SMS */
				sprintf( __( 'Failed: %1$s. Sent: %2$s. The log shows the reason the gateway gave for each SMS.', 'sms-manager' ), number_format_i18n( $failed ), number_format_i18n( $sent ) ),
				'logs',
				__( 'Open the SMS log', 'sms-manager' )
			);
		}

		return $this->result(
			'smsm_gateway',
			'good',
			/* translators: %s: gateway name */
			sprintf( __( 'SMS are sent through %s', 'sms-manager' ), $name ),
			$sent > 0 ? __( 'The gateway accepted SMS in the last 24 hours.', 'sms-manager' ) : __( 'The gateway is set up. No SMS were sent in the last 24 hours, so send a test SMS to check the connection.', 'sms-manager' ),
			'gateways',
			__( 'Send a test SMS', 'sms-manager' )
		);
	}

	/**
	 * Check that queued messages are sent.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function test_queue() {
		$late = Logs::count_waiting( HOUR_IN_SECONDS );

		if ( $late > 0 ) {
			return $this->result(
				'smsm_queue',
				'recommended',
				__( 'SMS are waiting in the queue for more than an hour', 'sms-manager' ),
				/* translators: %s: number of SMS */
				sprintf( __( 'Waiting: %s. Background SMS are sent by WP-Cron, which runs when the site gets visits. On a quiet site, or with WP-Cron turned off, set up a server cron job, or turn off background sending.', 'sms-manager' ), number_format_i18n( $late ) ),
				'settings',
				__( 'Open the settings', 'sms-manager' )
			);
		}

		if ( 'yes' !== smsm_get_option( 'send_in_background' ) ) {
			return $this->result( 'smsm_queue', 'recommended', __( 'SMS are not sent in the background', 'sms-manager' ), __( 'Checkout and order updates wait for the gateway, and failed SMS are not sent again.', 'sms-manager' ), 'settings', __( 'Open the settings', 'sms-manager' ) );
		}

		return $this->result(
			'smsm_queue',
			'good',
			__( 'SMS are sent in the background', 'sms-manager' ),
			function_exists( 'as_enqueue_async_action' )
				? __( 'Action Scheduler sends the SMS, and no SMS is stuck in the queue.', 'sms-manager' )
				: __( 'WP-Cron sends the SMS, and no SMS is stuck in the queue. With WooCommerce, Action Scheduler does this more reliably.', 'sms-manager' )
		);
	}

	/**
	 * Check that gateways can send delivery reports over HTTPS.
	 *
	 * @since 2.2.0
	 * @return array
	 */
	public function test_https() {
		if ( 0 !== strpos( rest_url(), 'https://' ) ) {
			return $this->result( 'smsm_https', 'recommended', __( 'SMS delivery reports are not sent over HTTPS', 'sms-manager' ), __( 'Your site address does not use HTTPS, so reports from the gateway are not encrypted, and some gateways refuse to send them.', 'sms-manager' ) );
		}

		if ( ! Webhooks::is_available() ) {
			return $this->result( 'smsm_https', 'good', __( 'SMS delivery reports are off', 'sms-manager' ), __( 'This site has no public address, or a filter turned the reports off. SMS stay on "Sent" in the log.', 'sms-manager' ) );
		}

		return $this->result( 'smsm_https', 'good', __( 'SMS gateways can send delivery reports over HTTPS', 'sms-manager' ), __( 'The log shows whether an SMS was delivered when the gateway supports it.', 'sms-manager' ) );
	}
}
