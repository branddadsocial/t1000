# Revenue Intelligence security review

Reviewed: 2026-12-03

Scope: disabled specifications, pure PHP decision functions, and synthetic tests in this directory. No endpoint registration, database access, billing adapter, affiliate provider call, message, experiment activation, production record, or deployment is included.

## API review

- **Object authorization:** proposed customer routes use `/me`; server derives tenant/business. Staff and service routes require separate explicit capabilities. The implementation adapter must scope every query by site + tenant + owner/business.
- **Function authorization:** revenue analytics, affiliate reconciliation, financial intake, and experiment administration have separate roles. Feature flags do not replace authorization.
- **Property authorization:** request contracts forbid client authority over tenant, price, entitlement, commission, revenue, cost, winner, and billing state. Customer DTOs exclude internal costs, fraud rules, provider bodies, and other-tenant identifiers.
- **Resource controls:** bounded arrays, event counts, recommendation count, pagination, body sizes, endpoint rates, daily generation limits, and experiment exclusions are specified.
- **Sensitive flows:** browser events cannot create revenue; financial events require a verified adapter; commission decisions never pay; experiments never activate or choose a winner; retention decisions never send.
- **SSRF/dependencies:** no server-side fetcher, upload, new dependency, or external integration code exists.

## Code review

- Strings, slugs, integers, finite numbers, lists, catalog sizes, event counts, and monetary amounts are bounded.
- Numeric product IDs are normalized to strings before strict ownership comparison; a regression test proves active products are excluded.
- Recommendations require runtime-active, fulfillment-ready catalog rows mapped to an existing fulfillment contract and within stated budget.
- Included allowances are returned before products; output is capped at three.
- Only verified, fresh performance signals drive derived capabilities; stale and unverified metrics are ignored.
- Financial attribution requires a verified adapter and deterministic SHA-256 dedupe key.
- Affiliate decisions require verified Partnero identity, consent/terms, no self-referral, no preexisting customer, and no refund/fraud hold. They neither message nor pay.
- Retention suppresses upsell on cancellation/opt-out and prioritizes fulfillment failures.
- Command-center aggregation excludes unverified and duplicate events and separates revenue, refunds, costs, and MRR.
- Experiment assignment is stable, consented, restricted to safe surfaces, and cannot deploy a winner.
- Executable code has no SQL, shell, network, HTML sink, dynamic include, credential, deletion, deserialization, file-write, or dependency surface. Test-only JSON reads use fixed repository paths.

## Automated checks

- PHP syntax: passed.
- Unit/contract tests: 53 passed, 0 failed.
- JSON parse: passed.
- `git diff --check`: passed.
- Local `rafter secrets`: zero findings. Rafter emitted a Betterleaks version-mismatch warning but completed with an empty results array.
- Remote Rafter SAST/SCA: not run. The user prohibited consuming a paid scan without approval, and the standard allocation was previously exhausted. A scan on the future production adapter remains a release gate.

## Release blockers

Any production adapter must undergo review on its exact diff, prove per-object authorization, use verified billing/Partnero events, implement durable idempotency and retention/deletion, reconcile metrics to sources, and pass staging tests for duplicates, refunds, opt-outs, cancellations, cross-tenant access, and feature-flag isolation.
