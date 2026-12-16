/* HexaBuilder PRO - Animated numbers: count up when scrolled into view. */
( function () {
	if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) return;
	if ( ! ( 'IntersectionObserver' in window ) ) return;
	var lang = document.documentElement.lang || undefined;
	function fmt( v, dec ) {
		try { return new Intl.NumberFormat( lang, { minimumFractionDigits: dec, maximumFractionDigits: dec } ).format( v ); } catch ( e ) { return v.toFixed( dec ); }
	}
	function run( box ) {
		var ms = parseInt( box.getAttribute( 'data-duration' ) || '2000', 10 ), t0 = null;
		var vals = Array.prototype.slice.call( box.querySelectorAll( '.hxb-counter__val[data-to]' ) );
		function step( t ) {
			if ( t0 === null ) t0 = t;
			var p = Math.min( 1, ( t - t0 ) / ms ), e = 1 - Math.pow( 1 - p, 3 );
			vals.forEach( function ( el ) {
				var to = parseFloat( el.getAttribute( 'data-to' ) ), dec = parseInt( el.getAttribute( 'data-dec' ) || '0', 10 );
				el.textContent = fmt( p < 1 ? to * e : to, dec );
			} );
			if ( p < 1 ) requestAnimationFrame( step );
		}
		requestAnimationFrame( step );
	}
	var io = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( en ) {
			if ( en.isIntersecting ) { io.unobserve( en.target ); run( en.target ); }
		} );
	}, { threshold: 0.4 } );
	Array.prototype.forEach.call( document.querySelectorAll( '.hxb-counter' ), function ( box ) {
		var r = box.getBoundingClientRect();
		if ( r.top < window.innerHeight && r.bottom > 0 ) return; // already visible at load: keep the final value
		Array.prototype.forEach.call( box.querySelectorAll( '.hxb-counter__val[data-to]' ), function ( el ) {
			el.textContent = fmt( 0, parseInt( el.getAttribute( 'data-dec' ) || '0', 10 ) );
		} );
		io.observe( box );
	} );
} )();
