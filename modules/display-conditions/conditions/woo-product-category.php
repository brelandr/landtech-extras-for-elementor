<?php
/**
 * WooCommerce product-category display condition.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\DisplayConditions\Conditions;

use Elementor\Controls_Manager;
use LandTechExtras\Base\Condition;
use LandTechExtras\Modules\WooProductParts\Product_Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Match any selected product category.
 */
class WooProductCategory extends Condition {

	/**
	 * @inheritDoc
	 */
	public static function is_supported() {
		return class_exists( '\WooCommerce', false ) && function_exists( 'wc_get_product' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_group() {
		return 'woocommerce';
	}

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'woo_product_category';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Category', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_value_control() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 500,
			)
		);

		$options = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ (string) $term->term_id ] = $term->name;
			}
		}

		return array(
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => $options,
			'label_block' => true,
			'description' => __( 'Show when the product belongs to any selected category.', 'landtech-extras-for-elementor' ),
		);
	}

	/**
	 * @inheritDoc
	 */
	public function check( $operator, $value, $name = null ) {
		unset( $name );

		$product = class_exists( Product_Context::class ) ? Product_Context::get_product() : null;
		$selected = array_values( array_filter( array_map( 'absint', (array) $value ) ) );

		if ( ! $product ) {
			return false;
		}

		// An empty selection means "any category", matching the other term conditions.
		if ( empty( $selected ) ) {
			return true;
		}

		$product_id = $product->get_id();

		if ( $product->is_type( 'variation' ) && $product->get_parent_id() ) {
			$product_id = $product->get_parent_id();
		}

		$terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );

		if ( is_wp_error( $terms ) ) {
			return false;
		}

		$matches = ! empty( array_intersect( $selected, array_map( 'absint', (array) $terms ) ) );

		return (bool) $this->compare( $matches, true, $operator );
	}
}
