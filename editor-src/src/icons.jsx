import React from 'react';
import { widgetById } from './config.js';
import { UI_ICONS } from './ui-icons.js';

function Svg( { inner, size, className } ) {
	if ( ! inner ) return null;
	return (
		<svg className={ className } viewBox="0 0 24 24" width={ size } height={ size } fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false" dangerouslySetInnerHTML={ { __html: inner } } />
	);
}

/** One of the editor's own icons (compiled into editor.js). */
export const Ico = ( { name, size = 16, className } ) => <Svg inner={ UI_ICONS[ name ] } size={ size } className={ className } />;

/** Icon of a widget type, sent by PHP with the widget list. */
export const WidgetIcon = ( { id, size = 16, className } ) => <Svg inner={ ( widgetById[ id ] || {} ).icon || UI_ICONS[ 'square-dashed' ] } size={ size } className={ className } />;

export const LAYOUT_ICONS = { honeycomb: 'hexagon', cards: 'align-vertical-justify-start', board: 'move', stairs: 'trending-down', newspaper: 'newspaper', corkboard: 'pin' };

/** Icon of a container: shows how its content is laid out. */
export function containerIcon( node ) {
	const p = node.props || {};
	if ( LAYOUT_ICONS[ p.display ] ) return LAYOUT_ICONS[ p.display ];
	if ( p.display === 'grid' ) return 'grid-3x2';
	return String( p.direction || '' ).startsWith( 'row' ) ? 'columns-2' : 'square-dashed';
}
