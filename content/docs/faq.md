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
Yes. SMS Manager is free on WordPress.org with no limits on messages. You pay your SMS provider for each SMS at its own rates. [SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/) adds regional gateways, failover, routing, template rules and reports.

**Does SMS Manager send my data anywhere?**
Only to the SMS gateway you choose, to deliver your messages. There is no tracking. **Pro** also contacts beautifulplugins.com to check your licence and offer updates.

**Does it work without WooCommerce?**
The gateways, test SMS, the SMS log and `smsm_send_sms()` work without WooCommerce. Order SMS need WooCommerce 8.9 or later.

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
SMS Manager texts the number on the order. Collect consent at checkout as your local rules require, and ask your gateway about its opt-out handling (many handle STOP replies for you). Developers can skip numbers with the [`smsm_before_send` filter](https://beautifulplugins.com/docs/sms-manager/developers/#filters).

**I upgraded from 1.x. What changed?**
Your Twilio settings and message moved over automatically. SMS Manager now has its own menu, and you can turn on SMS for other statuses. See [Upgrading from SMS Manager 1.x](https://beautifulplugins.com/docs/sms-manager/getting-started/#upgrading-from-sms-manager-1-x).

## SMS log and data

**How long is the log kept?**
30 days by default, and 7, 14 or 30 days in the free plugin. **Pro** adds up to 365 days and Forever. See [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/#how-long-entries-are-kept).

**Can I export the log?**
Yes, with **Pro**: **Export CSV** under the log. Customers' own SMS are also included in **Tools → Export Personal Data**.

**What happens to my data if I delete the plugin?**
It is kept, unless you tick **Remove data on uninstall** under **SMS Manager → Settings** first.

## SMS Manager Pro

**What does Pro need?**
The free SMS Manager 2.0.0 or later, active, and an active licence. See [Installing SMS Manager Pro](https://beautifulplugins.com/docs/sms-manager/getting-started/#installing-sms-manager-pro).

**What happens when my licence expires?**
The Pro features stop and the free plugin keeps sending through its own gateways. Your Pro settings are kept and work again when you renew.

## Troubleshooting

**No SMS is sent when an order changes status.**
Check, in order: **Send automatic SMS** is on (**SMS Manager → Settings**); **Test mode** is off (**SMS Manager → Gateways**), or the SMS is in the log as **Test**; the status is ticked under **SMS Manager → Notifications**; the order has a billing or shipping phone. Then open **SMS Manager → Logs**: every attempt is there with its reason.

**The log shows Queued for a long time.**
Background SMS are sent by Action Scheduler or WP-Cron, which run when your site gets visits. On a quiet site, or with WP-Cron disabled, set up a server cron job, or turn off **Send automatic SMS in the background** under **SMS Manager → Settings**. You can see pending jobs under **WooCommerce → Status → Scheduled Actions**, group `sms-manager`.

**The log shows Failed with a gateway error.**
The error is the gateway's own message. The most common causes are wrong credentials, no balance, a sender ID that is not approved for the destination country, or a trial account that can only text verified numbers. Fix it in the gateway's console, then click **Resend**.

**The log says the number is not valid.**
The number could not be turned into an international number. Make sure customers enter their country, or a number with the + and calling code. The order note shows the number that was used.

**The customer got the SMS in several parts, or it cost more than expected.**
Long messages are split, and one emoji or non-Latin letter halves the length of each part. Check the counter under the message on **SMS Manager → Notifications**. **Pro** reports show the SMS parts billed per gateway.

**I added SMSM_ENCRYPTION_KEY and now the gateway fails.**
Secrets saved with the old key can no longer be read. Enter your gateway credentials again under **SMS Manager → Gateways**.

**The Pro gateways or tabs don't appear.**
Check that the free SMS Manager is version 2.0.0 or later and active, and that your licence is active under **Plugins → SMS Manager Pro → License**.

## Still stuck?

- Free plugin: ask in the [WordPress.org support forum](https://wordpress.org/support/plugin/sms-manager/).
- Pro customers and everything else: [contact us](https://beautifulplugins.com/contact/). Include what the SMS log shows for the message.
