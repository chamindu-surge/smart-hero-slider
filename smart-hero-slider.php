<?php
/**
 * Plugin Name: Smart Hero Slider
 * Plugin URI:  https://github.com/chamindu-surge/smart-hero-slider
 * Description: A responsive Netflix-style hero movie slider powered by the TMDB API, using SwiperJS.
 * Version:     1.0.0
 * Author:      Smart Hero Slider
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: smart-hero-slider
 * Domain Path: /languages
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'SHS_VERSION', '1.0.0' );
define( 'SHS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SHS_PLUGIN_FILE', __FILE__ );
define( 'SHS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SHS_OPTION_KEY', 'shs_settings' );
define( 'SHS_CACHE_KEY', 'shs_movies_cache' );

/**
 * Fired on plugin activation.
 *
 * Sets default option values so the plugin works out of the box
 * without requiring the admin to configure every field first.
 */
function shs_activate() {
	$defaults = array(
		'api_key'         => '',
		'movie_source'    => 'popular',
		'movie_limit'     => 10,
		'slides_per_view' => 4,
		'cache_duration'  => HOUR_IN_SECONDS,
		'autoplay'        => 1,
		'loop'            => 1,
		'delay'           => 3000,
		'speed'           => 600,
		'navigation'      => 1,
		'pagination'      => 1,
	);

	// Only add defaults when the option does not already exist.
	if ( ! get_option( SHS_OPTION_KEY ) ) {
		add_option( SHS_OPTION_KEY, $defaults );
	}
}
register_activation_hook( __FILE__, 'shs_activate' );

/**
 * Fired on plugin deactivation.
 *
 * Clears the movie cache so stale data is not served if the plugin
 * is re-activated with new settings.
 */
function shs_deactivate() {
	delete_transient( SHS_CACHE_KEY );
}
register_deactivation_hook( __FILE__, 'shs_deactivate' );

/**
 * Adds a quick "Settings" link on the Plugins list page.
 *
 * @param array $links Existing action links.
 * @return array
 */
function shs_plugin_action_links( $links ) {
	$settings_link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=smart-hero-slider' ) ),
		esc_html__( 'Settings', 'smart-hero-slider' )
	);
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . SHS_PLUGIN_BASENAME, 'shs_plugin_action_links' );

/**
 * Loads all plugin classes after WordPress has fully initialised.
 *
 * Files are required in dependency order:
 *   helpers → cache → tmdb-api → settings → shortcode
 * Each class self-registers its hooks inside its constructor.
 */
function shs_load() {
	load_plugin_textdomain(
		'smart-hero-slider',
		false,
		dirname( SHS_PLUGIN_BASENAME ) . '/languages'
	);

	require_once SHS_PLUGIN_DIR . 'includes/helpers.php';
	require_once SHS_PLUGIN_DIR . 'includes/class-cache.php';
	require_once SHS_PLUGIN_DIR . 'includes/class-tmdb-api.php';
	require_once SHS_PLUGIN_DIR . 'includes/class-settings.php';
	require_once SHS_PLUGIN_DIR . 'includes/class-shortcode.php';

	// Instantiate classes in dependency order.
	$cache = new SHS_Cache();
	$api   = new SHS_TMDB_API( $cache );
	new SHS_Settings();
	new SHS_Shortcode( $api );
}
add_action( 'plugins_loaded', 'shs_load' );
