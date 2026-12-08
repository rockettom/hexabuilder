/* HexaBuilder - Map: loads the map only after a click. */
( function () {
	var OK = /^https:\/\/(www\.google\.com\/maps\?|www\.openstreetmap\.org\/export\/embed\.html\?)/;
	document.addEventListener( 'click', function ( e ) {
		var b = e.target && e.target.closest ? e.target.closest( '.hxb-map__load' ) : null;
		if ( ! b ) return;
		var box = b.closest( '[data-hxb-map]' );
		var src = box ? box.getAttribute( 'data-hxb-map' ) || '' : '';
		if ( ! OK.test( src ) ) return;
		var f = document.createElement( 'iframe' );
		f.src = src;
		f.title = box.getAttribute( 'data-hxb-title' ) || '';
		f.loading = 'lazy';
		f.referrerPolicy = 'no-referrer-when-downgrade';
		box.querySelector( '.hxb-map__gate' ).replaceWith( f );
		f.focus();
	} );
} )();
