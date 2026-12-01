# Featured Advertising security review — 2026-12-01

Scope: `bds-directory-featured-ads-mu.php`, its pure rules library, the shared
Directory header logo markup, and the Featured contract tests. Review target is
ASVS L2 because the flow links authenticated listing ownership to WooCommerce.

## Manual OWASP / ASVS evidence

- **Access control / BOLA:** `bds_feat_user_owns_listing()` (MU lines 556+) checks
  published `at_biz_dir` type/status and applies the pure claim/author ownership
  rule. Add-to-cart (640+), cart revalidation (686+), and order-line creation
  (708+) all repeat server-side validation. A request listing id is never trusted.
- **Business logic:** lane and price are derived from the purchased product's
  allowlisted SKU. Capacity is checked at add-to-cart, cart validation, and the
  existing paid activation path. Paid activation remains idempotent by order id.
- **Validation:** listing ids use `absint`; product lanes use the SKU allowlist;
  existing public inquiry input uses nonce validation, email validation,
  sanitization, field-length caps, honeypot, and a five-per-hour client limit
  (1588+). No URL is fetched.
- **Output encoding:** dynamic titles, ids, labels, prices, URLs, and bilingual
  copy use WordPress context-specific escaping (`esc_html`, `esc_attr`, `esc_url`).
- **Payment integrity:** no client price or payment status is consumed. The listing
  is stored as private order-item metadata; activation still requires WooCommerce
  `is_paid()` and an allowlisted SKU. Unpaid inquiries create no grant.
- **Duplicate fulfillment:** the existing paid activation loop returns when the
  order id already has a paid grant, so repeated status notifications do not add a
  second placement.
- **Injection / SSRF / deserialization:** no SQL, shell, parser, upload, outbound
  request, or deserialization surface was added.
- **Secrets / privacy:** the local `rafter secrets .` check found no secrets. The
  public listing selector contains only titles and ids owned by the signed-in user.

## Automated review status

- PHP syntax: pass for both MU plugins and the pure library.
- Featured rotation, geography, grant, free-listing, revenue-section, and routing
  contract tests: pass.
- `rafter run`: attempted once, but the service returned `Fast scan limit reached
  (30/30 used this billing period)`. No Plus scan, purchase, or upgrade was used.

## Residual risk

Inventory can fill between cart validation and payment confirmation. Activation
rechecks capacity and records a capacity audit instead of silently overselling.
Operations must resolve a paid order that loses the last slot; the page therefore
does not guarantee inventory, traffic, leads, sales, or rankings.
