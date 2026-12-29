<?php
/**
 * Shared base for WooCommerce single-product part widgets.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts\Widgets;

use Elementor\Controls_Manager;
use LandTechExtras\Base\Extras_Widget;
use LandTechExtras\Modules\WooProductParts\Product_Context;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class for the free product-page parts.
 */
abstract class Product_Part_Base extends Extras_Widget {

	/**
	 * @inheritDoc
	 */
	public function get_style_depends() {
		return array( 'landtech-extras-woo-product-parts' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'woo', 'product', 'single product' );
	}

	/**
	 * @inheritDoc
	 */
	protected function render() {
		$product = Product_Context::get_product();

		if ( ! $product ) {
			if ( $this->_is_edit_mode ) {
				echo '<div class="ltxe-product-part-empty">';
				echo esc_html__( 'Place this widget on a single product template.', 'landtech-extras-for-elementor' );
				echo '</div>';
			}
			return;
		}

		Product_Context::with_product(
			$product,
			function () use ( $product ) {
				$this->render_product( $product );
			}
		);
	}

	/**
	 * Render the widget while the product context is established.
	 *
	 * @param \WC_Product $product Current product.
	 * @return void
	 */
	abstract protected function render_product( $product );

	/**
	 * Register a responsive text alignment control.
	 *
	 * @param string $selector   CSS selector, with {{WRAPPER}} placeholders.
	 * @param string $control_id Control ID.
	 * @return void
	 */
	protected function add_alignment_control( $selector, $control_id = 'alignment' ) {
		$this->add_responsive_control(
			$control_id,
			array(
				'label'     => __( 'Alignment', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'landtech-extras-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'landtech-extras-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'landtech-extras-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'left',
				'selectors' => array(
					$selector => 'text-align: {{VALUE}};',
				),
			)
		);
	}
}
