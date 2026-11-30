# BrandDad Directory External Event CTA — Secure Design

Status: default-off presentation adapter for the existing Directorist Event `custom-url` field. It is not a ticket seller, checkout, payment, order, refund, payout, availability, or endorsement system.

## Trust boundary

`Published Directorist Event owner data -> WordPress post meta -> strict server validation -> escaped external HTTPS link`

The organizer controls the external destination and its commercial terms. BrandDad displays a disclosed link only. The browser does not choose the listing, directory type, URL, label, or disclosure.

## Eligibility

- The adapter runs only on `directory.branddad.social` and only when `BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED` is literal `true`.
- The exact post must be a published `at_biz_dir` listing.
- Directorist's supported `directorist_get_listings_directory_type()` taxonomy helper must resolve type ID `162`.
- The configured term must be ID `162`, taxonomy `atbdp_listing_types`, and slug `events`.
- `_directory_type` meta must also equal `162`; missing helpers, missing terms, or taxonomy/meta disagreement deny output.
- A policy filter runs after authoritative proof and can restrict but cannot opt in another listing.

## URL handling

- Read only `_custom-url`, with the Directorist-supported legacy `custom-url` fallback.
- Accept only a scalar string of at most 2,048 bytes.
- Require `https`, a nonempty hostname, no embedded user/password, no fragment-independent redirect, and port absent or `443`.
- Require WordPress `wp_http_validate_url()` to accept the URL.
- Reject the Directory host itself; this adapter is only for a disclosed external provider destination.
- Never make a server-side request, follow a redirect, append a referral, or copy query data from the current request.
- Escape the final URL with `esc_url()` and use `noopener noreferrer nofollow external` on a new-tab link.

## Duplicate prevention and copy

- Suppress only Directorist's native `custom-url` widget for an authoritatively proven Event while the adapter is enabled.
- Render one marked CTA after the Event title when the stored URL passes validation.
- Copy says the visitor is leaving BrandDad and that the organizer/external provider controls pricing, availability, payment, refunds, and terms.
- Invalid or absent URLs render no CTA and no raw URL.

## Privacy and side effects

- No account, cookie, nonce, attendee data, payment data, analytics, click log, remote call, email, upload, or database write is added.
- No public API route is added.
- The plugin is presentation-only and can be rolled back by disabling/removing the exact file.

## Release gates

- Focused contract and behavior tests.
- Recursive PHP lint, full regression, checksum contract, diff check, and local secret scan.
- Final frozen standard Rafter scan.
- Directory staging with one owner-authorized Event fixture containing a valid external HTTPS URL plus Event/non-Event/invalid/empty cases.
- Desktop and 320/375/390/430 mobile verification, keyboard/focus/contrast checks, one-CTA/no-duplicate proof, external disclosure, cache behavior, and rollback.
