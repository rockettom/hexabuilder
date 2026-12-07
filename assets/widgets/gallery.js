/* HexaBuilder - Gallery lightbox (native <dialog>: Esc closes, focus returns to the image link). */
( function () {
	var dlg, img, cap, links = [], idx = 0;
	function show( i ) {
		idx = ( i + links.length ) % links.length;
		var a = links[ idx ];
		img.src = a.href;
		img.alt = a.getAttribute( 'data-hxb-alt' ) || '';
		var c = a.getAttribute( 'data-hxb-caption' ) || '';
		cap.textContent = c;
		cap.hidden = ! c;
		dlg.querySelector( '.hxb-lb__prev' ).hidden = dlg.querySelector( '.hxb-lb__next' ).hidden = links.length < 2;
	}
	function build( g ) {
		dlg = document.createElement( 'dialog' );
		dlg.className = 'hxb-lb';
		dlg.setAttribute( 'aria-label', g.getAttribute( 'data-hxb-label' ) || '' );
		function btn( cls, label, text, fn ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = cls;
			b.setAttribute( 'aria-label', label );
			b.textContent = text;
			b.addEventListener( 'click', fn );
			return b;
		}
		img = document.createElement( 'img' );
		img.className = 'hxb-lb__img';
		cap = document.createElement( 'p' );
		cap.className = 'hxb-lb__cap';
		dlg.append( img, cap,
			btn( 'hxb-lb__prev', g.getAttribute( 'data-hxb-prev' ) || '', '‹', function () { show( idx - 1 ); } ),
			btn( 'hxb-lb__next', g.getAttribute( 'data-hxb-next' ) || '', '›', function () { show( idx + 1 ); } ),
			btn( 'hxb-lb__close', g.getAttribute( 'data-hxb-close' ) || '', '×', function () { dlg.close(); } ) );
		dlg.addEventListener( 'click', function ( e ) { if ( e.target === dlg ) dlg.close(); } );
		dlg.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' ) show( idx - 1 );
			if ( e.key === 'ArrowRight' ) show( idx + 1 );
		} );
		document.body.appendChild( dlg );
	}
	document.addEventListener( 'click', function ( e ) {
		var a = e.target && e.target.closest ? e.target.closest( 'a[data-hxb-lb]' ) : null;
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0 ) return;
		var g = a.closest( '[data-hxb-lightbox]' );
		if ( ! g || typeof HTMLDialogElement === 'undefined' ) return;
		e.preventDefault();
		if ( ! dlg ) build( g );
		links = Array.prototype.slice.call( g.querySelectorAll( 'a[data-hxb-lb]' ) );
		show( links.indexOf( a ) );
		dlg.showModal();
		dlg.querySelector( '.hxb-lb__close' ).focus();
	} );
} )();
