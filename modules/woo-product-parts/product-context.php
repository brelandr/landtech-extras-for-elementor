<?php
/**
 * WooCommerce product context helpers for the free product parts.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This helper must read and set WooCommerce's documented global product/post context.

/**
 * Resolve and temporarily establish the current product context.
 */
final class Product_Context {

	/**
	 * Get the product for the current single-product template.
	 *
	 * @return \WC_Product|null
	 */
	public static function get_product() {
		global $product;

		if ( $product instanceof \WC_Product ) {
			return $product;
		}

		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$post_id = get_the_ID();

		if ( ! $post_id || ! in_array( get_post_type( $post_id ), array( 'product', 'product_variation' ), true ) ) {
			return null;
		}

		$candidate = wc_get_product( $post_id );

		return $candidate instanceof \WC_Product ? $candidate : null;
	}

	/**
	 * Run a callback while the global product, post, and loop content point at a product.
	 *
	 * WooCommerce's own template functions rely on these globals. Elementor theme
	 * builder previews do not always leave them in the same state as a normal
	 * single-product query. The loop content globals must be switched too, or
	 * the_content() keeps returning the surrounding page.
	 *
	 * @param \WC_Product $target_product Product for the callback.
	 * @param callable    $callback       Callback to run.
	 * @return mixed
	 */
	public static function with_product( \WC_Product $target_product, $callback ) {
		global $product, $post;

		$previous_product = isset( $product ) ? $product : null;
		$previous_post    = isset( $post ) ? $post : null;

		$product      = $target_product;
		$product_post = get_post( $target_product->get_id() );

		if ( $product_post instanceof \WP_Post ) {
			$post = $product_post;
			// the_content() reads the loop $pages globals, not only $post.
			// Demo pages leave those globals on the page, so the Description tab
			// would otherwise print the page instead of the product.
			setup_postdata( $product_post );
		}

		try {
			return call_user_func( $callback );
		} finally {
			$product = $previous_product;
			$post    = $previous_post;

			if ( $previous_post instanceof \WP_Post ) {
				setup_postdata( $previous_post );
			} else {
				wp_reset_postdata();
			}
		}
	}
}

// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
