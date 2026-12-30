/* HexaBuilder admin screens: tabs, search and group switches on "Widgets", colour fields in "Settings". No dependencies. */
( function () {
	'use strict';
	var plain = function ( s ) {
		return String( s ).toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	};
	var all = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};

	var form = document.querySelector( '.hxb-adm__widgets' );
	if ( form ) {
		var bar = document.querySelector( '.hxb-adm__bar' );
		var tabs = all( 'button[data-source]', bar );
		var tiers = all( 'button[data-tier]', bar );
		var search = bar.querySelector( 'input[type=search]' );
		var none = document.querySelector( '.hxb-adm__none' );
		var groups = all( '.hxb-adm__group', form );
		var current = '';
		var tier = '';

		var boxes = function ( group ) {
			return all( '.hxb-adm__card:not([hidden]) .hxb-adm__switch', group );
		};
		var label = function ( group ) {
			var btn = group.querySelector( '.hxb-adm__toggle' );
			var on = boxes( group ).some( function ( b ) { return b.checked; } );
			btn.textContent = on ? btn.dataset.off : btn.dataset.on;
			btn.dataset.next = on ? '' : '1';
		};
		var refresh = function () {
			var words = plain( search.value ).split( /\s+/ ).filter( Boolean );
			var shown = 0;
			groups.forEach( function ( g ) {
				// A search looks through all plugins, the tabs show one of them.
				var here = ( words.length || ! current || g.dataset.source === current ) && ( ! tier || g.dataset.tier === tier );
				var n = 0;
				all( '.hxb-adm__card', g ).forEach( function ( c ) {
					var text = plain( c.dataset.search );
					var hit = here && words.every( function ( w ) { return text.indexOf( w ) !== -1; } );
					c.hidden = ! hit;
					n += hit ? 1 : 0;
				} );
				g.hidden = ! n;
				g.querySelector( '.hxb-adm__h small' ).textContent = n;
				shown += n;
				if ( n ) label( g );
			} );
			none.hidden = shown > 0;
		};
		var open = function ( source ) {
			current = source;
			tabs.forEach( function ( t ) { t.setAttribute( 'aria-pressed', String( t.dataset.source === source ) ); } );
			refresh();
		};

		bar.hidden = false;
		tabs.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				search.value = '';
				window.history.replaceState( null, '', '#' + t.dataset.source );
				open( t.dataset.source );
			} );
		} );
		tiers.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				tier = t.dataset.tier;
				tiers.forEach( function ( o ) { o.setAttribute( 'aria-pressed', String( o === t ) ); } );
				refresh();
			} );
		} );
		search.addEventListener( 'input', refresh );
		search.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) e.preventDefault();
		} );
		groups.forEach( function ( g ) {
			var btn = g.querySelector( '.hxb-adm__toggle' );
			btn.hidden = false;
			btn.addEventListener( 'click', function () {
				var on = btn.dataset.next === '1';
				boxes( g ).forEach( function ( b ) {
					b.checked = on;
					b.closest( '.hxb-adm__card' ).classList.toggle( 'is-off', ! on );
				} );
				label( g );
			} );
		} );
		form.addEventListener( 'change', function ( e ) {
			var card = e.target.closest( '.hxb-adm__card' );
			if ( ! card ) return;
			card.classList.toggle( 'is-off', ! e.target.checked );
			label( card.closest( '.hxb-adm__group' ) );
		} );
		var wanted = window.location.hash.slice( 1 );
		var known = tabs.some( function ( t ) { return t.dataset.source === wanted; } );
		open( known ? wanted : ( tabs[ 0 ] ? tabs[ 0 ].dataset.source : '' ) );
		// Come back to the same tab after saving.
		form.addEventListener( 'submit', function () {
			form.querySelector( 'input[name=hexa_tab]' ).value = current;
		} );
	}

	// Pictures from the media library.
	all( '.hxb-adm__image' ).forEach( function ( box ) {
		var field = box.querySelector( 'input[type=hidden]' );
		var img = box.querySelector( 'img' );
		var remove = box.querySelector( '[data-remove]' );
		var set = function ( id, src ) {
			field.value = id;
			img.hidden = remove.hidden = ! id;
			if ( id ) img.src = src;
		};
		box.querySelector( '[data-choose]' ).addEventListener( 'click', function () {
			if ( ! window.wp || ! wp.media ) return;
			var frame = wp.media( { title: box.dataset.title, multiple: false, library: { type: 'image' } } );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				set( file.id, ( file.sizes && file.sizes.medium ? file.sizes.medium : file ).url );
			} );
			frame.open();
		} );
		remove.addEventListener( 'click', function () {
			set( '', '' );
			box.querySelector( '[data-choose]' ).focus();
		} );
	} );

	// The length field shows only with "Own width".
	all( 'select[data-own]' ).forEach( function ( sel ) {
		var own = document.getElementById( sel.dataset.own );
		var show = function () { own.hidden = sel.value !== 'own'; };
		sel.addEventListener( 'change', show );
		show();
	} );

	// The colour square and the text field next to it always hold the same colour.
	all( '.hxb-adm__token' ).forEach( function ( row ) {
		var pick = row.querySelector( 'input[type=color]' );
		var text = row.querySelector( 'input[type=text]' );
		if ( ! pick ) return;
		pick.addEventListener( 'input', function () { text.value = pick.value; } );
		text.addEventListener( 'input', function () {
			if ( /^#[0-9a-f]{6}$/i.test( text.value ) ) pick.value = text.value;
		} );
	} );
}() );
