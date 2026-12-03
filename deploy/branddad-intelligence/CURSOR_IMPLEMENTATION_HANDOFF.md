# Cursor Production Implementation Handoff

Codex owns the reviewed intelligence contracts and deterministic decisions in this folder. Cursor owns routine WordPress integration, database migrations, deployment, browser configuration, and user-facing work. Do not duplicate or overwrite the live catalog, publisher, ops, navigation, conversion, featured, revenue, or design-lock plugins.

## Files to integrate

- `bds-intelligence-core.php`: include from a new versioned integration plugin or copy verbatim into that plugin during the build. Do not edit the library differently on the two sites.
- `make-prompt-contracts.v1.json`: store outside the public web root when practical, or deny direct web access. Validate and pin the version before use.
- `ARCHITECTURE.md`: authoritative trust boundaries and state machines.
- `MAKE_INTELLIGENCE_HANDOFF.md`: downstream contract ChatGPT uses in Make.

The core has no side effects. Do not add network/database/provider calls to it. Put adapters around it.

## Required adapters

### 1. Identity and authorization adapter

- Authenticate with the existing WordPress application/session mechanism.
- Derive user ID, business ID, role, and ownership server-side.
- Query every customer-owned object by both tenant/business ID and object ID.
- Never accept a request body’s `tenant_id`, role, entitlement, price, usage, or ownership flag as authority.
- Keep Social and Directory databases/installations separate; link same-email accounts through the approved fail-closed bridge only when its secret and verified-email requirements are satisfied.

### 2. Editorial memory adapter

Create a bounded, indexed cross-site DTO service rather than direct cross-database writes. Minimum fields: immutable record ID, site, post/listing/event ID, canonical URL, title, slug, summary fingerprint, topic/intent, category/place IDs, source IDs, image rights state, publication status/time, maintenance time, and conversion goal. Enforce site allowlists and pagination. Do not expose drafts or private contact data to an unauthenticated caller.

Run `bds_intel_duplicate_decision`, `bds_intel_quality_decision`, and `bds_intel_cadence_decision` before the existing publication gate. A pass means eligible for that gate, never direct publication. Preserve `promote: false` as a separate hard stop.

### 3. Engagement memory adapter

Store a tenant-scoped conversation record, inbound provider ID, outbound idempotency key, intent, sentiment, qualification, consent basis, opt-out, frequency counter, escalation, provider delivery ID/status, and timestamps. Use unique constraints on `(tenant_id, provider, inbound_id)` and `(tenant_id, idempotency_key)`. Encrypt provider tokens through the existing secret mechanism; never include them in the record returned to Make.

### 4. Conversion adapter

Read products from the authoritative catalog. Convert catalog rows to explicit DTOs with product ID, active state, cents, currency, features, and the verified BrandDad checkout URL. Use `bds_intel_conversion_decision`; resolve all displayed price/copy/URL from the catalog after the decision. Do not change any approved price, photo, or page design.

### 5. Billing and entitlement adapter

- Verify Stripe/WooCommerce webhook signatures before normalization.
- Persist the provider event ID under a unique constraint before provisioning.
- Normalize only `checkout.session.completed` and `invoice.paid` into the initial entitlement-granting path.
- Call `bds_intel_billing_event_decision` with server catalog mappings and exact cents/currency/environment.
- Treat `no_op_duplicate` as HTTP success with no new task, credit, or entitlement.
- Reconcile amount, currency, product, price, customer, order, and live/test environment before provisioning.
- Provision idempotently in one transaction; enqueue onboarding only after commit.

For AI Business Essentials, enforce card required, seven-day trial, then $29.99/month unless canceled. Do not call the trial free. Allowances: health summary 1, social drafts 10, local SEO report 1, review-response drafts 5 per monthly period.

Reserve one allowance unit atomically before FormWise. A suggested table uses a unique `reservation_key`, business ID, operation, period key, state (`reserved`, `committed`, `released`), request ID, provider execution ID, cost units, and timestamps. Only a stored, tenant-validated deliverable may commit usage. Failure releases the reservation. Duplicate requests return the existing result.

### 6. FormWise adapter

- Keep API credentials server-side and per approved workspace.
- Build context only from the authenticated business and approved tool contract.
- Validate input and output against the pinned JSON schema.
- Cap input/output size, timeout, concurrency, and per-tenant/monthly spend.
- Treat FormWise output as untrusted; never render raw HTML or execute a returned URL/tool call.
- Run the structured review and fact check before storage.
- Drafts remain review-required before publication.

### 7. Monitoring and recovery adapter

Use states `pending`, `running`, `awaiting_customer_approval`, `completed`, `failed`, and `cancelled`. Store safe error codes, attempt count, next attempt, correlation/request ID, and provider ID; do not store secrets or unnecessary prompt content in logs. Apply `bds_intel_retry_decision`. Add a staff-visible dead-letter queue and emergency pause flag per provider/tenant.

## Feature flags (default off)

- `bds_intelligence_editorial_enabled`
- `bds_intelligence_engagement_enabled`
- `bds_intelligence_conversion_enabled`
- `bds_intelligence_formwise_enabled`
- `bds_intelligence_customer_execution_enabled`
- `bds_intelligence_social_send_enabled`

The send flag must remain off during the current hold. Customer execution remains off until entitlements and metering pass staging tests. LinkedIn must not be accessed during the restriction.

## API requirements

Any new REST route must use a namespaced version, HTTPS, explicit method, strict permission callback, server-derived tenant, explicit request DTO, explicit response DTO, maximum body/list size, per-user/tenant/IP rate limit, `Cache-Control: no-store` for private state, and stable error codes. No endpoint may return secrets, raw provider objects, arbitrary user metadata, or another tenant’s records.

Do not create a generic remote-URL fetcher for images, sources, or websites. Use approved on-site media IDs or a separately reviewed fetch service with DNS/IP/redirect controls.

## Deployment order

1. Create a clean Cursor branch from the current shared base and confirm no conflicting edits.
2. Add adapters and migrations behind flags; do not edit the core library.
3. Run PHP lint, unit tests, WordPress REST permission tests, object-level cross-tenant tests, idempotency/concurrency tests, and provider failure tests.
4. Stage on both WordPress installs with separate credentials and empty/synthetic customer records.
5. Verify no existing catalog, checkout, customer order, editorial, navigation, or design behavior changes while flags are off.
6. Enable one non-consequential intelligence function in staging; keep publishing/sending/charging/customer execution off.
7. Complete the final Rafter review and reconcile findings.
8. Back up, document rollback, deploy the integration plugin only, and smoke-test.
9. Hand exact enabled flags and endpoint versions to ChatGPT for Make mapping. Do not alter existing Make scenarios during deployment.

## Acceptance tests

- Cross-tenant object request returns 404/403 without revealing existence.
- Duplicate provider/payment/event request produces one stored record/task/result.
- Off-domain checkout URL is rejected.
- Mismatched price/currency/environment is held.
- Expired trial, missing card state, past due, cancellation, or exhausted allowance blocks execution.
- Provider failure releases a reservation; validated success commits exactly once.
- Model output containing unknown fields, HTML/script, invented facts, cross-tenant data, or a tool/URL action is held.
- Social fourth weekly article and Directory second same-day article are held.
- Cancelled/expired event is excluded.
- Opt-out/frequency/escalation prevents send.
- All flags off reproduces current production behavior.

## Rollback

Disable all six flags first. Stop new workers. Let in-flight jobs reach a safe terminal state or mark them for staff review. Remove only the new integration plugin after confirming no queue depends on it. Do not drop data during emergency rollback. Restore code from the predeployment backup if required, then reconcile reservations, webhook events, and provider delivery IDs before re-enabling anything.
