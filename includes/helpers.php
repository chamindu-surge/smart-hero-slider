<?php
/**
 * Global helper functions for Smart Hero Slider.
 *
 * Keeps utility logic in one place so it can be called from any class
 * without creating coupling between classes.
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns a single setting value from the plugin options array.
 *
 * @param string $key     The setting key to retrieve.
 * @param mixed  $default Value to return when the key does not exist.
 * @return mixed
 */
function shs_get_setting( $key, $default = null ) {
	$settings = get_option( SHS_OPTION_KEY, array() );
	return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
}

/**
 * Returns the full plugin settings array.
 *
 * @return array
 */
function shs_get_all_settings() {
	return (array) get_option( SHS_OPTION_KEY, array() );
}
