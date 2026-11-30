# BrandDad Video Editor Projects — Secure Design

Status: private metadata/timeline foundation; no upload, renderer, auto-clip provider, or publisher is operational.

## Data flow and trust boundaries

`Customer browser -> WordPress REST cookie/nonce -> project API -> private WordPress project record`

Future media references cross a second boundary:

`Project API -> separately reviewed asset-authorization adapter -> customer-owned media record`

This core does not fetch URLs, read filesystem paths, accept file bytes, call a renderer, or publish externally.

## Identity and authorization

- Humans use the existing WordPress server session. No JWT, password, OAuth, or new session system is introduced.
- Routes require authentication. Domain lookup always scopes the opaque project reference to `post_author = current user` and returns the same 404 for missing/foreign records.
- Project references use 192 random bits and are not management secrets; ownership checks remain mandatory.
- Media references are accepted only when a server adapter returns literal `true` for the current user and asset. The request cannot provide an owner or tenant ID.

## Stored data and retention

- Customer content: project title, aspect ratio, scenes, captions, and audio edit instructions.
- Identifiers: opaque project, scene, and media references.
- Audit/control: revision and update timestamp.
- No credentials, provider responses, payment data, customer contact data, filesystem paths, signed URLs, or raw media bytes.
- Records persist until the owner confirms deletion. Deletion removes only the project metadata; asset deletion remains the asset service's responsibility.
- Logs and control-plane aggregates must not include timeline content.

## Input model

- JSON only, maximum 64 KB, with unknown top-level and nested fields rejected.
- Title maximum 120 characters.
- Aspect ratio fixed to `9:16`, `1:1`, or `16:9`; total duration maximum 10 minutes.
- At most 40 scenes, 200 captions, and 10 audio tracks.
- Every time value is an integer in a bounded timeline and start must be less than end.
- Scene/caption/audio types and transitions are fixed server allowlists.
- Text is plain text and length bounded. Colors are anchored six-digit hex values.
- Asset references are opaque anchored identifiers and require server authorization. No URL or path field exists.

## API behavior

- Create requires a 16–64 character idempotency key HMAC-bound to the authenticated user and normalized project body under a stale-safe lock.
- Updates require an optimistic revision and a project-level lock with an inside-lock revision recheck.
- Lists are owner scoped, capped at 20 per page, and page-capped.
- Owner responses are private, no-store, and noindex.
- Delete requires exact confirmation and deletes only the owner-scoped project.
- No bulk update, share, public view, render, export, upload, or publish endpoint exists in this revision.

## STRIDE/abuse review

- Spoofing/BOLA: existing session plus author-scoped lookup; foreign references return 404.
- Tampering: explicit allowlists, unknown-field rejection, revision conflicts, locks, and normalized storage.
- Repudiation: project revision/update timestamp; high-value rendering/publishing will need separate append-only execution audit.
- Information disclosure: private post type, minimized owner responses, no-store/noindex, no raw asset/provider data.
- Denial of service: body/array/text/time/page caps; no media decoding or network call.
- Elevation: owner/author are server-derived; client cannot set roles, author, provider, path, URL, price, or execution state.

Abuse twins:

- Create project -> attacker retries thousands of times: idempotency plus future edge/user rate limits; per-user quota remains a hosted activation requirement.
- Edit timeline -> attacker stores oversized/deep JSON: strict 64 KB and fixed shallow schemas with count/length limits.
- Reference media -> attacker guesses another customer's asset: adapter must confirm current-user ownership for every reference.
- Delete project -> attacker deletes another project: owner-scoped lookup, exact confirmation, and lock.

## Residual risks and release gates

- WordPress database compromise can expose project text; this shared-host risk is accepted for the metadata-only foundation and requires normal backup/access controls.
- Per-user rate limiting and storage quotas require hosted infrastructure evidence before activation.
- Media upload, asset storage, malware scanning, signed delivery, rendering, auto-clip, and publishing each need separate secure designs and provider acceptance.
- Final release still requires the frozen standard Rafter scan plus hosted owner A/B, nonce, idempotency, conflict, size/depth, asset-authorization, deletion, quota, mobile, and rollback tests.
