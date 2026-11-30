<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );

$bds_sp_actions       = array();
$bds_sp_filters       = array();
$bds_sp_options       = array();
$bds_sp_meta          = array();
$bds_sp_posts         = array();
$bds_sp_logged_in     = true;
$bds_sp_editable      = array();
$bds_sp_current_user  = 17;
$bds_sp_transients    = array();
$bds_sp_scripts       = array();
$bds_sp_social        = array();

function add_action( $hook, $callback, $priority = 10 ) {
	global $bds_sp_actions;
	$bds_sp_actions[ $hook ][ $priority ] = $callback;
}

function add_filter( $hook, $callback, $priority = 10 ) {
	global $bds_sp_filters;
	$bds_sp_filters[ $hook ][ $priority ] = $callback;
}

function sanitize_title( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$value = preg_replace( '/[^a-z0-9-]+/', '-', $value );
	return trim( $value, '-' );
}

function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) );
}

function wp_strip_all_tags( $value, $remove_breaks = false ) {
	$value = strip_tags( (string) $value );
	return $remove_breaks ? preg_replace( '/[\r\n\t ]+/', ' ', $value ) : $value;
}

function strip_shortcodes( $value ) {
	return preg_replace( '/\[[^\]]*\]/', '', (string) $value );
}

function esc_url_raw( $value, $protocols = null ) {
	return filter_var( (string) $value, FILTER_SANITIZE_URL );
}

function esc_url( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function plugin_dir_url( $file ) {
	return 'https://directory.branddad.social/wp-content/mu-plugins/';
}

function wp_enqueue_script( $handle, $src, $deps = array(), $version = false, $in_footer = false ) {
	global $bds_sp_scripts;
	$bds_sp_scripts[ $handle ] = array(
		'src'       => $src,
		'deps'      => $deps,
		'version'   => $version,
		'in_footer' => $in_footer,
	);
}

function bds_social_public_metrics_for_listing( $listing_id ) {
	global $bds_sp_social;
	return $bds_sp_social[ (int) $listing_id ] ?? array();
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function is_user_logged_in() {
	global $bds_sp_logged_in;
	return $bds_sp_logged_in;
}

function current_user_can( $capability, $listing_id ) {
	global $bds_sp_editable;
	return 'edit_post' === $capability && ! empty( $bds_sp_editable[ (int) $listing_id ] );
}

function get_current_user_id() {
	global $bds_sp_current_user;
	return $bds_sp_current_user;
}

function get_post_type( $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ]['type'] ?? '';
}

function get_post_status( $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ]['status'] ?? '';
}

function get_post_field( $field, $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ][ $field ] ?? '';
}

function get_the_title( $listing_id ) {
	global $bds_sp_posts;
	return $bds_sp_posts[ (int) $listing_id ]['post_title'] ?? '';
}

function get_post_meta( $listing_id, $key, $single = false ) {
	global $bds_sp_meta;
	return $bds_sp_meta[ (int) $listing_id ][ $key ] ?? '';
}

function update_post_meta( $listing_id, $key, $value ) {
	global $bds_sp_meta;
	$bds_sp_meta[ (int) $listing_id ][ $key ] = $value;
	return true;
}

function get_option( $key, $default = false ) {
	global $bds_sp_options;
	return array_key_exists( $key, $bds_sp_options ) ? $bds_sp_options[ $key ] : $default;
}

function add_option( $key, $value, $deprecated = '', $autoload = true ) {
	global $bds_sp_options;
	if ( array_key_exists( $key, $bds_sp_options ) ) {
		return false;
	}
	$bds_sp_options[ $key ] = $value;
	return true;
}

function update_option( $key, $value, $autoload = null ) {
	global $bds_sp_options;
	$bds_sp_options[ $key ] = $value;
	return true;
}

function delete_option( $key ) {
	global $bds_sp_options;
	unset( $bds_sp_options[ $key ] );
	return true;
}

function get_transient( $key ) {
	global $bds_sp_transients;
	return $bds_sp_transients[ $key ] ?? false;
}

function set_transient( $key, $value, $expiration ) {
	global $bds_sp_transients;
	$bds_sp_transients[ $key ] = $value;
	return true;
}

function wp_salt( $scheme = 'auth' ) {
	return 'unit-test-only-fixed-salt-' . $scheme;
}

function absint( $value ) {
	return abs( (int) $value );
}

function get_page_by_path( $slug, $output = OBJECT, $type = 'page' ) {
	global $bds_sp_posts;
	foreach ( $bds_sp_posts as $id => $post ) {
		if ( $type === $post['type'] && $slug === $post['post_name'] ) {
			return (object) array( 'ID' => $id );
		}
	}
	return null;
}

function add_query_arg( $key, $value, $url ) {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

function bds_sp_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/deploy/000-bds-directory-smart-profile-links-mu.php';

bds_sp_expect( isset( $bds_sp_actions['template_redirect'][0] ), 'public redirect is registered at the start of template routing' );
bds_sp_expect( isset( $bds_sp_actions['admin_post_bds_smart_profile_save_slug'][10] ), 'slug save is authenticated admin-post only' );
bds_sp_expect( isset( $bds_sp_actions['admin_post_bds_smart_profile_export_metrics'][10] ), 'analytics export is authenticated admin-post only' );
bds_sp_expect( isset( $bds_sp_actions['admin_post_bds_smart_profile_delete_metrics'][10] ), 'analytics deletion is authenticated admin-post only' );
bds_sp_expect( isset( $bds_sp_actions['admin_post_bds_smart_profile_media_kit'][10] ), 'media kit is authenticated admin-post only' );
bds_sp_expect( ! isset( $bds_sp_actions['admin_post_nopriv_bds_smart_profile_save_slug'] ), 'no anonymous slug-save handler exists' );
bds_sp_expect( ! isset( $bds_sp_actions['admin_post_nopriv_bds_smart_profile_export_metrics'] ), 'no anonymous analytics export exists' );
bds_sp_expect( ! isset( $bds_sp_actions['admin_post_nopriv_bds_smart_profile_delete_metrics'] ), 'no anonymous analytics deletion exists' );
bds_sp_expect( ! isset( $bds_sp_actions['admin_post_nopriv_bds_smart_profile_media_kit'] ), 'no anonymous media-kit route exists' );
bds_sp_expect( '0.7.0' === BDS_SMART_PROFILE_LINKS_VERSION, 'privacy, media-kit, self-hosted QR, and consented social projections have an explicit release version' );

$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
bds_sp_expect( bds_smart_profile_is_directory_host(), 'the Directory host is accepted' );
$_SERVER['HTTP_HOST'] = 'go.branddad.social';
bds_sp_expect( ! bds_smart_profile_is_directory_host(), 'the separate go host remains a hard no-op' );
$_SERVER['HTTP_HOST'] = 'directory.branddad.social.attacker.example';
bds_sp_expect( ! bds_smart_profile_is_directory_host(), 'host suffix confusion is rejected' );

bds_sp_expect( 'playa-plumber' === bds_smart_profile_normalize_slug( 'Playa Plumber' ), 'plain owner text becomes a bounded ASCII slug' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( 'go' ), 'reserved route is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( 'ab' ), 'short slug is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( str_repeat( 'a', 41 ) ), 'long slug is rejected' );
bds_sp_expect( '' === bds_smart_profile_normalize_slug( array( 'not', 'scalar' ) ), 'non-scalar input is rejected' );
bds_sp_expect( 'dark' === bds_smart_profile_theme( 'dark' ), 'approved dark theme is retained' );
bds_sp_expect( 'light' === bds_smart_profile_theme( 'attacker-theme' ), 'unknown theme falls back safely' );
bds_sp_expect( 'https://example.com/path' === bds_smart_profile_external_url( 'https://example.com/path' ), 'public HTTPS destination is accepted' );
bds_sp_expect( '' === bds_smart_profile_external_url( 'http://example.com/path' ), 'non-TLS destination is rejected' );
bds_sp_expect( '' === bds_smart_profile_external_url( 'https://user:pass@example.com/path' ), 'credential-bearing destination is rejected' );
bds_sp_expect( '' === bds_smart_profile_external_url( 'https://127.0.0.1/private' ), 'IP-literal destination is rejected' );
$bounded_links = bds_smart_profile_links(
	array(
		array( 'label' => 'Book now', 'url' => 'https://example.com/book' ),
		array( 'label' => '<b>Unsafe label</b>', 'url' => 'javascript:alert(1)' ),
		array( 'label' => str_repeat( 'a', 81 ), 'url' => 'https://example.com/long' ),
		array( 'label' => 'Second', 'url' => 'https://example.org/' ),
		array( 'label' => 'Third', 'url' => 'https://example.net/' ),
		array( 'label' => 'Sixth is outside cap', 'url' => 'https://example.edu/' ),
	)
);
bds_sp_expect( 3 === count( $bounded_links ), 'link ingestion drops unsafe/oversized entries and caps input at five rows' );
bds_sp_expect( 'Book now' === $bounded_links[0]['label'], 'link label is stored as plain bounded text' );

$bds_sp_posts[101] = array( 'type' => 'at_biz_dir', 'status' => 'publish', 'post_name' => 'original-business', 'post_title' => 'Playa Plumbing & Repair' );
$bds_sp_posts[102] = array( 'type' => 'at_biz_dir', 'status' => 'draft', 'post_name' => 'draft-business' );
$bds_sp_posts[103] = array( 'type' => 'post', 'status' => 'publish', 'post_name' => 'ordinary-post' );
$bds_sp_posts[104] = array( 'type' => 'at_biz_dir', 'status' => 'publish', 'post_name' => 'existing-listing' );
$bds_sp_editable[101] = true;

bds_sp_expect( bds_smart_profile_can_manage( 101 ), 'WordPress edit_post capability authorizes the listing' );
bds_sp_expect( ! bds_smart_profile_can_manage( 102 ), 'authorship alone is never used as authorization' );
$bds_sp_logged_in = false;
bds_sp_expect( ! bds_smart_profile_can_manage( 101 ), 'an authenticated capability is not enough after logout' );
$bds_sp_logged_in = true;

bds_sp_expect( 'saved' === bds_smart_profile_claim_slug( 101, 'playa-plumber' ), 'an owner slug receives the atomic index' );
bds_sp_expect( 101 === $bds_sp_options['bds_sp_slug_playa-plumber'], 'slug index records the exact listing id' );
bds_sp_expect( 'playa-plumber' === $bds_sp_meta[101]['_bds_smart_profile_slug'], 'listing stores the selected slug' );
bds_sp_expect( 'unchanged' === bds_smart_profile_claim_slug( 101, 'playa-plumber' ), 'a retry is idempotent' );

$bds_sp_options['bds_sp_slug_taken-name'] = 999;
bds_sp_expect( 'conflict' === bds_smart_profile_claim_slug( 101, 'taken-name' ), 'a slug owned by another listing is refused' );
bds_sp_expect( 'playa-plumber' === $bds_sp_meta[101]['_bds_smart_profile_slug'], 'a conflict does not overwrite the current slug' );
bds_sp_expect( 'conflict' === bds_smart_profile_claim_slug( 101, 'existing-listing' ), 'another listing canonical slug cannot be shadowed' );

bds_sp_expect( 101 === bds_smart_profile_resolve_listing_id( 'playa-plumber' ), 'indexed published slug resolves' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'draft-business' ), 'draft listing never resolves publicly' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'ordinary-post' ), 'wrong post type never resolves publicly' );
bds_sp_expect( 0 === bds_smart_profile_resolve_listing_id( 'missing-business' ), 'missing slug returns no resource' );

$bds_sp_meta[101]['_bds_partnero_ref'] = 'Owner_1234';
bds_sp_expect( 'owner_1234' === bds_smart_profile_listing_ref( 101 ), 'existing Partnero identifier is normalized without a new ledger' );
$url = bds_smart_profile_public_url( 101 );
bds_sp_expect( 'https://directory.branddad.social/go/playa-plumber/?ref=owner_1234' === $url, 'public URL is fixed to the Directory host and authoritative ref' );
bds_sp_expect( false === strpos( $url, 'go.branddad.social' ), 'public URL never enables the separate go host' );
$click_url = bds_smart_profile_click_url( 101, 0 );
bds_sp_expect( 'https://directory.branddad.social/go/playa-plumber/out/0/' === $click_url, 'tracked click route is fixed to the owned Directory host and server index' );
bds_sp_expect( '' === bds_smart_profile_click_url( 101, 5 ), 'out-of-range link index is refused' );

$bds_sp_meta[101]['_website']  = 'https://playa-plumbing.example/services';
$bds_sp_meta[101]['_address']  = "10 Calle Norte; Playa del Carmen\r\nQuintana Roo";
$bds_sp_meta[101]['_whatsapp'] = 'https://wa.me/529841112233?text=Hello';
$bds_sp_meta[101]['_bds_smart_profile_enabled'] = 'yes';
$qr_markup = bds_smart_profile_qr_markup( 101, 'owner' );
bds_sp_expect( false !== strpos( $qr_markup, 'data-bds-smart-profile-qr' ), 'enabled published profile receives progressive-enhancement QR markup' );
bds_sp_expect( false !== strpos( $qr_markup, 'data-qr-url="https://directory.branddad.social/go/playa-plumber/"' ), 'QR payload uses the stable canonical profile URL without referral parameters' );
bds_sp_expect( false !== strpos( $qr_markup, 'data-qr-filename="branddad-playa-plumber-qr.gif"' ), 'owner download receives a bounded predictable filename' );
bds_sp_expect( false === strpos( $qr_markup, '?ref=' ), 'QR payload carries no tracking or customer parameter' );
bds_sp_expect( isset( $bds_sp_scripts['bds-qrcode-generator'], $bds_sp_scripts['bds-smart-profile-qr'] ), 'QR encoder and BrandDad renderer are enqueued from the local plugin bundle' );
bds_sp_expect( 'https://directory.branddad.social/wp-content/mu-plugins/assets/qrcode-generator-2.0.4.js' === $bds_sp_scripts['bds-qrcode-generator']['src'], 'pinned encoder is self-hosted on the Directory origin' );
bds_sp_expect( array( 'bds-qrcode-generator' ) === $bds_sp_scripts['bds-smart-profile-qr']['deps'], 'renderer waits for the pinned encoder dependency' );
$script_count = count( $bds_sp_scripts );
bds_smart_profile_qr_markup( 101, 'public' );
bds_sp_expect( $script_count === count( $bds_sp_scripts ), 'repeated QR panels do not enqueue duplicate assets' );
$contact = bds_smart_profile_public_contact( 101 );
bds_sp_expect( 'Playa Plumbing & Repair' === $contact['name'], 'contact projection uses the published listing name' );
bds_sp_expect( '529841112233' === $contact['whatsapp'], 'public WhatsApp URL becomes a bounded international number' );
bds_sp_expect( 'https://playa-plumbing.example/services' === $contact['website'], 'public HTTPS listing website is retained' );
bds_sp_expect( '' === bds_smart_profile_public_meta( 101, array( '_customer_email' ), 200 ), 'unapproved metadata cannot enter the public contact projection' );
bds_sp_expect( '' === bds_smart_profile_whatsapp_number( 'https://evil.example/529841112233' ), 'unapproved WhatsApp hosts are rejected' );
bds_sp_expect( '' === bds_smart_profile_whatsapp_number( '+1 312 428 7008' ), 'BrandDad support number is never presented as the listed business' );
bds_sp_expect( 'https://directory.branddad.social/go/playa-plumber/contact.vcf' === bds_smart_profile_vcard_url( 101 ), 'contact-card route stays on the owned Directory host' );
$card = bds_smart_profile_vcard( 101 );
bds_sp_expect( false !== strpos( $card, "FN:Playa Plumbing & Repair\r\n" ), 'vCard includes the bounded public business name' );
bds_sp_expect( false !== strpos( $card, "TEL;TYPE=CELL:+529841112233\r\n" ), 'vCard includes only the validated public WhatsApp number' );
bds_sp_expect( false !== strpos( $card, 'ADR;TYPE=WORK:;;10 Calle Norte\\; Playa del Carmen Quintana Roo;;;;' ), 'vCard strips newlines and escapes address separators' );
bds_sp_expect( false !== strpos( $card, 'URL;TYPE=PROFILE:https://directory.branddad.social/go/playa-plumber/?ref=owner_1234' ), 'vCard carries the authoritative Directory profile URL' );
bds_sp_expect( false === strpos( bds_smart_profile_vcard_value( "Safe\r\nX-Injected: yes" ), "\r" ), 'vCard values cannot inject a CR header line' );
bds_sp_expect( false === strpos( bds_smart_profile_vcard_value( "Safe\r\nX-Injected: yes" ), "\n" ), 'vCard values cannot inject an LF header line' );
$bds_sp_meta[101]['_bds_smart_profile_enabled'] = 'no';
bds_sp_expect( '' === bds_smart_profile_qr_markup( 101, 'owner' ), 'disabled profile cannot produce a QR panel' );
bds_sp_expect( '' === bds_smart_profile_public_contact( 101 )['name'], 'disabled profile has no public contact projection' );
bds_sp_expect( '' === bds_smart_profile_vcard( 101 ), 'disabled profile cannot produce a contact card' );
$bds_sp_meta[101]['_bds_smart_profile_enabled'] = 'yes';

$_SERVER['REMOTE_ADDR']     = '192.0.2.22';
$_SERVER['HTTP_USER_AGENT'] = 'BrandDad focused test';
bds_sp_expect( bds_smart_profile_record_metric( 101, 'view' ), 'first bounded view is aggregated' );
bds_sp_expect( ! bds_smart_profile_record_metric( 101, 'view' ), 'same-client view is deduplicated inside the privacy window' );
bds_sp_expect( bds_smart_profile_record_metric( 101, 'click', 0 ), 'first server-owned link tap is aggregated' );
bds_sp_expect( ! bds_smart_profile_record_metric( 101, 'click', 0 ), 'same-client link tap is deduplicated inside the privacy window' );
$metrics = bds_smart_profile_current_metrics( 101 );
bds_sp_expect( 1 === $metrics['views'] && 1 === $metrics['clicks'] && 1 === $metrics['links'][0], 'owner metrics expose only bounded observed counts' );
bds_sp_expect( ! bds_smart_profile_record_metric( 101, 'click', 5 ), 'invalid click index cannot mutate metrics' );
$bds_sp_transients = array();
$minute_rate_key = 'bds_sp_rate_' . hash( 'sha256', '101|view|' . gmdate( 'YmdHi' ) );
$bds_sp_transients[ $minute_rate_key ] = 120;
$_SERVER['REMOTE_ADDR'] = '192.0.2.23';
bds_sp_expect( ! bds_smart_profile_record_metric( 101, 'view' ), 'per-profile minute cap bounds distributed write pressure' );

$history_fixture = array();
for ( $month = 1; $month <= 25; $month++ ) {
	$key = gmdate( 'Y-m', strtotime( '2024-01-01 +' . ( $month - 1 ) . ' months' ) );
	$history_fixture[ $key ] = array( 'views' => $month, 'clicks' => $month * 2, 'links' => array( 0 => $month, 4 => $month + 1 ) );
}
$history_fixture['bad-month'] = array( 'views' => 999, 'clicks' => 999, 'links' => array( 0 => 999 ) );
$history_fixture['2026-01']['links']['bad-index'] = 888;
$history_fixture['2026-01']['links'][-1] = 777;
$bds_sp_meta[101]['_bds_smart_profile_metrics_v1'] = $history_fixture;
$history = bds_smart_profile_metrics_history( 101 );
bds_sp_expect( 24 === count( $history ), 'analytics export normalizes and caps history at 24 months' );
bds_sp_expect( ! isset( $history['bad-month'] ), 'invalid month keys cannot enter analytics export' );
bds_sp_expect( ! isset( $history['2026-01']['links'][888] ) && 888 !== ( $history['2026-01']['links'][0] ?? 0 ), 'invalid link indexes cannot be remapped into export data' );
bds_sp_expect( 25 === $history['2026-01']['views'] && 50 === $history['2026-01']['clicks'], 'export retains only normalized aggregate counts' );
$bds_sp_meta[101]['_email'] = 'owner-private@example.com';
$bds_sp_meta[101]['_phone'] = '+52 984 000 0000';
$media_kit = bds_smart_profile_media_kit_data( 101 );
bds_sp_expect( 'Playa Plumbing & Repair' === $media_kit['name'], 'media kit uses the approved public listing projection' );
bds_sp_expect( $history === $media_kit['history'], 'media kit reuses the normalized 24-month aggregate history' );
$expected_views  = array_sum( array_column( $history, 'views' ) );
$expected_clicks = array_sum( array_column( $history, 'clicks' ) );
bds_sp_expect( $expected_views === $media_kit['totals']['views'] && $expected_clicks === $media_kit['totals']['clicks'], 'media kit totals only the normalized aggregate counts' );
bds_sp_expect( array() === $media_kit['social'], 'media kit omits social statistics when no verified consented analytics provider is connected' );
bds_sp_expect( ! isset( $media_kit['email'] ) && ! isset( $media_kit['phone'] ) && ! isset( $media_kit['orders'] ) && ! isset( $media_kit['provider'] ), 'media kit excludes private contact, commerce, and provider data' );
$bds_sp_social[101] = array(
	array(
		'provider' => 'instagram',
		'username' => 'playa-plumbing',
		'metrics' => array( array( 'metric_name' => 'followers', 'metric_value' => 1200, 'source' => 'api' ) ),
		'last_successful_sync' => '2026-11-29T18:00:00+00:00',
	),
);
$media_kit = bds_smart_profile_media_kit_data( 101 );
bds_sp_expect( 1200 === $media_kit['social'][0]['metrics'][0]['metric_value'], 'media kit includes only the public consented social projection supplied by the analytics core' );
$bds_sp_meta[101]['_bds_smart_profile_enabled'] = 'no';
bds_sp_expect( array() === bds_smart_profile_media_kit_data( 101 ), 'disabled profile cannot produce a media kit' );
$bds_sp_meta[101]['_bds_smart_profile_enabled'] = 'yes';

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/000-bds-directory-smart-profile-links-mu.php' );
bds_sp_expect( false === strpos( $source, "admin_post_nopriv_bds_smart_profile_save_slug" ), 'source contains no anonymous write route' );
bds_sp_expect( false === strpos( $source, "get_post_field( 'post_author'" ), 'source contains no post-author authorization fallback' );
bds_sp_expect( false === strpos( $source, "'go.branddad.social' ===" ), 'source contains no executable go-host allow rule' );
bds_sp_expect( false === strpos( $source, '$_GET' ), 'incoming query values cannot choose the authoritative referral id' );
bds_sp_expect( false !== strpos( $source, "'POST' !== \$method" ), 'state-changing handler rejects non-POST methods' );
bds_sp_expect( false !== strpos( $source, '$content_length > 16384' ), 'state-changing request body has an early hard cap' );
bds_sp_expect( false === strpos( $source, 'dangerouslySetInnerHTML' ), 'no raw client HTML rendering escape hatch exists' );
bds_sp_expect( false !== strpos( $source, "'@type'            => 'Organization'" ), 'schema avoids unverified local-business claims' );
bds_sp_expect( false !== strpos( $source, 'server-stored, HTTPS-only destination' ), 'external click redirect documents its server-owned allowlist boundary' );
bds_sp_expect( false !== strpos( $source, "array( '_whatsapp', '_bds_whatsapp', 'whatsapp', '_website', 'website', '_address' )" ), 'digital contact projection has a fixed public field allowlist' );
bds_sp_expect( false === strpos( $source, "'_email'" ), 'digital contact card does not read a listing email field' );
bds_sp_expect( false !== strpos( $source, "delete_post_meta( \$listing_id, '_bds_smart_profile_metrics_v1' )" ), 'deletion targets one fixed aggregate metrics key only' );
bds_sp_expect( false !== strpos( $source, "'delete_metrics' === \$confirm" ), 'deletion requires the exact explicit confirmation value' );
bds_sp_expect( false !== strpos( $source, "check_admin_referer( sanitize_key( \$action ) . '_' . \$listing_id )" ), 'analytics actions require a nonce bound to the exact listing' );
bds_sp_expect( false === strpos( $source, 'delete_post(' ), 'privacy action cannot delete the Directorist listing' );
bds_sp_expect( false === strpos( $source, 'wp_delete_user(' ), 'privacy action cannot delete a customer account' );
bds_sp_expect( false !== strpos( $source, "bds_smart_profile_analytics_action_listing( 'bds_smart_profile_media_kit' )" ), 'media kit reuses the owner-only listing authorization boundary' );
bds_sp_expect( false !== strpos( $source, "wp_nonce_field( 'bds_smart_profile_media_kit_' . \$listing_id )" ), 'media-kit form nonce is bound to the exact listing' );
bds_sp_expect( false !== strpos( $source, 'Content-Security-Policy:' ) && false !== strpos( $source, "frame-ancestors 'none'" ), 'media-kit response defines a restrictive content-security policy' );
bds_sp_expect( false !== strpos( $source, 'They are not guaranteed unique people, leads, customers, sales, revenue, or results from other platforms.' ), 'media kit states the limits of its aggregate observations' );
bds_sp_expect( false === stripos( $source, 'api.qrserver.com' ) && false === stripos( $source, 'chart.googleapis.com' ), 'media kit does not send profile data to a third-party QR service' );
bds_sp_expect( false === stripos( $source, 'dompdf' ) && false === stripos( $source, 'tcpdf' ), 'media kit introduces no PDF-generation dependency' );

fwrite( STDOUT, "Directory Smart Profile link tests passed.\n" );
