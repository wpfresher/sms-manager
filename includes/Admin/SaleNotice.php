<?php

namespace SMSManager\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Shows the seasonal sale notice.
 *
 * Shown to administrators on the SMS Manager screens and the Plugins screen, until the sale ends and
 * never while Pro is active. "Remind me later" hides it for 2 days, "Don't show this again" for good,
 * per user. The buttons are plain links, so nothing is requested from beautifulplugins.com until
 * someone clicks through.
 *
 * @since 2.1.1
 * @package SMSManager
 */
class SaleNotice {

	/**
	 * The sale. A new sale needs a new ID, so it shows to users who hid the last one.
	 *
	 * @var string
	 * @since 2.1.1
	 */
	const SALE = 'christmas_new_year_sale_2026';

	/**
	 * End of the sale, UTC.
	 *
	 * @var string
	 * @since 2.1.1
	 */
	const SALE_END = '2027-01-03 23:59:59';

	/**
	 * User meta: sale ID => 0 when hidden for good, or the time it may show again.
	 *
	 * @var string
	 * @since 2.1.1
	 */
	const META = 'smsm_sale_notice';

	/**
	 * Constructor.
	 *
	 * @since 2.1.1
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_post_smsm_sale_notice', array( $this, 'handle' ) );
	}

	/**
	 * Whether the sale is still running.
	 *
	 * @param int $now Timestamp.
	 *
	 * @since 2.1.1
	 * @return bool
	 */
	public static function is_running( $now ) {
		return $now <= (int) strtotime( self::SALE_END . ' UTC' );
	}

	/**
	 * Whether the current user has hidden the notice.
	 *
	 * @since 2.1.1
	 * @return bool
	 */
	public static function is_hidden() {
		$hidden = get_user_meta( get_current_user_id(), self::META, true );

		if ( ! is_array( $hidden ) || ! isset( $hidden[ self::SALE ] ) ) {
			return false;
		}

		return 0 === (int) $hidden[ self::SALE ] || time() < (int) $hidden[ self::SALE ];
	}

	/**
	 * Whether the notice belongs on the current screen. The setup wizard stays free of offers.
	 *
	 * @since 2.1.1
	 * @return bool
	 */
	protected static function is_allowed_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || get_plugin_page_hookname( 'smsm-setup', 'sms-manager' ) === $screen->id ) {
			return false;
		}

		return 'plugins' === $screen->id || Admin::is_plugin_screen();
	}

	/**
	 * Whether the notice should show.
	 *
	 * @since 2.1.1
	 * @return bool
	 */
	public static function should_show() {
		return self::is_running( time() )
			&& ! smsm_is_pro_active()
			&& current_user_can( 'manage_options' )
			&& self::is_allowed_screen()
			&& ! self::is_hidden();
	}

	/**
	 * Print the notice.
	 *
	 * @since 2.1.1
	 * @return void
	 */
	public function render() {
		if ( ! self::should_show() ) {
			return;
		}

		$url  = add_query_arg( 'discount', 'XMAS60', Upsell::url( 'notice', 'christmas-new-year-sale' ) );
		$link = function ( $choice ) {
			return wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'smsm_sale_notice',
						'choice' => $choice,
					),
					admin_url( 'admin-post.php' )
				),
				'smsm_sale_notice'
			);
		};
		?>
		<div class="notice notice-info smsm-sale-notice">
			<p><strong><?php esc_html_e( '🎄 Christmas & New Year Sale: 60% OFF every Pro plugin with code XMAS60, until January 3', 'sms-manager' ); ?></strong></p>
			<p><?php esc_html_e( 'SMS Manager Pro adds 20 regional gateways, a backup gateway when one fails, conditional templates and SMS reports.', 'sms-manager' ); ?></p>
			<p>
				<a href="<?php echo esc_url( $url ); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro at 60% OFF', 'sms-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sms-manager' ); ?></span></a>
				<a href="<?php echo esc_url( $link( 'later' ) ); ?>" class="button"><?php esc_html_e( 'Remind me later', 'sms-manager' ); ?></a>
				<a href="<?php echo esc_url( $link( 'never' ) ); ?>" class="button-link" style="margin-inline-start:8px;line-height:2.4"><?php esc_html_e( 'Don\'t show this again', 'sms-manager' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Store the choice.
	 *
	 * @since 2.1.1
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( 'smsm_sale_notice' );

		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';

		if ( in_array( $choice, array( 'later', 'never' ), true ) ) {
			self::hide( 'later' === $choice ? time() + 2 * DAY_IN_SECONDS : 0 );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : smsm_admin_url() );
		exit;
	}

	/**
	 * Remember that the current user hid the notice. Past sales are forgotten.
	 *
	 * @param int $until Time it may show again, 0 for never.
	 *
	 * @since 2.1.1
	 * @return void
	 */
	public static function hide( $until ) {
		update_user_meta( get_current_user_id(), self::META, array( self::SALE => (int) $until ) );
	}
}
