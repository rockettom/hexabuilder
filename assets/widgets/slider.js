/* HexaBuilder PRO - Slider: arrows, dots, keyboard, autoplay with pause. Works without it (swipe). */
( function () {
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	function btn( cls, label, text ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = cls;
		b.setAttribute( 'aria-label', label );
		b.textContent = text;
		return b;
	}
	function setup( el ) {
		var track = el.querySelector( '.hxb-slider__track' );
		var slides = track ? track.querySelectorAll( '.hxb-slider__slide' ) : [];
		if ( slides.length < 2 ) return;
		el.classList.add( 'is-js' );
		var d = el.dataset, idx = 0, timer = null, paused = false, hover = false, focus = false;
		var nav = document.createElement( 'div' );
		nav.className = 'hxb-slider__nav';
		var prev = btn( 'hxb-slider__prev', d.lPrev || 'Previous', '‹' );
		var next = btn( 'hxb-slider__next', d.lNext || 'Next', '›' );
		var dots = document.createElement( 'div' );
		dots.className = 'hxb-slider__dots';
		var dotEls = [];
		for ( var i = 0; i < slides.length; i++ ) {
			var dot = btn( 'hxb-slider__dot', ( d.lGoto || 'Slide %d' ).replace( '%d', i + 1 ), '' );
			dot.addEventListener( 'click', go.bind( null, i, true ) );
			dotEls.push( dot );
			dots.appendChild( dot );
		}
		nav.appendChild( prev );
		nav.appendChild( dots );
		nav.appendChild( next );
		var delay = parseInt( d.autoplay || '0', 10 ), pause = null;
		if ( delay > 0 && ! reduce ) {
			pause = btn( 'hxb-slider__pause', d.lPause || 'Pause', '❚❚' );
			pause.addEventListener( 'click', function () {
				paused = ! paused;
				pause.setAttribute( 'aria-label', paused ? ( d.lPlay || 'Play' ) : ( d.lPause || 'Pause' ) );
				pause.textContent = paused ? '▶' : '❚❚';
			} );
			nav.appendChild( pause );
		}
		el.appendChild( nav );
		function mark() {
			dotEls.forEach( function ( b, n ) { b.setAttribute( 'aria-current', n === idx ? 'true' : 'false' ); } );
			for ( var n = 0; n < slides.length; n++ ) {
				var hidden = n !== idx;
				slides[ n ].setAttribute( 'aria-hidden', hidden ? 'true' : 'false' );
				var links = slides[ n ].querySelectorAll( 'a,button' );
				for ( var k = 0; k < links.length; k++ ) links[ k ].tabIndex = hidden ? -1 : 0;
			}
		}
		function go( n, user ) {
			idx = ( n + slides.length ) % slides.length;
			track.scrollTo( { left: idx * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' } );
			mark();
			if ( user && pause && ! paused ) pause.click();
		}
		prev.addEventListener( 'click', function () { go( idx - 1, true ); } );
		next.addEventListener( 'click', function () { go( idx + 1, true ); } );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' ) { e.preventDefault(); go( idx - 1, true ); }
			if ( e.key === 'ArrowRight' ) { e.preventDefault(); go( idx + 1, true ); }
		} );
		var raf = 0;
		track.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( function () {
				var n = Math.round( track.scrollLeft / Math.max( 1, track.clientWidth ) );
				if ( n !== idx ) { idx = n; mark(); }
			} );
		} );
		el.addEventListener( 'mouseenter', function () { hover = true; } );
		el.addEventListener( 'mouseleave', function () { hover = false; } );
		el.addEventListener( 'focusin', function () { focus = true; } );
		el.addEventListener( 'focusout', function () { focus = false; } );
		if ( pause ) {
			timer = setInterval( function () {
				if ( ! paused && ! hover && ! focus && ! document.hidden ) go( idx + 1, false );
			}, delay );
		}
		mark();
	}
	Array.prototype.forEach.call( document.querySelectorAll( '.hxb-slider' ), setup );
} )();
