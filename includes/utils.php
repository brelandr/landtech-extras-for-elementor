<?php
// Modified and maintained by Land Tech Web Designs (2026) under the GPLv3 license.
namespace LandTechExtras;

// Elementor Classes
use Elementor\Widget_Button;

// Elementor Pro Classes
use ElementorPro\Plugin;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Utils {

	/**
	 * Fetches available post types
	 *
	 * @since 2.0.0
	 */
	public static function get_public_post_types_options( $singular = false, $any = false, $args = [] ) {
		$defaults = [
			'show_in_nav_menus' => true,
		];

		$post_types = [];
		$post_type_args = wp_parse_args( $args, $defaults );

		if ( $any ) $post_types['any'] = __( 'Any', 'landtech-extras-for-elementor' );

		if ( ! function_exists( 'get_post_types' ) )
			return $post_types;

		$_post_types = get_post_types( $post_type_args, 'objects' );

		foreach ( $_post_types as $post_type => $object ) {
			$post_types[ $post_type ] = $singular ? $object->labels->singular_name : $object->label;
		}

		return $post_types;
	}

	/**
	 * Get Taxonomies Options
	 *
	 * Fetches available taxonomies
	 *
	 * @since 2.0.0
	 */
	public static function get_taxonomies_options( $post_type = false ) {

		$options = [];

		if ( ! $post_type ) {
			// Get all available taxonomies
			$taxonomies = get_taxonomies( array(
				'show_in_nav_menus' => true
			), 'objects' );
		} else {
			$taxonomies = get_object_taxonomies( $post_type, 'objects' );
		}

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! $taxonomy->publicly_queryable ) {
				continue;
			}

			$options[ $taxonomy->name ] = $taxonomy->label;
		}

		if ( empty( $options ) ) {
			$options[0] = __( 'No taxonomies found', 'landtech-extras-for-elementor' );
			return $options;
		}

		return $options;
	}

	/**
	 * Get Taxonomies Labels
	 *
	 * Fetches labels for given taxonomy
	 *
	 * @since 2.1.0
	 */
	public static function get_taxonomy_labels( $taxonomy = '' ) {

		if ( ! $taxonomy || '' === $taxonomy )
			return false;

		$labels = false;
		$taxonomy_object = get_taxonomy( $taxonomy );

		if ( $taxonomy_object && is_object( $taxonomy_object ) ) {
			$labels = $taxonomy_object->labels;
		}

		return $labels;
	}

	/**
	 * Get Terms Options
	 * 
	 * Retrieve the terms options array for a control
	 *
	 * @since  1.6.0
	 * @param  taxonomy  	The taxonomy for the terms
	 * @param  key|string 	The key to use when building the options. Can be 'slug' or 'id'
	 * @param  all|bool  	The string to use for the first option. Can be false to disable. Default: true
	 * @return array
	 */
	public static function get_terms_options( $taxonomy, $key = 'slug', $all = true, $extra_args = array() ) {

		static $cache = array();

		if ( false !== $all ) {
			$all = ( true === $all ) ? __( 'All', 'landtech-extras-for-elementor' ) : $all;
			$options = [ '' => $all ];
		} else {
			$options = array();
		}

		$cache_key = $taxonomy . '|' . $key . '|' . wp_json_encode( $extra_args );
		if ( isset( $cache[ $cache_key ] ) ) {
			return array_merge( $options, $cache[ $cache_key ] );
		}

		$term_args = array_merge(
			array(
				'taxonomy'               => $taxonomy,
				'hide_empty'             => false,
				'update_term_meta_cache' => false,
			),
			$extra_args
		);

		$terms = get_terms( $term_args );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			$options[ '' ] = sprintf( __( 'No terms found', 'landtech-extras-for-elementor' ), $taxonomy );
			return $options;
		}

		$term_options = array();
		foreach ( $terms as $term ) {
			$term_key = ( 'id' === $key ) ? $term->term_id : $term->slug;
			$term_options[ $term_key ] = $term->name;
		}

		$cache[ $cache_key ] = $term_options;

		return array_merge( $options, $term_options );
	}

	/**
	 * Get Terms
	 *
	 * Retrieve a list of terms for specific taxonomies
	 *
	 * @since  1.6.0
	 * @return array
	 */
	public static function get_terms( $taxonomies = [] ) {
		$_terms = [];

		if ( empty( $taxonomies ) )
			return false;

		if ( is_array( $taxonomies ) ) {
			foreach( $taxonomies as $taxonomy ) {
				$terms = get_the_terms( get_the_ID(), $taxonomy );

				if ( empty( $terms ) )
					continue;

				foreach( $terms as $term ) { $_terms[] = $term; }
			}
		} else {
			$_terms = get_the_terms( get_the_ID(), $taxonomies );
		}

		if ( ! $_terms || $_terms instanceof \WP_Error ) {
			return false;
		}

		return $_terms;

	}

	/**
	 * Fetches available pages
	 *
	 * @since 2.0.0
	 */
	public static function get_pages_options() {

		$options = [];

		$pages = get_pages( array(
			'hierarchical' => false,
		) );

		if ( empty( $pages ) ) {
			$options[ '' ] = __( 'No pages found', 'landtech-extras-for-elementor' );
			return $options;
		}

		foreach ( $pages as $page ) {
			$options[ $page->ID ] = $page->post_title;
		}

		return $options;
	}

	/**
	 * Fetches available users
	 *
	 * @since 2.0.0
	 */
	public static function get_users_options() {

		$options = [];

		$users = get_users( array(
			'fields' => [ 'ID', 'display_name' ],
		) );

		if ( empty( $users ) ) {
			$options[ '' ] = __( 'No users found', 'landtech-extras-for-elementor' );
			return $options;
		}

		foreach ( $users as $user ) {
			$options[ $user->ID ] = $user->display_name;
		}

		return $options;
	}

	/**
	 * Get category with highest number of parents
	 * from a given list
	 *
	 * @since 2.0.0
	 */
	public static function get_most_parents_category( $categories = [] ) {

		$counted_cats = [];

		if ( ! is_array( $categories ) )
			return $categories;

		foreach ( $categories as $category ) {
			$category_parents = get_category_parents( $category->term_id, false, ',' );
			$category_parents = explode( ',', $category_parents );
			$counted_cats[ $category->term_id ] = count( $category_parents );
		}

		arsort( $counted_cats );
		reset( $counted_cats );

		return key( $counted_cats );
	}

	/**
	 * Recursively sort an array of taxonomy terms hierarchically. Child categories will be
	 * placed under a 'children' member of their parent term.
	 *
	 * @since 2.2.6
	 *
	 * @param Array   $cats     taxonomy term objects to sort
	 * @param Array   $into     result array to put them in
	 * @param integer $parentId the current parent ID to put them in
	 */
	public static function sort_terms_hierarchicaly( Array &$cats, Array &$into, $parentId = 0 ) {
	    foreach ( $cats as $i => $cat ) {
	        if ( $cat->parent == $parentId ) {
	            $into[ $cat->term_id ] = $cat;
	            unset( $cats[ $i ] );
	        }
	    }

	    foreach ( $into as $topCat ) {
	        $topCat->children = [];
	        self::sort_terms_hierarchicaly( $cats, $topCat->children, $topCat->term_id );
	    }
	}

	/**
	 * Retrieve tooltip selectors for background color
	 * from a given list
	 *
	 * @since 2.0.0
	 */
	public static function get_tooltip_background_selectors( $prefix = '.ee-tooltip.ee-tooltip-{{ID}}' ) {

		return [
			$prefix => 'background-color: {{VALUE}};',
			$prefix . '.to--top.at--center:after,' .
			$prefix . '.to--left.at--top:after,' .
			$prefix . '.to--right.at--top:after' => 'border-top-color: {{VALUE}};',

			$prefix . '.to--left.at--center:after,' .
			$prefix . '.to--top.at--left:after,' .
			$prefix . '.to--bottom.at--left:after' => 'border-left-color: {{VALUE}};',

			$prefix . '.to--right.at--center:after,' .
			$prefix . '.to--bottom.at--right:after,' .
			$prefix . '.to--top.at--right:after' => 'border-right-color: {{VALUE}};',

			$prefix . '.to--bottom.at--center:after,' .
			$prefix . '.to--right.at--bottom:after,' .
			$prefix . '.to--left.at--bottom:after' => 'border-bottom-color: {{VALUE}};',
		];
	}

	/**
	 * Retrieve tooltip selectors for background color
	 * from a given list
	 *
	 * @since 2.1.0
	 */
	public static function get_placeholder_selectors( $prefix = '.ee-tooltip.ee-tooltip-{{ID}}', $properties = null ) {

		if ( ! $properties )
			return
				$prefix . '::-webkit-input-placeholder, ' .
				$prefix . ':-moz-placeholder, ' .
				$prefix . '::-moz-placeholder, ' .
				$prefix . ':-ms-input-placeholder, ' .
				$prefix . '::placeholder';

		return [
			$prefix . '::-webkit-input-placeholder' => $properties,
			$prefix . ':-moz-placeholder' 			=> $properties,
			$prefix . '::-moz-placeholder' 			=> $properties,
			$prefix . ':-ms-input-placeholder' 		=> $properties,
			$prefix . '::placeholder' 				=> $properties,
		];
	}

	/**
	 * Constrain search query for posts by searching only in post titles
	 *
	 * @since 2.2.0
	 */
	public static function posts_where_by_title_name( $where, &$wp_query ) {
		global $wpdb;
		$s_raw = $wp_query->get( 'search_title_name' );

		if ( ! is_scalar( $s_raw ) ) {
			return $where;
		}

		$s = sanitize_text_field( wp_unslash( (string) $s_raw ) );
		if ( '' === $s ) {
			return $where;
		}

		$s_like = '%' . $wpdb->esc_like( $s ) . '%';
		$where .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_name LIKE %s )",
			$s_like,
			$s_like
		);

		return $where;
	}

	/**
	 * Compare conditions.
	 *
	 * Checks two values against an operator
	 *
	 * @since 2.0.0
	 * @access protected
	 * @static
	 *
	 * @param mixed  $left_value  First value to compare.
	 * @param mixed  $right_value Second value to compare.
	 * @param string $operator    Comparison operator.
	 *
	 * @return bool
	 */
	public static function compare( $left_value, $right_value, $operator ) {
		switch ( $operator ) {
			case 'is':
				return $left_value == $right_value;
			case 'not':
				return $left_value != $right_value;
			default:
				return $left_value === $right_value;
		}
	}

	/**
	 * Get Button Sizes
	 * 
	 * Get the button sizes from the Elementor default Button widget
	 *
	 * @since  2.1.0
	 * @return array
	 */
	public static function get_button_sizes() {
		return Widget_Button::get_button_sizes();
	}

	/**
	 * Elementor
	 * 
	 * Retrieves the elementor plugin instance
	 *
	 * @since  2.1.0
	 * @return \Elementor\Plugin|$instace
	 */
	public static function elementor() {
		return \Elementor\Plugin::$instance;
	}

	/**
	 * Get ACF Options Pages Ids
	 * 
	 * List of ids of  all options pages registered
	 *
	 * @since  2.2.33
	 * @return array
	 */
	public static function get_acf_options_pages_ids() {
		$options_page_groups_ids = [];

		if ( function_exists( 'acf_options_page' ) ) {
			$pages = acf_options_page()->get_pages();
			foreach ( $pages as $slug => $page ) {
				$options_page_groups = acf_get_field_groups( [
					'options_page' => $slug,
				] );

				foreach ( $options_page_groups as $options_page_group ) {
					$options_page_groups_ids[] = $options_page_group['ID'];
				}
			}
		}

		return $options_page_groups_ids;
	}

	/**
	 * Get Elementor Pro Locked Html
	 * 
	 * Returns the markup to display when a feature requires Elementor Pro
	 *
	 * @since  2.1.0
	 * @return \Elementor\Plugin|$instace
	 */
	public static function get_elementor_pro_locked_html() {
		return '<div class="elementor-nerd-box">
			<i class="elementor-nerd-box-icon eicon-hypster"></i>
			<div class="elementor-nerd-box-title">' .
				__( 'Oups, hang on!', 'landtech-extras-for-elementor' ) .
			'</div>
			<div class="elementor-nerd-box-message">' .
				__( 'This feature is only available if you have Elementor Pro.', 'landtech-extras-for-elementor' ) .
			'</div>
			<a class="elementor-nerd-box-link elementor-button elementor-button-default elementor-go-pro" href="https://elementor.com/pro/" target="_blank">' .
			__( 'Go Pro', 'landtech-extras-for-elementor' ) .
			'</a>
		</div>';
	}
}

/**
 * Excerpt length default for Elementor controls (honors `excerpt_length` filters).
 *
 * @return int
 */
function landtech_extras_get_default_excerpt_length_for_control() {
	return (int) apply_filters( 'excerpt_length', 25 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter API.
}

/**
 * Whether sanitized SVG uploads are enabled in plugin settings.
 *
 * @since 2.2.96
 *
 * @return bool
 */
function landtech_extras_svg_uploads_enabled() {
	$options = get_option( 'landtech_extras_advanced', array() );

	return is_array( $options ) && isset( $options['enable_svg_uploads'] ) && 'yes' === $options['enable_svg_uploads'];
}

/**
 * Link URL safe to store in an Elementor render attribute.
 *
 * Elementor escapes that attribute with esc_attr(), which keeps a javascript: URL.
 * Decode entities and let esc_url_raw() drop script schemes, including ones that hide
 * whitespace inside the scheme. The returned value is not HTML-encoded, so Elementor
 * can escape it once.
 *
 * @param mixed $url Raw link value.
 * @return string
 */
function landtech_extras_safe_href( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	$url = html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return esc_url_raw( $url );
}
