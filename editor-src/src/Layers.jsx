import React, { useRef, useState } from 'react';
import { cfg, t, cx, widgetById, isOff } from './config.js';
import { Ico, WidgetIcon, containerIcon } from './icons.jsx';
import { useStore } from './store.js';
import * as T from './tree.js';

let dragId = null;

function labelOf( node ) {
	if ( node.name ) return node.name;
	if ( node.type === 'container' ) {
		// "Section", "Header", "Footer"...; a plain block is simply a container.
		const tag = ( node.props || {} ).tag;
		return ( tag && tag !== 'div' && cfg.i18n[ 'o_' + tag ] ) || t( 'container' );
	}
	const w = widgetById[ node.widget ];
	const d = node.data || {};
	const raw = String( d.text || d.content || '' ).replace( /<[^>]*>/g, '' ).trim();
	return ( w ? w.title : t( 'widget_off' ) + ' · ' + node.widget ) + ( raw ? ' · ' + raw.slice( 0, 22 ) : '' );
}

function Row( { node, depth } ) {
	const selected = useStore( ( s ) => s.selectedId === node.id );
	const collapsed = useStore( ( s ) => !! s.collapsed[ node.id ] );
	const { select, toggleCollapsed, removeNode, duplicateNode, moveTo, tree, setName } = useStore();
	const [ editing, setEditing ] = useState( false );
	const [ draft, setDraft ] = useState( '' );
	const startEdit = () => {
		setDraft( node.name || '' );
		setEditing( true );
	};
	const finishEdit = ( commit ) => {
		setEditing( false );
		if ( commit && draft.trim() !== ( node.name || '' ) ) setName( node.id, draft );
	};
	const [ zone, setZone ] = useState( null );
	const ref = useRef( null );
	const isContainer = node.type === 'container';

	const zoneFor = ( e ) => {
		const r = ref.current.getBoundingClientRect();
		const y = ( e.clientY - r.top ) / r.height;
		if ( isContainer ) return y < 0.25 ? 'before' : y > 0.75 ? 'after' : 'inside';
		return y < 0.5 ? 'before' : 'after';
	};

	const onDrop = ( e ) => {
		e.preventDefault();
		const z = zoneFor( e );
		setZone( null );
		if ( ! dragId || dragId === node.id ) return;
		if ( z === 'inside' ) {
			moveTo( dragId, node.id, ( node.children || [] ).length );
		} else {
			const loc = T.locate( tree, node.id );
			if ( loc ) moveTo( dragId, loc.parentId, z === 'before' ? loc.index : loc.index + 1 );
		}
		dragId = null;
	};

	return (
		<li>
			<div
				ref={ ref }
				className={ cx( 'hxb-row', selected && 'is-selected', zone && 'drop-' + zone ) }
				style={ { paddingLeft: 8 + depth * 14 } }
				draggable={ ! editing }
				role="treeitem"
				aria-selected={ selected }
				onClick={ () => select( node.id ) }
				onDragStart={ ( e ) => {
					dragId = node.id;
					e.dataTransfer.effectAllowed = 'move';
					e.dataTransfer.setData( 'text/plain', node.id );
				} }
				onDragEnd={ () => {
					dragId = null;
					setZone( null );
				} }
				onDragOver={ ( e ) => {
					if ( ! dragId ) return;
					e.preventDefault();
					setZone( zoneFor( e ) );
				} }
				onDragLeave={ () => setZone( null ) }
				onDrop={ onDrop }
			>
				<button
					type="button"
					className={ cx( 'hxb-caret', ! isContainer && 'is-hidden' ) }
					aria-label="toggle"
					onClick={ ( e ) => {
						e.stopPropagation();
						toggleCollapsed( node.id );
					} }
				>
					<Ico name={ collapsed ? 'chevron-right' : 'chevron-down' } size={ 14 } />
				</button>
				<span className={ cx( 'hxb-row__icon', isContainer ? 'is-container' : 'is-widget' ) }>
					{ isContainer ? <Ico name={ containerIcon( node ) } size={ 15 } /> : <WidgetIcon id={ node.widget } size={ 15 } /> }
				</span>
				{ editing ? (
					<input
						className="hxb-row__rename"
						autoFocus
						value={ draft }
						maxLength={ 60 }
						placeholder={ labelOf( { ...node, name: '' } ) }
						aria-label={ t( 'rename' ) }
						onChange={ ( e ) => setDraft( e.target.value ) }
						onClick={ ( e ) => e.stopPropagation() }
						onDoubleClick={ ( e ) => e.stopPropagation() }
						onKeyDown={ ( e ) => {
							e.stopPropagation();
							if ( e.key === 'Enter' ) finishEdit( true );
							if ( e.key === 'Escape' ) finishEdit( false );
						} }
						onBlur={ () => finishEdit( true ) }
					/>
				) : (
					<span className="hxb-row__label" title={ t( 'rename_hint' ) } onDoubleClick={ ( e ) => { e.stopPropagation(); startEdit(); } }>{ labelOf( node ) }</span>
				) }
				<span className="hxb-row__actions">
					<button type="button" title={ t( 'rename' ) } aria-label={ t( 'rename' ) } onClick={ ( e ) => { e.stopPropagation(); startEdit(); } }><Ico name="pencil" size={ 14 } /></button>
					{ ! isOff( node ) && <button type="button" title={ t( 'duplicate' ) } aria-label={ t( 'duplicate' ) } onClick={ ( e ) => { e.stopPropagation(); duplicateNode( node.id ); } }><Ico name="copy-plus" size={ 14 } /></button> }
					<button type="button" title={ t( 'delete' ) } aria-label={ t( 'delete' ) } onClick={ ( e ) => { e.stopPropagation(); removeNode( node.id ); } }><Ico name="trash" size={ 14 } /></button>
				</span>
			</div>
			{ isContainer && ! collapsed && ( node.children || [] ).length > 0 && (
				<ul role="group">
					{ node.children.map( ( c ) => <Row key={ c.id } node={ c } depth={ depth + 1 } /> ) }
				</ul>
			) }
		</li>
	);
}

export function Layers() {
	const tree = useStore( ( s ) => s.tree );
	const moveTo = useStore( ( s ) => s.moveTo );
	if ( ! tree.length ) return <p className="hxb-empty">{ t( 'empty_tree' ) }</p>;
	return (
		<ul
			className="hxb-layers"
			role="tree"
			onDragOver={ ( e ) => dragId && e.preventDefault() }
			onDrop={ ( e ) => {
				// Dropping on the empty area below the rows moves the node to the end of the root.
				if ( e.target === e.currentTarget && dragId ) {
					e.preventDefault();
					moveTo( dragId, null, tree.length );
					dragId = null;
				}
			} }
		>
			{ tree.map( ( n ) => <Row key={ n.id } node={ n } depth={ 0 } /> ) }
		</ul>
	);
}
