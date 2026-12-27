import React, { useState } from 'react';
import { cfg, t, widgetById, isOff, optionLabel } from './config.js';
import { Ico, WidgetIcon, containerIcon } from './icons.jsx';
import { Section } from './Section.jsx';
import { useStore } from './store.js';
import { extSections } from './clip.js';
import * as T from './tree.js';
import { SIDES, LAYOUTS, boardSpot, boxSide, effective as onDevice, isGrid } from './css.js';
import { Field, TextInput, SelectInput, ValidatedInput, ColorInput, ImageControl, MediaUrlControl, GalleryControl, RepeaterControl, RichTextControl, MediaFileControl, IconControl, RangeControl, NodeControl, showIf } from './controls.jsx';

const SECTIONS = [
	[ 'section_layout', [ 'tag', 'display', 'direction', 'wrap', 'justify', 'align', 'gap', 'columns', 'board_ratio', 'board_width' ] ],
	[ 'section_size', [ 'max_width', 'padding', 'margin', 'min_height', 'grow', 'basis' ] ],
	[ 'section_look', [ 'text_color' ] ],
	[ 'section_bg', [ 'bg_color', 'bg_image', 'bg_size', 'bg_position', 'bg_repeat', 'bg_fixed', 'bg_grad_from', 'bg_grad_to', 'bg_grad_angle', 'overlay_color', 'overlay_opacity' ] ],
	[ 'section_typo', [ 'text_align', 'font_size', 'font_weight' ] ],
	[ 'section_border', [ 'border_width', 'border_style', 'border_color', 'radius', 'shadow', 'torn', 'opacity' ] ],
	[ 'section_visibility', [ 'hide_desktop', 'hide_tablet', 'hide_mobile' ] ],
	[ 'section_attrs', [ 'css_class', 'html_id' ] ],
];
// Place of an element on a free board; shown only for the children of one.
const BOARD_SECTION = [ 'section_board', [ 'pos_x', 'pos_y', 'pos_w', 'pos_turn' ] ];

/** Number of a node among the children of a free board, or -1 when it does not stand on one on this device. */
function boardIndex( tree, node, device ) {
	const loc = T.locate( tree, node.id );
	const parent = loc && loc.parentId ? T.getNode( tree, loc.parentId ) : null;
	return parent && parent.type === 'container' && onDevice( parent, device ).display === 'board' ? loc.index : -1;
}
// Image options only matter once an image is chosen.
const NEEDS_IMAGE = [ 'bg_size', 'bg_position', 'bg_repeat', 'bg_fixed' ];
// Advanced sections for widgets (a widget has no flex/grid layout of its own).
const WIDGET_SECTIONS = [
	[ 'section_size', [ 'width', 'max_width', 'min_height', 'padding', 'margin', 'self_align' ] ],
	[ 'section_look', [ 'bg_color', 'text_color' ] ],
	[ 'section_typo', [ 'text_align', 'font_size', 'font_weight' ] ],
	[ 'section_border', [ 'border_width', 'border_style', 'border_color', 'radius', 'shadow', 'opacity' ] ],
	[ 'section_visibility', [ 'hide_desktop', 'hide_tablet', 'hide_mobile' ] ],
	[ 'section_attrs', [ 'css_class', 'html_id' ] ],
];
const DESKTOP_ONLY = [ 'tag', 'hide_desktop', 'hide_tablet', 'hide_mobile', 'css_class', 'html_id' ];

// Spacing: one common value, with the four sides under a button.
const SPACING = [ 'padding', 'margin' ];
const sideNames = ( name ) => ( SPACING.includes( name ) ? SIDES.map( ( s ) => name + '_' + s ) : [] );

const own = ( node, device ) => ( device === 'desktop' ? node.props || {} : ( node.responsive || {} )[ device ] || {} );
const inherited = ( node, device ) => {
	const base = node.props || {};
	const tab = ( node.responsive || {} ).tablet || {};
	if ( device === 'tablet' ) return base;
	if ( device === 'mobile' ) return { ...base, ...tab };
	return {};
};

/** Whether any of these settings has its own value on the current device. */
const isUsed = ( node, device, names ) => names.some( ( n ) => [ n, ...sideNames( n ) ].some( ( k ) => own( node, device )[ k ] !== undefined ) );

function PropControl( { node, name, device } ) {
	const setProp = useStore( ( s ) => s.setProp );
	const spec = cfg.schema[ name ];
	const o = own( node, device );
	const inh = inherited( node, device );
	const value = o[ name ];
	const overridden = value !== undefined;
	const effective = { ...inh, ...o };
	const spot = useStore( ( s ) => ( name.startsWith( 'pos_' ) ? boardIndex( s.tree, node, device ) : -1 ) );
	const placeholder = inh[ name ] !== undefined ? String( inh[ name ] ) : spot > -1 ? String( boardSpot( {}, spot )[ name ] ) : name === 'board_width' ? '1200' : '';
	const inheritedLabel = ( text ) => ( placeholder ? t( 'inherited' ) + ': ' + text : '—' );
	const commit = ( v ) => setProp( node.id, name, v );
	const type = spec[ 0 ];
	const label = t( 'p_' + name );
	const reset = () => setProp( node.id, name, undefined );

	let control;
	if ( type === 'enum' ) {
		control = (
			<SelectInput
				value={ value }
				options={ spec[ 1 ].map( ( v ) => [ v, name === 'tag' ? optionLabel( v ) + ' (' + v + ')' : optionLabel( v ) ] ) }
				emptyLabel={ inheritedLabel( optionLabel( placeholder ) ) }
				onChange={ ( v ) => commit( v || undefined ) }
			/>
		);
	} else if ( type === 'bool' ) {
		control = (
			<SelectInput
				value={ value === undefined ? '' : String( value ) }
				options={ [ [ 'true', t( 'yes' ) ], [ 'false', t( 'no' ) ] ] }
				emptyLabel={ inheritedLabel( placeholder === 'true' ? t( 'yes' ) : t( 'no' ) ) }
				onChange={ ( v ) => commit( v === '' ? undefined : v === 'true' ) }
			/>
		);
	} else if ( type === 'int' ) {
		control = <ValidatedInput spec={ spec } value={ value } onCommit={ commit } placeholder={ placeholder } />;
	} else if ( type === 'num' ) {
		control = <ValidatedInput spec={ spec } value={ value } onCommit={ commit } placeholder={ placeholder } listId="" />;
	} else if ( type === 'imgurl' ) {
		control = <MediaUrlControl value={ value } placeholder={ placeholder } onChange={ ( v ) => commit( v || undefined ) } />;
	} else if ( type === 'color' ) {
		control = <ColorInput spec={ spec } value={ value } onCommit={ commit } placeholder={ placeholder } />;
	} else if ( type === 'cssclass' || type === 'htmlid' ) {
		control = <ValidatedInput spec={ spec } value={ value } onCommit={ commit } placeholder="" listId="" />;
	} else {
		control = <ValidatedInput spec={ spec } value={ value } onCommit={ commit } placeholder={ placeholder } listId={ type === 'maxw' ? 'hxb-maxw' : 'hxb-length-tokens' } />;
	}

	// Context-dependent visibility.
	if ( ( name === 'direction' || name === 'wrap' ) && isGrid( effective.display ) ) return null;
	const board = effective.display === 'board';
	if ( name === 'columns' && ( ! isGrid( effective.display ) || board ) ) return null;
	if ( name.startsWith( 'board_' ) !== board && ( name.startsWith( 'board_' ) || name === 'gap' ) ) return null;
	if ( ( name === 'justify' || name === 'align' ) && isGrid( effective.display ) && effective.display !== 'grid' ) return null;
	if ( NEEDS_IMAGE.includes( name ) && ! effective.bg_image ) return null;

	return (
		<Field label={ label } overridden={ overridden } onReset={ reset } hint={ name === 'display' && LAYOUTS.includes( effective.display ) ? t( 'layout_' + effective.display ) : name === 'board_width' ? t( 'board_width_hint' ) : undefined }>
			{ control }
			{ SPACING.includes( name ) && <SidesControl node={ node } name={ name } device={ device } /> }
		</Field>
	);
}

/** The value a side has when its own field is empty: the common value of this device, then the wider devices. */
function sideFallback( node, device, name, side ) {
	const from = { desktop: [ 'desktop' ], tablet: [ 'tablet', 'desktop' ], mobile: [ 'mobile', 'tablet', 'desktop' ] }[ device ];
	for ( const d of from ) {
		const p = own( node, d );
		const v = ( d !== device ? p[ name + '_' + side ] : undefined ) ?? boxSide( p[ name ], side );
		if ( v !== undefined ) return v;
	}
	return '';
}

/** Padding or margin of each side separately; an empty side follows the common value. */
function SidesControl( { node, name, device } ) {
	const setProp = useStore( ( s ) => s.setProp );
	const o = own( node, device );
	const used = sideNames( name ).some( ( n ) => o[ n ] !== undefined );
	const [ open, setOpen ] = useState( used );
	return (
		<div className="hxb-sides">
			<button type="button" className="hxb-sides__toggle" aria-expanded={ open } onClick={ () => setOpen( ! open ) }>
				<Ico name={ open ? 'chevron-down' : 'chevron-right' } size={ 14 } />
				<span>{ t( 'sides' ) }</span>
				{ used && <span className="hxb-sec__dot" role="img" aria-label={ t( 'sides_used' ) } title={ t( 'sides_used' ) } /> }
			</button>
			{ open && (
				<div className="hxb-sides__grid">
					{ [ 'top', 'bottom', 'left', 'right' ].map( ( side ) => {
						const key = name + '_' + side;
						return (
							<Field key={ side } label={ t( 'side_' + side ) } overridden={ o[ key ] !== undefined }>
								<ValidatedInput spec={ cfg.schema[ key ] } value={ o[ key ] } onCommit={ ( v ) => setProp( node.id, key, v ) } placeholder={ sideFallback( node, device, name, side ) } listId="hxb-length-tokens" />
							</Field>
						);
					} ) }
				</div>
			) }
		</div>
	);
}

function ContainerInspector( { node } ) {
	const device = useStore( ( s ) => s.device );
	const onBoard = useStore( ( s ) => boardIndex( s.tree, node, device ) > -1 );
	return (
		<>
			{ device !== 'desktop' && <p className="hxb-device-note">{ t( 'editing_for' ) } <strong>{ t( device ) }</strong></p> }
			{ ( onBoard ? [ BOARD_SECTION, ...SECTIONS ] : SECTIONS ).map( ( [ title, names ] ) => {
				const shown = names.filter( ( n ) => ! ( DESKTOP_ONLY.includes( n ) && device !== 'desktop' ) );
				if ( ! shown.length ) return null;
				return (
					<Section key={ title } id={ 'c-' + title } title={ t( title ) } used={ isUsed( node, device, shown ) } first={ title === 'section_layout' || title === 'section_board' }>
						{ shown.map( ( n ) => <PropControl key={ node.id + device + n } node={ node } name={ n } device={ device } /> ) }
					</Section>
				);
			} ) }
			{ device === 'desktop' && <AnimSection node={ node } /> }
			{ device === 'desktop' && <ExtSections node={ node } /> }
		</>
	);
}

// Advanced settings that have no visible effect on a widget (no text) or duplicate one of its own fields.
const NO_TEXT = [ 'hxb/divider', 'hxb/spacer', 'hxb/image' ];
function skipFor( node, name ) {
	if ( NO_TEXT.includes( node.widget ) && ( name === 'text_align' || name === 'font_size' || name === 'font_weight' || name === 'text_color' ) ) return true;
	if ( name === 'text_align' ) {
		const fields = ( widgetById[ node.widget ] || {} ).fields || {};
		if ( fields.align && ! node.props?.text_align && ! Object.values( node.responsive || {} ).some( ( r ) => r && r.text_align ) ) return true;
	}
	return false;
}

// Entrance animation: offered by an extension (PRO) through cfg.extensions.anim.
function AnimSection( { node } ) {
	const ext = cfg.extensions && cfg.extensions.anim;
	const setAnim = useStore( ( s ) => s.setAnim );
	if ( ! ext ) return null;
	const a = node.anim || {};
	const s = ext.strings || {};
	const disabled = ! ext.enabled;
	const set = ( patch ) => {
		const next = { type: a.type || '', speed: a.speed || 'normal', delay: a.delay || 0, ...patch };
		setAnim( node.id, next.type ? next : null );
	};
	return (
		<Section id="anim" title={ s.section } used={ !! a.type }>
			<Field label={ s.type }>
				<SelectInput value={ a.type || '' } disabled={ disabled } options={ [ [ '', s.none ], ...Object.entries( ext.types || {} ) ] } onChange={ ( v ) => set( { type: v } ) } />
			</Field>
			{ a.type && (
				<>
					<Field label={ s.speed }>
						<SelectInput value={ a.speed || 'normal' } disabled={ disabled } options={ Object.entries( ext.speeds || {} ) } onChange={ ( v ) => set( { speed: v } ) } />
					</Field>
					<Field label={ s.delay }>
						<SelectInput value={ String( a.delay || 0 ) } disabled={ disabled } options={ [ 0, 100, 200, 300, 400, 500, 600, 800, 1000 ].map( ( d ) => [ String( d ), d === 0 ? '0' : ( d / 1000 ) + ' s' ] ) } onChange={ ( v ) => set( { delay: parseInt( v, 10 ) || 0 } ) } />
					</Field>
				</>
			) }
			<p className="hxb-hint">{ s.note }</p>
		</Section>
	);
}

// Shown when the field named in "show" has a value (string), or one of the listed values (object).
function extShown( f, v ) {
	if ( ! f.show ) return true;
	if ( typeof f.show === 'string' ) return !! v[ f.show ];
	return Object.entries( f.show ).every( ( [ k, list ] ) => list.includes( String( v[ k ] ?? '' ) ) );
}

// Options of a select: fixed, the widget's own fields of some types ("fieldsOf"), or narrowed by the
// type of the field chosen in another select ("fitBy" + "fit").
function extOptions( f, v, node ) {
	if ( f.fieldsOf ) {
		const fields = ( widgetById[ node.widget ] || {} ).fields || {};
		return [ [ '', f.emptyText || '—' ], ...Object.entries( fields ).filter( ( [ , d ] ) => f.fieldsOf.includes( d.type ) ).map( ( [ k, d ] ) => [ k, d.label || k ] ) ];
	}
	let opts = Object.entries( f.options || {} );
	if ( f.fitBy && f.fit ) {
		const fields = ( widgetById[ node.widget ] || {} ).fields || {};
		const type = ( fields[ v[ f.fitBy ] ] || {} ).type;
		const ok = f.fit[ type ] || [];
		opts = opts.filter( ( [ k ] ) => k === '' || ok.includes( k ) );
	}
	return opts;
}

// Sections described by extensions (cfg.extensions.sections): generic selects, colours and checkboxes.
function ExtSections( { node } ) {
	const setExt = useStore( ( s ) => s.setExt );
	return extSections( node ).map( ( sec ) => {
		const v = node[ sec.key ] || {};
		const set = ( name, val ) => {
			const next = { ...v, [ name ]: val };
			if ( val === '' || val === false || val === null || val === undefined ) delete next[ name ];
			setExt( node.id, sec.key, Object.keys( next ).length ? next : null );
		};
		return (
			<Section key={ sec.key } id={ 'x-' + sec.key } title={ sec.title } used={ Object.keys( v ).length > 0 }>
				<fieldset className="hxb-ext-fs" disabled={ ! sec.enabled }>
					{ ( sec.fields || [] ).filter( ( f ) => extShown( f, v ) ).map( ( f ) => {
						let control;
						if ( f.type === 'select' ) {
							control = <SelectInput value={ v[ f.name ] ?? f.default ?? '' } options={ extOptions( f, v, node ) } onChange={ ( x ) => set( f.name, x ) } />;
						} else if ( f.type === 'color' ) {
							control = <ColorInput spec={ [ 'color' ] } value={ v[ f.name ] ?? '' } onCommit={ ( x ) => set( f.name, x ) } />;
						} else if ( f.type === 'date' ) {
							control = <input type="date" value={ v[ f.name ] ?? '' } onChange={ ( e ) => set( f.name, e.target.value ) } />;
						} else if ( f.type === 'media' ) {
							control = <MediaFileControl value={ v[ f.name ] ?? '' } type={ f.media || 'video' } labels={ f.labels || {} } onChange={ ( x ) => set( f.name, x ) } />;
						} else if ( f.type === 'text' ) {
							control = <TextInput value={ v[ f.name ] ?? '' } onChange={ ( x ) => set( f.name, x ) } />;
						} else {
							control = <input type="checkbox" checked={ !! v[ f.name ] } onChange={ ( e ) => set( f.name, e.target.checked ) } />;
						}
						return <Field key={ f.name } label={ f.label }>{ control }</Field>;
					} ) }
				</fieldset>
				{ sec.note && <p className="hxb-hint">{ sec.note }</p> }
			</Section>
		);
	} );
}

function AdvancedSections( { node } ) {
	const device = useStore( ( s ) => s.device );
	const onBoard = useStore( ( s ) => boardIndex( s.tree, node, device ) > -1 );
	return (
		<>
			<h3 className="hxb-adv-title">{ t( 'advanced' ) }</h3>
			{ device !== 'desktop' && <p className="hxb-device-note">{ t( 'editing_for' ) } <strong>{ t( device ) }</strong></p> }
			{ ( onBoard ? [ BOARD_SECTION, ...WIDGET_SECTIONS ] : WIDGET_SECTIONS ).map( ( [ title, names ] ) => {
				const shown = names.filter( ( n ) => ! ( DESKTOP_ONLY.includes( n ) && device !== 'desktop' ) && ! skipFor( node, n ) );
				if ( ! shown.length ) return null;
				return (
					<Section key={ title } id={ 'w-' + title } first={ title === 'section_board' } title={ t( title ) } used={ isUsed( node, device, shown ) }>
						{ shown.map( ( n ) => <PropControl key={ node.id + device + n } node={ node } name={ n } device={ device } /> ) }
					</Section>
				);
			} ) }
			{ device === 'desktop' && <AnimSection node={ node } /> }
			{ device === 'desktop' && <ExtSections node={ node } /> }
		</>
	);
}

function WidgetInspector( { node } ) {
	const setData = useStore( ( s ) => s.setData );
	const w = widgetById[ node.widget ];
	if ( ! w ) return <div className="hxb-section"><p className="hxb-lic-note" role="note">{ t( 'widget_off_note' ) }</p></div>;
	const data = node.data || {};
	return (
		<div className="hxb-section">
			{ w.locked && <p className="hxb-lic-note" role="note">{ t( 'lic_locked_note' ) }</p> }
			<fieldset disabled={ !! w.locked } className="hxb-fieldset">
			
			<h4>{ t( 'section_content' ) }</h4>
			{ Object.entries( w.fields || {} ).filter( ( [ , f ] ) => showIf( f, data ) ).map( ( [ key, f ] ) => {
				const v = data[ key ];
				const set = ( val ) => setData( node.id, key, val );
				let control;
				switch ( f.type ) {
					case 'select':
						control = <SelectInput value={ v ?? f.default } options={ Object.entries( f.options || {} ) } onChange={ set } />;
						break;
					case 'icon':
						control = <IconControl value={ v ?? f.default } emptyLabel={ f.empty_label } onChange={ set } />;
						break;
					case 'checkbox':
						control = (
							<label className="hxb-check">
								<input type="checkbox" checked={ !! v } onChange={ ( e ) => set( e.target.checked ) } /> { f.label }
							</label>
						);
						break;
					case 'textarea':
						control = <TextInput rows={ 6 } value={ v } onChange={ set } />;
						break;
					case 'code':
						control = <textarea className="hxb-code" rows={ 12 } value={ v ?? '' } spellCheck={ false } autoCapitalize="off" onChange={ ( e ) => set( e.target.value ) } />;
						break;
					case 'richtext':
						control = <RichTextControl value={ v } onChange={ set } />;
						break;
					case 'repeater':
						control = <RepeaterControl field={ f } value={ v } onChange={ set } parentData={ data } node={ node } name={ key } />;
						break;
					case 'image':
						control = <ImageControl value={ v } onChange={ set } library={ f.library } />;
						break;
					case 'gallery':
						control = <GalleryControl value={ v } onChange={ set } />;
						break;
					case 'range':
						control = <RangeControl field={ f } value={ v } onChange={ set } />;
						break;
					case 'node':
						control = <NodeControl node={ node } name={ key } value={ v } onChange={ set } />;
						break;
					case 'url':
						control = <TextInput type="url" value={ v } placeholder="https://" onChange={ set } />;
						break;
					default:
						control = <TextInput value={ v } onChange={ set } />;
				}
				return (
					<Field key={ key } label={ f.type === 'checkbox' ? '' : f.label } hint={ f.hint }>
						{ control }
					</Field>
				);
			} ) }
			</fieldset>
			{ ! w.locked && <AdvancedSections node={ node } /> }
		</div>
	);
}

export function Inspector() {
	const selectedId = useStore( ( s ) => s.selectedId );
	const tree = useStore( ( s ) => s.tree );
	const { removeNode, duplicateNode, moveBy, select, copyNode, pasteNode, copyStyle, pasteStyle } = useStore();
	const hasClip = useStore( ( s ) => s.hasClip );
	const hasStyle = useStore( ( s ) => s.hasStyle );
	const node = selectedId ? T.getNode( tree, selectedId ) : null;
	if ( ! node ) return <p className="hxb-empty">{ t( 'select_hint' ) }</p>;
	const off = isOff( node );
	const locked = off || ( node.type === 'widget' && !! ( widgetById[ node.widget ] || {} ).locked );
	const title = node.type === 'container' ? t( 'container' ) : ( widgetById[ node.widget ] || {} ).title || node.widget;
	const pos = T.siblingPos( tree, node.id ) || { index: 0, count: 1 };
	const owner = node.slot ? T.getNode( tree, T.locate( tree, node.id ).parentId ) : null;
	return (
		<div className="hxb-inspector">
			<div className="hxb-inspector__head">
				<strong title={ title }>{ node.type === 'container' ? <Ico name={ containerIcon( node ) } /> : <WidgetIcon id={ node.widget } /> }<span>{ title }</span></strong>
				<span className="hxb-inspector__actions">
					<button type="button" title={ t( 'move_up' ) + ' (Alt+↑)' } aria-label={ t( 'move_up' ) } onClick={ () => moveBy( node.id, -1 ) } disabled={ pos.index < 1 }><Ico name="arrow-up" size={ 15 } /></button>
					<button type="button" title={ t( 'move_down' ) + ' (Alt+↓)' } aria-label={ t( 'move_down' ) } onClick={ () => moveBy( node.id, 1 ) } disabled={ pos.index >= pos.count - 1 }><Ico name="arrow-down" size={ 15 } /></button>
					<button type="button" title={ t( 'copy' ) + ' (Ctrl+C)' } aria-label={ t( 'copy' ) } onClick={ () => copyNode( node.id ) } disabled={ locked }><Ico name="copy" size={ 15 } /></button>
					<button type="button" title={ t( 'paste' ) + ' (Ctrl+V)' } aria-label={ t( 'paste' ) } onClick={ pasteNode } disabled={ ! hasClip }><Ico name="clipboard-paste" size={ 15 } /></button>
					<button type="button" title={ t( 'copy_style' ) } aria-label={ t( 'copy_style' ) } onClick={ () => copyStyle( node.id ) } disabled={ off }><Ico name="paintbrush" size={ 15 } /></button>
					<button type="button" title={ t( 'paste_style' ) } aria-label={ t( 'paste_style' ) } onClick={ () => pasteStyle( node.id ) } disabled={ ! hasStyle || locked }><Ico name="paint-roller" size={ 15 } /></button>
					<button type="button" title={ t( 'duplicate' ) } aria-label={ t( 'duplicate' ) } onClick={ () => duplicateNode( node.id ) } disabled={ locked || !! owner }><Ico name="copy-plus" size={ 15 } /></button>
					<button type="button" title={ t( 'delete' ) } aria-label={ t( 'delete' ) } onClick={ () => removeNode( node.id ) }><Ico name="trash" size={ 15 } /></button>
				</span>
			</div>
			{ owner && (
				<div className="hxb-slotnote">
					<button type="button" className="hxb-btn-ghost hxb-btn-outline" onClick={ () => select( owner.id ) }><Ico name="arrow-left" size={ 14 } /> { ( widgetById[ owner.widget ] || {} ).title }</button>
					<p className="hxb-hint">{ t( 'slot_note' ) }</p>
				</div>
			) }
			{ node.type === 'container' ? <ContainerInspector node={ node } /> : <WidgetInspector node={ node } /> }
		</div>
	);
}
