<?php
/**
 * Global link helper.
 *
 * This file has no namespace on purpose. Widget classes live under
 * LandTechExtras\Modules\... and call landtech_extras_safe_href() unqualified.
 * PHP then looks in that namespace and falls back only to the global function.
 * A copy defined inside namespace LandTechExtras is not found and fatals the page.
 *
 * @package LandTechExtras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'landtech_extras_safe_href' ) ) {
	/**
	 * Link URL safe to store in an Elementor render attribute.
	 *
	 * Elementor escapes that attribute with esc_attr(), which keeps a javascript: URL.
	 * Decode entities and let esc_url_raw() drop script schemes, including ones that hide
	 * whitespace inside the scheme. The returned value is not HTML-encoded, so Elementor
	 * can escape it once.
	 *
	 * @param mixed $url Raw link value.
	 * @return string
	 */
	function landtech_extras_safe_href( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}

		$url = html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return esc_url_raw( $url );
	}
}
