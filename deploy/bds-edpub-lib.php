<?php
/**
 * Helpers for BrandDad Editorial Publication Approval. Loaded by bds-editorial-publish-mu.php.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'bds_edpub_checks' ) ) {
	return;
}

function bds_edpub_checks( WP_Post $post ) {
	$html  = (string) $post->post_content;
	$title = (string) $post->post_title;
	$plain = wp_strip_all_tags( $html );
	$plain = trim( preg_replace( '/\s+/', ' ', $plain ) );
	$hay   = strtolower( $title . ' ' . substr( $plain, 0, 8000 ) );
	$flat  = preg_replace( '/[^a-z0-9]+/', ' ', $hay );
	$holds = array();

	$personal = array( 'editors choice', 'i visited', 'my visit', 'personal essay' );
	$sensitive = array( 'guaranteed ranking', 'guaranteed removal', 'guaranteed leads', 'guaranteed followers', 'medical advice', 'investment advice', 'prescription', 'lawsuit' );
	$editors = false;
	foreach ( $personal as $needle ) {
		if ( false !== strpos( $flat, $needle ) ) {
			$editors = true;
			$holds[] = 'editors_choice';
			break;
		}
	}
	$sensitive_hit = false;
	if ( ! $editors ) {
		foreach ( $sensitive as $needle ) {
			if ( false !== strpos( $flat, $needle ) ) {
				$sensitive_hit = true;
				$holds[]       = 'sensitive_topic';
				break;
			}
		}
	}

	$identity = $editors ? 'manual' : 'not_applicable';
	$meta     = trim( (string) $post->post_excerpt );
	if ( strlen( $title ) < 8 || strlen( $title ) > 180 ) {
		$holds[] = 'seo_title';
	}
	if ( strlen( $meta ) < 40 || strlen( $meta ) > 300 ) {
		$holds[] = 'seo_meta';
	}
	$words = str_word_count( $plain );
	if ( $words < 120 ) {
		$holds[] = 'seo_length';
	}
	$format_ok = ( false !== stripos( $html, '<p' ) || false !== stripos( $html, '<h2' ) ) && false === stripos( $html, '<script' ) && strlen( $plain ) >= 40;
	if ( ! $format_ok ) {
		$holds[] = 'formatting';
	}

	$source = bds_edpub_source( $html );
	if ( 'verified_internal' !== $source ) {
		$holds[] = 'source';
	}
	if ( preg_match( '#href\s*=\s*["\']http://#i', $html ) ) {
		$holds[] = 'link_insecure';
	}

	$duplicate = bds_edpub_duplicate( $post );
	if ( $duplicate ) {
		$holds[] = 'duplicate_title';
	}
	if ( 'publish' === $post->post_status ) {
		$holds[] = 'already_public';
	}

	$image = bds_edpub_image( $post );
	if ( empty( $image['licensed'] ) ) {
		$holds[] = 'image_rights';
	} elseif ( empty( $image['visual_pass'] ) ) {
		$holds[] = 'image_visual';
	}

	$terms = bds_edpub_terms( $flat );
	if ( ! $terms['categories'] ) {
		$holds[] = 'category_unmatched';
	}

	$holds = array_values( array_unique( $holds ) );
	$seo_ok = ! array_intersect( $holds, array( 'seo_title', 'seo_meta', 'seo_length', 'formatting' ) );
	return array(
		'holds'    => $holds,
		'eligible' => array() === $holds,
		'checks'   => array(
			'editorial_review' => 'make_ready_draft',
			'identity'         => $identity,
			'duplicate'        => $duplicate,
			'source'           => $source,
			'seo'              => $seo_ok ? 'pass' : 'hold',
			'image_rights'     => ! empty( $image['licensed'] ) ? 'licensed' : (string) $image['status'],
			'visual_relevance' => isset( $image['visual_relevance'] ) ? (string) $image['visual_relevance'] : 'missing',
			'visual_quality'   => isset( $image['visual_quality'] ) ? (string) $image['visual_quality'] : 'missing',
			'depiction'        => isset( $image['depiction'] ) ? (string) $image['depiction'] : '',
			'formatting'       => $format_ok ? 'pass' : 'hold',
			'schema'           => ( $seo_ok && strlen( $meta ) >= 40 ) ? 'ready_on_publish' : 'hold',
			'sensitive'        => $sensitive_hit,
			'editors_choice'   => $editors,
		),
		'terms'    => $terms,
		'image'    => $image,
		'words'    => (int) $words,
	);
}

/**
 * https links on BrandDad hosts only. Nothing is fetched.
 *
 * @param string $html HTML.
 * @return string
 */
function bds_edpub_source( $html ) {
	if ( ! preg_match_all( '#https://[a-z0-9.-]+#i', (string) $html, $matches ) ) {
		return 'missing';
	}
	$allow = array(
		'branddad.social',
		'www.branddad.social',
		'directory.branddad.social',
		'branddad.co',
		'www.branddad.co',
		'hosttech.net',
		'www.hosttech.net',
	);
	foreach ( $matches[0] as $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( in_array( $host, $allow, true ) ) {
			return 'verified_internal';
		}
	}
	return 'unverified_external';
}

/**
 * @param WP_Post $post Post.
 * @return bool
 */
function bds_edpub_duplicate( WP_Post $post ) {
	global $wpdb;
	$id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft') AND ID <> %d AND post_title = %s LIMIT 1",
			'post',
			(int) $post->ID,
			(string) $post->post_title
		)
	);
	return $id > 0;
}

/**
 * A featured image counts only when the attachment is already on this site and carries a license note.
 * This function does not download, generate, or invent a license.
 *
 * @param WP_Post $post Post.
 * @return array<string,mixed>
 */
function bds_edpub_image( WP_Post $post ) {
	$ids = array();
	$thumb = (int) get_post_thumbnail_id( $post );
	if ( $thumb > 0 ) {
		$ids[] = $thumb;
	}
	if ( preg_match( '/wp-image-(\d+)/', (string) $post->post_content, $match ) ) {
		$ids[] = (int) $match[1];
	}
	foreach ( $ids as $id ) {
		$visual = bds_edpub_visual_meta( $id );
		if ( bds_edpub_image_ok( $id ) ) {
			return array(
				'status'            => 'licensed',
				'licensed'          => true,
				'attachment_id'     => $id,
				'generated'         => 'generated_editorial_scene' === $visual['depiction'],
				'visual_relevance'  => $visual['relevance'],
				'visual_quality'    => $visual['quality'],
				'visual_score'      => $visual['score'],
				'depiction'         => $visual['depiction'],
				'generic'           => $visual['generic'],
				'visual_pass'       => true,
			);
		}
	}
	$visual = bds_edpub_visual_meta( $thumb );
	return array(
		'status'           => $thumb > 0 ? 'unverified' : 'missing',
		'licensed'         => false,
		'attachment_id'    => $thumb,
		'generated'        => 'generated_editorial_scene' === $visual['depiction'],
		'visual_relevance' => $visual['relevance'],
		'visual_quality'   => $visual['quality'],
		'visual_score'     => $visual['score'],
		'depiction'        => $visual['depiction'],
		'generic'          => $visual['generic'],
		'visual_pass'      => false,
	);
}

/**
 * Visual decision stored on the attachment. Missing meta fails closed.
 *
 * @param int $attachment_id Attachment.
 * @return array{relevance:string,quality:string,depiction:string,generic:bool,score:int}
 */
function bds_edpub_visual_meta( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	if ( $attachment_id < 1 ) {
		return array(
			'relevance' => 'missing',
			'quality'   => 'missing',
			'depiction' => '',
			'generic'   => true,
			'score'     => 0,
		);
	}
	$generic = (string) get_post_meta( $attachment_id, '_bds_visual_generic', true );
	return array(
		'relevance' => (string) ( get_post_meta( $attachment_id, '_bds_visual_relevance', true ) ?: 'missing' ),
		'quality'   => (string) ( get_post_meta( $attachment_id, '_bds_visual_quality', true ) ?: 'missing' ),
		'depiction' => (string) get_post_meta( $attachment_id, '_bds_image_depiction', true ),
		'generic'   => '0' !== $generic,
		'score'     => (int) get_post_meta( $attachment_id, '_bds_visual_score', true ),
	);
}

/**
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function bds_edpub_image_ok( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	$attachment    = get_post( $attachment_id );
	if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
		return false;
	}
	$mime = (string) get_post_mime_type( $attachment_id );
	if ( 0 !== strpos( $mime, 'image/' ) || 'image/svg+xml' === $mime ) {
		return false;
	}
	$license = (string) get_post_meta( $attachment_id, '_bds_image_license', true );
	$note    = trim( (string) get_post_meta( $attachment_id, '_bds_image_license_note', true ) );
	$allowed = array( 'owned', 'cc-by', 'cc-by-sa', 'branddad-library' );
	if ( ! in_array( $license, $allowed, true ) || strlen( $note ) < 8 || strlen( $note ) > 180 ) {
		return false;
	}
	$url  = (string) wp_get_attachment_url( $attachment_id );
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$home = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( '' === $host || $host !== $home ) {
		return false;
	}
	$visual = bds_edpub_visual_meta( $attachment_id );
	if ( 'pass' !== $visual['relevance'] || 'pass' !== $visual['quality'] || $visual['generic'] ) {
		return false;
	}
	$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	if ( 'generated_editorial_scene' === $visual['depiction'] ) {
		return 0 === strpos( $alt, 'Generated editorial scene' );
	}
	if ( 'authorized_photograph' === $visual['depiction'] ) {
		return in_array( $license, array( 'owned', 'cc-by', 'cc-by-sa' ), true );
	}
	return false;
}

/**
 * Existing terms only. No term is created from the article text.
 *
 * @param string $hay Lowercase title and text.
 * @return array<string,mixed>
 */
function bds_edpub_terms( $hay ) {
	$maps = array(
		'category' => array(
			'seo'             => array( 'seo', 'search console', 'sitemap' ),
			'marketing'       => array( 'marketing', 'campaign' ),
			'directory'       => array( 'directory', 'listing' ),
			'small-business'  => array( 'small business', 'business owner' ),
			'local-discovery' => array( 'local business', 'before you message' ),
			'listings'        => array( 'listing' ),
			'travel'          => array( 'travel', 'hotel' ),
		),
		'post_tag' => array(
			'local-seo' => array( 'local seo', 'google business' ),
			'directory' => array( 'directory', 'listing' ),
			'marketing' => array( 'marketing', 'campaign' ),
		),
	);
	$out = array(
		'categories' => bds_edpub_match_terms( 'category', $maps['category'], $hay ),
		'tags'       => bds_edpub_match_terms( 'post_tag', $maps['post_tag'], $hay ),
		'locations'  => array(),
		'applied'    => false,
	);
	foreach ( array( 'location', 'bds_location' ) as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$places = array(
			'cancun'            => array( 'cancun' ),
			'playa-del-carmen'  => array( 'playa del carmen' ),
			'austin'            => array( 'austin' ),
			'texas'             => array( 'texas' ),
		);
		$out['locations'] = bds_edpub_match_terms( $taxonomy, $places, $hay );
		if ( $out['locations'] ) {
			break;
		}
	}
	return $out;
}

/**
 * @param string               $taxonomy Taxonomy.
 * @param array<string,array>  $map      Slug to needles.
 * @param string               $hay      Text.
 * @return array<int,array<string,mixed>>
 */
function bds_edpub_match_terms( $taxonomy, $map, $hay ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$found = array();
	foreach ( $map as $slug => $needles ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $hay, $needle ) ) {
				$found[] = array(
					'id'   => (int) $term->term_id,
					'slug' => (string) $term->slug,
				);
				break;
			}
		}
		if ( count( $found ) >= 3 ) {
			break;
		}
	}
	return $found;
}
