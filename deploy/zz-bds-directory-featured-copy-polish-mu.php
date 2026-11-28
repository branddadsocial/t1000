<?php
/**
 * Plugin Name: BrandDad Directory Featured Copy Polish
 * Description: Replaces internal fulfillment wording in empty Featured lanes with clear customer-facing copy.
 * Version: 0.1.0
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
