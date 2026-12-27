/* HexaBuilder Envelope: closes the envelope and opens it on a click; without this script it is open. */
( function () {
	function init( root ) {
		var letter = root.querySelector( ':scope > .hxb-envelope__letter' );
		var body = root.querySelector( ':scope > .hxb-envelope__body' );
		var button = root.querySelector( ':scope > .hxb-envelope__btn' );
		if ( ! letter || ! body || ! button ) {
			return;
		}
		function set( closed ) {
			root.classList.toggle( 'is-closed', closed );
			letter.inert = closed;
			button.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
			button.textContent = button.getAttribute( closed ? 'data-open' : 'data-close' );
		}
		function toggle() {
			set( ! root.classList.contains( 'is-closed' ) );
		}
		body.addEventListener( 'click', toggle );
		button.addEventListener( 'click', toggle );
		root.classList.add( 'is-js' );
		set( true );
		// Closing at the start must not be animated.
		setTimeout( function () {
			root.classList.add( 'is-ready' );
		}, 60 );
	}
	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.hxb-envelope' ), init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
