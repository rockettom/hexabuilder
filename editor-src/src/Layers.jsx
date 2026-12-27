import React, { useRef, useState } from 'react';
import { cfg, t, cx, widgetById, isOff } from './config.js';
import { Ico, WidgetIcon, containerIcon } from './icons.jsx';
import { useStore } from './store.js';
import { LAYOUTS } from './css.js';
import * as T from './tree.js';

let dragId = null;

/** Readable text of a value that may hold HTML: no tags, "&nbsp;" and "&amp;" decoded. */
function plain( value ) {
	const s = String( value || '' );
	if ( ! /[<&]/.test( s ) ) return s.trim();
	return ( new DOMParser().parseFromString( s.replace( /<(br|\/p|\/h\d|\/li)\b/gi, ' $&' ).replace( /<\/(a|summary|td|dt|dd)>/gi, '$& ' ), 'text/html' ).body.textContent || '' ).replace( /\s+/g, ' ' ).trim();
}

const textOf = ( node ) => plain( ( node.data || {} ).text || ( node.data || {} ).title || ( node.data || {} ).content );
const short = ( s ) => ( s.length > 24 ? s.slice( 0, 23 ).trim() + '…' : s );

/** What a container is about: its first heading, else its first text. */
function topic( node ) {
	let text = '';
	const find = ( list ) => {
		for ( const n of list || [] ) {
			const own = n.type === 'container' ? '' : textOf( n );
			if ( own && n.widget === 'hxb/heading' ) return own;
			text = text || own;
			const deep = n.type === 'container' && find( n.children );
			if ( deep ) return deep;
		}
		return '';
	};
	return find( node.children ) || text;
}

function kindOf( node ) {
	const p = node.props || {};
	// "Section", "Header", "Footer"...; a plain block is named after its layout.
	if ( p.tag && p.tag !== 'div' && cfg.i18n[ 'o_' + p.tag ] ) return t( 'o_' + p.tag );
	if ( p.display === 'grid' ) return t( 'o_grid' );
	if ( LAYOUTS.includes( p.display ) ) return t( 'preset_' + p.display );
	return String( p.direction || '' ).startsWith( 'row' ) ? t( 'kind_row' ) : t( 'container' );
}

export function labelOf( node ) {
	if ( node.name ) return node.name;
	const w = widgetById[ node.widget ];
	const kind = node.type === 'container' ? kindOf( node ) : w ? w.title : t( 'widget_off' ) + ' · ' + node.widget;
	const text = node.type === 'container' ? topic( node ) : textOf( node );
	return kind + ( text ? ' · ' + short( text ) : '' );
}

/** A container inside a widget is named after its tab or section. */
function slotTitle( owner, node ) {
	const at = node.slot ? T.slotItem( owner, widgetById[ owner.widget ], node.slot ) : null;
	if ( ! at ) return '';
	return short( plain( at.item.title || at.item.label ) ) || t( 'item_n' ).replace( '%d', at.index + 1 );
}

/** Keyboard in the tree: arrows move and open or close, Enter selects (WAI-ARIA tree pattern). */
function onTreeKey( e, node, hasChildren, collapsed, { select, toggleCollapsed } ) {
	if ( e.target !== e.currentTarget || e.altKey || e.ctrlKey || e.metaKey ) return;
	const items = [ ...e.currentTarget.closest( '[role=tree]' ).querySelectorAll( '[role=treeitem]' ) ];
	const at = items.indexOf( e.currentTarget );
	const go = ( el ) => el && el.focus();
	switch ( e.key ) {
		case 'ArrowDown': go( items[ at + 1 ] ); break;
		case 'ArrowUp': go( items[ at - 1 ] ); break;
		case 'Home': go( items[ 0 ] ); break;
		case 'End': go( items[ items.length - 1 ] ); break;
		case 'ArrowRight':
			if ( hasChildren && collapsed ) toggleCollapsed( node.id );
			else if ( hasChildren ) go( items[ at + 1 ] );
			break;
		case 'ArrowLeft':
			if ( hasChildren && ! collapsed ) toggleCollapsed( node.id );
			else go( e.currentTarget.parentElement.closest( '[role=treeitem]' ) );
			break;
		case 'Enter':
		case ' ': select( node.id ); break;
		default: return;
	}
	e.preventDefault();
	e.stopPropagation();
}

function Row( { node, depth, first, title } ) {
	const noneSelected = useStore( ( s ) => ! s.selectedId );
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
	const hasChildren = ( node.children || [] ).length > 0;
	const label = title && ! node.name ? title : labelOf( node );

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
		<li
			role="treeitem"
			aria-level={ depth + 1 }
			aria-selected={ selected }
			aria-expanded={ hasChildren ? ! collapsed : undefined }
			aria-label={ label }
			tabIndex={ selected || ( first && noneSelected ) ? 0 : -1 }
			onKeyDown={ ( e ) => onTreeKey( e, node, hasChildren, collapsed, { select, toggleCollapsed } ) }
		>
			<div
				ref={ ref }
				className={ cx( 'hxb-row', selected && 'is-selected', zone && 'drop-' + zone ) }
				style={ { paddingLeft: 8 + depth * 14 } }
				draggable={ ! editing && ! node.slot }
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
					className={ cx( 'hxb-caret', ! isContainer && ! hasChildren && 'is-hidden' ) }
					aria-label={ t( collapsed ? 'expand' : 'collapse' ) }
					tabIndex={ -1 }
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
						placeholder={ title || labelOf( { ...node, name: '' } ) }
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
					<span className="hxb-row__label" title={ t( 'rename_hint' ) } onDoubleClick={ ( e ) => { e.stopPropagation(); startEdit(); } }>{ label }</span>
				) }
				<span className="hxb-row__actions">
					<button type="button" title={ t( 'rename' ) } aria-label={ t( 'rename' ) } onClick={ ( e ) => { e.stopPropagation(); startEdit(); } }><Ico name="pencil" size={ 14 } /></button>
					{ ! isOff( node ) && ! node.slot && <button type="button" title={ t( 'duplicate' ) } aria-label={ t( 'duplicate' ) } onClick={ ( e ) => { e.stopPropagation(); duplicateNode( node.id ); } }><Ico name="copy-plus" size={ 14 } /></button> }
					<button type="button" title={ t( 'delete' ) } aria-label={ t( 'delete' ) } onClick={ ( e ) => { e.stopPropagation(); removeNode( node.id ); } }><Ico name="trash" size={ 14 } /></button>
				</span>
			</div>
			{ hasChildren && ! collapsed && (
				<ul role="group">
					{ node.children.map( ( c ) => <Row key={ c.id } node={ c } depth={ depth + 1 } title={ slotTitle( node, c ) } /> ) }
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
			aria-label={ t( 'layers' ) }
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
			{ tree.map( ( n, i ) => <Row key={ n.id } node={ n } depth={ 0 } first={ i === 0 } /> ) }
		</ul>
	);
}
