<?php
/**
 * WooCommerce product tabs widget.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Modules\WooProductParts\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configurable native WooCommerce product tabs.
 *
 * Keeps the native tab callbacks and filters so WooCommerce extensions that add
 * product tabs continue to work.
 */
class Product_Tabs extends Product_Part_Base {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ee-woo-product-tabs';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Product Tabs', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-tabs';
	}

	/**
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'landtech-extras-tabs' );
	}

	/**
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'landtech-extras-tabs', 'landtech-extras-woo-product-parts' );
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_product_tabs',
			array(
				'label' => __( 'Product Tabs', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'description_heading',
			array(
				'label' => __( 'Description tab', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'show_description',
			array(
				'label'        => __( 'Show Description', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'description_label',
			array(
				'label'       => __( 'Label', 'landtech-extras-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Description', 'landtech-extras-for-elementor' ),
				'condition'   => array( 'show_description' => 'yes' ),
			)
		);

		$this->add_control(
			'description_icon',
			array(
				'label'     => __( 'Icon', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'show_description' => 'yes' ),
			)
		);

		$this->add_control(
			'additional_information_heading',
			array(
				'label' => __( 'Additional information tab', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'show_additional_information',
			array(
				'label'        => __( 'Show Additional Information', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'additional_information_label',
			array(
				'label'       => __( 'Label', 'landtech-extras-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Additional information', 'landtech-extras-for-elementor' ),
				'condition'   => array( 'show_additional_information' => 'yes' ),
			)
		);

		$this->add_control(
			'additional_information_icon',
			array(
				'label'     => __( 'Icon', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'show_additional_information' => 'yes' ),
			)
		);

		$this->add_control(
			'reviews_heading',
			array(
				'label' => __( 'Reviews tab', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'show_reviews',
			array(
				'label'        => __( 'Show Reviews', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'reviews_label',
			array(
				'label'       => __( 'Label', 'landtech-extras-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Reviews', 'landtech-extras-for-elementor' ),
				'condition'   => array( 'show_reviews' => 'yes' ),
			)
		);

		$this->add_control(
			'reviews_icon',
			array(
				'label'     => __( 'Icon', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'show_reviews' => 'yes' ),
			)
		);

		$this->add_control(
			'show_other_tabs',
			array(
				'label'        => __( 'Show tabs added by other plugins', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Preserve extra tabs added through WooCommerce product-tab filters. Leave on unless you deliberately want only the three native tabs.', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'show_tab_headings',
			array(
				'label'        => __( 'Show content headings', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Show WooCommerce’s own Description and Additional information headings inside the panels. Off avoids repeating the tab label.', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'default_tab',
			array(
				'label'   => __( 'Default tab', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'first',
				'options' => array(
					'first'                  => __( 'First available tab', 'landtech-extras-for-elementor' ),
					'description'            => __( 'Description', 'landtech-extras-for-elementor' ),
					'additional_information' => __( 'Additional information', 'landtech-extras-for-elementor' ),
					'reviews'                => __( 'Reviews', 'landtech-extras-for-elementor' ),
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_product_tabs_layout',
			array(
				'label' => __( 'Layout', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'orientation',
			array(
				'label'   => __( 'Orientation', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal'     => __( 'Horizontal', 'landtech-extras-for-elementor' ),
					'vertical'       => __( 'Vertical (tabs on left)', 'landtech-extras-for-elementor' ),
					'vertical-right' => __( 'Vertical (tabs on right)', 'landtech-extras-for-elementor' ),
				),
			)
		);

		$this->add_control(
			'mobile_accordion',
			array(
				'label'        => __( 'Accordion on mobile', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'accordion_breakpoint',
			array(
				'label'     => __( 'Accordion breakpoint', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'mobile',
				'options'   => array(
					'mobile' => __( 'Mobile (< 767px)', 'landtech-extras-for-elementor' ),
					'tablet' => __( 'Tablet (< 1024px)', 'landtech-extras-for-elementor' ),
				),
				'condition' => array( 'mobile_accordion' => 'yes' ),
			)
		);

		$this->add_control(
			'deep_link',
			array(
				'label'        => __( 'URL deep linking', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_product_tabs_style',
			array(
				'label' => __( 'Tab labels', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_typography',
				'selector' => '{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab',
			)
		);

		$this->add_control(
			'tab_color',
			array(
				'label'     => __( 'Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_active_color',
			array(
				'label'     => __( 'Active Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab.is-active, {{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab[aria-selected="true"]' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_background',
			array(
				'label'     => __( 'Background', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tab_active_background',
			array(
				'label'     => __( 'Active Background', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab.is-active, {{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab[aria-selected="true"]' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'tab_border',
				'selector' => '{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab',
			)
		);

		$this->add_control(
			'tab_border_radius',
			array(
				'label'      => __( 'Border Radius', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tab_padding',
			array(
				'label'      => __( 'Padding', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tab_gap',
			array(
				'label'      => __( 'Gap', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__list' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'icon_heading',
			array(
				'label' => __( 'Icons', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab-icon' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_active_color',
			array(
				'label'     => __( 'Active Icon Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab.is-active .ltxe-tabs__tab-icon, {{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab[aria-selected="true"] .ltxe-tabs__tab-icon' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__tab-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_product_tabs_panel_style',
			array(
				'label' => __( 'Panel', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_typography',
				'selector' => '{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel',
			)
		);

		$this->add_control(
			'panel_color',
			array(
				'label'     => __( 'Text Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_background',
			array(
				'label'     => __( 'Background', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel',
			)
		);

		$this->add_control(
			'panel_border_radius',
			array(
				'label'      => __( 'Border Radius', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_box_shadow',
				'selector' => '{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panel',
			)
		);

		$this->add_responsive_control(
			'panel_gap',
			array(
				'label'      => __( 'Space Above', 'landtech-extras-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ltxe-woo-product-tabs .ltxe-tabs__panels' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Build the tab list. Child classes can append custom tabs.
	 *
	 * Runs while Product_Context::with_product() has established the product.
	 *
	 * @param \WC_Product        $product Current product.
	 * @param array<string,mixed> $settings Resolved settings.
	 * @return array<int,array<string,mixed>>
	 */
	protected function get_product_tabs( $product, $settings ) {
		unset( $product );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core product-tab filter.
		$raw_tabs = apply_filters( 'woocommerce_product_tabs', array() );

		if ( ! is_array( $raw_tabs ) ) {
			return array();
		}

		$items = array();

		foreach ( $raw_tabs as $tab_key => $tab ) {
			$tab_key = (string) $tab_key;

			if ( '' === $tab_key || ! is_array( $tab ) || empty( $tab['callback'] ) || ! is_callable( $tab['callback'] ) ) {
				continue;
			}

			$is_native = in_array( $tab_key, array( 'description', 'additional_information', 'reviews' ), true );

			if ( $is_native ) {
				$show_key = 'description' === $tab_key ? 'show_description' : ( 'additional_information' === $tab_key ? 'show_additional_information' : 'show_reviews' );

				if ( isset( $settings[ $show_key ] ) && 'yes' !== $settings[ $show_key ] ) {
					continue;
				}

				$label_key = $tab_key . '_label';
				$title     = ! empty( $settings[ $label_key ] ) ? sanitize_text_field( (string) $settings[ $label_key ] ) : ( isset( $tab['title'] ) ? wp_kses_post( (string) $tab['title'] ) : '' );
				$icon      = isset( $settings[ $tab_key . '_icon' ] ) && is_array( $settings[ $tab_key . '_icon' ] ) ? $settings[ $tab_key . '_icon' ] : array();
			} else {
				if ( isset( $settings['show_other_tabs'] ) && 'yes' !== $settings['show_other_tabs'] ) {
					continue;
				}

				$title = isset( $tab['title'] ) ? wp_kses_post( (string) $tab['title'] ) : '';
				$icon  = array();
			}

			if ( '' === $title ) {
				continue;
			}

			$content = $this->capture_tab_content( $tab_key, $tab, $settings );

			// Native tabs follow WooCommerce's own availability rules. Third-party and
			// custom tabs with no rendered content are dropped to avoid blank panels.
			if ( ! $is_native && '' === trim( wp_strip_all_tags( $content ) ) ) {
				continue;
			}

			$items[] = array(
				'key'     => $tab_key,
				'slug'    => sanitize_title( 'ltxe-product-tab-' . $tab_key ),
				'title'   => $title,
				'content' => $content,
				'icon'    => $icon,
			);
		}

		/**
		 * Filters the final product-tab items.
		 *
		 * @param array<int,array<string,mixed>> $items    Tab items.
		 * @param array<string,mixed>            $settings Widget settings.
		 * @param Product_Tabs                   $widget   Widget instance.
		 */
		$items = apply_filters( 'landtech_extras/woo_product_tabs/items', $items, $settings, $this );

		return is_array( $items ) ? array_values( $items ) : array();
	}

	/**
	 * Execute a WooCommerce tab callback and capture its markup.
	 *
	 * @param string             $tab_key  Tab key.
	 * @param array<string,mixed> $tab      Tab definition.
	 * @param array<string,mixed> $settings Widget settings.
	 * @return string
	 */
	private function capture_tab_content( $tab_key, $tab, $settings ) {
		$suppress_headings = ! isset( $settings['show_tab_headings'] ) || 'yes' !== $settings['show_tab_headings'];
		$suppress          = static function () {
			return '';
		};

		if ( $suppress_headings && 'description' === $tab_key ) {
			add_filter( 'woocommerce_product_description_heading', $suppress, 999 );
		}

		if ( $suppress_headings && 'additional_information' === $tab_key ) {
			add_filter( 'woocommerce_product_additional_information_heading', $suppress, 999 );
		}

		$buffer_level = ob_get_level();
		ob_start();

		try {
			$returned = call_user_func( $tab['callback'], $tab_key, $tab );
			$echoed   = ob_get_clean();
		} catch ( \Throwable $error ) {
			while ( ob_get_level() > $buffer_level ) {
				ob_end_clean();
			}

			throw $error;
		} finally {
			if ( $suppress_headings && 'description' === $tab_key ) {
				remove_filter( 'woocommerce_product_description_heading', $suppress, 999 );
			}

			if ( $suppress_headings && 'additional_information' === $tab_key ) {
				remove_filter( 'woocommerce_product_additional_information_heading', $suppress, 999 );
			}
		}

		if ( is_string( $returned ) && '' !== trim( $returned ) ) {
			return $returned;
		}

		return is_string( $echoed ) ? $echoed : '';
	}

	/**
	 * Resolve the initially active tab index.
	 *
	 * @param array<int,array<string,mixed>> $items    Tab items.
	 * @param array<string,mixed>            $settings Settings.
	 * @return int
	 */
	protected function get_default_tab_index( $items, $settings ) {
		$preferred = isset( $settings['default_tab'] ) ? sanitize_key( (string) $settings['default_tab'] ) : 'first';

		if ( '' !== $preferred && 'first' !== $preferred ) {
			foreach ( $items as $index => $item ) {
				if ( isset( $item['key'] ) && $preferred === $item['key'] ) {
					return (int) $index;
				}
			}
		}

		return 0;
	}

	/**
	 * @inheritDoc
	 */
	protected function render_product( $product ) {
		$settings = $this->get_settings_for_display();
		$items    = $this->get_product_tabs( $product, $settings );

		if ( empty( $items ) ) {
			if ( $this->_is_edit_mode ) {
				echo '<div class="ltxe-product-part-empty">';
				echo esc_html__( 'No product tabs are available for this product.', 'landtech-extras-for-elementor' );
				echo '</div>';
			}
			return;
		}

		$default_index = $this->get_default_tab_index( $items, $settings );
		$orientation   = isset( $settings['orientation'] ) && in_array( $settings['orientation'], array( 'horizontal', 'vertical', 'vertical-right' ), true ) ? $settings['orientation'] : 'horizontal';
		$accordion     = isset( $settings['mobile_accordion'] ) && 'yes' === $settings['mobile_accordion'];
		$breakpoint    = isset( $settings['accordion_breakpoint'] ) && 'tablet' === $settings['accordion_breakpoint'] ? 'tablet' : 'mobile';
		$deep_link     = isset( $settings['deep_link'] ) && 'yes' === $settings['deep_link'];
		$classes       = array( 'ltxe-tabs', 'ltxe-tabs--' . $orientation, 'ltxe-woo-product-tabs' );

		if ( $accordion ) {
			$classes[] = 'ltxe-tabs--accordion-' . $breakpoint;
		}

		$wrapper_id = 'ltxe-product-tabs-' . $this->get_id();
		?>
		<div
			id="<?php echo esc_attr( $wrapper_id ); ?>"
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			data-deep-link="<?php echo $deep_link ? 'yes' : 'no'; ?>"
			data-mobile-accordion="<?php echo $accordion ? 'yes' : 'no'; ?>"
			data-accordion-breakpoint="<?php echo esc_attr( $breakpoint ); ?>"
		>
			<div class="ltxe-tabs__list" role="tablist" aria-label="<?php echo esc_attr__( 'Product information tabs', 'landtech-extras-for-elementor' ); ?>">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$is_active = (int) $index === $default_index;
					$tab_id    = $wrapper_id . '-' . sanitize_key( (string) $item['key'] );
					$icon_html = $this->get_icon_html( isset( $item['icon'] ) ? $item['icon'] : array() );
					?>
					<button
						type="button"
						class="ltxe-tabs__tab<?php echo $is_active ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $tab_id . '-label' ); ?>"
						role="tab"
						tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
						aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
						aria-controls="<?php echo esc_attr( $tab_id . '-panel' ); ?>"
						data-tab-index="<?php echo esc_attr( (string) $index ); ?>"
						data-tab-slug="<?php echo esc_attr( (string) $item['slug'] ); ?>"
					>
						<?php if ( '' !== $icon_html ) : ?>
							<span class="ltxe-tabs__tab-icon" aria-hidden="true"><?php echo wp_kses( $icon_html, $this->get_allowed_icon_html() ); ?></span>
						<?php endif; ?>
						<span class="ltxe-tabs__tab-label"><?php echo wp_kses_post( (string) $item['title'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="ltxe-tabs__panels">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$is_active = (int) $index === $default_index;
					$tab_id    = $wrapper_id . '-' . sanitize_key( (string) $item['key'] );
					?>
					<button
						type="button"
						class="ltxe-tabs__accordion-title<?php echo $is_active ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $tab_id . '-accordion' ); ?>"
						aria-expanded="<?php echo $is_active ? 'true' : 'false'; ?>"
						aria-controls="<?php echo esc_attr( $tab_id . '-panel' ); ?>"
						data-tab-index="<?php echo esc_attr( (string) $index ); ?>"
					>
						<?php echo wp_kses_post( (string) $item['title'] ); ?>
					</button>
					<div
						class="ltxe-tabs__panel<?php echo $is_active ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $tab_id . '-panel' ); ?>"
						role="tabpanel"
						aria-labelledby="<?php echo esc_attr( $tab_id . '-label' ); ?>"
						data-tab-index="<?php echo esc_attr( (string) $index ); ?>"
						<?php if ( ! $is_active ) : ?>
							hidden
						<?php endif; ?>
					>
						<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce tab callback output; the callback is registered code, not user input.
						echo (string) $item['content'];
						?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render an Elementor icon control value to escaped icon markup.
	 *
	 * @param mixed $icon Icon control value.
	 * @return string
	 */
	private function get_icon_html( $icon ) {
		if ( ! is_array( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}

		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		$html = ob_get_clean();

		return is_string( $html ) ? $html : '';
	}

	/**
	 * Tags permitted in a rendered Elementor icon.
	 *
	 * @return array<string,array<string,bool>>
	 */
	private function get_allowed_icon_html() {
		$svg_globals = array(
			'class'           => true,
			'style'           => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'role'            => true,
			'focusable'       => true,
		);

		$svg = array(
			'svg'      => array_merge(
				$svg_globals,
				array(
					'xmlns'   => true,
					'viewbox' => true,
					'width'   => true,
					'height'  => true,
				)
			),
			'g'        => $svg_globals,
			'defs'     => $svg_globals,
			'title'    => $svg_globals,
			'path'     => array_merge( $svg_globals, array( 'd' => true ) ),
			'circle'   => array_merge( $svg_globals, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
			'ellipse'  => array_merge( $svg_globals, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
			'rect'     => array_merge( $svg_globals, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
			'line'     => array_merge( $svg_globals, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
			'polygon'  => array_merge( $svg_globals, array( 'points' => true ) ),
			'polyline' => array_merge( $svg_globals, array( 'points' => true ) ),
			'use'      => array_merge( $svg_globals, array( 'href' => true, 'xlink:href' => true ) ),
		);

		return array_merge( wp_kses_allowed_html( 'post' ), $svg );
	}
}
