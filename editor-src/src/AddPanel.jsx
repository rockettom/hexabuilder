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
