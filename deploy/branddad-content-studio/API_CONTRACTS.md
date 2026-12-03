# Content Studio API Contracts for Cursor

These are additive contracts, not live routes. Do not register them until Cursor's adapter has storage, authentication, media quarantine, cost controls and tests. Namespace: `/wp-json/bds-content/v1`.

## Shared controls

- Browser authentication: existing WordPress session plus `X-WP-Nonce`; credentialed same-origin CORS only. Never reflect arbitrary origins or use wildcard credentials.
- Customer identity, tenant, business ownership, plan, allowance, cost, rights/approval state and provider are server-derived.
- Customer resources are opaque UUIDs and owner-scoped in the domain query. Unknown and other-tenant IDs both return `404 resource_not_found`.
- Staff routes require a dedicated `manage_branddad_content` capability. Worker routes require a separate `execute_branddad_content_jobs` service capability/HMAC and are unavailable to customer/editorial credentials.
- JSON only, 256 KB maximum except the future signed upload transport. Unknown fields are rejected. Lists are cursor-paginated with maximum 50 items.
- All writes require `Idempotency-Key` (8–128 printable ASCII characters), scoped to tenant, actor, route and request hash for 24 hours.
- Error DTO: `{ "code": "stable_code", "message": "safe explanation", "request_id": "opaque" }`. Do not expose SQL, paths, prompts, provider bodies, tokens, other-tenant existence or stack traces.
- Feature flags default off: `studio`, `uploads`, `image_provider`, `video_provider`, `voice_provider`, `review_drafts`, `publishing`. This package never defines a publishing route.

## Customer routes

### 1. `GET /me/content-studio/summary`

Purpose: customer dashboard summary. Rate: 60/user/hour and 120/IP/hour.

Response:

```json
{
  "enabled": false,
  "brand_profile": { "status": "missing|incomplete|ready", "version": 0 },
  "allowances": [],
  "recent_projects": [],
  "holds": ["customer_execution_disabled"]
}
```

### 2. `GET /me/content-studio/brand-profile`

Returns only the caller's current profile and approved asset references. Rate: 60/user/hour.

### 3. `PUT /me/content-studio/brand-profile`

Allowlisted request fields:

```json
{
  "display_name": "Acme",
  "voice": "Direct, warm and practical",
  "audience": "Local homeowners",
  "text_color": "#FFFFFF",
  "background_color": "#111827",
  "accent_color": "#087CFF",
  "fonts": ["Inter"],
  "logo_asset_id": "asset_uuid",
  "logo_rules": "Use the white logo on dark backgrounds",
  "content_dos": ["Use plain language"],
  "content_donts": ["Do not promise results"]
}
```

Limits: strings 100–2,000 characters by field; arrays max 20; colors strict hex; logo must be an already-clean asset owned by the caller. Read-only fields (`tenant`, `owner`, `business`, `version`, `rights`, `approval`, `cost`) are rejected. Response returns an immutable new version and validation holds. Rate: 10/user/hour and 20/IP/hour.

### 4. `GET /me/content-studio/assets`

Returns clean caller-owned metadata only: ID, type, dimensions/duration, checksum, rights status, created/expiry times and thumbnail delivery reference. Never returns storage paths, provider IDs or original metadata. Rate: 60/user/hour.

### 5. `POST /me/content-studio/assets/intake`

Future upload-init route. It remains `503 feature_disabled` until quarantine/scanning exists. Request allowlist: `display_name`, declared MIME, byte size, checksum, intended use and rights assertions. The server chooses the object key, upload origin, limits and expiration. It must not accept a storage path or arbitrary callback URL. Rate: 10/user/hour, two concurrent, plan byte quota.

### 6. `GET /me/content-studio/sources`

Returns immutable source manifests owned by the caller. Rate: 60/user/hour.

### 7. `POST /me/content-studio/sources`

Creates a source manifest from pasted approved text or references to caller-owned clean assets. It does not fetch `canonical_url`. Required: `source_type`, `title`, `verified_facts[]`, `rights_assertion`; optional canonical URL is stored as data only. Maximum 20,000 characters and 100 facts. Rate: 20/user/hour.

### 8. `POST /me/content-studio/projects`

Request:

```json
{
  "workflow_id": "instagram_carousel",
  "source_id": "source_uuid",
  "brand_profile_version": 3,
  "output_specs": ["instagram_portrait"],
  "language": "en",
  "brief": "Explain the three practical steps",
  "asset_ids": ["asset_uuid"]
}
```

The domain verifies workflow, source, profile, every asset, entitlement and tenant ownership. It creates `draft`; it does not reserve cost or call a model. Rate: 20/user/hour.

### 9. `GET /me/content-studio/projects/{project}`

Returns customer-safe project state, immutable versions, holds, estimate, preview/delivery references and approval history. Excludes prompts, provider bodies/IDs, cost internals, staff notes and storage paths. Rate: 120/user/hour.

### 10. `PATCH /me/content-studio/projects/{project}`

Only a mutable draft may change. Allowlist: `brief`, `output_specs`, caller-owned `asset_ids`, `language`. Changes create a new version and invalidate prior quote/preview. Rate: 20/user/hour.

### 11. `POST /me/content-studio/projects/{project}/validate`

Runs deterministic brand, source, rights, duplicate and platform checks only. No provider/model call. Response: `eligible`, `holds[]`, `warnings[]`, `quality_preview`. Rate: 30/user/hour.

### 12. `POST /me/content-studio/projects/{project}/quote`

Reads the versioned cost catalog and returns low/high/reservation estimates and excluded/unmeasured components. Missing provider/FormWise/worker cost returns a hold. It does not charge or reserve. Rate: 20/user/hour.

### 13. `POST /me/content-studio/projects/{project}/generate`

Future execution route. Preconditions: enabled contract, paid/valid entitlement, clean validation, current cost evidence, available allowance/budget, no active version job, idempotency. In one transaction reserve allowance and cost, create one job, then enqueue after commit. It remains `503 feature_disabled` in this package. Rate: two active jobs/customer, 10 requests/hour.

### 14. `GET /me/content-studio/jobs/{job}`

Returns safe state (`pending|running|held|preview_ready|awaiting_approval|completed|failed|cancelled`), progress band, generic error code, reserved/used customer allowance, timestamps and preview reference. Rate: 120/user/hour.

### 15. `POST /me/content-studio/projects/{project}/approval`

Request: `{ "project_version": 4, "decision": "approve|request_changes", "note": "..." }`. Approval is immutable and applies only to the exact checksum/version. It never publishes, sends, schedules or connects an account. Rate: 20/user/hour.

### 16. `POST /me/content-studio/repurpose`

Creates a bounded plan, not executions. Request: source ID/version, output IDs, brand-profile version and language. The server generates deterministic dedupe keys and skips existing active derivatives. Maximum 12 outputs. Rate: 10/user/hour.

### 17. `GET /me/content-studio/usage`

Returns customer allowances, committed/reserved/remaining counts, storage usage and plan-safe cost status. It never returns provider wholesale cost. Rate: 60/user/hour.

## Staff routes

### 18. `GET /staff/content-studio/profitability`

Capability: `manage_branddad_content`. Query: date range (max 366 days), optional product/contract, cursor. Returns measured revenue, settled variable cost, contribution, margin, missing-cost holds and excessive-usage flags. No estimated values are labeled actual.

### 19. `GET /staff/content-studio/reconciliation`

Read-only discrepancies: paid plan without entitlement, entitlement without paid authority, duplicate active job, unsettled reservation, missing rights, expired preview, cost overrun. It never auto-mutates billing, entitlements or customer work.

## Internal worker routes

### 20. `GET /internal/content-studio/jobs/queue`

Dedicated service identity only. Cursor pagination, max 20. Returns bounded job envelopes with opaque asset/source references and pre-authorized cost ceiling. It never returns customer credentials, billing data or arbitrary target URLs. Maximum 60 requests/minute per service identity.

### 21. `POST /internal/content-studio/jobs/{job}/result`

Dedicated service identity, 256 KB JSON maximum, idempotency required. Allowlist: job/version IDs, state, output manifest/checksums, measured provider usage/cost evidence, quality checks, stable error code and callback delivery ID. The server revalidates job ownership, active attempt, cost bound and allowed state transition. Duplicate delivery acknowledges without second settlement.

## Required negative tests

- anonymous and missing-nonce writes;
- customer A reading/writing customer B profile, source, asset, project, job or approval;
- client-supplied tenant, owner, entitlement, approval, cost, provider or publish fields;
- stale project version approval;
- duplicate idempotency with different body;
- missing rights, bad contrast, unsupported claim and duplicate derivative;
- upload MIME/signature mismatch, path traversal, symlink and oversized file once intake exists;
- replayed worker callback and cost above reservation;
- provider error retry without duplicate allowance/cost settlement;
- all execution/publishing flags off.
