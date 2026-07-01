<?php
/**
 * Cache handler for Smart Hero Slider.
 *
 * Wraps the WordPress Transients API so all caching logic lives in one place.
 * Automatically busts the cache whenever plugin settings are updated so stale
 * movie data is never served after the user changes the source or limit.
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles transient-based movie data caching.
 */
class SHS_Cache {

	public function __construct() {
		// Delete cached movies when settings change (e.g. different source/limit).
		add_action( 'update_option_' . SHS_OPTION_KEY, array( $this, 'delete' ) );
	}

	/**
	 * Returns cached movie data, or null when the cache is empty or expired.
	 *
	 * @return array|null
	 */
	public function get() {
		$data = get_transient( SHS_CACHE_KEY );
		return ( false !== $data ) ? $data : null;
	}

	/**
	 * Stores movie data in the transient cache.
	 *
	 * Expiry is read from settings so it reflects whatever the admin has chosen.
	 *
	 * @param array $movies Normalised movie array.
	 */
	public function set( array $movies ) {
		$duration = (int) shs_get_setting( 'cache_duration', HOUR_IN_SECONDS );
		set_transient( SHS_CACHE_KEY, $movies, $duration );
	}

	/**
	 * Deletes the cached transient.
	 */
	public function delete() {
		delete_transient( SHS_CACHE_KEY );
	}
}
