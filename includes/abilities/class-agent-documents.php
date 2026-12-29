<?php
/**
 * Elementor document reads and draft writes for agent abilities.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads LandTech widgets from a document and writes through Elementor's save path.
 *
 * Insert placement for this release: append into a named container or column,
 * or into the first such parent. A section ID resolves to its only column.
 * An empty document gets one new root.
 *
 * @since 3.0.14
 */
class Agent_Documents {

	const MAX_LISTED_WIDGETS = 80;
	const MAX_DOCUMENT_BYTES = 500000;
	const MAX_RESPONSE_BYTES = 200000;
	const WRITE_LIMIT        = 30;
	const WRITE_WINDOW       = 600;
	const AUDIT_LIMIT        = 100;
	const AUDIT_FAIL_LIMIT   = 30;
	const LOCK_TTL           = 120;

	/**
	 * Lock tokens held by this request, keyed by document ID.
	 *
	 * @var array<int,string>
	 */
	private static $held_locks = array();

	/**
	 * List LandTech widgets in a document.
	 *
	 * @param int $document_id Document ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function list_widgets( $document_id ) {
		$document = self::get_document( $document_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}

		$elements = $document->get_elements_data();
		if ( ! is_array( $elements ) ) {
			$elements = array();
		}

		$too_large = self::assert_document_size( $elements );
		if ( is_wp_error( $too_large ) ) {
			return $too_large;
		}

		$widgets = array();
		self::collect_widgets( $elements, $widgets );

		$response = array(
			'document_id' => (int) $document_id,
			'widgets'     => $widgets,
			'truncated'   => count( $widgets ) >= self::MAX_LISTED_WIDGETS,
		);

		$encoded = wp_json_encode( $response );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > self::MAX_RESPONSE_BYTES ) {
			return new \WP_Error(
				'landtech_extras_ability_document_too_large',
				__( 'This document is too large for agent reads.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		return $response;
	}

	/**
	 * Create a draft Elementor page.
	 *
	 * @param string $title Page title.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function create_draft_page( $title ) {
		$limited = self::check_write_budget();
		if ( is_wp_error( $limited ) ) {
			self::audit( 'landtech-extras/create-draft-page', 0, '', 'rate_limited' );
			return $limited;
		}

		$title = sanitize_text_field( (string) $title );
		if ( '' === $title ) {
			$title = __( 'Agent draft', 'landtech-extras-for-elementor' );
		}
		if ( strlen( $title ) > 200 ) {
			$title = substr( $title, 0, 200 );
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_status'  => 'draft',
				'post_type'    => 'page',
				'post_content' => '',
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			self::refund_write_budget();
			self::audit( 'landtech-extras/create-draft-page', 0, '', 'save_failed' );
			return $post_id;
		}

		$post_id = (int) $post_id;
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
		}

		$locked = self::acquire_document_lock( $post_id );
		if ( is_wp_error( $locked ) ) {
			wp_delete_post( $post_id, true );
			self::refund_write_budget();
			self::audit( 'landtech-extras/create-draft-page', $post_id, '', $locked->get_error_code() );
			return $locked;
		}

		$saved = self::save_elements( $post_id, array(), '' );
		self::release_document_lock( $post_id );
		if ( is_wp_error( $saved ) ) {
			wp_delete_post( $post_id, true );
			self::refund_write_budget();
			self::audit( 'landtech-extras/create-draft-page', $post_id, '', $saved->get_error_code() );
			return $saved;
		}

		self::record_write();
		self::audit( 'landtech-extras/create-draft-page', $post_id, '', 'success' );

		return array(
			'document_id' => $post_id,
			'status'      => 'draft',
			'title'       => $title,
			'edit_url'    => admin_url( 'post.php?post=' . $post_id . '&action=elementor' ),
		);
	}

	/**
	 * Insert one LandTech widget.
	 *
	 * @param int                  $document_id  Document ID.
	 * @param string               $widget_name  Widget type.
	 * @param array<string,mixed>  $settings     Settings.
	 * @param string               $container_id Optional parent element ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function insert_widget( $document_id, $widget_name, array $settings, $container_id = '' ) {
		$limited = self::check_write_budget();
		if ( is_wp_error( $limited ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', 'rate_limited' );
			return $limited;
		}

		$document = self::get_editable_document( $document_id );
		if ( is_wp_error( $document ) ) {
			self::refund_write_budget();
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $document->get_error_code() );
			return $document;
		}

		$locked = self::acquire_document_lock( (int) $document_id );
		if ( is_wp_error( $locked ) ) {
			self::refund_write_budget();
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $locked->get_error_code() );
			return $locked;
		}

		$result = self::insert_widget_locked( (int) $document_id, $widget_name, $settings, (string) $container_id );
		self::release_document_lock( (int) $document_id );
		if ( is_wp_error( $result ) ) {
			self::refund_write_budget();
		}
		return $result;
	}

	/**
	 * Insert a widget while this request holds the document lock.
	 *
	 * @param int                 $document_id  Document ID.
	 * @param string              $widget_name  Widget type.
	 * @param array<string,mixed> $settings     Settings.
	 * @param string              $container_id Optional parent element ID.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function insert_widget_locked( $document_id, $widget_name, array $settings, $container_id ) {
		$document = self::get_editable_document( $document_id );
		if ( is_wp_error( $document ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $document->get_error_code() );
			return $document;
		}

		$widget = Agent_Abilities::get_landtech_widget( $widget_name );
		if ( is_wp_error( $widget ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $widget->get_error_code() );
			return $widget;
		}

		$schema = Agent_Widget_Schema::writable_map( $widget );
		$clean  = Agent_Widget_Schema::validate_settings( $settings, $schema );
		if ( is_wp_error( $clean ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $clean->get_error_code() );
			return $clean;
		}

		$modified = (string) get_post_field( 'post_modified_gmt', (int) $document_id );
		$elements = $document->get_elements_data();
		if ( ! is_array( $elements ) ) {
			$elements = array();
		}

		$too_large = self::assert_document_size( $elements );
		if ( is_wp_error( $too_large ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $too_large->get_error_code() );
			return $too_large;
		}

		$element_id = self::new_element_id();
		$widget_el  = array(
			'id'         => $element_id,
			'elType'     => 'widget',
			'widgetType' => (string) $widget_name,
			'settings'   => $clean,
			'elements'   => array(),
		);

		$placed = self::place_widget( $elements, $widget_el, (string) $container_id );
		if ( is_wp_error( $placed ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $placed->get_error_code() );
			return $placed;
		}

		$too_large = self::assert_document_size( $placed );
		if ( is_wp_error( $too_large ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, '', $too_large->get_error_code() );
			return $too_large;
		}

		$saved = self::save_elements( (int) $document_id, $placed, $modified );
		if ( is_wp_error( $saved ) ) {
			self::audit( 'landtech-extras/insert-widget', (int) $document_id, $element_id, $saved->get_error_code() );
			return $saved;
		}

		self::record_write();
		self::audit( 'landtech-extras/insert-widget', (int) $document_id, $element_id, 'success' );

		return array(
			'document_id' => (int) $document_id,
			'element_id'  => $element_id,
			'widget'      => (string) $widget_name,
		);
	}

	/**
	 * Update settings on an existing LandTech widget.
	 *
	 * @param int                 $document_id Document ID.
	 * @param string              $element_id  Element ID.
	 * @param array<string,mixed> $settings    Settings to merge.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function update_widget_settings( $document_id, $element_id, array $settings ) {
		$limited = self::check_write_budget();
		if ( is_wp_error( $limited ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, (string) $element_id, 'rate_limited' );
			return $limited;
		}

		$document = self::get_editable_document( $document_id );
		if ( is_wp_error( $document ) ) {
			self::refund_write_budget();
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, (string) $element_id, $document->get_error_code() );
			return $document;
		}

		$locked = self::acquire_document_lock( (int) $document_id );
		if ( is_wp_error( $locked ) ) {
			self::refund_write_budget();
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, (string) $element_id, $locked->get_error_code() );
			return $locked;
		}

		$result = self::update_widget_settings_locked( (int) $document_id, $element_id, $settings );
		self::release_document_lock( (int) $document_id );
		if ( is_wp_error( $result ) ) {
			self::refund_write_budget();
		}
		return $result;
	}

	/**
	 * Update widget settings while this request holds the document lock.
	 *
	 * @param int                 $document_id Document ID.
	 * @param string              $element_id  Element ID.
	 * @param array<string,mixed> $settings    Settings to merge.
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function update_widget_settings_locked( $document_id, $element_id, array $settings ) {
		$document = self::get_editable_document( $document_id );
		if ( is_wp_error( $document ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, (string) $element_id, $document->get_error_code() );
			return $document;
		}

		$element_id = self::sanitize_element_id( $element_id );
		if ( '' === $element_id ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, '', 'bad_element' );
			return new \WP_Error(
				'landtech_extras_ability_bad_element',
				__( 'A valid element_id is required.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		$modified = (string) get_post_field( 'post_modified_gmt', (int) $document_id );
		$elements = $document->get_elements_data();
		if ( ! is_array( $elements ) ) {
			$elements = array();
		}

		$too_large = self::assert_document_size( $elements );
		if ( is_wp_error( $too_large ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, $too_large->get_error_code() );
			return $too_large;
		}

		$matches = self::count_element_ids( $elements, $element_id );
		if ( $matches > 1 ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, 'duplicate_element' );
			return new \WP_Error(
				'landtech_extras_ability_bad_element',
				__( 'That element ID is duplicated in the document.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		$found = null;
		self::find_element( $elements, $element_id, $found );
		if ( ! is_array( $found ) || empty( $found['widgetType'] ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, 'element_missing' );
			return new \WP_Error(
				'landtech_extras_ability_element_missing',
				__( 'That widget instance was not found in the document.', 'landtech-extras-for-elementor' ),
				array( 'status' => 404 )
			);
		}

		$widget = Agent_Abilities::get_landtech_widget( (string) $found['widgetType'] );
		if ( is_wp_error( $widget ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, $widget->get_error_code() );
			return $widget;
		}

		$schema = Agent_Widget_Schema::writable_map( $widget );
		$clean  = Agent_Widget_Schema::validate_settings( $settings, $schema );
		if ( is_wp_error( $clean ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, $clean->get_error_code() );
			return $clean;
		}

		$updated   = self::merge_element_settings( $elements, $element_id, $clean );
		$too_large = self::assert_document_size( $updated );
		if ( is_wp_error( $too_large ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, $too_large->get_error_code() );
			return $too_large;
		}

		$saved = self::save_elements( (int) $document_id, $updated, $modified );
		if ( is_wp_error( $saved ) ) {
			self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, $saved->get_error_code() );
			return $saved;
		}

		self::record_write();
		self::audit( 'landtech-extras/update-widget-settings', (int) $document_id, $element_id, 'success' );

		return array(
			'document_id' => (int) $document_id,
			'element_id'  => $element_id,
			'widget'      => (string) $found['widgetType'],
		);
	}

	/**
	 * @param int $document_id Document ID.
	 * @return object|\WP_Error
	 */
	public static function get_document( $document_id ) {
		$document_id = absint( $document_id );
		if ( $document_id < 1 ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_document',
				__( 'A valid document_id is required.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		if ( ! current_user_can( 'edit_post', $document_id ) ) {
			return new \WP_Error(
				'landtech_extras_ability_forbidden',
				__( 'You cannot edit this document.', 'landtech-extras-for-elementor' ),
				array( 'status' => 403 )
			);
		}

		$post = get_post( $document_id );
		if ( ! $post ) {
			return new \WP_Error(
				'landtech_extras_ability_document_missing',
				__( 'Document not found.', 'landtech-extras-for-elementor' ),
				array( 'status' => 404 )
			);
		}

		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->documents ) ) {
			return new \WP_Error(
				'landtech_extras_ability_elementor_missing',
				__( 'Elementor is not available.', 'landtech-extras-for-elementor' ),
				array( 'status' => 503 )
			);
		}

		$document = \Elementor\Plugin::$instance->documents->get( $document_id, false );
		if ( ! $document ) {
			return new \WP_Error(
				'landtech_extras_ability_document_missing',
				__( 'Elementor document not found.', 'landtech-extras-for-elementor' ),
				array( 'status' => 404 )
			);
		}

		if ( is_callable( array( $document, 'is_editable_by_current_user' ) ) && ! $document->is_editable_by_current_user() ) {
			return new \WP_Error(
				'landtech_extras_ability_forbidden',
				__( 'You cannot edit this document.', 'landtech-extras-for-elementor' ),
				array( 'status' => 403 )
			);
		}

		return $document;
	}

	/**
	 * @param int $document_id Document ID.
	 * @return object|\WP_Error
	 */
	private static function get_editable_document( $document_id ) {
		$document = self::get_document( $document_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}

		$post = get_post( $document_id );
		if ( ! $post || 'page' !== $post->post_type ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_document',
				__( 'Agent writes are limited to draft pages.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		if ( 'draft' !== $post->post_status ) {
			return new \WP_Error(
				'landtech_extras_ability_draft_only',
				__( 'Agent writes are limited to draft documents.', 'landtech-extras-for-elementor' ),
				array( 'status' => 403 )
			);
		}

		if ( function_exists( 'wp_check_post_lock' ) ) {
			$lock_user = wp_check_post_lock( (int) $document_id );
			if ( $lock_user && (int) $lock_user !== get_current_user_id() ) {
				return new \WP_Error(
					'landtech_extras_ability_document_locked',
					__( 'This document is locked by another user.', 'landtech-extras-for-elementor' ),
					array( 'status' => 409 )
				);
			}
		}

		return $document;
	}

	/**
	 * @param int              $document_id Document ID.
	 * @param array<int,mixed> $elements    Element tree.
	 * @param string           $modified    Expected post_modified_gmt, or empty to skip.
	 * @return true|\WP_Error
	 */
	private static function save_elements( $document_id, array $elements, $modified ) {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->documents ) ) {
			return new \WP_Error(
				'landtech_extras_ability_elementor_missing',
				__( 'Elementor is not available.', 'landtech-extras-for-elementor' ),
				array( 'status' => 503 )
			);
		}

		if ( ! self::holds_document_lock( (int) $document_id ) ) {
			return new \WP_Error(
				'landtech_extras_ability_document_locked',
				__( 'This document is locked by another agent write.', 'landtech-extras-for-elementor' ),
				array( 'status' => 409 )
			);
		}

		if ( function_exists( 'wp_check_post_lock' ) ) {
			$lock_user = wp_check_post_lock( (int) $document_id );
			if ( $lock_user && (int) $lock_user !== get_current_user_id() ) {
				return new \WP_Error(
					'landtech_extras_ability_document_locked',
					__( 'This document is locked by another user.', 'landtech-extras-for-elementor' ),
					array( 'status' => 409 )
				);
			}
		}

		$post = get_post( $document_id );
		if ( ! $post || 'page' !== $post->post_type || 'draft' !== $post->post_status ) {
			return new \WP_Error(
				'landtech_extras_ability_draft_only',
				__( 'Agent writes are limited to draft documents.', 'landtech-extras-for-elementor' ),
				array( 'status' => 403 )
			);
		}

		if ( '' !== $modified && (string) $post->post_modified_gmt !== (string) $modified ) {
			return new \WP_Error(
				'landtech_extras_ability_document_changed',
				__( 'The document changed before the agent write could be saved.', 'landtech-extras-for-elementor' ),
				array( 'status' => 409 )
			);
		}

		$document = \Elementor\Plugin::$instance->documents->get( $document_id, false );
		if ( ! $document || ! is_callable( array( $document, 'save' ) ) ) {
			return new \WP_Error(
				'landtech_extras_ability_save_failed',
				__( 'The document could not be saved.', 'landtech-extras-for-elementor' ),
				array( 'status' => 500 )
			);
		}

		if ( is_callable( array( $document, 'is_editable_by_current_user' ) ) && ! $document->is_editable_by_current_user() ) {
			return new \WP_Error(
				'landtech_extras_ability_forbidden',
				__( 'You cannot edit this document.', 'landtech-extras-for-elementor' ),
				array( 'status' => 403 )
			);
		}

		$saved = $document->save(
			array(
				'elements' => $elements,
			)
		);

		if ( ! $saved ) {
			return new \WP_Error(
				'landtech_extras_ability_save_failed',
				__( 'The document could not be saved.', 'landtech-extras-for-elementor' ),
				array( 'status' => 500 )
			);
		}

		return true;
	}

	/**
	 * Acquire an exclusive per-document lock before reading elements.
	 *
	 * `add_option()` is unique on option name, so two requests cannot both
	 * create the lock. An expired lock is deleted and acquired again.
	 *
	 * @param int $document_id Document ID.
	 * @return true|\WP_Error
	 */
	public static function acquire_document_lock( $document_id ) {
		$document_id = (int) $document_id;
		if ( $document_id < 1 ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_document',
				__( 'A valid document_id is required.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		if ( self::holds_document_lock( $document_id ) ) {
			return true;
		}

		$key     = self::lock_option_name( $document_id );
		$token   = self::new_lock_token();
		$payload = array(
			'user_id' => get_current_user_id(),
			'token'   => $token,
			'expires' => time() + self::LOCK_TTL,
		);

		if ( add_option( $key, $payload, '', 'no' ) ) {
			self::$held_locks[ $document_id ] = $token;
			return true;
		}

		$existing = get_option( $key, null );
		if ( is_array( $existing ) && isset( $existing['expires'] ) && (int) $existing['expires'] < time() ) {
			delete_option( $key );
			if ( add_option( $key, $payload, '', 'no' ) ) {
				self::$held_locks[ $document_id ] = $token;
				return true;
			}
		}

		return new \WP_Error(
			'landtech_extras_ability_document_locked',
			__( 'This document is locked by another agent write.', 'landtech-extras-for-elementor' ),
			array( 'status' => 409 )
		);
	}

	/**
	 * Release a lock this request holds.
	 *
	 * @param int $document_id Document ID.
	 * @return void
	 */
	public static function release_document_lock( $document_id ) {
		$document_id = (int) $document_id;
		if ( ! isset( self::$held_locks[ $document_id ] ) ) {
			return;
		}

		$key      = self::lock_option_name( $document_id );
		$existing = get_option( $key, null );
		if ( is_array( $existing ) && isset( $existing['token'] ) && hash_equals( (string) $existing['token'], (string) self::$held_locks[ $document_id ] ) ) {
			delete_option( $key );
		}

		unset( self::$held_locks[ $document_id ] );
	}

	/**
	 * @param int $document_id Document ID.
	 * @return bool
	 */
	private static function holds_document_lock( $document_id ) {
		$document_id = (int) $document_id;
		if ( ! isset( self::$held_locks[ $document_id ] ) ) {
			return false;
		}

		$existing = get_option( self::lock_option_name( $document_id ), null );
		if ( ! is_array( $existing ) || empty( $existing['token'] ) ) {
			return false;
		}

		if ( isset( $existing['expires'] ) && (int) $existing['expires'] < time() ) {
			return false;
		}

		return hash_equals( (string) $existing['token'], (string) self::$held_locks[ $document_id ] );
	}

	/**
	 * @param int $document_id Document ID.
	 * @return string
	 */
	private static function lock_option_name( $document_id ) {
		return 'landtech_extras_agent_doc_' . (int) $document_id;
	}

	/**
	 * @return string
	 */
	private static function new_lock_token() {
		try {
			return bin2hex( random_bytes( 16 ) );
		} catch ( \Exception $e ) {
			unset( $e );
			return md5( uniqid( (string) wp_rand(), true ) );
		}
	}

	/**
	 * @param array<int,mixed> $elements Elements.
	 * @param array<int,mixed> $widgets  Collected widgets.
	 * @return void
	 */
	public static function collect_widgets( array $elements, array &$widgets ) {
		foreach ( $elements as $element ) {
			if ( count( $widgets ) >= self::MAX_LISTED_WIDGETS ) {
				return;
			}
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['elType'] ) && 'widget' === $element['elType'] && ! empty( $element['widgetType'] ) ) {
				$widget = Agent_Abilities::get_landtech_widget( (string) $element['widgetType'], false );
				if ( is_object( $widget ) ) {
					$settings  = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
					$widgets[] = array(
						'element_id' => isset( $element['id'] ) ? (string) $element['id'] : '',
						'widget'     => (string) $element['widgetType'],
						'settings'   => Agent_Widget_Schema::redact_widget_settings( $settings, $widget ),
					);
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::collect_widgets( $element['elements'], $widgets );
			}
		}
	}

	/**
	 * @param array<int,mixed>    $elements     Tree.
	 * @param array<string,mixed> $widget_el    Widget element.
	 * @param string              $container_id Parent ID.
	 * @return array<int,mixed>|\WP_Error
	 */
	public static function place_widget( array $elements, array $widget_el, $container_id ) {
		$container_id = self::sanitize_element_id( $container_id );

		if ( '' !== $container_id ) {
			$resolved = self::resolve_widget_parent( $elements, $container_id );
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			$placed = false;
			$tree   = self::append_to_parent( $elements, $resolved, $widget_el, $placed );
			if ( ! $placed ) {
				return new \WP_Error(
					'landtech_extras_ability_bad_placement',
					__( 'The requested container was not found or cannot hold a widget.', 'landtech-extras-for-elementor' ),
					array( 'status' => 400 )
				);
			}
			return $tree;
		}

		if ( empty( $elements ) ) {
			return array( self::wrap_widget_in_root( $widget_el ) );
		}

		$placed = false;
		$tree   = self::append_to_first_parent( $elements, $widget_el, $placed );
		if ( ! $placed ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_placement',
				__( 'No container or column is available for this widget.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		return $tree;
	}

	/**
	 * Resolve a requested parent to a container or column.
	 *
	 * @param array<int,mixed> $elements     Tree.
	 * @param string           $container_id Requested ID.
	 * @return string|\WP_Error
	 */
	private static function resolve_widget_parent( array $elements, $container_id ) {
		$found = null;
		self::find_element( $elements, $container_id, $found );
		if ( ! is_array( $found ) ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_placement',
				__( 'The requested container was not found or cannot hold a widget.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		$type = isset( $found['elType'] ) ? (string) $found['elType'] : '';
		if ( self::can_hold_widget( $found ) ) {
			return $container_id;
		}

		if ( 'section' === $type ) {
			$columns = array();
			if ( ! empty( $found['elements'] ) && is_array( $found['elements'] ) ) {
				foreach ( $found['elements'] as $child ) {
					if ( is_array( $child ) && isset( $child['elType'] ) && 'column' === $child['elType'] && ! empty( $child['id'] ) ) {
						$columns[] = (string) $child['id'];
					}
				}
			}
			if ( 1 === count( $columns ) ) {
				return $columns[0];
			}
		}

		return new \WP_Error(
			'landtech_extras_ability_bad_placement',
			__( 'Widgets can be placed in a container or column. A section must contain exactly one column.', 'landtech-extras-for-elementor' ),
			array( 'status' => 400 )
		);
	}

	/**
	 * @param array<string,mixed> $widget_el Widget.
	 * @return array<string,mixed>
	 */
	private static function wrap_widget_in_root( array $widget_el ) {
		if ( self::uses_containers() ) {
			return array(
				'id'       => self::new_element_id(),
				'elType'   => 'container',
				'settings' => array(),
				'elements' => array( $widget_el ),
				'isInner'  => false,
			);
		}

		return array(
			'id'       => self::new_element_id(),
			'elType'   => 'section',
			'settings' => array(),
			'elements' => array(
				array(
					'id'       => self::new_element_id(),
					'elType'   => 'column',
					'settings' => array(
						'_column_size' => 100,
					),
					'elements' => array( $widget_el ),
					'isInner'  => false,
				),
			),
			'isInner'  => false,
		);
	}

	/**
	 * @param array<int,mixed>    $elements     Tree.
	 * @param string              $container_id Parent.
	 * @param array<string,mixed> $widget_el    Widget.
	 * @param bool                $placed       Placement flag.
	 * @return array<int,mixed>
	 */
	private static function append_to_parent( array $elements, $container_id, array $widget_el, &$placed ) {
		foreach ( $elements as $index => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$id = isset( $element['id'] ) ? (string) $element['id'] : '';
			if ( $id === $container_id && self::can_hold_widget( $element ) ) {
				if ( ! isset( $elements[ $index ]['elements'] ) || ! is_array( $elements[ $index ]['elements'] ) ) {
					$elements[ $index ]['elements'] = array();
				}
				$elements[ $index ]['elements'][] = $widget_el;
				$placed                           = true;
				return $elements;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$elements[ $index ]['elements'] = self::append_to_parent( $element['elements'], $container_id, $widget_el, $placed );
				if ( $placed ) {
					return $elements;
				}
			}
		}
		return $elements;
	}

	/**
	 * @param array<int,mixed>    $elements  Tree.
	 * @param array<string,mixed> $widget_el Widget.
	 * @param bool                $placed    Placement flag.
	 * @return array<int,mixed>
	 */
	private static function append_to_first_parent( array $elements, array $widget_el, &$placed ) {
		foreach ( $elements as $index => $element ) {
			if ( $placed || ! is_array( $element ) ) {
				continue;
			}

			if ( self::can_hold_widget( $element ) && self::is_leaf_parent( $element ) ) {
				if ( ! isset( $elements[ $index ]['elements'] ) || ! is_array( $elements[ $index ]['elements'] ) ) {
					$elements[ $index ]['elements'] = array();
				}
				$elements[ $index ]['elements'][] = $widget_el;
				$placed                           = true;
				return $elements;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$elements[ $index ]['elements'] = self::append_to_first_parent( $element['elements'], $widget_el, $placed );
			}
		}

		if ( ! $placed ) {
			foreach ( $elements as $index => $element ) {
				if ( is_array( $element ) && self::can_hold_widget( $element ) ) {
					if ( ! isset( $elements[ $index ]['elements'] ) || ! is_array( $elements[ $index ]['elements'] ) ) {
						$elements[ $index ]['elements'] = array();
					}
					$elements[ $index ]['elements'][] = $widget_el;
					$placed                           = true;
					return $elements;
				}
			}
		}

		return $elements;
	}

	/**
	 * Prefer a column or a container that does not already wrap other layout parents.
	 *
	 * @param array<string,mixed> $element Element.
	 * @return bool
	 */
	private static function is_leaf_parent( array $element ) {
		$type = isset( $element['elType'] ) ? (string) $element['elType'] : '';
		if ( 'column' === $type ) {
			return true;
		}
		if ( 'container' !== $type ) {
			return false;
		}
		if ( empty( $element['elements'] ) || ! is_array( $element['elements'] ) ) {
			return true;
		}
		foreach ( $element['elements'] as $child ) {
			if ( is_array( $child ) && isset( $child['elType'] ) && in_array( $child['elType'], array( 'container', 'section', 'column' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @param array<string,mixed> $element Element.
	 * @return bool
	 */
	private static function can_hold_widget( array $element ) {
		$type = isset( $element['elType'] ) ? (string) $element['elType'] : '';
		return in_array( $type, array( 'container', 'column' ), true );
	}

	/**
	 * @param array<int,mixed>    $elements   Tree.
	 * @param string              $element_id ID.
	 * @param array<string,mixed> $found      Found element.
	 * @return void
	 */
	private static function find_element( array $elements, $element_id, &$found ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['id'] ) && (string) $element['id'] === $element_id ) {
				$found = $element;
				return;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::find_element( $element['elements'], $element_id, $found );
				if ( is_array( $found ) ) {
					return;
				}
			}
		}
	}

	/**
	 * @param array<int,mixed> $elements   Tree.
	 * @param string           $element_id ID.
	 * @return int
	 */
	private static function count_element_ids( array $elements, $element_id ) {
		$count = 0;
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['id'] ) && (string) $element['id'] === $element_id ) {
				++$count;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$count += self::count_element_ids( $element['elements'], $element_id );
			}
		}
		return $count;
	}

	/**
	 * @param array<int,mixed>    $elements   Tree.
	 * @param string              $element_id ID.
	 * @param array<string,mixed> $settings   Settings to merge.
	 * @return array<int,mixed>
	 */
	private static function merge_element_settings( array $elements, $element_id, array $settings ) {
		foreach ( $elements as $index => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['id'] ) && (string) $element['id'] === $element_id ) {
				$current                        = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
				$elements[ $index ]['settings'] = array_merge( $current, $settings );
				return $elements;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$before                         = $elements[ $index ]['elements'];
				$elements[ $index ]['elements'] = self::merge_element_settings( $element['elements'], $element_id, $settings );
				if ( $elements[ $index ]['elements'] !== $before ) {
					return $elements;
				}
			}
		}
		return $elements;
	}

	/**
	 * @return bool
	 */
	private static function uses_containers() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->experiments ) ) {
			return false;
		}
		$experiments = \Elementor\Plugin::$instance->experiments;
		return is_callable( array( $experiments, 'is_feature_active' ) ) && $experiments->is_feature_active( 'container' );
	}

	/**
	 * @return string
	 */
	private static function new_element_id() {
		try {
			return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
		} catch ( \Exception $e ) {
			unset( $e );
			return substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 7 );
		}
	}

	/**
	 * @param string $element_id Raw ID.
	 * @return string
	 */
	public static function sanitize_element_id( $element_id ) {
		return preg_replace( '/[^a-zA-Z0-9]/', '', (string) $element_id );
	}

	/**
	 * @param array<int,mixed> $elements Tree.
	 * @return int
	 */
	private static function encoded_size( array $elements ) {
		$json = wp_json_encode( $elements );
		return is_string( $json ) ? strlen( $json ) : self::MAX_DOCUMENT_BYTES + 1;
	}

	/**
	 * @param array<int,mixed> $elements Tree.
	 * @return true|\WP_Error
	 */
	private static function assert_document_size( array $elements ) {
		if ( self::encoded_size( $elements ) > self::MAX_DOCUMENT_BYTES ) {
			return new \WP_Error(
				'landtech_extras_ability_document_too_large',
				__( 'This document is too large for agent edits.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}
		return true;
	}

	/**
	 * @return array{count:int,start:int}
	 */
	private static function write_window() {
		return self::budget_window( 'landtech_extras_agent_writes_' );
	}

	/**
	 * @param string $prefix Option prefix.
	 * @return array{count:int,start:int}
	 */
	private static function budget_window( $prefix ) {
		$user_id   = get_current_user_id();
		$start_key = $prefix . 'start_' . $user_id;
		$count_key = $prefix . 'count_' . $user_id;
		$now       = time();
		$start     = (int) get_option( $start_key, 0 );

		if ( $start < 1 || ( $now - $start ) >= self::WRITE_WINDOW ) {
			return array(
				'count' => 0,
				'start' => $now,
			);
		}

		return array(
			'count' => (int) get_option( $count_key, 0 ),
			'start' => $start,
		);
	}

	/**
	 * @return true|\WP_Error
	 */
	private static function check_write_budget() {
		$count = self::increment_budget( 'landtech_extras_agent_writes_' );
		if ( $count > self::WRITE_LIMIT ) {
			return new \WP_Error(
				'landtech_extras_ability_rate_limited',
				__( 'Too many agent writes. Try again later.', 'landtech-extras-for-elementor' ),
				array( 'status' => 429 )
			);
		}

		return true;
	}

	/**
	 * Record one successful write in the current fixed window.
	 *
	 * The budget is consumed in {@see self::check_write_budget()} so parallel
	 * requests cannot both pass a stale read.
	 *
	 * @return void
	 */
	private static function record_write() {}

	/**
	 * Return a reserved write slot after a failed mutation.
	 *
	 * @return void
	 */
	private static function refund_write_budget() {
		$key   = 'landtech_extras_agent_writes_count_' . get_current_user_id();
		$count = (int) get_option( $key, 0 );
		if ( $count > 0 ) {
			update_option( $key, (string) ( $count - 1 ), false );
		}
	}

	/**
	 * Atomically increment a per-user fixed-window counter.
	 *
	 * @param string $prefix Option prefix.
	 * @return int New count.
	 */
	private static function increment_budget( $prefix ) {
		$user_id   = get_current_user_id();
		$start_key = $prefix . 'start_' . $user_id;
		$count_key = $prefix . 'count_' . $user_id;
		$now       = time();
		$start     = (int) get_option( $start_key, 0 );

		if ( $start < 1 || ( $now - $start ) >= self::WRITE_WINDOW ) {
			update_option( $start_key, $now, false );
			update_option( $count_key, '0', false );
		}

		return self::atomic_increment_option( $count_key );
	}

	/**
	 * @param string $key Option name.
	 * @return int
	 */
	private static function atomic_increment_option( $key ) {
		global $wpdb;

		add_option( $key, '0', '', 'no' );

		if ( isset( $wpdb ) && is_object( $wpdb ) && ! empty( $wpdb->options ) && is_callable( array( $wpdb, 'query' ) ) && is_callable( array( $wpdb, 'prepare' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic increment of this plugin's per-user write counter.
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->options} SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s",
					$key
				)
			);
			if ( function_exists( 'wp_cache_delete' ) ) {
				wp_cache_delete( $key, 'options' );
			}
			return (int) get_option( $key, 0 );
		}

		$count = (int) get_option( $key, 0 ) + 1;
		update_option( $key, (string) $count, false );
		return $count;
	}

	/**
	 * Whether a failed-call audit write is still inside the fail budget.
	 *
	 * @return bool
	 */
	private static function allow_fail_audit() {
		$window = self::budget_window( 'landtech_extras_agent_afail_' );
		if ( $window['count'] >= self::AUDIT_FAIL_LIMIT ) {
			return false;
		}

		self::increment_budget( 'landtech_extras_agent_afail_' );
		return true;
	}

	/**
	 * Recent agent ability audit entries for administrators.
	 *
	 * @param int $limit Maximum entries to return.
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_audit_log( $limit = 20 ) {
		$log = get_option( 'landtech_extras_agent_audit', array() );
		if ( ! is_array( $log ) ) {
			return array();
		}

		$limit = max( 1, min( self::AUDIT_LIMIT, (int) $limit ) );
		return array_slice( $log, -1 * $limit );
	}

	/**
	 * @param string $ability     Ability name.
	 * @param int    $document_id Document ID.
	 * @param string $element_id  Element ID.
	 * @param string $result      Result code.
	 * @return void
	 */
	private static function audit( $ability, $document_id, $element_id, $result ) {
		$entry = array(
			'time'        => time(),
			'user_id'     => get_current_user_id(),
			'ability'     => (string) $ability,
			'document_id' => (int) $document_id,
			'element_id'  => (string) $element_id,
			'result'      => (string) $result,
		);

		if ( 'success' !== $result && ! self::allow_fail_audit() ) {
			return;
		}

		$log = get_option( 'landtech_extras_agent_audit', array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}
		$log[] = $entry;
		if ( count( $log ) > self::AUDIT_LIMIT ) {
			$log = array_slice( $log, -1 * self::AUDIT_LIMIT );
		}
		update_option( 'landtech_extras_agent_audit', $log, false );

		if ( 'success' !== $result ) {
			return;
		}

		/**
		 * Fires after a successful agent ability write.
		 *
		 * @since 3.0.14
		 *
		 * @param int    $user_id     Current user ID.
		 * @param string $ability     Ability name.
		 * @param int    $document_id Document ID.
		 * @param string $element_id  Element ID, or empty.
		 */
		do_action( 'landtech_extras/agent_abilities/write', get_current_user_id(), (string) $ability, (int) $document_id, (string) $element_id );
	}
}
