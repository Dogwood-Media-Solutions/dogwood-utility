<?php
/**
 * Plugin Name:       Dogwood Utility
 * Plugin URI:        https://dogwd.com
 * Description:       Custom functions and styles for this website only. Maintained by Dogwood Media Solutions. Developers: add PHP in the "functions" folder and CSS in "css/custom.css". Do not edit the theme.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Dogwood Media Solutions
 * Author URI:        https://dogwd.com
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI:        false
 * Text Domain:       dogwood-utility
 *
 * DEVELOPERS: YOU SHOULD NOT NEED TO EDIT THIS .
 *
 *   PHP for this site   functions/custom-functions.php, or a new .php file in functions/
 *   CSS for this site   css/custom.css
 *
 * "Update URI: false" above means WordPress never looks for updates to this
 * plugin anywhere, so nothing can overwrite the code you add here.
 *
 * @package DogwoodUtility
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DOGWOOD_UTILITY_VERSION', '1.0.0' );
define( 'DOGWOOD_UTILITY_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOGWOOD_UTILITY_URL', plugin_dir_url( __FILE__ ) );

/**
 * Loads every PHP file in the functions folder, in alphabetical order.
 *
 * Skipped: index.php, and any file whose name starts with an underscore
 * (rename a file to _something.php to switch it off without deleting it).
 *
 * @return void
 */
function dogwood_utility_load_functions() {
	$files = glob( DOGWOOD_UTILITY_DIR . 'functions/*.php' );

	if ( ! is_array( $files ) ) {
		return;
	}

	sort( $files );

	foreach ( $files as $file ) {
		$name = basename( $file );

		if ( 'index.php' === $name || 0 === strpos( $name, '_' ) ) {
			continue;
		}

		require_once $file;
	}
}

/*
 * The site's functions load at the same moment a theme's functions.php would:
 * after every plugin and the theme have loaded, before anything else runs.
 * That is why code moved here from an old functions.php keeps working unchanged.
 */
if ( did_action( 'after_setup_theme' ) ) {
	dogwood_utility_load_functions();
} else {
	add_action( 'after_setup_theme', 'dogwood_utility_load_functions', PHP_INT_MIN );
}

/**
 * Loads css/custom.css on the front end, right after the theme's stylesheet.
 * Nothing is loaded while the file is empty.
 *
 * @return void
 */
function dogwood_utility_enqueue_styles() {
	$file = DOGWOOD_UTILITY_DIR . 'css/custom.css';

	if ( ! file_exists( $file ) || 0 === (int) filesize( $file ) ) {
		return;
	}

	wp_enqueue_style(
		'dogwood-utility-custom',
		DOGWOOD_UTILITY_URL . 'css/custom.css',
		array(),
		(string) filemtime( $file )
	);
}
add_action( 'wp_enqueue_scripts', 'dogwood_utility_enqueue_styles', 20 );
