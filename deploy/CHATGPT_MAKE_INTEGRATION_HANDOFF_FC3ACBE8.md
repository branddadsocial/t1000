# BrandDad Website-Side Make.com Integration Handoff

Source commit: `fc3acbe8`  
Prepared: 2026-12-03  
Scope: BrandDad Social and BrandDad Directory website-side APIs only

This handoff is safe to give directly to ChatGPT for Make.com configuration. It documents the deployed contracts without exposing application passwords, API keys, customer data, or payment secrets.

No editorial API request was made while preparing this file. No Make scenario was modified. No social content was published. No message was sent. No Stripe charge or FormWise execution was initiated.

## 1. Hosts, authentication, and shared rules

### Live base URLs

- Social: `https://branddad.social/wp-json/bds-editorial/v1`
- Directory: `https://directory.branddad.social/wp-json/bds-editorial/v1`

Append the route shown in each section to the appropriate base URL.

### Authentication

All 17 routes use WordPress Application Password authentication over HTTPS Basic Auth.

- Username: `bds-editorial`
- Social Make connection: `4908542`
- Directory Make connection: `4908543`
- Each site has a different application password.
- The passwords remain in the Make keychain and the existing gitignored secrets store. Do not paste them into a scenario body, URL, note, data store, log, or this document.
- Reuse connections `4908542` and `4908543`.
- Do not use WordPress connections `4908418` or `4908424` for these routes.
- Cookie authentication is rejected.
- Routes are hidden from the public REST index.
- Responses use `Cache-Control: no-store` where implemented.

### Common Make HTTP module settings

Use **HTTP > Make a request** unless an existing scenario already has the correct module.

- URL: the full HTTPS endpoint in this document.
- Authentication: Basic Auth using the existing per-site connection.
- Parse response: Yes / JSON.
- Body type for POST: Raw JSON, `application/json`.
- Never send unknown fields.
- Never send `post_status`, `publish`, a user role, file bytes, or a remote image URL.
- Store only the response fields required by the next step.
- Treat every non-2xx response as a stopped branch, not as permission to continue.

### Shared rate limits

- Editorial limit: **30 authenticated attempts per WordPress user per rolling transient hour**, shared across the editorial draft, intelligence, publication, and ops gates.
- Rejected authenticated attempts also count.
- HTTP 429 code: `bds_ed_rate`.
- A 429 does not extend the hour. Do not retry repeatedly and do not raise the limit.
- Recommended Make error handler: stop the bundle, retain the same request data, and retry after the next hour boundary with a single attempt.
- Image generation limit: **4 new editorial image draws per user per hour**. Reusing an existing licensed cover does not draw another cover.
- MyMarky, when later authorized for a promotion, publishes a documented limit of **100 requests per minute per organization**.

### Shared errors

| HTTP | Code | Meaning / Make action |
|---|---|---|
| 401 | `bds_ed_auth` | Application password missing, wrong Basic user, or editorial auth plugin unavailable. Stop. |
| 401 | `incorrect_password` | Application password mismatch. Stop; do not create a new credential silently. |
| 403 | `bds_ed_forbidden` | Authenticated user lacks the required post permission. Stop. |
| 404 | `bds_edpub_not_found` | Publication slug is missing, not owned by this user, or is not an eligible Make editorial post. Stop without probing. |
| 413 | `bds_ed_too_large` | POST body exceeds 4096 bytes. Stop and correct the module. |
| 415 | `bds_ed_type` / `bds_ei_type` | Unsupported body or JSON object missing. Stop and correct Content-Type/body. |
| 422 | `bds_ed_invalid` / `bds_ei_invalid` | Unknown or invalid field, invalid URL/channel/subject, or prohibited parameter. Stop; do not retry unchanged. |
| 429 | `bds_ed_rate` | Hourly cap reached. Wait for the hour; make one later retry. |
| 500 | `bds_edpub_image` / `bds_ei_write` | Cover or private-memory write failed. Stop and log for staff review. |

## 2. Route inventory — all 17 website-side routes

| # | Method | Route | Primary use |
|---:|---|---|---|
| 1 | `GET`, `POST` | `/publication` | Read an existing review plan or run the gated publication review. |
| 2 | `GET` | `/publication-queue` | Find owned Make drafts and their holds. |
| 3 | `POST` | `/publication-image` | Create/reuse a licensed on-site cover; never publishes. |
| 4 | `GET` | `/publication-events` | Poll publication-held/published events. |
| 5 | `GET` | `/promotion-queue` | Read published article captions waiting for a later authorized slot. |
| 6 | `GET` | `/events` | Read approved upcoming Directory event listings. |
| 7 | `GET` | `/event-guides` | Group approved upcoming events into city guides. |
| 8 | `GET` | `/event-promotion-queue` | Read event captions and dedupe keys; posting remains disabled. |
| 9 | `GET` | `/calendar-slots` | Read website-local editorial occupancy for the current Cancun date. |
| 10 | `GET` | `/fulfillment` | Read the AI Business Essentials product contract; execution remains off. |
| 11 | `GET` | `/subject` | Resolve listing/customer conversion and affiliate facts safely. |
| 12 | `GET` | `/history` | Read prior editorial/communication memory for a public subject key. |
| 13 | `POST` | `/notify` | Consent, opt-out, Editor's Choice, and 30-day DMChamp gate. Never sends. |
| 14 | `GET` | `/discover` | Find real published Directory listings by category/place. |
| 15 | `GET` | `/maintenance` | Find published Make articles older than 90 days. Read only. |
| 16 | `GET` | `/seo` | Read sitemap/plugin capabilities; never invents rankings. |
| 17 | `GET` | `/readiness` | Read secret-presence and entitlement booleans; never returns secrets. |

## 3. Automatic article publication

### Route 1 — Publication review and gated publication

#### Live endpoints

- `POST https://branddad.social/wp-json/bds-editorial/v1/publication`
- `POST https://directory.branddad.social/wp-json/bds-editorial/v1/publication`
- `GET https://branddad.social/wp-json/bds-editorial/v1/publication?slug={slug}`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/publication?slug={slug}`

#### Authentication

Basic Auth as documented above. The post must be owned by the authenticated `bds-editorial` user, type `post`, origin `make`, and status `draft`, `pending`, or `publish`.

#### POST request schema

```json
{
  "slug": "article-slug",
  "idempotency_key": "optional_8_to_80_chars"
}
```

- `slug`: required string after sanitization.
- `idempotency_key`: optional; pattern `^[A-Za-z0-9_-]{8,80}$`.
- Body maximum: 4096 bytes.
- Allowed fields: only `slug`, `idempotency_key`.
- If the body omits `slug`, the same allowed values may be query parameters.

#### GET parameters

- `slug`: required query parameter.

#### Representative successful response

The full review plan contains the values below plus the detailed check groups generated by the reviewer.

```json
{
  "post_id": 53820,
  "slug": "article-slug",
  "status": "publish",
  "decision": "automatic",
  "eligible": true,
  "holds": [],
  "published": true,
  "auto_publish": true,
  "mode": "gated",
  "replayed": false,
  "promotion": {
    "promote": false,
    "queued": false,
    "fs_poster": "disabled"
  },
  "event": {
    "type": "publication.published",
    "status": "publish",
    "promote": false,
    "platforms": [],
    "mode": "gated"
  }
}
```

If any hold remains, the successful HTTP response keeps the article non-public and returns `published: false`, `decision: manual`, and `event.type: publication.held`.

Known holds include `editors_choice`, `sensitive_topic`, `seo_title`, `seo_meta`, `seo_length`, `formatting`, `source`, `duplicate_title`, `already_public`, `image_rights`, and `category_unmatched`.

#### Recommended Make module

1. Run only after `/publication-queue` returns the draft.
2. If `image_preparation_required` is true, call `/publication-image` first.
3. Re-read `/publication-queue` once after image preparation.
4. Call `POST /publication` only when the refreshed item has `holds: []`.
5. Use a deterministic idempotency key such as a sanitized hash of `{host}|publication|{slug}|{content-version}`.
6. Continue only when `published` is true.
7. Never continue to social publishing unless a later website response also returns `promote: true`. It currently remains false.

### Route 2 — Publication queue

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/publication-queue`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/publication-queue`

#### Parameters

None.

#### Successful response schema and sample

```json
{
  "plugin": "1.1.2",
  "mode": "gated",
  "auto_publish": true,
  "promote": false,
  "items": [
    {
      "id": 53820,
      "slug": "article-slug",
      "title": "Article title",
      "status": "draft",
      "modified": "2026-12-03T13:00:00+00:00",
      "decision": "",
      "published": false,
      "promote": false,
      "image_url": null,
      "image_rights": "missing",
      "image_preparation_required": true,
      "editorial_status": "held",
      "category_valid": true,
      "categories": ["marketing"],
      "holds": ["image_rights"]
    }
  ]
}
```

The route returns at most ten newest owned `make` drafts/pending posts. Manual WordPress drafts are excluded.

#### Recommended Make module

- Scheduler or webhook-triggered HTTP GET.
- Iterator over `items[]`.
- Filter out every item whose `holds[]` contains anything other than a resolvable `image_rights` hold.
- Do not treat `auto_publish: true` as a command to post socially; it means only that the server-side publication gate is active.

### Route 3 — Licensed image preparation

#### Live endpoints

- `POST https://branddad.social/wp-json/bds-editorial/v1/publication-image`
- `POST https://directory.branddad.social/wp-json/bds-editorial/v1/publication-image`

#### Request schema

```json
{
  "slug": "article-slug"
}
```

Deployed 1.1.2 behavior: **only `slug` is accepted by this image route**. Although the shared body parser recognizes an idempotency field for `/publication`, the image handler rejects a non-empty `idempotency_key` with HTTP 422. Do not send one here.

Do not send file bytes, base64, an image URL, a license value, `post_status`, or any other field.

#### Successful response

```json
{
  "mode": "gated",
  "published": false,
  "slug": "article-slug",
  "attachment_id": 12345,
  "url": "https://directory.branddad.social/wp-content/uploads/2026/12/article-slug-illustration.webp",
  "alt": "Scene description",
  "license": "branddad-library",
  "reused": false,
  "pin_id": 12346,
  "promote": false
}
```

If a licensed featured image is already attached, `reused` is true and the route does not draw another cover. Otherwise it creates an on-site 1200×675 WebP cover and a separate Pinterest-format asset, sets the license metadata, and prepends the figure to the draft. It does not publish.

#### Recommended Make module

- Call only when `image_preparation_required` is true.
- Send one JSON field: `slug`.
- After HTTP 200, make one refreshed `/publication-queue` call before deciding whether `/publication` is allowed.
- On 429, stop for the hour. Do not loop.

### Route 4 — Publication events

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/publication-events?since={unix}`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/publication-events?since={unix}`

#### Parameters

- `since`: optional non-negative Unix timestamp; default behavior includes stored events whose timestamp is at least zero.

#### Successful response

```json
{
  "mode": "gated",
  "auto_publish": true,
  "events": [
    {
      "id": "edpub-53820-445ed10b2360",
      "type": "publication.published",
      "occurred_at": "2026-12-03T13:00:00+00:00",
      "slug": "article-slug",
      "post_id": 53820,
      "status": "publish",
      "eligible": true,
      "promote": false,
      "platforms": [],
      "canonical": "https://branddad.social/article-slug/",
      "duplicate": false,
      "mode": "gated"
    }
  ]
}
```

#### Recommended Make module

- Existing scenarios `5081569` and `5081571` may continue polling this route.
- Persist the latest successful `occurred_at` Unix value only after processing the bundle.
- Dedupe on event `id`.
- A social branch must require both `type = publication.published` and `promote = true`. Current `promote` is false, so stop.

### Route 5 — Article promotion queue

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/promotion-queue`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/promotion-queue`

#### Parameters

None.

#### Successful response

```json
{
  "mode": "gated",
  "auto_publish": true,
  "promote": false,
  "max_per_brand_platform_day": 1,
  "timezone": "America/Cancun",
  "slot": "12:30",
  "fs_poster": "disabled",
  "items": [
    {
      "slug": "article-slug",
      "canonical": "https://branddad.social/article-slug/",
      "modified": "2026-12-03T13:00:00+00:00",
      "promote": false,
      "reason": "calendar_cap_one_per_platform_day",
      "image": "https://branddad.social/wp-content/uploads/2026/12/article-slug-editorial.webp",
      "captions": {
        "facebook": "Draft caption",
        "instagram": "Draft caption",
        "linkedin": "Draft caption",
        "pinterest": "Draft caption",
        "threads": "Draft caption",
        "reddit": "Held draft",
        "x": "Draft caption"
      },
      "repromote_after_days": [30, 60, 90]
    }
  ]
}
```

#### Recommended Make module

- Read only after an article is confirmed public.
- Dedupe using the article canonical URL plus brand/platform/date.
- Read `/calendar-slots`, then read the MyMarky schedule/queue before creating any Marky draft.
- Never post while this response says `promote: false`.
- Do not use personal Instagram or personal LinkedIn.
- Threads, Reddit, and X remain unauthorized for this workflow.

## 4. Directory event marketing

### Route 6 — Approved upcoming events

#### Live endpoint

- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/events?place={location-slug}&limit=20`

Social also exposes the route but returns `reason: not_a_directory` and an empty list.

#### Query parameters

- `place`: optional existing Directorist location slug.
- `limit`: optional integer, default 20, maximum 20.

#### Successful response

```json
{
  "plugin": "1.0.0",
  "source": "directory_event_listings",
  "promote": false,
  "generate": false,
  "items": [
    {
      "id": 123,
      "title": "Example Event",
      "url": "https://directory.branddad.social/listing/example-event/",
      "start": "2026-12-10T18:00:00+00:00",
      "timezone": "America/Cancun",
      "venue": "Example Venue",
      "organizer": "Example Event",
      "places": ["playa-del-carmen"],
      "categories": ["Events"],
      "image": "https://directory.branddad.social/wp-content/uploads/example.webp",
      "ticket_url": "https://directory.branddad.social/listing/example-event/",
      "registration": "rsvp",
      "cancelled": false,
      "upcoming": true,
      "schedule": "stored"
    }
  ],
  "unscheduled_count": 0,
  "note": "Dates appear only when the listing already stores one. Nothing was created."
}
```

Only published Directory listings with Directorist type `events` are eligible. Unscheduled, cancelled, past, or draft listings are not promoted. Phone, email, WhatsApp, ticket price, and RSVP attendee names are omitted. `ticket_url` currently points to the public event listing.

#### Recommended Make module

- New event scenario only; do not merge into the article publisher.
- Schedule weekly by city/place slug.
- Stop if `items[]` is empty.
- Treat `start: null` or `schedule: date_not_stored` as ineligible for a timed guide.

### Route 7 — Weekly city event guides

#### Live endpoint

- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/event-guides?place={location-slug}&limit=20`

#### Query parameters

- `place`: optional existing location slug.
- `limit`: optional, capped at 20 source events.

#### Successful response

```json
{
  "plugin": "1.0.0",
  "guides": [
    {
      "place": "playa-del-carmen",
      "cadence": "weekly",
      "title": "Upcoming events in playa del carmen",
      "items": [],
      "generate": false,
      "promote": false
    }
  ],
  "promote": false,
  "note": "A guide lists stored upcoming events. It does not draw a graphic or publish a post."
}
```

At most five place groups are returned when `place` is omitted, and at most eight event rows per guide.

#### Recommended Make module

- Use for weekly city guide preparation only.
- `generate: false` means the website did not create copy or graphics.
- A later Make/creative step may prepare a draft only; it must not publish during testing.
- Reuse event IDs/URLs as dedupe keys.

### Route 8 — Event promotion queue

#### Live endpoint

- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/event-promotion-queue?place={location-slug}&limit=20`

#### Query parameters

- `place`: optional location slug.
- `limit`: optional, maximum 20.

#### Successful response

```json
{
  "plugin": "1.0.0",
  "promote": false,
  "items": [
    {
      "id": 123,
      "url": "https://directory.branddad.social/listing/example-event/",
      "promote": false,
      "reason": "event_promotion_not_authorized_in_this_test",
      "dedupe_key": "sha256-host-event-id",
      "captions": {
        "facebook": "Draft caption",
        "instagram": "Draft caption",
        "linkedin": "Draft caption"
      },
      "graphic": {
        "generate": false,
        "brief": {
          "headline": "Example Event",
          "when": "2026-12-10T18:00:00+00:00",
          "places": ["playa-del-carmen"]
        }
      }
    }
  ],
  "note": "Read only. Do not post these captions during testing."
}
```

#### Recommended Make module

- Iterator over `items[]`, followed by a data-store dedupe check on `dedupe_key`.
- Stop while `promote` is false.
- Do not build or publish a graphic while `graphic.generate` is false.
- Re-check event status immediately before any future authorized scheduling; skip cancelled or expired events.

### Route 9 — Website-local calendar slots

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/calendar-slots`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/calendar-slots`

#### Parameters

None. `place` and `limit` are technically registered by the shared ops router but are ignored by this callback; do not send them.

#### Successful response

```json
{
  "plugin": "1.0.0",
  "timezone": "America/Cancun",
  "slot": "12:30",
  "weekdays": ["Mon", "Tue", "Wed", "Thu", "Fri"],
  "local_date": "2026-12-03",
  "max_per_brand_platform_day": 1,
  "occupied_today": true,
  "reason": "local_publication_already_today",
  "promote": false,
  "mymarky": "not_called",
  "fs_poster": "disabled",
  "scope": "this_site_editorial_posts_only",
  "note": "This is not the MyMarky calendar. Do not post. Keep the caption until Make confirms that brand and platform have an empty 12:30 slot."
}
```

`reason` is `weekend`, `local_publication_already_today`, or `local_slot_empty`.

#### Recommended Make module

- Use after the promotion queue, never as proof that MyMarky itself is empty.
- Then search MyMarky by canonical URL/dedupe metadata and inspect the workspace schedule/queue.
- At most one post per brand, platform, and day.
- Thursday remains the Directory offer on Facebook and Instagram.
- Current website response keeps `promote: false`; stop.

## 5. FormWise and subscription fulfillment

### Route 10 — AI Business Essentials fulfillment contract

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/fulfillment`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/fulfillment`

#### Parameters

None.

#### Successful response

```json
{
  "plugin": "1.0.0",
  "product": "AI Business Essentials",
  "price": "29.99",
  "currency": "USD",
  "interval": "month",
  "trial_days": 7,
  "card_required": true,
  "trial_is_free": false,
  "customer_ai_execution": false,
  "stripe_charge": false,
  "inclusions": {
    "health_summary": 1,
    "social_drafts": 10,
    "local_seo_report": 1,
    "review_drafts": 5
  },
  "drafts_require_review": true,
  "usage_meter": "not_enabled",
  "account_isolation": "this response has no customer id and no other account usage",
  "note": "Product rules only. Execution stays off and no charge was created."
}
```

#### Verified FormWise state

- Organization: `branddad-social` / BrandDad Social.
- Customer portal: login required, restricted to admitted groups, no public storefront.
- Business Essentials FormWise plan: $29.99/month, 75 FormWise-plan credits, privately assigned after an eligible BrandDad Social subscription activates.
- BrandDad Social/WooCommerce remains the billing authority.
- Approved allow-only tools: BrandDad AI Studio plus Copy and Reviews, Marketing Strategy Builder, LinkedIn Profile Analyzer, Review Dispute Assistant, SEO Action Planner, Website Improvement Planner, Instagram Link Recovery Assistant, and Campaign Brief Builder.
- AI Studio conversation API is enabled; transaction API is disabled.
- No customer was provisioned and no FormWise execution was run during verification.
- Live Social customer endpoints `/ai/tools`, `/trial`, `/account/status`, `/reports/value`, and POST `/ai/jobs` fail closed with HTTP 401 for signed-out callers.

#### Recommended Make module

- Read `/fulfillment` as configuration only.
- Do not use it to provision a user, charge Stripe, assign a FormWise group, or deduct credits.
- Add no FormWise execution module until the BrandDad entitlement check, customer identity, usage meter, successful-output rule, and idempotent provisioning flow are enabled and tested.
- Do not call the seven-day period “free”; a card is required and `trial_is_free` is false.
- Do not initiate a live Stripe charge in testing.

## 6. Customer intelligence and affiliate growth

### Route 11 — Subject, listing, conversion, and affiliate status

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/subject`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/subject`

Use Directory when listing, claim, category, place, and profile-completeness facts are needed.

#### Query parameters

Provide exactly one primary identity:

- `website`: full public website URL including host.
- `username`: public handle without `@`.
- `profile_id`: published Directory listing ID.
- `subject`: the previously stored public website host or handle.
- `keyword`: optional duplicate-check phrase of at least three characters.

Email addresses are rejected. The response omits email, phone, WhatsApp value, price, and affiliate code.

#### Successful response

```json
{
  "found": true,
  "identity": {
    "reliable": true,
    "reason": "exact_website_host"
  },
  "listing": {
    "id": 1200,
    "title": "Example Cafe",
    "url": "https://directory.branddad.social/listing/example-cafe/",
    "claimed": false,
    "categories": ["Cafe"],
    "places": ["Austin"],
    "google": null
  },
  "conversion": {
    "has_directory_listing": true,
    "listing_claimed": false,
    "registered_after_featured": false,
    "affiliate_joined": false,
    "purchased_services": false,
    "trial_activated": false,
    "previously_contacted": false,
    "opted_out": false,
    "has_photo": true,
    "has_website": true,
    "has_location": true,
    "has_whatsapp": true,
    "profile_complete": true
  },
  "duplicates": [],
  "history_count": 0,
  "plugin": "1.0.2"
}
```

`affiliate_joined` is true only when the claimed WordPress user has a Partnero reference on file. `purchased_services` requires a processing or completed paid WooCommerce order. `trial_activated` requires an eligible order item with a configured seven-day trial. Unknown values stay false; the route must not infer them.

#### Recommended Make module

- Call before editorial outreach, affiliate follow-up, trial messaging, or a new article angle.
- Require `identity.reliable: true` before treating a listing match as the same business.
- If `opted_out` is true, stop all outreach.
- If `duplicates` is non-empty, route to a new topic/angle instead of creating a repeat.
- Use booleans only for segmentation; do not expose the internal affiliate reference.

### Route 12 — Subject history

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/history?subject={public-key}`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/history?subject={public-key}`

#### Query parameters

- `subject`: required public website host or public handle. Email is rejected.

#### Successful response

```json
{
  "found": true,
  "subject": "example.com",
  "storage": "independent",
  "site": "directory.branddad.social",
  "peer_history": "https://branddad.social/wp-json/bds-editorial/v1/history",
  "items": [
    {
      "topic": "How Example Cafe serves Austin",
      "slug": "example-cafe-austin",
      "post_id": 53819,
      "category": "Cafe",
      "place": "Austin",
      "kind": "article",
      "date_gmt": "2026-12-01T21:00:00+00:00"
    }
  ]
}
```

`storage` is `independent`; `site` is the current host; and `peer_history` is the other BrandDad site's history endpoint. Each site remains the source of truth for its own private history.

#### Recommended Make module

- Query both sites only when cross-site editorial history is required.
- Merge by subject + slug + post ID in Make data store `102743`.
- Do not treat the Make data store as authoritative over WordPress.
- Use history to prevent repeat outreach and repetitive coverage.

### Route 13 — DMChamp notification gate

#### Live endpoints

- `POST https://branddad.social/wp-json/bds-editorial/v1/notify`
- `POST https://directory.branddad.social/wp-json/bds-editorial/v1/notify`

#### Request schema

```json
{
  "subject": "example.com",
  "article_url": "https://directory.branddad.social/example-cafe-austin/",
  "consent": true,
  "editors_choice": false,
  "channel": "dmchamp",
  "record_sent": false
}
```

- `article_url` must be HTTPS on the same host as the called endpoint.
- `channel` must equal `dmchamp`.
- `consent` must be true for readiness.
- `editors_choice: true` always holds for human approval.
- `record_sent: true` is allowed only after DMChamp accepted the authorized message.
- The route itself never sends.

#### Ready response

```json
{
  "status": "ready",
  "send": false,
  "reason": "prepared_not_sent",
  "subject": "example.com",
  "article_url": "https://directory.branddad.social/example-cafe-austin/",
  "channel": "dmchamp",
  "note": "This route does not message anyone. Make may hand a ready result to the existing DMChamp module."
}
```

Held reasons include `reserved_website`, `editors_choice_needs_approval`, `no_consent`, `opted_out`, and `already_contacted`. A successful post-send recording returns `status: ready`, `send: false`, `reason: recorded`.

#### Recommended Make module

1. HTTP POST `/notify` with `record_sent: false`.
2. Filter: continue only when `status = ready`, `reason = prepared_not_sent`, and the lead still has consent.
3. DMChamp module may then send through an already authorized channel.
4. Only after DMChamp confirms acceptance, call `/notify` again with the same identity/article and `record_sent: true`.
5. Never send an Editor's Choice message automatically.
6. Enforce opt-out and stop conditions before every send.

#### DMChamp blocker/status

- Existing `BDS Incoming` agent is active.
- BrandDad Social Instagram and Messenger are connected through Meta.
- Website chat is connected.
- WhatsApp Business API and WhatsApp Web are not connected.
- Do not add a WhatsApp send path until an official connection and consent flow are verified.

### Route 14 — Directory discovery

#### Live endpoint

- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/discover?category={slug-or-alias}&place={location-slug}`

Social returns `{ "results": [], "reason": "not_a_directory" }`.

#### Query parameters

- `category`: optional category slug or supported alias.
- `place`: optional existing location slug.
- At least one is required.

Known aliases include restaurant → restaurants; coffee/cafe/coffee-shop → existing coffee categories; gym → gyms; nightclub → night-clubs; influencer/creator → creators-influencers.

#### Successful response

```json
{
  "results": [
    {
      "id": 1838,
      "title": "Example Restaurant",
      "url": "https://directory.branddad.social/listing/example-restaurant/",
      "categories": ["Restaurants"],
      "places": ["Austin"]
    }
  ],
  "categories": ["restaurants"]
}
```

#### Recommended Make module

- Use only results returned by Directory.
- Never invent a listing or city/category relationship.
- Empty results with a non-empty `categories` array means no eligible published listing matched.
- `reason: no_matching_category` means the requested word does not resolve to an existing Directory category.

### Route 15 — Editorial maintenance candidates

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/maintenance`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/maintenance`

#### Parameters

None.

#### Successful response

```json
{
  "items": [
    {
      "id": 53819,
      "slug": "older-article",
      "url": "https://branddad.social/older-article/",
      "age_days": 120,
      "signal": "age_only"
    }
  ],
  "note": "Age is not a ranking or decay score. Nothing was changed."
}
```

#### Recommended Make module

- Monthly/weekly read-only review.
- Treat `age_only` as a review candidate, not proof of declining performance.
- Create a new follow-up draft through the editorial workflow; do not silently rewrite or redate the live article.

### Route 16 — SEO capability status

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/seo`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/seo`

#### Parameters

None.

#### Successful live-shape response

```json
{
  "yoast": false,
  "rank_math": false,
  "sitemap": "https://branddad.social/bds-sitemap.xml",
  "core_sitemap": "empty_body",
  "article_schema": true,
  "google_search_console": "use_the_make_connection",
  "warpindex": "external_subscription",
  "ranklytics": "external_subscription",
  "rankings": null,
  "note": "This route does not promise indexing or rankings."
}
```

Use the matching host in `sitemap` for Directory.

#### Recommended Make module

- Read-only health/configuration check.
- Google Search Console uses its own Make connection `4908551`; it is not WordPress Basic Auth.
- Never manufacture ranking or indexed-page values when `rankings` is null.
- Search Console errors must not prevent an editorial draft from saving.

### Route 17 — Integration readiness booleans

#### Live endpoints

- `GET https://branddad.social/wp-json/bds-editorial/v1/readiness`
- `GET https://directory.branddad.social/wp-json/bds-editorial/v1/readiness`

#### Parameters

None.

#### Successful response

```json
{
  "editorial": "1.0.2",
  "intelligence": "1.0.2",
  "formwise_key_present": true,
  "formwise_entitlements_on": false,
  "stripe_webhook_present": true,
  "stripe_testmode": false,
  "customer_ai_execution": false
}
```

Values depend on the called host. The route returns booleans and version strings only; it never returns a secret or spends credits.

#### Recommended Make module

- Use as a deployment/readiness gate, not as an activation action.
- Stop customer-AI branches unless both `formwise_entitlements_on` and `customer_ai_execution` are true in a later deliberately enabled version.
- Do not infer that `formwise_key_present` means customer execution is authorized.
- Do not call Stripe based on this response.

## 7. Recommended Make scenario designs

### A. Automatic article publication

Recommended order for scenarios `5081572` and `5081573`:

1. Scheduler or existing draft-created trigger.
2. HTTP GET `/publication-queue` on the same host.
3. Iterator `items[]`.
4. Filter: owned draft/pending, `promote` false is expected.
5. If `image_preparation_required = true`, HTTP POST `/publication-image` with `{ "slug": item.slug }` only.
6. HTTP GET `/publication-queue` once to refresh holds.
7. Locate the same slug.
8. Filter: `holds[]` is empty and `editorial_status = eligible`.
9. HTTP POST `/publication` with slug and deterministic idempotency key.
10. Filter: `published = true`.
11. HTTP GET `/promotion-queue`.
12. HTTP GET `/calendar-slots`.
13. Stop because `promote` is currently false. Do not publish socially.

Keep scenarios `5081569` and `5081571` polling `/publication-events`. Do not edit scenarios `5078294`, `5078295`, `5079430`, `5078841`, `5078845`, or `1717130` as part of this handoff.

### B. Directory event marketing

Use a new scenario only:

1. Weekly schedule by city.
2. HTTP GET `/events?place={slug}&limit=20` or `/event-guides?place={slug}`.
3. Iterator eligible events/guides.
4. HTTP GET `/event-promotion-queue?place={slug}&limit=20`.
5. Data-store dedupe on `dedupe_key`.
6. Stop while `promote` is false.
7. When later authorized, prepare a draft graphic/caption; re-check cancellation and date before scheduling.

### C. Customer conversion and affiliate growth

1. Trigger from a legitimate registration, claim, trial, purchase, or editorial-feature event.
2. HTTP GET Directory `/subject` using a verified public website/handle/listing ID.
3. Filter on `identity.reliable` and opt-out.
4. HTTP GET `/history` to prevent duplicate contact.
5. Segment using `listing_claimed`, `affiliate_joined`, `purchased_services`, `trial_activated`, and `profile_complete` only.
6. HTTP POST `/notify` with consent and `record_sent: false`.
7. Stop unless `status = ready` and `reason = prepared_not_sent`.
8. DMChamp may send through an authorized connected channel.
9. On accepted send only, POST `/notify` with `record_sent: true`.

### D. FormWise fulfillment

Do not activate yet. The safe current scenario is:

1. HTTP GET Social `/fulfillment` to read the contract.
2. HTTP GET Social `/readiness`.
3. Stop while `customer_ai_execution` is false, entitlements are off, or usage metering is not enabled.

Future execution requires server-side customer identity, paid/trial entitlement, account isolation, per-tool allowance checks, success-based usage deduction, idempotency, failure logging, and reviewed-draft handling before a Make module calls FormWise.

## 8. Authorization and production blockers

- **Hourly editorial limit:** the shared 30-attempt limit was active after deployment verification. Do not consume more calls until it resets; then make one queue request only.
- **Held Directory drafts:** do not publish `gitex-ai-latam-2027-sao-paulo-business-listings` or `ces-2027-las-vegas-directory-checklist` unless a fresh queue response shows all holds cleared after any required image preparation.
- **Social promotion:** every current publication/event/promotion response forces `promote: false`. No social module may run.
- **MyMarky:** Facebook and Instagram company-page integrations are readable and valid for both workspaces, but queues are populated. Always dedupe and inspect the actual schedule before any future authorized draft creation.
- **LinkedIn:** do not sign in, reconnect, test, or publish before December 5, 2026 at 11:37 AM EST, or the exact later time LinkedIn confirms.
- **Threads and Reddit:** no verified authorized publisher for this workflow.
- **X:** no authorized account for this workflow.
- **DMChamp WhatsApp:** WhatsApp Business API and WhatsApp Web are not connected.
- **WarpIndex:** only the sign-in wall is verified. No workspace, covered-site list, API credential, or automation endpoint is confirmed. Do not purchase or create a replacement account.
- **Ranklytics:** no authorized session. Historical WordPress header notes are not proof of a live Ranklytics connection.
- **Search Console:** connection `4908551` is separate from WordPress. Confirm property access before depending on Directory reports.
- **FormWise:** key exists, but customer entitlements and execution are deliberately off; usage meter is not enabled.
- **Stripe:** live mode exists. Do not initiate a real charge for testing.
- **Make:** this file is a handoff only. Existing scenarios were not modified.

## 9. Verified production status at source commit

- Publisher plugin `1.1.2` deployed on Social and Directory.
- Ops plugin `1.0.0` deployed on Social and Directory.
- Both authenticated `/publication-queue` checks returned HTTP 200, `mode: gated`, `auto_publish: true`, `promote: false` before the shared limit was exhausted.
- Both `/calendar-slots` and `/fulfillment` checks returned HTTP 200.
- Directory `/events`, `/event-guides`, and `/event-promotion-queue` returned HTTP 200 with zero eligible items at test time.
- Signed-out `/subject`, `/notify`, `/calendar-slots`, `/events`, and customer AI endpoints failed closed with HTTP 401.
- No social post, message, Stripe charge, customer AI execution, or Make scenario modification occurred during verification.

## 10. ChatGPT operating instructions

1. Do not edit a production Make scenario merely to test this documentation.
2. Do not bypass holds, consent, opt-outs, profile identity checks, or rate limits.
3. Do not send `post_status` or any undocumented field.
4. Do not publish while `promote` is false.
5. Do not call FormWise while customer execution is false.
6. Do not initiate Stripe charges.
7. Do not retry the editorial API while its hourly cap is active.
8. Do not purchase software or create replacement vendor accounts.
9. Preserve the per-site separation: Social and Directory use different WordPress installations and different application passwords.
10. Report any blocker accurately instead of fabricating a successful connection.
