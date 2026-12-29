<?php
/**
 * WooCommerce product price widget.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays the current product price.
 */
class Product_Price extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-price';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Price', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-price-list';
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_price_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_alignment_control( '{{WRAPPER}} .ltxe-product-price' );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'selector' => '{{WRAPPER}} .ltxe-product-price .price',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-price .price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sale_price_color',
			array(
				'label'     => __( 'Sale Price Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-price .price ins' => 'color: {{VALUE}};',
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

		if ( ! function_exists( 'woocommerce_template_single_price' ) ) {
			return;
		}

		echo '<div class="ltxe-product-price ltxe-product-part">';
		woocommerce_template_single_price();
		echo '</div>';
	}
}
