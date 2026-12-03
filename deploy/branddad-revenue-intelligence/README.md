# BrandDad Revenue Intelligence and Growth Engine

Independent, execution-disabled extension of the existing BrandDad intelligence and fulfillment packages.

Included:

- Evidence-based customer journey audit.
- Recommendation rules over the existing 98 products and 19 fulfillment contracts.
- Included-value-first recommendations with a maximum of three products.
- Privacy-conscious attribution and duplicate prevention.
- Partnero-compatible affiliate eligibility and reconciliation decisions.
- International city/category network-gap decisions.
- Legitimate subscription-retention assistance.
- Verified-event Growth Command Center aggregation.
- Fail-closed experiment assignment with no automatic winner.
- Exact Cursor and Make handoffs.

Nothing in this package sends messages, changes prices, creates orders, pays commissions, activates experiments, modifies Make, publishes content, or writes production data. All runtime feature flags default off.

Start with `CUSTOMER_JOURNEY_AUDIT.md`, then `SECURE_DESIGN.md`, `API_CONTRACTS.md`, and the Cursor/Make handoffs. Machine-readable rules are in `revenue-engine.v1.json`; pure decisions are in `revenue-intelligence-core.php`; verification is recorded in `TEST_RESULTS.md` and `SECURITY_REVIEW.md`.
