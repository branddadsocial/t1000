# BrandDad SEO Manager 0.1.2 security review

Date: 2026-11-30  
Reviewed commit: `f2aab36b6048ffc6ed4b736a263d8db6f8aa72e4`  
Rafter fast scan: `26cca142-8eca-4beb-a117-473979551fc3`

## Review result

PASS for production. The administrator operations added in 0.1.2 have no unresolved security finding. The exact pushed commit passed Rafter fast with 0 errors, 4 warnings, and 3 notes. The one warning in the SEO staging helper is the deliberate hostile `https://user:pass@...` test literal that the test proves is rejected. The other three warnings and three notes are in unchanged, unrelated deployables and were not introduced by this change. Rafter Plus was not run. Hosted acceptance passed 15/15 before the exact reviewed core was deployed to both WordPress installs; subsequent bounded live discovery and local worker runs made no configured external provider call.

`rafter secrets .` found no secret. It also warned that the installed Betterleaks output format may be mismatched; this affects the auxiliary local detector, not the successful remote SAST/SCA/secrets scan.

## OWASP web application walkthrough

- **A01 access control:** the page and handler require `manage_options` (`deploy/013-bds-seo-intelligence-manager-mu.php:1530-1532`, `1579-1582`, `1628-1631`). The handler is registered only on authenticated `admin_post_`, accepts POST only, and verifies an action-specific nonce (`1571-1582`, `1615`, `1619-1623`). No request owner, site ID, or URL is accepted.
- **A02 cryptographic failures:** no new password, token, key, cryptographic primitive, or credential store exists. CSRF uses WordPress's maintained nonce primitive (`1582`, `1622`). The repository secret scan was clean.
- **A03 injection/XSS:** `task` is unslashed, reduced with `sanitize_key`, and checked against a four-value exact allowlist before use (`1588-1591`). It is never interpolated into SQL, shell, file paths, or HTML. Form values and notices are escaped at their output contexts (`1619-1623`, `1646-1647`, `1666-1668`).
- **A04 insecure design/resource abuse:** requests have a 2 KiB Content-Length ceiling, six-actions-per-user-per-minute throttle, 100-post discovery ceiling, and existing ten-job worker ceiling (`16-19`, `1535-1542`, `1576-1588`, `1595-1602`). Existing job idempotency and daily provider budgets remain authoritative.
- **A05 security misconfiguration:** no debug path, default credential, CORS change, public route, or new provider configuration was added. Redirects go through `wp_safe_redirect` to the fixed local Tools page (`1584-1591`, `1612`).
- **A06 outdated components:** no dependency or lockfile was added or changed. Rafter SCA returned no error.
- **A07 authentication failures:** authentication remains the existing WordPress administrator cookie session plus capability check. This feature creates no login, session, remember-me, MFA, reset, or JWT flow.
- **A08 integrity failures:** pause/resume state is protected by a stale-safe option lock and revision increment (`1545-1567`). Canonical-LF hashes are pinned in both production and staging manifests, and the checksum contract passes.
- **A09 logging/monitoring:** successful discovery, worker, pause, and resume actions write fixed, bounded audit events with the current administrator ID (`1593-1607`). No request body, credential, provider response, or raw exception is logged.
- **A10 SSRF:** the new form accepts no URL and makes no new outbound request. Any queued inspection still passes the existing canonical-host/public-DNS URL validation and zero-redirect, response-capped fetcher (`281-291`, `646-657`). Provider jobs remain fail closed without configuration and budget.

## Residual risk and disposition

A compromised WordPress administrator can invoke bounded SEO work, as was already possible through the administrator REST route. The new nonce, capability gate, per-user throttle, task allowlist, queue idempotency, worker cap, and provider budgets limit that risk. WordPress administrator account protection remains the accepted governing boundary.

The unrelated warnings in `000-bds-directory-smart-profile-links-mu.php`, `012-bds-paid-order-receipt-mu.php`, and `bds-ai-execution-mu.php` remain outside this deployable's diff and are not a reason to modify those production files during this rollout.
