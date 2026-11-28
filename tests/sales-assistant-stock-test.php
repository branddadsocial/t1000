<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );

class WP_Post {
	public $ID;

	public function __construct( $id ) {
		$this->ID = (int) $id;
	}
}

class BDS_Test_Product {
	private $purchasable;
	private $in_stock;

	public function __construct( $purchasable, $in_stock ) {
		$this->purchasable = (bool) $purchasable;
		$this->in_stock    = (bool) $in_stock;
	}

	public function is_purchasable() {
		return $this->purchasable;
	}

	public function is_in_stock() {
		return $this->in_stock;
	}
}

$bds_test_products = array(
	1 => new BDS_Test_Product( true, true ),
	2 => new BDS_Test_Product( true, false ),
	3 => new BDS_Test_Product( false, true ),
	4 => new stdClass(),
);

$bds_test_posts = array(
	'ai-business-essentials' => new WP_Post( 1 ),
	'complete-ai-starter'    => new WP_Post( 2 ),
	'complete-ai-growth'     => new WP_Post( 3 ),
	'complete-ai-pro'        => new WP_Post( 4 ),
);

function add_action() {}
function sanitize_title( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9-]+/i', '-', trim( (string) $value ) ) );
}
function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) );
}
function esc_url_raw( $value ) {
	return (string) $value;
}
function get_page_by_path( $slug ) {
	global $bds_test_posts;
	return $bds_test_posts[ $slug ] ?? null;
}
function wc_get_product( $id ) {
	global $bds_test_products;
	return $bds_test_products[ (int) $id ] ?? null;
}
function bds_ai_commercial_checkout_url( $slug ) {
	return 'https://branddad.social/product/' . sanitize_title( $slug ) . '/';
}
function bds_ai_commercial_catalog() {
	return array(
		'ai-business-essentials' => array(
			'name'    => 'AI Business Essentials',
			'monthly' => '29.99',
			'summary' => 'In-stock control offer.',
		),
		'complete-ai-starter' => array(
			'name'    => 'Complete AI Starter',
			'monthly' => '79.99',
			'summary' => 'Out-of-stock quote-only offer.',
		),
		'complete-ai-growth' => array(
			'name'    => 'Complete AI Growth',
			'monthly' => '149.99',
			'summary' => 'Non-purchasable offer.',
		),
		'complete-ai-pro' => array(
			'name'    => 'Complete AI Pro',
			'monthly' => '249.99',
			'summary' => 'Missing Woo capability offer.',
		),
	);
}

require __DIR__ . '/../deploy/bds-sales-assistant-api-mu.php';

$offers = bds_sales_assistant_offers( '' );
$slugs  = array_column( $offers, 'slug' );

$checks = array(
	'in-stock purchasable offer remains available' => in_array( 'ai-business-essentials', $slugs, true ),
	'out-of-stock offer is excluded'                => ! in_array( 'complete-ai-starter', $slugs, true ),
	'non-purchasable offer is excluded'             => ! in_array( 'complete-ai-growth', $slugs, true ),
	'missing Woo stock capability fails closed'     => ! in_array( 'complete-ai-pro', $slugs, true ),
	'only one verified offer remains'                => 1 === count( $offers ),
	'remaining offer is explicitly for sale'        => true === $offers[0]['for_sale'],
);

$failed = 0;
foreach ( $checks as $label => $passed ) {
	if ( $passed ) {
		echo "PASS: {$label}\n";
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

if ( $failed ) {
	fwrite( STDERR, "\n{$failed} sales-assistant stock behavior check(s) failed.\n" );
	exit( 1 );
}

echo "\nSales-assistant stock behavior passed.\n";
