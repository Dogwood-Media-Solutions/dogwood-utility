<?php
/**
 * Plugin Name:       Dogwood Utility
 * Plugin URI:        https://dogwd.com
 * Description:       Loads this website's own functions and styles from wp-content/dogwood-custom, a folder that updates never touch. Maintained by Dogwood Media Solutions. Developers: add PHP in "wp-content/dogwood-custom/functions" and CSS in "wp-content/dogwood-custom/css/custom.css". Do not edit this plugin or the theme.
 * Version:           2.3.0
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

define( 'DOGWOOD_UTILITY_VERSION', '2.3.0' );
define( 'DOGWOOD_UTILITY_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOGWOOD_UTILITY_PAUSE_OPTION', 'dogwood_utility_paused' );
define( 'DOGWOOD_UTILITY_STRIKES_OPTION', 'dogwood_utility_strikes' );

/*
 * Where the "custom code was switched off" email goes.
 *
 * Left empty, it goes to the site's own admin email (Settings > General).
 * To send every site's alerts to one Dogwood inbox, put that one address
 * between the quotes below. One site can use a different address by adding
 * this line to its wp-config.php:
 *
 *   define( 'DOGWOOD_UTILITY_ALERT_EMAIL', 'someone@example.com' );
 */
if ( ! defined( 'DOGWOOD_UTILITY_ALERT_EMAIL' ) ) {
	define( 'DOGWOOD_UTILITY_ALERT_EMAIL', 'jesse@dogwd.com' );
}

/*
 * An error that happens after the site's files have loaded (for example on one
 * form or one page) switches the custom code off only when it repeats: this
 * many errors inside this many seconds.
 */
define( 'DOGWOOD_UTILITY_STRIKE_LIMIT', 3 );
define( 'DOGWOOD_UTILITY_STRIKE_WINDOW', 600 );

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
		'functions/.htaccess',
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
 * Remembers whether the site's PHP files are being loaded right now.
 *
 * @param bool|null $set Pass true or false to change it, nothing to read it.
 * @return bool
 */
function dogwood_utility_loading( $set = null ) {
	static $loading = false;

	if ( null !== $set ) {
		$loading = (bool) $set;
	}

	return $loading;
}

/**
 * Emails a short alert when the site's PHP has been switched off.
 *
 * @param string $message The error message.
 * @param string $file    The name of the file the error was in.
 * @param int    $line    The line the error was on, or 0 when not known.
 * @return void
 */
function dogwood_utility_send_alert( $message, $file, $line ) {
	if ( ! function_exists( 'wp_mail' ) || ! function_exists( 'is_email' ) ) {
		return;
	}

	$to = DOGWOOD_UTILITY_ALERT_EMAIL ? DOGWOOD_UTILITY_ALERT_EMAIL : get_option( 'admin_email' );

	if ( ! is_string( $to ) || ! is_email( $to ) ) {
		return;
	}

	$subject = sprintf( '[%s] Custom PHP switched off by Dogwood Utility', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$where   = $line > 0 ? $file . ', line ' . $line : $file;
	$body    = implode(
		"\n",
		array(
			'Dogwood Utility switched off this site\'s custom PHP because of an error.',
			'',
			'Site:  ' . home_url(),
			'File:  wp-content/dogwood-custom/functions/' . $where,
			'Error: ' . $message,
			'',
			'The site itself is still running, but nothing in wp-content/dogwood-custom/functions is loading: shortcodes, hooks and any other custom code for this site are off.',
			'',
			'To fix it: correct the file over SFTP and save it. The custom code switches back on by itself the next time a page loads.',
		)
	);

	try {
		wp_mail( $to, $subject, $body );
	} catch ( Throwable $mail_error ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Leaves a record in the server's error log.
		error_log( 'Dogwood Utility could not send its alert email: ' . $mail_error->getMessage() );
	}
}

/**
 * Switches the site's PHP off after an error, records what went wrong and
 * sends the alert email.
 *
 * The files stay off until one of them changes. See dogwood_utility_load_functions().
 *
 * @param string $message The error message.
 * @param string $file    The file the error was in.
 * @param int    $line    The line the error was on, or 0 when not known.
 * @return void
 */
function dogwood_utility_pause( $message, $file, $line ) {
	$lines   = explode( "\n", (string) $message );
	$message = substr( $lines[0], 0, 300 );
	$file    = basename( (string) $file );
	$line    = (int) $line;

	update_option(
		DOGWOOD_UTILITY_PAUSE_OPTION,
		array(
			'fingerprint' => dogwood_utility_fingerprint( dogwood_utility_function_files() ),
			'message'     => $message,
			'file'        => $file,
			'line'        => $line,
			'time'        => time(),
		),
		true
	);
	delete_option( DOGWOOD_UTILITY_STRIKES_OPTION );

	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Leaves a record in the server's error log.
	error_log( 'Dogwood Utility switched off this site\'s custom PHP: ' . $message . ' (' . $file . ' line ' . $line . ')' );

	dogwood_utility_send_alert( $message, $file, $line );
}

/**
 * Runs as each page finishes. If the page died because of an error in one of
 * the site's own PHP files, decides whether to switch those files off.
 *
 * An error while the files were loading would break every page, so the files
 * are switched off straight away. An error later on (one form, one page) may
 * only affect that one request, so it is counted, and the files are switched
 * off only when it repeats: DOGWOOD_UTILITY_STRIKE_LIMIT errors inside
 * DOGWOOD_UTILITY_STRIKE_WINDOW seconds.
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

	if ( dogwood_utility_loading() ) {
		dogwood_utility_pause( $error['message'], $error['file'], $error['line'] );
		return;
	}

	$now         = time();
	$fingerprint = dogwood_utility_fingerprint( dogwood_utility_function_files() );
	$strikes     = get_option( DOGWOOD_UTILITY_STRIKES_OPTION );
	$times       = array();

	// Keep earlier errors only if the files have not changed since and they are recent.
	if ( is_array( $strikes ) && isset( $strikes['fingerprint'], $strikes['times'] ) && $fingerprint === $strikes['fingerprint'] && is_array( $strikes['times'] ) ) {
		foreach ( $strikes['times'] as $time ) {
			if ( (int) $time > $now - DOGWOOD_UTILITY_STRIKE_WINDOW ) {
				$times[] = (int) $time;
			}
		}
	}

	$times[] = $now;

	if ( count( $times ) >= DOGWOOD_UTILITY_STRIKE_LIMIT ) {
		dogwood_utility_pause( $error['message'], $error['file'], $error['line'] );
		return;
	}

	update_option(
		DOGWOOD_UTILITY_STRIKES_OPTION,
		array(
			'fingerprint' => $fingerprint,
			'times'       => $times,
		),
		false
	);
}

/**
 * Loads the site's PHP files.
 *
 * Safety net: WordPress recovery mode only understands plugins and themes, so
 * it cannot switch off code in wp-content/dogwood-custom. This plugin does that
 * job itself. If a site file has an error while loading, or keeps causing
 * errors afterwards, all the site files are switched off, an alert is emailed,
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
	dogwood_utility_loading( true );

	foreach ( $files as $file ) {
		try {
			require_once $file;
		} catch ( Throwable $error ) {
			dogwood_utility_loading( false );

			if ( dogwood_utility_is_site_file( $error->getFile() ) ) {
				dogwood_utility_pause( $error->getMessage(), $error->getFile(), $error->getLine() );
			} else {
				// The error surfaced in another plugin's file: name the site file that was loading.
				dogwood_utility_pause( $error->getMessage() . ' (reported in ' . basename( $error->getFile() ) . ')', $file, 0 );
			}

			return;
		}
	}

	dogwood_utility_loading( false );
}

/**
 * Keeps the site's PHP files from being opened directly in a browser, on
 * servers that read .htaccess files (Apache and LiteSpeed). Adds the rule file
 * to a site folder that does not have one yet. An existing .htaccess is never
 * changed.
 *
 * @return void
 */
function dogwood_utility_protect_folder() {
	$dir    = dogwood_utility_site_dir() . 'functions/';
	$source = DOGWOOD_UTILITY_DIR . 'starter/functions/.htaccess';

	if ( ! is_dir( $dir ) || file_exists( $dir . '.htaccess' ) || ! file_exists( $source ) || ! wp_is_writable( $dir ) ) {
		return;
	}

	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed copy must not fill the error log.
	@copy( $source, $dir . '.htaccess' );
}
add_action( 'admin_init', 'dogwood_utility_protect_folder' );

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

	$file = isset( $paused['file'] ) ? (string) $paused['file'] : '';
	$line = isset( $paused['line'] ) ? (int) $paused['line'] : 0;

	if ( $line > 0 ) {
		$text = sprintf(
			/* translators: 1: file name, 2: line number. */
			__( 'this site\'s custom PHP is switched off because of an error in wp-content/dogwood-custom/functions/%1$s on line %2$d. Fix the file and it switches back on by itself.', 'dogwood-utility' ),
			$file,
			$line
		);
	} else {
		$text = sprintf(
			/* translators: %s: file name. */
			__( 'this site\'s custom PHP is switched off because of an error while loading wp-content/dogwood-custom/functions/%s. Fix the file and it switches back on by itself.', 'dogwood-utility' ),
			$file
		);
	}

	printf(
		'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p><p><code>%3$s</code></p></div>',
		esc_html__( 'Dogwood Utility:', 'dogwood-utility' ),
		esc_html( $text ),
		esc_html( isset( $paused['message'] ) ? $paused['message'] : '' )
	);
}
add_action( 'admin_notices', 'dogwood_utility_admin_notice' );
