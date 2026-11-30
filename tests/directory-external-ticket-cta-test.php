<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'ATBDP_DIRECTORY_TYPE', 'atbdp_listing_types' );

$bds_ticket_actions = array();
$bds_ticket_filters = array();
$bds_ticket_posts = array(
	1620 => array( 'post_type' => 'at_biz_dir', 'post_status' => 'publish' ),
	1700 => array( 'post_type' => 'at_biz_dir', 'post_status' => 'publish' ),
	1800 => array( 'post_type' => 'at_biz_dir', 'post_status' => 'draft' ),
);
$bds_ticket_directory_types = array( 1620 => 162, 1700 => 161, 1800 => 162 );
$bds_ticket_meta = array(
	1620 => array( '_directory_type' => 162, '_custom-url' => 'https://tickets.example.test/event/1620?seat=general' ),
	1700 => array( '_directory_type' => 161, '_custom-url' => 'https://tickets.example.test/business' ),
	1800 => array( '_directory_type' => 162, '_custom-url' => 'https://tickets.example.test/draft' ),
);
$bds_ticket_queried_id = 1620;
$bds_ticket_styles = array();

class WP_Error {}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { global $bds_ticket_actions; $bds_ticket_actions[ $hook ][ $priority ] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { global $bds_ticket_filters; $bds_ticket_filters[ $hook ][ $priority ] = $callback; }
function home_url( $path = '/' ) { return 'https://directory.branddad.social' . $path; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function absint( $value ) { return abs( (int) $value ); }
function get_post_type( $id ) { global $bds_ticket_posts; return $bds_ticket_posts[ (int) $id ]['post_type'] ?? ''; }
function get_post_status( $id ) { global $bds_ticket_posts; return $bds_ticket_posts[ (int) $id ]['post_status'] ?? ''; }
function directorist_get_listings_directory_type( $listing_id = 0 ) { global $bds_ticket_directory_types; return $bds_ticket_directory_types[ (int) $listing_id ] ?? 0; }
function get_term( $term_id, $taxonomy = '' ) { return 162 === (int) $term_id && 'atbdp_listing_types' === $taxonomy ? (object) array( 'term_id' => 162, 'slug' => 'events' ) : false; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_post_meta( $id, $key, $single = true ) { global $bds_ticket_meta; return $bds_ticket_meta[ (int) $id ][ $key ] ?? ''; }
function apply_filters( $name, $value, ...$args ) { global $bds_ticket_filters; if ( empty( $bds_ticket_filters[ $name ] ) ) { return $value; } ksort( $bds_ticket_filters[ $name ] ); foreach ( $bds_ticket_filters[ $name ] as $callback ) { $value = $callback( $value, ...$args ); } return $value; }
function is_singular( $type = '' ) { return 'at_biz_dir' === $type; }
function get_queried_object_id() { global $bds_ticket_queried_id; return $bds_ticket_queried_id; }
function wp_http_validate_url( $url ) { $parts = parse_url( $url ); if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) ) { return false; } if ( in_array( strtolower( $parts['host'] ), array( 'localhost', '127.0.0.1' ), true ) ) { return false; } return $url; }
function esc_url( $url ) { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); }
function wp_register_style( $handle, $src, $deps = array(), $version = false ) { global $bds_ticket_styles; $bds_ticket_styles[ $handle ] = array( 'src' => $src, 'version' => $version ); }
function wp_enqueue_style( $handle ) { global $bds_ticket_styles; $bds_ticket_styles[ $handle ]['enqueued'] = true; }
function wp_add_inline_style( $handle, $css ) { global $bds_ticket_styles; $bds_ticket_styles[ $handle ]['css'] = $css; }

require dirname( __DIR__ ) . '/deploy/009-bds-directory-external-ticket-cta-mu.php';

function bds_ticket_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

bds_ticket_expect( ! bds_directory_external_ticket_enabled(), 'feature defaults off' );
bds_ticket_expect( bds_directory_external_ticket_is_directory_site(), 'configured Directory host is authoritative' );
bds_ticket_expect( bds_directory_external_ticket_is_event( 1620 ), 'exact published Events listing is eligible' );
bds_ticket_expect( ! bds_directory_external_ticket_is_event( 1700 ), 'non-Event listing is denied' );
bds_ticket_expect( ! bds_directory_external_ticket_is_event( 1800 ), 'draft Event is denied' );
bds_ticket_expect( 'https://tickets.example.test/event/1620?seat=general' === bds_directory_external_ticket_url( 1620 ), 'native Event HTTPS URL is accepted' );

$bds_ticket_meta[1620]['_custom-url'] = '';
$bds_ticket_meta[1620]['custom-url'] = 'https://legacy.example.test/register';
bds_ticket_expect( 'https://legacy.example.test/register' === bds_directory_external_ticket_url( 1620 ), 'Directorist legacy URL fallback is accepted' );
unset( $bds_ticket_meta[1620]['custom-url'] );

foreach (
	array(
		'http://tickets.example.test/event',
		'https://user:pass@tickets.example.test/event',
		'https://directory.branddad.social/event',
		'https://tickets.example.test:8443/event',
		'https://localhost/event',
	) as $invalid_url
) {
	$bds_ticket_meta[1620]['_custom-url'] = $invalid_url;
	bds_ticket_expect( '' === bds_directory_external_ticket_url( 1620 ), 'unsafe destination is denied: ' . $invalid_url );
}

$bds_ticket_meta[1620]['_custom-url'] = 'https://tickets.example.test/event/1620';
define( 'BDS_DIRECTORY_EXTERNAL_TICKET_CTA_ENABLED', true );
bds_ticket_expect( '' === bds_directory_external_ticket_hide_native_url( 'https://tickets.example.test/event/1620', array( 'field_key' => 'custom-url' ) ), 'native Event URL is suppressed to prevent duplication' );
bds_ticket_expect( 'https://brand.example.test' === bds_directory_external_ticket_hide_native_url( 'https://brand.example.test', array( 'field_key' => 'website' ) ), 'unrelated URL fields are preserved' );

ob_start();
bds_directory_external_ticket_render( 1620 );
$html = ob_get_clean();
bds_ticket_expect( 1 === substr_count( $html, 'data-bds-external-ticket-cta="0.1.0"' ), 'one marked CTA renders' );
bds_ticket_expect( false !== strpos( $html, 'Get Tickets or Register' ), 'plain-language CTA label renders' );
bds_ticket_expect( false !== strpos( $html, 'They control pricing, availability, payment, refunds, and terms.' ), 'external-provider disclosure renders' );
bds_ticket_expect( false !== strpos( $html, 'rel="noopener noreferrer nofollow external"' ), 'safe external link relationship renders' );

ob_start();
bds_directory_external_ticket_render( 1700 );
$non_event_html = ob_get_clean();
bds_ticket_expect( '' === $non_event_html, 'non-Event renders no CTA' );

bds_directory_external_ticket_styles();
bds_ticket_expect( ! empty( $bds_ticket_styles['bds-directory-external-ticket']['enqueued'] ), 'local style handle is enqueued' );
bds_ticket_expect( false !== strpos( $bds_ticket_styles['bds-directory-external-ticket']['css'], '@media(max-width:640px)' ), 'mobile layout is included' );

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/009-bds-directory-external-ticket-cta-mu.php' );
bds_ticket_expect( false === stripos( $source, 'wp_remote_' ) && false === stripos( $source, 'curl_exec' ), 'adapter never fetches the external destination' );
bds_ticket_expect( false === stripos( $source, 'wc_get_order' ) && false === stripos( $source, 'stripe_' ), 'adapter has no commerce integration' );
bds_ticket_expect( false === stripos( $source, 'update_post_meta' ) && false === stripos( $source, 'wp_insert_post' ), 'adapter performs no database write' );

fwrite( STDOUT, "Directory external ticket CTA tests passed.\n" );
