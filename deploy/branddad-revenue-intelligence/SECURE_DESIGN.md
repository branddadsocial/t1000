# BrandDad Revenue Intelligence secure design

Status: independent, execution-disabled design. Written before implementation. Cursor production adapters, Make scenarios, Partnero, WooCommerce, Stripe, and customer records are not modified.

## Reuse decisions

| Concern | Existing authority | This package may do |
|---|---|---|
| Products, prices, checkout | WooCommerce and the 98-product catalog snapshot | Select an existing product ID; resolve live price and URL server-side |
| Fulfillment feasibility | The 19 fulfillment contracts | Exclude products whose verified contract is unavailable or held |
| Orders/subscriptions | WooCommerce/Stripe adapters | Read normalized verified states; never create or change billing |
| Affiliate program | Existing Partnero program | Prepare eligibility, analytics, and reconciliation decisions only |
| Customer identity | Existing same-email account model per site | Accept a server-issued opaque subject; never accept email as authority |
| Directory records | Existing Directory backend | Read verified aggregate counts and owned status; never create another directory |
| Customer execution | Customer fulfillment package from `d8b18376` | Recommend existing included work before a purchase |

## Data-flow and boundaries

```text
[Browser/customer] -> [existing WordPress auth + REST edge] -> [Revenue domain service]
                                                        |-> [tenant-scoped event/attribution store]
                                                        |-> [authoritative catalog + fulfillment state]
                                                        |-> [read-only verified aggregates]
[Staff browser] -> [staff capability gate] ------------>|-> [Growth Command Center DTO]
[Make/worker] -> [dedicated service identity] ---------->|-> [bounded queues, future/disabled]
```

Trust boundaries are browser-to-edge, edge-to-domain, domain-to-each site database, and domain-to-existing external adapters. Identity, schema, size, ownership, consent, and idempotency are revalidated at each boundary.

## Authentication and authorization

- Human routes reuse WordPress server-side sessions and REST nonces. No new password, JWT, or cross-site session is introduced.
- Customers use `/me` resources. User, business, tenant, membership, purchase, affiliate, and billing identity are derived server-side.
- Staff aggregate routes require an explicit revenue-analytics capability. Affiliate reconciliation requires a separate finance/operations capability.
- Service routes require a dedicated, revocable service identity with only the custom route capability. A customer or editorial credential cannot call them.
- Every object lookup is scoped by site + tenant + owner/business in the domain query. Other-tenant and absent resources return the same 404.
- Feature flags are release controls, not authorization.

## Data classification and retention

| Data | Class | Retention |
|---|---|---|
| Opaque subject/business/order/subscription refs | Identifier | Account/order policy; purge or irreversibly detach on deletion where legally allowed |
| Consent and opt-out history | Audit/compliance | Required compliance period |
| First/last-touch campaign fields | Derived analytics | 90 days for raw attribution, then aggregate |
| Purchase, renewal, refund, cost records | Financial/audit | Existing accounting policy |
| Recommendation evidence and version | Derived/customer | Current plus 12 months for explanation and dispute support |
| Experiment assignment | Derived analytics | Experiment life plus 90 days |
| IP/user agent | Not stored by this package | Edge may use transient keyed rate-limit hashes only |

No raw email, phone, WhatsApp message, card data, provider token, prompt, customer content, or full URL query string belongs in revenue events. Campaign parameters are allowlisted and length-bounded. Logs use request IDs and opaque references only.

## API and ingestion rules

- JSON only; reject unknown fields; maximum public body 32 KB; maximum service body 128 KB.
- Every array, string, number, date range, cursor, and enum has a server-side maximum.
- No request may set tenant, user, role, entitlement, price, commission rate, revenue, cost, conversion, or experiment winner as authority.
- Financial and fulfillment facts enter only from verified normalized adapters; browser analytics may record intent/visit events but never revenue.
- Writes require a request ID and idempotency key scoped to site + actor + event type. Provider event IDs are additionally unique.
- No server-side URL fetch, file upload, HTML rendering, deserialization, method override, or user-controlled SQL/sort field is introduced.
- Errors are stable and redacted; absence and unauthorized access are indistinguishable.

## Recommendation safety

The deterministic selector can only return products present in the authoritative catalog, mapped to an existing contract, marked active and fulfillment-ready by the server, within the stated budget, and not already owned. It recommends included allowances before a purchase, returns at most three products, and prefers the lowest-priced recurring fit. AI may explain a selected ID but cannot select prices, discounts, URLs, eligibility, urgency, or claims.

## Attribution and experiments

- Every conversion event has a unique provider/server event ID and deterministic dedupe key.
- First-touch is immutable inside its window; last-touch updates only from consented, allowlisted sources.
- Failed payments are never revenue. Refunds and cancellations are separate events, not destructive edits.
- Experiments use stable server-side assignment, mutually exclusive variants, minimum sample and duration gates, guardrail metrics, and no automatic winner deployment.
- Sensitive checkout, account, billing, cancellation, and consent screens are excluded from experiments.

## STRIDE and abuse controls

- **Spoofing:** existing sessions, explicit staff capabilities, dedicated service identity, server-derived tenant.
- **Tampering:** verified adapter events, immutable event IDs, idempotency, versioned rules, append-only financial corrections.
- **Repudiation:** request ID, actor + service identity, rule version, evidence refs, timestamps, and decision reason.
- **Disclosure:** minimal DTOs, no raw PII/provider payloads/internal margins in customer routes, redacted logs.
- **Denial:** per-IP/user/endpoint limits, cursor pagination, bounded arrays, cached aggregates, daily recommendation caps.
- **Elevation:** no client-provided roles/tenant/price/commission; object and function authorization at the domain layer.

Abuse twins: fake campaign events cannot create revenue; repeated clicks cannot duplicate conversions; an affiliate cannot refer itself or claim an existing customer; a user cannot enumerate another business; low usage cannot trigger unsolicited communication; experiments cannot alter checkout or cancellation; a model cannot invent or activate a product.

## Residual risks and release gates

- Cross-site same-email matching is not cryptographic identity proof. Until the existing account bridge is safely configured, each site stores local events and only approved server-side reconciliation links them.
- Partnero capability and commission agreements must be verified before reconciliation output becomes payable.
- Product readiness and recurring status must come from a current server catalog, not the engineering snapshot.
- Production adapters require a separate security review and available Rafter scan on the exact implementation diff.
- All feature flags and outbound communication remain off in this package.
