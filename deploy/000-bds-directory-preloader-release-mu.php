<?php
/**
 * Plugin Name: BrandDad Directory Preloader Release
 * Description: Prevents the Directorist theme preloader from hiding usable pages when a third-party resource delays the window load event.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_DIRECTORY_PRELOADER_RELEASE_VERSION', '0.1.0' );

/**
 * Keep this narrowly bound to the canonical Directory frontend.
 */
function bds_directory_preloader_release_allowed(): bool {
	if ( is_admin() ) {
		return false;
	}

	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return in_array( $host, array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

/**
 * Make the release transition immediate and non-interactive once JavaScript marks it.
 */
function bds_directory_preloader_release_style(): void {
	if ( ! bds_directory_preloader_release_allowed() ) {
		return;
	}

	echo '<style id="bds-directory-preloader-release-style">#theme-preloader.bds-preloader-release{opacity:0!important;visibility:hidden!important;pointer-events:none!important;transition:opacity .18s ease!important}</style>';
}
add_action( 'wp_head', 'bds_directory_preloader_release_style', PHP_INT_MAX );

/**
 * Release on the normal load event, shortly after DOM readiness, or at a bounded
 * final fallback. The page content is already parsed before any fallback runs.
 */
function bds_directory_preloader_release_script(): void {
	if ( ! bds_directory_preloader_release_allowed() ) {
		return;
	}
	?>
	<script id="bds-directory-preloader-release-script">
	(function(){
		'use strict';
		var released=false;
		function releasePreloader(){
			if(released)return;
			var preloader=document.getElementById('theme-preloader');
			if(!preloader){released=true;return;}
			released=true;
			preloader.setAttribute('aria-hidden','true');
			preloader.classList.add('bds-preloader-release');
			window.setTimeout(function(){
				preloader.hidden=true;
				preloader.style.display='none';
			},220);
		}
		if(document.readyState==='loading'){
			document.addEventListener('DOMContentLoaded',function(){window.setTimeout(releasePreloader,900);},{once:true});
		}else{
			window.setTimeout(releasePreloader,900);
		}
		window.addEventListener('load',releasePreloader,{once:true});
		window.setTimeout(releasePreloader,3500);
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_directory_preloader_release_script', PHP_INT_MAX );
