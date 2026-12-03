# Cursor Handoff — Customer Fulfillment and Revenue Intelligence

Branch: `codex/customer-fulfillment-intelligence-20261203`

Cursor is already deploying the separate package from commit `e3a8c908`. Do not replace, edit, or duplicate those production adapters. Integrate this package only after that deployment is stable and by adding a separate versioned customer-fulfillment module behind default-off flags.

## File ownership

Codex owns this folder's architecture, catalog analysis, pure decision library, JSON contracts, API contract, tests, and handoffs. Cursor owns production WordPress adapters, migrations, background workers, dashboard UI wiring, deployment, and rollback.

Do not modify existing Make scenarios, live product prices/photos/pages, LinkedIn, or provider accounts as part of this integration.

## Reuse before adding

Inventory existing `/ai/tools`, `/trial`, `/account/status`, `/reports/value`, and `/ai/jobs` implementations. If they already satisfy a contract in `API_CONTRACTS.md`, adapt the response/domain service instead of creating a second route or data model. Preserve current signed-out HTTP 401 behavior.

## Suggested domain stores

Reuse equivalent tables where present. Otherwise use WordPress-prefixed tables with explicit migrations and rollback-safe additive changes.

### Fulfillment jobs

Fields: opaque job reference, tenant/business ID, customer/user ID, order/subscription/product IDs, contract/workflow/operation, state, request/idempotency key, input reference (not unbounded raw body), output reference, review version/decision, provider execution ID/status, safe error code, attempt/next-attempt, created/updated/completed timestamps.

Indexes/constraints:

- unique `(business_id, idempotency_key)`
- unique provider execution ID where non-null
- index `(business_id, state, updated_at)`
- index `(state, next_attempt_at)` for workers

### Usage ledger

Append-oriented entries: business/customer, entitlement/period, operation, job, units, state (`reserved`, `committed`, `released`), request/reservation key, cost microdollars, timestamps. Unique reservation key. Updates use a transaction and compare/lock the allowance row so concurrent requests cannot overspend.

### Customer business profile

Tenant-scoped allowlisted fields only. Do not store OAuth/provider tokens in this table. Website URLs are facts; this layer does not fetch them.

### Provider cost ledger

Product, workflow, provider, job, actual units/rate/cost, currency, source provider record ID, recorded time. No credentials or raw provider body. Rates are versioned; actual provider cost wins over estimates.

### Job events/audit

Actor (customer/staff/service), job, prior/new state, safe event type, request ID, provider ID where applicable, timestamp. No prompt/customer body or secret in audit logs.

## Integration order

1. Load `branddad-intelligence/bds-intelligence-core.php`, then `branddad-fulfillment/customer-fulfillment-core.php` in the new module.
2. Parse and validate the three pinned JSON contracts at build/deploy time; fail the module closed on invalid/missing versions.
3. Reconcile the live catalog against `service-catalog-snapshot.v1.json`. The snapshot is not runtime authority; report drift and require a reviewed contract update.
4. Resolve the duplicate Website Improvement products (53645 and 53082) and IMDb 50083 price/copy mismatch through an explicit owner/catalog decision. Do not silently edit them.
5. Implement read-only dashboard/profile/allowance/job views first behind `bds_customer_dashboard_v1`.
6. Add transactional job and usage stores; run concurrency/idempotency tests.
7. Implement FormWise adapter with strict input/output schema, tenant-only context, timeout, cost cap, and no tools/actions.
8. Enable synthetic/staging execution only. A validated stored deliverable commits usage; all other terminal failures release it.
9. Add approval state without publishing/sending.
10. Add admin profitability and read-only reconciliation views.
11. Run the final Rafter review on the actual adapter/migration/network diff before production enablement.

## Exact execution transaction

1. Authenticate customer and resolve owned business server-side.
2. Load live product/order/subscription and verified billing state.
3. Resolve exact fulfillment contract; block missing/disabled/restricted/ambiguous products.
4. Begin transaction and lock the entitlement-period allowance row.
5. Return existing job for duplicate request ID.
6. Check committed + reserved < limit and cost budget available.
7. Create job plus usage/cost reservation; commit transaction.
8. Queue provider work with the same request/idempotency key.
9. Validate provider response schema, tenant, facts, and scope.
10. Store sanitized deliverable and atomically commit usage, or release on failure.
11. Put drafts in `review_required`; customer approval does not publish.

## Required provider controls

- FormWise: server credential only; pinned published workflow; per-business context; no shared conversation IDs; input/output/token/time/cost caps; provider ID logged.
- MyMarky: draft/schedule only after separate authorized connection and approval; never during this integration test.
- DMChamp: consent/opt-out/frequency and delivery confirmation; never test-send.
- Money Robot: target and method quality approval; no automatic spam/link campaign; verified delivery report.
- Make: ChatGPT owns scenario configuration. WordPress exposes safe contracts; Cursor does not edit scenarios.
- LinkedIn: no access until restriction is cleared and separately authorized.

## Acceptance tests

- Anonymous calls to every customer/admin route return 401.
- Customer A cannot learn whether Customer B's business/job/result exists.
- Mass-assignment attempts for business ID, role, plan, price, allowance, billing, provider token, or verification are rejected.
- Duplicate request, payment event, worker delivery, and provider callback produce one job/result/usage commit.
- Concurrent final allowance requests allow only the purchased quantity.
- Failed/held output releases reservation and does not count as delivered.
- Mismatched tenant, facts, schema, price, currency, environment, or product stays held.
- Trial requires card state, expires after seven calendar days, then follows verified billing; never labeled free.
- AI Business Essentials limits are exactly 1 health, 10 social, 1 local SEO, 5 review drafts.
- Approval does not publish/send.
- Profit calculation excludes unpaid/failed/refunded revenue and includes reserved variable cost.
- All flags off preserve current production behavior.

## Rollback

Disable job submission and FormWise flags first, stop workers, retain job/ledger records, and release only audited orphan reservations. Dashboard reads can remain if stable. Remove the new module only after no worker/route depends on it. Never drop fulfillment/usage/audit data during an emergency rollback.
