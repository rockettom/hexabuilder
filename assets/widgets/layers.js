/* HexaBuilder Exploded layers: puts the layers together and moves them apart in view or on a click. */
( function () {
	function init( root ) {
		var button = root.querySelector( ':scope > .hxb-layers__btn' );
		if ( ! button ) {
			return;
		}
		function set( closed ) {
			root.classList.toggle( 'is-closed', closed );
			button.textContent = button.getAttribute( closed ? 'data-open' : 'data-close' );
		}
		root.classList.add( 'is-js' );
		set( true );
		var watch = null;
		button.addEventListener( 'click', function () {
			if ( watch ) {
				watch.disconnect();
			}
			set( ! root.classList.contains( 'is-closed' ) );
		} );
		// Putting the layers together at the start must not be animated.
		setTimeout( function () {
			root.classList.add( 'is-ready' );
			if ( root.getAttribute( 'data-start' ) !== 'scroll' ) {
				return;
			}
			if ( ! window.IntersectionObserver ) {
				set( false );
				return;
			}
			watch = new IntersectionObserver( function ( list ) {
				if ( list[ list.length - 1 ].isIntersecting ) {
					watch.disconnect();
					set( false );
				}
			}, { rootMargin: '-45% 0px -45% 0px' } );
			watch.observe( root );
		}, 60 );
	}
	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.hxb-layers' ), init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
