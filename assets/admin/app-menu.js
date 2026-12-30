/* HexaApp menu under the icon in the top bar, group names in the menu on the left and descriptions behind "?". No dependencies. */
( function () {
	'use strict';
	var all = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};
	var plain = function ( s ) {
		return String( s ).toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	};

	// Group names are not links.
	all( '#adminmenu .hexa-menu-head > a' ).forEach( function ( a ) {
		var span = document.createElement( 'span' );
		span.textContent = a.textContent;
		a.replaceWith( span );
	} );

	var menu = document.getElementById( 'hexa-app' );
	var button = document.querySelector( '#wp-admin-bar-hexa-app > .ab-item' );
	if ( menu && button ) {
		var search = menu.querySelector( 'input[type=search]' );
		var none = menu.querySelector( '.hexa-app__none' );
		var items = all( '.hexa-app__cols li', menu );
		var groups = all( '[data-group]', menu ).reverse(); // Inner ones first.
		var isOpen = function () { return ! menu.hidden; };

		var filter = function () {
			var words = plain( search.value ).split( /\s+/ ).filter( Boolean );
			var hits = 0;
			items.forEach( function ( li ) {
				var text = plain( li.dataset.words );
				var hit = words.every( function ( w ) { return text.indexOf( w ) !== -1; } );
				li.hidden = ! hit || ( ! words.length && li.hasAttribute( 'data-found' ) );
				hits += li.hidden ? 0 : 1;
			} );
			groups.forEach( function ( g ) {
				g.hidden = ! all( 'li', g ).some( function ( li ) { return ! li.hidden; } );
			} );
			none.hidden = hits > 0;
		};
		var show = function ( on, back ) {
			if ( on === isOpen() ) return;
			menu.hidden = ! on;
			button.setAttribute( 'aria-expanded', String( on ) );
			if ( on ) {
				search.value = '';
				filter();
				search.focus( { preventScroll: true } );
			} else if ( back ) {
				button.focus();
			}
		};

		button.setAttribute( 'role', 'button' );
		button.setAttribute( 'aria-controls', 'hexa-app' );
		button.setAttribute( 'aria-expanded', 'false' );
		all( 'a', menu ).forEach( function ( a ) {
			if ( a.href === location.href.split( '#' )[ 0 ] ) a.setAttribute( 'aria-current', 'page' );
		} );
		button.addEventListener( 'click', function ( e ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey ) return;
			e.preventDefault();
			show( ! isOpen() );
		} );
		button.addEventListener( 'keydown', function ( e ) {
			if ( e.key === ' ' ) {
				e.preventDefault();
				show( ! isOpen() );
			}
		} );
		search.addEventListener( 'input', filter );
		search.addEventListener( 'keydown', function ( e ) {
			var first = items.filter( function ( li ) { return ! li.hidden; } )[ 0 ];
			if ( e.key === 'Enter' && search.value.trim() && first ) {
				e.preventDefault();
				first.querySelector( 'a' ).click();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && isOpen() ) {
				e.preventDefault();
				show( false, true );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( isOpen() && ! menu.contains( e.target ) && ! button.contains( e.target ) ) show( false );
		} );
		menu.addEventListener( 'focusout', function ( e ) {
			if ( e.relatedTarget && ! menu.contains( e.relatedTarget ) && ! button.contains( e.relatedTarget ) ) show( false );
		} );
	}

	// "?" opens the description in a drawer; without JavaScript it is a normal link to the page with the description.
	var drawer = null;
	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( 'a[data-hexa-help]' ) : null;
		if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey || ! window.fetch || ! window.HTMLDialogElement ) return;
		e.preventDefault();
		fetch( link.href, { credentials: 'same-origin' } ).then( function ( r ) {
			if ( ! r.ok ) throw new Error( r.status );
			return r.text();
		} ).then( function ( html ) {
			var page = new DOMParser().parseFromString( html, 'text/html' );
			var head = page.querySelector( '.hexa-help__head' );
			var text = page.querySelector( '.hexa-doc__text' );
			if ( ! head || ! text ) throw new Error( 'empty' );
			if ( ! drawer ) {
				drawer = document.createElement( 'dialog' );
				drawer.className = 'hexa-help';
				document.body.appendChild( drawer );
				drawer.addEventListener( 'click', function ( ev ) {
					var box = drawer.getBoundingClientRect();
					if ( ev.target.closest( '.hexa-help__close' ) || ( ev.target === drawer && ev.clientX < box.left ) ) drawer.close();
				} );
			}
			var close = document.createElement( 'button' );
			close.type = 'button';
			close.className = 'hexa-help__close';
			close.textContent = '\u00d7';
			close.setAttribute( 'aria-label', link.dataset.close || 'Close' );
			drawer.setAttribute( 'aria-label', head.textContent.trim() );
			drawer.replaceChildren.apply( drawer, [ close, document.importNode( head, true ) ].concat( Array.prototype.slice.call( document.importNode( text, true ).childNodes ) ) );
			if ( ! drawer.open ) drawer.showModal();
			drawer.scrollTop = 0;
		} ).catch( function () {
			location.href = link.href;
		} );
	} );
}() );
