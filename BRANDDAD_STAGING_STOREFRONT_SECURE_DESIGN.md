# BrandDad staging storefront administrator access — secure design

Status: design gate complete; staged implementation is not deployed or production-verified.

## Purpose and boundary

WooCommerce Coming Soon currently prevents a safe browser acceptance of the isolated Social staging cart and checkout. The repair must let an already authenticated staging administrator or WooCommerce manager view the storefront without making staging public and without changing the stored WooCommerce visibility options.

- Exact canonical host: `staging-branddad-social.stackstaging.com`, derived from configured `home_url()`, never the caller-controlled Host header.
- Human identity: existing WordPress cookie session only.
- Authorization: `is_user_logged_in()` plus `current_user_can( 'manage_woocommerce' )` or `current_user_can( 'manage_options' )`.
- Anonymous visitors, ordinary customers, wrong hosts, production, REST acceptance requests, and logged-out browsers remain unchanged.
- No query token, shared secret, bypass cookie, public REST route, form, database write, option update, payment call, order, customer, or email is introduced.

## Request behavior

The MU helper registers only the two standard WordPress `pre_option_*` filters used to read WooCommerce storefront visibility. For an authorized user on the exact canonical staging host, the in-memory value is `no` for the current request. All other callers receive the unmodified pre-option value. Because no stored option is changed, logout immediately restores normal Coming Soon behavior.

## STRIDE and abuse cases

- **Spoofing/elevation:** an attacker spoofs `Host` or appends a query token. Control: configured `home_url()` exact match, no token input, and WordPress capability check.
- **Tampering:** a test permanently makes staging public. Control: request-local filters only; no `update_option`, settings form, or write handler.
- **Repudiation:** no state changes occur. Existing WordPress login/audit controls remain authoritative.
- **Information disclosure:** an ordinary account sees the test catalog. Control: WooCommerce or administrator capability is mandatory; anonymous and customer roles remain in Coming Soon.
- **Denial of service:** two constant-time option filters perform no network, file, database write, or loop.
- **Production escape:** helper runs on the temporary Stackstaging canonical host only and returns the original value everywhere else.

## Verification and deployment

Before deployment: PHP lint, focused behavior test, complete repository regression, diff check, local secret scan, manual Rafter/OWASP review, and the final standard Rafter release scan. After rollback-safe staging upload, verify in separate clean sessions: anonymous Coming Soon, customer Coming Soon, administrator cart, administrator checkout, logout restoration, no option change, no order/payment creation, and mobile layout. Never install this helper on production.
