<?php
/**
 * Content Cloner settings and post-type eligibility.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\ContentCloner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores the free Content Cloner choices.
 *
 * The module has no "enabled" switch: once the plugin is active, admin-post
 * handlers and row actions are live. Only the per-post-type checkboxes decide
 * which content types expose a Clone action.
 */
final class Settings {

	const OPTION_NAME  = 'landtech_extras_content_cloner_settings';
	const PAGE_SLUG    = 'landtech-extras-content-cloner';
	const NONCE_ACTION = 'landtech_extras_content_cloner_save_settings';
	const SAVED_ARG    = 'landtech_extras_content_cloner_saved';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ), 20 );
		add_action( 'admin_post_landtech_extras_content_cloner_save_settings', array( __CLASS__, 'save' ) );
	}

	/**
	 * Add the Content Cloner screen below Elementor Extras.
	 *
	 * @return void
	 */
	public static function register_page() {
		add_submenu_page(
			'landtech-extras',
			__( 'Content Cloner', 'landtech-extras-for-elementor' ),
			__( 'Content Cloner', 'landtech-extras-for-elementor' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Post types that expose the Clone action.
	 *
	 * A stored empty array is respected. The default is only used before the
	 * screen has been saved for the first time.
	 *
	 * @return string[]
	 */
	public static function get_enabled_post_types() {
		$available = array_keys( self::get_available_post_types() );
		$stored    = get_option( self::OPTION_NAME, null );

		if ( is_array( $stored ) && array_key_exists( 'post_types', $stored ) ) {
			$stored_types = is_array( $stored['post_types'] ) ? $stored['post_types'] : array();
			$stored_types = array_map( 'sanitize_key', array_filter( $stored_types, 'is_scalar' ) );

			return array_values( array_intersect( $available, $stored_types ) );
		}

		return array_values( array_intersect( $available, self::get_default_post_types() ) );
	}

	/**
	 * Whether a post type exposes the Clone action.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function is_post_type_enabled( $post_type ) {
		return in_array( (string) $post_type, self::get_enabled_post_types(), true );
	}

	/**
	 * Default post types for a fresh install.
	 *
	 * Product is included only when WooCommerce has registered it. Custom post
	 * types can be enabled explicitly on the Content Cloner screen.
	 *
	 * @return string[]
	 */
	public static function get_default_post_types() {
		$types = array( 'post', 'page' );

		if ( post_type_exists( 'product' ) ) {
			$types[] = 'product';
		}

		/**
		 * Filters the cloned post types selected before the screen is first saved.
		 *
		 * @param string[] $types Default post type slugs.
		 */
		$filtered = apply_filters( 'landtech_extras/content_cloner/default_post_types', $types );

		return is_array( $filtered ) ? array_values( array_filter( array_map( 'sanitize_key', $filtered ) ) ) : $types;
	}

	/**
	 * Content types offered on the settings screen.
	 *
	 * @return array<string, \WP_Post_Type>
	 */
	public static function get_available_post_types() {
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );

		// These are storage/bookkeeping types rather than user-editable content.
		$excluded = array_fill_keys(
			array(
				'attachment',
				'revision',
				'nav_menu_item',
				'custom_css',
				'customize_changeset',
				'user_request',
				'oembed_cache',
				'wp_block',
				'wp_template',
				'wp_template_part',
				'wp_global_styles',
				'wp_navigation',
				'wp_font_family',
				'wp_font_face',
				'elementor_font',
				'elementor_icons',
				'shop_order',
				'shop_order_refund',
			),
			true
		);

		/**
		 * Filters post types that must never be offered as clone sources.
		 *
		 * @param array<string,bool> $excluded Keys are post type slugs.
		 */
		$excluded = apply_filters( 'landtech_extras/content_cloner/excluded_post_types', $excluded );

		foreach ( array_keys( $excluded ) as $post_type ) {
			unset( $types[ $post_type ] );
		}

		uasort(
			$types,
			static function ( $left, $right ) {
				return strcasecmp( (string) $left->labels->singular_name, (string) $right->labels->singular_name );
			}
		);

		return $types;
	}

	/**
	 * Title suffix. The default is a gettext string so a new site's first clone
	 * is translated without requiring a settings save.
	 *
	 * @return string
	 */
	public static function get_title_suffix() {
		$stored = get_option( self::OPTION_NAME, null );

		if ( is_array( $stored ) && array_key_exists( 'title_suffix', $stored ) ) {
			return sanitize_text_field( (string) $stored['title_suffix'] );
		}

		return __( 'Copy', 'landtech-extras-for-elementor' );
	}

	/**
	 * Persist the settings screen.
	 *
	 * @return void
	 */
	public static function save() {
		check_admin_referer( self::NONCE_ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to change Content Cloner settings.', 'landtech-extras-for-elementor' ),
				esc_html__( 'Forbidden', 'landtech-extras-for-elementor' ),
				array( 'response' => 403 )
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above by check_admin_referer().
		$posted_types = isset( $_POST['post_types'] ) ? map_deep( wp_unslash( (array) $_POST['post_types'] ), 'sanitize_key' ) : array();
		$posted_types = array_values( array_filter( $posted_types, 'is_string' ) );
		$available    = array_keys( self::get_available_post_types() );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above by check_admin_referer().
		$title_suffix = isset( $_POST['title_suffix'] ) ? sanitize_text_field( wp_unslash( $_POST['title_suffix'] ) ) : '';

		update_option(
			self::OPTION_NAME,
			array(
				'post_types'   => array_values( array_intersect( $available, $posted_types ) ),
				'title_suffix' => $title_suffix,
			),
			false
		);

		wp_safe_redirect(
			add_query_arg(
				self::SAVED_ARG,
				'1',
				admin_url( 'admin.php?page=' . self::PAGE_SLUG )
			)
		);
		exit;
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to view Content Cloner settings.', 'landtech-extras-for-elementor' ),
				esc_html__( 'Forbidden', 'landtech-extras-for-elementor' ),
				array( 'response' => 403 )
			);
		}

		$available = self::get_available_post_types();
		$enabled   = self::get_enabled_post_types();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag for the saved-settings message.
		$saved = isset( $_GET[ self::SAVED_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::SAVED_ARG ] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Content Cloner', 'landtech-extras-for-elementor' ); ?></h1>

			<?php if ( '1' === $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Content Cloner settings saved.', 'landtech-extras-for-elementor' ); ?></p></div>
			<?php endif; ?>

			<p><?php echo esc_html__( 'Clone posts, pages, products, and enabled custom post types from the content list or the standard editor. A clone is a new draft, and the original item is never changed.', 'landtech-extras-for-elementor' ); ?></p>
			<p><?php echo esc_html__( 'The clone reuses the original media and copies Elementor content, taxonomies, and ordinary custom fields. Comments, reviews, revisions, edit locks, cached page data, and SEO canonical/redirect values are not copied. Relationship fields and links inside content keep pointing at the original until you edit the clone.', 'landtech-extras-for-elementor' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="landtech_extras_content_cloner_save_settings" />
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Clone actions for', 'landtech-extras-for-elementor' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php echo esc_html__( 'Choose which content types can be cloned', 'landtech-extras-for-elementor' ); ?></legend>
								<?php foreach ( $available as $post_type => $object ) : ?>
									<label for="<?php echo esc_attr( 'landtech-extras-content-cloner-post-type-' . $post_type ); ?>">
										<input
											type="checkbox"
											id="<?php echo esc_attr( 'landtech-extras-content-cloner-post-type-' . $post_type ); ?>"
											name="post_types[]"
											value="<?php echo esc_attr( $post_type ); ?>"
											<?php checked( in_array( $post_type, $enabled, true ) ); ?>
										/>
										<?php echo esc_html( (string) $object->labels->singular_name ); ?>
										<code><?php echo esc_html( $post_type ); ?></code>
									</label><br />
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php echo esc_html__( 'WooCommerce products are included by default when WooCommerce is active. Enable only custom post types that have straightforward content data.', 'landtech-extras-for-elementor' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="landtech-extras-content-cloner-title-suffix"><?php echo esc_html__( 'Title suffix', 'landtech-extras-for-elementor' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="landtech-extras-content-cloner-title-suffix"
								name="title_suffix"
								value="<?php echo esc_attr( self::get_title_suffix() ); ?>"
							/>
							<p class="description"><?php echo esc_html__( 'Appended in parentheses to the copied title. Example: “About Us” becomes “About Us (Copy)”. Leave empty to keep the original title.', 'landtech-extras-for-elementor' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Content Cloner settings', 'landtech-extras-for-elementor' ) ); ?>
			</form>

			<?php
			/**
			 * Add controls below the free Content Cloner form.
			 *
			 * @param array<string,mixed> $settings The effective free settings.
			 */
			do_action( 'landtech_extras/content_cloner/settings_after', array( 'enabled_post_types' => $enabled ) );
			?>
		</div>
		<?php
	}
}
