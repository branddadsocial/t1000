# Cursor handoff — Revenue Intelligence

Branch: `codex/revenue-growth-intelligence-20261203`

## Ownership

This package owns only deterministic revenue/growth decision specifications and tests. Cursor retains production adapters, database migrations, public pages, dashboards, checkout, Directory interfaces, and deployment. Do not copy this package over existing adapters wholesale.

## Integration sequence

1. Reuse the existing 98-product runtime catalog and 19 fulfillment contracts.
2. Enrich candidate rows server-side with `runtime_active`, `fulfillment_ready`, current price, billing type, and existing ownership.
3. Call the pure decision layer from an existing customer recommendation endpoint or implement the contract only if no equivalent exists.
4. Store attribution as append-only normalized events with unique provider IDs and dedupe keys.
5. Build the command-center DTO from verified adapters and stored aggregates; do not calculate revenue from browser events.
6. Keep Partnero authoritative. Implement reconciliation as read-only until agreement and adapter tests pass.
7. Keep experiments disabled until assignment, exposure, outcome, guardrail, consent, and rollback tests pass.

## UI behavior

- Show one primary recommendation and no more than two alternatives.
- Show included plan work before an upsell.
- Display why the recommendation fits and the evidence date/source.
- If no verified fulfillment-ready fit exists, show a useful next step or human handoff—not an invented product.
- Keep browsing public. Do not require membership merely to inspect businesses, categories, cities, or events.
- Preserve visible cancellation and do not use countdowns, fake scarcity, fake testimonials, or guaranteed outcomes.

## Cursor issues from the audit

- Reconcile the verified checkout truth for the Business Essentials trial; current public language is inconsistent with the card-required project requirement.
- Reduce repeated Services-page offer blocks through progressive disclosure without hiding the catalog.
- Defer nonessential Directory profile fields until after account creation where the existing backend permits.
- Ensure old Directory shop/catalog surfaces do not mix unrelated Social products into the discovery journey.
- Keep Featured checkout contextual: listing eligible → checkout; listing missing → claim/create; checkout unavailable → request.

## Acceptance

- Cross-tenant recommendation, attribution, affiliate, and experiment access denied.
- Existing active products are not recommended again unless an explicit compatible add-on rule exists.
- Unready or inactive products never appear.
- Browser events cannot create revenue.
- Repeated payment/affiliate events do not duplicate conversion or commission.
- Opt-out and cancellation suppress upsell/follow-up.
- Failed fulfillment is prioritized before new sales.
- Command-center metrics reconcile to verified source events.
