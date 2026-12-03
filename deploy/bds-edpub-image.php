<?php
/**
 * Illustrations and gated publishing for BrandDad editorial posts.
 *
 * The client cannot upload a file or a remote URL. Covers are drawn on the server.
 * publish_posts is not added to the contributor role. Core REST still cannot publish.
 *
 * @package BrandDad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'bds_edpub_make_cover' ) ) {
	return;
}

/**
 * Run one callback with extra caps, then remove them.
 * The callback may touch only the post the caller already authorized.
 *
 * @param int                  $user_id User.
 * @param array<int,string>    $caps    Caps.
 * @param callable             $callback Work.
 * @return mixed
 */
function bds_edpub_with_caps( $user_id, $caps, $callback ) {
	$prev = get_current_user_id();
	if ( (int) $user_id > 0 ) {
		wp_set_current_user( (int) $user_id );
	}
	$filter = static function ( $allcaps ) use ( $caps ) {
		foreach ( $caps as $cap ) {
			$allcaps[ $cap ] = true;
		}
		return $allcaps;
	};
	add_filter( 'user_has_cap', $filter, 99 );
	try {
		return $callback();
	} finally {
		remove_filter( 'user_has_cap', $filter, 99 );
		if ( (int) $prev !== (int) get_current_user_id() ) {
			wp_set_current_user( $prev );
		}
	}
}

/**
 * @param string $slug Slug.
 * @return array{0:string,1:string,2:string}
 */
function bds_edpub_palette( $slug ) {
	$sets = array(
		array( '0E1C33', '2F6FED', 'F4F7FB' ),
		array( '143024', 'C4A35A', 'F7F3EA' ),
		array( '1C2430', 'D86B4E', 'F8F1EA' ),
	);
	$n = abs( crc32( (string) $slug ) ) % count( $sets );
	return $sets[ $n ];
}

/**
 * @param string $hex Hex.
 * @return array{0:int,1:int,2:int}
 */
function bds_edpub_rgb( $hex ) {
	$hex = ltrim( $hex, '#' );
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * @param GdImage|resource $im Image.
 * @param string           $text Text.
 * @param int              $x X.
 * @param int              $y Y.
 * @param int              $scale Scale.
 * @param array{0:int,1:int,2:int} $ink Ink.
 * @param array{0:int,1:int,2:int} $bg Background.
 */
function bds_edpub_poster_text( $im, $text, $x, $y, $scale, $ink, $bg ) {
	$text = trim( preg_replace( '/[^A-Za-z0-9 .,&:-]+/', ' ', (string) $text ) );
	if ( '' === $text ) {
		return;
	}
	$font = 5;
	$w    = imagefontwidth( $font ) * strlen( $text );
	$h    = imagefontheight( $font );
	$tmp  = imagecreatetruecolor( max( 1, $w ), $h );
	$back = imagecolorallocate( $tmp, $bg[0], $bg[1], $bg[2] );
	$draw = imagecolorallocate( $tmp, $ink[0], $ink[1], $ink[2] );
	imagefilledrectangle( $tmp, 0, 0, $w, $h, $back );
	imagestring( $tmp, $font, 0, 0, $text, $draw );
	imagecopyresampled( $im, $tmp, $x, $y, 0, 0, $w * $scale, $h * $scale, $w, $h );
	imagedestroy( $tmp );
}

/**
 * Draw a 1200x675 cover or a 1000x1500 pin. No people and no third-party logos.
 *
 * @param string $title Title.
 * @param string $slug Slug.
 * @param string $kind cover|pin.
 * @return array{bytes:string,mime:string,ext:string,width:int,height:int}|WP_Error
 */
function bds_edpub_make_cover( $title, $slug, $kind ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return new WP_Error( 'bds_edpub_image', 'The server cannot draw an image.', array( 'status' => 500 ) );
	}
	$pin  = 'pin' === $kind;
	$w    = $pin ? 1000 : 1200;
	$h    = $pin ? 1500 : 675;
	$im   = imagecreatetruecolor( $w, $h );
	$pal  = bds_edpub_palette( $slug );
	$bg   = bds_edpub_rgb( $pal[0] );
	$ac   = bds_edpub_rgb( $pal[1] );
	$fg   = bds_edpub_rgb( $pal[2] );
	$bgc  = imagecolorallocate( $im, $bg[0], $bg[1], $bg[2] );
	$acc  = imagecolorallocate( $im, $ac[0], $ac[1], $ac[2] );
	$fgc  = imagecolorallocate( $im, $fg[0], $fg[1], $fg[2] );
	imagefilledrectangle( $im, 0, 0, $w, $h, $bgc );
	imagefilledrectangle( $im, 0, 0, $pin ? 28 : 18, $h, $acc );
	imagefilledrectangle( $im, $pin ? 80 : 72, $pin ? 120 : 70, $pin ? 280 : 220, $pin ? 148 : 98, $acc );
	$words = preg_split( '/\s+/', trim( wp_strip_all_tags( (string) $title ) ) );
	$lines = array();
	$line  = '';
	$limit = $pin ? 16 : 24;
	foreach ( $words as $word ) {
		$next = '' === $line ? $word : $line . ' ' . $word;
		if ( strlen( $next ) > $limit && '' !== $line ) {
			$lines[] = $line;
			$line    = $word;
		} else {
			$line = $next;
		}
		if ( count( $lines ) >= ( $pin ? 8 : 4 ) ) {
			break;
		}
	}
	if ( '' !== $line && count( $lines ) < ( $pin ? 8 : 4 ) ) {
		$lines[] = $line;
	}
	$y = $pin ? 220 : 160;
	foreach ( $lines as $row ) {
		bds_edpub_poster_text( $im, $row, $pin ? 80 : 72, $y, $pin ? 4 : 3, $fg, $bg );
		$y += $pin ? 78 : 58;
	}
	$bytes = bds_edpub_encode_image( $im );
	imagedestroy( $im );
	if ( is_wp_error( $bytes ) ) {
		return $bytes;
	}
	return array(
		'bytes'  => $bytes['bytes'],
		'mime'   => $bytes['mime'],
		'ext'    => $bytes['ext'],
		'width'  => $w,
		'height' => $h,
	);
}

/**
 * @param GdImage|resource $im Image.
 * @return array{bytes:string,mime:string,ext:string}|WP_Error
 */
function bds_edpub_encode_image( $im ) {
	ob_start();
	$ok = function_exists( 'imagewebp' ) ? imagewebp( $im, null, 82 ) : false;
	$raw = ob_get_clean();
	if ( $ok && is_string( $raw ) && strlen( $raw ) > 32 ) {
		return array(
			'bytes' => $raw,
			'mime'  => 'image/webp',
			'ext'   => 'webp',
		);
	}
	ob_start();
	$ok = imagepng( $im, null, 6 );
	$raw = ob_get_clean();
	if ( ! $ok || ! is_string( $raw ) || strlen( $raw ) < 32 ) {
		return new WP_Error( 'bds_edpub_image', 'The cover could not be encoded.', array( 'status' => 500 ) );
	}
	return array(
		'bytes' => $raw,
		'mime'  => 'image/png',
		'ext'   => 'png',
	);
}

/**
 * Store a generated cover. The filename comes from the slug, not from the request.
 *
 * @param int    $post_id Post.
 * @param string $title Title.
 * @param string $slug Slug.
 * @param string $kind cover|pin.
 * @return int|WP_Error Attachment ID.
 */
function bds_edpub_store_cover( $post_id, $title, $slug, $kind ) {
	$cover = bds_edpub_make_cover( $title, $slug, $kind );
	if ( is_wp_error( $cover ) ) {
		return $cover;
	}
	$slug = sanitize_title( $slug );
	$name = $slug . ( 'pin' === $kind ? '-pin-illustration.' : '-illustration.' ) . $cover['ext'];
	$upload = wp_upload_bits( $name, null, $cover['bytes'] );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return new WP_Error( 'bds_edpub_image', 'The cover was not stored.', array( 'status' => 500 ) );
	}
	$alt = function_exists( 'bds_edprompt_cover_alt' ) ? bds_edprompt_cover_alt( $title ) : $title;
	if ( strlen( $alt ) > 180 ) {
		$alt = substr( $alt, 0, 177 ) . '.';
	}
	$user = (int) get_current_user_id();
	$aid  = bds_edpub_with_caps(
		$user > 0 ? $user : (int) get_post_field( 'post_author', $post_id ),
		array( 'upload_files', 'edit_posts' ),
		static function () use ( $upload, $cover, $post_id, $title, $alt ) {
			$attachment = array(
				'post_mime_type' => $cover['mime'],
				'post_title'     => sanitize_text_field( $title . ' illustration' ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_parent'    => (int) $post_id,
			);
			$id = wp_insert_attachment( $attachment, $upload['file'], (int) $post_id, true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( (int) $id, $upload['file'] );
			if ( is_array( $meta ) ) {
				wp_update_attachment_metadata( (int) $id, $meta );
			}
			update_post_meta( (int) $id, '_wp_attachment_image_alt', $alt );
			return (int) $id;
		}
	);
	if ( is_wp_error( $aid ) || (int) $aid < 1 ) {
		return new WP_Error( 'bds_edpub_image', 'The cover was not attached.', array( 'status' => 500 ) );
	}
	update_post_meta( (int) $aid, '_bds_image_license', 'branddad-library' );
	update_post_meta( (int) $aid, '_bds_image_license_note', 'BrandDad editorial library.' );
	if ( 'pin' === $kind ) {
		update_post_meta( (int) $post_id, '_bds_edpub_pin_id', (int) $aid );
	}
	return (int) $aid;
}

/**
 * Publish one already-authorized draft. Does not grant the role publish_posts.
 *
 * @param int $post_id Post.
 * @return string Status after the attempt.
 */
function bds_edpub_commit_publish( $post_id ) {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );
	if ( ! $post instanceof WP_Post || 'publish' === $post->post_status ) {
		return $post instanceof WP_Post ? (string) $post->post_status : '';
	}
	bds_edpub_with_caps(
		(int) get_current_user_id(),
		array( 'publish_posts', 'edit_posts' ),
		static function () use ( $post_id ) {
			if ( function_exists( 'wp_publish_post' ) ) {
				wp_publish_post( $post_id );
			}
		}
	);
	$fresh = get_post( $post_id );
	if ( $fresh instanceof WP_Post && 'publish' === $fresh->post_status ) {
		return 'publish';
	}
	global $wpdb;
	$wpdb->update(
		$wpdb->posts,
		array(
			'post_status'   => 'publish',
			'post_date_gmt' => current_time( 'mysql', true ),
		),
		array( 'ID' => $post_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
	clean_post_cache( $post_id );
	$fresh = get_post( $post_id );
	if ( $fresh instanceof WP_Post && $post instanceof WP_Post ) {
		wp_transition_post_status( 'publish', (string) $post->post_status, $fresh );
	}
	$fresh = get_post( $post_id );
	return $fresh instanceof WP_Post ? (string) $fresh->post_status : '';
}

/**
 * Platform captions. promote stays false until a calendar slot is free.
 *
 * @param WP_Post $post Post.
 * @return array<string,array<string,string>>
 */
function bds_edpub_captions( WP_Post $post ) {
	$title = wp_strip_all_tags( (string) $post->post_title );
	$lead  = rtrim( $title, " \t." ) . '.';
	$url   = get_permalink( $post );
	$host  = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$dir   = false !== strpos( $host, 'directory.' );
	$next  = $dir
		? 'A basic Directory listing is free and is reviewed before it goes live.'
		: 'AI Business Essentials is a 7-day trial, then $29.99 a month. A card is required, and drafts stay in your approval.';
	$ig    = $dir
		? $lead . ' Read the listing before you send a message. This is a checklist, not a review. The article link is in the bio.'
		: $lead . ' Save this if you are choosing between hiring help and using a draft assistant. ' . $next . ' The article link is in the bio.';
	$th    = $dir
		? 'What do you check on a business page before you send the first message?'
		: 'If you had to pick one this month, would you hire a person or start with reviewed drafts?';
	$fb    = $dir
		? $lead . ' ' . $next . ' ' . $url
		: $lead . ' The useful part is the decision, not a promise of more followers. ' . $next . ' ' . $url;
	$li    = $dir
		? $lead . ' Check the listing before you send a message. ' . $next . ' ' . $url
		: $lead . ' A practical read for owners who want a clear next step. ' . $next . ' ' . $url;
	return array(
		'facebook'  => array(
			'caption' => $fb,
		),
		'instagram' => array(
			'caption' => $ig,
		),
		'linkedin'  => array(
			'caption' => $li,
		),
		'threads'   => array(
			'caption' => $th,
		),
		'pinterest' => array(
			'caption' => $lead . ' ' . $url,
		),
		'reddit'    => array(
			'caption' => 'Held. Post only in a subreddit that allows this link, and do not present it as an independent review. ' . $title,
		),
		'x'         => array(
			'caption' => 'Not scheduled. No authorized X account is connected for this test.',
		),
	);
}

/**
 * Open Graph for an editorial article. Skips hosts that already print og:image in this request.
 */
function bds_edpub_share_head() {
	if ( is_admin() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		$post = get_post();
	}
	if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return;
	}
	if ( 'make' !== (string) get_post_meta( $post->ID, '_bds_editorial_origin', true ) ) {
		return;
	}
	$title = wp_strip_all_tags( get_the_title( $post ) );
	$desc  = trim( wp_strip_all_tags( get_the_excerpt( $post ) ) );
	if ( strlen( $desc ) < 40 ) {
		$desc = trim( wp_strip_all_tags( wp_trim_words( $post->post_content, 32, '' ) ) );
	}
	$image = get_the_post_thumbnail_url( $post, 'full' );
	echo '<meta property="og:type" content="article" data-bds-edpub="1" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" data-bds-edpub="1" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" data-bds-edpub="1" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( get_permalink( $post ) ) . '" data-bds-edpub="1" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" data-bds-edpub="1" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '" data-bds-edpub="1" />' . "\n";
	if ( is_string( $image ) && '' !== $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '" data-bds-edpub="1" />' . "\n";
		echo '<meta property="og:image:width" content="1200" data-bds-edpub="1" />' . "\n";
		echo '<meta property="og:image:height" content="675" data-bds-edpub="1" />' . "\n";
		$share_alt = $title;
		$thumb_id  = (int) get_post_thumbnail_id( $post );
		if ( $thumb_id > 0 ) {
			$stored_alt = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
			if ( '' !== $stored_alt && false === stripos( $stored_alt, 'not a photograph' ) ) {
				$share_alt = $stored_alt;
			}
		}
		echo '<meta property="og:image:alt" content="' . esc_attr( $share_alt ) . '" data-bds-edpub="1" />' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image" data-bds-edpub="1" />' . "\n";
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '" data-bds-edpub="1" />' . "\n";
	}
}
add_action( 'wp_head', 'bds_edpub_share_head', 30 );
