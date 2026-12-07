// Small allowlist HTML sanitizer for the editor preview of rich text
// (the server runs wp_kses_post on save; this protects the editor itself).
const TAGS = new Set( [ 'a', 'abbr', 'b', 'blockquote', 'br', 'code', 'em', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'i', 'li', 'ol', 'p', 'pre', 'span', 'strong', 'sub', 'sup', 'u', 'ul' ] );
const DROP = new Set( [ 'script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template' ] );
const SAFE_URL = /^(https?:|mailto:|tel:|\/|#|\?)/i;

export function sanitizeHtml( html ) {
	const doc = new DOMParser().parseFromString( '<body>' + html + '</body>', 'text/html' );
	const out = document.createElement( 'div' );
	const walk = ( src, dst ) => {
		src.childNodes.forEach( ( node ) => {
			if ( node.nodeType === 3 ) {
				dst.appendChild( document.createTextNode( node.textContent ) );
			} else if ( node.nodeType === 1 ) {
				const tag = node.tagName.toLowerCase();
				if ( DROP.has( tag ) ) return;
				if ( TAGS.has( tag ) ) {
					const el = document.createElement( tag );
					const st = ( node.getAttribute( 'style' ) || '' ).trim();
					const al = /^text-align:\s*(left|center|right|justify);?$/i.exec( st );
					if ( al && [ 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote' ].includes( tag ) ) el.setAttribute( 'style', 'text-align:' + al[ 1 ].toLowerCase() );
					if ( tag === 'a' ) {
						const href = node.getAttribute( 'href' ) || '';
						if ( SAFE_URL.test( href.trim() ) ) el.setAttribute( 'href', href.trim() );
					}
					walk( node, el );
					dst.appendChild( el );
				} else {
					walk( node, dst );
				}
			}
		} );
	};
	walk( doc.body, out );
	return out.innerHTML;
}

/** Rough client-side equivalent of wpautop() for plain text. */
export function autop( html ) {
	if ( /<(p|ul|ol|li|h[1-6]|blockquote|pre|div)\b/i.test( html ) ) return html;
	return html
		.trim()
		.split( /\n\s*\n/ )
		.filter( Boolean )
		.map( ( p ) => '<p>' + p.replace( /\n/g, '<br>' ) + '</p>' )
		.join( '\n' );
}
