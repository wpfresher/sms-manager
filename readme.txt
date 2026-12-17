=== SMS Manager - SMS Notifications for WooCommerce ===
Contributors: beautifulplugins
Tags: sms, woocommerce sms, order notifications, twilio, sms gateway
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Text your WooCommerce customers and yourself on every order status, through Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal or any HTTP SMS API.

== Description ==
SMS Manager sends an SMS to the customer when a WooCommerce order changes status, and an SMS to you or your team when a new order comes in. Every message is recorded in an SMS log with the gateway's response, so you can see what was sent, what failed and why.

Messages go through your own SMS provider account, so you pay only the provider's rates. SMS Manager adds no fees and sends no data anywhere except to the gateway you choose.

= Gateways =
* Twilio (phone number or Messaging Service)
* Vonage (Nexmo)
* Plivo
* Clickatell
* Telnyx
* Textlocal (India and UK)
* Custom HTTP gateway: connect any SMS API that takes an HTTPS GET or POST request, with your own parameters and headers.
* Test mode: try everything without a gateway account. Messages are written to the log instead of being sent.

= Customer SMS =
* A separate message for every order status, including custom statuses added by other plugins.
* An SMS when you add a note to the customer on the order.
* 15 merge tags such as `{order_number}`, `{order_total}`, `{billing_first_name}`, `{payment_method}`, `{shipping_method}` and `{view_order_url}`.
* A live character and SMS-part counter that shows when a message switches to Unicode, and a preview with sample order data.
* A Send SMS box on the order screen to text the customer by hand, from a template or a free message.

= Admin SMS =
* Get an SMS for new orders and any other status, on one or more phone numbers.

= Reliable sending =
* SMS are sent in the background with Action Scheduler (or WP-Cron), so checkout never waits for the gateway.
* Failed messages are retried up to 3 times, and the same order SMS is never sent twice within 10 minutes.
* Phone numbers are converted to international format with the billing country, and invalid numbers are flagged in the log instead of being sent.

= SMS log =
* Every SMS with its date, number, message, status, gateway and the gateway's message ID or error.
* Filter by status, gateway and date, search, resend or delete.
* Kept for 7, 14 or 30 days, then cleaned up automatically.

= Privacy and security =
* Gateway passwords and tokens are stored encrypted and never shown again after saving.
* The SMS log is included in WordPress's personal data export and erase tools.
* Compatible with WooCommerce High-Performance Order Storage (HPOS) and the block checkout.

= SMS Manager Pro =
[SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/) adds 20 regional gateways, failover to a backup gateway, routing by country, conditional templates, delivery reports and a CSV export of the log.

== Installation ==
1. Install and activate SMS Manager from Plugins > Add New, or upload the plugin folder to `/wp-content/plugins/`.
2. The setup wizard opens. Choose your gateway and paste the credentials from its console, or choose Test mode.
3. Send yourself a test SMS.
4. Choose which order statuses send an SMS, and turn sending on.

You can change everything later under SMS Manager in the admin menu.

== Frequently Asked Questions ==
= Which SMS gateways are supported? =
Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal, plus any provider with an HTTP API through the Custom HTTP gateway. SMS Manager Pro adds 20 regional gateways.

= Do I have to pay for SMS? =
Your SMS provider charges you for each message at its own rates. SMS Manager itself is free.

= Can I try it without a gateway account? =
Yes. Turn on Test mode under SMS Manager > Gateways. Every SMS is written to the log and not sent, and nothing is charged.

= When is an SMS sent? =
When an order changes to a status you turned on under SMS Manager > Notifications, when you add a note to the customer, and when you send one by hand from the order screen.

= Which phone number receives the customer SMS? =
The billing phone number, or the shipping phone number when the billing phone is empty. Numbers without a + get the calling code of the billing country.

= Why was an SMS not sent? =
Open SMS Manager > Logs. Each entry shows the status and the error returned by the gateway. Failed SMS are also noted on the order.

= Why does my message count as 2 SMS? =
A single SMS holds 160 GSM-7 characters, or 70 characters when the message contains emoji or non-Latin letters. Longer messages are split into parts of 153 or 67 characters. The counter under each template shows the count before you save.

= Are my gateway credentials stored securely? =
Passwords and tokens are encrypted before they are saved and are never printed back into the page. For extra protection you can define your own key in wp-config.php: `define( 'SMSM_ENCRYPTION_KEY', 'a-long-random-string' );`. Re-enter your credentials after adding or changing the key.

= I upgraded from 1.x. Do I need to set anything up again? =
No. Your Twilio account, your message and the on/off setting are moved over automatically. Your message becomes the Completed template.

= Does it work without WooCommerce? =
The gateways, the test SMS and the log work without WooCommerce, and developers can send SMS with `smsm_send_sms()`. Order SMS need WooCommerce.

= What happens to my data when I delete the plugin? =
Settings and the SMS log are kept unless you tick "Remove data on uninstall" under SMS Manager > Settings before deleting the plugin.

= Minimum requirements =
* WordPress 6.5 or greater
* PHP 7.4 or greater
* WooCommerce 8.9 or greater for order SMS

== Screenshots ==
1. Dashboard with SMS statistics, setup status and a test SMS form.
2. Customer SMS templates with merge tags, the SMS counter and a live preview.
3. Gateways: pick a provider or test mode.
4. SMS log with filters, gateway responses and resend.
5. Setup wizard.
6. Send SMS box on the WooCommerce order screen.

== Changelog ==
= 2.0.0 =
* New: Vonage, Plivo, Clickatell, Telnyx and Textlocal gateways.
* New: Custom HTTP gateway for any SMS API.
* New: Test mode, to try the plugin without a gateway account.
* New: A separate customer message for every order status, including custom statuses.
* New: Admin SMS for new orders and other statuses, to one or more numbers.
* New: SMS when you add a note to the customer.
* New: SMS log with filters, search, gateway responses, resend and automatic cleanup.
* New: Send SMS box on the order screen, with templates and history.
* New: Background sending with retries, and protection against duplicate SMS.
* New: Live SMS counter with GSM-7 and Unicode detection, and a message preview.
* New: Setup wizard and a dashboard.
* New: `{payment_method}`, `{shipping_method}`, `{billing_phone}`, `{order_items_count}`, `{customer_note}`, `{view_order_url}` and `{site_url}` merge tags.
* New: Invalid phone numbers are flagged in the log instead of being sent.
* New: Personal data export and erase for the SMS log.
* New: `smsm_send_sms()` function and hooks for developers.
* Tweak: SMS Manager now has its own admin menu. The old Settings > SMS Manager page redirects there.
* Tweak: Requires WordPress 6.5 and WooCommerce 8.9.
* Update: Your 1.x Twilio settings and message are moved over automatically.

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

= 1.3.4 =
* Maintenance release.

= 1.3.3 =
* Maintenance release.

= 1.3.2 =
* Maintenance release.

= 1.3.1 =
* Maintenance release.

= 1.3.0 =
* Maintenance release.

= 1.2.9 =
* Maintenance release.

= 1.2.8 =
* Maintenance release.

= 1.2.7 =
* Maintenance release.

= 1.2.6 =
* Maintenance release.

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
= 2.0.0 =
Major update: six gateways, a template per order status, admin SMS, an SMS log and background sending. Your Twilio settings move over automatically. Requires WordPress 6.5 and WooCommerce 8.9.

= 1.4.0 =
Fixes settings being reset on reactivation and phone number formatting, and encrypts the Twilio Auth Token. Recommended for all users.
