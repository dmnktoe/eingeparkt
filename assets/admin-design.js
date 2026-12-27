( function ( $ ) {
	'use strict';

	var config = window.fahrzeugsyncDesign || {};
	var form = document.querySelector( '.fahrzeugsync-design__form form' );
	var page = document.querySelector( '.fahrzeugsync-design__page' );
	var warning = document.querySelector( '.fahrzeugsync-design__warning' );
	var scope = page ? page.querySelector( '.fahrzeugsync-scope' ) : null;
	var timer = null;
	var latest = 0;

	if ( ! $ || ! $.fn.wpColorPicker || ! form || ! scope || ! window.fetch || ! window.FormData ) {
		return;
	}

	function apply( data ) {
		scope.removeAttribute( 'style' );
		Object.keys( data.properties || {} ).forEach( function ( name ) {
			scope.style.setProperty( name, data.properties[ name ] );
		} );
		page.classList.toggle( 'fahrzeugsync-dark', !! data.dark );
		if ( warning ) {
			warning.hidden = !! data.readable;
		}
	}

	function refresh() {
		var body = new window.FormData( form );
		var ticket = ++latest;

		body.set( 'action', 'fahrzeugsync_style_preview' );
		body.set( 'nonce', config.nonce );

		window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( answer ) {
				if ( ticket === latest && answer && answer.success ) {
					apply( answer.data );
				}
			} )
			.catch( function () {} );
	}

	function schedule() {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, 150 );
	}

	$( form ).find( '.fahrzeugsync-colour' ).wpColorPicker( {
		palettes: config.palette,
		change: schedule,
		clear: schedule
	} );

	form.addEventListener( 'change', schedule );
	form.addEventListener( 'input', schedule );
}( window.jQuery ) );
