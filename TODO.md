# SMS Manager — Flagship Product Plan (v2.0 → v3.0)

> **Goal:** turn SMS Manager from a single-gateway "SMS on order completed" utility into the
> flagship SMS platform for WordPress: **OTP / mobile-number login, WordPress notifications,
> WooCommerce notifications, campaigns and analytics**. It ships as a genuinely useful **Free**
> plugin on WordPress.org and a **Pro** add-on.
>
> 📊 **Visual roadmap & Free vs Pro matrix (artifact):** https://claude.ai/artifact/5ppPrA1kGzVstdDFop7apq
> (private by default; share it from the page's Share menu)

---

## 0. Table of contents

1. [Current state audit](#1-current-state-audit-v132)
2. [Product vision & positioning](#2-product-vision--positioning)
3. [Free vs Pro strategy](#3-free-vs-pro-strategy)
4. [Architecture](#4-architecture)
5. [Module plans (detailed TODOs)](#5-module-plans)
6. [Data model](#6-data-model)
7. [Security & compliance](#7-security--compliance)
8. [Developer platform](#8-developer-platform)
9. [Admin UX](#9-admin-ux)
10. [Release roadmap](#10-release-roadmap)
11. [QA, CI & tooling](#11-qa-ci--tooling)
12. [Go-to-market](#12-go-to-market)
13. [Open decisions](#13-open-decisions)

---

## 1. Current state audit (v1.3.2)

### 1.1 What exists today
| Area | Status |
|---|---|
| Gateway | Twilio only, hard-coded inside `Handlers\Notifications::send_sms()` |
| Trigger | `woocommerce_order_status_completed` only + manual order action "Send order SMS to customer" |
| Template | One global template, 4 merge tags (`{order_number}`, `{order_status}`, `{total_amount}`, `{order_date}`) |
| Settings | Single option `smsm_sms_manager` on Settings → SMS Manager (Settings API) |
| Logging | Order notes only |
| Build | Composer PSR-4 autoload, `@wordpress/scripts`, SCSS placeholder (empty), release + weekly bump workflows |
| HPOS / Blocks | Compatibility declared |

### 1.2 Bugs & tech debt (fixed in v1.4.0 unless noted)
- [x] **Data loss:** `Plugin::activate()` wiped saved settings on every activation. Fixed: the new `Installer::install()` merges the defaults into the existing settings.
- [x] **Fatal risk:** a null `get_date_created()` caused a fatal error. Guarded, and the date now uses `wc_format_datetime()` with the site date and time format.
- [x] **Phone formatting:** strips spaces, dashes, brackets and dots, converts a leading `00` to `+`, and drops the trunk `0` (keeps it for IT/SM/VA). New filter `smsm_formatted_phone_number`. *Still to do in v2.1:* libphonenumber (§5.2) to handle numbers saved with a country code but no `+`.
- [x] **Secrets:** password field (never printed back), blank keeps the saved token, encrypted at rest with sodium (`smsm_encrypt()` / `smsm_decrypt()`, optional `SMSM_ENCRYPTION_KEY`). The 1.4.0 upgrade routine encrypts existing tokens.
- [x] `{order_status}` now uses `wc_get_order_status_name()`.
- [x] New `{order_total}` (with currency), `{billing_first_name}`, `{billing_last_name}`, `{site_name}`. New filters `smsm_order_sms_replacements` and `smsm_order_sms_message`.
- [x] Message converted to plain text (`wp_strip_all_tags` + `html_entity_decode`). Non-breaking spaces become normal spaces so the SMS stays in GSM-7 encoding.
- [x] Fixed the wrong `delete_option()` argument. Flash notices are still stored in a global option to match the Bidra pattern; per-user notices are planned for v2.0.
- [x] Notifications load only when WooCommerce is active, and the settings page shows a notice when it isn't.
- [ ] Sending is synchronous inside the status-change request. **Moved to v2.0** (Action Scheduler queue).
- [x] Twilio JSON `message`/`code` now appear in the order note. The manual order action shows a success or error notice.
- [x] `uninstall.php` with an opt-in `smsm_delete_data_on_uninstall` option (Bidra pattern).
- [x] Field IDs no longer contain brackets (`label_for` used). Added a Settings link on the plugins screen.
- [x] Fixed the checkbox sanitize so it no longer turns `no` into `yes` when the value is sanitized twice.
- [x] readme.txt rewritten to describe the current features only. Added the 1.4.0 changelog and upgrade notice.
- [ ] `weekly-release.yml` bumps versions with no code changes. **Needs a decision** (§13).
- [x] Added `WC requires at least: 6.0` / `WC tested up to: 11.0` headers. No `Requires Plugins: woocommerce`, because WooCommerce becomes optional in v2.
- [x] ~~`SMSM_ASSETS_URL` mismatch~~: no problem, since webpack already writes to `assets/`.

---

## 2. Product vision & positioning

**Tagline:** *"The all-in-one SMS & OTP toolkit for WordPress and WooCommerce."*

**Pillars**
1. **Identity:** login, register and recover accounts with a mobile number and OTP. Passwordless, 2FA.
2. **Notifications:** every meaningful WordPress and WooCommerce event can send an SMS to customers, admins, vendors or authors.
3. **Engagement (Pro):** campaigns, abandoned cart, back-in-stock, reminders, two-way SMS.
4. **Reliability:** many gateways, failover, queueing, delivery reports, logs.
5. **Global first:** international numbers, regional gateways (South Asia, MENA, Africa, LATAM), Unicode and RTL, sender-ID rules.

**Target users:** WooCommerce store owners (especially COD-heavy markets), membership/LMS sites, agencies, local service businesses.

**Differentiation vs typical competitors** (WP SMS-style notification plugins, Digits-style OTP login plugins, miniOrange-style auth suites):
- One plugin covers **both** OTP login and notifications. Competitors usually split these.
- A truly useful free tier (OTP login + Woo notifications + several gateways) to drive installs.
- Native WooCommerce Blocks checkout support and HPOS from day one.
- Regional gateway breadth plus failover routing by country.
- Clean developer API (gateway interface, REST, WP-CLI, hooks).

---

## 3. Free vs Pro strategy

### 3.1 Principles
- **Free must stand alone.** It must be useful on its own and comply with WP.org guidelines: no locked or trialware code in the free plugin, no nag spam.
- **Pro is a separate plugin** (`sms-manager-pro`) that requires Free and extends it through hooks and module registration. Free contains **zero** license checks.
- Upsells: a "Pro" badge in the module list, one dismissible notice, and an "Upgrade" submenu. Nothing intrusive.
- Pro adds **breadth** (more gateways, channels, integrations), **automation** (campaigns, cart recovery) and **scale** (analytics, failover, multi-site).

### 3.2 Feature matrix
| Capability | Free | Pro |
|---|:-:|:-:|
| **Gateways** | | |
| Twilio, Vonage (Nexmo), Plivo, Clickatell, Textlocal, MessageBird/Bird, Telnyx | ✅ | ✅ |
| Custom HTTP gateway (GET/POST builder) | ✅ (1) | ✅ (unlimited) |
| 40+ additional gateways (AWS SNS, Sinch, Infobip, Africa's Talking, MSG91, Fast2SMS, Termii, BulkSMS BD, SSL Wireless, Alpha SMS, Greenweb, Unifonic, Zenvia, etc.) | — | ✅ |
| Gateway failover & per-country routing | — | ✅ |
| WhatsApp (Meta Cloud API / Twilio WhatsApp), Voice OTP | — | ✅ |
| **Phone & identity** | | |
| Phone field on WP registration / profile / Woo account, international input with flags | ✅ | ✅ |
| Unique phone per user, phone verification status | ✅ | ✅ |
| **Authentication** | | |
| Login with phone + password | ✅ | ✅ |
| Passwordless OTP login (wp-login.php, Woo My Account) | ✅ | ✅ |
| OTP on registration | ✅ | ✅ |
| Reset password via SMS OTP | ✅ | ✅ |
| Shortcode + Gutenberg block login/register form | ✅ | ✅ |
| Login/register popup modal, custom form designer | — | ✅ |
| Two-factor authentication (SMS/WhatsApp), per-role enforcement, trusted devices | — | ✅ |
| Checkout phone verification, COD order verification via OTP | Checkout verify ✅ | COD verify ✅ |
| Integrations: Elementor widget, Ultimate Member, BuddyPress/BuddyBoss, MemberPress, LearnDash, Tutor LMS | — | ✅ |
| **WordPress notifications** | | |
| New user (to user/admin), password changed, new comment, post published, core/plugin update available | ✅ | ✅ |
| Login alert, failed-login alert, role change, custom post types, scheduled post published | — | ✅ |
| Form plugins: Contact Form 7 | ✅ | ✅ |
| WPForms, Gravity Forms, Fluent Forms, Ninja Forms, Formidable, Elementor Forms | — | ✅ |
| **WooCommerce notifications** | | |
| Customer SMS per order status (all core + custom statuses), separate templates | ✅ | ✅ |
| Admin SMS on new order (multiple numbers) | ✅ | ✅ |
| Customer note → SMS, manual "send SMS" from order screen | ✅ | ✅ |
| Low stock / out of stock admin alerts | ✅ | ✅ |
| Per-product / per-category / per-payment-method / per-shipping-method rules | — | ✅ |
| Shipment tracking SMS (AST, WooCommerce Shipment Tracking) | — | ✅ |
| Abandoned cart recovery SMS sequences + coupon | — | ✅ |
| Back-in-stock subscription SMS | — | ✅ |
| WooCommerce Subscriptions (renewal reminders, failed payment), Bookings, Appointments | — | ✅ |
| Multivendor: Dokan, WCFM, WC Vendors (vendor & customer SMS) | — | ✅ |
| **Messaging & engagement** | | |
| Send single SMS from admin | ✅ | ✅ |
| Bulk SMS / campaigns, contact groups, CSV import, scheduling | — | ✅ |
| Opt-in checkbox at checkout/registration, STOP keyword opt-out | Opt-in ✅ | Two-way STOP ✅ |
| Two-way SMS inbox (inbound webhooks) | — | ✅ |
| Quiet hours / timezone-aware sending | — | ✅ |
| **Logs & analytics** | | |
| SMS log (30-day retention, filter, resend) | ✅ | ✅ (custom retention) |
| Delivery reports (DLR webhooks), cost tracking, charts, CSV export | — | ✅ |
| **Templates** | | |
| Merge tags, segment/Unicode counter, test SMS | ✅ | ✅ |
| Multilingual templates (WPML / Polylang / TranslatePress) | — | ✅ |
| Shortened tracked links (built-in or Bitly) | — | ✅ |
| **Platform** | | |
| Action Scheduler queue, rate limiting | ✅ | ✅ |
| REST API, WP-CLI, hooks | ✅ | ✅ |
| Multisite network settings | — | ✅ |
| Priority support | — | ✅ |

### 3.3 Pricing (proposal)
| Plan | Sites | Price / yr | Notes |
|---|---|---|---|
| Starter | 1 | $49 | All Pro features |
| Business | 5 | $99 | |
| Agency | 50 | $199 | White-label admin labels |
| Lifetime | 1 / 5 / 50 | 3× annual | Limited launch offer |

- [x] Licensing and updates: **EDD Software Licensing on beautifulplugins.com**, using the same client as Bidra Auctions Pro (§4.1.1). Create the EDD download and put its ID in the `Item ID` header.
- [ ] 14-day refund policy. Launch discount for existing free users.

---

## 4. Architecture

### 4.1 Plugins
```
sms-manager/            (Free, WP.org)  — core engine + free modules
sms-manager-pro/        (Pro, private)  — registers extra gateways/modules via hooks
```

### 4.1.1 Pro add-on blueprint (follows `bidra-auctions-pro`)
The Pro plugin copies the structure, EDD licensing and code style of `../bidra-auctions-pro` exactly. Like Bidra, the roadmap for both plans lives in **this** file. The Pro repo has no TODO and gets its own `CLAUDE.md`.

**Main file `sms-manager-pro.php`**
```php
/**
 * Plugin Name:       SMS Manager Pro
 * Plugin URI:        https://beautifulplugins.com/plugins/sms-manager-pro/
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            BeautifulPlugins
 * License:           GPLv3 or later
 * Text Domain:       sms-manager-pro
 * Item ID:           <EDD download ID on beautifulplugins.com>
 * Option Prefix:     smsmp
 * Requires Plugins:  sms-manager
 * WC requires at least: 7.0
 * @package SMSManagerPro
 */
use SMSManagerPro\PremiumPlugin;
require_once __DIR__ . '/vendor/autoload.php';
function sms_manager_pro() { return PremiumPlugin::create( __FILE__, '1.0.0' ); }
sms_manager_pro();
```

**Classes (`includes/`, namespace `SMSManagerPro`, PSR-4 via Composer)**
- [ ] `Plugin`: base class (copy of Bidra's). Defines constants `SMSM_PRO_VERSION`, `SMSM_PRO_FILE`, `SMSM_PRO_PATH`, `SMSM_PRO_URL`, `SMSM_PRO_ASSETS_URL`, `SMSM_PRO_MIN_FREE_VERSION`. Handles activation/deactivation, Settings action link, HPOS/Blocks compatibility, flash notices, and a `dependency_notice()` for a missing or outdated free plugin. It boots features on the free plugin's **`smsm_loaded`** action only when `item_id` is set, `is_valid()` is true and `is_free_version_supported()` passes. At the end it fires `smsmp_loaded`.
- [ ] `PremiumPlugin extends Plugin`: the EDD Software Licensing client copied from Bidra (`api_url` = `https://beautifulplugins.com/`). Reads `Item ID` / `Option Prefix` with `get_file_data()` (cached in the `smsmp_plugin_headers` transient). Includes the license row under the plugin on the Plugins screen (activate / deactivate / check through `wp_ajax_{basename}_license_action`), `plugins_api` info, `pre_set_site_transient_update_plugins` update checks (`get_version`, empty package when the license is invalid), a status refresh on `wp_version_check`, and the "please activate" admin notice. License options: `smsmp_license_key`, `smsmp_license_status`, cache `smsmp_license_cache`.
- [ ] `Installer`: Pro tables (`smsmp_contacts`, `smsmp_groups`, `smsmp_campaigns`, `smsmp_carts`). `Installer::get_default_options()` is the single list of Pro options.
- [ ] `Scheduler`: Action Scheduler group `sms-manager-pro`, recurring hook `smsmp_run_tasks`. Unscheduled on deactivation.
- [ ] Feature classes, one per file at the top level like Bidra: `Gateways\*` (extra gateways registered via `smsm_register_gateways`), `Failover`, `TwoFactor`, `PopupLogin`, `CodVerification`, `ConditionalRules`, `AbandonedCart`, `BackInStock`, `ReviewRequests`, `Campaigns`, `Contacts`, `Inbox`, `WhatsApp`, `VoiceOtp`, `Multilingual`, `LinkTracking`, `Analytics`, `RestApi`, `Privacy`, `Frontend`.
- [ ] `compat/{plugin}/` for third-party integrations (Bidra pattern `compat/dokan/…`): `compat/dokan`, `compat/wcfm-marketplace`, `compat/wpforms`, `compat/gravityforms`, `compat/fluentform`, `compat/elementor`, `compat/ultimate-member`, `compat/buddypress`, `compat/woocommerce-subscriptions`, etc.
- [ ] `Admin\Admin` (Pro settings tabs added to the free admin), `Admin\Reports`, `Admin\CampaignsPage`, `Admin\ContactsPage`, with views in `Admin/views/*.php`.
- [ ] `templates/` for overridable frontend templates (popup login, back-in-stock form).
- [ ] `uninstall.php`: Bidra pattern. Runs only if the free plugin's `smsm_delete_data_on_uninstall` is `yes`. Drops the `smsmp_*` tables, deletes `smsmp\_%` options, `_smsmp_%` meta, transients (`smsmp_plugin_headers`, `smsmp_license_cache`) and scheduled actions.

**Repo files (same as Bidra Pro):** `.distignore`, `.editorconfig`, `.gitignore`, `CLAUDE.md`, `changelog.txt`, `composer.json` (`beautifulplugins/sms-manager-pro`, PSR-4 `SMSManagerPro\\` → `includes/`, `makepot` script), `package.json` + `webpack.config.js` (`@wordpress/scripts`, `src/css|js` → `assets/`), `bin/build-zip.sh`, `.github/workflows/ci.yml` and `build-on-release.yml` (attaches `sms-manager-pro-<tag>.zip` to the GitHub release).

**Naming:** options, meta, hooks and transients use `smsmp_` / `_smsmp_`. Constants use `SMSM_PRO_`. Text domain `sms-manager-pro`. Licence GPLv3.

**Code style (same as Bidra):** WordPress Coding Standards (PHPCS `WpFresher-Default`). Escape all output, sanitize all input, prepare all SQL (`%i` for identifiers). DocBlocks with `@since` on every method. Tabs, LF line endings, UTF-8. JS/CSS through `@wordpress/prettier-config`.

**What the free plugin must provide for Pro (v2.0):**
- [ ] Fire `do_action( 'smsm_loaded', $plugin )` once all core classes are ready. Keep `sms_manager_init` for backward compatibility.
- [ ] Extension hooks: `smsm_register_gateways`, `smsm_register_events`, `smsm_register_merge_tags`, `smsm_settings_tabs`, `smsm_before_send`, `smsm_message_sent`.
- [ ] The free plugin contains **no** license code. It only shows "Pro" badges and an Upgrade link.

### 4.2 Directory structure (Free)
```
sms-manager.php
uninstall.php
includes/
  Plugin.php                     # bootstrap, container, module loader
  Container.php                  # tiny service container
  Install/Installer.php          # dbDelta tables, version migrations
  Install/Migrations/            # Migration_2_0_0.php (1.x settings → v2)
  Settings/Settings.php          # typed settings repository (options + encryption)
  Settings/Encryption.php
  Phone/PhoneNumber.php          # libphonenumber wrapper (E.164, validation, country)
  Phone/UserPhone.php            # user meta, uniqueness, verification flag
  Gateways/GatewayInterface.php
  Gateways/AbstractGateway.php
  Gateways/Registry.php
  Gateways/Twilio.php | Vonage.php | Plivo.php | Clickatell.php | Textlocal.php | Bird.php | Telnyx.php | CustomHttp.php
  Messaging/Message.php          # value object (to, body, channel, context, meta)
  Messaging/Dispatcher.php       # queue → gateway → log
  Messaging/Queue.php            # Action Scheduler adapter
  Messaging/Segments.php         # GSM-7 / UCS-2 segment counter
  Templates/TemplateEngine.php   # merge tags, conditionals
  Templates/MergeTags/*.php      # Site, User, Order, Product, OTP tags
  OTP/OtpService.php             # generate/hash/verify/expire
  OTP/RateLimiter.php
  Auth/PhoneLogin.php            # phone+password authenticate filter
  Auth/OtpLogin.php              # passwordless flow
  Auth/Registration.php
  Auth/PasswordReset.php
  Auth/Forms/                    # wp-login, Woo my-account, shortcode, block
  Notifications/Event.php        # event definition (id, label, recipients, tags, defaults)
  Notifications/EventRegistry.php
  Notifications/WordPress/*.php  # NewUser, Comment, PostPublished, Updates...
  Notifications/WooCommerce/*.php# OrderStatus, NewOrderAdmin, CustomerNote, LowStock...
  Integrations/ContactForm7.php
  Logs/LogRepository.php
  Logs/LogsTable.php (or REST for React)
  Rest/                          # /sms-manager/v1/*
  Cli/                           # wp sms send|test|logs|otp
  Admin/                         # menu, React app mount, notices, setup wizard
  Privacy/Exporter.php | Eraser.php
src/
  admin/                         # React (wp-scripts) admin app
  frontend/                      # intl-tel-input + OTP form JS (vanilla, small)
  blocks/login-form/             # Gutenberg block
templates/                       # overridable frontend templates (theme/sms-manager/…)
```

### 4.3 Core abstractions
- [ ] `GatewayInterface`: `id()`, `label()`, `fields()` (settings schema), `send( Message ): Result`, `supports(): array` (unicode, dlr, sender_id, whatsapp, voice, inbound), `parse_dlr( WP_REST_Request )`, `balance()` (optional), `test_connection()`.
- [ ] `Result`: success, provider message ID, segments, cost, raw response, error code.
- [ ] `Event`: id, group (WordPress/WooCommerce/Forms/Auth), hook(s), recipients (customer/admin/vendor/author/custom), available merge tags, default template, conditions.
- [ ] `Dispatcher` flow: Event fires → build `Message`(s) → apply opt-out, quiet hours and dedupe → enqueue (Action Scheduler group `sms-manager`) → worker sends via the primary gateway → failover (Pro) → log → `do_action( 'smsm_message_sent', … )`.
- [ ] OTP and test messages bypass the queue and send synchronously (latency matters), with a timeout and a fallback message.
- [ ] Module system: `ModuleInterface` (`id`, `is_pro`, `boot()`), with modules enabled/disabled in Settings → Modules.
- [ ] Bump the minimum PHP to 7.4 (keep) → plan 8.1 for v3. Keep WP 6.4+ for v2 (Blocks, Interactivity API optional).
- [ ] Prefix everything with `smsm_` / `SMSManager\`. Bundle third-party libraries (libphonenumber) with a scoped namespace (php-scoper or Strauss) to avoid conflicts.

---

## 5. Module plans

### 5.1 Gateways
- [ ] Extract Twilio into `Gateways\Twilio` (keep backward-compat settings migration).
- [ ] Free gateways: Twilio, Vonage, Plivo, Clickatell, Textlocal, Bird (MessageBird), Telnyx, Custom HTTP.
- [ ] Settings UI auto-rendered from `fields()` schema, with a "Test connection" button and a "Send test SMS" button.
- [ ] Sender ID support (alphanumeric / numeric / short code / Messaging Service SID).
- [ ] Unicode handling and segment estimation before send.
- [ ] Delivery report webhook endpoint `/wp-json/sms-manager/v1/dlr/{gateway}` with signature verification (e.g. Twilio `X-Twilio-Signature`).
- [ ] **Pro:** 40+ gateways in priority order. Start with high-demand regions: South Asia (BulkSMS BD, SSL Wireless, Alpha SMS, Greenweb, MSG91, Fast2SMS, 2Factor), MENA (Unifonic, Msegat), Africa (Termii, Africa's Talking, Hubtel), global (AWS SNS, Sinch, Infobip, Vonage Verify, Twilio Verify).
- [ ] **Pro:** failover chain, per-country routing rules, gateway balance widget, cost per segment table.
- [ ] **Pro:** WhatsApp channel (Meta Cloud API templates, Twilio WhatsApp), Voice OTP (Twilio/Vonage TTS).

### 5.2 Phone number core
- [ ] Bundle `giggsey/libphonenumber-for-php-lite` (scoped) for parsing, validation and E.164 normalization.
- [ ] Frontend: `intl-tel-input` (MIT) with country auto-detect (store base country / geolocation), allowed and preferred country lists.
- [ ] Canonical user meta: `smsm_phone` (E.164), `smsm_phone_country`, `smsm_phone_verified` (timestamp). Sync with `billing_phone` both ways (configurable).
- [ ] Enforce unique phone per user (lookup index via a dedicated meta key plus a check on save).
- [ ] Profile screens: phone field on WP profile, Woo My Account → Account details, and admin user edit. Changing the number requires OTP re-verification.
- [ ] Admin Users list column "Phone" with a verified badge, searchable.
- [ ] Migration: normalize existing `billing_phone` values into `smsm_phone` in a background batch job.

### 5.3 OTP engine
- [ ] Code: 4–8 digits (configurable), generated with `random_int`, **stored hashed** (`wp_hash_password` or HMAC-SHA256 with a site key) in the `smsm_otp` table.
- [ ] Expiry (default 5 min), max attempts (default 5), resend cooldown (default 60 s, escalating), daily cap per phone/IP.
- [ ] Rate limiter keyed by phone + IP + action, with lockout and an admin-visible blocklist.
- [ ] Bot protection: honeypot (free), optional reCAPTCHA v3 / hCaptcha / Cloudflare Turnstile (free: Turnstile, Pro: all).
- [ ] Contexts: `login`, `register`, `reset`, `verify_phone`, `checkout`, `cod`, `2fa`. Each has its own template.
- [ ] Web OTP API support (`@domain #code` SMS format) for autofill on Android/Chrome. Use `autocomplete="one-time-code"`.
- [ ] Geo restrictions: allow or deny countries (prevents SMS pumping / toll fraud). Make this a **default-on safety feature**.
- [ ] SMS-pumping protection: anomaly detection (bursts to premium prefixes), global hourly cap, alert the admin by email.
- [ ] **Pro:** WhatsApp OTP, voice-call OTP fallback, magic link via SMS.

### 5.4 Authentication (WordPress mobile number login)
- [ ] **Phone + password login:** `authenticate` filter that resolves a phone number to a user. Works on wp-login.php, Woo My Account and REST/XML-RPC (configurable).
- [ ] **Passwordless OTP login:** two-step form (phone → code). Creates the session with `wp_set_auth_cookie`. Remember me. Redirect rules per role.
- [ ] **Registration with phone:** required or optional, OTP-verify before account creation, auto-generate username, optional email.
- [ ] **Password reset via SMS** as an alternative to email.
- [ ] Login methods setting: email/username + password | phone + password | phone + OTP | any combination; default tab.
- [ ] Forms delivered via: wp-login.php injection, Woo My Account login/register templates, `[smsm_login]` `[smsm_register]` `[smsm_otp_login]` shortcodes, and a Gutenberg block "SMS Login / Register" (block.json, server-rendered, Interactivity API).
- [ ] Theme-overridable templates (`yourtheme/sms-manager/…`).
- [ ] Accessibility (WCAG 2.2 AA): labels, error announcements via `aria-live`, focus management.
- [ ] **Pro:** popup modal (trigger by link/class/menu item), form style designer, social-style "Continue with phone" button.
- [ ] **Pro 2FA:** SMS/WhatsApp second factor after password, enforce per role, trusted devices (30 days), backup codes. Compatibility checks with the Two Factor plugin.
- [ ] **Pro integrations:** Elementor widget, Ultimate Member, BuddyPress/BuddyBoss, MemberPress, Paid Memberships Pro, LearnDash, Tutor LMS, Restrict Content Pro.

### 5.5 WordPress notifications
Free events:
- [ ] New user registered → user (welcome) and admin.
- [ ] Password changed / reset → user.
- [ ] New comment awaiting moderation → admin/author. Comment reply → commenter (if phone known).
- [ ] Post published → author (useful for multi-author sites).
- [ ] WordPress core / plugin / theme updates available → admin (daily digest).
- [ ] Contact Form 7 submission → admin and/or submitter (phone field mapping).

Pro events:
- [ ] Successful login / failed login threshold alerts, new admin user created, role changed.
- [ ] Custom post types and scheduled post published, post status transitions.
- [ ] Form integrations: WPForms, Gravity Forms, Fluent Forms, Ninja Forms, Formidable, Elementor Forms, Forminator.
- [ ] Site health critical issues, uptime-style "site back" pings (Pro, optional).

Each event: enable toggle, recipients, template, and conditions (Pro: conditional logic builder).

### 5.6 WooCommerce notifications
Free:
- [ ] Customer SMS **per order status** (pending, processing, on-hold, completed, cancelled, refunded, failed, plus any custom status registered via `wc_get_order_statuses()`). A separate template per status.
- [ ] Admin SMS on new order (multiple numbers, per-status selection).
- [ ] Customer note added → SMS.
- [ ] Manual "Send SMS" metabox on the order edit screen (HPOS-compatible), with free text or a template picker.
- [ ] Low stock / out of stock / backorder → admin.
- [ ] Checkout: international phone field (Classic + **Blocks checkout** via the Additional Checkout Fields API), optional OTP verification before placing the order.
- [ ] SMS opt-in checkbox at checkout (stored on the order and the user).
- [ ] Order merge tags: `{order_number}` `{order_status}` `{order_total}` `{order_date}` `{order_items}` `{billing_first_name}` `{billing_last_name}` `{shipping_method}` `{payment_method}` `{order_url}` `{site_name}` `{store_phone}`, etc.
- [ ] Order notes record every SMS (sent/failed + log link).

Pro:
- [ ] Conditional rules: product, category, payment method (e.g. COD only), shipping method/zone, order total, customer role, first order.
- [ ] **COD verification:** OTP or reply-to-confirm before processing COD orders. Auto-cancel unverified orders after X hours.
- [ ] Shipment tracking SMS (Advanced Shipment Tracking, WooCommerce Shipment Tracking, custom meta).
- [ ] Abandoned cart recovery: capture the phone at checkout, 1–3 step sequences, dynamic coupon, recovered-revenue reporting.
- [ ] Back-in-stock: "Notify me by SMS" on product pages.
- [ ] Review request SMS X days after completion.
- [ ] WooCommerce Subscriptions (renewal upcoming, payment failed, expired), Bookings/Appointments reminders.
- [ ] Multivendor (Dokan, WCFM, WC Vendors, MultiVendorX): vendor new-order SMS, vendor phone OTP login.
- [ ] Delivery/driver plugins (e.g. local delivery apps): out-for-delivery SMS.

### 5.7 Templates & merge tags
- [ ] Template engine: `{tag}` replacement, default values `{billing_first_name|Customer}`, simple conditionals (Pro).
- [ ] Merge tag registry with an inserter UI (click to insert) and a live preview using a sample order/user.
- [ ] Character / segment counter (GSM-7 vs UCS-2) and estimated cost.
- [ ] Per-language templates (Pro: WPML/Polylang/TranslatePress; Free: strings via `wpml-config.xml` at minimum).
- [ ] Link shortener: built-in redirect `/s/{code}` with click tracking (Pro), or Bitly.

### 5.8 Messaging & campaigns (Pro, plus a basic free composer)
- [ ] Free: "Send SMS" page to a single number or user.
- [ ] Pro: contacts (synced from users/customers plus imported), groups/segments (role, purchase history, country, opt-in), CSV import/export.
- [ ] Pro: campaign builder: audience → message → schedule → send throttled via the queue, with a progress bar.
- [ ] Pro: two-way inbox: inbound webhook, conversation view, auto-replies, STOP/START/HELP keywords.
- [ ] Opt-out list respected globally (free stores opt-outs; Pro handles inbound keywords).

### 5.9 Logs & analytics
- [ ] Free: `smsm_logs` table with a list view (filter by status, event, gateway, date, phone), message details, resend, 30-day auto-purge (cron).
- [ ] Pro: dashboard with sent/delivered/failed charts, cost by gateway/country, OTP conversion rate, recovered cart revenue, CSV export, configurable retention.
- [ ] Mask OTP codes in logs (never store plain codes).

### 5.10 Queue & performance
- [ ] Use Action Scheduler (bundled with WooCommerce; ship our own copy via Composer when WooCommerce is absent).
- [ ] Throttle per gateway (messages/second setting). Retry with exponential backoff (3 tries).
- [ ] Dedupe key to avoid double sends on repeated status transitions.
- [ ] Load frontend assets only where forms render. Admin React bundle only on plugin screens.

---

## 6. Data model

| Table | Columns (key) | Purpose |
|---|---|---|
| `{prefix}smsm_logs` | id, created_at, phone (E.164), channel, gateway, event, object_type, object_id, user_id, body, segments, status (queued/sent/delivered/failed/undelivered), provider_id, error, cost, meta (JSON) | Message log |
| `{prefix}smsm_otp` | id, phone, context, code_hash, attempts, expires_at, ip, user_agent_hash, created_at | Short-lived OTP rows (purged hourly) |
| `{prefix}smsm_optouts` | phone, source, created_at | Global opt-out list |
| `{prefix}smsm_contacts` *(Pro)* | id, phone, name, email, user_id, country, opt_in, tags, created_at | Campaign audience |
| `{prefix}smsm_groups` / `smsm_group_contact` *(Pro)* | — | Segmentation |
| `{prefix}smsm_campaigns` *(Pro)* | id, name, body, audience (JSON), scheduled_at, status, stats (JSON) | Campaigns |
| `{prefix}smsm_carts` *(Pro)* | id, session_key, phone, user_id, cart (JSON), total, status, recovered_order_id | Abandoned carts |

Options:
- `smsm_settings` (general), `smsm_gateways` (encrypted credentials per gateway), `smsm_events` (per-event config), `smsm_db_version`.
- [ ] Migration `2.0.0`: map `smsm_sms_manager` → `smsm_gateways['twilio']` + `smsm_events['wc_order_completed']`. Keep the old option for one major version for rollback.

---

## 7. Security & compliance
- [ ] Encrypt gateway secrets with `sodium_crypto_secretbox`, keyed from `SMSM_ENCRYPTION_KEY` (wp-config) or derived from `AUTH_KEY`/`SECURE_AUTH_SALT`. Never echo secrets back into forms.
- [ ] Nonces and capability checks on every admin action/REST route (`manage_options` / custom cap `smsm_manage`; Pro: `smsm_send_campaigns`).
- [ ] REST public endpoints (OTP send/verify) protected by a nonce, rate limiter, captcha and geo allowlist.
- [ ] Prevent user enumeration: identical responses for existing and non-existing phones on login/reset.
- [ ] Constant-time comparison for OTP verify (`hash_equals`).
- [ ] Webhook signature verification for DLR/inbound.
- [ ] GDPR: register personal-data exporter and eraser (logs, OTP, contacts, opt-ins), privacy policy suggested text, consent checkbox, data retention settings.
- [ ] TCPA/CTIA-style consent records (timestamp, source, IP) and STOP handling. Document India DLT template IDs (per-template `dlt_template_id` field) and BD/other sender-ID registration requirements.
- [ ] Quiet hours by recipient timezone (Pro).
- [ ] Security review before each major release (PHPCS WordPress-Extra + Security, Psalm/PHPStan level 6+, manual audit of auth flows).

---

## 8. Developer platform
- [ ] Public functions: `smsm_send( $to, $message, $args = [] )`, `smsm_send_otp( $phone, $context )`, `smsm_verify_otp( $phone, $code, $context )`, `smsm_get_user_phone( $user_id )`, `smsm_get_user_by_phone( $phone )`.
- [ ] Hooks: `smsm_register_gateways`, `smsm_register_events`, `smsm_register_merge_tags`, `smsm_before_send` (filter, can cancel), `smsm_message_sent`, `smsm_message_failed`, `smsm_otp_verified`, `smsm_user_logged_in_via_otp`, `smsm_template_{event}`.
- [ ] REST API `sms-manager/v1`: `/send`, `/otp/send`, `/otp/verify`, `/logs`, `/gateways`, `/events`, `/settings`, `/dlr/{gateway}`, `/inbound/{gateway}`.
- [ ] WP-CLI: `wp sms send`, `wp sms test`, `wp sms logs list|purge`, `wp sms gateway list`, `wp sms migrate`.
- [ ] Developer docs site (hooks reference generated from DocBlocks) and a sample "custom gateway" add-on.

---

## 9. Admin UX
- [ ] Top-level menu **SMS Manager** (dashicon `dashicons-smartphone` or custom SVG) replacing Settings → SMS Manager. Redirect the old URL.
- [ ] React admin (wp-scripts + `@wordpress/components` + `@wordpress/data`) with tabs: Dashboard · Gateways · Login & OTP · Notifications (WordPress / WooCommerce / Forms) · Send SMS · Logs · Settings · Tools · (Upgrade).
- [ ] **Setup wizard** on first activation: pick gateway → credentials → test SMS → choose features (OTP login, Woo notifications) → done.
- [ ] Dashboard cards: messages today/7d, failures, OTP success rate, gateway status, quick test.
- [ ] Notifications screen: grouped event list with toggles, an inline template editor with merge tag inserter, preview and test send.
- [ ] Health checks in Site Health: gateway configured, Action Scheduler running, WP-Cron disabled warning, HTTPS required for OTP.
- [ ] Translation-ready (POT generation already in the build), RTL CSS, accessible components.
- [ ] Update `blueprint.json` for a Playground demo: install WooCommerce, sample orders, preconfigured "Log-only" sandbox gateway.
- [ ] **Sandbox / Log-only gateway** (free) so users can test flows without paying for SMS.

---

## 10. Release roadmap

| Version | Theme | Key deliverables | Target |
|---|---|---|---|
| **1.4.0** | Stabilize | All §1.2 bug fixes, honest readme, password field, no settings wipe | Dec 2026 |
| **2.0.0** | Foundation | New architecture, gateway interface + 8 free gateways, sandbox gateway, Action Scheduler queue, logs table, React admin shell + setup wizard, settings migration, per-status Woo templates, admin new-order SMS | Feb 2027 |
| **2.1.0** | Identity | Phone core (libphonenumber + intl-tel-input), OTP engine, phone+password login, OTP login, registration, password reset, shortcodes + block, Woo My Account forms, anti-fraud geo rules | Mar 2027 |
| **2.2.0** | WP + Woo depth | WordPress events, CF7, checkout phone verify (Classic + Blocks), opt-in, low stock alerts, customer notes, order metabox, GDPR tools, REST + WP-CLI | Apr 2027 |
| **Pro 1.0** | Pro launch | 40+ gateways, failover/routing, 2FA, popup modal, COD verification, form integrations, conditional rules, analytics, multilingual | May 2027 |
| **Pro 1.1** | Engagement | Campaigns, contacts/groups, abandoned cart, back-in-stock, review requests, link tracking | Jul 2027 |
| **Pro 1.2** | Channels | WhatsApp (Meta Cloud API), voice OTP, two-way inbox, STOP keywords | Sep 2027 |
| **Pro 1.3** | Ecosystem | Subscriptions/Bookings, multivendor, LMS/membership integrations, Elementor widget, multisite | Nov 2027 |
| **3.0.0** | Next | PHP 8.1 min, Interactivity API forms, AI-assisted template writing (optional), passkey + phone hybrid login | 2028 |

### 10.1 Definition of done (each release)
- [ ] PHPCS (WordPress-Extra) clean, PHPStan level 6 clean
- [ ] Unit + integration tests for new services, E2E for user flows
- [ ] Tested on latest WP, WooCommerce, PHP 7.4 / 8.x, HPOS on/off, Blocks/Classic checkout
- [ ] Docs page + changelog + readme updated, POT regenerated
- [ ] Upgrade path tested from the previous 2 majors

---

## 11. QA, CI & tooling
- [ ] Add dev dependencies: `wp-coding-standards/wpcs`, `phpstan/phpstan` + `szepeviktor/phpstan-wordpress`, `yoast/phpunit-polyfills`, `wp-phpunit`.
- [ ] `@wordpress/env` for local/CI environments. Playwright E2E (`@wordpress/e2e-test-utils-playwright`) for login, OTP, checkout and order status flows, using the sandbox gateway.
- [ ] GitHub Actions: lint (PHP/JS/CSS) → unit (matrix PHP 7.4–8.4) → E2E → build zip → WP.org deploy on tag.
- [ ] Re-evaluate `weekly-release.yml`: only release when there are changes, or switch to a "Tested up to" bump without a version bump.
- [ ] Gateway contract tests with recorded HTTP fixtures (`pre_http_request` mocking).
- [ ] Composer: scope bundled libraries with Strauss. Ensure `vendor/` ships in the release zip (`.distignore` review).
- [ ] Pro build pipeline: private repo, `ci.yml` + `build-on-release.yml` copied from `bidra-auctions-pro`, zip uploaded to the EDD download. Updates are served by EDD.

---

## 12. Go-to-market
- [ ] Rename the WP.org listing title: **"SMS Manager – OTP Login, Mobile Number Login & WooCommerce SMS Notifications"**.
- [ ] Tags (max 5): `sms`, `otp`, `woocommerce sms`, `mobile login`, `sms notifications`.
- [ ] New banners/icon, 8–10 screenshots (wizard, login form, OTP, Woo settings, logs, dashboard), and a 60-second demo video.
- [ ] Landing page on beautifulplugins.com/sms-manager: feature tour, Free vs Pro table, gateway directory pages (SEO: "WooCommerce SMS with {Gateway}"), docs, changelog.
- [ ] Live demo via WordPress Playground (`blueprint.json`) and a hosted demo site.
- [ ] Content: "How to add OTP login to WooCommerce", per-gateway setup guides, COD fraud reduction guide.
- [ ] Onboarding emails (opt-in only), in-plugin "What's new" panel.
- [ ] Support: WP.org forum SLA < 48h free, < 24h Pro via helpdesk. Public roadmap and feature voting.
- [ ] Partnerships with regional gateway providers (affiliate / co-marketing listing).

---

## 13. Open decisions
- [x] **Licensing platform:** EDD Software Licensing, same as `bidra-auctions-pro` (§4.1.1).
- [ ] **Weekly auto-release:** keep `weekly-release.yml` bumping versions without code changes, or release only when something changed?
- [ ] **Product name:** keep "SMS Manager" (existing installs and SEO) and add the descriptive suffix in the listing title. Avoid a rename.
- [ ] **WooCommerce dependency:** v2 makes WooCommerce optional (WordPress-only sites get login and WP notifications). Confirm.
- [ ] **Admin tech:** full React app vs Settings API + small React islands. *Recommendation:* React app (tooling already in place), REST-backed.
- [ ] **Free gateway list:** finalize based on support capacity. Each gateway needs credentials for testing.
- [ ] **Minimum WP version** for v2: 6.4 (block + Additional Checkout Fields API needs WC 8.9+).
