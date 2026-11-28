<?php

$source = file_get_contents( dirname( __DIR__ ) . '/deploy/zz-bds-social-home-anchor-integrity-mu.php' );
$checks = array(
	'version is pinned' => false !== strpos( $source, 'Version: 0.1.1' ),
	'exact Social host is required' => false !== strpos( $source, "'branddad.social' !== \$host" ),
	'homepage state is server-owned' => false !== strpos( $source, '$is_front = is_front_page();' ),
	'missing content skip link maps to main' => false !== strpos( $source, "a.skip-link[href=\"#content\"]" ) && false !== strpos( $source, "setAttribute('href','#main')" ),
	'existing content target is preserved' => false !== strpos( $source, "if(!document.getElementById('content')&&document.getElementById('main'))" ),
	'retired AI fragment maps to visible plans' => false !== strpos( $source, "'#branddad-ai-solutions':'#branddad-ai-plans'" ),
	'retired specialty fragment maps to visible submission services' => false !== strpos( $source, "'#branddad-specialty-services':'#branddad-ai-help'" ),
	'target must exist before links change' => false !== strpos( $source, 'if(!document.querySelector(target))return;' ),
	'only exact fragment suffixes are selected' => false !== strpos( $source, 'a[href$="' ),
	'no HTML injection sink is used' => false === strpos( $source, 'innerHTML' ),
	'no commerce behavior is present' => false === strpos( $source, 'add-to-cart' ) && false === strpos( $source, 'woocommerce_' ),
);

foreach ( $checks as $label => $ok ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
	if ( ! $ok ) {
		exit( 1 );
	}
}

echo "Social homepage anchor integrity tests passed.\n";
