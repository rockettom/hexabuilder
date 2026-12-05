/* HexaBuilder Tabs: progressive enhancement of server-rendered markup (ARIA tabs pattern). */
( function () {
	function init( root ) {
		var tabs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .hxb-tabs__list > [role="tab"]' ) );
		var panels = Array.prototype.slice.call( root.querySelectorAll( ':scope > [role="tabpanel"]' ) );
		if ( ! tabs.length || tabs.length !== panels.length ) {
			return;
		}
		var vertical = root.getAttribute( 'data-orientation' ) === 'vertical';
		function select( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				var on = i === index;
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on ? 0 : -1;
				panels[ i ].hidden = ! on;
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
		}
		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				select( i, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var prev = vertical ? 'ArrowUp' : 'ArrowLeft';
				var next = vertical ? 'ArrowDown' : 'ArrowRight';
				var target = null;
				if ( e.key === next ) {
					target = ( i + 1 ) % tabs.length;
				} else if ( e.key === prev ) {
					target = ( i - 1 + tabs.length ) % tabs.length;
				} else if ( e.key === 'Home' ) {
					target = 0;
				} else if ( e.key === 'End' ) {
					target = tabs.length - 1;
				}
				if ( target !== null ) {
					e.preventDefault();
					select( target, true );
				}
			} );
		} );
		root.classList.add( 'is-js' );
		select( 0, false );
	}
	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.hxb-tabs' ), init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
