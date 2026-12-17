<?php
/**
 * Screen heading and navigation shared by the SMS Manager screens.
 *
 * @var string $title The screen title.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
$smsm_current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
$smsm_items   = array(
	'sms-manager'        => __( 'Dashboard', 'sms-manager' ),
	'smsm-notifications' => __( 'Notifications', 'sms-manager' ),
	'smsm-gateways'      => __( 'Gateways', 'sms-manager' ),
	'smsm-logs'          => __( 'Logs', 'sms-manager' ),
	'smsm-settings'      => __( 'Settings', 'sms-manager' ),
);

/**
 * Filter the SMS Manager navigation items.
 *
 * @param array $items Page slug => label.
 *
 * @since 2.0.0
 */
$smsm_items = (array) apply_filters( 'smsm_admin_nav_items', $smsm_items );
?>
<div class="smsm-header">
	<div class="smsm-header__brand">
		<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
		<span class="smsm-header__name"><?php esc_html_e( 'SMS Manager', 'sms-manager' ); ?></span>
		<span class="smsm-header__version"><?php echo esc_html( SMSM_VERSION ); ?></span>
	</div>
	<nav class="smsm-nav" aria-label="<?php esc_attr_e( 'SMS Manager', 'sms-manager' ); ?>">
		<?php foreach ( $smsm_items as $smsm_slug => $smsm_label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'page', $smsm_slug, admin_url( 'admin.php' ) ) ); ?>" class="smsm-nav__item<?php echo $smsm_slug === $smsm_current ? ' is-active' : ''; ?>"<?php echo $smsm_slug === $smsm_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $smsm_label ); ?></a>
		<?php endforeach; ?>
	</nav>
</div>
<h1 class="smsm-title"><?php echo esc_html( $title ); ?></h1>
<hr class="wp-header-end">
