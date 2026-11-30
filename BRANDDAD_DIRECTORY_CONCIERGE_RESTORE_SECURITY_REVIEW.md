# Directory Concierge restore security review

Reviewed: 2026-11-30

Scope: `deploy/zzzzzzzzzzzzzz-bds-directory-concierge-restore-mu.php` `0.1.0` and its focused contract test. This is the manual Rafter web-application review; the required remote `rafter run --mode fast` remains pending because the standard quota is exhausted and paid Plus is not authorized.

## OWASP web-application walk

- **A01 Broken access control — N/A for privileged actions.** The plugin exposes no route, write, account, capability, session, or administrative operation. It runs only outside WordPress administration and only when the configured `home_url()` host is the exact Directory host (`:21-33`).
- **A02 Cryptographic failures — PASS/N/A.** No credential, token, key, random value, cookie, identity bridge, or cryptographic operation is introduced. The only destination is one literal HTTPS Suite URL (`:18-19`).
- **A03 Injection — PASS.** The URL is a server constant escaped by WordPress and serialized with `wp_json_encode` (`:19`, `:35`, `:45`). Visitor text never reaches HTML, JavaScript source, a selector, or the URL. The implementation uses attributes on one existing element and contains no `innerHTML`, `document.write`, SQL, shell, parser, or deserialization (`:47-64`).
- **A04 Insecure design — PASS with explicit residual dependency.** The code fails closed if the exact dialog is absent or the selector resolves to anything other than one iframe (`:49-54`). It does not create a fallback widget or choose another agent. Repeated opens are idempotent because the exact `src` is not reset (`:59-64`). Provider availability remains an accepted external dependency.
- **A05 Security misconfiguration — PASS.** The configured WordPress host, not request `Host`, is checked (`:22-27`). The iframe has a strict referrer policy, fixed sandbox, and clipboard-only permission; camera, microphone, downloads, top navigation, and popup sandbox escape are not granted (`:55-58`). The iframe remains cross-origin from the Directory.
- **A06 Vulnerable components — N/A.** No package, JavaScript library, CDN asset, build step, or dependency was added.
- **A07 Authentication failures — N/A.** The public assistant presentation adds no authentication or session behavior and receives no Directory cookie bridge.
- **A08 Software/data integrity — PASS.** The exact canonical-LF SHA-256 is pinned in `SHA256SUMS.txt`. The code overwrites the stale deferred value only with the reviewed Suite constant (`:55-61`) and executes no remote configuration or downloaded script in the Directory origin.
- **A09 Logging/monitoring — proportionate.** The plugin handles no secret, personal data, payment, account action, or business mutation requiring an audit event. Version and readiness markers provide presentation diagnostics (`:18`, `:37`, `:62-63`). No conversation or URL data is logged.
- **A10 SSRF — N/A/PASS.** WordPress performs no outbound request. Browser navigation is limited to the literal Suite URL; no request/header/query/form/listing value can affect it (`:19`, `:45`, `:59-61`).

## Resource and duplicate-UI review

- The code never creates a button, dialog, or iframe; it requires the existing exact elements (`:46-54`).
- It handles the two existing open controls with one delegated click listener and one attribute observer (`:67-81`).
- The observer disconnects after 12 seconds and does not observe attributes that the repair itself changes (`:78-82`).
- Responsive dimensions are bounded and use a light iframe surface on the existing dark dialog (`:37-40`).

## Result

Manual review passes with no open code finding. Local syntax and focused contract tests pass. This is **not deployment approval**: the exact final revision still needs the reserved standard Rafter scan and hosted Directory staging/mobile/network/rollback acceptance.
