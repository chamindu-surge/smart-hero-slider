/**
 * Admin JavaScript for Smart Hero Slider.
 *
 * Handles "Test API Connection" and "Refresh Movies" AJAX actions.
 * PHP handlers are registered in Milestone 3 (class-tmdb-api.php).
 */
( function ( $ ) {
	'use strict';

	var $result = $( '#shs-tool-result' );

	function showResult( message, isSuccess ) {
		$result
			.text( message )
			.css( 'color', isSuccess ? '#00a32a' : '#d63638' );
	}

	function ajaxAction( action, $btn, busyLabel, idleLabel ) {
		$btn.prop( 'disabled', true ).text( busyLabel );
		$result.text( '' );

		$.post( shsAdmin.ajaxUrl, {
			action: action,
			nonce:   shsAdmin.nonce,
			api_key: $( '#shs_api_key' ).val()
		} )
		.done( function ( response ) {
			if ( response.success ) {
				showResult( response.data.message, true );
			} else {
				showResult( response.data.message, false );
			}
		} )
		.fail( function () {
			showResult( shsAdmin.i18n.requestFailed, false );
		} )
		.always( function () {
			$btn.prop( 'disabled', false ).text( idleLabel );
		} );
	}

	$( '#shs-test-api' ).on( 'click', function ( e ) {
		e.preventDefault();
		ajaxAction( 'shs_test_api', $( this ), shsAdmin.i18n.testing, shsAdmin.i18n.testBtn );
	} );

	$( '#shs-refresh-movies' ).on( 'click', function ( e ) {
		e.preventDefault();
		ajaxAction( 'shs_refresh_movies', $( this ), shsAdmin.i18n.refreshing, shsAdmin.i18n.refreshBtn );
	} );

} )( jQuery );
