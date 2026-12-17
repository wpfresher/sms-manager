<?php
/**
 * Plugin Name:       SMS Manager
 * Plugin URI:        https://beautifulplugins.com/plugins/sms-manager-pro/
 * Description:       SMS notifications for WordPress and WooCommerce: order status texts, admin alerts and an SMS log, through Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal or any HTTP gateway.
 * Version:           2.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sms-manager
 * Domain Path:       /languages
 * WC requires at least: 8.9
 * WC tested up to:   11.3
 *
 * @package SMSManager
 */

use SMSManager\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// Autoload optimized classes.
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin The plugin instance.
 */
function sms_manager() {
	return Plugin::create( __FILE__, '2.0.0' );
}

// Initialize the plugin.
sms_manager();
