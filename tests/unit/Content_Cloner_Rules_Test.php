<?php
/**
 * Content Cloner pure rules: copied titles and meta-key filtering.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Tests\Unit;

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

/**
 * @covers \LandTechExtras\ContentCloner\Content_Cloner
 */
class Content_Cloner_Rules_Test extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/content-cloner/class-content-cloner.php';
	}

	/**
	 * @return array<string,array{0:string,1:string,2:string}>
	 */
	public function title_cases() {
		return array(
			'normal suffix'       => array( 'About Us', 'Copy', 'About Us (Copy)' ),
			'empty suffix'        => array( 'About Us', '', 'About Us' ),
			'suffix only'         => array( '', 'Copy', 'Copy' ),
			'whitespace trimmed'  => array( '  About Us  ', '  Copy  ', 'About Us (Copy)' ),
			'inner title spacing' => array( 'About  Us', 'Copy', 'About  Us (Copy)' ),
		);
	}

	/**
	 * @dataProvider title_cases
	 * @param string $original Original title.
	 * @param string $suffix   Suffix.
	 * @param string $expected Expected result.
	 * @return void
	 */
	public function test_build_title( $original, $suffix, $expected ) {
		$this->assertSame(
			$expected,
			\LandTechExtras\ContentCloner\Content_Cloner::build_title( $original, $suffix )
		);
	}

	/**
	 * @return array<string,array{0:string}>
	 */
	public function skipped_meta_keys() {
		return array(
			'edit lock'           => array( '_edit_lock' ),
			'edit last'           => array( '_edit_last' ),
			'elementor css'       => array( '_elementor_css' ),
			'elementor cache'     => array( '_elementor_element_cache' ),
			'elementor assets'    => array( '_elementor_page_assets' ),
			'old slug'            => array( '_wp_old_slug' ),
			'trash marker'        => array( '_wp_trash_meta_status' ),
			'transient'           => array( '_transient_ltxe_example' ),
			'cloner source'       => array( '_landtech_extras_content_cloner_source' ),
			'cloner creator'      => array( '_landtech_extras_content_cloner_created_by' ),
			'yoast canonical'     => array( '_yoast_wpseo_canonical' ),
			'yoast redirect'      => array( '_yoast_wpseo_redirect' ),
			'rank math canonical' => array( 'rank_math_canonical_url' ),
			'seopress redirect'   => array( '_seopress_redirections_enabled' ),
			'aioseo canonical'    => array( '_aioseo_canonical_url' ),
		);
	}

	/**
	 * @dataProvider skipped_meta_keys
	 * @param string $meta_key Meta key.
	 * @return void
	 */
	public function test_cache_identity_and_seo_pointer_keys_are_not_copied( $meta_key ) {
		$this->assertFalse(
			\LandTechExtras\ContentCloner\Content_Cloner::should_copy_meta_key( $meta_key, 'post' )
		);
	}

	/**
	 * @return array<string,array{0:string}>
	 */
	public function copied_meta_keys() {
		return array(
			'elementor data'    => array( '_elementor_data' ),
			'elementor settings' => array( '_elementor_page_settings' ),
			'elementor edit mode' => array( '_elementor_edit_mode' ),
			'page template'     => array( '_wp_page_template' ),
			'featured image'    => array( '_thumbnail_id' ),
			'yoast title'       => array( '_yoast_wpseo_title' ),
			'yoast description' => array( '_yoast_wpseo_metadesc' ),
			'rank math title'   => array( 'rank_math_title' ),
			'seopress title'    => array( '_seopress_titles_title' ),
			'acf value'         => array( 'field_about_hero' ),
			'ordinary custom'   => array( 'my_custom_meta' ),
		);
	}

	/**
	 * @dataProvider copied_meta_keys
	 * @param string $meta_key Meta key.
	 * @return void
	 */
	public function test_content_and_ordinary_meta_keys_are_copied( $meta_key ) {
		$this->assertTrue(
			\LandTechExtras\ContentCloner\Content_Cloner::should_copy_meta_key( $meta_key, 'post' )
		);
	}

	/**
	 * @return void
	 */
	public function test_empty_or_non_string_meta_key_is_not_copied() {
		$this->assertFalse( \LandTechExtras\ContentCloner\Content_Cloner::should_copy_meta_key( '', 'post' ) );
		$this->assertFalse( \LandTechExtras\ContentCloner\Content_Cloner::should_copy_meta_key( null, 'post' ) );
	}
}
