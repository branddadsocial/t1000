<?php

require_once dirname( __DIR__ ) . '/content-studio-core.php';

$tests    = 0;
$failures = 0;

function bds_test( $condition, $message ) {
	global $tests, $failures;
	$tests++;
	if ( $condition ) {
		echo "PASS: {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL: {$message}\n";
}

function bds_json( $name ) {
	$path = dirname( __DIR__ ) . '/' . $name;
	$data = json_decode( file_get_contents( $path ), true );
	bds_test( is_array( $data ) && JSON_ERROR_NONE === json_last_error(), $name . ' is valid JSON' );
	return $data;
}

$creative  = bds_json( 'creative-workflows.v1.json' );
$video     = bds_json( 'video-pipeline.v1.json' );
$repurpose = bds_json( 'repurposing-contracts.v1.json' );
$prompts   = bds_json( 'prompt-profiles.v1.json' );
$costs     = bds_json( 'cost-model.v1.json' );

bds_test( false === $creative['enabled'] && false === $creative['execution_policy']['customer_execution'], 'creative execution defaults off' );
bds_test( 10 === count( $creative['workflows'] ), 'all ten requested creative workflows are defined' );
bds_test( 14 === count( $creative['platform_specs'] ), 'platform dimensions are versioned and configurable' );
bds_test( count( array_filter( $creative['workflows'], static function ( $workflow ) { return true !== ( $workflow['max_outputs_per_job'] > 0 ); } ) ) === 0, 'every creative workflow has a bounded output count' );

bds_test( false === $video['enabled'] && false === $video['automatic_publication'], 'video generation and automatic publication default off' );
bds_test( 4 === count( $video['modes'] ), 'video modes cover faceless, educational, storyboard and highlights' );
bds_test( 12 === count( $video['stages'] ), 'video pipeline has explicit gated stages' );
bds_test( 'branddad-ai-video-director-staged' === $video['reuses']['planning_flow'], 'video architecture reuses the existing staged director' );

bds_test( false === $repurpose['enabled'] && 12 === $repurpose['maximum_derivatives_per_source_version'], 'repurposing is disabled and bounded' );
bds_test( 8 === count( $repurpose['outputs'] ), 'repurposing includes all requested derivative families' );
bds_test( 'sha256' === $repurpose['duplicate_prevention']['hash'], 'repurposing defines deterministic duplicate prevention' );
bds_test( 6 === count( $prompts['profiles'] ), 'six reusable prompt profiles are exported' );
bds_test( count( array_filter( $prompts['profiles'], static function ( $profile ) { return ! in_array( 'review_required', $profile['required_output'], true ); } ) ) === 0, 'every prompt profile requires review' );

bds_test( 'microdollars' === $costs['unit'] && false === $costs['enabled'], 'cost catalog uses integer microdollars and defaults off' );
bds_test( 8 === count( $costs['planning_examples'] ), 'cost catalog includes requested planning examples' );
bds_test( null === $costs['components']['formwise_workflow']['estimated_microdollars'], 'unmeasured FormWise cost is not invented' );

$brand_ok = bds_content_brand_profile_decision(
	array(
		'profile_id'      => 'profile_1',
		'version'         => 2,
		'voice'           => 'Direct and practical',
		'logo_asset_id'   => 'asset_logo',
		'text_color'      => '#FFFFFF',
		'background_color'=> '#111827',
		'accent_color'    => '#087CFF',
		'fonts'           => array( 'Inter' ),
	)
);
bds_test( true === $brand_ok['eligible'] && $brand_ok['contrast_ratio'] >= 4.5, 'valid light-on-dark BrandDad profile passes contrast' );

$brand_bad = bds_content_brand_profile_decision(
	array(
		'profile_id'      => 'profile_2',
		'version'         => 1,
		'voice'           => 'Clear',
		'logo_asset_id'   => 'asset_logo',
		'text_color'      => '#087CFF',
		'background_color'=> '#087CFF',
		'accent_color'    => '#FFFFFF',
		'fonts'           => array( 'Inter' ),
	)
);
bds_test( false === $brand_bad['eligible'] && in_array( 'same_text_and_background_color', $brand_bad['holds'], true ), 'blue-on-blue is rejected' );
bds_test( null === bds_content_contrast_ratio( 'blue', '#FFFFFF' ), 'invalid color input fails closed' );

$brand_no_font = bds_content_brand_profile_decision(
	array(
		'profile_id' => 'profile_3', 'version' => 1, 'voice' => 'Clear', 'logo_asset_id' => 'asset_logo',
		'text_color' => '#FFFFFF', 'background_color' => '#111827', 'accent_color' => '#087CFF', 'fonts' => array(),
	)
);
bds_test( false === $brand_no_font['eligible'] && in_array( 'invalid_font_list', $brand_no_font['holds'], true ), 'brand profile requires at least one typography choice' );

$rights_ok = bds_content_rights_decision(
	array(
		'asset_id'        => 'asset_1',
		'tenant_owned'    => true,
		'license_type'    => 'customer_owned',
		'contains_person_likeness' => false,
		'contains_cloned_voice'    => false,
	)
);
bds_test( true === $rights_ok['eligible'], 'customer-owned asset passes rights gate' );

$rights_stock = bds_content_rights_decision( array( 'asset_id' => 'asset_2', 'tenant_owned' => true, 'license_type' => 'licensed_stock' ) );
bds_test( false === $rights_stock['eligible'] && in_array( 'missing_license_reference', $rights_stock['holds'], true ), 'stock asset requires license reference' );

$rights_likeness = bds_content_rights_decision( array( 'asset_id' => 'asset_3', 'tenant_owned' => true, 'license_type' => 'customer_owned', 'contains_person_likeness' => true ) );
bds_test( false === $rights_likeness['eligible'] && in_array( 'missing_likeness_consent', $rights_likeness['holds'], true ), 'person likeness requires consent' );

$rights_voice = bds_content_rights_decision( array( 'asset_id' => 'asset_4', 'tenant_owned' => true, 'license_type' => 'customer_owned', 'contains_cloned_voice' => true ) );
bds_test( false === $rights_voice['eligible'] && in_array( 'missing_voice_consent', $rights_voice['holds'], true ), 'cloned voice requires consent' );

$spec = bds_content_platform_spec( $creative['platform_specs'], 'instagram_portrait' );
bds_test( true === $spec['eligible'] && 1080 === $spec['width'] && 1350 === $spec['height'], 'known platform spec resolves exactly' );
bds_test( false === bds_content_platform_spec( $creative['platform_specs'], 'invented_platform' )['eligible'], 'unknown platform spec fails closed' );

$key_parts = array(
	'tenant_key' => 'tenant-1', 'source_id' => 'source-1', 'source_version' => '2',
	'brand_profile_version' => '3', 'output_id' => 'facebook_post', 'platform' => 'facebook_post',
	'angle' => 'core_lesson', 'language' => 'en', 'contract_version' => '1.0.0',
);
$key_one = bds_content_dedupe_key( $key_parts );
$key_two = bds_content_dedupe_key( $key_parts );
$key_three = bds_content_dedupe_key( array_merge( $key_parts, array( 'angle' => 'common_mistake' ) ) );
bds_test( is_string( $key_one ) && 64 === strlen( $key_one ) && $key_one === $key_two, 'dedupe key is deterministic' );
bds_test( $key_one !== $key_three, 'distinct creative angle produces a distinct dedupe key' );

$source = array( 'source_id' => 'source-1', 'source_version' => 1, 'tenant_key' => 'tenant-1', 'language' => 'en', 'rights_approved' => true );
$profile = array( 'version' => 2 );
$plan = bds_content_repurpose_plan( $source, $profile, array( 'facebook_post', 'instagram_carousel', 'pinterest_graphic' ), $repurpose );
bds_test( true === $plan['eligible'] && 3 === count( $plan['assets'] ), 'repurposing creates bounded distinct derivative plans' );

$duplicate_key = $plan['assets'][0]['dedupe_key'];
$plan_duplicate = bds_content_repurpose_plan( $source, $profile, array( 'facebook_post', 'instagram_carousel' ), $repurpose, array( $duplicate_key ) );
bds_test( 1 === count( $plan_duplicate['assets'] ) && 'duplicate' === $plan_duplicate['skipped'][0]['reason'], 'existing derivative is skipped rather than regenerated' );

$plan_unknown = bds_content_repurpose_plan( $source, $profile, array( 'invented_output' ), $repurpose );
bds_test( true === $plan_unknown['eligible'] && 'unknown_output' === $plan_unknown['skipped'][0]['reason'], 'unknown repurposing output is skipped safely' );

$plan_rights = bds_content_repurpose_plan( array_merge( $source, array( 'rights_approved' => false ) ), $profile, array( 'facebook_post' ), $repurpose );
bds_test( false === $plan_rights['eligible'] && in_array( 'source_rights_not_approved', $plan_rights['holds'], true ), 'repurposing requires source rights' );

$quality_checks = array(
	'tenant_scope' => true, 'facts_supported' => true, 'rights_complete' => true, 'cost_reserved' => true, 'duplicate_free' => true,
	'brand_match' => true, 'contrast_pass' => true, 'safe_area_pass' => true, 'alt_text_present' => true,
	'format_pass' => true, 'copy_readable' => true, 'platform_adapted' => true, 'fact_guard_pass' => true, 'human_review_ready' => true,
);
$quality = bds_content_quality_decision( $quality_checks );
bds_test( true === $quality['eligible'] && 100 === $quality['score'], 'complete quality evidence passes with score 100' );

$quality_hold = bds_content_quality_decision( array_merge( $quality_checks, array( 'rights_complete' => false ) ) );
bds_test( false === $quality_hold['eligible'] && in_array( 'rights_complete', $quality_hold['holds'], true ), 'critical rights hold overrides numeric quality' );

$quality_low = bds_content_quality_decision( array_merge( $quality_checks, array( 'brand_match' => false, 'contrast_pass' => false, 'safe_area_pass' => false ) ) );
bds_test( false === $quality_low['eligible'] && 65 === $quality_low['score'], 'low noncritical quality score remains ineligible' );

$cost_30 = bds_content_cost_estimate(
	array( 'template_video_render' => 0.5, 'tts_flash' => 750, 'video_planning' => 1, 'video_storage_preview' => 1 ),
	$costs['components']
);
bds_test( true === $cost_30['eligible'] && 227500 === $cost_30['low_microdollars'] && 375000 === $cost_30['reservation_microdollars'], '30-second template video estimate matches versioned cost model' );

$cost_image = bds_content_cost_estimate( array( 'provider_image' => 1 ), $costs['components'] );
bds_test( true === $cost_image['eligible'] && 50000 === $cost_image['low_microdollars'] && 300000 === $cost_image['high_microdollars'], 'provider image uses a range and bounded reservation' );

$cost_unknown = bds_content_cost_estimate( array( 'formwise_workflow' => 1 ), $costs['components'] );
bds_test( false === $cost_unknown['eligible'] && in_array( 'cost_data_incomplete:formwise_workflow', $cost_unknown['holds'], true ), 'unmeasured FormWise cost is held instead of treated as free' );

$cost_inf = bds_content_cost_estimate( array( 'template_video_render' => INF ), $costs['components'] );
bds_test( false === $cost_inf['eligible'], 'non-finite quantity is rejected' );

$cost_overflow = bds_content_cost_estimate( array( 'provider_image' => 10000 ), $costs['components'] );
bds_test( false === $cost_overflow['eligible'] && in_array( 'reservation_overflow', $cost_overflow['holds'], true ), 'excessive aggregate cost fails closed' );

$valid_video = bds_content_video_plan_decision(
	array(
		'target_duration_seconds' => 30,
		'facts_supported' => true,
		'rights_complete' => true,
		'brand_approved' => true,
		'review_required' => true,
		'scenes' => array(
			array( 'duration_seconds' => 10, 'narration' => 'First point.', 'on_screen_text' => 'Start here', 'visual_direction' => 'Brand title card', 'asset_ids' => array( 'asset_1' ) ),
			array( 'duration_seconds' => 20, 'narration' => 'Second point.', 'on_screen_text' => 'What to do next', 'visual_direction' => 'Approved product sequence', 'asset_ids' => array( 'asset_2' ) ),
		),
	)
);
bds_test( true === $valid_video['eligible'] && 30 === $valid_video['duration_seconds'], 'valid video plan passes timing and safety gates' );

$mismatch_video = bds_content_video_plan_decision(
	array(
		'target_duration_seconds' => 30, 'facts_supported' => true, 'rights_complete' => true, 'brand_approved' => true, 'review_required' => true,
		'scenes' => array( array( 'duration_seconds' => 10, 'narration' => '', 'on_screen_text' => '', 'visual_direction' => 'Title', 'asset_ids' => array() ) ),
	)
);
bds_test( false === $mismatch_video['eligible'] && in_array( 'scene_duration_mismatch', $mismatch_video['holds'], true ), 'video timing mismatch is held' );

$invalid_video_asset = bds_content_video_plan_decision(
	array(
		'target_duration_seconds' => 5, 'facts_supported' => true, 'rights_complete' => true, 'brand_approved' => true, 'review_required' => true,
		'scenes' => array( array( 'duration_seconds' => 5, 'narration' => '', 'on_screen_text' => '', 'visual_direction' => 'Title', 'asset_ids' => array( '' ) ) ),
	)
);
bds_test( false === $invalid_video_asset['eligible'] && in_array( 'invalid_scene_asset', $invalid_video_asset['holds'], true ), 'invalid scene asset reference is held' );

$retry = bds_content_recovery_decision( 'provider_timeout', 1, true );
bds_test( 'retry' === $retry['action'] && 2 === $retry['attempt'] && false === $retry['release_reservation'], 'transient provider failure retries with the same reservation' );

$terminal = bds_content_recovery_decision( 'rights_failed', 1, true );
bds_test( 'fail' === $terminal['action'] && true === $terminal['release_reservation'], 'terminal rights failure releases reservation' );

$unknown = bds_content_recovery_decision( 'unexpected_provider_reply', 1, true );
bds_test( 'hold' === $unknown['action'] && false === $unknown['release_reservation'], 'unknown provider failure holds for review' );

echo "\nTests: {$tests}; failures: {$failures}\n";
exit( $failures > 0 ? 1 : 0 );
