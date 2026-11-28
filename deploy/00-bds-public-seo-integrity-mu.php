<?php
/**
 * Plugin Name: BrandDad Public SEO Integrity
 * Description: Removes duplicate head metadata and demotes exact legacy headings without changing public page content.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BDS_PUBLIC_SEO_INTEGRITY_VERSION' ) ) {
	return;
}

define( 'BDS_PUBLIC_SEO_INTEGRITY_VERSION', '0.1.0' );
define( 'BDS_PUBLIC_SEO_INTEGRITY_MAX_BYTES', 8 * 1024 * 1024 );

/**
 * @return string
 */
function bds_public_seo_host(): string {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) ) : '';
	return (string) preg_replace( '/:\d+$/', '', $host );
}

/**
 * @return string
 */
function bds_public_seo_path(): string {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	if ( strlen( $request_uri ) > 2048 ) {
		return '';
	}
	$path = wp_parse_url( $request_uri, PHP_URL_PATH );
	return is_string( $path ) && '' !== $path ? $path : '/';
}

/**
 * @return bool
 */
function bds_public_seo_request_allowed(): bool {
	$host   = bds_public_seo_host();
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
	if ( ! in_array( $host, array( 'branddad.social', 'www.branddad.social', 'directory.branddad.social', 'www.directory.branddad.social' ), true ) ) {
		return false;
	}
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return false;
	}
	return ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST );
}

/**
 * Keep one existing canonical tag, preferring BrandDad's normalized tag when
 * present. No canonical URL is invented from request data.
 *
 * @param string $head HTML head contents.
 * @return string
 */
function bds_public_seo_dedupe_canonical( string $head ): string {
	$pattern = '~<link\b(?=[^>]*\brel\s*=\s*(["\'])canonical\1)[^>]*>\s*~i';
	preg_match_all( $pattern, $head, $matches );
	$tags = isset( $matches[0] ) ? $matches[0] : array();
	if ( count( $tags ) < 2 ) {
		return $head;
	}
	$keep = $tags[0];
	foreach ( $tags as $tag ) {
		if ( false !== stripos( $tag, 'data-bd-seo-eco=' ) || false !== stripos( $tag, 'data-bds-social-seo-guard=' ) ) {
			$keep = $tag;
			break;
		}
	}
	$head = preg_replace( $pattern, '', $head );
	return is_string( $head ) ? rtrim( $head ) . "\n" . trim( $keep ) . "\n" : $head;
}

/**
 * Replace every existing description with one fixed, reviewed description.
 *
 * @param string $head        HTML head contents.
 * @param string $description Reviewed fixed copy.
 * @return string
 */
function bds_public_seo_set_description( string $head, string $description ): string {
	$pattern = '~<meta\b(?=[^>]*\bname\s*=\s*(["\'])description\1)[^>]*>\s*~i';
	$head    = preg_replace( $pattern, '', $head );
	if ( ! is_string( $head ) ) {
		return '';
	}
	return rtrim( $head ) . "\n<meta name=\"description\" content=\"" . esc_attr( $description ) . "\" data-bds-seo-integrity=\"0.1.0\">\n";
}

/**
 * Demote one exact obsolete H1 only when a replacement H1 is also present.
 *
 * @param string $html HTML document.
 * @param string $exact_text Exact rendered legacy heading.
 * @return string
 */
function bds_public_seo_demote_legacy_h1( string $html, string $exact_text ): string {
	if ( preg_match_all( '~<h1\b~i', $html ) < 2 ) {
		return $html;
	}
	$done = false;
	return (string) preg_replace_callback(
		'~<h1\b([^>]*)>(.*?)</h1>~is',
		static function ( array $match ) use ( $exact_text, &$done ): string {
			$rendered = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $match[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
			if ( $done || $rendered !== $exact_text ) {
				return $match[0];
			}
			$done = true;
			return '<div hidden aria-hidden="true" data-bds-seo-demoted="0.1.0"' . $match[1] . '>' . $match[2] . '</div>';
		},
		$html
	);
}

/**
 * @param string $html HTML response.
 * @return string
 */
function bds_public_seo_filter( string $html ): string {
	if ( '' === $html || strlen( $html ) > BDS_PUBLIC_SEO_INTEGRITY_MAX_BYTES || false === stripos( $html, '<html' ) ) {
		return $html;
	}
	if ( ! preg_match( '~<head\b[^>]*>(.*?)</head>~is', $html, $head_match ) ) {
		return $html;
	}
	$host = bds_public_seo_host();
	$path = bds_public_seo_path();
	$head = bds_public_seo_dedupe_canonical( $head_match[1] );

	if ( in_array( $host, array( 'branddad.social', 'www.branddad.social' ), true ) ) {
		if ( '/shop/' === $path ) {
			$head = bds_public_seo_set_description( $head, 'Browse affordable BrandDad AI tools, monthly business services, and clearly scoped one-time help for marketing, leads, websites, and local visibility.' );
		} elseif ( '/product/done-for-you-ai-management/' === $path ) {
			$head = bds_public_seo_set_description( $head, 'Get a written scope for BrandDad Done-for-You Complete Management, including approved content, customer-response support, lead follow-up, monitoring, and reporting.' );
		}
		if ( '/services/' === $path ) {
			$html = bds_public_seo_demote_legacy_h1( $html, 'Services' );
		}
	} elseif ( '/' === $path ) {
		$head = bds_public_seo_set_description( $head, 'Find local businesses, events, jobs, classifieds, WhatsApp groups, and broadcast channels by location. Search BrandDad Directory free.' );
		$html = bds_public_seo_demote_legacy_h1( $html, 'Find a business. See what it offers. Contact it.' );
	}

	return (string) preg_replace_callback(
		'~(<head\b[^>]*>).*?(</head>)~is',
		static function ( array $match ) use ( $head ): string {
			return $match[1] . "\n" . $head . $match[2];
		},
		$html,
		1
	);
}

/**
 * Start before later conversion buffers so this filter receives their final
 * public HTML during nested-buffer shutdown.
 */
function bds_public_seo_start(): void {
	if ( bds_public_seo_request_allowed() ) {
		ob_start( 'bds_public_seo_filter' );
	}
}
add_action( 'template_redirect', 'bds_public_seo_start', -10000 );
