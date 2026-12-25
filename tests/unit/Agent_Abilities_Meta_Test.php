<?php
/**
 * Agent ability registration meta.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Tests\Unit;

use LandTechExtras\Abilities\Agent_Abilities;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

/**
 * @covers \LandTechExtras\Abilities\Agent_Abilities
 */
class Agent_Abilities_Meta_Test extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/abilities/class-agent-abilities.php';
		$GLOBALS['landtech_extras_unit']['options'] = array();
		$GLOBALS['landtech_extras_unit']['caps']    = array();
		$GLOBALS['landtech_extras_unit']['did']     = array();
	}

	/**
	 * Phase 1 abilities must be visible to the authenticated Abilities REST API.
	 *
	 * @return void
	 */
	public function test_meta_exposes_abilities_in_rest_and_mcp() {
		$method = ( new ReflectionClass( Agent_Abilities::class ) )->getMethod( 'meta' );
		$meta   = $method->invoke( null, true, false, true );

		$this->assertTrue( $meta['show_in_rest'] );
		$this->assertTrue( $meta['mcp']['public'] );
		$this->assertTrue( $meta['annotations']['readonly'] );
		$this->assertFalse( $meta['annotations']['destructive'] );
		$this->assertTrue( $meta['annotations']['idempotent'] );
	}

	/**
	 * @return void
	 */
	private function enable_runtime() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			/**
			 * @return void
			 */
			function wp_register_ability() {}
		}
		$GLOBALS['landtech_extras_unit']['did']['elementor/loaded'] = 1;
		if ( ! class_exists( '\Elementor\Plugin', false ) ) {
			$this->fail( 'Elementor plugin stub is missing from the unit bootstrap.' );
		}
		\Elementor\Plugin::$instance = new \Elementor\Plugin();
	}

	public function test_opt_in_off_denies_permissions() {
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_advanced'] = array(
			'agent_abilities' => 'no',
		);
		$GLOBALS['landtech_extras_unit']['caps']['edit_posts'] = true;
		$GLOBALS['landtech_extras_unit']['caps']['edit_pages'] = true;
		$this->enable_runtime();

		$this->assertFalse( Agent_Abilities::permission_edit_posts() );
		$this->assertFalse( Agent_Abilities::permission_create_draft() );
	}

	public function test_subscriber_cannot_list_or_create() {
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_advanced'] = array(
			'agent_abilities' => 'yes',
		);
		$GLOBALS['landtech_extras_unit']['caps'] = array();
		$this->enable_runtime();

		$this->assertFalse( Agent_Abilities::permission_edit_posts() );
		$this->assertFalse( Agent_Abilities::permission_create_draft() );
		$this->assertFalse(
			Agent_Abilities::permission_edit_document(
				array(
					'document_id' => 12,
				)
			)
		);
	}

	public function test_editor_can_create_draft_when_opted_in() {
		$GLOBALS['landtech_extras_unit']['options']['landtech_extras_advanced'] = array(
			'agent_abilities' => 'yes',
		);
		$GLOBALS['landtech_extras_unit']['caps']['edit_posts'] = true;
		$GLOBALS['landtech_extras_unit']['caps']['edit_pages'] = true;
		$GLOBALS['landtech_extras_unit']['caps']['edit_post:12'] = true;
		$this->enable_runtime();

		$this->assertTrue( Agent_Abilities::permission_edit_posts() );
		$this->assertTrue( Agent_Abilities::permission_create_draft() );
		$this->assertTrue(
			Agent_Abilities::permission_edit_document(
				array(
					'document_id' => 12,
				)
			)
		);
	}
}
