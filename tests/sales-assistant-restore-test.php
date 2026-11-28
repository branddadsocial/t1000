<?php
$source = file_get_contents( dirname( __DIR__ ) . '/deploy/zzzzzzzzzzzz-bds-sales-assistant-restore-mu.php' );
$checks = array(
	'version is pinned' => false !== strpos( $source, "Version: 0.1.0" ),
	'exact Social hosts are allowlisted' => false !== strpos( $source, "'branddad.social', 'www.branddad.social'" ),
	'approved white-label Suite is fixed' => false !== strpos( $source, 'https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034' ),
	'provider builder URL is absent' => false === strpos( $source, 'builder.formwise.ai' ),
	'exact existing dialog target is required' => false !== strpos( $source, "#bds-sales-preview-dialog #bds-formwise-sales" ),
	'no duplicate launcher is created' => false === strpos( $source, "createElement('button')" ) && false === strpos( $source, 'id="bds-sales-preview-launcher"' ),
	'iframe uses strict referrer policy' => false !== strpos( $source, "frame.referrerPolicy='strict-origin-when-cross-origin'" ),
	'iframe uses reviewed sandbox' => false !== strpos( $source, "allow-forms allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox" ),
	'iframe grants no camera or microphone' => false === strpos( $source, 'camera') && false === strpos( $source, 'microphone' ),
	'iframe is built with DOM nodes' => false !== strpos( $source, "document.createElement('iframe')" ) && false === strpos( $source, 'innerHTML' ),
	'unrelated review offer is absent' => false === strpos( $source, 'Review removal support' ),
	'repair is time bounded' => false !== strpos( $source, 'observer.disconnect();createAssistant();},12000)' ),
	'checkout and orders remain untouched' => false === strpos( $source, 'woocommerce_checkout' ) && false === strpos( $source, 'shop_order' ),
);
foreach ( $checks as $label => $ok ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
	if ( ! $ok ) {
		exit( 1 );
	}
}
echo 'Sales assistant restore tests passed.' . PHP_EOL;
