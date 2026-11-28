<?php
/**
 * Plugin Name: BrandDad Social Anchor Integrity
 * Description: Repairs missing skip-link targets and maps retired homepage fragments to current visible sections.
 * Version: 0.1.1
 */

defined( 'ABSPATH' ) || exit;

function bds_social_home_anchor_integrity() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( 'branddad.social' !== $host ) {
		return;
	}
	$is_front = is_front_page();
	?>
	<script id="bds-social-anchor-integrity" data-version="0.1.1">
	(function(){
		if(!document.getElementById('content')&&document.getElementById('main')){
			var skipLinks=document.querySelectorAll('a.skip-link[href="#content"]');
			for(var s=0;s<skipLinks.length;s++)skipLinks[s].setAttribute('href','#main');
		}
		if(!<?php echo $is_front ? 'true' : 'false'; ?>)return;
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
