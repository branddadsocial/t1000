<?php
/**
 * Plugin Name: BrandDad Directory Featured Placement Repair
 * Description: Keeps the existing featured-business lanes inside the page, immediately before the Directory footer.
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BDS_DIRECTORY_FEATURED_PLACEMENT_VERSION' ) ) {
	return;
}

define( 'BDS_DIRECTORY_FEATURED_PLACEMENT_VERSION', '1.0.0' );

/**
 * Limit this presentation-only repair to the two exact Directory hosts.
 */
function bds_directory_featured_placement_is_directory(): bool {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) ) : '';
	$host = preg_replace( '/:\d+$/', '', $host );
	return in_array( $host, array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

/**
 * Move, rather than clone, the existing featured lanes. The featured plugin
 * remains authoritative for inventory, rotation, copy, and payment state.
 */
function bds_directory_featured_placement_repair(): void {
	if ( ! bds_directory_featured_placement_is_directory() || is_admin() || ! is_front_page() ) {
		return;
	}
	?>
	<script id="bds-directory-featured-placement" data-bds-featured-placement="1.0.0">
	(function(){
		'use strict';
		function placeFeaturedLanes(){
			var lanes=document.getElementById('bds-featured-lanes');
			var footer=document.querySelector('footer[aria-label="BrandDad Directory footer"]');
			if(!lanes||!footer||!footer.parentNode){return;}
			if(lanes.nextElementSibling!==footer){footer.parentNode.insertBefore(lanes,footer);}
			lanes.setAttribute('data-bds-placement','before-footer');
		}
		if(document.readyState==='loading'){
			document.addEventListener('DOMContentLoaded',placeFeaturedLanes,{once:true});
		}else{
			placeFeaturedLanes();
		}
		window.setTimeout(placeFeaturedLanes,250);
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_directory_featured_placement_repair', 9999 );
