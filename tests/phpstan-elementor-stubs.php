<?php
/**
 * Minimal Elementor / WPML / Elementor Pro stubs for PHPStan.
 *
 * @package LandTechExtras
 */

namespace Elementor {
	class Plugin {
		/** @var self|null */
		public static $instance;
	}
	class Controls_Manager {
		const TEXT     = 'text';
		const URL      = 'url';
		const SELECT   = 'select';
		const SWITCHER = 'switcher';
	}
	class Element_Base {}
	class Widget_Base extends Element_Base {}
	class Group_Control_Base {}
	class Control_Select2 {}
	class Base_Data_Control {}
	class Skin_Base {}
	class Repeater {}
}

namespace Elementor\Core\DynamicTags {
	class Tag {}
	class Data_Tag extends Tag {}
}

namespace ElementorPro\Modules\ThemeBuilder\Conditions {
	class Condition_Base {}
}

namespace {
	class WPML_Elementor_Module_With_Items {}
	class Elementor_Skin_Base extends \Elementor\Skin_Base {}
	class WC_Product {}
}
