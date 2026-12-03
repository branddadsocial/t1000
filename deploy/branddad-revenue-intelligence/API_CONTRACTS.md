# Revenue Intelligence API contracts

Proposed namespace: `/wp-json/bds-revenue/v1`. Reuse an equivalent existing route before adding any route. These are contracts, not live registrations.

## Shared controls

- HTTPS only. Customer routes use the existing WordPress session and REST nonce; staff routes require explicit revenue/finance capabilities; service routes use a dedicated revocable identity.
- Server derives site, tenant, customer, business, membership, affiliate, order, subscription, catalog, cost, and consent state.
- JSON only, unknown fields rejected, 32 KB public body, 128 KB service body, bounded cursor pagination.
- Writes require `X-BDS-Request-ID` and `X-BDS-Idempotency-Key`. Duplicate keys return the stored result and create no second event.
- Private responses use `Cache-Control: no-store`. Other-tenant and absent objects both return a stable 404.
- Customer DTOs never include margins, fraud rules, provider payloads, prompts, internal notes, tokens, raw PII, or another tenant reference.

## Routes

### `GET /me/journey`

Returns the authenticated subject’s persona, completed verified steps, one next step, and reason. Rate: 60/user/minute. It does not create an account, listing, trial, order, or message.

### `GET /me/recommendations`

Returns included actions first and at most three verified products. Runtime input must include current catalog active state, fulfillment readiness, existing purchases, stated budget, profile, Directory state, and sourced observations. Rate: 10 generated responses/business/day; cached otherwise.

```json
{"included_actions":[{"allowance":"social_draft","remaining":4}],"products":[{"product_id":53755,"reason":"verified_fulfillable_fit"}],"rule_version":"1.0.0"}
```

Final name, price, scope, and checkout URL are resolved from the authoritative catalog after selection.

### `POST /events`

Public/account analytics intake. Allowlisted events only; maximum 20 campaign fields is not supported—only source, campaign, content type and opaque source record. Analytics consent required except verified operational/financial adapters. Rate: 60/user/minute, 120/IP/minute. Browser events cannot set revenue, cost, affiliate commission, or conversion status.

### `POST /internal/financial-events`

Dedicated verified billing adapter only. Accepts normalized purchase, renewal, refund, and cancellation records with provider event ID and signature-verification result already established by the adapter. Rate: 120/service/minute. A repeated provider event returns the existing record.

### `GET /me/attribution`

Returns safe first/last touch labels, related owned listing/event/article refs, and conversion milestones. It never returns raw cookies, IP, user agent, affiliate fraud state, or financial-provider data. Rate: 30/user/minute.

### `GET /me/retention-help`

Returns included-value actions and unresolved fulfillment problems. It never predicts personal behavior or hides cancellation. Rate: 10 generations/business/day.

### `GET /affiliate/me/summary`

Existing Partnero-linked affiliate only. Returns verified clicks/signups/conversions/eligible net revenue and pending/approved/adjusted commission aggregates supplied by the existing affiliate adapter. Rate: 30/user/minute.

### `GET /admin/affiliate-reconciliation`

Finance/operations capability. Read-only reconciliation candidates with evidence refs and holds. It never pays a commission. Cursor pagination, maximum 50, rate 30/staff/minute.

### `GET /admin/network-gaps`

Revenue/Directory analytics capability. Returns city/category observations meeting configured minimum searches, maximum supply, and window length. Counts are actual aggregates with source/window. Rate: 30/staff/minute.

### `GET /admin/command-center`

Revenue analytics capability. Returns daily recognized revenue, refunds, cost, gross profit, MRR, active subscriptions, registrations, trials, conversions, affiliate metrics, failed workflows, and prioritized evidence-based actions. Maximum range 366 days; rate 30/staff/minute.

### `POST /admin/experiments`

Experiment-admin capability. Creates a disabled draft only. Allowed surfaces: informational headlines, CTA labels, recommendation presentation, landing copy, registration sequencing, article conversion, affiliate onboarding. Checkout, billing, cancellation, consent, password, and recovery are forbidden. Activation is a separate reviewed action outside this package.

### `GET /admin/experiments/{opaque_ref}/results`

Aggregated exposures, outcomes, guardrails, sample sizes, and confidence inputs. No automatic winner. Rate 30/staff/minute.

## Feature flags

All default false: `bds_revenue_journey_v1`, `bds_revenue_recommendations_v1`, `bds_revenue_attribution_v1`, `bds_revenue_affiliate_v1`, `bds_revenue_network_v1`, `bds_revenue_retention_v1`, `bds_revenue_command_center_v1`, and `bds_revenue_experiments_v1`.
