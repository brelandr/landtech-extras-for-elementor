<?php
/**
 * WooCommerce single-product parts module.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts;

use LandTechExtras\Base\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free single-product building parts.
 *
 * @since 3.0.18
 */
class Module extends Module_Base {

	/**
	 * @inheritDoc
	 */
	public static function is_supported() {
		return class_exists( '\WooCommerce', false ) && function_exists( 'wc_get_product' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'woo-product-parts';
	}

	/**
	 * @inheritDoc
	 */
	public function get_widgets() {
		if ( ! self::is_supported() ) {
			return array();
		}

		return array(
			'Product_Title',
			'Product_Price',
			'Product_Rating',
			'Product_Image',
			'Product_Short_Description',
			'Product_Description',
			'Product_Add_To_Cart',
			'Product_Tabs',
		);
	}
}
