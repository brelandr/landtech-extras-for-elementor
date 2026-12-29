<?php
/**
 * WooCommerce product-type display condition.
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
 * Match the current product type.
 */
class WooProductType extends Condition {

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
		return 'woo_product_type';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Type', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_value_control() {
		return array(
			'type'    => Controls_Manager::SELECT,
			'default' => 'simple',
			'options' => array(
				'simple'   => __( 'Simple', 'landtech-extras-for-elementor' ),
				'variable' => __( 'Variable', 'landtech-extras-for-elementor' ),
				'grouped'  => __( 'Grouped', 'landtech-extras-for-elementor' ),
				'external' => __( 'External', 'landtech-extras-for-elementor' ),
			),
		);
	}

	/**
	 * @inheritDoc
	 */
	public function check( $operator, $value, $name = null ) {
		unset( $name );

		$product = class_exists( Product_Context::class ) ? Product_Context::get_product() : null;

		if ( ! $product ) {
			return false;
		}

		return (bool) $this->compare( $product->get_type(), (string) $value, $operator );
	}
}
