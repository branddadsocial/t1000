# Release 0.68.0

- Replaces non-atomic post-meta ticket counting with dedicated transactional inventory.
- Adds expiring checkout holds tied to Stripe Checkout session expiry.
- Adds durable provider-event deduplication and an idempotent paid-order state transition.
- Adds conservative refund and dispute state handling without automatically reopening capacity.
- Adds Stripe API idempotency keys and fail-closed schema readiness checks.
- Defines the shared color/font tokens used by guided flows, tools, and the mobile concierge so declarations no longer fall back inconsistently.
- Replaces the expensive uncached padded location count query with a bounded 30-minute location index; this addresses the live `/all-locations/` timeout.
- Keeps `BDD_STRIPE_TICKETING_ENABLED` false pending staging concurrency, expiry, refund, dispute, and recovery testing.

No pricing, platform fee, payout policy, refund policy, or live ticket checkout was activated.
