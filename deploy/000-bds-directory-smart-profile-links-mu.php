<?php
/**
 * Plugin Name: BrandDad Directory Smart Profile Links
 * Description: Directory-owned /go/{slug} links and owner controls for one existing Directorist listing.
 * Version: 0.7.0
 *
 * Deploy only to directory.branddad.social/wp-content/mu-plugins/ after the
 * required security gate. This file intentionally does not serve the separate
 * go host and does not create a second account, listing, or affiliate ledger.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_SMART_PROFILE_LINKS_VERSION' ) ) {
	return;
}

define( 'BDS_SMART_PROFILE_LINKS_VERSION', '0.7.0' );
define( 'BDS_SMART_PROFILE_LISTING_TYPE', 'at_biz_dir' );
define( 'BDS_SMART_PROFILE_HOUSE_REF', 'mcdqf8t1iinf' );

add_action( 'template_redirect', 'bds_smart_profile_maybe_redirect', 0 );
add_action( 'admin_post_bds_smart_profile_save_slug', 'bds_smart_profile_save_slug' );
add_action( 'admin_post_bds_smart_profile_export_metrics', 'bds_smart_profile_export_metrics' );
add_action( 'admin_post_bds_smart_profile_delete_metrics', 'bds_smart_profile_delete_metrics' );
add_action( 'admin_post_bds_smart_profile_media_kit', 'bds_smart_profile_media_kit' );
add_action( 'add_meta_boxes', 'bds_smart_profile_add_meta_box' );
add_filter( 'directorist_dashboard_tabs', 'bds_smart_profile_dashboard_tab', 39 );

/**
 * The approved short-link surface is the Directory host only.
 *
 * @return bool
 */
function bds_smart_profile_is_directory_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	return 'directory.branddad.social' === $host;
}

/**
 * Normalize a proposed public profile slug.
 *
 * @param mixed $raw Untrusted proposed slug.
 * @return string
 */
function bds_smart_profile_normalize_slug( $raw ) {
	$raw  = is_scalar( $raw ) ? (string) $raw : '';
	$slug = strtolower( sanitize_title( $raw ) );
	if ( strlen( $slug ) < 3 || strlen( $slug ) > 40 ) {
		return '';
	}
	if ( 1 !== preg_match( '/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/', $slug ) ) {
		return '';
	}
	$reserved = array(
		'admin', 'api', 'account', 'dashboard', 'directory', 'feed', 'go',
		'help', 'login', 'logout', 'register', 'search', 'support', 'tg',
		'wp-admin', 'wp-json', 'wp-login',
	);
	return in_array( $slug, $reserved, true ) ? '' : $slug;
}

/**
 * @param string $slug Normalized slug.
 * @return string
 */
function bds_smart_profile_slug_index_key( $slug ) {
	return 'bds_sp_slug_' . (string) $slug;
}

/**
 * @param int $listing_id Listing id.
 * @return bool
 */
function bds_smart_profile_is_listing( $listing_id ) {
	return $listing_id > 0 && BDS_SMART_PROFILE_LISTING_TYPE === get_post_type( $listing_id );
}

/**
 * Resource authorization belongs here, not only in the UI.
 *
 * @param int $listing_id Listing id.
 * @return bool
 */
function bds_smart_profile_can_manage( $listing_id ) {
	return is_user_logged_in()
		&& bds_smart_profile_is_listing( (int) $listing_id )
		&& current_user_can( 'edit_post', (int) $listing_id );
}

/**
 * @param mixed $raw Partnero referral identifier or referral URL.
 * @return string
 */
function bds_smart_profile_sanitize_ref( $raw ) {
	$raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( 1 === preg_match( '#[?&]ref=([a-zA-Z0-9_-]{4,64})(?:&|$)#', $raw, $matches ) ) {
		$raw = $matches[1];
	}
	$raw = strtolower( $raw );
	return 1 === preg_match( '/^[a-z0-9_-]{4,64}$/', $raw ) ? $raw : '';
}

/**
 * Read the existing authoritative referral bridge without adding a new ledger.
 *
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_listing_ref( $listing_id ) {
	if ( function_exists( 'bds_vb_listing_ref' ) ) {
		$ref = bds_smart_profile_sanitize_ref( bds_vb_listing_ref( (int) $listing_id ) );
		if ( '' !== $ref ) {
			return $ref;
		}
	}
	$ref = bds_smart_profile_sanitize_ref( get_post_meta( (int) $listing_id, '_bds_partnero_ref', true ) );
	return '' !== $ref ? $ref : BDS_SMART_PROFILE_HOUSE_REF;
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_listing_slug( $listing_id ) {
	$stored = get_post_meta( (int) $listing_id, '_bds_smart_profile_slug', true );
	$slug   = bds_smart_profile_normalize_slug( $stored );
	if ( '' !== $slug ) {
		return $slug;
	}
	return bds_smart_profile_normalize_slug( get_post_field( 'post_name', (int) $listing_id ) );
}

/**
 * Claim a slug with an atomic WordPress option-name index.
 *
 * @param int    $listing_id Listing id.
 * @param string $slug       Normalized slug.
 * @return string saved|unchanged|conflict|failed.
 */
function bds_smart_profile_claim_slug( $listing_id, $slug ) {
	$listing_id = (int) $listing_id;
	$slug       = bds_smart_profile_normalize_slug( $slug );
	if ( ! bds_smart_profile_is_listing( $listing_id ) || '' === $slug ) {
		return 'failed';
	}
	$old = bds_smart_profile_normalize_slug( get_post_meta( $listing_id, '_bds_smart_profile_slug', true ) );
	if ( $old === $slug ) {
		return 'unchanged';
	}
	$canonical_listing = get_page_by_path( $slug, OBJECT, BDS_SMART_PROFILE_LISTING_TYPE );
	if ( $canonical_listing && isset( $canonical_listing->ID ) && $listing_id !== absint( $canonical_listing->ID ) ) {
		return 'conflict';
	}
	$key      = bds_smart_profile_slug_index_key( $slug );
	$owner    = absint( get_option( $key, 0 ) );
	$inserted = false;
	if ( 0 === $owner ) {
		$inserted = add_option( $key, $listing_id, '', false );
		$owner    = $inserted ? $listing_id : absint( get_option( $key, 0 ) );
	}
	if ( $listing_id !== $owner ) {
		return 'conflict';
	}
	$updated = update_post_meta( $listing_id, '_bds_smart_profile_slug', $slug );
	if ( false === $updated && $slug !== get_post_meta( $listing_id, '_bds_smart_profile_slug', true ) ) {
		if ( $inserted ) {
			delete_option( $key );
		}
		return 'failed';
	}
	if ( '' !== $old && $old !== $slug ) {
		$old_key = bds_smart_profile_slug_index_key( $old );
		if ( $listing_id === absint( get_option( $old_key, 0 ) ) ) {
			delete_option( $old_key );
		}
	}
	return 'saved';
}

/**
 * Resolve a public slug to a published Directory listing.
 *
 * @param mixed $raw_slug Untrusted URL segment.
 * @return int
 */
function bds_smart_profile_resolve_listing_id( $raw_slug ) {
	$slug = bds_smart_profile_normalize_slug( $raw_slug );
	if ( '' === $slug ) {
		return 0;
	}
	$listing_id = absint( get_option( bds_smart_profile_slug_index_key( $slug ), 0 ) );
	if ( 0 === $listing_id ) {
		$listing = get_page_by_path( $slug, OBJECT, BDS_SMART_PROFILE_LISTING_TYPE );
		$listing_id = $listing && isset( $listing->ID ) ? absint( $listing->ID ) : 0;
	}
	if ( ! bds_smart_profile_is_listing( $listing_id ) || 'publish' !== get_post_status( $listing_id ) ) {
		return 0;
	}
	return $listing_id;
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_public_url( $listing_id ) {
	$slug = bds_smart_profile_listing_slug( (int) $listing_id );
	if ( '' === $slug ) {
		return '';
	}
	return add_query_arg(
		'ref',
		bds_smart_profile_listing_ref( (int) $listing_id ),
		'https://directory.branddad.social/go/' . rawurlencode( $slug ) . '/'
	);
}

/**
 * @param mixed $raw Untrusted theme value.
 * @return string
 */
function bds_smart_profile_theme( $raw ) {
	$theme = is_scalar( $raw ) ? sanitize_key( (string) $raw ) : '';
	return in_array( $theme, array( 'light', 'dark', 'brand' ), true ) ? $theme : 'light';
}

/**
 * Validate one public destination. The server never fetches it.
 *
 * @param mixed $raw Untrusted URL.
 * @return string
 */
function bds_smart_profile_external_url( $raw ) {
	$raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( '' === $raw || strlen( $raw ) > 2048 ) {
		return '';
	}
	$url    = esc_url_raw( $raw, array( 'https' ) );
	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	$host   = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$user   = (string) wp_parse_url( $url, PHP_URL_USER );
	$pass   = (string) wp_parse_url( $url, PHP_URL_PASS );
	if ( 'https' !== $scheme || '' === $host || '' !== $user || '' !== $pass ) {
		return '';
	}
	if ( 'localhost' === $host || str_ends_with( $host, '.local' ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	return $url;
}

/**
 * @param mixed $raw_links Untrusted link collection.
 * @return array<int,array{label:string,url:string}>
 */
function bds_smart_profile_links( $raw_links ) {
	if ( ! is_array( $raw_links ) ) {
		return array();
	}
	$links = array();
	foreach ( array_slice( $raw_links, 0, 5 ) as $raw_link ) {
		if ( ! is_array( $raw_link ) ) {
			continue;
		}
		$label = isset( $raw_link['label'] ) && is_scalar( $raw_link['label'] )
			? trim( sanitize_text_field( (string) $raw_link['label'] ) )
			: '';
		$url = bds_smart_profile_external_url( $raw_link['url'] ?? '' );
		if ( '' === $label || strlen( $label ) > 80 || '' === $url ) {
			continue;
		}
		$links[] = array( 'label' => $label, 'url' => $url );
	}
	return $links;
}

/**
 * @param int $listing_id Listing id.
 * @return array{enabled:bool,theme:string,links:array<int,array{label:string,url:string}>,version:int}
 */
function bds_smart_profile_config( $listing_id ) {
	return array(
		'enabled' => 'yes' === (string) get_post_meta( (int) $listing_id, '_bds_smart_profile_enabled', true ),
		'theme'   => bds_smart_profile_theme( get_post_meta( (int) $listing_id, '_bds_smart_profile_theme', true ) ),
		'links'   => bds_smart_profile_links( get_post_meta( (int) $listing_id, '_bds_smart_profile_links_v1', true ) ),
		'version' => max( 1, absint( get_post_meta( (int) $listing_id, '_bds_smart_profile_config_version', true ) ) ),
	);
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_canonical_url( $listing_id ) {
	$slug = bds_smart_profile_listing_slug( $listing_id );
	return '' === $slug ? '' : 'https://directory.branddad.social/go/' . rawurlencode( $slug ) . '/';
}

/**
 * Return the first bounded scalar value from an explicit public listing-meta
 * allowlist. Account, customer, order, and user metadata never enter this
 * projection.
 *
 * @param int           $listing_id Listing id.
 * @param array<string> $keys       Exact public meta keys.
 * @param int           $max_length Maximum stored characters.
 * @return string
 */
function bds_smart_profile_public_meta( $listing_id, $keys, $max_length = 300 ) {
	if ( ! bds_smart_profile_is_listing( (int) $listing_id ) || ! is_array( $keys ) ) {
		return '';
	}
	$max_length = max( 1, min( 2048, absint( $max_length ) ) );
	foreach ( $keys as $key ) {
		if ( ! is_string( $key ) || ! in_array( $key, array( '_whatsapp', '_bds_whatsapp', 'whatsapp', '_website', 'website', '_address' ), true ) ) {
			continue;
		}
		$value = get_post_meta( (int) $listing_id, $key, true );
		if ( ! is_scalar( $value ) ) {
			continue;
		}
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $value ) {
			continue;
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max_length ) : substr( $value, 0, $max_length );
	}
	return '';
}

/**
 * Convert a public listing WhatsApp field to a vCard-safe international number.
 * The Directory support number is never presented as the listed business.
 *
 * @param mixed $raw Public listing field.
 * @return string Digits only, or an empty string.
 */
function bds_smart_profile_whatsapp_number( $raw ) {
	$raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';
	if ( '' === $raw || strlen( $raw ) > 512 ) {
		return '';
	}
	$candidate = $raw;
	if ( 1 === preg_match( '#^https?://#i', $raw ) ) {
		$host = strtolower( (string) wp_parse_url( $raw, PHP_URL_HOST ) );
		$path = trim( (string) wp_parse_url( $raw, PHP_URL_PATH ), '/' );
		if ( in_array( $host, array( 'wa.me', 'www.wa.me' ), true ) ) {
			$candidate = $path;
		} elseif ( in_array( $host, array( 'api.whatsapp.com', 'www.api.whatsapp.com' ), true ) ) {
			$query = (string) wp_parse_url( $raw, PHP_URL_QUERY );
			parse_str( $query, $parts );
			$candidate = isset( $parts['phone'] ) && is_scalar( $parts['phone'] ) ? (string) $parts['phone'] : '';
		} else {
			return '';
		}
	}
	$digits = preg_replace( '/\D+/', '', $candidate );
	if ( ! is_string( $digits ) || strlen( $digits ) < 8 || strlen( $digits ) > 15 || '13124287008' === $digits ) {
		return '';
	}
	return $digits;
}

/**
 * Strict public contact projection used only by an enabled published profile.
 *
 * @param int $listing_id Listing id.
 * @return array{name:string,address:string,website:string,whatsapp:string,profile_url:string}
 */
function bds_smart_profile_public_contact( $listing_id ) {
	$config = bds_smart_profile_config( (int) $listing_id );
	if ( ! bds_smart_profile_is_listing( (int) $listing_id ) || 'publish' !== get_post_status( (int) $listing_id ) || empty( $config['enabled'] ) ) {
		return array( 'name' => '', 'address' => '', 'website' => '', 'whatsapp' => '', 'profile_url' => '' );
	}
	$name = trim( wp_strip_all_tags( get_the_title( (int) $listing_id ), true ) );
	$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 160 ) : substr( $name, 0, 160 );
	$website_raw = bds_smart_profile_public_meta( $listing_id, array( '_website', 'website' ), 2048 );
	$whatsapp_raw = bds_smart_profile_public_meta( $listing_id, array( '_whatsapp', '_bds_whatsapp', 'whatsapp' ), 512 );
	return array(
		'name'        => $name,
		'address'     => bds_smart_profile_public_meta( $listing_id, array( '_address' ), 300 ),
		'website'     => bds_smart_profile_external_url( $website_raw ),
		'whatsapp'    => bds_smart_profile_whatsapp_number( $whatsapp_raw ),
		'profile_url' => bds_smart_profile_public_url( $listing_id ),
	);
}

/**
 * Escape one vCard 3.0 text value after removing all newline injection.
 *
 * @param mixed $raw Public projected value.
 * @return string
 */
function bds_smart_profile_vcard_value( $raw ) {
	$value = is_scalar( $raw ) ? (string) $raw : '';
	$value = str_replace( array( "\r", "\n" ), ' ', $value );
	$value = preg_replace( '/\s+/', ' ', $value );
	$value = is_string( $value ) ? $value : '';
	return str_replace( array( '\\', ';', ',' ), array( '\\\\', '\\;', '\\,' ), trim( $value ) );
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_vcard_url( $listing_id ) {
	$slug = bds_smart_profile_listing_slug( (int) $listing_id );
	return '' === $slug ? '' : 'https://directory.branddad.social/go/' . rawurlencode( $slug ) . '/contact.vcf';
}

/** Load the pinned, self-hosted QR encoder and the small BrandDad renderer. */
function bds_smart_profile_enqueue_qr_assets() {
	static $loaded = false;
	if ( $loaded ) {
		return true;
	}
	if ( ! function_exists( 'wp_enqueue_script' ) || ! function_exists( 'plugin_dir_url' ) ) {
		return false;
	}
	$base = plugin_dir_url( __FILE__ ) . 'assets/';
	wp_enqueue_script( 'bds-qrcode-generator', $base . 'qrcode-generator-2.0.4.js', array(), '2.0.4', true );
	wp_enqueue_script( 'bds-smart-profile-qr', $base . 'bds-smart-profile-qr.js', array( 'bds-qrcode-generator' ), BDS_SMART_PROFILE_LINKS_VERSION, true );
	$loaded = true;
	return true;
}

/**
 * Render a progressive-enhancement QR panel for one server-owned profile URL.
 * The URL stays in the browser and is never sent to a QR provider.
 *
 * @param int    $listing_id Listing id.
 * @param string $context    public|owner.
 * @return string
 */
function bds_smart_profile_qr_markup( $listing_id, $context = 'public' ) {
	$listing_id = absint( $listing_id );
	$context    = 'owner' === sanitize_key( $context ) ? 'owner' : 'public';
	$config     = bds_smart_profile_config( $listing_id );
	$url        = bds_smart_profile_canonical_url( $listing_id );
	$slug       = bds_smart_profile_listing_slug( $listing_id );
	if ( ! bds_smart_profile_is_listing( $listing_id ) || 'publish' !== get_post_status( $listing_id ) || empty( $config['enabled'] ) || '' === $url || '' === $slug ) {
		return '';
	}
	bds_smart_profile_enqueue_qr_assets();
	$filename = 'branddad-' . $slug . '-qr.gif';
	$intro    = 'owner' === $context
		? 'Download this QR image for printed materials. It opens your current BrandDad profile, so you can update the profile without replacing the code.'
		: 'Scan to open this BrandDad profile on another device.';
	return '<section class="bds-smart-profile__qr bds-smart-profile__qr--' . esc_attr( $context ) . '" data-bds-smart-profile-qr data-qr-url="' . esc_url( $url ) . '" data-qr-filename="' . esc_attr( $filename ) . '" aria-label="BrandDad profile QR code">'
		. '<h3>Share this profile</h3><p>' . esc_html( $intro ) . '</p>'
		. '<div class="bds-smart-profile__qr-image" data-bds-qr-image><p>Preparing the QR image…</p></div>'
		. '<p><a class="bds-smart-profile__qr-download" data-bds-qr-download hidden href="#">Download QR image</a></p>'
		. '<p class="bds-smart-profile__qr-fallback">Profile link: <a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></p></section>';
}

/**
 * Create a bounded vCard from the public contact projection only.
 *
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_vcard( $listing_id ) {
	$contact = bds_smart_profile_public_contact( (int) $listing_id );
	if ( '' === $contact['name'] || '' === $contact['profile_url'] ) {
		return '';
	}
	$lines = array(
		'BEGIN:VCARD',
		'VERSION:3.0',
		'FN:' . bds_smart_profile_vcard_value( $contact['name'] ),
		'ORG:' . bds_smart_profile_vcard_value( $contact['name'] ),
	);
	if ( '' !== $contact['whatsapp'] ) {
		$lines[] = 'TEL;TYPE=CELL:+' . $contact['whatsapp'];
	}
	if ( '' !== $contact['address'] ) {
		$lines[] = 'ADR;TYPE=WORK:;;' . bds_smart_profile_vcard_value( $contact['address'] ) . ';;;;';
	}
	if ( '' !== $contact['website'] ) {
		$lines[] = 'URL;TYPE=WORK:' . bds_smart_profile_vcard_value( $contact['website'] );
	}
	$lines[] = 'URL;TYPE=PROFILE:' . bds_smart_profile_vcard_value( $contact['profile_url'] );
	$lines[] = 'END:VCARD';
	return implode( "\r\n", $lines ) . "\r\n";
}

/**
 * Emit a contact-card download for an already authorized public profile.
 *
 * @param int $listing_id Listing id.
 * @return void
 */
function bds_smart_profile_render_vcard( $listing_id ) {
	$card = bds_smart_profile_vcard( (int) $listing_id );
	if ( '' === $card ) {
		return;
	}
	$slug = bds_smart_profile_listing_slug( (int) $listing_id );
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/vcard; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="branddad-' . $slug . '.vcf"' );
	header( 'X-Content-Type-Options: nosniff' );
	echo $card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated from the strict public projection and vCard escaping above.
	exit;
}

/**
 * @param int $listing_id Listing id.
 * @param int $index      Configured link index.
 * @return string
 */
function bds_smart_profile_click_url( $listing_id, $index ) {
	$slug  = bds_smart_profile_listing_slug( $listing_id );
	$index = absint( $index );
	if ( '' === $slug || $index > 4 ) {
		return '';
	}
	return 'https://directory.branddad.social/go/' . rawurlencode( $slug ) . '/out/' . $index . '/';
}

/**
 * @param int    $listing_id Listing id.
 * @param string $event      view|click.
 * @param int    $index      Link index or -1.
 * @return bool True only when a bounded aggregate was recorded.
 */
function bds_smart_profile_record_metric( $listing_id, $event, $index = -1 ) {
	$listing_id = absint( $listing_id );
	$event      = sanitize_key( $event );
	$index      = (int) $index;
	if ( ! bds_smart_profile_is_listing( $listing_id ) || ! in_array( $event, array( 'view', 'click' ), true ) ) {
		return false;
	}
	if ( 'click' === $event && ( $index < 0 || $index > 4 ) ) {
		return false;
	}
	$ip         = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
	$agent_raw  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	$agent      = function_exists( 'mb_substr' ) ? mb_substr( $agent_raw, 0, 200 ) : substr( $agent_raw, 0, 200 );
	$client     = hash_hmac( 'sha256', $ip . "\n" . $agent, wp_salt( 'auth' ) );
	$dedupe_key = 'bds_sp_seen_' . hash( 'sha256', $listing_id . '|' . $event . '|' . $index . '|' . $client );
	if ( get_transient( $dedupe_key ) ) {
		return false;
	}
	set_transient( $dedupe_key, 1, 'view' === $event ? 15 * 60 : 5 * 60 );
	$rate_key = 'bds_sp_rate_' . hash( 'sha256', $listing_id . '|' . $event . '|' . gmdate( 'YmdHi' ) );
	$rate     = absint( get_transient( $rate_key ) );
	$rate_cap = 'view' === $event ? 120 : 60;
	if ( $rate >= $rate_cap ) {
		return false;
	}
	set_transient( $rate_key, $rate + 1, 2 * 60 );

	$lock_key = 'bds_sp_metric_lock_' . $listing_id;
	$now      = time();
	if ( ! add_option( $lock_key, $now, '', false ) ) {
		$locked_at = absint( get_option( $lock_key, 0 ) );
		if ( $locked_at && $locked_at < $now - 10 ) {
			delete_option( $lock_key );
		}
		if ( ! add_option( $lock_key, $now, '', false ) ) {
			return false;
		}
	}
	$month   = gmdate( 'Y-m' );
	$metrics = get_post_meta( $listing_id, '_bds_smart_profile_metrics_v1', true );
	$metrics = is_array( $metrics ) ? $metrics : array();
	$current = isset( $metrics[ $month ] ) && is_array( $metrics[ $month ] ) ? $metrics[ $month ] : array();
	$current['views']  = absint( $current['views'] ?? 0 );
	$current['clicks'] = absint( $current['clicks'] ?? 0 );
	$current['links']  = isset( $current['links'] ) && is_array( $current['links'] ) ? $current['links'] : array();
	if ( 'view' === $event ) {
		$current['views']++;
	} else {
		$current['clicks']++;
		$current['links'][ $index ] = absint( $current['links'][ $index ] ?? 0 ) + 1;
	}
	$metrics[ $month ] = $current;
	ksort( $metrics );
	$metrics = array_slice( $metrics, -24, null, true );
	$saved   = false !== update_post_meta( $listing_id, '_bds_smart_profile_metrics_v1', $metrics );
	delete_option( $lock_key );
	return $saved;
}

/**
 * @param int $listing_id Listing id.
 * @return array{views:int,clicks:int,links:array<int,int>}
 */
function bds_smart_profile_current_metrics( $listing_id ) {
	$metrics = get_post_meta( (int) $listing_id, '_bds_smart_profile_metrics_v1', true );
	$current = is_array( $metrics ) && isset( $metrics[ gmdate( 'Y-m' ) ] ) && is_array( $metrics[ gmdate( 'Y-m' ) ] )
		? $metrics[ gmdate( 'Y-m' ) ]
		: array();
	$links = array();
	foreach ( (array) ( $current['links'] ?? array() ) as $index => $count ) {
		$index = is_scalar( $index ) ? (string) $index : '';
		if ( 1 === preg_match( '/^[0-4]$/', $index ) ) {
			$links[ (int) $index ] = absint( $count );
		}
	}
	return array(
		'views'  => absint( $current['views'] ?? 0 ),
		'clicks' => absint( $current['clicks'] ?? 0 ),
		'links'  => $links,
	);
}

/**
 * Return the bounded normalized aggregate history for one listing.
 *
 * @param int $listing_id Listing id.
 * @return array<string,array{views:int,clicks:int,links:array<int,int>}>
 */
function bds_smart_profile_metrics_history( $listing_id ) {
	$stored = get_post_meta( absint( $listing_id ), '_bds_smart_profile_metrics_v1', true );
	$rows   = array();
	foreach ( is_array( $stored ) ? $stored : array() as $month => $raw ) {
		$month = is_scalar( $month ) ? (string) $month : '';
		if ( 1 !== preg_match( '/^20\d{2}-(?:0[1-9]|1[0-2])$/', $month ) || ! is_array( $raw ) ) {
			continue;
		}
		$links = array();
		foreach ( (array) ( $raw['links'] ?? array() ) as $index => $count ) {
			$index = is_scalar( $index ) ? (string) $index : '';
			if ( 1 === preg_match( '/^[0-4]$/', $index ) ) {
				$links[ (int) $index ] = absint( $count );
			}
		}
		$rows[ $month ] = array(
			'views'  => absint( $raw['views'] ?? 0 ),
			'clicks' => absint( $raw['clicks'] ?? 0 ),
			'links'  => $links,
		);
	}
	ksort( $rows );
	return array_slice( $rows, -24, null, true );
}

/**
 * Verify one owner-only, POST-only analytics action.
 *
 * @param string $action Nonce action prefix.
 * @return int Authorized listing id.
 */
function bds_smart_profile_analytics_action_listing( $action ) {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Sign in required.', 'Forbidden', array( 'response' => 403 ) );
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
	if ( 'POST' !== $method ) {
		wp_die( 'Method not allowed.', 'Method not allowed', array( 'response' => 405 ) );
	}
	$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? absint( $_SERVER['CONTENT_LENGTH'] ) : 0;
	if ( $content_length > 4096 ) {
		wp_die( 'Request too large.', 'Request too large', array( 'response' => 413 ) );
	}
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	check_admin_referer( sanitize_key( $action ) . '_' . $listing_id );
	if ( ! bds_smart_profile_can_manage( $listing_id ) ) {
		wp_die( 'This profile is not available.', 'Not found', array( 'response' => 404 ) );
	}
	return $listing_id;
}

/** Export only aggregate Smart Profile activity owned by the current user. */
function bds_smart_profile_export_metrics() {
	$listing_id = bds_smart_profile_analytics_action_listing( 'bds_smart_profile_export_metrics' );
	$slug       = bds_smart_profile_listing_slug( $listing_id );
	$slug       = '' !== $slug ? $slug : 'profile';
	$history    = bds_smart_profile_metrics_history( $listing_id );

	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="branddad-' . $slug . '-profile-analytics.csv"' );
	header( 'X-Content-Type-Options: nosniff' );
	$output = fopen( 'php://output', 'wb' );
	if ( false === $output ) {
		wp_die( 'Export is unavailable.', 'Export unavailable', array( 'response' => 500 ) );
	}
	fputcsv( $output, array( 'month', 'observed_profile_views', 'observed_link_taps', 'link_1_taps', 'link_2_taps', 'link_3_taps', 'link_4_taps', 'link_5_taps' ) );
	foreach ( $history as $month => $row ) {
		fputcsv(
			$output,
			array(
				$month,
				$row['views'],
				$row['clicks'],
				$row['links'][0] ?? 0,
				$row['links'][1] ?? 0,
				$row['links'][2] ?? 0,
				$row['links'][3] ?? 0,
				$row['links'][4] ?? 0,
			)
		);
	}
	fclose( $output );
	bds_smart_profile_record_audit( get_current_user_id(), $listing_id, 'analytics_exported', 'aggregate-v1' );
	exit;
}

/** Delete only aggregate Smart Profile metrics after an exact confirmation. */
function bds_smart_profile_delete_metrics() {
	$listing_id = bds_smart_profile_analytics_action_listing( 'bds_smart_profile_delete_metrics' );
	$confirm    = isset( $_POST['confirm_delete'] ) ? sanitize_key( wp_unslash( $_POST['confirm_delete'] ) ) : '';
	$status     = 'delete_not_confirmed';
	if ( 'delete_metrics' === $confirm ) {
		delete_post_meta( $listing_id, '_bds_smart_profile_metrics_v1' );
		bds_smart_profile_record_audit( get_current_user_id(), $listing_id, 'analytics_deleted', 'aggregate-v1' );
		$status = 'metrics_deleted';
	}
	$back = wp_get_referer();
	if ( ! is_string( $back ) || '' === $back ) {
		$back = admin_url( 'post.php?post=' . $listing_id . '&action=edit' );
	}
	wp_safe_redirect( add_query_arg( 'bds_profile_status', $status, $back ) );
	exit;
}

/**
 * Build one owner-only media-kit projection without introducing a second
 * analytics store or unverified third-party metrics.
 *
 * @param int $listing_id Listing id.
 * @return array<string,mixed>
 */
function bds_smart_profile_media_kit_data( $listing_id ) {
	$listing_id = absint( $listing_id );
	$contact    = bds_smart_profile_public_contact( $listing_id );
	if ( '' === $contact['name'] || '' === $contact['profile_url'] ) {
		return array();
	}
	$history = bds_smart_profile_metrics_history( $listing_id );
	$totals  = array( 'views' => 0, 'clicks' => 0 );
	foreach ( $history as $row ) {
		$totals['views']  += absint( $row['views'] ?? 0 );
		$totals['clicks'] += absint( $row['clicks'] ?? 0 );
	}
	return array(
		'name'    => $contact['name'],
		'summary' => bds_smart_profile_summary( $listing_id ),
		'address' => $contact['address'],
		'website' => $contact['website'],
		'whatsapp'=> $contact['whatsapp'],
		'profile' => $contact['profile_url'],
		'history' => $history,
		'totals'  => $totals,
		'social'  => function_exists( 'bds_social_public_metrics_for_listing' ) ? bds_social_public_metrics_for_listing( $listing_id ) : array(),
	);
}

/** @param string $name Metric key. @return string */
function bds_smart_profile_metric_label( $name ) {
	$labels = array(
		'followers'       => 'Followers',
		'subscribers'     => 'Subscribers',
		'following'       => 'Following',
		'total_posts'     => 'Total posts',
		'recent_posts'    => 'Recent posts',
		'likes'           => 'Likes',
		'comments'        => 'Comments',
		'shares'          => 'Shares',
		'saves'           => 'Saves',
		'views'           => 'Views',
		'average_views'   => 'Average views',
		'reach'           => 'Reach',
		'impressions'     => 'Impressions',
		'engagement_rate' => 'Engagement rate',
		'follower_growth' => 'Follower growth',
	);
	$name = sanitize_key( (string) $name );
	return $labels[ $name ] ?? '';
}

/** Emit a no-cache, print-ready media kit for the exact authorized owner. */
function bds_smart_profile_media_kit() {
	$listing_id = bds_smart_profile_analytics_action_listing( 'bds_smart_profile_media_kit' );
	$data       = bds_smart_profile_media_kit_data( $listing_id );
	if ( empty( $data ) ) {
		wp_die( 'This profile is not available.', 'Not found', array( 'response' => 404 ) );
	}
	bds_smart_profile_record_audit( get_current_user_id(), $listing_id, 'media_kit_opened', 'owner-print-v1' );
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: DENY' );
	header( 'Referrer-Policy: no-referrer' );
	header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'" );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
	echo '<title>' . esc_html( $data['name'] ) . ' — BrandDad media kit</title>';
	echo '<style>html{color:#0f172a;background:#eef4fb;font:400 16px/1.55 system-ui,sans-serif}body{margin:0}.bds-kit{box-sizing:border-box;max-width:900px;margin:2rem auto;padding:clamp(1rem,4vw,2.5rem);background:#fff;border:1px solid #dbe5ef;border-radius:22px}.bds-kit__brand{margin:0 0 .5rem;color:#0668d8;font-weight:900;letter-spacing:.08em;text-transform:uppercase}.bds-kit h1{margin:.25rem 0;font-size:clamp(2rem,7vw,4rem);line-height:1.05}.bds-kit h2{margin:1.75rem 0 .5rem}.bds-kit__facts,.bds-kit__metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}.bds-kit__card{padding:1rem;border:1px solid #dbe5ef;border-radius:14px;background:#f8fbff}.bds-kit__number{display:block;font-size:2rem;font-weight:900;color:#0668d8}.bds-kit a{color:#075fca;overflow-wrap:anywhere}.bds-kit table{width:100%;border-collapse:collapse}.bds-kit th,.bds-kit td{padding:.6rem;text-align:left;border-bottom:1px solid #dbe5ef}.bds-kit__note{padding:1rem;border-radius:12px;background:#fff8e7}.bds-kit__print{margin-top:1.5rem;color:#475569}@media(max-width:600px){.bds-kit{margin:.75rem;border-radius:16px}.bds-kit__facts,.bds-kit__metrics{grid-template-columns:1fr}.bds-kit table{font-size:.9rem}}@media print{html{background:#fff}.bds-kit{max-width:none;margin:0;border:0;box-shadow:none}.bds-kit__print{display:none}}</style></head><body><main class="bds-kit">';
	echo '<p class="bds-kit__brand">BrandDad Directory media kit</p><h1>' . esc_html( $data['name'] ) . '</h1>';
	if ( '' !== $data['summary'] ) {
		echo '<p>' . esc_html( $data['summary'] ) . '</p>';
	}
	echo '<section><h2>Business details</h2><div class="bds-kit__facts">';
	if ( '' !== $data['address'] ) {
		echo '<div class="bds-kit__card"><strong>Location or service address</strong><br>' . esc_html( $data['address'] ) . '</div>';
	}
	if ( '' !== $data['website'] ) {
		echo '<div class="bds-kit__card"><strong>Website</strong><br><a href="' . esc_url( $data['website'] ) . '">' . esc_html( $data['website'] ) . '</a></div>';
	}
	if ( '' !== $data['whatsapp'] ) {
		echo '<div class="bds-kit__card"><strong>WhatsApp</strong><br>+' . esc_html( $data['whatsapp'] ) . '</div>';
	}
	echo '<div class="bds-kit__card"><strong>BrandDad profile</strong><br><a href="' . esc_url( $data['profile'] ) . '">' . esc_html( $data['profile'] ) . '</a></div></div></section>';
	echo '<section><h2>Directory profile activity</h2><div class="bds-kit__metrics"><div class="bds-kit__card"><span class="bds-kit__number">' . esc_html( (string) $data['totals']['views'] ) . '</span>observed profile views</div><div class="bds-kit__card"><span class="bds-kit__number">' . esc_html( (string) $data['totals']['clicks'] ) . '</span>observed link taps</div></div>';
	echo '<p class="bds-kit__note">These are aggregate observations from this BrandDad Directory profile. They are not guaranteed unique people, leads, customers, sales, revenue, or results from other platforms.</p>';
	if ( ! empty( $data['history'] ) ) {
		echo '<table><thead><tr><th scope="col">Month</th><th scope="col">Profile views</th><th scope="col">Link taps</th></tr></thead><tbody>';
		foreach ( $data['history'] as $month => $row ) {
			echo '<tr><th scope="row">' . esc_html( $month ) . '</th><td>' . esc_html( (string) $row['views'] ) . '</td><td>' . esc_html( (string) $row['clicks'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</section>';
	if ( ! empty( $data['social'] ) && is_array( $data['social'] ) ) {
		echo '<section><h2>Connected platform statistics</h2><p>Only statistics the profile owner chose to display are shown. Each platform is reported separately and was last updated at the time shown.</p>';
		foreach ( array_slice( $data['social'], 0, 12 ) as $platform ) {
			if ( ! is_array( $platform ) ) {
				continue;
			}
			$provider = sanitize_key( (string) ( $platform['provider'] ?? '' ) );
			$username = sanitize_text_field( (string) ( $platform['username'] ?? '' ) );
			$updated  = sanitize_text_field( (string) ( $platform['last_successful_sync'] ?? '' ) );
			$metrics  = is_array( $platform['metrics'] ?? null ) ? array_slice( $platform['metrics'], 0, 15 ) : array();
			if ( '' === $provider || ! $metrics ) {
				continue;
			}
			echo '<article><h3>' . esc_html( ucfirst( $provider ) . ( '' !== $username ? ' — @' . $username : '' ) ) . '</h3><div class="bds-kit__metrics">';
			foreach ( $metrics as $metric ) {
				if ( ! is_array( $metric ) ) {
					continue;
				}
				$key   = sanitize_key( (string) ( $metric['metric_name'] ?? '' ) );
				$label = bds_smart_profile_metric_label( $key );
				$value = $metric['metric_value'] ?? null;
				if ( '' === $label || ! is_numeric( $value ) || (float) $value < 0 ) {
					continue;
				}
				$display = 'engagement_rate' === $key
					? number_format( (float) $value, 2 ) . '%'
					: number_format( (float) $value, (float) $value === floor( (float) $value ) ? 0 : 2 );
				echo '<div class="bds-kit__card"><span class="bds-kit__number">' . esc_html( $display ) . '</span>' . esc_html( $label ) . '</div>';
			}
			echo '</div>';
			if ( '' !== $updated ) {
				echo '<p><small>Last successful update: ' . esc_html( $updated ) . '</small></p>';
			}
			echo '</article>';
		}
		echo '<p class="bds-kit__note">Platform statistics come from supported official API data when connected. Missing statistics are omitted, and numbers from different platforms are not combined or treated as unique people.</p></section>';
	}
	echo '<p class="bds-kit__print">Use your browser’s Print command to print this page or save it as a PDF. BrandDad does not store the generated document.</p></main></body></html>';
	exit;
}

/**
 * @param int $listing_id Listing id.
 * @return string
 */
function bds_smart_profile_summary( $listing_id ) {
	$summary = (string) get_post_field( 'post_excerpt', $listing_id );
	if ( '' === trim( $summary ) ) {
		$summary = (string) get_post_field( 'post_content', $listing_id );
	}
	$summary = trim( wp_strip_all_tags( strip_shortcodes( $summary ), true ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $summary, 0, 500 ) : substr( $summary, 0, 500 );
}

/**
 * Emit canonical, Open Graph, and minimal accurate schema for an enabled page.
 *
 * @return void
 */
function bds_smart_profile_head() {
	$listing_id = isset( $GLOBALS['bds_smart_profile_public_listing'] ) ? absint( $GLOBALS['bds_smart_profile_public_listing'] ) : 0;
	if ( ! $listing_id ) {
		return;
	}
	$name      = wp_strip_all_tags( get_the_title( $listing_id ), true );
	$canonical = bds_smart_profile_canonical_url( $listing_id );
	$summary   = bds_smart_profile_summary( $listing_id );
	$schema    = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Organization',
		'name'             => $name,
		'url'              => $canonical,
		'mainEntityOfPage' => get_permalink( $listing_id ),
	);
	echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">';
	echo '<meta property="og:type" content="profile">';
	echo '<meta property="og:title" content="' . esc_attr( $name ) . '">';
	echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">';
	if ( '' !== $summary ) {
		echo '<meta property="og:description" content="' . esc_attr( $summary ) . '">';
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
}

/**
 * @param int $listing_id Listing id.
 * @return void
 */
function bds_smart_profile_render_public( $listing_id ) {
	$config    = bds_smart_profile_config( $listing_id );
	$name      = wp_strip_all_tags( get_the_title( $listing_id ), true );
	$summary   = bds_smart_profile_summary( $listing_id );
	$permalink = get_permalink( $listing_id );
	$vcard_url = bds_smart_profile_vcard_url( $listing_id );
	$qr_markup = bds_smart_profile_qr_markup( $listing_id, 'public' );
	bds_smart_profile_record_metric( $listing_id, 'view' );
	status_header( 200 );
	nocache_headers();
	$GLOBALS['bds_smart_profile_public_listing'] = $listing_id;
	add_action( 'wp_head', 'bds_smart_profile_head', 1 );
	add_filter(
		'pre_get_document_title',
		static function () use ( $name ) {
			return $name . ' | BrandDad Directory';
		},
		99
	);
	get_header();
	echo '<main id="main" class="bds-smart-profile bds-smart-profile--' . esc_attr( $config['theme'] ) . '" data-bds-smart-profile="' . esc_attr( BDS_SMART_PROFILE_LINKS_VERSION ) . '">';
	echo '<style>.bds-smart-profile{box-sizing:border-box;max-width:680px;margin:2rem auto;padding:1.25rem;border-radius:22px;font:400 16px/1.55 system-ui,sans-serif}.bds-smart-profile--light{color:#0f172a;background:#fff;border:1px solid #dbe3ee}.bds-smart-profile--dark{color:#f8fafc;background:#0f172a}.bds-smart-profile--brand{color:#fff;background:#075fca}.bds-smart-profile h1{margin:.25rem 0 .75rem;font-size:clamp(1.8rem,7vw,3rem);line-height:1.08}.bds-smart-profile__summary{margin:0 0 1rem}.bds-smart-profile__links{display:grid;gap:.75rem}.bds-smart-profile__link{display:block;padding:.85rem 1rem;border-radius:12px;text-align:center;font-weight:800;text-decoration:none;background:#fff;color:#075fca;border:2px solid currentColor}.bds-smart-profile__actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1rem}.bds-smart-profile__actions a{display:inline-block;padding:.65rem .85rem;border-radius:10px;color:inherit;font-weight:800;border:1px solid currentColor;text-decoration:none}.bds-smart-profile__qr{margin-top:1.25rem;padding:1rem;border:1px solid currentColor;border-radius:14px;text-align:center}.bds-smart-profile__qr h3{margin:.1rem 0}.bds-smart-profile__qr-image{display:grid;min-height:256px;place-items:center}.bds-smart-profile__qr-image img{display:block;width:min(256px,100%);height:auto;margin:.5rem auto;background:#fff;padding:10px;border-radius:8px}.bds-smart-profile__qr-download{display:inline-block;padding:.65rem .85rem;border:1px solid currentColor;border-radius:10px;color:inherit;font-weight:800}.bds-smart-profile__qr-fallback{overflow-wrap:anywhere}.bds-smart-profile__qr-fallback a{color:inherit}.bds-smart-profile__listing{margin-top:1rem}.bds-smart-profile__listing a{color:inherit;font-weight:800}@media(max-width:430px){.bds-smart-profile{margin:1rem .75rem;padding:1rem;border-radius:16px}.bds-smart-profile__actions{display:grid}.bds-smart-profile__actions a{text-align:center}}</style>';
	echo '<h1>' . esc_html( $name ) . '</h1>';
	if ( '' !== $summary ) {
		echo '<p class="bds-smart-profile__summary">' . esc_html( $summary ) . '</p>';
	}
	if ( ! empty( $config['links'] ) ) {
		echo '<nav class="bds-smart-profile__links" aria-label="Business links">';
		foreach ( $config['links'] as $index => $link ) {
			$click_url = bds_smart_profile_click_url( $listing_id, $index );
			echo '<a class="bds-smart-profile__link" href="' . esc_url( $click_url ) . '" rel="nofollow noopener noreferrer">' . esc_html( $link['label'] ) . '</a>';
		}
		echo '</nav>';
	}
	if ( '' !== $vcard_url ) {
		echo '<div class="bds-smart-profile__actions"><a href="' . esc_url( $vcard_url ) . '" download>Save contact</a></div>';
	}
	if ( '' !== $qr_markup ) {
		echo $qr_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built entirely by bds_smart_profile_qr_markup() with escaped server-owned fields.
	}
	if ( is_string( $permalink ) && '' !== $permalink ) {
		echo '<p class="bds-smart-profile__listing"><a href="' . esc_url( add_query_arg( 'ref', bds_smart_profile_listing_ref( $listing_id ), $permalink ) ) . '">View the full Directory listing</a></p>';
	}
	echo '</main>';
	get_footer();
	exit;
}

/**
 * Directory-only short redirect. Incoming ref values are deliberately ignored.
 *
 * @return void
 */
function bds_smart_profile_maybe_redirect() {
	if ( is_admin() || ! bds_smart_profile_is_directory_host() ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( 1 === preg_match( '#^/go/([a-zA-Z0-9-]{3,40})/contact\.vcf$#', $path, $card_matches ) ) {
		$listing_id = bds_smart_profile_resolve_listing_id( $card_matches[1] );
		$config     = $listing_id ? bds_smart_profile_config( $listing_id ) : array();
		if ( ! empty( $config['enabled'] ) ) {
			bds_smart_profile_render_vcard( $listing_id );
		}
		return;
	}
	if ( 1 === preg_match( '#^/go/([a-zA-Z0-9-]{3,40})/out/([0-4])/?$#', $path, $click_matches ) ) {
		$listing_id = bds_smart_profile_resolve_listing_id( $click_matches[1] );
		$config     = $listing_id ? bds_smart_profile_config( $listing_id ) : array();
		$index      = absint( $click_matches[2] );
		$link       = ! empty( $config['enabled'] ) && isset( $config['links'][ $index ] ) ? $config['links'][ $index ] : array();
		$target     = bds_smart_profile_external_url( $link['url'] ?? '' );
		if ( '' === $target ) {
			return;
		}
		bds_smart_profile_record_metric( $listing_id, 'click', $index );
		wp_redirect( $target, 302, 'BrandDad Smart Profile' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- server-stored, HTTPS-only destination.
		exit;
	}
	if ( 1 !== preg_match( '#^/go/([a-zA-Z0-9-]{3,40})/?$#', $path, $matches ) ) {
		return;
	}
	$listing_id = bds_smart_profile_resolve_listing_id( $matches[1] );
	if ( 0 === $listing_id ) {
		return;
	}
	$config = bds_smart_profile_config( $listing_id );
	if ( $config['enabled'] ) {
		bds_smart_profile_render_public( $listing_id );
	}
	$target = get_permalink( $listing_id );
	if ( ! is_string( $target ) || '' === $target ) {
		return;
	}
	$target = add_query_arg( 'ref', bds_smart_profile_listing_ref( $listing_id ), $target );
	wp_safe_redirect( $target, 302, 'BrandDad Smart Profile' );
	exit;
}

/**
 * @return void
 */
function bds_smart_profile_save_slug() {
	if ( ! is_user_logged_in() ) {
		wp_die( 'Sign in required.', 'Forbidden', array( 'response' => 403 ) );
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
	if ( 'POST' !== $method ) {
		wp_die( 'Method not allowed.', 'Method not allowed', array( 'response' => 405 ) );
	}
	$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? absint( $_SERVER['CONTENT_LENGTH'] ) : 0;
	if ( $content_length > 16384 ) {
		wp_die( 'Request too large.', 'Request too large', array( 'response' => 413 ) );
	}
	$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
	check_admin_referer( 'bds_smart_profile_save_slug_' . $listing_id );
	if ( ! bds_smart_profile_can_manage( $listing_id ) ) {
		wp_die( 'This profile is not available.', 'Not found', array( 'response' => 404 ) );
	}
	$raw    = isset( $_POST['profile_slug'] ) ? wp_unslash( $_POST['profile_slug'] ) : '';
	$slug   = bds_smart_profile_normalize_slug( $raw );
	$current_config = bds_smart_profile_config( $listing_id );
	$request_version = isset( $_POST['config_version'] ) ? absint( $_POST['config_version'] ) : 0;
	if ( $request_version !== $current_config['version'] ) {
		$status = 'conflict';
	} else {
		$theme  = bds_smart_profile_theme( $_POST['profile_theme'] ?? '' );
		$links  = bds_smart_profile_links( isset( $_POST['profile_links'] ) ? wp_unslash( $_POST['profile_links'] ) : array() );
		$enable = isset( $_POST['profile_enabled'] ) && 'yes' === (string) $_POST['profile_enabled'] ? 'yes' : 'no';
		$status = '' === $slug ? 'invalid' : bds_smart_profile_claim_slug( $listing_id, $slug );
		if ( in_array( $status, array( 'saved', 'unchanged' ), true ) ) {
			update_post_meta( $listing_id, '_bds_smart_profile_enabled', $enable );
			update_post_meta( $listing_id, '_bds_smart_profile_theme', $theme );
			update_post_meta( $listing_id, '_bds_smart_profile_links_v1', $links );
			update_post_meta( $listing_id, '_bds_smart_profile_config_version', $current_config['version'] + 1 );
		}
	}
	if ( in_array( $status, array( 'saved', 'unchanged' ), true ) ) {
		bds_smart_profile_record_audit( get_current_user_id(), $listing_id, 'profile_saved', $slug );
	}
	$back = wp_get_referer();
	if ( ! is_string( $back ) || '' === $back ) {
		$back = admin_url( 'post.php?post=' . $listing_id . '&action=edit' );
	}
	wp_safe_redirect( add_query_arg( 'bds_profile_status', $status, $back ) );
	exit;
}

/**
 * Store bounded, content-free audit evidence.
 *
 * @param int    $actor_id  User id.
 * @param int    $listing_id Listing id.
 * @param string $action    Action enum.
 * @param string $value     Value used only for a one-way hash.
 * @return void
 */
function bds_smart_profile_record_audit( $actor_id, $listing_id, $action, $value ) {
	$rows = get_option( 'bds_smart_profile_audit_v1', array() );
	$rows = is_array( $rows ) ? $rows : array();
	$rows[] = array(
		'actor_id'  => absint( $actor_id ),
		'listing_id'=> absint( $listing_id ),
		'action'    => sanitize_key( $action ),
		'time'      => time(),
		'value_hash'=> hash( 'sha256', (string) $value ),
	);
	update_option( 'bds_smart_profile_audit_v1', array_slice( $rows, -200 ), false );
}

/**
 * @return void
 */
function bds_smart_profile_add_meta_box() {
	add_meta_box(
		'bds-smart-profile-link',
		'BrandDad profile link',
		'bds_smart_profile_meta_box',
		BDS_SMART_PROFILE_LISTING_TYPE,
		'side',
		'high'
	);
}

/**
 * @param WP_Post $post Listing post.
 * @return void
 */
function bds_smart_profile_meta_box( $post ) {
	if ( ! $post || ! bds_smart_profile_can_manage( (int) $post->ID ) ) {
		echo '<p>This profile is not available.</p>';
		return;
	}
	bds_smart_profile_render_owner_panel( (int) $post->ID );
}

/**
 * @param array<string,mixed> $tabs Directorist tabs.
 * @return array<string,mixed>
 */
function bds_smart_profile_dashboard_tab( $tabs ) {
	$tabs = is_array( $tabs ) ? $tabs : array();
	$tabs['bds_smart_profile'] = array(
		'title'            => 'Profile link',
		'icon'             => 'las la-link',
		'content_callback' => 'bds_smart_profile_dashboard_content',
		'priority'         => 18,
	);
	return $tabs;
}

/**
 * @return void
 */
function bds_smart_profile_dashboard_content() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$listing_ids = get_posts(
		array(
			'post_type'      => BDS_SMART_PROFILE_LISTING_TYPE,
			'author'         => get_current_user_id(),
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => 20,
			'fields'         => 'ids',
		)
	);
	if ( ! is_array( $listing_ids ) || empty( $listing_ids ) ) {
		echo '<p>List or claim a business first. Your profile link stays connected to that listing.</p>';
		return;
	}
	foreach ( $listing_ids as $listing_id ) {
		if ( bds_smart_profile_can_manage( (int) $listing_id ) ) {
			bds_smart_profile_render_owner_panel( (int) $listing_id );
		}
	}
}

/**
 * @param int $listing_id Listing id.
 * @return void
 */
function bds_smart_profile_render_owner_panel( $listing_id ) {
	$slug   = bds_smart_profile_listing_slug( $listing_id );
	$url    = bds_smart_profile_public_url( $listing_id );
	$config = bds_smart_profile_config( $listing_id );
	$metrics = bds_smart_profile_current_metrics( $listing_id );
	$qr_markup = bds_smart_profile_qr_markup( $listing_id, 'owner' );
	echo '<section class="bds-smart-profile-link" data-bds-smart-profile="' . esc_attr( BDS_SMART_PROFILE_LINKS_VERSION ) . '">';
	echo '<h2>Your BrandDad profile link</h2>';
	echo '<p>Use one short link for your Directory profile. Your normal listing and city pages stay unchanged.</p>';
	echo '<p><strong>This month:</strong> ' . esc_html( (string) $metrics['views'] ) . ' observed profile views and ' . esc_html( (string) $metrics['clicks'] ) . ' link taps. These are activity counts, not guaranteed unique people or customers.</p>';
	if ( '' !== $url ) {
		echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></p>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="bds_smart_profile_save_slug">';
	echo '<input type="hidden" name="listing_id" value="' . esc_attr( (string) $listing_id ) . '">';
	echo '<input type="hidden" name="config_version" value="' . esc_attr( (string) $config['version'] ) . '">';
	wp_nonce_field( 'bds_smart_profile_save_slug_' . $listing_id );
	echo '<label for="bds-smart-profile-slug-' . esc_attr( (string) $listing_id ) . '"><strong>Profile name</strong></label>';
	echo '<input id="bds-smart-profile-slug-' . esc_attr( (string) $listing_id ) . '" type="text" name="profile_slug" value="' . esc_attr( $slug ) . '" minlength="3" maxlength="40" pattern="[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])" required>';
	echo '<p><label><input type="checkbox" name="profile_enabled" value="yes"' . checked( true, $config['enabled'], false ) . '> Show my Link-in-Bio page</label></p>';
	echo '<p><label for="bds-smart-profile-theme-' . esc_attr( (string) $listing_id ) . '"><strong>Style</strong></label><select id="bds-smart-profile-theme-' . esc_attr( (string) $listing_id ) . '" name="profile_theme">';
	foreach ( array( 'light' => 'Light', 'dark' => 'Dark', 'brand' => 'Brand blue' ) as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $config['theme'], $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p>';
	echo '<fieldset><legend><strong>Links</strong> (up to 5)</legend>';
	for ( $index = 0; $index < 5; $index++ ) {
		$link = $config['links'][ $index ] ?? array( 'label' => '', 'url' => '' );
		echo '<p><label>Label <input type="text" name="profile_links[' . esc_attr( (string) $index ) . '][label]" value="' . esc_attr( $link['label'] ) . '" maxlength="80"></label><br>';
		echo '<label>HTTPS URL <input type="url" name="profile_links[' . esc_attr( (string) $index ) . '][url]" value="' . esc_attr( $link['url'] ) . '" maxlength="2048" inputmode="url"></label></p>';
	}
	echo '</fieldset>';
	echo '<p><button type="submit">Save profile link</button></p>';
	echo '<p><small>Affiliate tracking is managed through your BrandDad affiliate settings. No payment or commission record is stored here.</small></p>';
	echo '</form>';
	if ( '' !== $url && 'publish' === get_post_status( (int) $listing_id ) && $config['enabled'] ) {
		if ( '' !== $qr_markup ) {
			echo '<style>.bds-smart-profile__qr--owner{max-width:560px;margin:1rem 0;padding:1rem;border:1px solid #cbd5e1;border-radius:14px;background:#fff}.bds-smart-profile__qr--owner .bds-smart-profile__qr-image{min-height:256px}.bds-smart-profile__qr--owner img{display:block;width:min(256px,100%);height:auto;padding:10px;background:#fff}.bds-smart-profile__qr--owner .bds-smart-profile__qr-fallback{overflow-wrap:anywhere}</style>';
			echo $qr_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built entirely by bds_smart_profile_qr_markup() with escaped server-owned fields.
		}
		echo '<div class="bds-smart-profile-link__media-kit"><h3>Your media kit</h3><p>Open a private, print-ready summary using approved public listing details and aggregate Directory profile activity. It does not include unverified social metrics or private customer information.</p>';
		echo '<form method="post" target="_blank" rel="noopener" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_smart_profile_media_kit"><input type="hidden" name="listing_id" value="' . esc_attr( (string) $listing_id ) . '">';
		wp_nonce_field( 'bds_smart_profile_media_kit_' . $listing_id );
		echo '<p><button type="submit">Open printable media kit</button></p></form></div>';
	}
	echo '<div class="bds-smart-profile-link__privacy"><h3>Your profile activity</h3><p>Download or remove the aggregate profile-view and link-tap counts stored for this listing. These counts do not identify people and are not sales or lead totals.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_smart_profile_export_metrics"><input type="hidden" name="listing_id" value="' . esc_attr( (string) $listing_id ) . '">';
	wp_nonce_field( 'bds_smart_profile_export_metrics_' . $listing_id );
	echo '<p><button type="submit">Download activity CSV</button></p></form>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bds_smart_profile_delete_metrics"><input type="hidden" name="listing_id" value="' . esc_attr( (string) $listing_id ) . '">';
	wp_nonce_field( 'bds_smart_profile_delete_metrics_' . $listing_id );
	echo '<p><label><input type="checkbox" name="confirm_delete" value="delete_metrics" required> I understand this permanently removes this listing\'s stored profile activity counts.</label></p><p><button type="submit">Delete activity counts</button></p></form></div>';
	echo '</section>';
}
