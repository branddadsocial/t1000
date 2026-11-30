# BrandDad Directory Free RSVP — Manual Security Review

Reviewed: 2026-11-30

Scope: `deploy/008-bds-directory-free-rsvp-mu.php` `0.1.0`, focused behavior/contract tests, and the previously confirmed Directorist Event schema.

## Result

No blocking local defect remains after review. The implementation is **default-off and not production verified**. It cannot operate until a separately reviewed Directorist adapter explicitly marks an exact published listing as an Event, and it must not be enabled before the frozen standard Rafter scan and hosted isolation/race/privacy acceptance.

## Review findings

- Authentication/BOLA: all attendee/customer routes require the existing WordPress account. Customer lookup is author scoped; organizer configuration, attendee, and check-in routes revalidate exact Event eligibility and `edit_post` permission. Missing and foreign records return uniform 404 responses.
- Event spoofing: `at_biz_dir` plus published state are necessary but insufficient. The exact Event adapter defaults false; no request field can opt a listing in or assign an organizer.
- Consent/PII: exact event-operations consent is required and versioned. No marketing consent is inferred. Raw email/name are not copied into RSVP records; organizer identity resolution occurs only after event authorization in private no-store output.
- Input: JSON is capped at 8 KB, must be an object, and uses exact top-level allowlists. Integers, time bounds, idempotency keys, event ids, page numbers, and opaque references are bounded.
- Replay/race/oversell: account/event/party/consent/key HMAC idempotency, one active RSVP per account/event, stale-safe event locks, inside-lock capacity checks, and read-after-write verification protect the transition. Capacity cannot be lowered below reservations. Ambiguous persistence returns an explicit error rather than success.
- Cancellation: only the attendee can cancel; state is rechecked under the event lock; capacity releases once; cancelled and checked-in records cannot release it again. Records are preserved rather than hard deleted.
- Check-in: organizer authorization and exact event/reference scope are required; inactive records fail; first check-in stores server user/time and replay returns the original time.
- Availability: the public response reveals only a coarse state and maximum party size when open. It exposes no attendee name, email, list, exact reserved count, or ticket identifier.
- Abuse/availability: authenticated creation attempts are capped without persisting IP or user agent. Queries are page capped. No upload, remote request, email, export, QR, payment, order, Stripe, connected account, or payout surface exists.
- Integrity/dependencies: no dependency or credential was added. The canonical source is checksum pinned.

## Residual risks and gates

- WordPress option locks are application-level, not database transactions. Hosted concurrency tests must attempt simultaneous last-capacity claims, cancellations, rebooking, and check-in before activation.
- The private counter needs an administrator-only reconciliation design before large-scale use; no public/client counter repair exists.
- Staff delegation, guest RSVP, email, QR, export, retention deletion, waitlists, and event-cancellation workflows are deliberately absent and require separate security/privacy acceptance.
- The exact Directorist Event adapter must be implemented from authoritative runtime data, not a guessed meta key.
- Local `rafter secrets .` passed with no detected secret; the known Betterleaks output-version warning remains a tooling warning.
- Required remaining gates: final standard `rafter run --mode fast`; Directory staging; owner A/B and attendee A/B; nonce/auth; rate; capacity race; failure injection; privacy/cache; mobile/accessibility; error logs; backup/rollback.

Canonical-LF SHA-256: `739411A8B45F90F83E436E0A946FCE956AC0ED67076BEF9401930ADCBD8E7ADC`.
