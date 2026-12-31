<?php
/**
 * PHPStan bootstrap: WordPress constants missing from wordpress-stubs.
 *
 * @package LandTechExtras
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'WEEK_IN_SECONDS' ) ) {
	define( 'WEEK_IN_SECONDS', 604800 );
}
if ( ! defined( 'MONTH_IN_SECONDS' ) ) {
	define( 'MONTH_IN_SECONDS', 2592000 );
}
if ( ! defined( 'YEAR_IN_SECONDS' ) ) {
	define( 'YEAR_IN_SECONDS', 31536000 );
}
if ( ! defined( 'LANDTECH_EXTRAS_VERSION' ) ) {
	define( 'LANDTECH_EXTRAS_VERSION', '3.0.19' );
}
if ( ! defined( 'LANDTECH_EXTRAS_PATH' ) ) {
	define( 'LANDTECH_EXTRAS_PATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'LANDTECH_EXTRAS_URL' ) ) {
	define( 'LANDTECH_EXTRAS_URL', '' );
}
