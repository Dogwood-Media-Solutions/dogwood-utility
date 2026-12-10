<?php
/**
 * Runs when Dogwood Utility is deleted from the Plugins screen.
 *
 * The site's own code in wp-content/dogwood-custom is left where it is on
 * purpose. Only the plugin's own saved settings are removed.
 *
 * @package DogwoodUtility
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dogwood_utility_paused' );
delete_option( 'dogwood_utility_strikes' );