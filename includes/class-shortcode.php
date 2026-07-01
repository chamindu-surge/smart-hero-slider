<?php
/**
 * Shortcode handler for Smart Hero Slider.
 *
 * Registers [smart_hero_slider], fetches movie data via the API class
 * (cache-first), enqueues frontend assets, and delegates rendering
 * to the frontend template.
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the [smart_hero_slider] shortcode.
 */
class SHS_Shortcode {

	/** @var SHS_TMDB_API */
	private $api;

	public function __construct( SHS_TMDB_API $api ) {
		$this->api = $api;
		add_shortcode( 'smart_hero_slider', array( $this, 'render' ) );
	}

	/**
	 * Shortcode callback — returns slider HTML.
	 *
	 * @return string
	 */
	public function render() {
		$movies = $this->api->get_movies();

		// Silently return nothing on error or empty results.
		if ( is_wp_error( $movies ) || empty( $movies ) ) {
			// Surface a brief notice for admins so they know the slider is not configured.
			if ( current_user_can( 'manage_options' ) && is_wp_error( $movies ) ) {
				return '<p style="color:#d63638;padding:1em;border:1px solid #d63638;">'
					. esc_html__( 'Smart Hero Slider: ', 'smart-hero-slider' )
					. esc_html( $movies->get_error_message() )
					. '</p>';
			}
			return '';
		}

		$settings = shs_get_all_settings();

		$this->enqueue_assets();

		ob_start();
		// $movies and $settings are available inside the template.
		include SHS_PLUGIN_DIR . 'public/frontend.php';
		return ob_get_clean();
	}

	/**
	 * Enqueues Swiper and plugin frontend assets.
	 *
	 * Swiper is loaded from the local bundle when the file exists (production ZIP),
	 * and falls back to jsDelivr CDN for development installs where the bundle
	 * has not yet been downloaded.
	 */
	private function enqueue_assets() {
		$local_css = SHS_PLUGIN_DIR . 'assets/swiper/swiper-bundle.min.css';
		$local_js  = SHS_PLUGIN_DIR . 'assets/swiper/swiper-bundle.min.js';

		$swiper_css_url = file_exists( $local_css )
			? SHS_PLUGIN_URL . 'assets/swiper/swiper-bundle.min.css'
			: 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css';

		$swiper_js_url = file_exists( $local_js )
			? SHS_PLUGIN_URL . 'assets/swiper/swiper-bundle.min.js'
			: 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js';

		// Swiper library — no version appended for CDN URLs so the CDN hash is preserved.
		$swiper_ver = file_exists( $local_js ) ? SHS_VERSION : null;

		wp_enqueue_style( 'swiper', $swiper_css_url, array(), $swiper_ver );
		wp_enqueue_script( 'swiper', $swiper_js_url, array(), $swiper_ver, true );

		// Plugin stylesheet (Netflix theme, filled in Milestone 6).
		wp_enqueue_style( 'shs-frontend', SHS_PLUGIN_URL . 'public/style.css', array( 'swiper' ), SHS_VERSION );

		// Slider initialisation script — depends on Swiper being loaded.
		wp_enqueue_script(
			'shs-swiper-init',
			SHS_PLUGIN_URL . 'public/swiper-init.js',
			array( 'swiper' ),
			SHS_VERSION,
			true
		);
	}
}
