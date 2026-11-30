# BrandDad backend deployment manifest

Prepared: 2026-11-20

Final scanned staging bundles and archive hashes are recorded in `BRANDDAD_STAGING_BUNDLE_MANIFEST.md`.

Source checksums refreshed: 2026-11-20

This manifest describes the reviewed Codex backend artifacts. It does not authorize a production deployment or activation of paid/external services. Deploy to an isolated WordPress staging environment first. All files target `wp-content/mu-plugins/` unless noted otherwise.

## 2026-11-30 Social mobile menu presentation guard

- `011-bds-social-mobile-menu-guard-mu.php` `0.1.0`; canonical SHA-256 `1E66673E3B907ADEEAF0829131270E69BD49722C1B6410EDA4D8E00D1C2B90CA`.
- Production-installed only on the Social WordPress host. It does not replace protected navigation `0.1.11`, rebuild menus, change URLs, process requests, read customer data, or alter authentication/checkout.
- Rollback is removal of this one additive file. Live closed/open behavior is accepted at 320/375/390/430 as recorded in `BRANDDAD_CODEX_TEST_RESULTS.md`.

## 2026-11-29 Directory membership consent candidate

- `bds-directory-membership-bridge-mu.php` `0.2.0`; canonical-LF SHA-256 `F3320AC591D18F42AF058B122DDD1B18925D43FAFF2F37AD56EAA83E45871DC2`.
- Deploy to Social and Directory staging only after the final standard Rafter scan and authorized `BDS_ACCOUNT_LINK_SECRET` setup outside Git on both hosts.
- On Social staging, verify the exact Business Essentials classic checkout at 320/375/390/430, unchecked checkout, checked checkout, no extra charge, and no marketing-email consent. On Directory staging, verify same-email private subscriber reuse/creation, replay safety, no public listing, and clean failure/retry behavior.
- Do not add a duplicate Cursor field, invent a shared secret, or claim Woo Blocks support before a separate reviewed integration.

## Release currency

The current production-only archives are the immutable 2026-11-20 packages documented below. They are built from the exact reviewed files under `deploy/`, contain no staging acceptance helpers, and include package-local SHA-256 manifests. The 2026-11-19 archives remain historical and must not be deployed.

The current reporting-stage staging upload consists of exactly:

- `deploy/bds-customer-status-api-mu.php`
- `deploy/bds-000-staging-report-stages-acceptance-mu.php`

Verify those two uploads against `STAGING_SHA256SUMS.txt`. The acceptance helper is test-only, must remain on the isolated staging host, and must never be installed on production.

### Next staging-only AI retry-policy acceptance candidate

- `deploy/bds-000-staging-ai-retry-acceptance-mu.php` version `0.1.0`
- Canonical-LF SHA-256 after Rafter remediation: `235DD5C8E9F8A7D30FF5DA8021120B5EBA2D0A367E41A585593EFE7B65C2DAA2`
- Upload only to `staging-branddad-social.stackstaging.com` after the frozen standard scan and alongside AI execution `0.3.4`. It reuses the exact marked staging subscribers, creates four private marked AI jobs, proves owner isolation and retry gating, deletes only those exact records, restores user context, and exposes boolean-only evidence.
- It performs no FormWise request, credit reservation/commit, product/order/payment/subscription mutation, message, or publishing action. Remove it after the hosted report and cleanup are recorded.

### Next staging-only storefront access candidate

- `deploy/bds-000-staging-admin-storefront-access-mu.php` version `0.1.0`

This file is not part of either production archive. After the exact stable revision passes the final standard Rafter scan, upload it only to `staging-branddad-social.stackstaging.com` with exact-file rollback. It does not persistently change WooCommerce visibility: it overrides Coming Soon reads only for a logged-in user with `manage_woocommerce` or `manage_options`. Acceptance must prove anonymous and ordinary-customer sessions still see Coming Soon, an administrator can inspect cart/checkout, logout restores Coming Soon, and no order/payment or stored visibility option changes.

### Next Directory Concierge restore candidate

- `deploy/zzzzzzzzzzzzzz-bds-directory-concierge-restore-mu.php` version `0.1.0`
- Canonical-LF SHA-256: `423F700EA0A0F013AC96D8CE8BD3F9177861D663D99A2620F29C8A2E3E54BBC7`

The live Directory launcher opens the correct floating dialog, but its one deferred iframe remains blank because no activation behavior copies the approved source into `src`. This Directory-host-only additive candidate reuses that exact dialog and iframe, pins the existing origin-restricted white-label Directory Concierge Suite, and grants only clipboard access. It creates no duplicate UI, server request, credential, account, listing, provider execution, payment, order, or customer write. Keep it undeployed until the final standard Rafter scan and Directory staging prove one working Directory-only conversation at desktop and 320/375/390/430 widths, keyboard close/focus behavior, no provider branding, fixed network origin, and exact-file rollback.

## Hosting paths verified read-only

- BrandDad Social: `public_html/branddad.social/wp-content/mu-plugins/`
- BrandDad Directory: `public_html/directory.branddad.social/wp-content/mu-plugins/`
- Existing host-level rollback area: `_bds_deploy_backups/`

Isolated Social staging is available at `public_html/staging.branddad.social/`; its valid public TLS hostname is `staging-branddad-social.stackstaging.com`. The owner has classified the earlier hosting-panel detections as false positives. Production security posture still requires routine monitoring and must not be inferred from that classification alone.

## Social package

Prepared archive: `release/2026-11-20/branddad-social-backend-2026-11-20.zip`

Install only after exact-file backups and database backup verification:

- `bds-account-link-mu.php`
- `bds-ai-commercial-catalog-mu.php`
- `bds-ai-execution-mu.php`
- `bds-ai-website-plan-offer-mu.php`
- `bds-services-catalog-mu.php`
- `bds-ai-launch-pages-mu.php`
- `bds-ai-subscriptions-mu.php`
- `bds-ai-trial-mu.php`
- `bds-consent-followup-worker-mu.php`
- `bds-customer-inquiries-mu.php`
- `bds-customer-status-api-mu.php`
- `bds-directory-membership-bridge-mu.php`
- `bds-lifecycle-events-mu.php`
- `bds-onboarding-api-mu.php`
- `bds-provider-cost-ledger-mu.php`
- `bds-sales-assistant-api-mu.php`
- `bds-sales-lead-pipeline-mu.php`
- `bds-website-monitoring-mu.php`

## Directory package

Prepared archive: `release/2026-11-20/branddad-directory-backend-2026-11-20.zip`

Install only after exact-file backups and database backup verification:

- `bds-account-link-mu.php`
- `bds-customer-status-api-mu.php` only if the Directory dashboard consumes this API
- `bds-directory-free-ai-mu.php`
- `bds-directory-membership-bridge-mu.php`
- `bds-featured-billing-adapter-mu.php`
- `bds-lifecycle-events-mu.php` only when local Directory lifecycle events are required
- `bds-onboarding-api-mu.php` only if onboarding is exposed on Directory

The Featured adapter must be deployed together with Cursor's Directory Featured modules and only after the four WooCommerce SKUs, claimed-listing handoff, authoritative geography callback, and inventory/capacity integration exist.

### Next Directory security release candidate (not in the immutable 2026-11-20 archive)

- `deploy/00-bds-directory-import-retirement-guard-mu.php` version `0.2.0`

### Directory preloader reliability repair

- `deploy/000-bds-directory-preloader-release-mu.php` version `0.1.0`

This additive Directory-only frontend repair releases Directorist's full-screen `#theme-preloader` after the normal load event, shortly after DOM readiness, or at a bounded 3.5-second fallback. It is host-bound through configured `home_url()`, accepts no request input, performs no fetch or storage operation, and exists only to prevent already-rendered content from remaining hidden when a third-party resource delays the final browser load event. Verify ordinary listing, specialized results, account, checkout, and 320/375/390/430 layouts after upload.

This additive guard is staged only. Exact live-source capture proved that `bds_mc_leads` and `bds_seed` still reach separate legacy callbacks that assign WordPress user ID 1. The guard must pass the mandatory final Rafter fast scan on the exact stable release revision, then be deployed with an exact-file backup and verified with ordinary-request, importer-key, seed-key, REST, listing, checkout, account, cache, cron, and error-log smoke tests. Do not invoke either legacy trigger to test it. Do not include the legacy one-run files in a new package or archive/delete them until completion evidence and recoverable rollback are proved.

## Server-only configuration

### Next Social paid-task candidate (not in the immutable 2026-11-20 archive)

- `deploy/bds-assisted-submission-services-mu.php` version `0.3.0`

This additive candidate extends the confirmed-payment task boundary to 17 exact staff-delivered catalog products and adds idempotent cancellation/full-refund stop notes. It does not publish checkout, change prices, create charges, or make Done-for-You self-service. Keep it undeployed until the exact final revision passes the required standard Rafter scan, then verify paid/unpaid/replay/cancel/refund behavior on staging with rollback and no production charge.

### Next Social retired-product count repair (not in the immutable 2026-11-20 archive)

- `deploy/bds-retired-product-catalog-exclusion-mu.php` version `0.1.0`

This additive candidate excludes only retired product post `53641` from public WooCommerce product queries before totals and page ranges are calculated. It preserves the product record for historical orders and keeps WordPress administration unchanged. It does not alter product data, price, checkout, payment, order, or the protected one-shot module. Keep it undeployed until the exact release revision passes the required standard Rafter scan; then verify a total of 47 live cards, internally consistent page ranges, live SKU `53757`, direct historical-order administration, and exact rollback.

Never add these values to Git, frontend JavaScript, a public upload, or this manifest:

- `BDS_FORMWISE_EXECUTION_KEY`: least-privilege execution key.
- `BDS_FORMWISE_PROVISIONING_KEY`: least-privilege provisioning key.
- `BDS_ACCOUNT_LINK_SECRET`: identical 32+ byte secret on both owned hosts.
- `bds_account_link_email_verified`: authoritative verified-email filter on both hosts.
- `bds_lead_email_verified`: authoritative verified-email filter on Social.

Keep these switches false or undefined for the first deployment:

- `BDS_AI_ENTITLEMENTS_ENABLED`
- `BDS_AI_LAUNCH_PAGES_ENABLED`
- `BDS_SALES_ASSISTANT_ENABLED`
- `BDS_FOLLOWUP_ENABLED`
- `BDS_LEAD_CAPTURE_ENABLED`
- `BDS_WEBSITE_MONITORING_ENABLED`
- `BDS_CUSTOMER_INQUIRIES_ENABLED`

Enable one capability at a time only after its staging acceptance tests, provider permission checks, rate/cost controls, and rollback test pass.

## Reversible deployment procedure

1. Record installed versions and SHA-256 hashes of every target file.
2. Export the affected WordPress database tables/options and verify the backup opens.
3. Copy each replaced target file into a timestamped folder under `_bds_deploy_backups/` while preserving its host and relative path.
4. Upload to a temporary non-executable staging folder on the same filesystem.
5. Build release archives from committed Git blobs. Verify each uploaded PHP file's canonical-LF SHA-256 against `SHA256SUMS.txt`; for a staging acceptance helper, use `STAGING_SHA256SUMS.txt` and confirm that the helper is not present on production. Canonical-LF verification may normalize CRLF to LF and must not ignore any other byte difference.
6. Move one file at a time into the target `mu-plugins` directory using an atomic same-filesystem rename where the host permits it.
7. Confirm WordPress front page, login, REST index, WooCommerce checkout, cron/Action Scheduler, and error log after every activation group.
8. Leave all default-off capabilities disabled until their individual acceptance gates pass.
9. Roll back immediately on a fatal error, unexpected entitlement, duplicate order/credit, cross-tenant access, or provider call outside the approved allowlist.

## Rollback procedure

1. Disable the newly enabled feature constant first.
2. Restore the exact prior file from the timestamped backup with an atomic same-filesystem rename.
3. Confirm file hash, WordPress availability, REST availability, and checkout health.
4. Reconcile pending jobs and lifecycle records before retrying.
5. Never delete customer, order, subscription, referral, entitlement, or audit history as part of rollback.

## Required acceptance evidence

- PHP lint and local contract suites pass on the exact packaged files.
- Local and MCP Rafter secret scans are clean.
- Remote `rafter run --mode fast` completed on exact code commit `e2b669009d546c0b602ce2814293c03e8918b8bf` as scan `5b226d14-5416-4063-a49c-335c4a12eb22`: 0 errors, with five documented false positives in `BRANDDAD_RAFTER_SCAN_TRIAGE.md`.
- WordPress staging tests cover authentication, permissions, nonces, replay, rate limits, duplicate webhooks, provider outage, tenant isolation, and rollback.
- A safe test purchase proves payment, provisioning, one successful AI result, one usage deduction, renewal, cancellation, and preserved free access.

## 2026-11-29 next Social billing candidate

- `bds-ai-subscriptions-mu.php` `0.5.2`
- `bds-ai-execution-mu.php` (paid-through access enforcement)
- `bds-customer-status-api-mu.php` `0.3.1`
- Staging only: `bds-000-staging-subscription-lifecycle-acceptance-mu.php` `0.1.2`
- Activation order: staging helper first, then the three production candidates on staging, run the exact-host report, inspect scheduler and error log, and remove the helper after evidence capture.
- Do not activate on production until the exact revision passes the final standard Rafter scan and hosted acceptance. No protected live module is replaced by this candidate.

## 2026-11-29 next Directory Smart Profile candidate

- `000-bds-directory-smart-profile-links-mu.php` `0.7.0`
- Includes existing Directory-only Link-in-Bio, digital contact card, bounded aggregate metrics, owner-only aggregate CSV export/deletion, an owner-only no-cache print-ready media kit, progressive-enhancement QR display/download generated locally in the browser, and optional separately reported social statistics supplied only by the public consent projection of the staged analytics core.
- Canonical-LF PHP SHA-256 after Rafter remediation: `0AC30174CEF6FC4A5180F5474DB613B641EBD4C94D635A87FA9DF25F8FE2695B`.
- Pinned self-hosted QR assets and provenance are listed in `ASSET_SHA256SUMS.txt`; no CDN, QR API, upload, runtime package manager, or external request is used.
- Deploy only to Directory staging after the exact standard Rafter scan. Test owner A, owner B, administrator, anonymous, logout, wrong nonce, wrong confirmation, CSV download, exact-key deletion, media-kit private-field exclusion, print layout, QR network behavior and real Android/iOS scans, listing/config preservation, 320/390/430 mobile layout, cache, and rollback.
- Do not send profile URLs to a third-party QR or PDF service and do not advertise cross-platform metrics that are not connected.

## 2026-11-29 next Directory social analytics core candidate

- `002-bds-directory-social-analytics-mu.php` `0.1.1`
- Canonical-LF SHA-256: `972B7A9BF34DC9AC8C9F895D7AEBE10AEB16A89E8A1FFA27BAF9C2F6C5E747D3`.
- Provides private owner/listing-scoped connection records, dedicated-key libsodium token envelopes, normalized `source=api` metric observations, separate collection/public/recommendation consent, individual public metric choices, disconnect/deletion, 24-month retention, and one public projection for Smart Profiles/creator tools.
- Defaults off and contains no invented OAuth endpoint, client credential, provider API call, public refresh trigger, password collection, raw provider response, or publishing capability.
- Deploy only after the final standard Rafter scan and WordPress staging proves nonce/session handling, owner A/B isolation, exact listing permissions, encryption failure, concurrent privacy versioning, disconnect, exact-confirm deletion, retention, and no credential/private-metric exposure.
- It is not operational social analytics until at least one separately reviewed official provider adapter passes real OAuth, refresh, metrics, rate-limit, public-display, disconnect, and deletion acceptance.

## 2026-11-29 next Directory creator discovery candidate

- `003-bds-directory-creator-discovery-mu.php` `0.1.0`
- Canonical-LF SHA-256 after Rafter remediation: `2D7B07091EB91C160F3EDDCEE525AA7C94674F67AD44C65F09C81F875FA20E3F`.
- Extends existing published Directorist listings with owner-managed, explicitly opt-in creator profiles and bounded public filters. It adds no duplicate listing/account/billing system, provider fetch, upload, messaging, checkout, payout, or placement record.
- Public social proof is accepted only from the staged consented analytics projection. Featured status defaults false and is supplied only by the existing entitlement boundary.
- Keep `BDS_CREATOR_DISCOVERY_ENABLED` false until the final standard Rafter scan and Directory staging prove owner A/B isolation, opt-in/out, stale update handling, deletion, bounded search/filter pagination, Featured integration, responsive UI, and rollback.

## 2026-11-30 Social paid-order receipt candidate

- `012-bds-paid-order-receipt-mu.php` `0.1.0`
- Canonical SHA-256: `48C2513354C33C39EBC9B8DA429174BC54BB75CCE0B786B22B995143AC7A2FB9`.
- Social-only additive My Account action for downloading a minimized HTML receipt from an already-paid WooCommerce order. The server rechecks the logged-in exact owner (or `manage_woocommerce`), paid state, and an order-bound nonce; foreign/unpaid/invalid/logged-out requests share one generic 404.
- The receipt includes only order number/date, item names, quantity, totals, and payment-method label. It omits email, phone, address, private notes, transaction ids, card data, raw metadata, and credentials. Dynamic output is escaped and the whole document passes an explicit `wp_kses()` allowlist.
- It creates no order, payment, subscription, task, event, log, option, outbound request, external dependency, or accounting/tax representation. It is explicitly a payment receipt, not a statutory invoice.
- Standard scan `db8b03c1-16cd-4903-8266-dd5748a04003` reviewed exact commit `66e714149ac454298e77f4017858c0b1f683cada` with 0 errors and no new warning. The HTML content-type note is non-applicable because this is an attachment download, not AJAX/JSON.
- Deployment: back up the target path if present, upload this one additive file to Social MU plugins, compare exact SHA-256, verify public Home/Services/Product/Checkout remain healthy, then authenticate as a staging or authorized customer with a paid fixture and prove owner download, foreign denial, unpaid denial, logout denial, receipt minimization, and mobile opening. Removing this one file is rollback.

## 2026-11-30 next local control-plane and AI retry-policy candidate

- `004-bds-local-control-plane-mu.php` `0.1.1`
- Canonical-LF SHA-256: `A50B0A526C3476981EFB5B8AFBB00E4EA94DE89966042B881448BBFA18F06458`.
- Deploy the same reviewed file independently to Social and Directory. It provides local administrator-only readiness and deny-only pause controls; it performs no cross-site request and creates no shared data store.
- This candidate also advances `bds-ai-execution-mu.php` to `0.3.4` (canonical-LF SHA-256 `B287B022FEEBE6E3BC81D15C63FFB844307C86BCF61A0E704EAD93ADEA65AC6A`) and retains social analytics `0.1.1`. Owner-scoped AI responses expose a fixed advisory retry disposition; a server HMAC fingerprint blocks identical active or manual-review work even if a caller changes the idempotency key. The policy schedules nothing and unknown/uncertain outcomes fail closed to manual review.
- Keep undeployed until the final scan and staging administrator/ordinary-user/nonce/concurrency/pause/resume/aggregate/AI-state/rollback tests pass. There is intentionally no generic retry endpoint or cross-site request.

## 2026-11-29 next AI Video Jobs core candidate

- `005-bds-ai-video-jobs-mu.php` `0.1.0`
- Canonical-LF SHA-256: `E2230A7F9EAD258A1B89DA5F0384A014A3D1746ED8CDD2F6CF24E2E070FFBA7E`.
- Provides default-off private owner-scoped job creation/status, fixed creative formats, HTTPS references without fetch, HMAC idempotency, server-only usage reservation/provider adapters, cost ceilings, uncertain-result review, explicit metering confirmation, and internal completion.
- Contains no provider endpoint/key/model/price, upload/download, public webhook, social publishing, checkout, or product activation. It does not make the unpublished FormWise Video Director operational.
- Keep undeployed until the final scan and an approved licensed provider plus entitlement, callback, secure delivery, retention/deletion, real sandbox failure/cost/metering, and rollback acceptance pass.

## 2026-11-30 next Video Editor project/timeline candidate

- `006-bds-video-editor-projects-mu.php` `0.1.0`
- Canonical-LF SHA-256: `72672926B625CE78693E5F87303881842169549703CE22A2229A1B8E3186D56F`.
- Provides default-off private owner-scoped edit metadata, fixed scene/caption/audio schemas, current-owner media-reference authorization, HMAC idempotency, a 100-project cap, optimistic revisions, private no-store reads, and exact-confirm deletion.
- Contains no file/URL/upload, media storage, fetch, transcription, auto-clip analysis, renderer, export, public sharing, provider credential, publishing, checkout, or price.
- Keep undeployed until the final scan and hosted owner A/B, anonymous, nonce, 64 KB boundary, quota, stale/concurrent update, delete, mobile, accessibility, and rollback acceptance pass. Any media adapter requires a separate secure design and acceptance.

## 2026-11-30 next Directory section-results routing candidate

- `007-bds-directory-section-results-router-mu.php` `0.1.0`
- Canonical-LF SHA-256 after Rafter remediation: `3498AD7DD5712B509884EC0BDA699E0E86D37AFAA65DE6D7BB8118F49241327E`.
- Fixes the verified case where the Events/Jobs/Classifieds presentation template replaces Directorist results after a valid location selection. It redirects only a valid GET from the specialized `all-listings` page to the existing same-origin `search-result` page.
- Location is required; keyword is optional. Section, ids, keyword, category, and referral are bounded allowlists. Unknown values are dropped. There is no database write, remote request, authentication, commerce, or listing mutation.
- Keep disabled until the final standard scan and Directory staging prove Events/Jobs/Classifieds location-only and keyword searches, truthful empty states, chosen-location visibility, back/forward, referral preservation, no loops, mobile 320/375/390/430, caching, logs, and rollback.

## 2026-11-30 next Directory Free RSVP candidate

- `008-bds-directory-free-rsvp-mu.php` `0.2.0`
- Canonical-LF SHA-256 after Rafter remediation: `48019D6CA64A542EA5974C148D76F1115C1423A66C6E2E16A87B0CBE5FBC1EC1`.
- Default-off, account-required free RSVP core extending an existing Directorist Event: owner configuration, coarse availability, operations consent, HMAC idempotency, account rate cap, one active RSVP/account/event, event-locked capacity, customer list/cancel, private owner attendee list, and replay-safe check-in.
- Event eligibility uses Directorist's supported taxonomy helper and requires exact type ID `162`, slug `events`, and matching `_directory_type` meta; missing or inconsistent state defaults deny. No guest input, email, export, QR, staff delegation, waitlist, hard deletion, payment, Woo order, Stripe/Connect, ticket, refund, payout, remote call, upload, or provider credential is included.
- Keep disabled until the final standard scan and Directory staging owner/attendee isolation, nonce, capacity-race/failure, cancel/rebook/check-in, privacy, mobile/accessibility, logs, backup, and rollback acceptance pass.

## 2026-11-30 next Directory external Event CTA candidate

- `009-bds-directory-external-ticket-cta-mu.php` `0.1.0`
- Canonical-LF SHA-256: `31B5A68E1B657740D08C68B7207DED08F95EF0A1B19CCE469CAEE087630AEBCA`.
- Default-off presentation adapter for the existing Directorist Event `custom-url` field. It proves exact Event type ID `162`/slug `events`/taxonomy-meta agreement, accepts only a bounded validated external HTTPS destination, suppresses the duplicate raw native URL, and renders one disclosed responsive CTA.
- No database write, remote fetch, redirect service, account, attendee, checkout, order, payment, refund, payout, upload, email, or provider credential is included.
- Keep disabled until the final standard scan and Directory staging Event/non-Event/invalid/empty, one-CTA/no-duplicate, disclosure, desktop/mobile/keyboard/contrast/cache/log/rollback acceptance pass.

## 2026-11-30 Directory free-listing retirement guard

- `010-bds-directory-free-listing-guard-mu.php` `0.1.0`
- Canonical-LF SHA-256: `31452BF125A28C53602517BA81D4B56879F855376C51D45C6FD83BAC527381BC`.
- Additive Directory-only guard for the approved free basic listing model. It intercepts only public GET/POST requests to exact `/membership-checkout/?tier=activation` and temporarily redirects to the existing free `/add-listing/` path. GET uses 302 and POST uses replay-safe 303. On Select Your Plan and Featured Advertising it replaces retired Activation calls to action and removes the obsolete new-purchase card/comparison column.
- It does not edit the protected Directory experience, membership, Featured, or revenue modules and does not change/delete a product, order, entitlement, user, subscription, price, or historical accounting record. Pro, Elite, Featured, account, and order paths remain unchanged.
- Deployed 2026-11-30 after focused/full tests, `rafter-code-review`, and standard fast scan `e14c6327-c17b-45bf-885d-b0cba65c057d` on exact commit `8ff92c426fcd2db6381d792947668b02c87e97e6`. Removing this single additive file is the rollback. Production verification proved the retired GET and crafted POST redirects, client-visible card/column/link removal, and unchanged Pro/Elite routes.

## 2026-11-29 next Directory device-routing candidate

- `001-bds-directory-device-router-mu.php` `0.1.0`
- Canonical-LF SHA-256: `96FED3EA7995EAA6E5A74D6EB188A9C54D324ED3E3CB4DA2518BD4ED2C0D7521`.
- Provides a private administrator-only registry and stable `https://directory.branddad.social/t/{opaque-token}/` route for future approved NFC/QR items. It uses the existing enabled published Smart Profile and stores only bounded assignment audit plus 24 months of aggregate taps.
- It does not sell, encode, order, ship, or activate third-party hardware; it adds no supplier, checkout, payment, customer self-activation, external analytics, or QR-rendering dependency.
- Deploy only after the exact final standard Rafter scan and a rollback-safe Directory staging test covering create, reassign/reactivate, deactivate/lost device, wrong type, invalid token, owner A/B, tap dedupe/rate cap, mobile redirect, and uniform 404 behavior.
- Do not market NFC/QR products until supplier rights, compatible physical samples, landed costs, returns, and one fulfilled test order are separately approved and verified.

## 2026-11-30 SEO Intelligence & Indexing Manager candidate

- `013-bds-seo-intelligence-manager-mu.php` `0.1.2`
- Canonical-LF SHA-256: `30E6D70C25CC06C1AB4EC3807136483F0369A12F5F5AC0A11CA91D42674B1CB3`.
- Install independently on Social and Directory only after the exact revision passes the single standard Rafter scan and isolated WordPress acceptance. It provides local private inventory/metrics/jobs/audit/editorial tables, safe same-host technical monitoring, verified-data opportunities, bounded schedules/budgets/retention, admin controls, client owner scope, core/news sitemap support, and fail-closed Search Console/IndexNow adapters.
- It does not change pricing, checkout, orders, subscriptions, public content, URLs, redirects, robots/noindex, account identity, or customer CMS data. It does not use Google's restricted Indexing API or automate Money Robot backlinks.
- Server-only optional constants: `BDS_SEO_GSC_PROPERTY`, either `BDS_SEO_GSC_ACCESS_TOKEN` or the refresh-token trio, `BDS_SEO_INDEXNOW_KEY`, and `BDS_SEO_INDEXNOW_KEY_LOCATION`. Never add them to Git or frontend JavaScript. `BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT` defaults off.
- Staging-only helper: `bds-000-staging-seo-manager-acceptance-mu.php` `0.1.2`, canonical-LF SHA-256 `EC79B7808CCF196AFD72CCE686EDCD0B6A1D758C4625247D144968F41D73E49B`. It belongs only on `staging-branddad-social.stackstaging.com`, invokes no provider/worker/gateway, verifies the administrator action hook without invoking it, cleans exact fixtures, and must never enter production.
- Rollback: pause crawl/providers, remove the additive core, restore the database backup only if rollback policy requires removal of new private tables; never delete customer/order/subscription/lifecycle data. Removing the helper after acceptance requires no customer-data rollback.
- Production rollout evidence: core `0.1.2` was deployed independently to Social and Directory from exact commit `f2aab36b6048ffc6ed4b736a263d8db6f8aa72e4`. Stackstaging passed 15/15 exact-host acceptance checks and standard Rafter scan `26cca142-8eca-4beb-a117-473979551fc3` returned zero errors. The helper remains staging-only. Live administrator activation discovered 103 Social URLs and 111 Directory URLs; the first bounded worker completed 10 Social checks and brought Directory to 11 checked URLs without any configured paid provider call.

