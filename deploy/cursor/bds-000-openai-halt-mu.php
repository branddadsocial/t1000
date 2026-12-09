<?php
/**
 * Plugin Name: BrandDad OpenAI Paid Halt
 * Description: Fail-closed halt of paid OpenAI production and Make blogging until billing is confirmed. Loads first.
 * Version: 0.1.0
 * Author: BrandDad Social
 *
 * Secure design:
 * - Identity: none. Booleans only.
 * - AuthN/AuthZ: existing spend-guard and execution MUs keep capability, HMAC, and host gates.
 * - Secrets: none. Does not define OpenAI, FormWise, Make, or Stripe keys.
 * - Payments: does not purchase credits or enable auto-recharge.
 * - Resume: paid production stays off until an owner defines BDS_OPENAI_PAID_PRODUCTION true after balance is confirmed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'BDS_OPENAI_PAID_PRODUCTION' ) ) {
	define( 'BDS_OPENAI_PAID_PRODUCTION', false );
}

if ( ! defined( 'BDS_OPENAI_MAKE_BLOG_ENABLED' ) ) {
	define( 'BDS_OPENAI_MAKE_BLOG_ENABLED', false );
}

if ( ! defined( 'BDS_EVENT_DISCOVERY_PUBLISH' ) ) {
	define( 'BDS_EVENT_DISCOVERY_PUBLISH', false );
}
