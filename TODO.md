Roadmap artifact: https://claude.ai/artifact/KQNAnYo7Gre4dRsQagfjCu (last synced 2026-12-17: 2.0.0 and Pro 1.0.0 shown as in progress, code done; React admin planned as F-046 and P-026)

The artifact is the source of truth: every release, item details (problem, impact, effort, files), the content tracker, competitors, risks and the shipped log. This file mirrors only the current release for Free and Pro.

## Release workflow

For each release, one at a time:
1. Re-sync the current state from the WordPress.org profile, the beautifulplugins.com Pro page and the code.
2. Create the release branch(es). Implement the items in priority order, meeting their acceptance criteria.
3. For every new or changed feature, update readme.txt (description, FAQ, changelog, tested-up-to, stable tag), the matching docs in `content/`, and the landing/sales page content in `content/`.
4. Test: PHP compatibility, WPCS, security review, and a manual check of the changed features.
5. Mark items `shipped (version, date)` in the artifact and move them to the Shipped log. Remove them from TODO.md. Recalculate progress. Republish to the same artifact URL.
6. Promote "Next up" to the current release in TODO.md.
7. Never mark an item shipped until its code and all of its content updates are done.

---

## Shipped since the last sync (move to the artifact's Shipped log)

- Free 1.4.0 (F-001 to F-009) — PR #8 merged into master and tagged `v1.4.0` (confirm the SVN deploy on WordPress.org before moving it to the Shipped log). The 1.2.6–1.3.4 changelog backfill (F-007) and the `content/` folder (F-008) landed in the 2.0.0 branch instead, written for 2.0.0.

## Free 2.0.0 — Multi-gateway notification engine (branch `release/2.0.0`)

Code, readme and `content/` are done for every item below, PHPCS and Plugin Check pass (dev files only), 138 integration assertions pass (`tests/integration/*.php`), and every screen was checked in the browser. Items stay open until 2.0.0 is released.

- [ ] [F-010] Pro extension points and `smsm_loaded` — gateway registry and chain, template, retention, settings tab, menu, nav and screen hooks. *(code done; used by Pro 1.0.0)*
- [ ] [F-011] Settings migration from 1.x — Twilio credentials, message → Completed template, on/off switch; idempotent; tested from 1.3.2 and 1.4.0. *(code done)*
- [ ] [F-012] Six gateways and a custom HTTP gateway — Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal; contract tests with recorded responses. *(code done)*
  - [ ] Live test each gateway with a real or trial account (open decision: gateway test accounts).
- [ ] [F-013] Test mode. *(code done)*
- [ ] [F-014] SMS for every order status, admin SMS to several numbers, customer note SMS. *(code done)*
- [ ] [F-015] Background sending queue — Action Scheduler / WP-Cron, 3 attempts, dedupe. *(code done)*
- [ ] [F-016] SMS log with filters, resend, delete and retention purge. *(code done)*
- [ ] [F-017] Phone validation — E.164 validation and invalid numbers flagged in the log. *(partly done)*
  - [ ] Deferred to 2.1.0: intl-tel-input on checkout and libphonenumber-grade validation.
- [ ] [F-018] SMS Manager menu, dashboard and screens; old Settings page redirects. *(code done)*
- [ ] [F-019] First-run setup wizard. *(code done)*
- [ ] [F-020] Compatibility and quality baseline — WP 6.5 / WC 8.9, HPOS, block checkout, PHPCS in CI. *(code done)*
  - [ ] Deferred: PHPStan in CI.
- [ ] [F-021] readme SEO and listing refresh. *(readme done)*
  - [ ] New screenshots 1–6 in `.wordpress-org/` (listed in readme.txt).
- [ ] [F-022] Template editor — merge tag buttons, segment counter with GSM-7/Unicode, live preview. *(code done)*
- [ ] [F-023] Send SMS box on the order screen with templates and history. *(code done)*
- [ ] [F-024] Contextual upsells — Go Pro link, Upgrade to Pro submenu, dismissible notes; hidden with Pro. *(code done; All Access Pass wording waits on the open decision)*
  - [x] https://beautifulplugins.com/plugins/sms-manager-pro/ is live (checked 2026-12-17); every upsell links to it.
- [ ] [F-025] Review request after 10 sent SMS and 7 days. *(code done)*
- [ ] [F-026] Privacy exporter/eraser, policy text, opt-in uninstall cleanup. *(code done)*
- [ ] [F-027] Restore the scheduled release — `biweekly-release.yml` with its schedule. *(code done)*

Content for 2.0.0 (all in `content/`):
- [x] readme.txt: rewritten 2026-12-17 for WordPress and WooCommerce (title, short description, description, FAQ, screenshots list), changelog 2.0.0 and 1.2.6–1.3.4 backfill, upgrade notice
- [ ] Create the docs pages: https://beautifulplugins.com/docs/sms-manager/ returns 404, and the readme links to it
- [x] `landing-page.md` (free, https://beautifulplugins.com/sms-manager/)
- [x] docs: index, getting-started, gateways, notifications, logs, settings, developers, faq (Pro features marked inline, no separate Pro pages)
- [ ] Republish https://beautifulplugins.com/sms-manager/ and create the docs pages from `content/`

## Pro 1.0.0 — Launch (branch `release/1.0.0`, repo `sms-manager-pro`)

Code is done and committed for P-001 to P-005; 220 integration assertions pass (`tests/integration/*.php` in the Pro repo) and the Pro screens were checked in the browser. Release after Free 2.0.0.

- [ ] [P-001] Plugin scaffold and EDD licensing — `Option Prefix: smsmp`, `Requires Plugins: woocommerce, sms-manager`, boots on `smsm_loaded` with a valid license and Free ≥ 2.0.0. *(code done)*
  - [x] `changelog.txt`
  - [ ] Blocked: `Item ID` is `0` until the EDD download exists. Set it before building the release ZIP.
- [ ] [P-002] Regional gateway pack (20) — MessageBird, Sinch, Infobip, BulkSMS, ClickSend, Textmagic, SMS.to, GatewayAPI, SMSAPI, Africa's Talking, Termii, Arkesel, Unifonic, Msegat, Netgsm, Fast2SMS, Exotel, Alpha SMS, SSL Wireless, Semaphore; contract tests for each. *(code done)*
  - [ ] Live test with real or trial accounts, at least one per region.
  - [ ] Deferred to 1.1.0: several custom HTTP gateways ("unlimited custom gateways").
- [ ] [P-003] Failover (3 backups) and routing by calling code; delivering gateway and earlier errors in the log. *(code done)*
- [ ] [P-004] Template rules — payment method, shipping method, billing country, product category, total at least/below; first match wins; `smsmp_rule_conditions` / `smsmp_rule_matches` for more. *(code done)*
  - [ ] Deferred: role and first-order conditions.
- [ ] [P-005] Reports (day, gateway, country, SMS parts), retention 60/90/180/365 days or forever, CSV export. *(code done; delivery receipts from gateways are not included)*
- [ ] [P-006] Store listing and All Access Pass — EDD download with 3 tiers, product page, Pass page updated if included.
  - [x] `content/landing-page-pro.md` written (pricing left as a TODO until EDD has the prices)
  - [x] Page https://beautifulplugins.com/plugins/sms-manager-pro/ is live (checked 2026-12-17)
  - [ ] EDD download and Item ID, then check the page against `content/landing-page-pro.md`
  - [x] Free's Plugin URI and readme link to the Pro page

## Next up

**Free 2.1.0 — Phone login and OTP (`release/2.1.0`):** F-028 to F-034 (see the artifact)

**Pro 1.1.0 — Verified checkout and secure login (`release/1.1.0` in `sms-manager-pro`, needs Free 2.1.0):** P-007 COD order verification · P-008 Two-factor authentication · P-009 Login popup designer and role redirects · P-010 WhatsApp channel · P-002 remainder (several custom HTTP gateways) · P-004 remainder (role, first order). F-017 remainder (intl-tel-input, stronger validation) goes into Free 2.1.0 with the checkout work.

**Later, React admin:** F-046 React admin app in Free 2.3.0, after the REST API (F-038) in 2.2.0; P-026 moves the Pro screens to React in Pro 2.0.0. Until then the PHP views use the full-width shell from 2.0.0 (`Admin::header()` / `Admin::footer()`).

---

## Notes that still apply

**Pro conventions (from `bidra-auctions-pro` and the BeautifulPlugins standard).** Namespace `SMSManagerPro`, PSR-4 to `includes/`. Prefix `smsmp_`, constants `SMSM_PRO_*`, text domain `sms-manager-pro`, GPLv3. Classes: `Plugin` and `PremiumPlugin extends Plugin` (license options `smsmp_license_key` / `smsmp_license_status`, cache `smsmp_license_cache`), `Installer`, `Admin/Admin.php` with `Admin/views/*.php`. Pro schedules nothing of its own (the free queue sends everything), so it has no `Scheduler` and no `compat/` yet. `uninstall.php` runs only when the free plugin's `smsm_delete_data_on_uninstall` is `yes`. Repo files: `CLAUDE.md`, `changelog.txt`, `ci.yml` + `build-on-release.yml`; no `bin/`, no bump script. The Pro repo has no TODO and no `content/`; both are tracked here.

**Content conventions.** `content/landing-page.md` (free) and `content/landing-page-pro.md` (Pro sales page) use the standard section order with SEO title and meta in the top comment. Each `content/docs/*.md` page starts with a comment holding Title, Slug, Permalink, SEO Title and Meta Description. Pro features are documented inside the matching docs page and marked **Pro** (decided 2026-12-17: no separate `pro-*.md` pages).

**Decided (2026-11-28).** Free 2.0.0 (not 1.5.0) · minimum WP 6.5 / WC 8.9 from 2.0.0 · free gateways Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal + custom HTTP · PHP admin views for 2.0.0 (React admin planned for 2.3.0, decided 2026-12-17) · EDD Software Licensing · Pro $49 / $99 / $199 per year (1 / 5 / 50 sites), not yet entered in EDD.

**Rules for every release.** PHP 7.4–8.4, latest WP/WC tested-up-to, WPCS, nonces, capabilities, escaping, sanitization, i18n, accessibility, no performance regressions, migrations for existing settings and data. No license code or locked features in Free. No external calls without opt-in. Upsells only contextual and dismissible.

**Open decisions.** See "Risks and open decisions" in the artifact: All Access Pass inclusion, "OTP Login" in the 2.1.0 title, OTP login as its own 2.1.0 release, gateway test accounts, EDD Item ID.
