# BrandDad Public SEO Integrity Review

Date: 2026-11-28  
Candidate: `deploy/00-bds-public-seo-integrity-mu.php` 0.1.0

## Scope

The candidate normalizes only server-rendered public HTML on the exact Social and Directory production hosts. It removes duplicate canonical tags, supplies fixed reviewed descriptions on three exact routes, and demotes two exact obsolete H1 strings when a replacement H1 is already present. It does not change WordPress records, products, listings, users, orders, payments, subscriptions, FormWise assets, or provider configuration.

## Trust boundaries and limits

- `HTTP_HOST`, `REQUEST_METHOD`, and `REQUEST_URI` are untrusted. Host and method use exact allowlists; the URI is capped at 2,048 bytes and only its parsed path is compared with fixed route strings.
- The response can contain administrator/customer-authored HTML. Processing is capped at 8 MiB, requires an HTML document and a head element, and changes only bounded tag patterns plus two exact reviewed headings.
- Existing canonical URLs are preserved. The code prefers an existing BrandDad-normalized canonical and never invents one from request data.
- Description values are fixed server-owned strings escaped with `esc_attr()`.
- A callback, rather than a replacement string, reinserts the head so dollar signs or backslashes in existing metadata cannot be interpreted by the regular-expression replacement engine.

## OWASP web review

- A01 Access control: public read-only output only; exact production hosts; admin, AJAX, cron, REST, XML-RPC, POST, and non-HTML output are excluded.
- A02 Cryptography: no tokens, secrets, credentials, or cryptographic operations.
- A03 Injection: no SQL, shell, template execution, outbound request, or caller-controlled HTML creation. Fixed description strings are escaped. Existing matched HTML is moved, not evaluated.
- A04 Insecure design: fail-closed host/method/context checks; 2 KiB request and 8 MiB response caps; exact route and heading matches; no database mutation.
- A05 Misconfiguration: additive MU plugin with an explicit version and checksum; no environment or security setting changes.
- A06 Components: no dependency or package changes.
- A07 Authentication: no session, login, role, or account behavior.
- A08 Integrity: release checksum and tests cover canonical selection, query-canonical removal, description count, H1 count, and wrong-host refusal.
- A09 Logging: no sensitive values are logged and no new logging surface is introduced.
- A10 SSRF: no network or filesystem request is performed.

## Gate status

PHP lint, focused behavior tests, full local regression, diff checks, and local secret scanning must pass. Because this filter parses public response data and request metadata, `rafter run --mode fast` remains the mandatory final review before deployment. The known 16/16 quota blocks production classification until the reset or another approved standard scan becomes available.
