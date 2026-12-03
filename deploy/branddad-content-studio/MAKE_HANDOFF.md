# Make Handoff — Content Studio (Future, Disabled)

Do not modify existing Make scenarios for this package. The website remains the authority for identity, entitlement, rights, approval, dedupe, allowance, cost and job state.

## Future module sequence

Only after Cursor deploys and privately verifies the API:

1. `GET /wp-json/bds-content/v1/internal/content-studio/jobs/queue`
2. Route by the server-selected `workflow_id`; Make must not infer a workflow from customer text.
3. Run only the exact allowlisted provider module configured for that contract.
4. Validate provider output against the versioned website schema.
5. `POST /wp-json/bds-content/v1/internal/content-studio/jobs/{job}/result`
6. Stop. Do not schedule or publish.

## Connection

- One dedicated per-site service connection with only `execute_branddad_content_jobs`.
- Never reuse customer, editorial, administrator, Stripe, MyMarky or FormWise owner credentials.
- HTTPS only. Credential stored in Make's connection store, never mapped into payloads or logs.
- Website returns opaque references and a fixed provider contract; no arbitrary URL, account, path, prompt tool or platform target.

## Request to queue

Recommended module: HTTP `Make a request`.

- Method: `GET`
- URL: `https://branddad.social/wp-json/bds-content/v1/internal/content-studio/jobs/queue?limit=20`
- Authentication: dedicated service connection defined by Cursor.
- Parse response: yes.
- Do not loop faster than the website's retry guidance.

Expected item shape:

```json
{
  "job_id": "opaque",
  "attempt": 1,
  "workflow_id": "social_graphic",
  "contract_version": "1.0.0",
  "input_manifest": {},
  "output_schema": {},
  "cost_ceiling_microdollars": 350000,
  "callback_delivery_id": "opaque"
}
```

## Result callback

- Method: `POST`
- URL: `https://branddad.social/wp-json/bds-content/v1/internal/content-studio/jobs/{job_id}/result`
- Headers: service authentication, `Content-Type: application/json`, and a stable idempotency key per job+attempt+delivery.
- Maximum JSON body: 256 KB.

```json
{
  "attempt": 1,
  "state": "preview_ready",
  "output_manifest": {
    "assets": [{ "asset_id": "opaque", "checksum": "sha256" }]
  },
  "measured_usage": {},
  "provider_cost_microdollars": 120000,
  "quality_checks": {},
  "error_code": null,
  "delivery_id": "opaque"
}
```

The website must reject unknown fields, stale attempts, invalid transitions, unowned assets, costs above the reserved bound and replayed deliveries. A duplicate valid delivery returns the first settlement and does not charge or create another asset.

## Provider roles

- **FormWise:** briefs, scripts, structured copy, storyboards and quality notes. No file rendering or publishing. Do not run until the website job has a reserved execution and an approved flow version.
- **Image provider:** optional image generation/editing only after provider rights, data handling and cost are approved.
- **Video worker:** existing signed private worker/control plane; Make should not create a competing renderer.
- **MyMarky:** outside the generation flow. A separately approved asset may later create a `NEW` review draft after website approval/dedupe/calendar checks. Never publish during testing.
- **DMChamp:** not part of creative generation and must not receive content/customer data from this scenario.

## Failure behavior

- 401/403/tenant/rights/schema/cost failures: do not retry; report a stable terminal result.
- 429/timeout/temporary provider outage: retry with website-provided backoff and the same idempotency identity, maximum three attempts.
- Unknown error: hold for staff review.
- Never substitute another model/provider silently.
- Never send customer messages or create social posts from error branches.

## Current blockers

- Routes are contracts only, not live.
- No customer media storage/quarantine pipeline is approved.
- FormWise execution-to-BrandDad cost mapping is not measured.
- No image/voice/render provider is approved for live customer data.
- All generation and review-draft flags remain off.
