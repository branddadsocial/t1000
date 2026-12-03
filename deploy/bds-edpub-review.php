<?php
/**
 * Review storage for BrandDad Editorial Publication Approval. Loaded by bds-editorial-publish-mu.php.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'bds_edpub_prepare' ) ) {
	return;
}

/**
 * Apply terms and a licensed image only when every hold is clear. Status is not touched.
 *
 * @param WP_Post              $post  Post.
 * @param array<string,mixed>  $check Checks.
 * @return array<string,mixed>
 */
function bds_edpub_prepare( WP_Post $post, $check ) {
	$terms = $check['terms'];
	$image = $check['image'];
	$image['attached'] = false;
	if ( empty( $check['eligible'] ) || 'publish' === $post->post_status ) {
		$check['terms'] = $terms;
		$check['image'] = $image;
		return $check;
	}
	foreach ( array( 'categories' => 'category', 'tags' => 'post_tag', 'locations' => '' ) as $key => $taxonomy ) {
		if ( 'locations' === $key ) {
			$taxonomy = '';
			foreach ( array( 'location', 'bds_location' ) as $candidate ) {
				if ( taxonomy_exists( $candidate ) ) {
					$taxonomy = $candidate;
					break;
				}
			}
		}
		if ( '' === $taxonomy || empty( $terms[ $key ] ) || ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$ids = array();
		foreach ( $terms[ $key ] as $term ) {
			$ids[] = (int) $term['id'];
		}
		if ( $ids ) {
			wp_set_object_terms( (int) $post->ID, $ids, $taxonomy, true );
			$terms['applied'] = true;
		}
	}
	if ( ! empty( $image['licensed'] ) && (int) $image['attachment_id'] > 0 && bds_edpub_image_ok( (int) $image['attachment_id'] ) ) {
		if ( (int) get_post_thumbnail_id( $post ) !== (int) $image['attachment_id'] ) {
			set_post_thumbnail( (int) $post->ID, (int) $image['attachment_id'] );
		}
		$image['attached'] = (int) get_post_thumbnail_id( $post ) === (int) $image['attachment_id'];
	}
	$check['terms'] = $terms;
	$check['image'] = $image;
	return $check;
}

/**
 * @param WP_Post $post Post.
 * @param string  $key  Idempotency key.
 * @return array<string,mixed>
 */
function bds_edpub_review( WP_Post $post, $key ) {
	$before = (string) $post->post_status;
	$hash   = hash( 'sha256', $post->post_title . '|' . $post->post_content . '|' . $post->post_excerpt );
	$prior = get_post_meta( $post->ID, '_bds_edpub_plan', true );
	$old   = is_array( $prior ) && isset( $prior['hash'] ) ? (string) $prior['hash'] : '';
	if ( strlen( $old ) === strlen( $hash ) && hash_equals( $old, $hash ) ) {
		$prior['replayed'] = true;
		$fresh = get_post( $post->ID );
		$prior['status'] = $fresh instanceof WP_Post ? (string) $fresh->post_status : $before;
		$prior['status_changed'] = $prior['status'] !== $before;
		$prior['published'] = 'publish' === $prior['status'];
		$prior['auto_publish'] = defined( 'BDS_EDPUB_MODE' ) && 'gated' === BDS_EDPUB_MODE;
		return $prior;
	}

	$check = bds_edpub_prepare( $post, bds_edpub_checks( $post ) );
	if ( defined( 'BDS_EDPUB_MODE' ) && 'gated' === BDS_EDPUB_MODE && ! empty( $check['eligible'] ) && 'draft' === $post->post_status && function_exists( 'bds_edpub_commit_publish' ) ) {
		bds_edpub_commit_publish( (int) $post->ID );
	}
	$fresh = get_post( $post->ID );
	$status = $fresh instanceof WP_Post ? (string) $fresh->post_status : $before;
	$canonical = home_url( '/' . $post->post_name . '/' );
	$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$plan = array(
		'plugin'          => BDS_EDPUB_VER,
		'mode'            => BDS_EDPUB_MODE,
		'auto_publish'    => false,
		'published'       => false,
		'status'          => $status,
		'status_changed'  => $status !== $before,
		'eligible'        => (bool) $check['eligible'],
		'decision'        => ( 'publish' === $status && ! empty( $check['eligible'] ) ) ? 'published' : ( ! empty( $check['eligible'] ) ? 'eligible_held' : 'manual' ),
		'replayed'        => false,
		'slug'            => (string) $post->post_name,
		'id'              => (int) $post->ID,
		'canonical'       => $canonical,
		'holds'           => $check['holds'],
		'checks'          => $check['checks'],
		'terms'           => $check['terms'],
		'image'           => $check['image'],
		'sitemap'         => array(
			'included' => 'publish' === $status,
			'url'      => home_url( '/bds-sitemap.xml' ),
			'rule'     => 'published_posts_only',
		),
		'promotion'       => array(
			'promote'              => false,
			'queued'               => false,
			'reason'               => 'publish' === $status ? 'calendar_cap_one_per_platform_day' : 'held',
			'captions'             => 'publish' === $status && function_exists( 'bds_edpub_captions' ) ? bds_edpub_captions( $fresh instanceof WP_Post ? $fresh : $post ) : array(),
			'fs_poster'            => 'disabled',
			'mymarky'              => 'existing_calendar_unchanged',
			'platforms'            => array( 'facebook', 'instagram', 'linkedin_company' ),
			'dedupe_key'           => hash( 'sha256', strtolower( $host ) . '|' . $post->post_name ),
			'scenarios_unchanged'  => array( 5078294, 5078295, 1717130 ),
			'max_per_brand_platform_day' => 1,
		),
		'hash'            => $hash,
		'idempotency_key' => $key,
	);
	$plan['event'] = bds_edpub_event( $post, $plan );
	update_post_meta( $post->ID, '_bds_edpub_plan', $plan );
	$history = get_post_meta( $post->ID, '_bds_edpub_history', true );
	if ( ! is_array( $history ) ) {
		$history = array();
	}
	$history[] = array(
		'at'        => $plan['event']['occurred_at'],
		'user_id'   => (int) get_current_user_id(),
		'decision'  => $plan['decision'],
		'eligible'  => $plan['eligible'],
		'holds'     => $plan['holds'],
		'hash'      => $hash,
		'published' => 'publish' === $status,
	);
	if ( count( $history ) > 12 ) {
		$history = array_slice( $history, -12 );
	}
	update_post_meta( $post->ID, '_bds_edpub_history', $history );
	unset( $plan['hash'] );
	return $plan;
}

/**
 * @param WP_Post             $post Post.
 * @param array<string,mixed> $plan Plan.
 * @return array<string,mixed>
 */
function bds_edpub_event( WP_Post $post, $plan ) {
	$hash   = isset( $plan['hash'] ) ? (string) $plan['hash'] : '';
	$status = isset( $plan['status'] ) ? (string) $plan['status'] : (string) $post->post_status;
	$public = 'publish' === $status;
	return array(
		'id'           => 'edpub-' . (int) $post->ID . '-' . substr( $hash, 0, 12 ),
		'type'         => $public ? 'publication.published' : 'publication.held',
		'occurred_at'  => gmdate( 'c' ),
		'slug'         => (string) $post->post_name,
		'post_id'      => (int) $post->ID,
		'status'       => $status,
		'eligible'     => (bool) $plan['eligible'],
		'promote'      => false,
		'platforms'    => array(),
		'canonical'    => (string) $plan['canonical'],
		'duplicate'    => in_array( 'duplicate_title', $plan['holds'], true ) || in_array( 'already_public', $plan['holds'], true ),
		'mode'         => defined( 'BDS_EDPUB_MODE' ) ? BDS_EDPUB_MODE : 'gated',
	);
}
