<?php
/**
 * Plugin Name: BrandDad Directory Mobile Navigation Guard
 * Description: Keeps the complete Directory navigation reachable when the language switch is present on narrow screens.
 * Version: 0.1.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print a final, narrow-screen layout guard without replacing the shared header.
 */
function bds_directory_mobile_nav_guard_css() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( 'directory.branddad.social' !== $host ) {
		return;
	}
	?>
	<style id="bds-directory-mobile-nav-guard-css" data-version="0.1.1">
		@media (max-width: 520px) {
			body .bdd-header .bdd-header__inner {
				width: 100% !important;
				max-width: 100% !important;
				padding-inline: 10px !important;
				gap: 6px !important;
				box-sizing: border-box !important;
			}

			body .bdd-header .bdd-brand {
				flex: 0 0 44px !important;
				width: 44px !important;
				min-width: 44px !important;
				max-width: 44px !important;
				overflow: hidden !important;
			}

			body .bdd-header .bdd-brand__name {
				display: none !important;
			}

			body .bdd-header .bdd-header__actions {
				display: flex !important;
				flex: 1 1 auto !important;
				min-width: 0 !important;
				gap: 6px !important;
				justify-content: flex-end !important;
				align-items: center !important;
			}

			body .bdd-header .bdd-icon-link {
				flex: 0 0 38px !important;
				width: 38px !important;
				min-width: 38px !important;
			}

			body .bdd-header .bdd-add-menu {
				display: none !important;
			}

			body .bdd-header #bds-lang-switch {
				display: flex !important;
				flex: 0 0 auto !important;
				min-width: 0 !important;
			}

			body .bdd-header #bds-lang-switch button {
				width: 34px !important;
				min-width: 34px !important;
				padding-inline: 0 !important;
			}

			body .bdd-header .bdd-mobile-menu {
				flex: 0 0 40px !important;
				width: 40px !important;
				min-width: 40px !important;
				margin: 0 !important;
			}

			body .bdd-header .bdd-mobile-menu > summary {
				width: 40px !important;
				min-width: 40px !important;
				box-sizing: border-box !important;
			}
		}
	</style>
	<?php
}
add_action( 'wp_head', 'bds_directory_mobile_nav_guard_css', 1000 );
