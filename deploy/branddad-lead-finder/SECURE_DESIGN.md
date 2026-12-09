# BrandDad Lead Finder secure design

Recorded before implementation. Surfaces: auth, API, ingestion, data, threat model.

## Authentication and authorization

- **Who:** Make/ChatGPT is a service principal. Staff are WordPress administrators. Leads are not users.
- **AuthN:** HMAC-SHA256 with `BDS_LEAD_FINDER_HMAC` length >= 32. Derived key `HMAC(context, secret)` then `HMAC(timestamp + "\n" + sha256(body), derived)`. Empty or short secret **disables** the gate (HTTP 503). It does not open it. Constant-time compare. 300s timestamp window. Write routes require `X-Bds-Delivery` replay UUID. HMAC is `permission_callback` (`bds_lf_make_permission`) with no transients so WP REST Allow-header re-checks cannot burn replay. Replay UUID and hourly rate run once in the callback (`bds_lf_make_guard`).
- **Rejected primitives:** JWT, shared OpenAI Make HMAC (`BDS_OPENAI_MAKE_HMAC`), application-password reuse for this namespace, tenant id from the body.
- **AuthZ:** tenant is `bds_lf_tenant_from_host(home_url)`. Object reads/writes add `AND tenant = %s`. Other-tenant and missing rows both 404. Admin dashboard/CSV/stop require `manage_options`. Feature flags are release controls, not authorization.
- **Refuse-list:** no homegrown hashing of passwords, no `alg: none`, no internal-network skip. HMAC is the accepted service primitive (same family as PR 6 Make gate and Video Studio), dedicated secret, fail-closed.

## API

- Namespace `/wp-json/bds-lead-finder/v1`. Hidden from the index.
- Unknown JSON fields → 422. Body cap 64 KB. Pagination cap 50. Rate 60/route/hour keyed by IP+user+route.
- Client cannot set tenant, score, price, send, consent-as-authority on import, or catalog amounts.
- Write idempotency via `idempotency_key` on events.
- Errors are stable codes. Absence and cross-tenant look the same (404).
- Outreach/replies/conversions **record only**. `send` in every DTO stays false unless eligibility later returns true **and** T Dash has set both outreach flags. This plugin still does not dispatch DMChamp or SendFox.

## Ingestion

- JSON only. No YAML, XML, unserialize, pickle, file upload.
- Lead import allowlist: name, category, location, web, email, phone, social HTTPS, public wa.me, SEO, social activity, reputation, verification enum, source enum, dates, listing/creator/campaign ids.
- Phone 8–15 digits or empty. Never invented.
- Public wa.me is not WhatsApp consent. SendFox requires an opted-in Directory/news list, never cold, never mixed with Social follow-up.
- No user-supplied URL fetch (no SSRF). Directory discovery reads local `at_biz_dir` only. Authorized third-party APIs are not called unless already configured; none are purchased.
- CSV export prefixes `= + - @` cells.

## Data

| Field | Class | Notes |
|---|---|---|
| email, phone, public WA | PII | Stored for ops; hashed for dedup keys |
| HMAC secret | Secret | wp-config only; never in source, logs, or DTO |
| Catalog prices | Content | Live Woo/catalog functions; empty → no offers |
| Consent/unsub/reply | Audit | Required to stop outreach |
| Funnel counters | Derived | Observed only; not billed truth |

Row-level tenant isolation. Retention: operational until a deletion request; consent/suppression kept for the compliance window. Logs: request/job/lead ids, never HMAC, never raw bodies.

## Threat model (STRIDE)

```
[Make] --HMAC--> [WP REST] --tenant query--> [lf tables]
                     |-> live Woo catalog (read)
                     |-> Directory listings (read, Directory site)
[Staff] --cookie+cap--> [admin dashboard / emergency stop]
```

- **S:** Stolen HMAC: timestamp + replay UUID + 64k body + rate limit. Empty secret cannot be used as open. Admin cookie is WordPress session.
- **T:** Body hash in HMAC. Unknown fields rejected. Prices not taken from Make.
- **R:** Event rows with kind, lead_id, idempotency, timestamp.
- **I:** Status DTO has no secrets. 401/503 messages are generic. Catalog URLs host-allowlisted.
- **D:** 500/day discovery cap, 64k body, 60/hour, emergency stop, outreach cap default 0.
- **E:** No client role/tenant/price. Production send flags default false.

Abuse twins: cold WhatsApp from a public phone; SendFox Social follow-up mix; invented $29.99; restored abandoned Make lead webhooks; OpenAI spend while balance is negative. All fail closed.

## Residual

- Shared HMAC has a wide blast radius; rotate in wp-config. Workload identity would be stronger later.
- DMChamp WhatsApp was not connected as of the operator log; eligibility reports `dmchamp_unverified` until a real key exists. Do not invent it.
- Intelligence `/formwise` remains 403. Lead Finder does not call FormWise.
- Paid OpenAI remains halted. AI qualify requires both `BDS_LEAD_FINDER_AI_ENABLED` and `bds_openai_paid_may_run()`.
