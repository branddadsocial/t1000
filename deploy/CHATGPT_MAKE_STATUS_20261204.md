# Make prerequisites measured 2026-12-04

ChatGPT configures Make. This file is the website and account status measured that afternoon. No Make scenario was edited. No social post, direct message, Stripe charge, or FormWise run was started. Credentials stay in the existing Make keychain and in gitignored `deploy/_secrets/`. This file has no passwords, private keys, or API secrets.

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
| WhatsApp / DMChamp | `BDS Incoming` is active. Instagram, Messenger, and website chat are connected. WhatsApp Business API and WhatsApp Web are not. | Website `POST /notify` is the gate. It returns `send: false` and does not call DMChamp. | Owner must approve WhatsApp on https://app.dmchamp.com/ under the existing agent's channels. Do not send a message. After a later authorized send is accepted, call `notify` again with `record_sent: true`. |
| MyMarky | Existing API connection can read both workspaces. Social workspace `a307b026-fcd9-4a33-ae73-ba5c0e994416`. Directory workspace `0bfcc751-a675-4e91-90a5-fa6a594ad52e`. Timezone `America/Cancun`. | Reuse it. API base `https://api.mymarky.ai/api`. Header `Marky-Version: 2026-11-03`. Limit 100 requests per minute per organization. | Read the queue before creating anything. One company post per brand, per platform, per day. WordPress does not call MyMarky. |
| FormWise | Organization `branddad-social`. Business Essentials is $29.99 per month after 7 days. The trial is not free. The key is installed. Customer execution is off. | Do not run a flow. | `/fulfillment` must show execution and the usage meter enabled before any customer call. That has not been turned on. |
| WarpIndex | Sign-in wall only. No workspace was verified. | None. | Do not buy a plan or create a second account. |
| Ranklytics | No authorized session. | None. | Leave it external. |
| Partnero | Existing 30 percent recurring referral on eligible paid Directory subscriptions. The website `?ref=` bridge is already deployed. | Do not create a second affiliate program. | A free listing does not pay a commission. |
| Google Search Console | Connection **4908551**. Properties are the URL prefixes for both sites. Social sitemap in use is `https://branddad.social/bds-sitemap.xml`. | Reuse 4908551. | Do not submit `/wp-sitemap.xml`. `GET /seo` keeps `rankings` null. |
| LinkedIn | Restricted until 2026-12-05 11:37 AM EST. Scenario **1717130** stays as it is. | Do not sign in, reconnect, or test. | The one Directory calendar item that had pointed at LinkedIn was already limited to Facebook and Instagram. Leave it unpublished. |

## Customer execution

Content Studio, FormWise customer flows, usage metering, and Stripe charges stay off. `/fulfillment` and intelligence status both confirm that. Do not enable them to test a scenario. Do not create a real charge.

## Still blocked

- StartHost SSH for package `2c1c765a6dd36152` is still denied. Ticket **898985000** is the open request. Do not file a second ticket. File-manager deploy remains the path until SSH answers.
- DMChamp WhatsApp needs the account owner on the channel approval screen.
- LinkedIn stays restricted until the time above.
- Threads, Reddit, TikTok, Pinterest, Medium, WarpIndex, and Ranklytics are not authorized for this workflow.
- The plain Directory homepage can still serve the early HTML cache without the WhatsApp groups link. The groups catalog itself is live at `/all-listings/?directory_type=whatsapp-groups` with 124 groups. Do not overwrite the live early-HTML plugin to force the link.
- Remote code scanning was not run. Do not treat this document as a security-scan pass.
