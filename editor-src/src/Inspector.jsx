import React from 'react';
import { cfg, t, widgetById } from './config.js';
import { useStore } from './store.js';
import * as T from './tree.js';
import { Field, TextInput, SelectInput, ValidatedInput, ColorInput, ImageControl, MediaUrlControl, GalleryControl, RepeaterControl, RichTextControl, showIf } from './controls.jsx';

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
		</>
	);
}

function WidgetInspector( { node } ) {
	const setData = useStore( ( s ) => s.setData );
	const w = widgetById[ node.widget ];
	if ( ! w ) return null;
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
	const { removeNode, duplicateNode, moveBy, copyNode, pasteNode } = useStore();
	const hasClip = useStore( ( s ) => s.hasClip );
	const node = selectedId ? T.getNode( tree, selectedId ) : null;
	if ( ! node ) return <p className="hxb-empty">{ t( 'select_hint' ) }</p>;
	const locked = node.type === 'widget' && !! ( widgetById[ node.widget ] || {} ).locked;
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
					<button type="button" title={ t( 'duplicate' ) } aria-label={ t( 'duplicate' ) } onClick={ () => duplicateNode( node.id ) } disabled={ locked }>⧉</button>
					<button type="button" title={ t( 'delete' ) } aria-label={ t( 'delete' ) } onClick={ () => removeNode( node.id ) }>✕</button>
				</span>
			</div>
			{ node.type === 'container' ? <ContainerInspector node={ node } /> : <WidgetInspector node={ node } /> }
		</div>
	);
}
