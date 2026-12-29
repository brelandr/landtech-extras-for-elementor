<?php
/**
 * WooCommerce product title widget.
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
 * Displays the current product title.
 */
class Product_Title extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-product-title';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Title', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-heading';
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_title',
			array(
				'label' => __( 'Product Title', 'landtech-extras-for-elementor' ),
			)
		);

		$this->ltxe_add_heading_tag_control( 'title_tag', 'h1' );

		$this->add_control(
			'link_to_product',
			array(
				'label'        => __( 'Link to product', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_title_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_alignment_control( '{{WRAPPER}} .ltxe-product-title' );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .ltxe-product-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-title, {{WRAPPER}} .ltxe-product-title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_hover_color',
			array(
				'label'     => __( 'Link Hover Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-product-title a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * @inheritDoc
	 */
	protected function render_product( $product ) {
		$settings = $this->get_settings_for_display();
		$tag      = $this->ltxe_sanitize_heading_tag( isset( $settings['title_tag'] ) ? $settings['title_tag'] : 'h1' );
		$name     = get_the_title( $product->get_id() );
		$name     = '' !== $name ? $name : $product->get_name();
		$link     = isset( $settings['link_to_product'] ) && 'yes' === $settings['link_to_product'] ? get_permalink( $product->get_id() ) : '';

		printf( '<%1$s class="ltxe-product-title product_title entry-title">', tag_escape( $tag ) );

		if ( $link ) {
			echo '<a href="' . esc_url( $link ) . '" rel="bookmark">';
		}

		echo esc_html( $name );

		if ( $link ) {
			echo '</a>';
		}

		printf( '</%1$s>', tag_escape( $tag ) );
	}
}
