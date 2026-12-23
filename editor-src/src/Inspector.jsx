import React from 'react';
import { cfg, t, widgetById, isOff } from './config.js';
import { useStore } from './store.js';
import { extSections } from './clip.js';
import * as T from './tree.js';
import { Field, TextInput, SelectInput, ValidatedInput, ColorInput, ImageControl, MediaUrlControl, GalleryControl, RepeaterControl, RichTextControl, MediaFileControl, IconControl, showIf } from './controls.jsx';

const SECTIONS = [
	[ 'section_layout', [ 'tag', 'display', 'direction', 'wrap', 'justify', 'align', 'gap', 'columns' ] ],
	[ 'section_size', [ 'max_width', 'padding', 'margin', 'margin_top', 'margin_bottom', 'min_height', 'grow', 'basis' ] ],
	[ 'section_look', [ 'text_color' ] ],
	[ 'section_bg', [ 'bg_color', 'bg_image', 'bg_size', 'bg_position', 'bg_repeat', 'bg_fixed', 'bg_grad_from', 'bg_grad_to', 'bg_grad_angle', 'overlay_color', 'overlay_opacity' ] ],
	[ 'section_typo', [ 'text_align', 'font_size', 'font_weight' ] ],
	[ 'section_border', [ 'border_width', 'border_style', 'border_color', 'radius', 'shadow', 'opacity' ] ],
	[ 'section_visibility', [ 'hide_desktop', 'hide_tablet', 'hide_mobile' ] ],
	[ 'section_attrs', [ 'css_class', 'html_id' ] ],
];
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

const own = ( node, device ) => ( device === 'desktop' ? node.props || {} : ( node.responsive || {} )[ device ] || {} );
const inherited = ( node, device ) => {
	const base = node.props || {};
	const tab = ( node.responsive || {} ).tablet || {};
	if ( device === 'tablet' ) return base;
	if ( device === 'mobile' ) return { ...base, ...tab };
	return {};
};

function PropControl( { node, name, device } ) {
	const setProp = useStore( ( s ) => s.setProp );
	const spec = cfg.schema[ name ];
	const o = own( node, device );
	const inh = inherited( node, device );
	const value = o[ name ];
	const overridden = value !== undefined;
	const effective = { ...inh, ...o };
	const placeholder = inh[ name ] !== undefined ? String( inh[ name ] ) : '';
	const commit = ( v ) => setProp( node.id, name, v );
	const type = spec[ 0 ];
	const label = t( 'p_' + name );
	const reset = () => setProp( node.id, name, undefined );

	let control;
	if ( type === 'enum' ) {
		control = (
			<SelectInput
				value={ value }
				options={ spec[ 1 ].map( ( v ) => [ v, t( 'o_' + v ) === 'o_' + v ? v : t( 'o_' + v ) ] ) }
				emptyLabel={ placeholder ? t( 'inherited' ) + ': ' + placeholder : '—' }
				onChange={ ( v ) => commit( v || undefined ) }
			/>
		);
	} else if ( type === 'bool' ) {
		control = (
			<SelectInput
				value={ value === undefined ? '' : String( value ) }
				options={ [ [ 'true', 'true' ], [ 'false', 'false' ] ] }
				emptyLabel={ placeholder ? t( 'inherited' ) + ': ' + placeholder : '—' }
				onChange={ ( v ) => commit( v === '' ? undefined : v === 'true' ) }
			/>
		);
	} else if ( type === 'int' ) {
		control = <ValidatedInput spec={ spec } value={ value } onCommit={ commit } placeholder={ placeholder } />;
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
	if ( ( name === 'direction' || name === 'wrap' ) && effective.display === 'grid' ) return null;
	if ( name === 'columns' && effective.display !== 'grid' ) return null;
	if ( NEEDS_IMAGE.includes( name ) && ! effective.bg_image ) return null;

	return <Field label={ label } overridden={ overridden } onReset={ reset }>{ control }</Field>;
}

function ContainerInspector( { node } ) {
	const device = useStore( ( s ) => s.device );
	return (
		<>
			{ device !== 'desktop' && <p className="hxb-device-note">{ t( 'editing_for' ) } <strong>{ t( device ) }</strong></p> }
			{ SECTIONS.map( ( [ title, names ] ) => {
				const shown = names.filter( ( n ) => ! ( DESKTOP_ONLY.includes( n ) && device !== 'desktop' ) );
				if ( ! shown.length ) return null;
				return (
					<section key={ title } className="hxb-section">
						<h4>{ t( title ) }</h4>
						{ shown.map( ( n ) => <PropControl key={ device + n } node={ node } name={ n } device={ device } /> ) }
					</section>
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
		<section className="hxb-section">
			<h4>{ s.section }</h4>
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
		</section>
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
			<section key={ sec.key } className="hxb-section">
				<h4>{ sec.title }</h4>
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
			</section>
		);
	} );
}

function AdvancedSections( { node } ) {
	const device = useStore( ( s ) => s.device );
	return (
		<>
			<h3 className="hxb-adv-title">{ t( 'advanced' ) }</h3>
			{ device !== 'desktop' && <p className="hxb-device-note">{ t( 'editing_for' ) } <strong>{ t( device ) }</strong></p> }
			{ WIDGET_SECTIONS.map( ( [ title, names ] ) => {
				const shown = names.filter( ( n ) => ! ( DESKTOP_ONLY.includes( n ) && device !== 'desktop' ) && ! skipFor( node, n ) );
				if ( ! shown.length ) return null;
				return (
					<section key={ title } className="hxb-section">
						<h4>{ t( title ) }</h4>
						{ shown.map( ( n ) => <PropControl key={ device + n } node={ node } name={ n } device={ device } /> ) }
					</section>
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
					case 'richtext':
						control = <RichTextControl value={ v } onChange={ set } />;
						break;
					case 'repeater':
						control = <RepeaterControl field={ f } value={ v } onChange={ set } parentData={ data } />;
						break;
					case 'image':
						control = <ImageControl value={ v } onChange={ set } library={ f.library } />;
						break;
					case 'gallery':
						control = <GalleryControl value={ v } onChange={ set } />;
						break;
					case 'url':
						control = <TextInput type="url" value={ v } placeholder="https://" onChange={ set } />;
						break;
					default:
						control = <TextInput value={ v } onChange={ set } />;
				}
				return (
					<Field key={ key } label={ f.type === 'checkbox' ? '' : f.label } hint={ undefined }>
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
	const { removeNode, duplicateNode, moveBy, copyNode, pasteNode, copyStyle, pasteStyle } = useStore();
	const hasClip = useStore( ( s ) => s.hasClip );
	const hasStyle = useStore( ( s ) => s.hasStyle );
	const node = selectedId ? T.getNode( tree, selectedId ) : null;
	if ( ! node ) return <p className="hxb-empty">{ t( 'select_hint' ) }</p>;
	const off = isOff( node );
	const locked = off || ( node.type === 'widget' && !! ( widgetById[ node.widget ] || {} ).locked );
	const title = node.type === 'container' ? t( 'container' ) : ( widgetById[ node.widget ] || {} ).title || node.widget;
	const pos = T.siblingPos( tree, node.id ) || { index: 0, count: 1 };
	return (
		<div className="hxb-inspector">
			<div className="hxb-inspector__head">
				<strong>{ title }</strong>
				<span className="hxb-inspector__actions">
					<button type="button" title={ t( 'move_up' ) + ' (Alt+↑)' } aria-label={ t( 'move_up' ) } onClick={ () => moveBy( node.id, -1 ) } disabled={ pos.index < 1 }>↑</button>
					<button type="button" title={ t( 'move_down' ) + ' (Alt+↓)' } aria-label={ t( 'move_down' ) } onClick={ () => moveBy( node.id, 1 ) } disabled={ pos.index >= pos.count - 1 }>↓</button>
					<button type="button" title={ t( 'copy' ) + ' (Ctrl+C)' } aria-label={ t( 'copy' ) } onClick={ () => copyNode( node.id ) } disabled={ locked }>⎘</button>
					<button type="button" title={ t( 'paste' ) + ' (Ctrl+V)' } aria-label={ t( 'paste' ) } onClick={ pasteNode } disabled={ ! hasClip }>📋</button>
					<button type="button" title={ t( 'copy_style' ) } aria-label={ t( 'copy_style' ) } onClick={ () => copyStyle( node.id ) } disabled={ off }>🖌</button>
					<button type="button" title={ t( 'paste_style' ) } aria-label={ t( 'paste_style' ) } onClick={ () => pasteStyle( node.id ) } disabled={ ! hasStyle || locked }>🎨</button>
					<button type="button" title={ t( 'duplicate' ) } aria-label={ t( 'duplicate' ) } onClick={ () => duplicateNode( node.id ) } disabled={ locked }>⧉</button>
					<button type="button" title={ t( 'delete' ) } aria-label={ t( 'delete' ) } onClick={ () => removeNode( node.id ) }>✕</button>
				</span>
			</div>
			{ node.type === 'container' ? <ContainerInspector node={ node } /> : <WidgetInspector node={ node } /> }
		</div>
	);
}
