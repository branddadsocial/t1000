# BrandDad owner actions

Updated: 2026-11-30

This file lists only work that cannot be completed safely without the account owner, a provider, or a business decision. Technical implementation and testing should continue independently; do not ask the owner to perform routine development work.

## Required before full paid launch

### 1. Wait for StartHost and send us their reply

- Ticket: `898665003`.
- Needed answer: database/PHP-worker latency, full OPcache/interned-string buffers, dynamic page cache, intermittent zero-byte responses/database errors, and Scheduled Tasks restriction.
- The Directory SEO worker is already paused and the site remained slow, so SEO is not the root cause.
- Do **not** buy another scan, create another cron runner, or weaken StackProtect.
- When StartHost replies, paste the complete reply into Codex. We will handle the technical response.

### 2. Ask FormWise one exact question

Send this to FormWise support:

> Our organization API page says keys are org-wide and one key works across every endpoint and portal. The key-creation form only offers a name and knowledgebase restriction. How can we create two least-privilege organization credentials: (1) execution only for `agents:execute`, `flows:execute`, and `apps:execute`; and (2) provisioning only for `end_users:read` and `end_users:write`? Please provide the supported UI or API method for our current plan. We do not want to use a broad edit-capable or personal key in WordPress.

- Do **not** paste any API key into chat, email, screenshots, or Git.
- Do **not** revoke the existing working key until the replacement is installed and tested with rollback.
- Paste FormWise's answer into Codex; we will handle the server configuration.

### 3. Approve one isolated Stripe test when requested

- This must use the isolated staging site and Stripe test mode, never a live card charge.
- The test must prove: purchase, provisioning, one AI result, usage deduction, renewal simulation, failed payment, refund, cancellation, and billing portal.
- Your only job will be to sign in to Stripe if prompted and confirm the test-mode connection. Codex handles the test data and verification.
- Do **not** switch the production Social store into test mode.

### 4. Authorize Google Search Console and WarpIndex when prompted

- Select the Google account that owns BrandDad's domains.
- Verify or select the existing domain properties for `branddad.social` and `directory.branddad.social`.
- Choose the existing WarpIndex account/subscription; do not create a duplicate account or purchase another tier.
- Codex will configure the SEO adapters after authorization.

### 5. Provide a safe Directory staging copy

- StartHost should clone the Directory WordPress install to an isolated staging hostname/database.
- Staging must disable live email, live payments, public indexing, and recurring production jobs.
- This is required to test Smart Profiles, QR/vCards, free RSVP, external ticket links, the NFC software route, and central controls without adding more load to the unstable live Directory.
- Do not install these candidates directly on production merely to test them; their code is already locally verified and covered by the final zero-error Rafter revision.

## Decision needed only before native paid event tickets

External ticket links and the free RSVP foundation do not require this business decision. Native paid tickets do.

Recommended starting policy for approval:

- Organizers connect their own Stripe account through Stripe Connect.
- BrandDad charges a clearly disclosed platform fee in addition to Stripe processing fees.
- Organizer payouts wait until the configured risk window.
- Refund responsibility, disputes, cancelled events, taxes, supported countries, and private attendee-data retention are written into the organizer terms before activation.

Confirm the policy and fee only when native paid ticket sales become the next launch item. Do not activate paid ticketing before Stripe Connect test onboarding and webhook reconciliation pass.

## Not required from the owner now

- No additional Rafter scan purchase is needed for the five final Directory candidates; their exact bytes are already covered by final zero-error commit `e2b669009d546c0b602ce2814293c03e8918b8bf`.
- No Make repair is needed for the eight approved active lanes; all have real successful runtime evidence and zero stored incomplete runs.
- No new FormWise agent, flow, app, or portal needs to be created for the verified Website Improvement Planner execution.
- Do not touch JustAnotherPanel; it is outside the current launch work and remains unchanged.
- AI Video remains intentionally deferred.
- BrandDad.co and HostTech remain intentionally paused.
