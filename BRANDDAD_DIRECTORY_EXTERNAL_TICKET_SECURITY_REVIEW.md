# BrandDad Directory External Event CTA — Manual Security Review

Reviewed: 2026-11-30

Scope: `deploy/009-bds-directory-external-ticket-cta-mu.php` `0.1.0`, focused contract/runtime tests, signed-in read-only Directory Builder evidence, and the public Directorist field/type source contract.

## Result

No blocking local defect remains after review. The implementation is **default-off and not production verified**. It is a presentation adapter only and must remain disabled until the final standard Rafter scan and rollback-safe Directory staging acceptance.

## Findings

- Scope/host: the feature requires a literal activation constant and derives the exact Directory host from `home_url()`, never the request Host header.
- Listing authorization: the post must be a published `at_biz_dir`. Directorist's supported taxonomy helper must return type ID `162`; that term must have slug `events`; `_directory_type` meta must agree. Missing/conflicting state denies output.
- Filter ordering: the policy filter executes only after authoritative Event proof. It can restrict an Event but cannot opt in another listing.
- Data source: only Directorist's native `_custom-url`, with its documented legacy `custom-url` fallback, is read. No request parameter or visitor input can select the destination.
- URL validation: values must be scalar, nonempty, and at most 2,048 bytes; only `https` is accepted; embedded credentials and non-443 explicit ports are denied; the Directory host is denied; WordPress `wp_http_validate_url()` must accept the final value.
- Output: the final URL is escaped, opens in a new tab, and uses `noopener noreferrer nofollow external`. Copy discloses that the organizer/provider controls pricing, availability, payment, refunds, and terms.
- Duplicate prevention: only the exact `custom-url` widget is suppressed, only for an authoritatively proven Event, and only while the adapter is enabled. Invalid or absent destinations show neither a CTA nor the raw URL.
- Presentation/accessibility: light text sits on a dark surface, the button has white text and a high-contrast focus state, and the layout stacks at 640 px. Hosted keyboard, zoom, contrast, and screen-reader checks remain required.
- Side effects: there is no database write, public API, remote fetch, redirect/proxy/shortener, account state, attendee data, click log, email, upload, checkout, order, payment, refund, payout, or provider credential.

## Residual risks and gates

- A real Event fixture must prove the exact installed Directorist version stores and reads the field as confirmed by source; an empty/invalid Event and a non-Event must remain silent.
- External destinations can change after an organizer saves them. BrandDad does not fetch, preflight, endorse, guarantee, or process the destination. The disclosure must remain visible.
- Staging must prove exactly one CTA and no raw duplicate across the active theme/layout, plus cache behavior and rollback.
- Required remaining gates: final `rafter run --mode fast`, staging fixture acceptance, desktop and 320/375/390/430 mobile, keyboard/focus/screen-reader/contrast, logs, cache, backup, and rollback.

Canonical-LF SHA-256: `31B5A68E1B657740D08C68B7207DED08F95EF0A1B19CCE469CAEE087630AEBCA`.
