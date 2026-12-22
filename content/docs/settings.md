<!--
Title: Settings
Slug: settings
Permalink: https://beautifulplugins.com/docs/sms-manager/settings/
SEO Title: Settings Reference — SMS Manager for WooCommerce
Meta Description: Every SMS Manager setting with its default: sending, log retention, phone login, checkout consent, data removal, permissions and the Pro tabs.
-->

# Settings

This page lists every setting of SMS Manager with its default. General settings are under **SMS Manager → Settings**. Gateways and messages have their own screens: see [Gateways](https://beautifulplugins.com/docs/sms-manager/gateways/) and [Notifications](https://beautifulplugins.com/docs/sms-manager/notifications/).

## General

| Setting | Default | What it does |
|---|---|---|
| **SMS sending** → **Send automatic SMS** | Off until you finish the setup wizard | The main switch. When it is off, no automatic SMS are sent. Test SMS and SMS sent by hand from an order still work. |
| **Background sending** → **Send automatic SMS in the background** | On | Order SMS are queued and sent a moment later, so checkout and order updates never wait for the gateway, and failed SMS are retried up to 3 times. Uses Action Scheduler when WooCommerce is active, otherwise WP-Cron. |
| **Keep the SMS log for** | 30 days | Older log entries are deleted once a day. Choose 7, 14 or 30 days. **Pro:** 60, 90, 180 or 365 days, or Forever. |
| **Remove data on uninstall** | Off | When on, deleting the plugin also deletes its settings and the SMS log. |

> **Tip:** Turn background sending off only if your site's scheduled tasks don't run, for example on a site with WP-Cron disabled and no server cron. SMS are then sent during the order update.

## Gateways screen

| Setting | Default | What it does |
|---|---|---|
| **Test mode** | Off (on if you chose it in the setup wizard) | Writes every SMS to the log instead of sending it. |
| Active gateway | None | The selected gateway sends every SMS. |
| Gateway credentials | Empty | Secrets are stored encrypted. Leave a saved secret blank to keep it. |

## Notifications screen

| Setting | Default | What it does |
|---|---|---|
| Customer SMS per status | Processing and Completed on (new installs) | See [Customer SMS](https://beautifulplugins.com/docs/sms-manager/notifications/#customer-sms). |
| **Admin phone numbers** | Empty | One number per line. Each gets every admin SMS that is on. |
| Admin SMS per status | Off | See [Admin SMS](https://beautifulplugins.com/docs/sms-manager/notifications/#admin-sms). |
| Customer note SMS | Off | See [Order notes](https://beautifulplugins.com/docs/sms-manager/notifications/#order-notes). |

## Login & OTP

Under **SMS Manager → Settings → Login & OTP**. Off by default. Every setting and its default is on the [Phone Login & OTP](https://beautifulplugins.com/docs/sms-manager/login-otp/) page.

## Checkout

Under **SMS Manager → Settings → Checkout**.

| Setting | Default | What it does |
|---|---|---|
| **SMS consent** → **Ask customers at checkout if they want SMS updates** | Off | See [Asking for consent at checkout](https://beautifulplugins.com/docs/sms-manager/notifications/#asking-for-consent-at-checkout). |
| **Checkbox text** | Text me updates about this order | The text next to the checkbox. |
| **Phone check** → **Stop orders with a phone number that does not exist in the billing country** | Off | The customer has to correct the number before placing the order. |

## Failover & routing

**Pro.** Under **SMS Manager → Settings → Failover & routing**.

| Setting | Default | What it does |
|---|---|---|
| **Backup 1**, **Backup 2**, **Backup 3** | None | Gateways tried in order when the one before fails. See [Failover](https://beautifulplugins.com/docs/sms-manager/gateways/#failover). |
| **More custom HTTP gateways** | None | See [More custom gateways](https://beautifulplugins.com/docs/sms-manager/gateways/#more-custom-gateways). |
| **Routing by country** | No routes | Calling code → gateway. See [Routing by country](https://beautifulplugins.com/docs/sms-manager/gateways/#routing-by-country). |

## Template rules

**Pro.** Under **SMS Manager → Settings → Template rules**. No rules by default. See [Template rules](https://beautifulplugins.com/docs/sms-manager/notifications/#template-rules).

## Order verification

**Pro.** Under **SMS Manager → Settings → Order verification**. Off by default. See [Order verification](https://beautifulplugins.com/docs/sms-manager/notifications/#order-verification).

## 2FA & login popup

**Pro.** Under **SMS Manager → Settings → 2FA & login popup**. Both are off by default. See [Two-factor login](https://beautifulplugins.com/docs/sms-manager/login-otp/#two-factor-login) and [Login popup](https://beautifulplugins.com/docs/sms-manager/login-otp/#login-popup).

## WhatsApp

**Pro.** Under **SMS Manager → Settings → WhatsApp**. Off by default. See [WhatsApp](https://beautifulplugins.com/docs/sms-manager/gateways/#whatsapp).

## Who can manage SMS Manager

Administrators (the `manage_options` capability) can use every SMS Manager screen. The **Send SMS** box on orders is available to anyone who can edit orders (`edit_shop_orders`), such as shop managers. Developers can change the capability with the [`smsm_capability` filter](https://beautifulplugins.com/docs/sms-manager/developers/#filters).

## Encryption key

Gateway secrets are encrypted with a key derived from your site's WordPress authentication salt. For extra protection, define your own key in `wp-config.php`:

```php
define( 'SMSM_ENCRYPTION_KEY', 'a-long-random-string' );
```

> **Important:** After adding or changing the key, enter your gateway secrets again under **SMS Manager → Gateways**, because secrets saved with the old key can no longer be read.

## What is removed on uninstall

When **Remove data on uninstall** is on and you delete SMS Manager from **Plugins**, it removes its settings, gateway credentials, the SMS log and login code tables, its scheduled tasks and what it stores per user (login number, test phone number, dismissed notices). When it is off, everything is kept for a reinstall.

**Pro.** Deleting SMS Manager Pro with the same option on also removes the Pro settings, the licence data, and the backup codes and trusted devices of your users. The SMS log belongs to the free plugin.

## Related

- [Gateways](https://beautifulplugins.com/docs/sms-manager/gateways/)
- [Notifications](https://beautifulplugins.com/docs/sms-manager/notifications/)
- [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/)
