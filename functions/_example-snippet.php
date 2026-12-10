<?php
/**
 * EXAMPLE ONLY. This file is not loaded, because its name starts with an underscore.
 *
 * To use it as a starting point: copy it, give the copy a name that says what it
 * does without the underscore (for example "footer-year-shortcode.php"), and
 * replace the code below.
 *
 * @package DogwoodUtility
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a [dogwood_year] shortcode that prints the current year.
 * Requested by: (name). Added: (date).
 *
 * @return string
 */
function dogwood_example_year_shortcode() {
	return esc_html( wp_date( 'Y' ) );
}
add_shortcode( 'dogwood_year', 'dogwood_example_year_shortcode' );
