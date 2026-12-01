# Featured Advertising secure design — 2026-12-01

## Scope

Polish the public Featured Advertising funnel and make the existing WooCommerce
purchase path carry one eligible Directory listing from the product form into the
paid order. Prices, SKUs, billing, capacity rules, and payment confirmation remain
authoritative on the server. The public fallback request remains non-billing.

## Data flow and trust boundaries

```text
[Browser]
  | GET featured/product page; POST add-to-cart or fallback inquiry
  v
[WordPress/WooCommerce edge]
  | validate user, product SKU, lane, listing ownership, field limits, capacity
  v
[Woo cart/session] -> [Woo order + order-item listing metadata]
  | paid status hook (processing/completed), idempotent order check
  v
[Featured grant store]
```

Trust boundaries are browser-to-WordPress, WordPress-to-WooCommerce session/order,
and paid order-to-featured grant. No new external API, credential, upload, URL fetch,
or client-supplied price is introduced.

## Input decisions

- The featured product is identified only through the existing allowlisted SKU map.
- `bds_feat_listing_id` is an integer and must reference a published `at_biz_dir`.
- The current WordPress user must own the listing through `_bds_claimed_by` or the
  listing author. A visitor cannot buy placement for another owner's listing.
- Product-page query-string preselection is advisory only and is validated again
  during add-to-cart and order creation.
- The public fallback inquiry keeps its existing nonce, honeypot, five-per-hour
  hashed-IP limit, allowlisted lane, sanitization, and field-length limits.
- Client totals, prices, product names, grant state, and payment claims are ignored.

## STRIDE review

- **Spoofing / elevation:** WordPress session identity and server-side ownership
  validation protect listing selection. A forged listing id fails closed.
- **Tampering:** the server derives the lane from the purchased product SKU and the
  price from WooCommerce. Order-item metadata is written only after validation.
- **Repudiation:** WooCommerce retains the order and line-item listing id; the
  existing featured audit log records activation and capacity failures.
- **Information disclosure:** the selector contains only listings owned by the
  signed-in user. Public output contains no email, token, or private metadata.
- **Denial of service:** no new endpoint or expensive work is introduced. Existing
  inquiry throttling remains. Listing queries are scoped to the signed-in user.
- **Duplicate fulfillment:** existing order-id idempotency remains authoritative;
  repeated paid-status notifications cannot create a second grant.

## Abuse twins

- Buy Featured for another business -> reject unless the listing belongs to the
  signed-in customer and is published.
- Forge a cheaper plan or lane -> derive lane and price from the allowlisted SKU.
- Replay a paid webhook/status transition -> existing order-id grant check returns
  without adding a duplicate.
- Submit an unpaid fallback request as proof of purchase -> store it only as a
  private request; never create a placement or payment state.

## Residual risks and safeguards

- A lane can fill between page view and add-to-cart. Capacity is rechecked at
  add-to-cart and again before activation; the customer is not promised inventory
  from page view alone.
- Existing direct product URLs remain reachable. Server-side validation still
  requires an eligible listing before the product can enter the cart.
- No live charge is used for verification. Tests cover server-side contracts and
  the public pages; a real purchase remains outside this change.
