<?php

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/zz-bds-shop-specialty-card-integrity-mu.php' );
$checks = array(
	'version is pinned' => false !== strpos( $source, 'Version: 0.1.1' ),
	'exact Social host is required' => false !== strpos( $source, "'branddad.social' !== \$host" ),
	'admin is excluded' => false !== strpos( $source, 'is_admin()' ),
	'exact human product ids are selected' => false !== strpos( $source, "var ids=['49750','50083','49746']" ),
	'contact destination is fixed server-side' => false !== strpos( $source, "home_url( '/contact-us/' )" ),
	'customer action is an inquiry' => false !== strpos( $source, "textContent='Ask about this service'" ),
	'inquiry label is accessible' => false !== strpos( $source, "setAttribute('aria-label','Ask about this service')" ),
	'referral URL is not pre-stamped' => false === strpos( $source, "'subject' => 'specialty-service'" ) && false === strpos( $source, "'ref'     => 'mcdqf8t1iinf'" ),
	'only exact product cards are changed' => false !== strpos( $source, "li.product.post-'+ids[i]" ),
	'no HTML injection sink is used' => false === strpos( $source, 'innerHTML' ),
	'no checkout is enabled' => false === strpos( $source, 'add-to-cart' ) && false === strpos( $source, 'checkout/' ),
	'no catalog records are changed' => false === strpos( $source, 'wp_update_post' ) && false === strpos( $source, 'update_post_meta' ),
);

foreach ( $checks as $label => $ok ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
	if ( ! $ok ) {
		exit( 1 );
	}
}

echo "Shop specialty card integrity tests passed.\n";
