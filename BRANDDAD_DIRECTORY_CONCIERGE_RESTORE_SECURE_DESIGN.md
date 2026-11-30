# Directory Concierge restore secure design

Prepared: 2026-11-30

## Verified defect and goal

The live Directory launcher opens the existing `#bdd-ai-dialog`, but its one iframe remains blank: it has no `src`, an empty document, and no content after five seconds. Read-only source inspection shows the existing Directory presentation renders the Concierge with `about:blank` plus a deferred `data-src`; no corresponding activation behavior was found.

The repair must load the already-published `BrandDad Directory Concierge` inside that one existing floating dialog. It must not create another launcher, dialog, assistant identity, account, API endpoint, payment path, customer record, or provider execution backend.

## Authoritative provider evidence

The connected FormWise organization reports agent `e056a8ed-047d-41b4-99cb-5214651a5f46`, `BrandDad Directory Concierge`, as published. Its current share-link response permits embedding on `https://directory.branddad.social`. BrandDad's existing origin-restricted one-Agent Directory Concierge Suite is the stronger embed boundary and returns HTTP 200 with the title `BrandDad Directory Concierge` at:

`https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1`

The code pins that exact HTTPS Suite URL. It does not substitute the weaker direct-Agent link, the public `builder.formwise.ai` URL, a visitor value, a WordPress option, a query parameter, or a discovered redirect.

## Data flow and trust boundaries

`Visitor browser -> StartHost/WAF -> Directory WordPress -> fixed additive markup/script -> ai.branddad.social published Concierge`

- WordPress emits only CSS and a small activation script on the configured Directory host.
- The visitor opens an already-rendered dialog.
- The script locates the existing dialog's single deferred iframe and sets its `src` to the fixed white-label URL once.
- Conversation behavior, privacy, and execution remain inside the already-published FormWise agent. The repair receives, stores, logs, forwards, or transforms no conversation data.

Trust boundaries are browser-to-Directory and browser-to-the fixed white-label FormWise host. There is no server-to-provider request, credential, token, cookie bridge, REST route, webhook, database write, or filesystem operation.

## Deployment decisions

- Exact configured host allowlist: `directory.branddad.social` and `www.directory.branddad.social` only. Request `Host` is not trusted.
- Fixed egress destination: one literal `https://ai.branddad.social/tools/...` URL.
- Existing dialog/iframe only: no new button, floating control, modal, or second iframe.
- Minimal browser permission: `clipboard-write` only. Camera and microphone permissions from the provider's generic example are intentionally not granted.
- Strict referrer policy and a sandbox limited to forms, scripts, same-origin behavior inside the embedded app, and sandboxed provider-initiated popups. Popup sandbox escape is not granted.
- Bounded repair: one click listener, one dialog attribute observer, and one 12-second observer cutoff. The exact iframe is loaded once.
- Feature behavior fails closed: if the exact dialog or iframe is missing, the script does nothing instead of adding a new surface.
- Deployment remains blocked until the exact final Rafter scan and Directory staging/mobile acceptance. Rollback is exact-file removal.

## STRIDE findings

- **Spoofing:** no caller-selected endpoint or identity exists; configured WordPress host plus literal Suite URL define both sides.
- **Tampering:** the repair overwrites any stale deferred source with the reviewed white-label URL and never evaluates HTML or remote instructions.
- **Repudiation:** the plugin version marker and checksum identify the deployed repair; it performs no customer action that requires a business audit record.
- **Information disclosure:** no secret, account data, listing data, URL parameter, conversation, or provider credential enters the repair. Referrer policy is strict and the public privacy notice remains visible.
- **Denial of service:** the bounded observer disconnects after 12 seconds and the iframe is not recreated or reloaded after it reaches the fixed source.
- **Elevation of privilege:** there is no authentication, capability, role, nonce, write route, cookie manipulation, or administrative action.

## Abuse case and residual risks

Use case: open the Directory Concierge. Abuse twin: repeatedly toggle the launcher to force repeated third-party loads. Mitigation: exact-source equality makes later activations no-ops.

Residual risks accepted only for staging evaluation:

- The third-party embedded application can change independently; staging must prove the published Directory identity, white-label presentation, content, mobile fit, and provider-origin behavior.
- `allow-same-origin` is required for the embedded application and is therefore paired with a fixed provider URL and no Directory cookie bridge.
- The repair cannot fix a provider outage; failure remains visible as an unavailable/blank assistant and must not silently fall back to a different agent.

## Acceptance gates

1. Exact host/URL/single-frame contract tests and PHP syntax pass.
2. Final standard Rafter scan passes on the frozen revision.
3. Directory staging proves one launcher, one dialog, one iframe, fixed source, correct Directory-only identity, no provider branding, no duplicate assistant, and no extra browser permissions.
4. Desktop plus 320/375/390/430 mobile checks prove open/close, keyboard focus, readable contrast, no clipping/overflow, and the privacy notice.
5. Network inspection proves no unexpected third-party origin and rollback restores the prior state.
