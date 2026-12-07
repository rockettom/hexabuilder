/* HexaBuilder - Video: loads the player only after a click. */
( function () {
	var OK = /^https:\/\/(www\.youtube-nocookie\.com\/embed\/[A-Za-z0-9_-]{11}\?|player\.vimeo\.com\/video\/\d+\?)/;
	document.addEventListener( 'click', function ( e ) {
		var a = e.target && e.target.closest ? e.target.closest( 'a[data-hxb-embed]' ) : null;
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0 ) return;
		var src = a.getAttribute( 'data-hxb-embed' ) || '';
		if ( ! OK.test( src ) ) return;
		e.preventDefault();
		var f = document.createElement( 'iframe' );
		f.src = src;
		f.title = a.getAttribute( 'data-hxb-title' ) || '';
		f.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
		f.setAttribute( 'allowfullscreen', '' );
		f.referrerPolicy = 'strict-origin-when-cross-origin';
		a.replaceWith( f );
		f.focus();
	} );
} )();
