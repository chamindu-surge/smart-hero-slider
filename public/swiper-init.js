/**
 * SwiperJS initialisation for Smart Hero Slider.
 *
 * Reads slider config from the data-shs JSON attribute written by
 * frontend.php and initialises a Swiper instance for each slider on
 * the page. No global variables are created.
 */
( function () {
	'use strict';

	function initSliders() {
		var containers = document.querySelectorAll( '.shs-swiper[data-shs]' );

		if ( ! containers.length || typeof Swiper === 'undefined' ) {
			return;
		}

		containers.forEach( function ( el ) {
			var raw = el.getAttribute( 'data-shs' );
			if ( ! raw ) {
				return;
			}

			var config;
			try {
				config = JSON.parse( raw );
			} catch ( e ) {
				return;
			}

			// Swiper expects false (not a string) to disable a module.
			// wp_json_encode already outputs proper JSON false, so no extra
			// conversion is needed — JSON.parse handles it correctly.

			new Swiper( el, config );
		} );
	}

	// Run after the DOM is ready, whether the script loaded sync or async.
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initSliders );
	} else {
		initSliders();
	}
} )();
