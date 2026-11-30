# StartHost request — public Directory blocked by StackProtect

Status: **SENT** through authenticated StartHost ticket `898665003` on 2026-11-30 at 02:04:28 (ticket time). The ticket read-back shows this exact message and is now **Awaiting Staff Reply**.

Subject: Public BrandDad Directory URLs return 401 Security Verification

Hello StartHost team,

Our public Directory at `https://directory.branddad.social/` is intended for anonymous visitors and search discovery. Independent unauthenticated checks on 2026-11-29/30 received:

- `HTTP/1.1 401 Unauthorized`
- `Server: cloudflare`
- `x-stackprotect-id: a3be1b19ff33ae80926be697aaa52d1a`
- `x-robots-tag: noindex, nofollow`
- HTML title `Security Verification`

The same challenge affected the homepage, `/all-categories/`, and a public restaurant-category request from the tested client. BrandDad Social on the same account returned HTTP 200.

Please review the StackProtect policy for `directory.branddad.social` and make normal anonymous GET/HEAD requests to public pages return the WordPress response instead of a blanket 401 verification page. We do not want WordPress admin, login, checkout, account, form, or abusive traffic protections disabled. A safe resolution would keep appropriate rate and bot protections while avoiding a challenge/noindex response for ordinary public browsing and legitimate search crawlers.

Please confirm:

1. Which StackProtect rule or threshold generated the supplied id.
2. Whether this is IP/reputation-specific or applies broadly to first-time visitors.
3. The safest domain/path policy that keeps sensitive routes protected while public Directory home, category, location, event, job, classified, and listing pages remain anonymously accessible and indexable.
4. How we can test the change from a clean mobile session without bypassing a browser security warning.

Please do not change billing, DNS, WordPress data, customer accounts, or the separate `branddad.social` site as part of this request.

Thank you,
Thaddeus / BrandDad
