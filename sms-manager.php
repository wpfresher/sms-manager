<?php
/**
 * Plugin Name:       SMS Manager
 * Plugin URI:        https://beautifulplugins.com/sms-manager/
 * Description:       SMS Manager for WooCommerce allows you to send SMS notifications to your customers.
 * Version:           1.4.0
 * Requires at least: 5.3
 * Requires PHP:      7.4
 * Tested up to:      7.1
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sms-manager
 * Domain Path:       /languages
 * WC requires at least: 6.0
 * WC tested up to:   11.0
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
	return Plugin::create( __FILE__, '1.4.0' );
}

// Initialize the plugin.
sms_manager();
