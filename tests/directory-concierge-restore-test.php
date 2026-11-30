<?php
$source = file_get_contents( dirname( __DIR__ ) . '/deploy/zzzzzzzzzzzzzz-bds-directory-concierge-restore-mu.php' );
$checks = array(
	'version is pinned'                         => false !== strpos( $source, 'Version: 0.1.0' ),
	'exact Directory hosts are allowlisted'     => false !== strpos( $source, "'directory.branddad.social', 'www.directory.branddad.social'" ),
	'approved white-label Suite is fixed'       => false !== strpos( $source, 'https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1' ),
	'direct Agent link is not substituted'       => false === strpos( $source, 'https://ai.branddad.social/tools/e056a8ed-047d-41b4-99cb-5214651a5f46' ),
	'provider builder URL is absent'             => false === strpos( $source, 'builder.formwise.ai' ),
	'existing dialog is required'                => false !== strpos( $source, "var dialogId='bdd-ai-dialog'" ),
	'existing deferred frame is required'        => false !== strpos( $source, 'iframe[data-bdd-formwise-deferred=' ),
	'exactly one frame is required'              => false !== strpos( $source, 'if(frames.length!==1)return false' ),
	'no launcher or iframe is created'           => false === strpos( $source, "createElement('button')" ) && false === strpos( $source, "createElement('iframe')" ),
	'strict referrer policy is applied'          => false !== strpos( $source, "frame.setAttribute('referrerpolicy','strict-origin-when-cross-origin')" ),
	'reviewed sandbox is applied'                => false !== strpos( $source, "frame.setAttribute('sandbox','allow-forms allow-scripts allow-same-origin allow-popups')" ),
	'popup sandbox escape is not granted'        => false === strpos( $source, 'allow-popups-to-escape-sandbox' ),
	'camera and microphone are not granted'      => false === strpos( $source, 'camera' ) && false === strpos( $source, 'microphone' ),
	'no HTML injection primitive exists'         => false === strpos( $source, 'innerHTML' ) && false === strpos( $source, 'document.write' ),
	'repair is time bounded'                     => false !== strpos( $source, 'observer.disconnect();},12000)' ),
	'already-open dialog is recovered'           => false !== strpos( $source, 'if(!dialog.hidden)loadConcierge();' ),
	'commerce and customer data are untouched'   => false === strpos( $source, 'woocommerce_' ) && false === strpos( $source, 'shop_order' ) && false === strpos( $source, 'update_user_meta' ),
	'no server-side outbound request is present' => false === strpos( $source, 'wp_remote_' ) && false === strpos( $source, 'curl_' ),
);

foreach ( $checks as $label => $ok ) {
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
	if ( ! $ok ) {
		exit( 1 );
	}
}

echo 'Directory Concierge restore tests passed.' . PHP_EOL;
