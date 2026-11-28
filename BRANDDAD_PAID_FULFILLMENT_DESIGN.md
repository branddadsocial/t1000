# BrandDad paid fulfillment boundary

Updated: 2026-11-28

## Shop path integrity and quote-first catalog repair

The live Shop currently exposes three human specialty records through links that
are rewritten to different low-cost AI products, and it renders direct checkout
buttons for managed products whose fulfillment is still quote-first. The repair
is additive: it does not overwrite the protected one-shot, launch, revenue, or
catalog modules; it does not edit a product, price, order, subscription, or
customer record.

```text
Public Shop HTML
  -> exact server-owned product id/slug map
     -> human specialty record: restore its own product URL
     -> verified self-service product: leave unchanged
     -> unverified managed product: Contact BrandDad / written scope

Direct add-to-cart request
  -> exact server-owned quote-only slug allowlist
     -> reject before cart mutation

Accepted quote
  -> staff-created Woo order for the canonical scoped product
  -> native Woo order-payment link
  -> persisted paid state
  -> existing idempotent staff task boundary
```

Trust boundaries are browser to WordPress, public HTML to WooCommerce catalog
state, and WooCommerce paid state to staff fulfillment. This change adds no API,
credential, webhook, user-provided URL, file upload, or new data store.

Security decisions:

- Human-only Times Square, IMDb approval/submission, and press distribution stay
  on their own existing product records. Exact ids `49750`, `50083`, and `49746`
  are used only to repair those three rendered Shop cards; the direct request
  path is matched against the exact existing slugs.
- The low-cost AI submission packs remain separate products and keep their own
  fixed URLs and prices. One product never impersonates another product's name,
  price, or purchase path.
- Complete AI, commissioned music, Done-for-You management, optional promotion,
  optional audience visibility, and the unverified AI Ads family are quote-first
  until their delivery and cost evidence is complete. A hidden button is not the
  control: product-layer and add-to-cart validation deny the exact slugs.
- The public Shop repair only replaces the exact purchase button inside a card
  whose exact product slug is present. Unrelated cards and verified self-service
  products remain byte-for-byte unchanged.
- Business Growth Consultation and BrandDad Complete Business Fix remain priced
  self-service products. A confirmed paid order creates exactly one private staff
  task through the existing atomic order claim; an unpaid order creates none.
- No endpoint is added, so there is no new BOLA, mass-assignment, rate-limit, or
  error-disclosure surface. WooCommerce remains authoritative for checkout and
  paid state.

STRIDE and abuse cases:

- Spoofing/tampering: request parameters cannot select the classification; only
  the server-owned exact slug/id tables do.
- Repudiation: accepted work still requires the Woo paid order and existing
  private task metadata.
- Information disclosure: the repair emits only public product names and links.
- Denial: one bounded pass over a small fixed map is used; no remote calls occur.
- Elevation: the change grants no capability and does not create an order.
- Abuse twin — guessed `?add-to-cart=` for a quote-only product: server validation
  rejects it even when stale HTML still shows an old button.
- Abuse twin — duplicate payment hooks for a consultation or Complete Business
  Fix: the existing atomic claim creates one task.
- Abuse twin — legacy human card rewritten to the AI pack: the outer integrity
  pass restores the exact original human product path after older buffers run.

Residual risks: host/page cache can temporarily show an old label, but the
server-side quote guard still denies the purchase. Human specialty fulfillment
continues to rely on its existing Woo product scope and staff process; this repair
does not claim those services are AI-fulfilled. Provider-specific automation
remains blocked until separately tested.

### Manual OWASP web-application review

- **A01 access control:** no authenticated route or customer mutation is added.
  Public cart authorization is reduced, not expanded: exact server-owned slugs are
  denied at the product layer and add-to-cart boundary
  (`deploy/zzzzzz-bds-dfy-quote-guard-mu.php:14-82`), and stale guarded carts are
  blocked before checkout (`:84-105`).
- **A02 cryptography:** no password, token, cookie, encryption, or new secret is
  introduced. The existing staff-task idempotency key continues to use SHA-256
  over the numeric Woo order id (`deploy/bds-assisted-submission-services-mu.php:311-314`);
  it is an internal collision-resistant key, not password hashing.
- **A03 injection:** product identity comes only from fixed slug/id maps
  (`deploy/00-bds-shop-path-integrity-mu.php:23-56`). Browser-controlled host and
  path values are compared against exact owned constants (`:13-20`, `:87-100`)
  and never reach SQL, shell, a template evaluator, or an outbound request. New
  customer-facing links are fixed and escaped by Woo/WordPress hooks
  (`deploy/zzzzzz-bds-dfy-quote-guard-mu.php:107-115`, `:135-153`).
- **A04 insecure design:** the control is layered: catalog presentation repair,
  product non-purchasability, add-to-cart denial, and stale-cart denial. A guessed
  checkout URL cannot bypass the presentation layer. Payment remains authoritative
  and unpaid orders return before any task claim
  (`deploy/bds-assisted-submission-services-mu.php:323-345`).
- **A05 misconfiguration:** the output pass is exact-host scoped, skips admin,
  REST, cron, and XML-RPC requests, makes no remote call, and caps processing at
  8 MB (`deploy/00-bds-shop-path-integrity-mu.php:135-159`).
- **A06 components:** no dependency or manifest dependency is added. PHP and Node
  dependency surfaces are unchanged.
- **A07 authentication:** no login/session behavior changes. WooCommerce's existing
  order ownership and payment state remain authoritative; this diff neither creates
  nor authenticates an account.
- **A08 integrity:** the release checksum manifest covers all three changed
  production files. Protected live catalog/launch/revenue/one-shot files are not
  overwritten.
- **A09 logging:** the one existing private Woo order note is the staff/audit record.
  The atomic claim and stored note metadata prevent duplicate gateway/status events
  from creating a second task (`deploy/bds-assisted-submission-services-mu.php:316-380`).
  No secret or request body is logged.
- **A10 SSRF:** N/A — no caller-provided or server-provided URL is fetched; the
  output pass performs string transforms only.

## Decision

WooCommerce's persisted paid state is the only authority that may create a staff fulfillment task. Creating a cart, reaching checkout, creating a pending order, or receiving an unverified/replayed notification is insufficient.

Done-for-You AI Management remains quote-first. Public buttons lead to Contact Us. After both sides accept a written scope, staff creates a pending WooCommerce order in the WordPress admin for the exact quote-only product and sends WooCommerce's native order-payment link. The paid-task handler recognizes that product only when the order was created through `admin`; a browser-created order cannot activate quote-only fulfillment. After Woo records payment, the same paid-task boundary creates one private staff task.

One-time submission products keep their immutable service metadata on the order line at checkout, but no staff task is created until the order is paid.

BrandDad Custom Business Automation remains a public base subscription at its existing WooCommerce price and checkout path. The first confirmed paid order creates one private onboarding task. Each later confirmed paid renewal order creates one private continuation task for that billing period. The task directs staff to deliver only the purchased base scope, collect the minimum onboarding facts, and obtain a separate written approval before any extra integration, usage, or charge. An unpaid, failed, cancelled, or merely created order creates no task.

The preserved AI Sales Assistant Basic and Plus subscriptions use the same paid boundary. Basic installation is limited to one approved website, up to 25 approved knowledge items, and one lead form. Plus is limited to one approved website, up to 75 approved knowledge items, and up to two supported integrations. Renewals create one continuation task for that paid billing period; they do not create a second installation or authorize work beyond the plan. Credentials must use an approved secure-access workflow and never appear in an order note.

## Data flow and trust boundaries

```text
Customer browser -> Woo checkout/order-pay -> payment gateway
       |                    |                       |
       | untrusted input    | BrandDad DB          | signed gateway callback
       +--------------------+-----------------------+
                            |
                   Woo canonical paid state
                            |
             paid-task idempotency claim (option)
                            |
             private Woo order note + audit metadata
                            |
                         Staff
```

Trust boundaries are browser to WordPress, gateway callback to WooCommerce, and WooCommerce paid state to staff fulfillment. BrandDad does not parse gateway payloads in this feature; the installed payment integration remains responsible for signature verification. This code rechecks `WC_Order::is_paid()` even when a paid-status hook fires.

## Security decisions

- Product/service identity comes only from allowlisted server data or the persisted Woo product slug; no request parameter supplies it.
- The quote-only product requires `created_via=admin`, so adding or guessing a public product URL cannot create a task.
- The public custom-automation product is recognized only from the actual WooCommerce product attached to the paid line item and the exact server-owned slug `branddad-custom-automation`. Submission metadata cannot impersonate it. The flow does not accept a scope, price, product id, or task label from browser input.
- `woocommerce_checkout_order_created` is not a fulfillment trigger.
- `woocommerce_payment_complete`, `woocommerce_order_status_processing`, and `woocommerce_order_status_completed` are recovery/retry triggers; all enter the same paid-state check.
- An atomic WordPress option claim is keyed to one order. It is retained after success and prevents concurrent or duplicate payment/status notifications from creating a second task, including with Woo HPOS enabled.
- If note creation fails, the claim is released so a later verified paid event can retry. If note creation succeeds but a later metadata save is interrupted, the retained claim still prevents duplicate work.
- The private order note records the task note id, creation time, and implementation version on the order for auditability.
- No public checkout, catalog visibility, product price, payment gateway, customer order, or live record is modified by this change.

## STRIDE and abuse cases

- Spoofing/tampering: a caller cannot create a task by invoking the function with an unpaid order; Woo's persisted paid state is revalidated.
- Repudiation: the private order note and order metadata identify the paid order and task creation time.
- Information disclosure: no customer facts are exposed by the staging report; it returns only fixed product identity and boolean checks.
- Denial/duplication: the atomic claim collapses retry storms into one task.
- Elevation: quote-only fulfillment requires an admin-created order. The feature adds no endpoint or capability.
- Abuse twin — abandoned checkout: a pending order is created but never paid. Expected result: no task.
- Abuse twin — duplicate gateway webhook: paid hooks fire more than once. Expected result: one task.
- Abuse twin — guessed Done-for-You product URL: a browser-created order exists. Expected result: no quote task.
- Abuse twin — abandoned custom-automation checkout: a pending order exists. Expected result: no onboarding task.
- Abuse twin — duplicate custom-automation payment/status events: the same paid order is replayed. Expected result: exactly one private task.
- Abuse twin — recurring renewal: a distinct paid renewal order is recorded. Expected result: exactly one continuation task for that billing period, without changing the subscription or charging again.

## Residual risk

The paid-task handler relies on WooCommerce and the installed payment gateway to verify payment correctly. A compromised administrator can mark an order paid; that is an existing WooCommerce administrative power, not a new capability. Quote acceptance remains a staff process rather than a public API so it cannot be automated without a separately reviewed authorization and audit design. The custom-automation task is an internal work signal, not proof that onboarding, provider configuration, or a customer result has completed; staff must keep those states distinct.

## Public quote-only purchase guard

The live Services page and commercial catalog identify Done-for-You management as quote-first, but an older public product-page callback can still render retired Instagram growth products and Woo purchase controls. The repair is an additive, exact-slug guard; it does not edit or delete a Woo product, order, subscription, or customer record.

```text
Public product request -> exact server-owned slug allowlist -> quote page/contact
Direct add-to-cart      -> exact server-owned slug allowlist -> reject + contact notice
Accepted written quote -> staff-created admin order -> native Woo order-pay link
Paid admin order        -> existing paid-state/idempotent staff-task boundary
```

Security decisions:

- The fixed server allowlist guards `done-for-you-ai-management`, the six retired `bds-ig-growth-*` products, unfulfilled Complete/automation packages, commissioned music products awaiting fulfillment approval, and unverified AI Ads products. IDs and slugs are not accepted from request data.
- The approved `bds-dfy-engagement-*` bundles and `bds-dfy-audience-us` / `bds-dfy-audience-ww` upgrades are deliberately excluded. Their existing carts remain available and cannot be swept into quote-only behavior by a broad name or category match.
- New cart additions are rejected server-side, including guarded parent/variation combinations. Hiding a button is presentation only and is not the security control.
- Checkout validation also rejects a guarded item already present in a stale cart without deleting or changing that cart.
- Existing orders, subscriptions, renewals, refunds, and staff-created admin orders are not mutated or cancelled.
- The canonical Done-for-You page removes the standard public add-to-cart form and renders current written-scope copy plus a Contact BrandDad action.
- The exact retired Services block is hidden by its fixed `#bds-jap-fp` marker while the current official-promotion section remains visible. This is a presentation cleanup; the server-side cart checks remain authoritative.
- Retired growth-product GET pages redirect to the current Services management section; the redirect performs no purchase or write.
- The repair adds no endpoint, credential, remote request, dependency, customer message, or payment call.

Threat/abuse cases:

- Direct `?add-to-cart=` or crafted cart request: server-side validation rejects the guarded product.
- Stale cached product link: the destination cannot be added to a new cart after the guard loads.
- Existing subscriber renewal: no cart validation path is used and no subscription record is changed.
- Guessed unrelated product: exact allowlist miss leaves the product untouched.
- Approved engagement or audience upgrade: exact allowlist miss preserves its existing WooCommerce purchasability and cart validation result.

Residual risk: a previously cached HTML page may continue to display retired wording until that cache object expires, but the server-side cart rejection still prevents a new purchase. Cache refresh is a separate recoverable deployment step and must not delete global caches.
