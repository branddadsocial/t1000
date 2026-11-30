# BrandDad Directory Events — Authoritative Field Audit

Audited: 2026-11-30, read-only, against the signed-in production Directorist Event submission form.

## Confirmed listing type

- Directory type name: Events.
- Directory type id: `162`.
- Directory type slug: `events`.
- The builder reported 14 records associated with this type at audit time; that count is not evidence that a published record contains every event field.

## Confirmed native form fields

### Event details

- Event Title — native title field.
- Event Description — native description field.
- Event Date — date.
- Event Time — time.
- Event Location — Directorist location.
- Event Type — dropdown.

### Venue information

- Venue Name — text.
- Venue Address — address.
- Venue Postcode — postcode.
- Venue Phone — phone.
- Venue Website — website.

### Ticket information

- Ticket Availability — dropdown.
- Ticket Price — number.
- Ticket Purchase URL — native visible URL input with HTML `name="custom-url"` and `id="custom-url"`.
- Ticket Types — checkbox group.

### Other sections

- Event Schedule — textarea.
- Event Images — images.
- Event Video — video URL.
- Event Status — dropdown.
- Event Organizer — text.

## Implementation decision

- Do not create a second external ticket or registration URL field.
- Reuse the native `custom-url` submission field.
- Candidate `deploy/009-bds-directory-external-ticket-cta-mu.php` now proves that the listing belongs to exact Events type ID `162`/slug `events` with taxonomy/meta agreement, accepts only a bounded WordPress-validated external HTTPS URL, suppresses the duplicate raw field, and clearly says the visitor is continuing to the organizer's external provider.
- Do not fetch, validate by request, proxy, iframe, shorten, or rewrite the organizer URL. Validation is syntactic and output is a direct escaped link with `rel="noopener noreferrer nofollow"`.
- No public CTA is activated until a real published Event record containing this field is available for rollback-safe staging acceptance. Directorist public source confirms the native field lookup (`_custom-url`, then legacy `custom-url`) and supported listing-type taxonomy helper; the candidate remains default off until hosted proof.
- Native paid tickets, deposits, refunds, attendee identities, and organizer payouts remain out of scope until the separately documented Stripe Connect, legal, privacy, and lifecycle approvals exist.

## Separate live defect found

The specialized `/all-listings/?directory_type=events` presentation replaces Directorist results even after a valid `in_loc` selection. The existing `/search-result/` endpoint correctly receives Directorist queries. The additive `007-bds-directory-section-results-router-mu.php` candidate fixes only that transition, remains default-off, and does not alter event records or the Event form.
