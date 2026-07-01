<?php
/**
 * TMDB API integration for Smart Hero Slider.
 *
 * Responsible for all communication with the TMDB v3 REST API:
 *  - Fetching movies (with cache-first strategy)
 *  - Validating the API key (Test API Connection)
 *  - Forcing a cache refresh (Refresh Movies)
 *
 * @package SmartHeroSlider
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Communicates with the TMDB v3 API.
 */
class SHS_TMDB_API {

	const API_BASE      = 'https://api.themoviedb.org/3';
	const IMG_BACKDROP  = 'https://image.tmdb.org/t/p/original';
	const IMG_POSTER    = 'https://image.tmdb.org/t/p/w500';

	/** @var SHS_Cache */
	private $cache;

	public function __construct( SHS_Cache $cache ) {
		$this->cache = $cache;

		// Admin-only AJAX actions (logged-in users).
		add_action( 'wp_ajax_shs_test_api',       array( $this, 'ajax_test_api' ) );
		add_action( 'wp_ajax_shs_refresh_movies', array( $this, 'ajax_refresh_movies' ) );
	}

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Returns movie data, pulling from the transient cache when available.
	 *
	 * @return array|WP_Error
	 */
	public function get_movies() {
		$cached = $this->cache->get();
		if ( null !== $cached ) {
			return $cached;
		}

		$movies = $this->fetch_from_api();

		if ( ! is_wp_error( $movies ) && ! empty( $movies ) ) {
			$this->cache->set( $movies );
		}

		return $movies;
	}

	// -------------------------------------------------------------------------
	// AJAX handlers
	// -------------------------------------------------------------------------

	/**
	 * AJAX: validates the API key entered in the settings form.
	 * Nothing is saved; only the key supplied in the POST body is tested.
	 */
	public function ajax_test_api() {
		check_ajax_referer( 'shs_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'smart-hero-slider' ) ) );
		}

		$api_key = sanitize_text_field( wp_unslash( $_POST['api_key'] ?? '' ) );

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter an API key first.', 'smart-hero-slider' ) ) );
		}

		$url = add_query_arg( array(
			'api_key'  => $api_key,
			'language' => 'en-US',
			'page'     => 1,
		), self::API_BASE . '/movie/popular' );

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			wp_send_json_success( array( 'message' => __( 'Connection successful! API key is valid.', 'smart-hero-slider' ) ) );
		}

		// Surface the TMDB error message when available.
		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$message = ! empty( $body['status_message'] )
			? sanitize_text_field( $body['status_message'] )
			: sprintf( /* translators: HTTP status code */ __( 'API returned status %d.', 'smart-hero-slider' ), $code );

		wp_send_json_error( array( 'message' => $message ) );
	}

	/**
	 * AJAX: deletes the transient, fetches fresh data, and re-caches it.
	 */
	public function ajax_refresh_movies() {
		check_ajax_referer( 'shs_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'smart-hero-slider' ) ) );
		}

		$this->cache->delete();

		$movies = $this->fetch_from_api();

		if ( is_wp_error( $movies ) ) {
			wp_send_json_error( array( 'message' => $movies->get_error_message() ) );
		}

		if ( ! empty( $movies ) ) {
			$this->cache->set( $movies );
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: number of movies cached */
				_n( '%d movie cached successfully.', '%d movies cached successfully.', count( $movies ), 'smart-hero-slider' ),
				count( $movies )
			),
		) );
	}

	// -------------------------------------------------------------------------
	// Internal helpers
	// -------------------------------------------------------------------------

	/**
	 * Calls the TMDB API using the saved settings and returns a normalised array.
	 *
	 * @return array|WP_Error
	 */
	private function fetch_from_api() {
		$api_key = shs_get_setting( 'api_key', '' );

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'TMDB API key is not configured.', 'smart-hero-slider' ) );
		}

		$source = shs_get_setting( 'movie_source', 'popular' );
		$limit  = (int) shs_get_setting( 'movie_limit', 10 );

		// Guard against invalid source values reaching the URL.
		$valid_sources = array( 'popular', 'now_playing', 'upcoming', 'top_rated' );
		if ( ! in_array( $source, $valid_sources, true ) ) {
			$source = 'popular';
		}

		$url = add_query_arg( array(
			'api_key'  => $api_key,
			'language' => 'en-US',
			'page'     => 1,
		), self::API_BASE . '/movie/' . $source );

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return new WP_Error(
				'api_error',
				sprintf( /* translators: HTTP status code */ __( 'TMDB API returned status %d.', 'smart-hero-slider' ), $code )
			);
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['results'] ) ) {
			return new WP_Error( 'no_results', __( 'No movies returned from TMDB.', 'smart-hero-slider' ) );
		}

		return $this->normalize( array_slice( $body['results'], 0, $limit ) );
	}

	/**
	 * Transforms raw TMDB result objects into the shape used by the frontend.
	 *
	 * Entries without a backdrop image are skipped — they cannot render the hero slide.
	 *
	 * @param  array $raw Raw results array from TMDB.
	 * @return array
	 */
	private function normalize( array $raw ) {
		$movies = array();

		foreach ( $raw as $item ) {
			if ( empty( $item['backdrop_path'] ) ) {
				continue;
			}

			$movies[] = array(
				'id'           => (int) ( $item['id'] ?? 0 ),
				'title'        => sanitize_text_field( $item['title'] ?? '' ),
				'overview'     => sanitize_textarea_field( $item['overview'] ?? '' ),
				'backdrop_url' => esc_url_raw( self::IMG_BACKDROP . $item['backdrop_path'] ),
				'poster_url'   => ! empty( $item['poster_path'] )
					? esc_url_raw( self::IMG_POSTER . $item['poster_path'] )
					: '',
				'rating'       => round( (float) ( $item['vote_average'] ?? 0 ), 1 ),
				'release_year' => ! empty( $item['release_date'] )
					? substr( sanitize_text_field( $item['release_date'] ), 0, 4 )
					: '',
			);
		}

		return $movies;
	}
}
