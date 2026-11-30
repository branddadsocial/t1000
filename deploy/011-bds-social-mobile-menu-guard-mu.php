<?php
/**
 * Plugin Name: BrandDad Social Mobile Menu Guard
 * Description: Keeps the existing protected Social navigation compact until its native mobile menu is opened.
 * Version: 0.1.0
 * Author: BrandDad Social
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restrict this presentation repair to the owned Social hosts.
 *
 * @return bool
 */
function bds_social_mobile_menu_guard_is_social() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

	return in_array( $host, array( 'branddad.social', 'www.branddad.social' ), true );
}

/**
 * Restore native details/summary visibility at mobile breakpoints.
 *
 * The existing nav module owns the links and destinations. This guard changes
 * only the closed/open presentation and intentionally does not rebuild menus.
 */
function bds_social_mobile_menu_guard_css() {
	if ( ! bds_social_mobile_menu_guard_is_social() ) {
		return;
	}
	?>
	<style id="bds-social-mobile-menu-guard-css" data-version="0.1.0">
		@media (max-width: 960px) {
			#bds-nav-fix-bar .bds-nav-fix-mobile:not([open]) > div {
				display: none !important;
			}

			#bds-nav-fix-bar .bds-nav-fix-mobile[open] > div {
				display: flex !important;
				position: absolute !important;
				top: calc(100% + .55rem) !important;
				right: 0 !important;
				z-index: 10010 !important;
				width: min(18rem, calc(100vw - 2rem)) !important;
				max-height: calc(100dvh - 5rem) !important;
				overflow-y: auto !important;
				flex-direction: column !important;
				align-items: stretch !important;
				gap: 0 !important;
				padding: .5rem !important;
				border: 1px solid rgba(20, 36, 56, .16) !important;
				border-radius: .9rem !important;
				background: #fff !important;
				box-shadow: 0 18px 46px rgba(20, 36, 56, .2) !important;
			}

			#bds-nav-fix-bar .bds-nav-fix-mobile[open] > div > a {
				display: block !important;
				width: 100% !important;
				min-height: 44px !important;
				padding: .75rem .85rem !important;
				border-radius: .65rem !important;
				color: #142438 !important;
				background: transparent !important;
				line-height: 1.25 !important;
				text-align: left !important;
			}

			#bds-nav-fix-bar .bds-nav-fix-mobile[open] > div > a:hover,
			#bds-nav-fix-bar .bds-nav-fix-mobile[open] > div > a:focus-visible {
				background: #eef5ff !important;
				outline: 2px solid #1478ff !important;
				outline-offset: -2px !important;
			}
		}
	</style>
	<?php
}
add_action( 'wp_head', 'bds_social_mobile_menu_guard_css', 1000 );

