<?php
/**
 * Directory event discovery stays off Social, uses no paid AI, and does not auto-publish.
 */
define( 'ABSPATH', __DIR__ );
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code, $message = '', $data = array() ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
}

function add_action() {}
function absint( $n ) {
	return abs( (int) $n );
}
function sanitize_key( $s ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) );
}
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}
function esc_url_raw( $url, $protocols = null ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) {
		return '';
	}
	$scheme = strtolower( (string) $parts['scheme'] );
	if ( is_array( $protocols ) && ! in_array( $scheme, $protocols, true ) ) {
		return '';
	}
	return $url;
}

$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
require dirname( __DIR__ ) . '/deploy/cursor/bds-000-openai-halt-mu.php';
require dirname( __DIR__ ) . '/deploy/cursor/backend/bds-directory-event-discovery-mu.php';

$failed = 0;
function ev_expect( $cond, $message ) {
	global $failed;
	if ( ! $cond ) {
		$failed++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

$src = file_get_contents( dirname( __DIR__ ) . '/deploy/cursor/backend/bds-directory-event-discovery-mu.php' );

ev_expect( '0.1.0' === BDS_EVENT_DISCOVERY_VERSION, 'event discovery stamps 0.1.0' );
ev_expect( false === BDS_EVENT_DISCOVERY_PUBLISH, 'event publish stays off' );
ev_expect( true === bds_event_discovery_is_directory(), 'Directory host is recognized' );
ev_expect( false === bds_event_discovery_publish_enabled(), 'publish helper is false' );
ev_expect( false === bds_event_discovery_may_post_x(), 'this plugin never posts to X' );
ev_expect( 'mymarky' === bds_event_discovery_x_publisher(), 'X stays MyMarky only' );
ev_expect( false === strpos( $src, 'api.openai.com' ), 'event discovery does not call OpenAI' );
ev_expect( false === strpos( $src, 'sk-' ), 'event discovery does not embed keys' );

ev_expect( false === bds_event_discovery_public_ip( '127.0.0.1' ), 'loopback is not a public event feed' );
ev_expect( false === bds_event_discovery_public_ip( '169.254.169.254' ), 'metadata is not a public event feed' );
ev_expect( true === bds_event_discovery_public_ip( '8.8.8.8' ), 'a public resolver address is recognized' );

ev_expect( '' === bds_event_discovery_url_shape_ok( 'http://directory.branddad.social/events.ics' ), 'http feeds are refused' );
ev_expect( '' === bds_event_discovery_url_shape_ok( 'https://evil.example/events.ics' ), 'hosts outside the allowlist are refused' );
ev_expect( '' === bds_event_discovery_url_shape_ok( 'https://user:pass@directory.branddad.social/events.ics' ), 'credentialed URLs are refused' );
ev_expect( '' === bds_event_discovery_url_shape_ok( 'https://127.0.0.1/events.ics' ), 'literal IPs are refused' );
ev_expect( 'https://directory.branddad.social/events.ics' === bds_event_discovery_url_shape_ok( 'https://directory.branddad.social/events.ics' ), 'an allowlisted https feed shape is accepted' );

$ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:evt-1@directory.branddad.social\nDTSTART:20261212T190000Z\nDTEND:20261212T210000Z\nSUMMARY:Playa Thursday Market\nLOCATION:Quinta Avenida, Playa del Carmen\nURL:https://directory.branddad.social/listing/playa-market/\nDESCRIPTION:Weekly crafts\nEND:VEVENT\nEND:VCALENDAR\n";
$parsed = bds_event_discovery_parse_ics( $ics );
ev_expect( 1 === count( $parsed ), 'one VEVENT is parsed' );
ev_expect( 'Playa Thursday Market' === $parsed[0]['title'], 'ICS title is kept' );
ev_expect( true === bds_event_discovery_event_may_store( $parsed[0] ), 'a complete ICS event may store as a candidate' );
ev_expect( false === bds_event_discovery_event_may_store( array( 'title' => 'x', 'start' => '' ) ), 'incomplete events are not stored' );
ev_expect( false === bds_event_discovery_may_publish( $parsed[0], 44 ), 'verified facts still do not publish while the flag is off' );
ev_expect( 0 === bds_event_discovery_reuse_image_id( 0, 99 ), 'generated images are not used when the venue has none' );
ev_expect( 12 === bds_event_discovery_reuse_image_id( 12, 99 ), 'venue thumbnails are reused' );

$jsonld = '<script type="application/ld+json">{"@type":"Event","name":"Jazz on 5th","startDate":"2026-12-13T20:00:00-05:00","location":{"name":"Alma Rosa"},"url":"https://directory.branddad.social/listing/jazz/"}</script>';
$ld = bds_event_discovery_parse_jsonld_events( $jsonld );
ev_expect( 1 === count( $ld ) && 'Jazz on 5th' === $ld[0]['title'], 'JSON-LD Event nodes parse without AI' );

$mag = bds_event_discovery_magazine_source( $parsed[0], 12 );
ev_expect( false === $mag['use_ai'] && 12 === $mag['image_id'], 'magazine reuse skips AI and uses the venue image' );

$_SERVER['HTTP_HOST'] = 'branddad.social';
ev_expect( false === bds_event_discovery_is_directory(), 'Social host does not run Directory discovery' );

$key_a = bds_event_discovery_candidate_key( $parsed[0] );
$key_b = bds_event_discovery_candidate_key( $parsed[0] );
ev_expect( $key_a === $key_b && 0 === strpos( $key_a, 'bds_ev_' ), 'candidate keys are stable and hashed' );

if ( $failed > 0 ) {
	fwrite( STDERR, "directory event discovery tests failed: {$failed}\n" );
	exit( 1 );
}
echo "directory event discovery tests passed\n";
