# Retired product catalog exclusion — security review

Reviewed candidate: `deploy/bds-retired-product-catalog-exclusion-mu.php` `0.1.0`

Review date: 2026-11-30

Status: manual OWASP review passed; remote Rafter fast scan remains required before deployment.

## A01 — Broken access control

N/A for a public read-only catalog query filter. The candidate registers no route, form, mutation, account action, or privilege transition. Administration is explicitly excluded at lines 41–47, so the retired record remains available to authorized WordPress staff through existing native controls.

## A02 — Cryptographic failures

N/A. The candidate processes no credential, secret, token, session, personal data, or cryptographic material.

## A03 — Injection

Pass. The only candidate-owned identifier is fixed integer `53641` at lines 17–25. Existing server-created `post__not_in` values are converted to positive integers and deduplicated at lines 50–61. The result is passed to WooCommerce's query API; no raw SQL, string-built query, shell, template HTML, deserialization, or browser input exists.

## A04 — Insecure design

Pass. The change is intentionally additive and narrow: it removes one retired product from public discovery without deleting or rewriting the product or historical orders. It does not remove the existing CSS guard before query-level acceptance proves the replacement.

## A05 — Security misconfiguration

Pass. Social scoping derives from configured `home_url()` at lines 27–33 rather than the untrusted HTTP Host header. The exact owned hosts are allowlisted. Directory and other hosts fail closed.

## A06 — Vulnerable and outdated components

N/A. No dependency, package, script, library, or remote source is added.

## A07 — Identification and authentication failures

N/A. The candidate does not create, read, or alter authentication or session state.

## A08 — Software and data integrity failures

Pass. The exact file SHA-256 is pinned in `SHA256SUMS.txt`, the release checksum contract requires it, and the production manifest continues to reject staging-only helpers.

## A09 — Security logging and monitoring failures

N/A. The candidate handles no security event or sensitive data and emits no logs. Deployment acceptance must still compare live card totals/ranges and preserve exact rollback evidence.

## A10 — Server-side request forgery

N/A. No network request, URL fetch, redirect, webhook, or provider call exists.

## Deployment gate

Do not deploy until the exact committed revision passes `rafter run --mode fast`. After deployment, verify 47 reported and 47 rendered products, internally consistent pagination, live SKU `53757`, administrative visibility of the retired record, historical-order integrity, and exact-file rollback.

