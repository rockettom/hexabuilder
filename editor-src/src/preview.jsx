import React, { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { cfg, t, cx, widgetById } from './config.js';
import { sanitizeHtml, autop } from './sanitize.js';
import { useStore } from './store.js';
import { IconSvg, useLucide } from './controls.jsx';

const serverCache = new Map();

/** Props shared by every rendered node: selection + hover + data-id. */
function useCommon( id ) {
	const select = useStore( ( s ) => s.select );
	const hover = useStore( ( s ) => s.hover );
	const sel = useStore( ( s ) => s.selectedId === id );
	const hov = useStore( ( s ) => s.hoverId === id );
	return {
		sel,
		hov,
		props: {
			'data-hxb-id': id,
			onClick: ( e ) => {
				e.stopPropagation();
				select( id );
			},
			onMouseOver: ( e ) => {
				e.stopPropagation();
				hover( id );
			},
		},
	};
}

// Hover / selection outlines are drawn by the overlay in Canvas.jsx, not by classes on the elements.
const edClass = () => '';
const align = ( a ) => ( a === 'center' || a === 'right' ? 'hxb-align-' + a : '' );

function Heading( { node, c } ) {
	const d = node.data || {};
	const Tag = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ].includes( d.tag ) ? d.tag : 'h2';
	return (
		<Tag className={ cx( 'hxb-w', 'hxb-heading', align( d.align ), 'hxb-' + node.id, ( node.props || {} ).css_class, edClass( c ) ) } { ...c.props }>
			{ d.text || <span className="hxb-ed-ph">{ widgetById[ node.widget ].title }</span> }
		</Tag>
	);
}

function Text( { node, c } ) {
	const d = node.data || {};
	const cls = cx( 'hxb-w', 'hxb-text', align( d.align ), 'hxb-' + node.id, ( node.props || {} ).css_class, edClass( c ) );
	if ( ! ( d.content || '' ).trim() ) {
		return <div className={ cls } { ...c.props }><span className="hxb-ed-ph">{ widgetById[ node.widget ].title }</span></div>;
	}
	return <div className={ cls } { ...c.props } dangerouslySetInnerHTML={ { __html: autop( sanitizeHtml( d.content ) ) } } />;
}

function Button( { node, c } ) {
	const d = node.data || {};
	const style = [ 'primary', 'secondary', 'outline', 'theme' ].includes( d.style ) ? d.style : 'primary';
	const size = [ 's', 'm', 'l' ].includes( d.size ) ? d.size : 'm';
	useLucide( String( d.icon || '' ).startsWith( 'lucide:' ) );
	const icon = d.icon ? <IconSvg name={ d.icon } className="hxb-btn__icon" /> : null;
	const label = d.text || widgetById[ node.widget ].title;
	return (
		<a
			className={ cx( 'hxb-w', 'hxb-btn', 'hxb-btn--' + style, 'hxb-btn--' + size, style === 'theme' ? 'wp-element-button button' : '', icon && 'hxb-btn--icon', 'hxb-' + node.id, ( node.props || {} ).css_class, edClass( c ) ) }
			href="#"
			{ ...c.props }
			onClick={ ( e ) => {
				e.preventDefault();
				c.props.onClick( e );
			} }
		>
			{ icon ? <>{ d.icon_pos !== 'after' && icon }<span>{ label }</span>{ d.icon_pos === 'after' && icon }</> : label }
		</a>
	);
}

function serverExt( node ) {
	const keys = ( cfg.extensions && cfg.extensions.renderKeys ) || [];
	const out = {};
	keys.forEach( ( k ) => {
		if ( node[ k ] ) out[ k ] = node[ k ];
	} );
	return Object.keys( out ).length ? out : null;
}

/** Server-rendered preview (REST), used for dynamic / complex widgets. */
function ServerPreview( { node, c } ) {
	const ext = serverExt( node );
	const key = JSON.stringify( [ node.widget, node.data, node.id, ( node.props || {} ).css_class, ext ] );
	const [ html, setHtml ] = useState( serverCache.get( key ) ?? null );
	// Places for the elements kept inside the widget (e.g. in a tab): the server marks them, the editor fills them.
	const box = useRef( null );
	const [ places, setPlaces ] = useState( {} );
	const inside = node.children || [];
	useLayoutEffect( () => {
		const found = {};
		if ( inside.length && box.current ) box.current.querySelectorAll( '[data-hxb-slot]' ).forEach( ( el ) => { found[ el.dataset.hxbSlot ] = el; } );
		setPlaces( found );
	}, [ html, inside.length ] );

	useEffect( () => {
		if ( serverCache.has( key ) ) {
			setHtml( serverCache.get( key ) );
			return undefined;
		}
		const ac = new AbortController();
		const timer = setTimeout( async () => {
			try {
				const res = await fetch( cfg.restUrl + 'render', {
					method: 'POST',
					credentials: 'same-origin',
					signal: ac.signal,
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify( { widget: node.widget, data: node.data, id: node.id, post_id: cfg.postId, css_class: ( node.props || {} ).css_class || '', ...( ext ? { ext } : {} ) } ),
				} );
				const json = await res.json();
				serverCache.set( key, json.html || '' );
				setHtml( json.html || '' );
			} catch ( e ) {
				/* aborted or failed: keep the placeholder */
			}
		}, 300 );
		return () => {
			clearTimeout( timer );
			ac.abort();
		};
	}, [ key ] );

	return (
		<div className="hxb-ed-server" { ...c.props }>
			{ html === null ? <span className="hxb-ed-ph">{ t( 'server_preview' ) }</span> : html === '' ? <div className="hxb-ed-emptyw">{ widgetById[ node.widget ].title }</div> : <div ref={ box } style={ { display: 'contents' } } dangerouslySetInnerHTML={ { __html: html } } /> }
			{ inside.map( ( ch ) => places[ ch.slot ] && createPortal( <NodeView node={ ch } />, places[ ch.slot ], ch.id ) ) }
		</div>
	);
}

const CLIENT = { 'hxb/heading': Heading, 'hxb/text': Text, 'hxb/button': Button };

export function WidgetView( { node } ) {
	const c = useCommon( node.id );
	const w = widgetById[ node.widget ];
	if ( ! w ) return <div className="hxb-ed-server" { ...c.props }><div className="hxb-ed-emptyw">{ t( 'widget_off' ) }: { node.name || node.widget }</div></div>;
	const Comp = w.preview === 'client' ? CLIENT[ node.widget ] : null;
	// Extension data that changes the widget's content (e.g. dynamic fields) is previewed by the server.
	return Comp && ! serverExt( node ) ? <Comp node={ node } c={ c } /> : <ServerPreview node={ node } c={ c } />;
}

export function ContainerView( { node } ) {
	const c = useCommon( node.id );
	const tags = cfg.schema.tag[ 1 ];
	const Tag = tags.includes( ( node.props || {} ).tag ) ? node.props.tag : 'div';
	return (
		<Tag className={ cx( 'hxb-c', 'hxb-' + node.id, ( node.props || {} ).css_class, edClass( c ) ) } { ...c.props }>
			{ ( node.children || [] ).map( ( ch ) => <NodeView key={ ch.id } node={ ch } /> ) }
		</Tag>
	);
}

export function NodeView( { node } ) {
	return node.type === 'container' ? <ContainerView node={ node } /> : <WidgetView node={ node } />;
}
