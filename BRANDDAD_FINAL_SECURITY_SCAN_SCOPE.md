# BrandDad final standard security scan scope

Prepared: 2026-11-30

Purpose: record the frozen release gate. The original release passed on 2026-11-30; any later deployable is scanned on its own exact committed revision before deployment.

## Non-negotiable scan rule

- Do not run another exploratory scan.
- Do not use paid Plus.
- Do not scan the current working directory while it contains Cursor-owned modifications or untracked owner artifacts.
- Create a clean detached Git worktree at the exact final commit, run the deterministic preflight there, record `git rev-parse HEAD`, and run `rafter run --mode fast` once from that clean root.
- The scan applies only to that exact commit. Any code, dependency, manifest, security configuration, or executable test-helper change after the pass invalidates the pass and must be reviewed before deployment.

## Exact committed release sets

The production set is the 41-file allowlist in `SHA256SUMS.txt`. It includes the core authenticated AI/payment/entitlement services plus these final additive candidates:

- Directory privileged-trigger retirement guard.
- Directory Smart Profile, digital card, owner-only print-ready media kit, aggregate analytics, export, and delete-my-activity controls.
- Directory administrator-only future-device registry and stable NFC/QR routing foundation; no hardware is included.
- Smart Profile `0.7.0` browser-only QR generation/download plus an optional individually consented official-API social metric media-kit projection; no external QR request or combined/invented metric.
- Directory social analytics core `0.1.0`: authenticated owner/listing isolation, dedicated-key libsodium token envelopes, privacy choices, normalized API metrics, deletion, retention, and default-off provider adapter boundary.
- Directory creator discovery `0.1.0`: native listing authorization, explicit public opt-in, bounded profile/filter data, HTTPS-only public portfolios, consented social metric projection, concurrency controls, and confirmed deletion.
- Local control plane `0.1.1` plus AI execution `0.3.4` and social analytics `0.1.1`: administrator-only local readiness, deny-only feature pauses, bounded audit/aggregates, fixed owner-scoped retry dispositions, identical active/uncertain request gating, and no generic replay or cross-site request.
- AI Video Jobs core `0.1.0`: private owner-scoped jobs, bounded/SSRF-resistant source references, HMAC idempotency, server entitlement/provider adapters, cost ceilings, explicit metering confirmation, and no provider credential/upload/publishing endpoint.
- Video Editor Projects core `0.1.0`: private owner-scoped timeline metadata, fixed bounded schemas, deny-by-default media authorization, HMAC idempotency, storage cap, optimistic concurrency, confirmed deletion, and no upload/fetch/render/export/publish surface.
- Directory Section Results Router `0.1.0`: default-off same-origin GET transition from completed location-first Events/Jobs/Classifieds landing requests to the existing Directorist results page, with scalar/section/id/length allowlists and no write or fetch.
- Directory Free RSVP core `0.2.0`: default-off account-required owner configuration, authoritative fail-closed Directorist Event-type adapter, coarse public availability, explicit operations consent, HMAC idempotency, event-locked capacity, private customer/organizer isolation, cancellation, and replay-safe check-in; no guest/email/export/QR/payment/order/payout surface.
- Directory external Event CTA `0.1.0`: default-off exact Event-type proof, bounded native `custom-url` read, external HTTPS validation, duplicate raw-field suppression, escaped disclosed CTA, responsive local CSS, and no fetch/write/account/attendee/commerce surface.
- Directory free-listing retirement guard `0.1.0`: exact-host/path/tier public guard that removes the obsolete new-customer Activation purchase path, points customers to free listing creation, preserves all historical products/orders/entitlements, and leaves Pro/Elite/Featured/account/order paths unchanged.
- Public SEO integrity repair.
- Human specialty Shop path repair.
- Confirmed-payment staff-task boundary.
- Business Essentials optional free-Directory checkout consent and signed membership bridge.
- Done-for-You official-promotion compatibility hotfix.
- Done-for-You/retired-product quote guard.
- Social Sales Assistant fixed-Suite restore.
- Directory Concierge fixed-Suite deferred-iframe restore.
- Social retired-product query exclusion for post `53641`.

The staging set is the eight-file allowlist in `STAGING_SHA256SUMS.txt`:

- Customer Status API.
- Exact-host administrator-only staging storefront access.
- Subscription lifecycle acceptance.
- Paid fulfillment acceptance.
- Report-stage acceptance.
- Featured billing acceptance.
- Featured billing adapter.
- AI retry-policy acceptance.

Production must continue to reject every `bds-000-staging-*` helper.

## Deliberately excluded from deployment

- Dirty Cursor-owned customer hub/surface/test files in the primary working tree.
- Owner screenshots, rollback copies, and uploaded artwork stored outside the manifests.
- Unmanifested staging and one-run acceptance helpers.
- The targeted cache-refresh helper, because the three specialty URLs recovered without it.
- JustAnotherPanel, supplier-panel, purchased-engagement, or panel-order integration.
- Any invented `BDS_ACCOUNT_LINK_SECRET` or provider credential.

## Deterministic preflight

Run from the clean worktree and require all commands to pass before consuming the scan:

1. Verify `git status --porcelain` is empty and record `git rev-parse HEAD`.
2. Run all 59 `tests/*.mjs` Node contracts.
3. Run all 36 `tests/*-test.php` PHP behavior tests.
4. Lint all 84 committed deployment PHP files and verify all 3 pinned Smart Profile QR assets against `ASSET_SHA256SUMS.txt`.
5. Run `node tests/release-checksums-contract.mjs`.
6. Run `git diff --check`.
7. Run local `rafter secrets .`; the known Betterleaks output-version warning is a tooling warning, not permission to ignore a detected secret.
8. Confirm `SHA256SUMS.txt` contains no staging helper and every listed byte hash matches.

The repository requests LF for direct deployment PHP and both checksum manifests through `.gitattributes`. The checksum contract also canonicalizes only CRLF to LF before hashing, so Windows checkout translation cannot invalidate a reviewed artifact while every other byte remains exact. Release archives must be built from committed Git blobs. Treat any mismatch after that one normalization as a packaging failure to correct before scanning, not as permission to ignore checksum evidence.

If counts change before the scan because a reviewed test or deployment file is deliberately added, update this document, rerun the entire preflight, and freeze again before spending the scan.

## Manual-review evidence already prepared

- `BRANDDAD_SECURITY_REVIEW.md`
- `BRANDDAD_PAID_STAFF_TASK_SECURITY_REVIEW.md`
- `BRANDDAD_PUBLIC_SEO_INTEGRITY_REVIEW.md`
- `BRANDDAD_SALES_ASSISTANT_RESTORE_REVIEW.md`
- `BRANDDAD_SMART_PROFILES_SECURITY_REVIEW.md`
- `BRANDDAD_SMART_PROFILE_ANALYTICS_PRIVACY_SECURE_DESIGN.md`
- `BRANDDAD_STAGING_STOREFRONT_SECURITY_REVIEW.md`
- `BRANDDAD_RETIRED_PRODUCT_CATALOG_SECURITY_REVIEW.md`
- `BRANDDAD_NFC_ROUTER_SECURE_DESIGN.md`
- `BRANDDAD_NFC_ROUTER_SECURITY_REVIEW.md`
- `BRANDDAD_DIRECTORY_SECTION_RESULTS_ROUTER_SECURE_DESIGN.md`
- `BRANDDAD_DIRECTORY_SECTION_RESULTS_ROUTER_SECURITY_REVIEW.md`
- `BRANDDAD_DIRECTORY_FREE_RSVP_SECURE_DESIGN.md`
- `BRANDDAD_DIRECTORY_FREE_RSVP_SECURITY_REVIEW.md`
- `BRANDDAD_DIRECTORY_EXTERNAL_TICKET_SECURE_DESIGN.md`
- `BRANDDAD_DIRECTORY_EXTERNAL_TICKET_SECURITY_REVIEW.md`
- `BRANDDAD_AI_RETRY_SECURE_DESIGN.md`
- `BRANDDAD_AI_RETRY_SECURITY_REVIEW.md`
- `BRANDDAD_STAGING_AI_RETRY_ACCEPTANCE_SECURE_DESIGN.md`
- `BRANDDAD_STAGING_AI_RETRY_ACCEPTANCE_SECURITY_REVIEW.md`
- `BRANDDAD_DIRECTORY_CONCIERGE_RESTORE_SECURE_DESIGN.md`
- `BRANDDAD_DIRECTORY_CONCIERGE_RESTORE_SECURITY_REVIEW.md`

The final scanner output must be reconciled against these reviews rather than treated as a substitute for them.

## Post-scan decision

- A clean pass allows rollback-safe staging deployment of the exact staged artifacts, not automatic production activation.
- Any finding must be triaged against reachable production code. A required code fix changes the revision and invalidates the pass for that changed revision.
- After a clean pass, deploy staging-only access/acceptance helpers first, prove the payment/subscription/provider/customer-isolation gates, then deploy only the production candidates whose hosted acceptance prerequisites are satisfied.
- Do not activate paid AI fulfillment, quote-only checkout, outbound messaging, provider publishing, or cross-site account linking merely because static analysis passed.

