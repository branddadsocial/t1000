# BrandDad master task ledger

Authoritative recovery date: 2026-11-29. This ledger records verified state, not intended marketing claims. It supplements the existing progress, blocker, test, contract, catalog, entitlement, and production-checklist files; it does not replace their evidence.

## Status vocabulary

- **COMPLETE AND VERIFIED** — implemented and supported by recorded test or live acceptance evidence.
- **IMPLEMENTED BUT NOT VERIFIED** — code or provider asset exists, but required runtime or end-to-end proof is missing.
- **IN PROGRESS** — active work with a defined next action.
- **BROKEN** — a verified regression or unavailable customer journey.
- **MISSING** — no authoritative implementation was found.
- **BLOCKED BY EXTERNAL ACCESS** — safe progress requires a provider, credential, approval, quota reset, or hosting action outside the repository.

## P0 — Recover and stabilize the existing business

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P0-01 | Preserve Social and Directory as separate WordPress installs | COMPLETE AND VERIFIED | Existing production and repository audit; same-email membership remains the account story | Reject any proposal that merges databases or billing authorities |
| P0-02 | Preserve protected live modules and Cursor work | COMPLETE AND VERIFIED | Protected module versions and dirty Cursor files inventoried; no overwrite performed | Commit only explicitly selected files |
| P0-03 | Social public conversion surfaces and mobile navigation | COMPLETE AND VERIFIED | 192 internal destinations plus a fresh Home/Services/Checker/Shop/core-product matrix. Additive Social-only menu guard `0.1.0` is live without replacing protected nav `0.1.11`; closed/open behavior passes at 320/375/390/430 with 44-pixel controls, no overflow, no duplicate assistant, and no provider branding or subject leakage. | Recheck only after a related deployment |
| P0-04 | Directory public navigation and location-first discovery | COMPLETE AND VERIFIED | Scanned router `0.1.0` is live behind the backed-up host constant. Events, Jobs, and Classifieds preserve `in_loc=13445` into `/search-result/`; business browsing and specialized no-location gates remain unchanged. A separate additive preloader release prevents already-rendered results from remaining hidden when the browser load event stalls. All three specialized routes pass 320/375/390/430 checks with the correct type/location, logo, menu, Concierge, no preloader, and no horizontal overflow. | Recheck only after a Directorist, location, preloader, or navigation change |
| P0-05 | Directory host/database/PHP-worker stability | BROKEN | Repeated zero-byte timeouts, intermittent database errors, full OPcache/interned strings; StartHost ticket 898665003 open | Await provider telemetry; do not load-test production |
| P0-06 | StartHost scheduler and PHP-mail restriction | BLOCKED BY EXTERNAL ACCESS | Panel has no host cron; provider false-positive flag remains; support ticket open | Keep the single GitHub fallback; disable it before any host cron activation |
| P0-07 | Social staging storefront | IMPLEMENTED BUT NOT VERIFIED | Exact hosted-source comparison proves `bds-000-staging-admin-storefront-access-mu.php` `0.1.0` is already installed unchanged on isolated staging and matches local SHA-256 `43C519BDAB9DF5EEA6E3158A34B8284446529AD3C76EC6F04EC3AAC9CFFBBF11`. The browser login path still presents a safety interstitial that must not be bypassed. | Prove anonymous/customer denial plus administrator cart/checkout through a valid-TLS authenticated staging path without changing stored visibility |
| P0-08 | Final security release gate | COMPLETE AND VERIFIED FOR EXACT FROZEN REVISION | Final standard scan `5b226d14-5416-4063-a49c-335c4a12eb22` reviewed exact code commit `e2b669009d546c0b602ce2814293c03e8918b8bf`: 0 errors, 3 traced centralized-nonce false-positive warnings, and 2 traced non-applicable notes; Plus was not used | Re-scan only if a security-surface deployable changes after that frozen revision |
| P0-09 | Directory legacy privileged trigger guards | COMPLETE AND VERIFIED | Exact scanned guard `0.2.0` is live unchanged from commit `e2b669009d546c0b602ce2814293c03e8918b8bf`; focused behavior tests pass. The guard denies only the two retired privileged trigger keys before their historical callbacks. | Recheck ordinary routes and error logs after related importer or initialization changes; never invoke the retired triggers for testing |
| P0-10 | Social Sales Assistant visible chat restore | COMPLETE AND VERIFIED | Additive scanned restore is live; one launcher/dialog and approved white-label Suite iframe pass desktop and narrow-device acceptance with no duplicate UI | Recheck only after a related assistant or presentation deployment |
| P0-11 | Public SEO integrity repair | COMPLETE AND VERIFIED | Live Home, Services, and sampled product each expose one canonical, one meta description, and one visible H1 | Recheck after theme/SEO-plugin output changes |
| P0-12 | Quote-only purchase guard and catalog grounding | COMPLETE AND VERIFIED FOR PUBLIC GUARD | Live quote-first products expose written-scope/contact actions; approved engagement/audience upgrades remain purchasable; historical orders unchanged | Complete separate Stripe test-mode lifecycle before calling payment fulfillment end-to-end accepted |
| P0-13 | Directory public anonymous access / StackProtect | RECOVERED — MONITORING | On 2026-11-30 a later bounded anonymous recheck returned HTTP 200 for Home, All Categories, All Listings, and Restaurants, with no StackProtect challenge text, `x-stackprotect-id`, or `X-Robots-Tag`. The earlier 401/noindex incident and support request remain recorded. | Keep ticket `898665003` open for the provider finding and monitor ordinary public/crawler paths; do not weaken WAF protections or conflate this recovery with the still-open host/database stability incident |
| P0-14 | Social Shop product count and pagination | COMPLETE AND VERIFIED | Live Shop now reports and renders 47 public products across its three pages; live SKU `53757`, administration, and historical orders remain intact | Recheck after any product-publication or catalog-query change |
| P0-15 | Directory Concierge visible conversation restore | COMPLETE AND VERIFIED | Additive scanned restore is live; fresh uncached production opens one existing dialog with the approved Directory-only Suite at the fixed owned origin and no duplicate UI. Existing mobile containment matrix remains applicable because only the deferred source changed. | Recheck after any Concierge, iframe, cache, or navigation-layer change |

## P1 — Payments, provisioning, and fulfillment

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P1-01 | Authoritative catalog, prices, and entitlements | COMPLETE AND VERIFIED | Product catalog and entitlement files; live product/card/cart audit | Keep one product, one name, and one buy path |
| P1-02 | Stripe/Woo live connection | IMPLEMENTED BUT NOT VERIFIED | Read-only production settings confirm the official Stripe gateway is enabled and production test mode is off; no charge was made. The local Woo webhook list contains no active generic webhook, while Stripe-dashboard delivery remains an owner/provider surface. | Verify Stripe Dashboard webhook delivery and use a separate test-mode environment; do not turn production test mode on or substitute a live charge |
| P1-03 | Business Essentials full payment lifecycle | CART/CHECKOUT + HOSTED SYNTHETIC LIFECYCLE VERIFIED; REAL STRIPE TEST PENDING | Live product `53760` reaches a non-empty cart. Checkout renders account flow, seven-day trial, Stripe, privacy, terms, and Place Order. Hosted no-gateway subscription lifecycle passes 41/41 and refund acceptance passes 30/30. Production Stripe is live and its test-mode switch is off. | Configure Stripe test mode only on isolated staging, then perform one test purchase through fulfillment, renewal simulation, refund, cancel, and portal; do not substitute a live charge |
| P1-04 | One-time AI service paid-task boundary | COMPLETE AND VERIFIED IN ISOLATED STAGING | Hosted no-gateway acceptance `0.1.1` passes 18/18: unpaid order creates no task, first confirmed payment creates exactly one task, and replayed payment notifications create no duplicate. Woo refund acceptance separately passes 30/30. | Keep live checkout/customer orders untouched until the separately authorized Stripe test-mode lifecycle |
| P1-05 | Staff-delivered service onboarding tasks | COMPLETE AND VERIFIED IN ISOLATED STAGING | Version 0.3.0 stages 17 exact catalog services with fixed intake/delivery boundaries and exact-product checks. Hosted paid-fulfillment acceptance passes 18/18, including the accepted-quote Done-for-You admin-order path. | Preserve quote-first public offers; use an admin-created payable order only after a written scope is accepted |
| P1-06 | Seven-day trial and free Directory membership link | IMPLEMENTED BUT NOT VERIFIED | Trial fields, fail-closed bridge, and an exact-product optional unchecked consent UI passed the final frozen standard scan; both host configs correctly omit an unapproved shared secret and the authoritative email-verification signal remains fail-closed. | Configure one authorized 32+ byte shared secret outside Git only after an authoritative email-verification source is selected; then test unchecked/checked/replay/failure behavior on two isolated hosts |
| P1-07 | Customer billing portal/receipts | COMPLETE AND VERIFIED FOR RECEIPTS; STATUTORY INVOICING SEPARATE | Exact receipt SHA-256 `48C2513354C33C39EBC9B8DA429174BC54BB75CCE0B786B22B995143AC7A2FB9` passed isolated hosted acceptance 17/17: paid owner and shop manager allowed; foreign owner, unpaid owner, invalid nonce, and logged-out denied; synthetic fixtures and temporary capability cleaned. The identical bytes are live on Social. Production anonymous invalid receipt returns 404 and Home/Services/Shop/Cart/API smoke passed. No gateway, charge, or customer order was used. | Verify the owner-facing download once the next genuine paid order exists; choose an accounting provider separately if jurisdiction-specific tax invoices are required |

## P2 — AI execution and customer value

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P2-01 | White-label FormWise Sales and Directory assistants | COMPLETE AND VERIFIED FOR PUBLIC EMBEDS | Both additive scanned restores are live; Social and Directory each expose exactly one correct white-label Suite inside the existing site-specific dialog without duplicate UI | Real customer execution remains governed separately by credentials, entitlements, metering, and approved semantic acceptance |
| P2-02 | FormWise execution credential separation | BLOCKED BY EXTERNAL ACCESS | Provider UI exposes broad access without endpoint scopes | Obtain provider-supported execution-only and provisioning-only credential method |
| P2-03 | Customer AI metering and job isolation | IMPLEMENTED BUT NOT VERIFIED | Local/hosted synthetic ownership and idempotency evidence exists | Prove one real paid execution, one deduction, failure release, and result ownership |
| P2-04 | Website monitoring, SEO, social, inquiries, and follow-up workers | IMPLEMENTED BUT NOT VERIFIED | Default-off adapters and focused acceptance exist | Keep disabled until consent UI, sender, provider permissions, scheduler, and runtime tests pass |
| P2-05 | Automated monthly value reports | IMPLEMENTED BUT NOT VERIFIED | Tenant-isolated reporting code exists | Connect only verified completed activity; never infer outcomes |

## P3 — Smart Profiles, Link-in-Bio, media kits, and affiliate identity

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P3-01 | Recover Cursor short-link implementation | IMPLEMENTED BUT NOT VERIFIED | Recovered design was narrowly adapted into `deploy/000-bds-directory-smart-profile-links-mu.php`; the hard no-op for `go.branddad.social` is enforced and no branch was cherry-picked | Include the exact file in the final standard Rafter scan, then stage with rollback |
| P3-02 | Smart Profile architecture extending Directorist | IMPLEMENTED BUT NOT VERIFIED | Secure design, Directory-only slug foundation, capability checks, atomic uniqueness, focused tests, full regression, and manual review exist | Keep undeployed until final Rafter scan; then verify owner A/B, admin, draft/private, cache, and mobile in staging |
| P3-03 | Profile blocks, themes, media kit, digital card, QR, analytics, privacy | IMPLEMENTED BUT NOT VERIFIED | Smart Profile `0.7.0` includes owner-enabled Link-in-Bio, three themes, five bounded HTTPS links, canonical/OG/schema, optimistic writes, mobile layout, private aggregate views/link taps, HMAC dedupe, rate caps, 24-month retention, strict public-field vCard download, owner-only aggregate CSV export/deletion, a print-ready media kit, self-hosted canonical-URL QR, and an optional projection of individually consented official-API social metrics kept separate by platform | Stage-test owner isolation, SEO duplication, redirects, vCard privacy/content, export/deletion, media-kit privacy/print layout, QR scans/network behavior, social privacy projection, metrics, cache, and mobile after the final scan |
| P3-04 | Partnero attribution integration | IMPLEMENTED BUT NOT VERIFIED | Existing referral bridge is live; API lifecycle and eligible events remain unverified | Preserve Partnero as ledger; test referral-to-eligible-paid conversion/refund/cancel in a safe account |
| P3-05 | `go.branddad.social` | BLOCKED BY AUTHORITATIVE RULE | Earlier approved architecture requires a hard no-op | Keep disabled unless the owner explicitly replaces that rule after security and routing review |

## P4 — BrandDad sales engine

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P4-01 | Verified product recommendation engine | IMPLEMENTED BUT NOT VERIFIED | Catalog grounding, cost caps, and hostile-output tests exist | Deploy only with P0-08 exact revision and verify current stock/checkout links |
| P4-02 | Consent-based lead funnel and follow-up | IMPLEMENTED BUT NOT VERIFIED | Separate mandatory privacy acknowledgment and optional unchecked email consent are deployed on the Social lead form; default-off backend, unsubscribe, retention, and tests exist | Verify the authorized sender and hosted stop/unsubscribe behavior before enabling the worker |
| P4-03 | Event-driven outbox, dedupe, and stop rules | STAGING ACCEPTANCE VERIFIED; PRODUCTION DELIVERY DISABLED | Hosted lifecycle, boundary, lead, follow-up-consent, and refund suites pass 12/12, 15/15, 34/34, 26/26, and 30/30. No live message was sent. | Keep delivery disabled until an authorized sender, consented destination, unsubscribe path, and production stop behavior are verified |
| P4-04 | Make orchestration | OPERATIONAL FOR BOUNDED APPROVED LANES | Current provider read-back shows eight effective active scenarios. Four bounded Social/Directory Facebook/Instagram reply lanes each have a successful scheduled run and no error run; Group drafts and Directory Facebook posts also have repeated successful runs. Social Facebook posts are structurally healthy with its next run scheduled. Protected LinkedIn scenario `1717130` has healthy current configuration but awaits the next runtime proof. | Keep retired direct-intake and legacy bots paused; do not edit protected LinkedIn; review the next scheduled LinkedIn/Social-Facebook result and preserve approval/hold rules, dedupe, provider permissions, and stop controls |

## P5 — Social analytics, creator tools, and discovery

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P5-01 | Authorized social connections/publishing | IN PROGRESS | A fail-closed Directory connection core now provides encrypted token envelopes, owner/listing isolation, consent, disconnect/deletion, and official-adapter interfaces; no OAuth provider adapter or publishing permission is claimed | Add each official provider adapter only after current documentation, credentials, minimal scopes, review, cost/rate limits, and real OAuth acceptance |
| P5-02 | Analytics and media-kit metrics | IMPLEMENTED BUT NOT VERIFIED | A normalized private API-metric store, idempotent bounded observations, 24-month retention, individual public metric consent, owner-only API, public Smart Profile projection, and separate-platform media-kit output are staged; unavailable values are omitted | Final scan and WordPress staging isolation/privacy/retention acceptance, then one real official provider adapter and metric sync |
| P5-03 | Influencer/creator discovery and marketplace | IMPLEMENTED BUT NOT VERIFIED | Default-off creator profiles now extend existing Directorist listings with explicit discoverability, allowlisted niches/languages/collaboration types, location filters, public-data minimization, consented social proof, and fail-closed Featured integration; no duplicate billing/listing system exists | Final scan and Directory staging owner/privacy/filter/deletion acceptance, then connect Cursor's responsive creator profile/discovery UI |

## P6 — AI Video Studio

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P6-01 | Provider abstraction, rendering jobs, credits, delivery | IMPLEMENTED BUT NOT VERIFIED | Default-off private job core now provides fixed briefs/formats, HMAC idempotency, server entitlement/cost reservation, provider abstraction, uncertain-result review, explicit metering confirmation, and owner-only status; Video Director remains unpublished and no provider/delivery adapter is claimed | Final scan; approve licensed provider/costs; implement reservation/provider/callback/delivery adapters; run one real bounded sandbox job before sale |
| P6-02 | Editor, auto-clip, captions, publishing | IN PROGRESS — METADATA CORE IMPLEMENTED BUT NOT VERIFIED | Default-off private project/timeline metadata now has owner isolation, opaque references, fixed scene/caption/audio schemas, authorized asset references, HMAC idempotency, storage caps, optimistic updates, and confirmed deletion. No upload, renderer, auto-clip analysis, export, or publisher exists. | Final scan and hosted metadata acceptance; then separately design and approve media storage, auto-clip/transcription provider, renderer, delivery, and official publishing adapters |

## P7 — Digital cards and QR

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P7-01 | Directory-backed digital business card | IMPLEMENTED BUT NOT VERIFIED | Directory-backed vCard uses only the enabled published profile, public listing name, verified public contact-key allowlist, and canonical Directory URL; no account email/private phone/filesystem asset | Include exact revision in the final standard Rafter scan, then verify download/import and privacy on iOS, Android, and desktop staging |
| P7-02 | QR generation and tracking | IMPLEMENTED BUT NOT VERIFIED | Smart Profile `0.7.0` generates and downloads a QR locally in the browser with a pinned self-hosted MIT encoder; it encodes only `https://directory.branddad.social/go/{slug}/`, makes no external request, and reuses the existing privacy-conscious aggregate profile observations | Final standard Rafter scan, staging network inspection, real Android/iOS camera scans, responsive checks, and rollback verification remain required before production |

## P8 — NFC

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P8-01 | NFC products, encoding, fulfillment, and replacement | IMPLEMENTED BUT NOT VERIFIED | Admin-only private device registry, 192-bit stable public route, enabled Smart Profile redirect, reassignment/reactivation, lost-device deactivation, bounded audit, and aggregate tap foundation are staged; supplier, hardware encoding, unit economics, checkout, fulfillment, and replacement remain unverified | Include `001-bds-directory-device-router-mu.php` in the one final scan, prove the software route on Directory staging, and keep hardware off sale until supplier/contract approval plus a fulfilled physical test order |

## P9 — Cross-site growth properties

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P9-01 | BrandDad.co and HostTech integration | PAUSED BY OWNER | The owner explicitly paused BrandDad.co and HostTech expansion on 2026-11-29; existing public handoff links remain preserved | Do not expand or modify these properties until the owner resumes this scope |

## P10 — Central administration

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P10-01 | Local readiness and emergency pause controls | IMPLEMENTED BUT NOT VERIFIED | Shared `0.1.1` component runs independently per WordPress install, requires `manage_options`, returns private aggregate/readiness/retry-policy data, and provides revisioned deny-only pauses integrated with new AI requests, social analytics, and creator discovery | Final scan; hosted two-install authorization/nonce/concurrency/pause/resume/rollback acceptance; then connect Cursor UI |
| P10-02 | Safe retries and unified cross-site administration | AI RETRY STAGING VERIFIED; CROSS-SITE AGGREGATION BLOCKED | Hosted AI retry acceptance passes 14/14 and AI failure acceptance passes 9/9 with owner/isolation/cleanup proof. No generic replay route or cross-site credential exists. | Keep cross-site aggregation fail-closed until both local controls pass staging and an approved secret/protocol exists |

## P11 — Directory event admission

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P11-01 | External ticket and registration links | IMPLEMENTED BUT NOT VERIFIED | Signed-in production form audit confirms native Ticket Purchase URL input `custom-url`. Default-off adapter reuses it, proves exact Event type ID/slug/taxonomy-meta agreement, permits only validated external HTTPS, suppresses the duplicate raw URL, and renders one disclosed CTA. No checkout/payment was added. | Final scan; stage a real owner-authorized Event plus non-Event/invalid/empty fixtures; prove one CTA, HTTPS output, disclosure, mobile/keyboard/cache/log/rollback, then activate |
| P11-02 | Free RSVP and private attendee list | CORE + EVENT ADAPTER IMPLEMENTED BUT NOT VERIFIED | Default-off account-required core provides an authoritative fail-closed Directorist Event adapter, owner configuration, coarse public availability, explicit operations consent, HMAC idempotency, event-locked capacity, one active RSVP/account/event, customer list/cancel, owner-only attendee list, and replay-safe check-in. No guest/email/export/QR/payment exists. | Final scan; staging Event/non-Event association, owner/attendee A/B, nonce, capacity race/failure, cancel/rebook/check-in, privacy/mobile/rollback acceptance; then separately add transactional email/export/retention |
| P11-03 | Paid tickets, paid RSVP, organizer payouts | BLOCKED BY APPROVAL AND EXTERNAL DEPENDENCIES | Stripe Connect architecture, countries, fees, taxes, refunds/disputes, payout timing, and test onboarding are unapproved; no charge or product was created | Approve marketplace/fee/legal design, configure Connect test mode, then implement webhook-driven holds/orders/tickets/reconciliation and run full test lifecycle |

## P12 — SEO Intelligence & Indexing Manager

| ID | Work item | Status | Evidence / dependency | Exact next action |
|---|---|---|---|---|
| P12-01 | Existing SEO/indexing audit and shared architecture | CORE LIVE AND HOSTED ACCEPTANCE VERIFIED | Existing public SEO, products, monitoring, lifecycle analytics, sitemap plumbing, and provider inventories are preserved. `013-bds-seo-intelligence-manager-mu.php` `0.1.1` is live independently on both WordPress installs; exact staging acceptance and zero-error Rafter evidence are recorded. | Connect optional providers only after their authorization and ownership evidence is verified |
| P12-02 | URL inventory, technical monitoring, sitemap/indexing history | CORE LIVE AND VERIFIED | Private URL/link/metric/job/audit/editorial stores, incremental public-content discovery, bounded same-host checks, technical issue codes, retry/idempotency, per-site budgets, retention, schedules, emergency pauses, core sitemap monitoring, and a two-day news sitemap are live. Hosted acceptance passed 14/14; both production news sitemaps return HTTP 200 XML. | Observe scheduled production jobs and review the first real non-provider technical report in each local admin dashboard |
| P12-03 | Search Console, IndexNow, WarpIndex and provider adapters | ADAPTERS IMPLEMENTED; LIVE CALLS BLOCKED BY EXTERNAL AUTHORIZATION | Fail-closed fixed-endpoint Search Console analytics/URL Inspection/sitemap status and opt-in sitemap submit plus IndexNow notification are implemented. WarpIndex/Ranklytics expose readiness only when a documented adapter is installed. No credential, tier, property, or site coverage is fabricated. | Verify Search Console property/OAuth, create the host-owned IndexNow key, and obtain documented WarpIndex/Ranklytics capabilities before enabling providers |
| P12-04 | Keyword/content/conversion intelligence | PARTIALLY IMPLEMENTED; VERIFIED SEARCH DATA PENDING | Verified-query near-page-one, low-CTR, decline and cannibalization logic; orphan/link graph; duplicate editorial fingerprints; and 16-month metric retention are implemented. No search volume, difficulty, traffic, or conversion is invented. Existing lifecycle data is preserved but organic-event attribution still needs a consented first-party source contract. | Connect verified GSC data, then document and implement the approved first-party organic attribution event without rewriting the lifecycle ledger |
| P12-05 | Client-facing multi-tenant SEO services | MONITORING FOUNDATION LIVE; CUSTOMER CMS WRITES BLOCKED | Existing prices/products remain authoritative. Owner-scoped site registration, entitlement checks, five-site cap, authorization confirmation, recurring home monitoring, 10-write/minute rate cap, per-site budgets, private reports, and tenant isolation are live. Hosted owner A/B isolation passed. No remote CMS credential or automatic customer-site mutation is accepted. | Design a separate scoped/revocable CMS connector before any remote automatic fix |
| P12-06 | AI Video Studio | DEFERRED BY OWNER | Owner explicitly requested AI Video later | Preserve existing default-off foundations; do not let video delay SEO or launch-critical completion |

## Current launch decision

The public sites can continue serving existing approved pages, but the complete ecosystem is **not production-ready for unattended paid AI fulfillment**. The shortest defensible path is: resolve staging storefront mode, obtain the single final Rafter fast pass after quota reset, deploy the exact reviewed security/conversion bundle with rollback, run one safe end-to-end paid lifecycle, then enable only the products whose fulfillment evidence passes.
