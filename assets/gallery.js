/* Smarfle before & after: service and area filters, "Show more photos" and drag to compare (the gallery works without this script). */
( function () {
	'use strict';
	function setup( box ) {
		var jobs = Array.prototype.slice.call( box.querySelectorAll( '.smarfle-ba__job' ) );
		var per = parseInt( box.getAttribute( 'data-count' ), 10 ) || 9;
		var shown = per;
		var want = { service: '', city: '' };
		var more = box.querySelector( '.smarfle-ba__more' );
		var none = box.querySelector( '.smarfle-ba__none' );

		function apply() {
			var matching = 0;
			jobs.forEach( function ( li ) {
				var ok = ( ! want.service || li.getAttribute( 'data-service' ) === want.service ) && ( ! want.city || li.getAttribute( 'data-city' ) === want.city );
				if ( ok ) {
					matching++;
				}
				li.hidden = ! ( ok && matching <= shown );
			} );
			if ( more ) {
				more.hidden = matching <= shown;
			}
			if ( none ) {
				none.hidden = matching > 0;
			}
		}

		box.querySelectorAll( '.smarfle-ba__filter' ).forEach( function ( group ) {
			var key = group.getAttribute( 'data-key' );
			group.addEventListener( 'click', function ( e ) {
				var chip = e.target.closest( '.smarfle-ba__chip' );
				if ( ! chip ) {
					return;
				}
				group.querySelectorAll( '.smarfle-ba__chip' ).forEach( function ( c ) {
					c.setAttribute( 'aria-pressed', c === chip ? 'true' : 'false' );
				} );
				want[ key ] = chip.getAttribute( 'data-value' ) || '';
				shown = per;
				apply();
			} );
		} );

		if ( more ) {
			more.addEventListener( 'click', function () {
				shown += per;
				apply();
			} );
		}

		box.querySelectorAll( '.smarfle-ba__range' ).forEach( function ( range ) {
			var figure = range.closest( '.smarfle-ba__compare' );
			range.addEventListener( 'input', function () {
				figure.style.setProperty( '--pos', range.value + '%' );
			} );
		} );
	}
	function init() {
		document.querySelectorAll( '.smarfle-ba' ).forEach( setup );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
