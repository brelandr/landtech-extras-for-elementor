<?php
namespace LandTechExtras\Modules\PricingTable\Widgets;

use LandTechExtras\Base\Extras_Widget;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pricing table card.
 *
 * @since 2.8.0
 */
class Pricing_Table extends Extras_Widget {

	/**
	 * @inheritDoc
	 */
	public function get_name() {
		return 'ltxe-pricing-table';
	}

	/**
	 * @inheritDoc
	 */
	public function get_title() {
		return __( 'Pricing Table', 'landtech-extras-for-elementor' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_icon() {
		return 'eicon-price-table';
	}

	/**
	 * @inheritDoc
	 */
	public function get_script_depends() {
		return array( 'landtech-extras-pricing-table' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_style_depends() {
		return array( 'landtech-extras-pricing-table' );
	}

	/**
	 * @inheritDoc
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_header',
			array(
				'label' => __( 'Header', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'plan_name',
			array(
				'label'   => __( 'Plan Name', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Starter', 'landtech-extras-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->ltxe_add_heading_tag_control( 'title_html_tag', 'h3' );

		$this->add_control(
			'plan_description',
			array(
				'label'   => __( 'Description', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'show_badge',
			array(
				'label'        => __( 'Badge', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'badge_label',
			array(
				'label'     => __( 'Badge Label', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Most Popular', 'landtech-extras-for-elementor' ),
				'condition' => array(
					'show_badge' => 'yes',
				),
			)
		);

		$this->add_control(
			'selected_icon',
			array(
				'label' => __( 'Icon', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_pricing',
			array(
				'label' => __( 'Pricing', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'currency',
			array(
				'label'   => __( 'Currency', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$',
			)
		);

		$this->add_control(
			'currency_position',
			array(
				'label'   => __( 'Currency Position', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before', 'landtech-extras-for-elementor' ),
					'after'  => __( 'After', 'landtech-extras-for-elementor' ),
				),
			)
		);

		$this->add_control(
			'price',
			array(
				'label'   => __( 'Price', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '29',
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'period',
			array(
				'label'   => __( 'Period', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/month', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'original_price',
			array(
				'label'   => __( 'Original Price', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'annual_price',
			array(
				'label'   => __( 'Annual Price', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'annual_period',
			array(
				'label'   => __( 'Annual Period', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/year', 'landtech-extras-for-elementor' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_features',
			array(
				'label' => __( 'Features', 'landtech-extras-for-elementor' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'feature_text',
			array(
				'label'   => __( 'Feature', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Feature', 'landtech-extras-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'status',
			array(
				'label'   => __( 'Status', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'included',
				'options' => array(
					'included'  => __( 'Included', 'landtech-extras-for-elementor' ),
					'excluded'  => __( 'Excluded', 'landtech-extras-for-elementor' ),
					'highlight' => __( 'Highlight', 'landtech-extras-for-elementor' ),
				),
			)
		);

		$repeater->add_control(
			'tooltip',
			array(
				'label' => __( 'Tooltip', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);

		$this->add_control(
			'features',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ feature_text }}}',
				'default'     => array(
					array(
						'feature_text' => __( 'Feature one', 'landtech-extras-for-elementor' ),
						'status'       => 'included',
					),
					array(
						'feature_text' => __( 'Feature two', 'landtech-extras-for-elementor' ),
						'status'       => 'included',
					),
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_cta',
			array(
				'label' => __( 'Call to Action', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'landtech-extras-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Get Started', 'landtech-extras-for-elementor' ),
			)
		);

		$this->add_control(
			'button_url',
			array(
				'label' => __( 'Button URL', 'landtech-extras-for-elementor' ),
				'type'  => Controls_Manager::URL,
			)
		);

		if ( class_exists( 'WooCommerce' ) ) {
			$this->add_control(
				'woo_product_id',
				array(
					'label'       => __( 'WooCommerce Product ID', 'landtech-extras-for-elementor' ),
					'type'        => Controls_Manager::NUMBER,
					'description' => __( 'When set, the button adds this product to the cart.', 'landtech-extras-for-elementor' ),
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'landtech-extras-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'featured',
			array(
				'label'        => __( 'Highlighted Plan', 'landtech-extras-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_typo',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table__name',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table',
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => __( 'Background', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-pricing-table' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'description_heading',
			array(
				'label'     => __( 'Description', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'description_typo',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table__desc',
			)
		);

		$this->add_control(
			'description_color',
			array(
				'label'     => __( 'Description Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-pricing-table__desc' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'price_heading',
			array(
				'label'     => __( 'Price', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typo',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table__price',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-pricing-table__price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'features_heading',
			array(
				'label'     => __( 'Features', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'features_typo',
				'selector' => '{{WRAPPER}} .ltxe-pricing-table__feature',
			)
		);

		$this->add_control(
			'features_color',
			array(
				'label'     => __( 'Features Color', 'landtech-extras-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ltxe-pricing-table__feature' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->landtech_extras_register_button_style_controls(
			array(
				'id'       => 'ltxe_price_cta',
				'label'    => __( 'Button', 'landtech-extras-for-elementor' ),
				'selector' => '.ltxe-pricing-table__cta',
			)
		);
	}

	/**
	 * @inheritDoc
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$classes  = array( 'ltxe-pricing-table' );
		if ( isset( $settings['featured'] ) && 'yes' === $settings['featured'] ) {
			$classes[] = 'ltxe-pricing-table--featured';
		}

		$currency = isset( $settings['currency'] ) ? (string) $settings['currency'] : '';
		$before   = ! isset( $settings['currency_position'] ) || 'after' !== $settings['currency_position'];

		echo '<article class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( isset( $settings['show_badge'] ) && 'yes' === $settings['show_badge'] && ! empty( $settings['badge_label'] ) ) {
			echo '<span class="ltxe-pricing-table__badge">' . esc_html( (string) $settings['badge_label'] ) . '</span>';
		}

		if ( ! empty( $settings['selected_icon']['value'] ) ) {
			echo '<div class="ltxe-pricing-table__icon">';
			Icons_Manager::render_icon( $settings['selected_icon'], array( 'aria-hidden' => 'true' ) );
			echo '</div>';
		}

		$heading_tag = $this->ltxe_sanitize_heading_tag( isset( $settings['title_html_tag'] ) ? $settings['title_html_tag'] : 'h3' );
		echo '<' . esc_html( $heading_tag ) . ' class="ltxe-pricing-table__name">' . esc_html( (string) ( $settings['plan_name'] ?? '' ) ) . '</' . esc_html( $heading_tag ) . '>';
		if ( ! empty( $settings['plan_description'] ) ) {
			echo '<p class="ltxe-pricing-table__desc">' . esc_html( (string) $settings['plan_description'] ) . '</p>';
		}

		echo '<div class="ltxe-pricing-table__price ltxe-pricing-table__price--monthly">';
		$this->render_price_block( $currency, $before, $settings['price'] ?? '', $settings['period'] ?? '', $settings['original_price'] ?? '' );
		echo '</div>';

		if ( ! empty( $settings['annual_price'] ) ) {
			echo '<div class="ltxe-pricing-table__price ltxe-pricing-table__price--annual" hidden>';
			$this->render_price_block( $currency, $before, $settings['annual_price'], $settings['annual_period'] ?? '', '' );
			echo '</div>';
		}

		$features = isset( $settings['features'] ) && is_array( $settings['features'] ) ? $settings['features'] : array();
		if ( ! empty( $features ) ) {
			echo '<ul class="ltxe-pricing-table__features">';
			foreach ( $features as $row ) {
				$status = isset( $row['status'] ) ? sanitize_key( $row['status'] ) : 'included';
				echo '<li class="ltxe-pricing-table__feature ltxe-pricing-table__feature--' . esc_attr( $status ) . '"';
				if ( ! empty( $row['tooltip'] ) ) {
					echo ' title="' . esc_attr( (string) $row['tooltip'] ) . '"';
				}
				echo '>';
				echo esc_html( (string) ( $row['feature_text'] ?? '' ) );
				echo '</li>';
			}
			echo '</ul>';
		}

		$btn_text = isset( $settings['button_text'] ) ? (string) $settings['button_text'] : '';
		$woo_id   = isset( $settings['woo_product_id'] ) ? absint( $settings['woo_product_id'] ) : 0;
		if ( $woo_id && class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' ) ) {
			$url = add_query_arg( 'add-to-cart', $woo_id, wc_get_cart_url() );
			echo '<a class="ltxe-pricing-table__cta" href="' . esc_url( $url ) . '">' . esc_html( $btn_text ) . '</a>';
		} elseif ( ! empty( $settings['button_url']['url'] ) ) {
			$rels = array();
			if ( ! empty( $settings['button_url']['is_external'] ) ) {
				$rels[] = 'noopener';
				$rels[] = 'noreferrer';
			}
			if ( ! empty( $settings['button_url']['nofollow'] ) ) {
				$rels[] = 'nofollow';
			}
			echo '<a class="ltxe-pricing-table__cta" href="' . esc_url( $settings['button_url']['url'] ) . '"';
			if ( ! empty( $settings['button_url']['is_external'] ) ) {
				echo ' target="_blank"';
			}
			if ( ! empty( $rels ) ) {
				echo ' rel="' . esc_attr( implode( ' ', $rels ) ) . '"';
			}
			echo '>' . esc_html( $btn_text );
			if ( ! empty( $settings['button_url']['is_external'] ) ) {
				echo '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'landtech-extras-for-elementor' ) . '</span>';
			}
			echo '</a>';
		}

		echo '</article>';
	}

	/**
	 * @param string $currency Currency symbol.
	 * @param bool   $before   Whether the symbol is before the amount.
	 * @param string $price    Price text.
	 * @param string $period   Period label.
	 * @param string $original Struck-through original price.
	 * @return void
	 */
	protected function render_price_block( $currency, $before, $price, $period, $original ) {
		if ( '' !== $original ) {
			echo '<s class="ltxe-pricing-table__original">';
			if ( $before ) {
				echo esc_html( $currency );
			}
			echo esc_html( (string) $original );
			if ( ! $before ) {
				echo esc_html( $currency );
			}
			echo '</s> ';
		}
		echo '<span class="ltxe-pricing-table__amount">';
		if ( $before ) {
			echo esc_html( $currency );
		}
		echo esc_html( (string) $price );
		if ( ! $before ) {
			echo esc_html( $currency );
		}
		echo '</span>';
		if ( '' !== $period ) {
			echo '<span class="ltxe-pricing-table__period">' . esc_html( (string) $period ) . '</span>';
		}
	}
}
