# Make editorial draft API

Status on 2026-12-04: Social `https://branddad.social/robots.txt` is HTTP 200. Cloudflare still prepends its Content Signals block. The origin rules are unchanged, and the only sitemap line is `Sitemap: https://branddad.social/bds-sitemap.xml`. Do not send crawlers to `/wp-sitemap.xml`. A published article prints one `og:image` and one `twitter:image` from that article's featured image, including older articles that were not created through Make. Automatic publication stays on. Do not call MyMarky from these routes. `promote` stays false until a same-day company slot is confirmed empty. Intelligence flags stay off. Do not connect Make to an endpoint that is not already on the live site.

Status on 2026-12-01: version **1.0.2** is live on both sites. A signed-out call returns `401` `bds_ed_auth`. A Basic header with the wrong application password returns `401` `incorrect_password`. An authenticated GET and POST were tested on both sites: the first POST created a private draft, the repeat returned the same draft unchanged, and that probe draft was then deleted. A missing route returns `rest_no_route`, not the errors below.

`401` `bds_ed_auth` means the request had no application password. Make's WordPress connections **4908424** (Social) and **4908418** (Directory) do not add an `Authorization` header to a custom URL. Use the HTTP module's Basic Auth keychain, as specified below. Do not turn this check off.

Upload the same file to both of these paths, then it loads by itself (no activation click):

- `/public_html/branddad.social/wp-content/mu-plugins/bds-make-editorial-draft-mu.php`
- `/public_html/directory.branddad.social/wp-content/mu-plugins/bds-make-editorial-draft-mu.php`

Do not upload it to `staging.branddad.social`. Do not edit Make scenario **1717130**. That scenario is the personal LinkedIn route.

## What this is for

Two existing Make editorial scenarios. Each one already researches and reviews an article. The last step saves one private WordPress draft.

- Social articles call only `https://branddad.social`, with HTTP Basic Auth as user `bds-editorial`.
- Directory articles call only `https://directory.branddad.social`, with that site's own application password for the same username.
- WordPress connections **4908424** and **4908418** stay in place for official WordPress modules. They are not the credential for this URL.

There is no site field. A scenario cannot choose the other site. Nothing in this route publishes, deletes, uploads a file, sends mail, or calls another service.

## Request

`POST /wp-json/bds-editorial/v1/draft`

Headers:

- `Authorization: Basic` — username `bds-editorial` and that site's application password. Make must send this header. A browser cookie is not accepted. The password is stored in the Make Basic Auth keychain and in gitignored `deploy/_secrets/`. It is not written in this document.
- `Content-Type: application/json`

The dedicated user is a Contributor. The account can create drafts. It cannot publish. Each site has its own application password. Social's password does not work on Directory.

Body, and no other keys:

```json
{
  "status": "READY",
  "title": "Article title, 8 to 180 characters",
  "slug": "article-slug",
  "meta_description": "One or two sentences, 40 to 300 characters.",
  "html": "<p>Reviewed article HTML. At least 40 characters of visible text.</p>",
  "reasons": ["short reviewer note"]
}
```

Rules the server enforces:

| Field | Rule |
|---|---|
| `status` | Exact `READY`. `HOLD` or anything else writes nothing. |
| `title` | Text, 8–180 characters after cleanup. |
| `slug` | Lowercase slug, 1–100 characters. This is the duplicate key. |
| `meta_description` | Text, 40–300 characters. Stored as the excerpt and as the SEO description. |
| `html` | Up to 100,000 characters. Script and style blocks, including their text, are removed. A leftover script tag is rejected. Visible text must be at least 40 characters. |
| `reasons` | A list of up to 8 strings, each up to 400 characters. Stored privately. Not returned. |
| anything else | Rejected. No `site`, `status: publish`, author, or image URL. |

The whole body must be under 120,000 bytes.

## Responses

Success, new draft, HTTP 201:

```json
{
  "created": true,
  "id": 12345,
  "status": "draft",
  "slug": "article-slug",
  "edit_url": "https://branddad.social/wp-admin/post.php?post=12345&action=edit"
}
```

Same slug already exists, HTTP 200. The existing post is not changed. Treat this as success and stop.

```json
{
  "created": false,
  "id": 12345,
  "status": "draft",
  "slug": "article-slug",
  "edit_url": "https://branddad.social/wp-admin/post.php?post=12345&action=edit"
}
```

`status` in that body is the real WordPress status. If it is `publish`, the slug is already a live article. Do not post again with a different module. Pick a new slug on a later run only when a person changes the review package.

Lookup before create, same auth:

`GET /wp-json/bds-editorial/v1/draft?slug=article-slug`

```json
{ "found": false, "slug": "article-slug" }
```

or:

```json
{ "found": true, "id": 12345, "status": "draft", "slug": "article-slug", "edit_url": "https://branddad.social/wp-admin/post.php?post=12345&action=edit" }
```

Errors. The body is `{"code":"...","message":"...","data":{"status":HTTP}}`. No stack trace and no HTML.

| HTTP | code | When |
|---|---|---|
| 401 | `bds_ed_auth` | No application password was presented, or it did not match the authenticated account. |
| 401 | `invalid_username` or `incorrect_password` | WordPress rejected the application password before this route ran. |
| 403 | `bds_ed_forbidden` | The WordPress user cannot edit posts. |
| 413 | `bds_ed_too_large` | Body over 120,000 bytes. |
| 415 | `bds_ed_type` | Not JSON. |
| 422 | `bds_ed_hold` | Status is not `READY`. No draft was written. Do not retry this package. |
| 422 | `bds_ed_invalid` | Missing field, extra field, or a length rule failed. No draft was written. |
| 429 | `bds_ed_rate` | More than 30 calls or 8 new drafts for this user in an hour. |
| 500 | `bds_ed_write` or `bds_ed_not_draft` | The row was not left as a draft. |

A draft is not on the public site. `GET https://branddad.social/{slug}/` must not show the article. The public posts API does not list drafts.

## Make module

Use one HTTP **Make a request** module at the end of the reviewer, after the JSON parser. Do not attach WordPress connection 4908424 or 4908418 to this module. Those connections power the official WordPress modules and do not authenticate this URL.

1. Continue only when the parsed `status` is `READY`. The server also stops `HOLD`.
2. Add the HTTP module. Method `POST`. Body type `Raw`. Content type `JSON`.
3. Social scenario URL: `https://branddad.social/wp-json/bds-editorial/v1/draft`
4. Directory scenario URL: `https://directory.branddad.social/wp-json/bds-editorial/v1/draft`
5. Authentication type: **Basic Auth**. Create one keychain per site. Username: `bds-editorial`. Password: that site's application password from the masked keychain. Do not type the password into a header, a query string, a note, or a prompt.
6. Map `status`, `title`, `slug`, `meta_description`, `html`, and `reasons` straight from the reviewer JSON. Do not add keys.
7. HTTP 201, or HTTP 200 with `created` false, is done.
8. HTTP 422 is a stopped review. Do not create a post with another WordPress module.
9. Do not use WordPress "Create a Post". That module can publish. This route cannot.
10. Do not edit Make scenario **1717130**.

Optional lookup before create, same keychain and the same host: `GET https://branddad.social/wp-json/bds-editorial/v1/draft?slug={{slug}}` or the Directory host. `found: true` means stop. A `publish` status means the slug is already a live article.

Use the HTTP Basic Auth connections already created for those draft calls: Social **4908542**, Directory **4908543**. Scenarios **5078294** and **5078295** stay the editorial scenarios. Do not attach those HTTP modules to WordPress connections 4908424 or 4908418. Do not edit scenario **1717130**.

## Intelligence routes (1.0.1)

Same host, same Basic Auth user `bds-editorial`, and the same per-site application password. A cookie still returns `401` `bds_ed_auth`. These routes do not publish, do not change an existing article, do not send a message, and do not call Google, WarpIndex, Ranklytics, FormWise, or Stripe.

Make data store **102743** can keep a copy of the JSON these routes return. WordPress is the source of truth. The memory rows are private and are not on the public site.

### Subject and conversion

`GET /wp-json/bds-editorial/v1/subject`

Query, one identifier:

| Param | Use |
|---|---|
| `website` | `https://example.com` |
| `username` | public social handle, without `@` |
| `profile_id` | published Directory listing id |
| `subject` | the same website host or handle used when memory was saved |
| `keyword` | optional, 3 or more characters, for duplicate detection |

An email address is rejected. The response has no email, phone, WhatsApp, price, or affiliate code.

```json
{
  "found": true,
  "listing": {
    "id": 1200,
    "title": "Example Cafe",
    "url": "https://directory.branddad.social/austin/texas/example-cafe/",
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
    "opted_out": false
  },
  "duplicates": [],
  "history_count": 0,
  "plugin": "1.0.1"
}
```

`google` is a rating already stored on the listing, or `null`. This route does not fetch Google reviews. `duplicates` lists up to 8 existing posts whose title or slug contains `keyword`, with `id`, `slug`, `status`, and `title`. It does not treat a word inside the article body as a duplicate. Social has no Directory listings, so `has_directory_listing` is false there. Call Directory for listing, claim, and category facts. Do not use `example.com` as a subject: a published Directory demo listing stores that website.

`registered_after_featured` is true only when the listing is claimed and the WordPress user was created after the first saved feature date. `affiliate_joined` is true only when that user has a Partnero reference on file. `purchased_services` is true when a completed or processing WooCommerce order has a total above zero. `trial_activated` is true when one of those orders includes a product that already has a 7-day trial configured. Unknown stays false. This is not an email lookup.

### Memory, history, and import

`POST /wp-json/bds-editorial/v1/memory`

```json
{
  "subject": "example.com",
  "topic": "How Example Cafe serves Austin",
  "slug": "example-cafe-austin",
  "keyword": "example cafe austin",
  "category": "Cafe",
  "place": "Austin",
  "kind": "article",
  "listing_id": 1200,
  "opt_out": false
}
```

`kind` is `article`, `follow_up`, or `editors_choice`. A repeat of the same subject and slug returns HTTP 200 and `created: false`. The first save returns HTTP 201. `opt_out: true` blocks later notification readiness.

`GET /wp-json/bds-editorial/v1/history?subject=example.com`

```json
{
  "found": true,
  "subject": "example.com",
  "items": [
    {
      "topic": "How Example Cafe serves Austin",
      "slug": "example-cafe-austin",
      "post_id": 0,
      "category": "Cafe",
      "place": "Austin",
      "kind": "article",
      "date_gmt": "2026-12-01T21:00:00+00:00"
    }
  ]
}
```

`POST /wp-json/bds-editorial/v1/import`

```json
{ "subject": "example.com", "post_id": 53819, "listing_id": 1200 }
```

This indexes an article that already exists on this site. It does not change that article's title, body, or status. `listing_id` is stored on a published article so the Directory listing can show a "Featured in" link. A missing post returns `422`.

### Notification gate

`POST /wp-json/bds-editorial/v1/notify`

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

The article URL must be `https` on the same site. `channel` must be `dmchamp`. The route never sends.

| Result | Meaning |
|---|---|
| `status: held`, `reason: editors_choice_needs_approval` | Do not contact. A person must approve a personal Editor's Choice nominee. |
| `held` / `no_consent` | Consent was not true. |
| `held` / `opted_out` | This subject opted out. |
| `held` / `already_contacted` | A send was recorded in the last 30 days. |
| `ready` / `prepared_not_sent` | Checks passed. Make may hand the article URL to the existing DMChamp module. This response did not send it. |
| `ready` / `recorded` | Same checks, and `record_sent` was true, so the 30-day contact stamp was saved. Call this only after DMChamp accepts the message. |

### Directory discovery and maintenance

`GET /wp-json/bds-editorial/v1/discover?category=restaurant&place=austin`

Directory only. It searches published listings already in the directory. It does not crawl the web and does not invent businesses. Pass the live category slug when you know it. These words also resolve to slugs that exist today:

| Request | Slugs used when they exist |
|---|---|
| `restaurant` | `restaurants` |
| `coffee`, `cafe`, `coffee-shop` | `coffee-shops`, `cafes-coffee`, `cafes-coffee-shops` |
| `gym` | `gyms` |
| `nightclub` | `night-clubs` |
| `influencer`, `creator` | `creators-influencers` |
| `event` or `events` | categories whose name contains "Event" and that already have a listing |

`place` must be the location slug, not a free-text city. The response includes `categories`, the slugs that were queried. `reason: not_a_directory` means the call hit Social. `reason: no_matching_category` means that word is not a category on Directory. An empty `results` array with categories present means those categories have no published listing in that query. On 2026-12-01 the public category index showed `restaurants` 169, `gyms` 24, `coffee-shops` 18, `cafes-coffee` 19, `night-clubs` 4, and `creators-influencers` 0. There is no `events` slug.

`GET /wp-json/bds-editorial/v1/maintenance`

Published editorial posts older than 90 days. Each row is `id`, `slug`, `url`, `age_days`, and `signal: age_only`. Age is not a ranking. The route changes nothing. Follow-up coverage is a new memory row with `kind: follow_up` plus a new draft through the draft route. It is not an edit of the live article.

### SEO and readiness

`GET /wp-json/bds-editorial/v1/seo`

Reports whether Yoast or Rank Math is loaded, the sitemap URL, and that Article JSON-LD is available for posts that are already published and already marked as Make editorial. `rankings` is `null`. Google Search Console, WarpIndex, and Ranklytics stay in their own accounts. This route does not promise indexing.

Published Make editorial posts get `NewsArticle` JSON-LD in the page head. That does not change the visible design.

`GET /wp-json/bds-editorial/v1/readiness`

Booleans only: FormWise key present, entitlements flag, Stripe webhook present, Stripe test mode. No key or secret is returned. `customer_ai_execution` stays false until entitlements are deliberately enabled.

### Shared errors

| HTTP | code | When |
|---|---|---|
| 401 | `bds_ed_auth` | No application password, or the draft plugin is missing. |
| 403 | `bds_ed_forbidden` | The user cannot edit posts. |
| 415 | `bds_ei_type` | Not a JSON object. |
| 422 | `bds_ei_invalid` | Missing field, email used as a subject, bad URL, or bad channel. Nothing was sent. |
| 429 | `bds_ed_rate` | The draft route's hourly cap: 30 calls for this user. |
| 500 | `bds_ei_write` | The private memory row was not saved. |

### Make configuration still required

1. In scenarios 5078294 and 5078295, add HTTP modules that call the route needed for that step. Reuse connections 4908542 and 4908543. Do not create a second password.
2. Before a draft, call `subject` with the website or username and the proposed keyword. If `duplicates` is not empty, or `history_count` is already above zero for that slug, pick a different angle.
3. After a draft is saved, call `memory`. For an article that is already published, call `import` instead of editing it.
4. Call `notify` before any DMChamp message. Continue only when `status` is `ready`. After DMChamp accepts it, call `notify` again with `record_sent: true`.
5. Do not message an Editor's Choice row.
6. Search Console, WarpIndex, and Ranklytics modules use their own authorized connections. They are not WordPress Basic Auth.
7. Leave scenario 1717130 unchanged.
8. On HTTP 429 `bds_ed_rate`, wait until the hour rolls over and send the same body again. The cap is 30 authenticated attempts per hour for `bds-editorial`, shared with the draft route. A repeat of the same memory slug does not create a second row.

## Live results (2026-12-01)

Intelligence 1.0.1 is on both sites. The one-shot installer returned `ok 34226` and then 404. Both homepages returned HTTP 200 after that deploy. A signed-out call to `/subject` still returns 401 `bds_ed_auth`.

These calls were answered by 1.0.0 before the 1.0.1 corrections, using the existing application password:

| Call | Result |
|---|---|
| Social `GET /subject?website=https://example.com&keyword=example` | 200, `found` false, every conversion flag false, `history_count` 0 |
| Social `POST /memory` for subject `example.com`, slug `probe-example-com` | 201, then the same body returned 200 `created` false |
| Social `GET /history?subject=example.com` | 200, one item. 1.0.0 put `Private:` in front of the topic. 1.0.1 returns the stored topic. |
| Social `POST /notify` with `editors_choice` true | 200, `status` held, `send` false, `reason` `editors_choice_needs_approval` |
| Directory signed-out `GET /subject` | 401 `bds_ed_auth` |
| Directory `GET /subject?website=https://example.com` | 200, `found` true, listing 1838, `has_directory_listing` true, `listing_claimed` false, other conversion flags false. That listing's public page names `https://example.com` as its website. |
| Directory `POST /memory` same probe | 201 |
| Directory `POST /notify` Editor's Choice | 200, held, `send` false |
| Directory `GET /discover?category=restaurant` | 200, `results` []. 1.0.0 looked for a slug named `restaurant`. The live slug is `restaurants`. 1.0.1 uses the live slug. |
| Directory `GET /seo` | 200, `yoast` false, `rank_math` false, sitemap `https://directory.branddad.social/wp-sitemap.xml`, `article_schema` true, `rankings` null |
| Later calls on both sites | 429 `bds_ed_rate` |

Public sitemap check the same hour: `/wp-sitemap.xml` is HTTP 200 on both sites. `/sitemap_index.xml` is HTTP 404 on both. The hourly cap blocked a repeat of `/readiness`, `/maintenance`, Social `/seo`, and the 1.0.1 discovery call. 1.0.1 also deletes the two probe memory rows (`Probe memory example` / `probe-example-com`) on the next normal page load. That cleanup was not re-queried because the cap was already spent.

`GET /readiness` returns only booleans and the two version strings. It does not call FormWise or Stripe. Customer AI execution stays false in that response.

## Search Console and sitemaps (measured 2026-12-01, 22:00–22:08 UTC)

The authorized Make Search Console connection is **4908551**. Both production properties were verified at measurement time. Exact verification tokens, filenames, and account identifiers are intentionally omitted from repository documentation. Administrators should periodically review property owners and rotate any verification method that is no longer required.

After verification, the property Overview loaded historical search data: 254 total web search clicks. That is existing Search Console data, not a new ranking claim. `https://directory.branddad.social/` was already a verified owner on the same account. No domain property was added. Scenario **1717130** was not opened.

Sitemap measurements from the origin, not from a cached copy:

| URL | HTTP | Body |
|---|---|---|
| `https://branddad.social/wp-sitemap.xml` | 200 | 0 bytes, `Content-Type: application/xml` |
| `https://branddad.social/wp-sitemap-posts-post-1.xml` | 200 | 0 bytes |
| `https://branddad.social/sitemap.xml` | 301 | redirects to the empty `wp-sitemap.xml` |
| `https://branddad.social/sitemap_index.xml` | 404 | Squirrly index is gone |
| `https://directory.branddad.social/wp-sitemap.xml` | 200 | 0 bytes |
| `https://directory.branddad.social/sitemap_index.xml` | 404 | |
| `https://directory.branddad.social/bds-sitemap.xml` | 200 | 27,816 bytes, 186 `<loc>` URLs |

`wp-sitemap.xml` was submitted in Search Console for `https://branddad.social/`. Google accepted the submission and then reported "Sitemap can be read, but has errors" and "Empty Sitemap", 1 instance, 0 discovered pages. That matches the empty body. Do not submit `sitemap_index.xml`. On 2026-12-02 the submission was removed from the sitemap detail menu (`Remove sitemap`, then confirm). The property and the verification file stayed. The file on the site is still an empty body.

On 2026-12-02, `deploy/bds-public-sitemap-mu.php` 1.0.1 was loaded on both sites. It serves published posts, pages, and products for Social only, at `/bds-sitemap.xml`, with a hard cap of 400 per type. It does not list drafts. Cart, checkout, account, and admin paths are left out. Directory already served that path, so the Directory file is unchanged. The same plugin makes `GET /seo` report `bds-sitemap.xml` and `core_sitemap: empty_body`.

Measured after deploy:

| URL | Result |
|---|---|
| `https://branddad.social/bds-sitemap.xml` | HTTP 200, 54,405 bytes, 555 URLs, header `x-bds-sitemap: 1.0.1`. No cart, checkout, account, or admin URLs. Every host is `branddad.social`. |
| `https://directory.branddad.social/bds-sitemap.xml` | HTTP 200, 27,816 bytes, 186 URLs |

Search Console, same day:

| Property | Sitemap | Status |
|---|---|---|
| `https://branddad.social/` | `/bds-sitemap.xml` | Success. Last read Dec 2, 2026. 555 discovered pages. 0 videos. |
| `https://branddad.social/` | `/wp-sitemap.xml` | Removed 2026-12-02 from the detail menu. The list is now 1 of 1: `/bds-sitemap.xml` only. |
| `https://directory.branddad.social/` | `/bds-sitemap.xml` | Already submitted Aug 21, 2026. Status Success. Last read Dec 1, 2026. 186 discovered pages. |

Authenticated checks the same morning, application password, no secrets printed:

| Call | Result |
|---|---|
| Social `GET /seo` | 200. `sitemap` is `https://branddad.social/bds-sitemap.xml`. `core_sitemap` is `empty_body`. `yoast` false. `rank_math` false. `rankings` null. |
| Directory `GET /seo` | 200. `sitemap` is `https://directory.branddad.social/bds-sitemap.xml`. Same booleans. |
| Directory `GET /discover?category=restaurant` | 200. `categories` is `restaurants`. 10 results. First is Northern Fork Catering & Events, `https://directory.branddad.social/listing/northern-fork-catering-events/`. |
| Social `GET /discover?category=restaurant` | 200. `reason` is `not_a_directory`. `results` is empty. |

`robots.txt` on Social is still Cloudflare-managed. Cloudflare prepends its Content Signals block and the training-crawler Disallow lines, then serves the origin file. Measured 2026-12-04, `https://branddad.social/robots.txt` is HTTP 200, `text/plain`, and the origin rules are unchanged: `User-agent: *` allows `/`, blocks `/wp-admin/` except `admin-ajax.php`, and blocks `/wp-login.php` and `/xmlrpc.php`. Googlebot, Bingbot, ScrepyBot, KPIKitBot, SintraBot, and Seomi stay allowed. The only sitemap line is `Sitemap: https://branddad.social/bds-sitemap.xml`. Do not send crawlers to `/wp-sitemap.xml` or `/sitemap_index.xml`. Those stay empty. Directory keeps its own existing `robots.txt`; do not replace it.

A published article prints one `og:image` and one `twitter:image`. Both use that article's featured image, including older articles that were not created through Make. The image alt is the stored alt, or the article title when the stored alt is empty. `https://branddad.social/pick-one-platform-first-then-earn-the-right-to-expand/` keeps its own share tags for the same featured image, so it does not get a second pair. That article has a self canonical and `max-image-preview:large`. It is not `noindex`.

`GET /seo` now reports `https://{host}/bds-sitemap.xml` and `core_sitemap: empty_body`. Use that sitemap URL. `rankings` stays null. Do not invent rankings from it.

## What ChatGPT should add in Make

Do not edit scenarios **5078294**, **5078295**, or **1717130**. The six editorial modules that already passed stay as they are. Add the calls below as extra HTTP modules, or as a separate scenario that the editorial scenario calls only after the draft module succeeds.

Reuse Basic Auth connections **4908542** (Social) and **4908543** (Directory). Same user `bds-editorial`. Do not create another password. Do not attach WordPress connections **4908418** or **4908424** to these URLs.

| Step | Method and path | Body or query | Continue when |
|---|---|---|---|
| Subject | `GET /wp-json/bds-editorial/v1/subject` | `website` or `username` or `profile_id`, optional `keyword` | `duplicates` is empty for the keyword you intend to use |
| Draft | already passing | unchanged | HTTP 201, or HTTP 200 `created: false` |
| Memory | `POST /wp-json/bds-editorial/v1/memory` | subject, topic, slug, keyword, category, place, kind, optional listing_id, optional opt_out | HTTP 201, or HTTP 200 `created: false` |
| History | `GET /wp-json/bds-editorial/v1/history` | `subject` | store `items` in data store **102743** |
| Import | `POST /wp-json/bds-editorial/v1/import` | subject, post_id, optional listing_id | only for an article that is already published. Do not use it to publish a draft |
| Discover | `GET /wp-json/bds-editorial/v1/discover` | `category`, optional `place` | Directory connection only. Use a returned listing. Do not invent one |
| Notify | `POST /wp-json/bds-editorial/v1/notify` | subject, article_url, consent, editors_choice, channel `dmchamp`, record_sent | `status` is `ready` and `send` is false. Then the existing DMChamp module may send. Call again with `record_sent: true` only after that send is accepted |
| Maintenance | `GET /wp-json/bds-editorial/v1/maintenance` | none | read `items`. Create a new draft for a follow-up. Do not edit the live article |
| SEO | `GET /wp-json/bds-editorial/v1/seo` | none | read booleans. `rankings` stays null |
| Readiness | `GET /wp-json/bds-editorial/v1/readiness` | none | booleans only. Do not turn entitlements on |

Search Console is a separate module, not a WordPress HTTP module. Connection **4908551**. Properties are the URL prefixes `https://branddad.social/` and `https://directory.branddad.social/`. A new scenario may list sites and read search analytics. Do not put that module inside the passing editorial scenarios. A Search Console error must not stop a draft from saving.

On HTTP 429 `bds_ed_rate`, wait for the hour and retry the same request. The cap is shared with the draft route. Do not raise it.

## Not connected, and why

- WarpIndex: `https://app.warpindex.com/login` is a sign-in wall. No purchase and no new account.
- Ranklytics: no authorized session.
- FormWise fulfillment and customer AI execution stay off. The key is installed. Entitlements are not enabled.
- Stripe is live mode. No charge was created.
- FS Poster: `fs-poster.php` and `fs-poster.OFF/fs-poster.php` return the site 404 page on both hosts. It is not the publisher. Directory keeps its approval-mode publisher. Social keeps the existing MyMarky calendar: at most one scheduled promotional post per brand, per platform, per day. Reels and video automation stay off.
- DMChamp is not called by `/notify`. The route only returns the gate.

## Confirmed on the live sites before this route existed

Both sites already answer WordPress REST. A Basic header with a bad user returns HTTP 401 and `invalid_username` from WordPress, so the hosting stack is passing the Authorization header. Public posts exist on both sites (`post` type, root slugs). This route does not replace BrandDad Autoblog. Autoblog still publishes only its own topic queue.

## Publication approval (measured 2026-12-02, version 1.0.0)

The live publisher is now **1.1.0**, documented in the next section. This 1.0.0 record is the earlier measurement. At that time the mode was approval-only and the route could not publish. There is no `wp_insert_post`, `wp_update_post`, or `wp_publish_post`. The request cannot set the mode, the post status, or a role. `BDS_EDPUB_MODE` is the constant `approval`. The editorial user remains a contributor (`can_publish` false). A later public mode needs a different code version and a publisher identity. Do not turn that on from Make.

The draft plugin **1.0.2** is unchanged. Scenarios **5078294**, **5078295**, and **1717130** were not edited. FS Poster stays disabled. No new software was purchased.

Files, loaded on both sites:

- `wp-content/mu-plugins/bds-edpub-lib.php`
- `wp-content/mu-plugins/bds-edpub-review.php`
- `wp-content/mu-plugins/bds-editorial-publish-mu.php`

### Endpoint

`POST https://branddad.social/wp-json/bds-editorial/v1/publication`

`POST https://directory.branddad.social/wp-json/bds-editorial/v1/publication`

Related reads, same authentication:

- `GET /wp-json/bds-editorial/v1/publication?slug={slug}`
- `GET /wp-json/bds-editorial/v1/publication-queue`
- `GET /wp-json/bds-editorial/v1/publication-events?since=0`

The routes are hidden from the REST index. Responses send `Cache-Control: no-store`.

### Authentication

Same gate as the draft route. HTTP Basic only. User `bds-editorial`. Each site has its own application password, stored in the Make keychain and in gitignored `deploy/_secrets/`. A cookie is rejected. Connections **4908542** (Social) and **4908543** (Directory) are the ones to reuse. Do not attach WordPress connections **4908418** or **4908424**.

The caller must own the post. The post must be type `post`, origin `make`, and status `draft`, `pending`, or `publish`. Another author's post, or a missing slug, returns 404 `bds_edpub_not_found`. That 404 does not reveal whether the slug exists.

Every authenticated call counts toward the existing cap of 30 attempts per user per hour, shared with the draft route. A 429 does not extend the hour. Do not raise the cap.

### Body

`Content-Type` is `application/json` or `application/x-www-form-urlencoded`. The only fields are:

```json
{
  "slug": "article-slug",
  "idempotency_key": "optional-8-to-80"
}
```

`idempotency_key` matches `^[A-Za-z0-9_-]{8,80}$`. The body is at most 4096 bytes. `post_status`, `publish`, and any other field return 422 `bds_ed_invalid` and write nothing. If the body does not contain `slug`, the same two names may be query parameters.

From this network, the origin returns an HTML 403 for a JSON object that contains keys. That block also hits `POST /draft`. An empty JSON object and a form body reach WordPress. Make's servers already POST JSON to the draft route, so Make should keep sending JSON. The form encoding is the same allowlist, not a second privilege.

### Decision

The article stays a draft. `published` is false. `auto_publish` is false. `mode` is `approval`.

Holds, any one of which forces `decision: manual`:

| Hold | Rule |
|---|---|
| `editors_choice` | Personal phrasing: editor's choice, I visited, my visit, personal essay |
| `sensitive_topic` | Guaranteed ranking, removal, leads, or followers; medical advice; investment advice; prescription; lawsuit |
| `seo_title` | Title outside 8–180 characters |
| `seo_meta` | Excerpt outside 40–300 characters |
| `seo_length` | Fewer than 120 words |
| `formatting` | Needs a paragraph or `h2`, no script tag, and at least 40 characters of text |
| `source` | An https link on branddad.social, directory.branddad.social, branddad.co, or hosttech.net must already be in the saved HTML. Nothing is fetched. External https is `unverified_external` |
| `duplicate_title` | Another non-trashed post has the same title |
| `already_public` | The post is already published |
| `image_rights` | No featured image, or the image is not a licensed attachment on this host |
| `category_unmatched` | No existing category slug matches the text |

Identity is `not_applicable` unless the personal phrasing matched. A missing location is not a hold.

A licensed image is an attachment already on this host, mime `image/*`, not SVG, with private meta `_bds_image_license` of `owned`, `cc-by`, `cc-by-sa`, or `branddad-library`, and `_bds_image_license_note` of 8–180 characters. This version does not download, generate, or invent a license. Categories, tags, and locations are existing terms only (`seo`, `marketing`, `directory`, `small-business`, `local-seo`, and the places Cancun, Playa del Carmen, Austin, Texas). They are written onto the draft only when every hold is clear. No term is created.

Article structured data stays on the existing intelligence plugin. It emits one NewsArticle script on `wp_head` only after a post is public and its origin is `make`. This plugin does not add a second script. The check `schema: ready_on_publish` means the excerpt is long enough for that script once a person publishes.

The sitemap field `included` is true only when the post is already `publish`. The URL is `https://{host}/bds-sitemap.xml`. Drafts are not inserted. Published posts are already listed by the live sitemap plugins.

### Webhook

There is no outbound URL. Make pulls:

`GET /wp-json/bds-editorial/v1/publication-events?since={unix}`

```json
{
  "mode": "approval",
  "auto_publish": false,
  "events": [
    {
      "id": "edpub-53820-445ed10b2360",
      "type": "publication.held",
      "occurred_at": "2026-12-02T19:13:49+00:00",
      "slug": "article-slug",
      "post_id": 53820,
      "status": "draft",
      "eligible": false,
      "promote": false,
      "platforms": [],
      "canonical": "https://branddad.social/article-slug/",
      "duplicate": false,
      "mode": "approval"
    }
  ]
}
```

Create a social post only when `promote` is true. In this version it is always false and `platforms` is always empty. Ignore `promotion.platforms` while `mode` is `approval`. That list names the later company targets (Facebook, Instagram, LinkedIn company). It is not a command to post. Personal LinkedIn and video stay out. `dedupe_key` is a sha256 of the host and slug. The cap remains one promotional post per brand, per platform, per day, on the existing MyMarky calendar. MyMarky was not called. `fs_poster` is `disabled`.

A repeat with the same content hash returns `replayed: true` and does not write the plan again. History is private post meta, capped at 12 rows. It stores the time, user, decision, holds, and hash. It does not store the article HTML.

### Make

Add a separate scenario. Call it after scenario 5078294 or 5078295 has saved the draft. Do not add modules inside 5078294, 5078295, or 1717130.

1. `GET /publication-queue`
2. `POST /publication` with the slug and an idempotency key
3. Continue to a social module only when `event.promote` is true
4. On 429, wait for the hour and send the same body

### Measured 2026-12-02, 19:13–19:14 UTC

Application password, nothing from the password printed. Automatic publishing was not enabled.

| Call | Result |
|---|---|
| Social and Directory `POST /publication` with no password | 401 `bds_ed_auth` |
| Social and Directory `POST` with `post_status=publish` | 422 `bds_ed_invalid`. Nothing written |
| Social and Directory `POST` slug `edpub-no-such-article-zz` | 404 `bds_edpub_not_found` |
| Social `GET /publication-queue` | 200. `mode` approval. `auto_publish` false. 1 draft |
| Social `POST` slug `how-much-small-business-pay-social-media-management-2026` | 200. Post 53820. `decision` manual. `eligible` false. `status` draft. `status_changed` false. `published` false. Hold `image_rights`. Source `verified_internal`. SEO pass. Identity `not_applicable`. Schema `ready_on_publish`. Category `seo` and tags `local-seo`, `marketing` matched and `applied` false. Sitemap `included` false. Event `publication.held`, `promote` false, `platforms` empty |
| Social same body again | 200. `replayed` true. Still draft |
| Social `GET /draft?slug=` that slug | 200. `status` draft |
| Public `https://branddad.social/how-much-small-business-pay-social-media-management-2026/` | 404 |
| Directory `GET /publication-queue` | 200. 2 drafts |
| Directory `POST` `sydney-mardi-gras-2027-hyperbloom-planning-guide` | 200. `decision` manual. Holds `image_rights`, `category_unmatched`. `status` draft. `promote` false. Sitemap not included |
| Directory same body again | 200. `replayed` true |
| Directory `GET /publication?slug=` that slug | 200. Stored plan, still `published` false |
| Public Directory URL for that slug | 404 |
| Directory `POST` `miami-art-week-2026-directory-listings` | 200. Same manual holds. `status` draft. `status_changed` false. `promote` false |
| Public Directory URL for that slug | 404 |
| Later Social `GET /publication` and both `GET /publication-events` | 429 `bds_ed_rate`. The event object above was returned on the review calls before the cap |

Public pages after those reviews, signed out:

| Page | Desktop | Phone (390px) |
|---|---|---|
| `https://branddad.social/blog/` | Three-column cards with photos, titles, and excerpts. First card is the already published "Social Media Manager vs. AI Marketing Assistant". 11 images loaded, 0 broken. The held slug is not on the page | One column. Menu button. Same first article and photo. Held slug absent |
| `https://directory.branddad.social/blog/` | Three cards with photos, titles, and dates. First is "Cross-Link Your Listing to the Right Network Services", October 11, 2026 | One column. Same first article, photo, date, and reading time. Neither held slug is in the links or the text |

The three 7 a.m. drafts remain drafts. They are waiting on a licensed featured image. The two Directory drafts also have no matching existing category. A person reviews those. Version 1.0.0 did not publish them. Version 1.1.0 still holds them for the same reasons. Their public URLs were checked again on 2026-12-02 and still return 404.

## Gated publication (live 2026-12-02, version 1.1.0)

`BDS_EDPUB_MODE` is `gated` on both sites. The contributor role is unchanged. `bds-editorial` still does not have `publish_posts`, so core `/wp/v2` cannot publish. The server publishes an owned Make draft only inside the review callback, after the hold list is empty, and only for that request. The draft route 1.0.2 is unchanged. Scenarios 5078294, 5078295, 5079430, 5078841, 5078845, and 1717130 were not edited. FS Poster stays disabled. Reels, TikTok, and YouTube Shorts stay off. No software was purchased.

Files on both sites:

- `wp-content/mu-plugins/bds-edpub-lib.php`
- `wp-content/mu-plugins/bds-edpub-review.php`
- `wp-content/mu-plugins/bds-edpub-image.php`
- `wp-content/mu-plugins/bds-edpub-og.php`
- `wp-content/mu-plugins/bds-editorial-publish-mu.php` (1.1.0)

### Who may call it

The caller is the existing Make service account, `bds-editorial`, using that site's WordPress application password. It is not a human session and not a JWT. A missing credential is 401 `bds_ed_auth`. A cookie is rejected. Reuse HTTP connections 4908542 (Social) and 4908543 (Directory). Do not attach WordPress connections 4908418 or 4908424. The site is the host that receives the request. There is no site field.

The caller must own the post. The post must be type `post`, origin `make`, and status `draft`, `pending`, or `publish`. Another author's post, or a missing slug, is 404 `bds_edpub_not_found`. That 404 does not say whether the slug exists.

### Publication endpoint

`POST` or `GET /wp-json/bds-editorial/v1/publication`

Same body as 1.0.0: `slug` and optional `idempotency_key`. Unknown fields, including `post_status` and `publish`, return 422 before lookup. Body maximum is 4096 bytes. JSON and form encoding use the same allowlist. From this network, a JSON object with keys is blocked before PHP. Make's own servers should keep sending JSON.

An eligible owned draft is published only when every hold is empty and the mode is `gated`. `already_public` is still a hold, so a post that is already public is not published again and its terms are not rewritten. If any essential check fails, the post stays a draft and the response records the hold.

`published` follows the real post status. `auto_publish` true means the server may publish an eligible article. It does not mean a social network should post. `promote` is always false. The event `platforms` array is always empty. `promotion.captions` are included only when the post status is already `publish`. Make must not post while `promote` is false.

Holds are the 1.0.0 list, plus `link_insecure` when the saved HTML contains `href="http://`. Category matching also recognizes `local-discovery`, `listings`, and `travel` when those slugs already exist. No term is created. A missing city is not a hold.

Cross-site history stays in Make data store 102743 and the subject API. This route does not call the other WordPress site. The local duplicate check is an exact title match with a prepared query.

### Image endpoint

`POST /wp-json/bds-editorial/v1/publication-image`

Body:

```json
{ "slug": "article-slug" }
```

`idempotency_key` on this route is 422. The route does not accept file bytes or a remote URL. The server draws a 1200 by 675 WebP cover with GD, labeled as an illustration and not a photograph. A 1000 by 1500 Pinterest graphic is stored as post meta `_bds_edpub_pin_id` and is not the featured image. The filename comes from the slug. Alt text and the license note are set by the server. The license value is `branddad-library`.

Success:

```json
{
  "mode": "gated",
  "published": false,
  "slug": "article-slug",
  "attachment_id": 53830,
  "url": "https://branddad.social/wp-content/uploads/2026/12/article-slug-illustration.webp",
  "alt": "Illustration for the article title. This graphic is not a photograph of a real person or business.",
  "license": "branddad-library",
  "reused": false,
  "pin_id": 53831,
  "promote": false
}
```

`published` is true only when the post is already public. A second call for the same licensed cover returns `reused: true` and does not draw another image. The image cap is 4 new covers per user per hour (`bds_edpub_img_{user}`), and those calls also count toward the shared 30 authenticated attempts per hour. A 429 does not extend the hour. Do not raise either cap. If GD is missing, the error is 500 `bds_edpub_image`.

Do not generate a picture of a real person or business and present it as a photograph. For a real business, use an authorized photograph. This generator is only the labeled fallback.

### Publication events

There is no outbound webhook. Make pulls:

`GET /wp-json/bds-editorial/v1/publication-events?since={unix}`

```json
{
  "mode": "gated",
  "auto_publish": true,
  "events": [
    {
      "type": "publication.published",
      "status": "publish",
      "promote": false,
      "platforms": [],
      "mode": "gated"
    }
  ]
}
```

`type` is `publication.held` when the post is not public. `auto_publish` true is the server gate, not a social command. Create a social post only when `promote` is true. It is false in this version. Ignore `promotion.platforms` while `promote` is false. `dedupe_key` is the sha256 of the host and the slug. History is private post meta, last 12 rows, with the user id, time, decision, holds, and content hash. There is no deletion endpoint.

### Errors

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `bds_ed_auth` | No application password, or the Basic user does not match the authenticated account |
| 401 | `incorrect_password` | Password does not match |
| 404 | `bds_edpub_not_found` | Slug is missing, or the post is not owned by this user |
| 422 | `bds_ed_invalid` | Unknown field, bad idempotency key, or a key sent to the image route |
| 429 | `bds_ed_rate` | Shared 30 attempts, or 4 images, in the current hour |
| 500 | `bds_edpub_image` | The cover could not be drawn |

Responses do not include SQL, file paths, stack traces, or the application password.

### Social promotion

Make remains the coordinator. MyMarky remains the scheduler for company pages only, America/Cancun, 12:30 on weekdays, one post per brand per platform per day. An article promotion replaces that slot. It does not add a second post the same day. Personal Instagram and personal LinkedIn stay unused. LinkedIn scenario 1717130 stays as it is. Reddit stays held unless a subreddit that allows the link is confirmed. X stays unscheduled until an authorized account is connected. Repost an evergreen article at 30, 60, or 90 days with a new caption. Skip an expired event.

Captions are stored on the post only after it is public. They are different per platform. Facebook and LinkedIn include the article URL. Instagram says the link is in the bio. Threads is a question. Pinterest says the image is an illustration. The Pinterest file is the vertical pin, not the featured image.

### Schedule for a companion scenario

Use America/Cancun. Do not add a WordPress cron that publishes around this gate.

- Social: Monday, Wednesday, Friday. Research starts at 7:00 a.m. Publish only after the holds are empty.
- Directory: every day. Research starts at 7:00 a.m. Publish only after the holds are empty.
- Target about ten useful articles a week across both sites. A failed check holds the article. It does not lower the checks.

### Security notes for this gate

Spoofing is blocked by Basic auth and a length-checked `hash_equals`. Tampering is blocked by the field allowlist. The history row records the user and time. A 404 does not reveal another author's post. The image route does not fetch a URL and does not accept upload bytes. The temporary publish capability exists only inside the successful callback and is removed in `finally`. It is not added to the role. A bug that clears the holds could publish an owned draft. That is the intended gate, so the holds stay strict.

### Live articles, checked 2026-12-02

Social, still the original URL:

https://branddad.social/social-media-manager-vs-ai-marketing-assistant-small-business/

Post 53825. Featured image 53830, pin 53831. File `social-media-manager-vs-ai-marketing-assistant-small-business-illustration.webp` is WebP, 1200 by 675, measured from the file. Alt text says it is an illustration and not a photograph of a real person or business. Categories `seo` and `marketing`. Tag `marketing`. Canonical is the article itself. Robots includes `max-image-preview:large`. Byline is BrandDad Editorial. Internal link to the existing "pick one platform" article. Open Graph title, description, URL, and image are present, with `twitter:card` `summary_large_image`. NewsArticle is inside the existing Social JSON-LD graph, with `datePublished` `2026-12-02T18:55:13+00:00` and the illustration URL. Author is BrandDad Editorial.

The theme hides `.page-header`, so the single-article H1 is not painted. A later pass adds the headline as a normal paragraph inside the article, above the illustration. Theme CSS was not changed. The blog index shows the headline as the first card, with the illustration loaded. Desktop image on the article rendered at 1140 pixels wide with no horizontal overflow. At 390 pixels the image rendered at 370 pixels wide, with no horizontal overflow. That 390-pixel check was before the content title. The title is ordinary text in the same column.

Directory:

https://directory.branddad.social/what-to-check-before-you-message-a-local-business/

Post 17625. Image 17626, pin 17627. The WebP file is 1200 by 675. The H1 is visible. At 1280 pixels the headline was 820 pixels wide and the image 820. At 390 pixels both were 370, with no horizontal overflow. Category Local Discovery. Date December 2, 2026. Share, Tweet, and Copy controls are on the page. Related posts are on the page. The article links the real listing `northern-fork-catering-events` only as a layout sample and says it does not describe that business. NewsArticle is a separate script with `datePublished` `2026-12-02T19:37:41+00:00`, author BrandDad Editorial, and the illustration URL. Open Graph title, description, and image match the article.

Both blog indexes show the new article first:

- https://branddad.social/blog/
- https://directory.branddad.social/blog/

Both sitemaps include the article URL:

- https://branddad.social/bds-sitemap.xml
- https://directory.branddad.social/bds-sitemap.xml

The Directory sitemap is also written to a physical `bds-sitemap.xml`. That file was regenerated once so the new article is in the copy Apache serves. Google Search Console connection 4908551 was not changed, and the empty core `/wp-sitemap.xml` was not resubmitted.

Directory drafts still unpublished:

- `sydney-mardi-gras-2027-hyperbloom-planning-guide` (holds `image_rights`, `category_unmatched`)
- `miami-art-week-2026-directory-listings` (same two holds)

No category was created for those two. Social `how-much-small-business-pay-social-media-management-2026` was published later the same day, after its cover passed the license check. See the automation measurement below.

### Captions stored on the two public posts

Social 53825:

- Facebook and LinkedIn: the title, the trial sentence (7 days, then $29.99 a month, card required, drafts stay in approval), and the article URL. LinkedIn adds one practical sentence.
- Instagram: the title, a save line, the same trial sentence, and "The article link is in the bio."
- Threads: "If you had to pick one this month, would you hire a person or start with reviewed drafts?"
- Pinterest: the title, "Illustration, not a photo of a real business," and the URL.
- Reddit: held. Do not present it as an independent review.
- X: not scheduled. No authorized X account is connected.

Directory 17625:

- Facebook and LinkedIn: the title, the free-listing sentence (reviewed before it goes live), and the article URL.
- Instagram: the title, "Read the listing before you send a message. This is a checklist, not a review. The article link is in the bio."
- Threads: "What do you check on a business page before you send the first message?"
- Pinterest: the title, the illustration line, and the URL.
- Reddit held. X not scheduled.

Facebook and LinkedIn originally ran the title into the next sentence without a period. A later pass stores a period after the title. Directory Facebook and LinkedIn use the free-listing sentence. The stored captions were rewritten on the first page load after that upload. No new public JSON file was written for that rewrite.

### What was not posted

No social network post was published in this pass. The MyMarky calendar was not opened, so today's company-page slot was not confirmed empty. Wednesday 12:30 America/Cancun had already passed. A second same-day post was not created. There is no public social URL to report. `promote` remains false.

### Cleanup still on the servers

These public JSON files were written while repairing the two articles. They contained captions, not passwords. They now return `{}`.

Directory `bds-edpub-sm-once.php` already ran once. It is now the retired stub `<?php` plus a comment. Do not upload a plugin that calls `exit()`. An earlier self-wipe did that and blanked both homepages until the files were replaced with the comment-only stub.

## Lite library used on 2026-12-02

The signed-in AI Black Magic account is Lite. The open libraries are LLM Prompts, Image and Video Prompts, and Agents and Skills. AI Search, both prompt enhancers, and Tutorials show a Pro lock. The Tutorials page said 92 items unlock with Pro. That upgrade was not clicked. No Claude skill, agent plugin, or MCP connector was installed. Portrait prompts that describe a specific person were not copied onto the sites. A later pass replaced the two live covers with editorial photographs and removed the public note about whether a picture is real.

The image checklist that fits the existing publisher was applied in the current plugins, not as a second system:

- Open Graph now includes image width 1200, height 675, and alt text that names the article and says the graphic is not a photograph.
- NewsArticle `image` is an ImageObject with `contentUrl`, width, height, caption, and `encodingFormat`.
- The illustration caption on both live articles now starts with the article title, then "Illustration by BrandDad Editorial. This graphic is not a photograph of a real person or business."
- Social shows that title as a paragraph above the illustration. Directory already shows its H1, so it does not get a second title.
- Platform captions put a period after the title. Directory Facebook and LinkedIn point at the free listing. Reddit stays held. X stays unscheduled. `promote` stays false.

Checked after upload on 2026-12-02:

- https://branddad.social/social-media-manager-vs-ai-marketing-assistant-small-business/ shows the title above the labeled illustration. The NewsArticle image is an ImageObject for the 1200 by 675 WebP. `datePublished` is still `2026-12-02T18:55:13+00:00`.
- https://directory.branddad.social/what-to-check-before-you-message-a-local-business/ keeps one H1. Its caption names the article and says it is not a photograph. Its NewsArticle image is an ImageObject. `datePublished` is still `2026-12-02T19:37:41+00:00`.

No social network post was published. The three morning drafts stay drafts.

## Editorial photos on 2026-12-02

The two published articles now use their own covers. Public captions describe the scene. They do not discuss whether a picture is real.

- https://branddad.social/social-media-manager-vs-ai-marketing-assistant-small-business/ — cover `social-media-manager-vs-ai-marketing-assistant-small-business-editorial.webp`, 1200×675 WebP, 43822 bytes. Alt and caption: “Sunlit desk with a laptop, notebook, and phone.”
- https://directory.branddad.social/what-to-check-before-you-message-a-local-business/ — cover `what-to-check-before-you-message-a-local-business-editorial.webp`, 1200×675 WebP, 35156 bytes. Alt and caption: “A phone outside a small neighborhood shop.”

The old illustration files were left in the media library. The temporary base64 files return 404. Both homepages still return a normal page.

The four caption JSON files now return `{}`:

- https://branddad.social/wp-content/uploads/bds-edpub-once-20261202.json
- https://branddad.social/wp-content/uploads/bds-edpub-fix-20261202b.json
- https://directory.branddad.social/wp-content/uploads/bds-edpub-once-20261202.json
- https://directory.branddad.social/wp-content/uploads/bds-edpub-fix-20261202b.json

Directory `bds-edpub-sm-once.php` was replaced with the retired stub after the sitemap option had already run. It does not call `exit()`.

Shared guidance for later articles, images, captions, and agents is `deploy/bds-edprompt-library.php`, loaded on both sites as `bds-edprompt-library.php`. It is operator guidance, not page copy. Offers stay the existing ones: a basic Directory listing is free and reviewed before it goes live; AI Business Essentials is a 7-day trial, then $29.99 a month, with a card required and drafts kept for approval. No countdown and no ranking promise.

Photo swap design: the bytes were prepared by the operator, re-encoded to WebP, and checked for a RIFF/WEBP header and exact dimensions before `wp_upload_bits`. No remote fetch. Post id and slug are fixed. Origin must be `make`. The script does not publish and does not delete the previous attachment. A request-local cap filter is removed in `finally`. The one-time option is `bds_edpub_photo_20261202d`. The live plugin file is then replaced with the retired stub.

Social draft 53820, `how-much-small-business-pay-social-media-management-2026`, received the cover and was then published by the existing gate. The public URL is https://branddad.social/how-much-small-business-pay-social-media-management-2026/. The file is `how-much-small-business-pay-social-media-management-2026-editorial.webp`, 1200×675 WebP, 49774 bytes. Alt: “An open notebook, a pen, and a calculator on a wooden desk.” The one-time option is `bds_edpub_draftphoto_20261202`. The live helper is the retired stub. Sydney and Miami drafts were left alone.

## Automation measurement on 2026-12-02

The publisher was already live. This pass called it. It did not add a second publisher, and it did not edit Make scenarios 5078294, 5078295, 5079430, 5078841, 5078845, or 1717130.

### Eligible article

`POST` form body `slug=how-much-small-business-pay-social-media-management-2026` to `https://branddad.social/wp-json/bds-editorial/v1/publication`, Basic connection **4908542**.

Measured response: `published` true, `status` `publish`, `eligible` true, `holds` empty, `image` licensed, `promote` false, `platforms` empty, `reason` `calendar_cap_one_per_platform_day`, `mymarky` `existing_calendar_unchanged`, `fs_poster` `disabled`, `event.type` `publication.published`.

The article returns HTTP 200, includes the cover and the scene caption, and is listed in `https://branddad.social/bds-sitemap.xml`. The Social homepage still returns a normal page.

Directory `GET /publication-queue` still shows both morning drafts as `draft` / `manual`. They were not submitted to the publisher.

### Event feed ChatGPT should poll

`GET /wp-json/bds-editorial/v1/publication-events?since={unix}`

After this deploy, a stored event whose `status` is `publish` is returned as `type` `publication.published`. `promote` stays false and `platforms` stays empty. Measured for the pay article: `publication.published`, `publish`, `promote` false, `platforms` [], `mode` `gated`.

Create a company-page post only when `promote` is true. It is false. Wednesday 12:30 America/Cancun had already passed, and Social already had a public article that day, so no second post was added.

### Companion scenario

Add a new scenario. Do not put these modules inside the six scenarios above.

1. Keep the existing draft module. Continue only on HTTP 201, or HTTP 200 with `created` false.
2. `POST /publication` with `slug` only. Reuse 4908542 on Social and 4908543 on Directory. Send JSON from Make. From the office network, a JSON object with keys is blocked, so a browser test must use a form body.
3. If `holds` is not empty, stop. Do not set `post_status`. Do not create a category.
4. If `published` is true and `promote` is false, store `promotion.captions` and do not call MyMarky, LinkedIn, Threads, Reddit, or X.
5. Poll `publication-events`. A social module may run only when that event has `promote` true.
6. MyMarky remains the company-page scheduler: America/Cancun, 12:30, weekdays, one post per brand per platform per day. An article replaces that slot. The next Social article window is Friday. Thursday stays the Directory offer on Facebook and Instagram.
7. On HTTP 429 `bds_ed_rate`, wait for the hour. Do not raise the cap.

### What stays blocked

- Personal LinkedIn `GET https://branddad.social/wp-json/bds-li/v1/config` is version 1.0.1, `publish_mode` `review`, `automatic_ready` false, `outreach_allowed` false, `dms_allowed` false, `connection_requests_allowed` false. Scenario 1717130 is the personal account, not the company page. It was not changed.
- Peer engagement `GET https://directory.branddad.social/wp-json/bdeg/v1/status` is `retired` true and `enabled` false. It was not turned back on.
- Threads, Reddit, and X have no authorized publisher for this article. Their captions stay unused.
- `GET /readiness` on Social: editorial 1.0.2, intelligence 1.0.2, FormWise key present, customer AI execution false. Execution was not turned on. `GET /maintenance` returned no items and changed nothing. `GET /seo` keeps `rankings` null, names WarpIndex as an external subscription, and points Search Console at connection 4908551. WarpIndex was not purchased and no account was created.
- `POST /notify` is still a gate. It does not send mail or a DMChamp message.

## Directory articles published 2026-12-02

Both drafts passed the existing checks after a licensed cover and a factual correction. No hold was skipped. No category was created. Existing terms matched the articles: Travel, Listings, and Local Discovery.

- https://directory.branddad.social/sydney-mardi-gras-2027-hyperbloom-planning-guide/ — cover `sydney-mardi-gras-2027-hyperbloom-planning-guide-editorial.webp`, 1200×675 WebP, 94696 bytes. Caption: “An open calendar, a paper map, and a pen on a desk.” Parade time from the official Parade page: 6:45 p.m. to 10:00 p.m. on 6 March 2027. Festival dates remain 12 February to 7 March 2027.
- https://directory.branddad.social/miami-art-week-2026-directory-listings/ — cover `miami-art-week-2026-directory-listings-editorial.webp`, 1200×675 WebP, 53128 bytes. Caption: “An art catalog and a pencil on a table.” The article now says a City of Miami Beach notice lists Design Miami at Pride Park, 1809 Meridian Avenue, with public days starting December 3, and tells the reader to confirm the address on the organizer page.

Both publication responses: `published` true, `holds` empty, `image` licensed, `promote` false, `reason` `calendar_cap_one_per_platform_day`, plugin `1.1.1`. The captions describe the scene. They do not say the picture is the parade, a fair, or a named business.

`POST /publication-image` for the Sydney slug returned `reused` true and did not draw a second cover.

The Directory physical sitemap was regenerated through `https://directory.branddad.social/index.php?bds_dir_sitemap=1`. `https://directory.branddad.social/bds-sitemap.xml` now includes both articles. The homepage stayed a normal page.

### Promotion queue, version 1.1.1

`GET /wp-json/bds-editorial/v1/promotion-queue`

Same Basic connections, 4908542 and 4908543. Read only. It does not post and it cannot set `promote` to true. It lists this account's published Make articles, newest first, up to 20.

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
      "modified": "2026-12-02T21:00:00+00:00",
      "promote": false,
      "reason": "calendar_cap_one_per_platform_day",
      "image": "https://branddad.social/wp-content/uploads/2026/12/article-slug-editorial.webp",
      "captions": {},
      "repromote_after_days": [30, 60, 90]
    }
  ]
}
```

Measured: Directory returned 3 items and Social returned 2. Every item had `promote` false, an image, and caption keys for Facebook, Instagram, LinkedIn, Pinterest, Threads, Reddit, and X. Threads, Reddit, and X captions are stored for a later authorized slot. They were not posted.

ChatGPT should point scenarios 5081569 and 5081571 at `publication-events`, and 5081572 and 5081573 at `publication-queue`, then `publication-image` only when the draft has no licensed image, then `publication`. After publication, read `promotion-queue` and keep the captions until a 12:30 America/Cancun slot for that brand and platform is empty. One post per brand per platform per day. Do not edit 5078294, 5078295, 5079430, 5078841, 5078845, or 1717130.

`GET /publication-queue` remains the draft discovery route. It returns only this user's drafts whose origin is `make`, so manual WordPress drafts are not included.

From version 1.1.2, `auto_publish` is true while `mode` is `gated`. That means the website will accept `POST /publication` and publish only when every hold is empty. It does not mean the draft has already passed. `promote` stays false. Social posting stays off.

Each queue item also includes `image_url`, `image_rights` (`licensed`, `unverified`, or `missing`), `image_preparation_required`, `editorial_status` (`eligible` or `held`), `category_valid`, `categories`, and `holds`. Call `POST /publication-image` when `image_preparation_required` is true, then `POST /publication`. Stop if `holds` is still not empty. Do not send `post_status`.

### POST /publication-image

`POST https://{host}/wp-json/bds-editorial/v1/publication-image`

Content-Type `application/json` from Make, or `application/x-www-form-urlencoded` from a network that blocks a JSON object. Allowed fields are only `slug` and an optional `idempotency_key` of 8 to 80 letters, numbers, underscores, or hyphens. Any other field, including a file or a remote image URL, is HTTP 422.

```json
{ "slug": "article-slug" }
```

A licensed cover that is already attached returns `reused` true and does not draw another image. Otherwise the server draws a 1200 by 675 cover, stores it on this host, and marks the license `branddad-library`. The route does not publish.

```json
{
  "mode": "gated",
  "published": false,
  "slug": "article-slug",
  "attachment_id": 1,
  "url": "https://directory.branddad.social/wp-content/uploads/article-slug-illustration.webp",
  "alt": "Scene description",
  "license": "branddad-library",
  "reused": false,
  "pin_id": 0,
  "promote": false
}
```

Image draws are capped at 4 per user per hour. A fifth returns 429 `bds_ed_rate`. The shared editorial cap remains 30 authenticated attempts per user per hour.

## Website ops routes (2026-12-03, plugin 1.0.0)

File: `deploy/bds-editorial-ops-mu.php`. Same Basic connections, **4908542** on Social and **4908543** on Directory. User `bds-editorial`. Every new route is GET. A client cannot set `promote`, publish a post, send a message, or create a Stripe charge.

Shared rate limit: the existing editorial gate counts authenticated attempts, including rejected ones, at 30 per user per hour (`bds_ed_try_{user}`). A 429 body is `bds_ed_rate`. Image draws stay on their own cap of 4 per user per hour. Do not raise either cap.

Signed-out calls return 401 `bds_ed_auth`. These routes are hidden from the REST index.

### Calendar slots

`GET /wp-json/bds-editorial/v1/calendar-slots`

Call it on the same host as the article. It counts published Make articles on that host whose `post_date_gmt` falls on the current America/Cancun date. It does not read or write MyMarky.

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
  "scope": "this_site_editorial_posts_only"
}
```

`reason` is `weekend`, `local_publication_already_today`, or `local_slot_empty`. `promote` stays false. MyMarky remains the company-page scheduler. WordPress has no MyMarky credential and does not assign a MyMarky slot. Keep `promotion-queue` captions until Make confirms that brand and platform have an empty 12:30 weekday slot, then post at most one. Thursday stays the Directory offer on Facebook and Instagram. Do not post during this test.

### Directory events

`GET /wp-json/bds-editorial/v1/events?place={location-slug}&limit=20`

Directory only. Social returns `reason` `not_a_directory` and an empty `items` array. The source is a published listing whose Directorist type is `events`. Draft listings are omitted. `limit` above 20 is capped at 20.

Each item has `id`, `title`, `url`, `start`, `timezone`, `venue`, `organizer`, `places`, `categories`, `image`, `ticket_url`, `registration` (`none`, `rsvp`, or `paid`), `cancelled`, `upcoming`, and `schedule`. `start` is null and `schedule` is `date_not_stored` when the listing has no stored start. `upcoming` is true only for a stored start on or after today UTC that is not cancelled. Phone, email, WhatsApp, price, and RSVP names are not returned. `ticket_url` is the public listing URL.

`GET /wp-json/bds-editorial/v1/event-guides?place={location-slug}` groups those upcoming rows into at most 5 weekly guides. `generate` is false. No graphic is drawn.

`GET /wp-json/bds-editorial/v1/event-promotion-queue` returns captions and a `dedupe_key` of `sha256(host|event|id)`. `promote` is false and `reason` is `event_promotion_not_authorized_in_this_test`. Do not post them.

### Customer and fulfillment

Existing `GET /subject` now also adds, when a listing matched: `has_photo`, `has_website`, `has_location`, `has_whatsapp`, and `profile_complete`. Those are booleans. The website and WhatsApp values are not added. `profile_complete` requires a same-host image, a stored website, and a location term. `GET /history?subject=` remains the communication record. `POST /notify` remains the DMChamp gate: `send` is false, channel must be `dmchamp`, and Make must not send during this test.

`GET /wp-json/bds-editorial/v1/fulfillment` reports the AI Business Essentials rules only: $29.99 per month after 7 days, card required, `trial_is_free` false, one health summary, up to 10 social drafts, one local SEO report, up to 5 review drafts, drafts reviewed before publication. `customer_ai_execution` is false. `stripe_charge` is false. `usage_meter` is `not_enabled`. There is no customer id in the response.

### What ChatGPT configures in Make

Do not edit scenarios 5078294, 5078295, 5079430, 5078841, 5078845, or 1717130. Keep 5081569 and 5081571 on `publication-events`. Keep 5081572 and 5081573 on this order: `publication-queue`, `publication-image` only when the draft has no licensed image, `publication`, then `promotion-queue`, then `calendar-slots` on the same host. Stop when `holds` is not empty. Do not clear a hold by sending `post_status`. Create a company-page post only when `promote` is true. It is false.

For Directory events, add modules to a new scenario only: `events` or `event-guides`, then `event-promotion-queue`. Stop while `promote` is false.

DMChamp stays a later module after `notify` returns `status` `ready`. Do not send. FormWise execution stays off. Do not call Stripe.

## Live deployment verification — 2026-12-03

The following files were uploaded through the StartHost ClientCP file manager to both `branddad.social/wp-content/mu-plugins` and `directory.branddad.social/wp-content/mu-plugins`:

- `bds-editorial-publish-mu.php` — live size 18.63 KB, publisher version 1.1.2.
- `bds-editorial-ops-mu.php` — live size 16.66 KB, ops version 1.0.0.

Authenticated production checks using the existing `bds-editorial` WordPress application-password connections returned:

- Social `GET /publication-queue`: HTTP 200, `plugin` 1.1.2, `mode` `gated`, `auto_publish` true, `promote` false.
- Directory `GET /publication-queue`: HTTP 200, `plugin` 1.1.2, `mode` `gated`, `auto_publish` true, `promote` false.
- Both sites `GET /calendar-slots`: HTTP 200.
- Both sites `GET /fulfillment`: HTTP 200.
- Directory `GET /events?limit=20`: HTTP 200, zero eligible published events at test time.
- Directory `GET /event-guides`: HTTP 200, zero guides at test time.
- Directory `GET /event-promotion-queue`: HTTP 200, zero eligible items at test time.

No social post was sent, no Stripe call was made, no customer AI execution was enabled, and no Make scenario was modified.

The subsequent draft-level queue check correctly returned HTTP 429 `bds_ed_rate` because the shared 30-attempt hourly editorial limit was already exhausted by deployment verification and earlier testing. The limit was not raised or bypassed. Neither held Directory draft was changed or published. After the existing transient expires, make one queue request, prepare an image only when `image_preparation_required` is true, and call `POST /publication` only when the returned `holds` array is empty. Keep `promote` false.

### FormWise production contract verified

The signed-in FormWise organization is `branddad-social` (`BrandDad Social`). The BrandDad Customer AI portal is login-required, has no public storefront attached, and is restricted to admitted groups. The separate BrandDad Internal AI portal is also restricted.

The active FormWise `Business Essentials` plan is $29.99 monthly with 75 usage credits. Billing remains authoritative on BrandDad Social; FormWise describes this plan as privately assigned after an eligible subscription activates. The corresponding Business Essentials group currently has no customer members and has allow-only grants to BrandDad AI Studio plus the eight approved customer workflows.

BrandDad AI Studio is published. Its conversation API is enabled and its transaction API is disabled. Its published members are Copy and Reviews, Marketing Strategy Builder, LinkedIn Profile Analyzer, Review Dispute Assistant, SEO Action Planner, Website Improvement Planner, Instagram Link Recovery Assistant, and Campaign Brief Builder. The adviser remains BrandDad Sales Assistant.

No FormWise execution was run during this verification, so no organization credits were spent. No end user was provisioned, no group membership was changed, and no draft or published tool was modified.

The live BrandDad Social customer endpoints `/ai/tools`, `/trial`, `/account/status`, and `/reports/value` each returned HTTP 401 to a signed-out caller. A synthetic signed-out `POST /ai/jobs` also returned HTTP 401 `rest_forbidden`; no job or usage charge was created. This verifies that customer AI access and execution fail closed before entitlement or usage processing.

### MyMarky connectivity verified

The Marky API connection can read both BrandDad workspaces without exposing its key. Social workspace `a307b026-fcd9-4a33-ae73-ba5c0e994416` and Directory workspace `0bfcc751-a675-4e91-90a5-fa6a594ad52e` both use the `America/Cancun` calendar timezone. Their Facebook and Instagram connections report valid. The Social queue reported 20 queued and 21 exact-time scheduled posts; the Directory queue reported 21 queued and 4 exact-time scheduled posts at verification time. No post was created, queued, or published during testing.

Because both calendars are populated, Make must check the website dedupe key, search Marky for the article/event link or stored dedupe metadata, and call Marky's schedule/queue read endpoints before creating a draft. Marky's API is `https://api.mymarky.ai/api`, authenticated with `Authorization: Bearer mk_live_...` and `Marky-Version: 2026-11-03`; the published limit is 100 requests per minute per organization.

One pre-existing Directory post (`218c76d8-d96d-4d67-b4c4-a7b3c90079ca`) was scheduled for LinkedIn on 2026-12-04, before the stated LinkedIn restriction ends on 2026-12-05 at 11:37 AM EST. Its destinations were corrected to Facebook and Instagram only. The schedule time and content were not changed, and the post remains unpublished. LinkedIn was not signed into, reconnected, or called.

The live Directory customer-intelligence `GET /subject` and DMChamp-gate `POST /notify` routes both returned HTTP 401 to signed-out synthetic requests. The rejected notify request did not create communication history or send a message. Authenticated conversion checks remain deferred until the shared editorial hourly limit resets; Make must continue treating `/notify` as a gate only and must not send during testing.

## External connection audit — 2026-12-03

This is the website-side status only. No Make scenario, social post, DM, email, Stripe charge, or customer AI execution was started during this audit.

- **DMChamp:** the existing `BDS Incoming` agent is active. BrandDad Social Instagram and Messenger are connected through Meta, and the website-chat channel is connected. WhatsApp Business API and WhatsApp Web are not connected. The website `POST /notify` route remains a consent/frequency gate only: it returns `send: false` and never calls DMChamp. In Make, continue only when the gate returns `status: ready`; after an authorized DMChamp send is accepted, call the gate again with `record_sent: true` to save the 30-day communication stamp.
- **WarpIndex:** the available browser evidence reaches `https://app.warpindex.com/login` only. No authenticated workspace, covered-site list, API credential, or supported automation endpoint has been verified. Do not create a replacement account or purchase a plan.
- **Ranklytics:** no authorized Ranklytics session is available. Older notes reported that WordPress application-password requests were blocked by a stripped Authorization header, but the current BrandDad editorial Basic Auth requests succeed on both sites. That historical note is not proof that Ranklytics itself is now connected. Keep Ranklytics external and unconfigured until its own session and both projects can be verified safely.
- **Meta / Instagram / Messenger:** DMChamp evidence confirms the BrandDad Social Meta channels above. MyMarky also reports active company-page Facebook and Instagram integrations for both BrandDad workspaces. No new post was created or published during this audit.
- **Threads and Reddit:** there is no verified authorized publisher for the current editorial workflow. Captions may remain stored as drafts, but Make must not send them.
- **LinkedIn:** do not sign in, reconnect, publish, or test before the account restriction ends on December 5, 2026 at 11:37 AM EST (or the exact time LinkedIn confirms). The one pre-restriction Directory calendar item was limited to Facebook and Instagram without changing its content or time.

### Make configuration consequence

Use the authenticated WordPress routes documented above for website data and gates. Use the already-authorized MyMarky connection for eligible company-page scheduling only after the website returns `promote: true`; it is currently false. Keep DMChamp after `/notify`, never before it. Do not add WarpIndex, Ranklytics, Threads, Reddit, WhatsApp, or LinkedIn modules until their own authorization and provider restrictions are verified.

## Editorial growth dashboard 1.0.1

`GET /wp-json/bds-editorial/v1/growth-dashboard?days=30`

Authentication requires a WordPress Application Password whose user has `manage_options`. The lower-privilege `bds-editorial` Contributor used by the other editorial routes receives HTTP 403. `days` defaults to 30 and is capped at 365.

The response aggregates only measured local facts: published Make articles, editorial-memory feature records, unique stored subjects, stored subject categories and places, linked Directory profiles, claimed profiles, recorded notification deliveries, and verified account flags for affiliate membership, paid purchases, and configured trials. Customer checks are capped at 100 linked profiles per request; `limits.customer_checks_truncated` tells Make when the result is partial.

Search impressions, organic clicks, social reach, shares, replies, qualified inquiries, and attributed revenue return `status: unavailable` until an authorized measurement adapter supplies them. The route never estimates or fabricates those values. It returns no email, phone, WhatsApp value, provider credential, order amount, customer name, or message body. It does not publish, message, charge, or call a third-party API.

Scenario 5091282 now audits these prerequisites without posting:

- Social and Directory MyMarky `PUBLISHED` calendars.
- Social and Directory MyMarky `SCHEDULED` calendars.
- Social and Directory `promotion-queue` routes.
- Social and Directory `calendar-slots` routes.

The scenario remains a daily read-only audit. `promote: false` remains a hard stop. Do not add a publishing module until the website gate is true and the matching destination calendar is empty.

### Stable subject identity 1.0.3

`GET /subject` now returns `subject_id` and `subject`. `subject_id` is a deterministic opaque identifier derived from the canonical verified website host when a unique Directory listing match exists. A website lookup, an exact public-handle lookup, and an explicit profile lookup for that same verified listing therefore return the same subject identity. When no verified listing match exists, the normalized public website host or public handle remains the subject key. Email addresses are still rejected.

When `/memory` or `/import` receives a valid `listing_id`, the server validates that the listing has one unique matching website host and stores the record under that canonical host. This prevents a profile handle and website alias from creating separate histories for the same verified listing. Existing historical rows are preserved; no record is deleted or silently merged.

Scenario 5079430 now resolves Directory identity first, then reads Social and Directory history with the canonical `subject` returned by the website. It stores new shared snapshots under `identity_and_conversion.subject_id` when present, with the previous normalized subject key as a backward-compatible fallback. The scenario remains on demand and does not publish, message, charge, or create a Directory listing.
