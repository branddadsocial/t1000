<?php

define( 'ABSPATH', __DIR__ );
define( 'BDS_SHOP_PATH_INTEGRITY_TESTING', true );

$_SERVER['HTTP_HOST']   = 'branddad.social';
$_SERVER['REQUEST_URI'] = '/shop/';

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

require dirname( __DIR__ ) . '/deploy/00-bds-shop-path-integrity-mu.php';

$failures = 0;
function shop_path_expect( $condition, $message ) {
	global $failures;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

$fixture = '<ul class="products">'
	. '<li class="product post-49750"><a href="https://branddad.social/product/ai-billboard-creative-pack/">Times Square Billboard Video Ads</a><a class="button" href="https://branddad.social/product/ai-billboard-creative-pack/">Choose a package</a></li>'
	. '<li class="product post-50083"><a href="https://branddad.social/product/ai-imdb-submission-pack/">IMDb Profile Creation</a><a class="button" href="https://branddad.social/product/ai-imdb-submission-pack/">Choose a package</a></li>'
	. '<li class="product post-49746"><a href="https://branddad.social/product/ai-press-release-pack/">Press Release Distribution</a><a class="button" href="https://branddad.social/product/ai-press-release-pack/">Choose a package</a></li>'
	. '<li class="product post-53786"><a href="https://branddad.social/product/complete-ai-growth/">Complete AI Growth</a><a class="button" href="https://branddad.social/checkout/?add-to-cart=53786">Subscribe monthly</a></li>'
	. '<li class="product post-60000"><a href="https://branddad.social/product/ai-social-growth/">AI Social Growth</a><a class="button" href="https://branddad.social/product/ai-social-growth/">Buy this service</a></li>'
	. '</ul>';

$fixed = bds_shop_path_integrity_html( $fixture );
shop_path_expect( false !== strpos( $fixed, '/product/nyc-times-square-billboard-video-ads/' ), 'Times Square card returns to the human service' );
shop_path_expect( false !== strpos( $fixed, '/product/imdb-profile-creation-services/' ), 'IMDb card returns to the human service' );
shop_path_expect( false !== strpos( $fixed, '/product/press-release-services/' ), 'press card returns to the human service' );
shop_path_expect( false === strpos( $fixed, 'checkout/?add-to-cart=53786' ), 'quote-first package exposes no direct checkout link' );
shop_path_expect( false !== strpos( $fixed, 'Request a written scope' ), 'quote-first package shows the written-scope action' );
shop_path_expect( false !== strpos( $fixed, '/product/ai-social-growth/' ), 'verified self-service product path is unchanged' );
shop_path_expect( false !== strpos( $fixed, '>Buy this service</a>' ), 'verified self-service product action is unchanged' );

$_SERVER['REQUEST_URI'] = '/product/imdb-profile-creation-services/';
$human_page = '<link rel="canonical" href="https://branddad.social/product/ai-imdb-submission-pack/" /><a href="https://branddad.social/product/ai-imdb-submission-pack/">IMDb</a>';
$human_page = bds_shop_path_integrity_html( $human_page );
shop_path_expect( 2 === substr_count( $human_page, 'https://branddad.social/product/imdb-profile-creation-services/' ), 'direct human product request keeps its own canonical and action' );

$_SERVER['HTTP_HOST'] = 'directory.branddad.social';
shop_path_expect( $fixture === bds_shop_path_integrity_html( $fixture ), 'Directory output is untouched' );

if ( $failures ) {
	fwrite( STDERR, "{$failures} shop path integrity tests failed\n" );
	exit( 1 );
}

echo "shop path integrity tests passed\n";
