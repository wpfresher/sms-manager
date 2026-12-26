Roadmap artifact: https://claude.ai/artifact/KQNAnYo7Gre4dRsQagfjCu (last synced 2026-12-27: Free 2.2.0 released on 2026-12-26 at 18:08 UTC, Pro 1.1.0 live)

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

## Still open from released versions

Free 1.4.0, 2.0.0 and 2.0.1 are live on WordPress.org and Pro 1.0.0 was released on 2026-12-17 (checked 2026-12-22). What is left:

- [ ] [F-021, F-016, F-018] New screenshots in `.wordpress-org/`: readme.txt lists 6, only 2 exist.
- [ ] [F-020] PHPStan in CI.
- [ ] [F-012, P-002] Live test the gateways with real or trial accounts (open decision: gateway test accounts).
- [ ] [P-006] Add SMS Manager Pro to the All Access Pass page, if that is the decision.

## Free 2.2.0 — WordPress alerts and integrations (released 2026-12-26)

Code, readme and `content/` are done; 373 integration assertions pass. Run the suites one after another: they share the options and the log.

- [x] [F-035] New user, welcome, low stock and out-of-stock SMS. *(code done)*
- [x] [F-036] Delivery reports with signed addresses for the six gateways (`includes/Webhooks.php`). Clickatell needs its address pasted in the portal. *(code done)*
  - [ ] Check one real report per gateway once there are test accounts.
- [x] [F-037] Contact Form 7 SMS tab (`includes/Integrations/ContactForm7.php`). *(code done)*
- [x] [F-038] REST API (`includes/Rest/Controller.php`) and WP-CLI (`includes/Cli.php`). *(code done)*
- [x] [F-039] Abilities for AI agents. *(code done)*
- [x] [F-040] Site Health checks. *(code done)*

After the update check offers 2.2.0 (about 2026-12-27, 00:08 UTC):
- [ ] Website: docs `notifications`, `logs`, `developers`, `faq`, `gateways`, the docs index, and the free landing page.

## Free 2.1.1 — Christmas & New Year Sale notice (branch `release/2.1.1`)

- [x] Live on WordPress.org since 2026-12-23.
- [ ] After the sale: remove `includes/Admin/SaleNotice.php` or point it at the next sale with a new ID and end date.

## Free 2.1.0 — Phone login and OTP (branch `release/2.1.0`)

Code, readme and `content/` are done; 215 integration assertions pass (`tests/integration/*.php`). Released, and the website content is published (2026-12-25). Only the screenshots are open.

- [x] [F-028] OTP login and phone + password login — wp-login.php, My Account, `[smsm_login]`, SMS Login block. *(code done)*
- [x] [F-029] OTP security and SMS-pumping protection — allowed countries, limits per number, IP and hour, optional Turnstile. *(code done)*
- [x] [F-030] Phone registration and SMS password reset. *(code done)*
- [x] [F-031] Checkout SMS opt-in and phone check, block and classic. *(code done)*
- [x] [F-032] OTP autofill and accessibility. *(code done)*
- [ ] [F-033] Login in the wizard and dashboard. *(code done)*
- [ ] [F-034] Listing update for login. *(title, description, tag and FAQ done)*
  - [ ] Screenshot of the login form.
- [x] [F-017] Phone validation against each country's numbering plan, with bundled data instead of libphonenumber and intl-tel-input. *(code done)*

After the release:
- [x] Published the docs page https://beautifulplugins.com/docs/sms-manager/login-otp/ and updated the others and both landing pages (2026-12-25).

## Pro 1.1.0 — Verified checkout and secure login (branch `release/1.1.0`, repo `sms-manager-pro`)

Code and `content/` are done; 327 integration assertions pass. Released on GitHub 2026-12-22, in the store since 2026-12-25, and the website content is published. Only the live tests are open.

- [x] [P-007] Order verification for COD, bank transfer and check. *(code done)*
- [ ] [P-008] Two-factor login with trusted devices and backup codes. *(code done)*
  - [ ] Log in once with a real SMS code. Only the backup code was tried in the browser.
- [x] [P-009] Login popup, colours, redirects by role, login before checkout. *(code done)*
- [ ] [P-010] WhatsApp Cloud API with SMS fallback and delivery reports. *(code done)*
  - [ ] Test with a real Meta account, including the webhook.
- [x] [P-002 remainder] Several custom HTTP gateways. *(code done)*
- [x] [P-004 remainder] Customer role and first order conditions. *(code done)*

## Next up

**Free 2.3.0 — Polish, React admin and reach:** F-041 to F-046, on branch `release/2.3.0`. Also remove the sale notice after 3 January 2027.

**Pro 1.2.0 — Revenue recovery:** P-011 to P-014

**Later, React admin:** F-046 React admin app in Free 2.3.0, after the REST API (F-038) in 2.2.0; P-026 moves the Pro screens to React in Pro 2.0.0. Until then the PHP views use the full-width shell from 2.0.0 (`Admin::header()` / `Admin::footer()`).

---

## Notes that still apply

**Pro conventions (from `bidra-auctions-pro` and the BeautifulPlugins standard).** Namespace `SMSManagerPro`, PSR-4 to `includes/`. Prefix `smsmp_`, constants `SMSM_PRO_*`, text domain `sms-manager-pro`, GPLv3. Classes: `Plugin` and `PremiumPlugin extends Plugin` (license options `smsmp_license_key` / `smsmp_license_status`, cache `smsmp_license_cache`), `Installer`, `Admin/Admin.php` with `Admin/views/*.php`. Pro schedules nothing of its own (the free queue sends everything), so it has no `Scheduler` and no `compat/` yet. `uninstall.php` runs only when the free plugin's `smsm_delete_data_on_uninstall` is `yes`. Repo files: `CLAUDE.md`, `changelog.txt`, `ci.yml` + `build-on-release.yml`; no `bin/`, no bump script. The Pro repo has no TODO and no `content/`; both are tracked here.

**Content conventions.** `content/landing-page.md` (free) and `content/landing-page-pro.md` (Pro sales page) use the standard section order with SEO title and meta in the top comment. Each `content/docs/*.md` page starts with a comment holding Title, Slug, Permalink, SEO Title and Meta Description. Pro features are documented inside the matching docs page and marked **Pro** (decided 2026-12-17: no separate `pro-*.md` pages).

**Decided (2026-11-28).** Free 2.0.0 (not 1.5.0) · minimum WP 6.5 / WC 8.9 from 2.0.0 · free gateways Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal + custom HTTP · PHP admin views for 2.0.0 (React admin planned for 2.3.0, decided 2026-12-17) · EDD Software Licensing · Pro prices: see `content/landing-page-pro.md`.

**Decided (2026-12-23).** Listing title from 2.1.0: "SMS Manager – SMS Notifications & OTP Login for WooCommerce".

**Rules for every release.** PHP 7.4–8.4, latest WP/WC tested-up-to, WPCS, nonces, capabilities, escaping, sanitization, i18n, accessibility, no performance regressions, migrations for existing settings and data. No license code or locked features in Free. No external calls without opt-in. Upsells only contextual and dismissible.

**Open decisions.** See "Risks and open decisions" in the artifact: All Access Pass inclusion, gateway test accounts.
