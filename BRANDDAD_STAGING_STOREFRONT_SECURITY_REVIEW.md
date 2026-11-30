# BrandDad staging administrator storefront access — security review

Review date: 2026-11-29. Scope: `deploy/bds-000-staging-admin-storefront-access-mu.php` and `tests/staging-admin-storefront-access-test.php`.

Classification: **IMPLEMENTED BUT NOT VERIFIED**. Local review and focused tests pass. The helper is undeployed and remains inside the final standard Rafter release gate.

## OWASP/Rafter review

- **A01 Broken Access Control:** access requires the configured canonical staging hostname, a valid WordPress login, and either `manage_woocommerce` or `manage_options`. A customer account, anonymous session, production host, suffix-confused host, or forged `HTTP_HOST` cannot enable the request-local override.
- **A02 Cryptographic Failures:** no credential, token, cookie, signature, password, or custom cryptography is created. The existing WordPress session remains authoritative.
- **A03 Injection:** there is no caller input, dynamic query, SQL, shell, file path, template, URL fetch, response body, or header construction.
- **A04 Insecure Design:** the helper changes only the in-memory reads of `woocommerce_coming_soon` and `woocommerce_store_pages_only`. It has no option update, database write, form, admin-post, REST route, secret URL, bypass cookie, order creation, gateway call, or payment code. Logout or loss of capability immediately restores the original Woo behavior.
- **A05 Security Misconfiguration:** the canonical host is a compile-time constant and is compared to the configured `home_url()` host rather than `HTTP_HOST`. The file warns that it is staging-only and returns the original option everywhere else.
- **A06 Vulnerable Components:** no dependency or manifest change is introduced.
- **A07 Authentication Failures:** WordPress owns authentication and capability resolution. There is no fallback identity and no persistent access state.
- **A08 Integrity Failures:** no state or code is downloaded, deserialized, persisted, or executed from external input.
- **A09 Logging and Monitoring:** there is no state change to audit. Browser acceptance must record separate anonymous/customer/admin outcomes and confirm the stored Woo options remain unchanged.
- **A10 SSRF:** N/A. There is no outbound request.

## Evidence and residual gate

- Focused behavior proves anonymous/customer denial, authorized manager/admin access, production denial, suffix-host denial, and the absence of persistent/public bypass mechanisms.
- PHP syntax and diff checks pass.
- Required next evidence: full repository regression, local secret scan, final standard Rafter scan, rollback-safe staging upload, then clean-session browser acceptance with no order or payment submission.
