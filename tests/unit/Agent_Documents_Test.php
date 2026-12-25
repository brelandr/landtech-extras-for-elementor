<?php
/**
 * Agent document collection, placement, and write guards.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Tests\Unit;

use LandTechExtras\Abilities\Agent_Documents;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

/**
 * @covers \LandTechExtras\Abilities\Agent_Documents
 */
class Agent_Documents_Test extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/class-agent-widget-schema.php';
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/class-agent-abilities.php';
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/class-agent-documents.php';

		$GLOBALS['landtech_extras_unit'] = array(
			'options'    => array(),
			'transients' => array(),
			'posts'      => array(),
			'caps'       => array(
				'edit_posts' => true,
			),
			'user_id'    => 1,
			'actions'    => array(),
			'inserted'   => array(),
			'deleted'    => array(),
			'post_lock'  => 0,
		);

		\Elementor\Plugin::$instance = new \Elementor\Plugin();
	}

	/**
	 * @param int    $id     Post ID.
	 * @param string $status Status.
	 * @param string $type   Post type.
	 * @return void
	 */
	private function seed_document( $id, $status = 'draft', $type = 'page' ) {
		$GLOBALS['landtech_extras_unit']['posts'][ $id ] = (object) array(
			'ID'                => $id,
			'post_type'         => $type,
			'post_status'       => $status,
			'post_modified_gmt' => '2026-12-25 12:00:00',
		);
		$GLOBALS['landtech_extras_unit']['caps'][ 'edit_post:' . $id ] = true;

		$doc                = new \LandTech_Extras_Unit_Document();
		$doc->elements      = array(
			array(
				'id'       => 'sec1',
				'elType'   => 'section',
				'elements' => array(
					array(
						'id'       => 'col1',
						'elType'   => 'column',
						'elements' => array(
							array(
								'id'         => 'gal1',
								'elType'     => 'widget',
								'widgetType' => 'ltxe-gallery-filterable',
								'settings'   => array(
									'all_label' => 'All',
								),
							),
						),
					),
				),
			),
		);
		\Elementor\Plugin::$instance->documents->items[ $id ] = $doc;
	}

	/**
	 * @return array<string,mixed>
	 */
	private function widget_el() {
		return array(
			'id'         => 'new1',
			'elType'     => 'widget',
			'widgetType' => 'ltxe-gallery-filterable',
			'settings'   => array(),
			'elements'   => array(),
		);
	}

	public function test_collect_widgets_omits_core_heading() {
		$widgets = array();
		Agent_Documents::collect_widgets(
			array(
				array(
					'id'       => 'sec1',
					'elType'   => 'section',
					'elements' => array(
						array(
							'id'       => 'col1',
							'elType'   => 'column',
							'elements' => array(
								array(
									'id'         => 'w1',
									'elType'     => 'widget',
									'widgetType' => 'heading',
									'settings'   => array(
										'title' => 'Core heading',
									),
								),
								array(
									'id'         => 'w2',
									'elType'     => 'widget',
									'widgetType' => 'ltxe-gallery-filterable',
									'settings'   => array(
										'all_label'   => 'Everything',
										'webhook_url' => 'https://hooks.example.com/secret',
									),
								),
							),
						),
					),
				),
			),
			$widgets
		);

		$this->assertCount( 1, $widgets );
		$this->assertSame( 'ltxe-gallery-filterable', $widgets[0]['widget'] );
		$this->assertSame( 'Everything', $widgets[0]['settings']['all_label'] );
		$this->assertSame( '', $widgets[0]['settings']['webhook_url'] );
	}

	public function test_section_with_one_column_resolves_placement() {
		$tree = Agent_Documents::place_widget(
			array(
				array(
					'id'       => 'sec1',
					'elType'   => 'section',
					'elements' => array(
						array(
							'id'       => 'col1',
							'elType'   => 'column',
							'elements' => array(),
						),
					),
				),
			),
			$this->widget_el(),
			'sec1'
		);

		$this->assertIsArray( $tree );
		$this->assertSame( 'new1', $tree[0]['elements'][0]['elements'][0]['id'] );
		$this->assertSame( 'column', $tree[0]['elements'][0]['elType'] );
	}

	public function test_empty_section_is_rejected() {
		$result = Agent_Documents::place_widget(
			array(
				array(
					'id'       => 'sec1',
					'elType'   => 'section',
					'elements' => array(),
				),
			),
			$this->widget_el(),
			'sec1'
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_bad_placement', $result->code );
	}

	public function test_two_column_section_is_rejected() {
		$result = Agent_Documents::place_widget(
			array(
				array(
					'id'       => 'sec1',
					'elType'   => 'section',
					'elements' => array(
						array(
							'id'       => 'col1',
							'elType'   => 'column',
							'elements' => array(),
						),
						array(
							'id'       => 'col2',
							'elType'   => 'column',
							'elements' => array(),
						),
					),
				),
			),
			$this->widget_el(),
			'sec1'
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_bad_placement', $result->code );
	}

	public function test_fallback_does_not_place_widget_directly_in_section() {
		$tree = Agent_Documents::place_widget(
			array(
				array(
					'id'       => 'sec1',
					'elType'   => 'section',
					'elements' => array(
						array(
							'id'       => 'col1',
							'elType'   => 'column',
							'elements' => array(),
						),
					),
				),
			),
			$this->widget_el(),
			''
		);

		$this->assertIsArray( $tree );
		$this->assertSame( 'column', $tree[0]['elements'][0]['elType'] );
		$this->assertSame( 'new1', $tree[0]['elements'][0]['elements'][0]['id'] );
		$this->assertNotSame( 'widget', $tree[0]['elements'][0]['elType'] );
	}

	public function test_published_page_is_not_editable() {
		$this->seed_document( 21, 'publish' );
		$method = ( new ReflectionClass( Agent_Documents::class ) )->getMethod( 'get_editable_document' );
		$result = $method->invoke( null, 21 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_draft_only', $result->code );
	}

	public function test_non_page_draft_is_rejected() {
		$this->seed_document( 22, 'draft', 'post' );
		$method = ( new ReflectionClass( Agent_Documents::class ) )->getMethod( 'get_editable_document' );
		$result = $method->invoke( null, 22 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_bad_document', $result->code );
	}

	public function test_other_users_document_is_forbidden() {
		$this->seed_document( 23 );
		$GLOBALS['landtech_extras_unit']['caps']['edit_post:23'] = false;

		$result = Agent_Documents::get_document( 23 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_forbidden', $result->code );
	}

	public function test_invalid_update_leaves_document_unchanged() {
		$this->seed_document( 24 );
		$before = \Elementor\Plugin::$instance->documents->items[24]->elements;

		$result = Agent_Documents::update_widget_settings(
			24,
			'gal1',
			array(
				'unknown' => 'nope',
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_unknown_control', $result->code );
		$this->assertSame( $before, \Elementor\Plugin::$instance->documents->items[24]->elements );
		$this->assertSame( 0, \Elementor\Plugin::$instance->documents->items[24]->saves );
	}

	public function test_update_round_trip_saves_through_elementor() {
		$this->seed_document( 25 );

		$result = Agent_Documents::update_widget_settings(
			25,
			'gal1',
			array(
				'all_label' => 'Everything',
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( 1, \Elementor\Plugin::$instance->documents->items[25]->saves );
		$this->assertSame(
			'Everything',
			\Elementor\Plugin::$instance->documents->items[25]->elements[0]['elements'][0]['elements'][0]['settings']['all_label']
		);
	}

	public function test_duplicate_element_ids_are_rejected() {
		$this->seed_document( 26 );
		\Elementor\Plugin::$instance->documents->items[26]->elements[0]['elements'][0]['elements'][] = array(
			'id'         => 'gal1',
			'elType'     => 'widget',
			'widgetType' => 'ltxe-gallery-filterable',
			'settings'   => array(
				'all_label' => 'Copy',
			),
		);

		$result = Agent_Documents::update_widget_settings(
			26,
			'gal1',
			array(
				'all_label' => 'Everything',
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_bad_element', $result->code );
		$this->assertSame( 0, \Elementor\Plugin::$instance->documents->items[26]->saves );
	}

	public function test_insert_unknown_widget_does_not_save() {
		$this->seed_document( 27 );

		$result = Agent_Documents::insert_widget( 27, 'heading', array(), '' );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_unknown_widget', $result->code );
		$this->assertSame( 0, \Elementor\Plugin::$instance->documents->items[27]->saves );
	}

	public function test_rate_limit_blocks_after_fixed_window_budget() {
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_agent_writes_start_1'] = time();
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_agent_writes_count_1'] = 30;

		$method = ( new ReflectionClass( Agent_Documents::class ) )->getMethod( 'check_write_budget' );
		$result = $method->invoke( null );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_rate_limited', $result->code );
	}

	public function test_failed_write_does_not_consume_budget() {
		$this->seed_document( 28 );

		Agent_Documents::update_widget_settings(
			28,
			'gal1',
			array(
				'unknown' => 'nope',
			)
		);

		$this->assertSame( 0, (int) get_option( 'landtech_extras_agent_writes_count_1', 0 ) );
	}

	public function test_second_lock_acquire_is_rejected() {
		$this->assertTrue( Agent_Documents::acquire_document_lock( 30 ) );
		Agent_Documents::release_document_lock( 30 );

		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_agent_doc_30'] = array(
			'user_id' => 2,
			'token'   => 'other-request',
			'expires' => time() + 30,
		);

		$result = Agent_Documents::acquire_document_lock( 30 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_document_locked', $result->code );
	}

	public function test_insert_is_rejected_while_another_lock_is_held() {
		$this->seed_document( 31 );
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_agent_doc_31'] = array(
			'user_id' => 2,
			'token'   => 'other-request',
			'expires' => time() + 30,
		);

		$result = Agent_Documents::insert_widget( 31, 'ltxe-gallery-filterable', array(), '' );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_document_locked', $result->code );
		$this->assertSame( 0, \Elementor\Plugin::$instance->documents->items[31]->saves );
	}

	public function test_save_rechecks_post_lock() {
		$this->seed_document( 32 );
		$this->assertTrue( Agent_Documents::acquire_document_lock( 32 ) );
		$GLOBALS['landtech_extras_unit']['post_lock'] = 99;

		$method = ( new ReflectionClass( Agent_Documents::class ) )->getMethod( 'save_elements' );
		$result = $method->invoke( null, 32, array(), '' );
		Agent_Documents::release_document_lock( 32 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_document_locked', $result->code );
		$this->assertSame( 0, \Elementor\Plugin::$instance->documents->items[32]->saves );
	}

	public function test_expired_lock_can_be_reacquired() {
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_agent_doc_33'] = array(
			'user_id' => 2,
			'token'   => 'stale',
			'expires' => time() - 5,
		);

		$this->assertTrue( Agent_Documents::acquire_document_lock( 33 ) );
		Agent_Documents::release_document_lock( 33 );
		$this->assertFalse( get_option( 'landtech_extras_agent_doc_33', false ) );
	}

	public function test_failed_writes_throttle_audit_option_updates() {
		$this->seed_document( 34 );

		for ( $i = 0; $i < 35; $i++ ) {
			Agent_Documents::update_widget_settings(
				34,
				'gal1',
				array(
					'unknown' => 'nope',
				)
			);
		}

		$log = Agent_Documents::get_audit_log( 100 );
		$this->assertCount( 30, $log );
		$this->assertSame( 'landtech_extras_ability_unknown_control', $log[0]['result'] );
	}

	public function test_collect_widgets_redacts_labeled_webhook_control() {
		$widgets = array();
		Agent_Documents::collect_widgets(
			array(
				array(
					'id'         => 'w3',
					'elType'     => 'widget',
					'widgetType' => 'ltxe-gallery-filterable',
					'settings'   => array(
						'all_label' => 'Everything',
						'notify'    => array(
							'url' => 'https://hooks.example.com/form',
						),
					),
				),
			),
			$widgets
		);

		$this->assertCount( 1, $widgets );
		$this->assertSame( 'Everything', $widgets[0]['settings']['all_label'] );
		$this->assertSame( '', $widgets[0]['settings']['notify'] );
	}

	public function test_oversized_document_read_is_rejected() {
		$this->seed_document( 29 );
		\Elementor\Plugin::$instance->documents->items[29]->elements[0]['settings'] = array(
			'blob' => str_repeat( 'a', 500001 ),
		);

		$result = Agent_Documents::list_widgets( 29 );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'landtech_extras_ability_document_too_large', $result->code );
	}
}
