# BrandDad Creator Discovery — Secure Design

Status: implementation design for the Directory creator-profile foundation.

## Scope and trust boundaries

- Directorist `at_biz_dir` listings remain the authoritative business/creator records. This feature does not create another listing database.
- A signed-in WordPress user may configure a creator profile only when WordPress grants `edit_post` for the published listing.
- Public discovery reads only profiles whose owner explicitly enabled public discovery.
- Social proof is never accepted from creator-profile input. Public social metrics may enter the response only through `bds_social_public_metrics_for_listing()`, which already requires a verified connection and separate public consent.
- Featured status is read through a fail-closed entitlement filter. This feature does not create billing, placement, or entitlement records.

## Data classification

Public after explicit opt-in:

- Listing title, permalink, and existing featured image.
- Short creator bio.
- Allowlisted niches, languages, and collaboration types.
- Availability and optional starting price/currency.
- Owner-approved HTTPS portfolio links.
- Separately consented, official-API social metrics when available.

Private:

- WordPress account identity and listing ownership.
- Draft creator-profile settings before public discovery is enabled.
- Internal revision and update timestamps.

The profile does not collect passwords, API tokens, private contact details, legal names, payment details, audience exports, or self-reported social metrics.

## Controls

- Feature delivery defaults off until `BDS_CREATOR_DISCOVERY_ENABLED` is explicitly enabled.
- All owner routes require an authenticated WordPress session and native listing edit permission.
- Request bodies and all array counts are bounded. Enumerated fields use fixed server-side allowlists.
- Bio and text values are plain text with length caps. Portfolio links must be HTTPS, contain no credentials, and use ordinary public ports.
- Updates use an optimistic revision plus a short listing-level lock to prevent lost writes.
- Public search is GET-only, capped and paginated. Filter values are allowlisted; no raw SQL fragments are accepted.
- Public responses omit emails, telephone numbers, user IDs, author IDs, private metadata, tokens, and unpublished listings.
- Disabling discovery immediately removes the profile from public queries without deleting the owner's draft.
- Hard deletion requires an exact confirmation phrase and removes every creator-profile meta key.
- Featured placement fails closed unless another installed component explicitly confirms the listing entitlement.

## Abuse, moderation, and failure behavior

- Only published listings can become discoverable.
- Availability is descriptive, not a booking promise.
- Starting price is labeled as a starting point and is never used as a binding quote.
- Portfolio URLs are returned as links; the server does not fetch them, preventing SSRF.
- Empty/unavailable metrics are omitted, never represented as zero.
- Public discovery remains unavailable if the feature flag is off or Directorist is unavailable.
- Initial implementation does not add uploads, messaging, checkout, payout, or automated campaign delivery. Those require separate secure designs.

## Verification gates

- Static contract tests cover authorization, opt-in, input bounds, HTTPS validation, query bounds, data minimization, social-metric provenance, and deletion.
- PHP lint and the repository regression suite must pass.
- Rafter local secret detection must pass. The consolidated remote Rafter scan remains the final production gate after quota reset; no additional paid scan is authorized here.
