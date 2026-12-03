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

Image preparation is documented in MAKE_INTELLIGENCE_HANDOFF.md. POST /wp-json/bds-editorial/v1/publication-image with JSON {"slug":"..."} only. The local publisher is 1.1.3 and is not live until the file-manager upload. Do not call it for the new visual fields until GET /publication-queue returns plugin 1.1.3. The two URLs above still need that upload before their covers meet the photographic standard.

## Intelligence adapter

Checked 2026-12-03 16:18 ET. These routes are not live yet.

- Social `GET /wp-json/bds-intelligence/v1/status` returned HTTP 404 `rest_no_route`.
- SSH to `branddad.social@ssh.gb.stackcp.com` was denied. The three PHP files are ready in `deploy/mu-intelligence-1.0.0/` and still need the StartHost file manager for package `2c1c765a6dd36152`.
- Do not add a Make module for this namespace until a signed-in check returns plugin `1.0.0`.

Authentication, once the files are in each site's `wp-content/mu-plugins/` directory, is the existing editorial HTTPS Basic connection. Social stays connection `4908542`. Directory stays connection `4908543`. Use a separate connection per site. Never put the application password in a URL, body, prompt, or data store.

Routes:

- `GET /wp-json/bds-intelligence/v1/status`
- `POST /wp-json/bds-intelligence/v1/editorial-check`
- `GET /wp-json/bds-intelligence/v1/events`

`POST /engagement`, `/conversion`, and `/formwise` return 403. The decision fields `publish`, `promote`, and `send` stay false. This adapter does not publish, send, charge, or call a provider. Limit is 30 authenticated intelligence requests per user per hour, separate from the editorial counter.
