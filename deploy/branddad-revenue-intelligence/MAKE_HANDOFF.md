# Make handoff — Revenue Intelligence

No Make scenario was inspected or modified for this assignment. ChatGPT owns Make.com.

When the website adapters exist and are enabled, Make may consume only the dedicated service routes documented in `API_CONTRACTS.md`. Use a separate least-privilege connection, bounded pagination, request/idempotency keys, exponential backoff, and a dead-letter path.

## Allowed future orchestration

- Pull a bounded queue of already-normalized recommendation explanation jobs.
- Pull consented affiliate onboarding or reactivation draft jobs.
- Deliver verified financial/affiliate adapter events to the website idempotently.
- Pull staff-only network-gap and command-center summary jobs.

## Prohibited

- Choosing products, prices, checkout URLs, affiliate rates, commissions, experiment winners, or revenue values inside Make.
- Sending unsolicited email, DM, or WhatsApp.
- Creating subscriptions, charges, refunds, payouts, listings, claims, or experiments.
- Sending raw PII, card data, provider payloads, prompts, or cross-tenant records.
- Treating a click, generated draft, WhatsApp open, or social impression as a purchase.

## Required website configuration before any scenario

1. Live dedicated service route and identity.
2. Exact schemas and feature flag enabled for that route only.
3. Test fixtures for duplicates, retries, opt-outs, refunds, and cross-tenant denial.
4. Confirmed Partnero and billing adapter event semantics.
5. Monitoring, dead-letter handling, and an emergency pause.

Until then, all Make modules for this package should remain absent or disabled.
