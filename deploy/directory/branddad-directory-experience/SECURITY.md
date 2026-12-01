# Security notes

## 0.40.0 review

- Rafter secure-design review covers the browser → same-origin WordPress REST →
  location/subcategory selector data flow in `LOCATION-FIRST-SECURE-DESIGN.md`.
- Access control: this release adds no write or authenticated endpoint; it reads
  already-published listing taxonomy fields only.
- Injection/XSS: REST identifiers are reduced to positive integers, labels are
  inserted with `textContent`, and no response HTML is executed.
- SSRF/open redirect: REST and result destinations must match
  `window.location.origin`; invalid configured URLs stop the workflow.
- Resource limits: the listing read is capped at five sequential pages of 100;
  the server's reported page count and a short final page stop it earlier.
- Failures fall back to the server-rendered questionnaire without exposing raw
  response bodies, stack traces, or private data.
- `rafter secrets .` passed. `rafter run` could not start because this deployment
  folder is not a Git repository; this limitation is recorded rather than
  represented as a successful remote scan.
- Specialized SEO reads `directory_type` only through the existing allowlist in
  `current_section_type()`. Canonical URLs are built with `add_query_arg`, text
  is escaped, and compatibility callbacks are removed only on the All Listings
  page when an allowlisted specialized type is active.

## Current scope

Version 0.1.0 is presentation-only. It renders a search form and links to existing WordPress/Directorist routes. It does not create privileged REST endpoints, write records, call FormWise, handle uploads, change authentication, or process payments.

## Input and output handling

- Search is a bounded GET form: query 120 characters; location 100 characters; type is a fixed select whose values match the live Directorist listing-type slugs.
- WordPress receives and processes the submitted query. This plugin does not construct SQL.
- Dynamic text is escaped with `esc_html`; dynamic URLs use `esc_url`; fallback query parameters use `add_query_arg`.
- Filter-provided discovery and article records are normalized before output.
- No raw HTML from listings or filter callbacks is rendered.

## Access and activation

- The full homepage template is fail-closed behind the server-side `BRANDDAD_DIRECTORY_REDESIGN_ENABLED === true` constant.
- Installing or activating the plugin does not change the live homepage.
- Preview can be performed with the shortcode on a private staging page.
- Production enablement requires a backup, staging QA, and approval.

## Deferred AI boundary

No FormWise or other LLM integration is included in 0.1.0. A later AI integration must use a server-side gateway, retrieve only authorized Directory records, treat listing content and model output as untrusted, enforce per-user/per-IP/per-plan quotas, and require human approval for writes or communications.

## Reporting

Report security issues privately to the site owner. Do not include credentials, personal data, or production database exports in reports.
