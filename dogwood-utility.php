<?php
/**
 * Plugin Name:       Dogwood Utility
 * Plugin URI:        https://dogwd.com
 * Description:       Loads this website's own functions and styles from wp-content/dogwood-custom, a folder that updates never touch. Maintained by Dogwood Media Solutions. Developers: add PHP in "wp-content/dogwood-custom/functions" and CSS in "wp-content/dogwood-custom/css/custom.css". Do not edit this plugin or the theme.
 * Version:           2.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Dogwood Media Solutions
 * Author URI:        https://dogwd.com
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI:        false
 * Text Domain:       dogwood-utility
 *
 * DEVELOPERS: DO NOT EDIT ANYTHING IN THIS PLUGIN'S FOLDER ON A SITE.
 *
 * This plugin is the same on every site, and its whole folder is replaced
 * every time it is updated. The site's own code lives outside it:
 *
 *   PHP for this site   wp-content/dogwood-custom/functions/custom-functions.php,
 *                       or a new .php file in that functions folder
 *   CSS for this site   wp-content/dogwood-custom/css/custom.css
 *
 * The plugin creates that folder the first time it runs and never overwrites
 * anything in it.
 *
 * "Update URI: false" above means WordPress itself never looks for updates to
 * this plugin. Updates arrive only when Dogwood pushes them from GitHub.
 *
 * @package DogwoodUtility
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DOGWOOD_UTILITY_VERSION', '2.0.0' );
define( 'DOGWOOD_UTILITY_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOGWOOD_UTILITY_PAUSE_OPTION', 'dogwood_utility_paused' );

/**
 * The folder that holds this site's own code, with a trailing slash.
 *
 * It sits beside the plugins and themes folders, not inside this plugin, so
 * updating the plugin cannot change it.
 *
 * @return string
 */
function dogwood_utility_site_dir() {
	return trailingslashit( WP_CONTENT_DIR ) . 'dogwood-custom/';
}

/**
 * Creates the site folder and copies the starter files into it.
 *
 * Runs only while the folder is missing. A file that already exists is never
 * replaced.
 *
 * @return bool True when the folder is in place.
 */
function dogwood_utility_create_site_folder() {
	$dir     = dogwood_utility_site_dir();
	$starter = DOGWOOD_UTILITY_DIR . 'starter/';
	$files   = array(
		'index.php',
		'functions/index.php',
		'functions/custom-functions.php',
		'functions/_example-snippet.php',
		'css/index.php',
		'css/custom.css',
	);

	if ( ! wp_mkdir_p( $dir . 'functions' ) || ! wp_mkdir_p( $dir . 'css' ) ) {
		return false;
	}

	foreach ( $files as $file ) {
		if ( ! file_exists( $dir . $file ) && file_exists( $starter . $file ) ) {
			copy( $starter . $file, $dir . $file );
		}
	}

	return true;
}

/**
 * Lists the site's PHP files that should load, in alphabetical order.
 *
 * Skipped: index.php, and any file whose name starts with an underscore
 * (rename a file to _something.php to switch it off without deleting it).
 *
 * @return string[] Full paths.
 */
function dogwood_utility_function_files() {
	$found = glob( dogwood_utility_site_dir() . 'functions/*.php' );
	$files = array();

	if ( ! is_array( $found ) ) {
		return $files;
	}

	sort( $found );

	foreach ( $found as $file ) {
		$name = basename( $file );

		if ( 'index.php' === $name || 0 === strpos( $name, '_' ) ) {
			continue;
		}

		$files[] = $file;
	}

	return $files;
}

/**
 * Makes a short fingerprint of the site's PHP files: their names, sizes and
 * the time each was last saved. It changes whenever a file is edited, added,
 * removed or renamed.
 *
 * @param string[] $files Full paths.
 * @return string
 */
function dogwood_utility_fingerprint( $files ) {
	$parts = array();

	foreach ( $files as $file ) {
		$parts[] = basename( $file ) . ':' . (int) filemtime( $file ) . ':' . (int) filesize( $file );
	}

	return md5( implode( '|', $parts ) );
}

/**
 * Tells whether a file is one of this site's own PHP files.
 *
 * @param string $file Full path.
 * @return bool
 */
function dogwood_utility_is_site_file( $file ) {
	$file = wp_normalize_path( (string) $file );
	$dir  = dogwood_utility_site_dir() . 'functions/';
	$dirs = array( wp_normalize_path( $dir ) );
	$real = realpath( $dir );

	// Some hosts reach wp-content through a shortcut, so check the real path too.
	if ( false !== $real ) {
		$dirs[] = trailingslashit( wp_normalize_path( $real ) );
	}

	foreach ( $dirs as $candidate ) {
		if ( 0 === strpos( $file, $candidate ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Switches the site's PHP off after an error, and records what went wrong.
 *
 * The files stay off until one of them changes. See dogwood_utility_load_functions().
 *
 * @param string $message The error message.
 * @param string $file    The file the error was in.
 * @param int    $line    The line the error was on.
 * @return void
 */
function dogwood_utility_pause( $message, $file, $line ) {
	$lines   = explode( "\n", (string) $message );
	$message = substr( $lines[0], 0, 300 );

	update_option(
		DOGWOOD_UTILITY_PAUSE_OPTION,
		array(
			'fingerprint' => dogwood_utility_fingerprint( dogwood_utility_function_files() ),
			'message'     => $message,
			'file'        => basename( (string) $file ),
			'line'        => (int) $line,
			'time'        => time(),
		),
		true
	);

	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Leaves a record in the server's error log.
	error_log( 'Dogwood Utility switched off this site\'s custom PHP: ' . $message . ' (' . basename( (string) $file ) . ' line ' . (int) $line . ')' );
}

/**
 * Runs as each page finishes. If the page died because of an error in one of
 * the site's own PHP files, switches those files off so the next page loads.
 *
 * @return void
 */
function dogwood_utility_catch_fatal() {
	$error = error_get_last();
	$fatal = array( E_ERROR, E_PARSE, E_USER_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR );

	if ( ! is_array( $error ) || ! in_array( $error['type'], $fatal, true ) ) {
		return;
	}

	if ( ! dogwood_utility_is_site_file( $error['file'] ) ) {
		return;
	}

	dogwood_utility_pause( $error['message'], $error['file'], $error['line'] );
}

/**
 * Loads the site's PHP files.
 *
 * Safety net: WordPress recovery mode only understands plugins and themes, so
 * it cannot switch off code in wp-content/dogwood-custom. This plugin does that
 * job itself. If a site file has an error, all the site files are switched off
 * and an administrator sees a notice naming the file and line. As soon as any
 * file in the folder changes, they are tried again.
 *
 * @return void
 */
function dogwood_utility_load_functions() {
	if ( ! is_dir( dogwood_utility_site_dir() . 'functions' ) ) {
		dogwood_utility_create_site_folder();
	}

	$files  = dogwood_utility_function_files();
	$paused = get_option( DOGWOOD_UTILITY_PAUSE_OPTION );

	if ( is_array( $paused ) && isset( $paused['fingerprint'] ) ) {
		if ( dogwood_utility_fingerprint( $files ) === $paused['fingerprint'] ) {
			// Nothing has changed since the error: leave the files off.
			return;
		}

		// A file has changed since the error: try again.
		delete_option( DOGWOOD_UTILITY_PAUSE_OPTION );
	}

	if ( empty( $files ) ) {
		return;
	}

	register_shutdown_function( 'dogwood_utility_catch_fatal' );

	foreach ( $files as $file ) {
		try {
			require_once $file;
		} catch ( Throwable $error ) {
			dogwood_utility_pause( $error->getMessage(), $error->getFile(), $error->getLine() );
			return;
		}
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
 * Loads the site's custom.css on the front end, right after the theme's
 * stylesheet. Nothing is loaded while the file is empty.
 *
 * @return void
 */
function dogwood_utility_enqueue_styles() {
	$file = dogwood_utility_site_dir() . 'css/custom.css';

	if ( ! file_exists( $file ) || 0 === (int) filesize( $file ) ) {
		return;
	}

	wp_enqueue_style(
		'dogwood-utility-custom',
		content_url( 'dogwood-custom/css/custom.css' ),
		array(),
		(string) filemtime( $file )
	);
}
add_action( 'wp_enqueue_scripts', 'dogwood_utility_enqueue_styles', 20 );

/**
 * Tells administrators when the site's PHP is switched off, or when the site
 * folder could not be created.
 *
 * @return void
 */
function dogwood_utility_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! is_dir( dogwood_utility_site_dir() . 'functions' ) ) {
		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'Dogwood Utility:', 'dogwood-utility' ),
			esc_html__( 'the folder wp-content/dogwood-custom could not be created, so this site has no place for its custom code. Create it over SFTP and copy the contents of the plugin\'s "starter" folder into it.', 'dogwood-utility' )
		);
		return;
	}

	$paused = get_option( DOGWOOD_UTILITY_PAUSE_OPTION );

	if ( ! is_array( $paused ) || empty( $paused['fingerprint'] ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p><p><code>%3$s</code></p></div>',
		esc_html__( 'Dogwood Utility:', 'dogwood-utility' ),
		esc_html(
			sprintf(
				/* translators: 1: file name, 2: line number. */
				__( 'this site\'s custom PHP is switched off because of an error in wp-content/dogwood-custom/functions/%1$s on line %2$d. Fix the file and it switches back on by itself.', 'dogwood-utility' ),
				isset( $paused['file'] ) ? $paused['file'] : '',
				isset( $paused['line'] ) ? (int) $paused['line'] : 0
			)
		),
		esc_html( isset( $paused['message'] ) ? $paused['message'] : '' )
	);
}
add_action( 'admin_notices', 'dogwood_utility_admin_notice' );
