# BrandDad Customer Fulfillment Intelligence

Advanced customer-service, dashboard, growth, SEO, profitability, and recovery decision layer for independent Cursor integration.

## Included

- `ARCHITECTURE.md` — secure design, trust boundaries, job/usage model, threat model, and recovery.
- `SERVICE_CATALOG_AUDIT.md` — all 98 public Social products mapped to one of 19 fulfillment contracts.
- `service-catalog-snapshot.v1.json` — dated public engineering snapshot; WooCommerce remains runtime authority.
- `fulfillment-contracts.v1.json` — automation class, provider roles, workflows, reviews, and blockers.
- `customer-workflow-contracts.v1.json` — eight strict FormWise/customer AI workflows.
- `customer-fulfillment-core.php` — side-effect-free dashboard, fulfillment, recommendation, SEO, profitability, state, retry, and reconciliation decisions.
- `API_CONTRACTS.md` — exact customer/admin contracts for Cursor.
- `CURSOR_HANDOFF.md` — production integration, transaction, migration, test, and rollback requirements.
- `CHATGPT_MAKE_HANDOFF.md` — future Make/FormWise orchestration; no current scenario change.
- `PROFITABILITY_POLICY.md` — cost accounting, margin guardrails, and alert policy.
- `tests/run.php` — deterministic local tests.

## Current safety status

Every fulfillment contract is disabled by default. This branch does not authenticate customers, expose REST routes, persist data, execute FormWise, modify Make, publish, message, charge, submit externally, launch SEO/social campaigns, or access LinkedIn.

## Local verification

```powershell
php -l deploy/branddad-fulfillment/customer-fulfillment-core.php
php -l deploy/branddad-fulfillment/tests/run.php
php deploy/branddad-fulfillment/tests/run.php
Get-Content -Raw deploy/branddad-fulfillment/service-catalog-snapshot.v1.json | ConvertFrom-Json | Out-Null
Get-Content -Raw deploy/branddad-fulfillment/fulfillment-contracts.v1.json | ConvertFrom-Json | Out-Null
Get-Content -Raw deploy/branddad-fulfillment/customer-workflow-contracts.v1.json | ConvertFrom-Json | Out-Null
git diff --check
```

No command above consumes Make, FormWise, Stripe, WordPress editorial, MyMarky, DMChamp, Money Robot, LinkedIn, or Rafter API allowances.
