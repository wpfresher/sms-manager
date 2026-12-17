=== SMS Manager - SMS Notifications for WooCommerce ===
Contributors: beautifulplugins
Tags: sms, sms notifications, woocommerce, woocommerce sms, twilio
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send SMS notifications to your WooCommerce customers through Twilio when their orders are completed.

== Description ==
SMS Manager sends a text message to the customer's billing phone number when a WooCommerce order is marked as completed. You can also send the order SMS manually from the order screen at any time.

Messages are sent through your own Twilio account, so you only pay Twilio's standard SMS rates.

=== Features ===
* Automatic SMS to the customer when an order is completed.
* Manual "Send order SMS to customer" action on the WooCommerce order screen.
* Customizable message with placeholders: `{order_number}`, `{order_status}`, `{order_total}`, `{total_amount}`, `{order_date}`, `{billing_first_name}`, `{billing_last_name}` and `{site_name}`.
* Phone numbers are converted to international format using the billing country.
* Every sent or failed SMS is recorded as an order note, including the error returned by Twilio.
* The Twilio Auth Token is stored encrypted and never shown again after saving.
* Compatible with WooCommerce High-Performance Order Storage (HPOS) and the block-based checkout.
* Developer filters: `smsm_order_sms_replacements`, `smsm_order_sms_message` and `smsm_formatted_phone_number`.

=== Coming next ===
OTP and mobile number login, more SMS gateways, a template per order status, admin notifications and an SMS log are planned for upcoming releases.

== Installation ==
1. Upload the plugin files to the `/wp-content/plugins/sms-manager` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to Settings > SMS Manager.
4. Enter your Twilio Account SID, Auth Token and Twilio phone number, write your message and tick "Enable SMS Notifications".

== Frequently Asked Questions ==
= Which SMS gateway does the plugin use? =
Twilio. You need a Twilio account with a phone number that can send SMS to your customers' countries.

= When is the SMS sent? =
Automatically when an order status changes to Completed. You can also send it manually from the order screen with the "Send order SMS to customer" order action.

= Which phone number receives the SMS? =
The billing phone number on the order. If the number is not in international format, the plugin adds the calling code of the billing country.

= How do I know whether an SMS was sent? =
Check the order notes. Each attempt adds a note with the phone number, or with the error returned by Twilio.

= Is my Twilio Auth Token stored securely? =
The token is encrypted before it is saved and is never printed back into the settings page. For extra protection you can define your own key in wp-config.php: `define( 'SMSM_ENCRYPTION_KEY', 'a-long-random-string' );`. Re-enter the token after adding or changing that key.

= Does the plugin work without WooCommerce? =
The settings page works, but SMS notifications are only sent for WooCommerce orders, so WooCommerce must be active.

= What happens to my data when I delete the plugin? =
Your settings are kept unless you tick "Remove Data on Uninstall" in Settings > SMS Manager before deleting the plugin.

= Minimum requirements =
* WordPress 5.3 or greater
* PHP version 7.4 or greater
* WooCommerce 6.0 or greater

== Screenshots ==
1. SMS Manager Settings
2. Order Edit - Send SMS Notification to Customer action

== Changelog ==
= 1.4.0 =
* Fix: Reactivating the plugin no longer resets your saved settings.
* Fix: Phone numbers with spaces, dashes, a leading 00 or a national 0 prefix are now converted to the correct international format.
* Fix: Orders without a creation date no longer cause a fatal error.
* Fix: The SMS settings checkbox could not be turned off correctly in some cases.
* Security: The Twilio Auth Token is now stored encrypted and shown as a password field. Existing tokens are encrypted automatically.
* New: `{order_total}` (with currency), `{billing_first_name}`, `{billing_last_name}` and `{site_name}` placeholders.
* New: `{order_status}` now shows the readable status name instead of the internal slug.
* New: The manual order action shows whether the SMS was sent.
* New: Twilio error messages are shown in order notes.
* New: "Remove Data on Uninstall" option and a Settings link on the plugins screen.
* Tweak: SMS notifications are only loaded when WooCommerce is active.
* Tweak: Readme now describes the plugin's current features accurately.

= 1.2.5 (21st August 2026) =
* Compatibility: Checked compatibility with the latest version of WordPress 11.0 and WooCommerce 11.0.

= 1.2.2 (21st July 2026) =
* Compatibility: Checked compatibility with the latest version of WooCommerce (v10.9).

= 1.2.1 (5th March 2026) =
* Fix: Fixed a minor bug.

= 1.2.0 (28th October 2025) =
* Compatibility: Checked compatibility with the latest version of WooCommerce (v10.3).

= 1.1.0 (28th July 2025) =
* Compatibility: Checked compatibility with WooCommerce and WordPress latest versions.

= 1.0.0 (16th September 2024) =
* Initial release of the plugin.

== Upgrade Notice ==
= 1.4.0 =
Fixes settings being reset on reactivation and phone number formatting, and encrypts the Twilio Auth Token. Recommended for all users.

= License =
SMS Manager is distributed under the terms of the GNU General Public License v2 (GPLv2). You may use, modify, and distribute this software under the terms of the GPLv2 license. See http://www.gnu.org/licenses/gpl-2.0.html for more details.
