<?php
/**
 * Plugin Name: BrandDad Ecosystem Perf
 * Description: Safe front-end weight cuts - defer non-critical JS, lazy images, drop guest junk. Keeps Elementor/.co studio, Ask BrandDad, Woo checkout. Bounded auto-heal + disk/early HTML.
 * Version: 1.1.67
 * 1.1.67 — Preserve the current homepage hero H1 and demote its legacy discovery-section H1 before caching.
 * 1.1.66 — Treat the exact Directory root path as a writable homepage cache shell.
 *
 * Deploy to each site mu-plugins as: bd-ecosystem-perf-mu.php
 * Pair with aaa-bd-eco-early-html.php on Directory (early disk HIT before heavy MUs).
 * 1.1.65 — Cache and warm the current Directory home, categories, and locations indexes.
 * 1.1.64 — Strip unused-CSS dumps from homepage disk HTML before it is stored.
 * 1.1.63 — Do not disk-cache /contact-us/ so heading rewrites are not served stale.
 * 1.1.61 — Run the layout compositor at DOM ready instead of delaying it 12s;
 *          paired homepage scripts now use bounded early retries only.
 * 1.1.60 — Reuse public browse disk shells for attributed internal links.
 * 1.1.59 — Isolate all-listings cache by type/city/category; cache in_loc browse.
 * 1.1.58 — Global exact-URL StackCache purge; canonical heals; fail-closed privacy.
 * 1.1.57 — Shared cache privacy; producer CAS; redirect-safe refresh; exact hosts.
 * 1.1.56 — Race-safe refresh/invalidation queue; verified HTTPS exact-URL edge purge.
 * 1.1.55 — Quiet/load-gated product/listing refresh queue; bounded fallback warmer; exact-URL edge purge.
 * 1.1.51 — Directory guest home: one H1 in HTML (section bands demoted to h2).
 * 1.1.50 — Cache gen prod0825seo1 (Directory home one-H1 semantic HTML).
 * 1.1.49 — Signed Gyfty order handoff/session always bypasses shared HTML.
 * 1.1.48 — Guest home: drop unused Directorist/Elementor CSS (not just defer);
 *          strip Directorist auth aria-label vs visible-name mismatches.
 * Cache gen prod0823lh4.
 * 1.1.47 — Fix img attrs after self-closing slash; idempotent logo aria-label.
 * Cache gen prod0823lh3 (paired with early-html 1.1.42 MIA CDN bust).
 * 1.1.46 — Directory guest home: WebP+srcset, logo not LCP fetchpriority, one <main>,
 *          nameless-link labels, card CLS reserves; cache gen prod0823lh1.
 * 1.1.45 — Also do not ignore ?gift_guest= (dual-flag Gyfty Telegram links).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BD_ECO_PERF_VER' ) ) {
	return;
}
define( 'BD_ECO_PERF_VER', '1.1.67' );

/** Disk/early HTML cache generation stamp — bump to invalidate stale heavy objects. */
if ( ! defined( 'BD_ECO_HTML_CACHE_GEN' ) ) {
	define( 'BD_ECO_HTML_CACHE_GEN', 'prod1201dir06816' );
}

/**
 * Anonymous Directory search can be short-cached (keyed by query). Never use no-store
 * forever — that forced 30–40s full rebuilds on every search miss.
 */
add_action(
	'send_headers',
	static function () {
		if (
			! bd_eco_perf_is_directory()
			|| ! function_exists( 'bds_dir_shared_cache_private_request' )
			|| bds_dir_shared_cache_private_request()
			|| ( empty( $_GET['s'] ) && empty( $_GET['q'] ) )
		) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! headers_sent() && bd_eco_perf_front_guest() ) {
			header( 'Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=60', true );
			header( 'X-BD-Eco-Search: short-cache', true );
		}
	},
	0
);

/**
 * @return bool
 */
function bd_eco_perf_front_guest() {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}
	if ( is_user_logged_in() ) {
		return false;
	}
	return true;
}

/**
 * @return string
 */
function bd_eco_perf_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', $host );
	if ( '' !== $host ) {
		return $host;
	}
	return function_exists( 'home_url' ) ? strtolower( (string) parse_url( home_url( '/' ), PHP_URL_HOST ) ) : '';
}

/**
 * True on Directory hostname.
 *
 * @return bool
 */
function bd_eco_perf_is_directory() {
	return in_array( bd_eco_perf_host(), array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

/**
 * True on branddad.social storefront (not Directory).
 *
 * @return bool
 */
function bd_eco_perf_is_social() {
	$host = bd_eco_perf_host();
	return in_array( $host, array( 'branddad.social', 'www.branddad.social' ), true );
}

/**
 * Pages that truly need Woo storefront assets.
 *
 * @return bool
 */
function bd_eco_perf_needs_woo() {
	if ( ! function_exists( 'is_cart' ) ) {
		return false;
	}
	if ( is_cart() || is_checkout() || is_account_page() ) {
		return true;
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		return true;
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return true;
	}
	$qid = (int) get_queried_object_id();
	if ( $qid > 0 ) {
		$slug = (string) get_post_field( 'post_name', $qid );
		if ( $slug && preg_match( '/^(cart|checkout|my-account|shop|gift|gifts|marketplace|store)/i', $slug ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Woo surfaces that must never be disk/CDN cached (personalized cart/account HTML).
 * Guest product/shop views are cacheable separately.
 *
 * @return bool
 */
function bd_eco_perf_woo_private() {
	if ( ! function_exists( 'is_cart' ) ) {
		return false;
	}
	if ( is_cart() || is_checkout() || is_account_page() ) {
		return true;
	}
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return true;
	}
	$qid = (int) get_queried_object_id();
	if ( $qid > 0 ) {
		$slug = (string) get_post_field( 'post_name', $qid );
		if ( $slug && preg_match( '/^(cart|checkout|my-account)/i', $slug ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Guest Woo catalog pages safe for anonymous HTML cache (not cart/checkout).
 *
 * @return bool
 */
function bd_eco_perf_woo_guest_catalog() {
	if ( ! function_exists( 'is_product' ) ) {
		return false;
	}
	if ( is_product() ) {
		return true;
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}
	return false;
}

/**
 * @param string $handle
 * @return void
 */
function bd_eco_perf_drop_handle( $handle ) {
	wp_dequeue_script( $handle );
	wp_deregister_script( $handle );
	wp_dequeue_style( $handle );
	wp_deregister_style( $handle );
}

/**
 * CSS-only dequeue. Never touches scripts (JS audit owns wp_enqueue_script).
 *
 * @param string $handle Style handle.
 * @return void
 */
function bd_eco_perf_drop_style( $handle ) {
	wp_dequeue_style( $handle );
	wp_deregister_style( $handle );
}

/**
 * Script-only dequeue. Never touches styles (CSS audit owns wp_enqueue_style).
 *
 * @param string $handle Script handle.
 * @return void
 */
function bd_eco_perf_drop_script( $handle ) {
	wp_dequeue_script( $handle );
	wp_deregister_script( $handle );
}

/**
 * Social homepage: plugin CSS with no matching guest DOM (Woo/Gutenberg/Stripe
 * checkout/blocks). Keep on cart, checkout, account, shop, and on blog posts
 * that actually use Gutenberg. Does not edit Woo/Elementor plugin files.
 *
 * @return void
 */
function bd_eco_perf_social_home_drop_unused_css() {
	if ( ! bd_eco_perf_front_guest() || ! bd_eco_perf_is_social() ) {
		return;
	}
	if ( function_exists( 'bd_eco_perf_needs_woo' ) && bd_eco_perf_needs_woo() ) {
		return;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}
	$home_only = array(
		'wp-block-library',
		'woocommerce',
		'woocommerce-general',
		'woocommerce-layout',
		'woocommerce-smallscreen',
		'woocommerce-inline',
		'wc-blocks-style',
		'wc-blocks-vendors-style',
		'wc-stripe-blocks-checkout-style',
		// FA "regular" is not used in Social header/hero; brands/solid stay (social icons).
		'elementor-icons-fa-regular',
	);
	foreach ( $home_only as $handle ) {
		bd_eco_perf_drop_style( $handle );
	}
}

/**
 * Social homepage LCP is text (.bdh-lead), not an image. Hero already uses Arial.
 * Do not preload images. Keep one GA4 pixel. Correct Bing leftover alt (visual src stays BrandDad).
 *
 * @return void
 */
function bd_eco_perf_social_home_lcp_text() {
	if ( ! bd_eco_perf_front_guest() || ! bd_eco_perf_is_social() ) {
		return;
	}
	add_filter(
		'wp_get_attachment_image_attributes',
		static function ( $attr ) {
			if ( ! is_array( $attr ) ) {
				return $attr;
			}
			$alt = isset( $attr['alt'] ) ? (string) $attr['alt'] : '';
			if ( $alt && false !== stripos( $alt, 'bing' ) ) {
				$attr['alt'] = 'BrandDad Social';
			}
			return $attr;
		},
		20
	);
	add_filter(
		'elementor/widget/render_content',
		static function ( $content ) {
			if ( ! is_string( $content ) || false === stripos( $content, 'Bing logo' ) ) {
				return $content;
			}
			$out = preg_replace( '/alt="The Bing logo[^"]*"/i', 'alt="BrandDad Social"', $content );
			return is_string( $out ) ? $out : $content;
		},
		20
	);
}

add_action( 'wp', 'bd_eco_perf_social_home_lcp_text', 20 );

/**
 * Social homepage only: prefer existing WebP siblings for PNG/JPEG in uploads.
 * Creates missing siblings once via WP_Image_Editor when the original is on disk.
 * Does not restyle, does not rewrite JSON-LD, does not strip thumbnails.
 *
 * @return bool
 */
function bd_eco_perf_social_home_webp_on() {
	if ( ! function_exists( 'bd_eco_perf_front_guest' ) || ! bd_eco_perf_front_guest() ) {
		return false;
	}
	if ( ! bd_eco_perf_is_social() ) {
		return false;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return false;
	}
	return true;
}

/**
 * Guest homepage WebP + img-attr buffer (Social and Directory).
 *
 * @return bool
 */
function bd_eco_perf_home_webp_on() {
	if ( ! function_exists( 'bd_eco_perf_front_guest' ) || ! bd_eco_perf_front_guest() ) {
		return false;
	}
	if ( function_exists( 'bd_eco_perf_social_home_webp_on' ) && bd_eco_perf_social_home_webp_on() ) {
		return true;
	}
	return function_exists( 'bd_eco_perf_is_dir_guest_home' ) && bd_eco_perf_is_dir_guest_home();
}

/**
 * Map an uploads URL to an absolute path under wp-content/uploads.
 *
 * @param string $url
 * @return string
 */
function bd_eco_perf_uploads_url_to_abs( $url ) {
	if ( ! is_string( $url ) || '' === $url || false === strpos( $url, '/wp-content/uploads/' ) ) {
		return '';
	}
	$uploads = function_exists( 'wp_upload_dir' ) ? wp_upload_dir() : array();
	$basedir = isset( $uploads['basedir'] ) ? wp_normalize_path( (string) $uploads['basedir'] ) : '';
	if ( '' === $basedir ) {
		return '';
	}
	$path = (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $url, PHP_URL_PATH ) : parse_url( $url, PHP_URL_PATH ) );
	$needle = '/wp-content/uploads/';
	$pos    = strpos( $path, $needle );
	if ( false === $pos ) {
		return '';
	}
	$rel = rawurldecode( substr( $path, $pos + strlen( $needle ) ) );
	$abs = wp_normalize_path( $basedir . '/' . ltrim( str_replace( '\\', '/', $rel ), '/' ) );
	if ( $abs !== $basedir && 0 !== strpos( $abs, $basedir . '/' ) ) {
		return '';
	}
	return $abs;
}

/**
 * Create a WebP sibling once. Budget-capped so unique-query TTFB stays bounded.
 *
 * @param string $abs Original PNG/JPEG path.
 * @param string $webp_abs Destination .webp path.
 * @return void
 */
function bd_eco_perf_maybe_make_webp( $abs, $webp_abs ) {
	static $budget = 8;
	if ( $budget < 1 || ! is_string( $abs ) || ! is_string( $webp_abs ) ) {
		return;
	}
	if ( ! file_exists( $abs ) || file_exists( $webp_abs ) ) {
		return;
	}
	if ( ! function_exists( 'wp_get_image_editor' ) ) {
		return;
	}
	--$budget;
	$editor = wp_get_image_editor( $abs );
	if ( is_wp_error( $editor ) ) {
		return;
	}
	$ext     = strtolower( (string) pathinfo( $abs, PATHINFO_EXTENSION ) );
	$quality = ( 'png' === $ext ) ? 100 : 90;
	if ( method_exists( $editor, 'set_quality' ) ) {
		$editor->set_quality( $quality );
	}
	$saved = $editor->save( $webp_abs, 'image/webp' );
	if ( is_wp_error( $saved ) && file_exists( $webp_abs ) ) {
		@unlink( $webp_abs ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
	}
}

/**
 * Point an uploads PNG/JPEG URL at its WebP sibling when the file exists (or was just made).
 *
 * @param string $url
 * @return string
 */
function bd_eco_perf_prefer_webp_url( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return $url;
	}
	if ( ! preg_match( '/\.(png|jpe?g)(\?.*)?$/i', $url ) ) {
		return $url;
	}
	if ( false === strpos( $url, '/wp-content/uploads/' ) ) {
		return $url;
	}
	if ( false !== strpos( $url, '/uploads/bd-dir-brand/' ) ) {
		return $url;
	}
	$abs = bd_eco_perf_uploads_url_to_abs( $url );
	if ( '' === $abs ) {
		return $url;
	}
	$webp_abs = preg_replace( '/\.(png|jpe?g)$/i', '.webp', $abs );
	if ( ! is_string( $webp_abs ) ) {
		return $url;
	}
	if ( ! file_exists( $webp_abs ) ) {
		bd_eco_perf_maybe_make_webp( $abs, $webp_abs );
	}
	if ( ! file_exists( $webp_abs ) ) {
		return $url;
	}
	$orig_sz = @filesize( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$webp_sz = @filesize( $webp_abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( $orig_sz && $webp_sz && (int) $webp_sz > (int) ( $orig_sz * 1.08 ) ) {
		return $url;
	}
	$out = preg_replace( '/\.(png|jpe?g)(\?.*)?$/i', '.webp$2', $url );
	return is_string( $out ) ? $out : $url;
}

/**
 * Rewrite uploads PNG/JPEG URLs in an HTML chunk. JSON-LD is skipped by the caller.
 *
 * @param string $chunk
 * @return string
 */
function bd_eco_perf_rewrite_uploads_to_webp( $chunk ) {
	if ( ! is_string( $chunk ) || '' === $chunk ) {
		return $chunk;
	}
	$out = preg_replace_callback(
		'#((?:https?:)?(?://(?:www\.)?(?:directory\.)?branddad\.social)?/wp-content/uploads/[^"\'\s<>]+\.(?:png|jpe?g))(\?[^"\'\s<>]*)?#i',
		static function ( $m ) {
			$full = $m[1] . ( isset( $m[2] ) ? $m[2] : '' );
			return bd_eco_perf_prefer_webp_url( $full );
		},
		$chunk
	);
	return is_string( $out ) ? $out : $chunk;
}

/**
 * Homepage HTML rewrite; never mutates application/ld+json.
 *
 * @param string $html
 * @return string
 */
function bd_eco_perf_rewrite_html_webp( $html ) {
	if ( ! is_string( $html ) || strlen( $html ) < 400 ) {
		return $html;
	}
	$parts = preg_split( '/(<script\b[^>]*>.*?<\/script>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	$out = '';
	foreach ( $parts as $part ) {
		if ( 0 === stripos( $part, '<script' ) && preg_match( '/type=["\']application\/ld\+json["\']/i', $part ) ) {
			$out .= $part;
			continue;
		}
		$out .= bd_eco_perf_rewrite_uploads_to_webp( $part );
	}
	return bd_eco_perf_rewrite_html_img_attrs( $out );
}

/**
 * Natural pixel size for an uploads image (WebP or original sibling).
 *
 * @param string $url
 * @return array{0:int,1:int}|null
 */
function bd_eco_perf_img_natural_size( $url ) {
	$abs = bd_eco_perf_uploads_url_to_abs( $url );
	if ( '' === $abs ) {
		return null;
	}
	$try = array( $abs );
	if ( preg_match( '/\.webp$/i', $abs ) ) {
		$try[] = preg_replace( '/\.webp$/i', '.png', $abs );
		$try[] = preg_replace( '/\.webp$/i', '.jpg', $abs );
		$try[] = preg_replace( '/\.webp$/i', '.jpeg', $abs );
	}
	foreach ( $try as $path ) {
		if ( ! is_string( $path ) || ! file_exists( $path ) ) {
			continue;
		}
		$info = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( is_array( $info ) && ! empty( $info[0] ) && ! empty( $info[1] ) ) {
			return array( (int) $info[0], (int) $info[1] );
		}
	}
	return null;
}

/**
 * Bytes on disk for an uploads URL (WebP sibling after prefer_webp).
 *
 * @param string $url
 * @return int
 */
function bd_eco_perf_uploads_url_bytes( $url ) {
	$abs = bd_eco_perf_uploads_url_to_abs( $url );
	if ( '' === $abs || ! file_exists( $abs ) ) {
		return 0;
	}
	$sz = @filesize( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	return $sz ? (int) $sz : 0;
}

/**
 * Drop narrower srcset candidates that are not meaningfully smaller on disk.
 * A 300w WebP that is larger than the 400w original must not win.
 *
 * @param array<int|string,array<string,mixed>> $sources wp_calculate_image_srcset sources.
 * @return array<int|string,array<string,mixed>>
 */
function bd_eco_perf_prune_srcset_sources( $sources ) {
	if ( ! is_array( $sources ) || count( $sources ) < 2 ) {
		return $sources;
	}
	$widths = array_map( 'intval', array_keys( $sources ) );
	rsort( $widths, SORT_NUMERIC );
	$kept       = array();
	$prev_bytes = null;
	foreach ( $widths as $w ) {
		if ( empty( $sources[ $w ] ) || empty( $sources[ $w ]['url'] ) ) {
			continue;
		}
		$bytes = bd_eco_perf_uploads_url_bytes( (string) $sources[ $w ]['url'] );
		if ( null === $prev_bytes ) {
			$kept[ $w ] = $sources[ $w ];
			$prev_bytes = $bytes > 0 ? $bytes : PHP_INT_MAX;
			continue;
		}
		if ( $bytes > 0 && $bytes < (int) ( $prev_bytes * 0.92 ) ) {
			$kept[ $w ] = $sources[ $w ];
			$prev_bytes = $bytes;
		}
	}
	return $kept;
}

/**
 * Prune a srcset attribute value. Empty string means omit srcset (one useful file).
 *
 * @param string $srcset
 * @return string
 */
function bd_eco_perf_prune_srcset_attr( $srcset ) {
	if ( ! is_string( $srcset ) || '' === $srcset ) {
		return $srcset;
	}
	$sources = array();
	foreach ( explode( ',', $srcset ) as $part ) {
		$part = trim( $part );
		if ( '' === $part ) {
			continue;
		}
		if ( ! preg_match( '/^(\S+)\s+(\d+)w$/', $part, $m ) ) {
			return $srcset;
		}
		$w = (int) $m[2];
		$sources[ $w ] = array(
			'url'        => $m[1],
			'descriptor' => 'w',
			'value'      => $w,
		);
	}
	$pruned = bd_eco_perf_prune_srcset_sources( $sources );
	if ( count( $pruned ) < 2 ) {
		return '';
	}
	krsort( $pruned, SORT_NUMERIC );
	$bits = array();
	foreach ( $pruned as $w => $src ) {
		$bits[] = $src['url'] . ' ' . (int) $w . 'w';
	}
	return implode( ', ', $bits );
}

/**
 * Homepage imgs: intrinsic width/height when missing; native lazy for non-chrome imgs.
 * Restore WordPress srcset when Elementor/WP omitted it. Do not add fetchpriority=high —
 * Social home LCP is text (p.bdh-lead), not an image.
 *
 * @param string $html
 * @return string
 */
function bd_eco_perf_rewrite_html_img_attrs( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
		return $html;
	}
	$dir_home = function_exists( 'bd_eco_perf_is_directory' ) && bd_eco_perf_is_directory();
	$out      = preg_replace_callback(
		'/<img\b([^>]*?)>/i',
		static function ( $m ) use ( $dir_home ) {
			$attrs = $m[1];
			$attrs = rtrim( (string) $attrs );
			if ( $attrs !== '' && '/' === substr( $attrs, -1 ) ) {
				$attrs = rtrim( substr( $attrs, 0, -1 ) );
			}
			$src   = '';
			if ( preg_match( '/\bsrc\s*=\s*([\'"])(.*?)\1/i', $attrs, $sm ) ) {
				$src = $sm[2];
			}
			$logo = (bool) preg_match( '/\b(custom-logo|bd-brand-logo)\b/i', $attrs );
			if ( $dir_home && $logo ) {
				$attrs = preg_replace( '/\s*fetchpriority\s*=\s*([\'"]).*?\1/i', '', $attrs );
			}
			$attrs = preg_replace( '/(\s+decoding\s*=\s*([\'"])async\2)+/i', ' decoding="async"', $attrs );
			$attrs = preg_replace( '/(\s+loading\s*=\s*([\'"])lazy\2)+/i', ' loading="lazy"', $attrs );
			$has_w = (bool) preg_match( '/\bwidth\s*=/i', $attrs );
			$has_h = (bool) preg_match( '/\bheight\s*=/i', $attrs );
			if ( ( ! $has_w || ! $has_h ) && $src && 0 !== strpos( $src, 'data:' ) ) {
				if ( false !== strpos( $src, 'facebook-icon.png' ) ) {
					if ( ! $has_w ) {
						$attrs .= ' width="24"';
					}
					if ( ! $has_h ) {
						$attrs .= ' height="24"';
					}
				} else {
					$size = bd_eco_perf_img_natural_size( $src );
					if ( $size ) {
						if ( ! $has_w ) {
							$attrs .= ' width="' . $size[0] . '"';
						}
						if ( ! $has_h ) {
							$attrs .= ' height="' . $size[1] . '"';
						}
					} elseif ( preg_match( '/directorist-thumnail-card-front-img/i', $attrs ) ) {
						if ( ! $has_w ) {
							$attrs .= ' width="400"';
						}
						if ( ! $has_h ) {
							$attrs .= ' height="300"';
						}
					}
				}
			}
			$has_srcset = (bool) preg_match( '/\bsrcset\s*=/i', $attrs );
			if ( ! $has_srcset && preg_match( '/\bwp-image-(\d+)\b/i', $attrs, $im ) && function_exists( 'wp_get_attachment_image_srcset' ) ) {
				$att_id = (int) $im[1];
				$size   = 'full';
				if ( preg_match( '/\bsize-([a-z0-9_-]+)/i', $attrs, $szm ) ) {
					$size = $szm[1];
				}
				$ss = wp_get_attachment_image_srcset( $att_id, $size );
				if ( is_string( $ss ) && '' !== $ss ) {
					$ss = bd_eco_perf_rewrite_uploads_to_webp( $ss );
					$ss = bd_eco_perf_prune_srcset_attr( $ss );
					if ( '' !== $ss ) {
						$attrs     .= ' srcset="' . esc_attr( $ss ) . '"';
						$has_srcset = true;
						if ( ! preg_match( '/\bsizes\s*=/i', $attrs ) && function_exists( 'wp_get_attachment_image_sizes' ) ) {
							$sizes = wp_get_attachment_image_sizes( $att_id, $size );
							if ( is_string( $sizes ) && '' !== $sizes ) {
								$attrs .= ' sizes="' . esc_attr( $sizes ) . '"';
							}
						}
					}
				}
			}
			if ( $has_srcset && preg_match( '/\bsrcset\s*=\s*([\'"])(.*?)\1/i', $attrs, $ssm ) ) {
				$pruned = bd_eco_perf_prune_srcset_attr( $ssm[2] );
				if ( '' === $pruned ) {
					$attrs = preg_replace( '/\s*srcset\s*=\s*([\'"]).*?\1/i', '', $attrs );
					$attrs = preg_replace( '/\s*sizes\s*=\s*([\'"]).*?\1/i', '', $attrs );
					$attrs = is_string( $attrs ) ? $attrs : $m[1];
				} elseif ( $pruned !== $ssm[2] ) {
					$repl  = preg_replace( '/\bsrcset\s*=\s*([\'"]).*?\1/i', 'srcset="' . esc_attr( $pruned ) . '"', $attrs );
					$attrs = is_string( $repl ) ? $repl : $attrs;
				}
			}
			$chrome_eager = $logo || (bool) preg_match( '/\bbd-brand-logo\b/i', $attrs );
			$high         = (bool) preg_match( '/\bfetchpriority\s*=\s*[\'"]high[\'"]/i', $attrs );
			$has_loading  = (bool) preg_match( '/\bloading\s*=/i', $attrs );
			$w            = 0;
			$h            = 0;
			if ( preg_match( '/\bwidth\s*=\s*[\'"]?(\d+)/i', $attrs, $wm ) ) {
				$w = (int) $wm[1];
			}
			if ( preg_match( '/\bheight\s*=\s*[\'"]?(\d+)/i', $attrs, $hm ) ) {
				$h = (int) $hm[1];
			}
			$tiny = ( $w > 0 && $h > 0 && $w <= 48 && $h <= 48 );
			if ( ! $chrome_eager && ! $high && ! $has_loading && ! $tiny ) {
				if ( ! preg_match( '/\b(wp-smiley|emoji)\b/i', $attrs ) ) {
					$attrs = ' loading="lazy" decoding="async"' . $attrs;
				}
			}
			return '<img' . $attrs . '>';
		},
		$html
	);
	return is_string( $out ) ? $out : $html;
}

/**
 * Directory guest homepage a11y: one main landmark, named icon links, aria on groups.
 *
 * @param string $html
 * @return string
 */
/**
 * Homepage: keep WA hero H1; demote section H1 bands to h2.
 *
 * @param string $html HTML.
 * @return string
 */
function bd_eco_perf_dir_home_single_h1( $html ) {
	$original = $html;
	if ( ! is_string( $html ) || $html === '' ) {
		return is_string( $html ) ? $html : '';
	}
	// The current redesign owns the primary H1 (#bdd-title). Its retained legacy
	// discovery band is a section heading and must not create a second H1.
	if ( false !== strpos( $html, 'id="bdd-title"' ) ) {
		$html = preg_replace(
			'/<h1(\s+[^>]*class=(["\'])[^"\']*\bbds-wah__title\b[^"\']*\2[^>]*)>(.*?)<\/h1>/is',
			'<h2$1>$3</h2>',
			$html
		);
	}
	$html = preg_replace(
		'/<h1(\s+class="theme-section-title__title"[^>]*)>(.*?)<\/h1>/is',
		'<h2$1>$2</h2>',
		$html
	);
	$html = preg_replace(
		'/<h1(\s+class="elementor-heading-title elementor-size-default"[^>]*)>(.*?)<\/h1>/is',
		'<h2$1>$2</h2>',
		$html
	);
	return bd_eco_perf_html_keep( $original, $html );
}

/**
 * A failed HTML rewrite must keep the page the visitor can already see.
 *
 * @param string $original HTML before the rewrite.
 * @param mixed  $next     Rewrite result.
 * @return string
 */
function bd_eco_perf_html_keep( $original, $next ) {
	if ( ! is_string( $next ) || ( '' === $next && is_string( $original ) && '' !== $original ) ) {
		return is_string( $original ) ? $original : '';
	}
	return $next;
}

function bd_eco_perf_dir_home_a11y_html( $html ) {
	$original = $html;
	if ( ! is_string( $html ) || strlen( $html ) < 400 ) {
		return is_string( $html ) ? $html : '';
	}
	if ( false === stripos( $html, '<main' ) ) {
		$repl = preg_replace(
			'/<div(\s+id=(["\'])content\2\s+class=(["\'])site-content\3)>/i',
			'<main$1>',
			$html,
			1
		);
		if ( is_string( $repl ) && $repl !== $html ) {
			$html  = $repl;
			$close = preg_replace( '/<\/div>\s*<!--\s*#content\s*-->/i', '</main><!-- #content -->', $html, 1 );
			if ( is_string( $close ) ) {
				$html = $close;
			}
		}
		$html = preg_replace(
			'/(<a class="skip-link screen-reader-text" href="#)main-content(")/i',
			'$1content$2',
			$html,
			1
		);
	}
	$html = preg_replace(
		'/<a(\s+href="#"\s+class="theme-mobile-menu-close")>/i',
		'<a$1 aria-label="Close menu">',
		$html,
		1
	);
	$html = preg_replace(
		'/<span(\s+class="theme-mobile-menu-trigger[^"]*")>/i',
		'<span$1 role="button" tabindex="0" aria-label="Open menu" aria-expanded="false">',
		$html,
		1
	);
	$html = preg_replace(
		'/(<a href="[^"]*" class="custom-logo-link"(?![^>]*\baria-label=)[^>]*)(>)/i',
		'$1 aria-label="BrandDad Directory home"$2',
		$html,
		1
	);
	$html = preg_replace(
		'/<div class="bds-wah__tools" aria-label="Trust tools">/',
		'<div class="bds-wah__tools" role="group" aria-label="Trust tools">',
		$html,
		1
	);
	// Directorist auth buttons: visible name is "Log In" / "Sign Up" / "Send Reset Link";
	// aria-label="Signin Button" etc. fails Lighthouse label-content-name-mismatch.
	$html = preg_replace(
		'/\s+aria-label="(?:Signin|Signup|Recover Password) Button"/i',
		'',
		$html
	);
	$html = preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		static function ( $m ) {
			$attrs = $m[1];
			$inner = $m[2];
			if ( preg_match( '/\b(?:aria-label|aria-labelledby|title)\s*=/i', $attrs ) ) {
				return $m[0];
			}
			$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $inner ) ) );
			if ( '' !== $text ) {
				return $m[0];
			}
			$alt = '';
			if ( preg_match( '/<img\b[^>]*\balt\s*=\s*([\'"])(.*?)\1/i', $inner, $am ) ) {
				$alt = trim( $am[2] );
			}
			if ( '' === $alt ) {
				return $m[0];
			}
			return '<a' . $attrs . ' aria-label="' . esc_attr( $alt ) . '">' . $inner . '</a>';
		},
		$html
	);
	if ( is_string( $html ) && false !== stripos( $html, 'bds-wah__title' ) && false !== stripos( $html, 'id="bds-wa-hero"' ) ) {
		$html = bd_eco_perf_dir_home_single_h1( $html );
	}
	return bd_eco_perf_html_keep( $original, $html );
}

/**
 * @return void
 */
function bd_eco_perf_social_home_webp_filters() {
	if ( ! bd_eco_perf_home_webp_on() ) {
		return;
	}
	// Do not rewrite wp_get_attachment_image_src to .webp: WordPress srcset matching
	// requires the src URL to match attachment metadata (still .png/.jpg). HTML buffer
	// converts src + srcset together after WP emits native candidates.
	add_filter(
		'wp_calculate_image_srcset',
		static function ( $sources ) {
			if ( ! is_array( $sources ) ) {
				return $sources;
			}
			foreach ( $sources as $w => $src ) {
				if ( ! empty( $src['url'] ) && is_string( $src['url'] ) ) {
					$sources[ $w ]['url'] = bd_eco_perf_prefer_webp_url( $src['url'] );
				}
			}
			return bd_eco_perf_prune_srcset_sources( $sources );
		},
		30
	);
	add_filter( 'post_thumbnail_html', 'bd_eco_perf_rewrite_uploads_to_webp', 40 );
	add_filter( 'the_content', 'bd_eco_perf_rewrite_uploads_to_webp', 40 );
}

add_action( 'wp', 'bd_eco_perf_social_home_webp_filters', 21 );

add_action(
	'template_redirect',
	static function () {
		if ( ! bd_eco_perf_home_webp_on() ) {
			return;
		}
		ob_start(
			static function ( $html ) {
				$html = bd_eco_perf_rewrite_html_webp( $html );
				if ( function_exists( 'bd_eco_perf_is_directory' ) && bd_eco_perf_is_directory() ) {
					$html = bd_eco_perf_dir_home_a11y_html( $html );
				}
				return $html;
			}
		);
	},
	2
);

add_action( 'wp_enqueue_scripts', 'bd_eco_perf_social_home_drop_unused_css', 10000 );
add_action( 'wp_print_styles', 'bd_eco_perf_social_home_drop_unused_css', 10000 );
add_action( 'wp_footer', 'bd_eco_perf_social_home_drop_unused_css', 19 );

/**
 * Script-only matching dequeue (does not touch styles).
 *
 * @param string[] $needles
 * @param string[] $keep_substrings
 * @return void
 */
function bd_eco_perf_drop_matching_scripts( $needles, $keep_substrings = array() ) {
	global $wp_scripts;
	if ( ! isset( $wp_scripts->registered ) ) {
		return;
	}
	foreach ( array_keys( $wp_scripts->registered ) as $handle ) {
		$keep = false;
		foreach ( $keep_substrings as $k ) {
			if ( false !== stripos( $handle, $k ) ) {
				$keep = true;
				break;
			}
		}
		if ( $keep ) {
			continue;
		}
		foreach ( $needles as $needle ) {
			if ( false !== stripos( $handle, $needle ) ) {
				wp_dequeue_script( $handle );
				wp_deregister_script( $handle );
				break;
			}
		}
	}
}

/**
 * Social homepage: Woo storefront JS with no matching guest DOM.
 * Homepage chrome has Cart/Account *links* only — no mini-cart widget,
 * no ajax add-to-cart buttons. Keep attribution/sourcebuster, Partnero,
 * MonsterInsights, Elementor, menu lock. CSS dequeue is owned elsewhere.
 *
 * Plugin owners:
 *   WooCommerce 11.0.1 — storefront add-to-cart / blockUI / js-cookie / woocommerce.js
 *     needed on cart, checkout, account, shop, product, gift/marketplace.
 *   WooPayments — WCPAY_ASSETS localize; checkout/product only.
 *   Payment Plugins PayPal (ppcp) — PayPal/Apple/Google Pay buttons on cart/checkout.
 *
 * @return void
 */
function bd_eco_perf_social_home_drop_unused_js() {
	if ( ! bd_eco_perf_front_guest() || ! bd_eco_perf_is_social() ) {
		return;
	}
	if ( bd_eco_perf_needs_woo() ) {
		return;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}
	$scripts = array(
		'wc-add-to-cart',
		'wc-jquery-blockui',
		'jquery-blockui',
		'wc-js-cookie',
		'js-cookie',
		'woocommerce',
		'WCPAY_ASSETS',
		// Auto Affiliate Links API filler — homepage already has server-side
		// aalmanual links; empty #aalcontent_* placeholders do not need api.js.
		'aal_apijs',
	);
	foreach ( $scripts as $handle ) {
		bd_eco_perf_drop_script( $handle );
	}
	bd_eco_perf_drop_matching_scripts(
		array(
			'ppcp',
			'wcpay',
			'woocommerce-payments',
			'wc-blocks',
			'boxcoin',
			'payment-method',
		),
		array(
			'sourcebuster',
			'order-attribution',
			'partnero',
			'monsterinsights',
			'elementor',
			'jquery-core',
			'jquery-migrate',
			'bds-',
		)
	);
}

add_action( 'wp_enqueue_scripts', 'bd_eco_perf_social_home_drop_unused_js', 10001 );
add_action( 'wp_print_scripts', 'bd_eco_perf_social_home_drop_unused_js', 10001 );
add_action( 'wp_footer', 'bd_eco_perf_social_home_drop_unused_js', 1 );
add_action( 'wp_print_footer_scripts', 'bd_eco_perf_social_home_drop_unused_js', 0 );

/**
 * Social: MonsterInsights owns GA4 G-S4W6BZ1TWG. Squirrly Tracking injects a
 * duplicate gtag.js + config in the SEO head (before bd-consent-default).
 * Keep Squirrly SEO meta; drop only the tracking snippet. Filter survives plugin updates.
 *
 * @return void
 */
function bd_eco_perf_social_drop_squirrly_gtag() {
	if ( is_admin() ) {
		return;
	}
	if ( ! bd_eco_perf_is_social() ) {
		return;
	}
	add_filter( 'sq_google_analytics', '__return_false', 100 );
	add_filter( 'sq_google_analytics_footer', '__return_false', 100 );
	add_filter( 'sq_google_analytics_amp', '__return_false', 100 );
}

add_action( 'init', 'bd_eco_perf_social_drop_squirrly_gtag', 20 );

/**
 * Payment Plugins PayPal prints ~28KB wcPPCPSettings (cart JSON + locale map)
 * on every front page via wp_print_footer_scripts pri 1. Homepage has no PayPal
 * buttons. Buffer only that hook slot so checkout/product still get the dump.
 *
 * @return void
 */
function bd_eco_perf_social_home_ppcp_buffer_start() {
	if ( ! bd_eco_perf_front_guest() || ! bd_eco_perf_is_social() ) {
		return;
	}
	if ( bd_eco_perf_needs_woo() ) {
		return;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}
	ob_start();
}

/**
 * @return void
 */
function bd_eco_perf_social_home_ppcp_buffer_flush() {
	if ( ! ob_get_level() ) {
		return;
	}
	if ( ! bd_eco_perf_front_guest() || ! bd_eco_perf_is_social() ) {
		return;
	}
	if ( bd_eco_perf_needs_woo() ) {
		return;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}
	$chunk = ob_get_clean();
	if ( ! is_string( $chunk ) || $chunk === '' ) {
		return;
	}
	$out = preg_replace( '#<script[^>]*id=["\']wcPPCPSettings["\'][^>]*>.*?</script>#is', '', $chunk );
	echo is_string( $out ) ? $out : $chunk;
}

add_action( 'wp_print_footer_scripts', 'bd_eco_perf_social_home_ppcp_buffer_start', 0 );
add_action( 'wp_print_footer_scripts', 'bd_eco_perf_social_home_ppcp_buffer_flush', 2 );

/**
 * MonsterInsights 8.14.1 ships frontend-gtag.min.js (~12 KB / 3.6 KB gzip)
 * but enqueues the development frontend-gtag.js (~31 KB / 7.5 KB gzip).
 * Do not rewrite plugin files — only switch src when SCRIPT_DEBUG is off.
 *
 * @param string $src
 * @param string $handle
 * @return string
 */
function bd_eco_perf_prefer_monsterinsights_min( $src, $handle ) {
	if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		return $src;
	}
	if ( 'monsterinsights-frontend-script' !== $handle || ! is_string( $src ) ) {
		return $src;
	}
	if ( false !== strpos( $src, 'frontend-gtag.min.js' ) ) {
		return $src;
	}
	if ( false === strpos( $src, 'frontend-gtag.js' ) ) {
		return $src;
	}
	return str_replace( 'frontend-gtag.js', 'frontend-gtag.min.js', $src );
}

add_filter( 'script_loader_src', 'bd_eco_perf_prefer_monsterinsights_min', 20, 2 );

/**
 * Drop registered handles matching any needle (case-insensitive).
 *
 * @param string[] $needles
 * @param string[] $keep_substrings Never drop if handle contains these.
 * @return void
 */
function bd_eco_perf_drop_matching( $needles, $keep_substrings = array() ) {
	global $wp_scripts, $wp_styles;
	$lists = array();
	if ( isset( $wp_scripts->registered ) ) {
		$lists[] = array( 'type' => 'script', 'reg' => $wp_scripts );
	}
	if ( isset( $wp_styles->registered ) ) {
		$lists[] = array( 'type' => 'style', 'reg' => $wp_styles );
	}
	foreach ( $lists as $list ) {
		foreach ( array_keys( $list['reg']->registered ) as $handle ) {
			$keep = false;
			foreach ( $keep_substrings as $k ) {
				if ( false !== stripos( $handle, $k ) ) {
					$keep = true;
					break;
				}
			}
			if ( $keep ) {
				continue;
			}
			foreach ( $needles as $needle ) {
				if ( false !== stripos( $handle, $needle ) ) {
					if ( 'script' === $list['type'] ) {
						wp_dequeue_script( $handle );
						wp_deregister_script( $handle );
					} else {
						wp_dequeue_style( $handle );
						wp_deregister_style( $handle );
					}
					break;
				}
			}
		}
	}
}

/** Kill emoji + oEmbed discovery noise on public front. */
add_action(
	'init',
	static function () {
		if ( is_admin() ) {
			return;
		}
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		add_filter( 'emoji_svg_url', '__return_false' );
	},
	2
);

/** Soft-disable WP Heartbeat on public front (keep admin). */
add_action(
	'init',
	static function () {
		if ( is_admin() ) {
			return;
		}
		wp_deregister_script( 'heartbeat' );
	},
	1
);

/**
 * Dequeue common guest-only junk. Never touch Elementor core on branddad.co.
 * Never dequeue Ask BrandDad / bds-ai-finder (feature must work).
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! bd_eco_perf_front_guest() ) {
			return;
		}
		$host  = bd_eco_perf_host();
		$is_co = ( false !== strpos( $host, 'branddad.co' ) );
		$dir   = bd_eco_perf_is_directory();

		$drop_handles = array(
			'wp-embed',
			'dashicons',
			'wp-block-library-theme',
			'classic-theme-styles',
		);

		foreach ( $drop_handles as $h ) {
			bd_eco_perf_drop_handle( $h );
		}

		// Safe social / auto-poster front noise.
		bd_eco_perf_drop_matching( array( 'fs-poster', 'fsp', 'fs_poster', 'blog2social', 'snap-affiliate', 'linksy' ) );

		$needs_woo = bd_eco_perf_needs_woo();

		// Drop Woo cart fragments for guests on non-shop pages.
		if ( ! $is_co && ! $needs_woo ) {
			bd_eco_perf_drop_handle( 'wc-cart-fragments' );
		}

		/*
		 * Directory homepage / browse pages: strip checkout stack that was loading globally
		 * (Woo CSS/JS, Stripe, Formgent payment chrome, order attribution, map stack with no map).
		 */
		if ( $dir && ! $needs_woo ) {
			$woo_exact = array(
				'woocommerce',
				'woocommerce-general',
				'woocommerce-layout',
				'woocommerce-smallscreen',
				'wc-add-to-cart',
				'wc-cart-fragments',
				'wc-jquery-blockui',
				'jquery-blockui',
				'wc-js-cookie',
				'js-cookie',
				'sourcebuster-js',
				'wc-order-attribution',
				'wc-blocks-style',
				'wc-blocks-vendors-style',
				'wc-stripe-blocks-checkout-style',
			);
			foreach ( $woo_exact as $h ) {
				bd_eco_perf_drop_handle( $h );
			}
			// Keep Directorist Stripe on pricing / membership / add-listing flows.
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
			$keep_dir_pay = (bool) preg_match( '/(pricing|membership|fee|checkout|payment|add-listing|add_listing|dashboard)/i', $uri );
			if ( ! $keep_dir_pay ) {
				bd_eco_perf_drop_handle( 'directorist-stripe' );
				bd_eco_perf_drop_matching(
					array(
						'wc-stripe',
						'ppcp',
						'paypal',
						'klarna',
						'boxcoin',
						'wc-blocks',
						'wc-cart',
						'payment-method',
					),
					array( 'bds-ai', 'ai-finder', 'directorist-stripe' )
				);
			} else {
				bd_eco_perf_drop_matching(
					array( 'wc-blocks', 'wc-cart', 'boxcoin' ),
					array( 'bds-ai', 'ai-finder', 'stripe', 'paypal', 'ppcp', 'klarna' )
				);
			}
			// Formgent payment/phone chrome — not used on public browse/home.
			bd_eco_perf_drop_matching( array( 'formgent' ) );
			if ( function_exists( 'wp_dequeue_script_module' ) ) {
				foreach ( array(
					'formgent/blocks-frontend',
					'@formgent/blocks-frontend',
					'formgent/blocks',
				) as $mod ) {
					wp_dequeue_script_module( $mod );
				}
			}
		}

		// Directory home + archives/browse: no map UI needed for cards — drop Maps stack.
		// Keep maps on single listing pages (and pricing/add-listing already handled above).
		$uri_path = isset( $_SERVER['REQUEST_URI'] ) ? (string) parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '/';
		$is_browse_path = (bool) preg_match( '#^/(all-listings|all-categories|all-locations|single-category|location|locations|search-result|feedback)(/|$)#', $uri_path );
		$is_dir_browse  = $dir && ( is_front_page() || is_home() || is_search() || is_post_type_archive( 'at_biz_dir' ) || is_tax() || $is_browse_path || is_page( 'feedback' ) ) && ! is_singular( 'at_biz_dir' );
		if ( $is_dir_browse ) {
			$maps = array(
				'google-map-api',
				'directorist-google-map',
				'directorist-markerclusterer',
				'bdm-main-js',
				'bdm-view-js',
				'bdm-main-css',
				'googleidentityservice',
			);
			foreach ( $maps as $h ) {
				bd_eco_perf_drop_handle( $h );
			}
			bd_eco_perf_drop_matching( array( 'markercluster', 'google-map', 'listings-with-map', 'bdm-' ) );

			/*
			 * Feature add-ons unused on card grids pull ~50+ scripts (Gutenberg/React via
			 * Directorist blocks + booking/gallery/compare/claim/FAQ). Keep on singles.
			 */
			$browse_drop = array(
				'wp-block-library',
				'global-styles',
				'wp-components',
				'wp-edit-post',
				'wp-block-editor',
				'wp-blocks',
				'wp-element',
				'wp-data',
				'wp-compose',
				'wp-api-fetch',
				'wp-i18n',
				'wp-hooks',
				'wp-dom-ready',
				'wp-a11y',
				'wp-url',
				'wp-blob',
				'wp-autop',
				'wp-deprecated',
				'wp-dom',
				'wp-escape-html',
				'wp-is-shallow-equal',
				'wp-keycodes',
				'wp-priority-queue',
				'wp-private-apis',
				'wp-redux-routine',
				'wp-warning',
				'wp-primitives',
				'wp-rich-text',
				'wp-viewport',
				'wp-keyboard-shortcuts',
				'wp-notices',
				'wp-preferences',
				'wp-style-engine',
				'wp-token-list',
				'wp-html-entities',
				'wp-media-utils',
				'wp-core-data',
				'wp-commands',
				'wp-date',
				'wp-shortcode',
				'wp-wordcount',
				'react',
				'react-dom',
				'react-jsx-runtime',
				'lodash',
				'moment',
				'jquery-ui-sortable',
				'jquery-ui-draggable',
				'jquery-ui-mouse',
				'masonry',
				'jquery-masonry',
				'imagesloaded',
			);
			foreach ( $browse_drop as $h ) {
				bd_eco_perf_drop_handle( $h );
			}
			bd_eco_perf_drop_matching(
				array(
					'directorist-booking',
					'directorist-gallery',
					'directorist-compare',
					'atdlc-',
					'directorist-claim',
					'directorist-faqs',
					'directorist-faq',
					'directorist-job',
					'listing-owner-dashboard',
					'directorist-announcement',
					'directorist-social-login',
					'social-login',
					'social_login',
					'atbdp_social_login',
					'account-button',
					'search-modal',
					'magnific-popup',
					'timepicker',
					'sweetalert',
					'ez-media-uploader',
					'googleidentity',
					'gsi',
					'facebook-jssdk',
					'facebook-sdk',
					'poper',
					'recaptcha',
				),
				array( 'bds-ai', 'ai-finder', 'elementor', 'directorist-main', 'select2', 'swiper', 'all-listings', 'listing-slider', 'range-slider', 'search-form', 'account.js' )
			);
		}

		/*
		 * Woo product/shop/category: keep Woo add-to-cart stack, drop Directorist browse
		 * junk (maps/booking/gallery/Gutenberg) that was loading on gift-card PDPs.
		 */
		if ( $dir && $needs_woo && bd_eco_perf_woo_guest_catalog() ) {
			$maps = array(
				'google-map-api',
				'directorist-google-map',
				'directorist-markerclusterer',
				'bdm-main-js',
				'bdm-view-js',
				'bdm-main-css',
				'googleidentityservice',
			);
			foreach ( $maps as $h ) {
				bd_eco_perf_drop_handle( $h );
			}
			bd_eco_perf_drop_matching( array( 'markercluster', 'google-map', 'listings-with-map', 'bdm-' ) );

			$woo_browse_drop = array(
				'wp-block-library',
				'global-styles',
				'wp-components',
				'wp-edit-post',
				'wp-block-editor',
				'wp-blocks',
				'wp-element',
				'wp-data',
				'wp-compose',
				'wp-api-fetch',
				'wp-i18n',
				'wp-hooks',
				'wp-dom-ready',
				'wp-a11y',
				'wp-url',
				'wp-blob',
				'wp-autop',
				'wp-deprecated',
				'wp-dom',
				'wp-escape-html',
				'wp-is-shallow-equal',
				'wp-keycodes',
				'wp-priority-queue',
				'wp-private-apis',
				'wp-redux-routine',
				'wp-warning',
				'wp-primitives',
				'wp-rich-text',
				'wp-viewport',
				'wp-keyboard-shortcuts',
				'wp-notices',
				'wp-preferences',
				'wp-style-engine',
				'wp-token-list',
				'wp-html-entities',
				'wp-media-utils',
				'wp-core-data',
				'wp-commands',
				'wp-date',
				'wp-shortcode',
				'wp-wordcount',
				'react',
				'react-dom',
				'react-jsx-runtime',
				'lodash',
				'moment',
				'jquery-ui-sortable',
				'jquery-ui-draggable',
				'jquery-ui-mouse',
			);
			foreach ( $woo_browse_drop as $h ) {
				bd_eco_perf_drop_handle( $h );
			}
			bd_eco_perf_drop_matching(
				array(
					'directorist-booking',
					'directorist-gallery',
					'directorist-compare',
					'atdlc-',
					'directorist-claim',
					'directorist-faqs',
					'directorist-faq',
					'directorist-job',
					'listing-owner-dashboard',
					'directorist-announcement',
					'directorist-social-login',
					'social-login',
					'social_login',
					'atbdp_social_login',
					'account-button',
					'search-modal',
					'magnific-popup',
					'timepicker',
					'sweetalert',
					'ez-media-uploader',
					'googleidentity',
					'gsi',
					'facebook-jssdk',
					'facebook-sdk',
					'poper',
					'formgent',
					'recaptcha',
				),
				array( 'bds-ai', 'ai-finder', 'elementor', 'woocommerce', 'wc-', 'jquery', 'select2', 'bds-gfs' )
			);
			if ( function_exists( 'wp_dequeue_script_module' ) ) {
				foreach ( array(
					'formgent/blocks-frontend',
					'@formgent/blocks-frontend',
					'formgent/blocks',
				) as $mod ) {
					wp_dequeue_script_module( $mod );
				}
			}
		}

		// Directory: skip CF7 assets unless shortcode present.
		global $post;
		$content = ( is_object( $post ) && isset( $post->post_content ) ) ? (string) $post->post_content : '';
		if ( false === stripos( $content, '[contact-form-7' ) && false === stripos( $content, 'wpcf7' ) ) {
			bd_eco_perf_drop_handle( 'contact-form-7' );
		}

		// Guest popups / social SDKs — dequeue Poper on Directory browse (keeps Partnero deferred below).
		if ( $dir && ! $needs_woo ) {
			bd_eco_perf_drop_matching( array( 'poper' ) );
		}
	},
	9999
);

/**
 * Help StackCDN keep anonymous HTML warm (homepage / listing archives / singles / guest Woo).
 * Logged-in and Woo checkout stay uncached.
 * Run late so we win over StackCache/Berq max-age=3 habits on browse pages.
 */
add_action(
	'send_headers',
	static function () {
		if (
			! bd_eco_perf_front_guest()
			|| ! bd_eco_perf_is_directory()
			|| ! function_exists( 'bds_dir_shared_cache_private_request' )
			|| bds_dir_shared_cache_private_request()
		) {
			return;
		}
		if ( bd_eco_perf_woo_private() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$path = (string) ( parse_url( $uri, PHP_URL_PATH ) ?: '/' );
		if ( preg_match( '#^/(ai-social|account/social-posts)(/|$)#', $path ) ) {
			return;
		}
		$cacheable = is_front_page() || is_home() || is_singular( 'at_biz_dir' ) || is_post_type_archive( 'at_biz_dir' ) || is_tax() || bd_eco_perf_woo_guest_catalog() || is_page( 'feedback' );
		if ( ! $cacheable ) {
			return;
		}
		if ( ! headers_sent() ) {
			header_remove( 'Expires' );
			header_remove( 'Pragma' );
			bd_eco_perf_strip_lc_cookies();
			// Homepage needs longer CDN TTL — cold MISS was 27–50s; warm HIT is fine.
			$is_home = is_front_page() || is_home();
			$is_woo  = bd_eco_perf_woo_guest_catalog();
			$max_age  = $is_home ? 300 : ( $is_woo ? 120 : 120 );
			$s_maxage = $is_home ? 1800 : ( $is_woo ? 600 : 600 );
			$swr      = $is_home ? 300 : 120;
			header( 'Cache-Control: public, max-age=' . $max_age . ', s-maxage=' . $s_maxage . ', stale-while-revalidate=' . $swr, true );
			header( 'X-BD-Eco-Cache: ' . ( $is_home ? 'guest-home' : ( $is_woo ? 'guest-product' : 'guest-browse' ) ), true );
		}
	},
	99
);

/**
 * Beat Berq/StackCache max-age=3 on public guest cacheables (runs very late).
 */
add_action(
	'template_redirect',
	static function () {
		if (
			! bd_eco_perf_front_guest()
			|| ! bd_eco_perf_is_directory()
			|| headers_sent()
			|| ! function_exists( 'bds_dir_shared_cache_private_request' )
			|| bds_dir_shared_cache_private_request()
		) {
			return;
		}
		if ( bd_eco_perf_woo_private() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$path = (string) ( parse_url( $uri, PHP_URL_PATH ) ?: '/' );
		if ( ! bd_eco_perf_html_cache_path_ok( $path ) ) {
			return;
		}
		$is_home = is_front_page() || is_home();
		$is_woo  = bd_eco_perf_woo_guest_catalog();
		$is_fb   = is_page( 'feedback' ) || (bool) preg_match( '#^/feedback/?$#', $path );
		$max_age  = $is_home ? 300 : ( $is_fb ? 60 : ( $is_woo ? 120 : 120 ) );
		$s_maxage = $is_home ? 1800 : ( $is_fb ? 300 : ( $is_woo ? 600 : 600 ) );
		$swr      = $is_home ? 300 : 120;
		header_remove( 'Expires' );
		header_remove( 'Pragma' );
		bd_eco_perf_strip_lc_cookies();
		header( 'Cache-Control: public, max-age=' . $max_age . ', s-maxage=' . $s_maxage . ', stale-while-revalidate=' . $swr, true );
		header( 'X-BD-Eco-Cache: ' . ( $is_home ? 'guest-home' : ( $is_fb ? 'guest-feedback' : ( $is_woo ? 'guest-product' : 'guest-browse' ) ) ), true );
	},
	999
);

/**
 * Directory guest homepage: defer CSS not required for above-fold WA hero LCP.
 * Hero + header layout already covered by compose / menu-chrome / kill-preloader inline CSS.
 * Bootstrap + theme style.css: desktop-sync via media=(min-width:992px) + mobile print/onload
 * (cuts desktop CLS without making Bootstrap render-blocking on mobile).
 * Other chrome: media=print → onload swap. Guest home only.
 */
add_filter(
	'style_loader_tag',
	static function ( $html, $handle, $href, $media ) {
		if ( is_admin() || ! is_string( $html ) || ! is_string( $href ) ) {
			return $html;
		}
		if ( ! function_exists( 'bd_eco_perf_is_directory' ) || ! bd_eco_perf_is_directory() ) {
			return $html;
		}
		if ( ! function_exists( 'bd_eco_perf_front_guest' ) || ! bd_eco_perf_front_guest() ) {
			return $html;
		}
		$is_home = ( function_exists( 'is_front_page' ) && is_front_page() ) || ( function_exists( 'is_home' ) && is_home() );
		if ( ! $is_home ) {
			$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
			$is_home = ( $path === '/' || $path === '' );
		}
		if ( ! $is_home ) {
			return $html;
		}
		if ( ! preg_match(
			'#/(?:'
			. 'directorist/assets/build/css/public/main\.css'
			. '|directorist/assets/vendor-css/(?:swiper|select2)\.css'
			. '|directorist/assets/icons/line-awesome/css/line-awesome\.css'
			. '|directorist-business-hours/assets/css/main\.css'
			. '|themes/onelisting-pro/assets/css/(?:directorist|elementor|style)\.css'
			. '|themes/onelisting-pro/assets/vendors/bootstrap/css/bootstrap\.min\.css'
			. '|addonskit-for-elementor/assets/css/style-global\.css'
			. '|elementor/assets/lib/eicons/css/elementor-icons'
			. '|elementor/assets/css/(?:frontend\.min\.css|widget-image-box)'
			. '|elementor/assets/lib/swiper/'
			. '|uploads/elementor/css/post-\d+\.css'
			. ')#i',
			$href
		) ) {
			return $html;
		}
		if ( false !== stripos( $html, 'data-bd-eco-css=' ) ) {
			return $html;
		}

		$noscript = '<noscript>' . $html . '</noscript>';
		$defer = $html;
		$defer = preg_replace( '/\smedia=(["\'])[^"\']*\1/i', ' media="print" onload="this.media=\'all\'" data-bd-eco-css="defer"', $defer, 1 );
		if ( ! is_string( $defer ) || $defer === '' || false === stripos( $defer, 'onload=' ) ) {
			$defer = str_replace( '/>', ' media="print" onload="this.media=\'all\'" data-bd-eco-css="defer" />', $html );
			if ( false === stripos( $defer, 'onload=' ) ) {
				$defer = str_replace( '>', ' media="print" onload="this.media=\'all\'" data-bd-eco-css="defer">', $html );
			}
		}

		// Header layout CSS: also sync on desktop so deferred FOUC does not push CLS near 0.1.
		if ( preg_match( '#/(?:themes/onelisting-pro/assets/vendors/bootstrap/css/bootstrap\.min\.css|themes/onelisting-pro/assets/css/style\.css)#i', $href ) ) {
			$desk = preg_replace( '/\smedia=(["\'])[^"\']*\1/i', ' media="(min-width:992px)" data-bd-eco-css="desk"', $html, 1 );
			if ( ! is_string( $desk ) || $desk === '' || false === stripos( $desk, 'min-width:992px' ) ) {
				$desk = str_replace( '/>', ' media="(min-width:992px)" data-bd-eco-css="desk" />', $html );
				if ( false === stripos( $desk, 'min-width:992px' ) ) {
					$desk = str_replace( '>', ' media="(min-width:992px)" data-bd-eco-css="desk">', $html );
				}
			}
			return $desk . $defer . $noscript;
		}

		return $defer . $noscript;
	},
	20,
	4
);

/**
 * True on Directory anonymous homepage (/).
 *
 * @return bool
 */
function bd_eco_perf_is_dir_guest_home() {
	if ( is_admin() || ! function_exists( 'bd_eco_perf_is_directory' ) || ! bd_eco_perf_is_directory() ) {
		return false;
	}
	if ( ! function_exists( 'bd_eco_perf_front_guest' ) || ! bd_eco_perf_front_guest() ) {
		return false;
	}
	if ( ( function_exists( 'is_front_page' ) && is_front_page() ) || ( function_exists( 'is_home' ) && is_home() ) ) {
		return true;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
	return ( $path === '/' || $path === '' );
}

/**
 * Strip Directorist / theme localize blobs attached to jQuery (were ~40–74KB parse cost).
 *
 * @param string $handle Script handle.
 * @return void
 */
function bd_eco_perf_scrub_script_extra_data( $handle ) {
	$wp_scripts = wp_scripts();
	if ( ! ( $wp_scripts instanceof WP_Scripts ) || ! isset( $wp_scripts->registered[ $handle ] ) ) {
		return;
	}
	$obj = $wp_scripts->registered[ $handle ];
	if ( empty( $obj->extra['data'] ) || ! is_string( $obj->extra['data'] ) ) {
		return;
	}
	$data = $obj->extra['data'];
	$data = preg_replace( '/(?:^|\n)\s*var\s+directorist\s*=\s*\{.*?\};/s', "\n", $data );
	$data = preg_replace( '/(?:^|\n)\s*var\s+directorist_signin_signup_params\s*=\s*\{.*?\};/s', "\n", $data );
	$data = preg_replace( '/(?:^|\n)\s*var\s+atbdp_social_login_obj\s*=\s*\{.*?\};/s', "\n", $data );
	$data = preg_replace( '/(?:^|\n)\s*var\s+onelisting_localize_data\s*=\s*\{.*?\};/s', "\n", $data );
	$data = trim( (string) $data );
	if ( $data === '' ) {
		unset( $wp_scripts->registered[ $handle ]->extra['data'] );
	} else {
		$wp_scripts->registered[ $handle ]->extra['data'] = $data . "\n";
	}
}

/**
 * Directory guest homepage: cut main-thread JS not needed for first paint / WA hero / Finder.
 * Keeps bds-ai-finder, GA4, menu-chrome, compose CTAs. Menu lock owns hamburger (no Bootstrap JS).
 *
 * @return void
 */
function bd_eco_perf_dir_guest_home_js() {
	if ( ! bd_eco_perf_is_dir_guest_home() || ! function_exists( 'wp_scripts' ) ) {
		return;
	}

	// Head pullers that forced jQuery into <head>.
	$head_pullers = array(
		'directorist-search-modal-script',
		'directorist-search-modal',
		'dcl-admin-script',
		'bdb-front-admin',
		'bdg-main-font',
		'atbdp-font',
	);
	foreach ( $head_pullers as $h ) {
		bd_eco_perf_drop_script( $h );
	}

	/*
	 * Guest home surface is WA hero + AI Finder + compose CTAs + menu-chrome.
	 * Directorist search forms / Elementor widgets are CSS-hidden; listing cards are static HTML.
	 * Theme mobile nav is owned by bds-directory-menu-chrome (no Bootstrap dropdowns on home).
	 */
	$drop = array(
		'elementor-webpack-runtime',
		'elementor-frontend-modules',
		'elementor-frontend',
		'elementor-pro-frontend',
		'swiper',
		'directorist-search-form',
		'directorist-select2-script',
		'directorist-select2',
		'directorist-all-listings',
		'directorist-listing-slider',
		'directorist-swiper',
		'directorist-account',
		'directorist-range-slider',
		'directorist-main',
		'directorist-main-script',
		'atbdp_social_login',
		'atbdp-social-login',
		'onelisting-main',
		'bootstrap',
		'jquery-migrate',
	);
	foreach ( $drop as $h ) {
		bd_eco_perf_drop_script( $h );
	}
	bd_eco_perf_drop_matching_scripts(
		array(
			'search-modal',
			'dcl-admin',
			'bdb-front-admin',
			'bdg-main-font',
			'elementor-webpack',
			'elementor-frontend',
			'elementor-pro',
			'directorist-search-form',
			'directorist-select2',
			'directorist-all-listings',
			'directorist-listing-slider',
			'directorist-swiper',
			'directorist-account',
			'directorist-range',
			'social_login',
			'social-login',
			'onelisting-main',
			'bootstrap',
			'jquery-migrate',
			'recaptcha',
			'google-recaptcha',
		),
		array( 'bds-ai', 'ai-finder', 'bds-', 'monsterinsights', 'partnero', 'gtag' )
	);

	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate', 'onelisting-main', 'bootstrap' ) as $h ) {
		bd_eco_perf_scrub_script_extra_data( $h );
	}

	$wp_scripts = wp_scripts();
	if ( ! ( $wp_scripts instanceof WP_Scripts ) ) {
		return;
	}

	// Drop jQuery when nothing left in the queue depends on it (BDS home scripts are vanilla).
	$jq_needed = false;
	$queue     = ! empty( $wp_scripts->queue ) && is_array( $wp_scripts->queue ) ? $wp_scripts->queue : array();
	foreach ( $queue as $handle ) {
		if ( ! is_string( $handle ) || ! isset( $wp_scripts->registered[ $handle ] ) ) {
			continue;
		}
		if ( in_array( $handle, array( 'jquery', 'jquery-core', 'jquery-migrate' ), true ) ) {
			continue;
		}
		$deps = isset( $wp_scripts->registered[ $handle ]->deps ) && is_array( $wp_scripts->registered[ $handle ]->deps )
			? $wp_scripts->registered[ $handle ]->deps
			: array();
		foreach ( $deps as $d ) {
			if ( is_string( $d ) && ( 0 === strcasecmp( $d, 'jquery' ) || 0 === strcasecmp( $d, 'jquery-core' ) || 0 === strcasecmp( $d, 'jquery-migrate' ) ) ) {
				$jq_needed = true;
				break 2;
			}
		}
	}
	if ( ! $jq_needed ) {
		foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $h ) {
			bd_eco_perf_drop_script( $h );
		}
	} else {
		foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $handle ) {
			$wp_scripts->add_data( $handle, 'group', 1 );
		}
		foreach ( $queue as $handle ) {
			if ( ! is_string( $handle ) || ! isset( $wp_scripts->registered[ $handle ] ) ) {
				continue;
			}
			$deps = isset( $wp_scripts->registered[ $handle ]->deps ) && is_array( $wp_scripts->registered[ $handle ]->deps )
				? $wp_scripts->registered[ $handle ]->deps
				: array();
			foreach ( $deps as $d ) {
				if ( is_string( $d ) && ( 0 === strcasecmp( $d, 'jquery' ) || 0 === strcasecmp( $d, 'jquery-core' ) || 0 === strcasecmp( $d, 'jquery-migrate' ) ) ) {
					$wp_scripts->add_data( $handle, 'group', 1 );
					break;
				}
			}
		}
	}
}

add_action( 'wp_enqueue_scripts', 'bd_eco_perf_dir_guest_home_js', 9999 );
add_action( 'wp_print_scripts', 'bd_eco_perf_dir_guest_home_js', 9999 );
add_action( 'wp_print_footer_scripts', 'bd_eco_perf_dir_guest_home_js', 0 );
add_action( 'wp_footer', 'bd_eco_perf_dir_guest_home_js', 1 );

/**
 * Guest home: dequeue CSS for widgets that compose already hides (search Select2,
 * Swiper carousels, business-hours, image-box, Addonskit global). Header/theme
 * Bootstrap + style.css stay (header lock). Deferred load still counts as unused CSS.
 *
 * @return void
 */
function bd_eco_perf_dir_guest_home_css() {
	if ( ! bd_eco_perf_is_dir_guest_home() ) {
		return;
	}
	$drop = array(
		'directorist-select2-style',
		'directorist-select2',
		'directorist-swiper',
		'directorist-business-hours',
		'widget-image-box',
		'elementor-pro-widget-image-box',
		'swiper',
	);
	foreach ( $drop as $h ) {
		bd_eco_perf_drop_style( $h );
	}
	global $wp_styles;
	if ( ! ( $wp_styles instanceof WP_Styles ) || empty( $wp_styles->registered ) ) {
		return;
	}
	$needles = array(
		'vendor-css/select2',
		'vendor-css/swiper',
		'directorist-business-hours',
		'addonskit-for-elementor/assets/css/style-global',
		'widget-image-box',
		'elementor/assets/lib/swiper',
	);
	$keep = array( 'bds-', 'bd-eco', 'menu-chrome', 'onelisting-style', 'bootstrap' );
	foreach ( array_keys( $wp_styles->registered ) as $handle ) {
		foreach ( $keep as $k ) {
			if ( false !== stripos( (string) $handle, $k ) ) {
				continue 2;
			}
		}
		$src = isset( $wp_styles->registered[ $handle ]->src ) ? (string) $wp_styles->registered[ $handle ]->src : '';
		foreach ( $needles as $n ) {
			if ( false !== stripos( $src, $n ) || false !== stripos( (string) $handle, $n ) ) {
				bd_eco_perf_drop_style( $handle );
				break;
			}
		}
	}
}

add_action( 'wp_enqueue_scripts', 'bd_eco_perf_dir_guest_home_css', 10000 );
add_action( 'wp_print_styles', 'bd_eco_perf_dir_guest_home_css', 10000 );

/**
 * Idle-delay below-fold guest-home inline scripts (GBP/browse/gift/health/travel/DPO/compose cleanup).
 * AI Finder: interaction or 8s after load only — static native hero search owns first paint / LCP.
 *
 * @param string $html Footer HTML chunk.
 * @return string
 */
function bd_eco_perf_dir_guest_home_idle_filter( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}

	// AI Finder: keep config available ASAP but do NOT arm on load/focus (lab CLS when
	// injectHero swaps native search). Interaction or 30s late fallback only.
	$html = preg_replace_callback(
		'#<script([^>]*\bid=["\']bds-ai-finder-js-after["\'][^>]*)>([\s\S]*?)</script>#i',
		static function ( $m ) {
			if ( false !== stripos( $m[1], 'data-bd-eco-lcp-delay' ) ) {
				return $m[0];
			}
			return '<script id="bds-ai-finder-js-after" data-bd-eco-lcp-delay="1">(function(){var src=' . wp_json_encode( $m[2] ) . ';function run(){if(window.__BDS_AI_BOOTED)return;window.__BDS_AI_BOOTED=1;try{(0,eval)(src);}catch(e){}}function arm(){run();}["pointerdown","keydown","touchstart"].forEach(function(t){document.addEventListener(t,arm,{capture:true,passive:true,once:true});});function late(){if(document.readyState==="complete"){setTimeout(arm,30000);}else{window.addEventListener("load",function(){setTimeout(arm,30000);},{once:true});}}late();})();</script>';
		},
		$html,
		1
	);

	$ids = array(
		'bds-hbrowse-data',
		'bds-home-browse-js',
		'bds-gbp-card-js',
		'bds-gbp-hide-zero',
		'bds-gift-slider-js',
		'bds-health-boot-js',
		'bds-dfc-health-boot',
		'bds-tp-js',
		'bds-dir-stats-boot',
		'bds-photo-fallback-js',
		'bds-lm-card-fit',
		'bds-dir-front-compose-js',
		'bds-dfc-wa-cards',
		// Intentionally NOT idle: bds-home-cta-place-js / gift-place / dtd-home (DOM relocate → CLS).
	);
	$moved = false;
	foreach ( $ids as $id ) {
		$html = preg_replace_callback(
			'#<script([^>]*\bid=["\']' . preg_quote( $id, '#' ) . '["\'][^>]*)>([\s\S]*?)</script>#i',
			static function ( $m ) use ( $id, &$moved ) {
				if ( false !== stripos( $m[1], 'data-bd-eco-idle' ) ) {
					return $m[0];
				}
				$moved = true;
				return '<script id="' . esc_attr( $id ) . '" data-bd-eco-idle="1">window.__BDS_IDLE=window.__BDS_IDLE||[];window.__BDS_IDLE.push(' . wp_json_encode( $m[2] ) . ');</script>';
			},
			$html,
			1
		);
	}
	if ( $moved && false === strpos( $html, 'id="bd-eco-idle-runner"' ) ) {
		// Do NOT requestIdleCallback with a short timeout — that injects during LH CLS window.
		$html .= '<script id="bd-eco-idle-runner">(function(){function drain(){var q=window.__BDS_IDLE||[];if(!q.length)return;window.__BDS_IDLE=[];for(var i=0;i<q.length;i++){try{(0,eval)(q[i]);}catch(e){}}}function arm(){drain();}document.addEventListener("scroll",arm,{once:true,passive:true});document.addEventListener("pointerdown",arm,{once:true,passive:true});setTimeout(arm,12000);})();</script>';
	}
	return is_string( $html ) ? $html : '';
}

/**
 * @return void
 */
function bd_eco_perf_dir_guest_home_idle_start() {
	if ( ! bd_eco_perf_is_dir_guest_home() ) {
		return;
	}
	ob_start( 'bd_eco_perf_dir_guest_home_idle_filter' );
}

/**
 * @return void
 */
function bd_eco_perf_dir_guest_home_idle_end() {
	if ( ! bd_eco_perf_is_dir_guest_home() ) {
		return;
	}
	if ( ob_get_level() > 0 ) {
		ob_end_flush();
	}
}

add_action( 'wp_footer', 'bd_eco_perf_dir_guest_home_idle_start', 0 );
add_action( 'wp_footer', 'bd_eco_perf_dir_guest_home_idle_end', 100000 );

/**
 * Defer non-critical scripts. Never defer jQuery / Elementor on .co checkout flows.
 */
add_filter(
	'script_loader_tag',
	static function ( $tag, $handle, $src ) {
		if ( is_admin() || ! is_string( $tag ) || ! is_string( $handle ) ) {
			return $tag;
		}
		if ( preg_match( '/\s(?:defer|async)\b/i', $tag ) ) {
			return $tag;
		}
		// Keep interactive cores synchronous.
		$keep_sync = array(
			'jquery',
			'jquery-core',
			'jquery-migrate',
			'woocommerce',
			'wc-checkout',
			'wc-add-to-cart',
			'password-strength-meter',
			'wc-password-strength-meter',
			'elementor-frontend',
			'elementor-pro-frontend',
			'elementor-webpack-runtime',
			'bds-ai-finder',
		);
		foreach ( $keep_sync as $k ) {
			if ( 0 === strcasecmp( $handle, $k ) || 0 === strpos( $handle, $k . '-' ) ) {
				return $tag;
			}
		}
		$defer = array(
			'wordpress-seo',
			'yoast',
			'wp-seo',
			'rank-math',
			'svg-support',
			'wp-embed',
			'comment-reply',
			'devicepx',
			'google-recaptcha',
			'recaptcha',
			'berq',
			'lazysizes',
			'regenerator-runtime',
			'wp-polyfill',
			'partnero',
			'facebook',
			'fbevents',
			'googleidentity',
			'gsi',
			'poper',
			'hoverintent',
			'imagesloaded',
			'masonry',
			'wp-embed',
		);
		foreach ( $defer as $needle ) {
			if ( false !== stripos( $handle, $needle ) ) {
				return str_replace( ' src', ' defer src', $tag );
			}
		}
		// Defer by src for third-party SDKs registered without friendly handles.
		if ( is_string( $src ) && preg_match( '/(connect\.facebook\.net|accounts\.google\.com\/gsi|partnero\.com|poper\.ai|recaptcha\/api\.js|js\.stripe\.com)/i', $src ) ) {
			return str_replace( ' src', ' defer src', $tag );
		}
		// Directory / Social: defer Directorist maps & charts until after parse.
		$host = bd_eco_perf_host();
		if ( false !== strpos( $host, 'directory.branddad' ) || false !== strpos( $host, 'branddad.social' ) ) {
			if ( preg_match( '/(mapbox|leaflet|google.?maps|chart\.js|swiper|slick|owl)/i', $handle . $src ) ) {
				return str_replace( ' src', ' defer src', $tag );
			}
		}
		return $tag;
	},
	25,
	3
);

/** Add loading=lazy to images missing it (skip tiny icons / first hero candidates). */
add_filter(
	'the_content',
	static function ( $html ) {
		if ( ! is_string( $html ) || is_admin() || is_feed() ) {
			return $html;
		}
		return preg_replace_callback(
			'/<img\b([^>]*?)>/i',
			static function ( $m ) {
				$attrs = $m[1];
				if ( preg_match( '/\bloading\s*=/i', $attrs ) ) {
					return $m[0];
				}
				if ( preg_match( '/\bfetchpriority\s*=\s*[\'"]high[\'"]/i', $attrs ) ) {
					return $m[0];
				}
				if ( preg_match( '/\b(wp-smiley|emoji|avatar|logo|site-logo|custom-logo)\b/i', $attrs ) ) {
					return $m[0];
				}
				return '<img loading="lazy" decoding="async"' . $attrs . '>';
			},
			$html
		);
	},
	20
);

add_filter(
	'post_thumbnail_html',
	static function ( $html ) {
		if ( ! is_string( $html ) || preg_match( '/\bloading\s*=/i', $html ) ) {
			return $html;
		}
		return preg_replace( '/<img\b/i', '<img loading="lazy" decoding="async"', $html, 1 );
	},
	20
);

/**
 * Directory: delay Ask BrandDad heavy inline boot on listing singles until idle/open.
 * Homepage keeps immediate hero UX. Does not remove the feature.
 */
add_action(
	'wp_footer',
	static function () {
		$host = bd_eco_perf_host();
		if ( false === strpos( $host, 'directory.branddad' ) ) {
			return;
		}
		if ( is_front_page() || is_home() ) {
			return;
		}
		?>
		<script id="bd-eco-ai-defer">
		(function(){
		  try{
		    var panel=document.getElementById('bds-ai-panel');
		    var btn=document.getElementById('bds-ai-launcher');
		    if(!btn) return;
		    // Soft: do not block; just hint browser to deprioritize until open.
		    if(panel){ panel.setAttribute('data-bd-eco-deferred','1'); }
		    var warm=false;
		    function warmGeo(){
		      if(warm) return; warm=true;
		      try{
		        if(navigator.geolocation && window.BDS_AI_FINDER){
		          /* leave geo until user asks near me — reduces main-thread work */
		        }
		      }catch(e){}
		    }
		    btn.addEventListener('click', warmGeo, {once:true, passive:true});
		    if('requestIdleCallback' in window){ requestIdleCallback(function(){}, {timeout:4000}); }
		  }catch(e){}
		})();
		</script>
		<?php
	},
	99
);

/**
 * Critical CSS: kill preloader + home LCP/CLS reserves (kept in sync with early-html).
 *
 * @return string
 */
function bd_eco_perf_kill_preloader_css() {
	return '<style id="bd-eco-kill-preloader">#theme-preloader,#preloader{display:none!important;visibility:hidden!important;opacity:0!important;pointer-events:none!important;background:none!important;background-image:none!important;width:0!important;height:0!important;max-height:0!important;overflow:hidden!important;position:absolute!important;left:-9999px!important}'
		. 'body.home .elementor-widget-image-box,body.home .elementor-image-box-wrapper,body.home [data-bds-dpo-hide]{display:none!important}'
		. 'body.home .bds-wah,body.home .bds-wah__title,body.home .bds-wah__lead,body.home #bds-wa-hero{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif!important}'
		. 'body.home #bds-wa-hero,body.home .bds-wah{min-height:min(92vh,1100px);box-sizing:border-box}'
		. 'body.home .bds-wah__search{min-height:58px}'
		. 'body.home #site-header.menu-area,body.home #site-header .theme-header-menu-full{min-height:56px;box-sizing:border-box}'
		. 'body.home #site-header .container{width:100%;max-width:1140px;margin-left:auto;margin-right:auto;padding-left:15px;padding-right:15px;box-sizing:border-box}'
		. 'body.home #site-header .row{display:flex;flex-wrap:wrap;align-items:center;margin-left:-15px;margin-right:-15px}'
		. 'body.home #site-header [class*="col-"]{position:relative;width:100%;padding-left:15px;padding-right:15px;box-sizing:border-box}'
		. 'body.home #site-header img{max-width:100%;height:auto;vertical-align:middle}'
		. 'body.home #site-header .theme-logo img,body.home #site-header .custom-logo,body.home #site-header .custom-logo-link img{display:block;max-height:44px;width:auto;height:auto}'
		. 'body.home #bds-dir-types,body.home .bds-dtd{min-height:420px;box-sizing:border-box}'
		. '@media(min-width:992px){body.home #site-header.menu-area,body.home #site-header .theme-header-menu-full{min-height:72px}'
		. 'body.home #site-header .theme-logo img,body.home #site-header .custom-logo,body.home #site-header .custom-logo-link img{max-height:48px}'
		. 'body.home #site-header .theme-main-navigation-inner,body.home #site-header .theme-header-menu-right{min-height:48px}'
		. 'body.home #bds-wa-hero .bds-wah__inner,body.home .bds-wah__inner{max-width:1140px;margin-left:auto;margin-right:auto;padding-left:15px;padding-right:15px;box-sizing:border-box}}'
		. '@media(max-width:900px){body.home #bds-dir-types,body.home .bds-dtd{min-height:920px}}'
		. '@media(max-width:620px){body.home #bds-dir-types,body.home .bds-dtd{min-height:2100px}}'
		. 'body.home .directorist-listing-single .directorist-thumnail-card,body.home .directorist-listing-single figure{aspect-ratio:4/3;overflow:hidden}'
		. 'body.home .directorist-thumnail-card-front-img{width:100%;height:auto;aspect-ratio:4/3;object-fit:cover}'
		. 'body.home .bd-home-blog__media{min-height:180px;aspect-ratio:3/2;display:block;overflow:hidden}'
		. 'body.home .bd-home-blog__media img{width:100%;height:100%;object-fit:cover;display:block}</style>';
}

/** Marker for verify scripts + Directory preloader kill (LCP). */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}
		echo '<meta name="bd-eco-perf" content="' . esc_attr( BD_ECO_PERF_VER ) . '">' . "\n";
		if ( function_exists( 'bd_eco_perf_is_directory' ) && bd_eco_perf_is_directory() && function_exists( 'bd_eco_perf_front_guest' ) && bd_eco_perf_front_guest() ) {
			echo bd_eco_perf_kill_preloader_css() . "\n";
		}
	},
	1
);

/**
 * Keep a rotating subset of Directory pages warm so guests rarely pay a cold rebuild.
 * Runs every 10 minutes; write-driven refresh has priority over this fallback.
 */
add_action(
	'init',
	static function () {
		if ( ! bd_eco_perf_is_directory() ) {
			return;
		}
		$legacy = wp_next_scheduled( 'bd_eco_perf_warm_home' );
		// Clear orphaned/superseded cadences and reschedule on the bounded 10-minute pass.
		if ( $legacy && ! wp_get_schedule( 'bd_eco_perf_warm_home' ) ) {
			wp_unschedule_event( $legacy, 'bd_eco_perf_warm_home' );
			$legacy = false;
		}
		$sched = wp_get_schedule( 'bd_eco_perf_warm_home' );
		if ( $legacy && 'bd_eco_ten_minutes' !== $sched ) {
			wp_unschedule_event( $legacy, 'bd_eco_perf_warm_home' );
			$legacy = false;
		}
		if ( ! wp_next_scheduled( 'bd_eco_perf_warm_home' ) ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'bd_eco_ten_minutes', 'bd_eco_perf_warm_home' );
		}
		if ( ! wp_next_scheduled( 'bd_eco_perf_refresh_fallback' ) ) {
			wp_schedule_event( time() + 30 * MINUTE_IN_SECONDS, 'bd_eco_thirty_minutes', 'bd_eco_perf_refresh_fallback' );
		}
	},
	20
);

add_filter(
	'cron_schedules',
	static function ( $schedules ) {
		if ( ! isset( $schedules['bd_eco_five_minutes'] ) ) {
			$schedules['bd_eco_five_minutes'] = array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => 'BrandDad eco every 5 minutes',
			);
		}
		if ( ! isset( $schedules['bd_eco_ten_minutes'] ) ) {
			$schedules['bd_eco_ten_minutes'] = array(
				'interval' => 10 * MINUTE_IN_SECONDS,
				'display'  => 'BrandDad eco every 10 minutes',
			);
		}
		if ( ! isset( $schedules['bd_eco_thirty_minutes'] ) ) {
			$schedules['bd_eco_thirty_minutes'] = array(
				'interval' => 30 * MINUTE_IN_SECONDS,
				'display'  => 'BrandDad eco every 30 minutes',
			);
		}
		return $schedules;
	}
);

/**
 * Strip browse-only junk tags from cached HTML (safety net for hard-injected SDKs).
 * Does not change visible layout/CSS look of card grids.
 *
 * @param string $html HTML.
 * @param string $path Request path.
 * @return string
 */
function bd_eco_perf_html_slim( $html, $path ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( function_exists( 'bd_eco_early_html_strip_bqucss' ) ) {
		$html = bd_eco_early_html_strip_bqucss( $html );
	}
	$original = $html;
	$html = preg_replace( '#<script[^>]+formgent[^>]*>.*?</script>#is', '', $html );
	$html = preg_replace( '#<link[^>]+formgent[^>]*>#i', '', $html );
	// OneListing theme preloader was mobile LCP (full-viewport SVG until JS hid it).
	$html = preg_replace( '#<div\s+id=(["\'])theme-preloader\1[^>]*>\s*</div>#i', '', $html );
	if ( is_string( $html ) && false === strpos( $html, 'id="bd-eco-kill-preloader"' ) && false === strpos( $html, "id='bd-eco-kill-preloader'" ) ) {
		$css = bd_eco_perf_kill_preloader_css();
		if ( preg_match( '/<\/head>/i', $html ) ) {
			$html = preg_replace( '/<\/head>/i', $css . '</head>', $html, 1 );
		}
	}
	// Guest homepage: strip third-party JS that dequeue can miss on hard-injected tags.
	$is_home_path = ( $path === '/' || $path === '' );
	if ( $is_home_path ) {
		$home_drop_js = array(
			'elementor/assets/js/webpack.runtime',
			'elementor/assets/js/frontend-modules',
			'elementor/assets/js/frontend',
			'elementor/assets/lib/swiper',
			'directorist/assets/build/js/public/search-form',
			'directorist/assets/vendor-js/select2',
			'directorist/assets/build/js/public/listing-slider',
			'directorist/assets/vendor-js/swiper',
			'directorist/assets/build/js/public/all-listings',
			'directorist/assets/build/js/public/account',
			'themes/onelisting-pro/assets/js/main.js',
			'themes/onelisting-pro/assets/vendors/bootstrap/js/bootstrap.bundle',
			'jquery/jquery-migrate',
			'recaptcha/api.js',
			'accounts.google.com/gsi',
			'connect.facebook.net',
			'app.poper.ai',
			'share/poper.js',
		);
		foreach ( $home_drop_js as $n ) {
			$html = preg_replace( '#<script[^>]+src=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>\s*</script>#i', '', $html );
		}
		$html = preg_replace( '#<script[^>]*\bid=(["\'])jquery-core-js-extra\1[^>]*>.*?</script>#is', '', $html );
		$html = preg_replace( '#<script[^>]*\bid=(["\'])jquery-migrate-js-extra\1[^>]*>.*?</script>#is', '', $html );
		$html = preg_replace( '#<script[^>]*\bid=(["\'])onelisting-main-js-extra\1[^>]*>.*?</script>#is', '', $html );
		$html = preg_replace( '#<script[^>]*\bid=(["\'])directorist-account-js-extra\1[^>]*>.*?</script>#is', '', $html );
		$html = preg_replace( '#<script[^>]*\bid=(["\'])atbdp_social_login-js-extra\1[^>]*>.*?</script>#is', '', $html );
	}
	$is_reg = (bool) preg_match( '#^/registration/?$#', $path );
	if ( $is_reg ) {
		$html = preg_replace( '#<style[^>]*id=(["\'])bqucss-used-css-inline-css\1[^>]*>.*?</style>#is', '', $html );
		$reg_drop_js = array(
			'directorist-booking',
			'directorist-gallery',
			'directorist-compare',
			'directorist-claim',
			'directorist-faqs',
			'directorist-job-manager',
			'directorist-announcement',
			'listings-with-map',
			'account-button/script',
			'search-modal/script',
			'magnific-popup',
			'timepicker',
			'sweetalert',
			'app.poper.ai',
			'ez-media-uploader',
			'range-slider',
		);
		foreach ( $reg_drop_js as $n ) {
			$html = preg_replace( '#<script[^>]+src=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>\s*</script>#i', '', $html );
		}
		$reg_drop_css = array(
			'directorist-booking',
			'directorist-gallery',
			'directorist-compare',
			'directorist-claim',
			'directorist-faqs',
			'directorist-job-manager',
			'directorist-announcement',
			'listings-with-map',
			'magnific-popup',
			'timepicker',
			'ez-media-uploader',
			'sweetalert',
			'wp-block-library',
			'addonskit',
		);
		foreach ( $reg_drop_css as $n ) {
			$html = preg_replace( '#<link[^>]+href=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>#i', '', $html );
		}
		return bd_eco_perf_html_keep( $original, $html );
	}
	$is_browse = ( '/' === $path )
		|| (bool) preg_match( '#^/(all-listings|all-categories|all-locations|single-category|location|locations|search-result|feedback)(/|$)#', $path );
	$is_woo = (bool) preg_match( '#^/(product|product-category|shop)(/|$)#', $path );
	if ( ! $is_browse && ! $is_woo ) {
		return bd_eco_perf_html_keep( $original, $html );
	}
	$script_needles = array(
		'formgent',
		'directorist-booking',
		'directorist-gallery',
		'directorist-compare',
		'directorist-claim',
		'directorist-faqs',
		'directorist-job-manager',
		'directorist-announcement',
		'directorist-social-login',
		'directorist-pricing-plans',
		'listing-owner-dashboard',
		'account-button/script',
		'search-modal/script',
		'magnific-popup',
		'timepicker',
		'sweetalert',
		'wp-includes/js/dist/',
		'wp-includes/js/dist/vendor/react',
		'wp-includes/js/dist/vendor/lodash',
		'wp-includes/js/dist/vendor/moment',
		'jquery/ui/sortable',
		'jquery/ui/draggable',
		'jquery/ui/mouse',
		'app.poper.ai',
		'connect.facebook.net',
		'accounts.google.com/gsi',
		'ez-media-uploader',
	);
	foreach ( $script_needles as $n ) {
		$html = preg_replace( '#<script[^>]+src=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>\s*</script>#i', '', $html );
		$html = preg_replace( '#<script[^>]+src=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*/>#i', '', $html );
	}
	$link_needles = array(
		'directorist-booking',
		'directorist-gallery',
		'directorist-compare',
		'directorist-claim',
		'directorist-faqs',
		'directorist-job-manager',
		'directorist-announcement',
		'directorist-social-login',
		'magnific-popup',
		'timepicker',
		'ez-media-uploader',
		'sweetalert',
		'wp-block-library',
	);
	foreach ( $link_needles as $n ) {
		$html = preg_replace( '#<link[^>]+href=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>#i', '', $html );
	}
	if ( $is_home_path ) {
		$home_drop_css = array(
			'vendor-css/select2',
			'vendor-css/swiper',
			'directorist-business-hours',
			'addonskit-for-elementor/assets/css/style-global',
			'widget-image-box',
			'elementor/assets/lib/swiper',
		);
		foreach ( $home_drop_css as $n ) {
			$html = preg_replace( '#<link[^>]+href=[\'"][^\'"]*' . preg_quote( $n, '#' ) . '[^\'"]*[\'"][^>]*>#i', '', $html );
		}
		$html = bd_eco_perf_rewrite_html_webp( $html );
		$html = bd_eco_perf_dir_home_a11y_html( $html );
	}
	return bd_eco_perf_html_keep( $original, $html );
}

/**
 * Persist guest HTML for early/disk HIT. Browse archives use path-only keys
 * (Directorist in_cat redirects share one object). Retries failed writes.
 *
 * @param string $path             Request path e.g. /single-category/coffee-shops/.
 * @param string $html             Full HTML document.
 * @param bool   $use_request_query When true (live OB writer), append allowlisted query suffix.
 * @return bool
 */
function bd_eco_perf_html_cache_store( $path, $html, $use_request_query = false ) {
	if ( ! is_string( $html ) || strlen( $html ) < 2000 ) {
		bd_eco_perf_warm_note_fail( $path, 'html_too_short' );
		return false;
	}
	if ( false !== stripos( $html, 'critical error' ) ) {
		bd_eco_perf_warm_note_fail( $path, 'critical_error_body' );
		return false;
	}
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	if ( ! bd_eco_perf_html_cache_path_ok( $path ) ) {
		return false;
	}
	$html = bd_eco_perf_html_slim( $html, $path );
	if ( ( '/' === $path || '' === $path ) && strlen( $html ) > 900000 ) {
		bd_eco_perf_warm_note_fail( $path, 'html_too_heavy' );
		return false;
	}
	$host = bd_eco_perf_host();
	$suf  = '';
	if ( $use_request_query ) {
		$suf = bd_eco_perf_html_cache_query_suffix();
	}
	$gen  = defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'prod1112';
	$key  = $host . '|' . $path . $suf . '|' . $gen;
	$file = bd_eco_perf_html_cache_file( $key );
	$dir  = dirname( $file );
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$attempts = 3;
	for ( $i = 0; $i < $attempts; $i++ ) {
		$tmp = $file . '.' . getmypid() . '.' . $i . '.tmp';
		$ok  = @file_put_contents( $tmp, $html, LOCK_EX );
		if ( false === $ok || ! is_file( $tmp ) ) {
			@unlink( $tmp );
			usleep( 25000 * ( $i + 1 ) );
			continue;
		}
		// Verify non-empty write before commit.
		if ( (int) filesize( $tmp ) < 2000 ) {
			@unlink( $tmp );
			usleep( 25000 * ( $i + 1 ) );
			continue;
		}
		if ( @rename( $tmp, $file ) ) {
			@chmod( $file, 0644 );
			return true;
		}
		// Never unlink a valid prior object: a failed replace must preserve stale-fast HTML.
		@unlink( $tmp );
		usleep( 40000 * ( $i + 1 ) );
	}
	bd_eco_perf_warm_note_fail( $path, 'write_retry_exhausted' );
	return false;
}

/**
 * Record a cache-write / warm failure for Network Hub.
 *
 * @param string $path Path.
 * @param string $reason Reason code.
 * @return void
 */
function bd_eco_perf_warm_note_fail( $path, $reason ) {
	$status = get_option( 'bd_eco_perf_warm_status', array() );
	if ( ! is_array( $status ) ) {
		$status = array();
	}
	if ( ! isset( $status['fails'] ) || ! is_array( $status['fails'] ) ) {
		$status['fails'] = array();
	}
	$status['fails'][] = array(
		'at'     => time(),
		'path'   => (string) $path,
		'reason' => (string) $reason,
	);
	$status['fails'] = array_slice( $status['fails'], -25 );
	$status['last_fail_at'] = time();
	update_option( 'bd_eco_perf_warm_status', $status, false );
}

/**
 * Critical guest URLs kept permanently warm.
 *
 * @return string[]
 */
function bd_eco_perf_warm_paths() {
	return array(
		'/',
		'/all-listings/',
		'/all-categories/',
		'/all-locations/',
		'/single-category/coffee-shops/',
		'/single-category/restaurants/',
		'/single-category/hotels/',
		'/single-category/digital-services/',
		'/single-category/digital-marketing/',
		'/single-category/social-media-services/',
		'/single-category/instagram/',
		'/single-category/tiktok/',
		'/single-category/youtube/',
		'/single-category/linkedin/',
		'/single-category/telegram/',
		'/single-category/facebook/',
		'/single-category/twitter/',
		'/single-category/threads/',
		'/product/smc-eileenfisher-com-100/',
		'/product/smc-cozyearth-com-50/',
		'/product-category/discount-gift-cards/',
		'/shop/',
		'/feedback/',
		'/select-your-plan/',
		'/help/',
		'/claim-your-business-listing-branddad-directory/',
	);
}

/**
 * Disk freshness must reflect a real render, not the last probe.
 *
 * @param string $path Path.
 * @return int
 */
function bd_eco_perf_disk_fresh_ttl( $path ) {
	if ( '/' === $path ) {
		return 6 * HOUR_IN_SECONDS;
	}
	if ( preg_match( '#^/(all-listings|all-categories|all-locations|single-category|location|locations)(/|$)#', $path ) ) {
		return 3 * HOUR_IN_SECONDS;
	}
	if ( preg_match( '#^/(product|product-category|shop)(/|$)#', $path ) ) {
		return 10 * MINUTE_IN_SECONDS;
	}
	if ( preg_match( '#^/feedback/?$#', $path ) ) {
		return 5 * MINUTE_IN_SECONDS;
	}
	return 30 * MINUTE_IN_SECONDS;
}

/**
 * Optional cache work yields while imports/listing writes are active or DB is warm.
 *
 * @return array{ok:bool,reason:string,threads:int}
 */
function bd_eco_perf_optional_cache_work_allowed() {
	$dirty_at = (int) get_option( 'bd_eco_perf_dirty_at_v1', 0 );
	if ( $dirty_at > 0 && ( time() - $dirty_at ) < 3 * MINUTE_IN_SECONDS ) {
		return array( 'ok' => false, 'reason' => 'recent_write', 'threads' => -1 );
	}
	global $wpdb;
	if ( ! $wpdb ) {
		return array( 'ok' => false, 'reason' => 'db_unavailable', 'threads' => -1 );
	}
	$row     = $wpdb->get_row( "SHOW STATUS LIKE 'Threads_connected'", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$threads = is_array( $row ) && isset( $row['Value'] ) ? (int) $row['Value'] : -1;
	if ( $threads < 0 ) {
		return array( 'ok' => false, 'reason' => 'db_heat_unknown', 'threads' => $threads );
	}
	if ( $threads >= 40 ) {
		return array( 'ok' => false, 'reason' => 'db_connections', 'threads' => $threads );
	}
	return array( 'ok' => true, 'reason' => 'ready', 'threads' => $threads );
}

/**
 * HTTPS-only loopback fetch with exact Directory redirect validation.
 *
 * @param string $url Initial URL.
 * @param array  $args WP HTTP arguments.
 * @param int    $max_redirects Maximum same-origin redirects.
 * @return array|WP_Error
 */
function bd_eco_perf_same_origin_get( $url, $args = array(), $max_redirects = 3 ) {
	$current = (string) $url;
	for ( $hop = 0; $hop <= $max_redirects; $hop++ ) {
		$parts = wp_parse_url( $current );
		$host  = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		$port  = is_array( $parts ) && isset( $parts['port'] ) ? (int) $parts['port'] : 443;
		if (
			! is_array( $parts )
			|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
			|| ! in_array( $host, array( 'directory.branddad.social', 'www.directory.branddad.social' ), true )
			|| 443 !== $port
		) {
			return new WP_Error( 'bd_eco_unsafe_redirect', 'Cache refresh URL left the Directory HTTPS origin.' );
		}
		$request_args = array_merge(
			$args,
			array(
				'redirection'        => 0,
				'reject_unsafe_urls' => true,
				'sslverify'          => true,
			)
		);
		$response     = wp_remote_get( $current, $request_args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 300 || $code >= 400 ) {
			return $response;
		}
		if ( $hop >= $max_redirects ) {
			return new WP_Error( 'bd_eco_redirect_limit', 'Cache refresh redirect limit reached.' );
		}
		$location = trim( (string) wp_remote_retrieve_header( $response, 'location' ) );
		if ( '' === $location ) {
			return new WP_Error( 'bd_eco_redirect_missing', 'Cache refresh redirect had no location.' );
		}
		if ( '/' === substr( $location, 0, 1 ) && '//' !== substr( $location, 0, 2 ) ) {
			$current = 'https://directory.branddad.social' . $location;
			continue;
		}
		$current = $location;
	}
	return new WP_Error( 'bd_eco_redirect_failed', 'Cache refresh redirect failed.' );
}

/**
 * Warm one path: keep disk HTML fresh without stampeding MySQL.
 * Fresh files are accepted locally; only missing/stale files trigger a render.
 *
 * @param string $p Path.
 * @return array<string,mixed>
 */
function bd_eco_perf_warm_one( $p ) {
	$t0   = microtime( true );
	$host = bd_eco_perf_host();
	if ( $host === '' ) {
		$host = 'directory.branddad.social';
	}
	$gen  = defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'prod1112';
	$key  = $host . '|' . $p . '|' . $gen;
	$file = bd_eco_perf_html_cache_file( $key );
	$need_regen = true;
	if ( is_file( $file ) ) {
		$age  = time() - (int) filemtime( $file );
		$size = (int) filesize( $file );
		$fresh_ttl = bd_eco_perf_disk_fresh_ttl( $p );
		if ( $size >= 2000 && $age >= 0 && $age < $fresh_ttl ) {
			// Do not touch mtime: age must remain the age of the rendered content.
			return array(
				'path'   => $p,
				'ok'     => true,
				'ms'     => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
				'code'   => 200,
				'bytes'  => $size,
				'stored' => false,
				'slow'   => false,
				'err'    => '',
				'fetch'  => 'disk-fresh',
				'regen'  => false,
				'age'    => $age,
			);
		}
	}

	$fetch_url = home_url( $p );
	if ( $need_regen ) {
		// Category: warm via all-listings?in_cat= to avoid clean-URL 302 dead-ends.
		if ( preg_match( '#^/single-category/([^/]+)/?$#', $p, $m ) ) {
			$slug = sanitize_title( $m[1] );
			$term = function_exists( 'get_term_by' ) ? get_term_by( 'slug', $slug, 'at_biz_dir-category' ) : false;
			if ( ! $term || is_wp_error( $term ) ) {
				$term = function_exists( 'get_term_by' ) ? get_term_by( 'slug', $slug, 'atbdp_category' ) : false;
			}
			if ( $term && ! is_wp_error( $term ) && ! empty( $term->term_id ) ) {
				$fetch_url = add_query_arg(
					array(
						'in_cat'  => (int) $term->term_id,
						'nocache' => '1',
						'bd_warm' => BD_ECO_PERF_VER,
					),
					home_url( '/all-listings/' )
				);
			} else {
				$fetch_url = add_query_arg(
					array(
						'nocache' => '1',
						'bd_warm' => BD_ECO_PERF_VER,
					),
					home_url( $p )
				);
			}
		} else {
			$fetch_url = add_query_arg(
				array(
					'nocache' => '1',
					'bd_warm' => BD_ECO_PERF_VER,
				),
				home_url( $p )
			);
		}
	}

	$hdr = array(
		'User-Agent'    => 'BrandDadEcoWarm/' . BD_ECO_PERF_VER,
		'Accept'        => 'text/html',
		'Cache-Control' => 'no-cache',
		'Pragma'        => 'no-cache',
	);
	$timeout = $need_regen ? ( preg_match( '#single-category|all-listings#', $fetch_url ) ? 120 : 75 ) : 30;
	$res     = bd_eco_perf_same_origin_get(
		$fetch_url,
		array(
			'timeout'             => $timeout,
			'blocking'            => true,
			'limit_response_size' => 4 * 1024 * 1024,
			'headers'             => $hdr,
		),
		0
	);
	$row = array(
		'path'   => $p,
		'ok'     => false,
		'ms'     => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
		'code'   => 0,
		'bytes'  => 0,
		'stored' => false,
		'slow'   => false,
		'err'    => '',
		'fetch'  => $fetch_url,
		'regen'  => $need_regen,
	);
	if ( is_wp_error( $res ) ) {
		$row['err'] = $res->get_error_message();
		bd_eco_perf_warm_note_fail( $p, 'http:' . $row['err'] );
		if ( is_file( $file ) && (int) filesize( $file ) >= 2000 ) {
			// Keep serving stale disk; mark ok-ish for hub.
			$row['ok'] = true;
			$row['err'] = 'kept_stale:' . $row['err'];
		}
		return $row;
	}
	$row['code']  = (int) wp_remote_retrieve_response_code( $res );
	$body         = (string) wp_remote_retrieve_body( $res );
	$row['bytes'] = strlen( $body );
	$row['slow']  = $row['ms'] >= 8000;
	if ( 200 === $row['code'] && $row['bytes'] >= 2000 ) {
		if ( $need_regen || ! is_file( $file ) ) {
			$row['stored'] = bd_eco_perf_html_cache_store( $p, $body );
			if ( ! $row['stored'] ) {
				usleep( 50000 );
				$row['stored'] = bd_eco_perf_html_cache_store( $p, $body );
			}
			$row['ok'] = (bool) $row['stored'];
		}
	} elseif ( is_file( $file ) && (int) filesize( $file ) >= 2000 ) {
		$row['ok']  = true;
		$row['err'] = 'kept_stale_http_' . $row['code'];
	} else {
		bd_eco_perf_warm_note_fail( $p, 'bad_response_' . $row['code'] );
	}
	return $row;
}

add_action(
	'bd_eco_perf_warm_home',
	static function () {
		if ( ! bd_eco_perf_is_directory() ) {
			return;
		}
		$allowed = bd_eco_perf_optional_cache_work_allowed();
		$queued  = bd_eco_perf_dirty_queue_count();
		if ( empty( $allowed['ok'] ) || $queued > 0 ) {
			update_option(
				'bd_eco_perf_warm_skip_v1',
				array(
					'at'      => time(),
					'reason'  => $queued > 0 ? 'dirty_queue_priority' : (string) $allowed['reason'],
					'threads' => (int) $allowed['threads'],
					'queued'  => $queued,
				),
				false
			);
			return;
		}
		$started = time();
		$all_paths = bd_eco_perf_warm_paths();
		$total     = count( $all_paths );
		$cursor    = $total > 0 ? ( (int) get_option( 'bd_eco_perf_warm_cursor_v1', 0 ) % $total ) : 0;
		$paths     = array();
		for ( $i = 0; $i < min( 4, $total ); $i++ ) {
			$paths[] = $all_paths[ ( $cursor + $i ) % $total ];
		}
		if ( $total > 0 ) {
			update_option( 'bd_eco_perf_warm_cursor_v1', ( $cursor + count( $paths ) ) % $total, false );
		}
		$rows    = array();
		$ok_n    = 0;
		$slow    = array();
		foreach ( $paths as $p ) {
			$row    = bd_eco_perf_warm_one( $p );
			$rows[] = $row;
			if ( ! empty( $row['ok'] ) ) {
				$ok_n++;
			}
			if ( ! empty( $row['slow'] ) ) {
				$slow[] = $p;
			}
			// Serialize warms — protect StartHost max_user_connections.
			usleep( 400000 );
		}
		$prev = get_option( 'bd_eco_perf_warm_status', array() );
		if ( ! is_array( $prev ) ) {
			$prev = array();
		}
		$status = array(
			'at'            => time(),
			'started'       => $started,
			'duration_ms'   => (int) ( ( time() - $started ) * 1000 ),
			'ver'           => BD_ECO_PERF_VER,
			'gen'           => defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : '',
			'next'          => wp_next_scheduled( 'bd_eco_perf_warm_home' ),
			'schedule'      => wp_get_schedule( 'bd_eco_perf_warm_home' ),
			'ok'            => $ok_n,
			'total'         => count( $paths ),
			'candidate_total'=> $total,
			'cursor'         => $cursor,
			'threads'        => (int) $allowed['threads'],
			'slow_paths'    => array_values( array_unique( $slow ) ),
			'paths'         => $rows,
			'fails'         => isset( $prev['fails'] ) && is_array( $prev['fails'] ) ? array_slice( $prev['fails'], -25 ) : array(),
			'last_fail_at'  => isset( $prev['last_fail_at'] ) ? (int) $prev['last_fail_at'] : 0,
		);
		update_option( 'bd_eco_perf_warm_status', $status, false );
	}
);

/**
 * On-demand single-path heal (spawned after miss/stale serve).
 *
 * @param string $path Path.
 * @return void
 */
function bd_eco_perf_heal_path( $path ) {
	if ( ! bd_eco_perf_is_directory() || ! is_string( $path ) || ! bd_eco_perf_refresh_path_exists( $path ) ) {
		return;
	}
	bd_eco_perf_mark_cache_path_dirty( $path );
}
add_action( 'bd_eco_perf_heal_path', 'bd_eco_perf_heal_path', 10, 1 );

/**
 * Refuse arbitrary public miss paths before they can enter the refresh queue.
 *
 * @param string $path Path.
 * @return bool
 */
function bd_eco_perf_refresh_path_exists( $path ) {
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return false;
	}
	if ( in_array( $path, array( '/', '/all-listings/', '/shop/', '/feedback/', '/select-your-plan/', '/help/', '/claim-your-business-listing-branddad-directory/' ), true ) ) {
		return true;
	}
	if ( preg_match( '#^/product/([^/]+)/$#', $path, $m ) ) {
		$slug = sanitize_title( $m[1] );
		if ( $slug !== $m[1] ) {
			return false;
		}
		$post = get_page_by_path( $slug, OBJECT, 'product' );
		return $post instanceof WP_Post && 'publish' === $post->post_status && $slug === $post->post_name;
	}
	if ( preg_match( '#^/listing/([^/]+)/$#', $path, $m ) ) {
		$slug = sanitize_title( $m[1] );
		if ( $slug !== $m[1] ) {
			return false;
		}
		foreach ( array( 'at_biz_dir', 'atbdp_listing' ) as $type ) {
			$post = get_page_by_path( $slug, OBJECT, $type );
			if ( $post instanceof WP_Post && 'publish' === $post->post_status && $slug === $post->post_name ) {
				return true;
			}
		}
		return false;
	}
	$taxonomy = '';
	if ( preg_match( '#^/product-category/([^/]+)/$#', $path, $m ) ) {
		$taxonomy = 'product_cat';
	} elseif ( preg_match( '#^/single-category/([^/]+)/$#', $path, $m ) ) {
		$taxonomy = taxonomy_exists( 'at_biz_dir-category' ) ? 'at_biz_dir-category' : 'atbdp_category';
	} elseif ( preg_match( '#^/(?:location|locations)/([^/]+)/$#', $path, $m ) ) {
		$taxonomy = taxonomy_exists( 'at_biz_dir-location' ) ? 'at_biz_dir-location' : 'atbdp_location';
	}
	if ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) ) {
		$slug = sanitize_title( $m[1] );
		if ( $slug !== $m[1] ) {
			return false;
		}
		$term = get_term_by( 'slug', $slug, $taxonomy );
		return $term instanceof WP_Term && $slug === $term->slug;
	}
	return false;
}

/**
 * Route miss healing through the same bounded, load-gated dirty queue.
 *
 * @param string $path Path.
 * @return void
 */
function bd_eco_perf_queue_heal( $path ) {
	if (
		! is_string( $path )
		|| isset( $_GET['s'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		|| isset( $_GET['q'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		|| ! bd_eco_perf_refresh_path_exists( $path )
	) {
		return;
	}
	bd_eco_perf_mark_cache_path_dirty( $path );
}

/**
 * Exact Directory install check, including CLI/cron where HTTP_HOST may be absent.
 *
 * @return bool
 */
function bd_eco_perf_refresh_is_directory_install() {
	$raw_host = isset( $_SERVER['HTTP_HOST'] ) ? (string) $_SERVER['HTTP_HOST'] : '';
	if ( '' !== $raw_host ) {
		$host = strtolower( preg_replace( '/[\r\n\x00\t].*/', '', $raw_host ) );
		$host = preg_replace( '/:\d+$/', '', $host );
		return 'directory.branddad.social' === $host || 'www.directory.branddad.social' === $host;
	}
	$home_host = function_exists( 'home_url' ) ? strtolower( (string) parse_url( home_url( '/' ), PHP_URL_HOST ) ) : '';
	return 'directory.branddad.social' === $home_host || 'www.directory.branddad.social' === $home_host;
}

/**
 * Normalize and allowlist a public cache path.
 *
 * @param string $path Path or URL.
 * @return string
 */
function bd_eco_perf_refresh_path_normalize( $path ) {
	$path = (string) parse_url( (string) $path, PHP_URL_PATH );
	if ( '' === $path || '/' !== $path[0] || strlen( $path ) > 240 ) {
		return '';
	}
	$path = '/' === $path ? '/' : trailingslashit( $path );
	if ( bd_eco_perf_html_cache_path_ok( $path ) ) {
		return $path;
	}
	if ( function_exists( 'bds_lseo_city_map' ) && preg_match( '#^/([a-z0-9-]+)/([a-z0-9-]+)/([a-z0-9-]+)/$#', $path, $m ) ) {
		foreach ( (array) bds_lseo_city_map() as $row ) {
			if ( (string) ( $row['city'] ?? '' ) === $m[1] && (string) ( $row['state'] ?? '' ) === $m[2] ) {
				return $path;
			}
		}
	}
	return '';
}

/**
 * Add a path to this request's deduplicated dirty set.
 *
 * @param string $path Public path.
 * @param string $mode Refresh or invalidate.
 * @return void
 */
function bd_eco_perf_mark_cache_path_dirty( $path, $mode = 'refresh' ) {
	if ( ! bd_eco_perf_refresh_is_directory_install() ) {
		return;
	}
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return;
	}
	if ( empty( $GLOBALS['bd_eco_perf_dirty_paths'] ) || ! is_array( $GLOBALS['bd_eco_perf_dirty_paths'] ) ) {
		$GLOBALS['bd_eco_perf_dirty_paths'] = array();
	}
	$GLOBALS['bd_eco_perf_dirty_paths'][ $path ] = array(
		'at'   => time(),
		'mode' => in_array( $mode, array( 'invalidate', 'purge' ), true ) ? $mode : 'refresh',
	);
}

/**
 * Queue the canonical local SEO listing URL for exact edge purge.
 *
 * @param WP_Post $post Listing post, including a prior post snapshot.
 * @return bool True when a local SEO URL was queued.
 */
function bd_eco_perf_queue_listing_local_url( $post ) {
	if (
		! ( $post instanceof WP_Post )
		|| ! function_exists( 'bds_lseo_city_state_for_post' )
		|| ! function_exists( 'bds_lseo_business_slug' )
	) {
		return false;
	}
	$city_state = bds_lseo_city_state_for_post( (int) $post->ID );
	$business   = sanitize_title( (string) bds_lseo_business_slug( $post ) );
	if ( ! is_array( $city_state ) || '' === $business ) {
		return false;
	}
	$city  = sanitize_title( (string) ( $city_state['city'] ?? '' ) );
	$state = sanitize_title( (string) ( $city_state['state'] ?? '' ) );
	if ( '' !== $city && '' !== $state ) {
		bd_eco_perf_mark_cache_path_dirty( '/' . $city . '/' . $state . '/' . $business . '/', 'purge' );
		return true;
	}
	return false;
}

/**
 * Queue paths affected by a product or Directorist listing write.
 *
 * @param int          $post_id Post ID.
 * @param WP_Post|null $post Post.
 * @return void
 */
function bd_eco_perf_queue_post_refresh( $post_id, $post = null ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$post = $post instanceof WP_Post ? $post : get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return;
	}
	$slug = sanitize_title( (string) $post->post_name );
	if ( 'product' === $post->post_type ) {
		if ( '' !== $slug ) {
			bd_eco_perf_mark_cache_path_dirty( '/product/' . $slug . '/' );
		}
		bd_eco_perf_mark_cache_path_dirty( '/shop/' );
		bd_eco_perf_mark_cache_path_dirty( '/product-category/discount-gift-cards/' );
		bd_eco_perf_mark_cache_path_dirty( '/' );
		return;
	}
	if ( in_array( $post->post_type, array( 'at_biz_dir', 'atbdp_listing' ), true ) ) {
		$has_local_url = bd_eco_perf_queue_listing_local_url( $post );
		if ( '' !== $slug ) {
			bd_eco_perf_mark_cache_path_dirty( '/listing/' . $slug . '/', $has_local_url ? 'invalidate' : 'refresh' );
		}
		bd_eco_perf_mark_cache_path_dirty( '/all-listings/' );
		bd_eco_perf_mark_cache_path_dirty( '/' );
	}
}

/**
 * Invalidate an old detail URL and refresh the aggregates that referenced it.
 *
 * @param int          $post_id Post ID.
 * @param WP_Post|null $post Prior post.
 * @return void
 */
function bd_eco_perf_queue_post_invalidation( $post_id, $post = null ) {
	$post = $post instanceof WP_Post ? $post : get_post( (int) $post_id );
	if ( ! $post ) {
		return;
	}
	$slug = sanitize_title( (string) $post->post_name );
	if ( 'product' === $post->post_type ) {
		if ( '' !== $slug ) {
			bd_eco_perf_mark_cache_path_dirty( '/product/' . $slug . '/', 'invalidate' );
		}
		bd_eco_perf_mark_cache_path_dirty( '/shop/' );
		bd_eco_perf_mark_cache_path_dirty( '/product-category/discount-gift-cards/' );
		bd_eco_perf_mark_cache_path_dirty( '/' );
		return;
	}
	if ( in_array( $post->post_type, array( 'at_biz_dir', 'atbdp_listing' ), true ) ) {
		if ( '' !== $slug ) {
			bd_eco_perf_mark_cache_path_dirty( '/listing/' . $slug . '/', 'invalidate' );
		}
		bd_eco_perf_queue_listing_local_url( $post );
		bd_eco_perf_mark_cache_path_dirty( '/all-listings/' );
		bd_eco_perf_mark_cache_path_dirty( '/' );
	}
}

add_action(
	'save_post',
	static function ( $post_id, $post ) {
		bd_eco_perf_queue_post_refresh( $post_id, $post );
	},
	100,
	2
);

add_action(
	'transition_post_status',
	static function ( $new_status, $old_status, $post ) {
		if ( 'publish' === $new_status ) {
			bd_eco_perf_queue_post_refresh( (int) $post->ID, $post );
		} elseif ( 'publish' === $old_status ) {
			bd_eco_perf_queue_post_invalidation( (int) $post->ID, $post );
		}
	},
	100,
	3
);

add_action(
	'post_updated',
	static function ( $post_id, $post_after, $post_before ) {
		if (
			$post_before instanceof WP_Post
			&& $post_after instanceof WP_Post
			&& ( $post_before->post_name !== $post_after->post_name || $post_before->post_status !== $post_after->post_status )
		) {
			bd_eco_perf_queue_post_invalidation( $post_id, $post_before );
			bd_eco_perf_queue_post_refresh( $post_id, $post_after );
		}
	},
	100,
	3
);

add_action(
	'before_delete_post',
	static function ( $post_id, $post ) {
		bd_eco_perf_queue_post_invalidation( $post_id, $post );
	},
	100,
	2
);

add_action(
	'woocommerce_update_product',
	static function ( $post_id ) {
		bd_eco_perf_queue_post_refresh( (int) $post_id, null );
	},
	100,
	1
);

add_action(
	'woocommerce_product_set_stock',
	static function ( $product ) {
		if ( is_object( $product ) && is_callable( array( $product, 'get_id' ) ) ) {
			bd_eco_perf_queue_post_refresh( (int) $product->get_id(), null );
		}
	},
	100,
	1
);

add_action(
	'set_object_terms',
	static function ( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		$post = get_post( (int) $object_id );
		if ( ! $post || ! in_array( $post->post_type, array( 'product', 'at_biz_dir', 'atbdp_listing' ), true ) ) {
			return;
		}
		bd_eco_perf_queue_post_refresh( (int) $object_id, $post );
		$slugs = wp_get_object_terms( (int) $object_id, (string) $taxonomy, array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $slugs ) || ! is_array( $slugs ) ) {
			$slugs = array();
		}
		$old_slugs = array();
		foreach ( array_slice( (array) $old_tt_ids, 0, 12 ) as $old_tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $old_tt_id, (string) $taxonomy );
			if ( $term instanceof WP_Term ) {
				$slugs[] = (string) $term->slug;
				$old_slugs[] = (string) $term->slug;
			}
		}
		if (
			in_array( $post->post_type, array( 'at_biz_dir', 'atbdp_listing' ), true )
			&& false !== strpos( (string) $taxonomy, 'location' )
			&& function_exists( 'bds_lseo_city_map' )
			&& function_exists( 'bds_lseo_business_slug' )
		) {
			$business = sanitize_title( (string) bds_lseo_business_slug( $post ) );
			foreach ( (array) bds_lseo_city_map() as $row ) {
				if ( $business && array_intersect( (array) ( $row['loc_slugs'] ?? array() ), $old_slugs ) ) {
					bd_eco_perf_mark_cache_path_dirty(
						'/' . sanitize_title( (string) $row['city'] ) . '/' . sanitize_title( (string) $row['state'] ) . '/' . $business . '/',
						'purge'
					);
				}
			}
		}
		foreach ( array_slice( array_unique( $slugs ), 0, 24 ) as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( '' === $slug ) {
				continue;
			}
			if ( 'product_cat' === $taxonomy ) {
				bd_eco_perf_mark_cache_path_dirty( '/product-category/' . $slug . '/' );
			} elseif ( false !== strpos( (string) $taxonomy, 'location' ) ) {
				bd_eco_perf_mark_cache_path_dirty( '/location/' . $slug . '/' );
			} elseif ( false !== strpos( (string) $taxonomy, 'categor' ) ) {
				bd_eco_perf_mark_cache_path_dirty( '/single-category/' . $slug . '/' );
			}
		}
	},
	100,
	6
);

/**
 * Per-path options avoid lost updates when concurrent import requests enqueue work.
 *
 * @param string $path Path.
 * @return string
 */
function bd_eco_perf_dirty_option_name( $path ) {
	return 'bd_eco_perf_dirty_path_' . md5( (string) $path );
}

/**
 * Read a bounded queue snapshot.
 *
 * @param int $limit Maximum paths.
 * @return array<string,array<string,mixed>>
 */
function bd_eco_perf_dirty_queue_entries( $limit = 200 ) {
	global $wpdb;
	if ( ! $wpdb ) {
		return array();
	}
	$limit = max( 1, min( 200, (int) $limit ) );
	$like  = $wpdb->esc_like( 'bd_eco_perf_dirty_path_' ) . '%';
	$names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$like,
			$limit
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out = array();
	foreach ( (array) $names as $name ) {
		$entry = get_option( (string) $name, array() );
		if ( ! is_array( $entry ) || empty( $entry['path'] ) ) {
			continue;
		}
		$path = bd_eco_perf_refresh_path_normalize( (string) $entry['path'] );
		if ( '' === $path ) {
			delete_option( (string) $name );
			continue;
		}
		$entry['option_name'] = (string) $name;
		$out[ $path ]         = $entry;
	}
	return $out;
}

/**
 * @return int
 */
function bd_eco_perf_dirty_queue_count() {
	global $wpdb;
	if ( ! $wpdb ) {
		return 0;
	}
	$like = $wpdb->esc_like( 'bd_eco_perf_dirty_path_' ) . '%';
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$like
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Atomically delete a dirty entry only if this worker still owns its token.
 *
 * @param string $option_name Option name.
 * @param string $token Expected token.
 * @return bool
 */
function bd_eco_perf_dirty_delete_if_token( $option_name, $token ) {
	global $wpdb;
	if ( ! $wpdb || '' === $option_name || '' === $token ) {
		return false;
	}
	$current = get_option( $option_name, null );
	if ( ! is_array( $current ) || ! hash_equals( $token, (string) ( $current['token'] ?? '' ) ) ) {
		return false;
	}
	$deleted = 1 === (int) $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$option_name,
			maybe_serialize( $current )
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $deleted ) {
		wp_cache_delete( $option_name, 'options' );
	}
	return $deleted;
}

/**
 * Atomically update a dirty entry only if this worker still owns its token.
 *
 * @param string $option_name Option name.
 * @param string $token Expected token.
 * @param array  $next Replacement value.
 * @return bool
 */
function bd_eco_perf_dirty_update_if_token( $option_name, $token, $next ) {
	global $wpdb;
	if ( ! $wpdb || '' === $option_name || '' === $token || ! is_array( $next ) ) {
		return false;
	}
	$current = get_option( $option_name, null );
	if ( ! is_array( $current ) || ! hash_equals( $token, (string) ( $current['token'] ?? '' ) ) ) {
		return false;
	}
	$updated = 1 === (int) $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			maybe_serialize( $next ),
			$option_name,
			maybe_serialize( $current )
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $updated ) {
		wp_cache_delete( $option_name, 'options' );
	}
	return $updated;
}

/**
 * Normalize and rank queue modes; destructive freshness work wins a race.
 *
 * @param string $mode Queue mode.
 * @return int
 */
function bd_eco_perf_dirty_mode_rank( $mode ) {
	if ( 'invalidate' === $mode ) {
		return 3;
	}
	if ( 'purge' === $mode ) {
		return 2;
	}
	return 1;
}

/**
 * Producer-side compare-and-swap enqueue for one path.
 *
 * @param string $path Public path.
 * @param string $mode Queue mode.
 * @param int    $now Queue timestamp.
 * @return bool
 */
function bd_eco_perf_dirty_enqueue( $path, $mode, $now ) {
	global $wpdb;
	if ( ! $wpdb ) {
		return false;
	}
	$option_name = bd_eco_perf_dirty_option_name( $path );
	$mode        = in_array( $mode, array( 'invalidate', 'purge' ), true ) ? $mode : 'refresh';
	$make_entry  = static function ( $entry_mode ) use ( $path, $now ) {
		return array(
			'path'       => $path,
			'mode'       => $entry_mode,
			'queued_at'  => $now,
			'token'      => function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : uniqid( 'dirty-', true ),
			'attempts'   => 0,
			'last_error' => '',
		);
	};
	$entry = $make_entry( $mode );
	if ( add_option( $option_name, $entry, '', false ) ) {
		return true;
	}
	for ( $attempt = 0; $attempt < 4; $attempt++ ) {
		wp_cache_delete( $option_name, 'options' );
		$current = get_option( $option_name, null );
		if ( ! is_array( $current ) ) {
			if ( add_option( $option_name, $entry, '', false ) ) {
				return true;
			}
			continue;
		}
		$current_mode = (string) ( $current['mode'] ?? 'refresh' );
		$merged_mode  = bd_eco_perf_dirty_mode_rank( $current_mode ) > bd_eco_perf_dirty_mode_rank( $mode ) ? $current_mode : $mode;
		$next         = $make_entry( $merged_mode );
		$updated      = 1 === (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				maybe_serialize( $next ),
				$option_name,
				maybe_serialize( $current )
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $updated ) {
			wp_cache_delete( $option_name, 'options' );
			return true;
		}
	}
	return false;
}

/**
 * Evict only stale refresh work under the worker lock, never during imports.
 *
 * @return int Number removed.
 */
function bd_eco_perf_evict_refresh_overflow() {
	$count = bd_eco_perf_dirty_queue_count();
	if ( $count <= 200 ) {
		return 0;
	}
	global $wpdb;
	$like  = $wpdb->esc_like( 'bd_eco_perf_dirty_path_' ) . '%';
	$names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$like,
			min( $count, 400 )
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$candidates = array();
	foreach ( (array) $names as $name ) {
		$entry = get_option( (string) $name, array() );
		if ( is_array( $entry ) ) {
			$candidates[ (string) $name ] = $entry;
		}
	}
	uasort(
		$candidates,
		static function ( $a, $b ) {
			return (int) ( $a['queued_at'] ?? 0 ) <=> (int) ( $b['queued_at'] ?? 0 );
		}
	);
	$protected = array( '/', '/all-listings/', '/shop/', '/product-category/discount-gift-cards/' );
	$remove    = $count - 200;
	$removed   = 0;
	foreach ( $candidates as $name => $entry ) {
		if ( $remove <= 0 ) {
			break;
		}
		$path = bd_eco_perf_refresh_path_normalize( (string) ( $entry['path'] ?? '' ) );
		$mode = (string) ( $entry['mode'] ?? 'refresh' );
		if ( 'refresh' !== $mode || in_array( $path, $protected, true ) ) {
			continue;
		}
		if ( bd_eco_perf_dirty_delete_if_token( (string) $name, (string) ( $entry['token'] ?? '' ) ) ) {
			--$remove;
			++$removed;
		}
	}
	return $removed;
}

/**
 * Persist one option per path and defer work until writes are quiet.
 *
 * @return void
 */
function bd_eco_perf_flush_dirty_paths() {
	$pending = isset( $GLOBALS['bd_eco_perf_dirty_paths'] ) && is_array( $GLOBALS['bd_eco_perf_dirty_paths'] )
		? $GLOBALS['bd_eco_perf_dirty_paths']
		: array();
	if ( ! $pending ) {
		return;
	}
	$now = time();
	$protected = array( '/', '/all-listings/', '/shop/', '/product-category/discount-gift-cards/' );
	$ordered   = array();
	foreach ( $protected as $path ) {
		if ( isset( $pending[ $path ] ) ) {
			$ordered[ $path ] = $pending[ $path ];
		}
	}
	foreach ( $pending as $path => $dirty ) {
		$mode = is_array( $dirty ) ? (string) ( $dirty['mode'] ?? '' ) : '';
		if ( in_array( $mode, array( 'invalidate', 'purge' ), true ) ) {
			$ordered[ $path ] = $dirty;
		}
	}
	foreach ( $pending as $path => $dirty ) {
		if ( count( $ordered ) >= 200 ) {
			break;
		}
		$ordered[ $path ] = $dirty;
	}
	foreach ( $ordered as $path => $dirty ) {
		$path = bd_eco_perf_refresh_path_normalize( $path );
		if ( '' === $path ) {
			continue;
		}
		$mode = is_array( $dirty ) && in_array( (string) ( $dirty['mode'] ?? '' ), array( 'invalidate', 'purge' ), true )
			? (string) $dirty['mode']
			: 'refresh';
		if ( ! bd_eco_perf_dirty_enqueue( $path, $mode, $now ) ) {
			wp_schedule_single_event( $now + MINUTE_IN_SECONDS, 'bd_eco_perf_enqueue_retry', array( $path, $mode, 1 ) );
		}
	}
	update_option( 'bd_eco_perf_dirty_at_v1', $now, false );
	if ( ! wp_next_scheduled( 'bd_eco_perf_refresh_dirty' ) ) {
		wp_schedule_single_event( $now + 3 * MINUTE_IN_SECONDS, 'bd_eco_perf_refresh_dirty' );
	}
	$GLOBALS['bd_eco_perf_dirty_paths'] = array();
}
add_action( 'shutdown', 'bd_eco_perf_flush_dirty_paths', 80 );
add_action(
	'bd_eco_perf_enqueue_retry',
	static function ( $path, $mode, $attempt ) {
		if ( ! bd_eco_perf_refresh_is_directory_install() ) {
			return;
		}
		$path = bd_eco_perf_refresh_path_normalize( $path );
		$mode = in_array( $mode, array( 'invalidate', 'purge' ), true ) ? $mode : 'refresh';
		$attempt = max( 1, (int) $attempt );
		if ( '' !== $path && ! bd_eco_perf_dirty_enqueue( $path, $mode, time() ) ) {
			if ( $attempt < 3 ) {
				wp_schedule_single_event( time() + ( $attempt * MINUTE_IN_SECONDS ), 'bd_eco_perf_enqueue_retry', array( $path, $mode, $attempt + 1 ) );
			} else {
				update_option(
					'bd_eco_perf_enqueue_failure_v1',
					array( 'at' => time(), 'path' => $path, 'mode' => $mode, 'attempts' => $attempt ),
					false
				);
			}
		}
	},
	10,
	3
);

/**
 * Purge one exact public Directory URL through the provider's StackCache API.
 *
 * @param string $path Public path.
 * @return array<string,mixed>
 */
function bd_eco_perf_purge_edge_path( $path ) {
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return array( 'ok' => false, 'error' => 'purge_path_rejected' );
	}
	$purge_url = 'https://directory.branddad.social' . $path;
	if ( ! class_exists( 'WPStackCache' ) || ! is_callable( array( 'WPStackCache', 'purge' ) ) ) {
		return array( 'ok' => false, 'error' => 'stackcache_unavailable' );
	}
	try {
		$ok = true === WPStackCache::purge( $purge_url );
	} catch ( Throwable $error ) {
		return array( 'ok' => false, 'error' => 'stackcache_exception' );
	}
	return array(
		'ok'        => $ok,
		'error'     => $ok ? '' : 'stackcache_rejected',
		'edge_node' => $ok ? 'stackcache-global' : '',
	);
}

/**
 * Resolve the canonical no-query disk object for a public path.
 *
 * @param string $path Public path.
 * @return string
 */
function bd_eco_perf_disk_file_for_path( $path ) {
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return '';
	}
	$gen = defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'prod1112';
	return bd_eco_perf_html_cache_file( bd_eco_perf_host() . '|' . $path . '|' . $gen );
}

/**
 * Remove an obsolete detail URL from disk and edge without rendering it.
 *
 * @param string $path Public path.
 * @return array<string,mixed>
 */
function bd_eco_perf_invalidate_dirty_path( $path ) {
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return array( 'ok' => false, 'error' => 'path_rejected' );
	}
	$file    = bd_eco_perf_disk_file_for_path( $path );
	$disk_ok = ! is_file( $file ) || @unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$edge    = bd_eco_perf_purge_edge_path( $path );
	return array(
		'ok'          => $disk_ok && ! empty( $edge['ok'] ),
		'error'       => ! $disk_ok ? 'disk_invalidate_failed' : (string) ( $edge['error'] ?? '' ),
		'invalidated' => $disk_ok,
		'edge_purge'  => ! empty( $edge['ok'] ),
		'edge_node'   => (string) ( $edge['edge_node'] ?? '' ),
	);
}

/**
 * Render one allowlisted path and atomically replace its disk object.
 *
 * @param string $path Path.
 * @return array<string,mixed>
 */
function bd_eco_perf_refresh_dirty_path( $path ) {
	$path = bd_eco_perf_refresh_path_normalize( $path );
	if ( '' === $path ) {
		return array( 'ok' => false, 'error' => 'path_rejected' );
	}
	$url = 'https://directory.branddad.social' . $path;
	$url = add_query_arg(
		array(
			'nocache'          => '1',
			'bd_cache_refresh' => BD_ECO_PERF_VER,
		),
		$url
	);
	$t0  = microtime( true );
	$res = bd_eco_perf_same_origin_get(
		$url,
		array(
			'timeout'             => 90,
			'limit_response_size' => 4 * 1024 * 1024,
			'headers'             => array(
				'User-Agent'    => 'BrandDadCacheRefresh/' . BD_ECO_PERF_VER,
				'Accept'        => 'text/html',
				'Cache-Control' => 'no-cache',
			),
		),
		0
	);
	if ( is_wp_error( $res ) ) {
		return array( 'ok' => false, 'error' => 'http:' . $res->get_error_code(), 'ms' => (int) round( ( microtime( true ) - $t0 ) * 1000 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = (string) wp_remote_retrieve_body( $res );
	if ( 200 !== $code || strlen( $body ) < 2000 || false === stripos( $body, '</html>' ) ) {
		return array( 'ok' => false, 'error' => 'response_' . $code . '_' . strlen( $body ), 'ms' => (int) round( ( microtime( true ) - $t0 ) * 1000 ) );
	}
	if ( preg_match( '#^/product/#', $path ) && false === stripos( $body, 'woocommerce' ) && false === stripos( $body, 'single-product' ) ) {
		return array( 'ok' => false, 'error' => 'product_marker_missing' );
	}
	if ( preg_match( '#^/listing/#', $path ) && false === stripos( $body, 'directorist' ) && false === stripos( $body, 'atbdp' ) ) {
		return array( 'ok' => false, 'error' => 'listing_marker_missing' );
	}
	if ( ! bd_eco_perf_html_cache_store( $path, $body, false ) ) {
		return array( 'ok' => false, 'error' => 'atomic_store_failed', 'ms' => (int) round( ( microtime( true ) - $t0 ) * 1000 ) );
	}

	// Purge only the exact refreshed URL. Never use "all" from automatic work.
	$edge    = bd_eco_perf_purge_edge_path( $path );
	$edge_ok = ! empty( $edge['ok'] );
	return array(
		'ok'         => $edge_ok,
		'error'      => $edge_ok ? '' : (string) ( $edge['error'] ?? 'edge_purge_failed' ),
		'ms'         => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
		'bytes'      => strlen( $body ),
		'stored'     => true,
		'edge_purge' => $edge_ok,
		'edge_node'  => (string) ( $edge['edge_node'] ?? '' ),
	);
}

/**
 * Drain at most two paths after writes cool; failures retain the prior fast object.
 *
 * @return void
 */
function bd_eco_perf_process_dirty_paths() {
	if ( ! bd_eco_perf_refresh_is_directory_install() ) {
		return;
	}
	$lock = (int) get_option( 'bd_eco_perf_refresh_lock_v1', 0 );
	if ( $lock > 0 && ( time() - $lock ) < 10 * MINUTE_IN_SECONDS ) {
		return;
	}
	if ( $lock > 0 ) {
		delete_option( 'bd_eco_perf_refresh_lock_v1' );
	}
	if ( ! add_option( 'bd_eco_perf_refresh_lock_v1', time(), '', false ) ) {
		return;
	}
	try {
		$allowed = bd_eco_perf_optional_cache_work_allowed();
		if ( empty( $allowed['ok'] ) ) {
			update_option(
				'bd_eco_perf_refresh_status_v1',
				array( 'at' => time(), 'state' => 'deferred', 'reason' => (string) $allowed['reason'], 'threads' => (int) $allowed['threads'], 'remaining' => bd_eco_perf_dirty_queue_count() ),
				false
			);
			if ( ! wp_next_scheduled( 'bd_eco_perf_refresh_dirty' ) ) {
				wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'bd_eco_perf_refresh_dirty' );
			}
			return;
		}
		bd_eco_perf_evict_refresh_overflow();
		$entries = bd_eco_perf_dirty_queue_entries( 200 );
		if ( ! $entries ) {
			return;
		}
		$paths = array_keys( $entries );
		usort(
			$paths,
			static function ( $a, $b ) use ( $entries ) {
				return (int) ( $entries[ $a ]['queued_at'] ?? 0 ) <=> (int) ( $entries[ $b ]['queued_at'] ?? 0 );
			}
		);
		$detail    = array_values(
			array_filter(
				$paths,
				static function ( $path ) {
					return (bool) preg_match( '#^/(product|listing)/#', $path );
				}
			)
		);
		$aggregate = array_values(
			array_filter(
				$paths,
				static function ( $path ) {
					return ! preg_match( '#^/(product|listing)/#', $path );
				}
			)
		);
		$selected  = array();
		if ( $detail ) {
			$selected[] = $detail[0];
		}
		if ( $aggregate ) {
			$selected[] = $aggregate[0];
		}
		foreach ( $paths as $path ) {
			if ( count( $selected ) >= 2 ) {
				break;
			}
			if ( ! in_array( $path, $selected, true ) ) {
				$selected[] = $path;
			}
		}
		$results = array();
		foreach ( $selected as $path ) {
			$snapshot = $entries[ $path ];
			$mode     = in_array( (string) ( $snapshot['mode'] ?? '' ), array( 'invalidate', 'purge' ), true )
				? (string) $snapshot['mode']
				: 'refresh';
			if ( 'invalidate' === $mode ) {
				$result = bd_eco_perf_invalidate_dirty_path( $path );
			} elseif ( 'purge' === $mode ) {
				$result = bd_eco_perf_purge_edge_path( $path );
			} else {
				$result = bd_eco_perf_refresh_dirty_path( $path );
			}
			$results[ $path ] = $result;
			if ( ! empty( $result['ok'] ) ) {
				if ( ! bd_eco_perf_dirty_delete_if_token( (string) $snapshot['option_name'], (string) ( $snapshot['token'] ?? '' ) ) ) {
					$results[ $path ]['superseded_by_write'] = true;
				}
				continue;
			}
			$current = get_option( (string) $snapshot['option_name'], array() );
			if ( ! is_array( $current ) || ! hash_equals( (string) ( $snapshot['token'] ?? '' ), (string) ( $current['token'] ?? '' ) ) ) {
				$results[ $path ]['superseded_by_write'] = true;
				continue;
			}
			$current['attempts']   = (int) ( $current['attempts'] ?? 0 ) + 1;
			$current['last_error'] = sanitize_text_field( (string) ( $result['error'] ?? 'unknown' ) );
			if ( $current['attempts'] >= 3 ) {
				$results[ $path ]['abandoned_after'] = $current['attempts'];
				if ( ! bd_eco_perf_dirty_delete_if_token( (string) $snapshot['option_name'], (string) ( $snapshot['token'] ?? '' ) ) ) {
					$results[ $path ]['superseded_by_write'] = true;
				}
			} elseif ( ! bd_eco_perf_dirty_update_if_token( (string) $snapshot['option_name'], (string) ( $snapshot['token'] ?? '' ), $current ) ) {
				$results[ $path ]['superseded_by_write'] = true;
			}
		}
		$remaining = bd_eco_perf_dirty_queue_count();
		if ( $remaining > 0 ) {
			if ( ! wp_next_scheduled( 'bd_eco_perf_refresh_dirty' ) ) {
				wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'bd_eco_perf_refresh_dirty' );
			}
		}
		update_option(
			'bd_eco_perf_refresh_status_v1',
			array(
				'at'        => time(),
				'state'     => 'processed',
				'threads'   => (int) $allowed['threads'],
				'processed' => count( $results ),
				'remaining' => $remaining,
				'results'   => $results,
			),
			false
		);
	} finally {
		delete_option( 'bd_eco_perf_refresh_lock_v1' );
	}
}
add_action( 'bd_eco_perf_refresh_dirty', 'bd_eco_perf_process_dirty_paths' );

add_action(
	'bd_eco_perf_refresh_fallback',
	static function () {
		if ( bd_eco_perf_dirty_queue_count() > 0 ) {
			bd_eco_perf_process_dirty_paths();
		}
	}
);

add_action(
	'init',
	static function () {
		if ( ! bd_eco_perf_refresh_is_directory_install() || '1.1.57' === (string) get_option( 'bd_eco_perf_refresh_seed_ver', '' ) ) {
			return;
		}
		foreach ( array( '/', '/all-listings/', '/shop/', '/product-category/discount-gift-cards/' ) as $path ) {
			bd_eco_perf_mark_cache_path_dirty( $path );
		}
		update_option( 'bd_eco_perf_refresh_seed_ver', '1.1.57', false );
	},
	25
);

/**
 * Directorist category clean URLs 302 to ?in_cat=… — never let CDN cache that bounce.
 */
add_filter(
	'wp_redirect',
	static function ( $location, $status ) {
		if ( ! bd_eco_perf_is_directory() || $status < 300 || $status >= 400 ) {
			return $location;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$path = (string) ( parse_url( $uri, PHP_URL_PATH ) ?: '' );
		if ( bd_eco_perf_html_cache_is_browse( $path ) && ! headers_sent() ) {
			header( 'Cache-Control: private, no-store, max-age=0', true );
			header( 'X-BD-Eco-Redirect: browse-no-store', true );
		}
		return $location;
	},
	10,
	2
);

/**
 * Drop lang/currency Set-Cookie on guest Directory HTML so StackCDN can HIT.
 * Partnero ?ref= is preserved on the URL; LC UI is killswitched on Directory.
 *
 * @return void
 */
function bd_eco_perf_strip_lc_cookies() {
	if ( headers_sent() || ! bd_eco_perf_is_directory() || ! bd_eco_perf_front_guest() ) {
		return;
	}
	$kill = array( 'bd_lang=', 'bd_currency=', 'bd_lc_manual=', 'googtrans=' );
	$keep = array();
	foreach ( headers_list() as $h ) {
		if ( 0 !== stripos( $h, 'Set-Cookie:' ) ) {
			$val  = trim( substr( $h, strlen( 'Set-Cookie:' ) ) );
			$drop = false;
			foreach ( $kill as $prefix ) {
				if ( 0 === stripos( $val, $prefix ) ) {
					$drop = true;
					break;
				}
			}
			if ( $drop ) {
				continue;
			}
		}
		$keep[] = $h;
	}
	header_remove( 'Set-Cookie' );
	foreach ( $keep as $h ) {
		if ( 0 === stripos( $h, 'Set-Cookie:' ) ) {
			header( $h, false );
		}
	}
	header( 'X-BD-Eco-Cookies: stripped', true );
}

add_action( 'shutdown', 'bd_eco_perf_strip_lc_cookies', 0 );

/**
 * Keys that must not bust disk HTML. Attribution (utm_*, ref, partnero) is NOT ignored
 * except on /registration/ (early HIT stamps Partnero cookies).
 *
 * @param string $qk Query key.
 * @return bool
 */
function bd_eco_perf_html_cache_query_ignored( $qk ) {
	$qk = (string) $qk;
	if ( in_array( strtolower( $qk ), array( 'bds_gift_guest', 'gift_guest', 'bds_gyfty_token' ), true ) ) {
		return false;
	}
	return (bool) preg_match( '/^(bds_|bd_|fbclid|gclid|msclkid|ttclid|srsltid|_ga|_gl|mc_|cky_)/i', $qk );
}

/**
 * @return string
 */
function bd_eco_perf_html_cache_request_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	return $path;
}

/**
 * Guest shells that may reuse disk HTML when attribution query is present.
 *
 * @param string $path Request path.
 * @return bool
 */
function bd_eco_perf_html_cache_attr_reuse_path( $path ) {
	if ( '/' === $path || '' === $path ) {
		return true;
	}
	return (bool) preg_match( '#^/(all-listings|all-categories|all-locations|single-category|single-location|location|locations|search-result)(/|$)#', $path );
}

/**
 * Allowlisted query keys safe to include in browse HTML disk cache.
 * Directorist category redirects add in_cat + directory_type — must be cacheable.
 * Attribution params force MISS except homepage `/` and /registration/. Only ?nocache= / preview / rest_route also MISS.
 *
 * @return bool
 */
function bd_eco_perf_html_cache_query_ok() {
	if ( empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	if ( isset( $_GET['nocache'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	$path      = bd_eco_perf_html_cache_request_path();
	$attr_reuse = bd_eco_perf_html_cache_attr_reuse_path( $path );
	$attr_keys  = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'ref', 'partnero' );
	foreach ( $attr_keys as $ak ) {
		if ( ! empty( $_GET[ $ak ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( $attr_reuse ) {
				continue;
			}
			return false;
		}
	}
	$allow = array(
		'in_cat'         => true,
		'in_loc'         => true,
		'directory_type' => true,
		'paged'          => true,
		'page'           => true,
		's'              => true,
		'q'              => true,
	);
	foreach ( array_keys( $_GET ) as $qk ) { // phpcs:ignore WordPress.Security.NonceVerification
		$qk = (string) $qk;
		if ( 0 === stripos( $qk, 'bds_' ) || 0 === stripos( $qk, 'bd_' ) || 'gift_guest' === strtolower( $qk ) ) {
			return false;
		}
		if ( 'preview' === $qk || 'rest_route' === $qk ) {
			return false;
		}
		if ( bd_eco_perf_html_cache_query_ignored( $qk ) ) {
			continue;
		}
		if ( $attr_reuse && in_array( $qk, $attr_keys, true ) ) {
			continue;
		}
		if ( empty( $allow[ $qk ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Stable query suffix for cache keys (sorted allowlisted params only).
 * Category/location browse: ignore Directorist redirect noise (in_cat, directory_type)
 * so /single-category/x/ and /single-category/x/?in_cat=… share one disk object.
 *
 * @return string
 */
function bd_eco_perf_html_cache_query_suffix() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	$browse_ignore_filters = (bool) preg_match( '#^/(all-categories|all-locations|single-category|location|locations)(/|$)#', $path );
	$keys                    = $browse_ignore_filters
		? array( 'paged', 'page' )
		: array( 'directory_type', 'in_cat', 'in_loc', 'paged', 'page', 's', 'q' );
	$parts = array();
	foreach ( $keys as $k ) {
		if ( ! isset( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			continue;
		}
		$v = (string) wp_unslash( $_GET[ $k ] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $v === '' ) {
			continue;
		}
		if ( 's' === $k || 'q' === $k ) {
			$v = strtolower( trim( preg_replace( '/\s+/', ' ', $v ) ) );
		}
		$parts[] = $k . '=' . rawurlencode( $v );
	}
	sort( $parts );
	return $parts ? ( '|' . implode( '&', $parts ) ) : '';
}

/**
 * Directory guest HTML disk cache — kills 30–50s cold TTFB when StackCDN misses.
 * Homepage + listing singles + browse archives (incl. allowlisted Directorist query args).
 */
function bd_eco_perf_html_cache_enabled() {
	if ( ! bd_eco_perf_is_directory() ) {
		return false;
	}
	if ( ! function_exists( 'bds_dir_shared_cache_private_request' ) || bds_dir_shared_cache_private_request() ) {
		return false;
	}
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}
	if ( 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '' ) ) {
		return false;
	}
	if ( ! bd_eco_perf_html_cache_query_ok() ) {
		return false;
	}
	foreach ( array_keys( $_COOKIE ) as $ck ) {
		// Skip personalized commerce HTML; empty WC session alone stays cacheable.
		if (
			0 === strpos( $ck, 'wordpress_logged_in_' )
			|| 0 === strpos( $ck, 'wp-settings-' )
			|| 0 === strpos( $ck, 'wp_woocommerce_session_' )
			|| 'woocommerce_items_in_cart' === $ck
			|| 'woocommerce_cart_hash' === $ck
			|| 'bds_tg_gift_guest' === $ck
			|| 'bds_gyfty_guest_session' === $ck
		) {
			return false;
		}
	}
	return true;
}

/**
 * @return string
 */
function bd_eco_perf_html_cache_key() {
	$host = bd_eco_perf_host();
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path = parse_url( $uri, PHP_URL_PATH );
	if ( ! is_string( $path ) || $path === '' ) {
		$path = '/';
	}
	$gen = defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : 'prod1112';
	return $host . '|' . $path . bd_eco_perf_html_cache_query_suffix() . '|' . $gen;
}

/**
 * @return string
 */
function bd_eco_perf_html_cache_file( $key ) {
	$dir = WP_CONTENT_DIR . '/cache/bd-eco-html';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	return $dir . '/' . hash( 'sha256', $key ) . '.html';
}

/**
 * @param string $path Request path.
 * @return bool
 */
function bd_eco_perf_html_cache_path_ok( $path ) {
	if ( '/' === $path || '' === $path ) {
		return true;
	}
	if ( preg_match( '#^/listing/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/all-listings/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/(all-categories|all-locations)/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/search-result/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/single-category/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/(location|locations)/[^/]+/?$#', $path ) ) {
		return true;
	}
	// Guest Woo product singles + shop/category archives (never cart/checkout).
	if ( preg_match( '#^/product/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/product-category/[^/]+/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/shop/?$#', $path ) ) {
		return true;
	}
	if ( preg_match( '#^/feedback/?$#', $path ) ) {
		return true;
	}
	// Membership / help / claim / registration shells (guest HTML; never cart/checkout/dashboard).
	if ( preg_match( '#^/(select-your-plan|help|claim-your-business-listing-branddad-directory)/?$#', $path ) ) {
		return true;
	}
	// Never disk-cache Account Control / member panel / commerce shells.
		if ( preg_match( '#^/(ai-network|autopilot|engagement|account|sign-in|ai-social|ai-social-marketing|ai-ads|cart|checkout|my-account)/#', $path ) ) {
			return false;
		}
	return false;
}

/**
 * @param string $path Request path.
 * @return bool
 */
function bd_eco_perf_html_cache_is_browse( $path ) {
	return (bool) preg_match( '#^/(all-listings|all-categories|all-locations|single-category|location|locations)(/|$)#', $path );
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! bd_eco_perf_html_cache_enabled() ) {
			return;
		}
		if ( isset( $_GET['nocache'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$path = parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) || ! bd_eco_perf_html_cache_path_ok( $path ) ) {
			return;
		}
		$file = bd_eco_perf_html_cache_file( bd_eco_perf_html_cache_key() );
		if ( ! is_file( $file ) ) {
			bd_eco_perf_queue_heal( $path );
			return;
		}
		if ( ! is_string( $path ) || $path === '' ) {
			$path = '/';
		}
		$is_search = isset( $_GET['s'] ) || isset( $_GET['q'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$is_home   = ( '/' === $path ) && ! $is_search;
		$is_browse = bd_eco_perf_html_cache_is_browse( $path );
		$is_woo    = (bool) preg_match( '#^/(product|product-category|shop)(/|$)#', $path );
		$is_fb     = (bool) preg_match( '#^/feedback/?$#', $path );
		$ttl       = $is_search ? 180 : bd_eco_perf_disk_fresh_ttl( $path );
		$age       = time() - (int) filemtime( $file );
		$stale     = false;
		if ( $age < 0 ) {
			@unlink( $file );
			bd_eco_perf_queue_heal( $path );
			return;
		}
		if ( $age > $ttl ) {
			$grace = (int) min( $ttl, $is_home ? 2 * HOUR_IN_SECONDS : ( $is_browse ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS ) );
			if ( $age > ( $ttl + $grace ) ) {
				bd_eco_perf_queue_heal( $path );
				return;
			}
			$stale = true;
			bd_eco_perf_queue_heal( $path );
		}
		$html = file_get_contents( $file );
		if ( ! is_string( $html ) || strlen( $html ) < 500 || false !== stripos( $html, 'critical error' ) ) {
			@unlink( $file );
			bd_eco_perf_queue_heal( $path );
			return;
		}
		if ( $is_home && function_exists( 'bd_eco_early_html_home_cache_ok' ) && ! bd_eco_early_html_home_cache_ok( $html ) ) {
			@unlink( $file );
			bd_eco_perf_queue_heal( $path );
			return;
		}
		$max_age  = $is_search ? 60 : ( $is_home ? 300 : ( $is_browse ? 180 : ( $is_woo ? 120 : ( $is_fb ? 60 : 120 ) ) ) );
		$s_maxage = $is_search ? 120 : ( $is_home ? 1800 : ( $is_browse ? 900 : ( $is_woo ? 600 : ( $is_fb ? 300 : 600 ) ) ) );
		$swr      = $is_search ? 60 : ( $is_home ? 300 : 180 );
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=' . $max_age . ', s-maxage=' . $s_maxage . ', stale-while-revalidate=' . $swr, true );
		header( 'X-BD-Eco-Cache: ' . ( $stale ? 'html-disk-stale' : 'html-disk' ) );
		header( 'X-BD-Eco-Cache-Age: ' . $age );
		if ( $stale ) {
			header( 'X-BD-Eco-Stale: 1', true );
		}
		if ( $is_home && false !== stripos( $html, 'bds-wah__title' ) ) {
			$html = bd_eco_perf_dir_home_single_h1( $html );
		}
		echo $html;
		exit;
	},
	0
);

add_action(
	'wp',
	static function () {
		if ( ! bd_eco_perf_html_cache_enabled() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$path = (string) ( parse_url( $uri, PHP_URL_PATH ) ?: '/' );
		if ( ! bd_eco_perf_html_cache_path_ok( $path ) ) {
			return;
		}
		$writable = ( '/' === $path )
			|| is_front_page()
			|| is_search()
			|| is_singular( 'at_biz_dir' )
			|| is_page()
			|| is_tax()
			|| bd_eco_perf_html_cache_is_browse( $path )
			|| (bool) preg_match( '#^/search-result/?$#', $path )
			|| bd_eco_perf_woo_guest_catalog();
		if ( ! $writable ) {
			return;
		}
		// Never buffer personalized cart/checkout/account HTML.
		if ( bd_eco_perf_woo_private() ) {
			return;
		}
		// Avoid buffering redirect-only responses.
		if ( ! empty( $GLOBALS['bd_eco_perf_html_ob'] ) ) {
			return;
		}
		$GLOBALS['bd_eco_perf_html_ob'] = true;
		$GLOBALS['bd_eco_perf_ob_path'] = $path;
		ob_start(
			static function ( $html ) {
				if ( ! is_string( $html ) || strlen( $html ) < 2000 ) {
					return $html;
				}
				$code = function_exists( 'http_response_code' ) ? (int) http_response_code() : 200;
				if ( 200 !== $code || false === stripos( $html, '</html>' ) ) {
					return $html;
				}
				foreach ( headers_list() as $response_header ) {
					if ( 0 === stripos( (string) $response_header, 'Location:' ) ) {
						return $html;
					}
				}
				if ( false !== stripos( $html, 'critical error' ) ) {
					return $html;
				}
				// Redirect bodies / interstitial HTML — never poison path cache.
				if ( preg_match( '#<title[^>]*>[^<]*(301|302|Redirect)[^<]*</title>#i', $html ) ) {
					return $html;
				}
				$path = isset( $GLOBALS['bd_eco_perf_ob_path'] ) ? (string) $GLOBALS['bd_eco_perf_ob_path'] : '/';
				if ( '/' === $path && false !== stripos( $html, 'bds-wah__title' ) ) {
					$html = bd_eco_perf_dir_home_single_h1( $html );
				}
				$stored = bd_eco_perf_html_cache_store( $path, $html, true );
				if ( ! $stored ) {
					bd_eco_perf_queue_heal( $path );
				}
				return $html;
			}
		);
	},
	1
);

/**
 * Network Hub → Speed Auto-Heal status (last warm times, slow paths, schedule).
 */
add_action(
	'admin_menu',
	static function () {
		if ( ! bd_eco_perf_is_directory() ) {
			return;
		}
		add_submenu_page(
			'bds-network-hub',
			'Speed Auto-Heal',
			'Speed Auto-Heal',
			'manage_options',
			'bds-eco-perf-status',
			'bd_eco_perf_render_hub_status'
		);
	},
	70
);

/**
 * Manual warm trigger from Network Hub.
 *
 * @return void
 */
function bd_eco_perf_admin_force_warm() {
	if ( ! current_user_can( 'manage_options' ) || ! bd_eco_perf_is_directory() ) {
		wp_die( 'Forbidden' );
	}
	check_admin_referer( 'bd_eco_perf_force_warm' );
	do_action( 'bd_eco_perf_warm_home' );
	wp_safe_redirect( admin_url( 'admin.php?page=bds-eco-perf-status&warmed=1' ) );
	exit;
}
add_action( 'admin_post_bd_eco_perf_force_warm', 'bd_eco_perf_admin_force_warm' );

/**
 * @return void
 */
function bd_eco_perf_render_hub_status() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$status = get_option( 'bd_eco_perf_warm_status', array() );
	if ( ! is_array( $status ) ) {
		$status = array();
	}
	$next   = wp_next_scheduled( 'bd_eco_perf_warm_home' );
	$sched  = wp_get_schedule( 'bd_eco_perf_warm_home' );
	$at     = ! empty( $status['at'] ) ? gmdate( 'Y-m-d H:i:s', (int) $status['at'] ) . ' UTC' : 'never';
	$ok     = isset( $status['ok'] ) ? (int) $status['ok'] : 0;
	$total  = isset( $status['total'] ) ? (int) $status['total'] : 0;
	$slow   = isset( $status['slow_paths'] ) && is_array( $status['slow_paths'] ) ? $status['slow_paths'] : array();
	$paths  = isset( $status['paths'] ) && is_array( $status['paths'] ) ? $status['paths'] : array();
	$fails  = isset( $status['fails'] ) && is_array( $status['fails'] ) ? array_reverse( $status['fails'] ) : array();
	$force  = wp_nonce_url( admin_url( 'admin-post.php?action=bd_eco_perf_force_warm' ), 'bd_eco_perf_force_warm' );
	$dir    = WP_CONTENT_DIR . '/cache/bd-eco-html';
	$files  = is_dir( $dir ) ? count( glob( $dir . '/*.html' ) ?: array() ) : 0;
	?>
	<div class="wrap">
		<h1>Speed Auto-Heal</h1>
		<?php if ( ! empty( $_GET['warmed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p>Warm cycle finished. Status below refreshed.</p></div>
		<?php endif; ?>
		<p class="description">Always-on guest HTML disk/early cache + background warmer. Checkout, gifts crypto escrow, DMM, and HTTPS flows are never disk-cached.</p>
		<div class="bds-hub-card" style="max-width:920px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 18px;margin:14px 0;">
			<p><strong>Perf MU</strong> v<?php echo esc_html( BD_ECO_PERF_VER ); ?> · gen <code><?php echo esc_html( defined( 'BD_ECO_HTML_CACHE_GEN' ) ? BD_ECO_HTML_CACHE_GEN : '' ); ?></code></p>
			<p><strong>Last warm:</strong> <?php echo esc_html( $at ); ?>
				· <strong>OK</strong> <?php echo esc_html( (string) $ok ); ?>/<?php echo esc_html( (string) $total ); ?>
				· <strong>Disk objects</strong> <?php echo esc_html( (string) $files ); ?></p>
			<p><strong>Schedule:</strong>
				<?php if ( $next ) : ?>
					<span class="bds-hub-ok"><?php echo esc_html( (string) $sched ); ?></span>
					· next <?php echo esc_html( gmdate( 'Y-m-d H:i:s', (int) $next ) ); ?> UTC
				<?php else : ?>
					<span class="bds-hub-bad">NOT SCHEDULED</span> (will re-arm on next front request)
				<?php endif; ?>
			</p>
			<?php if ( $slow ) : ?>
				<p><strong>Slow-path flags</strong> (≥8s warm): <code><?php echo esc_html( implode( ', ', $slow ) ); ?></code></p>
			<?php else : ?>
				<p><strong>Slow-path flags:</strong> none</p>
			<?php endif; ?>
			<p><a class="button button-primary" href="<?php echo esc_url( $force ); ?>">Run warm now</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=bds-network-hub' ) ); ?>">Network Hub</a></p>
		</div>
		<h2>Last warm paths</h2>
		<table class="widefat striped" style="max-width:920px;">
			<thead><tr><th>Path</th><th>OK</th><th>ms</th><th>code</th><th>bytes</th><th>slow</th></tr></thead>
			<tbody>
			<?php if ( ! $paths ) : ?>
				<tr><td colspan="6">No warm data yet — click Run warm now or wait for cron.</td></tr>
			<?php endif; ?>
			<?php foreach ( $paths as $row ) : ?>
				<?php if ( ! is_array( $row ) ) { continue; } ?>
				<tr>
					<td><code><?php echo esc_html( (string) ( $row['path'] ?? '' ) ); ?></code></td>
					<td><?php echo ! empty( $row['ok'] ) ? 'yes' : 'no'; ?></td>
					<td><?php echo esc_html( (string) (int) ( $row['ms'] ?? 0 ) ); ?></td>
					<td><?php echo esc_html( (string) (int) ( $row['code'] ?? 0 ) ); ?></td>
					<td><?php echo esc_html( (string) (int) ( $row['bytes'] ?? 0 ) ); ?></td>
					<td><?php echo ! empty( $row['slow'] ) ? 'FLAG' : ''; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $fails ) : ?>
			<h2>Recent write/heal failures</h2>
			<ul>
				<?php foreach ( array_slice( $fails, 0, 12 ) as $f ) : ?>
					<?php if ( ! is_array( $f ) ) { continue; } ?>
					<li><code><?php echo esc_html( (string) ( $f['path'] ?? '' ) ); ?></code>
						— <?php echo esc_html( (string) ( $f['reason'] ?? '' ) ); ?>
						· <?php echo ! empty( $f['at'] ) ? esc_html( gmdate( 'H:i:s', (int) $f['at'] ) ) . ' UTC' : ''; ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
}
