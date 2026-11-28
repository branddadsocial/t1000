<?php
/**
 * Plugin Name: BrandDad Social Homepage Anchor Integrity
 * Description: Maps retired homepage fragments to the current visible sections.
 * Version: 0.1.0
 */

defined( 'ABSPATH' ) || exit;

function bds_social_home_anchor_integrity() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( 'branddad.social' !== $host || ! is_front_page() ) {
		return;
	}
	?>
	<script id="bds-social-home-anchor-integrity" data-version="0.1.0">
	(function(){
		var replacements={
			'#branddad-ai-solutions':'#branddad-ai-plans',
			'#branddad-specialty-services':'#branddad-ai-help'
		};
		Object.keys(replacements).forEach(function(from){
			var target=replacements[from];
			if(!document.querySelector(target))return;
			var links=document.querySelectorAll('a[href$="'+from+'"]');
			for(var i=0;i<links.length;i++)links[i].setAttribute('href',target);
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_social_home_anchor_integrity', PHP_INT_MAX );
