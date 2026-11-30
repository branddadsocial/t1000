# Directory free-listing retirement guard — secure design

Date: 2026-11-30

## Purpose and fixed boundary

The approved Directory model gives new businesses one basic listing without the retired $6.99 activation purchase. Historical Activation orders, entitlements, accounting records, discounts, and customer access must remain unchanged. The correction is an additive Directory-only guard; it does not edit protected modules or delete/modify a product, order, entitlement, user, or subscription.

## Data flow and trust boundaries

1. Browser sends an untrusted HTTPS GET to the Directory.
2. WordPress resolves the configured home host and request path.
3. Only the exact `/membership-checkout/` path plus the normalized exact `tier=activation` value is intercepted for normal GET or checkout POST requests.
4. The visitor receives a temporary same-origin redirect to `/add-listing/`.
5. On the two approved public plan pages, fixed local presentation code replaces legacy new-customer Activation actions with the free-listing action and removes the obsolete comparison column/card.

The browser/WordPress boundary is untrusted. `REQUEST_URI` and `tier` are read as scalar strings, unescaped, normalized, and compared to fixed values. The target comes from `home_url()` rather than request input. No customer identity, order id, product id, email, payment token, or credential crosses the boundary.

## Authentication, authorization, and historical access

- The route guard is public because the retired checkout must be unavailable to both anonymous and authenticated new purchasers.
- It grants no privilege and does not infer membership from a request value.
- Existing Activation holders keep their stored entitlements and use the normal account/dashboard surfaces; historical order views are not routed through `/membership-checkout/?tier=activation`.
- Pro, Elite, Featured, account, listing, claim, cart, checkout, order, and subscription routes are not matched.

## Payment and integrity controls

- The change removes one obsolete new-sale entry point; it does not create a price, charge, refund, order, or cancellation.
- Exact path plus exact normalized tier matching prevents broad redirect behavior. GET reads the query tier; POST accepts the same exact tier from either the query string or a scalar form field.
- The same-origin fixed target prevents open redirect and query forwarding.
- The redirect is temporary (`302` for GET, `303` after POST) so browsers and caches do not permanently pin a migration decision or replay a checkout body to the free-listing page.
- The public UI includes no hidden purchase fallback for the retired tier. Direct requests are still guarded server-side.

## STRIDE and abuse cases

- Spoofing/elevation: no identity or privilege decision is made.
- Tampering/open redirect: no caller-controlled destination is accepted.
- Repudiation: no financial or customer record is written.
- Disclosure: no PII, order data, credential, or secret is read or emitted.
- Denial/loops: the target is a different fixed path and the handler exits immediately after `wp_safe_redirect()`.
- Abuse twin — a visitor crafts `tier=activation` to buy the retired plan: the exact request is redirected to free listing creation.
- Abuse twin — a visitor crafts a different tier or path to trigger the guard: the request is left unchanged.

## Deployment and rollback

- Deploy as a new MU-plugin after focused tests, full regression, Rafter code review, and one standard fast scan of the exact commit.
- Verify Select Your Plan, Featured Advertising, free listing, Pro, Elite, Featured products, account, and mobile widths 320/375/390/430.
- Rollback is exact-file removal; historical data is never part of rollback.

## Residual risk

Legacy wording may remain in raw upstream HTML before the local presentation correction runs. The server-side purchase guard is authoritative, so that text cannot create a new Activation checkout. A later protected-module release may remove the stale source wording at origin; this additive guard must not overwrite that module.
