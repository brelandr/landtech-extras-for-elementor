<?php
/**
 * WooCommerce product-state display condition.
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
 * Match a state of the current product.
 */
class WooProductState extends Condition {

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
		return 'woo_product_state';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product State', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_value_control() {
		return array(
			'type'    => Controls_Manager::SELECT,
			'default' => 'on_sale',
			'options' => array(
				'on_sale'      => __( 'On sale', 'landtech-extras-for-elementor' ),
				'featured'     => __( 'Featured', 'landtech-extras-for-elementor' ),
				'in_stock'     => __( 'In stock', 'landtech-extras-for-elementor' ),
				'out_of_stock' => __( 'Out of stock', 'landtech-extras-for-elementor' ),
				'purchasable'  => __( 'Purchasable', 'landtech-extras-for-elementor' ),
				'virtual'      => __( 'Virtual', 'landtech-extras-for-elementor' ),
				'downloadable' => __( 'Downloadable', 'landtech-extras-for-elementor' ),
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

		switch ( $value ) {
			case 'on_sale':
				$matches = $product->is_on_sale();
				break;
			case 'featured':
				$matches = $product->is_featured();
				break;
			case 'in_stock':
				$matches = $product->is_in_stock();
				break;
			case 'out_of_stock':
				$matches = ! $product->is_in_stock();
				break;
			case 'purchasable':
				$matches = $product->is_purchasable();
				break;
			case 'virtual':
				$matches = $product->is_virtual();
				break;
			case 'downloadable':
				$matches = $product->is_downloadable();
				break;
			default:
				return false;
		}

		return (bool) $this->compare( (bool) $matches, true, $operator );
	}
}
