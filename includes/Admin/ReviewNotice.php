<?php

namespace SMSManager\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Asks for a WordPress.org review once SMS Manager has proved useful.
 *
 * Shown to administrators on the SMS Manager screens only, after 10 SMS were sent and the plugin
 * has been installed for at least 7 days. "Later" hides it for 30 days, "Never" and "Rate" for good.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class ReviewNotice {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_post_smsm_review_notice', array( $this, 'handle' ) );
	}

	/**
	 * Whether the notice should show.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function should_show() {
		if ( ! current_user_can( 'manage_options' ) || ! Admin::is_plugin_screen() ) {
			return false;
		}

		// Never ask for a review next to an offer.
		if ( SaleNotice::should_show() ) {
			return false;
		}

		$state = get_user_meta( get_current_user_id(), 'smsm_review_notice', true );
		if ( 'never' === $state || ( is_numeric( $state ) && time() < (int) $state ) ) {
			return false;
		}

		$installed = absint( get_option( 'smsm_installed_at', time() ) );

		return absint( get_option( 'smsm_sent_count', 0 ) ) >= 10 && time() - $installed >= 7 * DAY_IN_SECONDS;
	}

	/**
	 * Print the notice.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render() {
		if ( ! self::should_show() ) {
			return;
		}

		$link = function ( $choice ) {
			return wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'smsm_review_notice',
						'choice' => $choice,
					),
					admin_url( 'admin-post.php' )
				),
				'smsm_review_notice'
			);
		};
		?>
		<div class="notice notice-info smsm-review-notice">
			<p>
				<?php
				printf(
					/* translators: %s: number of SMS sent */
					esc_html__( 'SMS Manager has sent %s SMS for your store. If it helps, a short review on WordPress.org helps other store owners find it.', 'sms-manager' ),
					esc_html( number_format_i18n( absint( get_option( 'smsm_sent_count', 0 ) ) ) )
				);
				?>
			</p>
			<p>
				<a href="<?php echo esc_url( $link( 'rate' ) ); ?>" class="button button-primary" target="_blank" rel="noopener"><?php esc_html_e( 'Rate SMS Manager', 'sms-manager' ); ?></a>
				<a href="<?php echo esc_url( $link( 'later' ) ); ?>" class="button"><?php esc_html_e( 'Maybe later', 'sms-manager' ); ?></a>
				<a href="<?php echo esc_url( $link( 'never' ) ); ?>" class="button-link"><?php esc_html_e( 'Don\'t ask again', 'sms-manager' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Store the choice.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( 'smsm_review_notice' );

		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';

		update_user_meta( get_current_user_id(), 'smsm_review_notice', 'later' === $choice ? time() + 30 * DAY_IN_SECONDS : 'never' );

		if ( 'rate' === $choice ) {
			add_filter(
				'allowed_redirect_hosts',
				function ( $hosts ) {
					$hosts[] = 'wordpress.org';
					return $hosts;
				}
			);
			wp_safe_redirect( 'https://wordpress.org/support/plugin/sms-manager/reviews/#new-post' );
			exit;
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : smsm_admin_url() );
		exit;
	}
}
