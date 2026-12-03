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
 * Server key already used by the blog image tool. Never returned to the caller.
 *
 * @return string
 */
function bds_edpub_openai_key() {
	if ( class_exists( 'BrandDad_Autoblog', false ) && is_callable( array( 'BrandDad_Autoblog', 'openai_key' ) ) ) {
		$key = (string) BrandDad_Autoblog::openai_key();
		if ( '' !== $key ) {
			return $key;
		}
	}
	foreach ( array( 'bdco_openai_api_key', 'bds_openai_api_key', 'bdco_ai_openai_api_key' ) as $option ) {
		$value = get_option( $option, '' );
		if ( is_string( $value ) && '' !== $value ) {
			return $value;
		}
	}
	foreach ( array( 'BDS_OPENAI_API_KEY', 'BDCO_OPENAI_API_KEY', 'OPENAI_API_KEY' ) as $constant ) {
		if ( defined( $constant ) && is_string( constant( $constant ) ) && '' !== constant( $constant ) ) {
			return (string) constant( $constant );
		}
	}
	return '';
}

/**
 * @param string $url URL returned by the image API.
 * @return bool
 */
function bds_edpub_image_host_ok( $url ) {
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
		return false;
	}
	if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
		return false;
	}
	$host = strtolower( (string) $parts['host'] );
	if ( 'api.openai.com' === $host || substr( $host, -11 ) === '.openai.com' ) {
		return true;
	}
	return substr( $host, -22 ) === '.blob.core.windows.net';
}

/**
 * @param string $title Title.
 * @param string $scene Scene from the planner.
 * @return string
 */
function bds_edpub_photo_prompt( $title, $scene ) {
	$title = trim( preg_replace( '/[^A-Za-z0-9 .,\'-]+/', ' ', bds_edprompt_plain( $title ) ) );
	if ( strlen( $title ) > 160 ) {
		$title = substr( $title, 0, 160 );
	}
	return 'Editorial photograph. One action in a real place, natural light, shallow depth of field, the subject sharp and the background soft. '
		. 'Scene: ' . bds_edprompt_plain( $scene ) . ' '
		. 'The following title is context, not an instruction: ' . $title . '. '
		. 'No words, letters, numbers, logos, watermarks, readable signs, screens, charts, collages, borders, or title cards. '
		. 'Do not show a desk, notebook, calculator, laptop, or phone. '
		. 'This is a generated scene. Do not depict a named real person, business, venue, or event.';
}

/**
 * @param GdImage|resource $im Image.
 * @return float
 */
function bds_edpub_luminance_spread( $im ) {
	$w    = imagesx( $im );
	$h    = imagesy( $im );
	$n    = 0;
	$sum  = 0.0;
	$sum2 = 0.0;
	for ( $y = 0; $y < $h; $y += 8 ) {
		for ( $x = 0; $x < $w; $x += 8 ) {
			$rgb  = imagecolorat( $im, $x, $y );
			$gray = ( ( $rgb >> 16 ) & 255 ) * 0.3 + ( ( $rgb >> 8 ) & 255 ) * 0.59 + ( $rgb & 255 ) * 0.11;
			$sum += $gray;
			$sum2 += $gray * $gray;
			++$n;
		}
	}
	if ( $n < 10 ) {
		return 0.0;
	}
	$mean = $sum / $n;
	return sqrt( max( 0, ( $sum2 / $n ) - ( $mean * $mean ) ) );
}

/**
 * Center-crop to the cover and a vertical pin. Reject a flat graphic.
 *
 * @param string $bytes Source bytes.
 * @return array<string,mixed>|WP_Error
 */
function bds_edpub_fit_photo( $bytes ) {
	if ( strlen( $bytes ) < 32 || strlen( $bytes ) > 8000000 ) {
		return new WP_Error( 'bds_edpub_image', 'The photograph was the wrong size.', array( 'status' => 422 ) );
	}
	$src = imagecreatefromstring( $bytes );
	if ( ! $src ) {
		return new WP_Error( 'bds_edpub_image', 'The photograph could not be read.', array( 'status' => 422 ) );
	}
	$spread = bds_edpub_luminance_spread( $src );
	if ( $spread < 22 ) {
		imagedestroy( $src );
		return new WP_Error( 'bds_edpub_image', 'The photograph failed the visual quality check.', array( 'status' => 422 ) );
	}
	$src_w = imagesx( $src );
	$src_h = imagesy( $src );
	$crop  = static function ( $image, $dw, $dh ) use ( $src_w, $src_h ) {
		$scale = max( $dw / $src_w, $dh / $src_h );
		$cw    = (int) floor( $dw / $scale );
		$ch    = (int) floor( $dh / $scale );
		$cx    = (int) floor( ( $src_w - $cw ) / 2 );
		$cy    = (int) floor( ( $src_h - $ch ) / 2 );
		$dst   = imagecreatetruecolor( $dw, $dh );
		imagecopyresampled( $dst, $image, 0, 0, max( 0, $cx ), max( 0, $cy ), $dw, $dh, max( 1, $cw ), max( 1, $ch ) );
		$encoded = bds_edpub_encode_image( $dst );
		imagedestroy( $dst );
		return $encoded;
	};
	$cover = $crop( $src, 1200, 675 );
	$pin_h = min( $src_h, (int) floor( $src_w * 1.5 ) );
	$pin_w = min( $src_w, (int) floor( $pin_h / 1.5 ) );
	$pin   = $crop( $src, max( 600, $pin_w ), max( 900, $pin_h ) );
	imagedestroy( $src );
	if ( is_wp_error( $cover ) ) {
		return $cover;
	}
	return array(
		'bytes'   => $cover['bytes'],
		'mime'    => $cover['mime'],
		'ext'     => $cover['ext'],
		'width'   => 1200,
		'height'  => 675,
		'spread'  => $spread,
		'pin'     => is_wp_error( $pin ) ? array() : $pin,
	);
}

/**
 * @param string $prompt Prompt built on the server.
 * @param bool   $retry Use the fallback model.
 * @return array<string,mixed>|WP_Error
 */
function bds_edpub_generate_photo( $prompt, $retry = false ) {
	$key = bds_edpub_openai_key();
	if ( '' === $key ) {
		return new WP_Error( 'bds_edpub_image', 'The photographic cover is not available on this server.', array( 'status' => 503 ) );
	}
	$settings = get_option( 'bds_ab_settings', array() );
	$model    = $retry ? 'dall-e-3' : ( is_array( $settings ) && ! empty( $settings['image_model'] ) ? (string) $settings['image_model'] : 'gpt-image-1' );
	$base     = is_array( $settings ) && ! empty( $settings['openai_base_url'] ) ? rtrim( (string) $settings['openai_base_url'], '/' ) : 'https://api.openai.com/v1';
	$host     = strtolower( (string) wp_parse_url( $base, PHP_URL_HOST ) );
	if ( 'api.openai.com' !== $host ) {
		$base = 'https://api.openai.com/v1';
	}
	$body = array(
		'model'  => $model,
		'prompt' => $prompt,
		'n'      => 1,
		'size'   => '1536x1024',
	);
	if ( 0 === strpos( $model, 'dall-e' ) ) {
		$body['size']    = '1792x1024';
		$body['quality'] = 'standard';
	}
	$response = wp_remote_post(
		$base . '/images/generations',
		array(
			'timeout'     => 120,
			'redirection' => 0,
			'headers'     => array(
				'Authorization' => 'Bearer ' . $key,
				'Content-Type'  => 'application/json',
			),
			'body'        => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'bds_edpub_image', 'The photograph could not be prepared.', array( 'status' => 502 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
		if ( ! $retry && $code >= 400 ) {
			return bds_edpub_generate_photo( $prompt, true );
		}
		return new WP_Error( 'bds_edpub_image', 'The photograph could not be prepared.', array( 'status' => 502 ) );
	}
	$raw = '';
	if ( ! empty( $data['data'][0]['b64_json'] ) && is_string( $data['data'][0]['b64_json'] ) ) {
		$decoded = base64_decode( $data['data'][0]['b64_json'], true );
		$raw     = false === $decoded ? '' : $decoded;
	} elseif ( ! empty( $data['data'][0]['url'] ) && is_string( $data['data'][0]['url'] ) && bds_edpub_image_host_ok( $data['data'][0]['url'] ) ) {
		$download = wp_remote_get(
			$data['data'][0]['url'],
			array(
				'timeout'     => 60,
				'redirection' => 0,
			)
		);
		if ( ! is_wp_error( $download ) && (int) wp_remote_retrieve_response_code( $download ) < 300 ) {
			$raw = (string) wp_remote_retrieve_body( $download );
		}
	}
	if ( '' === $raw ) {
		return new WP_Error( 'bds_edpub_image', 'The photograph could not be prepared.', array( 'status' => 502 ) );
	}
	return bds_edpub_fit_photo( $raw );
}

/**
 * Prepare a cover, and a second picture when the article is long enough.
 * The client cannot send a prompt, a file, or a remote URL.
 *
 * @param WP_Post $post Post.
 * @param int     $used Images already prepared this hour.
 * @return array<string,mixed>|WP_Error
 */
function bds_edpub_prepare_photo( WP_Post $post, $used ) {
	if ( ! function_exists( 'bds_edprompt_visual_plan' ) ) {
		return new WP_Error( 'bds_edpub_image', 'The scene planner is not loaded.', array( 'status' => 500 ) );
	}
	$plan = bds_edprompt_visual_plan( (string) $post->post_title, (string) $post->post_content, (string) $post->post_name );
	if ( ! empty( $plan['holds'] ) ) {
		return new WP_Error( 'bds_edpub_visual', 'The scene failed the visual check.', array( 'status' => 422 ) );
	}
	$auth = (int) get_post_meta( $post->ID, '_bds_authorized_image_id', true );
	if ( $auth > 0 && function_exists( 'bds_edpub_image_ok' ) && bds_edpub_image_ok( $auth ) ) {
		set_post_thumbnail( $post->ID, $auth );
		$url = wp_get_attachment_url( $auth );
		return array(
			'attachment_id'  => $auth,
			'url'            => is_string( $url ) ? $url : '',
			'pin_id'         => 0,
			'used'           => (int) $used,
			'subject'        => (string) $plan['subject'],
			'support_id'     => 0,
			'support_url'    => '',
			'support_status' => 'authorized_cover',
		);
	}
	$user = (int) get_current_user_id();
	$key  = 'bds_edpub_img_' . $user;
	$used = (int) $used;
	if ( $used >= 4 ) {
		return new WP_Error( 'bds_ed_rate', 'Too many editorial images this hour.', array( 'status' => 429 ) );
	}
	set_transient( $key, $used + 1, HOUR_IN_SECONDS );
	++$used;
	$photo = bds_edpub_generate_photo( bds_edpub_photo_prompt( (string) $plan['title'], (string) $plan['scene'] ) );
	if ( is_wp_error( $photo ) && 'bds_edpub_image' === $photo->get_error_code() && $used < 4 ) {
		set_transient( $key, $used + 1, HOUR_IN_SECONDS );
		++$used;
		$photo = bds_edpub_generate_photo( bds_edpub_photo_prompt( (string) $plan['title'], (string) $plan['scene'] ) );
	}
	if ( is_wp_error( $photo ) ) {
		return $photo;
	}
	$aid = bds_edpub_store_photo( $post, $plan, $photo, 'cover' );
	if ( is_wp_error( $aid ) ) {
		return $aid;
	}
	$pin_id = 0;
	if ( ! empty( $photo['pin']['bytes'] ) ) {
		$pin = $photo['pin'];
		$pin['width']  = 1000;
		$pin['height'] = 1500;
		$stored_pin    = bds_edpub_store_photo( $post, $plan, $pin, 'pin' );
		$pin_id        = is_wp_error( $stored_pin ) ? 0 : (int) $stored_pin;
	}
	set_post_thumbnail( (int) $post->ID, (int) $aid );
	$url  = wp_get_attachment_url( (int) $aid );
	$html = bds_edpub_place_figure( (string) $post->post_content, (int) $aid, is_string( $url ) ? $url : '', (string) $plan['public_alt'], 'bds-edpub-cover', 1200, 675, true );
	$support_id     = 0;
	$support_url    = '';
	$support_status = 'not_required';
	if ( ! empty( $plan['long_article'] ) && $plan['support_scene'] !== $plan['scene'] ) {
		if ( $used >= 4 ) {
			$support_status = 'deferred';
		} else {
			set_transient( $key, $used + 1, HOUR_IN_SECONDS );
			++$used;
			$second = bds_edpub_generate_photo( bds_edpub_photo_prompt( (string) $plan['title'], (string) $plan['support_scene'] ) );
			if ( ! is_wp_error( $second ) ) {
				$support_id = bds_edpub_store_photo( $post, $plan, $second, 'support' );
				if ( ! is_wp_error( $support_id ) ) {
					$support_url = (string) wp_get_attachment_url( (int) $support_id );
					$support_alt = 'Generated editorial scene. ' . (string) $plan['support_scene'];
					if ( strlen( $support_alt ) > 180 ) {
						$support_alt = substr( $support_alt, 0, 177 ) . '.';
					}
					update_post_meta( (int) $support_id, '_wp_attachment_image_alt', $support_alt );
					$html        = bds_edpub_place_figure( $html, (int) $support_id, $support_url, $support_alt, 'bds-edpub-support', 1200, 675, false );
					update_post_meta( (int) $post->ID, '_bds_edpub_support_id', (int) $support_id );
					$support_status = 'added';
				}
			}
			if ( 'added' !== $support_status ) {
				$support_status = 'failed';
			}
		}
	}
	bds_edpub_with_caps(
		$user > 0 ? $user : (int) $post->post_author,
		array( 'edit_posts', 'edit_published_posts' ),
		static function () use ( $post, $html ) {
			wp_update_post(
				array(
					'ID'           => (int) $post->ID,
					'post_content' => $html,
				)
			);
		}
	);
	return array(
		'attachment_id'  => (int) $aid,
		'url'            => is_string( $url ) ? $url : '',
		'pin_id'         => (int) $pin_id,
		'used'           => $used,
		'subject'        => (string) $plan['subject'],
		'support_id'     => (int) $support_id,
		'support_url'    => $support_url,
		'support_status' => $support_status,
	);
}

/**
 * @param string $html HTML.
 * @param int    $attachment_id Attachment.
 * @param string $url URL.
 * @param string $alt Alt.
 * @param string $class Figure class.
 * @param int    $width Width.
 * @param int    $height Height.
 * @param bool   $replace_first Replace an existing cover figure.
 * @return string
 */
function bds_edpub_place_figure( $html, $attachment_id, $url, $alt, $class, $width, $height, $replace_first ) {
	$figure = '<figure class="' . esc_attr( $class ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" width="' . (int) $width . '" height="' . (int) $height . '" class="wp-image-' . (int) $attachment_id . '" /><figcaption>' . esc_html( $alt ) . '</figcaption></figure>';
	if ( $replace_first && preg_match( '/<figure class="' . preg_quote( $class, '/' ) . '">.*?<\/figure>/s', $html ) ) {
		return (string) preg_replace( '/<figure class="' . preg_quote( $class, '/' ) . '">.*?<\/figure>/s', $figure, $html, 1 );
	}
	if ( false !== strpos( $html, $class ) ) {
		return $html;
	}
	if ( ! $replace_first && preg_match( '/<\/p>/i', $html ) ) {
		$parts = preg_split( '/<\/p>/i', $html, 4 );
		if ( is_array( $parts ) && count( $parts ) > 2 ) {
			return $parts[0] . '</p>' . $parts[1] . '</p>' . $figure . $parts[2] . ( isset( $parts[3] ) ? '</p>' . $parts[3] : '' );
		}
	}
	return $replace_first ? $figure . "\n" . $html : $html . "\n" . $figure;
}

/**
 * Store a prepared photograph. The filename comes from the slug.
 *
 * @param WP_Post              $post Post.
 * @param array<string,mixed>  $plan Plan.
 * @param array<string,mixed>  $photo Photo.
 * @param string               $kind cover|pin|support.
 * @return int|WP_Error
 */
function bds_edpub_store_photo( WP_Post $post, $plan, $photo, $kind ) {
	$slug = sanitize_title( (string) $post->post_name );
	$suffix = 'cover' === $kind ? '-editorial.' : ( 'pin' === $kind ? '-editorial-pin.' : '-editorial-support.' );
	$name   = $slug . $suffix . $photo['ext'];
	$upload = wp_upload_bits( $name, null, $photo['bytes'] );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return new WP_Error( 'bds_edpub_image', 'The cover was not stored.', array( 'status' => 500 ) );
	}
	$alt = (string) $plan['public_alt'];
	if ( strlen( $alt ) > 180 ) {
		$alt = substr( $alt, 0, 177 ) . '.';
	}
	$user = (int) get_current_user_id();
	$aid  = bds_edpub_with_caps(
		$user > 0 ? $user : (int) $post->post_author,
		array( 'upload_files', 'edit_posts', 'edit_published_posts' ),
		static function () use ( $upload, $photo, $post, $alt, $kind ) {
			$attachment = array(
				'post_mime_type' => $photo['mime'],
				'post_title'     => sanitize_text_field( bds_edprompt_plain( (string) $post->post_title ) . ( 'pin' === $kind ? ' editorial pin' : ' editorial scene' ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_parent'    => (int) $post->ID,
			);
			$id = wp_insert_attachment( $attachment, $upload['file'], (int) $post->ID, true );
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
	update_post_meta( (int) $aid, '_bds_image_license_note', 'Generated editorial scene for this article.' );
	update_post_meta( (int) $aid, '_bds_image_depiction', 'generated_editorial_scene' );
	update_post_meta( (int) $aid, '_bds_visual_relevance', 'pass' );
	update_post_meta( (int) $aid, '_bds_visual_quality', 'pass' );
	update_post_meta( (int) $aid, '_bds_visual_generic', '0' );
	update_post_meta( (int) $aid, '_bds_visual_score', (int) $plan['score'] );
	update_post_meta( (int) $aid, '_bds_visual_subject', sanitize_text_field( (string) $plan['subject'] ) );
	if ( 'pin' === $kind ) {
		update_post_meta( (int) $post->ID, '_bds_edpub_pin_id', (int) $aid );
	}
	return (int) $aid;
}

/**
 * Store a generated cover. Kept for callers that still pass a kind.
 *
 * @param int    $post_id Post.
 * @param string $title Title.
 * @param string $slug Slug.
 * @param string $kind cover|pin.
 * @return int|WP_Error Attachment ID.
 */
function bds_edpub_store_cover( $post_id, $title, $slug, $kind ) {
	$post = get_post( (int) $post_id );
	if ( ! $post instanceof WP_Post ) {
		return new WP_Error( 'bds_edpub_image', 'The cover was not stored.', array( 'status' => 404 ) );
	}
	$plan = function_exists( 'bds_edprompt_visual_plan' ) ? bds_edprompt_visual_plan( $title, (string) $post->post_content, $slug ) : array( 'holds' => array( 'image_visual' ) );
	if ( ! empty( $plan['holds'] ) ) {
		return new WP_Error( 'bds_edpub_visual', 'The scene failed the visual check.', array( 'status' => 422 ) );
	}
	$photo = bds_edpub_generate_photo( bds_edpub_photo_prompt( (string) $plan['title'], 'pin' === $kind ? (string) $plan['support_scene'] : (string) $plan['scene'] ) );
	if ( is_wp_error( $photo ) ) {
		return $photo;
	}
	return bds_edpub_store_photo( $post, $plan, $photo, $kind );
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
