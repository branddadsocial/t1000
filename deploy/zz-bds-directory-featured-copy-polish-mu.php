<?php
/**
 * Plugin Name: BrandDad Directory Featured Copy Polish
 * Description: Replaces internal fulfillment wording in empty Featured lanes with clear customer-facing copy.
 * Version: 0.1.1
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keep the protected Featured implementation intact while polishing two exact strings.
 *
 * @param string $translated Translated text.
 * @param string $text       Original text.
 * @param string $domain     Text domain.
 * @return string
 */
function bds_directory_featured_polish_text( $translated, $text, $domain ) {
	if ( 'branddad' !== $domain ) {
		return $translated;
	}

	if ( 'No featured businesses are showing here yet.' === $text ) {
		return 'Want your business to stand out here?';
	}

	if ( '%1$s is $%2$s per month after the listing is claimed. Request a placement — checkout opens only when that product is already for sale.' === $text ) {
		return 'Claim your listing, then request %1$s for $%2$s per month. We will confirm availability before payment.';
	}

	return $translated;
}
add_filter( 'gettext', 'bds_directory_featured_polish_text', 20, 3 );

/**
 * Runtime fallback for hosts that serve a cached Featured-lane fragment.
 *
 * The replacement is deliberately limited to the two empty Featured lanes and
 * preserves the live placement name and monthly price.
 */
function bds_directory_featured_polish_fallback() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( 'directory.branddad.social' !== $host || is_admin() ) {
		return;
	}
	?>
	<script id="bds-directory-featured-copy-polish" data-version="0.1.1">
	(function(){
		var root=document.querySelector('.bds-featured-lanes');
		if(!root)return;
		var nodes=root.querySelectorAll('p');
		var detail=/^(.+?) is \$([0-9,.]+) per month after the listing is claimed\. Request a placement — checkout opens only when that product is already for sale\.$/;
		for(var i=0;i<nodes.length;i++){
			var text=(nodes[i].textContent||'').trim();
			if(text==='No featured businesses are showing here yet.'){
				nodes[i].textContent='Want your business to stand out here?';
				continue;
			}
			var match=text.match(detail);
			if(match){
				nodes[i].textContent='Claim your listing, then request '+match[1]+' for $'+match[2]+' per month. We will confirm availability before payment.';
			}
		}
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_directory_featured_polish_fallback', PHP_INT_MAX );
