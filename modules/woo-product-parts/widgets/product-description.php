<?php
/**
 * WooCommerce full product description widget.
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
 * Displays the current product's full description.
 */
class Product_Description extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-description';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Description', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-text-area';
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_description_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_alignment_control( '{{WRAPPER}} .ltxe-product-description' );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'description_typography',
				'selector' => '{{WRAPPER}} .ltxe-product-description',
			)
		);

		$this->add_control(
			'description_color',
			array(
				'label'     => __( 'Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-description' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * @inheritDoc
	 */
	protected function render_product( $product ) {
		$description = $product->get_description();

		if ( '' === trim( $description ) ) {
			return;
		}

		echo '<div class="ltxe-product-description ltxe-product-part">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core content pipeline; description is saved by users with edit_product.
		echo apply_filters( 'the_content', $description );
		echo '</div>';
	}
}
