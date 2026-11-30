# BrandDad Codex handoff

## Secure design for this pass

- Humans use the existing WordPress cookie session. Grants require `manage_options` plus a nonce. Absence of that capability is a 403.
- Music briefs are public ingestion with a nonce, honeypot, five submissions per hour per hashed IP, and an allowlisted package. No file upload and no outbound fetch.
- Briefs are private posts. They contain name, email, and business story. They do not contain card data. Retention follows normal WordPress private-post deletion by an administrator.
- Paid featured inventory cannot be activated from a client-supplied price. The server checks Woo `is_paid()` or leaves the grant pending.
- Saved businesses use the existing WordPress cookie. The handler writes only `get_current_user_id()` meta, checks the save nonce, and accepts a published Directory listing. A guest is a 403. The pure list logic caps the account at 50 ids.
- Featured events are humans or their browser, not a second account system. Each token is HMAC-SHA256 with `wp_salt( 'auth' )`, expires in 15 minutes, and is bound to one grant, one event type, and one event id. A mismatched token is 403. The counter function refuses a client total and a duplicate event. Absence of a valid token does not increment.
- Audit rows store user ID, action, grant ID, and time in a WordPress option capped at 500. That log is not an append-only external store.
- Threat notes: a stolen admin session can create partnership grants; a forged impression cannot be posted because no public counter exists; a bot can submit five briefs an hour; payment fraud would have to satisfy Woo, which this plugin does not bypass.

## Vexp and Rafter

- Vexp 2.6.3 is connected and indexed `branddad-seoestore` (1776 files, indexed 2026-11-13). Repo limit is reached.
- Rafter site monitors exist for `branddad.social`, `directory.branddad.social`, `branddad.co`, and `hosttech.net`.
- Latest stored scans: Social 2026-11-07 succeeded with 0 critical and 2 warnings. Directory 2026-09-22 succeeded with 0 critical and 2 warnings. Individual finding bodies were not returned by `sites_get`.

## What Cursor changed

See `BRANDDAD_CURSOR_PROGRESS.md`. No production deploy. No customer billing change.

## What Codex still owns

FormWise execution, subscription provisioning, Stripe/Woo lifecycle, shared metering, SEO execution, social publishing, WhatsApp, video providers, and security-critical workers. Cursor did not build replacements.

The account hub calls `bds_mt_user_tier()` and `bds_dir_free_ai_status()` when those functions are loaded. It does not invent a balance when they are absent. Studio boards are disabled until Codex exposes an authorized job API. Affiliate amounts stay in Partnero at `https://affiliates.branddad.social/`.

## 2026-11-29 recovery and expanded-scope handoff

- Use `BRANDDAD_MASTER_TASK_LEDGER.md` as the exact status and priority map. Do not infer completion from code volume or public copy.
- Smart Profiles secure design is recorded in `BRANDDAD_SMART_PROFILES_SECURE_DESIGN.md`. The feature extends Directorist ownership and WordPress identity; it does not create another profile/account/billing system.
- Cursor branch `origin/cursor/directory-go-profile-panel-1206` contains a useful `/go/{username}` starting point, but its `go.branddad.social` host behavior conflicts with the approved hard no-op and its author-id fallback is not the final authorization rule. Adapt narrowly; do not merge or cherry-pick the branch wholesale.
- Current shortest launch path: restore private staging cart/checkout, obtain the one final standard Rafter pass after quota reset, deploy the exact reviewed security/conversion bundle with rollback, then prove one safe signed payment-to-fulfillment lifecycle.
- Do not touch JustAnotherPanel. Do not run paid Rafter Plus. Do not start a second cron runner. Do not expose FormWise branding or secrets.
- Smart Profile plugin `0.3.0` now includes a staged Directory-backed vCard at `/go/{slug}/contact.vcf`. It is available only for enabled published profiles and projects public business name, allowlisted public WhatsApp/website/address, and the canonical Directory profile URL. It never reads customer account email or private phone data, and nothing was removed from existing listings.
- Before deployment: include the exact revision in the one final standard Rafter scan; verify owner A/B isolation, enabled/disabled behavior, canonical/SEO duplication, response headers, and vCard import on iOS, Android, macOS, and Windows using synthetic listings. Do not deploy this increment separately around the gate.
- Staging storefront candidate `deploy/bds-000-staging-admin-storefront-access-mu.php` is exact-host and administrator-only. It is a request-local Woo option-read override, not a persistent setting change. After the final scan, upload only to the isolated Social staging MU directory and test four separate sessions: anonymous denied, ordinary customer denied, Woo/admin allowed, logout denied. Verify `woocommerce_coming_soon` and `woocommerce_store_pages_only` remain stored as before and submit no order/payment during this access test.
