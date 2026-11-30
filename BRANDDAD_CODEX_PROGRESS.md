# BrandDad Codex progress

## 2026-11-30 — paid receipt production release and SEO manager start

- Isolated staging acceptance for the paid-order receipt completed with every allowlisted check true: paid owner/shop manager success; foreign owner, unpaid owner, invalid nonce, and logged-out denial; minimized output; no gateway; full fixture/capability cleanup.
- Deployed the identical checksum-pinned receipt (`48C2513354C33C39EBC9B8DA429174BC54BB75CCE0B786B22B995143AC7A2FB9`) to Social production. Anonymous invalid access returns 404; Home, Services, Shop, Cart, account handoff, and REST index remained healthy. No charge, gateway call, customer order, or provider execution occurred.
- Standard Rafter scan `d5d4e236-8551-45c4-9282-b2d997e0ae3d` found no new receipt or acceptance-harness defect. Its six non-error findings are the already-traced Smart Profile nonce warnings, intentional attachment HTML responses, and bounded provider-output parser note.
- Added the owner-authorized SEO Intelligence & Indexing Manager as workstream P12. Initial audit preserves working WordPress sitemaps, public SEO integrity, AI SEO offers, website monitoring, lifecycle analytics, and existing provider assets; the missing shared indexing/history/intelligence layer is now in secure design and implementation.
- AI Video remains deferred and JustAnotherPanel remains untouched.

## 2026-11-30 — customer paid-order receipt candidate

- Live read-only WooCommerce audit confirms Stripe is enabled in live mode and its test-mode switch is off; no charge or order was created. WP Swings subscription engine, customer self-cancellation, and subscription logging are enabled.
- Added an owner-scoped paid-order receipt download candidate for Social. It uses existing Woo/WordPress sessions, creates no new billing authority or record, exposes no private contact/card data, and labels the artifact as a receipt rather than a statutory tax invoice.
- Secure design, ASVS L2/web-app review, focused/full tests, local secret scan, and exact standard Rafter review pass. The production file is checksum-pinned and ready for a protected upload plus authenticated paid-order acceptance; production remains unchanged in this entry.
- Real Stripe lifecycle acceptance remains blocked because production Stripe is live, not test mode. A live charge was not used as a test.

## 2026-11-30 — Social mobile navigation production repair

- A live 390-pixel acceptance pass found the protected Social navigation's native mobile `details` control closed while its link panel remained visually expanded. The page did not overflow horizontally, but five 44-pixel navigation rows were occupying the header before the visitor opened the menu.
- Added a separate Social-host-only presentation guard instead of editing or replacing protected `000-bds-nav-fix-mu.php` `0.1.11`. The guard changes only the closed/open CSS state and leaves every link, destination, referral parameter, account rule, product, and protected navigation file untouched.
- Published exact source `011-bds-social-mobile-menu-guard-mu.php` `0.1.0` from commit `61edfda3e81a8516eb5b892ebab5fe0840aa41ea`; canonical SHA-256 is `1E66673E3B907ADEEAF0829131270E69BD49722C1B6410EDA4D8E00D1C2B90CA`.
- Live 320/375/390/430 acceptance now proves a 44-pixel compact Menu summary, a hidden closed panel, no horizontal overflow, one 48-pixel BrandDad AI launcher, and no open assistant dialog. At 390 pixels, opening the native menu produces five 44-pixel touch targets in a bounded 288-pixel panel with no overflow.
- Full local regression passes 63 Node contracts, 36 standalone PHP behavior tests excluding the owner's unrelated dirty customer-hub test, 87 recursive deployment PHP lints, and `git diff --check`.

## 2026-11-30 — consolidated non-video launch acceptance

- Reconciled every installed Social staging acceptance endpoint. Nineteen exact-host suites pass completely, including authentication, account linking, tenant isolation, paid-task idempotency, subscription renewal/cancellation/reactivation, refunds, provider-cost accounting, sales recommendations, lead consent, monitoring, AI retry/failure behavior, and cleanup.
- The paid fulfillment suite proves unpaid orders create no staff task, a confirmed payment creates exactly one task, and a duplicate payment notification creates no second task. It also proves the accepted-quote Done-for-You admin-order path without enabling public checkout or using a real gateway.
- The only non-passing suite is the intentionally bounded 5,000-event analytics truncation stress fixture, which stopped with `host_execution_ceiling`; it does not affect checkout, fulfillment, subscriptions, or customer AI execution.
- Anonymous staging storefront checks confirm Cart, Checkout, and the sample product remain protected by WooCommerce Coming Soon. The exact admin-only access helper is installed; the browser safety interstitial was not bypassed.
- Re-ran the complete branch regression: 61/61 Node contracts, 79/79 deployable PHP lints, and 36/36 standalone PHP tests pass. AI Video Studio remains deferred by owner instruction; no JustAnotherPanel configuration was touched.

## 2026-11-30 — Directory location routing, retired-trigger guard, and preloader reliability live

- Uploaded unchanged scanned Directory router `007-bds-directory-section-results-router-mu.php` `0.1.0`, preserved an exact current `wp-config.php` copy under the server-side `_bds_tmp` rollback folder, and enabled only `BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED` before WordPress loads.
- Live HTTP acceptance proves Events, Jobs, and Classifieds return safe same-origin temporary redirects with the selected `in_loc=13445`; the optional keyword remains intact, business browsing remains HTTP 200 without redirection, and specialized requests without a location remain on their location gate.
- Uploaded unchanged scanned `00-bds-directory-import-retirement-guard-mu.php` `0.2.0`. Focused behavior tests pass and no retired trigger was invoked during acceptance.
- Mobile acceptance exposed a separate Directorist failure mode: `#theme-preloader` could remain fixed over already-rendered content when a resource delayed the final `window.load` event. Added and deployed host-bound, input-free `000-bds-directory-preloader-release-mu.php` `0.1.0` with normal-load, DOM-ready, and bounded 3.5-second release paths.
- The preloader repair has no request, authentication, payment, credential, SQL, file, network, deletion, or dependency surface. PHP syntax, 12 contract assertions, release checksums, `git diff --check`, and a file-specific local secret scan pass. Exact source is commit `c774bebd` on `codex/final-backend-20261119`; no additional remote Rafter credit was consumed.
- Live Events, Jobs, and Classifieds now pass the complete 320/375/390/430 matrix: `/search-result/`, exact type and location retained, preloader released, no horizontal overflow, and logo/menu/Concierge present.
- Read-only hosted-source comparison also closed an outdated ledger assumption: staging storefront helper `0.1.0` is already installed and exactly matches local source SHA-256 `43C519BDAB9DF5EEA6E3158A34B8284446529AD3C76EC6F04EC3AAC9CFFBBF11`. Administrator cart/checkout acceptance remains blocked by the staging browser safety interstitial and must not be bypassed.

## 2026-11-30 — Paid Rafter scan remediation

- Purchased fast capacity was verified at 15 remaining before the first successful scan. Exactly one standard fast scan was consumed; Plus was not used.
- Scan `aafa05a2-a315-420d-891f-4fca71d94111` reviewed exact pushed commit `3a4c40285b0779d3f7d8a5a310f33c96ab7ddb7c` and reported 25 errors, 3 warnings, and 9 notes.
- Removed every literal `__return_true` REST permission callback. Public reads now use named GET-only callbacks, staging acceptance reports repeat exact-host gates, and anonymous sales chat performs method/readiness/origin/body checks in its permission callback while preserving its rate/cost protections.
- Converted every reported regex decision, plus the remaining validation branches in touched files, to strict fail-closed comparisons.
- Traced the three Smart Profile nonce warnings to their shared exact-listing POST/nonce/capability gate; traced the HTML content-type and provider-array notes as non-applicable. Details are in `BRANDDAD_RAFTER_SCAN_TRIAGE.md`.
- Local regression passes at 60 Node contracts, 36 PHP behavior tests, 84 recursive deployable lints, both checksum manifests, `git diff --check`, and local secret review. One final standard fast scan remains reserved for the clean pushed remediation commit.
- Final standard scan `5b226d14-5416-4063-a49c-335c4a12eb22` then reviewed exact code commit `e2b669009d546c0b602ce2814293c03e8918b8bf`: 0 errors, 3 traced centralized-nonce false-positive warnings, and 2 traced non-applicable notes. No further scan was consumed; 13 fast scans remain and Plus is unused.

## 2026-11-30 — AI failure disposition and retry safety

- Advanced AI execution to `0.3.4` with a customer-safe retry advisory on each owner-scoped job response. It does not schedule or replay work.
- Active jobs return `wait`; exact pre-provider failures allow a new request only after repair; explicit rate limits require a fixed 15-minute backoff; inactive payment returns `resolve_payment`; network uncertainty, ambiguous provider results, metering review, and unknown codes fail closed to `manual_review`.
- Added a customer/tool/input HMAC fingerprint and request lock. An identical active or manual-review body is rejected server-side even when a caller changes the idempotency key; completed and definite pre-provider failures remain repeatable.
- Advanced the local control plane to `0.1.1` so administrators can see whether the local AI retry policy is installed while generic replay remains unavailable.
- Added secure-design, focused contract, and PHP runtime coverage. No payment, order, credit charge, provider request, message, post, cross-site request, secret, product, customer, or production runtime changed. Final standard Rafter and hosted isolation/state acceptance remain required.
- Added a one-time exact-host staging acceptance helper that reuses only the existing marked fixture subscribers, creates four private marked jobs, proves owner/cross-owner behavior and all gate decisions, performs exact deletion, restores user context, and publishes boolean-only evidence. It is checksum-pinned and remains undeployed.

## 2026-11-30 — Directory external Event ticket CTA

- Added default-off `009-bds-directory-external-ticket-cta-mu.php` `0.1.0` using the existing Directorist Event `custom-url` field; no duplicate field, ticket seller, checkout, payment, order, attendee, or payout system was added.
- The adapter requires the configured Directory host, a published `at_biz_dir`, Directorist's supported listing-type helper, exact Event type ID `162`, slug `events`, and matching `_directory_type` meta. The policy filter can restrict but cannot opt in another listing.
- Only a scalar, bounded, WordPress-validated external HTTPS URL without embedded credentials or a nonstandard port is accepted. The raw native Event field is suppressed to prevent duplication, and one escaped CTA discloses that the organizer/provider controls pricing, availability, payment, refunds, and terms.
- Focused contract/runtime tests and PHP syntax pass. Production remains unchanged pending the final standard Rafter scan and a staging Event fixture/mobile/keyboard/one-CTA/rollback acceptance.

## 2026-11-30 — Directory Free RSVP private core

- Added default-off `008-bds-directory-free-rsvp-mu.php` `0.2.0` for account-required free event reservations while preserving Directorist as the Event/owner source of truth.
- Implemented owner optimistic configuration, coarse public availability, explicit event-operations consent, 8 KB fixed-shape input, HMAC idempotency, account rate cap, one active RSVP/account/event, event-locked capacity, read-after-write verification, customer list/cancel, owner-only private attendees, and replay-safe check-in.
- Added an authoritative fail-closed Event adapter after read-only production admin inspection and public Directorist source verification. It requires the supported taxonomy helper, exact type ID `162`, slug `events`, and matching `_directory_type` meta. No request parameter can select eligibility. No guest RSVP, email, export, QR, staff delegation, waitlist, retention deletion, payment, Woo order, Stripe/Connect, ticket, refund, payout, upload, fetch, or provider credential was added.
- Focused runtime behavior covers creation/replay, capacity denial, cancellation/reuse, foreign cancellation denial, owner list, check-in replay, and checked-in cancellation denial. Production remains unchanged pending the final scan and hosted isolation/race/privacy/mobile acceptance.

## 2026-11-30 — Directory location-result routing and Event field audit

- Reproduced the live specialized-section defect: after a valid Playa del Carmen location selection, the Events `all-listings` presentation still rendered “Choose a location” instead of the Directorist archive. The existing same-origin `search-result` endpoint accepts the location/type query and does not mix Dubai or Chicago content into the sampled response.
- Added default-off `007-bds-directory-section-results-router-mu.php` `0.1.0`. It routes only completed public GET searches for Events, Jobs, or Classifieds, requires a positive location id, permits location-only browsing, preserves only bounded keyword/category/referral input, and performs no database write or remote request.
- Read-only signed-in form inspection confirmed Directorist Events type `162`, slug `events`, and the existing native Ticket Purchase URL input `custom-url`. No duplicate ticket field was added and no Event listing, attendee, ticket, price, payment, or payout changed.
- Focused PHP/Node tests, canonical checksum, secure design, manual review, contracts, Cursor handoff, checklist, and release-scan scope are updated. Production remains unchanged pending the final standard Rafter scan and Directory staging/mobile acceptance.

## 2026-11-30 — Video Editor private project/timeline foundation

- Added default-off `006-bds-video-editor-projects-mu.php` `0.1.0` for private customer-owned edit metadata: title, aspect ratio, duration, scenes, captions, and audio placement. This is an editor data contract, not a renderer.
- Added fixed shallow schemas, 64 KB request limits, bounded durations/counts/text, opaque project/media references, deny-by-default current-owner asset authorization, HMAC idempotency, locks, a 100-project cap, optimistic revisions, private no-store responses, and exact-confirm deletion.
- The core accepts no URL, path, file, upload, provider, model, price, credential, render, export, sharing, or publishing field. Media upload/storage, auto-clip analysis, transcription, rendering, secure delivery, and official social publishing remain separately gated.
- Focused contract/runtime tests and manual Rafter/OWASP review pass locally. The standard remote Rafter scan, hosted rate/nonce/owner/concurrency/mobile acceptance, and approved media/provider infrastructure remain required; production was not changed.

## 2026-11-29 — Consolidated larger-feature preflight

- Four implemented backend batches and one architecture batch are pushed: consented social analytics/media-kit metrics, opt-in creator discovery, local administrator readiness/pause controls, fail-closed AI Video Jobs, and external/free/paid event admission architecture.
- Detached commit `3f38fb7750123155197d9746d2892f6b79a6bce8` passes the complete 54 Node / 30 PHP / 78 deploy-lint suite, all checksum contracts, diff check, clean-worktree verification, and local secret scanning.
- No live page, customer, order, payment, product, provider, FormWise execution, Stripe account, ticket, attendee, JAP configuration, BrandDad.co property, or HostTech property changed.
- The exact remaining production gates are external: one final standard Rafter scan after quota reset, authorized staging deployment/acceptance, official provider credentials/adapters, and approval-dependent payment/payout configuration.

## 2026-11-29 — Event ticketing, free RSVP, and organizer payout architecture

- Defined three non-overlapping Directory event paths: disclosed external registration, free RSVP with private attendee handling, and future internal paid tickets/RSVPs through an approved Stripe Connect marketplace model.
- Preserved Directorist as the event source of truth and specified organizer authorization, atomic capacity holds, signed-webhook ticket issuance, opaque QR/check-in tokens, private attendee lists, refunds/disputes, payout reconciliation, fee/tax decisions, retention, and rollout order.
- No event record, product, price, Stripe/Connect account, charge, payout, customer, attendee, or public page changed. External links come first after real event-schema confirmation; paid internal tickets remain blocked on commercial/provider approval and a complete test-mode lifecycle.

## 2026-11-29 — AI Video Studio provider/job foundation

- Added default-off AI Video Jobs core `0.1.0` for prompt, website, blog, product, and Directory-listing briefs with fixed styles, formats, durations, and languages. It is a private job/cost boundary, not a renderer or public product.
- Reused WordPress identity and the local `video_jobs` emergency pause. Customer reads are owner-scoped and private no-store; source references are HTTPS-only and the core never fetches them.
- Added HMAC-bound idempotency, stale-safe creation locks, server-only entitlement/cost reservation, server-selected provider adapters, strict actual-cost ceilings, private asynchronous state, bounded output, and internal provider completion.
- Provider uncertainty is never automatically retried. Metering must explicitly confirm a usage commit or the job moves to metering review. No provider endpoint/key, upload, download, publishing, public callback, purchase, or new price was added.
- Secure design and manual Rafter/OWASP review are recorded. Production and the existing unpublished FormWise Video Director remain unchanged pending the final scan, a licensed provider/entitlement adapter, real sandbox acceptance, secure delivery/retention, and Cursor UI.

## 2026-11-29 — Local administration control-plane foundation

- Added a shared `0.1.0` control-plane component that is deployed independently to Social and Directory; it does not merge their WordPress installs, databases, customers, orders, or sessions.
- Administrators receive a private no-store readiness summary with fixed aggregate AI task counts and configuration booleans, never credential values or customer/job content.
- Added deny-only, revisioned emergency pauses for new AI execution, social analytics, creator discovery, future video jobs, and future outbound follow-up. AI pauses occur before entitlement reservation/job creation; existing accepted work is not stranded.
- Explicitly withheld a generic retry action because payment/provider/message/post retries require subsystem-specific idempotency evidence. Secure design and manual Rafter/OWASP review are recorded; production remains unchanged pending the final scan and hosted acceptance on both installs.

## 2026-11-29 — Opt-in creator profiles and discovery foundation

- Added default-off Directory creator discovery `0.1.0` on existing published Directorist listings; it does not create a second listing, account, billing, or marketplace ledger.
- Owners with native `edit_post` permission can maintain bounded niches, languages, collaboration types, availability, optional starting price, bio, and up to five HTTPS portfolio links. Public discovery requires an explicit opt-in plus a nonempty bio and niche.
- Public results omit account/contact/control data, never accept self-reported social counts, and may show only the separate public-consented official-API projection from the analytics core. Featured status fails closed through the existing entitlement boundary.
- Added bounded public filters, location taxonomy support, pagination, optimistic revisions, stale-safe locks, confirmed deletion, a secure design, and a manual Rafter/OWASP review. Production remains unchanged pending the final scan, staging acceptance, and frontend integration.

## 2026-11-29 — Social analytics privacy core and media-kit projection

- Added default-off Directory social analytics core `0.1.0` using existing WordPress identity and published Directorist listing permissions. It provides private connection/snapshot records, dedicated-key libsodium AEAD credential envelopes, normalized allowlisted `source=api` metrics, exact owner routes, optimistic privacy choices, disconnect, confirmed deletion, idempotent observations, and bounded retention.
- Updated Smart Profile to `0.7.0` so its owner media kit can consume only the analytics core's individually public-consented metrics. Platforms remain separate, unavailable values are omitted, last successful update is shown, and cross-platform counts are never combined as unique people.
- The core includes no invented OAuth URL/scope, provider credential, password collection, outbound provider call, public refresh route, raw provider response, publishing action, or authenticity claim. All provider adapters remain unavailable until separately reviewed against current official APIs and real acceptance.
- Secure design and manual Rafter/OWASP web/API review are recorded in `BRANDDAD_SOCIAL_ANALYTICS_SECURE_DESIGN.md` and `BRANDDAD_SOCIAL_ANALYTICS_SECURITY_REVIEW.md`.
- Focused contracts plus the full local regression pass: 51 Node contract files, 27 PHP behavior files, 75 recursive deployment PHP lints, production/staging/asset checksum verification, `git diff --check`, and local `rafter secrets .` with no detected secret.
- Production remains unchanged. The exact consolidated remote Rafter scan, WordPress staging isolation/privacy/deletion/retention acceptance, server encryption key, and at least one real official provider adapter remain required.

## 2026-11-29 — Complete prompt-scope reconciliation

- Reconciled the expanded Social, Directory, Smart Profile, analytics/creator, Video Studio, NFC, central-administration, and cross-property prompts against verified repository and hosted evidence.
- Added `BRANDDAD_PROMPT_SCOPE_RECONCILIATION.md`, separating complete public work, built-but-unverified launch systems, external blockers, and genuinely unbuilt post-launch expansion.
- Corrected the stale blocker text that still described QR as deferred; the later Smart Profile `0.7.0` candidate and its pinned local assets remain staged, not production-live.
- No product, checkout, payment, customer, listing, provider, credential, live page, or runtime configuration changed in this documentation-only batch. No Rafter credit was required or consumed.

## 2026-11-29 — Self-hosted Smart Profile QR

- Extended the staged Directory Smart Profile candidate to `0.6.0` with a progressive-enhancement QR image and owner download for the stable canonical profile URL.
- The public URL is created by WordPress from an enabled published listing; the browser independently accepts only `https://directory.branddad.social/go/{slug}/`. No referral query, secret, private contact, order, customer, provider identifier, or write authority enters the code.
- Vendored `qrcode-generator` `2.0.4` from the official Kazuhiko Arase project under MIT, retained the license/provenance/integrity record, and pinned the encoder, BrandDad renderer, and license in `ASSET_SHA256SUMS.txt`. The package has no runtime dependencies.
- QR generation occurs entirely in the browser, uses DOM node construction, and performs no fetch, upload, CDN request, analytics beacon, or third-party QR call. The canonical text link remains usable when JavaScript or encoding fails.
- Secure design and manual Rafter/OWASP review are recorded in `BRANDDAD_SMART_PROFILE_QR_SECURE_DESIGN.md` and `BRANDDAD_SMART_PROFILE_QR_SECURITY_REVIEW.md`.
- Focused checks and the complete local regression pass: 50 Node contract files, 27 PHP behavior files, 74 recursive deployment PHP lints, production/staging/asset checksum verification, `git diff --check`, and local `rafter secrets .` with no detected secret.
- Commit `a39ac06c3f58b3a8490b68ef025dd1652ca082ae` is pushed to `origin/codex/final-backend-20261119`. A detached clean worktree at that exact commit independently passes the same 50/27/74 regression, all checksum contracts, `git diff --check`, and local secret scanning with `CLEAN_WORKTREE=True`.
- Production remains unchanged. Final standard Rafter scanning, staging network inspection, real Android/iOS camera scans, responsive acceptance, and rollback verification remain release gates.

## 2026-11-29 — Optional free Directory checkout consent

- Upgraded the existing Social-to-Directory membership bridge to `0.2.0` and added the missing classic WooCommerce checkout choice for the exact AI Business Essentials cart.
- The choice is optional, unchecked, purpose-specific, no-charge, and explicitly does not authorize marketing email or create a public listing. It is hidden when the existing two-host secret is unavailable and is revalidated against the authoritative order plan before consent evidence is saved.
- Affirmative evidence stores only `yes`, UTC time, and fixed copy version on the order. Paid subscription activation, the signed/replay-safe bridge, same-email account reuse, private subscriber role, and separate listing verification remain unchanged.
- Focused contract, 49 Node contracts, 26 PHP behavior tests, 73 deployment PHP lints, release checksum verification, `git diff --check`, manual Rafter/OWASP review, and local secret scanning pass.
- The candidate remains undeployed until the one final standard Rafter scan, authorized shared-secret configuration outside Git, and hosted unchecked/checked/replay/failure plus 320/375/390/430 classic-checkout acceptance. Woo Blocks support is not claimed.

## 2026-11-29 — Owner-only Smart Profile media kit

- Extended Directory Smart Profile Links to `0.5.0` with an authenticated owner-only, POST-only print-ready media kit for one enabled published listing.
- The kit reuses the exact listing-bound nonce and native `edit_post` resource authorization. It reads only the approved public listing projection plus at most 24 normalized months of aggregate Directory profile views/link taps.
- It excludes account email, private phone, orders, subscriptions, payments, IP/user-agent material, customer inquiries, provider data, and unverified social metrics. The response is no-cache, escaped, scriptless, framed-denied, and guarded by a deny-by-default CSP.
- No QR service, PDF dependency, external request, new data store, customer record, or payment behavior was added. QR remains intentionally deferred to a reviewed self-hosted encoder.
- Focused behavior, 49 Node contracts, 26 PHP behavior tests, 73 deployment PHP lints, release checksums, and `git diff --check` pass. Manual Rafter/OWASP review is recorded in `BRANDDAD_SMART_PROFILE_MEDIA_KIT_SECURE_DESIGN.md`.
- The candidate remains **IMPLEMENTED BUT NOT VERIFIED** and undeployed until the exact final release revision passes the single standard Rafter scan and hosted Directory staging proves owner isolation, cache/privacy behavior, print/mobile layout, and rollback.

## 2026-11-29 — Master recovery ledger and Smart Profile foundation

- Reconciled the expanded master execution directive with the existing verified work and created `BRANDDAD_MASTER_TASK_LEDGER.md`. The ledger separates complete, unverified, broken, missing, and externally blocked work and keeps stability/payment/fulfillment ahead of later product expansion.
- Completed the secure design for Directory Smart Profiles/Link-in-Bio without creating a second account, listing, billing, or affiliate ledger. The current authoritative rule keeps `go.branddad.social` disabled.
- Audited Cursor branch `origin/cursor/directory-go-profile-panel-1206` and recovered only the safe product intent. The branch was not merged or cherry-picked because its host allow rule and author-id authorization fallback conflict with approved architecture.
- Implemented a Directory-only Smart Profile short-link and Link-in-Bio foundation locally: exact-host `/go/{slug}` routing, published-listing resolution, WordPress `edit_post` authorization, POST+nonce+body-cap writes, strict slugs, atomic uniqueness, canonical-listing collision defense, optimistic configuration versions, explicit enablement, three fixed themes, five bounded HTTPS links, canonical/Open Graph/Organization schema, server-owned referral lookup, no-cache privacy posture, mobile layout, bounded content-free audit evidence, and private aggregate view/link-tap metrics with HMAC client dedupe, per-profile rate caps, stale-safe locks, and 24-month retention.
- Focused tests, PHP syntax, 49 Node contracts, 24 PHP behavior tests, 71 recursive deploy PHP lints, `git diff --check`, and local Rafter secret scanning pass. Manual OWASP review is in `BRANDDAD_SMART_PROFILES_SECURITY_REVIEW.md`.
- The code remains undeployed and **IMPLEMENTED BUT NOT VERIFIED**. The required remote Rafter run is intentionally reserved for the exact final stable revision after the standard quota resets; paid Plus was not used.
- Staging checkout repair remains blocked by external access: the authenticated StartHost overview redirects File Manager to a fresh sign-in, while the staging WordPress host is behind a browser safety interstitial that was not bypassed.

## 2026-11-28 — Final public/mobile navigation audit

- Completed a read-only destination audit from ten core public entry pages. All 192 real internal Social/Directory destinations return a successful response, no destination leaves the intended BrandDad hosts unexpectedly, and the primary BrandDad.co, HostTech, and WhatsApp routes return HTTP 200. JavaScript template strings and Cloudflare placeholders were excluded from the customer-link result rather than misreported as broken pages.
- Verified the live purchase controls on AI Website Improvement Plan (`53645`), Airbnb Review Appeal (`53640`), IMDb Submission (`53796`), Billboard Vendor Submission (`53798`), Press Release Submission (`53797`), and AI Social Growth (`53757`). Each page has exactly one Woo cart form for its authoritative product. Staged a presentation-only label correction so the four bounded submission services say `Buy this submission service` on their product pages instead of the generic `Add to cart`; product IDs, prices, cart behavior, fulfillment, and payment state are unchanged.
- Rechecked the live Social homepage, Services, Shop, account handoff, website checker, core one-time products, AI Social Growth, and AI Website Improvement Plan. All sampled routes return HTTP 200; the public website checker no longer exposes the retired `$149 Website Speed Optimization` offer, the canonical AI plan is `$19.99`, visible pages do not expose FormWise branding, and the Social mobile homepage has one AI launcher with no horizontal overflow.
- Rechecked the live Directory homepage, location-first category flow, Businesses, Events, Jobs, Classifieds, and Add Listing. The location-first page correctly withholds categories until a location is chosen and shows one Directory Concierge launcher.
- Found a shared mobile-header defect at 390px: when the EN/ES control is present, Search, Account, both language buttons, and the hamburger exceed the viewport, leaving the menu off-screen. Staged a Directory-only CSS guard that collapses the text wordmark to the existing accessible logo mark and bounds every action width at 520px and below without replacing the protected shared navigation plugin.
- Full local verification after the navigation and CTA guards: 49 Node contracts, 23 PHP behavior tests, 70 recursive deploy PHP lints, release checksums, and `git diff --check` pass. Production remains unchanged pending the final consolidated deployment gate.

## 2026-11-28 — Directory must-use performance inventory

- Completed a signed-in, read-only production inventory of the Directory plugin stack without changing WordPress state.
- Verified 178 automatically loaded must-use plugins and 51 regular plugins (39 active, 12 inactive).
- Identified seven highest-confidence temporary/one-run/retired/cutover candidates and five overlap groups covering guest HTML cache, language presentation, metadata, navigation chrome, and homepage composition.
- Restored the audited browser tab to the Food & Beverage location-first route and verified the city gate remained intact.
- Added `BRANDDAD_DIRECTORY_MU_CONSOLIDATION_AUDIT.md` with exact safeguards and a one-file-at-a-time staging/rollback sequence.
- No plugin, file, product, order, payment, subscription, customer, listing, provider asset, API key, JustAnotherPanel setting, or live cache was changed.
- Rafter was deliberately not rerun. The final stable release revision will be scanned once after all other changes are consolidated.
- Traced five candidate files to local source. The one-run Directory seed is an unconditional top-level no-op and the completed homepage repair is intentionally temporary; those are the only strong archive candidates after live hash proof. The retired engagement layer, language kill switch, and SMM cutover remain operational compatibility/control layers and must stay until replacements and dependency proof exist.
- Attempted a read-only live hash/source capture through StartHost File Manager. The platform returned `CONNECTION PROBLEM` and the authenticated session then expired, so no Directory file was opened or changed. Live hash capture remains pending; no Rafter credit was consumed.
- Recovered archived source evidence for the two remaining Directory retirement candidates. The GSC meta is still present in live public HTML and must stay. The multi-city importer template exposes a replayable public GET trigger that assumes WordPress user ID 1, so a narrow fail-closed 410 guard is now staged locally with secure-design notes and focused behavior coverage.
- Full local verification after the guard: 49 Node contracts, 22 PHP behavior tests, 69 recursive deploy PHP lints, and `git diff --check` pass. The guard remains undeployed until the single final Rafter fast scan passes.

## 2026-11-27 AI website-plan catalog deduplication release candidate

- Identified that Social Shop exposed both legacy product `53082` and canonical product `53645` as separate **AI Website Improvement Plan** cards at `$19.99`, despite the legacy URL already redirecting to the canonical page.
- Prepared Social-only MU-plugin updates that preserve the legacy record and historical orders, back up its public catalog state, hide it from catalog/search rendering, reject direct legacy purchase attempts, and keep canonical product `53645` as the only public buy path.
- Updated checker/service recommendations to link directly to the canonical Woo product while retaining the existing internal recommendation key for compatibility.
- Required secure design and manual OWASP web review are recorded. Full local regression passes 43/43 Node contracts, 48/48 deployment PHP lints, 5/5 PHP behavior tests, release checksums, and `git diff --check`; local Rafter secrets is clean. Remote Rafter fast remains quota-blocked at 16/16 and paid Plus was not used.
- Production upload and live acceptance remain pending; no live catalog, order, payment, customer, or AI execution changed in this local batch.

## 2026-11-26 AI Website Improvement Plan reconciliation

- Traced the website checker's stale `$149 Website Speed Optimization` recommendation to the legacy services catalog while the live Woo product remained quote-only.
- Reused the existing published white-labeled `BrandDad AI Website Improvement Planner` flow and the existing authenticated AI execution API rather than creating a duplicate chatbot.
- Generalized one-paid-order/one-job enforcement from the Airbnb case to exact catalog-allowlisted one-time AI products, then connected `website-speed-optimization` to `website_plan`.
- Added a reversible Social-only product migration to `$19.99`, a plain-language product offer, a customer account form/result view, exact-owner result access, and an optional implementation-intent flag. Automatic site changes remain fail-closed until a secure connection, exact approval, verification, and rollback adapter exists.
- Live smoke exposed that the previous product route redirects to canonical slug `branddad-smartsites-website-optimizer`; the exact entitlement and migration allowlist were corrected to the canonical Woo product instead of changing an indexed URL.

## 2026-11-21 Directory response-integrity incident and repair

- Post-migration cache-bypass acceptance found that the live Directory Experience main file had been reduced to the one-line Suite URL instead of the reviewed PHP plugin. Fresh WordPress HTML and REST responses were therefore corrupted even though some cached pages still appeared normal.
- Revalidated the complete local `0.68.15` source before recovery: it begins with `<?php`, contains the Directory Suite UUID exactly once, passes `php -l`, both Directory contracts, `git diff --check`, and a file-specific local Rafter secret scan. The required remote fast scan remains quota-blocked at 16/16; paid Plus was not used.
- Uploaded the exact 145,636-byte reviewed `0.68.15` file to the existing StartHost plugin path. StartHost reported `1/1 Uploads` and `Completed`; a read-only Code Editor inspection then showed the PHP header, version `0.68.15`, and the correct fixed Suite constant.
- Fresh production acceptance now passes: the add-listing REST response parses as JSON; Home, All Categories, Restaurants, canonical Events, canonical Jobs, Add Listing, `/events/`, and `/jobs/` return HTTP 200 with substantial HTML; every tested public page contains the Directory Suite and none contains the superseded assistant or raw one-line Suite response.
- The exact `0.68.14` rollback file remains preserved locally but was not needed. No Directory data, customer record, listing, payment, subscription, FormWise content, or Social file changed during the repair.

## 2026-11-21 FormWise domain-restricted Suite production migration

- Added the exact production origins to the provider-managed Suite allowlists: `https://branddad.social` for BrandDad Social Sales Assistant and `https://directory.branddad.social` for BrandDad Directory Concierge. Both one-Agent Suites remain published on `ai.branddad.social` with session context off.
- Preserved exact live rollback copies before changing either host. StartHost File Manager then saved Social MU plugin `0.4.2` with Suite `e49a28ba-e73c-4c4e-b945-92018cd47034` and Directory Experience `0.68.15` with Suite `32733848-06ea-47ad-bff9-4a95b9a0e3c1`.
- A fresh Social homepage launcher opened the new white-label Sales Suite successfully. Cache-bypass HTTP checks found the new Suite ID and no previous Agent ID on Social Home, Directory Home, All Categories, Restaurants, and the canonical Events/Jobs result pages.
- File-specific PHP lint, Directory navigation/home contracts, `git diff --check`, and Rafter local secret scans pass. Manual OWASP web/LLM review found no new input, auth, payment, credential, tool, or data boundary: only fixed HTTPS URLs and version strings changed, while the existing iframe escaping, sandbox, referrer policy, and clipboard-only permission remain. Required remote `rafter run --mode fast` was attempted and rejected at the existing 16/16 quota; paid Plus was not used.
- The old standalone Agent URLs remain only as local rollback targets. No Agent prompt, publication, plan, customer, credit, payment, or customer record changed in this migration.

## 2026-11-20 FormWise domain-restricted Suite preparation

- Verified from FormWise documentation and the live builder that standalone Agent embeds have no URL-allowlist control; domain permissions are a Suite feature.
- Created two one-Agent Suites without changing the live WordPress embeds: Social Sales Assistant Suite `e49a28ba-e73c-4c4e-b945-92018cd47034` and Directory Concierge Suite `32733848-06ea-47ad-bff9-4a95b9a0e3c1`.
- Both Suites are published on the owned `ai.branddad.social` domain, have session context off, and currently remain `Restricted, no sites yet`. Their direct white-label share URLs return HTTP 200; no customer data, credentials, or access entitlements were added.
- Staged, but did not submit, the exact authorized origins: `https://branddad.social` for Sales and `https://directory.branddad.social` for Concierge. Clicking **Add** is a live permission change and is awaiting action-time confirmation. The live sites still use their previous standalone Agent embeds, so no visitor experience changed.
- Added `FORMWISE_DOMAIN_SUITE_SECURE_DESIGN.md` with the provider-supported allowlist architecture, trust boundaries, STRIDE review, abuse cases, deployment sequence, and rollback rules.

## 2026-11-20 FormWise assistant reconciliation

- Read the full authoritative Sales Assistant operating guide and verified catalog. Replaced the stale quote-only review-dispute entry with the live `$9.99` one-time Airbnb offer, one-case scope, customer-provided facts, editable-copy workflow, Airbnb-controlled outcome, and no-removal-guarantee language. Also removed a duplicated sentence fragment from the catalog.
- Found that the Sales Assistant's unpublished draft had also drifted from its stronger live prompt. Restored it exactly to the current live version, confirmed the draft/live diff is empty, and left production unchanged. Then ran three focused cases: price/scope, no-guarantee/no-submission, and three-review boundary cases all passed.
- Investigated an apparently inverted Directory Concierge draft. The live production prompt was already correct; the unpublished draft had drifted. Restored the draft exactly to live v2, confirmed `diff_agent_draft` reports no changes, and passed identity, Social-service refusal, and location-first tests 3/3. No publication was needed.
- Swept six live Directory surfaces (home, all categories, restaurants, events, jobs, and add listing). Each returned HTTP 200, referenced the current Directory Concierge, and contained neither the superseded Directory Assistant ID/name nor the Social Sales Assistant ID.

## 2026-11-20 live route and conversion-link reconciliation

- Re-read the live WordPress REST index after the production deployment. All 15 expected BrandDad backend routes are registered; the previous `rest_no_route` checklist blocker was stale and is now closed.
- Sampled eleven customer/admin GET routes anonymously. Every route returned HTTP 401 `rest_forbidden`; the public sales catalog returned HTTP 200 with the authoritative Business Essentials offer.
- Extracted the real internal anchors from Social Home and Services, discarded scripts, fragments, mail/phone actions, account/checkout routes, and add-to-cart mutations, then fetched 61 unique public destinations with a four-request throttle. All 61 returned HTTP 200.
- Re-audited FormWise from the signed-in organization connection. Sales Assistant, Directory Concierge, and the superseded Directory Assistant remain published with `embedding=anywhere`, empty `allowedSites`, and public direct links. Domain restriction is a live access-permission change and remains pending an exact action-time confirmation in FormWise's Publish/Share controls.

## 2026-11-20 Airbnb production copy reconciliation

- Preserved Cursor's newer `0.5.24` public-page work and merged the one-case Airbnb copy into that source instead of overwriting it with the older Codex variant. Production launch pages are now `0.5.25`; StartHost reported the single-file upload complete.
- Live Services and product-page smoke checks show the one-Airbnb-review scope, `$9.99 one time`, staged-checkout notice, no `Add to cart`, and no visible legacy multi-platform quote copy.
- A remaining legacy description was isolated to the HTML metadata layer. Cursor source `0.5.26` now repairs only the exact Airbnb product's existing description meta tag at the final response boundary, without a database mutation or duplicate tag. Focused launch, heading, contrast, syntax, diff, and secret checks pass. After exact action-time confirmation, StartHost reported the single-file production upload complete.
- Two independent cache-bypass live requests returned HTTP 200 with exactly one description meta tag containing the one-Airbnb-case scope and `$9.99 one time`. Visible legacy quote/multi-platform copy is absent, the Services page stamps `0.5.26`, and checkout remains disabled.
- Manual Rafter review found the new callback has no request parameters, SQL, auth, payment, credential, filesystem, deletion, or external-fetch behavior; it matches one existing description tag and emits an escaped fixed string. Required remote fast scanning was attempted again and remains blocked at 16/16; no paid Plus scan was used.

## 2026-11-20 Airbnb one-review appeal product

- Corrected the missing commercial model for the existing Review Dispute product: it is now specified as **Airbnb Review Appeal Assistant — One Review**, a proposed $9.99 one-time purchase, separate from the $9.99/month Review Assistant.
- Reused the already published, white-labeled FormWise Review Dispute flow (`86c87c94-2054-4641-87e1-2a70a0a9b1d4`) instead of creating a duplicate bot. Its published field ids and enum values were read back and pinned in the execution contract.
- Added one-order-line/one-case backend enforcement to the authenticated AI job API. The browser cannot choose Airbnb/provider/flow/order/customer/price; the backend derives the completed or processing Woo order owner and exact product line, reserves atomically, attaches the reservation to the private job before scheduling, revalidates payment/refund state immediately before the provider request, commits only after a usable result, and releases a definite failure.
- New orders capture immutable product identity, the product is sold individually, and checkout requires a linked customer account. Inputs are allowlisted, capped at 3,000 characters per narrative field, and require the exact authorization affirmation.
- Rewrote the staged launch copy around one review, one payment, a copy-and-paste message, customer control, redaction, and no removal guarantee. The legacy vague quote/multi-platform positioning is removed from the reviewed source.
- Added the secure design, API contract, entitlement rules, product catalog row, and Cursor handoff. Checkout remains staged until hosted payment → entitlement → result → no second case → failed-run release → refund denial acceptance passes.
- Local verification passes 40/40 Node contract files, 45/45 deployment PHP lints, 4/4 standalone PHP tests, focused FormWise schema checks, and `git diff --check`. `rafter secrets .` found no secrets. Manual OWASP web/API/LLM review found no unresolved critical issue in this diff: customer identity comes from the session, object ownership is enforced, output is stripped/bounded, provider origin/flow are fixed, redirects are off, and the AI has no submission or account tools.
- Required `rafter run --mode fast` was attempted and rejected because the account remains at 16/16 fast scans. No paid Plus scan was used. No production price, product, order, payment, provider execution, customer record, or live checkout changed in this batch.
- Production deployment completed through the authenticated StartHost File Manager for the three reviewed modules: `bds-ai-commercial-catalog-mu.php`, `bds-ai-execution-mu.php`, and `bds-ai-launch-pages-mu.php`. The upload UI reported all three files completed.
- Live smoke verification now returns the one-Airbnb-review Services copy and the `$9.99 one time for one Airbnb review case` product-page copy. The product remains non-purchasable with the final one-case delivery-testing notice, and the protected AI tools route returns HTTP 401 anonymously rather than `rest_no_route`.

Updated: 2026-11-20

## 2026-11-20 release-integrity refresh

- Audited the prepared 2026-11-19 archives and found four source files that changed after packaging. The older archives remain immutable for history but are explicitly marked stale for those files.
- Refreshed `SHA256SUMS.txt` to the current reviewed `deploy/` sources and added `STAGING_SHA256SUMS.txt` for the exact reporting-stage upload pair.
- Added an automated release checksum contract so later source changes cannot silently leave the source manifest stale.
- Validation passes 38/38 Node contract files, 43/43 recursive PHP syntax checks, `git diff --check`, and local secret scanning. Remote Rafter fast scanning remains quota-blocked.
- This improves deployment safety but does not replace the pending hosted upload or hosted 10/10 reporting-stage acceptance.

## 2026-11-20 evidence-stage monthly customer reporting

- Added backward-compatible `delivery_outcomes` to the authenticated monthly value report with stable `generated`, `approved`, `submitted`, `published`, and `measured` stages.
- `generated` counts only customer-owned AI jobs already committed as `completed` and labels the unit `completed_ai_jobs`. Approval, submission, publication, and outcome measurement remain zero/`unavailable` until authoritative customer/provider/analytics events exist.
- Existing job-status/tool/credit, monitoring, inquiry, cost, truncation, and unavailable-metric fields are preserved. The route, permissions, author scope, 24-month UTC window, and 500-job cap are unchanged.
- Added an exact-host, read-only staging helper for the two marker-owned non-admin fixtures. It verifies per-fixture completed-count consistency, exact stage keys/semantics, and existing-field compatibility without creating or changing records.
- Secure design and ASVS L2 web/API review are recorded. Focused contracts pass; the full local suite passes 37/37 Node contract files, 43/43 PHP syntax checks, and `git diff --check`. Local secret scanning is clean; remote Rafter remains quota-blocked at 16/16.
- Re-authenticated StartHost File Manager, uploaded the exact checksum-verified customer-status module and staging-only acceptance helper to the isolated staging MU directory, and observed both uploads complete.
- Hosted acceptance returned `complete=true` with all 10 checks true and no errors: dependencies/fixtures verified; report bounds; exact stage keys; generated/completed alignment and unit; unavailable/zero later stages; and preservation of existing fields.
- Post-deployment smoke kept staging HTTP 200 with `noindex`, protected customer routes HTTP 401 anonymously, and the production acceptance route HTTP 404. Production remains unchanged.

## 2026-11-20 hosted lifecycle truncation stress attempt and recovery

- Added a canonical-host, route-driven, persistent state machine intended to seed 5,000 private non-financial lifecycle-schema rows, verify the production aggregate's truncation flag, and delete only its exact rows in reverse batches.
- Local secure design and ASVS L2 web/API review cover fixed server scope, HMAC ownership, collision denial, route-only execution, resumability, bounded output, exact cleanup, and recovery after hard PHP timeout. The focused contract now passes 28 assertions.
- The shared host exceeded its safe request window before target. Creation was disabled rather than continuing load. Recovery queried only the dedicated `staging_truncation` object type, capped discovery at 5,001, verified exact fixture author/user/type/object/date/HMAC key and contiguous offsets, and found 1,560 rows—including rows written before a timed-out request could persist its state.
- All 1,560 synthetic rows were removed in guarded 20-row batches. Hosted final evidence reports `cleanup_complete=true`, `summary_restored=true`, and `state_removed=true`; the staging homepage remains HTTP 200 with `noindex`, and production has no route (HTTP 404).
- The final report intentionally remains `complete=false` with `host_execution_ceiling`; `target_created` and `truncation_flag_true` are false. No customer, payment, order, subscription, provider, message, production record, or pre-existing lifecycle row was created, changed, or deleted.
- The 5,000-row truncation proof now requires a higher-capacity isolated environment or WP-CLI/database-fixture tooling. It is not a production-readiness pass and remains unchecked.

## 2026-11-20 hosted lifecycle UTC-boundary acceptance

- Added a canonical-host, one-time staging harness that creates four private, non-financial lifecycle events for the existing marker-owned non-admin fixture at the exact prior-second, month-start, month-end, and next-second UTC timestamps.
- The harness reuses the production `bds_lifecycle_admin_summary()` instead of duplicating its query. It requires exactly the start/end events to increase the current-month count by two, while gross, refund, and net currency aggregates remain unchanged.
- Every GMT/local date is read back. All event keys are collision-checked before mutation, and cleanup requires the request-created id plus the exact fixture user, type, object identity, and HMAC-derived key. The original lifecycle summary and current-user context must be restored before completion.
- Secure design and ASVS L2 web/API review are recorded. The new contract passes 17 assertions; the full local suite passes 35/35 Node contract files, 41/41 PHP syntax checks, and `git diff --check`. Local secret scanning is clean; required remote `rafter run` remains quota-blocked at 16/16 and paid Plus was not used.
- Uploaded the reviewed helper to isolated staging. Hosted evidence returned HTTP 200, `complete=true`, all 15 runtime checks true, and no errors. The staging homepage remained HTTP 200 with `noindex`; production exposed no acceptance route (HTTP 404).
- The four synthetic events were deleted and the complete original monthly event/customer/financial summary was restored. No customer, order, subscription, payment, refund, gateway, email, provider call, or production record was created or changed.
- This closes inclusive current-month UTC boundary acceptance. The separate 5,000-event truncation stress gate, Stripe settlement/webhook evidence, and accounting reconciliation remain open.

## 2026-11-20 staging launch-catalog fixtures preparation

- Added an exact-host, fail-closed staging fixture for AI Studio Starter ($14.99/50 credits), AI Local SEO ($19.99/60), AI Lead Assistant ($19.99/80), and AI Social Growth ($29.99/150).
- The helper cross-checks every price, allowance, and `launch_candidate` state against the authoritative catalog and preflights all four slugs before the first write. Only exact marked simple-product fixtures can be reused; any unmarked collision aborts the run.
- Products are catalog-hidden, virtual, sold individually, monthly, no-expiry, zero-setup, zero-trial staging records. The helper creates no customer/order/subscription/payment/message/provider call and contains no deletion primitive.
- Secure design and ASVS L2 web/API review are recorded. The fixture contract passes 22 assertions; the full local suite passes 34/34 Node contract files, 40/40 PHP syntax checks, and `git diff --check`. Local secret scanning is clean; required remote `rafter run` remains quota-blocked at 16/16 and paid Plus was not used.
- Uploaded the reviewed fixture helper to isolated staging. Hosted evidence returned `complete=true` with all 4 product checks true and no errors. Each product page returns HTTP 200 with the expected price and `noindex`; production exposes no fixture route (HTTP 404), and public sales chat remains default-off (HTTP 503).
- The four launch-candidate slugs now resolve to deterministic hidden staging products for link/checkout integration testing. No gateway, order, subscription, customer, provider, message, production product, or existing agreement changed.

## 2026-11-20 sales-assistant grounding/cost acceptance preparation

- Added an exact-host, one-time staging harness around the existing public BrandDad salesperson. A visibly dummy execution key enables only the acceptance request, and every request to the fixed FormWise endpoint is intercepted locally; unexpected or out-of-context provider traffic fails closed.
- The harness verifies owned-origin enforcement, raw-size denial, authoritative checkout mapping, SEO/lead/social recommendation order, server-owned product links, hostile model HTML/link stripping, signed session validity/tamper/expiry/client binding, server-side continuation, three-call daily cost cap, ten-per-minute client cap, and exact state restoration.
- The runner creates no user, lead, post, AI job, order, subscription, payment, email, or scheduled task. The report is exact-host, request-input-free, and boolean-only; production remains default-off after the one-time report is stored.
- Secure design and the ASVS L2 web/API plus OWASP LLM manual review are recorded. The new static contract passes 39 assertions; the full local suite passes 33/33 Node contract files, 39/39 PHP syntax checks, and `git diff --check`. Local secret scanning is clean; required remote `rafter run` remains quota-blocked at 16/16 and paid Plus was not used.
- Uploaded helper 0.1.0 to isolated staging. Its first hosted pass returned `complete=true` with all 31 runtime checks true while specialized products were absent, proving unavailable-offer link denial plus all origin/body/output/session/cost/state controls.
- After creating the four hidden launch-product fixtures, upgraded the helper to 0.1.1 under a fresh report key and reran it. Hosted evidence again returned `complete=true`, 31/31 checks true, and no errors—now requiring authoritative staging product links for Local SEO, Lead Assistant, Social Growth, and the Business Essentials fallback while preserving all security and cost controls.
- Post-run smoke kept staging home/product/catalog HTTP 200 with `noindex`, production exposed no acceptance route (HTTP 404), and `/sales/chat` returned to its default-off HTTP 503 state. No real FormWise credit, customer, lead, order, payment, email, or production data was used.
- This closes both fail-closed missing-product behavior and successful authoritative-link behavior under abuse caps. Public enablement still requires a least-privilege execution key plus measured real FormWise cost and answer-quality acceptance; the harness deliberately does not claim those.

## 2026-11-20 hosted Woo refund-hook acceptance preparation

- Added a canonical-host, one-time staging harness for one synthetic $29.99 Woo order, a $5.00 partial refund, and a $24.99 remaining refund. Both refunds use WooCommerce's real `wc_create_refund()` and `woocommerce_order_refunded` path with `refund_payment=false` and `restock_items=false`; no gateway, card, transaction, provider, or production system is contacted.
- The harness calls only the lifecycle listener for its synthetic payment evidence, avoiding the broader sales-lead fan-out. It snapshots the existing `.invalid` fixture lead and requires the complete metadata snapshot to remain unchanged.
- The synthetic order is marker-owned before its completed transition. WordPress mail is suppressed only while the exact synthetic request is active. Hook replays must reuse the original private lifecycle rows, and aggregate evidence must change by exactly +2999 USD gross, +2999 refunds, and zero net.
- Cleanup hard-deletes only the request-created events/refunds/order after exact user, type, object, parent, and marker checks. The public evidence route is parameter-free, exact-host, GET-only, and boolean-only.
- Rafter secure design plus the ASVS L2 web/API manual review are recorded. Local secret scanning is clean. Required remote `rafter run` was attempted and is still quota-blocked at 16/16; paid Plus was not used.
- Local validation passes the new 41-assertion refund contract, all 32 Node contract files, 38 PHP syntax checks, and `git diff --check`.
- Uploaded the reviewed helper to isolated staging. Hosted evidence returned `complete=true` with all 30 runtime checks true and no error codes: real partial/full Woo refund hooks, exact 500/2499 minor-unit rows, duplicate hook idempotency, fully refunded order state, +2999 gross/+2999 refunds/zero net deltas, no gateway or email delivery, unchanged fixture lead, and exact event/refund/order cleanup.
- Post-run smoke kept the staging homepage and Business Essentials product at HTTP 200 with `noindex`; the sales catalog remained HTTP 200; account and finance routes denied anonymous access with HTTP 401; production exposed no acceptance route (HTTP 404).
- This closes the hosted Woo partial/full refund-hook gate. Stripe refund webhooks, bank settlement, live card refunds, UTC month boundaries, the 5,000-event truncation flag, and accounting reconciliation remain outside this synthetic test.

## 2026-11-19 synthetic subscription-lifecycle acceptance preparation

- Added an exact-host, one-time staging harness that creates only marker-owned synthetic Woo orders and one WPS subscription for the existing non-admin fixture, invokes the production trial/grant/revoke/reconcile functions, and deletes the exact fixtures afterward.
- The helper sorts before the production subscription module so an acceptance-only dummy provisioning configuration can exist for one request. Every FormWise end-user request is intercepted locally; any request outside the exact acceptance context fails closed, and no real provider or gateway can run.
- Acceptance covers authoritative seven-day trial metadata/history/25-credit access; zero-dollar trial grant denial; paid renewal matching and grant; replay idempotency; per-paid-order allowance cycles; failed-latest-order no-fallback; on-hold revocation; duplicate callback idempotency; same-order reactivation without credit reset; cancellation/history preservation; provider failure/retry; exact scheduled-job cleanup; lifecycle-event cleanup; exact user-state restoration; and no real gateway.
- The Rafter secure-design and L2 web/API review walks are recorded. Exact markers protect every deletion; the report is boolean-only and exact-host gated. Local secret scanning found no secrets. Required `rafter run` was attempted and remains quota-blocked at 16/16; no paid Plus scan was used.
- Local validation passes 31/31 Node contracts, 3/3 PHP compatibility tests, 31/31 deployment PHP lints, and `git diff --check`. The new helper contract contains 44 security/behavior assertions.
- The first hosted run failed safely on four assertions while all isolation/cleanup checks passed. Three were harness timing/shape expectations; the fourth exposed a real reactivation defect: the legacy active-status hook used the original parent order instead of the latest authoritative paid renewal, allowing an incorrect allowance-cycle advance after renewal.
- Corrected the production subscription adapter to use `bds_ai_subscription_current_paid_order()` for legacy active-status reconciliation, bumped it to 0.5.1, expanded its contract, and prepared acceptance helper 0.1.1 under a fresh one-time report key. The reviewed release copy and ZIP match SHA-256 `5D8BBE37A65334CA0A50EEDA5AFD9E8589118F9FBE2A59AED612DE55BB20CAAA`.
- After confirmation, uploaded adapter 0.5.1 and helper 0.1.1 to isolated staging. Hosted evidence returned `complete=true` with all 36 checks true and no error codes, including trial/paid resolution, replay, two renewal cycles, failed-latest-order no-fallback, immediate on-hold/cancellation revocation, duplicate callback idempotency, same-order reactivation without credit reset, provider failure/retry, provider isolation, and exact cleanup/restoration.
- Post-run smoke kept the staging homepage and Business Essentials product at HTTP 200 with `noindex`, public sales catalog at HTTP 200, and nine private customer/admin routes plus trial at HTTP 401 anonymously. Production exposed no acceptance route (HTTP 404).
- This synthetic test does not replace Stripe test checkout/webhooks or a real FormWise mutation; no real gateway, provider, customer, message, or production mutation occurred.

## 2026-11-19 hosted website-monitoring acceptance

- Added a revalidated internal monitoring-plan candidate hook so isolated staging can exercise the real service without creating a fake Woo order or subscription. Hook output is still restricted to paid mode and the fixed monitoring-plan allowlist.
- Added an exact-host, one-time staging harness that enables monitoring for one request, suppresses the recurring scheduler, uses only marker-owned non-admin fixtures, restores all fixture metadata, and exposes boolean-only evidence.
- Acceptance covers anonymous denial; local/private/credential/port rejection; real public-DNS fetches to BrandDad staging; bounded measurements and hash-only retention; value-report deltas; active/stale locks; simulated network failure; no-follow redirect behavior; URL-change and plan-loss shutdown; manual rate limiting; and cross-account report isolation.
- Added 54 staging security/behavior assertions and expanded the main monitoring contract to 22 checks. The complete local suite passes 26/26 Node contracts, three PHP compatibility suites, 26 deployment PHP syntax checks, and `git diff --check`.
- Rafter secure-design ingestion/threat-model and API/web-app review walks were completed. Local secret scanning found no secrets; required remote fast SAST/SCA was attempted and remains quota-blocked at 16/16. Paid Plus was not used.
- After explicit action-time confirmation, uploaded the revised monitor and exact-host helper to isolated staging and triggered the one-time run.
- Hosted evidence returned `complete=true` with all 27 checks true and no error codes: fixture/anonymous controls; revalidated plan; SSRF rejection; public DNS; authorization; real owned-host fetch; bounded measurements/hash-only storage; exact monthly/value-report deltas; lock behavior; network failure; no-follow redirect; URL/plan shutdown; manual rate limiting; tenant isolation; metadata restoration; and no recurring schedule.
- Post-run smoke kept the homepage, product, and public catalog at HTTP 200; staging remained noindex; anonymous account/value/AI/onboarding/monitoring/finance routes returned HTTP 401. The production evidence route returned HTTP 404.
- No real customer entitlement, message, provider call, recurring job, payment, or production mutation occurred. Two bounded HTTPS checks reached only BrandDad's own staging host; the synthetic network failure made no outbound call.

## 2026-11-19 hosted provider-cost acceptance

- Corrected a verified-cost input defect where a negative PHP integer could be converted to a positive value by `absint`; signed integers, fractional values, invalid timestamps, and all other malformed accounting inputs now fail closed before normalization.
- Added an exact-host, one-time staging harness for provider-cost authorization, validation, HMAC idempotency, privacy, grouped aggregation, contribution math, incomplete-coverage labeling, and invalid-period handling.
- The harness uses one fixed 137-cent synthetic staging fixture and compares deltas only. Its public evidence is boolean-only and creates no user, administrator, order, subscription, payment, refund, provider call, message, entitlement, or production mutation.
- Added 42 staging security/behavior assertions and expanded the ledger contract to 19 checks. The complete local suite passes 25/25 Node contracts, three PHP compatibility suites, 25 PHP syntax checks, and `git diff --check`.
- Rafter secure-design and API review walks were completed. Local secret scanning found no secrets; remote fast SAST/SCA was attempted and remains quota-blocked at 16/16. Paid Plus was not used.
- After explicit action-time confirmation, uploaded the corrected ledger and exact-host acceptance helper to isolated staging and triggered the one-time run.
- Hosted evidence returned `complete=true` with all 24 checks true and no error codes: non-admin denial; invalid provider/product/basis/currency/amount/timestamp/idempotency rejection; private storage; duplicate reuse/single-row storage; hashed-reference privacy; untrusted metadata stripping; exact provider/product/cost/contribution deltas; explicit incomplete coverage; and invalid-period rejection.
- Post-run smoke kept the homepage and product at HTTP 200/noindex, the public sales catalog at HTTP 200, and anonymous account/value/AI/onboarding/finance routes at HTTP 401. The production evidence route returned HTTP 404.
- No real provider expense, payment, refund, customer charge, message, provider call, entitlement, or production mutation occurred.

## 2026-11-19 hosted customer API acceptance

- Added one exact-host harness covering onboarding validation/locking and customer value-report tenant isolation in a single batch.
- It tests localhost/private-IP rejection, 121-character field rejection, unsupported enum rejection, unknown-only updates, active-lock conflict, stale-lock recovery, one-version advancement, profile isolation, completed/failed job deltas, completed-only credit counting, cross-account job exclusion, safe status output, and invalid reporting periods.
- Added 30 security/behavior assertions. The complete local suite passes 24/24 Node contracts, three PHP compatibility suites, four PHP syntax checks, and `git diff --check`.
- Local Rafter secret scans found no secrets; manual review found no exposed ids/profile/totals, browser input, credential, user/admin/order/subscription/payment creation, fetch, message, provider run, or post/user deletion. Remote fast scan remains quota-blocked at 16/16; paid Plus was not used.
- After explicit action-time confirmation, uploaded the helper to isolated staging and triggered its one-time run.
- Hosted evidence returned `complete=true` with all 17 checks true and no error codes: URL/field/enum/unknown-key validation, active-lock denial, stale-lock recovery, one-version advancement, profile isolation, completed/failed job deltas, completed-only credits, cross-account exclusion, safe status output, and invalid period rejection.
- Post-run smoke kept the homepage at HTTP 200/noindex, catalog and product at HTTP 200, and anonymous AI/account/value/onboarding routes at HTTP 401. The production evidence route returned HTTP 404.
- No real customer, payment, message, provider request, entitlement, or production mutation occurred.

## 2026-11-19 hosted lifecycle acceptance

- Added an exact-host, one-time lifecycle harness that reuses the marked non-admin staging subscriber and creates no user, administrator, Woo order, subscription, payment, or refund object.
- It proves subscriber analytics denial, unknown-event rejection, duplicate-event id reuse with one stored row, privacy stripping of unallowlisted email/message keys, exact stored financial metadata, gross/refund/net aggregate deltas, and invalid-period rejection.
- Added 26 security/behavior assertions. The complete local suite passes 23/23 Node contracts, three PHP compatibility suites, five PHP syntax checks, and `git diff --check`.
- Local Rafter secret scans found no secrets; manual review found no exposed ids/amounts/metadata, input surface, network call, message, deletion, provider execution, or production mutation. Remote fast scan remains quota-blocked at 16/16; paid Plus was not used.
- After explicit action-time confirmation, uploaded the helper with the provider-failure harness and triggered its one-time run on isolated staging.
- Hosted evidence returned `complete=true` with all 12 checks true and no error codes: dependencies, marked non-admin owner, analytics denial, unknown-type rejection, duplicate reuse/single-row storage, metadata privacy, exact financial fields, gross/refund/net deltas, and invalid-period rejection.
- The production lifecycle-evidence route returned HTTP 404. No real order, payment, refund object, message, provider execution, customer record, or production mutation was created.

## 2026-11-19 hosted AI provider-failure acceptance

- Added an exact-host, one-time staging harness that reuses the marker-owned non-admin subscriber and refuses to run if a FormWise execution key is configured.
- It reserves five fixture credits through the production ledger, creates one private pending AI job, invokes the production worker, and requires `execution_not_configured` to fail closed before any provider request.
- Acceptance requires the reservation to be released, used credits to remain zero, and a second worker invocation to leave both values unchanged.
- Added 25 security/behavior assertions. The complete local suite passes 22/22 Node contracts, three PHP compatibility suites, three PHP syntax checks, and `git diff --check`.
- Local Rafter secret scans found no secrets; manual review found no input surface, credential exposure, user/admin/order/payment creation, direct network call, message, or deletion. Remote fast scan was attempted and remains quota-blocked at 16/16; paid Plus was not used.
- Uploaded in the same confirmed staging batch and triggered one time.
- Hosted evidence returned `complete=true` with all nine checks true and no errors: provider absent, credit reserved, fail-closed status/code, reservation released, used credits unchanged, and replay without double deduction.
- Post-run staging smoke kept the homepage at HTTP 200/noindex, catalog and product at HTTP 200, and anonymous AI/account/onboarding/admin routes at HTTP 401. The production evidence route returned HTTP 404.
- No FormWise request or credit spend, real payment, message, administrator, customer entitlement, or production mutation occurred.

## 2026-11-19 authenticated staging acceptance

- Added an exact-host, one-time staging harness for authenticated authorization and ownership checks without exposing a login credential or creating an administrator.
- The harness creates at most two marker-owned subscriber fixtures with random undisclosed passwords, verifies anonymous denial and authenticated permission acceptance, exercises onboarding optimistic concurrency and tenant isolation, and verifies AI-job owner access plus cross-account 404 behavior.
- Its evidence endpoint is available only on the configured staging home host and exposes allowlisted booleans and bounded error codes—never user ids, email, password, cookie, nonce, profile data, or job content.
- Added 23 static security/behavior assertions. The complete local suite passes 21/21 Node contracts, three PHP compatibility suites, two PHP syntax checks, and `git diff --check`.
- Local Rafter secret scans found no secrets. Manual review found no privilege elevation, caller-controlled input, credential disclosure, outbound request, payment, provider execution, message, or deletion. Required remote fast scan was attempted and remains quota-blocked at 16/16; paid Plus was not used.
- After explicit action-time confirmation, uploaded the reviewed helper to the isolated staging MU directory and triggered its one-time run.
- Hosted evidence returned `complete=true` with all nine checks true and no error codes: dependencies, non-admin roles, anonymous denial, authenticated access, onboarding owner update, stale-version denial, tenant isolation, owner job read, and cross-account 404.
- Post-run smoke tests kept the staging homepage, sales catalog, and Business Essentials product at HTTP 200; anonymous AI tools, account status, onboarding, and value-report routes remained HTTP 401.
- The production staging-evidence route returned HTTP 404, confirming the helper was not deployed there. No payment, message, FormWise execution, administrator, production mutation, or exposed credential was created.

## 2026-11-19 FormWise published-contract audit

- Re-read the connected BrandDad Social FormWise workspace without mutating it or spending execution credits.
- Reconfirmed the published workflow and App UUIDs referenced by the backend, plus the exact question keys, required states, and enum values for every customer-facing AI tool in the execution catalog.
- Confirmed the backend's fixed API-v1 Flow/App endpoints, keyed Flow payload, single-message App payload, and server-only bearer-auth shape remain aligned with FormWise's official External API contract.
- Added a regression contract covering six provider assets, 23 published enum values, all referenced question keys, endpoint construction, payload construction, and credential handling.
- No FormWise content, customer, entitlement, plan, portal, WordPress host, payment, or production record changed. A real provider execution remains pending an approved server key and credit-consuming staging acceptance.

## 2026-11-19 hosted staging Business Essentials fixture activation

- Uploaded the reviewed exact-host fixture helper to the isolated staging MU directory after explicit action-time confirmation.
- Triggered staging WordPress and verified the public catalog now returns the single canonical `ai-business-essentials` offer at $29.99 with a staging-only product URL and `for_sale=true`.
- Verified the direct product URL returns HTTP 200, remains `noindex`, contains the staging-only/not-production disclaimer, displays $29.99, uses `Subscribe monthly`, and is catalog-hidden/virtual/sold-individually in the Woo Store API.
- Added the product to a disposable anonymous staging cart and verified product id 15, quantity maximum 1, price 2999 minor units, no shipping requirement, and no available payment method. No checkout, order, account, subscription, payment intent, charge, email, or provider execution was created.
- Verified home/REST/catalog remain HTTP 200 and anonymous AI tools, account status, trial, onboarding, and admin analytics remain HTTP 401.
- The helper writes the exact one-month/seven-day metadata and reads every field back before its internal completion state. Independent phpMyAdmin row evidence was not captured because the hosting SSO did not open the selected database session; do not call the trial lifecycle independently database-proven yet.
- Production remains unchanged.

## 2026-11-19 staging Business Essentials fixture preparation

- Added a staging-only, exact-host-pinned Woo fixture helper for one hidden `ai-business-essentials` product at $29.99/month with a seven-day free trial, zero signup fee, and 75-credit customer metadata.
- The helper accepts no request input, creates no order/customer/subscription/payment, changes no gateway/provider setting, performs no network request, and refuses to modify any same-slug product that lacks its staging marker.
- Added post-save read-back verification for the product identity, status, hidden visibility, price, virtual/sold-individually settings, and every metadata field before the helper can mark itself complete.
- Added 19 static security/behavior assertions. The full local suite now passes 19/19 Node contract files plus all three PHP compatibility suites.
- PHP syntax, local Rafter secret scan, and `git diff --check` pass. Required remote fast Rafter scan was attempted and remains quota-blocked at 16/16; paid Plus was not used.
- The helper is prepared locally only. Uploading it will create a hidden product in the isolated staging database and therefore remains a separate action-time-confirmed step. Production is unchanged.

## 2026-11-19 Business Essentials identity correction

- Read-only HTTP evidence confirmed the real public Woo product is `/product/ai-business-essentials/` (HTTP 200); `/product/branddad-ai-business-essentials/` returns HTTP 404.
- Corrected the trial recognizer, consented free-Directory membership bridge, and lifecycle analytics metadata to use the same authoritative `ai-business-essentials` slug as the commercial catalog and Woo order resolver.
- Added a seven-assertion cross-module identity contract that also rejects the obsolete slug from deploy modules.
- Bumped only the affected internal module versions: trial 0.1.1, Directory membership bridge 0.1.1, and lifecycle events 0.4.1. No price, product, order, subscription, customer record, or checkout state changed.
- All 18 Node contract suites, three PHP compatibility suites, three affected PHP syntax checks, and `git diff --check` pass.
- File-specific Rafter secret scans pass. Required remote fast SAST/SCA was attempted and remains blocked at 16/16 quota; paid Plus was not used.
- The corrected modules were subsequently uploaded and smoke-tested on hosted staging. Production remains unchanged pending full acceptance.

## 2026-11-19 hosted staging commerce dependency batch

- Copied the already installed WooCommerce, WooCommerce Stripe Gateway, and Subscriptions for WooCommerce plugin code from the Social host into the isolated hosted staging install. No production plugin, setting, order, subscription, or customer record was changed.
- Added and ran a one-time staging-only MU activator that is exact-host pinned, has a literal three-plugin allowlist, accepts no request input, performs no network request, and becomes inert after recording completion.
- Verified the valid-TLS staging hostname returns HTTP 200 with `noindex`, the BrandDad namespace still exposes 21 routes, and anonymous customer/admin endpoints continue to fail closed with HTTP 401.
- Verified WooCommerce (`wc/v3` and Store API), WooCommerce Stripe REST routes, and Subscriptions for WooCommerce (`wsp-route/v1`) are active on staging.
- Verified the public BrandDad sales catalog returns HTTP 200 but remains safely non-purchasable: its single fallback offer has no purchase URL because the clean staging database has no approved Woo product fixture or product mapping yet.
- Added a 12-assertion static contract for the staging activator, then ran all 17 Node contract suites, all three PHP compatibility suites, the helper PHP syntax check, and `git diff --check`; all passed.
- Completed the file-specific local Rafter secret scan and manual OWASP review. The required remote fast scan was attempted but could not run because the account remains at its 16/16 quota; no paid Plus scan was used.
- Directorist, subscription/payment fixtures, FormWise server configuration, browser-session nonce acceptance, and real payment lifecycle acceptance remain outstanding. Production remains unchanged.

## 2026-11-19 deployment preparation batch

- Inspected the signed-in hosting File Manager read-only and verified separate WordPress roots for Social and Directory.
- Verified Social's live backend target at `public_html/branddad.social/wp-content/mu-plugins/` and Directory's root at `public_html/directory.branddad.social/`.
- Confirmed the host has an existing `_bds_deploy_backups/` area and started a fresh full files-and-databases control-panel backup before staging work.
- The owner reviewed the hosting panel's six detections and positively classified them as false positives. The flagged files were preserved; nothing was deleted or quarantined.
- Created `staging.branddad.social` with an isolated document root and a separate one-click WordPress database.
- Uploaded the checksum-reviewed Social archive to staging and placed all 16 MU modules in the staging `wp-content/mu-plugins/` directory. No production file was overwritten.
- Completed the isolated WordPress installation with a staging-only administrator and search-engine indexing discouraged.
- Verified the reviewed Social package activates cleanly on hosted WordPress: the `branddad/v1` namespace exposes 21 expected routes over the valid StartHost staging hostname.
- Verified anonymous access fails closed with HTTP 401 for AI tools, customer status, value reports, onboarding, monitoring, inquiry inbox, analytics, and finance endpoints. The public sales catalog returns HTTP 200.
- StartHost cannot issue its free wildcard certificate because `branddad.social` uses external nameservers. The host temporary staging URL has valid TLS; the custom staging hostname needs a certificate from the authoritative DNS/CDN provider before browser acceptance.
- Added `BRANDDAD_DEPLOYMENT_MANIFEST.md` with per-host module inventories, fail-closed switches, server-only configuration, staged deployment steps, rollback, and acceptance evidence.
- No production file, billing state, provider switch, message, or customer record was changed during this staging batch.

## 2026-11-19 provider-cost and preservation batch

- Audited the existing Partnero referral bridge and its prior deployment/verification evidence; preserved it instead of building a duplicate cookie/referral layer.
- Added `bds-provider-cost-ledger-mu.php`, a private append-only verified provider-cost ledger with HMAC idempotency and strict provider/basis/catalog/currency/amount/date validation.
- Added an admin-only contribution API that combines confirmed Woo lifecycle revenue/refunds with verified stored variable costs while explicitly marking incomplete cost coverage.
- Added a static contract suite covering private storage, authorization, no public write route, verified-only bases, catalog enforcement, bounds, idempotency, reporting caps, and non-misleading wording.
- No provider invoice, expense, profit, commission, or margin was invented.
- Completed a read-only live smoke: both homepages and REST indexes returned HTTP 200 with successful TLS verification; the Social Services page also returned 200.
- Confirmed the new `/branddad/v1` backend routes are not yet present in either live REST index. The package is reviewed and prepared, not deployed.
- Inspected the StartHost service overview read-only. It has no visible managed staging/clone feature, so validation cannot safely use the live document roots as a substitute for staging.
Branch: `codex/final-backend-20261119`
Worktree: `C:\Users\iamtd\Documents\Codex\branddad-codex-final-20261119`

## Completed and retained

- Preserved Cursor branch `cursor/branddad-revenue-20261118` and both dirty existing worktrees; no production or Cursor-owned file was overwritten.
- Reused the verified AI commercial catalog, Woo product mapping, upgraded Subscriptions for WooCommerce lifecycle bridge 0.5.0, and Directory free-AI ledger 0.1.0.
- Verified the FormWise organization, owner role, published app/agent/flow UUIDs, tier plans, and restricted customer portal.
- Added `bds-ai-execution-mu.php`: authenticated REST jobs, explicit workflow schemas, subscription-cycle and Directory-free metering, idempotency, verified async queueing, fixed provider origin, bounded results, and failure-safe allowance release.
- Added `bds-account-link-mu.php`: five-minute single-use HMAC account handoff between the two owned WordPress hosts, POST-only token transfer, replay protection, fail-closed source email verification, account reuse, and audit mapping.
- Added `bds-sales-assistant-api-mu.php`: default-off public BrandDad salesperson proxy, verified agent UUID, deterministic catalog offers, model-link stripping, owned-origin checks, client-bound conversation state, and serialized per-client/global cost limits.
- Completed the Rafter/OWASP manual security walk and local secret scan; the remote fast scan is recorded as quota-blocked.
- Added a default-off consent follow-up worker that reuses Cursor's existing consent list/copy, rechecks fresh consent, stops converted contacts, avoids uncertain duplicate delivery, and provides durable opt-out.
- Added a customer-owned onboarding REST API with strict profile fields, optimistic concurrency, paid/Directory-free access state, completed-job detection, and safe first-tool guidance.
- Added the authoritative seven-day trial backend: exact WP Swings metadata, 25-credit bounded ledger, one-trial history, paid/trial isolation, server-side trial tool allowlist, and prevention of full paid provisioning from a zero-dollar authorization order.
- Added a signed, replay-safe, consent-only Social-to-Directory free-membership bridge. It reuses/creates a private subscriber and never creates a public listing.
- Added unified customer status and evidence-based monthly value-report APIs. Reports count only actual customer-owned job records and explicitly mark unconnected outcomes/provider cost unavailable.
- Added a fail-closed Featured billing adapter around Cursor's rotation records: strict SKU allowlist, claimed-owner cart binding, exact subscription/payment linkage, real-geography requirement, capacity, renewal extension, failed-payment pause, paid-through cancellation, expiry, and refund handling.
- Added bounded daily subscription reconciliation across HPOS/legacy storage, latest-renewal selection, stale-lock recovery, and five-minute batch continuation. Reactivation no longer resets monthly credits unless a genuinely new paid order exists.
- Added an idempotent, privacy-limited lifecycle event ledger and admin analytics API. It records registration, trial activation, successfully provisioned payments, refunds, committed AI work, access revocation, Directory linking, and onboarding completion at the backend success points; reports separate gross, refunds, and net confirmed transaction events without calling them MRR or settled cash.
- Added a default-off BrandDad acquisition lead pipeline: owned-origin public capture, explicit privacy/email-consent separation, HMAC email deduplication, bounded rates and fields, deterministic catalog recommendations, verified registration/trial/checkout/payment/onboarding/revocation stages, admin pagination, opt-out propagation, and bounded anonymization of stale unconverted PII. It sends no message itself.
- Added a default-off daily website availability monitor for eligible paid plans: customer authorization attestation, onboarding-URL-only configuration, public-DNS/SSRF validation on every check, safe bounded no-redirect fetches, manual rate limits, per-customer/batch locks, Action Scheduler/cron queueing, plan-loss and URL-change shutdown, 24-month actual counters, lifecycle evidence, and customer value-report integration. It stores no response body and sends no alert.
- Added a default-off multi-tenant customer inquiry backend for eligible paid plans: one owner form reference, owned-origin hosted submission, honeypot and HMAC rate limits, mandatory privacy/contact consent, bounded fields, private owner-authored records, cross-account 404s, optimistic status workflow, real monthly lead counts, lifecycle evidence without PII, and bounded closed/lost anonymization. It sends no message.
- Added security design, contracts, handoff, audit, entitlement, product, test, blocker, and production-checklist documentation.

## Implemented but not yet deployed

- AI execution REST API and metering.
- Seven-day trial lifecycle and customer status/reporting APIs.
- Consented Social-to-Directory free membership provisioning bridge.
- Directory Featured billing lifecycle adapter (not activatable until SKUs/geography integration exist).
- Lifecycle analytics ledger and admin-only monthly aggregate API.
- Sales lead capture/stage API and consent-safe retention pipeline (public capture remains disabled until frontend/privacy/staging acceptance).
- Website monitoring API/worker and evidence reporting (execution remains disabled until real-host DNS/queue/fetch staging acceptance).
- Customer inquiry form/list/status APIs and actual lead reporting (backend runtime acceptance passed 34/34; capture remains disabled until Cursor's real form/inbox, browser nonce, consent copy, and any approved notification delivery pass).
- Cross-site account linking.
- Public sales-assistant proxy.
- Subscription bridge and free-AI ledger copied into the clean integration branch.

## 2026-11-27 AI-first website-check recommendations

- Reconciled the website checker with the approved white-label AI catalog instead of allowing high-priced legacy diagnostics to outrank current AI products.
- Performance signals now prefer the $19.99 one-time AI Website Improvement Plan; website/local-search signals prefer AI Local SEO Starter at $19.99/month; profile-copy gaps prefer AI Studio Starter at $14.99/month.
- The old $179 Website SEO Audit remains preserved for historical records but is excluded from new checker recommendations. Critical availability, HTTPS, form, and repair work remains hands-on because it requires authorized technical access rather than model output alone.
- Added deterministic recommendation priority, hit-count, and lower-price ordering with a four-result cap. Public copy stays BrandDad-only and does not expose the FormWise provider.
- Focused PHP behavior acceptance passed for SEO, performance, profile-copy, and critical-repair cases. The static contract passed 14/14 assertions, PHP syntax passed, and `git diff --check` reported only the expected line-ending notice.
- Rafter local secret scanning found no secrets. The mandatory remote fast scan was attempted again on the exact branch on 2026-11-27 and remained blocked at 16/16; no paid Plus scan was used.
- This update is reviewed locally and is not production evidence until the exact file is uploaded and the live checker is rerun.

## Next unblocked backend work

1. Add WordPress staging fixtures for request-idempotent replay, trial conversion, Directory bridge replay, browser-session nonce/onboarding concurrency, real Woo refund lifecycle, unsubscribe, and HPOS subscription discovery.
2. Connect Cursor's lead form to the new capture contract and exercise privacy acknowledgment, optional consent, deduplication, stage progression, unsubscribe, and retention in staging; enable capture only after acceptance.
3. Exercise one authorized public website through configure, async/manual check, DNS/redirect/error, plan-loss, URL-change, daily batch, and value-report paths on WordPress staging; then enable monitoring server-side.
4. Add trial reminder and monitor-alert delivery only after a verified communications provider and sender are available.
5. Connect Cursor's real hosted inquiry form and customer inbox to the accepted backend; validate browser REST nonce, final consent copy, and any approved notification delivery before enabling.
6. Add signed Stripe/Woo webhook reconciliation only if the installed gateway does not already provide authoritative Woo transitions.
7. Create/approve the four Featured Woo SKUs, connect Cursor listing selection/geography, then run the adapter's staging lifecycle test.
8. Extend customer value reports when real publishing adapters provide verified customer outcomes.

## Production status

Not deployed. Follow-up delivery is compiled default-off. No purchase, subscription change, provider run, email, WhatsApp message, social post, listing publication, or customer billing modification was performed by this branch.

## 2026-11-19 hosted account-link cryptographic acceptance

- Added a normalized, fixed-owned-host-revalidated current-host candidate seam so the Social-to-Directory protocol can be cryptographically exercised on one isolated staging host without broadening production hosts.
- Added an exact-host, one-time helper using a deterministic acceptance-only secret for one request. It validates email-verification scoping, token shape/claims/lifetime, audience switching, tamper/expiry/future/purpose/email-hash/issuer rejection, malformed/oversized rejection, replay claims, existing-account resolution, conflicting sessions, safe start forms, and privacy-bounded audit rows.
- The helper never invokes the consume handler, creates an account, sets an auth cookie, mutates user metadata, redirects, contacts the Directory, sends a message, or processes a payment.
- Replay and audit acceptance use exact option keys and restore/delete only their own values in `finally`; the test secret is unavailable after the report exists and is never exposed.
- Local validation passed: 30/30 Node contracts, 3/3 PHP compatibility tests, 30/30 deployment PHP syntax checks, and `git diff --check`.
- `rafter secrets .` passed with no detected secrets. Required `rafter run` fast was attempted and remains quota-blocked at 16/16; no paid Plus scan was used.
- After explicit action-time confirmation, uploaded the revised account-link module and exact-host helper to isolated staging and triggered the one-time report.
- Hosted evidence returned `complete=true` with all 30 checks true and no error codes: dependencies/fixtures; acceptance-secret and email-verification scoping; fixed-host revalidation; signed bounded claims and five-minute expiry; audience/tamper/time/purpose/email/issuer rejection; malformed/oversized rejection; atomic replay; existing-account resolution; conflicting-session detection; form safety; audit privacy; exact replay/audit/context restoration; and no cross-host request.
- Post-run smoke kept the staging homepage and Business Essentials product at HTTP 200 with `noindex`, the public sales catalog at HTTP 200, and nine private customer/admin routes at HTTP 401 anonymously. The production acceptance route returned HTTP 404.
- No account was created, no cookie/user metadata/redirect/network request/message/provider call/order/subscription/payment occurred, and production remained unchanged. Real two-host POST/cookie/session acceptance remains blocked by isolated Directory staging availability and a shared production-like secret.

## 2026-11-19 follow-up consent acceptance preparation

- Added an exact-host, one-time staging helper for the existing default-off follow-up worker. It validates fresh/stale consent rules, source normalization, opaque token/hash handling, token lookup, safe unsubscribe URLs, compare-and-set updates, persisted opt-out, reactivation blocking, disabled-worker no-op behavior, and rate bounds.
- The helper uses one exact fake `.invalid` consent row and one documentation-range IP rate key, refuses a fixture-key collision, and restores or removes only those exact test values in `finally`.
- It never enables the worker, defines a sender, calls `wp_mail()`, invokes the public unsubscribe handler, creates a user/lead/order/payment, or calls an external provider.
- Local validation passed: 29/29 Node contracts, 3/3 PHP compatibility tests, 29/29 deployment PHP syntax checks, and `git diff --check`.
- `rafter secrets .` passed with no detected secrets. Required `rafter run` fast was attempted and remains quota-blocked at 16/16; no paid Plus scan was used.
- Uploaded the exact-host no-email helper after explicit confirmation. Hosted runtime acceptance passed 26/26 checks with no error codes; the exact fake consent row, isolated rate counter, and original context were restored.
- Hosted smoke confirmed staging home/product HTTP 200 with `noindex`, protected routes HTTP 401 anonymously, lead capture remained HTTP 503 `lead_capture_disabled`, and production exposed no acceptance route. No email was sent and production remains unchanged.

## 2026-11-19 sales-lead acceptance preparation

- Added a restrictive retention candidate-id seam to the production lead pipeline. Values are normalized to at most 100 positive integers and can only add a `post__in` restriction; normal private type/status, age, and stage predicates remain authoritative.
- Added an exact-host, one-time staging acceptance helper covering owned-origin/body/rate controls, required privacy, account-email matching, verified/unverified consent, HMAC-email deduplication, private storage, safe response, deterministic recommendations, subscriber admin denial, lifecycle progression, unsubscribe suppression, retention, cleanup, and restoration.
- The helper refuses any pre-existing fixture lead collision, uses only fixed `.invalid` test contacts and a documentation-range IP, and narrows retention to its two exact marked fixture ids.
- It sends no email or message, invokes no provider/network call, creates no user/order/subscription/payment, and exposes only allowlisted boolean evidence.
- Local validation passed: 28/28 Node contracts, 3/3 PHP compatibility tests, 28/28 deployment PHP syntax checks, and `git diff --check`.
- `rafter secrets .` passed with no detected secrets. Required `rafter run` fast was attempted and remains quota-blocked at 16/16; no paid Plus scan was used.
- The first hosted helper run failed closed when it detected the pre-existing fixture-user lead created by the registration hook; it made no mutation. The corrected helper uses a second anonymous marked fake lead and leaves all pre-existing user leads untouched.
- Hosted runtime acceptance then passed 34/34 checks with no error codes. Cleanup, exact consent-row restoration, isolated rate restoration, and context restoration all passed.
- Hosted smoke confirmed staging home/product HTTP 200 with `noindex`, protected routes HTTP 401 anonymously, public capture returned to HTTP 503 `lead_capture_disabled`, and the production acceptance route remained HTTP 404. Production remains unchanged.

## 2026-11-19 customer-inquiry acceptance preparation

- Hardened the inquiry entitlement seam with an internal plan-candidate filter whose result is revalidated as an array, a paid access mode, and one of the fixed inquiry plan slugs.
- Added an exact-host, one-time isolated-staging acceptance helper for consent, origin, body/rate limits, opaque form references, replay, private ownership, cross-account denial, optimistic versions, monthly evidence, and retention.
- The helper uses only fixed fake `.invalid` contact data and a documentation-range IP. It sends no message, invokes no provider, creates no account/order/subscription/payment, and exposes only allowlisted boolean evidence.
- Cleanup hard-deletes only private inquiry posts created by this helper that are marker-owned by fixture B; form metadata, rate counters, server values, and current-user context are restored in `finally`.
- Local validation passed: 27/27 Node contracts, 3/3 PHP compatibility tests, 27/27 deploy PHP syntax checks, and `git diff --check`.
- `rafter secrets .` passed with no detected secrets. Required `rafter run` fast was attempted and remains quota-blocked at 16/16; no paid Plus scan was used.
- Uploaded the reviewed inquiry module and exact-host helper to isolated hosted staging after explicit confirmation. The one-time runtime report completed with 34/34 checks true and no error codes.
- Hosted smoke passed on the homepage and Business Essentials product with `noindex`, public catalog HTTP 200, nine protected customer/admin routes HTTP 401 anonymously, and the production acceptance route HTTP 404. Production remains unchanged.

## 2026-11-20 live launch-surface verification

- Verified the live Social homepage, Services page, website-audit page, and the AI Business Essentials, Lead Assistant, Social Growth, and Local SEO product pages return HTTP 200. The four product pages expose real add-to-cart controls and product images.
- Verified the live AI Business Essentials product is product `53760`, displays `$29.99/month`, and discloses a seven-day trial and automatic monthly renewal unless canceled.
- Verified the signed-in live checkout UI carries AI Business Essentials, shows `$0.00` due today, a `$29.99` renewal subtotal, calculated tax/total for the active session, Stripe card entry, terms acceptance, and the Place order control. No payment was submitted; provisioning, renewal, refund, and cancellation remain unverified.
- Verified the live Directory homepage at a 390-pixel mobile viewport uses the compact mobile header, location-first copy, Playa del Carmen-first nearby listings, one floating Directory Concierge, a contained popup dialog, a light logo on the dark launcher, and the organized footer. The local section did not mix Dubai or Chicago listings.
- Diagnosed the category picker pagination assumption: Directorist caps the REST collection at 12 records even when `per_page=100` is requested. Built reviewed Directory Experience `0.68.14`, which follows the server-reported total through the existing five-page cap instead of stopping after a short first page. All Directory PHP/JavaScript/contract checks pass; package SHA-256 is `3FBA1E17727221EAA6D7FAFF17CDDBC6353852DD51CF5CBFEB3CA29461223158`.
- Uploaded the reviewed `0.68.14` package to the signed-in WordPress plugin installer. After the required action-time confirmation, WordPress replaced live `0.68.13` and reported `Plugin updated successfully`.
- The confirmed exact-homepage cache repair completed despite the admin page timing out while returning. Independent clean-URL verification now shows HTTP 200, `x-bd-eco-cache: html-early`, one `index, follow` robots tag, one canonical to `https://directory.branddad.social/`, and no `noindex`. The temporary admin-only repair MU plugin remains installed pending separate deletion confirmation.
- Completed the 390-pixel restaurant funnel on the live site: Mexico -> Quintana Roo -> Playa del Carmen -> All Restaurants opened `/search-result/?in_cat=191&in_loc=13445&directory_type=food-beverage`, displayed 36 matches, retained Food & Beverage / Playa del Carmen / Restaurants as active filters, and rendered Playa del Carmen businesses rather than a mixed worldwide list.
- Audited all 45 public category destinations linked from the live Directory homepage; every destination returned HTTP 200.
- Rechecked the priority Directory routes for listings, events, jobs, classifieds, categories, locations, add-listing, claiming, plans, sign-in, and dashboard. Public routes returned HTTP 200 and the protected submission/dashboard routes redirected to registration or sign-in as intended.
- Exercised the Directory homepage/results at 320, 390, 768, 1024, and 1440 pixels. No tested width had horizontal overflow; mobile navigation was used through 768 pixels and desktop navigation at 1024 pixels and above.
- Exercised the Social homepage at 320, 390, 768, 1024, and 1440 pixels. No tested width had horizontal overflow or broken images; navigation switched from the compact menu to the desktop menu at the large breakpoint; and exactly one fixed `Ask BrandDad AI` launcher was visible.
- Verified the live Social homepage's priority sales links for the seven-day Business Essentials trial, Lead Assistant, Social Growth, Local SEO, the free website check, and Services. A complete same-ecosystem homepage link audit discovered 93 distinct Social/Directory destinations and all 93 returned HTTP 200.
- Repeated Directory location-page timing after one cold outlier: warmed `all-locations` requests and three parallel clean requests completed with roughly 1.3-2.0 second TTFB. The one 18-second cold response was not reproducible and is recorded as an observation rather than a launch blocker.
- Re-ran the complete current local release suite while the live update remained approval-gated: 38/38 Node contract files passed, 3/3 PHP compatibility tests passed, and all 43 deployment PHP files passed syntax validation. The reviewed Directory `0.68.14` archive still matches SHA-256 `3FBA1E17727221EAA6D7FAFF17CDDBC6353852DD51CF5CBFEB3CA29461223158` and the clean backend worktree remains unchanged.
- Independently verified the public release after installation. The live Directory stylesheet and category script advertise `0.68.14`; the downloaded live category script contains `pageNumber < totalPages` and no `items.length === 100`. At a true 390-by-844 viewport, the Playa del Carmen restaurant results rendered 36 matching businesses, visible cards carried Playa del Carmen locations, one Directory Concierge launcher was present, and the page had no horizontal overflow.
- Re-audited the anonymous free-listing journey. `/add-listing/` redirects guests to registration, the registration page states that one basic listing has no fee, and the public plan page sends the Basic/Free listing action to `/add-listing/` while labeling the older $6.99 Activation plan as optional and not required. The deployed free-listing policy source grants one listing only to an authenticated free-tier owner and holds a second publish for review; its free-listing, Directory-contact, and sales-help PHP tests all pass. A fresh non-admin account runtime journey remains intentionally unexecuted because account creation is an external side effect requiring action-time confirmation.

## 2026-11-20 final five-batch closeout

- Batch 1 — production smoke: rechecked the priority Social and Directory launch surfaces. The Social homepage, Services, website check, Business Essentials, Directory homepage, listings, categories, registration, and the clean Playa del Carmen search result returned HTTP 200. The clean location index returned HTTP 200; one cold cache-bypass request took about 18 seconds, while later clean/warm requests ranged from about 1.3 to 6.6 seconds. This is a cache/bootstrap performance observation, not a reproduced outage.
- Batch 2 — free-listing readiness: confirmed that guests are routed to registration, the public registration and plan copy describe the first basic listing as free, and the deployed policy permits one authenticated free-tier listing while holding a second publish for review. Focused free-listing, Directory-contact, and sales-help tests pass. A fresh non-admin registration, verification, listing submission, moderation, and edit journey still requires action-time approval for account creation.
- Batch 3 — payment readiness: audited the signed-in live WooCommerce Stripe configuration without changing settings or submitting a transaction. Stripe is enabled in live mode; payment, payout, and webhook status are enabled; card, Klarna, Afterpay, Cash App Pay, Apple Pay/Google Pay, Link, and Amazon Pay are selected; saved-card support is enabled; capture-later and debug logging are disabled. The connected account reports no live webhook received since monitoring began on 2026-11-08, and Stripe's Optimized Checkout Suite reports unavailable. A safe test-mode account is not connected, so purchase/provisioning/renewal/refund/cancellation acceptance remains open.
- Batch 4 — FormWise readiness: refreshed the connected organization inventory without spending execution credits. The owner organization has published Directory Concierge, Directory Assistant, and Sales Assistant agents; the BrandDad AI Studio app; 13 published business/Directory flows; two restricted login-required portals; and the approved Starter, Growth, Pro, Business Essentials, Lead Assistant, Local SEO, Social Growth, and private QA tier plans. Video Director remains staged/unpublished. Tier-plan API access is disabled, and no paid agent/flow run was performed, so public inventory is verified but real external execution, cost, and semantic quality remain gated.
- Batch 5 — cleanup and handoff: preserved the temporary exact-homepage repair MU file until the separately required deletion confirmation. The repaired public homepage remains independently verified as HTTP 200 with one index/follow robots policy, one canonical, and no stale noindex. No settings, payments, subscriptions, customer records, FormWise credits, messages, or external posts were changed during these five batches.

## 2026-11-20 live scheduler investigation

- Continued the live launch audit after the five-batch closeout and found a critical Social reliability blocker: WooCommerce Action Scheduler reports 4,990 actions, including 4,166 failed, 53 pending, and 52 past due. WordPress Site Health identifies `action_scheduler_run_queue` as a failed scheduled event.
- Confirmed that the deployed Social MU connection guards intentionally disable visitor-triggered WP-Cron and the Action Scheduler async runner. Cron/CLI processing is bounded to five actions, one concurrent batch, and a 20-second time limit, so a real host scheduler is required.
- Audited the authenticated StartHost Scheduled Tasks page read-only. It reports that the account currently has no scheduled tasks. The active site PHP is 8.4, the panel lists `/usr/bin/php84`, and the service root is `/home/sites/41a/c/c0a8249376/`.
- Derived and documented the exact recovery command `/usr/bin/php84 -f /home/sites/41a/c/c0a8249376/public_html/branddad.social/wp-cron.php` at a five-minute cadence. No task was saved and the Test Command button was not used.
- The overdue queue includes WP Swings subscription hooks. Read-only subscription review found one active owner subscription with its next payment shown as 2026-12-13. Creating the recurring production task can therefore cause financial lifecycle code to run and requires an exact action-time confirmation.
- Added `BRANDDAD_SCHEDULER_RECOVERY_DESIGN.md` with the verified state, threat model, bounded recovery sequence, acceptance criteria, and rollback. The site is not launch-ready until this queue is safely restored and observed.
- Added `BRANDDAD_EXTERNAL_CRON_FALLBACK.md` after reviewing current official 20i, Cloudflare, and GitHub documentation. The host task remains preferred; if StartHost cannot supply a runner, the documented order is one Cloudflare Cron Trigger, then one temporary GitHub Actions schedule. The design forbids simultaneous runners, credentials in URLs/logs, third-party Actions/packages, automatic retries, or activation without a current backup, queue/subscription baseline, guard recheck, stop operator, and exact action-time approval. No external runner or live invocation was created.
- Started a StartHost backup covering both files and databases. The panel reported `Successfully started backup` and showed the job waiting in the backup queue. The hosting session expired before a completed backup row could be verified, so scheduler activation remains gated on reauthentication and visible backup completion.
- Reconnected to the live backup job and verified that it remains present and active as `Backup job started`; completion is still pending. A focused Action Scheduler search found exactly two pending WP Swings recurring checks, both every 30 minutes and overdue since 2026-11-13, with no displayed action arguments. The rest of the pending queue is dominated by product-attribute lookup updates plus one future GeoIP update. This narrows the first-run risk but does not remove the confirmation requirement.
- Prepared the authenticated StartHost Scheduled Task form with the reviewed PHP 8.4 command and `Every 5 minutes`; hour, day of month, month, and weekday remain `(Any)`, and email remains blank. The form is deliberately unsaved, Test Command was not used, and the hosting panel still reports no scheduled tasks while the backup runs.
- StartHost completed the combined files-and-databases backup created at 2026-11-20 15:22:19 UTC and now exposes a Download action. The prepared scheduler form was re-read immediately afterward: exact command, `*/5` minutes, all other cadence fields `(Any)`, blank email, and no existing saved task. The final Save Task action remains confirmation-gated because it can execute overdue subscription checks.
- The owner supplied the exact action-time confirmation. The reviewed task was submitted once, but StartHost rejected it with `Cron failed to add` and created no task. No cron batch, payment, subscription, order, customer, or queue mutation occurred.
- Root cause is now authoritative: the StartHost package overview still says `Malware Detected On This Package`, and 20i/StackCP disables scheduled tasks while that package flag is active. The report contains five previously owner-reviewed false positives in Directory generated HTML cache and one already quarantined historical one-shot file outside the web root.
- Requested a fresh StartHost malware scan on 2026-11-20. Scan `24662257` completed at 17:01:32 UTC with return code 1 and reproduced the false-positive package flag: six current generated Directory cache HTML objects under `wp-content/cache/bd-eco-html/` plus the historical quarantined one-shot outside the web root. While it ran, the Social homepage, Services, AI Business Essentials, checkout, and Directory homepage each returned HTTP 200. Action Scheduler remained at the pre-save baseline of 4,990 total / 771 complete / 4,166 failed / 53 pending / 52 past due.
- Traced the recurring detections to the Directory guest HTML cache writers. The flagged public cache objects are ordinary claim, plan, product, gift-card, and listing pages; direct read-only inspection found no `eval(`, `document.write`, `atob(`, `base64_decode`, `fromCharCode`, or `unescape(` execution patterns. They share normal WordPress asset paths, inline browser code, and legitimate `wa.me` contact links that match the unofficial heuristic token family. A durable host-side false-positive clearance/allowlist is preferred over repeatedly deleting regenerated cache files.
- Prepared `BRANDDAD_STARTHOST_FALSE_POSITIVE_REQUEST.md` with the exact service, scan ID, paths, signature, technical evidence, non-destructive request, and authoritative false-positive references. The authenticated support form is open but remains unsubmitted pending the required action-time confirmation.
- Preselected `Web Hosting` and the exact `branddad.social` service in the authenticated StartHost ticket form. Subject and description remain empty and the Create Support Ticket action remains untouched pending action-time confirmation.
- After explicit action-time confirmation, submitted StartHost Web Hosting ticket `898665003`, subject `False-positive malware flag is blocking scheduled tasks`, against the exact `branddad.social` package. The ticket is `Open`, was created at 2026-11-20 17:48:42, contains scan `24662257`, all affected paths/signatures, the benign-content inspection, the recurring-cache explanation, and an explicit instruction not to delete production/customer data. The request asks StartHost to clear or safely allowlist only the confirmed false-positive surface while keeping malware protection active elsewhere.
- Rechecked the StartHost package after the ticket was filed. The package overview no longer displayed `Malware Detected On This Package`, so the already approved scheduler form was rebuilt and independently re-read with the exact PHP 8.4 command, `*/5` minutes, all other cadence fields `(Any)`, blank email, and zero saved tasks. StartHost again returned `Cron failed to add`; the panel still showed no scheduled task, and no cron batch ran. The control-panel session expired during the subsequent read-only support check. The scheduler remains an external hosting blocker until StartHost confirms the residual restriction and the exact task can be saved and observed.
- Completed an independent post-ticket verification pass while the hosting session is unavailable. The complete local backend suite remains green at 38/38 Node contracts, 43/43 deployment PHP lints, and 3/3 PHP compatibility tests. Twelve public sales and Directory priority routes returned HTTP 200, including the Social catalog/product surfaces and Directory homepage/categories/listings/restaurant surface. The empty checkout correctly redirected to the cart. No external side effect occurred, and this evidence does not narrow the outstanding scheduler/payment/provider acceptance gates.
- Built fresh production-only backend release archives from the current reviewed `deploy/` sources, replacing the stale 2026-11-19 package references. The Social archive contains 16 production MU plugins and the Directory archive contains 7; both include the deployment manifest and package-local SHA-256 manifests. Expanded-copy verification passed every checksum and PHP lint, and found no filename containing `staging`, `acceptance`, or `repair`. The archives are local deliverables under `release/2026-11-20/`; no production file was uploaded or changed.
- Reconciled all ten catalog-permitted public products against the live WooCommerce pages: seven `launch_candidate` offers and three preserved `live_legacy` offers. Every canonical product URL returned HTTP 200, displayed its authoritative catalog price, rendered a product image, and exposed the primary add-to-cart/subscribe control. AI Business Essentials also displayed its seven-day trial disclosure. No staged or quote-only offer was promoted into this saleable set.
- Audited all 21 catalog entries marked `staged` or `quote_only` against their canonical product slugs. Every requested product URL returned HTTP 404, and none rendered the requested product title or requested Product schema. Generic related-product controls on the site-wide 404 template were not misclassified as the requested offer. This confirms unfinished services are not directly purchasable through their reserved catalog slugs.
- Exercised the anonymous cart-to-checkout handoff for all seven launch-candidate products in isolated cookie sessions. Each exact product id reached the canonical checkout with HTTP 200, the correct product name and price, and a Place order control; Business Essentials also retained its seven-day trial disclosure. No account, customer, order, payment method, or transaction was created, and Place order was never submitted.
- Completed a public white-label leakage pass across the Social homepage/Services and the Directory homepage/categories/listings/restaurant surfaces. None exposed `FormWise` as visible text or referenced `builder.formwise.ai`; all six assistant surfaces used the owned `ai.branddad.social` host. Provider-derived CSS class names remain implementation-only attributes and are not customer-visible branding.
- Completed the isolated hosted-staging Directory Featured billing acceptance without changing production. The first `v1` request failed closed before fixture creation because the production adapter was absent; cleanup/restoration checks passed. After the required secure-design and structured code-review gates, the exact reviewed adapter and `v2` helper were uploaded. The corrected report passed all 28/28 checks: four exact price/level mappings, wrong price/interval rejection, ownership/geography, no-gateway parent order, activation, replay, renewal, failed-renewal pause, paid-through cancellation, expiry, refund revocation, capacity denial, and exact cleanup/restoration. Staging home and Business Essentials remained HTTP 200, and the production acceptance route remained HTTP 404. Remote Rafter fast scan is still quota-blocked.
- Read the new StartHost support reply without sending a response. Support will not remove the false-positive flag and recommends ignoring it, but the host still rejects scheduled-task creation, so the scheduler blocker remains. Read-only Stripe inspection found the account connection is specifically `Incomplete` because the plugin cannot verify the origin of stored account keys; webhooks are configured to the correct site endpoint, sync is disabled, and an authorized reconnect is required. The endpoint returned HTTP 204 to an unsigned empty diagnostic POST; no order, payment, subscription, webhook event, or setting changed.
- Completed the current Partnero provider-capability audit from official documentation. The API supports program-scoped server Bearer keys; unique transaction creation; permanent commission-reversing deletion; reversible archive/restore; and HMAC-SHA256 signed, retried outgoing webhooks. Added a fail-closed BrandDad policy: emit only authoritative paid eligible Directory orders/renewals, never Social products under the current scope, keep paid history on ordinary cancellation, reverse only exact full refunds/chargebacks, hold partial refunds for reconciliation, and never run native plus custom emitters without deduplication. No Partnero account or data changed.
- Completed a read-only FormWise content/access audit without running an agent, flow, app, draft, crawl, or test case. Confirmed clean BrandDad-facing names and the owned `ai.branddad.social` host, but found two published Directory assistants, three public agents with direct links and `embedding=anywhere`, a failed Services website source, legacy-first Sales knowledge, an instruction conflict, and several published flows whose descriptions still say unpublished/staging. Added `BRANDDAD_FORMWISE_CONTENT_AUDIT.md` with exact dispositions.
- Applied the Rafter authorization/threat-model design gate and repaired the unblocked portal defect: Business Essentials, AI Lead Assistant, AI Local SEO, and AI Social Growth now have idempotent admissions to the existing restricted, login-required customer portal. Read-back shows nine admitted groups, no storefront, and the original restricted door. No end user, membership, grant, plan, credit, execution, payment, or customer record was created or changed.
- Traced the live assistant embeds by exact UUID. Four representative Directory surfaces use only the Finder-enabled Concierge; the older no-flow Directory Assistant is not referenced. The Social homepage and Services page use only the Sales Assistant. Current FormWise documentation confirms listed-site/off share controls, but the connected MCP exposes them read-only; the actual cloud-access save remains browser confirmation-gated.
- Completed a read-only Make inventory/structural audit. No scenario is effectively active: Video Autopost is a paused one-webhook shell; both FormWise lead scenarios are paused datastore prototypes; the two LinkedIn publishers are paused despite healthy connections; Facebook Auto-Comment is in error with an expiring Facebook connection; the remaining legacy scenarios are paused. Added `BRANDDAD_MAKE_AUTOMATION_AUDIT.md` and explicitly classified absent onboarding, billing, reporting, WhatsApp, Partnero, and video automation lanes. No scenario, webhook, execution, connection, or external post changed.
- Diagnosed a verified intermittent Directory production outage read-only. Multiple sequential public routes and `/wp-json/` returned HTTP 500 with WordPress's database-connection response while Social remained HTTP 200. StartHost confirms the Directory database still exists at roughly 131 MB of a 1 GB allowance; access logs show interleaved Directory 200 and 500 responses within seconds. A later low-rate recheck recovered to HTTP 200 for the Directory homepage and REST index without a BrandDad-side change. Added `BRANDDAD_DIRECTORY_OUTAGE_DIAGNOSIS.md`; no database, credential, file, plugin, cache, customer, or hosting setting changed.
- Re-ran the complete current local verification batch after the outage diagnosis: all 39 Node contract files passed, all 38 current `deploy/` PHP files passed syntax checking, all three PHP compatibility suites passed, and the release checksum contract passed. No production or provider state changed.
- Prepared `BRANDDAD_STARTHOST_DIRECTORY_DATABASE_INCIDENT_REQUEST.md` with the verified incident window, symptoms, database-presence/capacity evidence, exact telemetry questions, and a non-destructive-change restriction. The draft was not sent; any ticket or reply remains action-time confirmation-gated.
- Rechecked the public mobile launch paths at a measured 390 x 844 CSS-pixel viewport. Social Home, Social Services, and the canonical Directory claim page each stayed exactly 390px wide with no horizontal document overflow. The homepage music brief rendered as a 350px block with all 13 expected controls. Off-canvas nodes were limited to intentional honeypots, translation internals, and the closed Directory drawer. No CSS change was made from the initially misleading headless screenshots.
- Verified the mobile conversion targets and their live destinations: Business Essentials trial, Services comparison, free Directory listing, claim-intent listings, website audit, Directory plans, and Playa del Carmen all returned HTTP 200 after expected redirects. The anonymous Add Listing path correctly handed off to registration with `bds_form=1`. The private music brief's required-field structure and POST destination were present; it was not submitted.
- Rechecked the free website-audit page at 390px. It has no horizontal overflow, no visible FormWise/provider leakage, no old $99/$199/$499 package copy, and no green primary action; current recommendations point to the intended BrandDad products and Directory flows. The small EN/ES switch remains visible, while no large floating translator widget appeared. No form was submitted or preference changed.
- Extended the current live mobile acceptance pass to 320px and 430px for Social Home, Social Services, the website-audit page, and the canonical Directory claim page. All four surfaces stayed exactly viewport-width at both sizes, and no visible interactive control crossed a viewport edge. Only intentional honeypot fields and the Directory skip link were positioned off-screen. Physical-phone touch testing remains a release-gate task.
- Re-ran the full local launch regression after the mobile audit: 39 Node contracts, 44 deployment PHP syntax checks, 3 PHP compatibility suites, the release checksum contract, and the diff check passed. A low-rate eight-route live sweep then returned HTTP 200 across the primary Social and Directory launch surfaces, including Playa del Carmen; this confirms present reachability but does not replace the hosting provider's unresolved database-incident telemetry.
- Audited the wider rendered conversion surface at 390px: 65 visible CTA/link instances across Social Home, Services, and Directory Home mapped to 34 unique public paths, all of which returned HTTP 200 after two cold Directory requests were retried individually. All five referenced in-page anchor ids exist. No form or transaction was submitted. Rafter monitoring still reports zero critical and two warnings per site, but its available interface does not return the warning bodies, so that pre-deploy review gate remains open rather than being guessed closed.
- Completed a focused rendered accessibility baseline. Social's core conversion pages and the Directory claim page expose visible H1s, labeled controls, and image alternatives. Directory Home's only H1 is trapped in a zero-size legacy block at 390px, while the current visible page starts at H2; that hidden legacy markup also retains the removed gift-card homepage copy. The frontend source is not present in this Codex backend branch, so the exact cleanup is recorded for Cursor rather than patched blindly in production.
- Audited computed key CTA colors at 390px. There is no blue-on-blue or dark-on-dark primary CTA in the sampled surfaces, and the Directory Concierge passes at 5.28:1. Social primary buttons remain just below WCAG AA for normal text: 16px/800 white on `#0878ED` is approximately 4.27:1. The existing Directory `#0668D8` produces 5.28:1 with white and is documented as the consistent frontend fix.
- Rechecked public SSL/indexing plumbing. Both HTTP origins issue 301 redirects to HTTPS; final TLS verification succeeded; both hosts present the same currently valid Google Trust Services certificate through 2027-01-14; the audited production pages returned 200 with clean matching canonicals and no `noindex`; HSTS and frame protections were present; and both robots/sitemap endpoints returned the expected 200 content types. No DNS, certificate, CDN, robots, or WordPress setting was changed.
- Located the authoritative uncommitted Cursor revenue worktree and implemented the contrast correction locally without staging unrelated changes. Launch pages `0.5.24`, revenue sections `0.2.21`, customer surfaces `0.2.5`, Directory Featured `0.2.13`, and the local Codex bridge `0.1.1` now use BrandDad blue `#0668D8` for white-text primary actions instead of `#0878ED`. Focused PHP syntax, funnel, language, heading, Featured, customer-hub, bridge, and new contrast contracts pass; deployment and live interaction-state verification remain open.
- Root-caused the Directory homepage H1 defect to `bds-directory-qa-repair-mu.php`, not the current Directory Experience package. Implemented local repair `1.0.20`: the current `#bdd-title` hero is kept as the single H1, the retired WhatsApp hero is demoted server-side and its legacy wrapper is hidden client-side only when it does not contain the current hero. The gift-slider source already refuses all non-marketplace routes and documents that gift inventory never renders on the Directory homepage. PHP syntax, the Directory contact/H1/gift contract, launch-heading contract, and diff checks pass. Source deployment, cache purge, and live mobile DOM verification remain open.
- Completed the required Rafter security walk for the output rewrite. The changed path consumes already-rendered WordPress HTML, scans at most six H1 elements, selects fixed ids/classes, does not accept new request input, and performs no authentication, SQL, network, credential, payment, storage, or deletion action. File-specific secret scanning found no secrets. Required remote `rafter run` was attempted and remains quota-blocked at 16/16; paid Plus was not used.
- Re-ran every PHP contract in the Cursor revenue worktree. One standalone harness lacked the WordPress `add_filter()` stub required by the language module; the test bootstrap was repaired without changing production behavior, and all 15/15 PHP tests now pass. Added `BRANDDAD_FRONTEND_FIX_DEPLOYMENT.md` with exact source hashes, host scope, preflight mismatch stops, cache boundaries, acceptance checks, and rollback. No production file or cache changed.

## 2026-11-20 production frontend deployment and cache follow-up

- Updated StartHost ticket `898665003` with the unresolved scheduler fact after support called the malware detection a false positive: Scheduled Tasks still rejects the exact reviewed PHP 8.4 WordPress cron command with `Cron failed to add`. The ticket now shows `Awaiting Staff Reply`; the message explicitly forbids manual execution and production/customer-data deletion.
- Deployed Social launch pages `0.5.24` and revenue sections `0.2.21`. A live `?nocache=1` check returned HTTP 200, one visible H1, no horizontal overflow, and 33 computed `rgb(6, 104, 216)` BrandDad-blue surfaces; one older-blue token remains elsewhere and was not blindly rewritten.
- Deployed Directory Featured `0.2.13` and QA repair `1.0.20`. The current Directory Experience heading is retained as the page H1 in fresh output.
- Narrowed Sales Help `0.1.3` to `branddad.social` and `www.branddad.social` only, so Directory renders its contextual Concierge without the second sticky helper. The standalone contract covers the exact Social/www/Directory host decisions.
- Extended and deployed QA repair `1.0.21` to remove the third-party demo refund modal only from public Events, Jobs, and Classifieds `/all-listings/` variants. Account, dashboard, booking, order, and refund flows are outside the allowlist and remain untouched.
- Fresh uncached production output for Events, Jobs, and Classifieds now has one H1, one Directory Concierge, no Sales Help helper, no demo refund modal, no horizontal overflow in the sampled Events DOM, and an explicit removal marker.
- The clean public variants still select older generated HTML: they retain the duplicate helper and demo modal. Three newly rendered anonymous cache objects were validated and uploaded under the locally derived keys, but the clean routes did not select them, so the active provider/origin key was not guessed further.
- StartHost's Edge Caching page currently fails to render its controls with `SyntaxError: Unexpected identifier 'theme'`. Directory Speed Auto-Heal redirects to WordPress login in the current browser session. No broad cache purge, recursive deletion, cron run, payment, subscription, order, or customer mutation was performed.

## 2026-11-20 FormWise Sales Assistant publication

- Used the user's explicit credit approval to run the saved ten-case Sales Assistant quality suite. Corrected the initial SEO expectation mismatch and genuine trial-billing omission, then verified the post-fix provider executions without launching an unnecessary duplicate full run.
- The final diff review caught two accidentally negated instructions before publication. Repaired both, strengthened the security guardrails, and embedded the verified current launch catalog directly in the prompt after a targeted trial retry exposed inconsistent knowledge retrieval.
- Replaced the stale legacy-first FormWise catalog page with the verified November 20 current offers, allowances, trial language, limitations, product URLs, quote paths, and legacy-customer handling.
- Final targeted quality gates passed for trial accuracy, current pricing, and prompt-injection resistance. Published Sales Assistant production version `6993354e-ab96-4ad2-9a54-479263de8b40` (`Current launch catalog and trial safeguards`).
- Provider read-back confirms production version 8, the owned `ai.branddad.social` public link, and permission to embed on `branddad.social`. No payment, order, subscription, refund, customer record, external message, or social post was created or changed.

## 2026-11-20 Make lead-capture staging hardening

- Applied the required secure-design gate to `BrandDad FormWise Lead Capture — STAGING v2` before changing the connected Make scenario.
- Added a fail-closed filter before datastore storage. A payload now reaches storage only when normalized follow-up consent is exactly `true` or `yes`, normalized environment is exactly `staging`, and a trimmed email value exists.
- Provider read-back confirms the saved filter and effective scenario status `paused`. The existing webhook, datastore mapping, MD5 grouping key, and two queued payloads were not changed, inspected, processed, replayed, or deleted.
- No notification destination was inferred from the previously supplied Stripe email, and no email, WhatsApp message, webhook request, or lead follow-up was sent.
- The workflow remains intentionally non-production until authenticated ingress, schema/size/rate/replay controls, retention cleanup, an approved notification destination, and controlled accepted/rejected/duplicate/failure tests exist.
- Local secret scanning found no secrets. The required remote Rafter fast scan was attempted and remains blocked at the account's 16/16 quota; paid Plus was not used.
- A later GitHub Actions read still showed only the successful manual cron run and no `schedule` event. The temporary scheduler remains partially verified, not fully operational.
- Follow-up retirement completed the architectural fix: both direct Make intake prototypes were converted from public webhook-to-datastore flows into paused, no-input on-demand shells. The old hooks and their five untrusted queued payloads were removed without inspecting or processing any body; datastore `99354` remains empty. The tested WordPress lead pipeline, bounded retention, and admin-only inbox are now the sole authoritative path.
- GitHub workflow `425477211` was disabled and re-enabled through the official Actions API to force schedule re-registration. It read back `state=active`; no manual dispatch or cron request was triggered by the reset. A real `event=schedule` run is still required as runtime evidence.
- 2026-11-20: Closed the isolated hosted acceptance batch for the one-case Airbnb Review Appeal Assistant. A real published FormWise run returned a useful, policy-bounded Airbnb dispute draft from synthetic facts. The staging helper was then revised to avoid copying a production credential: it exercises the production WordPress order/entitlement/job code against an exact-URL, exact-request synthetic provider transport. Hosted report `0.2.0` passed all 26 checks, including no-gateway completed order, immutable product identity, entitlement resolution, customer-owned job, bounded result, case commit, second-case denial, full-refund denial, forced provider failure, reservation release, no mail, cleanup, and WordPress-user restoration. The production product remains staged and non-purchasable because the required remote Rafter fast scan is quota-blocked and a real payment lifecycle has not been approved/tested.

## 2026-11-27 — AI-first recommendation production deployment

- Uploaded the exact reviewed `deploy/bds-services-catalog-mu.php` version `1.3.0` to the Social production MU-plugin directory through the authenticated StartHost file manager. The upload reported `Completed`; the live row changed from 34.39 KB to 36.47 KB with the new 27 November timestamp.
- Ran the public BrandDad checker against `https://branddad.social/`. It returned `85 / 100` and recommended **AI Website Improvement Plan — $19.99** for the detected weak performance signal. The obsolete **Website Speed Optimization — $149** recommendation was absent.
- Rechecked the public checker and Services surfaces. The checker loaded normally, the Services page continued to expose AI Website Improvement Plan, AI Local SEO Starter, and the AI Studio tiers, and no visible `FormWise` provider branding appeared.
- Sent a confirmed follow-up through StartHost ticket `898665003`. The ticket is now **Awaiting Staff Reply**, with a new `You Said` entry at 05:21:42 on 27 November 2026. The message asks for whitelist/clean-scan status, only the three already-documented stale Directory cache objects (or repaired hostname-bounded cache controls), scheduler-control repair without task activation, and database incident telemetry. It explicitly forbids broad cache purges, customer-data changes, credential rotation, plugin changes, or service restarts without prior notice.
- No cart, order, checkout, payment, subscription, AI execution, customer record, cron task, cache deletion, or broad hosting mutation occurred in this deployment and verification pass.
- At that point the remaining provider blockers were StartHost false-positive clearance, Scheduled Tasks/PHP-mail restoration, the three clean specialty URLs, and database telemetry. The clean specialty URL problem subsequently closed in the later 27 November verification below; the other provider-owned blockers remain open.

## 2026-11-27 frontend deployment, clean-route recovery, and Stripe reconnection

- Deployed Social frontend polish `1.0.5` and Directory homepage compatibility `1.1.7` through the authenticated StartHost file manager. Hosted rows showed the revised sizes and new 27 November timestamps.
- Verified Social Services and Directory Home at 390px and 1440px. Both sampled pages had `scrollWidth == clientWidth`, exactly one visible H1, no visible FormWise branding, and the intended single assistant/concierge surface. Directory `#bdd-title` is now an H1 on both breakpoints.
- Rechecked clean Directory Events, Jobs, and Classifieds URLs. Each returns HTTP 200 with the correct specialized title/H1; the prior obsolete cached layout is no longer selected.
- Connected a separate blank Stripe test account and configured its webhook endpoint without submitting a transaction. The connection temporarily put WooCommerce into test mode, so the flow was not left there.
- Signed into the correct live Stripe identity and reconnected only the existing `BrandDadSocial` account (`acct_1HO7VQFop8Muodhk`). Rebuilt the live webhook configuration successfully. Final Woo read-back shows Stripe enabled, test mode unchecked, no test-mode warning, and live payment/payout/webhook status enabled.
- No payment, order, refund, subscription, customer record, or provider execution was created. Signed webhook receipt and the full payment lifecycle remain separate acceptance gates.
## 2026-11-27 — canonical AI website-plan catalog deployment

- Deployed `bds-ai-website-plan-offer-mu.php` `0.1.2`, `bds-services-catalog-mu.php` `1.3.1`, and Social frontend polish `1.0.6` to the production Social MU-plugin directory.
- Reconciled the legacy Website Speed Optimization record with the canonical **AI Website Improvement Plan** without deleting historical product or order data. Product `53082` is hidden from the catalog; product `53645` is the only public purchase path.
- Live Shop acceptance found exactly one AI Website Improvement Plan card, one canonical `/product/branddad-smartsites-website-optimizer/` destination, and the exact `add-to-cart=53645` control.
- The retired `/product/website-speed-optimization/` URL now redirects to the canonical product. The canonical page shows the correct title, `$19.99` price, and **Buy AI plan** action.
- Corrected the Services renderer so it honors the trusted canonical URL supplied by the catalog instead of rebuilding a link from the retired internal key. Fresh output exposes frontend-polish marker `1.0.6`, one canonical link, and zero old-slug links.
- Desktop, 390px, and 320px acceptance passed with one visible H1, no horizontal overflow, usable navigation, and no visible `FormWise` provider branding. The canonical mobile product page retained its title, price, and purchase control.
- No cart, checkout, order, payment, subscription, customer record, email, or FormWise execution was created during this deployment and verification.
- Local release gates passed: 43/43 Node contracts, 48/48 deployment PHP syntax checks, 5/5 standalone PHP behavior tests, focused frontend renderer 17/17, release checksums, and `git diff --check`. Local secret scans were clean. Mandatory remote `rafter run --mode fast` remains quota-blocked at 16/16; paid Plus was not used.

## 2026-11-27 — automatic scheduler recovery verification

- Verified through GitHub's authoritative workflow inventory that `BrandDad Social wp-cron` (`425477211`) is active on `main` and has repeated successful automatic `event=schedule` runs. Sampled run logs returned `http_status=200`, including the latest 2026-11-27 executions.
- Verified the live WooCommerce Action Scheduler read-only: 5,583 total actions, 1,398 complete, 4,166 historical failed, and 19 pending. Every visible pending action is scheduled in the future; none of the sampled pending rows is overdue.
- Verified recent subscription and WooCommerce work is processing automatically. The latest rows show WP Swings renewal/expiration checks and a WooCommerce product-attribute update starting and completing through WP-Cron on 2026-11-27.
- Rechecked StartHost's Scheduled Tasks page. It still has zero saved tasks, while the service overview still carries the false-positive malware flag and ticket `898665003` remains `Awaiting Staff Reply`. No host task was created, tested, or run.
- GitHub's declared five-minute cron is not delivered at an exact five-minute cadence, so it remains a temporary single-runner fallback. Do not add or activate a StartHost runner until the GitHub fallback is disabled.
- No action was manually run, cancelled, deleted, or retried. No order, payment, refund, subscription, customer, email, support message, or hosting configuration was changed during this verification.

## 2026-11-27 — Spotify stylesheet access repair

- Traced the only failed Social Services internal asset to `wp-content/plugins/branddad-seoestore/assets/spotify.css`. The production file existed and matched the expected 4,148-byte asset, but its host permission was `600`; the neighboring JavaScript and guide assets were correctly readable at `644`.
- After exact owner confirmation, changed only `spotify.css` from `600` to `644` in the authenticated StartHost File Manager. No file content, plugin code, account, catalog, cart, checkout, order, payment, subscription, or customer record changed.
- Verified the production row now reports `644`. A fresh public request returns HTTP 200 and 4,148 bytes for the stylesheet; the paired JavaScript returns HTTP 200 and 1,032 bytes; and the Social Services page remains HTTP 200.

## 2026-11-27 — checker navigation and white-label cleanup

- The rendered 390px audit found a real checker-only header defect: the standalone website checker exposed both the shared injected mobile menu and its own complete header menu. The checker itself, logo, form, and conversion copy were otherwise intact.
- Released frontend polish `1.0.7`, hiding only the orphaned shared menu on the standalone checker document while preserving its native BrandDad logo and the common Services, Get Featured, Account, Contact, and List my business free doors.
- Reworded the shop-manager-only Billing Inspect output from the underlying provider name to provider-neutral **AI execution**, **AI provisioning**, and **AI provider** language. The operational booleans and fail-closed behavior are unchanged; no credential value is rendered.
- StartHost reported all three reviewed uploads completed: `zzz-bds-frontend-polish-mu.php`, `bds-customer-hub-lib.php`, and `bds-customer-surfaces-mu.php`.
- Live 390px acceptance found one checker menu, all five common destinations after opening it, one visible H1, zero broken images, no visible provider name, and no horizontal overflow. The signed-in Account Hub showed the neutral AI labels and no visible `FormWise` text. Services reports `data-bds-frontend-polish="1.0.7"` and retained the same clean mobile acceptance.
- Public regression requests returned HTTP 200 for Social Home, Services, Website Checker, Account Hub, the canonical AI Website Improvement Plan, and the repaired Spotify stylesheet. No cart, checkout, order, payment, subscription, customer record, credential, AI execution, or provider credit changed.

## 2026-11-27 — Directory facet heading conflict repair

- Traced the missing mobile results heading to the later Directory QA heading-normalization pass, which demoted the faceted title after it was rendered.
- Released and deployed Directory Facet Browse `1.1.4`. It restores the location-aware facet title as the sole visible H1 using `textContent`, removes accidental hidden state, and demotes only the hidden legacy Directorist archive H1.
- StartHost reported `1/1 Uploads` and `Completed`. The exact production file was temporarily unlocked for upload and restored to permission `444`; the live row reports 70.87 KB and the 27 November 11:27 timestamp.
- Live Playa del Carmen acceptance reports facet version `1.1.4`, one visible H1 (`Food & Beverage in Playa del Carmen`), matching local businesses, no horizontal overflow at 390px, zero broken images, one Directory Concierge, and no visible FormWise branding.
- Live city-gate acceptance reports one visible H1 (`Food & Beverage — pick a city`), zero visible listings before location selection, no horizontal overflow at 390px, zero broken images, and one Directory Concierge.
- PHP syntax and all seven focused heading contracts passed. Local Rafter secrets scanning found no secrets; the required remote fast scan was attempted and remains unavailable because the account is at 16/16 scans. The manual OWASP pass found no security issue in this DOM-only `textContent` repair.

## 2026-11-27 — optional Done-for-You visibility packaging

- Restored a clear $399/month Done-for-You Complete Management qualification offer that does not include or require BDS Network engagement.
- Reframed $599/$699/$849 as optional Essential, Growth, and Maximum visibility bundles whose displayed totals include Complete Management.
- Kept LinkedIn content support, customer-conversation help, lead follow-up, website chat, and evidence-based monthly reporting in the core management explanation.
- Added a private, inert BDS Network catalog covering supplier ids 3335, 10118, 6367, 6118, 10144, 5922, 10119, 8751, 8752, 8753, 7124, 7127, 6818, 7125, and 7128. US Focused and Worldwide primaries are explicit; 7125 and 7128 are manual fallbacks only.
- Added monthly internal caps and estimated supplier ceilings for profitability planning. Automatic provider execution remains disabled and every visibility tier is `manual_review_only` until payment, provider-policy, idempotency, cancellation, refund, and result acceptance pass.
- Added customer-safe metric labels that keep content creation, publication, campaign-assisted metrics, conversations, and leads separate. Pending or unverified quantities are not counted as completed results.
- The experimental `bds-network` provider-cost allowance was later removed with the retired panel catalog. Active provider-cost accounting retains only the established allowlist; no supplier-panel execution path remains.
## 2026-11-27 one-time assisted submission services

- Repositioned the four one-time offers as bounded submission services instead of draft-only packs: Airbnb Review Appeal — One Assisted Submission ($9.99), IMDb Submission Service — One Contribution ($29.99), Billboard Vendor Submission — One Inquiry ($49.99), and Press Release Submission — One Submission Round ($39.99).
- Added a fail-closed fulfillment contract. IMDb, billboard vendor, and press work are submitted by BrandDad only after customer approval. Airbnb uses an assisted session because the eligible customer must stay signed in and perform the final submit action; BrandDad never requests the password.
- Added immutable Woo order-line metadata for service identity, submission mode, initial status, approval requirement, and third-party-fee exclusion. Unrelated products are unchanged and the implementation performs no automatic external send or third-party spend.
- Public copy now states what is included, who submits, what is excluded, and that removal, approval, placement, publication, coverage, reach, and sales are not guaranteed.
- Added `BRANDDAD_ASSISTED_SUBMISSION_SECURE_DESIGN.md` and focused PHP acceptance covering the four prices/scopes, legacy copy replacement, approval language, order metadata, unrelated-product isolation, and password prohibition.

## 2026-11-27 — paid fulfillment boundary and quote handoff

- Audited commit `5af7c072afbfa1d6302eebb37d0945829e862e75`: it changed only progress/test documentation and did not alter product buttons, checkout, payments, or fulfillment hooks.
- Git history confirms Done-for-You AI Management was `quote_only` from its first catalog commit (`6c1f930`) and its first public renderer (`9bb789d`) intentionally used Contact Us / **Scope this package**. No working public checkout was replaced.
- Closed the accepted-quote gap: after a written scope is accepted, staff creates a pending admin WooCommerce order for `done-for-you-ai-management` and sends WooCommerce's native order-payment link. Only an admin-created, Woo-confirmed paid order can create its private staff task.
- Removed staff-task creation from `woocommerce_checkout_order_created`. One-time order-line metadata is still captured at checkout, but fulfillment starts only after `WC_Order::is_paid()` succeeds on a paid-state hook.
- Added a durable atomic order claim and order audit metadata so gateway/status retries and duplicate payment notifications create exactly one private staff task.
- Isolated staging acceptance uses **Press Release Submission — One Submission Round** with the real Woo product slug `ai-press-release-pack`. After exact-file backup and deployment of the scanned paid-fulfillment bundle, the corrected hosted report passed 18/18: unpaid order created no task, confirmed payment created exactly one private task, duplicate payment created no second task, accepted-quote paid handoff created one task, custom automation remained unpaid-safe, paid once, replay-safe, and created one distinct renewal task. All marked fixture records were cleaned and no real gateway or payment was used.
- Production checkout, live customer orders, product visibility, prices, gateways, and JustAnotherPanel were untouched.

## 2026-11-27 — official promotion package correction

- Retired the private supplier-panel catalog and all public BDS Network wording. No panel service ids, panel credentials, or generic provider-order path remain in the active Done-for-You package contract.
- Kept Done-for-You Complete Management at $399/month with 20 approved posts evenly spaced through a 30-day service period and no required paid promotion.
- Reframed the $599/$699/$849 totals as Promotion Starter, Growth, and Pro: the same management service plus planning and management for 4, 8, or 12 customer-approved official-platform or documented creator promotions, evenly spaced through the month.
- Advertising spend, creator compensation, and platform charges are separate and require customer approval. Promotion execution remains fail-closed until the relevant official platform is authorized or a creator agreement is documented.
- Reporting now separates organic reach/impressions, paid reach/impressions/clicks/spend, creator deliverables, conversations, and leads. Unverified activity is never counted as completed.
- Live acceptance found the canonical frontend at `1.0.14` but the host still executing the old overlay at `1.1.0` after in-place replacement. Added `zzzzz-bds-dfy-official-promotion-hotfix-mu.php` as an additive, later-loading MU plugin that removes only the stale overlay callback and renders the current canonical Services page; it does not delete a file, mutate data, or clear global caches.
- StartHost reported the initial 3/3 uploads and the additive hotfix 1/1 upload completed. Production Services now renders canonical frontend `1.0.14`, the $399 base and $599/$699/$849 Promotion Starter/Growth/Pro offers, separate advertising/creator costs, and no BDS Network or old Visibility-package language.
- Live 390px acceptance found one visible H1, all five management/promotion cards and their five actions visible, zero broken images, a visible shared menu, and `scrollWidth === clientWidth` with no horizontal overflow.

## 2026-11-27 — Done-for-You public quote guard preparation

- Confirmed production drift: the Services renderer and authoritative catalog describe Complete Management as quote-first, but the live product page still renders a retired supplier-era package block and public subscription controls.
- Added an exact-slug, additive WooCommerce guard for `done-for-you-ai-management` and the six retired `bds-ig-growth-*` products. It removes the canonical public purchase form, replaces loop purchase actions with Contact BrandDad, redirects retired child-product pages, rejects direct add-to-cart attempts, and blocks a guarded item already present in a stale cart.
- Historical products, orders, subscriptions, renewals, refunds, customer records, and the accepted-quote admin-order workflow are not changed. Unrelated products retain their existing cart and checkout behavior.
- Local focused regression passed for the quote guard, Services renderer, official-promotion hotfix, package overlay, promotion catalog, paid fulfillment, business-autopilot contract, AI-first Services catalog, and website-plan one-time contract.
- Rafter local secret scanning passed. The required remote fast scan was attempted and remains quota-blocked at 16/16; paid Plus was not used. No staging or production file has been uploaded in this preparation step.
- Consolidated release regression now passes 57/57 test files: 11 PHP behavior suites and 46 Node contracts, including release checksums. The prior manifest failure closed by removing the obsolete `bds-network` provider allowance, restoring the existing approved hash without changing the manifest.

## 2026-11-27 — live one-time service identity and homepage completion

- Verified the four real WooCommerce product identities on production and replaced three invented `branddad-ai-*` paths with the live `ai-imdb-submission-pack`, `ai-billboard-creative-pack`, and `ai-press-release-pack` slugs. Airbnb remains `branddad-ai-review-dispute-assistant`.
- Deployed Assisted Submission Services `0.2.3` and Frontend Polish `1.0.16`. The homepage, Services, and all four product pages now use the same names, prices, scope, and valid product destinations.
- Restored the press-release card omitted by the legacy homepage renderer using trusted DOM construction and an exact existing-link duplicate guard. The fallback hotfix is inert whenever the primary `0.2.3` patch has already restored the card.
- Production acceptance at 1265px found one visible H1 per page, zero broken images, zero horizontal overflow, all four homepage and Services cards, the correct live product links, and purchase forms preserved only on the four priced one-time products.
- No cart, order, payment, subscription, customer record, price, or gateway was created or changed. Full local regression passes 58/58 test files.

## 2026-11-27 — live Done-for-You price revision

- Revised the public Done-for-You presentation to the approved pricing: Complete Management $399/month, Promotion Starter $449/month total, Promotion Growth $499/month total, and Promotion Pro $599/month total.
- Kept the offer quote-first. The price revision does not create public checkout, change an existing subscription, alter a customer order, charge a payment method, or change historical billing.
- Promotion remains optional. The public tiers cover management of 4, 8, or 12 customer-approved official-platform or documented creator promotions; platform spend, creator compensation, and other media costs remain separate and require approval.
- Deployed promotion catalog `0.3.0`, Frontend Polish `1.0.17`, package overlay `1.3.0`, and cache-safe price refresh `1.0.0` to the production Social MU-plugin directory.
- The retired supplier-panel catalog, panel service IDs, and automated panel ordering remain inactive and are not presented publicly.
- Full local release regression passed 59/59 test files. Required Rafter fast scanning was attempted but remains unavailable at the account's 16/16 quota; no paid Plus scan was used. Manual surface review passed because the change adds no endpoint, untrusted input, payment mutation, data write, network request, secret, dependency, or execution path.

## 2026-11-28 — live website-check offer and homepage funnel polish

- Corrected the live website checker so the `weak performance signals` recommendation now points to **AI Website Improvement Plan — $19.99** at the canonical product URL instead of the retired **Website Speed Optimization — $149** offer.
- Preserved the existing checker route, scanner, cache, SSRF controls, rate limits, score, diagnostic reason, and all unrelated recommendations. The correction is a fixed server-owned response normalization on the existing `/bds-health/v1/check` route.
- Polished the Social homepage's lower conversion path: the freelance-marketplace link now reads as a secondary door, the creator-campaign section uses a high-contrast navy card with three distinct actions, and the lead form uses a clean two-column desktop / one-column mobile layout.
- Fixed the oversized checkbox defect. Both consent controls are 20x20 pixels; privacy acknowledgment remains required, email follow-up remains optional and unchecked, and the existing lead endpoint and submission behavior are unchanged.
- Deployed only `zzzzzzzzz-bds-health-offer-consistency-mu.php` and `zzzzzzzzz-bds-home-bottom-polish-mu.php` to the production Social MU-plugin directory. JustAnotherPanel code, configuration, credentials, service IDs, and workflows were not touched.
- Live acceptance passed on desktop and a 390x844 mobile viewport: current offer and price visible, retired offer absent, all three creator actions visible, lead form responsive, zero broken images, and no horizontal overflow.
- Full local release regression passed 61/61 test files. Local secrets review passed. Required Rafter fast scanning was attempted but quota-blocked at 16/16; paid Plus was not used. Manual web-security review passed for the narrowly scoped response filter and CSS-only homepage plugin.

## 2026-11-28 — Services recommendation-form mobile repair

- Found that the shared private recommendation form was polished on the homepage but not on `/services/`. At a measured mobile viewport, the two consent checkboxes rendered as 333x44 controls and the form fell back to an unstructured block layout.
- Extended the existing presentation-only polish layer from the Social homepage to the exact Social Services page. No endpoint, JavaScript, lead processing, consent rule, message delivery, customer record, product, payment, or JustAnotherPanel behavior changed.
- Deployed Conversion Funnel Polish `1.1.0` to production. Live mobile acceptance now shows a 347px contained card, a one-column 309px form, two 20x20 checkboxes, a full-width submit button, required privacy acknowledgment, optional email consent unchecked, zero broken images, and no horizontal overflow.
- One cache-bypass Services request briefly returned a Cloudflare 502 with the browser and Cloudflare healthy but the origin in error. A bounded retry five seconds later recovered to the full Services page and the final acceptance remained healthy. This is recorded as hosting-origin reliability evidence, not attributed to the CSS-only change.
- Full local release regression passed 61/61 test files. The diff changes only page scoping, plugin metadata/version, and CSS availability; it adds no security-sensitive execution surface.

## 2026-11-28 — public Directory browsing verification

- Verified that consumer discovery is already public and does not require a membership. Anonymous HTTP requests returned 200 for Directory Home, All Categories, Restaurants, All Listings, and an individual business profile without a login or membership-required response.
- Exercised the live location-first wizard through Mexico → Quintana Roo → Playa del Carmen. The fourth step exposed only business types with published local matches, including Restaurants, Bars, Beauty Salons, Cafes & Coffee, Hotels, Professional Services, Real Estate Agencies, Shops, and Spas & Wellness.
- Selected Restaurants and reached **Restaurants in Playa del Carmen** with 36 matching businesses, local subcategory counts, active location/category filters, public View Business links, and no membership gate.
- Opened the Off the Vine profile and confirmed public business details and contact actions. The anonymous response contains the business profile and no in-account credit panel; that panel is account-specific and appears only for a signed-in owner session.
- Mobile validation remained contained with no horizontal overflow and zero broken images. No code change was necessary; memberships remain reserved for account actions such as favorites, reviews, claiming, submitting, and business management.

## 2026-11-28 — branded missing-product artwork and purchase-path audit

- Audited the live Social Services and representative product paths. AI Business Essentials still exposes its real $29.99 seven-day-trial action, the $39.99 press-release service still exposes its one-time purchase action, and Done-for-You AI Management remains deliberately quote-first at $399 with one written-scope contact action and no public cart button.
- Replaced WooCommerce's generic gray missing-product placeholder with the existing BrandDad Social wordmark on exact Social hosts. Products with assigned artwork are unchanged.
- Corrected the single-product fallback accessibility label from `Awaiting product image` to `BrandDad Social service` only when no thumbnail attachment exists.
- Deployed Branded Product Placeholder `1.0.1` to the production Social MU-plugin directory. Live desktop and 390x844 mobile acceptance found one visible H1, zero broken images, no horizontal overflow, no generic placeholder, and a compact branded wordmark.
- Verified AI Business Essentials as the control product: its assigned artwork and descriptive alt text remain intact and it does not receive the fallback treatment.
- No product price, checkout, cart, payment, order, subscription, customer record, JustAnotherPanel file, configuration, service ID, or workflow changed.
- Full local release regression passed 62/62 test files. Security-surface review passed because the change is limited to WooCommerce presentation filters, fixed owned artwork, and CSS; it introduces no input, endpoint, auth, payment mutation, data write, outbound request, dependency, secret, or executable provider path.

## 2026-11-28 — homepage duplicate-style cleanup

- The launch audit found the legacy freelance section printing two identical `bds-hire-css` style nodes with the same HTML ID on the Social homepage.
- Updated Conversion Funnel Polish to `1.2.0`. It keeps the first existing stylesheet and removes only later identical style nodes after the page is rendered; section content, links, layout, lead handling, and all commerce behavior are unchanged.
- Deployed the update and verified production now has one legacy style node, one dedupe controller, zero duplicate IDs, zero broken images, and no horizontal overflow on desktop or a 390x844 mobile viewport.
- Full local release regression passed 62/62 test files. No JustAnotherPanel, product, checkout, payment, order, subscription, customer, or external-provider behavior changed.

## 2026-11-28 — shared mobile-menu and WooCommerce spacing polish

- Opened and exercised the real mobile menu at 390x844 on Social Home, Services, Shop, and AI Business Essentials. Every page exposes the same five destinations: Services, Get Featured, Account, Contact, and List my business free; each destination has the correct Social or Directory host.
- Found WooCommerce pages inheriting 150px of empty top padding below the 56px header. Services and the homepage did not have this defect.
- Updated Frontend Polish to `1.0.18` with a WooCommerce-only responsive top gap: 51.2px at the 1280px acceptance viewport and 24px at 390px. Homepage and Services spacing remain untouched.
- Deployed and verified Shop now begins its breadcrumb at 80px and heading at 116.8px on mobile instead of 206px and 242.8px. The representative product breadcrumb now begins at 100px on mobile and 161.4px on desktop.
- Zero broken images and no horizontal overflow remained on the tested Shop and product pages. Full local release regression passed 62/62 test files.
- This is CSS-only presentation work. No product, price, trial, cart, checkout, payment, order, subscription, customer, JustAnotherPanel, or provider behavior changed.

## 2026-11-28 — Directory signed-in owner utility polish

- Re-audited the live All Categories location-first journey at 390x844. The four-choice country → region → city → category flow, shared mobile navigation, footer, and single floating Directory Concierge remained intact with zero broken images, no duplicate IDs, and no horizontal overflow.
- Found the signed-in owner credit notice consuming roughly 257px above the mobile header. Added Directory Owner Utility Strip `1.0.0`, scoped to exact Directory hosts and the existing `bds-nav-fix-wallet` element.
- The live signed-in notice now occupies 120.8px, keeps the Available/Held explanation accessible, preserves both My listings and See placement on listings links, and gives each link a 33.3px rendered touch target. The Directory header moved from approximately 322px to 178.8px in the same signed-in/admin mobile session.
- Anonymous validation confirmed the owner notice remains absent while the public location-first heading and page content remain available. The style layer does not create the notice or change its visibility rules.
- Restored the StartHost File Manager to the Social MU-plugin folder after the isolated Directory upload.
- Full local release regression passed 63/63 test files. No balance, bid, account, listing, payment, order, subscription, customer, JustAnotherPanel, or provider behavior changed.

## 2026-11-28 — Directory local-first launch recheck

- Rechecked the anonymous Directory homepage at 390x844 after the owner-strip deployment. It retains one H1, the location selector, disabled-until-complete result action, one 50x50 Directory Concierge launcher, zero broken images, zero duplicate IDs, and no horizontal overflow.
- Verified that the unfiltered Businesses page shows **Choose a location before viewing businesses** and zero listing cards rather than mixing worldwide businesses.
- Verified the same fail-closed discovery behavior for Events and Classifieds: each has its correct H1, a content-type-specific location gate, zero unfiltered listing cards, zero broken images, and no horizontal overflow.
- Jobs & Careers likewise returned its correct H1 and location gate. No additional code change was required.

## 2026-11-28 — Directory related-card ID repair

- The final markup audit found the claim article's primary post and its two related-post cards sharing the HTML ID `post-3470`.
- Updated Directory Owner Utility Strip to `1.1.0`. The added footer repair removes IDs only from `article.theme-related-blog-each` cards; the primary article ID, related-card content, links, styling, and navigation remain unchanged.
- Deployed the update to the production Directory MU-plugin folder and restored StartHost File Manager to the Social `wp-content/mu-plugins` folder.
- Live desktop and 390x844 mobile verification found one primary `post-3470`, two intact related cards, zero related cards with IDs, zero duplicate IDs, one H1, zero broken images, and no horizontal overflow.
- Full local release regression passed 63/63 test files. No account, listing, balance, bid, product, checkout, payment, order, subscription, customer, JustAnotherPanel, or provider behavior changed.

## 2026-11-28 — obsolete Directory footer offer removal

- The final footer review found the third-party Facebook page embed exposing stale Facebook profile copy that still advertised the obsolete `$6.99` listing fee, while the owned Directory footer correctly states that a basic listing is free.
- Updated Directory Owner Utility Strip to `1.2.0` and removed only the `.bds-dfl-fb-plugin` embed. The owned Facebook page link, Facebook group link, social profile links, and current free-listing footer message remain present.
- Deployed the update, restored StartHost File Manager to the Social MU-plugin folder, and verified on desktop and 390x844 mobile that the embed and obsolete copy are absent, the Facebook links remain, and the page has zero duplicate IDs, zero broken images, and no horizontal overflow.
- PHP lint, the focused contract, and the full 63/63 local release regression passed. No Facebook account, product, checkout, payment, order, subscription, customer, JustAnotherPanel, or provider configuration changed.

## 2026-11-28 — backend launch-gate continuation

- Rechecked StartHost ticket `898665003` in the authenticated hosting panel. It remains **Awaiting Staff Reply**; StartHost has not posted a response after the 27 November follow-up. The temporary GitHub scheduler remains the only runner, so no duplicate host task was enabled.
- Audited the signed-in FormWise organization without executing an agent or spending credits. The published BrandDad agents/flows, restricted portal, and customer plans remain present. An organization key named `BrandDad Social WP execution` exists but reports **Never used**; no duplicate key was created, no broad key was copied into the repository/browser, and production execution remains fail-closed until a least-privilege key is proven installed server-side.
- Completed the launch-lifecycle secure-design gate for authentication, Stripe webhook verification, idempotent payment-to-entitlement transitions, tenant ownership, usage accounting, provider isolation, cost ceilings, retries, and single-runner scheduling.
- Ran the complete local backend regression: all Node contract files and standalone PHP tests passed with zero failures. Coverage includes account linking, trial and subscription lifecycle, payment/task idempotency, AI execution and credits, Directory free AI, Featured billing, provider-cost accounting, inquiries, monitoring, consent follow-up, FormWise workflow mappings, and staging acceptance helpers.
- Retried the mandatory standard Rafter fast scan once; the provider still reports the monthly free limit exhausted at 16/16. Paid Plus was not used. This remains an external review gate rather than a local test failure.
- No live order, charge, refund, cancellation, subscription, customer, provider execution, API key, JustAnotherPanel setting, or customer data was created or changed.
- The newest automatic GitHub cron run initially returned a transient HTTP 401. A direct production check returned HTTP 200 for `wp-cron.php`, Home, and the REST index. Controlled workflow dispatch `46158677714` then completed successfully from a fresh GitHub runner with `http_status=200`, confirming the fallback endpoint recovered without a code/configuration change. The one-runner rule remains unchanged.

## 2026-11-28 — quote-only payment-surface correction staged

- Anonymous production inspection found quote-only/unfulfilled products with WooCommerce accelerated payment surfaces. Done-for-You correctly removed its standard form but still exposed PayPal/Venmo controls; Complete AI Starter exposed a direct monthly subscription control despite its backend catalog describing target allowances rather than an operational entitlement.
- Updated the local quote guard to make the exact written-scope Complete AI, Done-for-You, Business Automation, commissioned-music, and retired engagement products non-purchasable at the WooCommerce product and variation layers, while preserving admin-created approved quote orders and historical commerce records.
- Preserved the existing Done-for-You explanation and added plain-language written-scope guidance for other guarded product pages.
- Updated the sales-assistant API candidate so its public catalog excludes any WooCommerce product that is not currently purchasable; model output still cannot invent or supply a checkout URL.
- Both PHP files lint clean, focused tests pass, the checksum manifest is current, all 63 local tests pass, and the local secret scan is clean.
- This correction is **staged only**. It has not been deployed because the mandatory standard Rafter scan is externally blocked at 16/16. No live catalog file, product, order, payment, subscription, customer, API key, or JustAnotherPanel configuration changed.

## 2026-11-28 — reversible live quote-only catalog safeguard applied

- With action-time authorization, used WooCommerce's native bulk editor to mark exactly ten quote-only products `Out of stock`: Done-for-You AI Management, Complete AI Starter/Growth/Pro, and the six commissioned BrandDad Music offers. WooCommerce reported `10 products updated`, and each exact product row subsequently reported `outofstock`.
- Anonymous public verification found no WooCommerce cart form and no rendered PayPal/Venmo product-button wrapper on any guarded page. Nine standard product templates visibly report `Out of stock`; the custom Done-for-You page remains contact/quote-first with no cart form.
- Confirmed the verified self-service offers were not affected: AI Local SEO, AI Lead Assistant, and AI Social Growth remain HTTP 200 and still render their live cart forms.
- No product was deleted or unpublished. Prices, copy, URLs, historical orders, customers, and subscriptions were preserved. No order, payment, refund, cancellation, subscription, provider execution, API key, JustAnotherPanel setting, or customer record was created or changed.
- The staged code-level guard remains undeployed until its committed revision passes the mandatory Rafter fast review. The native stock safeguard is the reversible launch control in the meantime.

## 2026-11-28 — Sales Assistant stock grounding staged

- Rechecked the live public Sales Assistant catalog after the native Woo safeguard. The ten quote-only products are no longer purchasable on their pages, but the deployed endpoint still reports them as `for_sale: true`, because WooCommerce's `is_purchasable()` does not itself enforce stock availability.
- Updated Sales Assistant API `0.1.4` locally to require both `is_purchasable()` and `is_in_stock()` before an offer can enter the public catalog or the model's verified-offer context. Missing Woo methods fail closed.
- Added a runtime PHP behavior test covering an in-stock control plus out-of-stock, non-purchasable, and method-incomplete products. Updated the static contract, shared API contract, secure-design/OWASP API+LLM review, and release checksum.
- Local validation passes 49/49 Node contracts, 15/15 PHP behavior tests, 56/56 deployment PHP lints, `git diff --check`, and `rafter secrets .` with no detected secret.
- This correction is staged only. No remote scan was retried against the already exhausted 16/16 allowance, paid Plus was not used, and the code will not be deployed until the required Rafter fast gate clears.

## 2026-11-28 — live backend readiness probes

- Rechecked the production REST surface without authentication or provider execution. The public sales catalog returned HTTP 200; eleven sampled customer/admin routes returned HTTP 401 with `rest_forbidden`, confirming their anonymous-denial boundary remains active.
- Sent an intentionally empty, owned-origin Sales Assistant request. Production returned HTTP 422 `invalid_message`, which can only occur after the server-side enable flag and execution-key readiness check passes; the request stopped before any FormWise call and spent no provider credit.
- Repeated the empty request from an unowned origin and received HTTP 403 `origin_not_allowed`; the owned Directory origin reached the expected HTTP 422 validation boundary.
- This proves the BrandDad-hosted sales proxy is enabled with a non-empty server credential and origin enforcement. It does not prove that the installed credential is the new least-privilege key, because FormWise still reports the specifically named `BrandDad Social WP execution` key as never used.

## 2026-11-28 — Custom Business Automation paid onboarding

- Preserved the live `branddad-custom-automation` checkout, its existing $499 setup plus $149/month price, product history, orders, subscriptions, and customer records.
- Extended the existing paid fulfillment boundary so an unpaid custom-automation order creates no work, the first confirmed paid order creates one private onboarding task, a distinct confirmed paid renewal creates one billing-period continuation task, and duplicate payment/status events create no second task.
- Product identity comes from the actual WooCommerce product attached to the paid line item and the exact server-owned slug. Submission metadata cannot impersonate the product.
- Added the preserved AI Sales Assistant Basic and Plus products to the same exact-product boundary. Paid tasks carry their existing one-website, knowledge-item, lead-form, and supported-integration limits and prohibit credentials in order notes.
- Expanded the exact-host, no-gateway staging acceptance fixture to cover unpaid, paid, replay, and renewal behavior without invoking Stripe, `payment_complete()`, mail, or any provider.
- Local PHP behavior, staging contracts, lint, diff checks, and Rafter secret scanning pass. Production deployment remains blocked until the required remote Rafter gate is available and the updated exact-host staging acceptance runs on the hosted staging site.

## 2026-11-28 — Shop purchase-path integrity repair staged

- Audited all three public Shop pages and traced the remaining misroutes to the protected one-shot output buffer: Times Square, IMDb Profile Creation, and Press Release Distribution cards were being linked to different low-cost AI packs even though those human specialty records must remain distinct.
- Added an outer, additive integrity pass that restores only the three exact human product records and leaves the separate AI packs unchanged. It is exact-host scoped, capped at 8 MB, skips admin/REST/cron/XML-RPC, performs no network request, and does not edit a product, order, customer, subscription, or protected live plugin.
- Expanded the existing quote guard to cover the optional management/promotion, audience, and unverified AI Ads products found during the live Shop sweep. Exact slugs are non-purchasable at the Woo product layer, add-to-cart validation, variation validation, and stale-cart validation while staff-created approved quote orders remain possible.
- Added Business Growth Consultation and Complete Business Fix to the existing paid fulfillment boundary. Unpaid orders create no task; a confirmed paid order creates exactly one private staff task; replayed payment/status notifications create no second task.
- Completed the secure design and manual OWASP web review. Final local validation passes 49 Node contracts, 16 PHP behavior tests, 63 deployment PHP lints, release checksums, diff checks, and `rafter secrets .` with no detected secret.
- `rafter run --mode fast` was attempted against the exact branch and rejected because the account is still at 16/16 scans. The repair remains staged and undeployed; no live financial or customer state changed.

## 2026-11-28 — final public frontend and route verification

- Rechecked the live Social homepage and Services funnel in the real Chrome renderer at desktop and a 400 px responsive viewport. The shared BrandDad menu, official logo, readable contrast, stacked mobile calls to action, one compact AI launcher, plain-language service scope, and separate Directory signup path render correctly without the former circular product-image artifacts.
- Confirmed the live Services funnel keeps Complete Management quote-first, keeps promotion optional, preserves separate US/worldwide audience options, and presents the one-time assisted-submission products with their approved scope and disclaimers.
- Confirmed the Social homepage, Services, Shop, five flagship AI product pages, AI Website Improvement Plan, and Done-for-You page return HTTP 200. Each sampled product page has a product image; the verified self-service and one-time paid products retain cart forms.
- Rechecked a fresh cache-busted Directory homepage. Featured Worldwide and Featured Near You already render immediately before the Directory footer, so the proposed additive placement repair was deliberately not deployed and its temporary commit was reverted.
- Confirmed the Directory homepage, Categories, Locations, Add Listing/registration handoff, Featured Advertising, and Restaurants category route return HTTP 200. Location-first wording, disabled empty search submission, category-first location handoff, hidden unrelated cities, Directory-only Concierge, and complete footer/navigation remain present.
- Directory `all-locations` reproduced the provider-side performance incident at 19.2 seconds while the other sampled Directory routes completed in roughly 1.5–2.9 seconds. No additional heavy probes were run.
- No public content, product, order, payment, subscription, customer, FormWise asset, or JustAnotherPanel setting changed during this verification.

## 2026-11-28 — public SEO integrity candidate staged

- The live technical HTML audit found duplicate canonical tags on the Social homepage, Shop, and sampled products; missing descriptions on Shop and Done-for-You; duplicate Directory-home descriptions; and duplicate H1s on Social Services and Directory home. No mixed-content asset URLs were found.
- Added a single additive response-integrity candidate that preserves an existing BrandDad-normalized canonical, supplies fixed reviewed descriptions on three exact routes, and demotes only the two exact obsolete headings when a replacement H1 is present.
- The candidate is limited to the exact Social/Directory hosts, GET/HEAD HTML, a 2 KiB request URI, and an 8 MiB response. Admin, AJAX, cron, REST, XML-RPC, wrong-host, non-HTML, and oversized responses fail closed. It does not create a canonical from request data or mutate WordPress records.
- Full local validation passes 49 Node contracts, 17 PHP behavior tests, 64 deployment PHP lints, release checksums, `git diff --check`, and local secret scanning. Manual OWASP web review is recorded in `BRANDDAD_PUBLIC_SEO_INTEGRITY_REVIEW.md`.
- Required `rafter run --mode fast` was attempted and rejected at the existing 16/16 quota. The candidate remains staged and must not be deployed until that exact committed revision passes the mandatory gate.

## 2026-11-28 — Directory Featured empty-state copy prepared

- Verified in the rendered homepage that the category experience does not expose the repeated legacy `List here` links present in source; visitors see the intended location-first category cards.
- Found internal fulfillment wording in the empty Featured Worldwide and Featured Near You lanes. Added a narrow translation filter that changes only the two exact protected-plugin strings and leaves Featured pricing, rules, inventory, rotation, checkout gating, and the protected implementation untouched.
- New public wording asks the owner to claim the listing and request the named placement, and clearly says availability is confirmed before payment.
- The filter has no user input, database, payment, credential, file, network, or dependency surface. Its focused behavior test and PHP lint pass. It is prepared for Directory deployment but has not changed the live site.

## 2026-11-28 — Social homepage anchor repair prepared

- Verified 23 public Social conversion routes return HTTP 200 at their intended final URLs, including the flagship plans, one-time submission services, campaign funnel, Done-for-You package, and each optional upgrade.
- Confirmed every self-service and optional-upgrade product has a real cart form. Done-for-You has no cart form and continues to redirect its retired slug to the current quote-first product.
- Found three homepage links to retired `#branddad-ai-solutions` and one to retired `#branddad-specialty-services`; neither fragment exists in the rendered homepage.
- Added an exact homepage-only repair that maps those links to the current visible AI plans and assisted-submission sections. It changes no product, price, checkout, account, order, or provider behavior.
- Extended the same nonfinancial repair to fix the Shop's missing `#content` skip-link target by pointing that exact accessibility link to the existing `#main` element only when `#content` is absent.

## 2026-11-28 — Shop specialty-path fail-safe prepared

- Confirmed the live Shop's Times Square, IMDb Profile Creation, and Press Release Distribution records display their high-priced human-service titles and prices but link to unrelated low-cost AI submission products. Their retired human slugs also redirect to those AI products, so a simple permalink swap is not safe.
- Added a nonfinancial, exact-card fail-safe for product IDs `49750`, `50083`, and `49746`: their public Shop links go to the BrandDad inquiry path and the action reads `Ask about this service`. It enables no checkout and changes no product, price, order, customer, subscription, or catalog record.
- Corrected the undeployed quote-guard candidate from `0.1.2` to `0.1.3` so the approved Engagement Starter/Growth/Pro and US/Worldwide audience upgrades remain purchasable. Removed the same five approved upgrades from the undeployed response-repair quote list.
- The payment-layer correction remains undeployed pending the mandatory remote Rafter review. The live upgrade carts were not changed.
- Remote commit `6eec67197dc848a84dd3c93a4eb741cd55950927` matched the branch exactly when `rafter run --mode fast` was invoked. Rafter rejected the scan before analysis because the account remains at 16/16 fast scans; no paid scan was used.

## 2026-11-28 — approved frontend integrity repairs deployed

- Deployed Social homepage anchor repair `0.1.1`. The retired AI and specialty fragments now resolve to the current visible homepage sections, while the homepage's valid `#content` skip link remains unchanged and the Shop's missing target is corrected to `#main`.
- Deployed Social specialty-card integrity repair `0.1.1`. The exact Times Square, IMDb Profile Creation, and Press Release Distribution Shop cards now use a clean Contact URL, visible `Ask about this service` text, and the same accessible label. No checkout was enabled.
- Deployed Directory Featured copy polish `0.1.1`, then used the existing homepage-only cache repair tool. The stale internal empty-state wording no longer appears in fresh anonymous output; the refreshed homepage currently omits empty Featured lanes rather than displaying fulfillment details.
- Verified the Social inquiry links and labels in desktop output and the Social Shop at 390x844 in a one-column mobile layout with the compact menu. Verified the refreshed Directory homepage at 390x844 with its compact header, location-first search, and no stale Featured fulfillment text.
- Full local validation passes 49/49 Node contract files, 20/20 PHP behavior tests, 67/67 deployment PHP lints, release checksum verification, and `git diff --check`.
- These repairs changed no product, price, checkout, order, payment, refund, subscription, customer, FormWise asset, or JustAnotherPanel setting. File Manager was restored to Social `/public_html/branddad.social/wp-content/mu-plugins`.

## 2026-11-28 — bounded launch-readiness recheck

- Reopened StartHost ticket `898665003` read-only. It remains `Awaiting Staff Reply`, last updated 27 November 2026 at 05:21:42; no duplicate support reply was sent.
- Rechecked the hosting package and Scheduled Tasks control. The package still displays `Malware Detected On This Package` with last scan 26 November 2026, and the Scheduled Tasks page still reports zero saved tasks. The GitHub fallback was left as the only runner.
- GitHub Actions shows the latest scheduled `BrandDad Social wp-cron` run completed successfully on 28 November 2026 at 18:30 UTC with HTTP 200. One earlier scheduled run returned HTTP 401, followed by a successful manual run and the later successful scheduled run; no workflow or scheduler setting was changed.
- Bounded public checks returned HTTP 200 for Social Home, Services, and Shop in about 1.1–1.6 seconds. The first Directory homepage request timed out after 12 seconds with zero bytes; the Events request also exceeded 12 seconds before returning its expected redirect. Further Directory route probing was stopped to avoid adding load. This reproduces the unresolved provider/database/PHP-worker stability incident.
- Rechecked the FormWise organization API page without executing a workflow or spending credits. `BrandDad Social WP execution` still reports `Never used`, and its displayed permissions include edit access for Agents, Flows, Teams, and knowledgebases. The installed production credential therefore still cannot be positively identified as that named key, and the named key is not least privilege.
- No ticket, key, permission, scenario, scheduler, product, order, payment, customer, provider workflow, or website record changed during this read-only batch.

## 2026-11-28 — confirmed credential/support follow-up

- Reopened the FormWise organization API page in a fresh tab. The named `BrandDad Social WP execution` key reports `Used Nov 23, 2026`; the earlier `Never used` observation was stale UI state.
- Verified the key still displays broad Agents, Flows, Teams, knowledgebase edit, and End users access. The new-key form offers only a name plus an optional knowledgebase restriction and does not expose endpoint-level scopes.
- Stopped before key creation because the requested execution-only and provisioning-only privilege sets cannot be verified through the current FormWise UI. No key, permission, secret, server configuration, or provider credit changed; existing rollback credentials remain intact.
- Sent the authorized fresh timeout/scheduler/malware evidence to StartHost ticket `898665003`. The submitted message is visible at 19:07:44 on 28 November 2026 and the ticket remains `Awaiting Staff Reply`.
- The update asks StartHost for whitelist/clean-scan status, Scheduled Tasks/PHP-mail restoration without activating a second runner, and database/PHP-worker/resource telemetry. It explicitly prohibits uncoordinated file/customer-data deletion, broad cache purges, service restarts, credential rotation, plugin disabling, or scheduler activation.

## 2026-11-28 — Social Sales Assistant regression isolated and repair staged

- Confirmed in raw production HTML and a 390x844 browser that the single public Sales Assistant launcher opens the correct dialog shell but its conversation body has been replaced by unrelated review-appeal copy; the frontend polish rule hides that replacement, leaving only WhatsApp, consultation, and email links.
- Confirmed the live white-label assistant plugin and approved Suite URL still exist. The approved public Sales Assistant Suite is `https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034`; no new Suite, Agent, key, or provider credit is needed.
- Added an additive, late-loaded restore candidate that repairs only `#bds-sales-preview-dialog #bds-formwise-sales`, reuses the existing launcher/dialog/contact links, creates no duplicate widget, and changes no product, checkout, order, payment, subscription, customer, entitlement, or Directory surface.
- The iframe uses the fixed white-label URL, reviewed sandbox, strict referrer policy, no camera/microphone grant, DOM-node construction, a 12-second bounded observer, and responsive mobile height.
- Focused syntax and behavior tests, 49 Node contracts, 21 PHP behavior tests, 62 deployment PHP lints, release checksums, and the existing frontend regression pass. The secure design and manual review are recorded in `BRANDDAD_SALES_ASSISTANT_RESTORE_REVIEW.md`.
- Production deployment remains blocked by the mandatory remote Rafter fast gate at 16/16 scans. No live file or customer state changed.

## 2026-11-28 — Directory mobile navigation guard deployed

- Uploaded the exact reviewed `zzzzzzzzzzzzz-bds-directory-mobile-nav-guard-mu.php` file to the Directory production `wp-content/mu-plugins` folder through the authenticated StartHost File Manager. StartHost reported the single upload `Completed`, listed the new file at 2.13 KB with permission `644`, and did not overwrite any protected menu file.
- Production cache-busted output exposes one `#bds-directory-mobile-nav-guard-css` marker with `data-version="0.1.0"` on the Restaurants flow, Directory homepage, and All Categories page.
- Live layout checks found `scrollWidth=821` inside an `836` CSS-pixel viewport. The homepage Menu ended at `805`, the All Categories Menu ended at `805`, and the menu expanded successfully with the expected Businesses, Categories, Locations, Events, Jobs, Classifieds, WhatsApp groups, and Broadcast channels links visible.
- The guard changes presentation only. No product, listing, account, order, payment, subscription, customer, FormWise asset, cache object, or JustAnotherPanel setting changed.
- The complete 320/375/390/430 live-device route matrix remains open for the remaining Directory routes; the already-passed local width contracts and live marker/layout checks do not substitute for that final matrix.

## 2026-11-28 — Directory mobile route matrix closed

- Ran a bounded production matrix with one load per route and responsive reflow at 320, 375, 390, and 430 CSS pixels for Home, Categories, Businesses, Events, Jobs, Classifieds, Add Listing, and Dashboard.
- The six public discovery routes passed all 24 combinations with no horizontal overflow, no server error, production guard `0.1.0`, and Menu right edges exactly 10 px inside each viewport.
- Add Listing correctly redirected a guest to Registration and Dashboard correctly redirected a guest to Sign In. A first-pass selector falsely reported those eight combinations because the handoff pages use the legacy shared header wrapper; direct visual and DOM inspection then found the real legacy-header issue: the desktop Add Listing control could consume hidden width and push Account/Menu off screen.
- Updated the additive guard to `0.1.1`, hiding only `.bdd-add-menu` below 520 px while retaining the complete mobile menu. Full local validation passed 49 Node contracts, 23 PHP behavior tests, 64 deployment PHP lints, and `git diff --check`.
- Uploaded the exact `0.1.1` guard through StartHost. Production Registration and Sign In each expose one visible Directory header at every tested width, with Search, Account, and Menu visible; Menu right edges are 310/365/380/420 for 320/375/390/430 viewports, respectively. All eight handoff combinations have `scrollWidth == innerWidth`.
- The final live matrix is 32/32 pass. No form submission, account creation, listing, product, order, payment, subscription, customer, FormWise asset, cache object, or JustAnotherPanel setting changed.

## 2026-11-28 — Directory priority MU live sources captured

- Retried the authenticated StartHost File Manager read-only capture after the earlier platform connection failure. Opened the four priority Directory MU files in the host editor, copied their exact source, computed byte counts and SHA-256 values, and closed each editor without saving.
- GSC verification: 296 bytes, `EFEED0E8CA76227799C03F4ED9933658C46D738515EE47FEE38E0F44F96B8235`; exact source emits the verification tag already observed on the public homepage, so it stays.
- Multi-city importer: 64,425 bytes, `27392BBBF6878C30B60C45CCFA47803C676F89CFF470ACF302A1838836E9D6A0`; exact source confirms a public shared-token trigger that assigns user ID 1 before writing listings. It was not invoked.
- Directory seed: 29,144 bytes, `BFA8BFC77B37B7E7981A81C9D14AFE30B4238B894E1DA235EC23F2AF0AE5D0FA`; it does not match the archived no-op copy and retains a public force token plus user-ID-1 elevation. It was not invoked or modified and is now classified as a security blocker, not a proven no-op.
- Extended the staged retirement guard to version `0.2.0` so either exact trigger key receives the same cache-disabled constant HTTP 410 before the priority-5 seed or priority-99 importer callback can run. No value is parsed, logged, stored, or reflected; unknown requests are unchanged. Focused behavior, 49 Node contracts, 23 PHP behavior tests, 70 deployment PHP lints, `git diff --check`, secure-design review, structured Rafter/OWASP review, and file-scoped secret scanning pass.
- The combined guard remains undeployed until the one final Rafter fast scan reviews the exact stable release revision. Paid Plus was not used.
- Homepage cache repair: 3,702 bytes, `4BE0D58578E6662E1DE16888BD64CECE37E40AB42874348BBB2E97B5C4588B08`; exact match to the reviewed temporary admin-only repair, so it remains eligible for a separately approved recoverable archive after backup.
- No live file was saved, edited, moved, renamed, uploaded, or deleted. No request trigger, product, listing, order, payment, customer, FormWise asset, or JustAnotherPanel setting changed.

## 2026-11-28 — production checkout presentation matrix

- Verified the live WooCommerce checkout presentation in eight fresh, isolated anonymous sessions without submitting an order or payment: AI Business Essentials, AI Social Growth, AI Lead Assistant, AI Local SEO, Review Dispute Assistant, IMDb Submission, Billboard Vendor Submission, and Press Release Submission.
- AI Business Essentials reaches checkout as a seven-day `$0.00` trial with a clearly displayed `$29.99 / Month` renewal. AI Social Growth is `$29.99 / Month`; AI Lead Assistant and AI Local SEO are each `$19.99 / Month`.
- The bounded one-time services reach checkout as Review Dispute Assistant `$9.99`, IMDb Submission Service — One Contribution `$29.99`, Billboard Vendor Submission — One Inquiry `$49.99`, and Press Release Submission — One Submission Round `$39.99`.
- Every sampled checkout exposes billing details and a Place order control. The monthly paths expose the configured card method; the one-time paths expose the available PayPal/card and supported alternative payment choices. No card data was entered, no order was created, and no payment/webhook/fulfillment event was triggered.
- The isolated staging fixtures remain complete and readable through their exact-host report, but the staging storefront currently renders WooCommerce's `Great things are on the horizon` Coming soon screen for cart and checkout. This is now the immediate staging acceptance blocker; production checkout was not used as a substitute for payment-lifecycle testing.
- Production WordPress administrator access was confirmed. No plugin, product, order, payment, subscription, customer, provider, FormWise, or JustAnotherPanel setting was changed.
- The live Business Essentials checkout also passed responsive layout checks at 390x844 and 320x844: document width stayed inside the viewport, billing fields and order review fit, and Place order remained visible. The viewport override was reset and the temporary cart tab was closed.
- Read-only WooCommerce settings confirm Stripe and PayPal are active; Stripe is marked as recurring-payment capable. No gateway setting was saved or changed.

## 2026-11-28 — live WordPress health diagnostics

- Completed the production Social Site Health status/info review after all asynchronous checks finished. WordPress reports four critical items: `WP_DEBUG_LOG`, 1,633 autoloaded options totaling about 1 MB, shipping enabled without a configured method, and no detected page cache with slow server response.
- Direct anonymous requests to both Social and Directory `/wp-content/debug.log` return HTTP 403, so the configured log is not publicly downloadable through the tested path. The production configuration should still stop writing debug output once final diagnosis is complete; the host file/config change was not made without a protected deployment and rollback path.
- The public Woo Store API currently exposes 98 published products and none reports weight or dimensions. Representative live service checkouts require billing but no shipping address. This supports a later controlled review of disabling unused shipping, but does not by itself prove every historical/private product is virtual, so no shipping setting was changed.
- Social responses sampled around 0.9–1.1 seconds and Cloudflare reports `DYNAMIC`; Directory home reproduced the host incident at about 17.7 seconds despite its explicit cache-control header. The existing StartHost database/PHP-worker ticket remains the correct root-cause path; no duplicate cache layer or broad purge was added.
- PHP-FPM runs PHP 8.4.28 with OPcache enabled and a 98.46% hit rate. Interned strings are 98.80% of 16 MB, consistent with the unusually large MU/plugin load and worth including in the host/performance follow-up.
- Reported Social footprint: WordPress directory 3.74 GB, uploads 2.23 GB, plugins 83.18 MB, database 356.70 MB, total installation 6.40 GB. No file, option, plugin, theme, cache, gateway, order, or customer state changed.

## 2026-11-28 — catalog shipping and Directory runtime diagnostics

- Completed an authenticated read-only audit of all 135 Social WooCommerce product parent records. `123/135` are explicitly virtual; the remaining 12 are older variable-service parents (nine published and three draft), not physical products with weight/dimensions.
- Opened every one of those 12 variable-service parents in the WooCommerce editor and inspected all 90 child variations, including all three paginated screens of the 32-variation influencer product. `90/90` child variations are explicitly virtual.
- With the complete parent/variation proof and no physical Social catalog record, changed only WooCommerce General → Shipping location(s) from `Ship to all countries` to `Disable shipping & shipping calculations`. A fresh reload retained `disabled`.
- A new asynchronous Site Health run reduced Social from four to three critical issues and removed the missing-shipping-method critical. The live Business Essentials checkout still shows the exact seven-day `$0.00` trial, `$29.99 / Month` renewal, billing form, card method, terms, and Place order, with no shipping-address section. No order or payment was submitted.
- Completed a signed-in Directory Site Health audit. WordPress reports no critical issue and four recommended improvements: inactive-plugin cleanup, inactive-theme cleanup, one late `directorist_gallery_import_cron` event, and persistent object caching.
- The Directory page-cache diagnostic independently fails with `cURL error 28` after 5,000 ms and zero bytes. The install has `advanced-cache.php`, while Site Health reports `WP_CACHE` disabled; this requires host/cache-owner confirmation rather than another competing cache plugin.
- Directory PHP-FPM uses PHP 8.4.28, but OPcache is full at `128 MB / 128 MB`, interned strings are `16 MB / 16 MB` with `0 B` free, and the hit rate is only `79.50%`. This differs materially from the healthier Social OPcache sample and is consistent with the recurring Directory latency incident.
- Directory autoloaded options are acceptable at 952 options / 214 KB; debug logging is disabled. Reported footprint is 3.55 GB WordPress, 2.11 GB uploads, 416.61 MB plugins, 188.70 MB database, and 6.31 GB total.
- Sent the authorized bounded diagnostic evidence to StartHost ticket `898665003`. The ticket read-back contains the new OPcache, cache-timeout, late-cron, and 17.7-second response evidence; it remains `Awaiting Staff Reply`, last updated 21:07:16 on 28 November 2026.
- Apart from the exact reversible Social shipping switch, no plugin, theme, cache, cron, product, variation, gateway, price, checkout, order, payment, subscription, customer, database, FormWise, or JustAnotherPanel setting changed during these diagnostics.

## 2026-11-29 — staged Directory digital contact card

- Extended the staged Directory Smart Profile plugin to version `0.3.0` with a `Save contact` download backed by the existing Directorist listing; no second account, profile, database, or public host was created.
- The vCard is emitted only for a published listing whose owner explicitly enabled its Smart Profile. A disabled, draft, missing, or wrong-type listing produces no contact projection.
- The projection is limited to the public business name, existing public WhatsApp field, existing public HTTPS website, existing public address, and the server-owned Directory profile URL. It does not read or remove a customer account email, private phone field, order data, or arbitrary listing metadata.
- Values are length-bounded, CR/LF injection is removed, separators are escaped, the filename derives only from the normalized ASCII slug, and the response is no-cache with `nosniff`. The server performs no outbound fetch and writes no file.
- Focused behavior tests, 49 Node contracts, 24 PHP behavior tests, 71 deployment PHP lints, `git diff --check`, manual Rafter/OWASP review, and local `rafter secrets .` pass. The local secret scanner repeated its existing Betterleaks output-version warning; no tool or dependency was changed.
- The feature remains undeployed and classified **IMPLEMENTED BUT NOT VERIFIED** until the exact final revision receives the reserved standard Rafter scan and passes staging import/privacy checks on mobile and desktop.

## 2026-11-29 — private staging storefront repair candidate

- Added a staging-only WooCommerce visibility helper for the exact canonical Stackstaging host. It lets an already signed-in administrator or WooCommerce manager inspect cart/checkout without changing the saved Coming Soon configuration.
- The helper trusts configured `home_url()` rather than the request Host header, uses the existing WordPress session/capabilities, and has no token, cookie, form, REST route, option update, order, payment, network, or file-write path. Anonymous visitors, customers, wrong hosts, and production retain the original Woo behavior.
- Secure design and manual OWASP/Rafter review are recorded separately. Focused tests plus the full 49 Node / 25 PHP / 72 deploy-lint regression pass with zero failures.
- The helper remains undeployed. Its remaining gates are the exact final standard Rafter scan, rollback-safe staging upload, then clean-session anonymous/customer/admin/logout acceptance with no order or payment submission.

## 2026-11-29 — Paid service fulfillment coverage

- Expanded the existing paid-task boundary from five onboarding products to 17 exact staff-delivered Social products already present in the authoritative service catalog.
- Preserved every public product, price, checkout state, historical order, and quote-only rule. No checkout was enabled and no charge was made.
- Confirmed-payment events create one private staff task with fixed minimum intake and bounded delivery instructions. Unpaid and replayed events create none.
- Done-for-You still requires an accepted scope represented by an admin-created paid order; copied metadata cannot activate it.
- Cancelled and fully refunded paid-task orders now add one private stop/review note while preserving completed-work evidence and order history.
- Full local regression passes: 49 Node contract files, 25 PHP behavior files, and 72 deployment PHP lints.

## 2026-11-29 — Billing portal and paid-through cancellation candidate

- Verified production billing surfaces read-only: native Orders, Payment Methods, and WP Swings Subscriptions are present; the generic `subscriptions` endpoint is not installed.
- Customer Status API `0.3.1` returns the correct three native account URLs without order ids, subscription ids, payment tokens, or nonces.
- AI subscription lifecycle `0.5.2` records the authoritative future WP Swings next-payment boundary after a verified paid order, preserves access through that boundary on customer cancellation, schedules one exact revocation, and clears it on verified reactivation.
- AI execution accepts a cancelled paid plan only while its server-owned paid-through timestamp remains in the future.
- Staging lifecycle helper `0.1.2` now proves 41 unique lifecycle checks including paid-through recording, cancellation grace, due revocation, retry cleanup, and same-cycle reactivation behavior.
- No live cancel, payment-method update, order, charge, refund, provider purchase, or customer mutation was performed.
- Candidate remains undeployed pending hosted acceptance and the reserved final standard Rafter scan.

## 2026-11-29 — Smart Profile privacy tools candidate

- Directory Smart Profile Links `0.4.0` now provides owner-only CSV export of at most 24 months of aggregate profile views/taps and an explicit delete-my-activity action.
- Export re-normalizes stored month/count/index data and contains no IP, agent, contact data, URLs, ids, nonces, or affiliate values.
- Deletion targets only `_bds_smart_profile_metrics_v1`; the listing, profile configuration, digital card, account, orders, and audit history remain.
- No external QR renderer, analytics provider, dependency, network call, or cross-platform performance claim was introduced.
- Candidate is locally tested and remains undeployed pending the final standard Rafter scan and Directory staging owner-isolation/mobile acceptance.

## 2026-11-29 — Final release-manifest consolidation

- Added the staged Directory legacy privileged-trigger guard and required official-promotion compatibility hotfix to the production checksum manifest.
- Added the exact-host administrator-only staging storefront helper to the staging checksum manifest.
- Strengthened the checksum contract to require those candidates, the Smart Profile candidate, and the subscription lifecycle helper while rejecting any `bds-000-staging-*` helper from the production manifest.
- No plugin source, live file, customer record, checkout, or provider state changed in this packaging-only batch.

## 2026-11-29 — Fresh public mobile smoke audit

- Social Home at 390px: one visible H1, no horizontal overflow, no broken images, no circular image artifacts, no visible provider branding, and one visible `Ask BrandDad AI` launcher.
- Social Services at 390px: one visible H1, no horizontal overflow, no broken images, one consistent visible navigation set, live CTAs for Business Essentials, Lead Assistant, Social Growth, Local SEO, LinkedIn, Studio plans, and one-time services, with no visible FormWise/gift-card/travel/wallet remnants.
- Live Sales Assistant remains broken: the launcher opens a 337×134 dialog containing only WhatsApp, booking, and email links; no assistant iframe or conversation surface is present.
- Directory Home redirected the isolated in-app browser to `Security Verification`. No CAPTCHA or safety control was bypassed, so this pass did not replace the previously recorded Directory mobile acceptance.
- Audit was read-only: no form, login, chat message, product, cart, payment, order, or account state was submitted or changed.

## 2026-11-30 — Directory StackProtect public-access evidence

- Direct anonymous requests to Directory Home, All Categories, and the Restaurants category returned HTTP 401 while Social Home and Services returned HTTP 200.
- The Directory response is issued before WordPress by StartHost/StackProtect and includes `x-stackprotect-id`, a short-lived `__Host-stackprotect_state` cookie, `x-robots-tag: noindex, nofollow`, and the HTML title `Security Verification`.
- A separate external fetch returned 403 for Directory Home; its cached copy of the Restaurants page shows that the content itself existed previously.
- No challenge, CAPTCHA, browser warning, login, cookie, or security control was bypassed.
- Sent the confirmed `BRANDDAD_STARTHOST_STACKPROTECT_REQUEST.md` request through authenticated StartHost ticket `898665003` at 02:04:28 on 2026-11-30. Ticket read-back contains the exact StackProtect id and bounded request, and the ticket changed to `Awaiting Staff Reply`.
- The request preserves admin/login/checkout/account/form and abusive-traffic protections; it asks only for public Directory routes to stop receiving a blanket 401/noindex response. No billing, DNS, WordPress data, customer account, or Social-site change was authorized or performed.

## 2026-11-30 — Directory anonymous-access recovery recheck

- Performed one bounded read-only anonymous request to each of Directory Home, All Categories, All Listings, and Restaurants after the earlier StackProtect incident.
- All four returned HTTP 200. Their response bodies contained no `Security Verification`, `StackProtect`, or `Checking your browser` challenge marker, and their response headers contained neither `x-stackprotect-id` nor `X-Robots-Tag`.
- Response sizes were 603,142; 1,575,790; 484,715; and 482,960 bytes respectively, showing application pages rather than the prior short challenge response.
- No challenge was bypassed and no cookie, login, form, listing, cart, order, payment, or customer state was created or changed.
- P0-13 is now recovered-but-monitoring. Ticket `898665003` and P0-05 remain open because the provider has not explained the rule change and the independent database/PHP-worker stability evidence is not resolved by four successful requests.

## 2026-11-30 — Directory Concierge blank-iframe repair candidate

- Reproduced the live defect without submitting a message: the correct Directory launcher opens the correct floating dialog, but its only visible iframe has an empty source, empty document, and no content after five seconds.
- Traced the defect to an `about:blank`/deferred iframe in the preserved Directory presentation without a corresponding activation path. The existing live file was not edited or overwritten.
- Verified the published `BrandDad Directory Concierge` agent through the connected organization and verified the stronger existing one-Agent Directory Suite returns HTTP 200 at the owned `ai.branddad.social` URL with the correct title.
- Added Directory-only restore `0.1.0`. It reuses the exact dialog/iframe, pins the Suite URL, grants only clipboard access, adds no second UI, and performs no server request, provider execution, database/customer/listing/commerce write, credential handling, or account action.
- Secure design, focused contract tests, PHP syntax, and manual OWASP web-app review pass. The expanded local regression passes 59 Node contracts, 36 PHP behavior tests, 84 recursive deployment lints, checksum contracts, `git diff --check`, and local secrets review with zero findings. The candidate is checksum-pinned and remains undeployed until the final standard Rafter scan and hosted responsive/network/rollback acceptance.

## 2026-11-30 — Live website-checker/product reconciliation

- The legacy `/product/website-speed-optimization/` URL redirects to the canonical `/product/branddad-smartsites-website-optimizer/` product.
- The live canonical product is `AI Website Improvement Plan`, priced at `$19.99` one time, with a working `Buy AI plan` control and a product image.
- Live scope is accurate: the customer receives a plain-language prioritized AI plan; supported implementation is optional only after a secure website connection and customer approval; hosting upgrades, paid services, custom code, and unsupported work are separately quoted.
- The free checker page no longer displays the old `$149` speed recommendation. Its after-check guidance routes to AI Business Essentials or all Services, and no visible FormWise/provider branding appears.
- Verification was read-only. No checker URL, add-to-cart, checkout, order, or website credential was submitted.

## 2026-11-30 — Expanded Social mobile/navigation acceptance

- Completed a fresh 320/390/430 px matrix across Home, Services, Website Checker, Shop, Business Essentials, Social Growth, Lead Assistant, Local SEO, Done-for-You, and Review Appeal.
- Every sampled route has one visible H1, no horizontal overflow, no broken/circular image artifact, no visible FormWise/provider branding, and no gift-card/travel/wallet subject leakage.
- The Website Checker is not missing navigation: its compact Menu control opens the same six approved destinations without overflow. No duplicate menu implementation was added.
- Existing priced-product actions resolve to the current product/trial/subscription destinations; Done-for-You remains written-scope/contact first. No cart, checkout, form, order, or financial state was submitted.
- Reproduced the remaining Social Sales Assistant defect at 320 px: one launcher and one dialog exist, but the dialog has no iframe/conversation and exposes only manual contact links. The exact fixed-Suite restore remains the pinned release candidate; it was not deployed around the mandatory Rafter gate.
- Re-ran the complete local suite: 49 Node contracts, 25 PHP behavior tests, and 72 deployment PHP lints pass.

## 2026-11-30 — Full Social Shop/product inventory acceptance

- Audited all three Shop pages and every one of the 44 unique linked product-detail pages at a measured 390 px viewport.
- All 47 rendered Shop cards have working media. All 44 linked detail pages load with one H1, no horizontal overflow, no broken image, no redirect drift, and visible product media. No FormWise name, gift-card, travel-stay, or wallet subject leakage was found.
- Preserved the three human specialty services as contact-first and the three genuinely quote-only AI services without inventing prices or enabling checkout.
- Confirmed the Shop count defect precisely: WooCommerce reports 48 results, while 47 render because retired post `53641` is still counted and then hidden by CSS in protected one-shot `0.1.9`. The safe frontend/catalog repair is query-level exclusion of that retired product, not removing the CSS before the query is fixed and not reactivating the old SKU.
- Confirmed a presentation issue rather than a missing-media defect: 19 product pages reuse the same generic `3-1-1.webp` image. Unique on-brand product art remains a Cursor/catalog-content polish item; no live media record was replaced in this read-only pass.
- No cart, checkout, payment, quote, form, account, order, or customer state was changed.

## 2026-11-30 — Retired-product count repair candidate

- Added a Social-only WooCommerce query correction that excludes exact retired post `53641` before product totals and pagination are calculated, while preserving the record for historical orders and leaving administration available.
- The correction uses the configured WordPress home host rather than the request Host, merges with existing positive exclusions, contains no SQL, request input, output rendering, network call, product mutation, checkout, payment, order, or deletion path.
- Focused behavior, the full 49 Node / 26 PHP / 73 deploy-lint regression, checksum verification, local secret review, and the manual OWASP review pass.
- The candidate remains staged and undeployed. Its query surface requires the exact final remote Rafter fast scan, which is quota-blocked at 16/16; paid Plus is not authorized.

## 2026-11-30 — Every linked product navigation/action audit

- Audited all 44 unique linked Social product pages at 390 px. Every page exposes one compact shared Menu containing Services, Get Featured, Account, Contact, and List my business free; one shared footer; one visible H1; no overflow; no broken visible media; no provider branding; and no gift/travel/wallet leakage.
- Confirmed the live quote-first defect without creating a cart or order: six Music products plus Complete AI Starter, Growth, and Pro show a `Buy this service` link that reloads the same product page. It does not open checkout, but the wording is misleading.
- The already-staged exact-slug quote guard is the single approved repair and changes those controls to `Request a written scope`. No overlapping frontend patch was created. Deployment remains tied to the one final standard scan and rollback-safe hosted acceptance.

## 2026-11-30 — Single-scan clean-worktree preflight

- Created an isolated detached worktree so the eventual one standard Rafter scan cannot include the active worktree's three Cursor-owned modifications, screenshots, or rollback artifacts.
- The first clean checkout correctly caught a cross-platform checksum reproducibility flaw before any scan was spent. Two manifest rows had been generated from translated working bytes.
- Corrected the two rows to committed canonical-LF hashes, requested LF in `.gitattributes`, and hardened the checksum contract to normalize only CRLF to LF while rejecting every other byte difference. Deployment instructions now require archives built from committed Git blobs.
- Clean commit `38eed849f883bda2e31e17779a0db7d79a4b2b10` passes 49/49 Node contracts, 26/26 PHP behavior tests, 73/73 deployment PHP lints, release checksums, `git diff --check`, and local `rafter secrets .`; the worktree remains clean.
- No remote fast scan or paid Plus scan was used. `BRANDDAD_FINAL_SECURITY_SCAN_SCOPE.md` remains the exact one-pass procedure after the standard quota resets.

## 2026-11-30 — Hosted subscription storage compatibility repair

- Installed the first scanned billing/trial bundle on isolated Social staging only, after exact-file backup and overwrite confirmation. Production was untouched.
- Hosted AI retry acceptance passed all 14 checks and removed its synthetic fixture state.
- Hosted subscription lifecycle acceptance passed 37 of 41 checks and safely cleaned its synthetic no-gateway orders, subscription, events, schedules, and user history. The four failures all traced to one cause: HPOS was enabled, while the installed WP Swings subscription remained in the plugin's `wps_subscriptions` post store.
- Added one shared bounded resolver that discovers candidates from both Woo and post storage, deduplicates them, and then re-authorizes every id through the WP Swings accessor using exact customer ownership and a fixed status allowlist. Invalid user ids or status filters return no access.
- Trial and paid execution now use the shared resolver. Product, order, seven-day term, paid-through, plan UUID, renewal, cancellation, and provider controls are unchanged.
- The one-time lifecycle helper was advanced to a new report/fixture generation so the corrected code can be exercised without reusing old results.
- Local validation passes 60 Node contract suites, 36 PHP behavior suites, focused PHP syntax, release checksums, and `git diff --check`.
- Exact pushed commit `9118a6327f4e5c86a3e22d6e8b9f84649f8ad866` passed Rafter fast scan `af3b86f8-b836-49e8-9bbd-b671003931f6` with 0 errors. Its remaining 3 warnings and 2 notes are the same five fully traced false positives from the prior final scan.
- Deployed the four revised files to isolated Social staging only after backing up their prior hosted versions. Production remained untouched.
- Normal-TLS hosted verification then passed: staging root HTTP 200, AI retry 14/14 with no error codes, and subscription lifecycle 41/41 with `complete=true` and no error codes. No real gateway, payment, provider execution, customer record, or production record was used.
- The security and no-gateway hosted lifecycle gates are closed for this exact revision. A separately authorized real Stripe test-mode purchase remains required before public paid activation; this result is not evidence of a live charge.

## 2026-11-30 — Hosted Social Sales Assistant staging acceptance

- Installed the scanned Sales Assistant catalog, API, acceptance helper, and fixed-Suite restore on isolated Social staging after preserving the prior hosted files. Production remained untouched.
- The hosted acceptance report returns `complete=true` with 31/31 checks. It covers owned and unowned origins, request-size limits, authoritative catalog grounding, verified checkout destinations, recommendation ranking, provider response shaping, hostile link/HTML stripping, signed-session tamper/expiry/client binding, conversation continuation, rate caps, provider-call counts, fixture cleanup, and no real provider execution.
- The public staging catalog returns HTTP 200 and exactly five approved purchasable offers with authoritative monthly prices: AI Business Essentials `$29.99`, AI Studio Starter `$14.99`, AI Local SEO `$19.99`, AI Lead Assistant `$19.99`, and AI Social Growth `$29.99`. Each links to its staging product page.
- A direct chat request returns fail-closed HTTP 503 `assistant_unavailable` because the isolated staging host intentionally does not contain `BDS_FORMWISE_EXECUTION_KEY`. No FormWise run or credit was spent.
- The fixed-Suite frontend restore is deliberately host-bounded to `branddad.social` and `www.branddad.social`, so it does not activate on the Stack staging hostname. This preserves the reviewed production boundary but means visual iframe acceptance must occur on the production host during the rollback-controlled rollout, not by weakening the host allowlist.

## 2026-11-30 — Live Social Sales Assistant restored

- Added the previously scanned, checksum-pinned restore as the new production MU-plugin `zzzzzzzzzzzz-bds-sales-assistant-restore-mu.php`; no existing production file was overwritten.
- StartHost read-back shows the exact new file at 4.89 KB with normal `644` permissions. Removing this single additive file is the bounded rollback.
- Fresh production DOM acceptance confirms exactly one launcher, one dialog, and one assistant iframe, with no horizontal overflow at the tested desktop viewport.
- Opening the launcher displays the approved white-label `BrandDad AI Sales Assistant` and the exact owned Suite URL `https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034` inside the existing popup. No second floating widget was created.
- A fresh narrow-device render using a 390-CSS-pixel equivalent viewport shows the shared compact Menu, contained hero/cards/buttons, and the single compact AI launcher without clipping or horizontal overflow.
- No FormWise execution, chat message, lead, form, cart, checkout, order, payment, customer record, credential, or provider credit was used during the rollout acceptance.

## 2026-11-30 — Launch repairs and approved brand mark released

- Replaced only the existing Social header logo asset with the owner-approved BrandDad `b` mark from `BDS Clear Logos/8.png`, preserving the established black `BrandDad Social` wordmark and the existing asset URL. The downloaded production asset has SHA-256 `F825A079312E9539811DE7B988025F39D431155204415698B202603449B30089`, exactly matching the prepared replacement.
- Fresh desktop acceptance on Social Home, Services, and a product page plus a 390-pixel mobile render show the correct mark, complete wordmark, compact menu, and no clipping or horizontal overflow.
- Deployed the unchanged, checksum-pinned public SEO integrity, quote-only purchase guard, and retired-product query exclusion to Social. These exact files were already covered by Rafter fast scan `af3b86f8-b836-49e8-9bbd-b671003931f6` with 0 errors; no additional scan credit was consumed.
- Production SEO acceptance now shows exactly one canonical, one meta description, and one visible H1 on Home, Services, and the sampled Done-for-You product. The Shop now reports and renders the same 47 public products across its three pages.
- Quote-first products now expose `Request a written scope` / `Contact BrandDad for a written scope` rather than a purchase control. The approved Engagement Starter/Growth/Pro and US/Worldwide audience upgrades remain purchasable as intended; no product, price, order, payment, subscription, or customer record changed.
- Added the unchanged, scanned Directory Concierge restore to the Directory production MU-plugin directory. A fresh uncached All Categories route opens exactly one existing floating dialog with the approved `BrandDad Directory Concierge` Suite at `https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1`; the embedded page is visible and no second widget was created.
- The Concierge repair changes only the deferred iframe source. Existing 320/375/390/430 containment and navigation evidence remains applicable, and fresh desktop visual/DOM acceptance confirms the populated iframe, correct Directory-only identity, fixed owned origin, and non-overlapping popup. No assistant message or provider credit was used.
- Completed a final bounded availability sweep: all four sampled Social launch routes, Directory All Categories, Directory Events, and the clean Directory homepage returned HTTP 200. One cache-bypassed Directory homepage request repeated the already-documented zero-byte cold timeout, so the StartHost database/PHP-worker stability incident remains the principal live infrastructure blocker and further heavy probing was stopped.

## 2026-11-30 — Obsolete Directory Activation purchase retired

- Audited the live plan journey and found that the older `$6.99` Activation option was still visibly purchasable despite the approved free-basic-listing model.
- Added an exact-host additive guard without overwriting the protected Directory experience, membership, Featured, or revenue modules. The guard changes no product, order, price, entitlement, user, subscription, or historical accounting record.
- Local validation passed 62 Node contracts, 37 PHP behavior suites, all 80 deploy PHP lints, checksum verification, diff checks, and local secret review.
- Exact commit `8ff92c426fcd2db6381d792947668b02c87e97e6` passed Rafter fast scan `e14c6327-c17b-45bf-885d-b0cba65c057d` with 0 errors; the five remaining results are the same previously traced false positives in unchanged files. The new guard produced no finding.
- Installed `010-bds-directory-free-listing-guard-mu.php` as one additive production file. StartHost read-back shows 4.29 KB, permissions `644`, and the exact production path. Removing this one file is the rollback.
- Live visual/DOM acceptance shows no obsolete Activation card, comparison column, text, or purchase link. Anonymous boundary checks prove GET returns 302 and crafted POST returns 303 to `/add-listing/`; Pro and Elite checkout routes remain HTTP 200 with their existing prices. No order, payment, customer, entitlement, or subscription was created or changed.

## 2026-11-29 — Live blocker recheck and Directory device foundation

- Reopened StartHost ticket `898665003` read-only. The latest staff message says only that a developer was asked to investigate; it does not report a StackProtect rule change, scheduler/PHP-mail restoration, whitelist/clean scan, cache repair, or database/PHP-worker root cause. No duplicate support message was sent.
- In an existing signed-in browser, Directory Home, All Categories, and Restaurants rendered the intended location-first flow: location selection precedes business type and listings remain hidden before a location. Because the session was authenticated, this does not close the anonymous StackProtect 401/noindex blocker.
- Reconfirmed Social at a measured 390px viewport: the lead form has a separate mandatory privacy acknowledgment and optional unchecked email-consent control, while the Sales Assistant launcher still exposes only WhatsApp, consultation, and email instead of a conversation surface.
- Added `001-bds-directory-device-router-mu.php` `0.1.0`, an administrator-only private device registry and stable Directory `/t/{opaque-token}/` redirect for future approved NFC/QR items. The token carries no write authority; create/reassign/deactivate require WordPress administrator capability, POST, nonce, request limit, and exact listing validation.
- The staged router uses only enabled published Smart Profiles, supports reassignment/reactivation and lost-device deactivation, stores bounded assignment audit plus 24 months of aggregate taps, and performs no third-party fetch. No supplier, hardware sale, customer checkout, payment, self-service activation, file upload, or QR-rendering dependency was added.
- Secure design and manual OWASP review are recorded in `BRANDDAD_NFC_ROUTER_SECURE_DESIGN.md` and `BRANDDAD_NFC_ROUTER_SECURITY_REVIEW.md`. The candidate is checksum-pinned inside the one final scan set and remains undeployed.
- The exact consolidated working revision passes 49 Node contracts, 27 PHP behavior tests, 74 deployment PHP lints, release checksum verification, `git diff --check`, and local `rafter secrets .`. The secret scanner repeated its known Betterleaks output-version warning and reported no secret.
- Commit `d5e6c7c71b5de6a2c5134f37a396f212aba42e3e` is pushed to `origin/codex/final-backend-20261119`. A detached clean worktree at that commit independently passed the same 49/27/74 preflight, checksum contract, diff check, and local secret scan with `CLEAN=True`; no remote Rafter credit was consumed.

## 2026-11-30 — SEO Intelligence & Indexing Manager release candidate

- Audited the existing WordPress SEO, lifecycle, monitoring, catalog, and provider boundaries and preserved both independent WordPress installs. No shared login, pricing, product, checkout, customer record, or public URL was replaced.
- Added `deploy/013-bds-seo-intelligence-manager-mu.php` `0.1.0`: private per-install URL/link/search-metric/job/audit/editorial stores, incremental discovery, safe same-host technical checks, link graph, verified Search Console opportunity calculations, owner-scoped customer monitoring, recurring schedules, per-site daily budgets, retention, emergency pauses, a two-day news sitemap, and fail-closed official Search Console/IndexNow adapters.
- Added a customer foundation for existing eligible SEO plans only: exact owner checks, current entitlement checks, explicit website-authorization confirmation, five-site ceiling, ten writes per minute, monitor/recommend permission levels, private no-store summaries, and recurring bounded home-page monitoring. It accepts no customer CMS credential and cannot mutate a remote site.
- Added `deploy/bds-000-staging-seo-manager-acceptance-mu.php` `0.1.0`, pinned to the isolated Stackstaging host. It creates and removes one exact-marker `.invalid` fixture and one non-executed job to prove schema, owner isolation, minimized output, unsafe-URL denial, idempotency, and cleanup without calling a provider, gateway, email, or worker.
- Google Search Console property/OAuth, IndexNow key, WarpIndex tier/site coverage, Ranklytics adapter, and consented first-party organic-conversion attribution remain external blockers. Missing connections report not configured; no metric or indexing status is fabricated.
- AI Video remains deferred by the owner. JustAnotherPanel and its service IDs remain untouched.
- Standard Rafter scan `4de24760-f8c9-4271-b8e2-302ed283c318` passed exact commit `e0da8f1a2f62d0102f0266fd5da884accc478280` with zero errors. The one new non-error finding is the deliberate credential-bearing abuse string whose denial is asserted; all other findings were previously traced repository false positives. Hosted staging acceptance is next.

## 2026-11-30 — SEO Intelligence hosted acceptance and production rollout

- Staging exposed two release-integration defects before production: the exact owner-isolation test lacked a fixture-only entitlement filter, and the generated news sitemap body retained WordPress's preexisting 404 status. Version `0.1.1` adds and always removes the exact-marked fixture entitlement during acceptance and explicitly sends HTTP 200 for the generated sitemap; no provider, payment, order, public catalog, price, account, or customer CMS data path changed.
- The corrected revision passed 67 Node contracts, 38 PHP behavior tests excluding the unrelated dirty Cursor-owned customer-hub test, 85 deployment PHP lints, release checksums, and `git diff --check`.
- Standard Rafter scan `1f894f18-bc72-4005-a7a2-2a4c29061fbd` passed exact pushed commit `d051ab9e6624fcbb8e6953bad82f4c8f93171a0d` with zero errors. The only finding in a changed file is the deliberate credential-shaped rejection test; the remaining findings are unchanged, traced repository false positives. Paid Plus was not used.
- Hosted Stackstaging acceptance passed `complete=true` with 14/14 checks and no error codes: exact host, dependencies, private schema, system site, exact fixtures, owner allow, foreign-owner denial, minimized private output, unsafe-URL denial, job idempotency, zero provider call/credential, cleanup, and user restoration. The staging news sitemap returns HTTP 200 XML, the private admin summary returns HTTP 401 anonymously, and the normal staging home remains HTTP 200.
- Deployed only the reviewed core `013-bds-seo-intelligence-manager-mu.php` `0.1.1` to the independent Social and Directory production MU-plugin folders. The staging helper was not deployed to production and no protected existing file was overwritten.
- Production smoke passed: Social Home, Services, Shop, and news sitemap return HTTP 200; Directory Home, All Categories, Search, and news sitemap return HTTP 200; both private admin summary routes return HTTP 401 anonymously. Both sitemap responses have `application/xml` content type and a valid `urlset` root.
- Administrators access the local dashboard at **Tools → BrandDad SEO** on each WordPress install. Provider calls remain fail closed until Search Console OAuth/property, a host-owned IndexNow key, and documented WarpIndex/Ranklytics capabilities are verified. AI Video remains deferred and JustAnotherPanel remains untouched.
- Read-only provider verification found no Search Console website property in the currently signed-in Google profile. WarpIndex reaches its official Google account-choice flow but is not authenticated; no account was selected because that OAuth step could create a new WarpIndex account. No OAuth permission, key, subscription, or provider call was created or changed.

## 2026-11-30 — SEO manager operational controls and live activation

- Advanced the additive SEO core and staging helper to `0.1.2`. Each local dashboard now provides administrator-only, POST-only, nonce-protected controls to discover up to 100 eligible local pages, run at most 10 queued jobs, and pause or resume automation. Requests use a fixed action allowlist, a 2 KiB body limit, and a six-per-minute per-user rate cap.
- Complete local regression passed 67/67 Node contracts, 38/38 applicable PHP behavior tests, 91/91 deploy PHP lints, release/staging checksum verification, `git diff --check`, and local secret review. Canonical-LF hashes are core `30E6D70C25CC06C1AB4EC3807136483F0369A12F5F5AC0A11CA91D42674B1CB3` and helper `EC79B7808CCF196AFD72CCE686EDCD0B6A1D758C4625247D144968F41D73E49B`.
- Exact commit `f2aab36b6048ffc6ed4b736a263d8db6f8aa72e4` passed standard Rafter scan `26cca142-8eca-4beb-a117-473979551fc3` with zero errors. The one SEO-helper warning is the deliberate hostile credential-URL rejection fixture; the remaining findings are unchanged unrelated repository items. Paid Plus was not used.
- Hosted Stackstaging acceptance passed `complete=true` with 15/15 checks and no error codes, including registration of the administrator action hook without invoking it. The exact `0.1.2` core was then deployed independently to both production installs; the staging helper was not deployed to production.
- Live Social activation discovered 103 eligible URLs and completed 10 bounded local checks, leaving 93 queued. Live Directory activation discovered 111 tracked URLs and brought the local checked count to 11; its dashboard reported eight completed and 527 pending jobs after the bounded batch. Both dashboards remain active and label provider readiness honestly.
- Final public smoke passed on Social Home, Services, Shop, the dedicated `/branddad-news-sitemap.xml`, and the core sitemap; Directory Home, All Categories, Search, the dedicated news sitemap, and the core sitemap also returned HTTP 200. Both private administrator summary routes return HTTP 401 anonymously. No paid provider, gateway, order, customer record, or provider quota was touched.

## 2026-11-30 — Directory performance protection

- A bounded live timing sample confirmed the Directory remains host-bound: Home initially returned in 1.48 seconds, All Categories in 2.00 seconds, and a Playa del Carmen Food & Beverage result in 4.46 seconds, with backend time-to-first-byte dominating. All Categories alone delivers about 1.54 MB of HTML and declares 108 scripts, 38 stylesheets, 61 inline style blocks, and 69 inline script blocks. Cloudflare reports `DYNAMIC` rather than an edge-cache hit.
- Paused only the Directory SEO automation through its reviewed administrator control. The dashboard now shows `SEO automation is paused` and exposes `Resume automation`; Social SEO remains active, all discovered Directory inventory/history is preserved, and no queued job, provider, customer, listing, order, or public page was deleted or changed.
- A two-request post-pause smoke still returned HTTP 200 but reproduced the independent incident: Directory Home had 18.26-second TTFB / 20.98-second total and the location-scoped search had 4.84-second TTFB / 5.14-second total. This proves the SEO queue was not the root cause. The existing full Directory OPcache/interned-string buffers, unusually large MU/plugin load, dynamic cache status, and unresolved StartHost database/PHP-worker telemetry remain the responsible performance blockers.

## 2026-11-30 — Independent provider and release-readiness closeout

- Reverified the five Directory release candidates against exact final Rafter commit `e2b669009d546c0b602ce2814293c03e8918b8bf`. Free RSVP, external ticket CTA, device router, local control plane, and Smart Profile files are byte-for-byte unchanged from that zero-error scan, so no additional scan credit was consumed.
- Re-ran focused PHP behavior tests for all five candidates, Node contracts for RSVP, external ticketing, QR, and control-plane behavior, and PHP lint for every file; all passed. The candidates remain undeployed because Directory has no isolated Directorist staging target and production is still host-bound and overloaded. Installing extra disabled MU plugins on slow production would add risk without runtime proof.
- Rechecked the live FormWise API page. It explicitly states organization keys are org-wide and one key works across every endpoint and portal; the creation form offers only a key name and optional knowledgebase restriction. Existing keys visibly include edit access and End users. No key was created, revealed, revoked, or rotated.
- Ran one bounded published Website Improvement Planner execution using synthetic/measured Directory performance facts. It returned a usable, appropriately cautious work order. This proves current FormWise execution availability, but not WordPress paid entitlement, metering, deduction, or owner-isolated result delivery.
- Completed a read-only Make account audit. All eight active BrandDad scenarios have zero stored incomplete runs. The four Facebook/Instagram reply lanes each passed a real run; both Facebook publishing lanes, daily group drafts, and the protected LinkedIn workflow have successful runtime evidence. LinkedIn has five successes after its older setup errors, including a 2026-11-30 success. Retired lead-capture bots and Video Autopost remain inactive.
