# Production adapter — decided before code

Branch: `cursor/intelligence-production-20261203` from `e3a8c908`.
Codex fulfillment, revenue, and content-studio branches are not edited.

## What this adapter does

It loads the reviewed core unchanged and exposes read-only decisions to the existing editorial application password. It does not publish, send, charge, call FormWise, call MyMarky, or sign in to LinkedIn.

## Secure design

### Authentication and authorization

- Humans who are already WordPress administrators may pass only when `manage_options` is true. No new password store and no new session.
- Make uses the existing editorial application password through `bds_ed_permission()`. Missing credentials are a 401. There is no anonymous allow.
- Make is a service principal for this site install. It is not a customer and cannot choose a tenant.
- Tenant is the current site host: `branddad.social` or `directory.branddad.social`. A request body `tenant_id`, role, price, entitlement, or ownership flag is rejected.
- Social and Directory stay separate databases. This adapter does not query the other site.
- No JWT, no new OAuth client, no `alg: none`.

### API

- Namespace `bds-intelligence/v1`. Methods are explicit. `Cache-Control: no-store`.
- `POST /editorial-check` and `GET /events` are read-only. They do not write posts, options, or customer records.
- Unknown JSON fields are rejected. Client profile, price, and tenant fields are not accepted.
- History is limited to 30 public posts and 20 events. Body text fields are bounded by the core.
- Rate limit is 30 authenticated calls per user per hour. The window does not extend when the limit is already open.
- Not-found and not-allowed stay separate only for authentication versus a disabled effect. Event rows from another site are not returned.
- No inbound webhook and no outbound webhook in this version. Billing provisioning stays on the Codex fulfillment branch so two plugins cannot grant the same entitlement.

### Ingestion

- JSON only, through WordPress `get_json_params()`. No `unserialize`, no YAML, no remote URL fetch, no file upload.
- Review dimensions must be the eight named scores. Extra dimension names are rejected before the core sees them.
- Model output is not rendered. This adapter does not store prompts or model text.

### Deployment

- Files live in `mu-plugins` and a private subdirectory WordPress does not auto-load.
- The core file is copied verbatim. The adapter is the only new entry point.
- All six intelligence flags are hard-off in code. An option cannot enable sending, charging, FormWise, or customer execution.
- The existing publisher is not edited and is not hooked. Automatic article publication remains the current editorial gate.
- Rollback is deleting `bds-intelligence-adapter-mu.php`. No tables are created, so there is nothing to drop.

### Threat model

- Spoofing: a caller cannot supply the tenant. Auth is the existing application password or an administrator session.
- Tampering: checkout price and URL are not accepted from the client. This version does not run the conversion or billing action.
- Repudiation: responses include a server-generated request id and no secrets. No customer message is stored.
- Information disclosure: drafts, contact fields, tokens, and prompt contracts are not in the response.
- Denial of service: list caps, field caps, and the hourly limit.
- Elevation: hard-off effects ignore options and request fields. LinkedIn is not contacted.

## Acceptance mapping

- Flags off leaves the current publisher, catalog, and checkout behavior in place.
- A fourth Social article in the same Cancun week and a second Directory article on the same Cancun day are holds inside `editorial-check` only.
- Cancelled and expired events are holds. `promote` and `generate` stay false.
- Social send, customer execution, and FormWise stay false even if a caller asks for them.
