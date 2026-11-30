<?php

define( 'ABSPATH', __DIR__ );

class WP_Post {
	public $ID;
	public $post_type = 'at_biz_dir';
	public $post_status = 'publish';
	public function __construct( $id ) { $this->ID = $id; }
}
class WP_Error {}
class WP_REST_Request {}
class WP_REST_Server {
	const READABLE = 'GET';
	const EDITABLE = 'POST,PUT,PATCH';
	const DELETABLE = 'DELETE';
}

$GLOBALS['bds_creator_test_meta'] = array();

function add_action() {}
function register_rest_route() {}
function apply_filters( $name, $value ) {
	if ( 'bds_creator_featured_entitled' === $name ) {
		return false;
	}
	return $value;
}
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function esc_url_raw( $url, $protocols = null ) {
	$url = filter_var( (string) $url, FILTER_SANITIZE_URL );
	if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) { return ''; }
	if ( is_array( $protocols ) && ! in_array( strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) ), $protocols, true ) ) { return ''; }
	return $url;
}
function wp_parse_url( $url ) { return parse_url( $url ); }
function absint( $value ) { return abs( (int) $value ); }
function get_post_meta( $id, $key ) { return $GLOBALS['bds_creator_test_meta'][ $id ][ $key ] ?? ''; }
function get_the_title( $id ) { return 22 === $id ? 'Playa Creator Studio' : ''; }
function get_permalink( $id ) { return 'https://directory.branddad.social/listing/' . $id . '/'; }
function get_the_post_thumbnail_url() { return 'https://directory.branddad.social/media/creator.jpg'; }
function bds_social_public_metrics_for_listing() { return array( 'instagram' => array( 'followers' => 1200 ) ); }

require dirname( __DIR__ ) . '/deploy/003-bds-directory-creator-discovery-mu.php';

function bds_creator_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

$allowlists = bds_creator_profile_allowlists();
$niches = bds_creator_normalize_enum_list( array( 'food', 'BAD', 'travel', 'food', 'technology', 'music', 'gaming' ), $allowlists['niches'], 5 );
bds_creator_assert( array( 'food', 'travel', 'technology' ) === $niches, 'enum input is allowlisted, deduplicated, and count-bounded before evaluation' );

$urls = bds_creator_normalize_portfolio_urls(
	array(
		'https://example.com/work',
		'http://example.com/insecure',
		'https://user:pass@example.com/private',
		'https://example.com:8443/private',
		'https://example.com/work',
	)
);
bds_creator_assert( array( 'https://example.com/work' ) === $urls, 'portfolio URLs require credential-free HTTPS on the public port and are deduplicated' );

$prefix = BDS_CREATOR_PROFILE_PREFIX;
$GLOBALS['bds_creator_test_meta'][22] = array(
	$prefix . 'discoverable'         => '1',
	$prefix . 'bio'                  => 'Food and travel creator in Playa del Carmen.',
	$prefix . 'niches'               => array( 'food', 'travel', 'not-real' ),
	$prefix . 'languages'            => array( 'en', 'es' ),
	$prefix . 'collaboration_types'  => array( 'ugc', 'video' ),
	$prefix . 'availability'         => 'open',
	$prefix . 'starting_price_cents' => 25000,
	$prefix . 'currency'             => 'USD',
	$prefix . 'portfolio_urls'       => array( 'https://example.com/portfolio' ),
	$prefix . 'revision'             => 4,
	$prefix . 'updated_at'           => '2026-11-29T12:00:00Z',
);

$owner = bds_creator_profile_response( 22, true );
bds_creator_assert( true === $owner['discoverable'] && 4 === $owner['revision'], 'owner response includes draft controls and revision' );
bds_creator_assert( array( 'food', 'travel' ) === $owner['niches'], 'stored enum values are normalized again on read' );

$public = bds_creator_profile_response( 22, false );
bds_creator_assert( ! isset( $public['revision'], $public['discoverable'] ), 'public response omits owner control metadata' );
bds_creator_assert( 'Playa Creator Studio' === $public['name'] && false === $public['featured'], 'public response uses listing identity and fail-closed featured state' );
bds_creator_assert( isset( $public['social']['instagram']['followers'] ) && 1200 === $public['social']['instagram']['followers'], 'public response consumes only the consented social projection' );

echo "Creator discovery runtime tests passed.\n";
