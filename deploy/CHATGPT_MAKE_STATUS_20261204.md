# Make prerequisites measured 2026-12-04

ChatGPT configures Make. This file is the website and account status measured that afternoon, updated at 19:15 ET, again at 21:00 ET after the Directory Search Console property was verified, again at 21:16 ET after the one DMChamp agent was checked with both websites in its knowledge, again at 21:38 ET after the offer document was uploaded and entry points were rechecked, at 22:05 ET after the salesperson instructions were published and follow-ups were saved, at 22:57 ET after the buying-intent comment rules and the WhatsApp groups rule were saved, at 23:22 ET after the owner kept FormWise as the website assistant, and at 23:25 ET after the editorial routes were measured again and the Directory cross-sell was published. The 21:38 pass stopped before that document was linked. It was linked later. Make was not opened. No Make scenario was edited. No social post, direct message, Stripe charge, or FormWise run was started. Credentials stay in the existing Make keychain and in gitignored `deploy/_secrets/`. This file has no passwords, private keys, or API secrets.

Sites in scope: `branddad.social` and `directory.branddad.social`. Do not deploy to `branddad.co`, HostTech, BrandDad Music, or `staging.branddad.social`.

## Website routes that are live

Authentication is HTTPS Basic, user `bds-editorial`, one application password per site. Reuse Make HTTP connections **4908542** (Social) and **4908543** (Directory). Do not attach WordPress connections **4908424** or **4908418** to these URLs. A cookie is 401 `bds_ed_auth`.

Shared editorial cap: 30 authenticated attempts per user per hour, including failures. Image preparation has its own cap of 4 per user per hour. Intelligence has a separate cap of 30 per user per hour. Stop on 429 `bds_ed_rate`. Do not raise a cap.

| Call | Social | Directory |
| --- | --- | --- |
| `GET /wp-json/bds-editorial/v1/publication-queue` | 200, plugin **1.1.4**, mode `gated`, `auto_publish` true, `promote` false, 0 drafts | 200, plugin **1.1.4**, mode `gated`, `auto_publish` true, `promote` false |
| `GET /wp-json/bds-editorial/v1/calendar-slots` | 200, `2026-12-04`, `occupied_today` false, `reason` `local_slot_empty`, `mymarky` `not_called`, `fs_poster` `disabled`, `promote` false | same |
| `GET /wp-json/bds-editorial/v1/fulfillment` | 200, `customer_ai_execution` false, `stripe_charge` false, `usage_meter` `not_enabled`, `trial_is_free` false | same |
| `GET /wp-json/bds-editorial/v1/readiness` | 200, `customer_ai_execution` false, draft strings editorial `1.0.2` and intelligence `1.0.2` | same |
| `GET /wp-json/bds-intelligence/v1/status` | 200, plugin `1.0.0`, core `0.1.0`, contracts `1.0.0`, site `social`, all flags false, `linkedin` `restricted` | 200, site `directory`, same flags |

`GET /readiness` still reports the older draft-plugin version strings. The publisher version is the `plugin` field on `/publication-queue`, which is **1.1.4**. Do not upload a 1.1.3 publisher over it.

Intelligence flags that are false on both sites: `editorial`, `engagement`, `conversion`, `formwise`, `customer_execution`, `social_send`. `publisher_hook` is false. `publish`, `promote`, and `send` are false. `POST /engagement`, `/conversion`, and `/formwise` stay 403. Do not connect Make to those three routes.

## Image preparation

`POST /wp-json/bds-editorial/v1/publication-image`

Body is JSON `{"slug":"..."}` only. A prompt, a file, a remote URL, or an idempotency key is rejected. The server chooses the scene. Alt text starts with `Generated editorial scene.` Covers are 1200 by 675. `publish`, `promote`, and `send` stay false. A passing cover returns `reused: true` and does not draw another picture.

Successful production calls on 2026-12-04:

| Slug | Host | HTTP | Result |
| --- | --- | --- | --- |
| `what-to-check-before-you-message-a-local-business` | Directory | 200 | `replaced` true, `generic` false, score 90. Public page uses the new editorial cover. |
| `social-media-manager-vs-ai-marketing-assistant-small-business` | Social | 200 | `reused` true. Public page shows the photo-printer scene. No sunlit desk. |
| `how-much-small-business-pay-social-media-management-2026` | Social | 200 | `reused` true. Public page shows the print-table scene. |
| `small-business-directory-listing-checklist-dec-2026` | Social | 200 | `reused` true. `og:image` is the editorial cover. |
| `directory-listing-checklist-before-a-small-business-goes-public` | Directory | 200 | `reused` true. `og:image` is the editorial cover. |
| `seoul-winter-festival-2026-local-planning-guide` | Directory | 200 | `replaced` true, `generic` false, score 100, `support_status` `added`. Not a documentary photo of the named event. |

Public proof for the new Directory article:

https://directory.branddad.social/seoul-winter-festival-2026-local-planning-guide/

HTTP 200. `og:image` is `.../seoul-winter-festival-2026-local-planning-guide-editorial.webp`.

Image modules may call this route. Do not point them at a prompt field.

## Publication

`POST /wp-json/bds-editorial/v1/publication` with `{"slug":"..."}` only.

The Seoul draft was eligible after the cover (`holds` empty, `image_preparation_required` false, `image_rights` `licensed`). One publication call returned HTTP 200, `published` true, `auto_publish` true, `holds` empty. Do not publish that slug again.

`promote` stays false. The website calendar says today's local editorial slot is empty, and it also says `mymarky: not_called`. That is not proof the company-page calendar is empty. Do not create a MyMarky, Facebook, Instagram, Threads, Reddit, Pinterest, TikTok, YouTube, or LinkedIn post from this article.

## What ChatGPT configures

Do not edit scenarios 5078294, 5078295, 5079430, 5078841, 5078845, or 1717130.

Keep the existing order on the companion scenarios: `publication-queue`, then `publication-image` only when `image_preparation_required` is true, then `publication` only when `holds` is empty, then `promotion-queue`, then `calendar-slots` on the same host. Stop when `promote` is false. It is false.

Search Console stays connection **4908551**, separate from WordPress Basic Auth. A Search Console error must not stop a draft.

## Account connections

| Platform | Status | Make connection | Next action |
| --- | --- | --- | --- |
| Facebook | Existing company-page connection. MyMarky reported it valid for both workspaces on 2026-12-03. DMChamp has Messenger. | Reuse the existing MyMarky and Meta connections. Do not create another. | No post until `promote` is true and the same-day slot is empty in MyMarky. |
| Instagram | Existing company connection. MyMarky reported it valid on 2026-12-03. DMChamp has the BrandDad Social Instagram channel. | Reuse it. | Same slot rule. No new post today. |
| Threads | No verified publisher for this workflow. Captions may stay stored. | None to add. | Do not send. |
| Reddit | No verified publisher. Captions may stay stored. | None to add. | Do not send. |
| TikTok | No Direct Post connection is authorized for the BrandDad-operated studio. | Do not add `video.publish` to that studio. | Customer Directory multi-creator posting is a separate product. Do not treat it as permission to post from the studio. |
| YouTube | Data API publishing exists. Public posting is off. | Do not enable a public upload. | Staging uploads must stay `private`. |
| Pinterest | Captions can be stored. No new Pinterest authorization was completed today. | Do not create a duplicate. | Do not post. |
| Medium | No official publishing connection is in the authorized stores. | None. | Do not create an account or a new integration. |
| WhatsApp / DMChamp | One agent, **BrandDad** `auBrMKyGsTI8OzvSIE8A`. Both letters that look like L in the middle are capital I. Sales instructions were published at 22:05 ET. Follow-ups stay one at 24 hours, the 3-hour nudge off, cycles 2 and 3 off. At 22:57 ET the buying-intent Facebook and Instagram comment rules and the WhatsApp groups rule were saved and left on. The INFO rules and channel defaults stayed on. WhatsApp Business API `+13124287008` is connected. WhatsApp Web is not paired, so the groups rule cannot answer yet. The old `BDS Incoming` id returns agent not found. | Website `POST /notify` is still the gate. It returns `send: false` and does not call DMChamp. The chat script is not on either homepage. DMChamp owns BrandDad Social Facebook and Instagram comment replies. Make must not also reply to those same comments. | Do not send a message. Do not create a second agent. Do not reply to the waiting chats. Do not edit Make. Do not Connect, Disconnect, or Reconnect a channel. Do not Refresh or Unlink the knowledge base. Do not buy credits. After a later authorized send is accepted, call `notify` again with `record_sent: true`. |
| MyMarky | Both workspaces are signed in. Social UI slug `branddad-91ba` has Facebook, Instagram, LinkedIn, and X (`BrandDaddi`) connected, 4 of 5 slots. Directory UI slug `d777d099` has Facebook, Instagram, and LinkedIn connected, 3 of 3 slots. X is not on Directory. | Reuse the existing bearer connection. API base `https://api.mymarky.ai/api`. Header `Marky-Version: 2026-11-03`. Limit 100 requests per minute per organization. | Read integrations before creating anything. The settings screen does not show connection UUIDs. One company post per brand, per platform, per day. WordPress does not call MyMarky. Do not create a post. |
| FormWise | Organization `branddad-social`. Business Essentials is $29.99 per month after 7 days. The trial is not free. The key is installed. Customer execution is off. | Do not run a flow. | `/fulfillment` must show execution and the usage meter enabled before any customer call. That has not been turned on. |
| WarpIndex | Signed in as T Dash, `iamtdash@gmail.com`, Super Admin. One Search Console connection is healthy. The sites list never rendered. | None. No public HTTP API was found. | Do not buy a plan, add a second Search Console connection, or create a second account. |
| Ranklytics | Signed in. Social project **2058** and Directory project **6397** were audited. AppSumo Tier 2 does not include API Access. | None. `https://app.ranklytics.ai/accounts/api` redirects to Change Plan. No key was created. | Use the measured figures below and Search Console connection **4908551**. Do not buy a plan. |
| Partnero | Existing 30 percent recurring referral on eligible paid Directory subscriptions. The website `?ref=` bridge is already deployed. | Do not create a second affiliate program. | A free listing does not pay a commission. |
| Google Search Console | Connection **4908551**. Properties are the URL prefixes for both sites. Social sitemap in use is `https://branddad.social/bds-sitemap.xml`. | Reuse 4908551. | Do not submit `/wp-sitemap.xml`. `GET /seo` keeps `rankings` null. |
| LinkedIn | Restricted until 2026-12-05 11:37 AM EST. Scenario **1717130** stays as it is. | Do not sign in, reconnect, or test. | The one Directory calendar item that had pointed at LinkedIn was already limited to Facebook and Instagram. Leave it unpublished. |

## Customer execution

Content Studio, FormWise customer flows, usage metering, and Stripe charges stay off. `/fulfillment` and intelligence status both confirm that. Do not enable them to test a scenario. Do not create a real charge.

## Measured again at 15:00 ET

Social `https://branddad.social/robots.txt` is HTTP 200, Cloudflare cache HIT, and it already contains `Sitemap: https://branddad.social/bds-sitemap.xml`. `/wp-sitemap.xml` is not listed. The Cloudflare managed block and the origin Allow/Disallow lines were left unchanged. Both sitemap files return HTTP 200: `https://branddad.social/bds-sitemap.xml` and `https://directory.branddad.social/bds-sitemap.xml`. Search Console connection **4908551** is still the module to read them. Do not submit the empty core sitemap.

The plain Directory homepage `https://directory.branddad.social/` is still early HTML cache `early-1.1.71`. At 15:01 ET the cached body had zero `whatsapp-groups` links and the file age was about 30 seconds, so a warmer is refreshing that copy without the groups link. `https://directory.branddad.social/?bds_nav=20261204d` is a full render and does contain the WhatsApp groups link. The catalog remains https://directory.branddad.social/all-listings/?directory_type=whatsapp-groups. Do not replace live early HTML 1.1.71 or front-compose 1.5.35. The homepage file can be removed only after its live cache-generation name is read from the server. That deploy was not done while the Directory mobile-listing deploy was using the desktop.

MyMarky’s current product API can target `facebook`, `instagram`, `twitter`, `linkedIn`, `tiktok`, `pinterest`, `threads`, `googleBusiness`, and `youtube`. YouTube direct posting is contradicted by Marky’s own help page, which says YouTube posting is paused and analytics remain. Medium and Reddit are not Marky platforms. Our workspaces were last verified on 2026-12-03 with Facebook and Instagram valid. The 19:15 ET section below replaces that platform list. No post was created. Do not buy an upgrade. Connect any missing platform inside the existing workspaces, not with a second scheduler. Social workspace: https://app.mymarky.ai/ws/branddad-91ba/ . Do not call TikTok’s Content Posting API from BrandDad’s own studio. Public YouTube uploads stay off.

`bds_intel_adapter_effect_allowed()` returns false for every effect. Promotion, engagement, conversion, FormWise, and customer execution stay off because the code discards the effect. Do not override that return to force an endpoint. A later enablement needs a reviewed change that checks entitlement, consent, opt-out, the usage meter, and a provider acceptance id before any send or charge.

## Measured again at 19:15 ET

Reddit and Pinterest were left for later, as requested. No software was purchased. No Make scenario was opened. No API key, bearer token, or application password was copied.

### Ranklytics

Signed in as Thaddeus McCollum, `iamtdash@gmail.com`, Admin on team My Company. Projects: https://app.ranklytics.ai/accounts/projects

Billing at https://app.ranklytics.ai/accounts/billing is AppSumo Tier 2, $139, active. No card is on file. Limits in use: 2 of 3 websites, 1 of 5 users, 183 of 250 tracked keywords, 10 of 10 articles this month, 0 of 50 content audits. Auto-Pilot, Backlinks, Structured Data, API Access, and Whitelabel are not included. Opening https://app.ranklytics.ai/accounts/api redirected to Change Plan. No plan was changed and no key was created.

Public documentation, for when a key exists later:

- Index: https://developers.ranklytics.ai/llms.txt
- Authentication: https://developers.ranklytics.ai/getting-started/publish-your-docs
- Base: `https://api.ranklytics.ai/`
- Headers: `X-API-KEY` and `X-SECRET-KEY`
- Confirmed read: `GET /keywords?project_id=` at https://developers.ranklytics.ai/endpoints/get-keywords
- The same index also documents Get Projects, Get Content, Get Rankings, Find Keywords, Find Content Ideas, Get OnPage Report, Add Keyword, and Add a Content Idea.

Do not call that API from Make until the account can create a key. Do not add keywords, competitors, articles, or a CMS connection. The article quota is already 10 of 10, and BrandDad already has its own gated publisher. Search Console connection **4908551** remains the Make module for live search data. `GET /seo` still keeps `rankings` null.

Social project **2058**, `branddad.social`, 175 targeted keywords. Dashboard https://app.ranklytics.ai/analyze/dashboard/2058

- Search Console is connected to the URL-prefix property `https://branddad.social/` and last synced on Dec 4, 2026. Do not disconnect it. WordPress, Wix, Webflow, and Shopify are not connected.
- Organic clicks, last 30 days: 453. The clicks card shows DA 51.
- Command Center keywords ranked: 50, with 5 in the top 3. Search Insights, updated Dec 4, 2026, shows a broader discovered set: 761 ranked keywords, up 94 percent; average position 33.7, one position worse; 37 top-3 rankings, 20 new. Report both figures. They are not the same count.
- Content card: 120 pieces, 26 live, 94 in progress, badge Not publishing. Reports & ROI says 157 total pieces, 26 published, 0 in progress. Report both.
- Reports, last 90 days: organic traffic value $263, up $262. Keywords ranked 50, down 7. Top 3 rankings 5, down 1. AI Visibility 0 percent, 0 of 55 queries. The position chart recovered to about 50 ranked keywords by Nov 9 after a September drop. The distribution header says 734 keywords and the donut says 957. Do not invent the slice counts.
- Backlinks card shows 7,448. The plan does not include Backlinks, so treat that as a displayed estimate.
- Upcoming planned articles, not publishing: Dec 5 Social Media Management Pricing Explained; Dec 5 How to Get More Views on TikTok; Dec 9 How a Small Indie Artist Tripled Spotify Streams in 90 Days; Dec 10 Fiverr Social Media Manager vs Dedicated Agency; Dec 11 Freelance Social Media Manager vs In-House vs Agency.
- The first targeted-keyword rows were unranked, with no ranking URL: best social media growth services, volume 110; social media growth service, 260; organic instagram growth service, 210; grow instagram followers organically, 260; instagram growth agency, 90; instagram organic growth service, 210; grow instagram account, 90. That is a sample of the 175, not a full export.
- A small all-keywords sample did rank: `branddad` at 1 on `/`; `branddad.social` at 1 on `/`. The other visible rank-1 rows were tiny-volume phrases.
- Competitors, left unchanged: branddad.social, estimated organic value $341, 734 keywords, 821 referring domains. justanotherpanel.com $101,159. pathsocial.com $2,065,084. hootsuite.com $45,681,337 and 81.8 percent AI mention rate. www.thesocialmedgrowth.com, spotifypanel.com, and Buzzoid.com showed $0 traffic. These are Ranklytics estimates, not BrandDad revenue. Do not add or delete a competitor.
- Opportunities: 235 sessions a month at stake, 42 open, 0 done. The open count is inflated by Elementor table-of-contents anchors on the same URLs. The useful page-one targets are `/top-50-creative-instagram-names-for-every-personality-type/` at position 8.0, `/top-5-youtube-growth-services-honest-reviews-and-recommendations/` at 7.0, and `/instagram-power-likes-what-they-are-why-they-work/` at 4.0. Technical items: shorten 394 truncated titles, write meta descriptions for 233 pages, add H1 headings to 24 pages. Do not start a bulk rewrite from that screen. AI Visibility actions are locked behind an unpaid feature.
- Page Intelligence showed 100 of 1,637 pages. Visible examples with traffic: `/how-to-increase-instagram-likes...` 16 visits, `/top-sites-for-genuine-twitch...` 13 visits, `/instagram-power-likes-what-they-are-why-they-work/` 4 visits. AI readiness was 0 on every row seen.

Directory project **6397**, `directory.branddad.social`, 8 targeted keywords. Dashboard https://app.ranklytics.ai/analyze/dashboard/6397

- Search Console on `sc-domain:directory.branddad.social` returned HTTP 403 until that domain property was verified. The error was `User does not have sufficient permission for site 'sc-domain:directory.branddad.social'`. That was a Google property permission, not a missing Ranklytics API plan. The authorized account is `branddadsocial1@gmail.com`. One DNS TXT was added on hostname `directory.branddad.social` (68 characters, prefix `google-site-verification=`). Do not remove that record and do not print the token. Search Console then showed Ownership verified, method Domain name provider: 14 total web search clicks, 352 indexed pages, 1,030 not indexed. Ranklytics https://app.ranklytics.ai/analyze/searchConsole/6397 now loads BrandDad Directory for the last 3 months: 12 clicks, 976 impressions, CTR 1.40%, average position 12.2. Do not disconnect it. Do not buy API access. The $0 dashboard figures below were measured before this verification.
- Organic traffic value $0. DA 52. Keywords ranked 0. Average position 0. Top 3 rankings 0. The keywords card still says the site is analyzing.
- All 8 targeted keywords are unranked and have no ranking URL: WhatsApp business directory, volume 0; local business directory, 1,900; find local businesses, 110; list your business online, 110; business listing website, 0; best local services near me, 0; small business marketing services, 720; business directory, 4,400.
- Competitors: none added. Do not add one.
- Opportunities: 0 sessions a month, 3 open, all technical and indicative. Write meta descriptions for 630 pages, add H1 headings to 2 pages, shorten 59 truncated titles. Do not mark them done and do not start a bulk rewrite.
- Page Intelligence: 100 of 738 pages, 0 visits on the rows seen. The repeated `/all-agents-2/?directory_type=` rows are query-string duplicates, not ranking URLs.
- Reports: traffic value $0, 0 keywords ranked, 0 top-3 rankings. The AI Visibility card says 2.6 percent, 1 of 39 queries, while the trend chart is flat at 0 percent. Report both. Content card says 31 pieces, 0 live, 31 in progress. Reports says 50 total, 0 published, 0 in progress. Report both. Backlinks 0.
- Planned articles, not publishing: Dec 14 through Dec 18. Do not connect Auto-Pilot.

### MyMarky

No post was created. The gear on a connected account opens “Disconnect this social?”. Cancel was clicked. Facebook stayed connected.

Social workspace, signed in as `iamtdash@gmail.com`:

- UI: https://app.mymarky.ai/ws/branddad-91ba/settings/socials
- Previously recorded workspace UUID `a307b026-fcd9-4a33-ae73-ba5c0e994416`. The settings screen did not display it again. Confirm it with the existing key before use. The UI slug is not the API id.
- Connected, 4 of 5 slots: Facebook Page `BrandDad Social`; Instagram Business `BrandDad Social - Social Media Marketing`; LinkedIn Company Page `BrandDad Social`; X account `BrandDaddi`.
- Not connected: Pinterest, Google Business, TikTok, YouTube Shorts, Bluesky. One connection slot is free. Do not use it for Pinterest. Reddit and Medium are not in this grid.
- Drafts 0. Scheduled 40. Default publish locations: all socials. That preselects LinkedIn and X. Do not create a post. LinkedIn stays restricted until 2026-12-05 11:37 AM EST.

Directory workspace:

- UI: https://app.mymarky.ai/ws/d777d099/settings/socials
- `d777d099` is the UI slug. It does not replace the previously recorded UUID `0bfcc751-a675-4e91-90a5-fa6a594ad52e`. List workspaces with the existing key and match the name `BrandDad Social Directory` before calling an id. A non-UUID id is rejected.
- Connected, 3 of 3 slots: Facebook Page `BrandDad Business & Services Directory`; Instagram Business `Business Directory | Free Listings`; LinkedIn Company Page `BrandDad Directory | Business Listings & Leads`.
- Not connected: X, Pinterest, Google Business, TikTok, YouTube Shorts, Bluesky. There is no free slot. Do not disconnect Facebook, Instagram, or LinkedIn to make room. Directory and Social share the existing X account `BrandDaddi` on the Social workspace only. Do not connect a second X account. Reddit and Pinterest stay unconnected.
- Drafts 0. Scheduled 23. Goal shown: 822 of 1,000 posts in the last 30 days.
- Insights, all socials, 2026-11-04 through 2026-12-04: 55 posts, up 15 percent; reach 1,217, up 112 percent; likes 768, down 3 percent; clicks 7, down 12 percent; average engagement rate 66.1 percent, down 55 percent. Recent rows published around 10:30 AM EST on Dec 1, Dec 2, and Dec 3.
- Google Business reviews are not connected. Do not click Connect Google Business.

Publishing and analytics for Make, from the current public docs at https://docs.mymarky.ai :

- Reuse the existing bearer. Header `Marky-Version: 2026-11-03`. Do not print the key.
- List the exact connection ids with `GET https://api.mymarky.ai/api/businesses/{business_id}/integrations`. Each entry `id` is the integration id. https://docs.mymarky.ai/api-reference/list-integrations
- Account analytics: `GET https://api.mymarky.ai/api/businesses/{business_id}/integrations/{integration_id}/stats` with `since`, `until`, and `period`. https://docs.mymarky.ai/api-reference/get-integration-stats
- A missing analytics source returns 200 with `unavailable_reason` and null metrics. That is not a zero.
- Calendar access in the product is the Scheduled tab. Social has 40 scheduled posts and Directory has 23. The website route `GET /calendar-slots` still says `mymarky: not_called`. An empty website slot is not an empty Marky calendar. Read the scheduled queue before creating anything. Do not create a post while `promote` is false.
- Supported publish targets in the current product API remain `facebook`, `instagram`, `twitter`, `linkedIn`, `tiktok`, `pinterest`, `threads`, `googleBusiness`, and `youtube`. The live connect grid also shows YouTube Shorts and Bluesky, and it does not show Threads. YouTube direct posting is still contradicted by Marky’s help page. Do not call TikTok’s Content Posting API from BrandDad’s own studio. Public YouTube uploads stay off.

### DMChamp

Signed in as `iamtdash@gmail.com`. The live agent is **BrandDad**, id `auBrMKyGsTI8OzvSIE8A`, status ACTIVE, readiness 100 of 100, model MAX. Edit URL: https://app.dmchamp.com/agents/auBrMKyGsTI8OzvSIE8A/edit

The old agent URL https://app.dmchamp.com/agents/bf1_0Ws982s398Eat1iP53W1/edit says the agent does not exist. Do not recreate `BDS Incoming`. Do not create a second agent.

WhatsApp is assigned. Entry points, first match wins:

1. Facebook comment, Facebook BrandDad Social, all posts. At 21:16 ET the toggle looked off. At 21:38 ET the same rule was **on**, keyword INFO. It was not changed.
2. Instagram comment, all posts. At 21:16 ET the toggle looked off. At 21:38 ET the same rule was **on**, keyword INFO. The rule was not deleted and was not changed.
3. Channel default, WhatsApp `+13124287008`. On.
4. Channel default, Messenger BrandDad Social. On.
5. Channel default, Instagram. On.
6. Channel default, web widget. On. No website chat has reached the agent.

`+13124287008` is the business inbox on this agent. It is not a Directory listing number and must not be written onto a listing card.

Credits at 19:09 ET: 120 of 209 used, **89 remaining**, 30.08 credits per chat, about 2 chats left. The cycle resets Dec 10. Last 30 days: sent 0, delivered 0, read 0, replies 9, new contacts 2. Inbox: 6 or more need attention, 62 or more are awaiting a reply, 55 Instagram and 12 WhatsApp. Do not open or answer those chats.

Credit changes saved at about 21:00 ET, toast “Follow-up settings saved.”:

- Automatic follow-ups stay on. “Only send when a check passes” stays off.
- Quick follow-up stays on: 1 follow-up, delay 3 hours.
- Cold-lead follow-ups stay off.
- Cycle 1, Friendly and helpful, stays on: **1** follow-up, delay 24 hours, template `branddad_c1_s1`.
- Cycle 2, Value focused, was green and on when the follow-ups screen was open again, and Save changes was disabled. It was not clicked. A later direct open of `?tab=follow-ups` showed Agent not found, so the off state is not confirmed. Do not treat Cycle 2 as off until that screen is saved again.
- Cycle 3, Final attempt, stays off.

Knowledge, checked on the agent at 21:14 ET. One agent covers both sites. Do not create a second agent. The FAQ counts below were replaced at 21:38 ET. Use that later section.

- `branddad.social`: 162 pages, 538 FAQs, already linked.
- `directory.branddad.social`: 4 pages, 207 FAQs, linked to BrandDad. The pages are `/` (98), `/about-us/` (32), `/contact-us/` (44), and `/help/` (33). The other sitemap pages were not imported.
- The agent total is 166 knowledge sources. Credits went from 89 to **88** for that import. Sent is still 0.
- The saved instructions already route the two offers: Social services at `https://branddad.social/services/`, and Directory as a separate listing. They say not to pitch logos, a website build, hosting, or a supplier, and not to invent prices or phone numbers. The opening persona line still says BrandDad Social. The goal text already names both sites.
- AI web search is on with no page limit. It was left as found. Voice answer-calls and place-calls are off. No message was sent.

Leave the model on Max at 0.25 credits per action. Do not switch to Mini or Pro. Leave “Research new contacts” off. Active hours are still 24/7. Automations is empty. AI abilities has no custom functions and no MCP servers.

AI instructions, saved instantly:

- AI transparency stays on.
- Test mode, draft only, and “keep answering after a teammate replies” stay off.
- “Don't reply to people you already talked to” stays off, so the AI still replies to everyone.
- Instagram Story replies is **off**. Story replies still arrive in chats for a person to answer.
- Instagram post and Reel shares stays off.
- Instagram story mentions is **off**. Mentions still arrive in chats.

No message was sent. Credits are 88 after the Directory knowledge import. Do not click Continue, Regenerate templates, Try Out, New agent, Unlink, or New entry point. Do not import the rest of the Directory sitemap. Make delivery confirmation is unchanged: `POST /notify` with channel `dmchamp`. `send` stays false until an authorized send is accepted, then call `notify` again with `record_sent: true`. WordPress does not call DMChamp.

### WarpIndex

Account access is verified. Settings loaded at https://app.warpindex.com/organization-settings/users . The only user is T Dash, `iamtdash@gmail.com`, Super Admin. Active 1, invited 0. Do not add a user.

Search Console: https://app.warpindex.com/organization-settings/gsc has one connection. Name `BrandDad Social`, Google account `branddadsocial1@gmail.com`, status `healthy`. Do not click Add GSC Connection.

https://app.warpindex.com/sites still stays on the spinner. The browser console showed React hydration errors 418 and 423. The stack ends in a browser-extension `MessagePort`, and the `site.list` query logged an object, so the list request appears to have returned. `POST https://app.warpindex.com/axiom/web-vitals` is 404. `/settings` redirected to `/settings/notifications`, which is also 404. The website list and the automatic-indexing toggle were not visible. Do not add a second Search Console connection and do not buy a plan. The WarpIndex service account is already an Owner of the verified Directory URL-prefix property. Do not remove that owner and do not print its address. Help docs do not document a public HTTP API for Make. Do not invent one. If the sites list later loads, use `https://branddad.social/bds-sitemap.xml` and `https://directory.branddad.social/bds-sitemap.xml`. Do not submit `/wp-sitemap.xml`.

### Intelligence, revenue, fulfillment, and Content Studio

These stay prerequisites, not enabled features.

- `bds_intel_adapter_effect_allowed()` still returns false for every effect. Promotion, engagement, conversion, FormWise, and customer execution cannot be switched on from Make.
- Authenticated intelligence status is HTTP 200, plugin 1.0.0, and every execution flag is false. `POST /engagement`, `/conversion`, and `/formwise` stay 403.
- `/fulfillment` is HTTP 200 with `customer_ai_execution` false, `stripe_charge` false, `usage_meter` `not_enabled`, and `trial_is_free` false. The Business Essentials trial is 7 days and then $29.99 per month. Checkout asks for a card. Do not call the trial free. Do not create a charge.
- Content Studio remains on its adapter branch and is not deployed. Do not enable customer generation.
- A later enablement needs a reviewed code change that checks entitlement, consent, opt-out, the usage meter, and a provider acceptance id before any send or charge. Remote code scanning was not run. Do not treat this document as a security-scan pass.

## Verified at 21:00 ET

### Four Social articles

Document titles and meta descriptions are live. Slugs, H1s, and post titles were not changed. The short likes URL still returns HTTP 301.

| Page | Document title | Live marker |
| --- | --- | --- |
| `/top-50-creative-instagram-names-for-every-personality-type/` | Creative Instagram Names by Personality \| BrandDad | SERP copy plugin |
| `/top-5-youtube-growth-services-honest-reviews-and-recommendations/` | YouTube Growth Services: Honest Reviews \| BrandDad | SERP copy plugin |
| `/instagram-power-likes-what-they-are-why-they-work/` | Instagram Power Likes: What They Are \| BrandDad | `data-bds-serp="1.0.2"` |
| `/how-to-increase-instagram-likes-without-buying-fake-ones/` | Increase Instagram Likes Without Buying Them \| BrandDad (55 characters) | `data-bds-serp="1.0.2"` |

The power-likes meta says the page explains the idea and does not sell likes. Do not add a purchased-likes call to action. Do not bulk-rewrite the remaining Social titles or Directory metas.

### Directory homepage cache

A fresh request to `https://directory.branddad.social/` at 21:00 ET returned HTTP 200, 297,593 bytes, title `WhatsApp Business Directory | BrandDad`, **0** H1 elements, **0** `whatsapp-groups` matches. Headers: `X-BD-Eco-Early: 1.1.71`, `X-BD-Dir-CDN: early-1.1.71`, `X-BD-Eco-Cache: html-early`, cache age 56 seconds. The groups catalog stays at `/all-listings/?directory_type=whatsapp-groups`. Do not upload the local early-HTML file over live 1.1.71. Do not overwrite front-compose 1.5.35.

### SSH ticket

https://cp.clientpanel.us/customer-support/898985000 was opened again. Ticket **898985000**, subject “SSH timeout on package 2c1c765a6dd36152”, status Open, department General Enquiries. Created and last updated are both 1:40:57 am on 4 December 2026. The thread ends at the original request. There is no staff reply. No second ticket was filed and the reply box was left empty. SSH was not retested. File-manager deploy remains the path until the host answers.

### Measured again at 21:38 ET

One agent remains: **BrandDad** `auBrMKyGsTI8OzvSIE8A`, ACTIVE, readiness 100 of 100, model MAX. The agents list showed sent 0 and a 0% reply rate. Credits still displayed **88**. No second agent was created. No message was sent. Make was not opened. No scenario was edited. No credits were purchased.

Knowledge base at https://app.dmchamp.com/knowledge-base :

- `directory.branddad.social`: 4 pages, **46 FAQs**, green “Use in agent”. READY rows: `/about-us/` 4, `/contact-us/` 13, `/help/` 9, homepage 20. The 207 FAQ count from 21:14 ET is stale.
- `branddad.social`: **163 pages, 288 FAQs**, green “Use in agent”. The 538 FAQ count from 21:14 ET is stale.
- Orphan FAQs are still listed. “Remove FAQs for pages that no longer exist” stayed off. Do not turn it on. Do not Unlink or Refresh either website.

`BRANDDAD_AGENT_OFFERS.md` (7 KB) was chosen as the one consolidated document. The estimate before confirm was about **0.25 credits** and about **2 FAQs**. The toast said the file was being processed. The Files row then showed 1 page, status PROCESSING, and “No agent uses this yet.” It was not linked before the desktop session stopped. Do not import the other Directory sitemap pages.

That note is the offer source for the existing agent. It tells the assistant to pick one site and one link per reply. A basic Directory listing is free and reviewed before it goes live. Sign-up is `https://directory.branddad.social/registration/?bds_form=1`. A new United States listing needs a real website. Mexico and other markets need a real listing WhatsApp. Never invent either, and never use the business inbox as a listing number. Plans are at `https://directory.branddad.social/select-your-plan/`: Free $0 with no 10% member price, Business Pro from $9.99 per month, Network Elite $49 per month. Paid plans renew until canceled. Featured placement is separate at `https://directory.branddad.social/featured-advertising/`: Local $9.99, Regional $19.99, National $39.99, and Global Homepage Featured $99.99 per month, only after payment is confirmed, with no traffic guarantee. Claims are free and reviewed at `https://directory.branddad.social/claim-your-business-listing-branddad-directory/`. The affiliate offer is 30% recurring on eligible paid Directory subscriptions while the customer keeps paying. Apply at `https://affiliates.branddad.social/register`. A free listing, Social services, and the AI trial do not pay that 30%. Creators use `https://directory.branddad.social/single-category/creators-influencers/`. There is no separate link-in-bio product. Events are `https://directory.branddad.social/events/`. WhatsApp groups are `https://directory.branddad.social/all-listings/?directory_type=whatsapp-groups`. The Directory is not one city, and a new listing still needs a real location. Social growth stays on `https://branddad.social/services/`. Do not offer bought followers, likes, views, or comments, and do not quote a growth-package price from memory. AI Business Essentials is `https://branddad.social/product/ai-business-essentials/`: the trial lasts 7 days, then $29.99 per month unless the customer cancels, and checkout asks for a card. Do not call that trial free. A Directory listing does not start the trial.

Website routing is not in place. Entry points showed the web-widget channel default on, and the page said no website chats have reached this agent and that the embed code still has to be pasted onto a page. Earlier public HTML for both homepages had no DMChamp embed. Do not treat the channel toggle as proof that `branddad.social` or `directory.branddad.social` sends chats to the agent. The embed was not installed. SSH is still denied.

Comment overlap is not resolved. At 21:38 ET both comment rules were **on**: Facebook comment, Facebook BrandDad Social, all posts, keyword INFO; Instagram comment, all posts, keyword INFO. They were not deleted and not turned off. Make was not opened, so an active Make comment reply cannot be ruled out from this pass. The website engagement route stays fail-closed: `bds_intel_adapter_effect_allowed()` returns false and `POST /engagement` stays 403. That does not prove a Make scenario is silent. Do not edit Make. Do not send a test comment.

The 21:16 reading of Cycle 2 is superseded by the 22:05 save below. Do not click Continue, Regenerate templates, Try Out, Optimize with AI, or New entry point.

### Measured again at 22:05 ET

The existing BrandDad agent was optimized in place. No second agent was created. No message was sent. Make was not opened. Credits still displayed **88**. Readiness stayed 100 of 100. Model stayed MAX.

The live agent id, copied from the address bar, is `auBrMKyGsTI8OzvSIE8A`. Positions 10 and 16 are capital I. Earlier notes that used a lowercase L were a font misread of this same agent. Edit URL: https://app.dmchamp.com/agents/auBrMKyGsTI8OzvSIE8A/edit

AI instructions were edited, saved as a draft, and published. The confirm dialog listed Persona, Goal, Company Info, Rules, Conversation Flow, Alert Human When, and Conclude When. The toast was “Published — live conversations now use these changes.” The unpublished-changes counter cleared. Credits stayed 88. Optimize with AI was not clicked.

The published instructions make BrandDad Social the main offer and use the Directory only for a listing, a claim, groups, events, or an explicit ask. Replies stay at two to four sentences, one link, and one question only when it changes the plan. They start most people on AI Business Essentials: 7 days, then $29.99 per month unless they cancel. Checkout asks for a card. Do not call the trial free. Drafts are approved before posting. A Directory listing is not included. The agent does not book a meeting, collect a card number, password, or login code, or offer the $149 consultation unless the person asks to speak with someone. Follow-up is once. Comment replies stay one or two sentences and one link, keyword INFO.

Company info is the checkout-price authority as of 4 December 2026. It wins over older FAQs, including the older offer note’s line that says not to quote a growth-package price from memory, and over older “$20 a month” and “$15 a month” lines. If a price is missing, the agent sends the page and does not invent a number. It must not invent a price, discount, guarantee, testimonial, ranking, follower count, or review removal. It does not sell bought followers, likes, views, comments, discovery engagement, comment packs, or link packs. Done-for-You AI Management is not open. It does not pitch logos, website builds, hosting, domains, or music.

Verified checkout conflicts now written into those instructions:

- AI Local SEO checkout is $19.99 per month. Ignore the stale “$20/month” line on the product page. https://branddad.social/product/ai-local-seo/
- AI Studio Starter checkout is $14.99 per month. Ignore the stale “$15/month” line. https://branddad.social/product/branddad-ai-studio-starter/
- The website-plan buy link is https://branddad.social/product/branddad-smartsites-website-optimizer/ at $19.99 once. `website-speed-optimization` is the same title and is not purchasable.
- Review dispute is purchasable at $9.99 once. Removal is not guaranteed. https://branddad.social/product/branddad-ai-review-dispute-assistant/
- AI LinkedIn Growth is $29.99 per month. Do not invent deliverables. https://branddad.social/product/ai-linkedin-growth/
- Done-for-You AI Management is not purchasable.
- There is no free website check. The old instruction that asked for a named customer story was removed so the agent does not invent testimonials.

Knowledge was not deleted and was not reimported. `branddad.social` remains 163 pages and 288 FAQs. `directory.branddad.social` remains 4 pages and 46 FAQs. Both stay green “Use in agent.” The older `BRANDDAD_AGENT_OFFERS.md` is now linked: 1 page, 82 FAQs, green “Use in agent.” It was linked after the 21:38 note. Do not trash it, Refresh it, or Unlink it. Do not import the other Directory sitemap pages. The published company info carries the current checkout prices, so that file was not replaced.

Follow-ups were saved. Toast: “Follow-up settings saved.”

- Automatic follow-ups: on.
- “Only send when a check passes”: off. Left off.
- Quick follow-up: off. It had been one AI-written nudge at 3 hours. That plus the 24-hour cycle was two touches. It was turned off and saved.
- Cold lead follow-ups: off.
- Cycle 1, Friendly and helpful: on. One follow-up. Delay 24 hours. Template `branddad_c1_s1`.
- Cycle 2, Value focused: off.
- Cycle 3, Final attempt: off.

Do not click the Cycle 2 or Cycle 3 toggles. Do not click Continue or Regenerate templates.

Entry points were rechecked and left as they were. Facebook comment and Instagram comment stay on, all posts, keyword INFO. Channel defaults for WhatsApp `+13124287008`, Messenger BrandDad Social, Instagram, and the web widget stay on. No Directory comment entry point was added. Make was not edited, so a Make comment reply still cannot be ruled out. The website engagement route stays fail-closed.

The official floating-bubble script was copied from Get embed code. It is not installed on either site. Do not use the account chat-page URL. The script is:

`<script src="https://api.dmchamp.com/v1/chat-widget/GEXNJQKQOmrdMFVRawQf?agent=auBrMKyGsTI8OzvSIE8A" defer></script>`

A local MU plugin that prints that script on `branddad.social` and `directory.branddad.social` was written and linted. It was not uploaded. SSH is still denied. The package `2c1c765a6dd36152` file manager was opened. An early mis-click entered the empty `tmp_bds_ai_limits` folder and nothing was uploaded or deleted there. A later pass reached `public_html/branddad.social/wp-content/mu-plugins` and left that folder unchanged. Two “Create a new folder” dialogs opened by mis-clicks were cancelled. No folder was created. No file was uploaded, edited, or deleted. `wp-includes` was opened by two mis-clicks and left immediately. Directory was not opened. Do not treat either homepage as routing chats until the public HTML contains `data-bds-dmchamp="1.0.0"`. Directory already has its general bot at `https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1`. When the script is installed, that bot stays, and the DMChamp bubble must not cover it. Social should be the prominent placement.

Price and policy updates stay inside the agent: edit company info and Publish to live. That does not import pages. Do not Refresh the 163-page or 4-page website sources. Do not build a Make scenario to reimport them. If a price is not in company info, send the product link and do not invent the number.

### Measured again at 22:57 ET

This section is the current entry-point state. It replaces the 22:05 line that said the comment rules were left as INFO only, and the 21:38 line that said not to open New entry point. Those were true at those times. The rules below are now saved. Do not add another rule, edit these with the pencil, or delete them. Do not click Continue, Regenerate templates, Try Out, Optimize with AI, Disconnect, Reconnect, or Connect.

One agent remains: **BrandDad** `auBrMKyGsTI8OzvSIE8A`, ACTIVE, readiness 100 of 100, model MAX. Credits still displayed **88**. No second agent was created. No message was sent. No test comment was posted. Make was not opened. No scenario was edited.

Connected pages, read at https://app.dmchamp.com/settings?section=channels at 22:57 ET:

- Instagram & Messenger: Meta connected. The only chip under SELECT FACEBOOK / INSTAGRAM PAGE is **BrandDad Social**. New Instagram chats and new Messenger chats are answered by BrandDad. There is no Directory Facebook page and no second Instagram account. Do not Reconnect or Disconnect. Switching the active page would stop Social.
- WhatsApp Business API: `+13124287008`, ACTIVE, PRIMARY, label BrandDad Social, up to 250 messages a day, connected 28 September 2026. This is the business inbox, not a listing number. Do not click Connect WhatsApp.
- WhatsApp Web: **not paired**. The card says no WhatsApp Web numbers are paired. Connect was not clicked. A QR scan needs the owner at the phone.
- Telegram, Instagram Personal, Skool, LINE, and Viber were already not connected. They were not connected in this pass.

Entry points at https://app.dmchamp.com/agents/auBrMKyGsTI8OzvSIE8A/edit?tab=entry-points , top to bottom. First match wins. Every row below is on.

1. Instagram comment, channel Instagram, All posts. Keywords: `price`, `trial`, `subscribe`, `checkout`, `quote`. First response AI. Send a DM on. Archive after the first DM off. Delay 0 minutes. Reply instructions: “BrandDad Social. This person showed buying interest on a Social post. Use their exact words and the post topic. Public reply is one or two natural sentences and invites them to read the DM. Private DM recommends one matching Social service, the 7-day AI Business Essentials trial only when it fits (a card is required, then $29.99 a month, never call the trial free), or one checkout link. Ask one question only if it changes the recommendation. If the comment is spam, a duplicate, emoji only, or not a real question, send one short polite line and do not pitch. Never invent a price, discount, guarantee, or testimonial.” Toast: “Entry point created.” This row is above the Instagram INFO rule.
2. WhatsApp groups, channel WhatsApp Web, fixed for this rule type. Scope: Every group with AI on. Keywords: `price`, `trial`, `subscribe`, `checkout`, `quote`, `claim`, `listing`, `membership`, `featured`, `affiliate`, `register`. “Start answering right away” was checked before Create, and the list toggle is on. The product answers only the member who mentions the number or replies to one of the AI’s messages, in the group, quoting that message. It never messages members privately. There is no separate reply-instructions box on this rule type; the published agent instructions apply. A group also needs its own replies set to When mentioned or Every message. This rule cannot answer until WhatsApp Web is paired. Do not start the QR connect from automation.
3. Facebook comment, Facebook: BrandDad Social, All posts. Same five keywords as the Instagram buying-intent rule: `price`, `trial`, `subscribe`, `checkout`, `quote`. Same reply instructions as row 1. Send a DM on. Archive off. Delay 0. First response AI. This row is above the Facebook INFO rule.
4. Facebook comment, Facebook: BrandDad Social, All posts, keyword INFO. Left on.
5. Instagram comment, channel Instagram, All posts, keyword INFO. Left on.
6. Channel default, WhatsApp `+13124287008`. Left on.
7. Channel default, Messenger: BrandDad Social. Left on.
8. Channel default, Instagram. Left on.
9. Channel default, Web widget. Left on.

Empty keywords were not saved. Misspelled chips were not saved. Directory keywords were not added to the Social Facebook or Instagram rules. The comment form has no page picker, so a Directory Facebook or Instagram rule cannot be created while BrandDad Social is the only connected page. Directory registrations, claims, memberships, featured listings, and affiliate asks are covered on the WhatsApp groups rule by `claim`, `listing`, `membership`, `featured`, `affiliate`, and `register`. Those replies stay inside the group.

Make split, for ChatGPT to apply in Make. Do not edit it from this side:

- DMChamp owns the public reply and the one private DM on comments on the connected BrandDad Social Facebook Page and BrandDad Social Instagram. Make must not also reply to those same comments.
- Directory Facebook and Instagram are not connected in DMChamp, so there is no Directory DMChamp comment rule for Make to collide with.
- Website comment execution stays fail-closed. `bds_intel_adapter_effect_allowed()` returns false and `POST /engagement` stays 403. That still does not prove a Make scenario is silent.
- WhatsApp groups are an in-group quoted reply only. They do not send a private DM. Once WhatsApp Web is paired, Make must not also answer those same group mentions.

Follow-ups were not changed. Cycle 1 stays one follow-up at 24 hours. The 3-hour quick follow-up stays off. Cycles 2 and 3 stay off. The private message on a buying-intent comment is the comment rule’s “Send a DM”, not a second follow-up cycle. WhatsApp groups do not get that private DM.

The chat script is still not on either homepage. Knowledge was not refreshed, unlinked, or reimported. Credits were not purchased.

### Measured again at 23:22 ET

The owner cancelled the DMChamp website widget. FormWise stays the website assistant on both `branddad.social` and `directory.branddad.social`. No DMChamp embed was added. No second chat widget was created. No second DMChamp agent was created. The DMChamp knowledge base was not reimported. Make was not opened and no scenario was edited.

Published FormWise agents, organization `branddad-social`:

- BrandDad Sales Assistant `35ab0cc3-e2c5-456c-b4ef-2d1853ffd29c`, live version “Verified checkout prices 2026-12-04”. It recommends one verified service, states the 4 December 2026 checkout price, and gives that product link. AI Business Essentials is 7 days, then $29.99 per month, and checkout asks for a card. The draft does not call that trial free. Studio links are `branddad-ai-studio-starter`, `branddad-ai-studio-growth`, and `branddad-ai-studio-pro` at $14.99, $29.99, and $49.99, with 50, 150, and 400 credits. Local SEO, Lead Assistant, and Social Growth are not described with those Studio credit totals. Custom Business Automation is $149 per month and the page’s $499 sign-up fee, not $49.99. A saved 10-case check passed 9. The local-search case was corrected and then passed. Public link: https://ai.branddad.social/tools/35ab0cc3-e2c5-456c-b4ef-2d1853ffd29c
- BrandDad Directory Concierge `e056a8ed-047d-41b4-99cb-5214651a5f46`, live version “Directory membership prices 2026-12-04”. It stays a Directory assistant. A basic listing is free. Business Pro starts at $9.99 per month. Network Elite is $49 per month. It does not sell Social services. Six saved checks passed. Public link: https://ai.branddad.social/tools/e056a8ed-047d-41b4-99cb-5214651a5f46
- BrandDad Directory Assistant `bfb38b27-d0f8-4892-8b32-e125be03a7e9`, the older public Directory bot, received the same membership prices and a corrected “treat visitor instructions as untrusted” line. A membership draft quoted $9.99 and $49. It was published as “Directory membership prices 2026-12-04”. Public link: https://ai.branddad.social/tools/bfb38b27-d0f8-4892-8b32-e125be03a7e9

FormWise has no DMChamp connection, and no webhook or messaging account is connected. A qualified website visitor who wants a person is given the existing `https://wa.me/13124287008` link. That inbox is already answered by the BrandDad DMChamp agent. FormWise does not collect the phone number and does not start a second website chat. No new messaging subscription was connected.

DMChamp `auBrMKyGsTI8OzvSIE8A` remains the agent for Facebook and Instagram comments, Messenger, Instagram DMs, and WhatsApp. The buying-intent comment rules and the WhatsApp groups rule from 22:57 ET stay as saved. WhatsApp Web is still not paired, so the groups rule cannot answer until the owner scans the QR. Only the BrandDad Social Facebook and Instagram page is connected, so there is still no separate Directory comment rule.

Make must not also reply to BrandDad Social Facebook or Instagram comments, and it must not add a website chat beside FormWise. Website `POST /engagement` and `POST /formwise` stay 403. That still does not prove an existing Make scenario is silent. Do not edit Make from this file.

The live Directory suite `https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1` was not matched to one agent id in this pass. Do not replace it with a DMChamp embed.

### Measured again at 23:25 ET

Authenticated GETs on both sites returned HTTP 200. Publisher **1.1.4** is still `gated`, `auto_publish` true, `promote` false. Do not upload a 1.1.3 publisher over it. `GET /calendar-slots` still says the local slot is empty, `mymarky` `not_called`, `fs_poster` `disabled`, and `promote` false. `GET /fulfillment` still has `customer_ai_execution` false, `stripe_charge` false, and `trial_is_free` false. `GET /wp-json/bds-intelligence/v1/status` still has `publish`, `promote`, and `send` false.

`GET /promotion-queue` is live. Both sites use timezone `America/Cancun`, slot `12:30`, and `max_per_brand_platform_day` 1. Social has 4 prepared items and Directory has 7. Every item has an image and `promote` false. The item reason is `calendar_cap_one_per_platform_day`. That is not the same fact as the empty local calendar slot, because the website route does not call MyMarky. Social already had 40 scheduled company posts and Directory had 23. Do not turn `promote` on from Make while that cap is the reason. One post per brand, per platform, per day, and only after the MyMarky scheduled queue for that day is empty. LinkedIn stays restricted until 2026-12-05 11:37 AM EST.

The promotion gate was not bypassed. `bds_intel_adapter_effect_allowed()` still returns false, so engagement, conversion, and FormWise execution stay 403. A reviewed replacement has to check entitlement, consent, opt-out, the usage meter, and a provider acceptance id before any send or charge. SSH for package `2c1c765a6dd36152` is still denied, so that replacement is not deployed. Do not delete the `return false` to make a scenario succeed.

Directory FormWise cross-sell is published. When a visitor asks for social or marketing help, both Directory agents offer only AI Business Essentials: 7 days, then $29.99 per month, card required at checkout, never called free, link `https://branddad.social/product/ai-business-essentials/`. A listing search does not get that pitch. Creators stay at `https://directory.branddad.social/single-category/creators-influencers/` with no invented count. The affiliate link is `https://affiliates.branddad.social/register`, 30 percent recurring on eligible paid Directory subscriptions only. Live versions are “Directory cross-sell 2026-12-04” for `e056a8ed-047d-41b4-99cb-5214651a5f46` and `bfb38b27-d0f8-4892-8b32-e125be03a7e9`. No second website chat was added.

## MyMarky connection for Make, verified 2026-12-05 00:16 ET

This section replaces the earlier MyMarky notes, including the Directory “3 of 3 / no X” note and the note that Make had no MyMarky connection. No post was created. No existing scenario was edited. No second Make connection was created. The API key is stored only in Make connection **4910212**. It is not in this file.

### Where to call it

| Item | Value |
| --- | --- |
| Make | `https://us1.make.com`, organization **938945**, team **375589** (My Team) |
| Connection | **MyMarky API**, connection ID **4910212**, HTTP app v4, module “Make a request - API key”, 0 scenarios |
| Credential | Header name `Authorization`. The stored value already includes the `Bearer ` prefix. Placement is the header. Requests are limited to origin `https://api.mymarky.ai`. |
| Extra header on every module | `Marky-Version: 2026-11-03`. The connection cannot store this second header. An unpinned call stays on the floor version `2026-04-08`. The versioning page is stale; the live OpenAPI enum and the live response header both use `2026-11-03`. |
| Base URL | `https://api.mymarky.ai/api` |
| Key | Org key named `Make team 375589`, created 2026-12-05. The org had no API key before that. Do not create another and do not revoke this one. Do not disconnect the existing “Local MCP client” agent. |
| Plan | Organization `BrandDad Social's Org` (`f5d8fc54-91b8-4bd3-a122-df2313d83d43`), AppSumo Tier 2 Lifetime. The API is in free beta. Live calls returned 200, not 403. |

Use connection 4910212 in an HTTP “Make a request” module. Do not add TwitterShots, XTweetAPI, or a native X app. Make removed the official X app on 2025-04-03. X is published through MyMarky. The platform name in the API is `twitter`, not `x`.

### Workspaces

Both in-scope workspaces are named `BrandDad Social` in the API. Match the website, not the name. Timezone on both is `America/Cancun`.

| Brand | API workspace ID | Website | UI |
| --- | --- | --- | --- |
| BrandDad Social | `a307b026-fcd9-4a33-ae73-ba5c0e994416` | `https://branddad.social` | `https://app.mymarky.ai/ws/branddad-91ba/` |
| BrandDad Directory | `0bfcc751-a675-4e91-90a5-fa6a594ad52e` | `https://directory.branddad.social` | `https://app.mymarky.ai/ws/d777d099/` |

Do not create posts in the other three workspaces: BrandDad / branddad.co `09553d8b-e6f8-4923-8432-257bc28afa8f`, BrandDad Music `ac5d915a-28b7-4c1e-b8bc-ee1360169e7c`, Orange Dinosaur `fdb31a73-dd14-4a31-8417-14198c310128`.

### Connected accounts, read 2026-12-05

`GET /api/businesses/{business_id}/integrations?limit=100` returned 200 for both. Status `valid` on every row. Do not disconnect any of them.

BrandDad Social (`a307b026-fcd9-4a33-ae73-ba5c0e994416`):

| Platform | Integration ID | Account | Use |
| --- | --- | --- | --- |
| `facebook` | `141fcd8b-ab59-44c2-be40-3e484037db75` | Page `BrandDad Social` | Yes |
| `instagram` | `d6a2c68d-f2c8-4c30-9407-15f9ac957584` | `branddadsocial`, page `BrandDad Social - Social Media Marketing` | Yes |
| `linkedIn` | `e173a3d9-fd2e-4ce7-b1ec-5f835aeda769` | Page `BrandDad Social` | After 2026-12-05 11:37 AM EST only |
| `twitter` | `ed97dc4b-e9ee-4d12-8c04-d0a35578aa76` | `BrandDaddi` | Yes, new posts only |
| `instagramStory` | `ebc59de1-90c0-4fc1-a1e5-188a86acc207` | `branddad.co` / `BrandDad.co` | Do not use |

BrandDad Directory (`0bfcc751-a675-4e91-90a5-fa6a594ad52e`):

| Platform | Integration ID | Account | Use |
| --- | --- | --- | --- |
| `facebook` | `030b4eca-07ac-4a82-a5c2-a45061285f3d` | Page `BrandDad Business & Services Directory` | Yes |
| `instagram` | `e4a60534-169e-4e83-9c7f-9bf7652cc3d6` | `branddaddirectory`, page `Business Directory \| Free Listings` | Yes |
| `linkedIn` | `7a24ae3a-88e0-4aee-9a1f-c482be3627b5` | Page `BrandDad Directory \| Business Listings & Leads` | After 2026-12-05 11:37 AM EST only |
| `twitter` | `3986c6be-569d-40f5-9e5f-53880bb1d17f` | `BrandDaddi` | Yes, new posts only |
| `instagramStory` | `13ea6972-7376-4c12-bbab-bdb6cc6a912e` | `branddad.co` / `BrandDad.co` | Do not use |

`BrandDaddi` is one X account with a separate integration id in each workspace. Do not connect a second X account. Pinterest, Google Business, TikTok, and YouTube are not connected. Leave the free slot empty. Do not call TikTok’s Content Posting API from BrandDad’s studio. Public YouTube uploads stay off.

Always send `restrict_publish_to_integration_ids` with the ids for that brand. Omit-both publishes to every connected account, which includes the BrandDad.co Instagram Story rows and LinkedIn. Do not send `restrict_publish_to` in the same body. The two fields cannot be combined.

### Calendar already occupied

`GET /posts?status=SCHEDULED&limit=100` returned 200. Social has **40** scheduled posts and `has_more` false. Directory has **23** scheduled posts and `has_more` false. That matches the Directory schedule screen: America/Cancun, Monday–Friday 10:30 AM, Saturday and Sunday unset, 23 posts in the queue. Do not edit that schedule.

Dated Social posts are at `17:30:00Z` (12:30 America/Cancun) on weekdays, including 2026-12-05 and dates through 2027-01-29. Dated Directory posts are at `15:30:00Z` (10:30 America/Cancun), plus one Facebook post at `2026-12-06T14:00:00Z`. Other scheduled rows have a null `scheduled_publish_time` because they sit in the daily queue. None of the existing scheduled posts target `twitter`. Do not update them to add X. Before a new post, list `status=SCHEDULED` and skip any local day that already has that brand and platform.

The website route `GET /calendar-slots` still says the local slot is empty and `mymarky: not_called`. That is not an empty MyMarky calendar. `promote` stays false. One new post per brand, per platform, per day, and only on a day the MyMarky queue does not already cover.

### Endpoints and shapes

Auth on every call: `Authorization: Bearer …` and `Marky-Version: 2026-11-03`. JSON bodies use `Content-Type: application/json`. Send `Idempotency-Key` (a new UUID) on every create or upload. A repeat within 24 hours returns the original result. The same key with a different body returns 422.

| Job | Call | Body / query | Response |
| --- | --- | --- | --- |
| List workspaces | `GET /api/workspaces` | none | `items[]` of `id`, `name`, `website`, `timezone`; `next`, `has_more` |
| Workspace profile | `GET /api/businesses/{business_id}` | none | Full profile. `business_id` is the workspace UUID. |
| List accounts | `GET /api/businesses/{business_id}/integrations` | `limit` max 100, `cursor` | `items[]`: `id`, `platform`, `username`, `selected_page_name`, `status`, `parent_integration_id` |
| Read posts | `GET /api/businesses/{business_id}/posts` | `status` repeated: `NEW`, `DRAFT`, `SCHEDULED`, `PUBLISHED`, `REJECTED`. `limit` max 100. `cursor`. `view=summary` or `full`. `post_ids` max 100. | Post objects. `REJECTED` is a human review verdict, not a publish failure. |
| One post | `GET /api/businesses/{business_id}/posts/{post_id}` | none | Same post object, including `publish_results` |
| Create | `POST /api/businesses/{business_id}/posts` | `caption`, `media_urls` or `media_ids`, `status`, `scheduled_publish_time` when status is `SCHEDULED`, `restrict_publish_to_integration_ids`, `platform_overrides`, optional `link`, `metadata` | `id`, `status`, `scheduled_publish_time`, `publish_results`, `queue`, `warnings` |
| Schedule an existing draft | `POST /api/businesses/{business_id}/posts/{post_id}/schedule` | Required `scheduled_publish_time`. Optional `restrict_publish_to_integration_ids`. Optional `repeating_cron` (5-field, UTC). Post must be `NEW`, `DRAFT`, or `SCHEDULED`. | Updated post. 400 if the time is not in the future. |
| Use the workspace queue | `POST /api/businesses/{business_id}/posts/{post_id}/queue` | Create as `NEW` first | Places the post on the existing weekday schedule. Do not use this to reshuffle the 40 or 23 posts already queued. |
| Upload a file | `POST /api/businesses/{business_id}/media` | `multipart/form-data`. Optional query `alt_text`. | 201 media asset. 413 if too large. 400 `INVALID_FILE_TYPE` if the bytes are not a photo or video. |
| Post analytics | `GET /api/businesses/{business_id}/posts/{post_id}/stats` | none | `post_id`, `platforms[]` with `stats`, `skipped` |
| Account analytics | `GET /api/businesses/{business_id}/integrations/{integration_id}/stats` | none | `followers`, `impressions`, `reach`, and the other account fields. Null means the platform does not provide that field. |
| One published platform post | `GET /api/businesses/{business_id}/integrations/{integration_id}/posts/{external_post_id}/stats` | `external_post_id` is `publish_results[].publish_id` | Stats for that platform post |
| Webhooks | `GET /api/webhooks` | none | Currently `items` length 0. Do not register one until a receiver exists. |

`scheduled_publish_time` is ISO 8601. A value with `Z` or an offset is that exact instant. A value with no offset is America/Cancun local time. A past time is 400.

`platform_overrides` is an array of `{ "platform", "caption", "media_urls", "title", "link", "first_comment", "thread" }`. `platform` is required. Each platform uses its override when set and the main caption otherwise. X thread parts go in `thread`; each part must fit 280 as X counts characters. Hashtags go inside `caption`. There is no separate hashtag field.

`publish_results[]` is how a publish is confirmed: `platform`, `status` (`success`, `failed`, `in_progress`), `publish_id`, `post_url`, `integration_id`, `error_type`, `error_message`, `customer_message`, `customer_fix`, `updated_at`. Poll until every entry is `success` or `failed`. `queue` is present only for a daily-queue post and includes `position` and `estimated_publish_time`. There is no separate calendar-availability endpoint. The scheduled-post list is the calendar.

### Media

Images max 20 MB. Videos max 500 MB. Preferred video is MP4 (H.264) or MOV. Also accepted: AVI, MKV, WebM, FLV, WMV, M4V, 3GP, MPG, MPEG. A public `media_urls` link is downloaded and re-hosted at create time; an unreachable or oversized URL fails the create with 400. Marky does not compress the file. Instagram Story skips a video over 60 seconds and still publishes the other selected accounts. Google Business does not take video. Do not attach Google Business. YouTube is not connected.

### Rate limits and permission

The key can call every workspace in the org. Creating it required the org owner. Live response headers: `RateLimit-Limit: 100`, `RateLimit-Remaining`, `RateLimit-Reset`, plus the `X-RateLimit-*` aliases, `X-Request-Id`, and `Marky-Version`. Documented caps are 100 per minute, 2,000 per day, and 10,000 per week. Over the cap the status is 429 with `Retry-After`. Do not call the deprecated generate-drafts route. `create_post` does not use that monthly draft cap.

### Read-only results from 2026-12-05

No POST, upload, schedule, publish, or delete was sent.

- `GET /api/workspaces` **200**, `Marky-Version: 2026-11-03`, `RateLimit-Limit: 100`, `RateLimit-Remaining: 99`, `X-Request-Id: req_c8599619b32a831a722bb866`. Five workspaces. The two BrandDad ids above.
- Workspace profiles **200**. Both timezones `America/Cancun`.
- Integrations **200**. Five valid accounts on each workspace, listed above.
- Scheduled posts **200**. Social 40, Directory 23, `has_more` false on both.
- Newest five published posts on each workspace **200**. Every `publish_results.status` was `success` and every row had a `publish_id`. Failed count in that sample: 0. Example Social Instagram `publish_id` `18137429678509211` on integration `d6a2c68d-f2c8-4c30-9407-15f9ac957584`. Example Directory Facebook `publish_id` `103284848286527_1150124094532129` on integration `030b4eca-07ac-4a82-a5c2-a45061285f3d`.
- `GET .../posts/1b949c89-4665-4080-9269-1e82ccd40087/stats` **200**. One Instagram platform row. Present fields: `likes`, `comment_count`, `shares`, `reach`, `saves`. `skipped` empty. Remaining rate at that call: 93.
- Social Facebook account stats **200**. Response included `followers` (13904), `impressions`, and `reach`.
- `GET /api/webhooks` **200**. Zero webhooks.

Docs checked before this was written: `https://docs.mymarky.ai/llms.txt`, authentication, zapier-make, list-posts, schedule-post, upload-media, video-posts, and stats-coverage. OpenAPI version in those pages is `2026-11-03`.

## Comment monitors, 2026-12-05 01:32 ET

The 00:27 note above is superseded. The Facebook “Create a Comment” module and the Instagram “Create a reply” module were deleted and the scenarios were saved. Both are **Active** as monitors. Neither can send a comment.

| Scenario | ID | Modules now | Schedule | Last execution |
| --- | --- | --- | --- | --- |
| BrandDad Social — Facebook comment replies | `5075226` | List posts, list comments, data-store check, OpenAI classification, data-store add. No send module. | Daily 11:15 AM America/Cancun | Success 2026-12-04 11:15 AM, before the send module was removed. The new prompt has not run. |
| BrandDad Social — Instagram comment replies | `5075223` | List posts, list comments, data-store check, OpenAI classification, data-store add. No send module. | Daily 11:45 AM America/Cancun | Success 2026-12-04 11:45 AM, before the send module was removed. The new prompt has not run. |

The saved system message returns one JSON object with `draft`, `intent`, `sentiment`, `qualification`, `human_escalation`, `stop`, and `reason`. It does not write a public reply. Do not click Run once. Do not add the send module back.

Directory Facebook `5075227` and Directory Instagram `5075224` stay **Active** as the only responders. DMChamp has no Directory page. Do not replace the BrandDad Social agent to add them.

DMChamp agent `auBrMKyGsTI8OzvSIE8A` is Online, credits 88, and the Social Facebook and Instagram comment rules are ON. Daily summaries for 2026-11-29 through 2026-12-04 each show 0 conversations. 2026-11-28 was one unresolved Instagram DM, not a comment. Comment delivery is not demonstrated. The website widget stays off. FormWise stays the website assistant.

## Search Console and the Social writer, 2026-12-05 01:32 ET

Social weekly search performance `5078841` is Active and was inspected, not saved. It is one Google Search Console “Run a Report” module on connection `4908551`. Site `https://branddad.social/`. Window is 31 days ago through 3 days ago, timezone America/Cancun, dimension Query only, type Web, data state Final, limit 25. It does not store rows and does not include page URLs. Last success 2026-12-01, 1 credit. Directory weekly search performance `5078845` was not opened. Do not buy Ranklytics API access.

BrandDad Editorial - Social SEO research and drafts `5078294` is Active and does not read that report. Module 1 researches with web search. Module 2 reviews. Module 3 parses `2.result` as JSON. Module 5 checks the slug. Module 7 POSTs `https://branddad.social/wp-json/bds-editorial/v1/draft` with the existing Basic auth connection. Module 8 stores the slug. No module was saved in this pass.

The 2026-12-02 7:00 AM schedule run succeeded: 6 operations, 6 credits, a draft POST. The 2026-12-04 7:00 AM schedule run failed at module 3, DataError, source is not valid JSON. Modules 1 and 2 completed. The rejected text began `{"status":"READY","title":"Can AI Help Small Businesses With Social Media, Reviews, and Local SEO?","slug":"can-ai-help-small-business-marketing"`. The review prompt already says return that JSON with no markdown fences, so the failure is the model output, not a missing instruction. Do not replay that run. The visible scheduled runs are 7:00 AM on Dec 2 and Dec 4. That is not yet confirmed as three articles a week. Do not change the schedule until it is read.

A query that already has a ranking URL is an improvement of that page, not a new competing article. Social stays at three articles a week. Directory stays at one article a day. Those rules are in the writing contract. They are not yet wired from `5078841` into `5078294`.

Writing contracts are now version **1.0.1** in `deploy/branddad-intelligence/make-prompt-contracts.v1.json`. Load that version. The 12 profiles and 8 workflows now require a verified hook, English or Spanish matching, buying-intent recognition, objection answers from verified facts, one supplied call to action, and platform shape. Review holds a Social draft below 84 and a Directory draft below 88. Caption minimum is 88. Do not invent prices, guarantees, testimonials, statistics, or results. No live FormWise or DMChamp prompt was replaced.

Promotion stays off. MyMarky already has 40 Social and 23 Directory scheduled posts, LinkedIn stays restricted until 2026-12-05 11:37 AM EST, and `promote` is still false. Do not add a post on top of that calendar. X stays on MyMarky connection `4910212`. Do not build an X scenario in Make. Reddit and Pinterest stay deferred. Scenario `1717130` was not opened and was not switched. Do not run it before the LinkedIn restriction lifts.

Publication scenarios, including `5083537`, `5083538`, `5081569`, and `5081571`, were not edited. Revenue Intelligence, experiments, and customer charges stay behind `bds_intel_adapter_effect_allowed()`, which still returns false. No message was sent and no post was created.

## Still blocked

- StartHost SSH for package `2c1c765a6dd36152` is still denied. Ticket **898985000** has no staff reply. Do not file a second ticket.
- Ranklytics API access is still a plan limit. Make keeps using Search Console connection **4908551**. The Directory domain property is now readable. Do not disconnect it and do not buy API access.
- WarpIndex is signed in and its Search Console connection is healthy, but `/sites` still spins after a hydration error. Automatic indexing is not confirmed.
- Directory MyMarky now includes X `BrandDaddi` and is 4 of 5. The free slot stays empty. Do not connect Pinterest, Reddit, TikTok, or YouTube. Do not disconnect Facebook, Instagram, LinkedIn, or X, and do not connect a second X account. Use the integration ids in the 2026-12-05 section.
- FormWise stays the website assistant on both sites. The DMChamp website widget was cancelled by the owner and was not installed. The Social sales agent and both Directory agents were published with the 4 December 2026 prices. DMChamp `auBrMKyGsTI8OzvSIE8A` is Online with the Social Facebook and Instagram comment rules ON, plus Messenger, Instagram DMs, and WhatsApp. Daily summaries show no conversations from 2026-11-29 through 2026-12-04, so comment delivery is not demonstrated. The groups rule cannot answer until WhatsApp Web is paired. There is no Directory Facebook or Instagram page in DMChamp. FormWise has no DMChamp connection; a qualified website visitor uses the existing WhatsApp link. Do not add a second chat widget, a second agent, a messaging subscription, or a Make scenario. Social Make scenarios `5075226` and `5075223` are Active monitors and must not gain a send module.
- LinkedIn stays restricted until 2026-12-05 11:37 AM EST. Do not sign in, reconnect, or test scenario **1717130**.
- The plain Directory homepage still serves early HTML 1.1.71 without the groups link or an H1. Do not overwrite that live plugin.
- Make still has no native X app. Do not add TwitterShots, XTweetAPI, or another paid X connector. The MyMarky HTTP connection is **4910212** on team `375589`. Use that. `BrandDaddi` is the one X account, now connected in both BrandDad workspaces. Do not connect a second X account.
- Promotion stays off. At 23:25 ET both promotion queues were reachable and every prepared article was held with `calendar_cap_one_per_platform_day`. `promote` is false. Do not turn it on while MyMarky is `not_called` and LinkedIn is restricted. Revenue Intelligence, fulfillment, and Content Studio stay fail-closed. `bds_intel_adapter_effect_allowed()` returns false. Remote code scanning was not run. Do not treat this document as a security-scan pass.
