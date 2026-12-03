# Customer Fulfillment API Contracts

Proposed namespace: `/wp-json/bds-customer/v1`

Cursor must first reuse an equivalent existing customer endpoint where one exists. Do not expose a duplicate route or duplicate data store merely to match these names. The contract—not the route spelling—is authoritative.

## Shared requirements

- HTTPS only; WordPress authenticated session for customer routes; explicit staff capability for admin routes. Cookie-authenticated writes require a valid WordPress REST nonce and same-origin credentialed CORS—never a reflected or wildcard origin.
- Server derives user and business identity. Requests never accept `tenant_id`, `business_id`, `user_id`, role, price, entitlement, used allowance, or billing state as authority.
- Resource queries include the authenticated business/owner scope. Unknown and other-tenant IDs return the same non-enumerating 404.
- JSON only; reject unknown fields; request body maximum 32 KB; strings/arrays use the limits below.
- Private responses use `Cache-Control: no-store`.
- Write routes require `X-BDS-Request-ID` (8–120 characters). Retries reuse it.
- No method override. No model/provider output is returned unvalidated.

## Shared errors

```json
{
  "code": "bds_customer_entitlement",
  "message": "This service is not available for the current account state.",
  "request_id": "request-safe-id",
  "retryable": false
}
```

| HTTP | Code | Meaning |
|---:|---|---|
| 400 | `bds_customer_invalid` | Schema/type/range/unknown-field failure. |
| 401 | `bds_customer_auth` | No valid customer session. |
| 404 | `bds_customer_not_found` | Resource absent or not owned; never distinguish. |
| 409 | `bds_customer_state` | Invalid job/state transition or stale version. |
| 422 | `bds_customer_entitlement` | Ownership, billing, feature, allowance, connection, or policy hold. |
| 429 | `bds_customer_rate` | Per-IP/user/operation rate or plan quota; include `Retry-After` only when retryable. |
| 503 | `bds_customer_provider` | Provider circuit open/unavailable; no usage committed. |

## 1. Dashboard summary

`GET /me/summary`

Authorization: authenticated user must own the selected/default business. If multiple businesses exist, selection is a server-stored account preference, not a query parameter granting access.

Response:

```json
{
  "business_ref": "opaque-business-ref",
  "plan": {"id": "ai-business-essentials", "billing_state": "active", "period_ends_at": "2027-01-03T00:00:00Z"},
  "profile": {"complete": false, "missing": ["target_customers"]},
  "allowances": {"social_draft": {"limit": 10, "used": 3, "reserved": 1, "remaining": 6}},
  "recent_work": [{"id": "opaque-job-ref", "operation": "social_draft", "state": "review_required", "updated_at": "2026-12-03T15:00:00Z"}],
  "primary_next_action": "complete_business_profile"
}
```

Limit: 60 reads/minute/user and 120/minute/IP.

## 2. Purchased services

`GET /me/services`

Response items contain only product ID/name, entitlement state, paid-through date, allowed operations, required connections, and safe next action. Price/checkout URL is read live from the authoritative catalog when needed.

Limit: 60 reads/minute/user.

## 3. Allowances

`GET /me/allowances`

Response:

```json
{
  "period": {"starts_at": "2026-12-03T00:00:00Z", "ends_at": "2027-01-03T00:00:00Z"},
  "operations": {
    "business_health_summary": {"limit": 1, "used": 0, "reserved": 0, "remaining": 1},
    "social_draft": {"limit": 10, "used": 3, "reserved": 1, "remaining": 6},
    "local_seo_report": {"limit": 1, "used": 1, "reserved": 0, "remaining": 0},
    "review_response_draft": {"limit": 5, "used": 2, "reserved": 0, "remaining": 3}
  }
}
```

Limit: 60 reads/minute/user.

## 4. List work

`GET /me/jobs?cursor={opaque}&limit={1..50}&state={allowlisted}&operation={allowlisted}`

Default limit 20; no offset enumeration. Response includes `items` and `next_cursor`. Job DTOs never contain prompts, secrets, raw provider bodies, internal staff notes, cost/margin, or another tenant reference.

Limit: 60 reads/minute/user.

## 5. Request work

`POST /me/jobs`

Headers: `X-BDS-Request-ID` required.

Request:

```json
{
  "operation": "social_draft",
  "objective": "Announce the verified holiday menu",
  "platform": "instagram",
  "source_record_ids": ["profile", "menu-2026"],
  "customer_input": "Keep it warm and concise."
}
```

Limits: objective 500; customer input 5,000; source IDs 20 × 120; platform and operation are allowlisted. The server loads sources by owner scope; source content is never accepted as an authority identifier.

Response `202`:

```json
{
  "job": {"id": "opaque-job-ref", "operation": "social_draft", "state": "requested"},
  "reservation": {"remaining_after": 5},
  "request_id": "request-safe-id"
}
```

Duplicate request ID returns the existing job with `200` and consumes no additional allowance/cost. Limits: 10 requests/minute/user, 20/minute/IP, plan allowance, maximum two running AI jobs/business, and per-provider cost budget.

## 6. View work/result

`GET /me/jobs/{opaque_job_ref}`

Returns the safe job state, timestamps, review requirement, validated deliverable, and customer-visible error/recovery status. Other-tenant/global numeric lookup is forbidden.

Limit: 60 reads/minute/user.

## 7. Approve or reject a draft

`POST /me/jobs/{opaque_job_ref}/approval`

Request:

```json
{"decision": "approve", "version": 3, "note": "Ready to use."}
```

Decision is `approve` or `reject`; note maximum 1,000; optimistic version required. Approval does not publish or send. It only advances the customer review state. Limit: 30/minute/user.

## 8. Business profile

`GET /me/business-profile`

`PUT /me/business-profile`

Writable allowlist: business name, industry, goals (max 10), location/service area, target customers, website URL as a fact only, brand voice, languages, stated budget range, and notification preferences. Read-only: user/business IDs, ownership, plan, role, entitlements, billing, usage, provider tokens, and verification status.

No server-side URL fetch occurs in this route. Limit: 10 writes/hour/user and 60 reads/minute.

## 9. Growth recommendations

`GET /me/recommendations`

The server assembles verified profile, included allowances, active services, stated budget, and observed metrics with source/date. Deterministic logic chooses included actions and an optional product ID; AI may explain the selection but cannot choose price or checkout URL.

Response includes `observed`, `actions`, optional authoritative `product`, `missing_information`, and `generated_at`. Limit: 10 generations/day/business; cached response otherwise.

## 10. Performance

`GET /me/performance?from={ISO-date}&to={ISO-date}`

Returns only measured records with source and date: tasks completed, drafts created/approved/published where provider-confirmed, website checks, captured leads, Directory views/clicks, and connected-platform metrics actually available. Generated, approved, submitted, published, and converted remain distinct.

Maximum range 366 days; limit 30/minute/user.

## 11. Request an additional service

`POST /me/service-requests`

Request:

```json
{"product_id": 53796, "need": "Prepare an IMDb submission pack", "budget_cents": 2999}
```

Product ID must be active in the authoritative catalog. The server ignores the supplied budget for pricing and returns the live verified price/checkout or a quote-first state. Maximum need 1,000. This does not create an order or entitlement. Limit: 5/hour/user.

## 12. Staff profitability

`GET /admin/profitability?period={YYYY-MM}&product_id={optional}`

Authorization: explicit BrandDad finance/operations capability. Returns aggregated recognized revenue, refunds, processing, affiliate, AI, automation, provider, human cost, contribution, margin, excessive-usage count, and source completeness. Never expose credentials, prompts, card data, or raw customer content.

Limit: 30/minute/staff user.

## 13. Staff reconciliation queue

`GET /admin/reconciliation?cursor={opaque}&limit={1..50}&type={allowlisted}`

Read-only in the first release. Items include safe customer/business/order/job references, inconsistency type, evidence timestamps/IDs, and recommended staff action. Automated mutation is false.

Limit: 30/minute/staff user.

## 14. Internal fulfillment queue

`GET /internal/jobs/queue?cursor={opaque}&limit={1..20}`

Authorization: dedicated per-site service user/Application Password with only the custom `bds_execute_customer_jobs` capability. It is not a customer/admin session and must not use a shared editorial credential. The route returns only `reserved` retry-ready jobs and a bounded, tenant-scoped source DTO; no email, phone, provider token, billing object, raw prompt, or checkout data.

Response:

```json
{
  "items": [{
    "job_ref": "opaque-job-ref",
    "request_id": "request-safe-id",
    "business_ref": "opaque-business-ref",
    "operation": "social_draft",
    "workflow_version": "1.0.0",
    "input": {"objective": "Verified objective", "verified_facts": [], "source_records": [], "locale": "en"}
  }],
  "next_cursor": null
}
```

Limit: 30/minute/service identity, maximum 20 items, and the worker must honor per-business concurrency already reserved by the website.

## 15. Internal fulfillment completion

`POST /internal/jobs/{opaque_job_ref}/result`

Authorization: the same dedicated capability; object must match the queued job. `X-BDS-Request-ID` and `X-BDS-Idempotency-Key` must match the stored job/reservation. Maximum body 256 KB because validated reports may exceed the public request cap.

Request:

```json
{
  "request_id": "request-safe-id",
  "provider_execution_id": "provider-safe-id",
  "outcome": "succeeded",
  "workflow_version": "1.0.0",
  "output": {},
  "provider_usage": {"input_units": 0, "output_units": 0, "cost_micros": 0}
}
```

`outcome` is `succeeded` or `failed`. The `output` must pass the stored operation's pinned schema, tenant/business reference, fact/source checks, and sanitization. The website uses the provider's execution ID and idempotency key to prevent duplicate delivery, commits usage only after a validated stored result, and otherwise releases or retains the reservation according to the bounded retry policy. Client-supplied provider cost is evidence only; reconcile it with an authoritative provider record before profitability reporting.

Limit: 30/minute/service identity. A repeated successful completion returns the existing result and never commits usage twice.

## Feature flags

All default false:

- `bds_customer_dashboard_v1`
- `bds_customer_job_submission_v1`
- `bds_customer_formwise_execution_v1`
- `bds_customer_recommendations_v1`
- `bds_customer_profitability_v1`
- `bds_customer_reconciliation_v1`
- `bds_customer_internal_worker_v1`

Enabling dashboard reads does not enable AI execution. Enabling FormWise does not enable publishing, messaging, or site changes.
