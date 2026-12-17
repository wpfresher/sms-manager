<?php
/**
 * Opens the SMS Manager screen: the full-width plugin header, the page heading and the layout.
 * Closed by `views/footer.php` through Admin::footer().
 *
 * @var string $title The screen title.
 * @var array  $args  Screen options: `subtitle` (string) and `sidebar` (bool).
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
<div class="smsm-admin">
	<header class="smsm-admin__header">
		<div class="smsm-admin__brand">
			<span class="smsm-admin__logo dashicons dashicons-smartphone" aria-hidden="true"></span>
			<span class="smsm-admin__name"><?php esc_html_e( 'SMS Manager', 'sms-manager' ); ?></span>
			<span class="smsm-admin__version"><?php echo esc_html( SMSM_VERSION ); ?></span>
		</div>
		<nav class="smsm-admin__nav" aria-label="<?php esc_attr_e( 'SMS Manager', 'sms-manager' ); ?>">
			<?php foreach ( $smsm_items as $smsm_slug => $smsm_label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'page', $smsm_slug, admin_url( 'admin.php' ) ) ); ?>" class="smsm-admin__tab<?php echo $smsm_slug === $smsm_current ? ' is-active' : ''; ?>"<?php echo $smsm_slug === $smsm_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $smsm_label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="smsm-admin__actions">
			<a class="smsm-admin__support" href="https://beautifulplugins.com/docs/sms-manager/" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-book" aria-hidden="true"></span>
				<?php esc_html_e( 'Docs', 'sms-manager' ); ?>
			</a>
			<a class="smsm-admin__support" href="https://beautifulplugins.com/contact/" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-sos" aria-hidden="true"></span>
				<?php esc_html_e( 'Support', 'sms-manager' ); ?>
			</a>
			<?php if ( ! smsm_is_pro_active() ) : ?>
				<a class="button button-primary smsm-admin__get-pro" href="<?php echo esc_url( \SMSManager\Admin\Upsell::url( 'header' ) ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
					<?php esc_html_e( 'Get Pro', 'sms-manager' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</header>

	<div class="smsm-admin__main">
		<div class="wrap smsm-wrap">
			<div class="smsm-admin__page-header">
				<h1 class="smsm-admin__title"><?php echo esc_html( $title ); ?></h1>
				<?php if ( ! empty( $args['subtitle'] ) ) : ?>
					<p class="smsm-admin__subtitle"><?php echo esc_html( $args['subtitle'] ); ?></p>
				<?php endif; ?>
			</div>
			<hr class="wp-header-end">

			<div class="smsm-admin__layout<?php echo ! empty( $args['sidebar'] ) ? ' has-sidebar' : ''; ?>">
				<div class="smsm-admin__content">
