Roadmap artifact: https://claude.ai/artifact/KQNAnYo7Gre4dRsQagfjCu (updated 2026-11-28)

## How to use this file

This file is the source of truth for preparing the release branches: `release/2.0.0` in this repo (free) and `release/1.0.0` in the new `sms-manager-pro` repo (Pro). Work top to bottom: P0 must ship, P1 should ship (a slipped P1 goes to 2.0.1), and P2 can move to 2.1.0. Tick an item only when its acceptance criterion passes. The artifact above has the problem, impact, effort and likely files for every ID, plus the competitor research.

Prerequisite: merge and release **v1.4.0** (branch `release/1.4.0`, already committed) before 2.0.0 work starts.

---

## Free v2.0.0 (branch `release/2.0.0`)

### P0
- [x] **F-00 Weekly auto-release to manual-only**: `.github/workflows/weekly-release.yml` runs only on `workflow_dispatch` (the biweekly gate is skipped for manual runs) until 2.0.0 ships, so no automatic version-bump release lands in the middle of 2.0 work. Restore the `schedule` block after 2.0.0.
- [ ] **F-01 Pro extension points and `smsm_loaded`**: `smsm_loaded` fires once after boot (`sms_manager_init` kept); documented `smsm_register_gateways|events|merge_tags`, `smsm_settings_tabs`, `smsm_before_send`, `smsm_message_sent`.
- [ ] **F-02 Settings migration from 1.x**: upgrading from 1.3.2 and 1.4.0 moves the encrypted Twilio credentials and the old message (as the Completed template) into the new settings. The migration is idempotent and keeps the old option for one major version.
- [ ] **F-03 Gateway layer: 6 gateways + custom HTTP**: Twilio, Vonage, Plivo, Clickatell, Telnyx and Textlocal, plus one custom HTTP gateway, each with Test connection, Send test SMS and recorded-response tests.
- [ ] **F-04 Test mode (log-only gateway)**: messages are logged with status "test" and nothing is sent; a banner shows while it's on; offered as "Skip" in the wizard.
- [ ] **F-05 SMS for every order status + admin new-order SMS**: a toggle and template per `wc_get_order_statuses()` status (including custom), admin SMS to multiple numbers, a customer-note SMS, and sensible defaults.
- [ ] **F-06 Background sending queue**: Action Scheduler (group `sms-manager`), 3 retries with backoff, a dedupe key, OTP and test SMS sent immediately, and it works without WooCommerce.
- [ ] **F-07 SMS log with resend**: a `smsm_logs` table with filters, gateway error detail, resend, a 30-day purge and masked OTPs, and it stays fast at 100k rows.
- [ ] **F-08 Phone input and validation**: bundled intl-tel-input (default country = store base country) and scoped libphonenumber E.164 validation. The `8801…` double-code case is fixed.
- [ ] **F-09 OTP login and phone + password login**: works on wp-login.php and Woo My Account, with a `[smsm_login]` shortcode and an "SMS Login" block, a redirect setting, and WCAG 2.2 AA.
- [ ] **F-10 OTP security and SMS-pumping protection**: hashed codes, expiry, attempt and resend limits, per-phone/IP rate limits, an allowed-countries default, an hourly cap with an email alert, no user enumeration, and optional Turnstile (opt-in).
- [ ] **F-11 First-run setup wizard**: gateway or Test mode → test SMS → pick features. Skippable and re-runnable, finishes in under 3 minutes, and makes no external calls except the chosen gateway.
- [ ] **F-12 SMS Manager menu and settings screens**: a top-level menu (Dashboard, Notifications, Login & OTP, Gateways, Logs, Settings), with the old URL redirecting. PHP views in `Admin/views` (Bidra pattern), with a nonce and capability check on every form.
- [ ] **F-13 Compatibility and quality baseline**: headers raised to `Requires at least: 6.5` and `WC requires at least: 8.9`; CI on PHP 7.4–8.4; WP 7.1 / WC 11.3; HPOS on and off; block and classic checkout; PHPCS + PHPStan level 6 clean; no front-end assets on unrelated pages.
- [ ] **F-14 readme.txt SEO and listing refresh**: new title, short description of 150 characters or fewer, 5 tags, the FAQ topics from the artifact, 8 screenshots, and only shipped features listed.

### P1
- [ ] **F-15 Phone registration and SMS password reset**: OTP-verified phone at WP/Woo registration, a unique phone per user, `billing_phone` matching, and reset password via SMS OTP.
- [ ] **F-16 Checkout opt-in and phone validation (classic + block)**: the opt-in uses the Additional Checkout Fields API, consent is stored on the order, and an invalid phone blocks the order with a clear message.
- [ ] **F-17 Send SMS box on the order screen**: an HPOS-compatible metabox (free text or template, segment counter, logged); the old order action is kept as an alias.
- [ ] **F-18 Template editor**: click-to-insert merge tags, a live preview, a GSM-7/Unicode segment counter, sender ID per gateway, and an optional DLT template ID.
- [ ] **F-19 WordPress and stock admin alerts**: new user (admin + optional welcome SMS) and low or out-of-stock alerts, each with a toggle, recipients and a template.
- [ ] **F-20 Contextual upsells (Pro + All Access Pass)**: shown only at a limit, dismissible per user, one Upgrade submenu, and nothing outside plugin screens.
- [ ] **F-21 Review request after a success milestone**: after 10 successful SMS or the first OTP login and at least 7 days after install; Rate / Later (30 days) / Never; admins only.
- [ ] **F-22 Privacy tools and uninstall cleanup**: an exporter and eraser for logs and phone meta, a privacy text, and uninstall removes the new tables when the user opted in.

### P2
- [ ] **F-23 Contact Form 7 SMS**: per-form toggle, SMS to the admin and/or submitter, with form fields as merge tags.
- [ ] **F-24 Abilities API (AI / MCP ready)**: `send-test-sms`, `get-logs` and `get-status` registered when `wp_register_ability` exists; requires `manage_options`, not public, does nothing on older WP.
- [ ] **F-25 REST API and WP-CLI**: `sms-manager/v1/send|logs` and `wp sms send|test|logs`.
- [ ] **F-26 RTL and translation polish**: an RTL stylesheet, `wpml-config.xml`, and every string translatable, checked in an Arabic locale.
- [ ] **F-27 Site Health checks and OTP autofill**: tests for gateway, Action Scheduler and HTTPS; optional Web OTP line; `autocomplete="one-time-code"`.

---

## Pro v1.0.0 (branch `release/1.0.0`, new repo `sms-manager-pro`)

### P0
- [ ] **P-01 Plugin scaffold and EDD licensing (Bidra copy)**: `Item ID`, `Option Prefix: smsmp`, `Requires Plugins: sms-manager`; `PremiumPlugin` license and update flow; boots on `smsm_loaded` only with a valid license and Free ≥ 2.0.0.
- [ ] **P-02 Regional gateway pack (20) + unlimited custom gateways**: BD, IN (with DLT fields), MENA, Africa and global gateways from the artifact list, each with contract tests.
- [ ] **P-03 Gateway failover and per-country routing**: an ordered fallback within the same queue job, routing by destination country, and the delivering gateway recorded in the log.
- [ ] **P-04 COD order verification**: OTP for selected payment methods on classic and block checkout (or after-order link), auto-cancel of unverified orders after X hours, and status shown on orders.
- [ ] **P-05 Conditional notification rules**: multiple templates per status by payment method, shipping, product or category, total, role or first order; the first match wins and the preview shows it.

### P1
- [ ] **P-06 WhatsApp channel (Meta Cloud API)**: template messages for notifications and OTP, channel choice per notification with SMS fallback, and status in the log.
- [ ] **P-07 Abandoned cart recovery SMS**: consented phone capture (classic + block), 1–3 reminders with an optional coupon, recovered-order attribution, and a stop on purchase or opt-out.
- [ ] **P-08 Two-factor authentication**: SMS/WhatsApp second factor, enforcement per role, 30-day trusted devices, backup codes.
- [ ] **P-09 Analytics, delivery reports and long log retention**: dashboard by day, gateway and country; delivery-report webhooks; retention from 30 days to forever; CSV export.
- [ ] **P-10 Login form designer and role redirects**: popup and inline styles, redirects per role, and a "login before checkout" option.

### P2
- [ ] **P-11 Bulk SMS and campaigns**: audiences by role, purchase or country; scheduled and throttled through the queue; opt-outs respected.
- [ ] **P-12 Form plugin integrations**: WPForms, Gravity Forms, Fluent Forms and Elementor Forms submission SMS + phone OTP (`compat/*`).
- [ ] **P-13 Multivendor SMS (Dokan, WCFM)**: vendor order and status SMS and vendor phone verification.
- [ ] **P-14 Multilingual templates**: WPML/Polylang per-language templates by order language or user locale.
- [ ] **P-15 Back-in-stock SMS**: "Notify me by SMS" on out-of-stock products, sent on restock.

---

## Done

- [x] v1.4.0 fixes, committed on `release/1.4.0` (`0a7cdc3`), not yet merged or tagged:
  - Settings are no longer reset on reactivation (`Installer`).
  - The Twilio token is encrypted and shown as a password field, with automatic migration.
  - E.164 phone formatting (separators, `00`, trunk `0`, IT/SM/VA).
  - Null order date guard, readable status, new merge tags, plain-text SMS without non-breaking spaces.
  - Twilio errors appear in order notes and the manual action notice.
  - Notifications load only with WooCommerce; flash notice cleanup, the double-sanitize checkbox bug and field IDs are fixed.
  - Opt-in `uninstall.php` and a Settings link.
  - Accurate readme, WC headers, regenerated POT.
- [x] Licensing platform decided: EDD Software Licensing, same client as `bidra-auctions-pro`.
- [x] Pro architecture decided: copy the `bidra-auctions-pro` structure and code style (see Notes).
- [x] Release decisions (2026-11-28):
  - Next free version is **2.0.0** (not 1.5.0), released after 1.4.0.
  - Minimum **WP 6.5 / WC 8.9** (WC only when WooCommerce is used); Abilities API guarded for WP 6.9+.
  - Weekly auto-release goes **manual-only** during 2.0 development (F-00).
  - Free gateways: **Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal** + custom HTTP.
  - Admin UI: **PHP views** in `Admin/views` (Bidra pattern), no React app.
  - Pro pricing: **$49 / $99 / $199** per year (1 / 5 / 50 sites), included in the All Access Pass at launch.

---

## Notes that still apply

**Pro conventions (from `bidra-auctions-pro`).** Namespace `SMSManagerPro`, PSR-4 to `includes/`. Prefix `smsmp_` / `_smsmp_`, constants `SMSM_PRO_*`, text domain `sms-manager-pro`, GPLv3. Classes: `Plugin` and `PremiumPlugin extends Plugin` (license options `smsmp_license_key` / `smsmp_license_status`, cache `smsmp_license_cache`), `Installer` with `get_default_options()`, `Scheduler` (group `sms-manager-pro`, hook `smsmp_run_tasks`), `compat/{plugin}/`, and `Admin/views/*.php`. `uninstall.php` runs only when the free plugin's `smsm_delete_data_on_uninstall` is `yes`. Repo files: `CLAUDE.md`, `changelog.txt`, `bin/build-zip.sh`, `ci.yml` + `build-on-release.yml`, and the zip uploaded to the EDD download. The Pro repo has no TODO; it is tracked here.

**Pricing (decided).** Pro $49 / $99 / $199 per year (1 / 5 / 50 sites), also included in the BeautifulPlugins All Access Pass.

**Rules for every release.** PHP 7.4–8.4, latest WP/WC, WPCS, nonces, capabilities, escaping, sanitization, i18n, accessibility, no performance regressions, migrations for existing settings and data. No license code or locked features in Free. No external calls without opt-in.

**Backlog after these releases (not scheduled).** Free 2.1+: Interactivity API forms, more WordPress events, delivery-report webhooks in free, a "What's new" panel. Pro 1.1+: voice OTP, two-way SMS inbox with STOP keywords, shipment-tracking SMS, Subscriptions and Bookings reminders, LMS and membership integrations, review-request SMS, link tracking, multisite network settings.

**Still open (blocks only the named item).** A live test account for each free gateway (before F-03). The EDD download on beautifulplugins.com and its Item ID (before P-01).
