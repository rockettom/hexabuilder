import { create } from 'zustand';
import * as T from './tree.js';
import { cfg, t, widgetById, isOff } from './config.js';
import { SIDES } from './css.js';
import { cleanNode, cleanProps, cleanExt, extSections, height } from './clip.js';

const CLIP_KEY = 'hexa_clipboard';
let memClip = null;

function readClip() {
	try {
		const raw = window.localStorage.getItem( CLIP_KEY );
		if ( raw ) {
			const data = JSON.parse( raw );
			if ( data && data.v === 1 && data.node ) return data.node;
		}
	} catch ( e ) {
		/* storage unavailable: use memory */
	}
	return memClip;
}

function writeClip( node ) {
	memClip = node;
	try {
		window.localStorage.setItem( CLIP_KEY, JSON.stringify( { v: 1, node } ) );
	} catch ( e ) {
		/* keep memory copy */
	}
}



const STYLE_KEY = 'hexa_style_clip';

function readStyle() {
	try {
		const raw = window.localStorage.getItem( STYLE_KEY );
		const data = raw ? JSON.parse( raw ) : null;
		return data && data.v === 1 ? data : null;
	} catch ( e ) {
		return null;
	}
}

/** Style props over the element's own; a pasted common padding or margin also replaces the element's single sides. */
function mergeStyle( own, pasted ) {
	const out = { ...( own || {} ) };
	[ 'padding', 'margin' ].filter( ( k ) => pasted[ k ] !== undefined ).forEach( ( k ) => SIDES.forEach( ( s ) => delete out[ k + '_' + s ] ) );
	return { ...out, ...pasted };
}

const MAX_HISTORY = 100;

/** Short description of an element for the history list. */
function nodeLabel( tree, id ) {
	const n = id ? T.getNode( tree, id ) : null;
	if ( ! n ) return '';
	if ( n.name ) return n.name;
	return n.type === 'container' ? t( 'container' ) : ( widgetById[ n.widget ] || {} ).title || n.widget;
}

export const useStore = create( ( set, get ) => ( {
	tree: cfg.tree && Array.isArray( cfg.tree.root ) ? cfg.tree.root : [],
	title: cfg.title || '',
	status: cfg.status || 'draft',
	viewUrl: cfg.viewUrl,
	selectedId: null,
	hoverId: null,
	picking: null,
	device: 'desktop',
	leftTab: 'layers',
	collapsed: {},
	template: cfg.template || 'default',
	past: [],
	future: [],
	pastL: [],
	futureL: [],
	curL: t( 'h_initial' ),
	rev: 0,
	lastGroup: null,
	lastTime: 0,
	dirty: false,
	saving: false,
	error: null,
	warnings: [],
	confirmedReplace: false,
	hasClip: readClip() !== null,
	hasStyle: readStyle() !== null,
	tokensRev: 0,
	savingTokens: false,
	importOpen: !! cfg.hasContent && ( ( cfg.tree && cfg.tree.root ? cfg.tree.root.length : 0 ) === 0 ),
	importing: false,

	// --- history -----------------------------------------------------------
	commit( next, group, label ) {
		const s = get();
		if ( next === s.tree ) return;
		const now = Date.now();
		const merge = group && s.lastGroup === group && now - s.lastTime < 1200;
		set( {
			tree: next,
			past: merge ? s.past : [ ...s.past, s.tree ].slice( -MAX_HISTORY ),
			pastL: merge ? s.pastL : [ ...s.pastL, s.curL ].slice( -MAX_HISTORY ),
			curL: label || s.curL,
			future: [],
			futureL: [],
			dirty: true,
			rev: s.rev + 1,
			lastGroup: group || null,
			lastTime: now,
		} );
	},
	undo() {
		const s = get();
		if ( ! s.past.length ) return;
		const prev = s.past[ s.past.length - 1 ];
		set( {
			tree: prev,
			past: s.past.slice( 0, -1 ),
			pastL: s.pastL.slice( 0, -1 ),
			curL: s.pastL[ s.pastL.length - 1 ],
			future: [ s.tree, ...s.future ],
			futureL: [ s.curL, ...s.futureL ],
			dirty: true,
			rev: s.rev + 1,
			lastGroup: null,
			selectedId: s.selectedId && T.getNode( prev, s.selectedId ) ? s.selectedId : null,
		} );
	},
	redo() {
		const s = get();
		if ( ! s.future.length ) return;
		const [ next, ...rest ] = s.future;
		set( {
			tree: next,
			past: [ ...s.past, s.tree ],
			pastL: [ ...s.pastL, s.curL ],
			curL: s.futureL[ 0 ],
			future: rest,
			futureL: s.futureL.slice( 1 ),
			dirty: true,
			rev: s.rev + 1,
			lastGroup: null,
			selectedId: s.selectedId && T.getNode( next, s.selectedId ) ? s.selectedId : null,
		} );
	},

	/** Jump to any state of the history list (0 = initial). Later states stay available for redo. */
	jumpTo( index ) {
		const s = get();
		const states = [ ...s.past, s.tree, ...s.future ];
		const labels = [ ...s.pastL, s.curL, ...s.futureL ];
		if ( index < 0 || index >= states.length || index === s.past.length ) return;
		const tree = states[ index ];
		set( {
			tree,
			past: states.slice( 0, index ),
			pastL: labels.slice( 0, index ),
			curL: labels[ index ],
			future: states.slice( index + 1 ),
			futureL: labels.slice( index + 1 ),
			dirty: true,
			rev: s.rev + 1,
			lastGroup: null,
			selectedId: s.selectedId && T.getNode( tree, s.selectedId ) ? s.selectedId : null,
		} );
	},

	// --- UI state ----------------------------------------------------------
	select( id ) {
		const { picking, setData } = get();
		if ( ! picking ) {
			set( { selectedId: id } );
			return;
		}
		// The click answers the question of a field ("which element?"), the selection stays.
		if ( ! id || id === picking.id ) return;
		set( { picking: null } );
		setData( picking.id, picking.key, id );
	},
	/** Let the next click on an element fill a field of the selected widget; null cancels. */
	pick: ( picking ) => set( { picking } ),
	hover: ( id ) => set( ( s ) => ( s.hoverId === id ? s : { hoverId: id } ) ),
	setDevice: ( device ) => set( { device } ),
	setLeftTab: ( leftTab ) => set( { leftTab } ),
	toggleCollapsed: ( id ) => set( ( s ) => ( { collapsed: { ...s.collapsed, [ id ]: ! s.collapsed[ id ] } } ) ),
	setTemplate( v ) {
		set( { template: v, dirty: true, rev: get().rev + 1 } );
	},
	dismissError: () => set( { error: null } ),
	dismissWarnings: () => set( { warnings: [] } ),

	// --- tree operations -----------------------------------------------------
	/** Insert a node: inside the selected container, after a selected widget, or at the root. */
	addNode( node ) {
		const s = get();
		let next;
		const sel = s.selectedId ? T.getNode( s.tree, s.selectedId ) : null;
		if ( ! sel ) {
			next = T.insertAt( s.tree, null, s.tree.length, node );
		} else if ( sel.type === 'container' ) {
			next = T.insertAt( s.tree, sel.id, ( sel.children || [] ).length, node );
		} else {
			const loc = T.locate( s.tree, sel.id );
			next = T.insertAt( s.tree, loc.parentId, loc.index + 1, node );
		}
		get().commit( next, null, t( 'h_added' ) + ' · ' + nodeLabel( next, node.id ) );
		set( { selectedId: node.id } );
	},
	/** Make room for elements in an item of a widget (a tab, an accordion section) and open the list of widgets. */
	addSlot( id, key, index ) {
		const s = get();
		const node = T.getNode( s.tree, id );
		const name = node && T.slotFields( widgetById[ node.widget ] )[ key ];
		if ( ! name || T.depthOf( s.tree, id ) + 2 > ( ( cfg.limits && cfg.limits.depth ) || 8 ) ) {
			set( { error: t( 'slot_too_deep' ) } );
			return;
		}
		const slot = T.uid();
		const box = { id: T.uid(), type: 'container', slot, props: { display: 'flex', direction: 'column', gap: 'token:gap-s' }, children: [] };
		const next = T.updateNode( s.tree, id, ( n ) => ( {
			...n,
			data: { ...n.data, [ key ]: n.data[ key ].map( ( it, i ) => ( i === index ? { ...it, [ name ]: slot } : it ) ) },
			children: [ ...( n.children || [] ), box ],
		} ) );
		get().commit( next, null, t( 'h_added' ) + ' · ' + t( 'container' ) );
		set( { selectedId: box.id, leftTab: 'add' } );
	},
	removeNode( id ) {
		const s = get();
		const { nodes: without, removed } = T.removeNode( s.tree, id );
		let nodes = without;
		if ( removed && removed.slot ) {
			// The item of the widget stays, with its text only.
			nodes = T.updateNode( without, T.locate( s.tree, id ).parentId, ( n ) => {
				const at = T.slotItem( n, widgetById[ n.widget ], removed.slot );
				if ( ! at ) return n;
				const name = T.slotFields( widgetById[ n.widget ] )[ at.key ];
				return { ...n, data: { ...n.data, [ at.key ]: n.data[ at.key ].map( ( it, i ) => ( i === at.index ? { ...it, [ name ]: '' } : it ) ) } };
			} );
		}
		get().commit( nodes, null, t( 'h_deleted' ) + ' · ' + nodeLabel( s.tree, id ) );
		if ( s.selectedId && ! T.getNode( nodes, s.selectedId ) ) set( { selectedId: null } );
	},
	duplicateNode( id ) {
		const s = get();
		const node = T.getNode( s.tree, id );
		const loc = T.locate( s.tree, id );
		if ( ! node || ! loc || node.slot || isOff( node ) ) return;
		const copy = T.cloneWithNewIds( node, widgetById );
		get().commit( T.insertAt( s.tree, loc.parentId, loc.index + 1, copy ), null, t( 'h_duplicated' ) + ' · ' + nodeLabel( s.tree, id ) );
		set( { selectedId: copy.id } );
	},
	moveBy( id, delta ) {
		const s = get();
		const loc = T.locate( s.tree, id );
		if ( ! loc ) return;
		const siblings = loc.parentId === null ? s.tree : T.getNode( s.tree, loc.parentId ).children;
		const to = loc.index + delta;
		if ( to < 0 || to >= siblings.length ) return;
		get().commit( T.moveNode( s.tree, id, loc.parentId, delta > 0 ? to + 1 : to ), null, t( 'h_moved' ) + ' · ' + nodeLabel( s.tree, id ) );
		set( { selectedId: id, followTick: ( s.followTick || 0 ) + 1 } );
	},
	moveTo( id, parentId, index ) {
		const s = get();
		get().commit( T.moveNode( s.tree, id, parentId, index ), null, t( 'h_moved' ) + ' · ' + nodeLabel( s.tree, id ) );
	},
	setProp( id, key, value ) {
		get().setProps( id, { [ key ]: value } );
	},
	/** Set several properties of a node on the current device in one step. */
	setProps( id, values ) {
		const s = get();
		const device = s.device;
		const next = T.updateNode( s.tree, id, ( n ) => {
			const apply = ( obj ) => {
				const o = { ...( obj || {} ) };
				Object.entries( values ).forEach( ( [ key, value ] ) => {
					if ( value === undefined || value === null || value === '' ) delete o[ key ];
					else o[ key ] = value;
				} );
				return o;
			};
			if ( device === 'desktop' || [ 'tag', 'hide_desktop', 'hide_tablet', 'hide_mobile', 'css_class', 'html_id' ].includes( Object.keys( values )[ 0 ] ) ) return { ...n, props: apply( n.props ) };
			const responsive = { ...( n.responsive || {} ) };
			const dev = apply( responsive[ device ] );
			if ( Object.keys( dev ).length ) responsive[ device ] = dev;
			else delete responsive[ device ];
			const out = { ...n };
			if ( Object.keys( responsive ).length ) out.responsive = responsive;
			else delete out.responsive;
			return out;
		} );
		get().commit( next, 'prop:' + id + ':' + Object.keys( values ).join() + ':' + device, t( 'h_props' ) + ' · ' + nodeLabel( next, id ) );
	},
	setName( id, name ) {
		const s = get();
		const clean = String( name || '' ).trim().slice( 0, 60 );
		const next = T.updateNode( s.tree, id, ( n ) => {
			const out = { ...n };
			if ( clean ) out.name = clean;
			else delete out.name;
			return out;
		} );
		get().commit( next, null, t( 'h_renamed' ) + ' · ' + ( clean || nodeLabel( s.tree, id ) ) );
	},
	setData( id, key, value ) {
		const s = get();
		const next = T.updateNode( s.tree, id, ( n ) => {
			const out = { ...n, data: { ...( n.data || {} ), [ key ]: value } };
			// The elements of a removed item go with it.
			if ( n.children ) out.children = n.children.filter( ( c ) => T.slotItem( out, widgetById[ n.widget ], c.slot ) );
			return out;
		} );
		get().commit( next, 'data:' + id + ':' + key, t( 'h_content' ) + ' · ' + nodeLabel( next, id ) );
	},

	// --- clipboard (shared between pages through localStorage) ----------------------
	copyNode( id ) {
		const node = T.getNode( get().tree, id );
		if ( ! node || isOff( node ) ) return;
		writeClip( node );
		set( { hasClip: true } );
	},
	cutNode( id ) {
		if ( isOff( T.getNode( get().tree, id ) ) ) return;
		get().copyNode( id );
		get().removeNode( id );
	},
	pasteNode() {
		const raw = readClip();
		const node = raw ? cleanNode( raw ) : null;
		if ( ! node ) return;
		// Nesting depth where the node would land: inside the selected container, or beside the selected widget.
		const s = get();
		const sel = s.selectedId ? T.getNode( s.tree, s.selectedId ) : null;
		const parentDepth = ! sel ? 0 : sel.type === 'container' ? T.depthOf( s.tree, sel.id ) : T.depthOf( s.tree, sel.id ) - 1;
		if ( parentDepth + height( node ) > ( ( cfg.limits && cfg.limits.depth ) || 8 ) ) {
			set( { error: t( 'paste_too_deep' ) } );
			return;
		}
		get().addNode( T.cloneWithNewIds( node, widgetById ) );
	},

	// --- entrance animation (extension) ----------------------------------------------
	setAnim( id, anim ) {
		const s = get();
		const next = T.updateNode( s.tree, id, ( n ) => {
			const o = { ...n };
			if ( anim ) o.anim = anim;
			else delete o.anim;
			return o;
		} );
		get().commit( next, 'anim:' + id, t( 'h_style' ) + ' · ' + nodeLabel( next, id ) );
	},

	setExt( id, key, value ) {
		const s = get();
		const next = T.updateNode( s.tree, id, ( n ) => {
			const o = { ...n };
			if ( value ) o[ key ] = value;
			else delete o[ key ];
			return o;
		} );
		get().commit( next, 'ext:' + key + ':' + id, t( 'h_style' ) + ' · ' + nodeLabel( next, id ) );
	},

	// --- copy / paste style (advanced settings) between elements, also across pages ------
	copyStyle( id ) {
		const node = T.getNode( get().tree, id );
		if ( ! node ) return;
		const props = { ...( node.props || {} ) };
		delete props.html_id;
		delete props.tag;
		try {
			const ext = {};
			( ( cfg.extensions && cfg.extensions.sections ) || [] ).forEach( ( sec ) => {
				if ( node[ sec.key ] ) ext[ sec.key ] = node[ sec.key ];
			} );
			window.localStorage.setItem( STYLE_KEY, JSON.stringify( { v: 1, props, responsive: node.responsive || {}, anim: node.anim || null, ext } ) );
		} catch ( e ) {
			return;
		}
		set( { hasStyle: true } );
	},
	pasteStyle( id ) {
		const style = readStyle();
		const s = get();
		const target = T.getNode( s.tree, id );
		if ( ! style || ! target ) return;
		const widget = target.type === 'widget';
		const props = cleanProps( style.props, { widget } );
		delete props.html_id;
		delete props.tag;
		const next = T.updateNode( s.tree, id, ( n ) => {
			const o = { ...n, props: mergeStyle( n.props, props ) };
			const resp = {};
			[ 'tablet', 'mobile' ].forEach( ( bp ) => {
				const p = cleanProps( ( style.responsive || {} )[ bp ], { widget, device: true } );
				const merged = mergeStyle( ( n.responsive || {} )[ bp ], p );
				if ( Object.keys( merged ).length ) resp[ bp ] = merged;
			} );
			if ( Object.keys( resp ).length ) o.responsive = resp;
			else delete o.responsive;
			const a = style.anim ? cleanNode( { id: 'x', type: 'container', props: {}, anim: style.anim, children: [] } ) : null;
			if ( a && a.anim ) o.anim = a.anim;
			extSections( n ).forEach( ( sec ) => {
				const v = cleanExt( sec, ( style.ext || {} )[ sec.key ] );
				if ( v ) o[ sec.key ] = v;
			} );
			return o;
		} );
		get().commit( next, null, t( 'h_style' ) + ' · ' + nodeLabel( next, id ) );
	},

	// --- import / export of layouts as JSON ------------------------------------------
	exportJson( onlySelected ) {
		const s = get();
		const sel = onlySelected && s.selectedId ? T.getNode( s.tree, s.selectedId ) : null;
		const data = { version: 2, root: sel ? [ sel ] : s.tree };
		const blob = new Blob( [ JSON.stringify( data, null, 1 ) ], { type: 'application/json' } );
		const name = ( ( s.title || 'page' ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ) || 'page' ) + ( sel ? '-' + ( sel.name || sel.id ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ) : '' ) + '.hexabuilder.json';
		const a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = name;
		document.body.appendChild( a );
		a.click();
		setTimeout( () => {
			URL.revokeObjectURL( a.href );
			a.remove();
		}, 500 );
	},
	importJson( text ) {
		let data;
		try {
			data = JSON.parse( text );
		} catch ( e ) {
			set( { error: t( 'import_invalid' ) } );
			return 0;
		}
		const list = Array.isArray( data ) ? data : data && Array.isArray( data.root ) ? data.root : data && data.type ? [ data ] : null;
		const nodes = ( list || [] ).map( ( n ) => cleanNode( n ) ).filter( Boolean ).map( ( n ) => T.cloneWithNewIds( n, widgetById ) );
		if ( ! nodes.length ) {
			set( { error: t( 'import_invalid' ) } );
			return 0;
		}
		return get().insertNodes( nodes, t( 'h_imported' ) + ' · ' + nodes.length, false );
	},
	/** Insert already cleaned nodes at the top level: after the section holding the selection, or at the end. */
	insertNodes( list, label, afterSelection = true ) {
		const s = get();
		const nodes = list.map( ( n ) => cleanNode( n ) ).filter( Boolean ).map( ( n ) => T.cloneWithNewIds( n, widgetById ) );
		if ( ! nodes.length ) return 0;
		const max = ( cfg.limits && cfg.limits.depth ) || 8;
		if ( nodes.some( ( n ) => height( n ) > max ) ) {
			set( { error: t( 'paste_too_deep' ) } );
			return 0;
		}
		let at = s.tree.length;
		if ( afterSelection && s.selectedId ) {
			const i = s.tree.findIndex( ( n ) => n.id === s.selectedId || T.containsId( n, s.selectedId ) );
			if ( i > -1 ) at = i + 1;
		}
		let next = s.tree;
		nodes.forEach( ( n, k ) => {
			next = T.insertAt( next, null, at + k, n );
		} );
		get().commit( next, null, label );
		set( { selectedId: nodes[ 0 ].id, followTick: ( get().followTick || 0 ) + 1 } );
		return nodes.length;
	},

	// --- global design tokens ---------------------------------------------------------
	async saveTokens( tokens ) {
		set( { savingTokens: true, error: null } );
		try {
			const res = await fetch( cfg.restUrl + 'tokens', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify( { tokens } ),
			} );
			const json = await res.json();
			if ( ! res.ok ) throw new Error( json.message || String( res.status ) );
			Object.keys( cfg.tokens ).forEach( ( k ) => delete cfg.tokens[ k ] );
			Object.assign( cfg.tokens, json.tokens );
			set( { savingTokens: false, tokensRev: get().tokensRev + 1 } );
			return json;
		} catch ( e ) {
			set( { savingTokens: false, error: e.message || 'error' } );
			return null;
		}
	},

	async restoreOriginal() {
		if ( ! window.confirm( t( 'restore_confirm' ) ) ) return;
		try {
			const res = await fetch( cfg.restUrl + 'restore/' + cfg.postId, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: '{}',
			} );
			const json = await res.json();
			if ( ! res.ok ) throw new Error( json.message || String( res.status ) );
			set( { dirty: false } );
			window.location.href = cfg.exitUrl;
		} catch ( e ) {
			set( { error: e.message || 'error' } );
		}
	},

	dismissImport() {
		set( { importOpen: false } );
	},
	async importContent() {
		if ( get().importing ) return;
		set( { importing: true, error: null } );
		try {
			const res = await fetch( cfg.restUrl + 'import/' + cfg.postId, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: '{}',
			} );
			const json = await res.json();
			if ( ! res.ok ) throw new Error( json.message || String( res.status ) );
			get().commit( json.tree.root || [], 'import', t( 'h_import' ) );
			set( { importing: false, importOpen: false, warnings: json.warnings || [], selectedId: null } );
		} catch ( e ) {
			set( { importing: false, error: e.message || 'error' } );
		}
	},

	// --- saving ----------------------------------------------------------------
	setTitle( title ) {
		set( { title, dirty: true, rev: get().rev + 1 } );
	},

	/** Save the layout; with publish = true the page is also published. Resolves to true on success. */
	async save( publish = false ) {
		const s = get();
		if ( s.saving ) return false;
		publish = publish === true;
		if ( cfg.hasContent && ! s.confirmedReplace ) {
			if ( ! window.confirm( t( 'replace_warning' ) ) ) return false;
			set( { confirmedReplace: true } );
		}
		set( { saving: true, error: null } );
		const rev = s.rev;
		try {
			const res = await fetch( cfg.restUrl + 'layout/' + cfg.postId, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify( { tree: { version: 2, root: s.tree }, template: s.template, title: s.title, publish } ),
			} );
			const json = await res.json();
			if ( ! res.ok ) throw new Error( json.message || String( res.status ) );
			const cur = get();
			const patch = { saving: false, warnings: json.warnings || [] };
			if ( json.status ) patch.status = json.status;
			if ( json.view_url ) patch.viewUrl = json.view_url;
			if ( cur.rev === rev ) {
				patch.tree = json.tree.root;
				patch.dirty = false;
			}
			set( patch );
			cfg.hasContent = false;
			return true;
		} catch ( e ) {
			set( { saving: false, error: e.message || 'error' } );
			return false;
		}
	},
} ) );
