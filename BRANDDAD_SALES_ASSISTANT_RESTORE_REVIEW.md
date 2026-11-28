# BrandDad Sales Assistant restore security review

## Scope

The live BrandDad Social dialog shell and launcher remain intact, but a later presentation layer replaces the intended conversation body with unrelated review-appeal copy. The frontend polish layer then hides that replacement. The repair in `deploy/zzzzzzzzzzzz-bds-sales-assistant-restore-mu.php` restores only the approved conversation body inside the existing `#bds-sales-preview-dialog #bds-formwise-sales` target.

It does not create a launcher, alter a product, enable checkout, process an order, grant an entitlement, call a WordPress API, or change the separate Directory Concierge.

## Data flow and trust boundaries

`Visitor browser -> BrandDad Social WordPress page -> fixed sandboxed iframe -> https://ai.branddad.social -> approved public Sales Assistant Suite`

Trust boundaries:

1. Visitor browser to BrandDad Social HTML.
2. BrandDad Social document to the cross-origin `ai.branddad.social` iframe.
3. The white-label Suite to its existing published BrandDad assistant and knowledge.

No customer identity, payment state, token, credential, order identifier, visitor-controlled URL, or session context is passed by this repair.

## Security decisions

- The repair runs only when the server-configured WordPress home host is exactly `branddad.social` or `www.branddad.social`.
- The Suite URL is a fixed HTTPS constant; request data cannot change it.
- The script targets two existing exact element IDs and creates no second launcher or dialog.
- DOM nodes and `textContent` are used instead of an HTML injection sink.
- The iframe keeps `strict-origin-when-cross-origin`, a reviewed sandbox, and only clipboard permission. Camera and microphone are not granted.
- The observer is bounded to 12 seconds, then disconnects and performs one final repair.
- No dependency, package, remote script, secret, database write, outbound server fetch, or new WordPress endpoint is introduced.
- The existing Suite domain restriction remains the provider-managed anti-embedding control. It is not treated as authentication or entitlement enforcement.

## STRIDE findings

- **Spoofing:** The fixed Suite URL identifies the approved public assistant but does not identify a customer. No authentication claim is added.
- **Tampering:** Visitor input cannot modify the iframe URL or DOM selector. The deployed file must match the reviewed source checksum before use.
- **Repudiation:** Git records the source change; deployment and live smoke-test evidence must record the deployed version and URL.
- **Information disclosure:** No credentials, PII, session context, or payment data are embedded. A visible notice tells visitors not to share passwords, payment details, or other sensitive information.
- **Denial of service:** The observer is time bounded and performs a small exact-target DOM check. Provider failure affects only the iframe and does not block WordPress navigation or commerce.
- **Elevation of privilege:** The iframe grants no WordPress, WooCommerce, FormWise-administrator, payment, account, or filesystem privilege.

## Abuse cases

- A later script rewrites the assistant body again: the bounded observer restores the approved fixed iframe during initial page settlement, then disconnects.
- A visitor injects an alternate assistant URL: no request value or DOM attribute is accepted as the source.
- The correct assistant is already present: the repair detects the exact fixed URL and leaves its content intact.
- A third-party site copies the Suite URL: the existing provider-managed authorized-origin restriction remains the control.
- The repair accidentally duplicates the floating widget: it never creates a button or dialog, and the contract test enforces that boundary.

## Manual code review

- Host scoping: pass.
- Fixed URL and selector boundary: pass.
- DOM injection sinks: none.
- New credentials or secrets: none.
- New dependencies: none.
- Payment, checkout, order, subscription, customer, and entitlement behavior: untouched.
- Error handling: missing dialog/section fails closed; unsupported MutationObserver leaves the current page unchanged.
- Resource bounds: one observer, one exact subtree, 12-second lifetime.
- Mobile behavior: responsive iframe height is bounded by viewport units; the existing dialog remains scrollable.

## Residual risks and deployment gate

- The public assistant is a third-party SaaS iframe on BrandDad's white-label subdomain. Provider availability and the provider-side domain allowlist remain external dependencies.
- If the live markup changes its exact dialog/section IDs, the repair fails closed and the existing contact links remain available.
- The required remote `rafter run --mode fast` cannot currently analyze the exact revision because the account is at 16/16 scans. This candidate must remain undeployed until that mandatory gate passes. Paid Plus is not authorized.

