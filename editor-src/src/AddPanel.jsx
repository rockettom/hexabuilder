import React, { useState } from 'react';
import { cfg, t, widgetById } from './config.js';
import { Ico, WidgetIcon } from './icons.jsx';
import { useStore } from './store.js';
import { uid } from './tree.js';

const sample = {
	'hxb/heading': { text: 'Your heading' },
	'hxb/text': { content: 'Edit this text in the Properties panel.' },
	'hxb/button': { text: 'Button' },
};

function defaultsFor( w ) {
	const out = {};
	Object.entries( w.fields || {} ).forEach( ( [ k, f ] ) => {
		out[ k ] = f.default !== undefined ? JSON.parse( JSON.stringify( f.default ) ) : f.type === 'checkbox' ? false : f.type === 'repeater' ? [] : '';
	} );
	return { ...out, ...( sample[ w.id ] || {} ) };
}

const section = ( extra = {}, children = [], responsive ) => ( {
	id: uid(),
	type: 'container',
	props: { tag: 'section', display: 'flex', direction: 'column', gap: 'token:gap-m', padding: '48px 20px', max_width: 'contained', ...extra },
	...( responsive ? { responsive } : {} ),
	children,
} );

const col = ( extra = {} ) => ( {
	id: uid(),
	type: 'container',
	props: { display: 'flex', direction: 'column', gap: 'token:gap-s', grow: 1, basis: '280px', ...extra },
	children: [],
} );

// A widget node with its defaults (used by the ready-made sections).
const wnode = ( id, data = {} ) => ( { id: uid(), type: 'widget', widget: id, data: { ...( widgetById[ id ] ? defaultsFor( widgetById[ id ] ) : {} ), ...data } } );

const hero = () =>
	section(
		{ max_width: 'full', min_height: '70vh', justify: 'center', align: 'center', padding: '96px 20px', text_color: '#ffffff', bg_color: 'token:color-secondary', bg_grad_from: 'token:color-secondary', bg_grad_to: 'token:color-primary', bg_grad_angle: 135 },
		[
			wnode( 'hxb/heading', { text: t( 'sample_hero_title' ), tag: 'h1', align: 'center' } ),
			wnode( 'hxb/text', { content: '<p>' + t( 'sample_hero_text' ) + '</p>', align: 'center' } ),
			wnode( 'hxb/button', { text: t( 'sample_button' ), style: 'primary', size: 'l' } ),
		],
		{ mobile: { min_height: '50vh', padding: '64px 16px' } }
	);

const cta = () =>
	section(
		{ align: 'center', padding: '48px 32px', radius: '12px', text_color: '#ffffff', bg_color: 'token:color-primary', margin_top: '32px', margin_bottom: '32px' },
		[
			wnode( 'hxb/heading', { text: t( 'sample_cta_title' ), tag: 'h2', align: 'center' } ),
			wnode( 'hxb/text', { content: '<p>' + t( 'sample_cta_text' ) + '</p>', align: 'center' } ),
			wnode( 'hxb/button', { text: t( 'sample_button' ), style: 'secondary' } ),
		]
	);

const hexagon = ( icon, n ) => ( {
	id: uid(),
	type: 'container',
	props: { display: 'flex', direction: 'column', align: 'center', justify: 'center', gap: '8px', padding: '12%', text_align: 'center', text_color: '#ffffff', bg_color: n % 2 ? 'token:color-primary' : 'token:color-secondary' },
	children: [ wnode( 'hxb/icon', { icon, align: 'center', color: 'text' } ), wnode( 'hxb/heading', { text: t( 'item_n' ).replace( '%d', n ), tag: 'h3', align: 'center' } ) ].map( ( w, i ) => ( i ? { ...w, props: { font_size: '1rem' } } : w ) ),
} );

const honeycomb = () =>
	section(
		{ display: 'honeycomb', columns: 3, direction: undefined, gap: '12px', max_width: '760px' },
		[ 'star', 'heart', 'check', 'phone', 'clock' ].map( ( icon, i ) => hexagon( icon, i + 1 ) ),
		{ mobile: { columns: 2, gap: '8px' } }
	);

const card = ( n, text ) => ( {
	id: uid(),
	type: 'container',
	props: { display: 'flex', direction: 'column', align: 'start', gap: 'token:gap-s', padding: '24px', radius: '12px', border_width: '1px', border_color: '#d1d5db' },
	children: [ wnode( 'hxb/heading', { text: t( 'item_n' ).replace( '%d', n ), tag: 'h3' } ), wnode( 'hxb/text', { content: '<p>' + text + '</p>' } ), wnode( 'hxb/button', { text: t( 'sample_button' ) } ) ],
} );

const cards = () =>
	section(
		{ display: 'cards', columns: 3, direction: undefined },
		[ card( 1, t( 'sample_cta_text' ) ), card( 2, t( 'sample_hero_text' ) ), card( 3, t( 'sample_cta_text' ) ) ],
		{ mobile: { columns: 1 } }
	);

// Elements at their own places; on a phone they stand one under another. The texts have fixed sizes, because sizes
// that a theme ties to the width of the screen do not scale evenly with the board.
const spot = ( node, pos_x, pos_y, pos_w, pos_turn ) => ( { ...node, props: { ...( node.props || {} ), pos_x, pos_y, pos_w, ...( pos_turn ? { pos_turn } : {} ) } } );
const board = () =>
	section(
		{ display: 'board', direction: undefined, gap: undefined, padding: undefined, board_ratio: '2/1', bg_color: '#f1f5f9', text_color: '#1f2937' },
		[
			spot( wnode( 'hxb/image' ), 38, 8, 56 ),
			spot( { id: uid(), type: 'container', props: { display: 'flex', direction: 'column', gap: 'token:gap-s', padding: '28px', bg_color: '#ffffff', radius: '12px', shadow: 'md' }, children: [ { ...wnode( 'hxb/heading', { text: t( 'sample_hero_title' ), tag: 'h2' } ), props: { font_size: '32px' } }, { ...wnode( 'hxb/text', { content: '<p>' + t( 'sample_hero_text' ) + '</p>' } ), props: { font_size: '18px' } }, wnode( 'hxb/button', { text: t( 'sample_button' ) } ) ] }, 6, 26, 42 ),
			spot( { ...wnode( 'hxb/heading', { text: t( 'sample_cta_title' ), tag: 'h3', align: 'center' } ), props: { font_size: '22px', bg_color: '#fde047', padding: '14px 20px', radius: '8px' } }, 72, 74, 24, -6 ),
		],
		{ mobile: { display: 'flex', direction: 'column', padding: '20px' } }
	);

const step = ( n, bg_color ) => ( {
	id: uid(),
	type: 'container',
	props: { display: 'flex', direction: 'column', gap: 'token:gap-s', padding: '24px', radius: '12px', bg_color, text_color: '#ffffff' },
	children: [ wnode( 'hxb/heading', { text: t( 'item_n' ).replace( '%d', n ), tag: 'h3' } ), wnode( 'hxb/text', { content: '<p>' + t( 'sample_cta_text' ) + '</p>' } ) ],
} );
const stairs = () =>
	section( { display: 'stairs', columns: 3, direction: undefined, gap: '12px' }, [ step( 1, '#1e3a8a' ), step( 2, '#1d4ed8' ), step( 3, '#0f766e' ) ], { mobile: { columns: 1 } } );

const newspaper = () =>
	section(
		{ display: 'newspaper', columns: 3, direction: undefined, gap: '28px' },
		[ wnode( 'hxb/heading', { text: t( 'sample_hero_title' ), tag: 'h2', align: 'center' } ), wnode( 'hxb/image' ), wnode( 'hxb/text', { content: ( '<p>' + ( t( 'sample_hero_text' ) + ' ' + t( 'sample_cta_text' ) + ' ' ).repeat( 3 ).trim() + '</p>' ).repeat( 3 ) } ) ],
		{ tablet: { columns: 2 }, mobile: { columns: 1 } }
	);

const note = ( title, text ) => ( {
	id: uid(),
	type: 'container',
	props: { display: 'flex', direction: 'column', gap: '8px' },
	children: [ wnode( 'hxb/heading', { text: title, tag: 'h3' } ), wnode( 'hxb/text', { content: '<p>' + text + '</p>' } ) ],
} );
const corkboard = () =>
	section(
		{ display: 'corkboard', columns: 3, direction: undefined, gap: '28px', padding: undefined, radius: '10px' },
		[ note( t( 'sample_cta_title' ), t( 'sample_cta_text' ) ), wnode( 'hxb/image' ), note( t( 'item_n' ).replace( '%d', 2 ), t( 'sample_hero_text' ) ) ],
		{ mobile: { columns: 1 } }
	);

// The brace takes the height of the container it stands next to.
const brace = () =>
	section(
		{ direction: 'row', align: 'stretch', gap: '20px' },
		[
			col( { grow: 1, basis: '0%', gap: '12px' } ),
			wnode( 'hxb/brace' ),
		].map( ( c, i ) => ( i ? c : { ...c, children: [ 1, 2, 3 ].map( ( n ) => ( { ...wnode( 'hxb/heading', { text: t( 'item_n' ).replace( '%d', n ), tag: 'h3' } ), props: { padding: '14px 18px', border_width: '1px', border_color: '#d1d5db', radius: '8px', margin: '0' } } ) ) } ) )
	);

const torn = () =>
	section(
		{ torn: 'both', bg_color: '#fef3c7', text_color: '#1f2937', align: 'center', padding: '56px 24px', margin_top: '32px', margin_bottom: '32px' },
		[ wnode( 'hxb/heading', { text: t( 'sample_cta_title' ), tag: 'h2', align: 'center' } ), wnode( 'hxb/text', { content: '<p>' + t( 'sample_cta_text' ) + '</p>', align: 'center' } ) ]
	);

const PRESETS = [
	{ key: 'preset_1', icon: 'square', build: () => section() },
	{ key: 'preset_2', icon: 'columns-2', build: () => section( { direction: 'row', wrap: true }, [ col(), col() ] ) },
	{ key: 'preset_3', icon: 'columns-3', build: () => section( { direction: 'row', wrap: true }, [ col(), col(), col() ] ) },
	{
		key: 'preset_sidebar',
		icon: 'panel-right',
		build: () =>
			section(
				{ direction: 'row' },
				[
					col( { grow: 7, basis: '0%' } ),
					col( { grow: 3, basis: '0%' } ),
				].map( ( c ) => ( { ...c, responsive: { mobile: { grow: 0, basis: '100%' } } } ) ),
				{ mobile: { direction: 'column' } }
			),
	},
	{
		key: 'preset_grid',
		icon: 'grid-3x2',
		build: () =>
			section( { display: 'grid', columns: 3, direction: undefined }, [], { tablet: { columns: 2 }, mobile: { columns: 1 } } ),
	},
	{ key: 'preset_cards', icon: 'align-vertical-justify-start', build: cards },
	{ key: 'preset_honeycomb', icon: 'hexagon', build: honeycomb },
	{ key: 'preset_board', icon: 'move', build: board },
	{ key: 'preset_stairs', icon: 'trending-down', build: stairs },
	{ key: 'preset_newspaper', icon: 'newspaper', build: newspaper },
	{ key: 'preset_corkboard', icon: 'pin', build: corkboard },
	{ key: 'preset_brace', icon: 'braces', build: brace },
	{ key: 'preset_torn', icon: 'scroll-text', build: torn },
	{ key: 'preset_hero', icon: 'layout-template', build: hero },
	{ key: 'preset_cta', icon: 'megaphone', build: cta },
];

function clean( node ) {
	Object.keys( node.props ).forEach( ( k ) => node.props[ k ] === undefined && delete node.props[ k ] );
	return node;
}

// Case and accents do not matter in the search ("zdjecie" finds "Zdjęcie").
const plain = ( s ) => String( s ).toLowerCase().replace( /ł/g, 'l' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );

function WidgetTile( { w } ) {
	const addNode = useStore( ( s ) => s.addNode );
	return (
		<button
			type="button"
			className={ w.locked ? 'hxb-tile is-locked' : 'hxb-tile' }
			disabled={ !! w.locked }
			title={ w.locked ? t( 'locked_widget' ) : undefined }
			onClick={ () => addNode( { id: uid(), type: 'widget', widget: w.id, data: defaultsFor( widgetById[ w.id ] ) } ) }
		>
			<WidgetIcon id={ w.id } size={ 22 } />
			<span>{ w.title }</span>
			{ w.locked && <Ico name="lock" size={ 12 } className="hxb-tile__lock" /> }
		</button>
	);
}

export function AddPanel() {
	const addNode = useStore( ( s ) => s.addNode );
	const [ query, setQuery ] = useState( '' );
	const groups = cfg.groups || {};
	const widgets = cfg.widgets.filter( ( w ) => ! ( cfg.disabledWidgets || [] ).includes( w.id ) );
	const words = plain( query ).split( /\s+/ ).filter( Boolean );
	const search = (
		<input type="search" className="hxb-add__search" value={ query } placeholder={ t( 'widget_search' ) } aria-label={ t( 'widget_search' ) } onChange={ ( e ) => setQuery( e.target.value ) } />
	);
	if ( words.length ) {
		const found = widgets.filter( ( w ) => {
			const text = plain( w.title + ' ' + w.id + ' ' + ( groups[ w.group ] || '' ) );
			return words.every( ( x ) => text.includes( x ) );
		} );
		return (
			<div className="hxb-add">
				{ search }
				<div className="hxb-grid">{ found.map( ( w ) => <WidgetTile key={ w.id } w={ w } /> ) }</div>
				<p className="hxb-add__none" role="status">{ found.length ? '' : t( 'widget_none' ) }</p>
			</div>
		);
	}
	return (
		<div className="hxb-add">
			{ search }
			<h3>{ t( 'containers' ) }</h3>
			<div className="hxb-grid">
				{ PRESETS.map( ( p ) => (
					<button key={ p.key } type="button" className="hxb-tile" onClick={ () => addNode( clean( p.build() ) ) }>
						<Ico name={ p.icon } size={ 22 } />
						<span>{ t( p.key ) }</span>
					</button>
				) ) }
			</div>
			{ Object.keys( groups ).map( ( g ) => {
				const list = widgets.filter( ( w ) => w.group === g );
				return list.length > 0 && (
					<details key={ g } className="hxb-add__group" open>
						<summary>{ groups[ g ] } <span>{ list.length }</span><Ico name="chevron-down" size={ 14 } /></summary>
						<div className="hxb-grid">{ list.map( ( w ) => <WidgetTile key={ w.id } w={ w } /> ) }</div>
					</details>
				);
			} ) }
		</div>
	);
}
