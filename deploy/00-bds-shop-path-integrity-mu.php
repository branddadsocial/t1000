<?php
/**
 * Plugin Name: BrandDad Shop Path Integrity
 * Description: Restores human specialty product paths and keeps unverified managed offers quote-first in rendered Shop output.
 * Version: 0.1.0
 * Author: BrandDad Social
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_SHOP_PATH_INTEGRITY_VERSION', '0.1.0' );

function bds_shop_path_integrity_host(): string {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) ) : '';
	$host = (string) preg_replace( '/:\d+$/', '', $host );
	return $host;
}

function bds_shop_path_integrity_is_social(): bool {
	return in_array( bds_shop_path_integrity_host(), array( 'branddad.social', 'www.branddad.social' ), true );
}

/** @return array<int,array{slug:string,ai_slug:string}> */
function bds_shop_path_integrity_human_products(): array {
	return array(
		49750 => array( 'slug' => 'nyc-times-square-billboard-video-ads', 'ai_slug' => 'ai-billboard-creative-pack' ),
		50083 => array( 'slug' => 'imdb-profile-creation-services', 'ai_slug' => 'ai-imdb-submission-pack' ),
		49746 => array( 'slug' => 'press-release-services', 'ai_slug' => 'ai-press-release-pack' ),
	);
}

/** @return string[] */
function bds_shop_path_integrity_quote_slugs(): array {
	return array(
		'done-for-you-ai-management',
		'complete-ai-starter',
		'complete-ai-growth',
		'complete-ai-pro',
		'ai-business-automation',
		'music-original-single',
		'music-premium-single',
		'music-ep-3',
		'music-album-6',
		'music-album-12',
		'music-monthly-partnership',
		'bds-dfy-engagement-starter',
		'bds-dfy-engagement-growth',
		'bds-dfy-engagement-pro',
		'bds-dfy-audience-us',
		'bds-dfy-audience-ww',
		'bd-ai-ads-setup',
		'bd-ai-ads-starter',
		'bd-ai-ads-growth',
		'bd-ai-ads-scale',
		'bd-ai-ads-spend-tier',
	);
}

function bds_shop_path_integrity_card( string $html, int $post_id, callable $callback ): string {
	$pattern = '~<li\\b[^>]*\\bpost-' . preg_quote( (string) $post_id, '~' ) . '\\b[^>]*>[\\s\\S]*?</li>~i';
	$out     = preg_replace_callback(
		$pattern,
		static function ( array $matches ) use ( $callback ): string {
			return (string) $callback( (string) $matches[0] );
		},
		$html,
		1
	);
	return is_string( $out ) ? $out : $html;
}

function bds_shop_path_integrity_restore_human_cards( string $html ): string {
	foreach ( bds_shop_path_integrity_human_products() as $post_id => $product ) {
		$html = bds_shop_path_integrity_card(
			$html,
			(int) $post_id,
			static function ( string $card ) use ( $product ): string {
				$human = 'https://branddad.social/product/' . $product['slug'] . '/';
				$ai    = 'https://branddad.social/product/' . $product['ai_slug'] . '/';
				return str_replace( array( $ai, rtrim( $ai, '/' ) ), array( $human, rtrim( $human, '/' ) ), $card );
			}
		);
	}
	return $html;
}

function bds_shop_path_integrity_restore_human_request( string $html ): string {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$path = '/' . trim( $path, '/' ) . '/';
	foreach ( bds_shop_path_integrity_human_products() as $product ) {
		$human_path = '/product/' . $product['slug'] . '/';
		if ( $path !== $human_path ) {
			continue;
		}
		$human = 'https://branddad.social' . $human_path;
		$ai    = 'https://branddad.social/product/' . $product['ai_slug'] . '/';
		return str_replace( array( $ai, rtrim( $ai, '/' ) ), array( $human, rtrim( $human, '/' ) ), $html );
	}
	return $html;
}

function bds_shop_path_integrity_quote_cards( string $html ): string {
	$contact = 'https://branddad.social/contact-us/?ref=mcdqf8t1iinf';
	foreach ( bds_shop_path_integrity_quote_slugs() as $slug ) {
		$needle = '/product/' . $slug . '/';
		$hit    = strpos( $html, $needle );
		if ( false === $hit ) {
			continue;
		}
		$before = substr( $html, 0, $hit );
		$start  = strrpos( $before, '<li' );
		$end    = strpos( $html, '</li>', $hit );
		if ( false === $start || false === $end ) {
			continue;
		}
		$end  += strlen( '</li>' );
		$card  = substr( $html, $start, $end - $start );
		if ( 1 !== preg_match( '~<li\\b[^>]*\\bclass=("|\')[^"\']*\\bproduct\\b[^"\']*\\1~i', $card ) ) {
			continue;
		}
		$fixed = preg_replace(
			'~<a\\b(?=[^>]*\\bclass=("|\')[^"\']*\\bbutton\\b[^"\']*\\1)[^>]*>[\\s\\S]*?</a>~i',
			'<a class="button bds-shop-scope-link" href="' . $contact . '">Request a written scope</a>',
			$card,
			1
		);
		if ( is_string( $fixed ) ) {
			$html = substr( $html, 0, $start ) . $fixed . substr( $html, $end );
		}
	}
	return $html;
}

function bds_shop_path_integrity_html( $html ): string {
	$html = (string) $html;
	if ( '' === $html || strlen( $html ) > 8000000 || ! bds_shop_path_integrity_is_social() ) {
		return $html;
	}
	$html = bds_shop_path_integrity_restore_human_cards( $html );
	$html = bds_shop_path_integrity_restore_human_request( $html );
	return bds_shop_path_integrity_quote_cards( $html );
}

function bds_shop_path_integrity_start(): void {
	if ( ! bds_shop_path_integrity_is_social()
		|| defined( 'BDS_SHOP_PATH_INTEGRITY_TESTING' )
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| ( defined( 'DOING_CRON' ) && DOING_CRON )
		|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( 0 === strpos( $uri, '/wp-admin/' ) || 0 === strpos( $uri, '/wp-json/' ) || 0 === strpos( $uri, '/wp-cron.php' ) ) {
		return;
	}
	ob_start( 'bds_shop_path_integrity_html' );
}

bds_shop_path_integrity_start();
