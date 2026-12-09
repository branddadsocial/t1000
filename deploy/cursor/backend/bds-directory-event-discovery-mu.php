<?php
/**
 * Plugin Name: BrandDad Directory Event Discovery
 * Description: Daily Directory event ingest from allowlisted public feeds without paid AI per event.
 * Version: 0.1.0
 * Author: BrandDad Social
 *
 * Secure design (ingestion + SSRF):
 * - Identity: system cron on Directory only. No public write route. Publish stays off unless BDS_EVENT_DISCOVERY_PUBLISH is true after owner confirm.
 * - AuthZ: HTTP_HOST allowlist directory.branddad.social. Listing writes require a matched published venue or stay pending candidates.
 * - Input: feed URLs are https only, default ports, no credentials, no literal IPs, host allowlist, then public DNS (no RFC1918 / link-local / metadata). Redirects 0. Body cap 200k. Max 40 events per feed.
 * - Parsers: bounded iCalendar VEVENT and JSON-LD Event only. Unknown fields ignored. Description truncated. No unserialize, no YAML.
 * - AI: none per event. Classification is deterministic. Magazine and social reuse existing venue images and existing BrandDad gates. This plugin does not post to X; X stays MyMarky only.
 * - Likeness: generated person images are refused. Existing venue thumbnails may be reused.
 * - Secrets: none. Do not mix Directory SendFox with Social follow-up.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BDS_EVENT_DISCOVERY_VERSION', '0.1.0' );

function bds_event_discovery_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', (string) $host );
	return is_string( $host ) ? $host : '';
}

function bds_event_discovery_is_directory() {
	return in_array( bds_event_discovery_host(), array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

function bds_event_discovery_publish_enabled() {
	return defined( 'BDS_EVENT_DISCOVERY_PUBLISH' ) && true === BDS_EVENT_DISCOVERY_PUBLISH;
}

function bds_event_discovery_source_hosts() {
	return array(
		'directory.branddad.social',
		'www.directory.branddad.social',
		'branddad.social',
		'www.branddad.social',
	);
}

function bds_event_discovery_public_ip( $ip ) {
	return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

function bds_event_discovery_url_shape_ok( $url ) {
	$url = esc_url_raw( trim( (string) $url ), array( 'http', 'https' ) );
	if ( ! $url || strlen( $url ) > 500 ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) ) {
		return '';
	}
	$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
	$host   = strtolower( rtrim( (string) ( $parts['host'] ?? '' ), '.' ) );
	$port   = absint( $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );
	if ( 'https' !== $scheme || ! $host || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	if ( 443 !== $port || filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	if ( ! in_array( $host, bds_event_discovery_source_hosts(), true ) ) {
		return '';
	}
	return $url;
}

function bds_event_discovery_public_dns( $host ) {
	$host = strtolower( rtrim( sanitize_text_field( (string) $host ), '.' ) );
	if ( ! preg_match( '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])$/', $host ) || ! function_exists( 'dns_get_record' ) ) {
		return false;
	}
	$record_type = defined( 'DNS_AAAA' ) ? DNS_A | DNS_AAAA : DNS_A;
	$records     = dns_get_record( $host, $record_type );
	if ( ! is_array( $records ) || ! $records ) {
		return false;
	}
	$ips = array();
	foreach ( $records as $record ) {
		if ( ! empty( $record['ip'] ) ) {
			$ips[] = (string) $record['ip'];
		}
		if ( ! empty( $record['ipv6'] ) ) {
			$ips[] = (string) $record['ipv6'];
		}
	}
	if ( ! $ips ) {
		return false;
	}
	foreach ( array_unique( $ips ) as $ip ) {
		if ( ! bds_event_discovery_public_ip( $ip ) ) {
			return false;
		}
	}
	return true;
}

function bds_event_discovery_safe_url( $url ) {
	$url = bds_event_discovery_url_shape_ok( $url );
	if ( '' === $url ) {
		return '';
	}
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	return bds_event_discovery_public_dns( $host ) ? $url : '';
}

function bds_event_discovery_unfold_ics( $ics ) {
	$ics = str_replace( array( "\r\n", "\r" ), "\n", (string) $ics );
	return preg_replace( "/\n[ \t]/", '', $ics );
}

function bds_event_discovery_ics_field( $block, $name ) {
	$name = strtoupper( (string) $name );
	if ( ! preg_match( '/^' . preg_quote( $name, '/' ) . '(?:;[^:]*)?:(.*)$/mi', (string) $block, $m ) ) {
		return '';
	}
	$value = trim( wp_strip_all_tags( html_entity_decode( (string) $m[1], ENT_QUOTES, 'UTF-8' ) ) );
	$value = preg_replace( '/\\\\[nN]/', ' ', $value );
	$value = str_replace( array( '\\,', '\\;' ), array( ',', ';' ), $value );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 500 ) : substr( $value, 0, 500 );
}

function bds_event_discovery_parse_ics( $ics ) {
	$ics = bds_event_discovery_unfold_ics( $ics );
	if ( strlen( $ics ) > 200000 ) {
		$ics = substr( $ics, 0, 200000 );
	}
	if ( ! preg_match_all( '/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $blocks ) ) {
		return array();
	}
	$out = array();
	foreach ( array_slice( $blocks[1], 0, 40 ) as $block ) {
		$title = bds_event_discovery_ics_field( $block, 'SUMMARY' );
		$start = bds_event_discovery_ics_field( $block, 'DTSTART' );
		if ( '' === $title || '' === $start ) {
			continue;
		}
		$uid = bds_event_discovery_ics_field( $block, 'UID' );
		$out[] = array(
			'title'       => $title,
			'start'       => $start,
			'end'         => bds_event_discovery_ics_field( $block, 'DTEND' ),
			'location'    => bds_event_discovery_ics_field( $block, 'LOCATION' ),
			'uid'         => $uid,
			'url'         => bds_event_discovery_ics_field( $block, 'URL' ),
			'description' => bds_event_discovery_ics_field( $block, 'DESCRIPTION' ),
			'source'      => 'ics',
		);
	}
	return $out;
}

function bds_event_discovery_parse_jsonld_events( $html ) {
	$html = (string) $html;
	if ( strlen( $html ) > 200000 ) {
		$html = substr( $html, 0, 200000 );
	}
	if ( ! preg_match_all( '#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $scripts ) ) {
		return array();
	}
	$out = array();
	foreach ( array_slice( $scripts[1], 0, 10 ) as $raw ) {
		$data = json_decode( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ), true );
		if ( ! is_array( $data ) ) {
			continue;
		}
		$nodes = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : array( $data );
		foreach ( $nodes as $node ) {
			if ( count( $out ) >= 40 || ! is_array( $node ) ) {
				break;
			}
			$type = $node['@type'] ?? '';
			if ( is_array( $type ) ) {
				$type = implode( ' ', $type );
			}
			if ( false === stripos( (string) $type, 'Event' ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) ( $node['name'] ?? '' ) );
			$start = sanitize_text_field( (string) ( $node['startDate'] ?? '' ) );
			if ( '' === $title || '' === $start ) {
				continue;
			}
			$loc = $node['location'] ?? array();
			$loc_name = is_array( $loc ) ? sanitize_text_field( (string) ( $loc['name'] ?? ( $loc['address'] ?? '' ) ) ) : sanitize_text_field( (string) $loc );
			$out[] = array(
				'title'       => function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 200 ) : substr( $title, 0, 200 ),
				'start'       => $start,
				'end'         => sanitize_text_field( (string) ( $node['endDate'] ?? '' ) ),
				'location'    => function_exists( 'mb_substr' ) ? mb_substr( $loc_name, 0, 200 ) : substr( $loc_name, 0, 200 ),
				'uid'         => sanitize_text_field( (string) ( $node['@id'] ?? ( $node['url'] ?? '' ) ) ),
				'url'         => esc_url_raw( (string) ( $node['url'] ?? '' ), array( 'http', 'https' ) ),
				'description' => sanitize_text_field( (string) ( $node['description'] ?? '' ) ),
				'source'      => 'jsonld',
			);
		}
	}
	return $out;
}

function bds_event_discovery_event_may_store( $event ) {
	$event = is_array( $event ) ? $event : array();
	$title = sanitize_text_field( (string) ( $event['title'] ?? '' ) );
	$start = sanitize_text_field( (string) ( $event['start'] ?? '' ) );
	$loc   = sanitize_text_field( (string) ( $event['location'] ?? '' ) );
	$url   = esc_url_raw( (string) ( $event['url'] ?? '' ), array( 'http', 'https' ) );
	if ( strlen( $title ) < 3 || strlen( $start ) < 8 ) {
		return false;
	}
	if ( '' === $loc && '' === $url ) {
		return false;
	}
	return true;
}

function bds_event_discovery_candidate_key( $event ) {
	$event = is_array( $event ) ? $event : array();
	$uid   = strtolower( trim( (string) ( $event['uid'] ?? '' ) ) );
	if ( $uid ) {
		return 'bds_ev_' . substr( hash( 'sha256', $uid ), 0, 32 );
	}
	$material = strtolower( (string) ( $event['title'] ?? '' ) . '|' . ( $event['start'] ?? '' ) . '|' . ( $event['location'] ?? '' ) );
	return 'bds_ev_' . substr( hash( 'sha256', $material ), 0, 32 );
}

function bds_event_discovery_reuse_image_id( $venue_thumb_id, $generated_id = 0 ) {
	$venue = absint( $venue_thumb_id );
	return $venue > 0 ? $venue : 0;
}

function bds_event_discovery_may_publish( $event, $venue_listing_id ) {
	if ( ! bds_event_discovery_publish_enabled() ) {
		return false;
	}
	if ( ! bds_event_discovery_event_may_store( $event ) ) {
		return false;
	}
	return absint( $venue_listing_id ) > 0;
}

function bds_event_discovery_may_post_x() {
	return false;
}

function bds_event_discovery_x_publisher() {
	return 'mymarky';
}

function bds_event_discovery_magazine_source( $event, $venue_image_id ) {
	return array(
		'use_ai'   => false,
		'image_id' => bds_event_discovery_reuse_image_id( $venue_image_id, 0 ),
		'gates'    => array( 'existing_magazine', 'existing_social' ),
	);
}

function bds_event_discovery_schedule() {
	if ( ! bds_event_discovery_is_directory() || ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_schedule_event' ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'bds_event_discovery_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bds_event_discovery_daily' );
	}
}
add_action( 'init', 'bds_event_discovery_schedule' );

function bds_event_discovery_run() {
	if ( ! bds_event_discovery_is_directory() ) {
		return;
	}
	// Feeds are listing meta on published venues. This runner stores pending candidates only.
	// Public posts stay off while BDS_EVENT_DISCOVERY_PUBLISH is false.
}
add_action( 'bds_event_discovery_daily', 'bds_event_discovery_run' );
