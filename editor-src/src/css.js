// JS port of src/Builder/Css_Compiler.php (validation + CSS output).
// Parity with the PHP compiler is checked by tests/js-parity.mjs.

const LENGTH = /^(0|\d{1,5}(\.\d{1,3})?(px|rem|em|%|vh|vw))$/;
const TOKEN = /^token:[a-z0-9-]{1,32}$/;
const COLOR = /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/;

export const isLength = ( v ) => LENGTH.test( v );
export const isToken = ( v ) => TOKEN.test( v );
export const isColor = ( v ) => COLOR.test( v ) || v === 'transparent' || TOKEN.test( v );
const IMGURL = /^https?:\/\/[^\s"'()\\<>;{}]{1,500}\.(jpe?g|png|gif|webp|avif)$/i;
let uploadsUrl = null;
/** Editor only: the uploads folder address, so the check matches the server's. */
export const setUploadsUrl = ( u ) => { uploadsUrl = u ? String( u ).replace( /^https?:/i, '' ).replace( /\/?$/, '/' ) : null; };
export const isImageUrl = ( v ) => IMGURL.test( v ) && ( ! uploadsUrl || v.replace( /^https?:/i, '' ).startsWith( uploadsUrl ) );
const BG_POSITION = { center: 'center', top: 'center top', bottom: 'center bottom', left: 'left center', right: 'right center' };

const JUSTIFY = { start: 'flex-start', center: 'center', end: 'flex-end', between: 'space-between', around: 'space-around', evenly: 'space-evenly' };
const FONT_WEIGHT = { normal: '400', medium: '500', semibold: '600', bold: '700' };
// Depth of a torn paper edge in px, at every 2% of its length.
const TEAR = [ 5, 8, 3, 6, 11, 7, 9, 4, 2, 6, 3, 8, 12, 9, 10, 5, 7, 2, 0, 4, 3, 7, 11, 8, 9, 6, 2, 5, 1, 4, 8, 6, 10, 12, 8, 9, 5, 7, 3, 1, 4, 2, 6, 9, 7, 11, 8, 4, 6, 3, 5 ];
const SHADOW = { none: 'none', sm: '0 1px 3px rgba(0,0,0,.15)', md: '0 4px 12px rgba(0,0,0,.15)', lg: '0 12px 32px rgba(0,0,0,.2)' };
const ALIGN = { start: 'flex-start', center: 'center', end: 'flex-end', stretch: 'stretch', baseline: 'baseline' };

/** Validate a value against a schema spec. Returns the normalized value or null. */
export function validate( spec, value ) {
	const type = spec[ 0 ];
	if ( value === null || value === undefined ) return null;
	if ( type === 'bool' ) {
		if ( typeof value === 'boolean' ) return value;
		if ( value === 'true' || value === '1' ) return true;
		if ( value === 'false' || value === '0' ) return false;
		return null;
	}
	if ( type === 'int' ) {
		const s = String( value );
		if ( ! /^\d{1,4}$/.test( s ) ) return null;
		const n = parseInt( s, 10 );
		return n >= spec[ 1 ] && n <= spec[ 2 ] ? n : null;
	}
	if ( type === 'num' ) {
		const s = String( value ).trim().replace( ',', '.' );
		const n = Math.round( Number( s ) * 10 ) / 10;
		return s !== '' && n >= spec[ 1 ] && n <= spec[ 2 ] ? n : null;
	}
	const s = String( value ).trim();
	switch ( type ) {
		case 'enum':
			return spec[ 1 ].includes( s ) ? s : null;
		case 'imgurl':
			return isImageUrl( s ) ? s : null;
		case 'length':
			return isLength( s ) || isToken( s ) ? s : null;
		case 'mlen':
			return s === 'auto' || isLength( s ) || isToken( s ) ? s : null;
		case 'color':
			return isColor( s ) ? s : null;
		case 'maxw':
			return s === 'full' || s === 'contained' || isLength( s ) || isToken( s ) ? s : null;
		case 'cssclass': {
			const tk = [ ...new Set( s.split( /\s+/ ).filter( ( x ) => /^[A-Za-z_][A-Za-z0-9_-]{0,40}$/.test( x ) && ! /^hxb-/i.test( x ) ) ) ].slice( 0, 6 );
			return tk.length ? tk.join( ' ' ) : null;
		}
		case 'htmlid':
			return /^[A-Za-z][A-Za-z0-9_-]{0,48}$/.test( s ) ? s : null;
		case 'mbox':
		case 'box': {
			const parts = s.split( /\s+/ );
			if ( parts.length < 1 || parts.length > 4 ) return null;
			return parts.every( ( p ) => isLength( p ) || isToken( p ) || ( type === 'mbox' && p === 'auto' ) ) ? parts.join( ' ' ) : null;
		}
		default:
			return null;
	}
}

const val = ( v ) => ( isToken( v ) ? 'var(--hxb-' + v.slice( 6 ) + ')' : v );
/** Sides of padding and margin, in the order of the CSS shorthand. */
export const SIDES = [ 'top', 'right', 'bottom', 'left' ];
const box = ( v ) => v.split( /\s+/ ).map( val ).join( ' ' );

/** Layouts of a container that also place its children (see layout()). */
export const LAYOUTS = [ 'honeycomb', 'cards', 'board', 'stairs', 'newspaper', 'corkboard' ];
/** Whether a container is laid out on the CSS grid. */
export const isGrid = ( display ) => display === 'grid' || LAYOUTS.includes( display );

export function declarations( p ) {
	const d = [];
	if ( p.display !== undefined ) d.push( 'display:' + ( LAYOUTS.includes( p.display ) ? 'grid' : p.display ) );
	if ( p.direction !== undefined ) d.push( 'flex-direction:' + p.direction );
	if ( p.wrap !== undefined ) d.push( 'flex-wrap:' + ( p.wrap ? 'wrap' : 'nowrap' ) );
	if ( p.justify !== undefined ) d.push( 'justify-content:' + JUSTIFY[ p.justify ] );
	if ( p.align !== undefined ) d.push( 'align-items:' + ALIGN[ p.align ] );
	if ( p.gap !== undefined ) d.push( 'gap:' + val( p.gap ) );
	if ( p.columns !== undefined ) d.push( 'grid-template-columns:repeat(' + parseInt( p.columns, 10 ) + ',minmax(0,1fr))' );
	if ( p.max_width !== undefined ) {
		if ( p.max_width === 'full' ) {
			d.push( 'max-width:none', 'width:100%' );
		} else {
			d.push( 'max-width:' + ( p.max_width === 'contained' ? 'var(--hxb-container-width)' : val( p.max_width ) ), 'width:100%', 'margin-left:auto', 'margin-right:auto' );
		}
	}
	if ( p.padding !== undefined ) d.push( 'padding:' + box( p.padding ) );
	SIDES.forEach( ( s ) => p[ 'padding_' + s ] !== undefined && d.push( 'padding-' + s + ':' + val( p[ 'padding_' + s ] ) ) );
	if ( p.margin !== undefined ) d.push( 'margin:' + box( p.margin ) );
	SIDES.forEach( ( s ) => p[ 'margin_' + s ] !== undefined && d.push( 'margin-' + s + ':' + val( p[ 'margin_' + s ] ) ) );
	if ( p.min_height !== undefined ) d.push( 'min-height:' + val( p.min_height ) );
	if ( p.bg_color !== undefined ) d.push( 'background-color:' + val( p.bg_color ) );
	if ( p.text_color !== undefined ) d.push( 'color:' + val( p.text_color ) );
	const layers = [];
	if ( p.overlay_color !== undefined ) {
		const o = 'color-mix(in srgb,' + val( p.overlay_color ) + ' ' + ( p.overlay_opacity !== undefined ? parseInt( p.overlay_opacity, 10 ) : 50 ) + '%,transparent)';
		layers.push( 'linear-gradient(' + o + ',' + o + ')' );
	}
	if ( p.bg_grad_from !== undefined || p.bg_grad_to !== undefined ) {
		layers.push( 'linear-gradient(' + ( p.bg_grad_angle !== undefined ? parseInt( p.bg_grad_angle, 10 ) : 180 ) + 'deg,' + ( p.bg_grad_from !== undefined ? val( p.bg_grad_from ) : 'transparent' ) + ',' + ( p.bg_grad_to !== undefined ? val( p.bg_grad_to ) : 'transparent' ) + ')' );
	}
	if ( p.bg_image !== undefined ) layers.push( 'url("' + p.bg_image.replace( /^https?:/i, '' ) + '")' );
	if ( layers.length ) d.push( 'background-image:' + layers.join( ',' ) );
	if ( p.bg_size !== undefined || p.bg_image !== undefined ) d.push( 'background-size:' + ( p.bg_size || 'cover' ) );
	if ( p.bg_position !== undefined || p.bg_image !== undefined ) d.push( 'background-position:' + BG_POSITION[ p.bg_position || 'center' ] );
	if ( p.bg_repeat !== undefined || p.bg_image !== undefined ) d.push( 'background-repeat:' + ( p.bg_repeat ? 'repeat' : 'no-repeat' ) );
	if ( p.bg_fixed !== undefined ) d.push( 'background-attachment:' + ( p.bg_fixed ? 'fixed' : 'scroll' ) );
	if ( p.width !== undefined ) d.push( 'width:' + val( p.width ) );
	if ( p.self_align !== undefined ) d.push( 'align-self:' + ALIGN[ p.self_align ] );
	if ( p.text_align !== undefined ) d.push( 'text-align:' + p.text_align );
	if ( p.font_size !== undefined ) d.push( 'font-size:' + val( p.font_size ) );
	if ( p.font_weight !== undefined ) d.push( 'font-weight:' + FONT_WEIGHT[ p.font_weight ] );
	if ( p.border_width !== undefined || p.border_style !== undefined || p.border_color !== undefined ) {
		d.push( 'border-width:' + ( p.border_width !== undefined ? val( p.border_width ) : '1px' ) );
		d.push( 'border-style:' + ( p.border_style || 'solid' ) );
		d.push( 'border-color:' + ( p.border_color !== undefined ? val( p.border_color ) : 'currentColor' ) );
	}
	if ( p.radius !== undefined ) d.push( 'border-radius:' + box( p.radius ) );
	if ( p.shadow !== undefined ) d.push( 'box-shadow:' + SHADOW[ p.shadow ] );
	if ( p.opacity !== undefined ) d.push( 'opacity:' + parseInt( p.opacity, 10 ) / 100 );
	if ( p.torn !== undefined ) d.push( 'clip-path:' + torn( p.torn ) );
	if ( p.grow !== undefined || p.basis !== undefined ) {
		const grow = p.grow !== undefined ? parseInt( p.grow, 10 ) : 0;
		const basis = p.basis !== undefined ? val( p.basis ) : '0%';
		d.push( 'flex:' + grow + ' 1 ' + basis );
	}
	return d.join( ';' );
}

function walk( nodes, cb ) {
	for ( const n of nodes ) {
		cb( n );
		if ( n.children && n.children.length ) walk( n.children, cb );
	}
}

/** Outline of a container with torn paper edges, mirrors Css_Compiler::torn(). */
function torn( edges ) {
	if ( edges === 'none' ) return 'none';
	const all = edges === 'all';
	return 'polygon(' + [
		...( all || edges !== 'bottom' ? TEAR.map( ( px, i ) => 2 * i + '% ' + px + 'px' ) : [ '0 0', '100% 0' ] ),
		...( all ? TEAR.map( ( px, i ) => 'calc(100% - ' + px + 'px) ' + 2 * i + '%' ) : [] ),
		...( all || edges !== 'top' ? TEAR.map( ( px, i ) => 100 - 2 * i + '% calc(100% - ' + px + 'px)' ) : [ '100% 100%', '0 100%' ] ),
		...( all ? TEAR.map( ( px, i ) => px + 'px ' + ( 100 - 2 * i ) + '%' ) : [] ),
	].join( ',' ) + ')';
}

const GROUPS = [ [ 'border_width', 'border_style', 'border_color' ], [ 'grow', 'basis' ], [ 'bg_image', 'bg_size', 'bg_position', 'bg_repeat', 'bg_grad_from', 'bg_grad_to', 'bg_grad_angle', 'overlay_color', 'overlay_opacity' ] ];
/** Mirrors Css_Compiler::complete(): a per-device override of one member of a shorthand group keeps the others. */
function complete( p, inh ) {
	const out = { ...p };
	GROUPS.forEach( ( g ) => {
		if ( ! g.some( ( k ) => p[ k ] !== undefined ) ) return;
		g.forEach( ( k ) => {
			if ( out[ k ] === undefined && inh[ k ] !== undefined ) out[ k ] = inh[ k ];
		} );
	} );
	// A max width also centres the element (left and right margin: auto); keep the inherited side margins.
	if ( p.max_width !== undefined && p.margin === undefined ) {
		[ 'margin_left', 'margin_right' ].forEach( ( k ) => {
			if ( out[ k ] === undefined && inh[ k ] !== undefined ) out[ k ] = inh[ k ];
		} );
	}
	return out;
}

export const effective = ( n, dv ) => {
	const r = n.responsive || {};
	return { ...( n.props || {} ), ...( dv !== 'desktop' ? r.tablet : {} ), ...( dv === 'mobile' ? r.mobile : {} ) };
};
const pick = ( sel, ids ) => sel + ' :is(.hxb-' + ids.join( ',.hxb-' ) + ')';

/** Mirrors Css_Compiler::layout(): rules of the layouts that place the children one by one. */
function layout( node, dv, all ) {
	const p = effective( node, dv );
	const shown = ( n ) => ( n.children || [] ).filter( ( k ) => /^[a-z0-9_]{1,24}$/.test( k.id ) && k.widget !== 'hxb/connector' && ( all || ! ( k.props && k.props[ 'hide_' + dv ] ) ) );
	const kids = LAYOUTS.includes( p.display ) ? shown( node ) : [];
	if ( ! kids.length ) return '';
	const sel = '.hxb-c.hxb-' + node.id;
	const cols = parseInt( p.columns ?? 3, 10 );
	const g = val( p.gap ?? ( p.display === 'honeycomb' ? '0px' : '24px' ) );
	const gap = g === '0' ? '0px' : g;
	switch ( p.display ) {
		case 'honeycomb': return honeycomb( sel, kids, cols, gap );
		case 'cards': return cards( sel, kids, cols, dv, shown );
		case 'board': return board( sel, kids, p.board_ratio ?? '16/9', parseInt( p.board_width ?? 1200, 10 ), dv );
		case 'stairs': return stairs( sel, kids, cols, gap );
		case 'newspaper': return newspaper( sel, kids, cols, gap );
		default: return corkboard( sel, kids, cols, gap );
	}
}

/** Place of the element number i of a free board; elements without their own place stand one under another. */
export const boardSpot = ( p, i ) => ( { pos_x: p.pos_x ?? 4 + ( i % 4 ) * 8, pos_y: p.pos_y ?? 4 + ( i % 8 ) * 11, pos_w: p.pos_w ?? 30, pos_turn: p.pos_turn ?? 0 } );

function board( sel, kids, ratio, width, dv ) {
	let css = sel + '{display:block;position:relative;container-type:inline-size;width:100%;height:auto;min-height:0;aspect-ratio:' + ratio + ';padding:0;overflow:hidden}';
	css += pick( sel, kids.map( ( k ) => k.id ) ) + '{--hxb-cw:100cqw;--hxb-k:calc(tan(atan2(var(--hxb-cw),' + width + 'px)));position:absolute;box-sizing:border-box;max-width:none;margin:0;scale:var(--hxb-k);translate:calc(50%*(var(--hxb-k) - 1)) calc(50%*(var(--hxb-k) - 1))}';
	kids.forEach( ( kid, i ) => {
		const s = boardSpot( effective( kid, dv ), i );
		css += sel + ' .hxb-' + kid.id + '{left:' + s.pos_x + '%;top:' + s.pos_y + '%;width:' + Math.round( s.pos_w * width / 100 ) + 'px' + ( s.pos_turn ? ';rotate:' + s.pos_turn + 'deg' : '' ) + '}';
	} );
	return css;
}

function stairs( sel, kids, cols, gap ) {
	const width = cols === 1 ? '85%' : '(100% - ' + ( cols - 1 ) + '*' + gap + ')/' + cols;
	const last = Math.max( kids.length, cols, 2 ) - 1;
	const rows = cols > 1 && kids.length <= cols ? 2 : 1;
	let css = sel + '{grid-template-columns:minmax(0,1fr);justify-items:start;align-items:start}' + pick( sel, kids.map( ( k ) => k.id ) ) + '{grid-column:1;box-sizing:border-box;width:calc(' + width + ');max-width:none;margin-right:0}';
	kids.forEach( ( kid, i ) => {
		css += sel + ' .hxb-' + kid.id + '{grid-row:' + ( i + 1 ) + '/span ' + rows + ';margin-left:calc((100% - ' + ( cols === 1 ? width : '(' + width + ')' ) + ')*' + i + '/' + last + ')}';
	} );
	return css;
}

function newspaper( sel, kids, cols, gap ) {
	const [ lead, text, whole ] = [ [], [], [] ];
	kids.forEach( ( kid ) => {
		if ( ! text.length && ! whole.length && [ 'hxb/heading', 'hxb/image' ].includes( kid.widget ) ) lead.push( kid.id );
		else ( kid.widget === 'hxb/text' ? text : whole ).push( kid.id );
	} );
	let css = sel + '{display:block;column-count:' + cols + ';column-gap:' + gap + ';column-rule:1px solid color-mix(in srgb,currentColor 25%,transparent)}' + pick( sel, kids.map( ( k ) => k.id ) ) + '{margin-bottom:' + gap + '}';
	if ( lead.length ) css += pick( sel, lead ) + '{column-span:all}' + pick( sel, lead ) + ':is(.hxb-image) :is(img,svg){width:100%;max-width:none}';
	if ( text.length ) css += ':where(.hxb-' + text.join( ',.hxb-' ) + '){text-align:justify;hyphens:auto}';
	return css + ( whole.length ? pick( sel, whole ) + '{break-inside:avoid}' : '' );
}

// Rotation of the notes on a cork board in degrees and their colours.
const PIN_TURNS = [ -2.5, 1.8, -1.2, 2.4, -1.7, 1.1 ];
const NOTE_COLORS = [ '#fef08a', '#fbcfe8', '#bae6fd', '#d9f99d' ];

function corkboard( sel, kids, cols, gap ) {
	const ids = kids.map( ( k ) => k.id );
	const [ photos, notes ] = [ [], [] ];
	let css = ':where(' + sel + '){padding:40px 28px;background:#c89a67 radial-gradient(rgba(110,65,20,.28) 1px,transparent 1.6px) 0 0/9px 9px}';
	css += sel + '{grid-template-columns:repeat(' + cols + ',minmax(0,1fr));align-items:start;row-gap:calc(' + gap + ' + 10px)}';
	css += pick( sel, ids ) + '{position:relative;box-sizing:border-box;width:auto;max-width:none;margin:0;justify-self:stretch}';
	css += pick( sel, ids ) + '::before{content:"";position:absolute;z-index:1;top:-9px;left:50%;width:20px;height:20px;margin-left:-10px;border-radius:50%;background:radial-gradient(circle at 35% 30%,rgba(255,255,255,.85),transparent 45%),#dc2626;box-shadow:2px 6px 4px rgba(0,0,0,.35)}';
	kids.forEach( ( kid, i ) => {
		const one = sel + ' .hxb-' + kid.id;
		css += one + '{rotate:' + PIN_TURNS[ i % 6 ] + 'deg}';
		if ( i % 3 ) css += one + '::before{background-color:' + ( i % 3 === 1 ? '#2563eb' : '#15803d' ) + '}';
		if ( kid.widget === 'hxb/image' ) {
			photos.push( kid.id );
		} else if ( ! kid.widget || kid.widget === 'hxb/heading' || kid.widget === 'hxb/text' ) {
			css += ':where(.hxb-' + kid.id + '){background-color:' + NOTE_COLORS[ notes.length % 4 ] + '}';
			notes.push( kid.id );
		}
	} );
	if ( notes.length ) css += ':where(.hxb-' + notes.join( ',.hxb-' ) + '){padding:30px 20px 22px;color:#1f2937;box-shadow:0 6px 14px rgba(0,0,0,.28)}';
	if ( photos.length ) css += ':where(.hxb-' + photos.join( ',.hxb-' ) + '){padding:10px 10px 32px;background-color:#fff;box-shadow:0 6px 14px rgba(0,0,0,.28)}' + pick( sel, photos ) + ' :is(img,svg){width:100%}';
	return css;
}

function honeycomb( sel, kids, cols, gap ) {
	const ids = kids.map( ( k ) => k.id );
	const images = kids.filter( ( k ) => k.widget === 'hxb/image' ).map( ( k ) => k.id );
	const starts = new Map();
	let long = true;
	for ( let i = 0; i < ids.length; ) {
		const size = long ? cols : Math.max( 1, cols - 1 );
		const free = Math.max( 0, size - ( ids.length - i ) );
		const start = ( long || cols === 1 ? 1 : 2 ) + free - ( free % 2 );
		starts.set( start, [ ...( starts.get( start ) || [] ), ids[ i ] ] );
		i += size;
		long = ! long;
	}
	let css = ':where(.hxb-' + ids.join( ',.hxb-' ) + '){display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:12%}';
	css += sel + '{grid-template-columns:repeat(' + 2 * cols + ',minmax(0,1fr));gap:calc(' + gap + '*.866) ' + gap + '}';
	css += sel + '::after{content:"";grid-column:1/span 2;padding-top:28.87%;margin-top:calc(' + gap + '*-.866)}';
	css += pick( sel, ids ) + '{grid-column:auto/span 2;align-self:start;justify-self:stretch;width:auto;max-width:none;min-height:0;aspect-ratio:1/1.1547;margin:0 0 -28.87%;overflow:hidden;clip-path:polygon(50% 0,100% 25%,100% 75%,50% 100%,0 75%,0 25%)}';
	starts.forEach( ( list, start ) => { css += pick( sel, list ) + '{grid-column:' + start + '/span 2}'; } );
	if ( images.length ) css += pick( sel, images ) + '{padding:0}' + pick( sel, images ) + ' :is(a,img,svg){display:block;width:100%;height:100%;max-width:none;object-fit:cover}';
	return css;
}

function cards( sel, kids, cols, dv, shown ) {
	if ( cols === 1 ) return '';
	const list = [];
	const last = [];
	let extra = '';
	let rows = 1;
	kids.forEach( ( kid ) => {
		const p = effective( kid, dv );
		if ( kid.type !== 'container' || ( p.display !== undefined && ( p.display !== 'flex' || p.direction !== 'column' ) ) ) return;
		const inside = shown( kid );
		list.push( kid.id );
		rows = Math.max( rows, inside.length );
		const end = inside[ inside.length - 1 ];
		if ( inside.length > 1 && end.widget === 'hxb/button' ) last.push( end.id );
		if ( p.align !== undefined ) extra += sel + ' .hxb-' + kid.id + '{justify-items:' + p.align + '}';
	} );
	let css = sel + '{grid-template-columns:repeat(' + cols + ',minmax(0,1fr));align-items:stretch}' + pick( sel, kids.map( ( k ) => k.id ) ) + '{grid-row:span ' + rows + '}';
	if ( list.length ) css += pick( sel, list ) + '{display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:subgrid;align-items:start;align-content:start}' + extra;
	return css + ( last.length ? pick( sel, last ) + '{grid-row:-2/span 1}' : '' );
}

const media = ( query, css ) => ( css ? '@media (' + query + '){' + css + '}' : '' );

/** opts.editor: elements hidden on the current device are shown faded instead of removed, so they stay selectable. */
export function compile( root, bp, opts = {} ) {
	const base = [];
	const tablet = [];
	const mobile = [];
	const hide = { desktop: [], tablet: [], mobile: [] };
	const layouts = [];
	const tab = parseInt( bp.tablet || 1024, 10 );
	const mob = parseInt( bp.mobile || 768, 10 );
	walk( root, ( n ) => {
		if ( ( n.type !== 'container' && n.type !== 'widget' ) || ! /^[a-z0-9_]{1,24}$/.test( n.id ) ) return;
		const sel = ( n.type === 'widget' ? '.hxb-w.hxb-w.hxb-' : '.hxb-' ) + n.id;
		const dec = declarations( n.props || {} );
		if ( dec ) base.push( sel + '{' + dec + '}' );
		const pb = n.props || {};
		const pt = ( n.responsive && n.responsive.tablet ) || {};
		const rt = declarations( complete( pt, pb ) );
		if ( rt ) tablet.push( sel + '{' + rt + '}' );
		const rm = declarations( complete( ( n.responsive && n.responsive.mobile ) || {}, { ...pb, ...pt } ) );
		if ( rm ) mobile.push( sel + '{' + rm + '}' );
		if ( n.type === 'container' ) {
			const [ d, t, m ] = [ 'desktop', 'tablet', 'mobile' ].map( ( dv ) => layout( n, dv, opts.editor ) );
			if ( d === t && t === m ) layouts.push( d );
			else {
				layouts.push( media( 'min-width:' + ( ( d === t ? mob : tab ) + 1 ) + 'px', d ) );
				if ( d !== t && t !== m ) layouts.push( media( 'min-width:' + ( mob + 1 ) + 'px) and (max-width:' + tab + 'px', t ) );
				layouts.push( media( 'max-width:' + ( t === m ? tab : mob ) + 'px', m ) );
			}
		}
		[ 'desktop', 'tablet', 'mobile' ].forEach( ( dv ) => {
			if ( n.props && n.props[ 'hide_' + dv ] ) hide[ dv ].push( sel );
		} );
	} );
	let css = base.join( '\n' );
	if ( tablet.length ) css += '\n@media (max-width:' + parseInt( bp.tablet || 1024, 10 ) + 'px){' + tablet.join( '' ) + '}';
	if ( mobile.length ) css += '\n@media (max-width:' + parseInt( bp.mobile || 768, 10 ) + 'px){' + mobile.join( '' ) + '}';
	if ( layouts.some( Boolean ) ) css += '\n' + layouts.filter( Boolean ).join( '\n' );
	const off = opts.editor ? '{opacity:.35!important;outline:2px dashed #f59e0b!important;outline-offset:-2px}' : '{display:none!important}';
	if ( hide.desktop.length ) css += '\n@media (min-width:' + ( tab + 1 ) + 'px){' + hide.desktop.join( off ) + off + '}';
	if ( hide.tablet.length ) css += '\n@media (min-width:' + ( mob + 1 ) + 'px) and (max-width:' + tab + 'px){' + hide.tablet.join( off ) + off + '}';
	if ( hide.mobile.length ) css += '\n@media (max-width:' + mob + 'px){' + hide.mobile.join( off ) + off + '}';
	return css.trim();
}

/** :root variables, mirrors Css_Compiler::global_css(). */
export function globalCss( tokens, containerWidth ) {
	const vars = [];
	if ( isLength( containerWidth ) ) vars.push( '--hxb-container-width:' + containerWidth );
	Object.entries( tokens || {} ).forEach( ( [ name, value ] ) => {
		if ( ! /^[a-z0-9-]{1,32}$/.test( name ) ) return;
		const ok = ( name.startsWith( 'color-' ) || name.startsWith( 'theme-' ) ) ? isColor( value ) : isLength( value );
		if ( ok && ! isToken( value ) ) vars.push( '--hxb-' + name + ':' + value );
	} );
	return ':root{' + vars.join( ';' ) + '}';
}

/** One side of a CSS shorthand value ("10px 20px"), or undefined. */
export function boxSide( value, side ) {
	if ( value === undefined || value === '' ) return undefined;
	const v = String( value ).trim().split( /\s+/ );
	return { top: v[ 0 ], right: v[ 1 ] ?? v[ 0 ], bottom: v[ 2 ] ?? v[ 0 ], left: v[ 3 ] ?? v[ 1 ] ?? v[ 0 ] }[ side ];
}
