# BrandDad files for ChatGPT

Upload this folder. Make scenario edits stay with ChatGPT. Do not post to social accounts while the posting hold is on.

Contracts version: 1.0.0

## Writing profiles
- writing-profiles/social_home_sales.md
- writing-profiles/social_product_page.md
- writing-profiles/social_seo_blog.md
- writing-profiles/directory_magazine.md
- writing-profiles/directory_event_guide.md
- writing-profiles/linkedin_article_offline.md
- writing-profiles/social_caption.md
- writing-profiles/customer_support.md
- writing-profiles/sales_conversation.md
- writing-profiles/comment_response.md
- writing-profiles/affiliate_recruitment.md
- writing-profiles/formwise_customer_output.md

## Workflows
- workflows/writing_draft.md
- workflows/writing_review.md
- workflows/editorial_plan.md
- workflows/engagement_response.md
- workflows/conversion_recommendation.md
- workflows/event_guide.md
- workflows/seo_intelligence.md
- workflows/formwise_output_review.md

## Website publication already live

- https://branddad.social/small-business-directory-listing-checklist-dec-2026/
- https://directory.branddad.social/directory-listing-checklist-before-a-small-business-goes-public/

Image preparation is live. `POST /wp-json/bds-editorial/v1/publication-image` with JSON `{"slug":"..."}` only. Measured 2026-12-04, `GET /publication-queue` returns plugin `1.1.4` on both sites. The checklist covers above already use the editorial photograph standard. See `deploy/CHATGPT_MAKE_STATUS_20261204.md`.

## Intelligence adapter

Measured 2026-12-04. Both sites return HTTP 200 for an authenticated `GET /wp-json/bds-intelligence/v1/status`: plugin `1.0.0`, core `0.1.0`, contracts `1.0.0`. Every flag is false, including `customer_execution` and `social_send`. `linkedin` is `restricted`. An anonymous call is 401. Do not call `/engagement`, `/conversion`, or `/formwise` expecting success. They stay 403. SSH to package `2c1c765a6dd36152` is still denied. Ticket `898985000` covers that. Do not upload these files again.

Authentication, once the files are in each site's `wp-content/mu-plugins/` directory, is the existing editorial HTTPS Basic connection. Social stays connection `4908542`. Directory stays connection `4908543`. Use a separate connection per site. Never put the application password in a URL, body, prompt, or data store.

Routes:

- `GET /wp-json/bds-intelligence/v1/status`
- `POST /wp-json/bds-intelligence/v1/editorial-check`
- `GET /wp-json/bds-intelligence/v1/events`

`POST /engagement`, `/conversion`, and `/formwise` return 403. The decision fields `publish`, `promote`, and `send` stay false. This adapter does not publish, send, charge, or call a provider. Limit is 30 authenticated intelligence requests per user per hour, separate from the editorial counter.
