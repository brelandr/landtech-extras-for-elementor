<?php
/**
 * Agent widget schema validation.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Tests\Unit;

use LandTechExtras\Abilities\Agent_Widget_Schema;
use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

/**
 * @covers \LandTechExtras\Abilities\Agent_Widget_Schema
 */
class Agent_Widget_Schema_Test extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/safe-href.php';
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/class-agent-widget-schema.php';
	}

	/**
	 * @return array<string,array<string,mixed>>
	 */
	private function schema() {
		return array(
			'title'  => array(
				'name' => 'title',
				'type' => 'text',
			),
			'align'  => array(
				'name'    => 'align',
				'type'    => 'select',
				'options' => array(
					'left'  => 'Left',
					'right' => 'Right',
				),
			),
			'items'  => array(
				'name'   => 'items',
				'type'   => 'repeater',
				'fields' => array(
					array(
						'name' => 'item_title',
						'type' => 'text',
					),
				),
			),
			'link'   => array(
				'name' => 'link',
				'type' => 'url',
			),
		);
	}

	public function test_rejects_unknown_control() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'title'   => 'Hello',
				'unknown' => 'nope',
			),
			$this->schema()
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_unknown_control', $result->code );
	}

	public function test_rejects_invalid_enum() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'align' => 'diagonal',
			),
			$this->schema()
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_invalid_value', $result->code );
	}

	public function test_accepts_valid_settings() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'title' => 'Hello',
				'align' => 'left',
				'items' => array(
					array(
						'item_title' => 'One',
					),
				),
			),
			$this->schema()
		);

		$this->assertIsArray( $result );
		$this->assertSame( 'Hello', $result['title'] );
		$this->assertSame( 'left', $result['align'] );
		$this->assertSame( 'One', $result['items'][0]['item_title'] );
	}

	public function test_rejects_javascript_url() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'link' => array(
					'url' => 'javascript:alert(1)',
				),
			),
			$this->schema()
		);

		$this->assertTrue( is_wp_error( $result ) );
	}

	public function test_redacts_secret_keys() {
		$redacted = Agent_Widget_Schema::redact_settings(
			array(
				'title'              => 'Visible',
				'author'             => 'Keep author',
				'api_key'            => 'secret-value',
				'license_key'        => 'lic-value',
				'webhook_url'        => array(
					'url' => 'https://hooks.example.com/form',
				),
				'zapier_webhook_url' => array(
					'url' => 'https://hooks.zapier.com/hooks/catch/123/abc',
				),
				'crm_webhook_url'    => 'https://hooks.zapier.com/hooks/catch/456/def',
				'nested'             => array(
					'access_token' => 'abc',
					'label'        => 'Keep',
				),
				'callback'           => 'https://example.com/hook?token=abc',
			)
		);

		$this->assertSame( 'Visible', $redacted['title'] );
		$this->assertSame( 'Keep author', $redacted['author'] );
		$this->assertSame( '', $redacted['api_key'] );
		$this->assertSame( '', $redacted['license_key'] );
		$this->assertSame( '', $redacted['webhook_url'] );
		$this->assertSame( '', $redacted['zapier_webhook_url'] );
		$this->assertSame( '', $redacted['crm_webhook_url'] );
		$this->assertSame( '', $redacted['nested']['access_token'] );
		$this->assertSame( 'Keep', $redacted['nested']['label'] );
		$this->assertSame( '', $redacted['callback'] );
	}

	public function test_redacts_labeled_notify_control_and_credential_urls() {
		$redacted = Agent_Widget_Schema::redact_settings(
			array(
				'notify'   => 'https://hooks.example.com/form',
				'userinfo' => 'https://alice:secret@example.com/hook',
				'nested'   => 'https://example.com/hook?config[token]=abc',
				'safe'     => 'https://example.com/page',
			),
			array(
				'notify' => array(
					'type'  => 'url',
					'label' => 'Webhook URL',
				),
			)
		);

		$this->assertSame( '', $redacted['notify'] );
		$this->assertSame( '', $redacted['userinfo'] );
		$this->assertSame( '', $redacted['nested'] );
		$this->assertSame( 'https://example.com/page', $redacted['safe'] );
	}

	public function test_omits_unsupported_and_secret_controls() {
		$widget = new class() {
			/**
			 * @param bool $with_common Whether to include common controls.
			 * @return array<string,mixed>
			 */
			public function get_stack( $with_common = true ) {
				unset( $with_common );
				return array(
					'controls' => array(
						'title'     => array(
							'type'  => 'text',
							'label' => 'Title',
						),
						'css_id'    => array(
							'type'  => 'text',
							'label' => 'CSS ID',
						),
						'api_key'            => array(
							'type'  => 'text',
							'label' => 'API key',
						),
						'webhook_url'        => array(
							'type'  => 'url',
							'label' => 'Webhook URL (optional)',
						),
						'zapier_webhook_url' => array(
							'type'  => 'url',
							'label' => 'Zapier webhook URL (optional)',
						),
						'crm_webhook_url'    => array(
							'type'  => 'text',
							'label' => 'Webhook URL',
						),
						'author'             => array(
							'type'  => 'text',
							'label' => 'Author',
						),
						'code_block'         => array(
							'type'  => 'code',
							'label' => 'Code',
						),
						'hidden_flag'        => array(
							'type'  => 'hidden',
							'label' => 'Hidden',
						),
						'front_align'        => array(
							'type'    => 'choose',
							'label'   => 'Alignment',
							'options' => array(
								'left'  => array(
									'title' => 'Left',
									'icon'  => 'eicon-text-align-left',
								),
								'right' => array(
									'title' => 'Right',
									'icon'  => 'eicon-text-align-right',
								),
							),
						),
						'gallery'   => array(
							'type'  => 'gallery',
							'label' => 'Gallery',
						),
						'html_note' => array(
							'type'  => 'raw_html',
							'label' => 'Note',
						),
					),
				);
			}
		};

		$described = Agent_Widget_Schema::describe_widget( $widget );
		$names     = array_column( $described, 'name' );

		$this->assertContains( 'title', $names );
		$this->assertContains( 'css_id', $names );
		$this->assertContains( 'author', $names );
		$this->assertContains( 'front_align', $names );
		$this->assertNotContains( 'api_key', $names );
		$this->assertNotContains( 'webhook_url', $names );
		$this->assertNotContains( 'zapier_webhook_url', $names );
		$this->assertNotContains( 'crm_webhook_url', $names );
		$this->assertNotContains( 'code_block', $names );
		$this->assertNotContains( 'hidden_flag', $names );
		$this->assertNotContains( 'gallery', $names );
		$this->assertNotContains( 'html_note', $names );

		$align = null;
		foreach ( $described as $control ) {
			if ( 'front_align' === $control['name'] ) {
				$align = $control;
			}
		}
		$this->assertIsArray( $align );
		$this->assertSame( 'Left', $align['options']['left'] );
	}

	public function test_choose_rejects_unknown_value() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'front_align' => 'diagonal',
			),
			array(
				'front_align' => array(
					'name'    => 'front_align',
					'type'    => 'choose',
					'options' => array(
						'left'  => 'Left',
						'right' => 'Right',
					),
				),
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_invalid_value', $result->code );
	}

	public function test_single_select_rejects_array() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'align' => array( 'left' ),
			),
			$this->schema()
		);

		$this->assertTrue( is_wp_error( $result ) );
	}

	public function test_textarea_keeps_newlines() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'note' => "Line one\nLine two",
			),
			array(
				'note' => array(
					'name' => 'note',
					'type' => 'textarea',
				),
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( "Line one\nLine two", $result['note'] );
	}

	public function test_svg_icon_keeps_elementor_shape() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'icon' => array(
					'library' => 'svg',
					'value'   => array(
						'id'  => 12,
						'url' => 'https://example.com/icon.svg',
					),
				),
			),
			array(
				'icon' => array(
					'name' => 'icon',
					'type' => 'icons',
				),
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( 'svg', $result['icon']['library'] );
		$this->assertSame( 12, $result['icon']['value']['id'] );
		$this->assertSame( 'https://example.com/icon.svg', $result['icon']['value']['url'] );
	}

	public function test_multiple_select2_rejects_scalar() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'tags' => 'one',
			),
			array(
				'tags' => array(
					'name'     => 'tags',
					'type'     => 'select2',
					'multiple' => true,
					'options'  => array(
						'one' => 'One',
						'two' => 'Two',
					),
				),
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
	}

	public function test_number_enforces_min_and_max() {
		$schema = array(
			'count' => array(
				'name' => 'count',
				'type' => 'number',
				'min'  => 1,
				'max'  => 5,
			),
		);

		$low = Agent_Widget_Schema::validate_settings( array( 'count' => 0 ), $schema );
		$ok  = Agent_Widget_Schema::validate_settings( array( 'count' => 3 ), $schema );

		$this->assertTrue( is_wp_error( $low ) );
		$this->assertSame( 3, $ok['count'] );
	}

	public function test_slider_rejects_unknown_unit_and_out_of_range() {
		$schema = array(
			'size' => array(
				'name'       => 'size',
				'type'       => 'slider',
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0,
						'max'  => 10,
						'step' => 1,
					),
				),
			),
		);

		$bad_unit = Agent_Widget_Schema::validate_settings(
			array(
				'size' => array(
					'size' => 4,
					'unit' => 'em',
				),
			),
			$schema
		);
		$too_big  = Agent_Widget_Schema::validate_settings(
			array(
				'size' => array(
					'size' => 12,
					'unit' => 'px',
				),
			),
			$schema
		);
		$ok       = Agent_Widget_Schema::validate_settings(
			array(
				'size' => array(
					'size' => 4,
					'unit' => 'px',
				),
			),
			$schema
		);

		$this->assertTrue( is_wp_error( $bad_unit ) );
		$this->assertTrue( is_wp_error( $too_big ) );
		$this->assertSame( 4, $ok['size']['size'] );
		$this->assertSame( 'px', $ok['size']['unit'] );
	}

	public function test_rejects_oversized_payload() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'title' => str_repeat( 'a', 100001 ),
			),
			$this->schema()
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_invalid_value', $result->code );
	}

	public function test_rejects_webhook_url_write() {
		$result = Agent_Widget_Schema::validate_settings(
			array(
				'webhook_url' => array(
					'url' => 'https://hooks.example.com/form',
				),
			),
			array(
				'title' => array(
					'name' => 'title',
					'type' => 'text',
				),
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_unknown_control', $result->code );
	}
}
