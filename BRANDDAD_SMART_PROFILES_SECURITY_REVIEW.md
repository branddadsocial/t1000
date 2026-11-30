# BrandDad Smart Profile links security review

Review date: 2026-11-29. Scope: `deploy/000-bds-directory-smart-profile-links-mu.php` and `tests/directory-smart-profile-links-test.php`.

Classification: **IMPLEMENTED BUT NOT VERIFIED**. Local review and tests pass. The required remote `rafter run` has not been run because the standard quota remains exhausted and the owner directed the team to preserve the next standard scan for the final stable release. This code is not approved for production deployment.

## OWASP web application walkthrough

- **A01 Broken Access Control:** the only write route is authenticated `admin-post` (`deploy/000-bds-directory-smart-profile-links-mu.php:25`), rejects non-POST requests (`:249-256`), verifies a listing-bound nonce (`:257-258`), and calls the domain authorization rule (`:259-260`). The rule requires a logged-in WordPress session, exact Directorist post type, and `edit_post` capability (`:75-89`). There is no anonymous write action and no post-author fallback. Public reads resolve only published Directorist listings (`:187-200`).
- **A02 Cryptographic Failures:** no passwords, sessions, tokens, encryption, or custom signatures are introduced. The SHA-256 call at `:293` is a one-way content-free audit fingerprint, not authentication or password hashing. TLS is fixed in the generated public URL (`:212-216`).
- **A03 Injection:** untrusted slug input is scalar-only, normalized with WordPress `sanitize_title`, strictly length/character bounded, and checked against reserved names (`:46-60`). It is used only in a fixed option-name prefix after validation (`:67-69`). No SQL, shell, dynamic include, unserialize, or raw HTML path exists. Rendered values use context-specific escaping (`:373-386`).
- **A04 Insecure Design:** atomic `add_option` ownership prevents concurrent slug claims (`:155-164`); canonical listing slugs cannot be shadowed (`:151-154`); stale/replayed saves are idempotent (`:147-150`). The feature reuses WordPress identity, Directorist ownership, and the existing referral bridge rather than creating parallel systems (`:85-118`).
- **A05 Security Misconfiguration:** the plugin is explicitly Directory-only (`:34-38`) and does not enable the separate go host. No debug mode, stack trace, default credential, admin console, or file listing is added. Platform security headers remain the existing host/WordPress responsibility.
- **A06 Vulnerable Components:** no dependency or manifest change is present. WordPress and Directorist are existing dependencies outside this diff.
- **A07 Authentication Failures:** the feature delegates authentication/session handling to existing WordPress. It neither handles passwords nor creates sessions. A missing session is denied before mutation (`:249-252`).
- **A08 Integrity Failures:** no remote update, deserialization, or executable configuration channel is added. Slug ownership is stored as bounded scalar metadata plus an option-name index (`:141-178`).
- **A09 Logging and Monitoring:** successful saves record actor id, listing id, enum action, time, and a value hash; the option is capped at 200 rows and stores no request body or referral value (`:276-296`). Residual risk: this WordPress option is not append-only external audit storage.
- **A10 SSRF:** N/A. There is no outbound request or user-supplied server fetch. The only redirect destination starts from the server-owned WordPress permalink and adds a sanitized authoritative referral id (`:237-243`).

## Test evidence

- Focused behavior: `php tests/directory-smart-profile-links-test.php` passes.
- Syntax: both changed PHP files pass `php -l`.
- Repository regression: 49 Node contracts, 24 PHP behavior tests, and 71 recursive deploy PHP lints pass with zero failures.
- Formatting: `git diff --check` passes.
- Local secret scan: `rafter secrets .` reports no secrets detected. It also reports a Betterleaks output-format version warning; no tool update or dependency change was made.

## Remaining gate

Run one standard `rafter run` against the exact final release revision after the quota reset. Cross-reference any finding to this review, rerun focused/full tests after changes, and only then consider a rollback-safe staging deployment. Do not use paid Plus without explicit approval.
