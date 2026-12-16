/* HexaBuilder PRO - Progress bars: fill when scrolled into view (bars stay full without this script). */
( function () {
	if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) return;
	if ( ! ( 'IntersectionObserver' in window ) ) return;
	var io = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( en ) {
			if ( ! en.isIntersecting ) return;
			io.unobserve( en.target );
			en.target.classList.add( 'is-in' );
			en.target.classList.remove( 'is-waiting' );
		} );
	}, { threshold: 0.3 } );
	Array.prototype.forEach.call( document.querySelectorAll( '.hxb-progress[data-animate]' ), function ( box ) {
		if ( box.closest( '.hxb-preview' ) ) return;
		var r = box.getBoundingClientRect();
		if ( r.top < window.innerHeight && r.bottom > 0 ) return; // visible at load: keep it full
		box.classList.add( 'is-waiting' );
		io.observe( box );
	} );
} )();
