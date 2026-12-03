<?php
/**
 * Domain tests for the Content Studio adapter.
 *
 * These tests do not boot WordPress, open a database, fetch a URL, or call a provider.
 */

require_once dirname( __DIR__ ) . '/adapter/bds-content-adapter-lib.php';
require_once dirname( __DIR__ ) . '/adapter/bds-content-adapter-mu.php';

$tests    = 0;
$failures = 0;

function bds_adapter_check( $condition, $message ) {
	global $tests, $failures;
	$tests++;
	if ( $condition ) {
		echo "PASS: {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL: {$message}\n";
}

function bds_adapter_actor( $tenant, $owner, $staff = false ) {
	return array(
		'tenant_id' => $tenant,
		'owner_id'  => (string) $owner,
		'staff'     => $staff,
	);
}

function bds_adapter_call( array &$store, $actor, $method, $route, $body = null, array $extra = array() ) {
	$meta = array_merge(
		array(
			'nonce_ok'        => true,
			'now'             => 1764780000,
			'idempotency_key' => 'idem-' . substr( hash( 'sha256', $method . '|' . $route . '|' . json_encode( $body ) ), 0, 24 ),
		),
		$extra
	);
	return bds_content_adapter_dispatch( $store, $actor, $method, $route, $body, $meta );
}

function bds_adapter_profile( $voice = 'Direct and practical' ) {
	return array(
		'display_name'     => 'Acme',
		'voice'            => $voice,
		'audience'         => 'Local homeowners',
		'text_color'       => '#FFFFFF',
		'background_color' => '#111827',
		'accent_color'     => '#087CFF',
		'fonts'            => array( 'Inter' ),
		'content_dos'      => array( 'Use plain language' ),
		'content_donts'    => array( 'Do not promise results' ),
	);
}

function bds_adapter_source( $rights = null ) {
	return array(
		'source_type'      => 'published_article',
		'title'            => 'Listing checklist',
		'verified_facts'   => array( 'Photograph the storefront and confirm the hours.' ),
		'rights_assertion' => $rights ?? array( 'license_type' => 'customer_owned' ),
		'canonical_url'    => 'https://branddad.social/listing-checklist',
	);
}

$fact  = 'Photograph the storefront and confirm the hours.';
$owner = bds_adapter_actor( 'branddad.social', 101 );
$other = bds_adapter_actor( 'branddad.social', 202 );
$site  = bds_adapter_actor( 'directory.branddad.social', 101 );

$flags = bds_content_adapter_flags();
foreach ( array( 'studio', 'uploads', 'image_provider', 'video_provider', 'voice_provider', 'review_drafts', 'publishing' ) as $flag ) {
	bds_adapter_check( false === $flags[ $flag ], 'flag ' . $flag . ' defaults off' );
}
bds_adapter_check( false === bds_content_adapter_effect_allowed( 'generate' ), 'execution effects stay off' );
bds_adapter_check( false === bds_content_adapter_routes_enabled(), 'routes stay unregistered' );
bds_adapter_check( false === bds_content_adapter_storage_ready(), 'database storage stays unready' );
bds_adapter_check( false === bds_content_adapter_register_routes(), 'mu plugin does not register routes' );

$quarantine = bds_content_adapter_quarantine_decision(
	array(
		'content_sniffed'       => true,
		'declared_mime_matches' => true,
		'reencoded'             => true,
		'metadata_stripped'     => true,
		'malware_clean'         => true,
		'random_server_key'     => true,
	)
);
bds_adapter_check( false === $quarantine['clean'] && 'scanner_not_deployed' === $quarantine['code'], 'quarantine cannot be marked clean' );
bds_adapter_check( false === bds_content_adapter_provider_call( 'image' )['called'], 'provider call is not made' );
bds_adapter_check( false === bds_content_adapter_review_handoff( array() )['called'], 'review handoff is not called' );

$video = bds_content_adapter_video_plan(
	array(
		'target_duration_seconds' => 30,
		'facts_supported'         => true,
		'rights_complete'         => true,
		'brand_approved'          => true,
		'review_required'         => true,
		'scenes'                  => array(
			array( 'duration_seconds' => 10, 'narration' => 'First point.', 'on_screen_text' => 'Start here', 'visual_direction' => 'Brand title card', 'asset_ids' => array( 'asset_1' ) ),
			array( 'duration_seconds' => 20, 'narration' => 'Second point.', 'on_screen_text' => 'What to do next', 'visual_direction' => 'Approved product sequence', 'asset_ids' => array( 'asset_2' ) ),
		),
	)
);
bds_adapter_check( false === $video['render'] && false === $video['worker_called'] && false === $video['eligible_to_render'], 'video plan does not render' );

bds_adapter_check( null === bds_content_adapter_decode_payload( 'O:8:"stdClass":0:{}', hash( 'sha256', 'x' ) ), 'serialized payloads are rejected' );
$payload = array( 'title' => 'Listing checklist' );
bds_adapter_check( 'Listing checklist' === bds_content_adapter_decode_payload( json_encode( $payload ), bds_content_adapter_checksum( $payload ) )['title'], 'checksum-matched JSON can be read' );
bds_adapter_check( null === bds_content_adapter_decode_payload( json_encode( $payload ), str_repeat( 'a', 64 ) ), 'checksum mismatch is rejected' );

$sql = bds_content_adapter_select_sql( 'projects' );
bds_adapter_check( is_string( $sql ) && false !== strpos( $sql, 'tenant_id = %s' ) && false !== strpos( $sql, 'owner_id = %s' ), 'project lookup requires tenant and owner' );
bds_adapter_check( null === bds_content_adapter_select_sql( 'wp_posts' ), 'unknown tables are not queryable' );
foreach ( bds_content_adapter_schema_sql() as $statement ) {
	bds_adapter_check( false !== strpos( $statement, 'tenant_id' ) && false !== strpos( $statement, 'owner_id' ) && false === stripos( $statement, 'unserialize' ), 'schema statement is tenant scoped' );
}
$rollback = implode( ' ', bds_content_adapter_rollback_sql() );
bds_adapter_check( false === stripos( $rollback, 'wp_posts' ) && false === stripos( $rollback, 'wp_users' ) && 8 === count( bds_content_adapter_rollback_sql() ), 'rollback drops only content studio tables' );

$store = bds_content_adapter_store();
$anon  = bds_adapter_call( $store, null, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile() );
bds_adapter_check( 401 === $anon['status'], 'anonymous write is rejected' );
$nonce = bds_adapter_call( $store, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile(), array( 'nonce_ok' => false ) );
bds_adapter_check( 401 === $nonce['status'] && 'missing_nonce' === $nonce['body']['code'], 'missing nonce is rejected' );
bds_adapter_check( 0 === count( $store['profiles'] ), 'rejected auth writes nothing' );

$forbidden = bds_adapter_call(
	$store,
	$owner,
	'PUT',
	'me/content-studio/brand-profile',
	array_merge( bds_adapter_profile(), array( 'tenant_id' => 'branddad.social', 'publish' => true ) )
);
bds_adapter_check( 400 === $forbidden['status'] && 'client_authority_rejected' === $forbidden['body']['code'], 'client tenant and publish fields are rejected' );

$profile = bds_adapter_call( $store, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile(), array( 'idempotency_key' => 'profile-same-key' ) );
$replay  = bds_adapter_call( $store, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile(), array( 'idempotency_key' => 'profile-same-key' ) );
bds_adapter_check( 200 === $profile['status'] && 1 === $profile['body']['version'] && 'ready' === $profile['body']['status'], 'valid profile is saved' );
bds_adapter_check( 1 === $replay['body']['version'] && 1 === count( $store['profiles'] ), 'same idempotency key and body returns the first profile' );
$conflict = bds_adapter_call( $store, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile( 'A warmer voice' ), array( 'idempotency_key' => 'profile-same-key' ) );
bds_adapter_check( 409 === $conflict['status'] && 1 === count( $store['profiles'] ), 'same key with a different body conflicts' );

$summary = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/summary' );
bds_adapter_check( false === $summary['body']['enabled'] && false === $summary['body']['execution_connected'] && in_array( 'customer_execution_disabled', $summary['body']['holds'], true ), 'summary says execution is not connected' );
$summary_blob = json_encode( $summary['body'] );
bds_adapter_check( false === stripos( $summary_blob, 'formwise' ) && false === stripos( $summary_blob, 'elevenlabs' ), 'summary does not name providers' );
$usage = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/usage' );
bds_adapter_check( false === $usage['body']['execution_connected'] && false === array_key_exists( 'wholesale_cost', $usage['body'] ), 'usage omits wholesale cost' );
$audit_blob = json_encode( $store['audit'] );
bds_adapter_check( false === strpos( $audit_blob, 'Direct and practical' ), 'audit records omit profile text' );

$bad = bds_adapter_call(
	$store,
	$owner,
	'PUT',
	'me/content-studio/brand-profile',
	array_merge( bds_adapter_profile( 'Clear' ), array( 'text_color' => '#087CFF', 'background_color' => '#087CFF' ) ),
	array( 'idempotency_key' => 'profile-contrast' )
);
bds_adapter_check( 200 === $bad['status'] && in_array( 'same_text_and_background_color', $bad['body']['holds'], true ) && 'incomplete' === $bad['body']['status'], 'bad contrast is held' );

$source = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/sources', bds_adapter_source() );
bds_adapter_check( 201 === $source['status'] && true === $source['body']['rights_approved'] && false === $source['body']['fetch_attempted'], 'source is stored without fetching the URL' );
$private = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/sources', array_merge( bds_adapter_source(), array( 'canonical_url' => 'https://127.0.0.1/secret' ) ) );
bds_adapter_check( 400 === $private['status'] && 'invalid_canonical_url' === $private['body']['code'], 'private source URL is rejected and not fetched' );

$unsafe_rights = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/sources',
	bds_adapter_source( array( 'license_type' => 'customer_owned', 'contains_person_likeness' => true, 'likeness_consent' => false ) )
);
bds_adapter_check( 201 === $unsafe_rights['status'] && false === $unsafe_rights['body']['rights_approved'], 'missing likeness consent is stored as not approved' );

$project_body = array(
	'workflow_id'           => 'instagram_carousel',
	'source_id'             => $source['body']['source_id'],
	'brand_profile_version' => 2,
	'output_specs'          => array( 'instagram_portrait' ),
	'language'              => 'en',
	'brief'                 => $fact,
	'asset_ids'             => array(),
);
$editorial = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects', array_merge( $project_body, array( 'workflow_id' => 'editorial_photography' ) ) );
bds_adapter_check( 409 === $editorial['status'] && 'uses_existing_editorial_system' === $editorial['body']['code'], 'editorial photography stays on its current system' );

$created = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects', $project_body, array( 'idempotency_key' => 'project-same' ) );
$created_replay = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects', $project_body, array( 'idempotency_key' => 'project-same' ) );
bds_adapter_check( 201 === $created['status'] && false === $created['body']['publish'] && 'draft' === $created['body']['state'], 'project draft does not publish' );
bds_adapter_check( $created['body']['project_id'] === $created_replay['body']['project_id'] && 1 === count( $store['projects'] ), 'same project idempotency returns the first draft' );
$project_conflict = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects', array_merge( $project_body, array( 'language' => 'es' ) ), array( 'idempotency_key' => 'project-same' ) );
bds_adapter_check( 409 === $project_conflict['status'] && 1 === count( $store['projects'] ), 'changed project body conflicts' );

$project_id = $created['body']['project_id'];
$hidden     = bds_adapter_call( $store, $other, 'GET', 'me/content-studio/projects/' . $project_id );
$other_site = bds_adapter_call( $store, $site, 'GET', 'me/content-studio/projects/' . $project_id );
$guessed    = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/projects/11111111-1111-4111-8111-111111111111' );
bds_adapter_check( 404 === $hidden['status'] && 404 === $other_site['status'] && 404 === $guessed['status'], 'other owners, tenants, and guessed ids return the same not-found' );
$before_patch = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/projects/' . $project_id );
$cross_write  = bds_adapter_call( $store, $other, 'PATCH', 'me/content-studio/projects/' . $project_id, array( 'language' => 'es' ) );
$after_patch  = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/projects/' . $project_id );
bds_adapter_check( 404 === $cross_write['status'] && $before_patch['body']['versions'][0]['checksum'] === $after_patch['body']['versions'][0]['checksum'], 'cross-tenant write does not change the project' );

$validate = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/validate', array() );
bds_adapter_check( false === $validate['body']['eligible'] && in_array( 'same_text_and_background_color', $validate['body']['holds'], true ) && in_array( 'entitlement_unavailable', $validate['body']['holds'], true ), 'bad contrast and missing entitlement block validation' );

$claim = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/projects',
	array_merge( $project_body, array( 'brief' => 'Guaranteed first-page rankings in 7 days' ) )
);
$claim_check = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $claim['body']['project_id'] . '/validate', array() );
bds_adapter_check( in_array( 'unsupported_claim', $claim_check['body']['holds'], true ), 'unsupported claim blocks validation' );

$rights_project = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/projects',
	array_merge( $project_body, array( 'source_id' => $unsafe_rights['body']['source_id'] ) )
);
$rights_check = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $rights_project['body']['project_id'] . '/validate', array() );
bds_adapter_check( in_array( 'source_rights_not_approved', $rights_check['body']['holds'], true ), 'missing rights block validation' );

$quote = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/quote', array() );
$quote_blob = json_encode( $quote['body'] );
bds_adapter_check( false === $quote['body']['eligible'] && false === $quote['body']['actual'] && false === $quote['body']['reserved'] && false === $quote['body']['charged'], 'quote does not reserve or charge' );
bds_adapter_check( 6000 === $quote['body']['low_microdollars'] && in_array( 'structured_copy', $quote['body']['unmeasured'], true ), 'unmeasured copy cost is held' );
foreach ( array( 'formwise', 'elevenlabs', 'openai', 'wholesale', 'prompt', 'provider_body', 'provider_image' ) as $secret_word ) {
	bds_adapter_check( false === stripos( $quote_blob, $secret_word ), 'quote hides ' . $secret_word );
}
bds_adapter_check( 0 === count( $store['measurements'] ), 'quote opens no measurement' );

$generate = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/generate', array() );
$job      = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/jobs/11111111-1111-4111-8111-111111111111' );
bds_adapter_check( 503 === $generate['status'] && 404 === $job['status'] && 0 === count( $store['measurements'] ), 'generation and job lookup stay unavailable' );

$approval = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/approval', array( 'project_version' => 1, 'decision' => 'approve', 'note' => 'Looks right' ) );
bds_adapter_check( 200 === $approval['status'] && false === $approval['body']['publish'] && false === $approval['body']['sent'], 'approval does not publish or send' );
$patched = bds_adapter_call( $store, $owner, 'PATCH', 'me/content-studio/projects/' . $project_id, array( 'language' => 'es' ) );
$stale   = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/approval', array( 'project_version' => 1, 'decision' => 'approve' ) );
$bound   = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects/' . $project_id . '/approval', array( 'project_version' => 2, 'decision' => 'approve', 'checksum' => str_repeat( 'a', 64 ) ) );
bds_adapter_check( 200 === $patched['status'] && 2 === $patched['body']['current_version'] && null === $patched['body']['estimate'], 'edit creates a new version and clears the quote' );
bds_adapter_check( 409 === $stale['status'] && 409 === $bound['status'] && 'draft' === $patched['body']['state'], 'stale and checksum-mismatched approvals are rejected' );

$repurpose = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/repurpose',
	array(
		'source_id'             => $source['body']['source_id'],
		'source_version'        => 1,
		'output_ids'            => array( 'facebook_post', 'instagram_carousel' ),
		'brand_profile_version' => 2,
		'language'              => 'en',
	),
	array( 'idempotency_key' => 'repurpose-first' )
);
$again = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/repurpose',
	array(
		'source_id'             => $source['body']['source_id'],
		'source_version'        => 1,
		'output_ids'            => array( 'facebook_post', 'instagram_carousel' ),
		'brand_profile_version' => 2,
		'language'              => 'en',
	),
	array( 'idempotency_key' => 'repurpose-second' )
);
bds_adapter_check( 2 === count( $repurpose['body']['assets'] ) && false === $repurpose['body']['publish'], 'repurpose plans two drafts' );
bds_adapter_check( 0 === count( $again['body']['assets'] ) && 'duplicate' === $again['body']['skipped'][0]['reason'] && 2 === count( $store['derivatives'] ), 'duplicate derivative is skipped' );

$publish = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/publish', array( 'project_id' => $project_id ) );
bds_adapter_check( 404 === $publish['status'], 'publishing route does not exist' );

$asset_id = '22222222-2222-4222-8222-222222222222';
$store['assets'][ $asset_id ] = array(
	'id'        => $asset_id,
	'tenant_id' => 'branddad.social',
	'owner_id'  => '101',
	'state'     => 'quarantine',
	'checksum'  => str_repeat( 'ab', 32 ),
);
$assets = bds_adapter_call( $store, $owner, 'GET', 'me/content-studio/assets' );
$own_use = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/projects', array_merge( $project_body, array( 'asset_ids' => array( $asset_id ) ) ) );
$their_use = bds_adapter_call( $store, $other, 'POST', 'me/content-studio/projects', array_merge( $project_body, array( 'asset_ids' => array( $asset_id ), 'source_id' => $source['body']['source_id'] ) ) );
bds_adapter_check( 0 === count( $assets['body']['items'] ), 'quarantine files are hidden from the asset list' );
bds_adapter_check( 422 === $own_use['status'] && 404 === $their_use['status'], 'quarantine and other-owner files cannot be attached' );

$checksum = str_repeat( 'ab', 32 );
$intake_ok = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/assets/intake',
	array(
		'display_name'  => 'Logo',
		'declared_mime' => 'image/png',
		'byte_size'     => 1024,
		'checksum'      => $checksum,
		'signature_hex' => '89504e470d0a1a0a',
		'intended_use'  => 'logo',
	)
);
$intake_mime = bds_adapter_call(
	$store,
	$owner,
	'POST',
	'me/content-studio/assets/intake',
	array(
		'display_name'  => 'Logo',
		'declared_mime' => 'image/png',
		'byte_size'     => 1024,
		'checksum'      => $checksum,
		'signature_hex' => 'ffd8ff0011',
	)
);
$intake_path = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/assets/intake', array( 'display_name' => '../../etc/passwd', 'declared_mime' => 'image/png', 'byte_size' => 1024, 'checksum' => $checksum ) );
$intake_size = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/assets/intake', array( 'display_name' => 'Logo', 'declared_mime' => 'image/png', 'byte_size' => 20000000, 'checksum' => $checksum ) );
$intake_link = bds_adapter_call( $store, $owner, 'POST', 'me/content-studio/assets/intake', array( 'display_name' => 'Logo', 'declared_mime' => 'image/png', 'byte_size' => 1024, 'checksum' => $checksum, 'intended_use' => 'symlink' ) );
bds_adapter_check( 503 === $intake_ok['status'] && 400 === $intake_mime['status'] && 400 === $intake_path['status'] && 413 === $intake_size['status'] && 400 === $intake_link['status'], 'intake rejects bad files and accepts no bytes' );
bds_adapter_check( 1 === count( $store['assets'] ), 'intake writes no asset' );

$limited = bds_content_adapter_store();
$limited_count = 0;
for ( $i = 1; $i <= 11; $i++ ) {
	$result = bds_adapter_call( $limited, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile( 'Voice number ' . $i ) );
	if ( 429 === $result['status'] ) {
		$limited_count++;
	}
}
bds_adapter_check( 1 === $limited_count && 10 === count( $limited['profiles'] ), 'brand profile writes stop at the hourly limit' );

$expired = bds_content_adapter_store();
bds_adapter_call( $expired, $owner, 'PUT', 'me/content-studio/brand-profile', bds_adapter_profile(), array( 'idempotency_key' => 'expire-key', 'now' => 1764780000 ) );
$first_source = bds_adapter_call( $expired, $owner, 'POST', 'me/content-studio/sources', bds_adapter_source(), array( 'idempotency_key' => 'expire-source', 'now' => 1764780000 ) );
$first_project = bds_adapter_call(
	$expired,
	$owner,
	'POST',
	'me/content-studio/projects',
	array(
		'workflow_id'           => 'instagram_carousel',
		'source_id'             => $first_source['body']['source_id'],
		'brand_profile_version' => 1,
		'output_specs'          => array( 'instagram_portrait' ),
		'language'              => 'en',
		'brief'                 => $fact,
		'asset_ids'             => array(),
	),
	array( 'idempotency_key' => 'expire-project', 'now' => 1764780000 )
);
$second_project = bds_adapter_call(
	$expired,
	$owner,
	'POST',
	'me/content-studio/projects',
	array(
		'workflow_id'           => 'instagram_carousel',
		'source_id'             => $first_source['body']['source_id'],
		'brand_profile_version' => 1,
		'output_specs'          => array( 'instagram_portrait' ),
		'language'              => 'es',
		'brief'                 => $fact,
		'asset_ids'             => array(),
	),
	array( 'idempotency_key' => 'expire-project', 'now' => 1764780000 + 90000 )
);
bds_adapter_check( 201 === $first_project['status'] && 201 === $second_project['status'] && 2 === count( $expired['projects'] ), 'expired idempotency key can be reused' );

$measure = bds_content_adapter_store();
bds_adapter_check( true === bds_content_adapter_measurement_open( $measure, 'job-1', '101', 1000 )['opened'], 'measurement can be opened once' );
bds_adapter_check( false === bds_content_adapter_measurement_open( $measure, 'job-1', '101', 1000 )['opened'], 'duplicate measurement open is refused' );
$retry = bds_content_adapter_measurement_recover( $measure, 'job-1', '101', 'provider_timeout', 1 );
bds_adapter_check( 'retry' === $retry['decision']['action'] && false === $retry['released'] && false === $retry['settled'], 'provider retry does not settle or release' );
$over = bds_content_adapter_measurement_settle( $measure, 'job-1', '101', 'delivery-over', 1001 );
$over_replay = bds_content_adapter_measurement_settle( $measure, 'job-1', '101', 'delivery-over', 1001 );
bds_adapter_check( false === $over['settled'] && 'cost_above_reservation' === $over['reason'] && true === $over_replay['duplicate'] && 'active' === $measure['measurements']['job-1']['state'], 'cost above reservation does not settle' );
$settled = bds_content_adapter_measurement_settle( $measure, 'job-1', '101', 'delivery-ok', 800 );
$settled_replay = bds_content_adapter_measurement_settle( $measure, 'job-1', '101', 'delivery-ok', 800 );
bds_adapter_check( true === $settled['settled'] && 1 === $settled['settlement_count'] && true === $settled_replay['duplicate'] && 1 === $measure['measurements']['job-1']['settlement_count'], 'duplicate callback cannot settle twice' );

$release = bds_content_adapter_store();
bds_content_adapter_measurement_open( $release, 'job-2', '101', 500 );
$failed = bds_content_adapter_measurement_recover( $release, 'job-2', '101', 'provider_timeout', 3 );
$failed_again = bds_content_adapter_measurement_recover( $release, 'job-2', '101', 'provider_timeout', 3 );
bds_adapter_check( true === $failed['released'] && 1 === $failed['release_count'] && 1 === $failed_again['release_count'], 'failed job releases one reservation' );
bds_adapter_check( 'not_found' === bds_content_adapter_measurement_settle( $release, 'job-2', '202', 'delivery-x', 100 )['reason'], 'another owner cannot settle a measurement' );

$clean_output = bds_content_adapter_customer_output(
	array(
		'output_id'  => 'facebook_post',
		'checksum'   => str_repeat( 'ab', 32 ),
		'media_type' => 'image/webp',
		'width'      => 1080,
		'height'     => 1350,
		'alt_text'   => 'Storefront checklist graphic',
	)
);
$dirty_output = bds_content_adapter_customer_output( array( 'output_id' => 'facebook_post', 'provider_body' => 'secret' ) );
bds_adapter_check( true === $clean_output['ok'] && false === $dirty_output['ok'], 'provider output is schema validated' );

$secret = hash( 'sha256', 'synthetic-test-secret' );
$stamp  = 1764780000;
$body   = '{"state":"failed"}';
$sign   = hash_hmac( 'sha256', $stamp . '.' . $body, $secret );
bds_adapter_check( true === bds_content_adapter_worker_signature_ok( $secret, $stamp, $body, $sign, $stamp ), 'current worker signature verifies' );
bds_adapter_check( false === bds_content_adapter_worker_signature_ok( '', $stamp, $body, $sign, $stamp ), 'missing worker secret is refused' );
bds_adapter_check( false === bds_content_adapter_worker_signature_ok( $secret, $stamp - 301, $body, $sign, $stamp ), 'stale worker signature is refused' );

$worker = bds_adapter_call( $store, $owner, 'GET', 'internal/content-studio/jobs/queue' );
$worker_ok = bds_adapter_call( $store, $owner, 'POST', 'internal/content-studio/jobs/22222222-2222-4222-8222-222222222222/result', array( 'state' => 'failed' ), array( 'worker_authenticated' => true, 'nonce_ok' => false ) );
bds_adapter_check( 401 === $worker['status'] && 503 === $worker_ok['status'], 'worker routes fail closed' );
bds_adapter_check( 'active' !== ( $store['measurements']['job-1']['state'] ?? 'absent' ), 'worker route does not settle from the customer store' );

$staff = bds_adapter_call( $store, $owner, 'GET', 'staff/content-studio/profitability' );
$staff_ok = bds_adapter_call( $store, bds_adapter_actor( 'branddad.social', 101, true ), 'GET', 'staff/content-studio/profitability' );
bds_adapter_check( 403 === $staff['status'] && false === $staff_ok['body']['revenue']['actual'] && false === $staff_ok['body']['mutated'], 'staff profitability is read-only and not labeled actual' );
$reconcile = bds_adapter_call( $measure, bds_adapter_actor( 'branddad.social', 101, true ), 'GET', 'staff/content-studio/reconciliation' );
bds_adapter_check( false === $reconcile['body']['automatic_mutation_allowed'] && false === $reconcile['body']['mutated'] && 'settled' === $measure['measurements']['job-1']['state'], 'reconciliation does not mutate measurements' );

echo "\nAdapter tests: {$tests}; failures: {$failures}\n";
exit( $failures > 0 ? 1 : 0 );
