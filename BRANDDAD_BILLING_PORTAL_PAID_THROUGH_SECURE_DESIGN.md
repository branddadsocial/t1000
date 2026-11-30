# Billing portal and paid-through cancellation secure design

Date: 2026-11-29

Baseline: OWASP ASVS L2 and Rafter surface-driven secure design.

## Problem verified on production

- The installed WP Swings customer endpoint is `wps_subscriptions`; the backend account-status response currently generates a nonexistent `subscriptions` endpoint.
- Native WooCommerce order history and payment-method pages work, but the custom Account Hub purchase links omit the order id.
- The active subscription page exposes the authoritative next-payment date and a nonce-protected Cancel action.
- Current BrandDad AI lifecycle code removes the FormWise tier as soon as WP Swings writes `cancelled`, even when the customer has already paid through a later date.

## Proposed bounded change

1. Keep WooCommerce/WP Swings as the authority for order, subscription, payment method, next-payment date, and cancellation state.
2. Return the installed `wps_subscriptions` endpoint plus native Orders and Payment Methods URLs from the authenticated account-status API. Add no new billing mutation endpoint.
3. On each verified paid activation or renewal, copy only the authoritative integer `wps_next_payment_date` into `_bds_ai_paid_through` on that same subscription after validating it is in the future.
4. When status becomes `cancelled`, preserve the exact FormWise tier until `_bds_ai_paid_through`. Store `_bds_ai_cancel_at_period_end`, schedule the existing bounded revocation callback for just after that timestamp, and do not advance credits or change the Woo status.
5. `expired`, `on-hold`, and `paused` remain immediate revocation states. A cancellation with no trustworthy future paid-through timestamp also revokes immediately (fail closed against unearned access).
6. Reactivation after a verified paid order clears the pending cancellation marker and refreshes paid-through without resetting the allowance unless a new paid order exists.
7. Do not click the live Cancel control, submit a payment method, create an order, or charge/refund a card during acceptance.

## Data flow and trust boundaries

`[authenticated customer] -> [native Woo/WP Swings account page + nonce-protected actions] -> [WP Swings subscription status/next-payment metadata] -> [BrandDad lifecycle hook] -> [server-only FormWise tier removal]`

Boundaries are the customer session to Woo, Woo persisted state to BrandDad lifecycle code, and BrandDad server to the fixed FormWise API. The browser cannot provide a subscription id, paid-through timestamp, plan id, FormWise user id, or revocation decision to the BrandDad API.

## Stored data classification and retention

- `_bds_ai_paid_through`: derived billing timestamp copied from authoritative WP Swings metadata; retained with the subscription/order audit history.
- `_bds_ai_cancel_at_period_end`: derived operational timestamp; cleared on verified reactivation and retained after revocation as lifecycle evidence unless normal order/subscription retention removes the record.
- Existing FormWise user/plan UUIDs remain server-side identifiers. No credential, card data, email, request body, or customer content is added.
- Existing WordPress database encryption, backup, order retention, and access controls remain authoritative. No new key, cache, queue, file, or external data store is introduced.

## STRIDE and abuse cases

- **Spoofing/elevation:** only Woo/WP Swings hooks and persisted metadata drive the decision. The authenticated status route remains read-only and current-user scoped.
- **Tampering:** paid-through is refreshed only after an exact paid order and active subscription pass existing ownership/product validation. Browser query values cannot set it.
- **Repudiation:** the subscription retains paid-through, cancellation-at-period-end, access-removal time, access generation, and existing order notes/events.
- **Information disclosure:** the API exposes only site-owned account URLs, not order ids, subscription ids, nonces, payment tokens, FormWise ids, or private notes.
- **Denial/cost:** one scheduled event per exact subscription is deduplicated. Reconciliation stays capped at 25 records and cannot extend access beyond the recorded timestamp.
- **Abuse twin — early cancel to keep access forever:** the scheduled callback and bounded reconciliation both re-evaluate the timestamp and revoke after it passes.
- **Abuse twin — forge a later paid-through date:** no request field or public mutation exists; only the server-read WPS date after verified payment is accepted.
- **Abuse twin — cancel after failed renewal but retain access:** `on-hold`/`paused` and failed-renewal paths revoke immediately; they do not use the cancellation grace path.
- **Abuse twin — replay cancellation:** the existing removal marker, shared subscription lock, and scheduled-event dedupe keep revocation idempotent.

## Residual risks and release gates

- The installed WP Swings plugin controls the visible Cancel action and status transition; BrandDad does not replace it.
- Existing subscriptions need reconciliation while still active so `_bds_ai_paid_through` is populated before a later cancellation.
- Hosted acceptance must prove future cancellation schedules without removing access, due cancellation removes once, reactivation clears the pending marker without resetting same-cycle credits, and native portal links remain customer-owned.
- The exact final revision requires the standard Rafter scan after quota reset. Paid Plus is not authorized.
