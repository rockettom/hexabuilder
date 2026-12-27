// Immutable helpers for the layout tree (an array of container/widget nodes).

export const uid = () => {
	const a = new Uint8Array( 4 );
	crypto.getRandomValues( a );
	return 'n_' + Array.from( a, ( b ) => b.toString( 16 ).padStart( 2, '0' ) ).join( '' );
};

export function getNode( nodes, id ) {
	for ( const n of nodes ) {
		if ( n.id === id ) return n;
		if ( n.children ) {
			const f = getNode( n.children, id );
			if ( f ) return f;
		}
	}
	return null;
}

/** Where a node lives: { parentId (null = root), index } or null. */
export function locate( nodes, id, parentId = null ) {
	for ( let i = 0; i < nodes.length; i++ ) {
		if ( nodes[ i ].id === id ) return { parentId, index: i };
		if ( nodes[ i ].children ) {
			const f = locate( nodes[ i ].children, id, nodes[ i ].id );
			if ( f ) return f;
		}
	}
	return null;
}

export function containsId( node, id ) {
	if ( node.id === id ) return true;
	return ( node.children || [] ).some( ( c ) => containsId( c, id ) );
}

export function updateNode( nodes, id, fn ) {
	let changed = false;
	const out = nodes.map( ( n ) => {
		if ( n.id === id ) {
			changed = true;
			return fn( n );
		}
		if ( n.children ) {
			const c = updateNode( n.children, id, fn );
			if ( c !== n.children ) {
				changed = true;
				return { ...n, children: c };
			}
		}
		return n;
	} );
	return changed ? out : nodes;
}

export function removeNode( nodes, id ) {
	let removed = null;
	const rec = ( list ) => {
		const out = [];
		let changed = false;
		for ( const n of list ) {
			if ( n.id === id ) {
				removed = n;
				changed = true;
				continue;
			}
			if ( n.children ) {
				const c = rec( n.children );
				if ( c !== n.children ) {
					changed = true;
					out.push( { ...n, children: c } );
					continue;
				}
			}
			out.push( n );
		}
		return changed ? out : list;
	};
	const res = rec( nodes );
	return { nodes: res, removed };
}

export function insertAt( nodes, parentId, index, node ) {
	const put = ( list ) => {
		const copy = list.slice();
		copy.splice( Math.max( 0, Math.min( index, copy.length ) ), 0, node );
		return copy;
	};
	if ( parentId === null ) return put( nodes );
	return updateNode( nodes, parentId, ( p ) => ( { ...p, children: put( p.children || [] ) } ) );
}

/** Names of the "slot" fields in the items of a widget's repeaters: { items: 'slot' } for Tabs and Accordion. */
export function slotFields( widget ) {
	const out = {};
	Object.entries( ( widget && widget.fields ) || {} ).forEach( ( [ key, f ] ) => {
		const name = f.type === 'repeater' && Object.keys( f.item_fields || {} ).find( ( k ) => f.item_fields[ k ].type === 'slot' );
		if ( name ) out[ key ] = name;
	} );
	return out;
}

/** The item of a widget that holds a slot container: { key, index, item } or null. */
export function slotItem( node, widget, slot ) {
	for ( const [ key, name ] of Object.entries( slotFields( widget ) ) ) {
		const list = ( node.data || {} )[ key ];
		const index = Array.isArray( list ) ? list.findIndex( ( i ) => i && i[ name ] === slot ) : -1;
		if ( index > -1 ) return { key, index, item: list[ index ] };
	}
	return null;
}

/** Move a node; returns the same array when the move is invalid or a no-op. */
export function moveNode( nodes, id, parentId, index ) {
	const node = getNode( nodes, id );
	if ( ! node || node.slot ) return nodes; // The container of a tab moves with its tab.
	if ( parentId !== null ) {
		const target = getNode( nodes, parentId );
		if ( ! target || target.type !== 'container' || containsId( node, parentId ) ) return nodes;
	}
	const loc = locate( nodes, id );
	if ( ! loc ) return nodes;
	let idx = index;
	if ( loc.parentId === parentId && loc.index < idx ) idx -= 1;
	if ( loc.parentId === parentId && loc.index === idx ) return nodes;
	const { nodes: without } = removeNode( nodes, id );
	return insertAt( without, parentId, idx, node );
}

export function cloneWithNewIds( node, widgets = {} ) {
	const copy = JSON.parse( JSON.stringify( node ) );
	const ids = {};
	const walk = ( n ) => {
		const old = n.id;
		n.id = ids[ old ] = uid();
		// An anchor ID must stay unique on the page: copies (duplicate / paste) do not take it over.
		if ( n.props && n.props.html_id !== undefined ) delete n.props.html_id;
		( n.children || [] ).forEach( walk );
	};
	walk( copy );
	// Links between copied elements (fields of the type "node") lead to the copies.
	const relink = ( n ) => {
		const fields = ( widgets[ n.widget ] || {} ).fields || {};
		Object.keys( fields ).forEach( ( k ) => {
			if ( fields[ k ].type === 'node' && ids[ n.data[ k ] ] ) n.data[ k ] = ids[ n.data[ k ] ];
		} );
		( n.children || [] ).forEach( relink );
	};
	relink( copy );
	return copy;
}

export function depthOf( nodes, id, d = 1 ) {
	for ( const n of nodes ) {
		if ( n.id === id ) return d;
		if ( n.children ) {
			const f = depthOf( n.children, id, d + 1 );
			if ( f ) return f;
		}
	}
	return 0;
}

/** Position of a node among its siblings: { index, count } or null. */
export function siblingPos( nodes, id ) {
	const loc = locate( nodes, id );
	if ( ! loc ) return null;
	if ( ( getNode( nodes, id ) || {} ).slot ) return { index: 0, count: 1 };
	const sibs = loc.parentId === null ? nodes : ( getNode( nodes, loc.parentId ) || { children: [] } ).children || [];
	return { index: loc.index, count: sibs.length };
}
