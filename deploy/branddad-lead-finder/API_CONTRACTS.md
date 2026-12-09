# Lead Finder API contracts

Base: `https://{site}/wp-json/bds-lead-finder/v1`

Sites: `branddad.social`, `directory.branddad.social`. Tenant is derived from the host.

## HMAC (all Make routes)

Headers:

- `X-Bds-Timestamp` — unix seconds, ±300s
- `X-Bds-Signature` — hex HMAC-SHA256 of `timestamp + "\n" + sha256(rawBody)` using the derived key `HMAC-SHA256("branddad-lead-finder-make-v1", BDS_LEAD_FINDER_HMAC)` (raw binary inner HMAC)
- `X-Bds-Delivery` — 8–100 `[A-Za-z0-9._:-]` unique per write. Replay → 401

Empty or short secret → **503** `gate_disabled`. Bad signature → **401**. Body > 64 KB → **413**. Unknown fields → **422**. Missing tenant site → **404**. Hourly 60/route → **429**. Make routes use `permission_callback` `bds_lf_make_permission` (HMAC, no transients). Replay and rate run once in the handler.

Do not reuse `BDS_OPENAI_MAKE_HMAC`. Do not restore abandoned Make lead webhooks.

`send`, `publish`, and `promote` in responses stay false unless T Dash later enables production outreach **and** consent exists. This plugin still does not dispatch DMChamp or SendFox.

## Routes

| Method | Path | Body allowlist |
|---|---|---|
| GET | `/status` | (empty) |
| POST | `/jobs` | request_id, idempotency_key, campaign_id, name, country, city, industry, keywords[], sources[], volume, schedule |
| GET | `/leads?lead_id=&limit=` | |
| POST | `/leads` | lead import fields |
| POST | `/leads/update` | lead import fields including lead_id |
| POST | `/dupes` | lead import fields |
| POST | `/outreach-eligibility` | request_id, lead_id, channel (`dmchamp_wa`\|`sendfox_email`) |
| GET | `/offers?lead_id=` | |
| POST | `/outreach` `/replies` `/conversions` | request_id, idempotency_key, lead_id, channel, outcome, provider_id |
| POST | `/consent` `/unsub` | request_id, idempotency_key, lead_id, channel, action, evidence |
| GET | `/campaigns/{campaign_id}/stats` | |
| GET | `/admin/dashboard` | WP `manage_options` |
| POST | `/admin/emergency-stop` | `{ "emergency_stop": true }` |
| GET | `/admin/csv` | WP `manage_options` |

Lead import fields: request_id, idempotency_key, lead_id, name, category, location, country, city, website, email, phone, social[], public_wa_link, seo{}, social_activity, reputation, verification, source, source_date, listing_id, creator_id, campaign_id.

Forbidden on import: tenant, score, price, send, consent flags, catalog amounts.

### Example: start a job

```json
{
  "request_id": "11111111-1111-1111-1111-111111111111",
  "idempotency_key": "job-cancun-cafes-1",
  "name": "Cancun cafes",
  "country": "MX",
  "city": "Cancun",
  "industry": "restaurants",
  "keywords": ["cafe"],
  "sources": ["directory", "hmac_import"],
  "volume": 50,
  "schedule": "daily"
}
```

### Example: offers

Prices are live catalog integers in cents. Empty catalog → `"offers": []`. AI Business Essentials is included when the live product exists (7-day trial, then $29.99/month on the live PDP). Never invent a price in Make.

### Example: eligibility

```json
{"request_id":"…","lead_id":"lf_…","channel":"dmchamp_wa"}
```

Holds include `production_outreach_off`, `wa_consent`, `public_phone_is_not_wa_consent`, `sendfox_not_cold`, `emergency_stop`.

## Retry

Non-retryable: 401, 403, 404, 422, 503 gate_disabled. Retry 429/5xx with the same idempotency key, max 3, honor Retry-After.
