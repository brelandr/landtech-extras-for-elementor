<?php
/**
 * WooCommerce product image widget.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts\Widgets;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays the native WooCommerce product image gallery.
 */
class Product_Image extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-image';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Image', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-image';
	}

	/**
	 * WooCommerce keeps the gallery hidden until its single-product script runs.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'wc-single-product', 'zoom', 'flexslider', 'photoswipe-ui-default' );
	}

	/**
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'photoswipe-default-skin', 'landtech-extras-woo-product-parts' );
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_image',
			array(
				'label' => __( 'Product Image', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'show_sale_flash',
			array(
				'label'        => __( 'Show sale flash', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_image_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_border_radius',
			array(
				'label'      => __( 'Border Radius', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .woocommerce-product-gallery__image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * @inheritDoc
	 */
	protected function render_product( $product ) {
		unset( $product );
		$settings = $this->get_settings_for_display();

		if ( ! function_exists( 'woocommerce_show_product_images' ) ) {
			return;
		}

		echo '<div class="ltxe-product-image ltxe-product-part woocommerce">';

		if ( ! isset( $settings['show_sale_flash'] ) || 'yes' === $settings['show_sale_flash'] ) {
			if ( function_exists( 'woocommerce_show_product_sale_flash' ) ) {
				woocommerce_show_product_sale_flash();
			}
		}

		woocommerce_show_product_images();
		echo '</div>';
	}
}
