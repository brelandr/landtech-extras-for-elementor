<?php
// Modified and maintained by Land Tech Web Designs (2026) under the GPLv3 license.
namespace LandTechExtras\Modules\Heading\Widgets;

// LandTech Extras for Elementor Classes
use LandTechExtras\Base\Extras_Widget;

// Elementor Classes
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Text_Divider
 *
 * @since 0.1.0
 */
class Text_Divider extends Extras_Widget {

	/**
	 * Get Name
	 * 
	 * Get the name of the widget
	 *
	 * @since  0.1.0
	 * @return string
	 */
	public function get_name() {
		return 'text-divider';
	}

	/**
	 * Get Title
	 * 
	 * Get the title of the widget
	 *
	 * @since  0.1.0
	 * @return string
	 */
	public function get_title() {
		return __( 'Text Divider', 'landtech-extras-for-elementor' );
	}

	/**
	 * Get Icon
	 * 
	 * Get the icon of the widget
	 *
	 * @since  0.1.0
	 * @return string
	 */
	public function get_icon() {
		return 'nicon nicon-divider-text';
	}

	/**
	 * Get Script Depends
	 * 
	 * A list of scripts that the widgets is depended in
	 *
	 * @since  0.1.0
	 * @return array
	 */
	public function get_script_depends() {
		return [ 'landtech-extras' ];
	}

	/**
	 * Decorative divider markup is static CSS/HTML with no request-time or user-specific output.
	 *
	 * @inheritDoc
	 */
	protected static function ltxe_allows_element_html_cache(): bool {
		return true;
	}

	/**
	 * Styles for this widget. The shared shell loads only as a dependency.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array(
			'landtech-extras-frontend',
		);
	}

	/**
	 * Register Widget Controls
	 *
	 * @since  0.1.0
	 * @return void
	 */
	protected function register_controls() {

		$this->start_controls_section(
			'section_text',
			[
				'label' => __( 'General', 'landtech-extras-for-elementor' ),
			]
		);
		
			$this->add_control(
				'text',
				[
					'label'		=> __( 'Text', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::TEXT,
					'default'	=> __( 'Text Divider', 'landtech-extras-for-elementor' ),
					'dynamic'	=> [ 'active'=> true ],
				]
			);

			$this->add_control(
				'text_html_tag',
				[
					'label' => __( 'HTML Tag', 'landtech-extras-for-elementor' ),
					'type' => Controls_Manager::SELECT,
					'options' 	=> [
						'h1' 	=> __( 'H1', 'landtech-extras-for-elementor' ),
						'h2' 	=> __( 'H2', 'landtech-extras-for-elementor' ),
						'h3' 	=> __( 'H3', 'landtech-extras-for-elementor' ),
						'h4' 	=> __( 'H4', 'landtech-extras-for-elementor' ),
						'h5' 	=> __( 'H5', 'landtech-extras-for-elementor' ),
						'h6' 	=> __( 'H6', 'landtech-extras-for-elementor' ),
						'div' 	=> __( 'div', 'landtech-extras-for-elementor' ),
						'span' 	=> __( 'span', 'landtech-extras-for-elementor' ),
						'p' 	=> __( 'p', 'landtech-extras-for-elementor' ),
					],
					'default' => 'h6',
				]
			);

			$this->add_control(
				'link',
				[
					'label' 		=> __( 'Link', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::URL,
					'placeholder' 	=> esc_url( home_url( '/' ) ),
					'default' 		=> [
						'url' 		=> '',
					],
					'dynamic'	=> [ 'active'=> true ],
				]
			);

			$this->add_responsive_control(
				'horizontal_align',
				[
					'label' 		=> __( 'Alignment', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::CHOOSE,
					'default' 		=> 'center',
					'options' 		=> [
						'flex-start'    => [
							'title' 	=> __( 'Left', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-left',
						],
						'center' 		=> [
							'title' 	=> __( 'Center', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-center',
						],
						'flex-end' 		=> [
							'title' 	=> __( 'Right', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-right',
						],
					],
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider' => 'justify-content: {{VALUE}};',
					],
				]
			);

		$this->end_controls_section();


		$this->start_controls_section(
			'section_text_style',
			[
				'label' => __( 'Text', 'landtech-extras-for-elementor' ),
				'tab' 		=> Controls_Manager::TAB_STYLE,
			]
		);

			$this->add_responsive_control(
				'align',
				[
					'label' 		=> __( 'Position', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::CHOOSE,
					'default' 		=> '',
					'options' 		=> [
						'left'    		=> [
							'title' 	=> __( 'Left', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-left',
						],
						'center' 		=> [
							'title' 	=> __( 'Center', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-center',
						],
						'right' 		=> [
							'title' 	=> __( 'Right', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-h-align-right',
						],
					],
					'prefix_class'		=> 'ee-text-divider--'
				]
			);

			$this->add_control(
				'text_align',
				[
					'label' 	=> __( 'Align', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::CHOOSE,
					'options' 	=> [
						'left' 	=> [
							'title' 	=> __( 'Left', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'fa fa-align-left',
						],
						'center' 		=> [
							'title' 	=> __( 'Center', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'fa fa-align-center',
						],
						'right' 		=> [
							'title' 	=> __( 'Right', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'fa fa-align-right',
						],
					],
					'default' 	=> 'center',
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider__text' => 'text-align: {{VALUE}};',
					],
				]
			);

			$this->add_responsive_control(
				'text_space',
				[
					'label' 	=> __( 'Text Spacing', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::SLIDER,
					'default' 	=> [
						'size' 	=> 6,
					],
					'range' 	=> [
						'px' 	=> [
							'min' 	=> 0,
							'max' 	=> 100,
						],
					],
					'selectors' 	=> [
						'{{WRAPPER}} .ee-text-divider__text' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}}.ee-text-divider--left .ee-text-divider__text' => 'margin-left: 0; margin-right: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}}.ee-text-divider--right .ee-text-divider__text' => 'margin-right: 0; margin-left: {{SIZE}}{{UNIT}};',
					],
				]
			);

			$this->add_responsive_control(
				'text-padding',
				[
					'label' 		=> __( 'Padding', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::DIMENSIONS,
					'size_units' 	=> [ 'px', '%', 'em' ],
					'selectors' 	=> [
						'{{WRAPPER}} .ee-text-divider__text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);

			$this->add_responsive_control(
				'text_margin',
				[
					'label' 		=> __( 'Margin', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::DIMENSIONS,
					'size_units' 	=> [ 'px', '%', 'em' ],
					'selectors' 	=> [
						'{{WRAPPER}} .ee-text-divider__text' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);

			$this->add_control(
				'text_color',
				[
					'label' 	=> __( 'Color', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::COLOR,
					'global' => [
						'default' => Global_Colors::COLOR_SECONDARY,
					],
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider__text,
						 {{WRAPPER}} .ee-text-divider__text a' => 'color: {{VALUE}};',
					],
				]
			);

			$this->add_control(
				'text_background_color',
				[
					'label' 	=> __( 'Background Color', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::COLOR,
					'default'	=> '',
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider__text' => 'background-color: {{VALUE}};',
					],
				]
			);

			$this->add_group_control(
				Group_Control_Border::get_type(),
				[
					'name' 		=> 'text_border',
					'label' 	=> __( 'Text Border', 'landtech-extras-for-elementor' ),
					'selector' 	=> '{{WRAPPER}} .ee-text-divider__text',
				]
			);

			$this->add_control(
				'text_border_radius',
				[
					'label' 		=> __( 'Border Radius', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::DIMENSIONS,
					'size_units' 	=> [ 'px', '%' ],
					'selectors' 	=> [
						'{{WRAPPER}} .ee-text-divider__text' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					],
				]
			);

			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				[
					'name' 		=> 'text_box_shadow',
					'selector' 	=> '{{WRAPPER}} .ee-text-divider__text',
				]
			);

			$this->add_group_control(
				Group_Control_Text_Shadow::get_type(),
				[
					'name' 		=> 'text_shadow',
					'selector' 	=> '{{WRAPPER}} .ee-text-divider__text',
				]
			);

			$this->add_group_control(
				Group_Control_Typography::get_type(),
				[
					'name' 		=> 'text_typography',
					'selector' 	=> '{{WRAPPER}} .ee-text-divider__text',
					'global' => [
						'default' => Global_Typography::TYPOGRAPHY_SECONDARY,
					],
				]
			);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_divider_style',
			[
				'label' => __( 'Divider', 'landtech-extras-for-elementor' ),
				'tab' 		=> Controls_Manager::TAB_STYLE,
			]
		);

			$this->add_responsive_control(
				'vertical_align',
				[
					'label' 		=> __( 'Vertical Alignment', 'landtech-extras-for-elementor' ),
					'type' 			=> Controls_Manager::CHOOSE,
					'default' 		=> '',
					'options' 		=> [
						'flex-start'    => [
							'title' 	=> __( 'Top', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-v-align-top',
						],
						'center' 		=> [
							'title' 	=> __( 'Middle', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-v-align-middle',
						],
						'flex-end' 		=> [
							'title' 	=> __( 'Bottom', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'eicon-v-align-bottom',
						],
						'baseline' 		=> [
							'title' 	=> __( 'Baseline', 'landtech-extras-for-elementor' ),
							'icon' 		=> 'nicon nicon-v-align-baseline',
						],
					],
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider' => 'align-items: {{VALUE}};',
					],
				]
			);

			$this->add_control(
				'divider_width',
				[
					'label' 	=> __( 'Width', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::SLIDER,
					'default' 	=> [
						'size' 	=> 1000,
					],
					'range' 	=> [
						'px' 	=> [
							'min' 	=> 0,
							'max' 	=> 1000,
						],
					],
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider__before' => 'max-width: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}} .ee-text-divider__after' => 'max-width: {{SIZE}}{{UNIT}};',
					],
				]
			);

			$this->add_control(
				'divider_height',
				[
					'label' 	=> __( 'Height', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::SLIDER,
					'default' 	=> [
						'size' 	=> 1,
					],
					'range' 	=> [
						'px' 	=> [
							'min' 	=> 1,
							'max' 	=> 100,
						],
					],
					'selectors' 	=> [
						'{{WRAPPER}} .ee-text-divider__before' => 'height: {{SIZE}}{{UNIT}}',
						'{{WRAPPER}} .ee-text-divider__after' => 'height: {{SIZE}}{{UNIT}}',
					],
				]
			);

			$this->add_control(
				'divider_background_color',
				[
					'label' 	=> __( 'Background Color', 'landtech-extras-for-elementor' ),
					'type' 		=> Controls_Manager::COLOR,
					'global' => [
						'default' => Global_Colors::COLOR_SECONDARY,
					],
					'selectors' => [
						'{{WRAPPER}} .ee-text-divider__divider' => 'background-color: {{VALUE}};',
					],
				]
			);

			$this->start_controls_tabs( 'divider_style_tabs' );

			$this->start_controls_tab(
				'divider_before_tab',
				[
					'label' 		=> __( 'Before', 'landtech-extras-for-elementor' ),
					'condition'		=> [
						'align!'	=> 'left',
					]
				]
			);

				$this->add_group_control(
					Group_Control_Background::get_type(),
					[
						'name' 		=> 'divider_before_background',
						'types' 	=> [ 'none', 'classic', 'gradient' ],
						'selector' 	=> '{{WRAPPER}} .ee-text-divider__divider.ee-text-divider__before',
						'condition'		=> [
							'align!'	=> 'left'
						]
					]
				);

			$this->end_controls_tab();

			$this->start_controls_tab(
				'divider_after_tab',
				[
					'label' 		=> __( 'After', 'landtech-extras-for-elementor' ),
					'condition'		=> [
						'align!'	=> 'right'
					]
				]
			);

				$this->add_group_control(
					Group_Control_Background::get_type(),
					[
						'name' 		=> 'divider_after_background',
						'types' 	=> [ 'none', 'classic', 'gradient' ],
						'selector' 	=> '{{WRAPPER}} .ee-text-divider__divider.ee-text-divider__after',
						'condition'		=> [
							'align!'	=> 'right'
						]
					]
				);

			$this->end_controls_tab();

			$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/**
	 * Render
	 * 
	 * Render widget contents on frontend
	 *
	 * @since  0.1.0
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$has_link = false;

		$this->add_render_attribute( [
			'wrapper' => [
				'class' => 'ee-text-divider'
			],
			'text' => [
				'class' => 'ee-text-divider__text'
			],
			'before' => [
				'class' => [
					'ee-text-divider__divider',
					'ee-text-divider__before',
				],
			],
			'after' => [
				'class' => [
					'ee-text-divider__divider',
					'ee-text-divider__after',
				],
			],
		] );

		$this->add_inline_editing_attributes( 'text', 'basic' );

		$divider_href = ! empty( $settings['link']['url'] ) ? landtech_extras_safe_href( $settings['link']['url'] ) : '';

		if ( '' !== $divider_href ) {

			$has_link = true;

			$this->add_render_attribute( 'link', 'href', $divider_href );

			if ( $settings['link']['is_external'] ) {
				$this->add_render_attribute( 'link', 'target', '_blank' );
			}

			if ( ! empty( $settings['link']['nofollow'] ) ) {
				$this->add_render_attribute( 'link', 'rel', 'nofollow' );
			}
		}

		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div <?php $this->print_render_attribute_string( 'before' ); ?>></div>
			<<?php echo esc_html( $this->ltxe_sanitize_heading_tag( $settings['text_html_tag'] ) ); ?> <?php $this->print_render_attribute_string( 'text' ); ?>>
				<?php if ( $has_link ) { ?><a <?php $this->print_render_attribute_string( 'link' ); ?>><?php } ?>
						<?php echo wp_kses_post( $this->parse_text_editor( $settings['text'] ) ); ?>
				<?php if ( $has_link ) { ?></a><?php } ?>
			</<?php echo esc_html( $this->ltxe_sanitize_heading_tag( $settings['text_html_tag'] ) ); ?>>
			<div <?php $this->print_render_attribute_string( 'after' ); ?>></div>
		</div>
		<?php
		
	}

	/**
	 * Content Template
	 * 
	 * Javascript content template for quick rendering
	 *
	 * @since  0.1.0
	 * @return void
	 */
	protected function content_template() { ?><#

		var has_link = false;

		view.addRenderAttribute( {
			'wrapper' : {
				'class' : 'ee-text-divider',
			},
			'text' : {
				'class' : [
					'ee-text-divider__text',
					'elementor-inline-editing',
				],
				'data-elementor-inline-editing-toolbar' : 'basic',
				'data-elementor-setting-key' : 'text',
			},
			'before' : {
				class : [
					'ee-text-divider__divider',
					'ee-text-divider__before',
				],
			},
			'after' : {
				class : [
					'ee-text-divider__divider',
					'ee-text-divider__after',
				],
			},
		} );

		if ( settings.link.url ) {

			has_link = true;

			view.addRenderAttribute( 'link', 'href', settings.link.url );
		}

		#><div <div {{{ view.getRenderAttributeString( 'wrapper' ) }}}>
			<div {{{ view.getRenderAttributeString( 'before' ) }}}></div>
			<{{ settings.text_html_tag }} {{{ view.getRenderAttributeString( 'text' ) }}}>
				<# if ( has_link ) { #><a {{{ view.getRenderAttributeString( 'link' ) }}}><# } #>
					{{{ settings.text }}}
				<# if ( has_link ) { #></a><# } #>
			</{{ settings.text_html_tag }}>
			<div {{{ view.getRenderAttributeString( 'after' ) }}}></div>
		</div>
		<?php
	}

	/**
	 * Adds the current widget's fields to WPML translatable widgets
	 *
	 * @access public
	 * @since 1.8.0
	 * @return array
	 */
	public function wpml_widgets_to_translate_filter( $widgets ) {

		$widgets[ $this->get_name() ] = [
			'conditions' => [ 'widgetType' => $this->get_name() ],
			'fields'     => [
				[
					'field'       => 'text',
					'type'        => __( 'Text Divider: heading', 'landtech-extras-for-elementor' ),
					'editor_type' => 'LINE'
				],
			],
		];

		return $widgets;
	}
}
