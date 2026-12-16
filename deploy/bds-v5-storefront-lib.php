<?php
/**
 * Shared V5 Co/HostTech storefront helpers.
 * Not a plugin. Loaded by the Co and HostTech MU files.
 *
 * Does not overwrite catalog 0.4.0, launch 0.5.26, featured 0.2.54,
 * look-lock 0.1.49, menu chrome 1.0.21, revenue 0.2.60, or jap 0.3.2-hard.
 * Social and Directory hosts are a hard no-op.
 *
 * Secure design:
 * - AuthZ: HTTP_HOST allowlist after CRLF/port strip. Social/Directory never match.
 * - Render: fail-closed unless staging host or BDS_V5_STOREFRONT_STAGING === true.
 * - Output: HTML from sibling deploy/v5-storefronts files only. Realpath prefix check.
 * - Indexing: X-Robots-Tag noindex,nofollow unless BDS_V5_STOREFRONT_INDEX === true.
 * - Secrets: none. No checkout amounts trusted from the query string.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'BDS_V5_STOREFRONT_LIB' ) ) {
	define( 'BDS_V5_STOREFRONT_LIB', '0.1.4' );
}

function bds_v5_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', (string) $host );
	return is_string( $host ) ? $host : '';
}

function bds_v5_is_social_or_directory() {
	return in_array(
		bds_v5_host(),
		array(
			'branddad.social',
			'www.branddad.social',
			'directory.branddad.social',
			'www.directory.branddad.social',
			'go.branddad.social',
			'www.go.branddad.social',
			'staging.branddad.social',
		),
		true
	);
}

function bds_v5_is_co_host() {
	return in_array( bds_v5_host(), array( 'branddad.co', 'www.branddad.co', 'staging.branddad.co' ), true );
}

function bds_v5_is_hosttech_host() {
	return in_array( bds_v5_host(), array( 'hosttech.net', 'www.hosttech.net', 'staging.hosttech.net' ), true );
}

function bds_v5_is_staging_host() {
	return in_array( bds_v5_host(), array( 'staging.branddad.co', 'staging.hosttech.net' ), true );
}

function bds_v5_may_render() {
	if ( bds_v5_is_social_or_directory() ) {
		return false;
	}
	if ( bds_v5_is_staging_host() ) {
		return true;
	}
	if ( defined( 'BDS_V5_STOREFRONT_STAGING' ) && true === BDS_V5_STOREFRONT_STAGING ) {
		return bds_v5_is_co_host() || bds_v5_is_hosttech_host();
	}
	return false;
}

function bds_v5_noindex() {
	return ! ( defined( 'BDS_V5_STOREFRONT_INDEX' ) && true === BDS_V5_STOREFRONT_INDEX );
}

function bds_v5_root() {
	$dir = dirname( __FILE__ ) . '/v5-storefronts';
	$real = realpath( $dir );
	return false !== $real ? $real : '';
}

function bds_v5_read( $rel ) {
	$root = bds_v5_root();
	if ( '' === $root ) {
		return '';
	}
	$rel = str_replace( '\\', '/', (string) $rel );
	if ( '' === $rel || false !== strpos( $rel, '..' ) || 0 === strpos( $rel, '/' ) ) {
		return '';
	}
	if ( ! preg_match( '/^[a-z0-9][a-z0-9._\/-]*\.(html|css|js|svg)$/', $rel ) ) {
		return '';
	}
	$path = $root . '/' . $rel;
	$real = realpath( $path );
	if ( false === $real || 0 !== strpos( $real, $root . '/' ) || ! is_file( $real ) || is_link( $real ) ) {
		return '';
	}
	$buf = file_get_contents( $real );
	return is_string( $buf ) ? $buf : '';
}

function bds_v5_request_path() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$uri = preg_replace( '/[\r\n\x00\t].*/', '', $uri );
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	$path = is_string( $path ) ? strtolower( $path ) : '/';
	if ( '' === $path ) {
		$path = '/';
	}
	if ( '/' !== $path ) {
		$path = rtrim( $path, '/' ) . '/';
	}
	return $path;
}

function bds_v5_co_routes() {
	return array(
		'/'                      => array( 'file' => 'co/home.html', 'title' => 'Your next website. Built for you.', 'desc' => 'Launch a website for your business, or start a new online business. Eligible basic design is $0 with qualifying hosting; hosting and domain are paid separately.' ),
		'/websites/'             => array( 'file' => 'co/websites.html', 'title' => 'A website built around your business.', 'desc' => 'Hosted basic, standalone design, or custom development. Four standard pages on the qualifying hosted plan.' ),
		'/website-pricing/'      => array( 'file' => 'co/website-pricing.html', 'title' => 'Simple website pricing. No surprises.', 'desc' => 'Hosted basic, standalone, and custom website pricing with honest qualification terms.' ),
		'/pricing/'              => array( 'file' => 'co/website-pricing.html', 'title' => 'Simple website pricing. No surprises.', 'desc' => 'Hosted basic, standalone, and custom website pricing with honest qualification terms.' ),
		'/online-businesses/'    => array( 'file' => 'co/online-businesses.html', 'title' => 'Start an online business around a topic you love.', 'desc' => 'Niche websites with hosting and a content plan. Earnings are not guaranteed.' ),
		'/online-businesses/travel/'  => array( 'file' => 'co/niche.html', 'title' => 'Start a travel website', 'desc' => 'Travel niche website with an ongoing content plan. Checkout held until catalog verification.', 'h1' => 'Start a travel website', 'quota' => 'Standard plan is 30 articles/month when this SKU is approved. Domain separate.' ),
		'/online-businesses/coupons/' => array( 'file' => 'co/niche.html', 'title' => 'Start a coupons website', 'desc' => 'Coupons and deals website. Feed updates are separate from article quotas.', 'h1' => 'Start a coupons website', 'quota' => 'Standard plan is 30 articles/month. Authorized feeds only.' ),
		'/online-businesses/news/'    => array( 'file' => 'co/niche.html', 'title' => 'Start a news website', 'desc' => 'News website using the 90-article tier when approved, not the standard 30.', 'h1' => 'Start a news website', 'quota' => 'News uses 90 articles/month at the news tier, not the standard 30.' ),
		'/online-businesses/reviews/' => array( 'file' => 'co/niche.html', 'title' => 'Start a reviews website', 'desc' => 'Review and affiliate website. You own the monetization accounts.', 'h1' => 'Start a reviews website', 'quota' => 'Standard plan is 30 articles/month when approved.' ),
		'/online-businesses/blog/'    => array( 'file' => 'co/niche.html', 'title' => 'Start a topic blog', 'desc' => 'Topic blog with a labeled article quota. Earnings are not guaranteed.', 'h1' => 'Start a topic blog', 'quota' => 'Standard 30 articles/month, or a labeled 15-article entry tier if that SKU is approved.' ),
		'/custom-development/'   => array( 'file' => 'co/custom-development.html', 'title' => 'Need something more advanced?', 'desc' => 'Paid WordPress, WooCommerce, Shopify, or custom development. Shopify is always paid.' ),
		'/get-started/'          => array( 'file' => 'co/get-started.html', 'title' => "Let's find the right website for you.", 'desc' => 'Website brief. No charge on this form. Existing /get-started/ stays the canonical selector.' ),
		'/examples/'             => array( 'file' => 'co/examples.html', 'title' => 'Website examples', 'desc' => 'Design examples, not live client sites.' ),
		'/website-examples/'     => array( 'file' => 'co/examples.html', 'title' => 'Website examples', 'desc' => 'Design examples, not live client sites.' ),
		'/how-it-works/'         => array( 'file' => 'co/how-it-works.html', 'title' => 'How it works', 'desc' => 'From an idea to a live website. Review before launch.' ),
		'/help/'                 => array( 'file' => 'co/help.html', 'title' => 'Help', 'desc' => 'BrandDad.co help. Staging does not send production tickets.' ),
		'/cart/'                 => array( 'file' => 'co/cart.html', 'title' => 'Review your website order', 'desc' => 'Staging cart. No verified Co SKU is charged here.' ),
		'/account/'              => array( 'file' => 'co/account.html', 'title' => 'Your BrandDad dashboard', 'desc' => 'Common Hub. Does not start a charge.' ),
		'/my-account/'           => array( 'file' => 'co/account.html', 'title' => 'Your BrandDad dashboard', 'desc' => 'Common Hub. Does not start a charge.' ),
		'/privacy/'              => array( 'file' => 'co/legal.html', 'title' => 'Privacy', 'desc' => 'Staging legal placeholder. Approved contracts are not guessed.' ),
		'/terms/'                => array( 'file' => 'co/legal.html', 'title' => 'Terms', 'desc' => 'Staging legal placeholder. Approved contracts are not guessed.' ),
		'/refunds/'              => array( 'file' => 'co/legal.html', 'title' => 'Refunds and cancellation', 'desc' => 'Staging legal placeholder. Approved contracts are not guessed.' ),
	);
}

function bds_v5_ht_routes() {
	return array(
		'/'             => array( 'file' => 'hosttech/home.html', 'title' => 'Give your website a reliable home.', 'desc' => 'HostTech hosting and domains. Monthly from live product pages, yearly from the V5 owner map. Domain separate.' ),
		'/hosting/'     => array( 'file' => 'hosttech/hosting.html', 'title' => 'Web hosting for every stage of your website.', 'desc' => 'Starter, Growth, Business, and Pro. Monthly live product pages; yearly V5 owner-stated.' ),
		'/shopping/'    => array( 'file' => 'hosttech/hosting.html', 'title' => 'Web hosting for every stage of your website.', 'desc' => 'Starter, Growth, Business, and Pro. Monthly live product pages; yearly V5 owner-stated.' ),
		'/domains/'     => array( 'file' => 'hosttech/domains.html', 'title' => 'Find and manage your domain.', 'desc' => 'Domain search. Registrar results are not invented on staging.' ),
		'/migration/'   => array( 'file' => 'hosttech/migration.html', 'title' => 'Bring your website to HostTech.', 'desc' => 'Website migration review. Fees shown before you order. Not claimed free.' ),
		'/help/'        => array( 'file' => 'hosttech/help.html', 'title' => 'How can we help?', 'desc' => 'HostTech help. No false SLA.' ),
		'/cart/'        => array( 'file' => 'hosttech/cart.html', 'title' => 'Review your hosting order', 'desc' => 'Staging cart. Complete Order withheld until Woo checkout is authorized.' ),
		'/account/'     => array( 'file' => 'hosttech/account.html', 'title' => 'Your hosting and domains', 'desc' => 'Common Hub for hosting-only customers.' ),
		'/my-account/'  => array( 'file' => 'hosttech/account.html', 'title' => 'Your hosting and domains', 'desc' => 'Common Hub for hosting-only customers.' ),
		'/privacy/'     => array( 'file' => 'hosttech/legal.html', 'title' => 'Privacy', 'desc' => 'Staging legal placeholder.' ),
		'/terms/'       => array( 'file' => 'hosttech/legal.html', 'title' => 'Terms', 'desc' => 'Staging legal placeholder.' ),
		'/aup/'         => array( 'file' => 'hosttech/legal.html', 'title' => 'Acceptable use', 'desc' => 'Staging legal placeholder.' ),
		'/refunds/'     => array( 'file' => 'hosttech/legal.html', 'title' => 'Refunds and cancellation', 'desc' => 'Staging legal placeholder.' ),
	);
}

function bds_v5_esc( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

function bds_v5_co_nav() {
	return '<nav class="bds-v5-nav" aria-label="Primary">'
		. '<details><summary>Websites</summary><div class="bds-v5-menu">'
		. '<a href="/websites/">Get a Website</a>'
		. '<a href="/get-started/?path=improve">Website Redesign</a>'
		. '<a href="/custom-development/">Custom Development</a>'
		. '<a href="/website-pricing/">Website on Your Hosting</a>'
		. '</div></details>'
		. '<details><summary>Online Businesses</summary><div class="bds-v5-menu">'
		. '<a href="/online-businesses/">Browse Niches</a>'
		. '<a href="/how-it-works/">How It Works</a>'
		. '<a href="/online-businesses/#calculator">Monetization</a>'
		. '<a href="/examples/">Examples</a>'
		. '</div></details>'
		. '<a href="/examples/">Examples</a>'
		. '<a href="/website-pricing/">Pricing</a>'
		. '<a href="/help/">Help</a>'
		. '<div class="bds-v5-nav-end">'
		. '<a href="/account/">Account</a>'
		. '<a class="bds-v5-btn" href="/get-started/">Get Started</a>'
		. '</div></nav>';
}

function bds_v5_ht_nav() {
	return '<nav class="bds-v5-nav" aria-label="Primary">'
		. '<details><summary>Hosting</summary><div class="bds-v5-menu">'
		. '<a href="/hosting/">Shared/Web Hosting</a>'
		. '<a href="/hosting/">Compare Plans</a>'
		. '<a href="/migration/">Move a Website</a>'
		. '</div></details>'
		. '<a href="/domains/">Domains</a>'
		. '<a href="/help/">Help</a>'
		. '<div class="bds-v5-nav-end">'
		. '<a href="/account/">Account</a>'
		. '<a class="bds-v5-btn" href="/hosting/">Get Hosting</a>'
		. '</div></nav>';
}

function bds_v5_co_footer() {
	return '<footer class="bds-v5-footer">'
		. '<p><strong>Your Website. Your Business. Your Opportunity.</strong></p>'
		. '<nav aria-label="Footer">'
		. '<a href="/websites/">Websites</a>'
		. '<a href="/online-businesses/">Online businesses</a>'
		. '<a href="/examples/">Examples</a>'
		. '<a href="/website-pricing/">Pricing</a>'
		. '<a href="/help/">Help</a>'
		. '<a href="/account/">Account</a>'
		. '<a href="/privacy/">Privacy</a>'
		. '<a href="/terms/">Terms</a>'
		. '<a href="/refunds/">Refunds</a>'
		. '</nav>'
		. '<p>Family links to Social, Directory, and HostTech stay off this public footer until both storefronts are owner-approved. Staging is noindex.</p>'
		. '<p>© 2026 BrandDad</p>'
		. '</footer>';
}

function bds_v5_ht_footer() {
	return '<footer class="bds-v5-footer">'
		. '<p><strong>Reliable Hosting. Affordable Prices.</strong></p>'
		. '<nav aria-label="Footer">'
		. '<a href="/hosting/">Hosting</a>'
		. '<a href="/migration/">Migration</a>'
		. '<a href="/domains/">Domains</a>'
		. '<a href="/help/">Help</a>'
		. '<a href="/account/">Account</a>'
		. '<a href="/privacy/">Privacy</a>'
		. '<a href="/terms/">Terms</a>'
		. '<a href="/aup/">Acceptable use</a>'
		. '<a href="/refunds/">Refunds</a>'
		. '</nav>'
		. '<p>Need-a-website and Social/Directory promo panels stay hidden until the dual readiness gate. Staging is noindex.</p>'
		. '<p>© 2026 HostTech</p>'
		. '</footer>';
}

function bds_v5_logo_html( $is_co ) {
	$svg = $is_co ? bds_v5_read( 'logos/co-lockup.svg' ) : bds_v5_read( 'logos/hosttech-logo.svg' );
	return '<a class="bds-v5-logo" href="/">' . $svg . '</a>';
}

function bds_v5_document( $brand, $route, $body ) {
	$is_co   = 'co' === $brand;
	$title   = isset( $route['title'] ) ? $route['title'] : ( $is_co ? 'BrandDad.co' : 'HostTech' );
	$desc    = isset( $route['desc'] ) ? $route['desc'] : '';
	$css     = bds_v5_read( 'family.css' );
	$js      = bds_v5_read( 'family.js' );
	$robots  = bds_v5_noindex() ? 'noindex,nofollow' : 'index,follow,max-image-preview:large';
	$canon   = $is_co ? 'https://branddad.co' : 'https://hosttech.net';
	$theme   = $is_co ? '#001C44' : '#1E6BFF';
	$logo    = bds_v5_logo_html( $is_co );
	$nav     = $is_co ? bds_v5_co_nav() : bds_v5_ht_nav();
	$footer  = $is_co ? bds_v5_co_footer() : bds_v5_ht_footer();
	$banner  = bds_v5_read( 'partials/banner.html' );
	if ( isset( $route['h1'] ) ) {
		$body = str_replace( '>Start this website<', '>' . bds_v5_esc( $route['h1'] ) . '<', $body );
	}
	if ( isset( $route['quota'] ) ) {
		$body = preg_replace(
			'/<li data-niche-quota>[^<]*<\/li>/',
			'<li data-niche-quota>' . bds_v5_esc( $route['quota'] ) . '</li>',
			$body,
			1
		);
	}
	$html  = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
		. '<meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<title>' . bds_v5_esc( $title ) . '</title>'
		. '<meta name="description" content="' . bds_v5_esc( $desc ) . '">'
		. '<meta name="robots" content="' . bds_v5_esc( $robots ) . '">'
		. '<link rel="canonical" href="' . bds_v5_esc( $canon ) . '">'
		. '<meta name="theme-color" content="' . $theme . '">'
		. '<style id="bds-v5-family">' . $css . '</style>'
		. '</head><body class="bds-v5 bds-v5--' . ( $is_co ? 'co' : 'ht' ) . '">'
		. '<a class="bds-v5-skip" href="#main">Skip to content</a>'
		. $banner
		. '<header class="bds-v5-header">'
		. $logo
		. '<button type="button" class="bds-v5-burger" data-bds-burger aria-expanded="false" aria-label="Menu">Menu</button>'
		. $nav
		. '</header>'
		. '<main id="main" class="bds-v5-wrap">' . $body . '</main>'
		. $footer
		. '<script>' . $js . '</script>'
		. '</body></html>';
	return $html;
}

function bds_v5_should_skip_request() {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return true;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return true;
	}
	if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
		return true;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return true;
	}
	$path = bds_v5_request_path();
	if ( false !== strpos( $path, 'wp-login.php' ) || false !== strpos( $path, 'wp-cron.php' ) ) {
		return true;
	}
	return false;
}

function bds_v5_send( $brand, $routes ) {
	if ( ! bds_v5_may_render() || bds_v5_should_skip_request() ) {
		return;
	}
	$path  = bds_v5_request_path();
	$route = isset( $routes[ $path ] ) ? $routes[ $path ] : null;
	if ( ! $route ) {
		return;
	}
	$body = bds_v5_read( $route['file'] );
	if ( '' === $body ) {
		return;
	}
	$html = bds_v5_document( $brand, $route, $body );
	if ( bds_v5_noindex() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
	status_header( 200 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo $html;
	exit;
}
