<!--
  SMS Manager — Free landing page
  Page: https://beautifulplugins.com/sms-manager/
  Pro sales page: content/landing-page-pro.md. Docs (free and Pro): content/docs/
  Section order: Hero → Pro Features → Plugin Features → What You Gain →
  Why Choose → How It Works → Pricing → Guarantee → Testimonials → FAQ → Final CTA
  Icon names use the Lucide icon set (swap for Dashicons if the theme uses them).

  SEO Title: SMS Manager — WooCommerce SMS Notifications & OTP Login
  Meta Description: Free WooCommerce SMS notifications for every order status and login by SMS code, through Twilio, Vonage, Plivo or any SMS API, with an SMS log.

  TODO: Once the Pro sales page (https://beautifulplugins.com/plugins/sms-manager-pro/) is live, point the
  plugin's Plugin URI, composer.json and package.json homepage to it, and link only to it from here on.
-->

# Hero

<!-- TODO: Add a rating badge (e.g. "☆ 5/5 average rating") once the plugin has real WordPress.org reviews. -->

## SMS Manager

### Order updates and login codes by SMS, through the provider you already use

SMS Manager sends an SMS to the customer when a WooCommerce order changes status, and to you when a new order comes in. Customers can also log in with a code sent to their phone. Choose Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal or any SMS API, and see every message, and every gateway error, in one SMS log.

[Get SMS Manager Pro](#pricing) · [Read the Docs](https://beautifulplugins.com/docs/sms-manager/)

✔ Free on WordPress.org · ✔ WooCommerce HPOS and block checkout compatible · ✔ Your messages go only to your SMS gateway

---

# PRO FEATURES

**Send to more countries, and never miss an SMS**

The free plugin covers six global gateways and any HTTP SMS API. SMS Manager Pro adds local providers for the regions where global gateways are expensive or unreliable, a backup gateway that takes over when one fails, order verification for cash on delivery, two-factor login, WhatsApp, and reports that show what your SMS cost and where they went.

| Icon | Feature | Description |
|---|---|---|
| `globe` | 20 regional gateways | MessageBird, Sinch, Infobip, BulkSMS, ClickSend, Textmagic, SMS.to, GatewayAPI, SMSAPI, Africa's Talking, Termii, Arkesel, Unifonic, Msegat, Netgsm, Fast2SMS, Exotel, Alpha SMS, SSL Wireless and Semaphore. |
| `life-buoy` | Failover | When your main gateway returns an error, the message goes out right away through up to three backup gateways. |
| `route` | Routing by country | Send numbers that start with a calling code, for example +880 or +91, through a local gateway that is cheaper or more reliable there. |
| `badge-check` | Order verification | Cash on delivery orders wait until the customer confirms them with a code or a link sent by SMS. |
| `message-circle` | WhatsApp | Send your approved templates through the WhatsApp Cloud API, with SMS as the fallback. |
| `key-round` | Two-factor login | Ask for a code from the phone after the password, for the roles you choose. |
| `log-in` | Login popup | Open the SMS login on any page, in your colours, and send each role to its own page. |
| `git-branch` | Template rules | A different message for cash on delivery, local pickup, a product category, a country, a customer's first order or large orders. |
| `bar-chart-3` | SMS reports | Sent, failed, success rate and SMS parts billed, per day, per gateway and per country. |
| `download` | CSV export and longer history | Export the SMS log with your filters, and keep it for up to a year or forever. |

---

# PLUGIN FEATURES

**Complete WooCommerce SMS notifications and phone login — free**

Everything a store needs to keep customers informed by SMS, with no limits on messages, statuses or numbers. You pay only your SMS provider.

- **Six gateways and a custom HTTP gateway**: Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal, or connect any SMS API that takes an HTTPS request.
- **Test mode**: try every message without a gateway account. SMS are written to the log, nothing is sent or charged.
- **A message for every order status**: pending, processing, on hold, completed, cancelled, refunded, failed and custom statuses added by other plugins.
- **Admin SMS**: get a text for new orders, or any status, on one or more numbers.
- **Customer note SMS**: the note you add to an order for the customer also goes out by SMS.
- **Stock alerts**: get a text when a product is low in stock or sold out.
- **New user alerts**: know when someone registers, and send new users a welcome SMS.
- **Contact Form 7 SMS**: per form, text yourself, the visitor or both, with the form's own fields in the message.
- **Delivery reports**: the log shows whether an SMS reached the phone, for all six built-in gateways, and the order gets a note when it did not.
- **Phone login (OTP)**: customers log in, register or reset their password with an SMS code, on the login page, My Account or any page with a block or shortcode.
- **Protection against SMS pumping**: allowed countries and limits per number, per IP address and per hour are on from the start, with optional Cloudflare Turnstile.
- **Consent and phone check at checkout**: ask customers if they want SMS updates, and stop orders with a number that cannot exist.
- **15 merge tags**: order number, total, status, customer name, payment and shipping method, items, order link and more.
- **SMS counter and preview**: see the character count, the number of SMS parts and when a message switches to Unicode, with sample order data.
- **Send SMS from the order screen**: text a customer by hand, from a template or a free message, and see the order's SMS history.
- **SMS log**: every SMS with its status, gateway and the gateway's response. Filter, search, resend or delete.
- **Background sending with retries**: checkout never waits for the gateway, failed SMS are retried up to 3 times, and the same SMS is never sent twice.
- **Phone number formatting**: national numbers are converted to international format with the billing country, and invalid numbers are flagged instead of sent.
- **Setup wizard**: choose a gateway, send a test SMS and pick your statuses in a few minutes.
- **REST API and WP-CLI**: send SMS and read the log from your own tools and scripts.
- **AI-ready**: an AI agent can check your SMS setup, read the log and send a test SMS through the WordPress Abilities API, with an administrator's permissions.
- **Site Health checks**: WordPress tells you when no gateway is set up, SMS are stuck or many of them fail.
- **Privacy tools**: encrypted gateway credentials, and the SMS log in WordPress's personal data export and erase tools.

---

# WHAT YOU GAIN

**Fewer "where is my order?" questions from day one**

| Icon | Benefit |
|---|---|
| `message-square` | Customers know when their order is confirmed, shipped or ready, without checking their email. |
| `bell-ring` | You hear about new orders the moment they come in, even away from your desk. |
| `smartphone` | Customers log in with their phone, without a password to remember. |
| `wallet` | You pay your SMS provider's own rates, with no extra fees per message. |
| `search-check` | When an SMS fails, the log tells you why, in the gateway's own words. |
| `shield-check` | Sending in the background keeps checkout fast, even when the gateway is slow. |
| `languages` | Messages in any language, with an honest count of what each one costs in SMS parts. |

---

# WHY CHOOSE BEAUTIFULPLUGINS

**Built the WordPress way**

| Icon | Reason |
|---|---|
| `lock` | Gateway tokens and passwords are encrypted in the database and never shown again after saving. |
| `server` | Uses WooCommerce's Action Scheduler for sending, so messages survive slow gateways and busy sites. |
| `check-circle` | Compatible with High-Performance Order Storage (HPOS) and the block checkout. |
| `eye-off` | No tracking and no calls home. The only outside requests are to the gateway you choose and, if you turn it on, to Cloudflare Turnstile. |
| `code` | Developer friendly: `smsm_send_sms()` and documented actions and filters. |
| `arrow-up-circle` | Upgrading from 1.x? Your Twilio settings and message move over automatically. |

---

# HOW IT WORKS

1. **Install SMS Manager** from WordPress.org and activate it. The setup wizard opens.
2. **Choose your gateway** and paste the credentials from its console, or start in test mode.
3. **Send yourself a test SMS** to check the connection.
4. **Pick the order statuses** that send an SMS, edit the messages if you like, turn on phone login if you want it, and turn sending on.

---

# PRICING

**Free forever on WordPress.org. Pro when you need more.**

SMS Manager is free with no message limits. SMS Manager Pro adds regional gateways, WhatsApp, order verification, two-factor login, failover, routing, template rules and reports.

Plans (Personal / Professional — Most Popular / Agency), their site limits and yearly ($29 / $59 / $149) and lifetime ($59 / $149 / $299)

Mention the All Access Bundle. SMS Manager Pro will be included in it.

[Download SMS Manager free](https://wordpress.org/plugins/sms-manager/) · [Get SMS Manager Pro](https://beautifulplugins.com/plugins/sms-manager-pro/)

---

# 100% Money-Back Guarantee

We don't expect you'll want one, but if you ask within **14 days** of purchasing SMS Manager Pro we'll give you a **100% refund**.

---

# TESTIMONIALS

**What store owners say about SMS Manager**

<!--
  TODO: Replace with real customer quotes (with permission) or WordPress.org reviews before publishing.
  Do not publish invented testimonials.
-->

---

# FAQ

**Which SMS gateways can I use?**
Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal, plus any provider with an HTTP API through the custom HTTP gateway. SMS Manager Pro adds 20 regional gateways.

**Do I pay per SMS?**
You pay your SMS provider at its own rates. SMS Manager itself is free and adds no fees.

**Can I try it without a gateway account?**
Yes. Test mode writes every SMS to the log instead of sending it, so you can set up your messages first.

**Which number receives the customer SMS?**
The order's billing phone, or the shipping phone when the billing phone is empty. National numbers get the calling code of the billing country.

**Can customers log in with their phone number?**
Yes. They get a code by SMS, or use their phone number with their password. Administrators, shop managers and editors need their password unless you change that.

**Can bots run up my SMS bill through the login form?**
Limits are on from the start: codes go only to the countries you allow, with caps per number, per IP address and per hour for the whole site.

**Why does my message count as two SMS?**
One SMS holds 160 standard characters, or 70 when it contains emoji or non-Latin letters. The counter under each message shows the count before you save.

**Will it slow down checkout?**
No. SMS are sent in the background with Action Scheduler, and failed messages are retried.

**I use version 1.x. Will I lose my settings?**
No. Your Twilio account, your message and the on/off switch move over automatically, and your message becomes the Completed template.

**Does it show if an SMS was delivered?**
Yes, with Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal. The gateway reports back, and the log changes from Sent to Delivered or Failed.

**Does SMS Manager send my data anywhere?**
Only to the SMS gateway you choose, to deliver your messages. If you add Cloudflare Turnstile keys, the login form also uses Cloudflare's bot check.

---

# Keep every customer in the loop

Set up SMS order updates and phone login in a few minutes, with the SMS provider you trust and a log that shows exactly what was sent.

[Download SMS Manager free](https://wordpress.org/plugins/sms-manager/) · [Read the Docs](https://beautifulplugins.com/docs/sms-manager/)

---

# Requirements

- WordPress 6.5 or later
- WooCommerce 8.9 or later, for order SMS
- PHP 7.4 or later
- An account with a supported SMS gateway, or test mode

*SMS Manager is developed by [BeautifulPlugins](https://beautifulplugins.com/) and released under the GPL license.*
