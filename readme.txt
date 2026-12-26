=== SMS Manager – SMS Notifications & OTP Login for WooCommerce ===
Contributors: beautifulplugins
Tags: sms, woocommerce sms, sms notifications, otp login, twilio
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce SMS notifications and OTP login: order texts, admin alerts and login codes, through Twilio, Vonage, Plivo or any SMS gateway.

== Description ==

[**SMS Manager**](https://beautifulplugins.com/plugins/sms-manager-pro/) connects your WordPress site to the SMS provider you already use and keeps a record of every text it sends. On a WooCommerce store it texts your customers when their order changes status and texts you when a new order comes in. On any WordPress site it lets people log in with a code sent to their phone, and gives you a reliable way to send SMS, test your gateway and see exactly what was delivered and what failed.

Messages go through your own account with Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal or any provider with an HTTP API. You pay your provider's normal rates. There are no SMS credits to buy, no extra fees per message, and your messages go only to the gateway you choose.

[Live demo](https://demo.beautifulplugins.com/sms-manager/) | [Documentation](https://beautifulplugins.com/docs/sms-manager/) | [Support](https://beautifulplugins.com/support/) | [SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/)

= Why store owners use SMS Manager =

Email order updates get lost in promotions folders. A short text gets read. Customers know their order is confirmed, ready or shipped without hunting through their inbox, and you get fewer "where is my order?" messages.

When an SMS does not arrive, most plugins leave you guessing. SMS Manager logs every message with the gateway's own response, so you can see the reason in plain words (a wrong number, an unverified sender, an empty balance) and resend it with one click.

= Works with the SMS gateway you already have =

* **Twilio**, with a phone number, an alphanumeric sender ID or a Messaging Service
* **Vonage** (formerly Nexmo)
* **Plivo**
* **Clickatell**
* **Telnyx**
* **Textlocal**, for India and the UK
* **Custom HTTP gateway**: connect any SMS API that accepts an HTTPS GET or POST request, with your own parameters, headers and success check
* **Test mode**: set everything up without a gateway account. Messages go to the SMS log instead of a phone, and nothing is charged

Need a local provider in Africa, the Middle East, India, Bangladesh or the Philippines? [SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/) adds 20 regional gateways.

= WooCommerce SMS notifications =

* **A text for every order status.** Pending, processing, on hold, completed, cancelled, refunded, failed, and custom statuses added by other plugins. Each status has its own message and its own on/off switch.
* **Admin SMS alerts.** Get a text on one or more numbers when a new order arrives, or when an order reaches any status you pick.
* **Customer note SMS.** When you add a note to the customer on an order, it can go out by SMS too.
* **Stock alerts.** Get a text when a product is low in stock or sold out.
* **Send an SMS from the order screen.** Text a customer by hand from a template or a free message, and see every SMS already sent for that order.
* **15 merge tags** to personalise each message, including `{billing_first_name}`, `{order_number}`, `{order_total}`, `{order_status}`, `{payment_method}`, `{shipping_method}` and `{view_order_url}`.
* **SMS counter and live preview.** See the character count, how many SMS parts a message uses and when emoji or non-Latin letters switch it to Unicode, before you save.
* **Smart phone formatting.** Local numbers are converted to international format using the billing country, and numbers that still aren't valid are flagged instead of sent.
* **SMS consent at checkout.** Ask customers if they want text updates, on the block and the classic checkout. Those who say no get none.
* **Phone check at checkout.** Stop orders with a phone number that cannot exist in the billing country.
* Compatible with **High-Performance Order Storage (HPOS)** and the **block checkout**.

= Phone login with SMS codes (OTP) =

Let people log in with a one-time code sent to their phone, through your own SMS gateway. It is off until you turn it on.

* On the WordPress login screen, WooCommerce My Account, and any page with the **SMS Login** block or the `[smsm_login]` shortcode.
* Log in with a phone number and password, and reset a password with an SMS code.
* Create an account from a verified number, or require a verified number on the registration forms.
* **Protection against SMS pumping from the start:** allowed countries, a wait between codes, and limits per number, per IP address and per hour for the whole site, with an email alert. Cloudflare Turnstile is optional.
* Administrators, shop managers and editors need their password unless you decide otherwise.
* Codes are stored hashed, work once and are masked in the SMS log.

= SMS for any WordPress site =

The gateways, test mode, the SMS log and the sending queue all work without WooCommerce.

* **New user alerts:** a text to you when someone registers, and a welcome SMS to the new user.
* **Contact Form 7:** choose per form to text yourself, the visitor or both, with the form's fields in the message.
* **REST API and WP-CLI:** send SMS and read the log from your own tools with `wp sms send`, `wp sms test` and `wp sms logs`.

Themes and plugins can send their own messages with one function:

`smsm_send_sms( '+447700900123', 'Your appointment is confirmed for 3pm.' );`

Every message sent this way gets the same retries, formatting and logging as order SMS. Developers can hook into each step: change a message before it is sent, react when an SMS is sent or fails, add merge tags or register a new gateway.

= Reliable sending that doesn't slow your site =

* SMS are sent in the background with Action Scheduler (or WP-Cron without WooCommerce), so checkout never waits for the gateway.
* If the gateway is down, the message is retried up to 3 times before it is marked as failed.
* The same order SMS is never sent twice within 10 minutes, even if an order is switched back and forth between statuses.

= SMS log =

* Every SMS with its date, number, message, status, gateway, message ID and the gateway's error if it failed.
* Delivery reports from Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal: the log shows whether the SMS reached the phone.
* Filter by status, gateway and date, search by number or text, and resend or delete messages.
* Old entries are cleaned up automatically after 7, 14 or 30 days.

= Quick setup =

A short setup wizard walks you through choosing a gateway (or test mode), sending yourself a test SMS and picking which order updates to send. It takes about five minutes.

= Privacy and security =

* Gateway passwords, tokens and API keys are stored encrypted and never shown again after you save them.
* The SMS log is included in WordPress's **Export Personal Data** and **Erase Personal Data** tools, which helps you answer data requests.
* No tracking and no calls home. The only outside requests are the ones to your SMS gateway and, if you add your own keys, to Cloudflare Turnstile.

= SMS Manager Pro =

[SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/) is for stores that send to many countries, take cash on delivery or can't afford a missed message:

* 20 regional gateways, including MessageBird, Sinch, Infobip, ClickSend, Africa's Talking, Termii, Unifonic, Netgsm, Fast2SMS, Alpha SMS and Semaphore
* WhatsApp messages through the WhatsApp Cloud API, with SMS as the fallback
* Order verification: cash on delivery orders wait until the customer confirms them by SMS
* Two-factor login by SMS for the roles you choose, with backup codes
* A login popup, your own colours and redirects by role
* Failover to up to three backup gateways when the main one returns an error
* Routing by country code, so each country goes through the gateway that serves it best
* Template rules: a different message for cash on delivery, local pickup, a country, a product category, a first order or a large order
* SMS reports by day, gateway and country, with the SMS parts you were billed for
* CSV export of the SMS log, and log history for up to a year or forever

== Installation ==

1. In your WordPress dashboard, go to **Plugins > Add New**, search for "SMS Manager" and click **Install Now**, then **Activate**.
2. The setup wizard opens. Choose your SMS gateway and paste the credentials from its console, or choose **Test mode** to try it first.
3. Send yourself a test SMS to check the connection.
4. Pick the order statuses that should send an SMS and click **Finish setup**.

You can change everything later under **SMS Manager** in the admin menu: Notifications for the messages, Gateways for your provider, Logs for the history and Settings for sending and data options.

== Frequently Asked Questions ==

= Which SMS gateways does SMS Manager support? =

Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal are built in. Any other provider with an HTTPS API can be connected through the Custom HTTP gateway. SMS Manager Pro adds 20 regional gateways.

= Is SMS Manager free? Do I pay per SMS? =

The plugin is free, with no limit on messages. Your SMS provider bills you for each message at its own rates, and SMS Manager adds nothing on top.

= Can I try it without a gateway account? =

Yes. Turn on **Test mode** in the setup wizard or under **SMS Manager > Gateways**. Every SMS is written to the log instead of being sent, so you can set up and preview your messages for free.

= Does it work without WooCommerce? =

Yes. The gateways, test mode, phone login, new user alerts, Contact Form 7 messages, the SMS log and the `smsm_send_sms()` function work on any WordPress site. The order and stock notifications need WooCommerce 8.9 or later.

= Can customers log in with their phone number? =

Yes. Turn it on under **SMS Manager > Settings > Login & OTP**. Users log in with a code sent by SMS, or with their phone number and password. It also works without WooCommerce.

= How is the login form protected against bots and SMS pumping? =

Codes go only to numbers in the countries you allow, which is your own country until you add more. There is a wait between codes, and there are limits per number, per IP address and per hour for the whole site. You get an email when the site limit is reached. You can add Cloudflare Turnstile with your own free keys.

= Can customers say no to order SMS? =

Yes. Turn on the checkbox under **SMS Manager > Settings > Checkout**. Customers who leave it empty get no automatic order SMS.

= Can I see if an SMS was delivered? =

Yes, with Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal. The gateway calls a signed address on your site when a message is delivered or fails, and the log is updated. There is nothing to set up, except for Clickatell, where you paste the address shown under **SMS Manager > Gateways** in its portal.

= Can AI agents use SMS Manager? =

On WordPress 6.9 or later, SMS Manager registers three abilities for AI agents: check the SMS status, read the SMS log and send a test SMS. An agent needs a connector plugin and an administrator's permissions, and it cannot send other messages.

= Does the plugin use other external services? =

Your messages and the phone numbers they go to are sent to the SMS gateway you set up, with an address on your site for the delivery report. If you enter Cloudflare Turnstile keys, the login form loads a script from challenges.cloudflare.com, and your site sends Cloudflare the visitor's answer to check it. Turnstile is off by default. See Cloudflare's [terms](https://www.cloudflare.com/website-terms/) and [privacy policy](https://www.cloudflare.com/privacypolicy/).

= Can I send SMS from my own theme or plugin? =

Yes. Call `smsm_send_sms( $phone, $message )`. It returns the log entry ID or a `WP_Error`, and the message is queued, retried and logged like any other. The [developer docs](https://beautifulplugins.com/docs/sms-manager/developers/) list every argument, action and filter.

= When does a customer get an SMS? =

When their order moves to a status you turned on under **SMS Manager > Notifications**, when you add a note to the customer (if that option is on), and when you send one by hand from the order screen.

= Which phone number receives the customer SMS? =

The billing phone, or the shipping phone when the billing phone is empty. Numbers without a leading + get the calling code of the billing country.

= Why wasn't an SMS sent? =

Open **SMS Manager > Logs**. Every attempt is listed with its status and the gateway's error message, such as an invalid number, an unapproved sender ID or a trial account that can only text verified numbers. Failed order SMS are also noted on the order.

= Why does my message count as two SMS? =

One SMS holds 160 standard characters, or 70 when it contains emoji or non-Latin letters such as Arabic or Bengali. Longer messages are split into parts, and most gateways bill each part. The counter under every message shows the count before you save.

= Can I send messages in my own language? =

Yes. Messages can use any language and alphabet, and the counter tells you when a message switches to Unicode so you know what it will cost.

= Will it slow down checkout? =

No. Order SMS are sent in the background a moment after the order is placed, so the customer never waits for the gateway.

= Are my gateway credentials stored securely? =

Passwords, tokens and keys are encrypted before they are saved and are never printed back into the page. For extra protection you can set your own key in wp-config.php with `define( 'SMSM_ENCRYPTION_KEY', 'a-long-random-string' );`, then enter your credentials again.

= Is it compatible with HPOS and the block checkout? =

Yes. SMS Manager supports WooCommerce High-Performance Order Storage and works with both the block checkout and the classic checkout.

= I'm upgrading from version 1.x. Do I need to set anything up again? =

No. Your Twilio account, your message and your on/off setting move over automatically, and your message becomes the Completed status template. Customers keep getting the same SMS until you turn on more statuses.

= What happens to my data when I delete the plugin? =

Your settings and the SMS log are kept, in case you reinstall. To remove everything, tick **Remove data on uninstall** under **SMS Manager > Settings** before deleting the plugin.

= What are the minimum requirements? =

* WordPress 6.5 or later
* PHP 7.4 or later
* WooCommerce 8.9 or later, for order SMS
* An account with a supported SMS gateway, or test mode

== Screenshots ==

1. Dashboard with SMS statistics, setup status and a test SMS form.
2. Customer SMS templates with merge tags, the SMS counter and a live preview.
3. Gateways screen: pick an SMS provider or test mode.
4. SMS log with filters, gateway responses and resend.
5. Setup wizard: gateway, test SMS and notifications in three steps.
6. Send SMS box on the WooCommerce order screen.

== Changelog ==
= 2.2.0 =
* New - Delivery reports: the log shows whether an SMS was delivered, for Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal. Orders get a note when an SMS was not delivered.
* New - Low stock and out of stock SMS for admins.
* New - New user SMS for admins, and a welcome SMS for the new user.
* New - Contact Form 7: an SMS to you, the visitor or both, set up per form.
* New - REST API to send SMS and read the log.
* New - WP-CLI commands: `wp sms send`, `wp sms test` and `wp sms logs`.
* New - Abilities for AI agents on WordPress 6.9 and later: SMS status, SMS log and test SMS.
* New - Site Health checks for the gateway, the queue and HTTPS.
* Improvement - The Notifications screen works without WooCommerce.

= 2.1.1 =
* New - Christmas & New Year Sale notice: 60% OFF every BeautifulPlugins Pro plugin with code XMAS60, until January 3, 2027. Only administrators see it, on the SMS Manager screens and the Plugins screen. It can be snoozed or dismissed, and it is hidden while SMS Manager Pro is active.

= 2.1.0 =
* New - Log in with a code sent by SMS, on the WordPress login, My Account, any page with the SMS Login block, or the `[smsm_login]` shortcode.
* New - Log in with a phone number and password.
* New - Reset a password with an SMS code.
* New - Create an account from a verified number, and require a verified number on the registration forms.
* New - Protection against SMS pumping: allowed countries, limits per number, per IP address and per hour, and optional Cloudflare Turnstile.
* New - Ask customers at checkout if they want SMS updates, on the block and the classic checkout.
* New - Check that the phone number exists in the billing country before an order is placed.
* Improvement - Phone numbers are checked against the numbering plan of every country.
* Improvement - The setup wizard, the dashboard and the privacy tools cover phone login.
* Fix - 10-digit numbers in countries that share the +1 code, such as Jamaica, are formatted correctly.

= 2.0.1 =
* Maintenance and compatibility improvements.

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
* Tweak: SMS Manager now has its own admin menu with full-width screens. The old Settings > SMS Manager page redirects there.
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

== Source Code ==
The plugin's JavaScript and CSS are compiled. The full, uncompiled source code (SCSS) and the build tools are public on GitHub: [github.com/wpfresher/sms-manager](https://github.com/wpfresher/sms-manager).

To build it yourself, run `composer install`, `npm install` and `npm run build`; the compiled files go to `assets/`. Bug reports and pull requests are welcome on GitHub.
