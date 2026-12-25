<?php
/**
 * WordPress Abilities API registration for LandTech Extras agent access.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers opt-in agent abilities for existing LandTech widgets.
 *
 * @since 3.0.14
 */
class Agent_Abilities {

	/**
	 * Hook registration. Safe on WordPress versions without the Abilities API.
	 *
	 * @return void
	 */
	public static function init() {
		if ( did_action( 'wp_abilities_api_categories_init' ) ) {
			self::register_category();
		} else {
			add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		}

		if ( did_action( 'wp_abilities_api_init' ) ) {
			self::register_abilities();
		} else {
			add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		}
	}

	/**
	 * Whether the administrator opt-in is on.
	 *
	 * @return bool
	 */
	public static function is_opted_in() {
		$options = get_option( 'landtech_extras_advanced', array() );
		$enabled = is_array( $options ) && isset( $options['agent_abilities'] ) && 'yes' === $options['agent_abilities'];

		/**
		 * Filter whether agent abilities are enabled.
		 *
		 * @since 3.0.14
		 *
		 * @param bool $enabled Whether the stored opt-in is on.
		 */
		return (bool) apply_filters( 'landtech_extras/agent_abilities/enabled', $enabled );
	}

	/**
	 * Whether abilities may be registered or executed.
	 *
	 * @return bool
	 */
	public static function is_available() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return false;
		}
		if ( ! self::is_opted_in() ) {
			return false;
		}
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Register the shared LandTech category if it is not already present.
	 *
	 * @return void
	 */
	public static function register_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) || ! self::is_available() ) {
			return;
		}

		if ( function_exists( 'wp_get_ability_category' ) && wp_get_ability_category( 'landtech-extras' ) ) {
			return;
		}

		wp_register_ability_category(
			'landtech-extras',
			array(
				'label'       => __( 'LandTech Extras', 'landtech-extras-for-elementor' ),
				'description' => __( 'Discover and edit LandTech Extras widgets on draft Elementor documents.', 'landtech-extras-for-elementor' ),
			)
		);
	}

	/**
	 * Register Phase 1 abilities.
	 *
	 * @return void
	 */
	public static function register_abilities() {
		if ( ! self::is_available() ) {
			return;
		}

		self::register_category();

		self::register_one(
			'landtech-extras/list-widgets',
			array(
				'label'               => __( 'List LandTech widgets', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Lists LandTech Extras widgets registered on this site. Requires edit_posts. Does not return class paths.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'source'   => array(
							'type' => 'string',
							'enum' => array( 'free', 'premium' ),
						),
						'category' => array(
							'type' => 'string',
						),
					),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_list_widgets' ),
				'permission_callback' => array( __CLASS__, 'permission_edit_posts' ),
				'meta'                => self::meta( true, false, true ),
			)
		);

		self::register_one(
			'landtech-extras/get-widget-schema',
			array(
				'label'               => __( 'Get LandTech widget schema', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Returns the writable control schema for one LandTech widget. Unsupported controls are omitted. Requires edit_posts.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'widget' => array(
							'type' => 'string',
						),
					),
					'required'   => array( 'widget' ),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_get_widget_schema' ),
				'permission_callback' => array( __CLASS__, 'permission_edit_posts' ),
				'meta'                => self::meta( true, false, true ),
			)
		);

		self::register_one(
			'landtech-extras/get-document-widgets',
			array(
				'label'               => __( 'List LandTech widgets in a document', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Lists LandTech widget instances in one Elementor document. Settings are sanitised and secret-looking keys are cleared. Requires edit_post on the document.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'document_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
					'required'   => array( 'document_id' ),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_get_document_widgets' ),
				'permission_callback' => array( __CLASS__, 'permission_edit_document' ),
				'meta'                => self::meta( true, false, true ),
			)
		);

		self::register_one(
			'landtech-extras/create-draft-page',
			array(
				'label'               => __( 'Create a draft Elementor page', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Creates a draft page for Elementor. Never publishes. Accepts an optional title only. Requires edit_pages.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'title' => array(
							'type' => 'string',
						),
					),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_create_draft_page' ),
				'permission_callback' => array( __CLASS__, 'permission_create_draft' ),
				'meta'                => self::meta( false, false, false ),
			)
		);

		self::register_one(
			'landtech-extras/insert-widget',
			array(
				'label'               => __( 'Insert a LandTech widget', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Inserts one LandTech widget into a draft page. Placement appends into container_id when it is a container or column. A section ID resolves only when that section has exactly one column. Otherwise the widget is appended to the first container or column. An empty document gets one new root. Requires edit_post. Draft pages only.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'document_id'  => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'widget'       => array(
							'type' => 'string',
						),
						'settings'     => array(
							'type' => 'object',
						),
						'container_id' => array(
							'type' => 'string',
						),
					),
					'required'   => array( 'document_id', 'widget' ),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_insert_widget' ),
				'permission_callback' => array( __CLASS__, 'permission_edit_document' ),
				'meta'                => self::meta( false, false, false ),
			)
		);

		self::register_one(
			'landtech-extras/update-widget-settings',
			array(
				'label'               => __( 'Update LandTech widget settings', 'landtech-extras-for-elementor' ),
				'description'         => __( 'Updates settings on one LandTech widget in a draft page. Unknown controls fail without saving. Requires edit_post. Draft pages only.', 'landtech-extras-for-elementor' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'document_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'element_id'  => array(
							'type' => 'string',
						),
						'settings'    => array(
							'type' => 'object',
						),
					),
					'required'   => array( 'document_id', 'element_id', 'settings' ),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'execute_update_widget_settings' ),
				'permission_callback' => array( __CLASS__, 'permission_edit_document' ),
				'meta'                => self::meta( false, false, true ),
			)
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return bool
	 */
	public static function permission_edit_posts( $input = null ) {
		unset( $input );
		return self::is_available() && current_user_can( 'edit_posts' );
	}

	/**
	 * @param mixed $input Input.
	 * @return bool
	 */
	public static function permission_create_draft( $input = null ) {
		unset( $input );
		return self::is_available() && current_user_can( 'edit_pages' );
	}

	/**
	 * @param mixed $input Input.
	 * @return bool
	 */
	public static function permission_edit_document( $input = null ) {
		if ( ! self::is_available() || ! current_user_can( 'edit_posts' ) ) {
			return false;
		}

		$in  = self::input_array( $input );
		$doc = isset( $in['document_id'] ) ? absint( $in['document_id'] ) : 0;
		if ( $doc < 1 ) {
			return false;
		}

		return current_user_can( 'edit_post', $doc );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_list_widgets( $input = null ) {
		$in       = self::input_array( $input );
		$source   = isset( $in['source'] ) ? sanitize_key( (string) $in['source'] ) : '';
		$category = isset( $in['category'] ) ? sanitize_text_field( (string) $in['category'] ) : '';
		$widgets  = array();

		foreach ( self::collect_landtech_widgets() as $widget ) {
			if ( '' !== $source && $source !== $widget['source'] ) {
				continue;
			}
			if ( '' !== $category && ! in_array( $category, $widget['categories'], true ) ) {
				continue;
			}
			$widgets[] = $widget;
		}

		return array(
			'widgets' => $widgets,
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_get_widget_schema( $input = null ) {
		$in     = self::input_array( $input );
		$name   = isset( $in['widget'] ) ? sanitize_text_field( (string) $in['widget'] ) : '';
		$widget = self::get_landtech_widget( $name );
		if ( is_wp_error( $widget ) ) {
			return $widget;
		}

		return array(
			'widget'   => $name,
			'title'    => is_callable( array( $widget, 'get_title' ) ) ? (string) $widget->get_title() : '',
			'controls' => Agent_Widget_Schema::describe_widget( $widget ),
			'writable_types' => Agent_Widget_Schema::writable_types(),
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_get_document_widgets( $input = null ) {
		$in = self::input_array( $input );
		return Agent_Documents::list_widgets( isset( $in['document_id'] ) ? $in['document_id'] : 0 );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_create_draft_page( $input = null ) {
		$in    = self::input_array( $input );
		$title = isset( $in['title'] ) ? (string) $in['title'] : '';
		return Agent_Documents::create_draft_page( $title );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_insert_widget( $input = null ) {
		$in = self::input_array( $input );

		$settings = array();
		if ( isset( $in['settings'] ) ) {
			if ( ! is_array( $in['settings'] ) ) {
				return new \WP_Error(
					'landtech_extras_ability_bad_settings',
					__( 'Settings must be an object.', 'landtech-extras-for-elementor' ),
					array( 'status' => 400 )
				);
			}
			$settings = $in['settings'];
		}

		return Agent_Documents::insert_widget(
			isset( $in['document_id'] ) ? $in['document_id'] : 0,
			isset( $in['widget'] ) ? sanitize_text_field( (string) $in['widget'] ) : '',
			$settings,
			isset( $in['container_id'] ) ? (string) $in['container_id'] : ''
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function execute_update_widget_settings( $input = null ) {
		$in = self::input_array( $input );
		if ( ! isset( $in['settings'] ) || ! is_array( $in['settings'] ) ) {
			return new \WP_Error(
				'landtech_extras_ability_bad_settings',
				__( 'Settings must be an object.', 'landtech-extras-for-elementor' ),
				array( 'status' => 400 )
			);
		}

		return Agent_Documents::update_widget_settings(
			isset( $in['document_id'] ) ? $in['document_id'] : 0,
			isset( $in['element_id'] ) ? (string) $in['element_id'] : '',
			$in['settings']
		);
	}

	/**
	 * Resolve a registered LandTech widget.
	 *
	 * @param string $name          Widget type.
	 * @param bool   $error_on_miss Whether to return WP_Error.
	 * @return object|\WP_Error|null
	 */
	public static function get_landtech_widget( $name, $error_on_miss = true ) {
		$name = sanitize_text_field( (string) $name );
		if ( '' === $name || ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			if ( $error_on_miss ) {
				return new \WP_Error(
					'landtech_extras_ability_unknown_widget',
					__( 'Unknown LandTech widget.', 'landtech-extras-for-elementor' ),
					array( 'status' => 404 )
				);
			}
			return null;
		}

		$widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $name );
		if ( ! is_object( $widget ) || 0 !== strpos( get_class( $widget ), 'LandTechExtras\\' ) ) {
			if ( $error_on_miss ) {
				return new \WP_Error(
					'landtech_extras_ability_unknown_widget',
					__( 'Unknown LandTech widget.', 'landtech-extras-for-elementor' ),
					array( 'status' => 404 )
				);
			}
			return null;
		}

		return $widget;
	}

	/**
	 * Admin status markup for the Advanced settings tab.
	 *
	 * @return string
	 */
	public static function status_html() {
		$abilities = function_exists( 'wp_register_ability' );
		$mcp       = class_exists( '\WP\MCP\Core\McpAdapter', false ) || defined( 'WP_MCP_VERSION' );
		$opted     = self::is_opted_in();

		$lines = array(
			$abilities
				? __( 'WordPress Abilities API: available.', 'landtech-extras-for-elementor' )
				: __( 'WordPress Abilities API: not available. Agent abilities need WordPress 6.9 or newer.', 'landtech-extras-for-elementor' ),
			$mcp
				? __( 'MCP Adapter: detected.', 'landtech-extras-for-elementor' )
				: __( 'MCP Adapter: not detected. Install the official MCP Adapter plugin to connect an agent.', 'landtech-extras-for-elementor' ),
			$opted
				? __( 'Agent abilities: on.', 'landtech-extras-for-elementor' )
				: __( 'Agent abilities: off.', 'landtech-extras-for-elementor' ),
			__( 'Writes go through Elementor document save and stay on draft pages. These abilities cannot publish.', 'landtech-extras-for-elementor' ),
			__( 'Each write takes a document lock before reading the page and holds it through save. The modified time and any Elementor post lock are checked again immediately before save.', 'landtech-extras-for-elementor' ),
			__( 'Sensitive settings are omitted from the writable schema and cleared in document reads, including labeled webhook fields and credential URLs.', 'landtech-extras-for-elementor' ),
			__( 'Successful writes are limited to 30 per user in a fixed 600-second window. Failed calls do not consume that budget.', 'landtech-extras-for-elementor' ),
			__( 'Document reads and writes refuse documents larger than 500000 bytes.', 'landtech-extras-for-elementor' ),
			__( 'The audit log keeps the last 100 writes, including failures. History starts with this version. Sites upgrading from an earlier release have no prior entries.', 'landtech-extras-for-elementor' ),
			__( 'An Editor Application Password can still publish through WordPress core. Use a user who cannot publish pages if the agent must not publish.', 'landtech-extras-for-elementor' ),
			__( 'Sample prompt: Create a draft page using the LandTech filterable gallery.', 'landtech-extras-for-elementor' ),
		);

		$html = '<ul class="landtech-extras-agent-abilities-status">';
		foreach ( $lines as $line ) {
			$html .= '<li>' . esc_html( $line ) . '</li>';
		}
		$html .= '</ul>';

		if ( current_user_can( 'manage_options' ) ) {
			$entries = Agent_Documents::get_audit_log( 10 );
			$html   .= '<p>' . esc_html__( 'Recent agent ability audit entries:', 'landtech-extras-for-elementor' ) . '</p>';
			if ( empty( $entries ) ) {
				$html .= '<p>' . esc_html__( 'No agent ability writes have been recorded yet.', 'landtech-extras-for-elementor' ) . '</p>';
			} else {
				$html .= '<ul class="landtech-extras-agent-abilities-audit">';
				foreach ( $entries as $entry ) {
					if ( ! is_array( $entry ) ) {
						continue;
					}
					$when = isset( $entry['time'] ) ? wp_date( 'Y-m-d H:i:s', (int) $entry['time'] ) : '';
					$html .= '<li>' . esc_html(
						sprintf(
							/* translators: 1: timestamp, 2: user ID, 3: ability name, 4: document ID, 5: result code */
							__( '%1$s · user %2$d · %3$s · document %4$d · %5$s', 'landtech-extras-for-elementor' ),
							$when,
							isset( $entry['user_id'] ) ? (int) $entry['user_id'] : 0,
							isset( $entry['ability'] ) ? (string) $entry['ability'] : '',
							isset( $entry['document_id'] ) ? (int) $entry['document_id'] : 0,
							isset( $entry['result'] ) ? (string) $entry['result'] : ''
						)
					) . '</li>';
				}
				$html .= '</ul>';
			}
		}

		return $html;
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private static function collect_landtech_widgets() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			return array();
		}

		$types = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
		if ( ! is_array( $types ) ) {
			return array();
		}

		$widgets = array();
		foreach ( $types as $name => $widget ) {
			if ( ! is_object( $widget ) || 0 !== strpos( get_class( $widget ), 'LandTechExtras\\' ) ) {
				continue;
			}

			$categories = array();
			if ( is_callable( array( $widget, 'get_categories' ) ) ) {
				$got = $widget->get_categories();
				if ( is_array( $got ) ) {
					$categories = array_values( array_filter( array_map( 'strval', $got ) ) );
				}
			}

			$widgets[] = array(
				'name'       => (string) $name,
				'title'      => is_callable( array( $widget, 'get_title' ) ) ? (string) $widget->get_title() : '',
				'categories' => $categories,
				'source'     => self::widget_source( $widget ),
				'available'  => true,
			);
		}

		usort(
			$widgets,
			static function ( $a, $b ) {
				return strcmp( $a['name'], $b['name'] );
			}
		);

		return $widgets;
	}

	/**
	 * @param object $widget Widget.
	 * @return string
	 */
	private static function widget_source( $widget ) {
		$premium_path = defined( 'LANDTECH_EXTRAS_PREMIUM_PATH' ) ? wp_normalize_path( (string) constant( 'LANDTECH_EXTRAS_PREMIUM_PATH' ) ) : '';
		if ( '' === $premium_path ) {
			return 'free';
		}

		try {
			$ref  = new \ReflectionClass( $widget );
			$file = wp_normalize_path( (string) $ref->getFileName() );
			if ( '' !== $file && 0 === strpos( $file, $premium_path ) ) {
				return 'premium';
			}
		} catch ( \ReflectionException $e ) {
			unset( $e );
		}

		return 'free';
	}

	/**
	 * @param string              $name Ability name.
	 * @param array<string,mixed> $args Registration args.
	 * @return void
	 */
	private static function register_one( $name, array $args ) {
		if ( function_exists( 'wp_get_ability' ) && wp_get_ability( $name ) ) {
			return;
		}

		$args['category'] = 'landtech-extras';
		wp_register_ability( $name, $args );
	}

	/**
	 * @param bool $readonly    Read only.
	 * @param bool $destructive Destructive.
	 * @param bool $idempotent  Idempotent.
	 * @return array<string,mixed>
	 */
	private static function meta( $readonly, $destructive, $idempotent ) {
		return array(
			'annotations'  => array(
				'readonly'    => (bool) $readonly,
				'destructive' => (bool) $destructive,
				'idempotent'  => (bool) $idempotent,
			),
			// REST exposure is not authorization. Permission callbacks still require a logged-in user.
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
			),
		);
	}

	/**
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	private static function input_array( $input ) {
		if ( is_array( $input ) ) {
			return $input;
		}
		if ( is_object( $input ) ) {
			return (array) $input;
		}
		return array();
	}
}
