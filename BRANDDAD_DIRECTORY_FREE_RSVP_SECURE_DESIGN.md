# BrandDad Directory Free RSVP — Secure Design

Status: default-off, account-required MVP core. No payment, email, QR delivery, export, guest RSVP, marketing consent, or external provider is included.

## Scope and trust boundaries

`Authenticated attendee browser -> WordPress REST cookie/nonce -> RSVP service -> private RSVP record`

`Authenticated event owner -> WordPress REST cookie/nonce + edit_post -> event configuration / private attendees / check-in`

Directorist remains authoritative for the event and ownership. The RSVP service stores only admission configuration and private attendee state. It never creates or edits an Event listing.

## Activation and event eligibility

- The plugin defaults off unless `BDS_DIRECTORY_FREE_RSVP_ENABLED` is literal `true`.
- The local control-plane `event_rsvp` pause, when available, denies new configuration/RSVP/check-in writes. Owner/customer reads and customer cancellation remain available during a pause.
- Event eligibility defaults deny through the built-in adapter, which requires Directorist's supported `directorist_get_listings_directory_type()` taxonomy helper, exact type ID `162`, term slug `events`, and matching `_directory_type` meta. Missing helpers, missing terms, recycled IDs, or taxonomy/meta disagreement deny access. The `bds_directory_rsvp_event_eligible` filter runs only after that proof and can further restrict but cannot opt in a listing. The browser cannot choose a post type, directory type, or organizer.
- Organizer operations additionally require server `edit_post` permission for the exact event.

## Identity and consent

- RSVP creation requires an existing authenticated WordPress user; guest name/email input is intentionally absent.
- User id is always server-derived. The request cannot supply an attendee, organizer, email, name, role, capacity counter, or check-in state.
- Creation requires exact boolean `event_operations_consent=true` and records the version/time. It does not grant marketing consent.
- Organizer attendee responses resolve the current account display name and email only after event authorization, are private/no-store/noindex, and are never included in public availability.

## Configuration

- Owner-configurable fields: enabled boolean, capacity 1–10,000, per-person party limit 1–10, optional open/close Unix timestamps, and optimistic revision.
- Configuration writes use an event lock and inside-lock revision recheck.
- Configuration, cancellation, capacity release, and check-in state are read back before success; ambiguous persistence returns an explicit reviewable error.
- The public projection exposes only `available`, `not_open`, `closed`, `full`, or `unavailable`; it does not expose attendee identity or a private attendee list.

## RSVP creation and capacity

- JSON bodies are capped at 8 KB; unknown fields are rejected.
- Authenticated creation attempts are capped without storing IP addresses or user agents.
- Party size is a positive integer bounded by configuration and 10.
- A 16–64 character idempotency key is HMAC-bound to user, event, party size, and consent version.
- An event-scoped stale-safe lock serializes capacity checks, uniqueness claims, creation, cancellation counter release, and check-in.
- One active RSVP per user/event is enforced with a server option key. An interrupted pending claim expires before recovery.
- Capacity is a server counter under the event lock. Creation cannot exceed capacity; cancellation decrements once; cancelled RSVPs cannot check in.
- Stored RSVP fields and the updated capacity counter are read back before success; an incomplete persistence attempt is cancelled and its uniqueness claim is released.
- RSVP references use 192 random bits. Customer lookup remains author scoped; organizer lookup remains event scoped and authorized.

## Privacy, retention, and output

- RSVP records are private, non-queryable, excluded from REST/search, and store event id, attendee user id as post author, party size, status, consent version/time, timestamps, and opaque reference.
- They do not store request IP, user agent, payment/order/provider data, marketing consent, raw email, phone, address, notes, or AI content.
- Responses use `Cache-Control: private, no-store` and `X-Robots-Tag: noindex,nofollow`.
- Cancellation preserves a bounded operational record; hard deletion/retention automation is deferred until policy approval.
- Public analytics may use aggregate reservation counts only through a separately reviewed privacy policy; this core exposes no public count.

## Check-in

- Check-in requires event owner/staff authorization through the exact event.
- First valid check-in is recorded under the event lock. Replay returns the already-checked-in state without creating another event.
- No public scanner, QR route, offline manifest, or attendee search is included.

## Abuse cases

- Oversell race: event lock plus inside-lock capacity/counter checks.
- Duplicate submit/retry: HMAC idempotency plus one-active-per-user/event claim.
- Cross-tenant attendee access: owner-scoped customer lookup; exact event authorization before organizer lookup or identity resolution.
- BOLA check-in/cancel: opaque reference is insufficient; author or event permission is mandatory.
- PII scraping: authenticated organizer authorization, page caps, no-store/noindex, no public list/export.
- Oversized/deep input: 8 KB cap, exact top-level allowlists, scalar/type/range validation.
- Role/event spoofing: IDs are URL parameters but server record/type/permission adapters remain authoritative and default deny.

## Deferred surfaces and release gates

- Transactional email, guest RSVP, QR tickets, export, staff delegation, waitlists, deletion/retention automation, event cancellation, and messaging require separate design and acceptance.
- Paid tickets/deposits/payouts remain entirely separate and disabled pending Stripe Connect/commercial/legal approval.
- Required gates: focused tests; full regression; local secret scan; final frozen standard Rafter scan; Directory staging verification against real Event records; owner A/B and attendee A/B isolation; nonce/auth; capacity race; idempotency; cancel/rebook; check-in replay; privacy; mobile/accessibility; rollback.
