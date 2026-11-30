# BrandDad SEO Intelligence & Indexing Manager API contract

Version: `0.1.0`  
Namespace: `/wp-json/branddad/v1`

All private responses send `Cache-Control: private, no-store` and `X-Robots-Tag: noindex, nofollow`. WordPress cookie authentication requires the ordinary REST nonce. The plugin introduces no bearer token or cross-site session.

## Administrator endpoints

### `GET /admin/seo/summary`

- Permission: authenticated user with `manage_options`.
- Returns: local site identity, URL inventory, verified Search Console aggregates when configured, technical issue counts, bounded job counts, provider readiness, deny-only controls, and schedules.
- Search/index values remain `unknown` when a verified source is absent.

### `GET /admin/seo/urls`

- Permission: `manage_options`.
- Query: `site_id`, `index_state`, `content_type`, `language`, `country`, `city`, `category`, `from`, `to`, `page`, `limit`.
- Bounds: `limit` 1–100; `page` 1–1000; dates use `YYYY-MM-DD`; all filter columns are fixed server-side.
- Returns: allowlisted public technical fields only. No customer email, token, credential, provider body, or raw audit payload.

### `GET /admin/seo/opportunities`

- Permission: `manage_options`.
- Query: optional `limit` 1–100.
- Returns: verified Search Console near-first-page, low-CTR, decline, and cannibalization signals; verified local link-graph orphans; editorial topic-fingerprint duplicates. No invented volume, difficulty, traffic, or rank.

### `POST /admin/seo/run`

- Permission: `manage_options`.
- Body ceiling: 8 KiB.
- Body: `{ "task": "discover" | "worker" | "gsc_sync" | "gsc_submit_sitemaps" }`.
- Behavior: bounded/idempotent local discovery or queue work. `gsc_sync` fails closed when official credentials/property are unavailable.
- Sitemap submission additionally requires the server-side `BDS_SEO_GSC_ALLOW_SITEMAP_SUBMIT=true` switch and an OAuth token with the official `webmasters` write scope. Ordinary sitemap status reads remain separate.

### `GET|POST /admin/seo/controls`

- Permission: `manage_options`.
- POST body ceiling: 4 KiB.
- POST shape: `{ "revision": 1, "paused": { "crawl": true|false, "providers": true|false, "recommendations": true|false } }`.
- Behavior: optimistic revision check, stale-safe write lock, fixed boolean allowlist, bounded audit record. Controls are deny-only; unpausing cannot bypass missing credentials, entitlement, authorization, or URL safety.

## Customer endpoints

### `GET|POST /me/seo/sites`

- Permission: authenticated WordPress user; writes additionally require an eligible existing SEO/Business Essentials/Complete plan.
- GET: returns at most five rows owned by the current session user.
- POST body ceiling: 8 KiB. Shape: `{ "base_url": "https://example.com/", "label": "Example", "authorization_confirmed": true, "permission_level": "monitor" | "recommend" }`.
- URL controls: HTTP(S), standard port, no credentials/IP literal, public DNS only, zero redirect during checks. The owner is always derived from the session.
- Abuse controls: ten writes per user per minute and maximum five registered hosts. This release stores no remote CMS credential and cannot change a customer website.

### `GET /me/seo/summary?site_id={id}`

- Permission: authenticated exact owner of the active site row with a current eligible existing plan.
- Cross-owner/missing resources return uniform 404.
- Returns: that site's bounded inventory, technical signals, and verified search figures. Global provider configuration, controls, and schedules are removed.

Connected customer sites receive one bounded home-page monitor per daily schedule. Execution also enforces each site's configured daily fetch/provider ceiling; exhausted work is deferred until the next UTC budget window without consuming a retry attempt.

## Public endpoint

### `GET|HEAD /branddad-news-sitemap.xml`

- Public because search crawlers require it.
- Exact path and GET/HEAD only; maximum 1,000 eligible published editorial posts from the last 48 hours.
- Contains public permalink, accurate publication name/language/date/title only.
- Does not create, update, index, or submit content.

## Provider boundaries

- Search Analytics uses the official fixed `www.googleapis.com/webmasters/v3/sites/{property}/searchAnalytics/query` endpoint with read-only data semantics.
- URL Inspection uses the official fixed `searchconsole.googleapis.com/v1/urlInspection/index:inspect` endpoint. It observes status; it is not an indexing request.
- IndexNow uses `https://api.indexnow.org/indexnow`, only for an already-inventoried same-host public URL and only with a valid server-side key/key location.
- Google Indexing API is deliberately absent because it is restricted to eligible `JobPosting` and livestream `BroadcastEvent` pages.
- WarpIndex, Ranklytics, Make, Marky, Money Robot, and other providers stay unavailable until an authorized documented adapter is verified. No endpoint is invented.
