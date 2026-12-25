<?php
/**
 * Elementor stubs for standalone unit tests.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras {

	if ( ! class_exists( __NAMESPACE__ . '\\Unit_LandTech_Widget', false ) ) {
		/**
		 * LandTech widget stub. The class name must start with LandTechExtras\.
		 */
		class Unit_LandTech_Widget {
			/**
			 * @param bool $with_common Whether to include common controls.
			 * @return array<string,mixed>
			 */
			public function get_stack( $with_common = true ) {
				unset( $with_common );
				return array(
					'controls' => array(
						'all_label' => array(
							'type'  => 'text',
							'label' => 'All label',
						),
						'notify'    => array(
							'type'  => 'url',
							'label' => 'Webhook URL',
						),
					),
				);
			}
		}
	}
}

namespace {

	if ( ! class_exists( 'LandTech_Extras_Unit_Widgets_Manager', false ) ) {
		/**
		 * Minimal Elementor widgets manager stub.
		 */
		class LandTech_Extras_Unit_Widgets_Manager { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Test stub.
			/**
			 * @param string|null $name Widget name.
			 * @return object|null
			 */
			public function get_widget_types( $name = null ) {
				if ( null === $name ) {
					return array();
				}
				if ( 'ltxe-gallery-filterable' === $name ) {
					return new \LandTechExtras\Unit_LandTech_Widget();
				}
				if ( 'heading' === $name ) {
					return new \stdClass();
				}
				return null;
			}
		}
	}

	if ( ! class_exists( 'LandTech_Extras_Unit_Document', false ) ) {
		/**
		 * Elementor document stub.
		 */
		class LandTech_Extras_Unit_Document { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Test stub.
			/**
			 * @var array<int,mixed>
			 */
			public $elements = array();

			/**
			 * @var int
			 */
			public $saves = 0;

			/**
			 * @var bool
			 */
			public $editable = true;

			/**
			 * @return array<int,mixed>
			 */
			public function get_elements_data() {
				return $this->elements;
			}

			/**
			 * @return bool
			 */
			public function is_editable_by_current_user() {
				return $this->editable;
			}

			/**
			 * @param array<string,mixed> $data Save payload.
			 * @return bool
			 */
			public function save( $data ) {
				$this->elements = isset( $data['elements'] ) && is_array( $data['elements'] ) ? $data['elements'] : array();
				++$this->saves;
				return true;
			}
		}
	}

	if ( ! class_exists( 'LandTech_Extras_Unit_Documents_Manager', false ) ) {
		/**
		 * Documents manager stub.
		 */
		class LandTech_Extras_Unit_Documents_Manager { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Test stub.
			/**
			 * @var array<int,LandTech_Extras_Unit_Document>
			 */
			public $items = array();

			/**
			 * @param int  $id    Document ID.
			 * @param bool $clone Clone flag.
			 * @return LandTech_Extras_Unit_Document|null
			 */
			public function get( $id, $clone = true ) {
				unset( $clone );
				$id = (int) $id;
				return isset( $this->items[ $id ] ) ? $this->items[ $id ] : null;
			}
		}
	}
}

namespace Elementor {

	if ( ! class_exists( __NAMESPACE__ . '\\Plugin', false ) ) {
		/**
		 * Elementor plugin stub.
		 */
		class Plugin { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Elementor class stub for standalone unit tests.
			/**
			 * @var self|null
			 */
			public static $instance;

			/**
			 * @var \LandTech_Extras_Unit_Widgets_Manager
			 */
			public $widgets_manager;

			/**
			 * @var \LandTech_Extras_Unit_Documents_Manager
			 */
			public $documents;

			/**
			 * Constructor.
			 */
			public function __construct() {
				$this->widgets_manager = new \LandTech_Extras_Unit_Widgets_Manager();
				$this->documents       = new \LandTech_Extras_Unit_Documents_Manager();
			}
		}
	}
}
