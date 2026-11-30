# BrandDad Directory Section Results Router — Secure Design

Status: additive, disabled-by-default routing fix for location-first specialized Directory searches.

## Problem and scope

The Events, Jobs, and Classifieds landing template intentionally explains each section, but it also replaces the Directorist archive after a visitor has selected a location. The fix routes only a valid, location-selected specialized request from `/all-listings/` to the existing `/search-result/` page. It does not create, edit, delete, publish, purchase, or expose listing records.

## Trust boundary and data flow

`Public browser GET -> WordPress request parser -> strict route guard -> same-origin search-result GET -> existing Directorist search`

- The incoming query is untrusted.
- The destination host and path are server-derived from `home_url()`.
- Only an allowlisted query subset is copied.
- No outbound request, database write, authentication change, or external service call is performed.

## Input policy

- `directory_type` must be exactly `events`, `jobs-careers`, or `classifieds`.
- `in_loc` must be one positive decimal integer, capped to a 32-bit signed integer.
- `q` is optional, plain text, whitespace-normalized, and capped at 120 characters.
- `in_cat` is optional and must be one positive decimal integer.
- `ref` is optional and must match an anchored 1–80 character referral token allowlist.
- Unknown query arguments are not forwarded.
- Arrays, objects, encoded nesting, and duplicate structured values are rejected by accepting scalar values only.

## Redirect and loop safety

- The hook runs only on the Directory host, only for the WordPress `all-listings` page, and never in admin, AJAX, cron, REST, feeds, robots, or trackbacks.
- The destination is always the existing same-origin `/search-result/` path.
- The destination page does not meet the source-page guard, preventing a loop.
- `wp_safe_redirect()` performs the final host safety check.
- The temporary 302 preserves rollback flexibility until hosted acceptance passes.

## Availability and privacy

- There is no network call or expensive computation.
- Invalid or incomplete requests fall through to the existing landing page.
- Location-only browsing works; a keyword is not required.
- The fix forwards no identity, email, phone, cookie, session, or private listing data.
- Referral attribution is preserved only when its token passes the strict allowlist.

## Abuse cases and controls

- Open redirect attempt: target host/path are server-derived; attacker cannot supply a URL.
- Redirect loop: source and destination paths are distinct and checked.
- Query injection: fixed scalar types, length limits, sanitization, and `add_query_arg()` encoding.
- Oversized query: copied fields are bounded and unknown fields are discarded.
- Parameter confusion: non-scalar values are ignored and invalid required values cause no redirect.

## Release gates

- Contract tests for route scope, allowlists, scalar rejection, referral preservation, and no-keyword browsing.
- PHP harness tests for valid redirect, invalid location, invalid section, query bounds, and same-origin target.
- Local secret scan and manual Rafter code review.
- Frozen standard Rafter scan when the project quota resets or an approved credit is available.
- Hosted smoke tests on Events, Jobs, and Classifieds, including mobile back/forward behavior and rollback.
