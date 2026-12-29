<?php
/**
 * Content Cloner admin UI and single-item handler.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\ContentCloner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds clone actions to the content lists and standard editor.
 */
final class Admin {

	const ACTION_DUPLICATE = 'landtech_extras_content_cloner_duplicate';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'post_row_actions', array( __CLASS__, 'add_row_action' ), 20, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'add_row_action' ), 20, 2 );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'render_classic_editor_action' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor_assets' ) );
		add_action( 'admin_post_' . self::ACTION_DUPLICATE, array( __CLASS__, 'handle_duplicate' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_notices' ) );
	}

	/**
	 * Nonce-signed URL for cloning a post.
	 *
	 * @param int $post_id Source post ID.
	 * @return string
	 */
	public static function get_duplicate_url( $post_id ) {
		$post_id = absint( $post_id );
		$url     = add_query_arg(
			array(
				'action' => self::ACTION_DUPLICATE,
				'post'   => $post_id,
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, self::ACTION_DUPLICATE . '_' . $post_id );
	}

	/**
	 * Add a Clone link to eligible list rows.
	 *
	 * @param array<string,string> $actions Existing row actions.
	 * @param \WP_Post             $post    Row post.
	 * @return array<string,string>
	 */
	public static function add_row_action( $actions, $post ) {
		if ( ! $post instanceof \WP_Post || ! Content_Cloner::user_can_duplicate( $post ) ) {
			return $actions;
		}

		$label = __( 'Clone', 'landtech-extras-for-elementor' );
		$url   = self::get_duplicate_url( $post->ID );

		$actions['landtech_extras_clone'] = sprintf(
			'<a href="%1$s" class="landtech-extras-content-cloner-link" aria-label="%2$s" title="%3$s">%4$s</a>',
			esc_url( $url ),
			esc_attr(
				sprintf(
					/* translators: %s: source item title. */
					__( 'Clone “%s” with LandTech Extras', 'landtech-extras-for-elementor' ),
					wp_strip_all_tags( get_the_title( $post ) )
				)
			),
			esc_attr__( 'Clone with LandTech Extras', 'landtech-extras-for-elementor' ),
			esc_html( $label )
		);

		return $actions;
	}

	/**
	 * Add a Clone link to the classic editor's publish box.
	 *
	 * @return void
	 */
	public static function render_classic_editor_action() {
		global $post;

		if ( ! $post instanceof \WP_Post || ! Content_Cloner::user_can_duplicate( $post ) ) {
			return;
		}

		?>
		<div class="misc-pub-section landtech-extras-content-cloner-action">
			<a class="landtech-extras-content-cloner-link" href="<?php echo esc_url( self::get_duplicate_url( $post->ID ) ); ?>">
				<?php echo esc_html__( 'Clone', 'landtech-extras-for-elementor' ); ?>
			</a>
			<span class="description"><?php echo esc_html__( 'Creates a new draft and keeps this item unchanged.', 'landtech-extras-for-elementor' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Add a Clone action to the block editor's post status panel.
	 *
	 * @return void
	 */
	public static function enqueue_editor_assets() {
		$post = get_post();

		if ( ! $post instanceof \WP_Post || ! Content_Cloner::user_can_duplicate( $post ) ) {
			return;
		}

		$handle = 'landtech-extras-content-cloner-editor';

		wp_enqueue_script(
			$handle,
			plugins_url( '/assets/js/content-cloner-editor.js', LANDTECH_EXTRAS__FILE__ ),
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-i18n' ),
			LANDTECH_EXTRAS_VERSION,
			true
		);

		wp_localize_script(
			$handle,
			'landtechExtrasContentClonerEditor',
			array( 'duplicateUrl' => self::get_duplicate_url( $post->ID ) )
		);

		wp_set_script_translations( $handle, 'landtech-extras-for-elementor', LANDTECH_EXTRAS_PATH . 'languages' );
	}

	/**
	 * Handle a single-item clone request.
	 *
	 * @return void
	 */
	public static function handle_duplicate() {
		if (
			! isset( $_GET['_wpnonce'], $_GET['post'] )
			|| ! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
				self::ACTION_DUPLICATE . '_' . absint( $_GET['post'] )
			)
		) {
			wp_die(
				esc_html__( 'The clone link is invalid or has expired.', 'landtech-extras-for-elementor' ),
				esc_html__( 'Forbidden', 'landtech-extras-for-elementor' ),
				array( 'response' => 403 )
			);
		}

		$source_id = absint( wp_unslash( $_GET['post'] ) );

		if ( ! Content_Cloner::user_can_duplicate( $source_id ) ) {
			wp_die(
				esc_html__( 'You do not have permission to clone this item.', 'landtech-extras-for-elementor' ),
				esc_html__( 'Forbidden', 'landtech-extras-for-elementor' ),
				array( 'response' => 403 )
			);
		}

		$new_id = Content_Cloner::duplicate( $source_id );

		if ( is_wp_error( $new_id ) ) {
			wp_die(
				esc_html( $new_id->get_error_message() ),
				esc_html__( 'Clone failed', 'landtech-extras-for-elementor' ),
				array(
					'response'  => 400,
					'back_link' => true,
				)
			);
		}

		$edit_url = get_edit_post_link( $new_id, 'raw' );
		$edit_url = is_string( $edit_url ) && '' !== $edit_url ? $edit_url : admin_url( 'post.php?action=edit&post=' . $new_id );

		wp_safe_redirect( $edit_url );
		exit;
	}

	/**
	 * Queue a one-time admin notice for the current user.
	 *
	 * @param string $type    success, error, or info.
	 * @param string $message Plain-text message.
	 * @return void
	 */
	public static function add_notice( $type, $message ) {
		$type = in_array( $type, array( 'success', 'error', 'info' ), true ) ? $type : 'info';
		$key  = self::get_notice_key();
		$list = get_transient( $key );

		if ( ! is_array( $list ) ) {
			$list = array();
		}

		$list[] = array(
			'type'    => $type,
			'message' => (string) $message,
		);

		set_transient( $key, $list, 60 );
	}

	/**
	 * Print and consume queued notices.
	 *
	 * @return void
	 */
	public static function render_notices() {
		$key  = self::get_notice_key();
		$list = get_transient( $key );

		if ( ! is_array( $list ) || empty( $list ) ) {
			return;
		}

		delete_transient( $key );

		foreach ( $list as $notice ) {
			if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
				continue;
			}

			$type  = isset( $notice['type'] ) ? (string) $notice['type'] : 'info';
			$class = 'notice-info';

			if ( 'success' === $type ) {
				$class = 'notice-success';
			} elseif ( 'error' === $type ) {
				$class = 'notice-error';
			}

			printf(
				'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $class ),
				esc_html( (string) $notice['message'] )
			);
		}
	}

	/**
	 * Per-user transient key for clone-result notices.
	 *
	 * @return string
	 */
	private static function get_notice_key() {
		return 'landtech_extras_content_cloner_notice_' . get_current_user_id();
	}
}
