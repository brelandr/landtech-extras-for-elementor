<?php
/**
 * Link sanitizer used by popup and other widget href sinks.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Tests\Unit;

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

/**
 * @covers ::landtech_extras_safe_href
 */
class Safe_Href_Test extends TestCase {

	/**
	 * @return void
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/safe-href.php';
	}

	/**
	 * @return array<string, array{0:string}>
	 */
	public function dangerous_urls() {
		return array(
			'javascript'          => array( 'javascript:alert(1)' ),
			'javascript spaced'   => array( 'java script:alert(1)' ),
			'javascript entity'   => array( 'javascript&#58;alert(1)' ),
			'javascript newline'  => array( "java\nscript:alert(1)" ),
			'data html'           => array( 'data:text/html,<script>alert(1)</script>' ),
			'vbscript'            => array( 'vbscript:msgbox(1)' ),
		);
	}

	/**
	 * @dataProvider dangerous_urls
	 * @param string $url Dangerous URL.
	 * @return void
	 */
	public function test_rejects_executable_urls( $url ) {
		$this->assertSame( '', landtech_extras_safe_href( $url ) );
	}

	/**
	 * @return void
	 */
	public function test_keeps_https_and_fragment_urls() {
		$this->assertSame( 'https://www.youtube.com/watch?v=9uOETcuFjbE', landtech_extras_safe_href( 'https://www.youtube.com/watch?v=9uOETcuFjbE' ) );
		$this->assertSame( '#ltxe_popup__trigger-abc', landtech_extras_safe_href( '#ltxe_popup__trigger-abc' ) );
	}

	/**
	 * @return void
	 */
	public function test_popup_render_uses_safe_href() {
		$src = (string) file_get_contents( dirname( __DIR__, 2 ) . '/modules/popup/widgets/popup.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- unit test reads local plugin source.
		$this->assertStringContainsString( 'landtech_extras_safe_href', $src );
		$this->assertStringContainsString( 'safe_http_href', $src );
		$this->assertStringNotContainsString( "\$content_link = \$settings['popup_video_url']", $src );
		$this->assertStringNotContainsString( "\$content_link = \$settings['popup_map_url']", $src );
	}

	/**
	 * @dataProvider dangerous_urls
	 * @param string $url Dangerous URL.
	 * @return void
	 */
	public function test_popup_http_gate_rejects_executable_urls( $url ) {
		$safe = landtech_extras_safe_href( $url );
		if ( '' !== $safe && ! preg_match( '#^https?://#i', $safe ) ) {
			$safe = '';
		}
		$this->assertSame( '', $safe );
	}
}
