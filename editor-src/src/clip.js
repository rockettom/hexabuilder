// Validation of pasted nodes. The clipboard (localStorage) is untrusted input: every pasted subtree is
// re-validated here with the same rules the server applies on save (Tree::sanitize), so nothing odd reaches
// the preview. The server stays the final authority.
import { cfg, widgetById } from './config.js';
import { validate } from './css.js';

const MAX_DEPTH = ( cfg.limits && cfg.limits.depth ) || 8;
const MAX_NODES = 500;
const MAX_TEXT = 100000;
const ID_RE = /^[a-z0-9_]{1,24}$/;
const SAFE_URL = /^(https?:|mailto:|tel:|\/|#)/i;

const WIDGET_KEYS = cfg.widgetKeys || [];
const DESKTOP_ONLY = cfg.desktopOnly || [];

/** Same rules as Tree::sanitize(): widgets accept only WIDGET_KEYS, per-device values never DESKTOP_ONLY keys. */
function cleanProps( raw, { widget = false, device = false } = {} ) {
	const out = {};
	if ( ! raw || typeof raw !== 'object' || Array.isArray( raw ) ) return out;
	Object.keys( raw ).forEach( ( key ) => {
		const spec = cfg.schema[ key ];
		if ( ! spec ) return;
		if ( widget && ! WIDGET_KEYS.includes( key ) ) return;
		if ( device && DESKTOP_ONLY.includes( key ) ) return;
		const v = validate( spec, raw[ key ] );
		if ( v !== null ) out[ key ] = v;
	} );
	return out;
}

function cleanData( widget, raw ) {
	return cleanFields( widget.fields || {}, raw );
}

function cleanFields( fields, raw ) {
	const out = {};
	const src = raw && typeof raw === 'object' && ! Array.isArray( raw ) ? raw : {};
	Object.entries( fields ).forEach( ( [ key, field ] ) => {
		let v = src[ key ];
		if ( field.type === 'repeater' ) {
			const max = Math.min( 50, field.max_items || 20 );
			out[ key ] = Array.isArray( v )
				? v.filter( ( i ) => i && typeof i === 'object' && ! Array.isArray( i ) ).slice( 0, max ).map( ( i ) => cleanFields( field.item_fields || {}, i ) )
				: field.default || [];
			return;
		}
		if ( v === undefined || v === null || typeof v === 'object' ) {
			out[ key ] = field.default;
			return;
		}
		if ( field.type === 'checkbox' ) {
			out[ key ] = v === true || v === 'true' || v === '1' || v === 1;
			return;
		}
		v = String( v ).slice( 0, MAX_TEXT );
		if ( field.type === 'select' ) {
			out[ key ] = Object.prototype.hasOwnProperty.call( field.options || {}, v ) ? v : field.default;
		} else if ( field.type === 'url' ) {
			out[ key ] = v === '' || SAFE_URL.test( v.trim() ) ? v.trim() : '';
		} else if ( field.type === 'image' ) {
			out[ key ] = /^\d{1,10}$/.test( v ) ? v : '';
		} else {
			out[ key ] = v; // text / textarea / richtext: escaped or sanitized on render, kses on the server
		}
	} );
	return out;
}

/** @returns {object|null} a cleaned copy, or null when nothing valid remains */
export function cleanNode( node, depth = 1, ctx = { n: 0 } ) {
	if ( ! node || typeof node !== 'object' || depth > MAX_DEPTH || ++ctx.n > MAX_NODES ) return null;
	const id = typeof node.id === 'string' && ID_RE.test( node.id ) ? node.id : 'n_' + Math.random().toString( 36 ).slice( 2, 10 );
	if ( node.type === 'widget' ) {
		const widget = widgetById[ node.widget ];
		if ( ! widget ) return null;
		const w = { id, type: 'widget', widget: node.widget, data: cleanData( widget, node.data ) };
		const wp = cleanProps( node.props, { widget: true } );
		if ( Object.keys( wp ).length ) w.props = wp;
		const wr = node.responsive && typeof node.responsive === 'object' ? node.responsive : {};
		[ 'tablet', 'mobile' ].forEach( ( bp ) => {
			const p = cleanProps( wr[ bp ], { widget: true, device: true } );
			if ( Object.keys( p ).length ) w.responsive = { ...( w.responsive || {} ), [ bp ]: p };
		} );
		if ( typeof node.name === 'string' && node.name.trim() ) w.name = node.name.trim().slice( 0, 60 );
		return w;
	}
	if ( node.type === 'container' ) {
		const out = { id, type: 'container', props: cleanProps( node.props ), children: [] };
		if ( typeof node.name === 'string' && node.name.trim() ) out.name = node.name.trim().slice( 0, 60 );
		const resp = node.responsive && typeof node.responsive === 'object' ? node.responsive : {};
		[ 'tablet', 'mobile' ].forEach( ( bp ) => {
			const p = cleanProps( resp[ bp ], { device: true } );
			if ( Object.keys( p ).length ) out.responsive = { ...( out.responsive || {} ), [ bp ]: p };
		} );
		const kids = Array.isArray( node.children ) ? node.children : [];
		out.children = kids.map( ( c ) => cleanNode( c, depth + 1, ctx ) ).filter( Boolean );
		return out;
	}
	return null;
}

/** Number of nesting levels in a subtree (a lone widget = 1). */
export function height( node ) {
	if ( ! node || node.type !== 'container' || ! node.children || ! node.children.length ) return 1;
	return 1 + Math.max( ...node.children.map( height ) );
}
