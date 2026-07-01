<?php
/**
 * Settings manager for Smart Hero Slider.
 *
 * Registers the admin menu, all Settings API sections/fields,
 * handles sanitisation, and enqueues admin-only scripts.
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages plugin settings via the WordPress Settings API.
 */
class SHS_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	// -------------------------------------------------------------------------
	// Admin menu
	// -------------------------------------------------------------------------

	public function add_admin_menu() {
		add_options_page(
			__( 'Smart Hero Slider', 'smart-hero-slider' ),
			__( 'Smart Hero Slider', 'smart-hero-slider' ),
			'manage_options',
			'smart-hero-slider',
			array( $this, 'render_page' )
		);
	}

	// -------------------------------------------------------------------------
	// Settings API registration
	// -------------------------------------------------------------------------

	public function register_settings() {
		register_setting(
			'shs_settings_group',
			SHS_OPTION_KEY,
			array( 'sanitize_callback' => array( $this, 'sanitize' ) )
		);

		// API section.
		add_settings_section( 'shs_api', __( 'API Configuration', 'smart-hero-slider' ), '__return_false', 'smart-hero-slider' );
		add_settings_field( 'api_key', __( 'TMDB API Key', 'smart-hero-slider' ), array( $this, 'field_api_key' ), 'smart-hero-slider', 'shs_api' );

		// Content section.
		add_settings_section( 'shs_content', __( 'Content Settings', 'smart-hero-slider' ), '__return_false', 'smart-hero-slider' );
		add_settings_field( 'movie_source',    __( 'Movie Source',    'smart-hero-slider' ), array( $this, 'field_movie_source' ),    'smart-hero-slider', 'shs_content' );
		add_settings_field( 'movie_limit',     __( 'Movie Limit',     'smart-hero-slider' ), array( $this, 'field_movie_limit' ),     'smart-hero-slider', 'shs_content' );
		add_settings_field( 'slides_per_view', __( 'Slides Per View', 'smart-hero-slider' ), array( $this, 'field_slides_per_view' ), 'smart-hero-slider', 'shs_content' );
		add_settings_field( 'cache_duration',  __( 'Cache Duration',  'smart-hero-slider' ), array( $this, 'field_cache_duration' ),  'smart-hero-slider', 'shs_content' );

		// Slider section.
		add_settings_section( 'shs_slider', __( 'Slider Settings', 'smart-hero-slider' ), '__return_false', 'smart-hero-slider' );
		add_settings_field( 'autoplay',    __( 'Autoplay',           'smart-hero-slider' ), array( $this, 'field_autoplay' ),    'smart-hero-slider', 'shs_slider' );
		add_settings_field( 'loop',        __( 'Loop',               'smart-hero-slider' ), array( $this, 'field_loop' ),        'smart-hero-slider', 'shs_slider' );
		add_settings_field( 'delay',       __( 'Delay (ms)',         'smart-hero-slider' ), array( $this, 'field_delay' ),       'smart-hero-slider', 'shs_slider' );
		add_settings_field( 'speed',       __( 'Transition Speed',   'smart-hero-slider' ), array( $this, 'field_speed' ),       'smart-hero-slider', 'shs_slider' );
		add_settings_field( 'navigation',  __( 'Navigation Arrows',  'smart-hero-slider' ), array( $this, 'field_navigation' ),  'smart-hero-slider', 'shs_slider' );
		add_settings_field( 'pagination',  __( 'Pagination Dots',    'smart-hero-slider' ), array( $this, 'field_pagination' ),  'smart-hero-slider', 'shs_slider' );
	}

	// -------------------------------------------------------------------------
	// Sanitization
	// -------------------------------------------------------------------------

	public function sanitize( $input ) {
		// Guard against non-array submissions (e.g. direct API calls or corrupted requests).
		if ( ! is_array( $input ) ) {
			add_settings_error(
				SHS_OPTION_KEY,
				'invalid_input',
				__( 'Settings could not be saved. Invalid data received.', 'smart-hero-slider' )
			);
			return get_option( SHS_OPTION_KEY, array() );
		}

		$output = array();

		$output['api_key'] = sanitize_text_field( $input['api_key'] ?? '' );

		$valid_sources         = array( 'popular', 'now_playing', 'upcoming', 'top_rated' );
		$source                = sanitize_key( $input['movie_source'] ?? 'popular' );
		$output['movie_source'] = in_array( $source, $valid_sources, true ) ? $source : 'popular';

		$limit                = absint( $input['movie_limit'] ?? 10 );
		$output['movie_limit'] = in_array( $limit, array( 5, 10, 15, 20 ), true ) ? $limit : 10;

		$spv                      = absint( $input['slides_per_view'] ?? 4 );
		$output['slides_per_view'] = in_array( $spv, array( 1, 2, 3, 4, 5 ), true ) ? $spv : 4;

		$duration                = absint( $input['cache_duration'] ?? HOUR_IN_SECONDS );
		$valid_durations         = array( 1800, 3600, 21600, 43200, 86400 );
		$output['cache_duration'] = in_array( $duration, $valid_durations, true ) ? $duration : HOUR_IN_SECONDS;

		$output['autoplay']   = ! empty( $input['autoplay'] ) ? 1 : 0;
		$output['loop']       = ! empty( $input['loop'] ) ? 1 : 0;
		$output['navigation'] = ! empty( $input['navigation'] ) ? 1 : 0;
		$output['pagination'] = ! empty( $input['pagination'] ) ? 1 : 0;

		$delay          = absint( $input['delay'] ?? 3000 );
		$output['delay'] = ( $delay >= 500 && $delay <= 30000 ) ? $delay : 3000;

		$speed          = absint( $input['speed'] ?? 600 );
		$output['speed'] = ( $speed >= 100 && $speed <= 5000 ) ? $speed : 600;

		return $output;
	}

	// -------------------------------------------------------------------------
	// Field renderers
	// -------------------------------------------------------------------------

	/** Returns a saved setting value, falling back to $default. */
	private function val( $key, $default = null ) {
		return shs_get_setting( $key, $default );
	}

	/** Renders a select element from a key → label map. */
	private function select_field( $key, array $options, $default ) {
		$current = $this->val( $key, $default );
		printf( '<select name="%s[%s]">', esc_attr( SHS_OPTION_KEY ), esc_attr( $key ) );
		foreach ( $options as $value => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				selected( (string) $current, (string) $value, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	/** Renders a checkbox field. */
	private function checkbox_field( $key, $label ) {
		printf(
			'<label><input type="checkbox" name="%s[%s]" value="1"%s> %s</label>',
			esc_attr( SHS_OPTION_KEY ),
			esc_attr( $key ),
			checked( 1, (int) $this->val( $key, 0 ), false ),
			esc_html( $label )
		);
	}

	public function field_api_key() {
		printf(
			'<input type="password" id="shs_api_key" name="%s[api_key]" value="%s" class="regular-text" autocomplete="off">
			<p class="description">%s <a href="https://www.themoviedb.org/settings/api" target="_blank">%s</a></p>',
			esc_attr( SHS_OPTION_KEY ),
			esc_attr( $this->val( 'api_key', '' ) ),
			esc_html__( 'Enter your TMDB v3 API key.', 'smart-hero-slider' ),
			esc_html__( 'Get a free key at themoviedb.org', 'smart-hero-slider' )
		);
	}

	public function field_movie_source() {
		$this->select_field( 'movie_source', array(
			'popular'     => __( 'Popular', 'smart-hero-slider' ),
			'now_playing' => __( 'Now Playing', 'smart-hero-slider' ),
			'upcoming'    => __( 'Upcoming', 'smart-hero-slider' ),
			'top_rated'   => __( 'Top Rated', 'smart-hero-slider' ),
		), 'popular' );
	}

	public function field_movie_limit() {
		$this->select_field( 'movie_limit', array_combine( array( 5, 10, 15, 20 ), array( 5, 10, 15, 20 ) ), 10 );
	}

	public function field_slides_per_view() {
		$this->select_field( 'slides_per_view', array_combine( array( 1, 2, 3, 4, 5 ), array( 1, 2, 3, 4, 5 ) ), 4 );
	}

	public function field_cache_duration() {
		$this->select_field( 'cache_duration', array(
			1800  => __( '30 Minutes', 'smart-hero-slider' ),
			3600  => __( '1 Hour', 'smart-hero-slider' ),
			21600 => __( '6 Hours', 'smart-hero-slider' ),
			43200 => __( '12 Hours', 'smart-hero-slider' ),
			86400 => __( '24 Hours', 'smart-hero-slider' ),
		), HOUR_IN_SECONDS );
	}

	public function field_autoplay() {
		$this->checkbox_field( 'autoplay', __( 'Enable autoplay', 'smart-hero-slider' ) );
	}

	public function field_loop() {
		$this->checkbox_field( 'loop', __( 'Enable infinite loop', 'smart-hero-slider' ) );
	}

	public function field_navigation() {
		$this->checkbox_field( 'navigation', __( 'Show navigation arrows', 'smart-hero-slider' ) );
	}

	public function field_pagination() {
		$this->checkbox_field( 'pagination', __( 'Show pagination dots', 'smart-hero-slider' ) );
	}

	public function field_delay() {
		printf(
			'<input type="number" name="%s[delay]" value="%d" min="500" max="30000" step="100" class="small-text">
			<span class="description">%s</span>',
			esc_attr( SHS_OPTION_KEY ),
			absint( $this->val( 'delay', 3000 ) ),
			esc_html__( 'Milliseconds between slides (500–30000)', 'smart-hero-slider' )
		);
	}

	public function field_speed() {
		printf(
			'<input type="number" name="%s[speed]" value="%d" min="100" max="5000" step="100" class="small-text">
			<span class="description">%s</span>',
			esc_attr( SHS_OPTION_KEY ),
			absint( $this->val( 'speed', 600 ) ),
			esc_html__( 'Transition speed in milliseconds (100–5000)', 'smart-hero-slider' )
		);
	}

	// -------------------------------------------------------------------------
	// Page render & script enqueue
	// -------------------------------------------------------------------------

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require_once SHS_PLUGIN_DIR . 'admin/settings-page.php';
	}

	public function enqueue_scripts( $hook ) {
		// Only load on our settings page.
		if ( 'settings_page_smart-hero-slider' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'shs-admin',
			SHS_PLUGIN_URL . 'admin/admin.js',
			array( 'jquery' ),
			SHS_VERSION,
			true
		);

		// Pass data needed by AJAX handlers in admin.js.
		wp_localize_script( 'shs-admin', 'shsAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'shs_admin_nonce' ),
			'i18n'    => array(
				'testing'       => __( 'Testing…', 'smart-hero-slider' ),
				'testBtn'       => __( 'Test API Connection', 'smart-hero-slider' ),
				'refreshing'    => __( 'Refreshing…', 'smart-hero-slider' ),
				'refreshBtn'    => __( 'Refresh Movies', 'smart-hero-slider' ),
				'requestFailed' => __( 'Request failed. Please try again.', 'smart-hero-slider' ),
			),
		) );
	}
}
