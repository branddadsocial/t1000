# BrandDad Cursor handoff

## Live assistant embed contracts — 2026-11-21

- BrandDad Social public assistant iframe source: `https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034`. Its FormWise Suite is restricted to `https://branddad.social`; do not replace it with a `builder.formwise.ai/tools/...` Agent URL.
- BrandDad Directory public Concierge iframe source: `https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1`. Its FormWise Suite is restricted to `https://directory.branddad.social`; do not reuse the Social assistant or a superseded Directory Agent URL.
- Keep session context off, preserve the existing iframe sandbox/referrer policy/escaping, and do not request camera or microphone permissions. Treat Suite URLs as presentation endpoints, not authentication or customer-entitlement controls.
- Live host versions after migration: Social Sales Assistant MU plugin `0.4.2`; Directory Experience `0.68.15`.
- Response-integrity recovery is complete: the live Directory plugin starts with valid PHP again, WordPress REST JSON parses normally, and Home/categories/restaurants/events/jobs/add-listing surfaces return full HTML. Treat any raw Suite URL before HTML/JSON as a deployment failure, not an intended redirect or link policy.

## Admin contribution reporting

The backend now includes `deploy/bds-provider-cost-ledger-mu.php` for Social. Cursor may render `GET /wp-json/branddad/v1/admin/finance/contribution?period=YYYY-MM` only inside a `manage_woocommerce` administration surface. Preserve the response labels: this is recorded contribution from confirmed revenue and verified stored variable costs, not final profit. Do not infer missing provider costs or show a green margin as complete when `cost_coverage_state` is `partial_unless_reconciled` or `no_verified_costs`.

Provider adapters must record costs server-side through the documented internal function/action; no browser form should call a cost-write route because none exists.

Updated: 2026-11-20

## Do not rebuild

- Public Social homepage/services conversion surfaces, checkout interface, account/studio pages, Directory discovery/frontends, free-listing UI, Featured display/rotation, and customer dashboard presentation remain Cursor-owned.
- Keep the current public pricing and existing-customer exceptions. Do not flatten Directory Pro variants or activate quote-only products.

## New backend interfaces available for integration

- AI Website Improvement Plan: the exact Social product slug is `website-speed-optimization`, price `$19.99` one time, with customer workspace `/my-account/website-plan/`. One paid order line grants one `website_plan` job. Link paid customers to that account endpoint; do not embed FormWise branding or request passwords. The optional implementation request is intent only until a separately approved secure site connection and change adapter exist.

- Tool picker: `GET /wp-json/branddad/v1/ai/tools`.
- Start AI job: `POST /wp-json/branddad/v1/ai/jobs` with REST nonce and `Idempotency-Key`.
- Poll AI job: `GET /wp-json/branddad/v1/ai/jobs/{id}`.
- Deterministic sales offers: `GET /wp-json/branddad/v1/sales/catalog`.
- Public assistant: `POST /wp-json/branddad/v1/sales/chat`; render `offers[].url`, never infer a link from `reply`.
- Public lead capture: `POST /wp-json/branddad/v1/sales/leads`. Send `email`, bounded `business_type`/`primary_need`, allowlisted `source`, mandatory `privacy_ack=true`, and optional `email_consent=true`. Privacy acceptance and email marketing consent must be separate; do not preselect email consent. A signed-in user must submit the account email. If `email_confirmation_required` is true, do not claim a confirmation was sent; ask the customer to verify/sign in and explicitly opt in again. Render only the server recommendation/link returned.
- Admin lead list: `GET /wp-json/branddad/v1/admin/leads?page=1&stage=interested`; requires `manage_woocommerce`. Do not expose this response on a customer dashboard.
- Website monitor state: `GET /wp-json/branddad/v1/monitor/site`. Configure with `POST` body `{ "enabled": true, "authorization_confirmed": true }`; the displayed destination must be the stored onboarding URL and the checkbox must clearly say the customer owns, manages, or has permission to monitor it. Do not add a separate arbitrary URL field.
- Manual monitor run: `POST /wp-json/branddad/v1/monitor/site/check`; show 429 as “already requested this hour,” 422 as “add/authorize your website,” and `needs_reconnect` after the onboarding URL changes. Do not promise alerts until the sender adapter is verified.
- Inquiry form control: `GET/POST /wp-json/branddad/v1/inquiries/form`. Use the returned opaque reference in a BrandDad-hosted public form; do not treat it as an account secret or expose the private inbox.
- Public inquiry submit: `POST /wp-json/branddad/v1/inquiries/submit` with a new 16–64 character `Idempotency-Key` per submission (reuse it only for an exact retry), the documented honeypot, privacy acknowledgment, separate contact consent, bounded contact fields/message, and form reference. Do not claim the business was notified until a notification adapter is verified.
- Customer inbox: `GET /wp-json/branddad/v1/inquiries?page=1&status=new`; update with `POST /wp-json/branddad/v1/inquiries/{id}` and the current `version`. On 409 reload; another customer's id intentionally looks like 404.
- Onboarding state: `GET /wp-json/branddad/v1/onboarding`.
- Save onboarding: `POST /wp-json/branddad/v1/onboarding` with the returned `version` and a `profile` object. On 409, reload before resubmitting.
- Trial state: `GET /wp-json/branddad/v1/trial`; do not calculate trial dates in JavaScript.
- Business Essentials product identity is exactly `ai-business-essentials`. Use that slug for product links and checkout presentation; do not use the obsolete/nonexistent `branddad-ai-business-essentials` alias.
- Unified customer state: `GET /wp-json/branddad/v1/account/status`.
- Monthly evidence report: `GET /wp-json/branddad/v1/reports/value?period=YYYY-MM`.
- Admin lifecycle aggregate: `GET /wp-json/branddad/v1/admin/analytics/summary?period=YYYY-MM`; requires `manage_woocommerce`. Present its gross/refund/net fields as confirmed transaction events, never as MRR, profit, or settled cash.
- Cross-site button: call `bds_account_link_form( 'directory.branddad.social', '/account-hub/' )` on Social, and the inverse host on Directory. The form appears only for signed-in users after the shared secret is configured and source email ownership is verified.
- Directory membership bridge `0.2.0` now renders the classic-checkout Business Essentials choice itself. Do not add a duplicate Cursor checkbox. It is optional and unchecked, submits `bds_directory_membership_consent=yes`, adds no charge or marketing permission, and creates/reuses only a private Directory account after activation; listing creation remains a separate customer action. If Cursor replaces checkout with Woo Blocks, treat that as a separate integration requiring equivalent default-off consent and hosted acceptance.
- For each Featured product link, preserve the selected claimed listing as `?listing={id}` (or hidden `_bds_feat_listing_id`). Add the `bds_featured_listing_geo` filter returning the listing's real ISO-3166 alpha-2 country and, for Local/Regional, real latitude/longitude. Do not infer geography from the purchaser's billing address.
- Remove the obsolete $6.99 activation requirement and related new-customer copy from the basic Directory registration/listing/claim flow. Free basic access must not pass through a paid product. Preserve historical orders, existing customer agreements, and paid benefits; this is not authorization to delete or rewrite old accounting records.

## Expected frontend states

- AI jobs: pending, running, awaiting_customer_approval, completed, completed_metering_review, failed, cancelled.
- Show `credit_cost` before submission.
- Treat 403 as an upgrade/sign-in state, 429 as allowance exhausted, 503 as temporarily unavailable, and 409 as retry/poll the existing request.
- Do not show provider names, provider UUIDs, raw error bodies, or provider conversation ids.
- Do not claim a website audit is automatic: the currently connected website tool is an improvement plan based on customer-supplied observations.
- Do not claim social, WhatsApp, SEO, or video publishing until those adapters have separate production evidence.

## Required deployment configuration

- `BDS_FORMWISE_PROVISIONING_KEY` (existing server-only provisioning key).
- `BDS_FORMWISE_EXECUTION_KEY` (separate least-privilege execution key).
- `BDS_AI_ENTITLEMENTS_ENABLED` only during/after lifecycle acceptance.
- `BDS_ACCOUNT_LINK_SECRET` identical on both hosts, 32+ random bytes, outside Git.
- `BDS_SALES_ASSISTANT_ENABLED` remains false until abuse/cost test passes.
- Optional `BDS_SALES_ASSISTANT_DAILY_LIMIT` (default 100 provider calls/day).
- `BDS_FOLLOWUP_ENABLED` remains false until sender/domain/staging approval.
- `BDS_FOLLOWUP_FROM_EMAIL` must be a verified BrandDad-domain sender.
- `BDS_LEAD_CAPTURE_ENABLED` remains false until the public form/privacy copy and staging security/retention tests pass.
- Optional `BDS_LEAD_CAPTURE_DAILY_LIMIT` (bounded to 100–10,000; default 2,000) and `BDS_LEAD_RETENTION_DAYS` (bounded to 30–365; default 180).
- `BDS_WEBSITE_MONITORING_ENABLED` remains false until a real-host DNS/queue/fetch acceptance test passes.
- `BDS_CUSTOMER_INQUIRIES_ENABLED` remains false until hosted-form, isolation, consent, spam/rate, retention, and report acceptance passes. Optional `BDS_CUSTOMER_INQUIRIES_DAILY_LIMIT` is bounded to 100–10,000 (default 2,000); `BDS_CUSTOMER_INQUIRY_RETENTION_DAYS` is bounded to 90–730 (default 365).

## Required email-verification bridge

The account-link plugin fails closed. On each host, the existing verified-email workflow must return true only after it has proved ownership:

```php
add_filter( 'bds_account_link_email_verified', function ( $verified, $user ) {
	return 'yes' === get_user_meta( $user->ID, '_your_verified_email_meta', true );
}, 10, 2 );
```

Replace the example meta key with the authoritative key from the existing registration system. Do not return true merely because an email string exists on the WordPress user.

Use that same authoritative proof for lead consent; it must fail closed:

```php
add_filter( 'bds_lead_email_verified', function ( $verified, $user ) {
	return 'yes' === get_user_meta( $user->ID, '_your_verified_email_meta', true );
}, 10, 2 );
```

Do not auto-activate an earlier anonymous consent request after a later registration. Once verified, show the optional consent again and resubmit only if the customer selects it.

## Files to deploy together after staging

- `deploy/bds-ai-subscriptions-mu.php`
- `deploy/bds-directory-free-ai-mu.php` on Directory
- `deploy/bds-ai-execution-mu.php`
- `deploy/bds-ai-trial-mu.php` on Social.
- `deploy/bds-customer-status-api-mu.php` on each customer-dashboard host.
- `deploy/bds-directory-membership-bridge-mu.php` on both hosts; it self-restricts sender/receiver behavior by exact host.
- `deploy/bds-featured-billing-adapter-mu.php` on Directory together with Cursor's Featured MU. It removes the older paid activation hooks and replaces them with ownership-, subscription-, geography-, renewal-, failure-, cancellation-, and refund-aware lifecycle handling.
- `deploy/bds-account-link-mu.php` on both hosts
- `deploy/bds-sales-assistant-api-mu.php` on Social
- `deploy/bds-onboarding-api-mu.php` on each dashboard host that exposes onboarding.
- `deploy/bds-consent-followup-worker-mu.php` only beside Cursor's existing consent plugin and only after mail acceptance testing.
- `deploy/bds-lifecycle-events-mu.php` on Social with the subscription/trial/execution/onboarding plugins; install on Directory too only if that host is expected to record local registration/link events. It stores private allowlisted events and exposes only the admin aggregate.
- `deploy/bds-sales-lead-pipeline-mu.php` on Social beside the catalog, trial/subscription, onboarding, lifecycle, and follow-up plugins. Deploy disabled first; enable capture only after Cursor's privacy/consent form and staging acceptance.
- `deploy/bds-website-monitoring-mu.php` on Social beside subscriptions, onboarding, customer status, and lifecycle. Deploy disabled first; enable only after real-host staging acceptance.
- `deploy/bds-customer-inquiries-mu.php` on Social beside subscriptions, customer status, and lifecycle. Deploy disabled first; enable only after the hosted form and tenant-isolation staging acceptance.

Do not deploy this branch over newer Cursor public-page files. Merge only the backend files and documented helper calls.

## 2026-11-20 Airbnb one-review product handoff

- Offer: **Airbnb Review Appeal Assistant — One Review**, proposed **$9.99 one time**.
- This is separate from the $9.99/month Review Assistant. Do not present it as a subscription or done-for-you submission service.
- Product slug: `branddad-ai-review-dispute-assistant` (existing Woo product id observed as 53640; resolve by slug in code rather than hard-coding the id).
- AI job tool: `airbnb_review_appeal` through `POST /wp-json/branddad/v1/ai/jobs`, then poll the returned customer-owned job URL.
- Use the exact request contract in `BRANDDAD_SHARED_API_CONTRACTS.md`. Generate a new 16–64 character idempotency key for a new case and reuse it only for a retry of the exact same body.
- The backend fixes Airbnb and derives the paid order/line entitlement. Never ask the browser for an order id, product id, provider id, flow id, or customer id.
- UI must require login, show a redaction warning, require the authorization affirmation, escape the returned plain text, and repeat that Airbnb makes the final decision.
- The service page copy in backend launch source has been rewritten around “one review, one payment, one guided appeal.” Merge the copy into Cursor's newer public-page version rather than overwriting it.
- Checkout remains fail-closed until hosted staging proves payment, entitlement, one usable result, second-case denial, failed-run release, and refund denial. After that acceptance, set the exact Woo simple/virtual product to $9.99, sold individually, update the catalog launch state, and verify cart/checkout/result on mobile and desktop.
- The three backend/public-copy modules were deployed to production on 2026-11-20. Live smoke proves the new Services copy, staged product copy, and authenticated AI route are active. Cursor should treat the service as visible but not yet purchasable; do not add an active checkout CTA until the remaining acceptance gate closes.
# 2026-11-20 public audit-page presentation note

- The free website-audit page is clean at 320px, 390px, and 430px: no horizontal overflow remains, and the 390px content audit found no old pricing, provider branding, or green primary CTA.
- The small EN/ES switch is still visible. The user previously requested removing translator clutter, while the current master requirements preserve multilingual support. Keep translation behavior but confirm whether the compact switch should remain or be visually relocated; do not restore a floating translator widget.
- No frontend change was made in this Codex batch.

## 2026-11-20 Directory homepage accessibility/legacy-DOM cleanup

- At a measured 390px viewport, Social Home, Services, Business Essentials, the website-audit page, and the Directory claim page each expose one visible H1. Their visible images have `alt` attributes, and the visible form controls sampled have associated labels/ARIA naming.
- Directory Home contains an H1 (`Find a business. See what it offers. Contact it.`), but it is inside a zero-size legacy block at 390px. The current visible page begins with `Start With Your Location` as an H2. Promote the current visible hero/area heading to the single visible H1, or otherwise expose one meaningful visible H1 without duplicating headings.
- The zero-size legacy DOM still contains older homepage sections, including `Brand gift cards under face value`, even though that section is not visible. Remove the legacy gift-card/homepage block from the public DOM while preserving any legitimate backend records and secondary access, as required by the master prompt.
- Do not re-enable the hidden legacy sections merely to expose their H1. Remove/consolidate the obsolete markup and keep the current local-first visible journey.

## 2026-11-20 CTA color-contrast follow-up

- Computed mobile styles show no blue-on-blue or dark-on-dark key CTA combination. Directory primary buttons and the Concierge use white on `#0668D8`, which measures approximately 5.28:1 and passes the 4.5:1 WCAG AA normal-text threshold.
- Social `.bdai-button` and `.bds-rev-button` use 16px/800 white text on `#0878ED`, which measures approximately 4.27:1 and misses that threshold. The light, ghost, and navy variants pass comfortably.
- Use the existing Directory blue `#0668D8` (or another approved BrandDad blue at 4.5:1 or better) for the Social primary CTA background. Preserve white text and the current light-on-dark rule. Recheck default, hover, focus, active, and disabled states after the frontend change.

## 2026-11-20 local source fixes ready for deployment review

- The contrast correction is implemented locally in the existing dirty `branddad-cursor-revenue` worktree: launch pages `0.5.24`, revenue sections `0.2.21`, customer surfaces `0.2.5`, Directory Featured `0.2.13`, and the local Codex bridge `0.1.1` use `#0668D8`. The focused source/test suite passes. Do not overwrite unrelated uncommitted Cursor work when selecting these changes.
- The Directory H1 repair is implemented locally in `branddad-seoestore/deploy/bds-directory-qa-repair-mu.php` `1.0.20`. It keeps `#bdd-title` as the preferred H1, demotes the retired WhatsApp heading, and hides only the retired wrapper when that wrapper does not contain the current hero. The Directory behavior contract passes.
- The existing gift-slider source already fails closed outside `/gift-card-marketplace/`; after deploying the corrected QA repair and current front-compose sources, purge the generated Directory HTML cache so stale hidden homepage gift markup cannot remain in public DOM.
- These changes are locally verified, not deployed. After deployment, verify one visible H1, zero legacy gift-homepage text, one Concierge launcher, white-on-`#0668D8` primary actions, focus/hover/active states, and no overflow at 320/390/430px before closing the frontend gates.
## 2026-11-20 Airbnb one-case acceptance update

- The hosted staging order/entitlement/execution gate is now green: report `0.2.0` passed 26/26 with zero errors. The public production product must still remain staged because Rafter's required remote fast scan is quota-blocked and a real payment/refund lifecycle is untested.
- The published FormWise review-dispute flow was executed once with synthetic Airbnb facts and returned a useful bounded result. The staging WordPress test used an exact-flow-URL synthetic transport fixture, so no provider credential was copied into staging.
- Frontend behavior remains unchanged: do not expose an active Add to Cart/Buy CTA yet. Continue showing the one-time `$9.99` staged-service explanation and login/result ownership requirements.
- When the remaining gates clear, the UI may call `POST /wp-json/branddad/v1/ai/jobs` with tool `airbnb_review_appeal`, a fresh idempotency key, the documented six inputs, and no browser-supplied order/product/provider identifiers.
- Cursor's current public-page source was preserved and reconciled. Production now runs `bds-ai-launch-pages-mu.php` `0.5.26`, including the exact-product final-HTML metadata repair required because the site's metadata layer reads the old stored excerpt before Woo's visible-copy filter. Post-upload live acceptance passed. Continue from the full current Cursor file; do not deploy the older Codex launch-page variant or mutate the product database solely for this description.
## 2026-11-27 assisted submission service contract

- New additive MU plugin: `deploy/bds-assisted-submission-services-mu.php`.
- Public product names and prices: Airbnb Review Appeal — One Assisted Submission ($9.99 one time), IMDb Submission Service — One Contribution ($29.99 one time), Billboard Vendor Submission — One Inquiry ($49.99 one time), and Press Release Submission — One Submission Round ($39.99 one time).
- Do not restore “copy/send it yourself” positioning. IMDb, billboard vendor, and press are one bounded BrandDad submission after customer approval. Airbnb is customer-assisted: the eligible customer stays signed in and performs the final submit action.
- Woo order items expose only private fulfillment metadata: `_bds_submission_service_slug`, `_bds_submission_mode`, `_bds_submission_status`, `_bds_customer_approval_required`, and `_bds_external_fee_included`. Do not let frontend input set these fields.
- Do not add automatic external submission calls until a destination-specific connector has verified authorization, idempotency, customer approval, retry safety, and cost controls. Paid wire fees, billboard inventory, and other third-party spend require separate approval.

## 2026-11-28 staged Shop purchase-path repair

- Do not redesign or replace the three human specialty products with their lower-cost AI packs. Times Square inventory, IMDb profile approval/submission, and press distribution remain separate human services; their product records are IDs `49750`, `50083`, and `49746` with their existing original slugs.
- The additive candidate is `deploy/00-bds-shop-path-integrity-mu.php`; its early filename intentionally creates the outer output buffer that corrects the protected one-shot buffer after inner buffers finish. It does not replace the protected one-shot file.
- The companion quote guard is `deploy/zzzzzz-bds-dfy-quote-guard-mu.php` `0.1.3`, and the paid staff-task boundary is `deploy/bds-assisted-submission-services-mu.php` `0.3.0`. The latter covers 17 exact catalog products, creates one private task only after confirmed payment, and adds an idempotent stop/review note for cancelled or fully refunded orders. Do not expose its private intake instructions in customer-facing UI.
- All three are staged only. Do not deploy, duplicate, or rebuild them until the exact revision passes the required Rafter fast scan. The current quota is 16/16.

## 2026-11-27 Done-for-You official promotion contract

- Public plans are $399 Complete Management, $449 Promotion Starter, $499 Promotion Growth, and $599 Promotion Pro. The promotion tiers include 4, 8, and 12 managed promotion slots respectively; all plans keep 20 approved content posts evenly spaced through the service month.
- Do not restore BDS Network, supplier-panel, purchased-engagement, saves/reposts/followers, or US/Worldwide package wording. Do not expose supplier ids or create a panel-order API.
- Optional promotion may use only an authorized supported official platform or a documented, customer-approved creator campaign. Advertising spend, creator fees, and platform charges are separate from the BrandDad management fee.
- Frontends must show organic and paid results separately and must not imply guaranteed placement, reach, followers, leads, or sales.
- The current catalog is qualification-only/fail-closed. A future execution UI must collect explicit platform, audience, creative, schedule, and separate-budget approval before any promotion can run.
- `deploy/zzzzz-bds-dfy-official-promotion-hotfix-mu.php` is intentionally additive: StartHost continued executing the cached `1.1.0` overlay after its file was replaced, while canonical frontend `1.0.14` was active. The hotfix removes that legacy callback and calls the canonical renderer. Keep it until the host opcode cache is safely recycled and the stale overlay can be retired through a controlled deployment.

## 2026-11-28 Social Sales Assistant restore candidate

- Production currently renders unrelated review-appeal copy inside the existing Sales Assistant dialog body, then hides that body through frontend-polish CSS. The launcher and dialog shell are not missing and must not be duplicated.
- Candidate: `deploy/zzzzzzzzzzzz-bds-sales-assistant-restore-mu.php` `0.1.0`.
- It targets only `#bds-sales-preview-dialog #bds-formwise-sales` on BrandDad Social and restores the approved white-label Suite `https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034` with the reviewed sandbox/referrer policy.

## 2026-11-30 Directory Concierge restore candidate

- Production now opens the correct `#bdd-ai-dialog`, but its only deferred iframe remains blank: no source, `srcdoc`, or document content after five seconds.
- Candidate: `deploy/zzzzzzzzzzzzzz-bds-directory-concierge-restore-mu.php` `0.1.0`.
- It targets only the existing `#bdd-ai-dialog` deferred Concierge iframe on the Directory and pins the existing white-label one-Agent Suite `https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1`.
- Do not add a new launcher, dialog, iframe, provider name, or alternate assistant. The candidate remains undeployed until the final scan and hosted responsive/network/rollback acceptance.
- Do not rebuild the popup, create another floating icon, expose provider branding, alter the review-appeal product, or touch checkout/order logic.
- Local tests pass, but deployment is blocked until the exact revision passes the mandatory remote Rafter fast review. Current quota: 16/16; paid Plus not authorized.

## 2026-11-28 Directory privileged-trigger backend note

- Exact live-source capture confirmed that the old multi-city importer and Directory seed MU files both retain public shared-token GET paths that assign WordPress user ID 1 before privileged writes.
- Backend guard `deploy/00-bds-directory-import-retirement-guard-mu.php` `0.2.0` is staged and locally verified to return a constant cache-disabled HTTP 410 for either exact key before the legacy callbacks. It is not deployed and must remain out of Cursor frontend bundles.
- No frontend should link to, submit, document, preserve, or test the legacy `bds_mc_leads` or `bds_seed` query paths. Any future import/seed tool needs a separately reviewed authenticated, nonce-protected, bounded admin workflow.
- Deployment remains blocked until the mandatory final Rafter fast scan reviews the exact stable release revision; quota is still 16/16. Do not bypass this by editing protected live files or invoking the legacy URLs.

## 2026-11-29 billing portal and paid-through handoff

- Production read-only evidence shows the installed subscription endpoint is `/my-account/wps_subscriptions/`; `/my-account/subscriptions/` is a 404. Native `/my-account/orders/` and `/my-account/payment-methods/` work.
- Customer Status API `0.3.1` now returns `billing_url`, `orders_url`, and `payment_methods_url` from WooCommerce. Consume these values instead of hardcoding endpoints.
- The custom Account Hub purchase cards currently link every order to `/my-account/view-order/` without an order id. Native Woo order links contain the id and work. Cursor owns this frontend defect: bind each card to its customer-owned native order URL; do not expose another customer's id or accept a browser-supplied owner.
- AI subscription lifecycle `0.5.2` preserves a cancelled customer's FormWise tier only until the future paid-through boundary copied from WP Swings after a verified paid order. On-hold, paused, expired, failed-renewal, and missing-boundary cases still fail closed.
- Do not add a custom cancel or payment-method mutation endpoint. Keep native Woo/WP Swings nonce-protected actions. Hosted acceptance and the mandatory final Rafter fast scan remain required before deployment.

## 2026-11-29 Smart Profile analytics privacy controls and owner media kit

- Directory Smart Profile Links `0.7.0` adds authenticated owner-only forms to download the selected listing's aggregate 24-month profile activity as CSV, delete only that aggregate metrics key, or open a no-cache print-ready media kit for the exact listing.
- The UI copy explicitly says views/taps are observed activity, not unique people, leads, customers, or sales. Do not relabel them as business outcomes.
- Export/deletion use native `admin-post.php`, exact listing-bound nonces, and the existing `edit_post` capability boundary. Do not replace them with browser-supplied owner ids or a public REST mutation.
- Deletion preserves the Directorist listing, slug, profile configuration, vCard, account, affiliate attribution, orders, subscriptions, and bounded audit history.
- The media kit contains approved public listing facts, bounded aggregate Directory views/taps, and—only when the staged analytics core supplies them—individually consented official-API platform metrics kept separate by provider. It has no email, private phone, order, token, IP, user-agent, or third-party renderer. QR is generated locally from the canonical Directory URL; do not add a third-party QR endpoint.

## 2026-11-29 staged social analytics core handoff

- Backend candidate: `deploy/002-bds-directory-social-analytics-mu.php` `0.1.0`. It defaults off and intentionally has no invented provider adapter.
- Do not display a working social `Connect` button until the selected official provider adapter and callback route exist and pass real OAuth acceptance. Disabled/unavailable states must say the connection is not available, not simulate success.
- Customer connection and metric views consume the authenticated routes documented in `BRANDDAD_SHARED_API_CONTRACTS.md`. Never accept or render access tokens, refresh tokens, provider external ids, encryption material, or raw provider errors.
- Privacy UI must expose collection, public display, and personalized-recommendation consent separately. Public metric checkboxes are individually controlled; all public/recommendation choices default off.
- Disconnect and Delete are different actions. Disconnect stops collection and removes local credentials. Delete additionally removes stored metric history after exact confirmation.
- Smart Profile/media-kit frontend may show only `bds_social_public_metrics_for_listing()` output. Keep platforms separate, show the last successful update, omit unavailable metrics, and never combine follower counts as unique people.
- Required production configuration is a dedicated random 32-byte base64 `BDS_SOCIAL_TOKEN_KEY_B64` outside Git plus provider-specific official OAuth credentials. Do not reuse `BDS_ACCOUNT_LINK_SECRET`, WordPress salts, Stripe, or FormWise credentials.

## 2026-11-30 final Social mobile and priced-product CTA handoff

- Fresh 320/390/430 px acceptance passed on Home, Services, Website Checker, Shop, Business Essentials, Social Growth, Lead Assistant, Local SEO, Done-for-You, and Review Appeal: one visible H1, no horizontal overflow, no broken/circular images, and no visible FormWise/gift-card/travel/wallet remnants.
- The Website Checker does share the approved navigation. On mobile its visible `Menu` summary opens Services, Get Featured, Account, Contact, List my business free, and AI Business Essentials without overflow. Do not add a second menu.
- AI Local SEO still exposes `Talk before buying` inside the shared service-detail policy links even though it is a fixed-price subscription with a working `Subscribe monthly` path. The approved frontend rule is to remove consultation CTAs from ordinary priced products while retaining them on human/quote-first Instagram Story Boost, creator/influencer work, and the global footer.
- Cursor owns this public-page correction. Reconcile it in the current shared service-detail renderer without overwriting protected catalog/launch modules, removing refund/terms links, changing the $19.99 price, altering checkout, or affecting the explicit human-service exceptions.
- The live Sales Assistant regression remains separate: one launcher/dialog exists, but no iframe/conversation body is visible. Use the already-reviewed fixed-Suite restore candidate after its mandatory security gate; do not rebuild the popup or create another floating control.

## 2026-11-29 staged creator discovery handoff

- Backend candidate: `deploy/003-bds-directory-creator-discovery-mu.php` `0.1.0`; default off and not production-live.
- Use the documented owner GET/update/delete routes for a creator-profile panel inside the existing listing dashboard. Do not build a separate creator account or listing form.
- Use public `GET /wp-json/branddad/v1/creators` for a responsive discovery page with location, niche, language, and collaboration filters. Keep page size at or below 24 and preserve location-first Directory behavior.
- Public cards may show listing image/name, bio, availability, “starting at” price, approved portfolio links, and separately reported consented platform metrics. Omit missing metrics; never combine follower counts as unique people.
- Link contact to the existing listing/Smart Profile inquiry path. Render external portfolio links with `rel="noopener noreferrer"`.
- Featured presentation must consume the existing entitlement output only. Do not invent a creator fee, checkout, subscription, payout, or placement system.
- Before enabling the flag, complete owner A/B, administrator, anonymous, opt-in/out, stale update, deletion, filter/pagination, empty state, 320/375/390/430/768/1024 responsive, accessibility, and rollback acceptance.

## 2026-11-30 staged AI retry-policy and local control-plane handoff

- Backend candidates: `deploy/004-bds-local-control-plane-mu.php` `0.1.1` and `deploy/bds-ai-execution-mu.php` `0.3.4`, installed on the appropriate local WordPress site only after the release gate.
- Build one administrator-only view per site against local `GET /wp-json/branddad/v1/admin/control-plane`; do not make the browser assume one site's login authorizes the other.
- Submit partial pause changes with the returned `revision` to the same local route using PUT/PATCH and the WordPress REST nonce. On 409, refresh; never silently overwrite another administrator.
- Describe these as emergency pauses for new work/visibility. They cannot enable missing credentials, providers, permissions, consent, entitlements, or flags.
- Do not add a generic Retry button. Each owner-scoped AI job now returns `retry.disposition`: `wait`, `none`, `new_request_after_fix`, `new_request_after_backoff`, `resolve_payment`, or `manual_review`, plus a numeric `retry_after`. A new-request action is permitted only for the two explicit resubmission dispositions; payment, network uncertainty, ambiguous provider outcomes, and metering review must never trigger an automatic replay.
- Never display a secret value, customer record, AI input/output, provider body, or administrator user ID from audit storage. The present API does not return those fields.
- Before UI release, test local administrator, shop manager, customer, anonymous, missing/invalid nonce, 8 KB boundary, stale revision, simultaneous writers, all pause/resume states, 320/390/430 mobile, keyboard access, and rollback on both hosts.
- Staging-only acceptance candidate: `deploy/bds-000-staging-ai-retry-acceptance-mu.php` `0.1.0`. After the final scan, upload it only to the isolated Social staging host alongside AI execution `0.3.4`; record its boolean report at `/wp-json/branddad/v1/staging/ai-retry-acceptance`, verify fixture cleanup, then remove it. Never install it on production.

## 2026-11-29 staged AI Video Jobs handoff

- Backend candidate: `deploy/005-bds-ai-video-jobs-mu.php` `0.1.0`; default off, undeployed, and not connected to a renderer.
- Do not expose a customer creation form or checkout yet. The provider, usage reservation, callback, deliverable, rights, cost, retention, and real sandbox gates are still open.
- When those gates pass, use the documented POST/list/single-job contracts. Keep the server allowlists exact and send a fresh idempotency key per intentional request.
- Never add provider/model/cost selectors, credentials, raw responses, signed delivery URLs, or upload fields to the current contract.
- Label `submitted`, `completed`, `failed`, `failed_review`, and `*_metering_review` distinctly. Do not show uncertain provider or metering work as completed.
- A later delivery UI must be separately reviewed for URL expiry, ownership, malware/media validation, download authorization, and retention before displaying files.
- Required responsive states eventually include brief form, confirmation, processing, provider-review, metering-review, completed, empty, and unavailable at 320/375/390/430/768/1024 plus keyboard/screen-reader acceptance.

## 2026-11-30 staged Video Editor project/timeline handoff

- Backend candidate: `deploy/006-bds-video-editor-projects-mu.php` `0.1.0`; default off, undeployed, and limited to private metadata.
- Do not expose the editor publicly yet. Media ownership adapter, storage/upload scanning, renderer, delivery, retention, auto-clip/transcription, and official publishing are not implemented.
- When hosted gates pass, use the `/branddad/v1/me/video-projects` contracts in `BRANDDAD_SHARED_API_CONTRACTS.md`. Send a new idempotency key for each intended new project and the returned revision for each edit.
- Generate stable 8–40 character base64url-style IDs client-side for every scene, caption, and audio item. Never submit author, provider, URL, path, price, entitlement, execution state, or credential fields.
- Keep all edit state private. Handle 404 without revealing foreign ownership, 409 as a refresh/conflict state, 413 as a project-size state, 422 as a field-validation state, and 429 as the 100-project storage limit.
- Required eventual responsive/editor states: empty, loading, timeline, saved, dirty, conflict, unavailable, quota, validation, deletion confirmation, and keyboard-operable reorder at 320/375/390/430/768/1024/1280/1440/1920. Do not imply preview/render/export/publish until those independent services pass acceptance.

## 2026-11-29 event admission design handoff

- Read `BRANDDAD_EVENT_TICKETING_PAYOUT_DESIGN.md`; it is the approved separation between external tickets, free Directory RSVP, and future internal paid tickets.
- Do not add simultaneous competing ticket actions. One admission type has one active path and a clear external-provider/payment disclosure.
- Do not implement paid checkout or organizer payout UI yet. Stripe Connect architecture, supported countries, platform fee, processing/refund/dispute allocation, payout timing, tax, policies, and a test account require approval.
- First inspect the real Directorist event type/fields and preserve event URLs/data. Then implement owner-authorized external HTTPS links before free RSVP.
- Attendee lists, exports, check-in, and settlement are private event-scoped surfaces. Never expose attendee identities in public cards, analytics, search, or AI.

## 2026-11-30 Directory specialized-results and Event field handoff

- Live defect: the custom `all-listings` Events/Jobs/Classifieds template continues to render its location gate after a valid `in_loc`, so the visitor never reaches Directorist results.
- Backend candidate: `deploy/007-bds-directory-section-results-router-mu.php` `0.1.0`, default off and undeployed. It temporarily redirects only a valid public GET for `events`, `jobs-careers`, or `classifieds` with a positive location id to the existing same-origin `/search-result/` endpoint. A keyword is optional. It preserves only bounded `q`, `in_loc`, `in_cat`, `directory_type`, and valid `ref`; all other input is dropped.
- Cursor must not add another section-results implementation, must not require a keyword, and must not render global cards before a place is selected. After staging activation, keep the chosen place visible and provide an obvious Change location action.
- Authoritative Event audit: Directorist type id `162`, slug `events`; the native visible Ticket Purchase URL input is `name="custom-url"`, `id="custom-url"`. Reuse it; do not add a duplicate field.
- Backend/presentation candidate: `deploy/009-bds-directory-external-ticket-cta-mu.php` `0.1.0`, default off and undeployed. It reuses the native field, requires exact Event type ID/slug and taxonomy/meta agreement, validates an external HTTPS destination, suppresses the duplicate raw field, and renders one responsive disclosed CTA with `rel="noopener noreferrer nofollow external"`.
- Do not advertise or render the CTA until one real owner-authorized Event fixture plus non-Event/invalid/empty cases prove the stored field, Event association, absolute HTTPS validation, one-CTA/no-duplicate behavior, disclosure, mobile/keyboard/cache/log behavior, and rollback after the final scan.
- Paid native tickets, deposits, attendee exports, and payouts remain unavailable pending the separate Connect/legal/privacy lifecycle approvals.

## 2026-11-30 Free RSVP backend handoff

- Backend candidate: `deploy/008-bds-directory-free-rsvp-mu.php` `0.2.0`; default off, undeployed, and account-required. It creates no Event listing and does not alter Directorist fields.
- Cursor must keep every RSVP UI hidden/unavailable until `BDS_DIRECTORY_FREE_RSVP_ENABLED` is true and the built-in fail-closed adapter authorizes the exact Event. The adapter requires Directorist's supported listing-type taxonomy helper, type ID `162`, slug `events`, and matching `_directory_type` meta.
- Public availability exposes only `available`, `not_open`, `closed`, `full`, or `unavailable`, plus maximum party size only when available. Do not show an exact attendee/reserved count.
- RSVP create requires the signed-in account, party size, exact event-operations consent, and a new 16–64 character idempotency key. This is not marketing consent. Explain that the organizer can see the account name/email for event operations.
- Customer UI states: sign in, unavailable, not open, closed, full, consent, creating, confirmed, cancelled, conflict, and checked-in cancellation denial. Customer list/cancel is owner scoped.
- Organizer UI states: unavailable, config revision conflict, capacity below reserved, private paginated attendee list, active/cancelled/checked-in, replay-safe check-in, and explicit persistence-review errors. Never expose this list publicly or to AI.
- There is no guest RSVP, email, QR, export, staff role, waitlist, payment, order, ticket, refund, payout, or external provider in this revision. Do not imply those features work.

## 2026-11-30 complete Shop inventory handoff

- Live Shop pagination currently says `Showing 17–32 of 48 results` on page 2, but page 2 contains only 15 product cards; the complete rendered total is 47, not 48.
- The missing rendered card is not a load failure. Protected one-shot `0.1.9` injects `li.product.post-53641{display:none!important}`, so retired post `53641` remains in WooCommerce's query/result count and is hidden only after counting.
- Fix this at the authoritative catalog/query visibility layer so post `53641` is excluded before pagination/counting. Do not remove the CSS guard first, do not reactivate the retired Growth Studio twin, do not touch live SKU `53757`, and do not overwrite protected one-shot `0.1.9`.
- Recheck that the three pages contain 16, 16, and 15 or another internally consistent distribution totaling 47, and that every page's result range matches its rendered cards. Preserve referral parameter behavior without restamping links through `bds_po_url`.
- All 44 unique linked product pages have visible media; there are no genuinely image-less linked products. However, 19 products reuse `wp-content/uploads/2023/04/3-1-1.webp`, including the AI Billboard/IMDb/LinkedIn/Press packs, six BrandDad Music offers, Complete AI Starter/Growth/Pro, all three management-plus-engagement products, Done-for-You AI Management, and both optional audience-visibility offers. Replace these with distinct, relevant, on-brand product art through the current media/catalog path; preserve prices, slugs, checkout state, and alt text.
- Do not turn Times Square Billboard Video Ads, IMDb Profile Creation, or Press Release Distribution into automatic checkout products merely to make the card action uniform. They are human specialty/contact-first services. The lower-cost AI/submission products remain separate products with their own scope.
- After the frontend/catalog changes, retest all three Shop pages and all 44 linked products at 320, 390, and 430 px for exact counts, one H1, working media, no overflow, and one name/one action path per product.

## 2026-11-30 all-product mobile menu and quote-action handoff

- A fresh 390 px sweep of all 44 linked product pages confirms the shared compact menu and footer are already consistent. Do not add another menu or footer layer.
- The six BrandDad Music products and Complete AI Starter/Growth/Pro currently expose a visible `Buy this service` link whose destination is the same product page. These are quote-first products, so the label is misleading even though it does not enter checkout.
- Do not create a second frontend workaround. The staged `zzzzzz-bds-dfy-quote-guard-mu.php` exact-slug guard is the approved single repair and changes the action to `Request a written scope` after the final security gate. Preserve prices, records, historical orders, and product URLs.

## 2026-11-30 SEO Intelligence frontend handoff

- Backend candidate: `deploy/013-bds-seo-intelligence-manager-mu.php` `0.1.0`. It installs independently on Social and Directory; do not merge their WordPress databases or invent a cross-site secret.
- Administrator access is initially **Tools → BrandDad SEO**. REST contracts are documented in `BRANDDAD_SEO_MANAGER_API_CONTRACT.md` under `branddad/v1`.
- Admin UI may consume `/admin/seo/summary`, `/admin/seo/urls`, `/admin/seo/opportunities`, `/admin/seo/controls`, and `/admin/seo/run`; every response is private/no-store and the server requires `manage_options`.
- Customer UI may consume `/me/seo/sites` and `/me/seo/summary`; the server derives the owner from the WordPress session, requires an eligible existing SEO plan for writes/reports, permits at most five sites, and never returns provider configuration.
- Display unknown indexing state as **Unknown**, never as **Not indexed**. Search metrics must preserve their verified Google Search Console source. Do not invent search volume, difficulty, traffic, rankings, backlinks, conversions, or provider status.
- Customer site connection requires an explicit `authorization_confirmed: true` acknowledgment and supports `monitor` or `recommend` only. Do not add CMS-password fields or promise automatic fixes; a future write connector needs separate secure design and rollback.
- Public news sitemap is `/branddad-news-sitemap.xml`. Do not add another news sitemap or overwrite WordPress core `/wp-sitemap.xml`.
- Keep provider readiness visible and honest: Google/IndexNow/WarpIndex/Ranklytics remain not configured until the corresponding verified authorization/adapter exists.
