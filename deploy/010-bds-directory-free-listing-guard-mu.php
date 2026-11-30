<?php
/**
 * Plugin Name: BrandDad Directory Free Listing Guard
 * Description: Retires the obsolete new-customer Activation purchase path while preserving historical entitlements.
 * Version: 0.1.0
 * Author: BrandDad Directory
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_DIRECTORY_FREE_LISTING_GUARD_VERSION', '0.1.0' );

function bds_directory_free_listing_guard_is_host() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return in_array( $host, array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

function bds_directory_free_listing_guard_is_retired_request() {
	if ( ! bds_directory_free_listing_guard_is_host() || is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}

	$method = strtoupper( sanitize_text_field( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) );
	if ( ! in_array( $method, array( 'GET', 'POST' ), true ) ) {
		return false;
	}

	$request_uri = wp_unslash( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) );
	$path        = untrailingslashit( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) );
	$tier_source = isset( $_GET['tier'] ) && is_scalar( $_GET['tier'] ) ? $_GET['tier'] : ( isset( $_POST['tier'] ) && is_scalar( $_POST['tier'] ) ? $_POST['tier'] : '' );
	$tier        = sanitize_key( wp_unslash( (string) $tier_source ) );

	return '/membership-checkout' === $path && 'activation' === $tier;
}

function bds_directory_free_listing_guard_redirect() {
	if ( ! bds_directory_free_listing_guard_is_retired_request() ) {
		return;
	}

	$status = 'POST' === strtoupper( sanitize_text_field( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) ) ? 303 : 302;
	wp_safe_redirect( home_url( '/add-listing/' ), $status, 'BrandDad Directory Free Listing Guard' );
	exit;
}
add_action( 'template_redirect', 'bds_directory_free_listing_guard_redirect', 1 );

function bds_directory_free_listing_guard_should_polish() {
	if ( ! bds_directory_free_listing_guard_is_host() || is_admin() ) {
		return false;
	}

	return is_page( array( 'select-your-plan', 'featured-advertising' ) );
}

function bds_directory_free_listing_guard_polish() {
	if ( ! bds_directory_free_listing_guard_should_polish() ) {
		return;
	}

	$free_url = home_url( '/add-listing/' );
	?>
	<script id="bds-directory-free-listing-guard">
	(function () {
		"use strict";
		var freeUrl = <?php echo wp_json_encode( esc_url_raw( $free_url ) ); ?>;
		function text(node) { return ((node && node.textContent) || "").replace(/\s+/g, " ").trim(); }
		function retireLink(link) {
			if (!link) return;
			var href = link.getAttribute("href") || "";
			if (href.indexOf("/membership-checkout/") !== -1 && /(?:\?|&)tier=activation(?:&|$)/.test(href)) {
				link.setAttribute("href", freeUrl);
				link.textContent = "List my business free";
			}
		}
		function apply() {
			document.querySelectorAll("a[href]").forEach(retireLink);
			document.querySelectorAll("article.bdd-experience").forEach(function (card) {
				var heading = card.querySelector("h3");
				if (!/^activation$/i.test(text(heading))) return;
				var eyebrow = card.querySelector(".bdd-eyebrow");
				var body = card.querySelector("p:not(.bdd-eyebrow)");
				if (eyebrow) eyebrow.textContent = "Basic listing";
				if (heading) heading.textContent = "Free listing";
				if (body) body.textContent = "Create one basic business listing free. We review it before it goes live.";
				card.querySelectorAll("a[href]").forEach(retireLink);
			});
			document.querySelectorAll("article.bds-mt-plan").forEach(function (card) {
				if (/^older activation plan$/i.test(text(card.querySelector("h3")))) card.remove();
			});
			document.querySelectorAll("table.bds-mt-compare__table").forEach(function (table) {
				var headers = Array.prototype.slice.call(table.querySelectorAll("thead th"));
				var index = headers.findIndex(function (cell) { return /^activation(?:\s|$)/i.test(text(cell)); });
				if (index < 0) return;
				table.querySelectorAll("tr").forEach(function (row) {
					var cells = row.children;
					if (cells && cells[index]) cells[index].remove();
				});
			});
		}
		if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", apply, { once: true });
		else apply();
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_directory_free_listing_guard_polish', PHP_INT_MAX );
