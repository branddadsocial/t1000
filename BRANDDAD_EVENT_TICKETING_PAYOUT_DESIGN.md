# BrandDad Directory Event Ticketing and Payout Design

Status: implementation-ready architecture; live internal charges/payouts are not authorized or operational.

## Product decision

BrandDad Directory should support three clearly separated event paths on the existing authoritative event listing:

1. **External tickets/registration** — the organizer supplies a verified HTTPS destination. BrandDad shows `Get Tickets` or `Register` and does not process money or claim attendance.
2. **Free RSVP** — BrandDad can record a bounded reservation and provide the organizer a private attendee list. Capacity, cancellation, consent, and check-in are managed in the Directory.
3. **Paid BrandDad tickets/RSVPs** — available only after an approved Stripe Connect marketplace architecture, organizer onboarding, pricing/fees, refunds/disputes/tax policy, webhooks, test payments, and payout acceptance.

An event chooses one active path. A visitor should never see two competing purchase actions for the same admission type.

## Authoritative records

- Directorist remains authoritative for the event page, organizer ownership, title, date, location, image, description, and public status.
- A separate private ticketing record may store admission configuration, capacity, sale window, external URL, and Connect readiness. It references the event ID; it does not duplicate the event.
- Private RSVP/order/check-in records reference the event, admission type, attendee account/order, and opaque ticket token.
- WooCommerce/Stripe remain authoritative for paid order/payment/refund state. Ticket access is derived from confirmed payment, never client input.

## Organizer authorization

- Configuration requires an authenticated session plus native `edit_post` permission for the published event.
- Organizer payout onboarding uses the platform's approved Stripe Connect flow. BrandDad never collects bank credentials.
- A connected account ID is server-controlled, encrypted or provider-referenced as appropriate, and never accepted from a public form.
- Public ticket sales remain fail-closed unless organizer identity, event ownership, Connect account status, charges/payout capability, pricing, capacity, sale window, and refund terms all pass.

## External ticket links

- HTTPS only; reject credentials, IP literals, localhost/local/internal/test suffixes, and nonstandard ports.
- Display the destination host before the visitor leaves BrandDad.
- Use `rel="noopener noreferrer"` and clearly state that checkout/refunds occur with the external provider.
- Do not count an outbound click as a sale, registration, or attendee.
- Periodically revalidate only through a separately reviewed SSRF-safe worker; broken links should hide the action and alert the organizer.

## Free RSVP

- Require customer name and email only when necessary for admission; consent copy must distinguish event operations from marketing.
- Use an HMAC-bound idempotency key and event-level capacity lock.
- Capacity decrement and RSVP creation must be atomic. Waitlist behavior is explicit; never silently overbook.
- Customer can view/cancel their own active RSVP. Organizer can view only attendees for events they own. Administrator access is audited.
- Attendee lists are private, no-store, noindex, paginated, export-controlled, and excluded from public analytics/search/AI.
- Email/QR delivery requires verified transactional-email configuration and purpose-limited templates.

## Paid tickets and paid RSVP

Recommended baseline to evaluate: Stripe Connect destination charges or separate charges/transfers using the existing BrandDad Stripe platform account. Final selection requires accountant/legal/provider review for operating countries.

Required server flow:

1. Customer selects an admission type and quantity.
2. Server validates event, sale window, capacity, per-order limits, currency, unit price, organizer, and Connect readiness.
3. Server creates a short-lived inventory hold under an idempotency key.
4. WooCommerce creates the order from the server-owned admission configuration; the browser cannot set price, fee, destination account, or payout.
5. Stripe processes payment without BrandDad storing card data.
6. A verified signed webhook confirms the payment and exact order mapping.
7. Confirmation atomically converts the hold into issued opaque ticket(s), records the platform fee/payout basis, and sends the approved confirmation.
8. Expired/failed payment releases the hold exactly once.
9. Refund/cancellation webhooks revoke affected tickets and adjust transfer/payout state idempotently.

No ticket is issued from a browser success redirect alone.

## Fees, payouts, refunds, disputes, and tax

Decisions still requiring approval:

- BrandDad platform fee and whether fees are fixed, percentage, or combined.
- Who absorbs Stripe processing, refund, dispute, currency-conversion, and Connect fees.
- Organizer payout timing and reserve/hold policy.
- Partial refunds, event cancellation, postponement, transfer, resale, and no-show policies.
- Tax/VAT responsibility, invoices, reporting, and supported organizer countries/currencies.
- Negative-balance and dispute recovery.

Do not advertise “instant payout” or “organizer receives the full ticket price.” Show a fee breakdown before organizer activation and before customer payment.

## Ticket and check-in security

- Generate at least 192 random bits for every public ticket token; store only a keyed hash where practical.
- QR payload uses an owned Directory HTTPS route and contains no customer name, email, event secret, sequential order ID, or payment data.
- Check-in requires an authenticated organizer/staff role scoped to the event.
- First valid scan atomically records check-in. Repeat scans return an already-used state without exposing attendee details to unauthorized scanners.
- Lost/reissued tickets revoke the prior token and preserve a bounded audit trail.
- Offline check-in, if later supported, needs signed short-lived manifests and conflict reconciliation; it is not included initially.

## Privacy and retention

- Public page: event facts, ticket availability, price/fee disclosure, external-provider disclosure.
- Customer: own orders/tickets/RSVPs only.
- Organizer: own event attendee and settlement data only.
- Administrator: audited support access.
- Do not expose attendee lists publicly or to AI workflows.
- Define retention for cancelled holds, attendee contact data, check-in logs, financial/tax records, and provider IDs before launch.
- Support customer access/deletion where legally permitted without deleting required financial records or corrupting organizer settlement evidence.

## Required APIs after approval

- Owner event admission configuration GET/PUT with optimistic revision and exact event authorization.
- Public admission availability GET with no private counts beyond intended availability labels.
- Customer RSVP/create/cancel/list routes with idempotency and capacity locks.
- Organizer attendee list/export/check-in routes with event-scoped permission and audit.
- Server-only Woo line creation and webhook-driven ticket issuance/revocation.
- Stripe Connect onboarding/status return handled server-side with state/PKCE-equivalent provider controls.
- Administrator settlement/reconciliation views with no raw bank/card data.

## Acceptance sequence

1. Confirm the real Directorist event type/fields and preserve existing event URLs/data.
2. Implement and test external links first.
3. Implement free RSVP in staging with capacity, cancellation, private attendee list, export, check-in, retention, and transactional email.
4. Obtain approval for Stripe Connect architecture, countries, fees, policies, and test account.
5. Implement paid orders, signed webhook idempotency, holds, issuance, refunds, disputes, payouts, and reconciliation in test mode.
6. Test organizer A/B isolation, customer A/B isolation, oversell races, duplicate webhooks, abandoned checkout, partial/full refund, event cancellation, check-in replay, exports, mobile/accessibility, and rollback.
7. Only then enable paid tickets for a small approved organizer cohort.
