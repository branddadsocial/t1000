# BrandDad SEO Intelligence & Indexing Manager secure design

Date: 2026-11-30

## Scope and preserved authorities

One reusable MU-plugin runs independently on the existing Social and Directory WordPress installs. It does not merge databases, sessions, users, billing, or SEO-plugin ownership. WordPress remains the content and sitemap authority; existing SEO plugins remain metadata authorities; Woo/lifecycle events remain conversion authorities; Google Search Console, when connected, is the verified search/index source. WarpIndex, Ranklytics, Money Robot, FormWise, Make, Marky, and DMChamp remain external providers and are not called until an authorized documented adapter is configured.

The first release inventories eligible public content, performs bounded technical checks, maintains a private history/job ledger, exposes administrator and owner-scoped summaries, provides verified-data opportunity calculations, serves an accurate news sitemap for eligible recent editorial posts, and implements fail-closed Search Console and IndexNow adapters. It does not use Google's restricted Indexing API, change public URLs/content/robots/noindex/checkout/account pages, create backlinks, publish articles, or fabricate provider data.

## Data-flow and trust boundaries

```text
[Public/admin browser] -> [CDN/WAF] -> [WordPress session + REST/admin] -> [SEO domain service]
                                                               |       -> [local WP tables]
                                                               |       -> [same/public website fetch]
                                                               |       -> [Google OAuth/GSC fixed endpoints]
                                                               |       -> [IndexNow fixed endpoint]
[WP publish/update event] --------------------------------------+       -> [bounded job queue]
[WP-Cron/existing scheduler] ------------------------------------------> [bounded worker]
```

Boundaries are browser-to-edge, edge-to-WordPress, WordPress-to-database, WordPress-to-public URL, and WordPress-to-provider. Every provider response and fetched page remains untrusted.

## Authentication and authorization

- Human identity uses existing WordPress cookie sessions. No new password, JWT, cross-site session, or shared account primitive is introduced.
- Administrator routes/UI require `manage_options`; commerce-derived conversion aggregates may additionally reuse existing `manage_woocommerce` data but are never public.
- Customer-site routes use `/me/seo/sites`, derive the owner from `get_current_user_id()`, and scope every lookup/write to that owner. Request-supplied tenant or owner IDs are never trusted.
- Scheduled jobs run as the local service, not as a user. They can inspect only registered URLs and cannot grant entitlements or alter public content.
- Cross-site aggregation remains fail closed until an approved signed service protocol/secret exists. No `BDS_ACCOUNT_LINK_SECRET` is invented.

## Stored data and retention

- URL inventory: public URL, public metadata/technical signals, source type/id, bounded issue codes, hashes, timestamps, and verified index state. Retain while the source/site is active plus 24 months of bounded history.
- Search metrics: Search Console query/page/date/country/device aggregates. Query text is bounded and sanitized because search queries can contain identifiers. Retain 16 months, matching the useful Search Console window.
- Customer site registry: WordPress owner ID, public host/base URL, explicit authorization timestamp, permission level, quotas, and status. No remote CMS password/token is accepted in this release.
- Jobs/audit: opaque hashes, types, status, attempts, bounded error codes, actor IDs, and timestamps. No bearer tokens, provider bodies, raw request bodies, emails, or IP addresses are logged. Retain 24 months.
- Provider credentials exist only as server-side constants/filter results outside Git. OAuth access tokens are transient and never returned or logged. No payment-card data exists here.
- Current StartHost disk/database encryption and WordPress backup boundaries remain; the plugin adds no custom cryptography or reversible credential store.

## API and input design

- Versioned REST namespace `branddad/v1`; administrator and `/me` resource shapes make the authorization boundary explicit.
- Every write has a 4–8 KiB body ceiling, explicit scalar/enum allowlists, optimistic/idempotent behavior, a stale-safe lock, and stable non-sensitive errors.
- Pagination is capped at 100. Filters (site, status, country, language, content type, date) use allowlisted values and WordPress parameterized database APIs.
- Public news sitemap is GET/HEAD only, emits XML from eligible published posts from the last 48 hours, has a hard 1,000-item ceiling, and contains no private/customer data.
- No endpoint accepts provider credentials, arbitrary callbacks, SQL fragments, HTML, PHP serialization, or a user-selected tenant ID.

## Fetching and ingestion

- URLs are normalized to HTTP(S), reject credentials/fragments/nonstandard ports/IP literals, require public DNS, and are revalidated before every fetch. Loopback, private, reserved, link-local, and metadata addresses fail closed.
- System inventory crawls only the configured local site host. Customer monitoring can fetch only a previously owner-registered host. Redirects are disabled; each redirect must become a separately validated job.
- Requests use TLS verification, fixed user agent, 10-second timeout, 512 KiB response cap, and no cookies/auth headers. HTML parsing disables network/entity loading and extracts only bounded titles, metadata, headings, schema type names, and same-origin links.
- Provider endpoints are compile-time fixed official hosts. Search Console property and credentials must be explicitly configured. IndexNow requires both an authorized key and key location. WarpIndex has no invented endpoint: it stays unavailable until a documented adapter is supplied.

## Jobs, budgets, and safe automation

- Jobs use a unique HMAC idempotency key, fixed type allowlist, maximum attempts, exponential retry ceiling, per-run item cap, stale-lock recovery, and dead-letter state.
- Daily discovery/checks, weekly opportunity analysis, monthly summaries, and publish/update events enqueue work; they do not perform expensive provider calls inline.
- Per-site daily fetch and provider budgets are fixed and filterable downward. Emergency pauses are deny-only and cover crawl, provider submission, and recommendations separately.
- Automated actions are limited to local inventory/history maintenance, WordPress core sitemap/news-sitemap correctness, and authorized provider notifications. Content/URL/redirect/robots/noindex changes are proposal-only and require a separately reviewed administrator action/rollback path.

## STRIDE and abuse cases

- **Spoofing/elevation:** existing WordPress session plus capability and exact-owner checks; scheduled service cannot impersonate a customer; no request owner/tenant field.
- **Tampering/repudiation:** idempotency hashes, revisioned state, actor/timestamp audit, immutable provider-source labels, and no silent content mutation.
- **Information disclosure:** private no-store admin/customer responses, minimized fields, no secrets/provider bodies/query parameters in logs, uniform not-found for cross-owner records.
- **Denial/cost abuse:** bounded bodies/pages/links/results/jobs, per-site quotas, timeouts/response caps, retries with ceilings, locks, and emergency pauses.
- **SSRF:** public-DNS enforcement, IP/port/credential rejection, exact registered host, zero redirects, revalidation at execution, fixed provider endpoints.
- **Prompt/data poisoning:** no fetched page or query can issue tool calls; FormWise is not in the automatic execution path. Future AI suggestions must receive content as quoted untrusted evidence and remain non-executing.
- Abuse twin “connect a customer website” -> “scan metadata/internal services” is blocked by public DNS, standard ports, registered host, no redirects, and response caps.
- Abuse twin “request indexing” -> “spam arbitrary URLs/provider budget” is blocked by same-site inventory membership, provider configuration, idempotency, quotas, and admin pause.
- Abuse twin “view SEO report” -> “enumerate another customer's site/queries” is blocked by `/me` ownership scoping and uniform 404 behavior.

## Residual risks and explicit blockers

- WP-Cron reliability remains constrained by the open StartHost scheduler incident; the existing single external fallback may trigger WordPress work, but this project adds no second scheduler.
- Actual Google and WarpIndex coverage cannot be claimed until property/account access is verified. Missing credentials produce `not_configured`, never synthetic data.
- Customer-side automatic fixes require a separately authorized CMS connector with scoped/revocable credentials and rollback; this release intentionally cannot modify a customer website.
- Cross-site central aggregation requires an approved signed protocol. Until then, each install is independently operational and reports its own verified state.

Refuse-list review: no homegrown auth/crypto, raw SQL concatenation, unbounded fetch, request-selected owner, unrestricted redirect, credential UI, unsupported Google Indexing API, spam backlink automation, or automatic destructive SEO change is permitted.

## Administrator operational controls (0.1.2 design)

The administrator page adds four narrow operational actions: discover eligible local content, run one bounded worker batch, pause all automation, and resume all automation. These actions reuse WordPress's existing `admin-post.php` boundary and do not add a public REST route, provider authorization, arbitrary URL input, content mutation, or new dependency.

### Authentication, authorization, and input contract

- The human principal is the current WordPress cookie-session user. Every action requires `manage_options`; missing authority fails with WordPress's standard denial.
- Mutations are POST-only through the fixed `admin_post_bds_seoim_admin_action` hook. Each form carries an action-bound WordPress nonce verified with `check_admin_referer`.
- The entire request is capped at 2 KiB before parsing. The only accepted business field is `task`, and its complete allowlist is `discover`, `worker`, `pause_all`, or `resume_all`; unknown tasks fail closed.
- The handler never accepts site IDs, owner IDs, URLs, SQL fragments, provider names, credentials, counts, schedules, or redirects. It derives the system site from canonical WordPress configuration.
- The response is a same-origin `wp_safe_redirect` to a fixed Tools page with one allowlisted status code. Raw input, exception text, database output, and provider output never enter the redirect or administrator notice.
- Administrator actions are limited per authenticated user to six requests per minute. Discovery remains idempotent through the existing unique job keys; the worker remains capped at ten jobs per invocation.

### State integrity and audit

- Pause/resume uses the existing three fixed booleans (`crawl`, `providers`, `recommendations`), the revisioned state record, and the existing stale-safe option lock. The administrator form submits no desired state or revision.
- Discover and pause/resume create bounded audit records containing only fixed action/status fields and actor ID. The worker already records per-job outcomes and does not log page/provider bodies or secrets.
- Controls do not call Search Console, IndexNow, WarpIndex, FormWise, or any paid provider directly. A worker can process only jobs already accepted by the fail-closed queue and its existing provider/crawl budgets.

### Trust boundary and STRIDE delta

```text
[Admin browser] -> [WordPress cookie + nonce + manage_options] -> [fixed admin-post handler]
                                                            -> [revisioned local control option]
                                                            -> [idempotent bounded local job queue]
```

- **Spoofing/elevation:** an unauthenticated, non-admin, or nonce-less caller cannot execute the handler.
- **Tampering:** the caller cannot name a site, URL, provider, count, or state field; all mutations map from a four-value task allowlist.
- **Repudiation:** successful actions name the current administrator and fixed action in the existing audit ledger.
- **Disclosure:** only fixed status codes are returned; the dashboard continues escaping all dynamic output.
- **Denial/cost abuse:** per-user throttling, 2 KiB input ceiling, 100-post discovery ceiling, ten-job worker ceiling, idempotent job keys, and provider budgets limit repeated clicks.
- Abuse twin “run discovery” -> “enqueue arbitrary/duplicate URLs” is blocked by local published-post enumeration, canonical-host enforcement, and unique job keys.
- Abuse twin “run worker” -> “spend unlimited provider credits” is blocked by the ten-job batch cap, provider configuration checks, and daily provider budgets.
- Abuse twin “pause/resume” -> “change unrelated settings” is blocked by a fixed all-three-state mapping and existing revisioned option lock.

Residual risk: a compromised WordPress administrator can repeatedly request bounded work, as they already can through the authenticated REST endpoints. The additional per-user throttle reduces accidental or abusive repetition; WordPress administrator account security remains the governing boundary. No refuse-list item is accepted.

## Isolated staging acceptance

The staging helper is pinned to the canonical Stackstaging `home_url()` host, one-time report, and stale-safe lock. It reuses only the two exact-marked existing non-admin fixture users; creates one `.invalid`, exact-marker site/URL and one idempotent non-executed job; tests owner/foreign-owner isolation, minimized output, unsafe-URL denial, and schema presence; invokes no worker, gateway, provider, email, or external request; and deletes only its exact marker rows in `finally`. Its public report contains only fixed booleans, bounded error codes, version, and completion time, and the route repeats the canonical-host permission check. Production registers neither the runner nor the route.
