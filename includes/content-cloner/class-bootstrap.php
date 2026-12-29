<?php
/**
 * Content Cloner bootstrap.
 *
 * @package LandTechExtras
 */

namespace LandTechExtras\ContentCloner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-content-cloner.php';
require_once __DIR__ . '/class-admin.php';

/**
 * Load the free Content Cloner module.
 */
final class Bootstrap {

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public static function init() {
		Settings::init();

		if ( is_admin() ) {
			Admin::init();
		}
	}
}
