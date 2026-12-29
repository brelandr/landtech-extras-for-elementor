<?php
/**
 * WooCommerce product short description widget.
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
 * Displays the current product short description.
 */
class Product_Short_Description extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-short-description';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Short Description', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-text';
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_short_description_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_alignment_control( '{{WRAPPER}} .ltxe-product-short-description' );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'short_description_typography',
				'selector' => '{{WRAPPER}} .ltxe-product-short-description',
			)
		);

		$this->add_control(
			'short_description_color',
			array(
				'label'     => __( 'Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-short-description' => 'color: {{VALUE}};',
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

		if ( ! function_exists( 'woocommerce_template_single_excerpt' ) ) {
			return;
		}

		echo '<div class="ltxe-product-short-description ltxe-product-part">';
		woocommerce_template_single_excerpt();
		echo '</div>';
	}
}
