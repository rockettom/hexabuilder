import React, { useEffect, useId, useRef, useState } from 'react';
import { cfg, t, cx, tokenLabel } from './config.js';
import { Ico } from './icons.jsx';
import { validate, isToken, setUploadsUrl } from './css.js';

setUploadsUrl( cfg.uploadsUrl );
import { sanitizeHtml } from './sanitize.js';
import { useStore } from './store.js';
import { labelOf } from './Layers.jsx';
import * as T from './tree.js';

const tokenNames = Object.keys( cfg.tokens || {} ).map( ( n ) => 'token:' + n );

/** Field visibility rule: show_if = { other_field: value }. */
export function showIf( field, data ) {
	const rule = field && field.show_if;
	if ( ! rule || ! data ) return true;
	return Object.entries( rule ).every( ( [ k, v ] ) => ( Array.isArray( v ) ? v.includes( String( data[ k ] ?? '' ) ) : typeof v === 'string' ? String( data[ k ] ?? '' ) === v : !! data[ k ] === !! v ) );
}

const LABELABLE = 'input:not([type=color]):not([type=file]),select,textarea,[contenteditable]';

export function Field( { label, children, overridden, onReset, hint } ) {
	const id = useId();
	const box = useRef( null );
	// Connect the label with the main control inside, whatever component draws it.
	useEffect( () => {
		if ( ! label || ! box.current ) return;
		const el = [ ...box.current.querySelectorAll( LABELABLE ) ].find( ( e ) => e.closest( '.hxb-field' ) === box.current && ! e.hasAttribute( 'aria-label' ) && ! e.closest( 'label' ) );
		if ( ! el || el.id === id ) return;
		el.id = id;
		if ( el.isContentEditable ) el.setAttribute( 'aria-labelledby', id + '-l' );
	} );
	return (
		<div ref={ box } className={ cx( 'hxb-field', overridden && 'is-overridden' ) }>
			<div className="hxb-field__head">
				{ label && <label id={ id + '-l' } htmlFor={ id }>{ label }</label> }
				{ overridden && onReset && (
					<button type="button" className="hxb-link" onClick={ onReset }>{ t( 'reset' ) }</button>
				) }
			</div>
			{ children }
			{ hint && <p className="hxb-hint">{ hint }</p> }
		</div>
	);
}

export function TextInput( { value, onChange, type = 'text', placeholder, rows } ) {
	if ( rows ) {
		return <textarea rows={ rows } value={ value ?? '' } placeholder={ placeholder } onChange={ ( e ) => onChange( e.target.value ) } />;
	}
	return <input type={ type } value={ value ?? '' } placeholder={ placeholder } onChange={ ( e ) => onChange( e.target.value ) } />;
}

export function SelectInput( { value, options, onChange, emptyLabel, disabled } ) {
	return (
		<select value={ value ?? '' } disabled={ disabled } onChange={ ( e ) => onChange( e.target.value ) }>
			{ emptyLabel !== undefined && <option value="">{ emptyLabel }</option> }
			{ options.map( ( [ v, l ] ) => (
				<option key={ v } value={ v }>{ l }</option>
			) ) }
		</select>
	);
}

/** A number picked with a slider or typed in. */
export function RangeControl( { field, value, onChange } ) {
	const v = value ?? field.default ?? '';
	const own = { min: field.min, max: field.max, step: field.step || 1, value: v, onChange: ( e ) => onChange( e.target.value ) };
	return (
		<div className="hxb-range">
			<input type="range" { ...own } />
			<input type="number" aria-label={ field.label } { ...own } />
			{ field.unit && <span>{ field.unit }</span> }
		</div>
	);
}

/** Another element of the page: chosen from the list or by clicking it on the page. */
export function NodeControl( { node, name, value, onChange } ) {
	const tree = useStore( ( s ) => s.tree );
	const pick = useStore( ( s ) => s.pick );
	const picking = useStore( ( s ) => !! s.picking && s.picking.id === node.id && s.picking.key === name );
	useEffect( () => () => pick( null ), [ node.id ] );
	const list = [];
	const walk = ( nodes, depth ) => nodes.forEach( ( n ) => {
		if ( n.id !== node.id && n.widget !== node.widget ) list.push( [ n.id, '\u00a0\u00a0'.repeat( depth ) + labelOf( n ) ] );
		walk( n.children || [], depth + 1 );
	} );
	walk( tree, 0 );
	return (
		<>
			<SelectInput value={ value } options={ list } emptyLabel={ t( 'node_none' ) } onChange={ onChange } />
			<button type="button" className={ cx( 'hxb-btn-ghost hxb-btn-outline', picking && 'is-active' ) } aria-pressed={ picking } onClick={ () => pick( picking ? null : { id: node.id, key: name } ) }><Ico name="crosshair" size={ 14 } /> { t( picking ? 'node_picking' : 'node_pick' ) }</button>
			{ value && ! T.getNode( tree, value ) && <p className="hxb-hint" role="status">{ t( 'node_gone' ) }</p> }
		</>
	);
}

/** Text input for lengths / boxes / max-width / colors, validated against the PHP schema. */
export function ValidatedInput( { spec, value, onCommit, placeholder, listId } ) {
	const [ text, setText ] = useState( value ?? '' );
	const [ bad, setBad ] = useState( false );
	useEffect( () => {
		setText( value ?? '' );
		setBad( false );
	}, [ value ] );

	const change = ( raw ) => {
		setText( raw );
		const v = raw.trim();
		if ( v === '' ) {
			setBad( false );
			onCommit( undefined );
			return;
		}
		const ok = validate( spec, v );
		if ( ok === null ) {
			setBad( true );
			return;
		}
		setBad( false );
		onCommit( ok );
	};

	return (
		<>
			<input
				type="text"
				list={ listId }
				className={ bad ? 'is-invalid' : '' }
				value={ text }
				placeholder={ placeholder }
				onChange={ ( e ) => change( e.target.value ) }
				spellCheck={ false }
			/>
			{ bad && <p className="hxb-error">{ t( 'invalid_value' ) }</p> }
		</>
	);
}

export function ColorInput( { spec, value, onCommit, placeholder } ) {
	const hex = typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test( value ) ? value : '#000000';
	const tokenColor = typeof value === 'string' && isToken( value ) ? cfg.tokens[ value.slice( 6 ) ] : null;
	return (
		<div className="hxb-color">
			<input
				type="color"
				value={ tokenColor && /^#[0-9a-fA-F]{6}$/.test( tokenColor ) ? tokenColor : hex }
				onChange={ ( e ) => onCommit( e.target.value ) }
				aria-label={ t( 'pick_color' ) }
			/>
			<ValidatedInput spec={ spec } value={ value } onCommit={ onCommit } placeholder={ placeholder } listId="hxb-color-tokens" />
			<button type="button" className="hxb-color__none" title={ t( 'transparent' ) } aria-label={ t( 'transparent' ) } aria-pressed={ value === 'transparent' } onClick={ () => onCommit( 'transparent' ) }>∅</button>
		</div>
	);
}

export function TokenLists() {
	return (
		<>
			<datalist id="hxb-length-tokens">
				{ tokenNames.filter( ( n ) => ! n.startsWith( 'token:color-' ) && ! n.startsWith( 'token:theme-' ) ).map( ( n ) => <option key={ n } value={ n }>{ tokenLabel( n.slice( 6 ) ) }</option> ) }
			</datalist>
			<datalist id="hxb-color-tokens">
				{ tokenNames.filter( ( n ) => n.startsWith( 'token:color-' ) || n.startsWith( 'token:theme-' ) ).map( ( n ) => <option key={ n } value={ n }>{ tokenLabel( n.slice( 6 ) ) }</option> ) }
			</datalist>
			<datalist id="hxb-maxw">
				<option value="full" />
				<option value="contained" />
			</datalist>
		</>
	);
}


/** Media-library picker (wp.media). Falls back to a plain attachment-ID input when unavailable. */
export function ImageControl( { value, onChange, library } ) {
	const [ thumb, setThumb ] = useState( '' );
	const media = typeof window !== 'undefined' && window.wp && window.wp.media;

	useEffect( () => {
		if ( ! value || ! media ) {
			setThumb( '' );
			return undefined;
		}
		let alive = true;
		const att = media.attachment( value );
		const update = () => {
			if ( ! alive ) return;
			const sizes = att.get( 'sizes' ) || {};
			setThumb( ( sizes.thumbnail && sizes.thumbnail.url ) || ( sizes.full && sizes.full.url ) || att.get( 'url' ) || '' );
		};
		if ( att.get( 'url' ) ) update();
		else att.fetch().then( update );
		return () => {
			alive = false;
		};
	}, [ value ] );

	if ( ! media ) {
		return <input type="number" min="0" value={ value || '' } placeholder={ t( 'image_id' ) } onChange={ ( e ) => onChange( e.target.value ) } />;
	}
	const open = () => {
		// The audio/video player helpers are not loaded in this shell; the modal calls them on close.
		media.mixin = media.mixin || {};
		if ( ! media.mixin.removeAllPlayers ) media.mixin.removeAllPlayers = () => {};
		const kind = library === 'video' ? 'video' : 'image';
		const frame = media( { title: t( kind === 'video' ? 'choose_video' : 'choose_image' ), library: { type: kind }, multiple: false, button: { text: t( kind === 'video' ? 'use_video' : 'use_image' ) } } );
		frame.on( 'select', () => {
			const att = frame.state().get( 'selection' ).first().toJSON();
			onChange( String( att.id ) );
		} );
		frame.on( 'open', () => {
			frame.content.mode( 'browse' );
			if ( value ) {
				const current = media.attachment( value );
				current.fetch();
				frame.state().get( 'selection' ).add( current );
			}
		} );
		frame.open();
	};
	return (
		<div className="hxb-imgctl">
			{ thumb && <img src={ thumb } alt="" /> }
			<div>
				<button type="button" className="hxb-btn-ghost" onClick={ open }>{ value ? t( 'change_image' ) : t( 'choose_image' ) }</button>
				{ value ? <button type="button" className="hxb-btn-ghost" onClick={ () => onChange( '' ) }>{ t( 'remove_image' ) }</button> : null }
			</div>
		</div>
	);
}

const RT_BUTTONS = [
	[ 'bold', 'B', 'rt_bold', { fontWeight: 700 } ],
	[ 'italic', 'I', 'rt_italic', { fontStyle: 'italic' } ],
	[ 'underline', 'U', 'rt_underline', { textDecoration: 'underline' } ],
	[ 'strikeThrough', 'S', 'rt_strike', { textDecoration: 'line-through' } ],
	[ 'insertUnorderedList', <Ico name="list" size={ 15 } />, 'rt_ul' ],
	[ 'insertOrderedList', <Ico name="list-ordered" size={ 15 } />, 'rt_ol' ],
	[ 'formatBlock:blockquote', <Ico name="quote" size={ 14 } />, 'rt_quote' ],
	[ 'justifyLeft', <Ico name="text-align-start" size={ 15 } />, 'rt_left' ],
	[ 'justifyCenter', <Ico name="text-align-center" size={ 15 } />, 'rt_center' ],
	[ 'justifyRight', <Ico name="text-align-end" size={ 15 } />, 'rt_right' ],
	[ 'removeFormat', <Ico name="remove-formatting" size={ 15 } />, 'rt_clear' ],
];

function cleanRich( html ) {
	const out = sanitizeHtml( html );
	return out.replace( /<(p|div)>(\s|<br>)*<\/\1>/g, '' ).trim() === '' ? '' : out;
}

/** Basic rich text editor: bold, italic, lists, headings, links, alignment, plus an HTML view. */
export function RichTextControl( { value, onChange, compact } ) {
	const ref = React.useRef( null );
	const range = React.useRef( null );
	const [ html, setHtml ] = useState( false );
	const [ link, setLink ] = useState( null );
	const text = typeof value === 'string' ? value : '';

	// Push outside changes (undo, another item) into the editable area without moving the caret while typing.
	useEffect( () => {
		const el = ref.current;
		if ( el && cleanRich( el.innerHTML ) !== cleanRich( text ) ) el.innerHTML = sanitizeHtml( text );
	}, [ text, html ] );

	const emit = () => ref.current && onChange( cleanRich( ref.current.innerHTML ) );
	const saveRange = () => {
		const sel = window.getSelection();
		if ( sel && sel.rangeCount && ref.current && ref.current.contains( sel.anchorNode ) ) range.current = sel.getRangeAt( 0 ).cloneRange();
	};
	const restoreRange = () => {
		const sel = window.getSelection();
		if ( sel && range.current ) {
			sel.removeAllRanges();
			sel.addRange( range.current );
		}
	};
	const run = ( cmd, arg ) => {
		if ( ref.current ) ref.current.focus();
		document.execCommand( 'defaultParagraphSeparator', false, 'p' );
		document.execCommand( cmd, false, arg );
		emit();
	};
	const applyLink = ( e ) => {
		e.preventDefault();
		const url = ( link || '' ).trim();
		if ( ref.current ) ref.current.focus();
		restoreRange();
		if ( url === '' ) document.execCommand( 'unlink' );
		else document.execCommand( 'createLink', false, url );
		setLink( null );
		emit();
	};
	const onPaste = ( e ) => {
		e.preventDefault();
		const h = e.clipboardData.getData( 'text/html' );
		const plain = e.clipboardData.getData( 'text/plain' );
		document.execCommand( 'insertHTML', false, h ? sanitizeHtml( h ) : plain.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( /\n/g, '<br>' ) );
		emit();
	};

	return (
		<div className={ cx( 'hxb-rt', compact && 'is-compact' ) }>
			<div className="hxb-rt__bar" role="toolbar" aria-label={ t( 'rt_toolbar' ) }>
				<select
					aria-label={ t( 'rt_block' ) }
					defaultValue=""
					disabled={ html }
					onMouseDown={ saveRange }
					onChange={ ( e ) => {
						if ( e.target.value ) {
							restoreRange();
							run( 'formatBlock', e.target.value );
						}
						e.target.value = '';
					} }
				>
					<option value="">{ t( 'rt_format' ) }</option>
					<option value="p">{ t( 'rt_paragraph' ) }</option>
					<option value="h2">H2</option>
					<option value="h3">H3</option>
					<option value="h4">H4</option>
				</select>
				{ RT_BUTTONS.map( ( [ cmd, label, key, style ] ) => (
					<button
						key={ cmd }
						type="button"
						className="hxb-rt__btn"
						style={ style }
						title={ t( key ) }
						aria-label={ t( key ) }
						disabled={ html }
						onMouseDown={ ( e ) => e.preventDefault() }
						onClick={ () => ( cmd.startsWith( 'formatBlock:' ) ? run( 'formatBlock', cmd.split( ':' )[ 1 ] ) : run( cmd ) ) }
					>
						{ label }
					</button>
				) ) }
				<button
					type="button"
					className="hxb-rt__btn"
					title={ t( 'rt_link' ) }
					aria-label={ t( 'rt_link' ) }
					disabled={ html }
					onMouseDown={ ( e ) => {
						e.preventDefault();
						saveRange();
					} }
					onClick={ () => {
						const a = window.getSelection() && window.getSelection().anchorNode;
						const el = a && ( a.nodeType === 1 ? a : a.parentElement );
						const cur = el && el.closest ? el.closest( 'a' ) : null;
						setLink( cur ? cur.getAttribute( 'href' ) || '' : 'https://' );
					} }
				>
					<Ico name="link" size={ 15 } />
				</button>
				<button type="button" className={ cx( 'hxb-rt__btn', html && 'is-on' ) } title={ t( 'rt_html' ) } aria-label={ t( 'rt_html' ) } aria-pressed={ html } onClick={ () => setHtml( ! html ) }><Ico name="code" size={ 15 } /></button>
			</div>
			{ link !== null && (
				<form className="hxb-rt__link" onSubmit={ applyLink }>
					<input type="url" value={ link } placeholder="https://" autoFocus onChange={ ( e ) => setLink( e.target.value ) } />
					<button type="submit" className="hxb-btn-ghost">{ t( 'rt_apply' ) }</button>
					<button type="button" className="hxb-btn-ghost" onClick={ () => setLink( null ) }>{ t( 'dismiss' ) }</button>
				</form>
			) }
			{ html ? (
				<textarea className="hxb-rt__src" rows={ compact ? 5 : 9 } value={ text } onChange={ ( e ) => onChange( e.target.value ) } spellCheck={ false } />
			) : (
				<div
					ref={ ref }
					className="hxb-rt__area"
					contentEditable
					suppressContentEditableWarning
					role="textbox"
					aria-multiline="true"
					onInput={ emit }
					onBlur={ emit }
					onKeyUp={ saveRange }
					onMouseUp={ saveRange }
					onPaste={ onPaste }
				/>
			) }
		</div>
	);
}

/** Elements inside an item of a widget (a tab, an accordion section): add, open or remove them. */
function SlotControl( { node, field, index, slot } ) {
	const { addSlot, removeNode, select } = useStore.getState();
	const box = slot && ( node.children || [] ).find( ( c ) => c.slot === slot );
	if ( ! box ) {
		return (
			<>
				<button type="button" className="hxb-btn-ghost hxb-btn-outline" onClick={ () => addSlot( node.id, field, index ) }>{ t( 'slot_add' ) }</button>
				<p className="hxb-hint">{ t( 'slot_hint' ) }</p>
			</>
		);
	}
	return (
		<div className="hxb-slotctl">
			<span>{ t( 'slot_count' ).replace( '%d', ( box.children || [] ).length ) }</span>
			<button type="button" className="hxb-btn-ghost hxb-btn-outline" onClick={ () => select( box.id ) }>{ t( 'slot_edit' ) }</button>
			<button type="button" className="hxb-btn-ghost" onClick={ () => removeNode( box.id ) }>{ t( 'slot_remove' ) }</button>
		</div>
	);
}

/** List of items (accordion sections, tabs...). Each item has the scalar fields of `field.item_fields`. */
export function RepeaterControl( { field, value, onChange, parentData, node, name } ) {
	const items = Array.isArray( value ) ? value : [];
	const sub = Object.entries( field.item_fields || {} );
	const max = field.max_items || 20;
	const blank = () => Object.fromEntries( sub.map( ( [ k, f ] ) => [ k, f.default ?? '' ] ) );
	const setItem = ( i, key, val ) => onChange( items.map( ( it, n ) => ( n === i ? { ...it, [ key ]: val } : it ) ) );
	const move = ( i, d ) => {
		const j = i + d;
		if ( j < 0 || j >= items.length ) return;
		const next = items.slice();
		[ next[ i ], next[ j ] ] = [ next[ j ], next[ i ] ];
		onChange( next );
	};
	return (
		<div className="hxb-repeater">
			{ items.map( ( item, i ) => (
				<fieldset key={ i } className="hxb-repeater__item">
					<legend>{ t( 'item_n' ).replace( '%d', i + 1 ) }</legend>
					{ sub.filter( ( [ , f ] ) => showIf( f, parentData ) ).map( ( [ k, f ] ) => (
						<Field key={ k } label={ f.label }>
							{ f.type === 'select' ? (
								<SelectInput value={ item[ k ] ?? f.default ?? '' } options={ Object.entries( f.options || {} ) } onChange={ ( v ) => setItem( i, k, v ) } />
							) : f.type === 'icon' ? (
								<IconControl value={ item[ k ] ?? f.default ?? '' } emptyLabel={ f.empty_label } onChange={ ( v ) => setItem( i, k, v ) } />
							) : f.type === 'richtext' ? (
								<RichTextControl compact value={ item[ k ] } onChange={ ( v ) => setItem( i, k, v ) } />
							) : f.type === 'slot' ? (
								<SlotControl node={ node } field={ name } index={ i } slot={ item[ k ] } />
							) : f.type === 'range' ? (
								<RangeControl field={ f } value={ item[ k ] } onChange={ ( v ) => setItem( i, k, v ) } />
							) : f.type === 'image' ? (
								<ImageControl value={ item[ k ] } onChange={ ( v ) => setItem( i, k, v ) } />
							) : (
								<TextInput rows={ f.type === 'textarea' ? 4 : undefined } value={ item[ k ] } onChange={ ( v ) => setItem( i, k, v ) } />
							) }
						</Field>
					) ) }
					<div className="hxb-repeater__actions">
						<button type="button" aria-label={ t( 'move_up' ) } onClick={ () => move( i, -1 ) } disabled={ i === 0 }><Ico name="arrow-up" size={ 14 } /></button>
						<button type="button" aria-label={ t( 'move_down' ) } onClick={ () => move( i, 1 ) } disabled={ i === items.length - 1 }><Ico name="arrow-down" size={ 14 } /></button>
						<button type="button" aria-label={ t( 'delete' ) } onClick={ () => onChange( items.filter( ( _, n ) => n !== i ) ) }><Ico name="trash" size={ 14 } /></button>
					</div>
				</fieldset>
			) ) }
			<button type="button" className="hxb-btn-add" disabled={ items.length >= max } onClick={ () => onChange( [ ...items, blank() ] ) }>{ t( 'add_item' ) }</button>
		</div>
	);
}

function openFrame( opts, onSelect ) {
	const media = window.wp && window.wp.media;
	if ( ! media ) return;
	media.mixin = media.mixin || {};
	if ( ! media.mixin.removeAllPlayers ) media.mixin.removeAllPlayers = () => {};
	const frame = media( opts );
	frame.on( 'select', () => onSelect( frame.state().get( 'selection' ).toJSON() ) );
	frame.on( 'open', () => frame.content.mode( 'browse' ) );
	frame.open();
	return frame;
}

/** Background image: stores the full-size URL of a media library image. */
export function MediaUrlControl( { value, onChange, placeholder } ) {
	const media = typeof window !== 'undefined' && window.wp && window.wp.media;
	const shown = value || placeholder || '';
	if ( ! media ) {
		return <ValidatedInput spec={ [ 'imgurl' ] } value={ value } onCommit={ onChange } placeholder={ placeholder } listId="" />;
	}
	const pick = () => openFrame( { title: t( 'choose_image' ), library: { type: 'image' }, multiple: false, button: { text: t( 'use_image' ) } }, ( sel ) => sel[ 0 ] && onChange( sel[ 0 ].url ) );
	return (
		<div className="hxb-imgctl">
			{ shown && <img src={ shown } alt="" style={ value ? undefined : { opacity: 0.5 } } /> }
			<div>
				<button type="button" className="hxb-btn-ghost" onClick={ pick }>{ value ? t( 'change_image' ) : t( 'choose_image' ) }</button>
				{ value ? <button type="button" className="hxb-btn-ghost" onClick={ () => onChange( '' ) }>{ t( 'remove_image' ) }</button> : null }
			</div>
		</div>
	);
}

/** A media library file of a given type (e.g. video) stored as its URL; a text field when the library is not available. */
export function MediaFileControl( { value, onChange, type, labels = {} } ) {
	const media = typeof window !== 'undefined' && window.wp && window.wp.media;
	if ( ! media ) {
		return <TextInput value={ value || '' } onChange={ onChange } />;
	}
	const pick = () => openFrame( { title: labels.choose, library: { type }, multiple: false, button: { text: labels.use } }, ( sel ) => sel[ 0 ] && onChange( sel[ 0 ].url ) );
	return (
		<div className="hxb-filectl">
			{ value && <code className="hxb-filectl__name">{ String( value ).split( '/' ).pop() }</code> }
			<div>
				<button type="button" className="hxb-btn-ghost" onClick={ pick }>{ value ? labels.change : labels.choose }</button>
				{ value ? <button type="button" className="hxb-btn-ghost" onClick={ () => onChange( '' ) }>{ labels.remove }</button> : null }
			</div>
		</div>
	);
}

/** Gallery: comma-separated attachment IDs, in order. */
export function GalleryControl( { value, onChange } ) {
	const ids = String( value || '' ).split( ',' ).map( ( s ) => s.trim() ).filter( ( s ) => /^\d+$/.test( s ) );
	const [ thumbs, setThumbs ] = useState( {} );
	const media = typeof window !== 'undefined' && window.wp && window.wp.media;
	useEffect( () => {
		if ( ! media ) return undefined;
		let alive = true;
		ids.filter( ( id ) => ! thumbs[ id ] ).forEach( ( id ) => {
			const att = media.attachment( id );
			const put = () => {
				if ( ! alive ) return;
				const sizes = att.get( 'sizes' ) || {};
				const url = ( sizes.thumbnail && sizes.thumbnail.url ) || att.get( 'url' ) || '';
				setThumbs( ( prev ) => ( { ...prev, [ id ]: url } ) );
			};
			if ( att.get( 'url' ) ) put();
			else att.fetch().then( put );
		} );
		return () => {
			alive = false;
		};
	}, [ value ] );
	if ( ! media ) {
		return <TextInput value={ value } placeholder="12,34,56" onChange={ onChange } />;
	}
	const set = ( list ) => onChange( list.join( ',' ) );
	const pick = () => {
		const frame = openFrame( { title: t( 'choose_images' ), library: { type: 'image' }, multiple: 'add', button: { text: t( 'use_images' ) } }, ( sel ) => set( sel.map( ( a ) => String( a.id ) ) ) );
		if ( frame && ids.length ) {
			const selection = frame.state().get( 'selection' );
			ids.forEach( ( id ) => {
				const a = media.attachment( id );
				a.fetch();
				selection.add( a );
			} );
		}
	};
	const move = ( i, d ) => {
		const next = [ ...ids ];
		const j = i + d;
		if ( j < 0 || j >= next.length ) return;
		[ next[ i ], next[ j ] ] = [ next[ j ], next[ i ] ];
		set( next );
	};
	return (
		<div className="hxb-gallctl">
			{ ids.length > 0 && (
				<ul className="hxb-gallctl__list">
					{ ids.map( ( id, i ) => (
						<li key={ id + '-' + i }>
							{ thumbs[ id ] ? <img src={ thumbs[ id ] } alt="" /> : <span className="hxb-gallctl__ph">{ id }</span> }
							<span className="hxb-gallctl__btns">
								<button type="button" aria-label={ t( 'move_up' ) } disabled={ i === 0 } onClick={ () => move( i, -1 ) }><Ico name="arrow-left" size={ 13 } /></button>
								<button type="button" aria-label={ t( 'move_down' ) } disabled={ i === ids.length - 1 } onClick={ () => move( i, 1 ) }><Ico name="arrow-right" size={ 13 } /></button>
								<button type="button" aria-label={ t( 'delete' ) } onClick={ () => set( ids.filter( ( _, n ) => n !== i ) ) }><Ico name="x" size={ 13 } /></button>
							</span>
						</li>
					) ) }
				</ul>
			) }
			<button type="button" className="hxb-btn-ghost" onClick={ pick }>{ ids.length ? t( 'edit_gallery' ) : t( 'choose_images' ) }</button>
		</div>
	);
}

/* ---------- Icon picker (built-in set + bundled Lucide set, assets/icons/lucide.js) ---------- */

const LUCIDE = 'lucide:';
let lucideIcons = {};
let lucideNames = [];
let lucideLoad = null;

/** The full Lucide set (about 590 KB) is fetched once, when an icon has to be shown or chosen for the first time. */
function loadLucide() {
	if ( ! lucideLoad ) {
		lucideLoad = new Promise( ( done ) => {
			const s = document.createElement( 'script' );
			s.src = cfg.iconsUrl || '';
			s.onload = () => {
				lucideIcons = ( window.hexaIcons && window.hexaIcons.icons ) || {};
				lucideNames = Object.keys( lucideIcons );
				done();
			};
			s.onerror = () => {
				lucideLoad = null; // The next use tries again; the basic icons work without it.
				s.remove();
				done();
			};
			document.head.appendChild( s );
		} );
	}
	return lucideLoad;
}

/** Whether the full set is being loaded; asks for it as soon as "needed" is true. */
export function useLucide( needed ) {
	const [ loading, setLoading ] = useState( needed && ! lucideNames.length );
	useEffect( () => {
		if ( ! needed || lucideNames.length ) {
			setLoading( false );
			return undefined;
		}
		let alive = true;
		setLoading( true );
		loadLucide().then( () => alive && setLoading( false ) );
		return () => {
			alive = false;
		};
	}, [ needed ] );
	return loading;
}

/** Inner SVG markup of an icon key (bundled, trusted data) or ''. */
export function iconMarkup( key ) {
	if ( ! key ) return '';
	if ( key.startsWith( LUCIDE ) ) {
		const it = lucideIcons[ key.slice( LUCIDE.length ) ];
		return it ? it[ 0 ] : '';
	}
	return ( cfg.icons && cfg.icons[ key ] ) || '';
}

export function IconSvg( { name, size = 20, className } ) {
	const inner = iconMarkup( name );
	if ( ! inner ) return null;
	return (
		<svg className={ className } viewBox="0 0 24 24" width={ size } height={ size } fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false" dangerouslySetInnerHTML={ { __html: inner } } />
	);
}

const iconLabel = ( key ) => ( key.startsWith( LUCIDE ) ? key.slice( LUCIDE.length ) : key ).replace( /-/g, ' ' );
const MAX_RESULTS = 240;

function searchIcons( query ) {
	const q = query.trim().toLowerCase();
	if ( ! q ) return lucideNames;
	const words = q.split( /\s+/ );
	const byName = [];
	const byTag = [];
	lucideNames.forEach( ( n ) => {
		const tags = lucideIcons[ n ][ 1 ] || '';
		if ( words.every( ( w ) => n.includes( w ) ) ) byName.push( n );
		else if ( words.every( ( w ) => n.includes( w ) || tags.includes( w ) ) ) byTag.push( n );
	} );
	return byName.concat( byTag );
}

/** Field type "icon": a button showing the current icon, opening a searchable picker. */
export function IconControl( { value, onChange, emptyLabel } ) {
	const [ open, setOpen ] = useState( false );
	const [ query, setQuery ] = useState( '' );
	const loading = useLucide( open || String( value || '' ).startsWith( LUCIDE ) );
	const builtin = Object.keys( cfg.icons || {} );
	const found = open ? searchIcons( query ) : [];
	const q = query.trim().toLowerCase();
	const basic = builtin.filter( ( k ) => ! q || k.includes( q ) );
	const pick = ( key ) => {
		onChange( key );
		setOpen( false );
	};
	const tile = ( key, label ) => (
		<button
			type="button"
			key={ key || '__none' }
			className={ cx( 'hxb-iconpick__tile', value === key && 'is-current' ) }
			title={ label }
			aria-label={ label }
			aria-pressed={ value === key }
			onClick={ () => pick( key ) }
		>
			{ key ? <IconSvg name={ key } size={ 22 } /> : <span className="hxb-iconpick__none">∅</span> }
		</button>
	);
	return (
		<div className="hxb-iconpick">
			<button type="button" className="hxb-iconpick__current" onClick={ () => setOpen( ! open ) } aria-expanded={ open }>
				{ iconMarkup( value ) ? <IconSvg name={ value } size={ 22 } /> : <span className="hxb-iconpick__none">∅</span> }
				<span>{ iconMarkup( value ) || ( loading && value ) ? iconLabel( value ) : emptyLabel || t( 'icon_choose' ) }</span>
			</button>
			{ open && (
				<div className="hxb-iconpick__panel" role="dialog" aria-label={ t( 'icon_choose' ) }>
					<div className="hxb-iconpick__head">
						<input type="search" autoFocus value={ query } placeholder={ t( 'icon_search' ) } onChange={ ( e ) => setQuery( e.target.value ) } onKeyDown={ ( e ) => e.key === 'Escape' && setOpen( false ) } />
						<button type="button" className="hxb-link" onClick={ () => setOpen( false ) }>{ t( 'close' ) }</button>
					</div>
					<div className="hxb-iconpick__body">
						{ ( emptyLabel || basic.length > 0 ) && <p className="hxb-iconpick__group">{ t( 'icon_builtin' ) }</p> }
						<div className="hxb-iconpick__grid">
							{ emptyLabel !== undefined && ! q && tile( '', emptyLabel ) }
							{ basic.map( ( k ) => tile( k, iconLabel( k ) ) ) }
						</div>
						<p className="hxb-iconpick__group">
							{ t( 'icon_all' ) } · { t( 'icon_found' ).replace( '%d', found.length ) }
						</p>
						{ loading ? (
							<p className="hxb-hint" role="status">{ t( 'icon_loading' ) }</p>
						) : found.length === 0 ? (
							<p className="hxb-hint">{ t( 'icon_none_found' ) }</p>
						) : (
							<div className="hxb-iconpick__grid">{ found.slice( 0, MAX_RESULTS ).map( ( n ) => tile( LUCIDE + n, iconLabel( n ) ) ) }</div>
						) }
						{ found.length > MAX_RESULTS && <p className="hxb-hint">{ t( 'icon_more' ) }</p> }
					</div>
				</div>
			) }
		</div>
	);
}
