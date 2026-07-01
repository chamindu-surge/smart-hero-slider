<?php
/**
 * Fired when the plugin is uninstalled via the WordPress admin.
 *
 * Removes all plugin data so the site is left in a clean state.
 *
 * @package SmartHeroSlider
 */

// WordPress sets this constant before calling this file.
// Abort if the file is accessed directly.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove all saved plugin settings.
delete_option( 'shs_settings' );

// Remove any cached TMDB movie data.
delete_transient( 'shs_movies_cache' );
