/* HexaBuilder - Image carousel: arrows, dots, keyboard, autoplay with pause. Works without it (swipe). */
( function () {
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	function btn( cls, label, text, fn ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = cls;
		b.setAttribute( 'aria-label', label );
		b.textContent = text;
		b.addEventListener( 'click', fn );
		return b;
	}
	function setup( el ) {
		var track = el.querySelector( '.hxb-car__track' );
		var slides = track ? track.querySelectorAll( '.hxb-car__slide' ) : [];
		if ( slides.length < 2 ) return;
		var d = el.dataset, page = 0, pages = 0, per = 1, dots = [], timer = 0, pause = null, paused = false, hover = false, focus = false;
		var nav = document.createElement( 'div' );
		var box = document.createElement( 'div' );
		nav.className = 'hxb-car__nav';
		box.className = 'hxb-car__dots';
		nav.append(
			btn( 'hxb-car__prev', d.lPrev || '', '‹', function () { go( page - 1, true ); } ),
			box,
			btn( 'hxb-car__next', d.lNext || '', '›', function () { go( page + 1, true ); } )
		);
		var delay = parseInt( d.autoplay || '0', 10 );
		if ( delay > 0 && ! reduce ) {
			pause = btn( 'hxb-car__pause', d.lPause || '', '❚❚', function () {
				paused = ! paused;
				pause.setAttribute( 'aria-label', ( paused ? d.lPlay : d.lPause ) || '' );
				pause.textContent = paused ? '▶' : '❚❚';
			} );
			nav.append( pause );
			setInterval( function () {
				if ( ! paused && ! hover && ! focus && ! document.hidden && pages > 1 ) go( page + 1, false );
			}, delay );
		}
		el.append( nav );
		el.classList.add( 'is-js' );

		// Distance from the first slide; negative in right-to-left languages, like scrollLeft.
		function offset( i ) {
			return slides[ i ].offsetLeft - slides[ 0 ].offsetLeft;
		}
		function first( p ) {
			return Math.min( p * per, slides.length - per );
		}
		function mark() {
			dots.forEach( function ( b, n ) { b.setAttribute( 'aria-current', n === page ? 'true' : 'false' ); } );
		}
		function go( p, user ) {
			page = ( p + pages ) % pages;
			track.scrollTo( { left: offset( first( page ) ), behavior: reduce ? 'auto' : 'smooth' } );
			mark();
			if ( user && pause && ! paused ) pause.click();
		}
		// How many slides fit depends on the screen, and the carousel can start hidden (tabs, accordion).
		function measure() {
			if ( ! track.clientWidth ) return;
			per = Math.min( slides.length, Math.max( 1, Math.round( track.clientWidth / Math.abs( offset( 1 ) ) ) ) );
			var n = Math.ceil( slides.length / per );
			if ( n !== pages ) {
				pages = n;
				box.textContent = '';
				dots = [];
				for ( var i = 0; i < pages; i++ ) {
					dots.push( btn( 'hxb-car__dot', ( d.lGoto || '%d' ).replace( '%d', i + 1 ), '', go.bind( null, i, true ) ) );
				}
				box.append.apply( box, dots );
				nav.hidden = pages < 2;
			}
			sync();
		}
		function sync() {
			var best = 0;
			for ( var p = 1; p < pages; p++ ) {
				if ( Math.abs( offset( first( p ) ) - track.scrollLeft ) < Math.abs( offset( first( best ) ) - track.scrollLeft ) ) best = p;
			}
			page = best;
			mark();
		}
		track.addEventListener( 'scroll', function () {
			clearTimeout( timer );
			timer = setTimeout( sync, 120 );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			var step = { ArrowLeft: -1, ArrowRight: 1 }[ e.key ];
			if ( ! step ) return;
			e.preventDefault();
			go( page + ( getComputedStyle( track ).direction === 'rtl' ? -step : step ), true );
		} );
		el.addEventListener( 'mouseenter', function () { hover = true; } );
		el.addEventListener( 'mouseleave', function () { hover = false; } );
		el.addEventListener( 'focusin', function () { focus = true; } );
		el.addEventListener( 'focusout', function () { focus = false; } );
		measure();
		if ( window.ResizeObserver ) new ResizeObserver( measure ).observe( track );
	}
	Array.prototype.forEach.call( document.querySelectorAll( '.hxb-car' ), setup );
} )();
