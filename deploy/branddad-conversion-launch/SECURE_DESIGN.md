# Conversion launch fixes — secure design

Scope: public presentation changes in `zzz-bds-frontend-polish-mu.php`. The change does not alter authentication, authorization, checkout, payment state, subscriptions, entitlements, WordPress users, listings, orders, or customer records.

## Data flow and trust boundaries

`Browser request → CDN/WAF → WordPress → existing page renderer → bounded output buffer → browser`

`Browser registration form → existing Directorist validation and nonce checks → existing account-creation handler`

The only new registration behavior is progressive visual disclosure in the browser. All original inputs, required attributes, consent controls, nonces, and server-side handlers remain unchanged.

## Ingestion decisions

- Host input: normalized, stripped of control characters and port, then matched against a fixed allowlist.
- Request path: parsed with `wp_parse_url` and used only in exact route comparisons. It is never rendered.
- HTML buffer: existing 8 MB maximum retained. Fixed literal replacements only; no request value enters output.
- Product URLs: resolved from published WordPress product slugs and escaped.
- Registration DOM: fixed element IDs only. No entered value is read, copied, stored, logged, or sent by the new script.
- No parser, upload, deserialization, server-side fetch, SQL, file path, dependency, or new endpoint is added.

## STRIDE review

- **Spoofing:** no identity or session behavior changes. Existing WordPress/Directorist authentication remains authoritative.
- **Tampering:** the UI cannot submit before the existing form's final button is visible; server-side required fields and nonce validation remain unchanged.
- **Repudiation:** no new write action or audit event is added.
- **Information disclosure:** the script does not read or transmit field values. No user data is added to URLs or logs.
- **Denial of service:** output remains bounded to 8 MB; replacements are fixed strings; registration logic runs once per page.
- **Elevation of privilege:** no roles, capabilities, account fields, or backend handlers change.

## Abuse twins

- Visitor bypasses the first visual step: backend validation still requires all configured fields and consent.
- Crafted request path tries to trigger another page: exact normalized path checks fail closed.
- Oversized page output: the buffer returns without transformation above 8 MB.
- JavaScript disabled: the original complete registration form remains visible and usable.

## Residual risks

- Directorist markup could change and prevent progressive disclosure. The fallback is the original full form, not a broken or weakened form.
- Cached HTML may delay visible copy changes. Deployment must include a normal cache purge and anonymous verification.
- WooCommerce may generate a new trial suffix variation. The contract test covers current known strings; live smoke tests remain required.
