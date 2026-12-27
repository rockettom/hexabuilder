/* HexaBuilder Folded leaflet: folds the panels under the cover; without this script the leaflet is open. */
( function () {
	function init( root ) {
		var panels = root.querySelectorAll( ':scope > .hxb-leaflet__sheet > .hxb-leaflet__panel' );
		var cover = root.querySelector( ':scope > .hxb-leaflet__sheet > .hxb-leaflet__cover' );
		var open = cover && cover.querySelector( '.hxb-leaflet__open' );
		var close = root.querySelector( ':scope > .hxb-leaflet__close' );
		if ( ! open || ! close ) {
			return;
		}
		function set( closed ) {
			root.classList.toggle( 'is-closed', closed );
			open.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
			cover.inert = ! closed;
			Array.prototype.forEach.call( panels, function ( p ) {
				p.inert = closed;
			} );
		}
		cover.addEventListener( 'click', function () {
			set( false );
			close.focus( { preventScroll: true } );
		} );
		close.addEventListener( 'click', function () {
			set( true );
			open.focus( { preventScroll: true } );
		} );
		root.classList.add( 'is-js' );
		set( true );
		// Folding at the start must not be animated.
		setTimeout( function () {
			root.classList.add( 'is-ready' );
		}, 60 );
	}
	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.hxb-leaflet' ), init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
