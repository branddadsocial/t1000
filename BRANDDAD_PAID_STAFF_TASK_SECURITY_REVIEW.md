# Paid staff-task registry security review

Date: 2026-11-29

Review depth: OWASP ASVS L2 / Rafter surface-driven code review

Scope: `deploy/bds-assisted-submission-services-mu.php` 0.3.0 and `tests/assisted-submission-services-test.php`

## Result

The candidate is locally acceptable for staged review, but it is not production-approved until the exact stable release revision passes the required standard `rafter run` and hosted WooCommerce lifecycle acceptance.

## Controls reviewed

- **Payment boundary:** task creation requires WooCommerce's persisted `WC_Order::is_paid()` result. Checkout creation is not a fulfillment trigger.
- **Product identity:** the paid registry is a fixed server-owned allowlist. Registry products and Done-for-You use the actual order item's product slug. Browser or order-item metadata cannot impersonate them.
- **Quote boundary:** Done-for-You remains quote-first and creates a task only for a paid order created through WooCommerce admin after an accepted written scope. The change does not expose checkout, create a product, set a price, or charge a customer.
- **Replay/concurrency:** one atomic WordPress option claim plus the order task marker prevents duplicate gateway and status events from creating a second task.
- **Data minimization:** private notes contain fixed intake categories and staff instructions only. They do not contain passwords, tokens, payment data, request bodies, or customer-supplied evidence.
- **Cancellation/refund:** only an order with an existing paid-task marker and final `cancelled` or fully `refunded` status can add a stop/review note. The stop claim is idempotent, history is retained, and partial refunds do not automatically cancel remaining scope.
- **Injection/SSRF/file/SQL:** the change adds no public endpoint, request parser, SQL, shell, path, upload, deserialization, template evaluation, dependency, or outbound request.
- **Auditability:** order metadata records the task note id, UTC creation/stop timestamps, plugin version, and bounded fulfillment status.

## Tests reviewed

- Unpaid orders create no task.
- Confirmed payment creates exactly one task.
- Duplicate payment notifications create no duplicate task.
- All 17 allowlisted staff services require exact product identity and fixed intake/delivery instructions.
- Browser checkout cannot activate Done-for-You; copied metadata cannot impersonate it even on an admin-created order.
- Cancellation and full refund add one stop/review note; repeated events add none.
- Cancellation without a paid task and active/processing status add no stop note.
- Full repository regression: 49 Node contract files, 25 PHP behavior files, and 72 deployment PHP lints passed with zero failures.

## Remaining release gates

1. Preserve the exact reviewed source hash in `SHA256SUMS.txt`.
2. Run one standard Rafter scan on the final stable release revision after quota reset; do not use paid Plus without approval.
3. On staging, verify one safe paid order, one unpaid order, a replayed payment event, a cancellation, and a full refund without a real production charge.
4. Verify staff can see the private task and stop/review note, while customers cannot see private operational instructions.
