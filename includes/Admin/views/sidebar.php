<?php
/**
 * Sidebar of the SMS Manager settings screens.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$smsm_pro_features = array(
	__( '20 regional gateways for Africa, the Middle East, India, Bangladesh and more', 'sms-manager' ),
	__( 'Cash on delivery verification, so fake orders never ship', 'sms-manager' ),
	__( 'Two-factor login by SMS and a login popup', 'sms-manager' ),
	__( 'WhatsApp messages and codes, with SMS as the fallback', 'sms-manager' ),
	__( 'Failover to backup gateways when one returns an error', 'sms-manager' ),
	__( 'Template rules by payment method, shipping, country, category or total', 'sms-manager' ),
	__( 'SMS reports, CSV export and a log kept up to forever', 'sms-manager' ),
);

$smsm_plugins = array(
	array(
		'title' => __( 'Bloqra Blocks', 'sms-manager' ),
		'desc'  => __( 'Gutenberg Blocks & Page Builder for Block Editor', 'sms-manager' ),
		'url'   => 'https://wordpress.org/plugins/bloqra/',
	),
	array(
		'title' => __( 'Send Emails', 'sms-manager' ),
		'desc'  => __( 'Newsletters, Automation & Email Marketing for WordPress', 'sms-manager' ),
		'url'   => 'https://wordpress.org/plugins/send-emails/',
	),
	array(
		'title' => __( 'UTM Manager', 'sms-manager' ),
		'desc'  => __( 'Track UTM Parameters & Lead Sources', 'sms-manager' ),
		'url'   => 'https://wordpress.org/plugins/utm-manager/',
	),
	array(
		'title' => __( 'AI Content Writer', 'sms-manager' ),
		'desc'  => __( 'Automatic Content Generator and Auto Poster', 'sms-manager' ),
		'url'   => 'https://wordpress.org/plugins/ai-content-writer/',
	),
	array(
		'title' => __( 'Sokket – MCP Server', 'sms-manager' ),
		'desc'  => __( 'Connect Claude, ChatGPT, Cursor & Any AI Agent to WordPress', 'sms-manager' ),
		'url'   => 'https://wordpress.org/plugins/sokket-site-connector-for-mcp/',
	),
);
?>
<aside class="smsm-admin__aside">
	<?php if ( ! smsm_is_pro_active() ) : ?>
		<div class="smsm-admin__aside-card smsm-admin__aside-card--pro">
			<span class="smsm-admin__aside-badge">
				<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
				<?php esc_html_e( 'Go Pro', 'sms-manager' ); ?>
			</span>
			<h3><?php esc_html_e( 'Reach every country, and never miss an SMS', 'sms-manager' ); ?></h3>
			<p><?php esc_html_e( 'SMS Manager Pro adds local gateways, a backup when one fails, and reports that show what you sent.', 'sms-manager' ); ?></p>
			<ul class="smsm-admin__aside-list">
				<?php foreach ( $smsm_pro_features as $smsm_feature ) : ?>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html( $smsm_feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="button button-primary smsm-admin__aside-button" href="<?php echo esc_url( \SMSManager\Admin\Upsell::url( 'sidebar' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'sms-manager' ); ?></a>
		</div>
	<?php endif; ?>

	<div class="smsm-admin__aside-card">
		<h3><span class="dashicons dashicons-sos" aria-hidden="true"></span><?php esc_html_e( 'Support & Documentation', 'sms-manager' ); ?></h3>
		<p><?php esc_html_e( 'Have a question or run into an issue? Browse the docs or reach out. We are happy to help.', 'sms-manager' ); ?></p>
		<div class="smsm-admin__aside-links">
			<a href="https://beautifulplugins.com/docs/sms-manager/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the docs', 'sms-manager' ); ?> &rarr;</a>
			<a href="https://beautifulplugins.com/contact/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get support', 'sms-manager' ); ?> &rarr;</a>
			<a href="https://wordpress.org/support/plugin/sms-manager/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'sms-manager' ); ?> &rarr;</a>
		</div>
	</div>

	<div class="smsm-admin__aside-card">
		<h3><span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span><?php esc_html_e( 'Popular plugins you may like', 'sms-manager' ); ?></h3>
		<ul class="smsm-admin__aside-plugins">
			<?php foreach ( $smsm_plugins as $smsm_plugin ) : ?>
				<li>
					<a href="<?php echo esc_url( $smsm_plugin['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<strong><?php echo esc_html( $smsm_plugin['title'] ); ?></strong>
						<span><?php echo esc_html( $smsm_plugin['desc'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</aside>
