# BrandDad Intelligence Security Review

Review scope: the new architecture, deterministic PHP library, JSON prompt contracts, tests, and handoffs in this folder. Review method: Rafter secure-design guidance plus manual Rafter code-review checklists for API, LLM, and CWE surfaces. A remote paid Rafter scan was intentionally deferred to the final consolidated project gate to conserve the user's scan allowance.

## Result

No critical or high-risk issue remains in the local intelligence package. The package performs no consequential external action and is not production-enabled. Production adapters remain a required security gate.

## API surface

- The core defines no REST route and performs no network action.
- `CURSOR_IMPLEMENTATION_HANDOFF.md` requires per-function and per-object authorization, server-derived tenant identity, bounded DTOs, pagination/body limits, rate limits, no-store responses, stable errors, and separate credentials per site.
- The existing 17 website routes and their authentication/rate limits remain documented in `deploy/CHATGPT_MAKE_INTEGRATION_HANDOFF_FC3ACBE8.md`; this package does not change them.
- Third-party/provider state is never accepted as raw authority. Payment signatures are verified by the adapter before the normalized event reaches `bds_intel_billing_event_decision`.

## LLM surface

- Prompt contracts label source/customer/provider content as untrusted data and separate it from system instructions.
- Prompt inputs are bounded; output schemas reject additional properties and limit high-risk arrays/text.
- Model output cannot authorize publishing, messaging, charging, provisioning, entitlement, or URL selection.
- Customer/tenant context must be selected server-side. Cross-tenant output is explicitly held by `formwise_output_review`.
- No secret is placed in prompts. Raw payment/provider objects and private contact data are prohibited.
- Output must be parsed as JSON and validated. Raw HTML, executable content, model-created URLs, and tool calls are not accepted.
- Retry, concurrency, allowance, and monthly spend limits are required before production.

## PHP/CWE surface

- No SQL, shell execution, file write/read, deserialization, dynamic code execution, dependency addition, deletion, or remote fetch exists in the library.
- Text and list inputs are bounded before deterministic processing.
- Checkout URLs require HTTPS and an exact BrandDad host allowlist.
- SHA-256 idempotency keys contain no customer content.
- Billing decisions require verified signature state, allowed event type, exact catalog mapping, exact cents/currency, matching environment, paid state, and customer/order references.
- Duplicate verified billing events return `no_op_duplicate` and cannot request a second provision.
- Entitlements fail closed on ownership, billing state, trial card/expiry, feature, allowance, or request ID.
- Quality review fails closed on score, factual issues, blockers, verdict, and dimension-sum integrity.

## Threats addressed

- Cross-tenant access: server-derived tenant and object-scoped queries required.
- Prompt injection: untrusted-data separation plus strict output validation and no agency.
- Duplicate execution: stable keys, unique constraints, atomic reservations, and provider event IDs.
- Billing tampering: signed normalized events and exact authoritative catalog reconciliation.
- SSRF/open redirect: no fetcher; exact BrandDad checkout host allowlist.
- Excessive cost: bounded input/history/catalog, allowance reservation, rate/concurrency/spend caps, and three-attempt retry limit.
- Unauthorized communication: consent, opt-out, frequency, provider authorization, approval, and escalation gates.
- Editorial misinformation: verified facts/sources, claim mapping, fact error holds, and independent publication/promotion gates.

## Required production review

Before production enablement, Rafter must review the actual adapter diff because it will touch authentication, customer data, billing events, database queries, network endpoints, credentials, FormWise, and provider APIs. Re-run PHP/static checks and cross-tenant/idempotency tests after integration. Do not treat this local review as approval of code that Cursor has not written yet.
