<?php

namespace SMSManager\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Quiet, contextual mentions of SMS Manager Pro.
 *
 * Shown only on the SMS Manager screens, only next to the limit they are about, each dismissible
 * per user, plus a "Go Pro" link on the Plugins screen and an "Upgrade to Pro" menu item. Nothing is
 * shown while Pro is active.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Upsell {

	/**
	 * The Pro sales page.
	 *
	 * @var string
	 * @since 2.0.0
	 */
	const URL = 'https://beautifulplugins.com/plugins/sms-manager-pro/';

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		if ( smsm_is_pro_active() ) {
			return;
		}

		add_filter( 'plugin_action_links_' . plugin_basename( SMSM_FILE ), array( $this, 'action_link' ), 20 );
		add_action( 'admin_menu', array( $this, 'register_menu' ), PHP_INT_MAX );
		add_filter( 'allowed_redirect_hosts', array( $this, 'allow_host' ) );
		add_action( 'admin_post_smsm_dismiss_upsell', array( $this, 'dismiss' ) );
		add_action( 'smsm_gateways_after', array( $this, 'gateways' ) );
		add_action( 'smsm_logs_after', array( $this, 'logs' ) );
		add_action( 'smsm_notifications_after', array( $this, 'notifications' ) );
	}

	/**
	 * Build a link to the sales page.
	 *
	 * @param string $medium   Where the link is.
	 * @param string $campaign The campaign.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function url( $medium, $campaign = 'go-pro' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'plugin',
				'utm_medium'   => $medium,
				'utm_campaign' => $campaign,
				'utm_id'       => 'sms-manager',
			),
			self::URL
		);
	}

	/**
	 * Add the Go Pro link on the Plugins screen.
	 *
	 * @param array $links The action links.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function action_link( $links ) {
		$links['go_pro'] = sprintf(
			'<a href="%1$s" target="_blank" style="color: #39b54a; font-weight: bold;">%2$s</a>',
			esc_url( self::url( 'plugin-action' ) ),
			esc_html__( 'Go Pro', 'sms-manager' )
		);

		return $links;
	}

	/**
	 * Add the last menu item, which opens the sales page.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function register_menu() {
		$hook = add_submenu_page(
			'sms-manager',
			__( 'Upgrade to Pro', 'sms-manager' ),
			'<span style="color:#00ed77;"><span class="dashicons dashicons-star-filled" style="font-size: 17px"></span> ' . esc_html__( 'Upgrade to Pro', 'sms-manager' ) . '</span>',
			smsm_get_capability(),
			'smsm-go-pro',
			'__return_null'
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'redirect' ) );
		}
	}

	/**
	 * Send the menu item to the sales page, before any output.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function redirect() {
		wp_safe_redirect( self::url( 'admin-menu', 'upgrade' ) );
		exit;
	}

	/**
	 * Allow the redirect to beautifulplugins.com.
	 *
	 * @param string[] $hosts Allowed hosts.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	public function allow_host( $hosts ) {
		$hosts[] = 'beautifulplugins.com';

		return $hosts;
	}

	/**
	 * Whether the current user dismissed a message.
	 *
	 * @param string $key The message key.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	protected function is_dismissed( $key ) {
		$dismissed = get_user_meta( get_current_user_id(), 'smsm_dismissed_upsells', true );

		return is_array( $dismissed ) && in_array( $key, $dismissed, true );
	}

	/**
	 * Print a message.
	 *
	 * @param string $key  The message key.
	 * @param string $text The text.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function render( $key, $text ) {
		if ( $this->is_dismissed( $key ) ) {
			return;
		}

		$dismiss = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'smsm_dismiss_upsell',
					'key'    => $key,
				),
				admin_url( 'admin-post.php' )
			),
			'smsm_dismiss_upsell'
		);
		?>
		<div class="smsm-upsell">
			<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
			<p><?php echo esc_html( $text ); ?> <a href="<?php echo esc_url( self::url( 'upsell-' . $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See SMS Manager Pro', 'sms-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sms-manager' ); ?></span></a></p>
			<a href="<?php echo esc_url( $dismiss ); ?>" class="smsm-upsell__dismiss"><span class="screen-reader-text"><?php esc_html_e( 'Dismiss', 'sms-manager' ); ?></span><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></a>
		</div>
		<?php
	}

	/**
	 * Below the gateways.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function gateways() {
		$this->render( 'gateways', __( 'Need a gateway for Bangladesh, India, the Middle East or Africa, or a backup gateway that takes over when one fails? Pro adds 20 regional gateways, failover and routing by country.', 'sms-manager' ) );
	}

	/**
	 * Below the log.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function logs() {
		$this->render( 'logs', __( 'Pro keeps the log for up to forever, adds delivery reports by day, gateway and country, and exports the log to CSV.', 'sms-manager' ) );
	}

	/**
	 * Below the customer notifications.
	 *
	 * @param string $tab The tab.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function notifications( $tab ) {
		if ( 'customer' === $tab ) {
			$this->render( 'rules', __( 'Want a different message for cash on delivery, local pickup, a product category or big orders? Pro adds conditional templates for each status.', 'sms-manager' ) );
		}
	}

	/**
	 * Dismiss a message for the current user.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function dismiss() {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( 'smsm_dismiss_upsell' );

		$key       = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		$dismissed = get_user_meta( get_current_user_id(), 'smsm_dismissed_upsells', true );
		$dismissed = is_array( $dismissed ) ? $dismissed : array();

		if ( '' !== $key ) {
			$dismissed[] = $key;
			update_user_meta( get_current_user_id(), 'smsm_dismissed_upsells', array_values( array_unique( $dismissed ) ) );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : smsm_admin_url() );
		exit;
	}
}
