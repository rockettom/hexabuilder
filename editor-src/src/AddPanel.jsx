import React from 'react';
import { cfg, t, widgetById } from './config.js';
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

const PRESETS = [
	{ key: 'preset_1', build: () => section() },
	{ key: 'preset_2', build: () => section( { direction: 'row', wrap: true }, [ col(), col() ] ) },
	{ key: 'preset_3', build: () => section( { direction: 'row', wrap: true }, [ col(), col(), col() ] ) },
	{
		key: 'preset_sidebar',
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
		build: () =>
			section( { display: 'grid', columns: 3, direction: undefined }, [], { tablet: { columns: 2 }, mobile: { columns: 1 } } ),
	},
	{ key: 'preset_hero', build: hero },
	{ key: 'preset_cta', build: cta },
];

function clean( node ) {
	Object.keys( node.props ).forEach( ( k ) => node.props[ k ] === undefined && delete node.props[ k ] );
	return node;
}

export function AddPanel() {
	const addNode = useStore( ( s ) => s.addNode );
	return (
		<div className="hxb-add">
			<h3>{ t( 'containers' ) }</h3>
			<div className="hxb-grid">
				{ PRESETS.map( ( p ) => (
					<button key={ p.key } type="button" className="hxb-tile" onClick={ () => addNode( clean( p.build() ) ) }>
						{ t( p.key ) }
					</button>
				) ) }
			</div>
			<h3>{ t( 'widgets' ) }</h3>
			<div className="hxb-grid">
				{ cfg.widgets.filter( ( w ) => ! ( cfg.disabledWidgets || [] ).includes( w.id ) ).map( ( w ) => (
					<button
						key={ w.id }
						type="button"
						className={ w.locked ? 'hxb-tile is-locked' : 'hxb-tile' }
						disabled={ !! w.locked }
						title={ w.locked ? t( 'locked_widget' ) : undefined }
						onClick={ () => addNode( { id: uid(), type: 'widget', widget: w.id, data: defaultsFor( widgetById[ w.id ] ) } ) }
					>
						{ w.locked && <span aria-hidden="true">{ '\u{1F512} ' }</span> }
						{ w.title }
						{ w.dynamic && <small>{ t( 'dynamic' ) }</small> }
					</button>
				) ) }
			</div>
		</div>
	);
}
