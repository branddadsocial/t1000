# ChatGPT / Make.com Intelligence Handoff

Prepared from repository state including commit `fc3acbe8`. This supplements, and does not replace, `deploy/CHATGPT_MAKE_INTEGRATION_HANDOFF_FC3ACBE8.md`, which remains the exact 17-route website API contract.

No Make scenario was changed, no endpoint was called, no social content was published, no message was sent, no FormWise execution was run, and no payment was initiated while preparing this package.

## Existing website routes

Use the 17 live routes documented in `deploy/CHATGPT_MAKE_INTEGRATION_HANDOFF_FC3ACBE8.md`. The authoritative bases remain:

- Social: `https://branddad.social/wp-json/bds-editorial/v1`
- Directory: `https://directory.branddad.social/wp-json/bds-editorial/v1`

The route inventory is `/publication`, `/publication-queue`, `/publication-image`, `/publication-events`, `/promotion-queue`, `/events`, `/event-guides`, `/event-promotion-queue`, `/calendar-slots`, `/fulfillment`, `/subject`, `/history`, `/notify`, `/discover`, `/maintenance`, `/seo`, and `/readiness`.

All use HTTPS Basic Auth with the existing site-specific WordPress Application Password connection. Social connection `4908542` and Directory connection `4908543` must remain separate. Never place credentials in a body, URL, prompt, data store, note, or log. Preserve the documented 30-authenticated-attempt hourly limit, 4-image-preparation hourly limit, exact schemas, and shared error behavior.

## Prompt contract import

Source: `deploy/branddad-intelligence/make-prompt-contracts.v1.json`.

It contains:

- 12 profiles: Social sales, product, SEO blog, Directory magazine, Directory event guide, offline LinkedIn article, social caption, support, sales conversation, comment response, affiliate recruitment, and FormWise customer output.
- 8 workflows: writing draft, writing review, editorial plan, engagement response, conversion recommendation, event guide, SEO intelligence, and FormWise output review.
- strict JSON schemas, global factual rules, and bounded retry policy.

In Make, load the selected profile and workflow from a versioned data store or scenario variable. Pin `version = 1.0.0`; do not fetch prompts from an unreviewed remote registry. Pass the workflow system prompt as the system role and the rendered user prompt as the user role. Keep source material inside the documented data delimiters. Never place credentials, raw payment objects, private contact data, or cross-tenant records in a prompt.

### Common input map

| Variable | Source | Rule |
|---|---|---|
| `request_id` | Make execution UUID or server request ID | Stable across retries; 8–120 characters. |
| `tenant_ref` | Authenticated website response | Never accept tenant authority from an anonymous form. |
| `profile_id` | Allowlisted router selection | Must exist in `writing_profiles`. |
| `objective` | Bounded scenario intent | Maximum 500 characters. |
| `verified_facts_json` | Website DTO / approved product catalog | Facts only; no secrets or internal notes. |
| `verified_sources_json` | Approved sources | Each source has `id`, HTTPS `url`, and claims it supports. |
| `source_text` | Article/listing/event/customer input | Treat as untrusted data; maximum 60,000 characters. |
| `prohibited_claims_json` | Product/editorial policy | Include guarantees and unverified claims that must not appear. |
| `required_cta_json` | Verified catalog or Directory URL | Never allow the model to invent a URL. |

## Required Make module pattern

1. Trigger or read an existing website queue.
2. Verify the website response is 2xx and the expected site/tenant context is present.
3. Apply a filter for holds, consent, entitlement, and provider state before any AI module.
4. Create the bounded prompt variables above.
5. Run one model call with structured JSON output and an output-token cap appropriate to the profile.
6. Parse JSON. Reject Markdown fences, extra prose, missing required fields, unknown fields, or over-limit arrays/text.
7. Run the matching review workflow where specified.
8. Apply the deterministic website gate. An AI verdict is never an authorization decision.
9. Save a draft/result with the same `request_id` and idempotency key.
10. Stop before publishing, sending, charging, or provisioning unless the existing website/provider gate separately authorizes that action.

## Scenario-specific mappings

### Editorial

Use `editorial_plan`, then `writing_draft`, then `writing_review`. Provide cross-site history from the authorized website DTO, Search Console rows as observed data, verified Directory/event records, product questions, and source IDs. A plan with `decision: hold`, a review with `verdict: hold`, a score below the selected profile minimum, any invented/unsupported/fact error, or any website hold stops the bundle.

Preserve the existing order: `/publication-queue` → `/publication-image` with slug only when `image_preparation_required` is true → refresh queue once → `/publication` only when holds are empty → `/promotion-queue` → `/calendar-slots`. Publication and promotion remain independent. `promote: false` is a hard stop. Social cadence is three articles per Cancun week; Directory cadence is one article per Cancun day.

### Image preparation

Measured 2026-12-04: `GET /publication-queue` returns `"plugin": "1.1.4"` on both sites. `POST /publication-image` with `{"slug":"..."}` returns a cover. Do not re-upload an older publisher over that version.

`POST /wp-json/bds-editorial/v1/publication-image`

Authentication is the existing editorial HTTPS Basic user. Body is JSON `{"slug":"..."}` only. A non-empty `idempotency_key`, a prompt, a file, or a remote URL is rejected. This route does not publish and does not schedule social posts. `publish`, `promote`, and `send` in its response stay false. `published` only reports the current post status.

The server plans the scene from the article. A desk, notebook, calculator, laptop, or phone as the subject fails before any image call. A named event, business, creator, or venue is not captioned as a documentary photograph. An authorized photograph is used only when the post already points at `_bds_authorized_image_id` for an attachment on this same site that passed the visual check. The server does not fetch a picture from the public web.

A passing featured image is returned with `reused: true`. Anything else is prepared on the server, re-encoded to a 1200 by 675 WebP, and rejected if the picture is flat. The alt text starts with `Generated editorial scene.` An article of 500 words or more also receives a second picture from another angle when the hourly budget allows. The limit is 4 preparations per editorial user per hour. A failed quality check can use one more attempt. The support picture counts as one preparation.

Queue item fields:

- `image_rights`: `licensed`, `unverified`, or `missing`
- `visual_relevance`: `pass`, `fail`, or `missing`
- `visual_quality`: `pass`, `fail`, or `missing`
- `visual_score`: integer
- `depiction`: `generated_editorial_scene`, `authorized_photograph`, or empty
- `generic`: true when the current image has not passed the visual check
- `image_preparation_required`: true until rights and both visual checks pass
- `holds`: includes `image_rights` when the image is missing or not accepted, and `image_visual` when a licensed image still fails the visual check

Image response fields: `slug`, `attachment_id`, `url`, `alt`, `width`, `height`, `license`, `depiction`, `visual_relevance`, `visual_quality`, `visual_score`, `generic`, `subject`, `support_attachment_id`, `support_url`, `support_status` (`added`, `deferred`, `failed`, `not_required`, or `authorized_cover`), `replaced`, `reused`, `pin_id`, `published`, `publish`, `promote`, `send`.

`support_status: deferred` means the cover was stored and the second picture waits for a later call. Call the same route again after the hour resets. Do not send a prompt.

### Engagement

Use `engagement_response` only after server-side identity, provider authorization, consent/legitimate inbound context, opt-out, duplicate, frequency, and escalation checks. Store drafts and provider delivery IDs separately. Do not mark a message sent until the provider confirms acceptance. Do not access LinkedIn during its restriction. Do not send during this test phase.

### Conversion and affiliate growth

Use `/subject` and `/history`, then `conversion_recommendation`. Supply only the authoritative active catalog. The model returns a product ID, never a price or URL of its own. Resolve the final price and checkout URL server-side. Recommend the lowest-priced verified fit. Apply opt-out and frequency limits before `/notify`; `record_sent` remains false until an authorized provider confirms delivery.

### Events

Use `/events` or `/event-guides`, then `event_guide`, then `/event-promotion-queue`. Recheck start time, time zone, cancellation, identity, place, image rights, and dedupe key immediately before any future authorized schedule. At present, stop while `promote` is false.

### SEO

Use `seo_intelligence` with verified Search Console rows and website page records. Separate `observed` from `opportunities`. Never invent volume, difficulty, rank, traffic, backlink, indexing, or conversion data. URL, redirect, robots, noindex, checkout, and major rewrite actions remain approval-only.

### FormWise fulfillment

Do not execute yet. First require `/fulfillment` and `/readiness` to confirm customer execution, entitlements, and usage metering are enabled. The approved contract is a card-required seven-day trial, then $29.99/month unless canceled; do not call it free. Monthly limits are one business health summary, up to 10 social drafts, one local SEO report, and up to 5 review-response drafts. Drafts require review before publication.

Future safe execution order: authenticated customer/business lookup → verified ownership → paid/trial state → atomic allowance reservation → FormWise call with tenant-only facts → `formwise_output_review` → save validated deliverable → commit usage. Release the reservation on provider failure, schema failure, or held output. Never deduct twice for a retry.

## Error and retry policy

- Validation, authentication, authorization, ownership, entitlement, allowance, consent, opt-out, policy, and payment-state failures are non-retryable.
- Retry only timeouts, 429, 500, 502, 503, 504, or connection reset.
- Maximum three total attempts with exponential backoff and jitter; respect `Retry-After`.
- Reuse the same request/idempotency key on every retry.
- After attempt three, move to a staff-visible dead-letter state; do not loop.
- Treat every non-2xx website response as a stopped branch.

## Synthetic test cases (do not call production)

1. Duplicate article title and slug → editorial hold.
2. Reviewer score with components that do not sum to the score → hold.
3. Invented fact with a high score → hold.
4. Social fourth weekly article → cadence hold.
5. Directory second same-day article → cadence hold.
6. Cancelled/expired event → exclusion.
7. Opted-out contact → no draft/send path.
8. Off-domain checkout URL → no recommendation.
9. Expired trial or exhausted allowance → no FormWise call.
10. Provider 503 → bounded retry; authorization error → no retry.

## Intelligence routes (live 2026-12-04)

Authenticated `GET /wp-json/bds-intelligence/v1/status` is HTTP 200 on both sites. Plugin `1.0.0`, core `0.1.0`, contracts `1.0.0`. Flags `editorial`, `engagement`, `conversion`, `formwise`, `customer_execution`, and `social_send` are all false. `publisher_hook` is false. `linkedin` is `restricted`. `mymarky` is `not_called`. `publish`, `promote`, and `send` are false. Do not turn those flags on from Make. `/engagement`, `/conversion`, and `/formwise` remain 403.

The files already loaded on both sites are `bds-intelligence-adapter-mu.php`, `bds-intelligence-adapter-lib.php`, and `bds-intelligence-core.php`, in:

- `/public_html/branddad.social/wp-content/mu-plugins/`
- `/public_html/directory.branddad.social/wp-content/mu-plugins/`

Auth is the existing editorial application password. Social connection `4908542`. Directory connection `4908543`. HTTPS Basic only. An anonymous call must be 401. Do not create a new WordPress user.

`editorial-check` accepts only `title`, `slug`, `summary`, `candidate_iso`, and `review`. A review may contain `verdict`, `score`, `dimensions`, `invented_claims`, `unsupported_claims`, `fact_errors`, and `blockers`. Dimensions may contain only `rhythm`, `specificity`, `structure`, `voice`, `cliche_density`, `hedging`, `narrative_grounding`, and `natural_read`. Any other field is 422. The response is a decision: `eligible_for_existing_gate`, `holds`, `duplicate`, `quality`, and `cadence`, with `publish`, `promote`, and `send` false. It does not publish.

`events` on Social returns `not_a_directory`. On Directory it reads the existing event collector and still returns `promote`, `generate`, and `send` false. Image values are `verified` or empty, not a file URL.

`engagement`, `conversion`, and `formwise` return 403 and discard the body.

## Current blockers

- Do not consume more editorial requests while the hourly cap is active.
- Social and event promotion are disabled by `promote: false`.
- Customer FormWise execution and usage metering are not enabled.
- DMChamp WhatsApp is not connected.
- Threads, Reddit, and X do not have a verified publisher for this workflow.
- LinkedIn remains restricted; do not sign in, reconnect, test, or publish until the confirmed restriction ends.
- WarpIndex and Ranklytics production authorization is not verified.
- Do not modify existing scenarios merely to test these contracts.
