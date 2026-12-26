<!--
Title: FAQ
Slug: faq
Permalink: https://beautifulplugins.com/docs/sms-manager/faq/
SEO Title: FAQ & Troubleshooting — SMS Manager for WooCommerce
Meta Description: Answers about SMS Manager gateways, costs, order SMS, the SMS log and Pro, plus fixes for SMS that are not sent, fail or arrive in pieces.
-->

# FAQ

Common questions about SMS Manager and SMS Manager Pro, grouped by topic, followed by troubleshooting.

## General

**Is SMS Manager free?**
Yes. SMS Manager is free on WordPress.org with no limits on messages. You pay your SMS provider for each SMS at its own rates. [SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/) adds regional gateways, WhatsApp, failover, routing, template rules, order verification, two-factor login and reports.

**Does SMS Manager send my data anywhere?**
Only to the SMS gateway you choose, to deliver your messages. If you add Cloudflare Turnstile keys, the login form also loads Cloudflare's bot check. There is no tracking. **Pro** sends messages to Meta if you turn on WhatsApp, and also contacts beautifulplugins.com to check your licence and offer updates.

**Does it work without WooCommerce?**
The gateways, test SMS, phone login, new user alerts, Contact Form 7 messages, the SMS log and `smsm_send_sms()` work without WooCommerce. Order and stock SMS need WooCommerce 8.9 or later.

**Can an AI agent use it?**
Yes, on WordPress 6.9 or later. An administrator's agent can check the SMS status, read the log and send a test SMS through the Abilities API. It cannot send other messages. See [AI agents](https://beautifulplugins.com/docs/sms-manager/developers/#ai-agents).

**Is it compatible with HPOS and the block checkout?**
Yes, both.

## Gateways

**Which gateway should I choose?**
The one that delivers well to your customers' countries at a good price. Twilio, Vonage, Plivo, Clickatell and Telnyx cover most countries. Textlocal covers India and the UK. **Pro** adds local providers for Africa, the Middle East, Turkey, India, Bangladesh and the Philippines. See [Gateways](https://beautifulplugins.com/docs/sms-manager/gateways/).

**My provider is not in the list.**
Use the [custom HTTP gateway](https://beautifulplugins.com/docs/sms-manager/gateways/#custom-http-gateway) if it has an HTTPS API, or [add a gateway in code](https://beautifulplugins.com/docs/sms-manager/developers/#adding-a-gateway).

**Can I use two gateways?**
One gateway sends at a time in the free plugin. **Pro** adds backup gateways and routing by country.

**Are my credentials safe?**
Passwords, tokens and keys are encrypted before they are saved and are never shown again. See [Encryption key](https://beautifulplugins.com/docs/sms-manager/settings/#encryption-key).

## Order SMS

**When is an SMS sent?**
When an order reaches a status you turned on under **SMS Manager → Notifications**, when you add a note to the customer (if turned on), and when you send one from the order screen.

**Can I send a different message for cash on delivery?**
Yes, with **Pro** [template rules](https://beautifulplugins.com/docs/sms-manager/notifications/#template-rules). In the free plugin, each status has one message.

**Can customers opt out?**
Customers can say no at checkout: turn on the [consent checkbox](https://beautifulplugins.com/docs/sms-manager/notifications/#asking-for-consent-at-checkout), and only those who tick it get order SMS. Ask your gateway about replies such as STOP, which many handle for you. Developers can skip numbers with the [`smsm_before_send` filter](https://beautifulplugins.com/docs/sms-manager/developers/#filters).

**I upgraded from 1.x. What changed?**
Your Twilio settings and message moved over automatically. SMS Manager now has its own menu, and you can turn on SMS for other statuses. See [Upgrading from SMS Manager 1.x](https://beautifulplugins.com/docs/sms-manager/getting-started/#upgrading-from-sms-manager-1-x).

**Can I stop fake cash on delivery orders?**
Yes, with **Pro** [order verification](https://beautifulplugins.com/docs/sms-manager/notifications/#order-verification). The order waits until the customer confirms it from the phone.

## Phone login

**Do customers still need a password?**
No, but they can keep using it. A customer with a [login number](https://beautifulplugins.com/docs/sms-manager/login-otp/#who-can-log-in-with-a-code) can use the password, or a code sent by SMS.

**Can bots run up my SMS bill?**
Limits are on from the start: allowed countries, a wait between codes, and caps per number, per IP address and per hour for the whole site. See [Protection against abuse](https://beautifulplugins.com/docs/sms-manager/login-otp/#protection-against-abuse).

**Why can't I log in with a code as an administrator?**
Administrators, shop managers and editors need their password by default, because SMS can be intercepted. **Pro** adds a code after the password with [two-factor login](https://beautifulplugins.com/docs/sms-manager/login-otp/#two-factor-login).

## SMS log and data

**How long is the log kept?**
30 days by default, and 7, 14 or 30 days in the free plugin. **Pro** adds up to 365 days and Forever. See [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/#how-long-entries-are-kept).

**Can I export the log?**
Yes, with **Pro**: **Export CSV** under the log. Customers' own SMS are also included in **Tools → Export Personal Data**.

**What happens to my data if I delete the plugin?**
It is kept, unless you tick **Remove data on uninstall** under **SMS Manager → Settings** first.

## SMS Manager Pro

**What does Pro need?**
Pro 1.1 needs the free SMS Manager 2.1.0 or later, active, and an active licence. See [Installing SMS Manager Pro](https://beautifulplugins.com/docs/sms-manager/getting-started/#installing-sms-manager-pro).

**What happens when my licence expires?**
The Pro features stop and the free plugin keeps sending through its own gateways. Your Pro settings are kept and work again when you renew.

## Troubleshooting

**Where do I start?**
Open **Tools → Site Health**. SMS Manager checks three things there: a gateway is set up and accepts messages, no SMS is stuck in the queue, and delivery reports can reach your site over HTTPS. The checks read your settings and the log, and send nothing to the gateway. Then look at **SMS Manager → Logs** for the reason of a single SMS.

**SMS stay on Sent and never change to Delivered.**
The gateway has not sent a [delivery report](https://beautifulplugins.com/docs/sms-manager/logs/#delivery-reports). Clickatell needs the report address in its portal. Other causes are a site without a public address, a firewall or security plugin that blocks the WordPress REST API for visitors, or a phone network that does not confirm delivery. If you changed the salts in `wp-config.php`, copy the Clickatell address again.

**No SMS is sent when an order changes status.**
Check, in order: **Send automatic SMS** is on (**SMS Manager → Settings**); **Test mode** is off (**SMS Manager → Gateways**), or the SMS is in the log as **Test**; the status is ticked under **SMS Manager → Notifications**; the order has a billing or shipping phone. Then open **SMS Manager → Logs**: every attempt is there with its reason.

**The log shows Queued for a long time.**
Background SMS are sent by Action Scheduler or WP-Cron, which run when your site gets visits. On a quiet site, or with WP-Cron disabled, set up a server cron job, or turn off **Send automatic SMS in the background** under **SMS Manager → Settings**. You can see pending jobs under **WooCommerce → Status → Scheduled Actions**, group `sms-manager`.

**The log shows Failed with a gateway error.**
The error is the gateway's own message. The most common causes are wrong credentials, no balance, a sender ID that is not approved for the destination country, or a trial account that can only text verified numbers. Fix it in the gateway's console, then click **Send again**.

**The log says the number is not valid.**
The number could not be turned into an international number. Make sure customers enter their country, or a number with the + and calling code. The order note shows the number that was used.

**The customer got the SMS in several parts, or it cost more than expected.**
Long messages are split, and one emoji or non-Latin letter halves the length of each part. Check the counter under the message on **SMS Manager → Notifications**. **Pro** reports show the SMS parts billed per gateway.

**A login code never arrives.**
Check that the number's country is allowed under **SMS Manager → Settings → Login & OTP**, that test mode is off, and that the number belongs to an account: when registration is off, the form gives the same answer for unknown numbers but sends nothing. Then look for the code in **SMS Manager → Logs**.

**Two-factor login locks me out.** (**Pro**)
Use a backup code, or add `define( 'SMSM_PRO_DISABLE_2FA', true );` to `wp-config.php`, log in and remove the line again.

**I added SMSM_ENCRYPTION_KEY and now the gateway fails.**
Secrets saved with the old key can no longer be read. Enter your gateway credentials again under **SMS Manager → Gateways**.

**The Pro gateways or tabs don't appear.**
Check that the free SMS Manager is version 2.1.0 or later and active, and that your licence is active under **Plugins → SMS Manager Pro → License**.

## Still stuck?

- Free plugin: ask in the [WordPress.org support forum](https://wordpress.org/support/plugin/sms-manager/).
- Pro customers and everything else: [contact us](https://beautifulplugins.com/contact/). Include what the SMS log shows for the message.
