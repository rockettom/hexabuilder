/* HexaBuilder - Connector: draws a line between two elements and keeps it in place when the page changes. */
( function () {
	var GAP = 6, HEAD = 9;
	var normal = { top: [ 0, -1 ], bottom: [ 0, 1 ], left: [ -1, 0 ], right: [ 1, 0 ] };
	var r1 = function ( n ) { return Math.round( n * 10 ) / 10; };

	function box( root, id ) {
		var el = root.querySelector( '.hxb-' + CSS.escape( id ) );
		if ( ! el ) return null;
		var r = el.getBoundingClientRect();
		if ( el.classList.contains( 'hxb-heading' ) && el.firstChild ) {
			// A heading is as wide as its column: the line should touch the words.
			var range = el.ownerDocument.createRange();
			range.selectNodeContents( el );
			r = range.getBoundingClientRect();
		}
		return r.width || r.height ? { el: el, l: r.left, t: r.top, r: r.right, b: r.bottom, x: ( r.left + r.right ) / 2, y: ( r.top + r.bottom ) / 2 } : null;
	}

	/** The middle of a side, moved a little away from the element. */
	function at( b, side, gap ) {
		var n = normal[ side ];
		return { x: ( n[ 0 ] ? ( n[ 0 ] > 0 ? b.r : b.l ) : b.x ) + n[ 0 ] * gap, y: ( n[ 1 ] ? ( n[ 1 ] > 0 ? b.b : b.t ) : b.y ) + n[ 1 ] * gap, n: n };
	}

	/** Whether another element stands on the straight way between two elements. */
	function blocked( doc, a, b, across ) {
		var x = ( a.x + b.x ) / 2, y = ( a.y + b.y ) / 2;
		var w = across ? [ Math.min( a.r, b.r ), Math.max( a.l, b.l ), y, y ] : [ x, x, Math.min( a.b, b.b ), Math.max( a.t, b.t ) ];
		return Array.prototype.some.call( doc.querySelectorAll( '.hxb-c,.hxb-w:not(.hxb-conn)' ), function ( el ) {
			if ( a.el.contains( el ) || b.el.contains( el ) || el.contains( a.el ) || el.contains( b.el ) ) return false;
			var r = el.getBoundingClientRect();
			return r.height && r.top < w[ 3 ] - ( across ? 0 : 2 ) && r.bottom > w[ 2 ] + ( across ? 0 : 2 ) && r.left < w[ 1 ] - ( across ? 2 : 0 ) && r.right > w[ 0 ] + ( across ? 2 : 0 );
		} );
	}

	function route( shape, p, q, side ) {
		if ( side ) {
			// Around the elements that stand in between, beside the column or under the row.
			if ( p.n[ 1 ] ) {
				return { d: 'M' + p.x + ' ' + p.y + ( shape === 'curve' ? 'C' + p.x + ' ' + side + ' ' + q.x + ' ' + side + ' ' : 'V' + side + 'H' + q.x + 'L' ) + q.x + ' ' + q.y, dir: q.n };
			}
			return { d: 'M' + p.x + ' ' + p.y + ( shape === 'curve' ? 'C' + side + ' ' + p.y + ' ' + side + ' ' + q.y + ' ' : 'H' + side + 'V' + q.y + 'L' ) + q.x + ' ' + q.y, dir: [ 1, 0 ] };
		}
		var dx = q.x - p.x, dy = q.y - p.y;
		if ( shape === 'straight' ) {
			var len = Math.hypot( dx, dy ) || 1;
			return { d: 'M' + p.x + ' ' + p.y + 'L' + q.x + ' ' + q.y, dir: [ -dx / len, -dy / len ] };
		}
		if ( shape === 'elbow' ) {
			return { d: 'M' + p.x + ' ' + p.y + ( p.n[ 0 ] ? 'H' + r1( p.x + dx / 2 ) + 'V' + q.y : 'V' + r1( p.y + dy / 2 ) + 'H' + q.x ) + 'L' + q.x + ' ' + q.y, dir: q.n };
		}
		var k = Math.max( Math.abs( p.n[ 0 ] ? dx : dy ) / 2, 4 );
		return { d: 'M' + p.x + ' ' + p.y + 'C' + r1( p.x + p.n[ 0 ] * k ) + ' ' + r1( p.y + p.n[ 1 ] * k ) + ' ' + r1( q.x + q.n[ 0 ] * k ) + ' ' + r1( q.y + q.n[ 1 ] * k ) + ' ' + q.x + ' ' + q.y, dir: q.n };
	}

	/** Arrowhead at a point; dir leads from the point back along the line. */
	function head( p, dir, size ) {
		var c = Math.cos( .5 ), s = Math.sin( .5 );
		var arm = function ( k ) { return r1( p.x + size * ( dir[ 0 ] * c - k * dir[ 1 ] * s ) ) + ' ' + r1( p.y + size * ( k * dir[ 0 ] * s + dir[ 1 ] * c ) ); };
		return 'M' + arm( 1 ) + 'L' + p.x + ' ' + p.y + 'L' + arm( -1 );
	}

	function draw( el ) {
		var doc = el.ownerDocument, a = box( doc, el.dataset.from ), b = box( doc, el.dataset.to );
		var on = !! ( a && b );
		if ( on ) {
			var h = Math.max( b.l - a.r, a.l - b.r ), v = Math.max( b.t - a.b, a.t - b.b );
			on = Math.max( h, v ) > 2; // Elements that lie on one another have nothing to join.
		}
		el.classList.toggle( 'is-on', on );
		if ( ! on ) return;
		var origin = el.getBoundingClientRect(), space = Math.max( h, v ), gap = Math.min( GAP, space / 5 ), side = 0, sa, sb;
		if ( h >= v && blocked( doc, a, b, true ) ) {
			sa = sb = 'bottom';
			gap = 4;
			side = r1( Math.max( a.b, b.b ) + 32 - origin.top );
		} else if ( h >= v ) {
			sa = b.l >= a.r ? 'right' : 'left';
			sb = sa === 'right' ? 'left' : 'right';
		} else if ( blocked( doc, a, b ) ) {
			sa = sb = 'right';
			gap = 2;
			side = r1( Math.min( Math.max( a.r, b.r ) + 28, doc.documentElement.clientWidth - 5 ) - origin.left );
		} else {
			sa = b.t >= a.b ? 'bottom' : 'top';
			sb = sa === 'bottom' ? 'top' : 'bottom';
		}
		var p = at( a, sa, gap ), q = at( b, sb, gap );
		[ p, q ].forEach( function ( o ) { o.x = r1( o.x - origin.left ); o.y = r1( o.y - origin.top ); } );
		var way = route( el.dataset.shape, p, q, side );
		var line = el.querySelector( '.hxb-conn__line' ), heads = '', width = parseFloat( getComputedStyle( el ).getPropertyValue( '--hxb-cw' ) ) || 2;
		var size = Math.min( HEAD + width * 1.5, side ? 12 : space * .55 );
		if ( el.dataset.ends !== 'none' ) heads = head( q, way.dir, size );
		if ( el.dataset.ends === 'both' ) heads += head( p, el.dataset.shape === 'straight' && ! side ? [ -way.dir[ 0 ], -way.dir[ 1 ] ] : p.n, size );
		if ( line.getAttribute( 'd' ) === way.d ) return;
		line.setAttribute( 'd', way.d );
		el.querySelector( '.hxb-conn__head' ).setAttribute( 'd', heads );
		var label = el.querySelector( '.hxb-conn__label' );
		if ( label ) {
			var m = line.getPointAtLength( line.getTotalLength() / 2 ), half = label.offsetWidth / 2 + 4;
			// The caption never sticks out of the screen.
			var x = Math.max( half, Math.min( doc.documentElement.clientWidth - half, ( ! side && v > h && v < 90 ? half + 6 : 0 ) + m.x + origin.left ) ) - origin.left; // Beside a short vertical line.
			label.style.left = r1( x ) + 'px';
			label.style.top = r1( m.y ) + 'px';
		}
	}

	function all() {
		document.querySelectorAll( '.hxb-conn' ).forEach( draw );
	}
	var frame = 0;
	function soon() {
		cancelAnimationFrame( frame );
		frame = requestAnimationFrame( all );
	}
	function start() {
		all();
		if ( document.getElementById( 'hxb-base' ) ) {
			setInterval( all, 200 ); // The editor changes the page all the time.
			return;
		}
		if ( ! document.querySelector( '.hxb-conn' ) ) return;
		window.addEventListener( 'resize', soon );
		window.addEventListener( 'load', soon );
		[ 'transitionend', 'animationend', 'toggle' ].forEach( function ( e ) { document.addEventListener( e, soon, true ); } );
		if ( document.fonts && document.fonts.ready ) document.fonts.ready.then( soon );
		if ( window.ResizeObserver ) {
			var ro = new ResizeObserver( soon );
			ro.observe( document.body );
			document.querySelectorAll( '.hxb-conn' ).forEach( function ( el ) {
				[ el.dataset.from, el.dataset.to ].forEach( function ( id ) {
					var t = box( document, id );
					if ( t ) ro.observe( t.el );
				} );
			} );
		}
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
	else start();
} )();
