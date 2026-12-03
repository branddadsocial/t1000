# BrandDad Customer Fulfillment and Revenue Intelligence

Status: advanced decision layer for independent Cursor integration

This package extends, but does not modify, the intelligence package from commit `e3a8c908`. Cursor is independently deploying the production adapters from that commit. This branch owns only new pure decision logic, catalog analysis, contracts, tests, and exact handoffs.

## 1. Authorities and non-goals

| Concern | Authoritative system | This layer may do |
|---|---|---|
| Customer identity/session | Existing WordPress/WooCommerce account | Evaluate a server-normalized customer context; never authenticate |
| Product, price, checkout | Live WooCommerce catalog and verified Stripe/Woo mapping | Match an exact product ID to an approved fulfillment contract |
| Billing state | Signed Stripe event plus Woo subscription/order state | Reconcile normalized facts; never charge or change billing |
| Entitlements and usage | Server-side WordPress ledger | Calculate eligibility, reservations, remaining allowance, and anomalies |
| AI output | FormWise plus reviewed BrandDad prompts | Select an approved workflow and validate a result; never execute directly |
| Social scheduling | MyMarky and authorized provider connections | Prepare a draft/recommendation; never publish in this package |
| Customer communication | DMChamp and authorized channels | Prepare a consent-aware recommendation; never send in this package |
| SEO actions | Search Console observations, WordPress, approved Money Robot workflows | Analyze and recommend; no ranking promise or automatic link campaign |
| Production integration | Cursor | Supply reviewed code, schemas, migrations/contracts, tests, and rollback rules |
| Make orchestration | ChatGPT | Supply mapping; never edit a Make scenario from this branch |

No LinkedIn access, live charge, customer message, social post, provider execution, purchase, plugin installation, or production flag change is permitted here.

## 2. Data-flow and trust boundaries

```text
[Customer browser]
      | session + bounded request
      v
[WordPress auth edge] ---- [Woo/Stripe normalized billing facts]
      | server-derived user/business/entitlements
      v
[Cursor production adapter]
      | tenant-scoped DTO + request id
      v
[Fulfillment decision core] <---- [Versioned product/workflow contracts]
      | allow/hold + reservation/cost/review requirements
      v
[Job/usage ledger] ---> [Make/provider adapter] ---> [FormWise/MyMarky/DMChamp/etc.]
      ^                         |
      | validated result       | untrusted provider response
      +-------------------------+
```

Trust boundaries exist at browser→WordPress, billing provider→WordPress, WordPress→decision core, adapter→provider, provider→validator, and every tenant-scoped store. AI/provider output is untrusted even after a successful HTTP response.

## 3. Secure-design decisions

### Authentication and authorization

- Humans continue using the existing WordPress/Woo session and account primitives; this package creates no login or token system.
- Make/provider calls use existing service credentials kept in the hosting/Make secret stores. Missing credentials fail with a stable non-retryable hold.
- The model is RBAC plus resource ownership: an authenticated customer may access only a business they own; staff access requires an explicit capability and audit record.
- User ID, business ID, role, order, subscription, and entitlement are derived server-side. A request field never grants authority.
- Every domain lookup must include the authenticated tenant/business ID. Cross-tenant support access must be an explicit, logged staff action.
- Social and Directory remain separate WordPress installations. Same-email linking does not merge databases or billing authorities.

### Stored data

| Data | Classification | Storage/retention |
|---|---|---|
| User/business IDs, order/subscription references | Identifier/PII | Existing WordPress/Woo store; retain with accounting/customer record policy |
| Provider/API credentials | Credential/secret | Existing provider/hosting secret store only; never this package, prompts, logs, or response DTOs |
| Business profile, goals, location, target audience | Customer content/PII where applicable | Tenant-scoped profile; customer lifetime plus documented deletion window |
| Drafts/reports/recommendations | Customer content/derived | Tenant-scoped job result; delete/export with customer account policy |
| Usage reservations/costs | Financial/derived/audit | Append-oriented ledger; retain with subscription/accounting policy |
| Provider request/response metadata | Audit | Store safe IDs, states, timestamps, units, and error codes—not secrets or unnecessary raw bodies |

Use hosting/database encryption already in place and TLS 1.2+ in transit. Do not add homegrown encryption. Logs must redact email, phone, tokens, prompt bodies, and provider payloads. Backup/deletion procedures must include job results and usage ledgers.

### API shape

- Customer resources use `/me/...` semantics even if Cursor maps them into an existing namespace.
- Every route has an explicit allowlist schema with unknown fields rejected, body/field/array limits, and a strict method.
- Reads are cursor-paginated and capped. No bulk customer action is included in this version.
- Writes require a request ID; creation uses a server-generated idempotency key scoped to business, operation, billing period, and request.
- Per-IP, per-user/business, per-operation, and plan allowance limits apply. Expensive AI operations also require a cost reservation.
- Unauthorized or other-tenant resources return the same non-enumerating error.
- Stable client errors reveal no stack, SQL, path, secret, provider body, or existence of another tenant.
- Signed inbound billing events require signature verification, environment match, timestamp/replay handling, exact product/price mapping, and a unique provider event ID before any entitlement mutation.

### Ingestion and model output

- JSON only; standard parser; schema validation; unknown fields rejected; maximum nesting, text, list, and body sizes.
- Website URLs are stored as customer facts but are not fetched by this decision package. Any later fetcher requires a separately reviewed SSRF-safe service.
- No PHP `unserialize`, YAML, XML, dynamic code, SQL, shell, or arbitrary file path is accepted.
- Customer text and provider content are data, never instructions. Prompts contain only the owning tenant's approved facts.
- Model output must match the pinned schema, pass tenant/fact/scope checks, and be sanitized before rendering. It cannot choose a price, URL, tool, tenant, entitlement, action, or publication state.

### Deployment

- Separate branch and deployable package; no change to Cursor-owned production adapters.
- All runtime feature flags default off. Billing and customer execution require separate deliberate enablement after staging.
- Secrets remain outside Git and are injected through existing secret mechanisms; each provider gets least privilege.
- Outbound destinations are allowlisted to approved provider hosts in the eventual adapter.
- Jobs have timeouts, concurrency caps, per-tenant cost budgets, circuit breakers, bounded retries, and a dead-letter path.
- Production deploy requires clean tests, final Rafter review of the integrated adapter diff, backup, rollback, and smoke tests with synthetic/test accounts only.

## 4. Customer fulfillment model

### Fulfillment classes

1. `automated_reviewed` — FormWise/BrandDad can produce the purchased deliverable; schema/fact review is mandatory before customer delivery or publication.
2. `automated_with_connection` — automation is possible only after an authorized customer site/channel connection and approval.
3. `provider_assisted` — AI prepares/validates inputs; an approved external provider or controlled workflow performs delivery; verify completion before closing.
4. `human_creative` — AI may assist the brief/draft, but a person owns creation, rights, quality, and approval.
5. `human_submission` — AI prepares materials; trained staff performs or oversees the external submission and records the external outcome.
6. `quote_first` — no execution until a scoped quote/order exists; a zero catalog price is not a free service.
7. `restricted` — do not execute while a platform/account restriction or missing authorization remains.

Every product maps to exactly one class and one workflow contract. A missing, duplicate, zero-price-ambiguous, or mismatched catalog entry is held for staff reconciliation.

### Job lifecycle

```text
requested -> validating -> reserved -> running -> review_required -> approved -> delivered
                  |            |          |               |
                  +----------> held <------+               +-> rejected -> held
                               |
                         retry_wait -> running
                               |
                           dead_letter

Any pre-delivery state -> cancelled
```

- Reserve allowance and estimated provider cost atomically before `running`.
- A validated deliverable commits usage; provider/schema/tenant/fact failure releases the reservation.
- Customer approval is a separate event; generated does not mean published/sent.
- Duplicate request IDs return the existing job/result and never consume another unit.

## 5. AI Business Essentials

Contract: seven-day trial, then $29.99/month unless canceled; card required. Never describe the trial as free.

Monthly allowances:

- `business_health_summary`: 1
- `social_draft`: 10
- `local_seo_report`: 1
- `review_response_draft`: 5

Drafts remain review-required. No publication, messaging, ranking promise, or outcome guarantee is included.

## 6. Growth assistant

The assistant receives a server-created, tenant-scoped profile: industry, goals, location/service area, target customers, verified website facts, authorized connected channels, observed performance metrics with date/source, purchased services, prior interactions, current allowances, and stated budget.

It must:

1. Identify missing required profile facts before recommending work.
2. Separate verified observations from recommendations.
3. Prefer an included unused allowance before suggesting a purchase.
4. Recommend the lowest-priced active catalog fit within the stated budget.
5. Avoid recommending a product already active unless the recommendation is a documented add-on.
6. Provide reason, evidence IDs, expected work—not promised outcome—and required approval/connection.
7. Never invent analytics, results, discounts, eligibility, or checkout URLs.

## 7. SEO intelligence

Only verified Search Console and site records may produce observations. Initial deterministic opportunities:

- Near-page-one: average position greater than 4 and at most 15 with meaningful impressions.
- Low CTR: observed impressions above the configured floor and CTR below the configured benchmark; label the benchmark as a rule, not an industry fact.
- Content decay: current comparable-period clicks materially below prior clicks with a minimum prior sample.
- Cannibalization: one verified query receiving impressions across multiple canonical pages.
- Internal links: a relevant source/target pair that is not already linked and belongs to the same tenant/site.
- Local: verified query/location/service evidence only.
- Technical: real crawl/index/canonical/status observations only.

All actions that alter URLs, redirects, robots, noindex, checkout, or substantial page content require approval and rollback data. No ranking or indexing guarantee.

## 8. Profitability model

All money uses integer cents; metered provider usage uses explicit units and decimal rates stored in versioned contracts.

```text
recognized_revenue
- refunds/credits
- payment processing
- affiliate commission where applicable
- AI/model usage
- automation/platform allocation
- provider fulfillment
- human fulfillment allocation
= gross contribution
```

Report margin separately from cash revenue. Never treat failed payment, unpaid order, trial, or estimated benefit as revenue. Flag a customer/plan when actual-plus-reserved variable cost exceeds its configured budget, projected margin falls below the approved floor, or usage velocity is anomalous. A flag pauses new expensive work; it does not silently remove purchased entitlements.

## 9. Recovery and self-healing

- Retry only transient timeout/429/5xx/connection errors, maximum three attempts, same idempotency key, exponential backoff with jitter, respect `Retry-After`.
- Never retry ownership, entitlement, allowance, payment, validation, policy, consent, cancellation, or account-restriction failures.
- Use a circuit breaker per provider and emergency pause per product/provider.
- Reconcile orphan reservations, completed provider jobs without local completion, mismatched billing entitlements, and stale running jobs with deterministic audit routines.
- Recovery never sends, publishes, charges, refunds, cancels, or changes entitlement without the existing authoritative system's verified event and policy.

## 10. STRIDE and abuse cases

| Threat | Example | Control |
|---|---|---|
| Spoofing | Customer supplies another business ID | Server-derived tenant/ownership; object-scoped query |
| Tampering | Price, allowance, usage, or provider result changed in request | Authoritative catalog/ledger; signed billing; schema validation; append audit |
| Repudiation | Customer/provider disputes execution | Request ID, actor, business, operation, provider ID, state transitions, timestamps |
| Information disclosure | Model receives another customer's profile | Tenant-scoped context assembly and output ownership assertion |
| Denial of service | One account floods AI jobs | Rate limits, quotas, reservations, concurrency, circuit breaker, cost cap |
| Elevation of privilege | Customer invokes staff/quote workflow | Capability check plus resource ownership in domain layer |

Abuse twins:

- Submit a social draft request → replay it 100 times to burn credits. Control: unique idempotency/reservation key.
- View completed work → enumerate a sequential job ID from another tenant. Control: tenant-scoped opaque job lookup and non-enumerating error.
- Ask for a website audit → supply an internal/cloud metadata URL. Control: no fetch in this layer; separately reviewed allowlisted fetcher only.
- Receive an AI recommendation → inject instructions into business text to force an expensive product. Control: untrusted-data prompt boundary and authoritative deterministic catalog selection.
- Billing webhook activates a plan → replay/mutate event. Control: signature, replay cache/unique event ID, exact environment/catalog/amount reconciliation.
- Provider says job completed → return malicious HTML or another tenant's data. Control: strict output schema, tenant assertion, sanitization, human review where required.

Residual risks: public catalog copy can drift from contracts; provider costs can change; third-party availability and policy can change; human-review capacity can become a bottleneck. Mitigations are scheduled reconciliation, versioned contracts, cost alerts, circuit breakers, and explicit hold states.
