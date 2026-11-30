# BrandDad production checklist

## Public/mobile finalization

- [x] Keep Social's protected navigation links intact while fixing the mobile `details` panel: exact additive guard is live, closed/open states pass at 320/375/390/430, every visible menu target is at least 44 pixels high, and no horizontal overflow or AI-widget overlap remains.

- [x] Implement and locally verify an owner-only print-ready Smart Profile media kit using approved public listing facts and bounded Directory aggregate activity only.
- [!] Keep Smart Profile `0.5.0` undeployed until the final Rafter scan and hosted owner A/B, anonymous, disabled/draft, cache, print, and 320/390/430 mobile acceptance pass.
- [x] Stage a reviewed self-hosted Smart Profile QR encoder and browser renderer; exact assets are pinned in `ASSET_SHA256SUMS.txt`, profile URLs stay on-device, and no third-party QR service is called.
- [ ] Before production activation, pass the final standard Rafter scan plus staging network inspection, real Android/iOS camera scans, responsive checks, and rollback verification for the Smart Profile QR.
- [x] Stage a default-off social analytics core with dedicated-key encrypted token envelopes, exact owner/listing authorization, individual public metric consent, disconnect/deletion, bounded retention, and separate-platform Smart Profile media-kit projection.
- [ ] Keep every social provider adapter and public Connect action unavailable until current official OAuth scopes/credentials, platform review, rate/cost ceilings, and real hosted connect/refresh/metric/revoke/delete acceptance pass.
- [x] Stage default-off creator profiles and public discovery on existing Directorist listings with explicit opt-in, owner authorization, bounded fields/filters, privacy-safe social proof, confirmed deletion, and no duplicate billing or listing ledger.
- [ ] Before creator discovery is enabled publicly, pass the final Rafter scan and staging owner A/B, anonymous, opt-in/out, stale edit, delete, pagination/filter, featured-entitlement, mobile, and rollback acceptance.
- [x] Stage one local administrator-only control-plane contract for each separate WordPress install with private readiness, deny-only revisioned pause switches, bounded audit/aggregate data, and no unsafe generic retry.
- [x] Add an owner-scoped AI retry policy that distinguishes active work, pre-provider repair, explicit provider backoff, payment resolution, and manual reconciliation without scheduling a replay.
- [x] Build and checksum-pin an exact-host, one-time staging helper that proves retry dispositions, changed-key duplicate denial, owner isolation, exact cleanup, and no provider/payment/credit action.
- [ ] Before deploying control-plane or retry-policy changes, pass the final Rafter scan and hosted Social+Directory administrator/ordinary-user/nonce/oversize/stale/concurrent/pause/resume/aggregate/AI-state/rollback acceptance.
- [x] Stage a default-off private AI Video Jobs foundation with owner isolation, bounded creative briefs, HTTPS source references without fetch, HMAC idempotency, server-only entitlement/provider selection, cost ceilings, uncertain-result review, and explicit metering confirmation.
- [x] Stage a default-off private Video Editor project/timeline metadata core with fixed shallow schemas, current-owner media authorization, HMAC idempotency, 100-project storage cap, optimistic revisions, and confirmed deletion; it performs no upload, render, auto-clip, export, or publish action.
- [ ] Keep Video Studio checkout and customer UI unavailable until the final scan, licensed provider/rights/cost approval, reservation/provider/callback/delivery adapters, real sandbox job/failure/metering/deletion acceptance, and rollback pass.
- [x] Define separate external ticket, free RSVP, and paid Stripe Connect admission paths with organizer authorization, private attendees, capacity/idempotency, ticket security, refunds/disputes, payout, tax, and retention gates.
- [x] Confirm the authoritative Directorist Event schema read-only: Events type `162`, native Ticket Purchase URL input `custom-url`, plus native availability/price/type fields. Do not create a duplicate URL field.
- [x] Implement default-off external Event CTA `0.1.0` using only the native `custom-url`, exact Event association, external HTTPS validation, duplicate suppression, disclosure, and mobile-safe local styling; no fetch, checkout, payment, or ticket inventory.
- [ ] Stage one real owner-authorized Event fixture containing `custom-url`, prove Events-type association and an escaped HTTPS external-provider CTA, then test rollback. Free RSVP follows; paid ticketing remains off until Connect/fees/policies/test lifecycle are approved.
- [x] Implement default-off account-required Free RSVP core `0.2.0`: authoritative fail-closed Directorist Event adapter, owner optimistic configuration, coarse public availability, explicit event-operations consent, HMAC idempotency, one active RSVP/account/event, event-locked capacity, customer list/cancel, private owner attendee list, and replay-safe check-in.
- [x] Keep guest RSVP, transactional email, export, QR, staff delegation, waitlist, retention deletion, event-cancellation automation, payments, orders, and payouts out of the core.
- [x] Implement the authoritative Directorist Event eligibility adapter from verified runtime data with exact ID/slug and taxonomy/meta agreement.
- [ ] Run final standard Rafter; then stage owner A/B, attendee A/B, nonce/auth, 8 KB bound, rate, last-seat race, persistence failure, cancel/rebook, checked-in cancellation denial, privacy/cache, 320/375/390/430, accessibility, logs, and rollback tests before enabling.
- [x] Reproduce the specialized-section location bug: `all-listings` retains the landing gate after valid `in_loc`, while the existing `search-result` path renders Directorist archive output.
- [x] Implement default-off same-origin section-results router `0.1.0` with exact section/location allowlists, optional bounded keyword/category/referral preservation, no writes/fetches, and focused tests.
- [x] Include router `0.1.0` in the exact final standard Rafter revision; scan `5b226d14-5416-4063-a49c-335c4a12eb22` returned 0 errors.
- [ ] Upload the unchanged router, enable only its reviewed constant through a backed-up host configuration, then prove Events/Jobs/Classifieds location-only, keyword, empty, back/forward, and 320/375/390/430 mobile behavior before retaining production activation.

- [x] Crawl real internal destinations from ten core Social/Directory entry pages: 192/192 pass, with no unexpected final host.
- [x] Verify the primary BrandDad.co, HostTech, and WhatsApp external calls to action return HTTP 200.
- [x] Verify one authoritative cart form and product ID on AI Website Improvement Plan, four bounded submission services, and AI Social Growth without adding anything to a cart.
- [x] Stage and behavior-test exact product-page CTA labels for the four bounded submission services; prices, product IDs, checkout, and fulfillment are unchanged.
- [x] Record the earlier pre-WordPress StackProtect 401/noindex incident and support request, then complete one later bounded anonymous recovery check: Directory Home, All Categories, All Listings, and Restaurants each return HTTP 200 without challenge text, `x-stackprotect-id`, or `X-Robots-Tag`. Keep monitoring and the provider ticket open; this does not close the separate stability incident.
- [x] Verify Social at 390px: no horizontal overflow, one AI launcher, polished recommendation form, and canonical `$19.99` AI Website Improvement Plan instead of the retired `$149` speed offer.
- [x] Verify Directory at 320px and 390px: location-first discovery, one Concierge launcher, and no mixed listings before a location/category selection.
- [x] Stage and behavior-test a Directory-only mobile navigation guard that keeps Search, Account, EN, ES, and Menu inside the viewport without overwriting `bds-dir-menu-chrome`.
- [x] Deploy the additive Directory mobile navigation guard without overwriting the protected menu implementation; production serves version `0.1.0` and StartHost records the exact new file as completed.
- [x] Complete the live 320/375/390/430px matrix on Home, Categories, Businesses, Events, Jobs, Classifieds, Add Listing/Registration, and Dashboard/Sign In: 32/32 combinations have no horizontal overflow, the production guard is active, and every visible Menu control remains inside the viewport. Registration and Sign In were corrected in `0.1.1` so their desktop Add Listing control cannot push Search, Account, or Menu off screen.
- [x] Recheck Social Home, Services, Website Checker, Shop, Business Essentials, Social Growth, Lead Assistant, Local SEO, Done-for-You, and Review Appeal at 320/390/430px: no horizontal overflow, broken images, circular placeholders, visible provider branding, or gift/travel/wallet remnants. The Website Checker shares the same menu and exposes all six links after its mobile Menu control opens.
- [x] Audit all three live Shop pages and all 44 unique linked product pages: visible media and mobile structure pass; exact evidence shows retired post `53641` is counted and then CSS-hidden, causing 48 reported results but 47 rendered cards.
- [x] Stage and behavior-test a Social-only query-level exclusion for retired post `53641` without changing its record, protected one-shot `0.1.9`, live SKU `53757`, checkout, orders, or administration.
- [x] Deploy the exact already-scanned retired-product exclusion and verify 47 reported/47 rendered consistency across all Shop pages without changing the retired record, live SKU `53757`, administration, orders, or customers.

## Directory must-use consolidation gate

- [x] Inventory the production must-use layer read-only: 178 must-use plugins; 51 regular plugins (39 active, 12 inactive).
- [x] Record temporary/one-run/retired candidates and cache/language/metadata/navigation/homepage overlap groups in `BRANDDAD_DIRECTORY_MU_CONSOLIDATION_AUDIT.md`.
- [x] Leave all live files and plugin states unchanged during discovery.
- [x] Obtain local/archived source, include references, and completion behavior for each proposed retirement candidate; exact live hashes remain a separate gate.
- [x] Classify the five candidates available in local source, then reconcile with live hashes: repair matches and remains an archive candidate; live seed differs and is now a privileged-trigger blocker; engagement compatibility, language kill switch, and SMM cutover must remain.
- [x] Capture live hashes/source for the GSC verification meta and multi-city leads importer, and compare the live seed/repair hashes to reviewed source. GSC stays; repair matches; live seed does not match the archived no-op copy; exact live importer and seed both retain unsafe public privileged triggers.
- [x] Verify the public Directory homepage still emits the historical GSC verification tag; keep that plugin until an authoritative alternative verification method is proven.
- [x] Stage and behavior-test a fail-closed HTTP 410 guard for both confirmed legacy privileged GET triggers (`bds_mc_leads` and `bds_seed`); keep it undeployed until the final Rafter gate passes.
- [x] Retry the read-only live hash capture after StartHost File Manager recovered and authentication was available; four exact byte counts/SHA-256 values were recorded without saving or changing any live file.
- [ ] Stage and measure one candidate at a time with rollback, checkout, account, listing, mobile, cache, cron, and error-log checks.
- [ ] Perform any live file move only as a separately authorized, recoverable action after backup and proof; never broad-purge the 178-file directory.
- [ ] Obtain StartHost database/PHP-worker telemetry before classifying the intermittent Directory outage as fixed.
- [ ] Run one final Rafter fast scan only after the release revision is stable; do not spend another scan on exploratory cleanup.

## Source and coordination

- [x] Locate repo, domains, branches, worktrees, and Cursor ownership.
- [x] Create isolated Codex branch/worktree.
- [x] Preserve existing dirty worktrees and customer agreements.
- [x] Document API and Cursor handoff.

## Security and code quality

- [x] Complete secure-design/threat-model pass.
- [x] Complete the live Social Site Health read-only audit and verify both public debug-log paths are denied with HTTP 403.
- [ ] Disable production debug logging through the protected host configuration path after capturing needed diagnostics and proving rollback; retain non-public error logging only if operationally required.
- [ ] Inventory exact autoloaded option names/owners and sizes before changing any option; never bulk-delete the reported 1 MB set.
- [x] Prove every active/historical Social product configuration is virtual, then disable unused shipping: 135/135 parent records inspected; 123 explicitly virtual; all 90 child variations under the 12 variable parents explicitly virtual; Woo shipping/calculations disabled and the critical warning removed; live trial checkout remains intact.
- [ ] Resolve page-cache/slow-origin findings with host telemetry and one authoritative cache design; do not add a competing cache layer or broad purge.
- [x] Capture Directory Site Health runtime evidence: no critical item, late `directorist_gallery_import_cron`, page-cache cURL timeout, `advanced-cache.php` with `WP_CACHE` disabled, full 128 MB OPcache, full 16 MB interned-string buffer, and 79.50% hit rate; add exact evidence to StartHost ticket `898665003`.
- [x] Keep secrets out of Git/frontend/logs.
- [x] Add explicit tool/provider/host allowlists and bounded inputs/outputs.
- [x] Add local PHP lint and contract tests.
- [x] Complete Rafter code-review walk, local secret scan, and document fast-scan quota blocker.
- [ ] Run `rafter run` fast after quota resets and reconcile findings.
- [x] Build and independently verify current production-only Social and Directory archives; package-local checksums and PHP lint pass, and no staging/acceptance/repair helper is present.
- [x] Live Social exposes all 15 expected reviewed backend routes. Eleven sampled customer/admin GET routes fail closed with HTTP 401 to anonymous callers, while the public sales catalog returns HTTP 200.
- [ ] Test cross-account denial, CSRF/nonce, replay, rate-limit, and provider-outage cases in WordPress.
- [x] Add a verified-only provider-cost ledger with no public write route and explicit incomplete-coverage reporting.
- [x] Reject negative and fractional provider costs before WordPress integer normalization.
- [x] Exercise provider-cost validation, replay, privacy, admin denial, and contribution deltas in isolated WordPress staging.
- [ ] Reconcile provider/processor/invoice costs and prove contribution totals against accounting records before displaying a margin as complete.

## Deployment

- [x] Restrict the Social Sales Assistant Suite to `https://branddad.social`, migrate the live MU plugin to the owned white-label Suite URL, and verify the live launcher loads it.
- [x] Restrict the Directory Concierge Suite to `https://directory.branddad.social`, migrate Directory Experience to `0.68.15`, and verify fresh public surfaces contain the Suite ID with no superseded Agent ID.
- [x] Recover the Directory Experience main file from the post-migration one-line response corruption; verify hosted PHP source, valid REST JSON, and full HTTP 200 HTML across Home, categories, restaurants, events, jobs, and add-listing routes.
- [x] Preserve exact pre-migration Social and Directory plugin rollback copies before the Suite URL changes.
- [x] Verify the protected File Manager path and both live WordPress roots read-only.
- [x] Create an isolated hosted staging document root and separate database.
- [x] Upload the checksum-reviewed Social package to staging without changing production files.
- [x] Complete the isolated WordPress administrator setup and verify staging REST activation.
- [x] Verify public catalog access and anonymous denial on private customer/admin routes.
- [x] Safely clone and activate WooCommerce, WooCommerce Stripe Gateway, and Subscriptions for WooCommerce on isolated staging.
- [x] Prepare and review an exact-host staging-only Business Essentials product fixture with fixed price/trial metadata and no payment/customer mutation.
- [x] Create the approved staging-only Business Essentials Woo product fixture and verify its canonical catalog mapping, hidden visibility, disposable cart behavior, and absence of payment methods.
- [ ] Capture authenticated checkout/database evidence for exact seven-day trial metadata, then configure Stripe test mode before payment lifecycle acceptance testing.
- [x] Run the reviewed synthetic subscription-lifecycle harness on isolated staging; 36/36 trial/grant/replay/renewal/revocation/cancellation/failure/cleanup checks pass.
- [x] Create and verify hidden staging-only fixtures/mappings for AI Studio Starter, AI Local SEO, AI Lead Assistant, and AI Social Growth.
- [ ] Install or safely clone Directorist on staging before Directory ownership/claim/free-AI acceptance testing.
- [x] Use the valid-TLS StartHost temporary staging hostname for acceptance tests; custom-hostname TLS remains an optional DNS/CDN follow-up.
- [x] Execute the approved protected File Manager staging deployment procedure with exact folder selection, reviewed local files, completed upload evidence, hosted acceptance, and production-route isolation. SSH remains a reliability improvement.
- [x] Document exact per-host artifacts, fail-closed switches, checksums/rollback requirements, and acceptance evidence in `BRANDDAD_DEPLOYMENT_MANIFEST.md`.
- [ ] Back up exact MU files and database tables/options before deployment.
- [ ] Configure server-only provisioning key, execution key, and account-link secret.
- [ ] Connect and test the fail-closed source email-verification filter on both hosts.
- [x] Deploy reviewed backend changes to isolated staging/QA first without overwriting production or Cursor-owned public files.
- [ ] Verify rollback by restoring prior MU files.
- [x] Confirm current Social/Directory homepages and REST indexes return HTTP 200 with valid TLS before deployment.
- [x] Confirm the intended `/branddad/v1` routes appear on hosted staging with the documented anonymous authorization behavior.
- [ ] Complete authenticated ownership/capability/nonce behavior and provider/payment lifecycle acceptance on hosted staging before any production deployment.

## Revenue acceptance

- [x] Verify production Stripe mode read-only: official Stripe gateway enabled, test mode off; no charge/order created.
- [x] Implement and security-review an additive paid-order receipt download with exact owner/admin, paid-state, order-bound nonce, minimized fields, and no write/provider/dependency surface.
- [ ] Upload the exact receipt candidate to isolated staging and prove paid owner/admin success plus foreign owner, unpaid order, invalid nonce, and logged-out denial before production activation.
- [ ] Deploy the same checksum-pinned receipt bytes to Social, verify public checkout/account health, and complete one authorized paid-order download acceptance without creating a test charge.

- [x] Align the Business Essentials catalog, Woo order, trial, consented Directory bridge, and lifecycle identities on the exact `ai-business-essentials` slug; reject the obsolete prefixed identity.
- [x] AI Business Essentials product exists at $29.99/month with exact seven-day trial terms; live product and checkout UI verified without submitting payment.
- [x] Verify isolated anonymous live checkout presentation for the four launch subscriptions and four bounded one-time submission services; all eight show the correct product identity, price/renewal, billing form, and Place order control without creating an order.
- [x] Verify Business Essentials checkout at 390px and 320px with no horizontal overflow and usable billing, order review, and Place order controls.
- [ ] Restore the isolated staging storefront from WooCommerce Coming soon to a private/testable checkout state before using it for payment-lifecycle acceptance; do not expose staging publicly or substitute a production charge.
- [x] Trial runtime uses authoritative WPS start/end/status fields, a separate 25-credit ledger, and blocks full paid provisioning before renewal.
- [x] Implement exact-product classic-checkout optional free Directory consent locally; keep it unchecked, purpose-specific, no-charge, and separate from marketing permission.
- [ ] After the final scan and two-host secret setup, prove the consent UI at 320/375/390/430 and the signed bridge unchecked/checked/replay/failure paths in staging.
- [ ] Safe checkout creates one order/subscription and no duplicate charge.
- [ ] One active subscription grants exactly one FormWise plan.
- [ ] First authenticated AI job completes and deducts the correct customer allowance once.
- [ ] Renewal resets/reconciles exactly once.
- [x] Reconciliation code uses latest paid renewal and a per-paid-order allowance marker; same-cycle reactivation cannot reset credits.
- [~] Synthetic hosted acceptance proves failed-payment/on-hold revocation and stale-parent denial; real Stripe webhook acceptance remains pending.
- [~] Synthetic hosted acceptance proves cancellation revocation and trial-history preservation; real checkout/customer cancellation acceptance remains pending.
- [ ] Customer billing portal and invoice paths work.

## Directory acceptance

- [x] Public plan presentation and the checkout boundary now enforce one free basic listing with no mandatory Activation purchase: the obsolete card, comparison column, and purchase links are removed client-side; direct anonymous GET returns 302 to `/add-listing/`; crafted POST returns 303; Pro and Elite remain HTTP 200. Historical Activation orders/entitlements are untouched.
- [ ] A fresh non-admin registration, verification, listing submission, moderation, and edit journey still requires action-time account-creation confirmation.
- [ ] Cross-site handoff reuses/creates the correct account and rejects replay/wrong host.
- [x] Complete one-host hosted account-link acceptance for fixed hosts, signature/claims, replay, existing-user resolution, conflicting sessions, form safety, audit privacy, exact restoration, and production isolation.
- [ ] Complete real two-host account-link POST/consume/cookie/session acceptance after isolated Directory staging and a shared production-like secret are available.
- [ ] Verified listing receives only its own free-AI ledger.
- [ ] Featured Woo SKUs exist and only paid orders activate placements.
- [x] Featured adapter rechecks claimed ownership, paid subscription linkage, geography, capacity, renewal, failure, cancellation, expiry, and refund.
- [ ] Cursor passes selected listing + authoritative geography and staging proves all four lanes.
- [ ] Partnero free-to-paid attribution/refund/cancellation events reconcile.
- [x] Preserve the existing deployed Partnero ref bridge; do not create a duplicate attribution cookie layer.
- [x] Verify current Partnero API/event terms before emitting commission lifecycle events; `BRANDDAD_PARTNERO_INTEGRATION_AUDIT.md` documents program-scoped Bearer auth, unique transaction keys, create/delete/archive/restore semantics, signed/retried webhooks, and BrandDad's fail-closed event policy.

## Automation acceptance

- [x] Implement default-off consent-based follow-up with stop/unsubscribe and uncertain-delivery deduplication.
- [x] Exercise the exact-host no-email follow-up consent harness for eligibility, token/hash privacy, compare-and-set updates, opt-out persistence, reactivation blocking, rate bounds, exact restoration, and disabled-worker state (26/26 runtime checks passed).
- [ ] Verify sender, mail acceptance, one-click unsubscribe, conversion stop, and retries in staging before enabling.
- [x] Implement customer-owned onboarding state and first-task guidance API.
- [x] Exercise onboarding ownership isolation and optimistic version conflict in WordPress staging.
- [x] Exercise onboarding field/URL validation, active-lock denial, stale-lock recovery, and customer value-report tenant isolation in WordPress staging.
- [ ] Exercise browser-session REST nonce and paid/Directory-free onboarding access states in WordPress staging.
- [x] Sales assistant recommends only verified products and server-owned links under per-client/global cost caps in isolated hosted acceptance.
- [x] Implement private, deduplicated lead capture and verified lifecycle stage backend with separate email consent and bounded retention.
- [x] Exercise the exact-host sales-lead acceptance harness for origin/rates, validation, deduplication, consent, lifecycle, unsubscribe suppression, fixture-only retention, cleanup, state restoration, and automatic return to disabled (34/34 runtime checks passed).
- [x] Social lead form exposes mandatory privacy acknowledgment and a separate optional unchecked email-consent choice.
- [ ] Test origin/rates/deduplication/admin denial/authorized sender/unsubscribe/retention before enabling the follow-up worker.
- [ ] SEO/social/WhatsApp/video/music adapters have provider-specific permissions, costs, retries, and proof.
- [x] Implement paid-entitlement website availability checks with customer authorization, SSRF controls, bounded queues, actual counters, and no unverified alerts.
- [ ] Run authorized real-host monitor acceptance across DNS/private-IP rejection/redirect/timeout/manual/daily/plan-loss/URL-change/report cases before enabling.
- [x] Exercise the isolated exact-host monitoring harness for SSRF rejection, bounded owned-host fetch, locks, network failure, redirect, plan/URL shutdown, reporting, restoration, and tenant isolation.
- [x] Implement owner-scoped customer inquiry capture/inbox/status with explicit contact consent, spam/rate bounds, actual reports, and closed/lost retention.
- [x] Exercise the exact-host hosted inquiry acceptance harness for tenant denial, versions, rates, consent, replay, retention, reports, narrowly marked fixture cleanup, and state restoration (34/34 runtime checks passed).
- [ ] Connect Cursor's real hosted inquiry form/inbox, validate browser REST nonce and customer-facing consent copy, and verify any approved notification delivery before enabling production capture.
- [x] Monthly reports distinguish generated, approved, submitted, published, and measured outcomes; only completed AI jobs count as generated, and later stages remain explicitly unavailable until authoritative events exist.
- [x] Monthly AI report counts actual job states/completions and explicitly labels currently unavailable outcome metrics.
- [x] Implement a private idempotent lifecycle ledger and admin-only gross/refund/net event aggregate.
- [x] Exercise lifecycle duplicate reuse, subscriber admin-capability denial, privacy allowlisting, and gross/refund/net aggregate deltas in WordPress staging.
- [x] Exercise real Woo partial/full refund hooks in WordPress staging with exact lifecycle/aggregate evidence and cleanup.
- [x] Exercise inclusive current-month UTC start/end boundaries in WordPress staging with exact cleanup and unchanged financial aggregates.
- [ ] Exercise the 5,000-event truncation flag in a higher-capacity isolated WordPress environment or with WP-CLI/database-fixture tooling; the shared-host HTTP attempt was safely recovered at 1,560 rows without affecting customer or financial records.

Nothing unchecked above may be described as fully operational.

## 2026-11-20 live Directory release gate

- [x] Verify the homepage at 390px uses one contained Directory Concierge, light-on-dark logo, compact navigation, organized footer, and Playa del Carmen-first nearby listings without Dubai/Chicago contamination.
- [x] Build, syntax-check, contract-test, manually security-review, secret-scan, package, hash, and re-extract Directory Experience `0.68.14`.
- [x] Upload the reviewed `0.68.14` archive into the signed-in live plugin installer.
- [x] Receive the required action-time confirmation and replace live `0.68.13` with `0.68.14`; WordPress reported success.
- [x] Verify the installed assets advertise `0.68.14`, contain the corrected total-page loop, and no longer contain the `items.length === 100` stop condition.
- [x] At 390px, complete Mexico -> Quintana Roo -> Playa del Carmen -> restaurant type and verify the resulting URL/listings stay location-scoped (36 matches; correct active filters).
- [x] Run the approved exact-homepage cache repair and confirm the clean homepage returns one index/follow robots policy with no stale noindex.
- [x] Check all 45 Directory homepage category destinations and the priority public/protected route behaviors.
- [x] Check Directory responsive behavior at 320, 390, 768, 1024, and 1440 pixels with no horizontal overflow.
- [x] Check Social responsive behavior at 320, 390, 768, 1024, and 1440 pixels with no horizontal overflow, no broken images, and one AI launcher.
- [x] Check the six priority Social sales links and all 93 same-ecosystem homepage destinations; every destination returned HTTP 200.
- [x] Repeat the location-first restaurant journey after the live update at 390px and verify 36 Playa del Carmen matches, one Concierge launcher, and no horizontal overflow.
- [ ] After separate deletion confirmation, remove only `wp-content/mu-plugins/bds-directory-home-cache-repair-mu.php` and verify the admin repair menu disappears.

## 2026-11-20 final launch-readiness audit

- [x] Recheck priority Social and Directory public routes; all returned HTTP 200.
- [x] Verify the installed Directory Experience assets and location-scoped restaurant result after release `0.68.14`.
- [x] Audit live Stripe settings read-only: gateway, payments, payouts, and webhook show enabled; no settings were changed.
- [~] Connect a safe Stripe test account and prove purchase, provisioning, renewal, refund, cancellation, and billing portal without altering existing customer billing. The blank test account and test webhooks are now connected; no financial lifecycle test has been submitted.
- [x] Reconnect WooCommerce Stripe OAuth to the existing live `BrandDadSocial` account, rebuild the live webhook configuration, and verify Stripe enabled / test mode off / live payment, payout, and webhook status enabled. No charge or order was created.
- [x] Refresh FormWise agents, app, flows, portals, and tier plans without spending credits.
- [x] Admit Business Essentials, AI Lead Assistant, AI Local SEO, and AI Social Growth groups to the existing restricted customer portal and verify provider read-back without adding members or spending credits.
- [~] Live pages are correctly separated: sampled Directory routes reference only the dedicated Concierge, Social home references only the Sales Assistant, and no sampled page references the older Directory Assistant. One-Agent Suites now exist with restrictions on and session context off; the exact Social and Directory origins are staged but not submitted. After action-time permission approval, add the origins, migrate each live iframe, test, then separately retire the older Assistant.
- [x] Reconciled and published the Sales Assistant with the verified launch catalog, current starters, ten saved accuracy/safety cases, explicit trial-billing language, and the current white-labeled BrandDad links.
- [x] Reconciled the Sales Assistant knowledge with the live `$9.99` one-case Airbnb Review Dispute Assistant offer and passed focused price, scope, and no-guarantee tests 3/3.
- [x] Obtained explicit credit approval, ran the saved ten-case suite, corrected the two initial failures, found and repaired a prompt-negation/catalog-retrieval defect before publication, and passed the final targeted trial, pricing, and prompt-injection gates.
- [~] Approved controlled FormWise executions now prove real provider output and the configured 5-credit-per-run model cost. Customer-isolation and server-proxy acceptance still remain before enabling the separate BrandDad-hosted external execution route.
- [~] Monitor Directory `all-locations` cold performance. HTTP 200 is stable, but one 18-second cold cache-bypass response and later 1.3-6.6 second responses indicate a cache/bootstrap optimization opportunity.
- [x] Inventory the connected Make organization/team/scenarios and document effective status, modules, connection health, duplicates, and missing revenue lanes without running or editing anything.
- [x] Retire both unsafe direct-Make lead intake prototypes: remove their public webhooks and datastore writes, discard five untrusted queued payloads without inspection or execution, preserve the empty datastore, and verify both scenarios are paused on-demand shells. Use the already accepted WordPress lead pipeline, retention worker, and admin inbox as the authoritative system.
- [ ] Complete and stage-test one consented lead-delivery scenario with notification/dedupe/runtime evidence before activation; preserve authoritative lead state in the reviewed backend.
- [ ] Complete video generation/render/approval/publish modules before describing Video Autopost as operational; the present scenario is a webhook-only shell.

## 2026-11-20 Social scheduler recovery gate

- [x] Audit WooCommerce Action Scheduler counts, past-due hooks, and Site Health without changing state.
- [x] Verify the deployed MU guards disable request-driven cron/async execution and bound real cron/CLI batches.
- [x] Audit StartHost Scheduled Tasks and confirm that no task currently exists.
- [x] Verify active PHP 8.4, `/usr/bin/php84`, and the exact Social WordPress root.
- [x] Document the threat model, allowlisted command, five-minute cadence, acceptance criteria, and rollback in `BRANDDAD_SCHEDULER_RECOVERY_DESIGN.md`.
- [x] Complete and verify a recoverable combined files-and-databases backup; StartHost reports `Backup job completed` and exposes Download.
- [x] Identify the pending financial-adjacent work: exactly two no-argument WP Swings recurring checks are overdue; the active subscription's next payment is 2026-12-13.
- [x] Prepare the exact StartHost task form with the reviewed command and five-minute cadence without testing or saving it.
- [x] Receive exact action-time confirmation for `/usr/bin/php84 -f /home/sites/41a/c/c0a8249376/public_html/branddad.social/wp-cron.php` every five minutes.
- [!] StartHost rejected the first approved save with `Cron failed to add` because the package remains malware-flagged; no task was created and no cron batch ran. Fresh scan `24662257` completed and reproduced six generated-cache false positives plus the historical quarantined file, so the restriction remains.
- [x] Submit the exact false-positive evidence to StartHost/20i support. Ticket `898665003` is open with Web Hosting and requests non-destructive package clearance or a safe allowlist.
- [~] StartHost replied that it cannot remove the false-positive flag and suggested ignoring the warning. That does not resolve `Cron failed to add`; request a specific scheduler unblock or provider-supported alternative before attempting the exact task again.
- [x] Document a no-extra-cost, single-runner external fallback with official provider limits, threat model, prerequisites, first-run observation, stop conditions, and rollback; no runner was enabled.
- [x] Activate the temporary single-runner GitHub Actions fallback on `main`, add a manual dispatch for controlled observation, and complete one exact production invocation. Run `44830790644` returned `http_status=200`; no StartHost runner is active.
- [ ] Reauthenticate to StartHost after support confirms clearance, then re-enter and save the exact reviewed task once.
- [x] Observe automatic recurrence: workflow `425477211` now records repeated successful `event=schedule` runs, and the latest sampled logs return `http_status=200` from the production WP-Cron endpoint.
- [x] Recheck Action Scheduler after automatic runs: 1,398 actions are complete and 19 are pending, with every visible pending action scheduled in the future. Recent subscription and WooCommerce actions show `action started via WP Cron` and `action complete via WP Cron` on 2026-11-27.
- [~] Treat GitHub as the temporary single runner, not a deterministic five-minute final scheduler: observed automatic delivery is irregular despite the five-minute cron expression. Await StartHost's repair response, then disable GitHub before activating any host task.
- [~] Recheck Site Health and Action Scheduler: the Action Scheduler queue failure cleared, while `wpseo-reindex` remains a separate scheduled-event warning. Public priority-route and checkout checks passed earlier; authoritative payment/subscription lifecycle testing remains outstanding.
- [x] Recheck authoritative WooCommerce orders and WP Swings subscriptions after the manual cron run: no new or duplicate order exists after 2026-11-13, the one active subscription remains unchanged, and its next payment remains 2026-12-13. This proves absence of an immediate billing mutation from the observed run; it does not replace a full purchase/renewal/refund/cancellation lifecycle test.
- [ ] Classify historical no-callback failures; any cleanup is a separate destructive action and must not be combined with scheduler recovery.

## 2026-11-20 Directory database stability gate

- [x] Reproduce and record the production database-connection failures without changing state.
- [x] Verify that the Directory database still exists and is below its storage allowance.
- [x] Confirm that Social remained available and that Directory later recovered without a BrandDad-side change.
- [ ] Obtain StartHost database telemetry for the incident window and a provider determination of the intermittent 200/500 pattern.
- [x] Send the precise, non-destructive StartHost incident request through the required authenticated support portal; ticket `898665003` confirms the combined update at 22:32:40 on 2026-11-20.
- [~] Immediate recovery observation passed three homepage/REST rounds plus one seven-route homepage/REST/category/location/listing/submission sample with HTTP 200 throughout; continue the window and obtain provider telemetry before stable launch classification.
- [ ] If a repair, restart, credential rotation, plugin disablement, or cache purge is proposed, back up and obtain separate approval before executing it.

## 2026-11-20 frontend deployment and cache gate

- [x] Deploy Social launch pages `0.5.24` and revenue sections `0.2.21`.
- [x] Verify fresh Social output uses BrandDad blue `#0668D8`, returns HTTP 200, keeps one H1, and has no sampled horizontal overflow.
- [x] Deploy Directory Featured `0.2.13` and QA repair `1.0.20`.
- [x] Deploy Sales Help `0.1.3` so Directory no longer renders the second sticky helper in fresh output.
- [x] Deploy QA repair `1.0.21` so fresh Events, Jobs, and Classifieds output excludes the unrelated demo refund modal.
- [x] Verify fresh uncached Events, Jobs, and Classifieds have one H1, the Directory Concierge, no Sales Help helper, and no demo refund modal.
- [x] Recheck ordinary clean URLs after the cache turnover: Events, Jobs, and Classifieds return the correct specialized title/H1 and no longer serve the obsolete wallet/category/business-home layout.
- [x] Reconfirm fresh canonical Events, Jobs, and Classifieds output by applying `nocache=1` to each final all-listings URL after redirects; all three have one Concierge, no rendered Sales Help widget, and no refund modal.
- [x] Repeat clean-URL acceptance without `nocache=1`; all three specialty routes now return HTTP 200 from the current guest-browse path with the correct page identity.
- [ ] Receive StartHost's response on ticket `898665003`, save the already reviewed five-minute scheduler if they unblock it, and observe the first bounded run before launch classification.
- [x] Add the stale clean-URL evidence and broken Edge Caching UI error to ticket `898665003`; request only a hostname-bounded provider purge or supported control repair, with explicit no-content/no-database/no-broad-cache-deletion safeguards.
- [x] Send StartHost a direct reply on ticket `898665003` with the exact PHP 8.4 cron command, all three confirmed specialty cache basenames, and explicit no-broad-purge/no-customer-data-deletion boundaries; Gmail recorded sent message `1a1fb065c1cb1df2` in the existing support thread.
- [x] Clarify to StartHost that the temporary GitHub cron fallback must not coexist with an activated host cron; sent message `1a1fb0ad5e42fe7e` asks them to repair the control but wait for BrandDad to disable the fallback before activating the host task.
- [x] Resubmit the cron, exact three-object cache, duplicate-runner, and database-telemetry requirements through StartHost's authenticated ticket UI after support stated that email replies are not accepted; portal confirmation is visible at 22:32:40 on 2026-11-20.
- [x] GitHub workflow `425477211` (`BrandDad Social wp-cron`) is active on `main` and now has repeated successful automatic `event=schedule` runs with `http_status=200`; the historical manual-only observation is superseded.
- [~] Preserve but do not deploy the off-hour-minute candidate (`2-59/5 * * * *`, local commit `58d52f0`). The current default-branch workflow now fires automatically, and exactly one runner must remain active.
- [~] Post-incident stability sample passed 15/15 HTTP requests across Social home, Directory home, and Directory REST with zero database-error bodies; keep the host database incident open until provider telemetry or a longer observation window supports closure.
- [!] A later bounded recheck found repeated no-byte timeouts on the Directory REST index and clean Events route (12 seconds, then one 20-second retry) while Home, Jobs, and Classifieds still returned HTTP 200. Stop active heavy-route probing and keep the host telemetry/root-cause gate open.
- [x] Verify the four primary Social subscription pages return HTTP 200, display the approved launch price, and expose a real WooCommerce product-ID-backed add-to-cart control.
- [x] Verify isolated anonymous cart-to-checkout handoff for Business Essentials, Lead Assistant, Local SEO, Social Growth, and all three AI Studio tiers without submitting an order or payment; all seven exact products reached Checkout with the correct cart item and Place Order control.
- [x] Verify Business Essentials Checkout displays `$29.99`, the seven-day trial disclosure, terms/privacy, and no former `$99` setup fee; financial lifecycle evidence remains separate.
- [x] Verify the free website check, Directory browse/location/plan/claim routes, anonymous Add Listing registration handoffs, and protected Dashboard sign-in handoff.
- [x] Distinguish the non-rendered `bds-sales-help` analytics selector from an actual duplicate `#bds-sales-help` widget during production acceptance.
- [x] Design, implement, PHP-lint, contract-test, manually review, and secret-scan a recoverable three-object specialty cache refresh; preserve unrelated cache files and fixed `.bak` rollback objects, and exclude the already-healthy homepage.
- [!] Do not upload the targeted refresh until mandatory `rafter run --mode fast` succeeds; the current free-scan quota remains 16/16 and paid Plus is not approved.
- [x] Push the clean Codex branch without merging and verify local/remote commit identity so the mandatory remote scan will cover the exact helper; current Rafter usage reports reset at 2026-12-23 20:03:31 UTC (3:03 PM Cancun).
- [x] Re-run the full local branch regression after adding the helper: 39 Node contracts, 39 top-level deployment PHP lints, and 4 standalone PHP tests all pass.
- [x] Observe the clean homepage cross its hard stale cutoff and regenerate automatically; verify the new early object starts at age 6 with one Concierge and no duplicate Sales Help widget.
- [x] Airbnb one-case assistant: real published FormWise output verified with synthetic facts.
- [x] Airbnb one-case assistant: isolated staging order/entitlement/job/duplicate/refund/failure-release/cleanup acceptance passed 26/26.
- [x] Airbnb one-case assistant: reconcile visible Services/product copy into Cursor's newer production launch-page source without activating checkout.
- [x] Airbnb one-case assistant: exact-product SEO description repair is linted, contract-tested, contrast-tested, secret-scanned, manually reviewed, deployed after action-time confirmation, and live-verified with exactly one correct meta description while checkout stays disabled.
- [ ] Airbnb one-case assistant: required remote Rafter fast scan clears for the exact committed revision (currently quota-blocked at 16/16).
- [ ] Airbnb one-case assistant: safe real payment, result ownership, cancellation/refund, and reconciliation lifecycle passes before enabling checkout.
## 2026-11-27 canonical AI website-plan catalog gate

- [x] Deploy canonical website-plan offer `0.1.2` and services catalog `1.3.1`.
- [x] Hide legacy product `53082` without deleting historical records.
- [x] Keep product `53645` as the only public buy path.
- [x] Verify Shop renders exactly one AI Website Improvement Plan card.
- [x] Verify the old product URL redirects to the canonical product.
- [x] Deploy frontend polish `1.0.6` so Services uses the canonical catalog URL.
- [x] Verify Services has one visible H1, no visible provider branding, and no retired product link.
- [x] Verify desktop, 390px, and 320px layouts have no horizontal overflow.
- [x] Verify the canonical mobile product retains title, price, and purchase action.
- [x] Verify no cart, order, payment, subscription, or customer state was created or changed.
- [!] Required remote Rafter fast review is still blocked by the 16/16 quota; paid Plus was not authorized or used.

## Launch-before-Rafter catalog safeguard

- [x] Confirm by anonymous production inspection that the direct-payment exposure is limited to the quote-only Done-for-You, Complete AI, and commissioned-music product family; the verified self-service AI products are separate.
- [x] Confirm by read-only WooCommerce inspection that no active subscription uses a guarded quote-only product. The active `BrandDad AI — Starter` subscription is outside this product family.
- [x] In one reversible native WooCommerce catalog operation, mark only the exact quote-only products below unavailable for direct purchase. Preserve their pages, prices, descriptions, historical orders, and customer records.
  - `done-for-you-ai-management`
  - `complete-ai-starter`
  - `complete-ai-growth`
  - `complete-ai-pro`
  - `music-original-single`
  - `music-premium-single`
  - `music-ep-3`
  - `music-album-6`
  - `music-album-12`
  - `music-monthly-partnership`
- [x] After the native catalog safeguard, verify anonymously that standard add-to-cart, PayPal, and Venmo controls are absent on every exact product while the written-scope/contact path remains available. Nine standard templates display `Out of stock`; the custom Done-for-You page remains contact/quote-first and renders no cart form.
- [x] Do not alter AI Business Essentials, AI Studio, AI Local SEO, AI Lead Assistant, AI Social Growth, BrandDad AI Starter, existing subscriptions, or historical commerce records. Anonymous rechecks confirmed AI Local SEO, AI Lead Assistant, and AI Social Growth still render their live cart forms.
- [x] Keep the staged code-level quote guard undeployed until its exact committed revision passes the mandatory Rafter gate. The native catalog safeguard is the reversible pre-reset launch control, not a substitute for the final reviewed code guard.
- [x] Recheck the public Sales Assistant catalog after the native stock safeguard. It still reports the ten out-of-stock quote-only products as `for_sale`, confirming the deployed catalog checks price/status but not stock.
- [x] Stage Sales Assistant API `0.1.4` with an authoritative WooCommerce `is_in_stock()` requirement, a behavior test, refreshed checksum, API contract, secure design, and local API/LLM review. The full local regression passes 49 Node contracts, 15 PHP behavior tests, and 56 deployment PHP lints.
- [!] Do not deploy Sales Assistant API `0.1.4` until the mandatory Rafter fast scan can review the exact revision. The live quote-only pages remain non-purchasable through the native catalog safeguard, but the assistant catalog can still describe them until this presentation/grounding correction is deployed.

## 2026-11-27 Social header and white-label gate

- [x] Deploy frontend polish `1.0.7` and remove the checker-only duplicate mobile menu without changing the checker form or shared site navigation.
- [x] Verify one 390px checker menu exposes Services, Get Featured, Account, Contact, and List my business free.
- [x] Verify Checker and Services each have one visible H1, no broken images, no horizontal overflow, and no visible provider branding.
- [x] Deploy customer surfaces `0.2.11` with provider-neutral owner-inspection wording while preserving fail-closed key and flag checks.
- [x] Verify the signed-in Account Hub shows AI execution/provisioning labels and no visible `FormWise` text.
- [x] Verify the six priority Social surfaces used in this release return HTTP 200 and that no transactional or provider state changed.

## 2026-11-27 Directory facet heading gate

- [x] Deploy Facet Browse `1.1.4` to the Directory production MU-plugin directory and restore file permission `444`.
- [x] Verify the live component reports version `1.1.4`.
- [x] Verify Playa del Carmen Food & Beverage results have exactly one visible location-aware H1 and visible local listings.
- [x] Verify the Food & Beverage city gate has exactly one visible H1 and zero visible listings before a city is chosen.
- [x] Verify both flows at 390x844 with no horizontal overflow, no broken images, and one Directory Concierge.
- [x] Verify no public FormWise provider name appears on the sampled result flow.
- [!] Remote Rafter fast scan was attempted but remains quota-blocked at 16/16; local secrets and manual OWASP review are clean.

## 2026-11-28 Shop path and fulfillment integrity gate

- [x] Trace the three human specialty Shop misroutes to the protected one-shot output rewrite without editing the protected file.
- [x] Add an exact-record outer integrity pass that restores Times Square, IMDb Profile Creation, and Press Release Distribution to their own product paths.
- [x] Expand the exact quote-only guard for management promotion, audience, and unverified AI Ads products while preserving approved staff-created quote orders.
- [x] Require confirmed Woo paid state and one atomic claim before consultation or Complete Business Fix creates a staff task.
- [x] Pass 49 Node tests, 16 PHP tests, 63 PHP lints, checksum verification, diff checks, local secret scanning, and manual OWASP review.
- [!] Do not deploy the three production modules until `rafter run --mode fast` passes for the exact revision. Current attempt is blocked at 16/16; paid Plus is not authorized.

## 2026-11-28 Approved frontend integrity deployment

- [x] Deploy Social homepage anchor repair `0.1.1` without editing protected launch, catalog, navigation, revenue, or checkout modules.
- [x] Deploy Social specialty-card integrity `0.1.1`; verify the exact three human-service cards route to a clean inquiry URL and expose matching visible/accessibility labels.
- [x] Deploy Directory Featured copy polish `0.1.1` and run the existing homepage-only cache repair; verify the stale internal fulfillment/checkout wording is absent from fresh anonymous output.
- [x] Verify Social Shop and Directory Home at 390x844; retain the compact navigation and usable one-column/location-first layouts.
- [x] Restore StartHost File Manager to Social `/public_html/branddad.social/wp-content/mu-plugins`.
- [x] Pass 49 Node contract files, 20 PHP behavior tests, 67 deployment PHP lints, release checksum verification, and `git diff --check`.
- [x] Preserve all products, prices, carts, orders, payments, refunds, subscriptions, customers, provider assets, and JustAnotherPanel state.

## 2026-11-28 Bounded operational recheck

- [x] Confirm ticket `898665003` still awaits staff; do not send a duplicate reply without material new evidence and action-time confirmation.
- [x] Confirm StartHost still shows the package malware flag and zero saved Scheduled Tasks; keep GitHub as the only runner.
- [x] Confirm the latest scheduled GitHub cron run completed with HTTP 200; retain a watch item for the earlier transient HTTP 401.
- [x] Stop Directory probing after the homepage and Events route again exceeded the 12-second bound; keep the provider telemetry/root-cause gate open.
- [x] Refresh the FormWise API page and correct the stale status: `BrandDad Social WP execution` reports use on 23 November, but remains over-privileged and is not verified as the installed production credential.
- [!] FormWise's current new-key UI exposes only a name and optional knowledgebase restriction; it does not expose endpoint-level scope controls. Do not create a broad replacement and label it least privilege.
- [ ] Obtain a provider-supported scoped-key path, then create a dedicated key limited to `agents:execute`, `flows:execute`, and `apps:execute`; install it as `BDS_FORMWISE_EXECUTION_KEY` through a rollback-safe server-secret handoff, run one bounded no-credit/readiness check and one approved semantic execution, then verify that key's usage timestamp.
- [ ] Separately create a provisioning key limited to `end_users:read` and `end_users:write`; install it as `BDS_FORMWISE_PROVISIONING_KEY` only after safe subscription lifecycle acceptance is ready. Never reuse the execution key for provisioning.
- [x] Send the authorized 28 November timeout/scheduler/malware evidence to StartHost ticket `898665003`; verify the message at 19:07:44 and leave the ticket open for staff.

## 2026-11-28 Social Sales Assistant restore gate

- [x] Reproduce the missing-chat regression in raw production HTML and at 390x844.
- [x] Confirm the approved white-label Sales Assistant Suite and existing launcher/dialog remain present.
- [x] Prepare one additive exact-target restore with no duplicate launcher and no commerce/customer changes.
- [x] Pass PHP syntax, 13 focused restore checks, 49 Node contracts, 21 PHP behavior tests, 62 deployment PHP lints, release checksums, existing frontend regression, secure design, and manual review.
- [!] Do not deploy until the exact revision passes `rafter run --mode fast`; quota is 16/16 and paid Plus is not authorized.
- [ ] After the gate passes, deploy with rollback, then verify desktop and 320/375/390/430 px: one launcher, one dialog, visible chat, correct Directory-independent assistant identity, no provider branding, readable light-on-dark contrast, preserved contact links, and no horizontal overflow.

## 2026-11-30 Directory Concierge restore gate

- [x] Reproduce the blank live Concierge: correct launcher/dialog, exactly one visible iframe, empty source/document after five seconds.
- [x] Verify the existing origin-restricted white-label Directory Concierge Suite returns HTTP 200 with the correct title.
- [x] Implement one Directory-host-only additive repair that reuses the exact deferred iframe, pins the Suite URL, grants only clipboard access, and adds no duplicate UI or commerce/customer behavior.
- [x] Pass PHP syntax, focused fixed-host/URL/frame/sandbox/resource/commerce checks, secure design, and manual web-app review.
- [x] Reuse the exact final fast-scan pass for the unchanged candidate; do not spend another standard credit or run paid Plus.
- [x] Deploy the additive restore to Directory production and verify one launcher/dialog, one populated white-label Suite iframe at the fixed owned origin, no duplicate UI, and compatibility with the already-passed 320/375/390/430 dialog containment matrix.
- [x] Verify no message, provider execution, credit, lead, order, payment, subscription, or customer record was created during acceptance.

## 2026-11-29 Directory future-device routing gate

- [x] Design an administrator-only stable `/t/{opaque-token}/` route that reuses enabled published Smart Profiles and gives public tokens no management authority.
- [x] Implement exact create, reassign/reactivate, lost-device deactivate, uniform 404, bounded audit, aggregate tap, dedupe, and rate-cap behavior without a supplier or external fetch.
- [x] Add focused lifecycle/privacy/security behavior tests, manual secure-design evidence, manual OWASP review, shared contracts, and canonical checksum.
- [x] Add the exact `001-bds-directory-device-router-mu.php` candidate to the one final standard scan manifest.
- [!] Keep the candidate undeployed until the final Rafter fast pass and rollback-safe Directory staging acceptance.
- [ ] After the scan, prove active/inactive/reassigned/invalid token behavior, owner A/B isolation, aggregate tap bounds, mobile redirect, error logs, and rollback on Directory staging.
- [ ] Keep NFC/QR hardware off sale until a supplier/contract, compatible physical samples, encoding procedure, landed cost, returns, replacement workflow, and one fulfilled test order are separately approved and verified.

## 2026-11-30 SEO Intelligence release gate

- [x] Audit existing SEO, sitemap, monitoring, analytics, product, provider, and two-install boundaries.
- [x] Complete secure design, API contract, private schema, authz, SSRF controls, budgets, queues, schedules, retention, and reversible pause controls.
- [x] Implement fail-closed Search Console, URL Inspection, sitemap-status/optional-submit, and IndexNow adapters without the restricted Google Indexing API.
- [x] Implement verified-data opportunity logic, editorial fingerprints, local link graph, client owner scope, entitlement checks, and recurring bounded monitoring.
- [x] Pin core and staging helper canonical-LF checksums; exclude the helper from production manifest.
- [x] Run the final standard Rafter scan on exact operational commit `f2aab36b6048ffc6ed4b736a263d8db6f8aa72e4`: scan `26cca142-8eca-4beb-a117-473979551fc3`, zero errors; paid Plus was not used.
- [x] Upload exact core + helper to isolated Social staging and record the boolean acceptance report, REST authz, private tables, registered administrator action hook, news sitemap, normal site smoke, and exact rollback boundary: 15/15 pass, no errors.
- [x] Configure no provider during structural acceptance; the exact helper proved zero provider call and zero credential/charge.
- [x] After acceptance, deploy core only to Social and Directory independently and verify each local public/private boundary. Administrators access the dashboard at Tools → BrandDad SEO.
- [x] Activate bounded local inventory on both production installs: Social 103 discovered/10 checked; Directory 111 tracked/11 checked. Leave paid providers fail closed.
- [ ] Verify Search Console property/OAuth and IndexNow ownership before enabling provider calls; verify WarpIndex/Ranklytics documentation before adding their adapters.
- [ ] Keep automatic remote customer-site fixes disabled until a separately reviewed scoped/revocable CMS connector and rollback acceptance exist.
