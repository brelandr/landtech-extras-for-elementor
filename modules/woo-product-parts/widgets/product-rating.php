<?php
/**
 * WooCommerce product rating widget.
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
 * Displays the current product rating.
 */
class Product_Rating extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-rating';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Rating', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-star';
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_rating_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_alignment_control( '{{WRAPPER}} .ltxe-product-rating' );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'rating_typography',
				'selector' => '{{WRAPPER}} .ltxe-product-rating .woocommerce-review-link',
			)
		);

		$this->add_control(
			'rating_text_color',
			array(
				'label'     => __( 'Review Link Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-rating .woocommerce-review-link' => 'color: {{VALUE}};',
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

		if ( ! function_exists( 'woocommerce_template_single_rating' ) ) {
			return;
		}

		echo '<div class="ltxe-product-rating ltxe-product-part">';
		woocommerce_template_single_rating();
		echo '</div>';
	}
}
