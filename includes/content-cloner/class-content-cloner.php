<?php
/**
 * Safe single-item cloning for posts, pages, products, and custom post types.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\ContentCloner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content cloner service.
 *
 * The free action always creates a draft. Premium layers can change status and
 * author defaults through the duplicate_args filter.
 */
final class Content_Cloner {

	const META_SOURCE_ID  = '_landtech_extras_content_cloner_source';
	const META_CREATED_BY = '_landtech_extras_content_cloner_created_by';

	/**
	 * Shared WooCommerce admin duplicate handler.
	 *
	 * @var \WC_Admin_Duplicate_Product|null
	 */
	private static $woocommerce_duplicator = null;

	/**
	 * Clone a single post as a new item.
	 *
	 * @param int                 $source_id Source post ID.
	 * @param array<string,mixed> $args      Optional clone arguments.
	 * @return int|\WP_Error New post ID on success.
	 */
	public static function duplicate( $source_id, $args = array() ) {
		$source_id = absint( $source_id );
		$source    = get_post( $source_id );

		if ( ! $source instanceof \WP_Post ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_source_missing',
				__( 'The item to clone could not be found.', 'landtech-extras-for-elementor' )
			);
		}

		if ( in_array( $source->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_source_status',
				__( 'This item cannot be cloned in its current status.', 'landtech-extras-for-elementor' )
			);
		}

		if ( ! Settings::is_post_type_enabled( $source->post_type ) ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_disabled',
				__( 'Cloning is not enabled for this post type.', 'landtech-extras-for-elementor' )
			);
		}

		if ( ! self::user_can_duplicate( $source ) ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_forbidden',
				__( 'You do not have permission to clone this item.', 'landtech-extras-for-elementor' )
			);
		}

		$args = wp_parse_args(
			$args,
			array(
				'post_status'  => 'draft',
				'post_author'  => get_current_user_id(),
				'title_suffix' => Settings::get_title_suffix(),
				'post_parent'  => null,
			)
		);

		/**
		 * Filters clone arguments before the copy is created.
		 *
		 * @param array<string,mixed> $args      Clone arguments.
		 * @param \WP_Post            $source    Source post.
		 * @param int                 $source_id Source post ID.
		 */
		$args = apply_filters( 'landtech_extras/content_cloner/duplicate_args', $args, $source, $source_id );
		$args = self::normalize_args( $args, $source );

		$parent = self::resolve_parent( $args['post_parent'], $source );

		if ( is_wp_error( $parent ) ) {
			return $parent;
		}

		/**
		 * Fires before a clone is created.
		 *
		 * @param int                 $source_id Source post ID.
		 * @param \WP_Post            $source    Source post.
		 * @param array<string,mixed> $args      Clone arguments.
		 */
		do_action( 'landtech_extras/content_cloner/before_duplicate', $source_id, $source, $args );

		if ( self::is_woocommerce_product( $source ) ) {
			$new_id = self::duplicate_product( $source, $args );
		} else {
			$new_id = self::duplicate_post( $source, $args, $parent );
		}

		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		update_post_meta( $new_id, self::META_SOURCE_ID, $source_id );
		update_post_meta( $new_id, self::META_CREATED_BY, get_current_user_id() );

		/**
		 * Fires after a clone has been created.
		 *
		 * @param int                 $new_id    New post ID.
		 * @param int                 $source_id Source post ID.
		 * @param \WP_Post            $source    Source post.
		 * @param array<string,mixed> $args      Clone arguments.
		 */
		do_action( 'landtech_extras/content_cloner/after_duplicate', $new_id, $source_id, $source, $args );

		return (int) $new_id;
	}

	/**
	 * Whether the current user may clone a post.
	 *
	 * @param int|\WP_Post $source Source post or ID.
	 * @return bool
	 */
	public static function user_can_duplicate( $source ) {
		$source = $source instanceof \WP_Post ? $source : get_post( absint( $source ) );

		if ( ! $source instanceof \WP_Post ) {
			return false;
		}

		$post_type = get_post_type_object( $source->post_type );

		if ( ! $post_type || ! Settings::is_post_type_enabled( $source->post_type ) ) {
			return false;
		}

		$create_capability = isset( $post_type->cap->create_posts ) ? $post_type->cap->create_posts : $post_type->cap->edit_posts;

		return current_user_can( 'edit_post', $source->ID ) && current_user_can( $create_capability );
	}

	/**
	 * Build the copied title.
	 *
	 * @param string $original Source title.
	 * @param string $suffix   Optional suffix without parentheses.
	 * @return string
	 */
	public static function build_title( $original, $suffix ) {
		$original = trim( (string) $original );
		$suffix   = trim( (string) $suffix );

		if ( '' === $suffix ) {
			return $original;
		}

		if ( '' === $original ) {
			return $suffix;
		}

		return $original . ' (' . $suffix . ')';
	}

	/**
	 * Decide whether an ordinary post-meta key belongs on a clone.
	 *
	 * @param string $meta_key  Meta key.
	 * @param string $post_type Source post type.
	 * @return bool
	 */
	public static function should_copy_meta_key( $meta_key, $post_type = '' ) {
		if ( ! is_string( $meta_key ) || '' === $meta_key ) {
			return false;
		}

		$excluded = array(
			'_elementor_css',
			'_elementor_element_cache',
			'_elementor_page_assets',
			'_elementor_oembed_cache',
			'_wp_attached_file',
			'_wp_attachment_metadata',
			'_wp_old_date',
			'_wp_old_status',
			'_wp_old_slug',
			'_encloseme',
			'_pingme',
			'_landtech_extras_content_cloner_source',
			'_landtech_extras_content_cloner_created_by',
		);

		if ( in_array( $meta_key, $excluded, true ) ) {
			return false;
		}

		if ( preg_match( '/^(_edit_|_wp_trash_meta_|_wp_old_|_transient_|_site_transient_|_landtech_extras_content_cloner_)/', $meta_key ) ) {
			return false;
		}

		$is_seo_key = 0 === strpos( $meta_key, '_yoast_wpseo_' )
			|| 0 === strpos( $meta_key, 'rank_math_' )
			|| 0 === strpos( $meta_key, '_seopress_' )
			|| 0 === strpos( $meta_key, '_aioseo_' );

		if ( $is_seo_key && ( false !== strpos( $meta_key, 'canonical' ) || false !== strpos( $meta_key, 'redirect' ) ) ) {
			return false;
		}

		/**
		 * Filters whether a specific meta key is copied.
		 *
		 * @param bool   $copy      Default true for an ordinary key.
		 * @param string $meta_key  Meta key.
		 * @param string $post_type Source post type.
		 */
		return (bool) apply_filters( 'landtech_extras/content_cloner/copy_meta_key', true, $meta_key, $post_type );
	}

	/**
	 * Normalize untrusted values after filters.
	 *
	 * @param array<string,mixed> $args   Arguments.
	 * @param \WP_Post            $source Source post.
	 * @return array<string,mixed>
	 */
	private static function normalize_args( $args, $source ) {
		$args = is_array( $args ) ? $args : array();

		$allowed_statuses = array( 'draft', 'pending', 'private', 'publish' );
		$status           = isset( $args['post_status'] ) ? sanitize_key( $args['post_status'] ) : 'draft';
		$post_type        = get_post_type_object( $source->post_type );

		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			$status = 'draft';
		}

		if ( in_array( $status, array( 'private', 'publish' ), true ) && ! current_user_can( $post_type->cap->publish_posts ) ) {
			$status = 'draft';
		}

		if ( ! isset( $args['post_author'] ) || ! absint( $args['post_author'] ) ) {
			$args['post_author'] = get_current_user_id();
		}

		$args['post_status']  = $status;
		$args['title_suffix'] = isset( $args['title_suffix'] ) ? sanitize_text_field( $args['title_suffix'] ) : '';

		return $args;
	}

	/**
	 * Resolve and validate the copied post's parent.
	 *
	 * @param mixed    $requested_parent Requested parent ID, or null to preserve hierarchical parents.
	 * @param \WP_Post $source Source post.
	 * @return int|\WP_Error
	 */
	private static function resolve_parent( $requested_parent, $source ) {
		$hierarchical = is_post_type_hierarchical( $source->post_type );
		$parent_id    = null === $requested_parent ? ( $hierarchical ? (int) $source->post_parent : 0 ) : absint( $requested_parent );

		if ( 0 === $parent_id ) {
			return 0;
		}

		$parent_post = get_post( $parent_id );

		if ( ! $hierarchical || ! $parent_post instanceof \WP_Post || $parent_post->post_type !== $source->post_type ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_parent_invalid',
				__( 'The specified parent is not valid for this clone.', 'landtech-extras-for-elementor' )
			);
		}

		return $parent_id;
	}

	/**
	 * Clone ordinary WordPress content.
	 *
	 * @param \WP_Post            $source Source post.
	 * @param array<string,mixed> $args   Normalized arguments.
	 * @param int                 $target_parent New parent ID.
	 * @return int|\WP_Error
	 */
	private static function duplicate_post( $source, $args, $target_parent ) {
		$postarr = array(
			'post_title'            => self::build_title( $source->post_title, $args['title_suffix'] ),
			'post_content'          => $source->post_content,
			'post_excerpt'          => $source->post_excerpt,
			'post_content_filtered' => $source->post_content_filtered,
			'post_type'             => $source->post_type,
			'post_status'           => $args['post_status'],
			'post_author'           => absint( $args['post_author'] ),
			'post_parent'           => $target_parent,
			'menu_order'            => (int) $source->menu_order,
			'comment_status'        => $source->comment_status,
			'ping_status'           => $source->ping_status,
		);

		/**
		 * Filters the wp_insert_post() array before the clone is inserted.
		 *
		 * Values in this array are unslashed. The service slashes the complete
		 * array immediately before calling wp_insert_post().
		 *
		 * @param array<string,mixed> $postarr Post fields.
		 * @param \WP_Post            $source  Source post.
		 * @param array<string,mixed> $args    Clone arguments.
		 */
		$postarr = apply_filters( 'landtech_extras/content_cloner/insert_postarr', $postarr, $source, $args );
		$new_id  = wp_insert_post( wp_slash( (array) $postarr ), true );

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_create_failed',
				__( 'The clone could not be created. Please try again.', 'landtech-extras-for-elementor' )
			);
		}

		$new_id = (int) $new_id;

		$terms_ok = self::copy_terms( $source, $new_id );

		if ( ! $terms_ok ) {
			self::discard_clone( $new_id );

			return new \WP_Error(
				'landtech_extras_content_cloner_terms_failed',
				__( 'The clone could not be completed. Please try again.', 'landtech-extras-for-elementor' )
			);
		}

		self::copy_post_meta( $source, $new_id );
		self::clear_elementor_post_css( $new_id );

		return $new_id;
	}

	/**
	 * Clone a WooCommerce product (including variable-product children).
	 *
	 * @param \WP_Post            $source Source post.
	 * @param array<string,mixed> $args   Normalized arguments.
	 * @return int|\WP_Error
	 */
	private static function duplicate_product( $source, $args ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_woocommerce_unavailable',
				__( 'WooCommerce product cloning is unavailable on this request.', 'landtech-extras-for-elementor' )
			);
		}

		if ( ! class_exists( '\WC_Admin_Duplicate_Product', false ) && defined( 'WC_ABSPATH' ) ) {
			$duplicate_file = WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';

			if ( is_readable( $duplicate_file ) ) {
				require_once $duplicate_file;
			}
		}

		if ( ! class_exists( '\WC_Admin_Duplicate_Product' ) ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_woocommerce_unavailable',
				__( 'WooCommerce product cloning is unavailable on this request.', 'landtech-extras-for-elementor' )
			);
		}

		$product = wc_get_product( $source->ID );

		if ( ! $product instanceof \WC_Product ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_product_missing',
				__( 'The product to clone could not be loaded.', 'landtech-extras-for-elementor' )
			);
		}

		if ( null === self::$woocommerce_duplicator ) {
			self::$woocommerce_duplicator = new \WC_Admin_Duplicate_Product();
		}

		add_filter(
			'woocommerce_duplicate_product_exclude_meta',
			array( __CLASS__, 'filter_woocommerce_duplicate_exclude_meta' )
		);

		try {
			$cloned = self::$woocommerce_duplicator->product_duplicate( $product );
		} catch ( \Throwable $error ) {
			unset( $error );
			$cloned = null;
		} finally {
			remove_filter(
				'woocommerce_duplicate_product_exclude_meta',
				array( __CLASS__, 'filter_woocommerce_duplicate_exclude_meta' )
			);
		}

		if ( ! $cloned instanceof \WC_Product || ! $cloned->get_id() ) {
			return new \WP_Error(
				'landtech_extras_content_cloner_product_failed',
				__( 'The product clone could not be created. Please try again.', 'landtech-extras-for-elementor' )
			);
		}

		$new_id = (int) $cloned->get_id();

		$updated = wp_update_post(
			wp_slash(
				array(
					'ID'          => $new_id,
					'post_title'  => self::build_title( $source->post_title, $args['title_suffix'] ),
					'post_status' => $args['post_status'],
					'post_author' => absint( $args['post_author'] ),
				)
			),
			true
		);

		if ( is_wp_error( $updated ) ) {
			self::discard_clone( $new_id );

			return new \WP_Error(
				'landtech_extras_content_cloner_product_update_failed',
				__( 'The product clone could not be completed. Please try again.', 'landtech-extras-for-elementor' )
			);
		}

		$cloned = wc_get_product( $new_id );

		if ( $cloned instanceof \WC_Product ) {
			// A draft must never look like ready-to-sell stock copied from the source.
			if ( $cloned->get_manage_stock() ) {
				$cloned->set_stock_quantity( 0 );
				$cloned->set_stock_status( 'outofstock' );
				$cloned->set_backorders( 'no' );
			}

			$cloned->save();

			if ( $cloned->is_type( 'variable' ) ) {
				foreach ( $cloned->get_children() as $variation_id ) {
					$variation = wc_get_product( $variation_id );

					if ( ! $variation instanceof \WC_Product || ! $variation->get_manage_stock() ) {
						continue;
					}

					$variation->set_stock_quantity( 0 );
					$variation->set_stock_status( 'outofstock' );
					$variation->set_backorders( 'no' );
					$variation->save();
				}
			}
		}

		/**
		 * WooCommerce's own duplicate action runs after product_duplicate().
		 *
		 * @param \WC_Product $cloned  New product.
		 * @param \WC_Product $product Source product.
		 */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core action, also fired by Woo's own admin duplicate flow.
		do_action( 'woocommerce_product_duplicate', $cloned, $product );

		self::clear_elementor_post_css( $new_id );

		return $new_id;
	}

	/**
	 * Exclude cache, identity, and transactional keys from Woo's clone.
	 *
	 * @param array<int,string> $exclude Existing excluded keys.
	 * @return array<int,string>
	 */
	public static function filter_woocommerce_duplicate_exclude_meta( $exclude ) {
		$exclude = is_array( $exclude ) ? $exclude : array();
		$extra   = array(
			'_edit_lock',
			'_edit_last',
			'_wp_old_slug',
			'_wp_old_date',
			'_wp_old_status',
			'_elementor_css',
			'_elementor_element_cache',
			'_elementor_page_assets',
			'_elementor_oembed_cache',
			'_yoast_wpseo_canonical',
			'_yoast_wpseo_redirect',
			'_yoast_wpseo_redirect_old_url',
			'rank_math_canonical_url',
			'rank_math_redirect',
			'_seopress_robots_canonical',
			'_seopress_redirections_enabled',
			'_seopress_redirections_value',
			'_aioseo_canonical_url',
			self::META_SOURCE_ID,
			self::META_CREATED_BY,
		);

		return array_values( array_unique( array_merge( $exclude, $extra ) ) );
	}

	/**
	 * Copy terms from every taxonomy attached to the post type.
	 *
	 * @param \WP_Post $source Source post.
	 * @param int      $new_id New post ID.
	 * @return bool
	 */
	private static function copy_terms( $source, $new_id ) {
		$taxonomies = get_object_taxonomies( $source->post_type );

		foreach ( $taxonomies as $taxonomy ) {
			$term_ids = wp_get_object_terms( $source->ID, $taxonomy, array( 'fields' => 'ids' ) );

			if ( is_wp_error( $term_ids ) || empty( $term_ids ) ) {
				continue;
			}

			$result = wp_set_object_terms( $new_id, array_map( 'absint', $term_ids ), $taxonomy, false );

			if ( is_wp_error( $result ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Copy filterable post meta, preserving multiple values per key.
	 *
	 * @param \WP_Post $source Source post.
	 * @param int      $new_id New post ID.
	 * @return void
	 */
	private static function copy_post_meta( $source, $new_id ) {
		$all_meta = get_post_meta( $source->ID );

		if ( ! is_array( $all_meta ) ) {
			return;
		}

		foreach ( $all_meta as $meta_key => $values ) {
			if ( ! self::should_copy_meta_key( (string) $meta_key, $source->post_type ) ) {
				continue;
			}

			foreach ( (array) get_post_meta( $source->ID, (string) $meta_key, false ) as $value ) {
				add_post_meta( $new_id, (string) $meta_key, wp_slash( $value ) );
			}
		}
	}

	/**
	 * Is this a WooCommerce product on a site where WooCommerce is loaded?
	 *
	 * @param \WP_Post $source Source post.
	 * @return bool
	 */
	private static function is_woocommerce_product( $source ) {
		return 'product' === $source->post_type && function_exists( 'wc_get_product' );
	}

	/**
	 * Clear a copied Elementor CSS cache entry for the new post.
	 *
	 * Elementor generates a per-post CSS file. Caches are intentionally not
	 * copied, so do not leave a meta row that points at the source's file.
	 *
	 * @param int $post_id New post ID.
	 * @return void
	 */
	private static function clear_elementor_post_css( $post_id ) {
		if ( ! class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			return;
		}

		try {
			$css_file = \Elementor\Core\Files\CSS\Post::create( absint( $post_id ) );

			if ( is_object( $css_file ) && method_exists( $css_file, 'delete' ) ) {
				$css_file->delete();
			}
		} catch ( \Throwable $error ) {
			unset( $error );
		}
	}

	/**
	 * Permanently remove a partially-created clone.
	 *
	 * @param int $new_id New post ID.
	 * @return void
	 */
	private static function discard_clone( $new_id ) {
		$new_id = absint( $new_id );

		if ( $new_id > 0 ) {
			wp_delete_post( $new_id, true );
		}
	}
}
