<?php

define( 'ABSPATH', __DIR__ . '/wp/' );

$GLOBALS['seoim_actions'] = array();
$GLOBALS['seoim_filters'] = array();

function add_action( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['seoim_actions'][] = array( $hook, $callback, $priority, $args ); }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['seoim_filters'][] = array( $hook, $callback, $priority, $args ); }
function apply_filters( $hook, $value ) { return $value; }
function has_filter( $hook ) { return false; }
function home_url( $path = '/' ) { return 'https://branddad.social' . $path; }
function wp_parse_url( $value, $part = -1 ) { return parse_url( $value, $part ); }
function esc_url_raw( $value, $protocols = null ) {
	$value = filter_var( (string) $value, FILTER_SANITIZE_URL );
	return filter_var( $value, FILTER_VALIDATE_URL ) ? $value : '';
}
function sanitize_text_field( $value ) { return trim( preg_replace( '/[\x00-\x1F\x7F]/', '', strip_tags( (string) $value ) ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function absint( $value ) { return abs( (int) $value ); }

function seoim_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/013-bds-seo-intelligence-manager-mu.php';

$seoim_source = file_get_contents( dirname( __DIR__ ) . '/deploy/013-bds-seo-intelligence-manager-mu.php' );
seoim_expect( false !== strpos( $seoim_source, "status_header( 200 );" ), 'news sitemap explicitly replaces the WordPress 404 status' );

seoim_expect( 'branddad.social' === bds_seoim_host(), 'configured canonical host is used' );
seoim_expect( bds_seoim_allowed_host(), 'BrandDad Social is allowlisted' );
seoim_expect( 'https://branddad.social/path?a=1' === bds_seoim_normalize_url( 'https://branddad.social/path?a=1#fragment' ), 'fragment is removed and URL is normalized' );
seoim_expect( '' === bds_seoim_normalize_url( 'https://user:pass@branddad.social/path' ), 'credential-bearing URL is denied' );
seoim_expect( '' === bds_seoim_normalize_url( 'https://branddad.social:8443/path' ), 'nonstandard port is denied' );
seoim_expect( '' === bds_seoim_normalize_url( 'file:///etc/passwd' ), 'non-HTTP scheme is denied' );
seoim_expect( ! bds_seoim_public_ip( '127.0.0.1' ) && ! bds_seoim_public_ip( '169.254.169.254' ) && bds_seoim_public_ip( '8.8.8.8' ), 'public IP policy rejects loopback and metadata addresses' );

$html = '<!doctype html><html><head><title>BrandDad Test</title><meta name="description" content="Useful description"><meta name="robots" content="index,follow"><link rel="canonical" href="https://branddad.social/test/"><script type="application/ld+json">{"@type":"Article"}</script></head><body><h1>Helpful page</h1><p>This page contains enough sample words to exercise the bounded parser.</p><a href="/services/">Services</a><a href="https://example.com/">External</a></body></html>';
$parsed = bds_seoim_parse_html( $html, 'https://branddad.social/test/' );
seoim_expect( 'BrandDad Test' === $parsed['title'], 'title is parsed' );
seoim_expect( 'Useful description' === $parsed['description'], 'description is parsed' );
seoim_expect( 1 === $parsed['h1_count'], 'H1 count is parsed' );
seoim_expect( in_array( 'article', $parsed['schema_types'], true ), 'schema type is parsed and normalized' );
seoim_expect( 1 === count( $parsed['links'] ) && in_array( 'https://branddad.social/services/', $parsed['links'], true ), 'only bounded same-origin links are retained' );

$issues = bds_seoim_issue_codes(
	array( 'url' => 'https://branddad.social/test/', 'http_status' => 200, 'latency_ms' => 100, 'content_type' => 'post' ),
	array( 'title' => '', 'description' => '', 'canonical' => 'https://branddad.social/other/', 'robots' => 'noindex', 'h1_count' => 2, 'word_count' => 50, 'schema_types' => array() )
);
foreach ( array( 'missing_title', 'missing_meta_description', 'multiple_h1', 'noindex', 'canonical_mismatch', 'missing_structured_data', 'thin_content_signal' ) as $expected ) {
	seoim_expect( in_array( $expected, $issues, true ), "issue {$expected} is detected" );
}

seoim_expect( in_array( 'gsc_inspect', bds_seoim_job_types(), true ) && ! in_array( 'google_indexing_api', bds_seoim_job_types(), true ), 'inspection is supported without unsupported generic Google indexing submission' );
seoim_expect( false === bds_seoim_gsc_ready() && false === bds_seoim_indexnow_ready(), 'provider adapters fail closed without server-side configuration' );
seoim_expect( in_array( array( 'transition_post_status', 'bds_seoim_on_publish', 30, 3 ), $GLOBALS['seoim_actions'], true ), 'publication event hook is registered' );

echo "PASS SEO intelligence manager\n";

