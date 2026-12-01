# BrandDad launch-readiness secure design

Date: 2026-12-01

## Scope

This pass verifies and repairs the existing BrandDad Social and BrandDad Directory
launch paths. It does not replace either WordPress installation, activate a second
scheduler, create new billing agreements, expose provider credentials, or enable
unfinished paid features.

## Data flow and trust boundaries

1. Visitor browser -> Cloudflare/StackProtect -> the appropriate WordPress install.
2. WordPress session -> WooCommerce/Directorist resource ownership checks -> local
   site database.
3. Confirmed WooCommerce payment event -> idempotent provisioning handler ->
   customer entitlement and, where applicable, exactly one staff fulfillment task.
4. Authenticated customer request -> server-side entitlement and allowance check ->
   FormWise execution -> customer-scoped saved result.
5. Signed payment-provider webhook -> signature validation and replay/deduplication
   check -> order/subscription state transition.

The two WordPress installs remain separate. Same-email linking is presentation and
account guidance only until a deliberately configured, at-least-32-byte account-link
secret exists; the bridge must fail closed without it.

## Authentication and authorization decisions

- Keep WordPress secure cookies and its established login/password-reset behavior.
- Use WordPress roles only for coarse authorization and require order, subscription,
  listing, and AI-result ownership checks at the resource boundary.
- Never accept a customer or business owner identifier from the request as authority;
  derive it from the authenticated WordPress user and verified ownership records.
- Anonymous public search may read only published, sanitized listing fields.
- Cross-site and FormWise calls must refuse missing or invalid server-side identity.

## API and payment decisions

- Preserve explicit input allowlists, maximum lengths, positive integer identifiers,
  bounded pagination, same-origin result URLs, and stable non-sensitive error shapes.
- Payment fulfillment starts only after a verified paid/completed event. Checkout
  creation or an unpaid order creates no staff task or entitlement.
- Payment and webhook handlers require durable event/order idempotency so retries
  cannot duplicate staff tasks, credits, entitlements, or customer charges.
- Live checkout stays untouched during automated tests. A real low-value payment
  requires separate user confirmation at action time.
- Directory ticket checkout and other gated products stay fail closed until their
  policy, credentials, staging transaction, cancellation, and refund paths pass.

## Ingestion and AI decisions

- Treat browser, webhook, listing, URL, and FormWise inputs as untrusted.
- Enforce field and request bounds before storage or external execution.
- Website-check and URL-fetch functionality must restrict schemes to HTTPS/HTTP,
  block loopback/private/link-local/metadata destinations after DNS resolution,
  revalidate redirects, cap response size, and use short timeouts.
- Render customer content with WordPress escaping/sanitization. Do not introduce raw
  HTML rendering or native deserialization of external data.
- FormWise stays white-labeled, server-side, tenant-scoped, allowance-gated, and
  unable to publish or send without explicit customer approval.

## Deployment decisions

- Preserve the live release when it is newer than a local archive; verify live asset
  versions before every deployment.
- Deploy only bounded, reversible plugin changes after syntax, contract, responsive,
  payment-boundary, and security checks.
- Do not activate a StartHost cron while the GitHub fallback is the active runner.
- Keep secrets out of source, browser JavaScript, test output, screenshots, and logs.
- Do not claim Safari/iOS/Samsung/Firefox physical-device acceptance without those
  environments.

## STRIDE findings and controls

- **Spoofing:** signed webhooks, WordPress sessions, and verified business ownership.
- **Tampering:** provider signature validation, event deduplication, server-side
  entitlement checks, and immutable order notes/audit identifiers.
- **Repudiation:** order notes and execution records must name the event, order,
  customer, transition, result, and time without logging secrets.
- **Information disclosure:** public APIs expose only published fields; errors and
  logs omit credentials, internal stack traces, and cross-customer data.
- **Denial of service:** bounded queries, cached location indexes, execution quotas,
  timeouts, and no uncontrolled retry loops.
- **Elevation of privilege:** no mass assignment; ownership is checked at every
  customer-scoped order, listing, entitlement, and AI-result operation.

## Abuse cases

- Replayed payment webhook -> deduplicated; no second task or grant.
- Unpaid checkout -> no fulfillment task or entitlement.
- User changes an order/listing identifier -> ownership check denies access.
- Repeated free registrations -> per-business eligibility and allowance enforcement.
- Malicious website-check URL -> private-network/metadata request is rejected.
- Prompt injection in business content -> no write/send tool is available without a
  separate approved workflow and authorization check.

## Residual risks

- StartHost controls malware status, Scheduled Tasks, PHP mail, StackProtect, and
  shared hosting resource telemetry.
- Physical-browser coverage depends on available devices.
- AutoTranslator, Google Search Console, WarpIndex, and any external publisher remain
  limited by their actual credentials and API permissions.
- A live Stripe transaction cannot be completed without the user's action-time
  approval of the real charge.

## Directory root-cache repair

The custom Directory homepage renders at `/` even when WordPress does not report
`is_front_page()` or `is_home()`. The cache reader already recognizes only the
normalized root path, but the late output-buffer writer depended on the WordPress
conditional and therefore never produced the anonymous root cache object.

Data flow: anonymous `GET /` -> exact Directory host and shared private-request
guard -> WordPress render -> validated complete HTML -> atomic file replacement ->
subsequent anonymous `GET /` served by the early cache. Logged-in, Woo session,
cart, checkout, account, non-GET, `nocache`, preview, REST, and private requests
remain outside this path.

Design decisions:

- Add only the exact normalized path `/` to the existing writer predicate. Do not
  broaden the cache allowlist, query policy, host policy, cookie policy, or output
  validation.
- Reuse the existing 900 KB homepage cap, complete-document checks, current-shell
  marker validation, atomic temporary-file write, and same-origin warm fetcher.
- The request path is classification input only; it is never concatenated into a
  filesystem path. The cache filename remains a SHA-256 digest of the bounded key.
- Abuse twin: an attacker requests arbitrary paths or personalized pages hoping to
  poison shared HTML. Exact path/query/cookie/host guards reject them; only `/` is
  newly admitted and the rendered response must pass the existing homepage checks.
- STRIDE: spoofing is limited by exact host validation; tampering is limited by
  atomic verified writes; disclosure is limited by private-request/cookie bypasses;
  denial risk is reduced by serving the cache; elevation is not introduced because
  the change exposes no new endpoint, capability, or data source.

Residual risk: the first uncached anonymous request still pays the full WordPress
render cost, after which the root object should be served from the early cache.

