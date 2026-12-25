import React, { useCallback, useEffect, useState } from 'react';
import { cfg } from './config.js';
import { Ico } from './icons.jsx';
import { useStore } from './store.js';
import * as T from './tree.js';

// Section library (offered by an extension through cfg.extensions.library): ready-made and saved sections.
function api( url, opts = {} ) {
	return fetch( url, {
		credentials: 'same-origin',
		...opts,
		headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce, ...( opts.headers || {} ) },
	} ).then( ( r ) => r.json().then( ( j ) => ( r.ok ? j : Promise.reject( j ) ) ) );
}

function download( node, name ) {
	const blob = new Blob( [ JSON.stringify( { version: 2, root: [ node ] }, null, 1 ) ], { type: 'application/json' } );
	const a = document.createElement( 'a' );
	a.href = URL.createObjectURL( blob );
	a.download = ( name.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' ) || 'section' ) + '.hexabuilder.json';
	document.body.appendChild( a );
	a.click();
	setTimeout( () => {
		URL.revokeObjectURL( a.href );
		a.remove();
	}, 500 );
}

export function LibraryPanel() {
	const lib = cfg.extensions.library;
	const s = lib.strings || {};
	const insertNodes = useStore( ( st ) => st.insertNodes );
	const selectedId = useStore( ( st ) => st.selectedId );
	const tree = useStore( ( st ) => st.tree );
	const [ data, setData ] = useState( null );
	const [ err, setErr ] = useState( '' );
	const [ name, setName ] = useState( '' );
	const [ msg, setMsg ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ asGlobal, setAsGlobal ] = useState( false );

	const load = useCallback( () => {
		setErr( '' );
		api( lib.url ).then( setData ).catch( () => setErr( s.error ) );
	}, [ lib.url ] );
	useEffect( load, [ load ] );

	const sel = selectedId ? T.getNode( tree, selectedId ) : null;
	const canSaveSel = !! sel && sel.type === 'container';
	const insert = ( item ) => {
		if ( item.global ) {
			// A linked copy: a container holding the Global element widget.
			const node = { id: 'g', type: 'container', props: {}, children: [ { id: 'g1', type: 'widget', widget: 'hexa/global', data: { ref: String( item.id ) } } ] };
			if ( insertNodes( [ node ], s.insert + ' · ' + item.name ) ) setMsg( s.insert_glb );
			return;
		}
		if ( insertNodes( [ item.node ], s.insert + ' · ' + item.name ) ) setMsg( s.inserted );
	};
	const save = ( e ) => {
		e.preventDefault();
		if ( ! canSaveSel || ! name.trim() ) return;
		setBusy( true );
		api( lib.url, { method: 'POST', body: JSON.stringify( { name: name.trim(), node: sel, global: asGlobal } ) } )
			.then( () => {
				setName( '' );
				setMsg( s.saved_ok );
				load();
			} )
			.catch( ( j ) => setMsg( ( j && j.message ) || s.error ) )
			.finally( () => setBusy( false ) );
	};
	const del = ( item ) => {
		if ( ! window.confirm( item.global ? s.confirm_glb : s.confirm_del ) ) return;
		api( lib.url + '/' + item.id, { method: 'DELETE' } ).then( load ).catch( () => setMsg( s.error ) );
	};

	const row = ( item, saved ) => (
		<li key={ ( saved ? 's' : 'b' ) + ( item.id || item.key ) } className="hxb-lib__item">
			<span className="hxb-lib__name">
				{ item.name }
				{ item.global && <small className="hxb-lib__badge">{ s.global }</small> }
				{ item.group && <small>{ item.group }</small> }
				{ item.date && <small>{ item.date }</small> }
			</span>
			<span className="hxb-lib__actions">
				<button type="button" className="hxb-btn-small" onClick={ () => insert( item ) }>{ s.insert }</button>
				{ item.editUrl && <a className="hxb-lib__icon hxb-lib__edit" href={ item.editUrl } target="_blank" rel="noopener noreferrer" title={ s.edit } aria-label={ s.edit + ': ' + item.name }><Ico name="pencil" size={ 14 } /></a> }
				<button type="button" className="hxb-lib__icon" title={ s.export } aria-label={ s.export + ': ' + item.name } onClick={ () => download( item.node, item.name ) }><Ico name="download" size={ 14 } /></button>
				{ saved && item.canDelete && <button type="button" className="hxb-lib__icon" title={ s.delete } aria-label={ s.delete + ': ' + item.name } onClick={ () => del( item ) }><Ico name="trash" size={ 14 } /></button> }
			</span>
		</li>
	);

	return (
		<div className="hxb-lib">
			{ msg && <p className="hxb-lib__msg" role="status">{ msg }</p> }
			<h3>{ s.save_title }</h3>
			{ lib.canSave ? (
				<form className="hxb-lib__save" onSubmit={ save }>
					{ canSaveSel ? (
						<>
							<label className="hxb-lib__label" htmlFor="hxb-lib-name">{ s.name }</label>
							<input id="hxb-lib-name" type="text" value={ name } maxLength={ 80 } onChange={ ( e ) => setName( e.target.value ) } />
							<label className="hxb-lib__check"><input type="checkbox" checked={ asGlobal } onChange={ ( e ) => setAsGlobal( e.target.checked ) } /> { s.as_global }</label>
							<button type="submit" className="hxb-btn-small" disabled={ busy || ! name.trim() }>{ s.save }</button>
						</>
					) : <p className="hxb-hint">{ s.pick }</p> }
				</form>
			) : <p className="hxb-hint">{ s.locked }</p> }
			<h3>{ s.saved }</h3>
			{ err && <p className="hxb-hint">{ err }</p> }
			{ ! data && ! err && <p className="hxb-hint">{ s.loading }</p> }
			{ data && ( data.saved.length ? <ul className="hxb-lib__list">{ data.saved.map( ( i ) => row( i, true ) ) }</ul> : <p className="hxb-hint">{ s.none }</p> ) }
			<h3>{ s.builtin }</h3>
			{ data && <ul className="hxb-lib__list">{ data.builtin.map( ( i ) => row( i, false ) ) }</ul> }
		</div>
	);
}
