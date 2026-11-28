<?php
/**
 * Plugin Name: BrandDad Shop Specialty Card Integrity
 * Description: Prevents three human specialty cards from linking to unrelated low-cost AI products.
 * Version: 0.1.1
 */

defined( 'ABSPATH' ) || exit;

function bds_shop_specialty_card_integrity() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( 'branddad.social' !== $host || is_admin() ) {
		return;
	}

	// Keep this URL clean. The existing referral layer appends the Partnero ref.
	$contact = home_url( '/contact-us/' );
	?>
	<script id="bds-shop-specialty-card-integrity" data-version="0.1.1">
	(function(){
		var ids=['49750','50083','49746'];
		var contact=<?php echo wp_json_encode( esc_url( $contact ) ); ?>;
		for(var i=0;i<ids.length;i++){
			var cards=document.querySelectorAll('li.product.post-'+ids[i]);
			for(var c=0;c<cards.length;c++){
				var links=cards[c].querySelectorAll('a');
				for(var a=0;a<links.length;a++){
					links[a].setAttribute('href',contact);
					if(links[a].classList.contains('button')){
						links[a].textContent='Ask about this service';
						links[a].setAttribute('aria-label','Ask about this service');
					}
				}
				cards[c].setAttribute('data-bds-specialty-path','inquiry');
			}
		}
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_shop_specialty_card_integrity', PHP_INT_MAX );
