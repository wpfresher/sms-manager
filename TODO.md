Roadmap artifact: https://claude.ai/artifact/KQNAnYo7Gre4dRsQagfjCu (last synced 2026-11-28)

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

## Free 1.4.0 — Stabilize and document (branch `release/1.4.0`, PR #8)

Code for F-001 to F-006 is done on the branch. The items stay open until their content updates are done and 1.4.0 is released.

- [ ] [F-001] Keep settings on reactivation — deactivate/reactivate keeps every saved value; the upgrade routine runs once per version. *(code done)*
  - [x] readme: changelog 1.4.0
  - [ ] docs: `content/docs/settings.md` — how settings are stored
- [ ] [F-002] Encrypt the Twilio token — saved with the `smsm_enc:` prefix, blank field with "leave blank to keep", plain tokens encrypted on upgrade. *(code done)*
  - [x] readme: FAQ "Is my Twilio Auth Token stored securely?"
  - [ ] docs: `content/docs/getting-started.md` — Twilio setup
  - [ ] landing: Plugin features — secure credentials
- [ ] [F-003] E.164 phone formatting — separators stripped, `00` → `+`, trunk 0 dropped except IT/SM/VA. *(code done)*
  - [x] readme: FAQ "Which phone number receives the SMS?"
  - [ ] docs: `content/docs/notifications.md` — phone numbers
- [ ] [F-004] Reliable order SMS content — 8 merge tags, GSM-safe plain text, Twilio errors in order notes and the manual-send notice. *(code done)*
  - [x] readme: description placeholders
  - [ ] docs: `content/docs/notifications.md` — merge tags
  - [ ] landing: placeholders list (4 → 8)
- [ ] [F-005] Plugin hygiene and opt-in uninstall — notifications load only with WooCommerce, notices clear, opt-in uninstall, Settings link. *(code done)*
  - [x] readme: FAQ "What happens to my data when I delete the plugin?"
  - [ ] docs: `content/docs/settings.md` — delete data on uninstall
- [ ] [F-006] Pause the scheduled auto-release — workflow runs on manual dispatch only until 2.0.0 ships. *(code done; no content updates)*
- [ ] [F-007] Accurate readme and changelog backfill — every claim matches the code; changelog has entries for 1.2.6 to 1.3.2.
  - [x] readme: description and tags
  - [ ] readme: changelog entries for 1.2.6–1.3.2
- [ ] [F-008] Create `content/` docs and landing page — `content/front-page.md` plus docs index, getting-started, notifications, settings, faq and developers match 1.4.0 (Bidra structure).
  - [ ] readme: link to the docs
  - [ ] docs: all 1.4.0 pages
  - [ ] landing: whole page; republish beautifulplugins.com/sms-manager from it
- [ ] [F-009] Release 1.4.0 — PR #8 merged, v1.4.0 tagged and deployed (manual workflow run or tag), upgrade from 1.3.2 keeps settings and token.
  - [x] readme: stable tag 1.4.0
  - [ ] landing: version mention

## Pro 1.0.0 — Launch (branch `pro/release/1.0.0`, new repo `sms-manager-pro`)

Depends on Free 2.0.0. Start the scaffold in parallel with Free 2.0.0; release after it.

- [ ] [P-001] Plugin scaffold and EDD licensing — Item ID, `Option Prefix: smsmp`, `Requires Plugins: sms-manager`; Bidra license/update flow; boots on `smsm_loaded` with a valid license and Free ≥ 2.0.0.
  - [ ] readme: `changelog.txt`
  - [ ] docs: `content/docs/pro-features.md` — licensing
  - [ ] landing: Pricing
- [ ] [P-002] Regional gateway pack (20) and unlimited custom gateways — BD, IN (DLT), MENA, Africa and global gateways, each with contract tests.
  - [ ] docs: `pro-features.md` and `gateways.md`
  - [ ] landing: Pro features — regional gateways
- [ ] [P-003] Gateway failover and per-country routing — ordered fallback in the same queue job; delivering gateway in the log.
  - [ ] docs: `pro-features.md` — failover
  - [ ] landing: Pro features
- [ ] [P-004] Conditional notification rules — templates per status by payment, shipping, product/category, total, role or first order; first match wins.
  - [ ] docs: `pro-features.md` — rules
  - [ ] landing: Pro features
- [ ] [P-006] Store listing and All Access Pass — EDD download with 3 tiers, product page, Pass page updated if included.
  - [ ] docs: `pro-features.md`
  - [ ] landing: Pricing and Pro features sections
- [ ] [P-005] Analytics, delivery reports and long retention — dashboard by day/gateway/country, retention 30 days to forever, CSV export.
  - [ ] docs: `pro-features.md` — analytics
  - [ ] landing: Pro features

## Next up

**Free 2.0.0 — Multi-gateway notification engine (`release/2.0.0`):** F-010 Pro extension points and `smsm_loaded` · F-011 Settings migration from 1.x · F-012 Six gateways and a custom HTTP gateway · F-013 Test mode · F-014 SMS for every order status and admin alerts · F-015 Background sending queue · F-016 SMS log with resend · F-017 Phone input and validation · F-018 SMS Manager menu and screens · F-019 First-run setup wizard · F-020 Compatibility and quality baseline · F-021 readme SEO and listing refresh · F-022 Template editor and segment counter · F-023 Send SMS box on the order screen · F-024 Contextual upsells (Pro and All Access Pass) · F-025 Review request after a success milestone · F-026 Privacy tools and uninstall cleanup · F-027 Restore the scheduled release

**Pro 1.1.0 — Verified checkout and secure login (`pro/release/1.1.0`, needs Free 2.1.0):** P-007 COD order verification · P-008 Two-factor authentication · P-009 Login popup designer and role redirects · P-010 WhatsApp channel

---

## Notes that still apply

**Pro conventions (from `bidra-auctions-pro`).** Namespace `SMSManagerPro`, PSR-4 to `includes/`. Prefix `smsmp_` / `_smsmp_`, constants `SMSM_PRO_*`, text domain `sms-manager-pro`, GPLv3. Classes: `Plugin` and `PremiumPlugin extends Plugin` (license options `smsmp_license_key` / `smsmp_license_status`, cache `smsmp_license_cache`), `Installer` with `get_default_options()`, `Scheduler` (group `sms-manager-pro`, hook `smsmp_run_tasks`), `compat/{plugin}/`, and `Admin/views/*.php`. `uninstall.php` runs only when the free plugin's `smsm_delete_data_on_uninstall` is `yes`. Repo files: `CLAUDE.md`, `changelog.txt`, `bin/build-zip.sh`, `ci.yml` + `build-on-release.yml`, and the zip uploaded to the EDD download. The Pro repo has no TODO; it is tracked here.

**Content conventions (from the other BeautifulPlugins plugins).** `content/front-page.md` uses the Bidra section order (Hero → Pro Features → Plugin Features → What You Gain → Why Choose → How It Works → Pricing → Guarantee → Testimonials → FAQ → Final CTA) with SEO title and meta in the top comment. Each `content/docs/*.md` page starts with a comment holding Title, Slug, Permalink, SEO Title and Meta Description.

**Decided (2026-11-28).** Free 2.0.0 (not 1.5.0) · minimum WP 6.5 / WC 8.9 from 2.0.0 · free gateways Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal + custom HTTP · PHP admin views · EDD Software Licensing · Pro $49 / $99 / $199 per year (1 / 5 / 50 sites).

**Rules for every release.** PHP 7.4–8.4, latest WP/WC tested-up-to, WPCS, nonces, capabilities, escaping, sanitization, i18n, accessibility, no performance regressions, migrations for existing settings and data. No license code or locked features in Free. No external calls without opt-in. Upsells only contextual and dismissible.

**Open decisions.** See "Risks and open decisions" in the artifact: All Access Pass inclusion, "OTP Login" in the 2.1.0 title, OTP login as its own 2.1.0 release, gateway test accounts, EDD Item ID.
