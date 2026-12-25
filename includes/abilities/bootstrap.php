<?php
/**
 * Load agent abilities after Elementor is available.
 *
 * @package LandTechExtras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-agent-widget-schema.php';
require_once __DIR__ . '/class-agent-documents.php';
require_once __DIR__ . '/class-agent-abilities.php';

\LandTechExtras\Abilities\Agent_Abilities::init();
