# BrandDad shared API contracts

The SEO Intelligence & Indexing Manager contracts are maintained in `BRANDDAD_SEO_MANAGER_API_CONTRACT.md`. They preserve local ownership on each WordPress install; no cross-site credential or merged backend is introduced.

## FormWise server credential split

- `BDS_FORMWISE_EXECUTION_KEY` is a server-only FormWise organization key restricted to `agents:execute`, `flows:execute`, and `apps:execute`. The current runtime calls known published IDs directly and does not require Agent, Flow, App, Team, or knowledgebase write access.
- `BDS_FORMWISE_PROVISIONING_KEY` is a different server-only FormWise organization key restricted to `end_users:read` and `end_users:write`. It is used only for customer identity/plan provisioning and revocation.
- Neither key may be rendered to the browser, stored in WordPress content, committed to Git, written to logs, or reused as the other key.
- Key creation, permission changes, revocation, and production secret replacement require action-time authorization. Rotate one lane at a time, preserve the prior secret until the bounded readiness check succeeds, and revoke the superseded key only as a separate confirmed cleanup.

## Verified provider-cost contribution summary

- Route: `GET /wp-json/branddad/v1/admin/finance/contribution`
- Authentication: WordPress cookie authentication plus REST nonce.
- Permission: `manage_woocommerce` only.
- Query: optional `period=YYYY-MM`, restricted to the current 24-month window.
- Response: confirmed gross/refunds/net from the private lifecycle ledger, verified variable costs grouped by provider/product/currency, recorded contribution, explicit cost-coverage state, and truncation marker.
- Privacy: no customer ids, emails, prompts/results, raw provider bodies, credentials, invoice references, or source idempotency values.
- Important: recorded contribution is not final profit, a bank settlement, or tax reporting. Unrecorded labor, affiliate, hosting, messaging, and provider costs remain outside the number.

Server adapters record a cost through `bds_provider_cost_record( $event )` or the internal `bds_verified_provider_cost` action only after obtaining a verified provider/processor/invoice/contract-unit amount. The event must include an authoritative catalog product slug and an idempotency reference. There is deliberately no public REST write route.

Base namespace: `/wp-json/branddad/v1`
Authentication: existing WordPress cookie session. Authenticated write calls require the normal WordPress REST nonce (`X-WP-Nonce`).

## GET `/ai/tools`

Purpose: show the signed-in customer only the server-approved tool schemas and customer-credit cost.

Response: `{ "tools": [{ "key", "label", "credit_cost", "fields", "free", "trial" }] }`.

Errors: 401 unauthenticated. No provider ids or credentials are returned.

## POST `/ai/jobs`

Purpose: reserve allowance and enqueue one FormWise execution.

Headers: `Idempotency-Key` of 16–64 safe characters.

Body: `{ "tool": "social_draft", "inputs": { ... }, "access_mode": "paid|directory_free", "listing_id": 123 }`. Trial access is resolved server-side; the browser cannot self-select it.

Rules: `listing_id` is used only for `directory_free`; ownership is rechecked against Directorist. Paid plan identity and allowance cycle are read from active WPS subscription metadata. Unknown fields are discarded. The browser cannot choose a provider id, credit cost, plan id, owner, allowance cycle, or origin.

Paid/trial access takes deterministic precedence over free Directory allowance. A paid allowance cycle advances only when the authoritative paid order id changes; reactivation within the same billing period does not reset credits. The reconciliation worker uses the latest renewal order and never falls back to a stale paid parent after a failed renewal.

Response: HTTP 202 with `{ id, tool, status, credit_cost, result, error_code, retry, created_at, updated_at }` and `Location` header. An idempotent replay returns the existing job. `retry` contains a fixed `{ disposition, retry_after }` advisory and never schedules work. Dispositions are `wait`, `none`, `new_request_after_fix`, `new_request_after_backoff`, `resolve_payment`, or `manual_review`. Unknown failures fail closed to `manual_review`; network uncertainty and metering-review states are never automatically replayed. A server-owned customer/tool/input HMAC fingerprint also rejects an identical active or manual-review request with HTTP 409 even if a caller changes the idempotency key.

Errors: 403 no entitlement, 404 unknown tool, 409 in progress, 413 request too large, 422 invalid input/idempotency key, 429 allowance exhausted, 503 provider disabled or job scheduling failed. A scheduling failure releases the reservation.

## GET `/ai/jobs/{id}`

Purpose: poll one job. A customer can read only a job whose `post_author` matches the authenticated WordPress user. Another customer's id returns 404.

## POST `/ai/jobs` — one-time website plan

Authenticated WordPress customer request using tool `website_plan`. The server fixes the published workflow, canonical product slug `branddad-smartsites-website-optimizer`, provider origin, and credit cost. The legacy `/product/website-speed-optimization/` route redirects to that product. One processing/completed, unrefunded order line owned by the current customer grants one job. Inputs are the allowlisted help type (`Repair`, `Speed`, `Conversion`, or `Ongoing care`), a bounded public page/goal, and bounded observed issue text. The account endpoint `/my-account/website-plan/` generates the idempotency key server-side and calls this same handler. Provider output is private, stripped, bounded, and escaped on display. An implementation checkbox records customer intent only; it cannot connect to or change a website.

## GET `/sales/catalog`

Public deterministic offer data from `bds_ai_commercial_catalog()` and `bds_ai_commercial_checkout_url()`. An offer is returned only when its authoritative WooCommerce product exists, has a non-empty checkout URL, is purchasable, and is in stock. Empty checkout URL, non-purchasable state, or out-of-stock state means not for sale and excludes the offer from both catalog output and model recommendations.

## POST `/sales/chat`

Public, rate-limited BrandDad Sales Assistant proxy. Body: `{ "message": "...", "session": "optional signed token" }`. Browser origins are restricted to owned BrandDad hosts, request bodies are capped, and continuation tokens are bound to the requesting client.

Response: `{ "reply", "offers", "session", "expires" }`. Model-supplied URLs are removed. Every clickable offer URL comes from the authoritative server catalog. Execution defaults off and has per-IP plus global daily cost limits.

## POST `/sales/leads`

Default-off public capture for forms hosted only on BrandDad's owned HTTPS origins. Body: `{ "email", "business_type", "primary_need", "source", "privacy_ack", "email_consent" }`. `source` is one of `help`, `trial`, `listing`, `audit`, or `sales_chat`. Privacy acknowledgment is mandatory; email marketing consent is separate, optional, and must not be preselected. The raw request, fields, client rate, and global daily rate are bounded.

Response: `{ "status", "reference", "recommendation", "email_followup", "email_confirmation_required" }`. The recommendation and checkout URL come only from the authoritative product catalog. The response never returns an internal post id, stored email, IP address, or provider identifier. Browser callers cannot choose a lifecycle stage. A signed-in request must use the account email. Email marketing consent fails closed unless the server's verified-email workflow returns true through `bds_lead_email_verified`; unverified requests never enter the sender queue. After verification, ask for the optional consent again rather than assuming the earlier unverified request. Enable only with server constant `BDS_LEAD_CAPTURE_ENABLED=true` after staging/privacy acceptance.

## GET `/admin/leads?page=1&stage=interested`

Admin-only (`manage_woocommerce`) paginated lead records, 50 per page. The optional stage must be server-allowlisted. Registration, trial, checkout, paid provisioning, onboarding, and revocation stages are updated only by verified backend hooks. Public capture cannot mark a lead paid or active. Stale unconverted contact data is anonymized after a bounded retention period; customer/account records and suppression evidence follow their separate retention obligations.

## GET/POST `/monitor/site`

Authenticated customer-owned website monitor state/configuration. The customer cannot submit a URL here; the backend uses only the URL already saved in that customer's onboarding profile. `POST` body is `{ "enabled": true, "authorization_confirmed": true }`. Enabling requires an active allowlisted paid plan and a customer attestation that they own, manage, or have permission to monitor the site. Changing the onboarding URL disables the monitor until the customer explicitly reconnects.

Every check resolves all available A/AAAA records and refuses local/private/reserved destinations, IP-literal hosts, URL credentials, and nonstandard ports. It uses safe HTTP with a 10-second timeout, 64 KiB cap, and no redirects. The body is hashed for change evidence but never stored. Response state includes actual status, HTTP code, latency, byte count, check time, and consecutive failures; it does not claim SEO, traffic, lead, or revenue results.

## POST `/monitor/site/check`

Authenticated manual check request, limited to one per customer per hour. It queues the same locked worker used by the bounded daily batch. No alert is sent by this endpoint. Monitoring defaults off and requires `BDS_WEBSITE_MONITORING_ENABLED=true` only after staging acceptance.

## GET/POST `/inquiries/form`

Authenticated customer-owned inquiry form state. Enabling requires an active allowlisted paid plan and creates/reuses one opaque 32-character public form reference. The reference identifies the receiving business; it is not a customer authorization credential. Disabling preserves existing inquiries and stops new submissions.

## POST `/inquiries/submit`

Public BrandDad-hosted form submission. Header: a new 16–64 character `Idempotency-Key` per visitor submission, reused only when retrying that exact body. Body: `{ "form_reference", "name", "email", "phone", "message", "privacy_ack": true, "contact_consent": true, "company_website": "" }`. The honeypot must be blank, at least one contact method is required, and all fields/body/client/global rates are bounded. The backend rechecks that exactly one eligible paid owner has the enabled reference. Public callers cannot choose owner or status. The body-bound idempotency key and stale-safe lock prevent double creation. Response contains only `{ "status": "received", "reference" }`; it sends no email/WhatsApp action.

## GET `/inquiries?page=1&status=new` and POST `/inquiries/{id}`

Authenticated customer-owned inbox and optimistic status update. Lists at most 50 per page and always filters by the current `post_author`. Another customer's id returns 404. Update body: `{ "version", "status" }`, where status is `new`, `contacted`, `qualified`, `quoted`, `in_progress`, `won`, `lost`, or `closed`; stale versions return 409. Closed/lost contact/message PII is anonymized after a bounded retention period while aggregate evidence remains.

## GET `/onboarding`

Authenticated customer-owned onboarding view model. Response includes `version`, allowlisted `profile`, access mode, step states, first completed job id, recommended allowlisted tool, and `complete`. It never returns provider ids, credentials, or another user's data.

## POST `/onboarding`

Authenticated optimistic update. Body: `{ "version": 0, "profile": { "business_name", "website_url", "industry", "service_area", "primary_goal", "brand_voice" } }`. Unknown fields are discarded. A stale version returns 409. The website field is stored as a reference only and is never fetched by this endpoint.

## GET `/trial`

Authenticated seven-day Business Essentials trial state. Response exposes only `status`, `eligible`, `active`, `trial_days`, bounded trial credits, dates, and days remaining. State is derived from the exact WP Swings subscription product, status, start, and `wps_susbcription_trial_end` values. It never trusts page copy or a browser-provided date. A zero-dollar authorization order cannot provision the full paid FormWise tier; the first verified renewal does that.

## GET `/account/status`

Authenticated customer-owned summary containing access mode (`paid`, `trial`, `directory_free`, or `none`), safe plan slug, Directory listing id where eligible, allowance/used/pending/remaining counts, trial state, onboarding step states, and three native Woo account URLs: `billing_url` for the installed WP Swings `wps_subscriptions` endpoint, `orders_url`, and `payment_methods_url`. Provider ids, order/subscription ids, nonces, payment tokens, and internal ledger keys are excluded.

## GET `/reports/value?period=YYYY-MM`

Authenticated evidence-based monthly report for the current customer. The optional period is limited to the current or preceding 23 UTC months. It counts actual AI job states, completed tools, committed customer credits, and—when connected—actual availability checks and customer inquiries. Failed AI work is not counted as completed value. `delivery_outcomes` always separates `generated`, `approved`, `submitted`, `published`, and `measured`: only `generated.count` is currently measured, strictly from completed customer-owned AI jobs and labeled `completed_ai_jobs`; the later four stages remain `unavailable` until authoritative approval, provider, or analytics events are connected. Unconnected publishing, rankings, and revenue are explicitly returned as unavailable rather than inferred. AI and inquiry results are independently capped at 500 with `truncated` flags.

## GET `/admin/analytics/summary?period=YYYY-MM`

Admin-only (`manage_woocommerce`) monthly aggregate over the current or preceding 23 UTC months. It returns allowlisted lifecycle event counts, the number of unique customers with events, confirmed gross Woo transaction events, recorded refund events, and net confirmed events by ISO currency. The query is capped at 5,000 private events and exposes `truncated`. It returns no emails, IP addresses, conversation text, provider bodies, or customer-level rows. The monetary fields are event-ledger amounts, not MRR, profit, or a gateway/bank settlement report.

The ledger is written internally only after authoritative success: lead creation/stage changes, persisted trial history, successful FormWise plan provisioning for a paid order, committed AI metering, replay-safe Directory membership persistence, completed onboarding state, successful access removal, or an actual Woo refund id. Stable HMAC idempotency keys prevent duplicate hook delivery from double-counting.

## POST `/ai/jobs` — Airbnb one-review case

Authenticated WordPress customer request using the existing AI job route. Header: a 16–64 character `Idempotency-Key`. Body:

```json
{
  "tool": "airbnb_review_appeal",
  "inputs": {
    "what_help_do_you_need_": "Prepare a first removal request",
    "what_have_you_already_done_": "Nothing yet",
    "what_does_the_review_say_": "Redacted excerpt, 3000 characters maximum",
    "what_facts_and_evidence_can_you_verify_": "Verified facts only, 3000 characters maximum",
    "are_you_authorized_": "Yes, I am authorized"
  }
}
```

The browser cannot choose the platform, provider, workflow id, product, order, line item, price, entitlement, or customer. The server fixes the platform to Airbnb and requires one unused processing/completed Woo order line for `branddad-ai-review-dispute-assistant` owned by the current user. The API reserves that exact line atomically, queues the fixed published FormWise flow, releases the case on a definite failure, and commits it only after a usable bounded result is stored. The order status, owner, product slug, and unrefunded quantity are revalidated immediately before the provider request. A different customer's job returns 404 through the normal `GET /ai/jobs/{id}` owner check.

## POST `/internal/free-membership`

Server-to-server only on `directory.branddad.social`. BrandDad Social sends this event only after explicit `bds_directory_membership_consent` was stored on an eligible Business Essentials checkout and the WPS subscription activated. The request uses the fixed Directory HTTPS endpoint, a five-minute timestamp, body HMAC, and stable idempotency key under `BDS_ACCOUNT_LINK_SECRET`. It reuses an account by email or creates a private `subscriber`; it never creates or publishes a business listing. Cursor must show the consent checkbox and submit value `1`, `yes`, `true`, or `on`.

## Consent follow-up worker

This is a scheduled backend adapter, not a public send endpoint. It reads only Cursor's existing `bds_follow_consent_v1` option and `bds_follow_message()` copy. Delivery requires `BDS_FOLLOWUP_ENABLED === true` plus a verified `BDS_FOLLOWUP_FROM_EMAIL`; otherwise it sends nothing. It rechecks fresh consent immediately before a bounded send, stops converted/unsubscribed contacts, sends at most one message, retries definite local mail failures up to three times, and uses an opaque hashed unsubscribe token. A crash during an uncertain send enters `delivery_review` rather than sending a duplicate automatically.

## Account handoff

Source POST `wp-admin/admin-post.php` action `bds_account_link_start` with WordPress nonce, verified source-email ownership, exact destination host, and allowlisted return path. Source returns an auto-submitted POST to destination action `bds_account_link_consume`. Token is HMAC-SHA256, purpose/issuer/audience/email-hash bound, five-minute, and single-use. It is never placed in a URL. The source registration system must explicitly connect its verified-email state through the fail-closed `bds_account_link_email_verified` filter.

## Existing Cursor contracts retained

- `bds_ai_commercial_checkout_url( $slug )`: empty means unavailable.
- `bds_dir_free_ai_status( $listing_id, $user_id )`: authoritative free-AI ledger or `WP_Error`.
- `bds_mt_user_tier()`: existing Directory membership view model.
- Featured grants remain inactive until a Woo order `is_paid()` and the SKU is allowlisted.
- New basic Directory registration, listing creation, claiming, and management are free. Do not route a new basic listing through the obsolete $6.99 activation product; preserve historical paid records and benefits.

## Directory Featured billing adapter

The adapter recognizes only `bds-feat-local`, `bds-feat-regional`, `bds-feat-national`, and `bds-feat-global`. The add-to-cart request must carry `listing={published_claimed_listing_id}` or `_bds_feat_listing_id`. The authenticated customer must be the Directorist author and approved claimant; the adapter persists both listing and owner on the order item and rechecks them at every activation/renewal.

Cursor must provide `bds_featured_listing_geo` with `{ country, lat, lng }` from authoritative listing data. Country is required for non-global lanes; valid coordinates are also required for Local/Regional. Missing geography fails closed. Activation uses an active WPS subscription, a paid matching parent/renewal order, and the authoritative next-payment date. Renewal extends the same grant, failure pauses it, cancellation preserves paid-through display until its end, expiry ends it, and refund revokes it without deleting history.

## Smart Profile analytics privacy actions

These are authenticated WordPress `admin-post.php` forms, not public REST APIs.

- `bds_smart_profile_export_metrics`: POST with `listing_id` and the exact `bds_smart_profile_export_metrics_{listing_id}` nonce. Requires `edit_post` on that Directorist listing. Returns a no-cache CSV with at most 24 normalized monthly aggregate rows: observed views, observed taps, and link-index 1–5 taps. It returns no contact, client, referral, user, listing, nonce, or URL data.
- `bds_smart_profile_delete_metrics`: POST with `listing_id`, the exact `bds_smart_profile_delete_metrics_{listing_id}` nonce, and `confirm_delete=delete_metrics`. Requires the same ownership capability. It deletes only `_bds_smart_profile_metrics_v1`, retains the listing/profile/configuration/orders/account/audit history, and redirects to the owner panel with a bounded status.

Neither action has an anonymous registration or accepts a caller-selected metadata key.

## Directory social connections and verified analytics (staged core)

This core defaults off and has no provider OAuth adapter yet. Cursor must not show a working `Connect` action until the selected official adapter supplies a real authorization route and passes hosted acceptance. No route accepts access tokens, refresh tokens, external account ids, raw provider responses, provider URLs, or customer passwords.

### GET `/branddad/v1/me/social-connections`

Authenticated WordPress session/REST nonce. Returns at most 50 current-user connection summaries with opaque `reference`, owned `listing_id`, allowlisted `provider`, public username/account type, status, three consent states, enabled public metric names, last successful sync, and optimistic `version`. It returns no credential envelope, raw scope/token, provider account id, internal post id, or other customer data.

### POST `/branddad/v1/me/social-connections/{reference}/privacy`

Authenticated exact-owner action. Body is capped at 8 KiB and accepts only `version`, boolean `collection_consent`, `public_consent`, `recommendation_consent`, and an allowlisted `public_metrics` array. The domain layer rechecks native `edit_post` for the exact published Directorist listing. Version conflicts return 409. Public display requires both connection-level public consent and the exact metric name.

### POST `/branddad/v1/me/social-connections/{reference}/disconnect`

Authenticated exact-owner action. Requests the registered provider adapter to revoke access, then removes every local credential/external-id envelope, stops collection/public/recommendation consent, clears public metrics, and marks the connection disconnected. It returns only `{ "status": "disconnected" }`.

### DELETE `/branddad/v1/me/social-connections/{reference}`

Authenticated exact-owner deletion with body `confirm=delete_social_data`. It deletes the connection's private metric snapshots in bounded batches and refuses to delete the parent if that cleanup is incomplete. It then removes the private connection record. Missing/foreign records return the same 404.

### GET `/branddad/v1/me/social-metrics`

Authenticated owner-only normalized metrics. Each item stays separated by provider connection and contains only allowlisted metric name, numeric value, reporting period, `source=api`, and collection time. Unavailable data is omitted, never returned as zero.

### Internal provider adapter contract

- `bds_social_connection_upsert( $user_id, $listing_id, $provider, $verified )` is server-only. It requires feature enablement, an approved provider, exact listing permission, and the dedicated 32-byte `BDS_SOCIAL_TOKEN_KEY_B64`. It stores tokens and provider external id only in versioned libsodium AEAD envelopes.
- `bds_social_metric_record( $reference, $observation )` is server-only. It accepts an active consented connection plus one allowlisted `source=api` observation, performs bounds/idempotency checks, and stores a private snapshot with bounded retention.
- `bds_social_public_metrics_for_listing( $listing_id )` is the only public projection. It returns only enabled metric names from active, public-consented connections on one published Directorist listing. Smart Profile media kits consume this function and keep platforms separate.

Provider adapters must define current official OAuth endpoints/scopes, state+PKCE handling, TLS/redirect policy, schema/size limits, rate/backoff rules, refresh/revoke behavior, and platform-specific retention/display restrictions. The core does not invent these values.

## Directory creator discovery

All routes are unavailable unless the default-off creator-discovery feature is enabled. Directorist `at_biz_dir` remains the authoritative listing record.

### GET `/branddad/v1/me/creator-profile/{listing_id}`

Authenticated owner view. WordPress must grant `edit_post` for the published listing. Returns the draft/public settings and optimistic `revision`; it returns no account identity, payment, provider credential, or private social metric.

### PUT/PATCH `/branddad/v1/me/creator-profile/{listing_id}`

Authenticated exact-listing update. The JSON body is capped at 24 KB and must include the current `revision`. Fields are bounded server allowlists: up to five niches, five languages, six collaboration types, one availability value, optional price/currency, 500-character plain-text bio, and five credential-free HTTPS portfolio URLs. `discoverable=true` succeeds only with a nonempty bio and niche. A listing lock and an inside-lock revision recheck prevent lost writes.

### DELETE `/branddad/v1/me/creator-profile/{listing_id}`

Authenticated exact-listing deletion with JSON `{ "confirm": "delete_creator_profile" }`. Removes creator-profile data and its server-created filter metadata; it does not delete the Directorist listing.

### GET `/branddad/v1/creators`

Anonymous read-only discovery of explicitly opted-in published listings. Optional parameters: `q`, allowlisted `niche`, allowlisted `language`, allowlisted `collaboration`, valid Directorist `location_id`, `page` (maximum 100), and `per_page` (maximum 24). Responses contain only the public listing/profile projection, optional separately consented social metrics, and fail-closed Featured state. They omit account IDs, emails, phones, revisions, draft controls, and self-reported audience counts.

Cursor should render portfolio links with `rel="noopener noreferrer"`, label price as “starting at,” omit missing social values, keep platforms separate, and route contact through the existing listing/Smart Profile inquiry surfaces. Do not add a second creator checkout or listing database.

## Local administration control plane

Deploy the same component independently to each WordPress installation. It does not aggregate across sites or authorize one site's session on the other.

### GET `/branddad/v1/admin/control-plane`

Requires an authenticated local WordPress session with `manage_options`. Returns a private no-store document containing local host/environment labels, control revision/pause state, installed/allowed/enabled booleans, credential-readiness booleans, bounded aggregate AI task counts, and the installed local AI retry-policy capability. It never returns credentials, customer/order records, AI input/output, provider bodies, or tokens.

### PUT/PATCH `/branddad/v1/admin/control-plane`

Requires the same local administrator permission and WordPress REST nonce. Body maximum is 8 KB:

```json
{
  "revision": 1,
  "pauses": {
    "ai_execution": true,
    "social_analytics": true
  }
}
```

Only `ai_execution`, `social_analytics`, `creator_discovery`, `video_jobs`, and `outbound_followup` are accepted, and values must be JSON booleans. Changes are optimistic, locked, fixed-shape audited, and deny-only. Clearing a pause never bypasses a feature's own configuration, credential, entitlement, consent, or provider gate.

There is deliberately no generic retry route. For AI jobs, Cursor may use the owner-scoped job response's fixed `retry.disposition`: wait while active; allow a new customer request only after a pre-provider failure is corrected or the fixed rate-limit backoff has passed; direct payment state to authoritative billing resolution; and route uncertain provider or metering outcomes to manual review. Do not simulate a retry by resubmitting a payment, ambiguous provider call, message, post, or fulfillment request.

## AI Video Jobs core

All routes require an authenticated WordPress session and remain unavailable unless `BDS_VIDEO_STUDIO_ENABLED` is explicitly enabled, the local `video_jobs` control is not paused, and a server entitlement adapter can reserve usage.

### POST `/branddad/v1/video/jobs`

Requires a 16–64 character `Idempotency-Key`. Body maximum is 24 KB. Accepted server allowlists are:

- `mode`: `prompt`, `website`, `blog`, `product`, `directory-listing`
- `style`: `brand-story`, `educational`, `faceless`, `product-demo`, `social-short`
- `aspect_ratio`: `9:16`, `1:1`, `16:9`
- `duration_seconds`: `15`, `30`, `60`
- `language`: `en`, `es`, `fr`, `pt`, `de`, `it`
- bounded plain-text `title` and `prompt`
- optional credential-free HTTPS `source_url`; required outside prompt mode, stored as a reference, never fetched by the core

The browser cannot choose provider, model, endpoint, cost, or credit value. The server reservation adapter must return a bounded opaque reference, approved currency, credit cost, and maximum minor-unit cost before the private job exists. A successful create returns 202 and a private status URL.

### GET `/branddad/v1/video/jobs`

Returns only the authenticated customer's private jobs, 20 per page and at most page 100. Output is private no-store.

### GET `/branddad/v1/video/jobs/{id}`

Returns one job only when its private post author matches the current customer. It exposes normalized spec, state, customer credit cost, bounded customer-facing result, generic error code, and timestamps—not provider references, reservation references, cost ledgers, raw responses, credentials, or signed delivery URLs.

### Internal adapter contracts

- `bds_video_usage_reserve` must atomically authorize/reserve usage and return a validated reservation. `bds_video_usage_release` releases definitive pre-provider failures. `bds_video_usage_commit` must return literal `true`; otherwise the job enters metering review.
- `bds_video_provider_adapter` returns a callable selected by the server. Accepted submissions must return an opaque provider reference, `submitted` or `completed`, and actual cost not exceeding the reserved ceiling.
- `bds_video_provider_complete()` is server-only for a separately authenticated provider adapter. No public callback route exists in the core.

Cursor must keep Video Studio sales/creation UI disabled until provider, cost, entitlement, callback, secure delivery, retention/deletion, and real sandbox acceptance pass. Do not label this foundation as a renderer.

## Video Editor private project/timeline core

All routes require the existing authenticated WordPress REST session. Create and update remain unavailable unless `BDS_VIDEO_EDITOR_ENABLED` is literal `true` and the local `video_jobs` control is not paused. Owner read and owner-confirmed deletion remain available during a pause so customer data is retrievable and erasable.

### POST `/branddad/v1/me/video-projects`

Requires a 16–64 character `Idempotency-Key`; body maximum is 64 KB. The exact body is a fixed JSON object:

- `title`: plain text, 1–120 characters.
- `aspect_ratio`: `9:16`, `1:1`, or `16:9`.
- `duration_ms`: 1,000–600,000.
- `scenes`: at most 40 fixed-shape `video`, `image`, `text`, or `color` entries.
- `captions`: at most 200 fixed-shape bounded plain-text entries with `standard`, `bold`, `highlight`, or `minimal` style.
- `audio`: at most 10 fixed-shape entries.

Scene/audio media is an opaque 16–128 character reference. The server adapter `bds_video_project_asset_authorized` must return literal `true` for the current user, reference, and media kind. It defaults to deny. There is no URL, path, file, provider, model, cost, state, author, render, or publish field. A customer may store at most 100 projects.

### GET `/branddad/v1/me/video-projects?page={1..100}`

Returns only the current author's private records, 20 per page, with opaque reference, revision, normalized project, and update time. Response is private/no-store/noindex.

### GET `/branddad/v1/me/video-projects/{reference}`

`reference` is exactly 32 base64url characters generated from 192 random bits. The lookup still requires the current author; missing and foreign records return the same 404.

### PUT/PATCH `/branddad/v1/me/video-projects/{reference}`

Body is `{ "revision": integer, "project": project-object }`. The server obtains a project lock, checks the current revision, and revalidates the complete project including media ownership inside the lock. Success increments the revision; stale writes return 409.

### DELETE `/branddad/v1/me/video-projects/{reference}`

Body must be exactly `{ "confirm": "delete_video_project" }`. Deletion is locked and removes only the owner-scoped project metadata. It never deletes referenced media.

This core is not an editor interface, media library, uploader, auto-clip engine, transcription service, renderer, exporter, delivery system, or social publisher. Those surfaces require separate approved contracts and security reviews.

## Directory specialized-section results routing

This is a browser GET routing contract, not a REST API. It is unavailable unless `BDS_DIRECTORY_SECTION_RESULTS_ROUTER_ENABLED` is literal `true` and the configured `home_url()` host is `directory.branddad.social`.

`GET /all-listings/?directory_type={events|jobs-careers|classifieds}&in_loc={positive-id}` returns a temporary same-origin redirect to `/search-result/` with only the allowlisted query projection. Optional `q` is plain text capped at 120 characters; optional `in_cat` is a positive 32-bit id; optional `ref` is an anchored bounded referral token. A keyword is not required. Invalid section/location input falls through to the existing landing page. Arrays, unknown parameters, external targets, writes, network fetches, and non-GET requests are never forwarded.

Cursor must keep the selected location visible on the destination, provide Change location, and show the normal truthful empty state when no records exist. It must not restore the section landing template over a completed search.

## Directory Free RSVP core

The component is available only on `directory.branddad.social`, only when `BDS_DIRECTORY_FREE_RSVP_ENABLED` is literal `true`, and only for exact published Directorist listings proven by the built-in adapter. The adapter requires Directorist's supported taxonomy helper, type ID `162`, slug `events`, and matching `_directory_type` meta; missing or inconsistent state defaults false. The `bds_directory_rsvp_event_eligible` filter runs only after proof and can restrict but cannot enable another listing. `BDS_DIRECTORY_FREE_RSVP_PAUSED=true` denies new configuration, RSVP, and check-in writes while owner/customer reads and customer cancellation remain available.

### GET `/branddad/v1/events/{event_id}/rsvp-availability`

Anonymous coarse projection: `available`, `not_open`, `closed`, `full`, or `unavailable`; `max_party_size` is nonzero only when available. No exact reservation count or attendee identity is public.

### GET/PUT/PATCH `/branddad/v1/me/events/{event_id}/rsvp-config`

Requires the existing authenticated WordPress session, exact Event eligibility, and `edit_post` permission. Write body maximum is 8 KB and exact fields are `revision`, `enabled`, `capacity` (1–10,000), `max_party_size` (1–10), and optional `opens_at`/`closes_at` Unix timestamps. Writes are event-locked and optimistic. Capacity cannot drop below active reservations.

### POST `/branddad/v1/events/{event_id}/rsvps`

Requires the signed-in account, `Idempotency-Key` of 16–64 allowlisted characters, and exact JSON `{ "party_size": 1..10, "event_operations_consent": true }`. The server derives attendee identity, enforces configuration/time/capacity, one active RSVP/account/event, account rate cap, event lock, HMAC idempotency, consent version, and read-after-write verification. Success returns a private opaque 32-character reference and status; it never returns another attendee.

### GET `/branddad/v1/me/rsvps?page={1..100}`

Returns only the current account's private RSVP records, 20 per page, no-store/noindex.

### DELETE `/branddad/v1/me/rsvps/{reference}`

Author-scoped cancellation. It preserves the record and releases capacity exactly once under the event lock. A checked-in RSVP cannot be cancelled.

### GET `/branddad/v1/me/events/{event_id}/attendees?page={1..100}`

Requires exact Event owner permission. Returns the private exact-event list, including current account display name/email for event operations, 20 per page. It is never public, cached, indexed, exported, or sent to AI by this core.

### POST `/branddad/v1/me/events/{event_id}/attendees/{reference}/check-in`

Requires exact Event owner permission. Active-record check-in is event-locked, stores server actor/time, verifies persistence, and is replay safe. No public scanner or QR route exists.

## Directory device routes

### GET `/t/{public_token}/`

Anonymous read-only redirect on `directory.branddad.social`. `public_token` is exactly 32 base64url characters generated server-side from 192 random bits. It is a routing identifier, not a management credential.

The router returns a 302 only when the private device record is active and assigned to an enabled published Directorist Smart Profile. The destination is the server-owned Smart Profile URL; callers cannot provide a redirect target. Missing, malformed, inactive, hash-mismatched, draft, or disabled resources return the same no-cache 404 with `noindex,nofollow`.

The route records at most a bounded monthly aggregate tap after HMAC transient deduplication and a per-device minute cap. It does not persist raw IP addresses, user agents, customer contact data, or cross-platform analytics.

### POST `wp-admin/admin-post.php?action=bds_directory_device_save`

Administrator-only WordPress form action. Requires the server session, `manage_options`, exact action nonce, POST, and a 4 KB body ceiling. The allowlisted operations are `create`, `reassign`, and `deactivate`; product type and Directorist listing are revalidated in the domain layer. There is no customer self-service activation, supplier order, checkout, payment, file upload, or public write endpoint in this revision.
