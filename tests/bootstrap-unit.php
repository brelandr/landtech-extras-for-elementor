<?php
/**
 * Standalone unit-test stubs for WordPress helpers used by parser classes.
 *
 * @package LandTechExtras
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant stub for standalone unit tests.
}

if ( ! function_exists( '__' ) ) {
	/**
	 * @param string $text   Text.
	 * @param string $domain Domain.
	 * @return string
	 */
	function __( $text, $domain = 'default' ) {
		unset( $domain );
		return $text;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * @param mixed $data Data.
	 * @return string|false
	 */
	function wp_json_encode( $data ) {
		return json_encode( $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- test stub only.
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * @param string $str Raw.
	 * @return string
	 */
	function sanitize_textarea_field( $str ) {
		$str = wp_strip_all_tags( (string) $str );
		return trim( $str );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * @param string $hook  Hook name.
	 * @param mixed  $value Value.
	 * @return mixed
	 */
	function apply_filters( $hook, $value, ...$args ) {
		unset( $hook, $args );
		return $value;
	}
}

if ( ! isset( $GLOBALS['landtech_extras_unit'] ) ) {
	$GLOBALS['landtech_extras_unit'] = array(
		'options'     => array(),
		'transients'  => array(),
		'posts'       => array(),
		'caps'        => array(),
		'user_id'     => 1,
		'actions'     => array(),
		'inserted'    => array(),
		'deleted'     => array(),
	);
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * @param string $key     Option name.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_option( $key, $default = false ) {
		if ( array_key_exists( $key, $GLOBALS['landtech_extras_unit']['options'] ) ) {
			return $GLOBALS['landtech_extras_unit']['options'][ $key ];
		}
		return $default;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	/**
	 * @param string $key      Option name.
	 * @param mixed  $value    Value.
	 * @param string $deprecated Deprecated.
	 * @param mixed  $autoload Autoload.
	 * @return bool
	 */
	function add_option( $key, $value = '', $deprecated = '', $autoload = null ) {
		unset( $deprecated, $autoload );
		if ( array_key_exists( $key, $GLOBALS['landtech_extras_unit']['options'] ) ) {
			return false;
		}
		$GLOBALS['landtech_extras_unit']['options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	/**
	 * @param string $key Option name.
	 * @return bool
	 */
	function delete_option( $key ) {
		unset( $GLOBALS['landtech_extras_unit']['options'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * @param string $key      Option name.
	 * @param mixed  $value    Value.
	 * @param mixed  $autoload Autoload.
	 * @return bool
	 */
	function update_option( $key, $value, $autoload = null ) {
		unset( $autoload );
		$GLOBALS['landtech_extras_unit']['options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	/**
	 * @param string $key Transient name.
	 * @return mixed
	 */
	function get_transient( $key ) {
		return array_key_exists( $key, $GLOBALS['landtech_extras_unit']['transients'] )
			? $GLOBALS['landtech_extras_unit']['transients'][ $key ]
			: false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/**
	 * @param string $key   Transient name.
	 * @param mixed  $value Value.
	 * @param int    $ttl   TTL.
	 * @return bool
	 */
	function set_transient( $key, $value, $ttl = 0 ) {
		unset( $ttl );
		$GLOBALS['landtech_extras_unit']['transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	/**
	 * @param string $key Transient name.
	 * @return bool
	 */
	function delete_transient( $key ) {
		unset( $GLOBALS['landtech_extras_unit']['transients'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	/**
	 * @param string $cap Capability.
	 * @param mixed  $id  Optional object ID.
	 * @return bool
	 */
	function current_user_can( $cap, $id = null ) {
		$key = (string) $cap;
		if ( null !== $id ) {
			$key .= ':' . (string) $id;
		}
		if ( array_key_exists( $key, $GLOBALS['landtech_extras_unit']['caps'] ) ) {
			return (bool) $GLOBALS['landtech_extras_unit']['caps'][ $key ];
		}
		return ! empty( $GLOBALS['landtech_extras_unit']['caps'][ $cap ] );
	}
}

if ( ! function_exists( 'get_current_user_id' ) ) {
	/**
	 * @return int
	 */
	function get_current_user_id() {
		return (int) $GLOBALS['landtech_extras_unit']['user_id'];
	}
}

if ( ! function_exists( 'get_post' ) ) {
	/**
	 * @param int $post_id Post ID.
	 * @return object|null
	 */
	function get_post( $post_id ) {
		$post_id = (int) $post_id;
		return isset( $GLOBALS['landtech_extras_unit']['posts'][ $post_id ] )
			? $GLOBALS['landtech_extras_unit']['posts'][ $post_id ]
			: null;
	}
}

if ( ! function_exists( 'get_post_field' ) ) {
	/**
	 * @param string $field   Field.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	function get_post_field( $field, $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! isset( $post->{$field} ) ) {
			return '';
		}
		return (string) $post->{$field};
	}
}

if ( ! function_exists( 'do_action' ) ) {
	/**
	 * @param string $hook Hook name.
	 * @param mixed  ...$args Args.
	 * @return void
	 */
	function do_action( $hook, ...$args ) {
		$GLOBALS['landtech_extras_unit']['actions'][] = array(
			'hook' => $hook,
			'args' => $args,
		);
	}
}

if ( ! function_exists( 'wp_register_ability' ) ) {
	/**
	 * @return void
	 */
	function wp_register_ability() {}
}

if ( ! function_exists( 'did_action' ) ) {
	/**
	 * @param string $hook Hook name.
	 * @return int
	 */
	function did_action( $hook ) {
		return ! empty( $GLOBALS['landtech_extras_unit']['did'][ $hook ] ) ? 1 : 0;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	/**
	 * @param string $text   Text.
	 * @param string $domain Domain.
	 * @return string
	 */
	function esc_html__( $text, $domain = 'default' ) {
		return esc_html( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'wp_date' ) ) {
	/**
	 * @param string   $format    Format.
	 * @param int|null $timestamp Timestamp.
	 * @return string
	 */
	function wp_date( $format, $timestamp = null ) {
		return gmdate( (string) $format, null === $timestamp ? time() : (int) $timestamp );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_rand' ) ) {
	/**
	 * @return int
	 */
	function wp_rand() {
		return 123456;
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function admin_url( $path = '' ) {
		return 'https://example.com/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'wp_insert_post' ) ) {
	/**
	 * @param array<string,mixed> $postarr Post data.
	 * @param bool                $wp_error Whether to return WP_Error.
	 * @return int
	 */
	function wp_insert_post( $postarr, $wp_error = false ) {
		unset( $wp_error );
		$id = 100 + count( $GLOBALS['landtech_extras_unit']['posts'] );
		$post                     = (object) $postarr;
		$post->ID                 = $id;
		$post->post_modified_gmt  = '2026-12-25 12:00:00';
		$GLOBALS['landtech_extras_unit']['posts'][ $id ] = $post;
		$GLOBALS['landtech_extras_unit']['inserted'][]   = $id;
		return $id;
	}
}

if ( ! function_exists( 'wp_delete_post' ) ) {
	/**
	 * @param int  $post_id Post ID.
	 * @param bool $force   Force delete.
	 * @return object|false
	 */
	function wp_delete_post( $post_id, $force = false ) {
		unset( $force );
		$GLOBALS['landtech_extras_unit']['deleted'][] = (int) $post_id;
		unset( $GLOBALS['landtech_extras_unit']['posts'][ (int) $post_id ] );
		return true;
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	/**
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param mixed  $value   Value.
	 * @return bool
	 */
	function update_post_meta( $post_id, $key, $value ) {
		unset( $post_id, $key, $value );
		return true;
	}
}

if ( ! function_exists( 'wp_check_post_lock' ) ) {
	/**
	 * @param int $post_id Post ID.
	 * @return int|false
	 */
	function wp_check_post_lock( $post_id ) {
		unset( $post_id );
		return ! empty( $GLOBALS['landtech_extras_unit']['post_lock'] )
			? (int) $GLOBALS['landtech_extras_unit']['post_lock']
			: false;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * @param string $url       URL.
	 * @param int    $component Component.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- test stub only.
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param string $str Raw.
	 * @return string
	 */
	function sanitize_text_field( $str ) {
		return trim( wp_strip_all_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * @param string $str Raw.
	 * @return string
	 */
	function wp_strip_all_tags( $str ) {
		$str = preg_replace( '/<[^>]*>/', '', (string) $str );
		return trim( html_entity_decode( $str, ENT_QUOTES, 'UTF-8' ) );
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * @param mixed $maybeint Value.
	 * @return int
	 */
	function absint( $maybeint ) {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * @param string $key Raw key.
	 * @return string
	 */
	function sanitize_key( $key ) {
		$key = strtolower( (string) $key );
		return preg_replace( '/[^a-z0-9_\-]/', '', $key );
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * @param string $data HTML.
	 * @return string
	 */
	function wp_kses_post( $data ) {
		return preg_replace( '/<(?!\/?(p|a|strong|em|b|i|br)\b)[^>]*>/i', '', (string) $data );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url_raw( $url ) {
		$url   = html_entity_decode( trim( (string) $url ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$probe = strtolower( (string) preg_replace( '/\s+/', '', $url ) );
		if ( preg_match( '#^(javascript|data|vbscript):#', $probe ) ) {
			return '';
		}
		$clean = filter_var( $url, FILTER_SANITIZE_URL );

		return is_string( $clean ) ? $clean : '';
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal WP_Error stub.
	 */
	class WP_Error { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- WordPress core class stub for standalone unit tests.
		/**
		 * @var string
		 */
		public $code;

		/**
		 * @param string $code    Code.
		 * @param string $message Message.
		 * @param mixed  $data    Data.
		 */
		public function __construct( $code = '', $message = '', $data = null ) {
			unset( $message, $data );
			$this->code = $code;
		}

		/**
		 * @return string
		 */
		public function get_error_code() {
			return $this->code;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	/**
	 * @param mixed $thing Value.
	 * @return bool
	 */
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

require_once __DIR__ . '/unit-elementor-stubs.php';

