import React, { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { cfg, t } from './config.js';
import { useStore } from './store.js';
import { boardSpot, compile, effective, globalCss } from './css.js';
import { NodeView } from './preview.jsx';
import * as T from './tree.js';

const BASE_CSS = `
html,body{margin:0;padding:0}
body{font:16px/1.6 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:var(--hxb-color-text,#1f2937);background:var(--hxb-color-bg,#fff)}
.hxb-stage{min-height:100vh}
[data-hxb-id]{cursor:pointer}
.hxb-stage.is-picking [data-hxb-id]{cursor:crosshair}
.hxb-conn__svg path,.hxb-conn__label{pointer-events:auto;cursor:pointer}
.hxb-c:empty{min-height:56px;outline:1px dashed #94a3b8;outline-offset:-1px}
.hxb-stage{position:relative}
.hxb-ed-ov{position:absolute;left:0;top:0;width:0;height:0;z-index:2147483000;pointer-events:none}
.hxb-ed-box{position:absolute;box-sizing:border-box;pointer-events:none;border:1px solid #60a5fa;background:rgba(96,165,250,.06)}
.hxb-ed-box.is-sel{border:2px solid #2563eb;background:rgba(37,99,235,.05)}
.hxb-ed-ico{position:absolute;top:0;width:calc(24px * var(--hxb-ed-k,1));height:calc(24px * var(--hxb-ed-k,1));margin:0;padding:0;display:flex;align-items:center;justify-content:center;border:0;cursor:pointer;pointer-events:auto;color:#fff;background:#2563eb;box-shadow:0 1px 3px rgba(0,0,0,.35)}
.hxb-ed-ico:hover{background:#1d4ed8}
.hxb-ed-ico svg{display:block;width:calc(14px * var(--hxb-ed-k,1));height:calc(14px * var(--hxb-ed-k,1))}
.hxb-ed-ico--r{right:0;border-radius:0 0 0 4px}
.hxb-ed-ico--l{left:0;border-radius:0 0 4px 0;background:#475569}
.hxb-ed-ico--l:hover{background:#334155}
.hxb-ed-ico--mv{font:700 calc(14px * var(--hxb-ed-k,1))/1 system-ui,sans-serif;border-radius:0!important;background:#64748b}
.hxb-ed-ico--mv:hover:not(:disabled){background:#334155}
.hxb-ed-ico--mv:disabled{opacity:.35;cursor:default}
.hxb-ed-box.is-out .hxb-ed-ico{top:calc(-24px * var(--hxb-ed-k,1));border-radius:4px 4px 0 0}
.hxb-ed-ico--size{top:auto;bottom:0;right:0;border-radius:4px 0 0 0;cursor:ew-resize;touch-action:none}
.hxb-stage.is-dragging *{cursor:move}
.hxb-stage.is-dragging{user-select:none;-webkit-user-select:none}
.hxb-ed-emptyw{padding:18px;text-align:center;color:#64748b;font:14px system-ui,sans-serif;border:1px dashed #94a3b8;min-height:56px;box-sizing:border-box}
.hxb-ed-ph{opacity:.45;font-style:italic}
.hxb-ed-empty-state{padding:80px 24px;text-align:center;color:#64748b;font:15px system-ui,sans-serif}
.hxb-ed-server,.hxb-ed-slot{display:contents}
`;

function buildSrcDoc() {
	const tc = cfg.themeCss || { links: [], inline: '' };
	const themeLinks = ( tc.links || [] ).map( ( u ) => '<link rel="stylesheet" href="' + u.replace( /"/g, '&quot;' ) + '">' ).join( '' );
	const themeInline = tc.inline ? '<style id="hxb-theme-inline">' + tc.inline.replace( /<\/style/gi, '' ) + '</style>' : '';
	const links = [ cfg.css.core, ...( cfg.css.widgets || [] ) ].map( ( u ) => '<link rel="stylesheet" href="' + u.replace( /"/g, '&quot;' ) + '">' ).join( '' );
	return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' + themeLinks + themeInline + links + '<style id="hxb-base">' + BASE_CSS + '</style>' + ( cfg.canvasJs || [] ).map( ( u ) => '<script defer src="' + u.replace( /"/g, '&quot;' ) + '"></script>' ).join( '' ) + '</head><body><div id="root"></div></body></html>';
}

export function deviceWidth( device ) {
	const { tablet, mobile } = cfg.breakpoints;
	if ( device === 'tablet' ) return Math.round( ( tablet + mobile ) / 2 );
	if ( device === 'mobile' ) return Math.min( 390, mobile );
	return null;
}


/** Bounding box of an element; elements with display:contents have none, so use their children. */
function rectOf( el ) {
	const view = el.ownerDocument.defaultView;
	if ( view.getComputedStyle( el ).display !== 'contents' ) {
		const r = el.getBoundingClientRect();
		return r.width || r.height ? { left: r.left, top: r.top, right: r.right, bottom: r.bottom } : null;
	}
	let u = null;
	for ( const ch of el.children ) {
		const r = rectOf( ch );
		if ( ! r ) continue;
		u = u ? { left: Math.min( u.left, r.left ), top: Math.min( u.top, r.top ), right: Math.max( u.right, r.right ), bottom: Math.max( u.bottom, r.bottom ) } : r;
	}
	return u;
}

/** The free board an element stands on, on the current device: { board, node, index } or null. */
function onBoard( tree, id, device ) {
	const loc = id && T.locate( tree, id );
	const board = loc && loc.parentId ? T.getNode( tree, loc.parentId ) : null;
	return board && board.type === 'container' && effective( board, device ).display === 'board' ? { board, node: board.children[ loc.index ], index: loc.index } : null;
}

/** Element with the styles of a node: the wrapper of a widget preview has no box of its own. */
const boxOf = ( stage, id ) => stage.querySelector( '.hxb-' + id );
const tenth = ( n ) => Math.round( n * 10 ) / 10;

/**
 * Dragging on a free board: moves the element that stands on the board (with everything inside it) or, by its
 * handle, changes its width. The page follows at once; the layout is changed when the pointer is released.
 */
function startDrag( e, stage, id, resize ) {
	const { tree, device, setProps, select } = useStore.getState();
	const at = onBoard( tree, id, device );
	const el = at && boxOf( stage, id );
	const area = at && boxOf( stage, at.board.id );
	if ( ! el || ! area || e.button ) return;
	const spot = boardSpot( effective( at.node, device ), at.index );
	const boardWidth = effective( at.board, device ).board_width ?? 1200;
	const { width, height } = area.getBoundingClientRect();
	const from = { x: e.clientX, y: e.clientY };
	const view = stage.ownerDocument.defaultView;
	const limit = ( key, n ) => Math.max( cfg.schema[ key ][ 1 ], Math.min( cfg.schema[ key ][ 2 ], tenth( n ) ) );
	let next = null;
	const move = ( ev ) => {
		const dx = ev.clientX - from.x;
		const dy = ev.clientY - from.y;
		if ( ! next && Math.hypot( dx, dy ) < 4 ) return;
		if ( ! next ) {
			stage.classList.add( 'is-dragging' );
			stage.setPointerCapture( e.pointerId );
		}
		if ( resize ) {
			next = { pos_w: limit( 'pos_w', spot.pos_w + ( dx / width ) * 100 ) };
			el.style.setProperty( 'width', ( next.pos_w * boardWidth ) / 100 + 'px', 'important' );
		} else {
			next = { pos_x: limit( 'pos_x', spot.pos_x + ( dx / width ) * 100 ), pos_y: limit( 'pos_y', spot.pos_y + ( dy / height ) * 100 ) };
			el.style.setProperty( 'left', next.pos_x + '%', 'important' );
			el.style.setProperty( 'top', next.pos_y + '%', 'important' );
		}
	};
	const end = ( ev ) => {
		[ 'pointermove', 'pointerup', 'pointercancel' ].forEach( ( n ) => view.removeEventListener( n, n === 'pointermove' ? move : end ) );
		if ( ! next ) return;
		stage.classList.remove( 'is-dragging' );
		// The click that follows a drag must not select what is under the pointer.
		const swallow = ( c ) => { c.stopPropagation(); c.preventDefault(); };
		view.addEventListener( 'click', swallow, { capture: true, once: true } );
		setTimeout( () => view.removeEventListener( 'click', swallow, true ), 0 );
		if ( ev.type === 'pointerup' ) {
			setProps( id, next );
			select( id );
		}
		[ 'left', 'top', 'width' ].forEach( ( p ) => el.style.removeProperty( p ) );
	};
	view.addEventListener( 'pointermove', move );
	view.addEventListener( 'pointerup', end );
	view.addEventListener( 'pointercancel', end );
}

const ICON_RESIZE = (
	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5M3 12h18" /></svg>
);
const ICON_PROPS = (
	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h12M20 18h0" /><circle cx="16" cy="6" r="2" /><circle cx="8" cy="12" r="2" /><circle cx="18" cy="18" r="2" /></svg>
);
const ICON_BOX = (
	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="2" strokeDasharray="3 2.5" /><rect x="8" y="8" width="8" height="8" rx="1" /></svg>
);

/** Hover / selection frames with the properties icons: right = this element, left = its container. */
function Overlay( { stageRef } ) {
	const tree = useStore( ( s ) => s.tree );
	const hoverId = useStore( ( s ) => s.hoverId );
	const selectedId = useStore( ( s ) => s.selectedId );
	const followTick = useStore( ( s ) => s.followTick );
	const device = useStore( ( s ) => s.device );
	const select = useStore( ( s ) => s.select );
	const moveBy = useStore( ( s ) => s.moveBy );
	const [ boxes, setBoxes ] = useState( [] );

	const measure = () => {
		const stage = stageRef.current;
		if ( ! stage ) return;
		const sr = stage.getBoundingClientRect();
		const out = [];
		[ selectedId, hoverId ].forEach( ( id, i ) => {
			if ( ! id || ( i === 1 && id === selectedId ) ) return;
			const el = stage.querySelector( '[data-hxb-id="' + id + '"]' );
			const r = el ? rectOf( el ) : null;
			const loc = T.locate( tree, id );
			if ( ! r || ! loc ) return;
			const node = T.getNode( tree, id );
			const pos = T.siblingPos( tree, id ) || { index: 0, count: 1 };
			out.push( {
				canUp: pos.index > 0, canDown: pos.index < pos.count - 1, many: pos.count > 1,
				id,
				sel: i === 0,
				parentId: loc.parentId,
				container: node && node.type === 'container',
				board: !! onBoard( tree, id, device ),
				left: Math.round( r.left - sr.left ),
				top: Math.round( r.top - sr.top ),
				width: Math.round( r.right - r.left ),
				height: Math.round( r.bottom - r.top ),
			} );
		} );
		setBoxes( ( prev ) => ( JSON.stringify( prev ) === JSON.stringify( out ) ? prev : out ) );
	};

	useLayoutEffect( measure, [ tree, hoverId, selectedId, device ] );

	// Selecting an element (e.g. from the layers list) or moving it scrolls the preview to it when it is out of view.
	useEffect( () => {
		const stage = stageRef.current;
		if ( ! selectedId || ! stage ) return;
		const el = stage.querySelector( '[data-hxb-id="' + selectedId + '"]' );
		if ( ! el ) return;
		const r = rectOf( el );
		const view = stage.ownerDocument.defaultView;
		if ( r && view && ( r.top < 0 || r.bottom > view.innerHeight ) ) {
			const target = ( el.style.display === 'contents' || ! el.getBoundingClientRect().height ) ? el.firstElementChild || el : el;
			target.scrollIntoView( { block: r.bottom - r.top > view.innerHeight ? 'start' : 'center', behavior: 'smooth' } );
		}
	}, [ selectedId, followTick ] );
	useEffect( () => {
		// Server previews and images change size after they load.
		const timer = setInterval( measure, 250 );
		const view = stageRef.current && stageRef.current.ownerDocument.defaultView;
		if ( view ) view.addEventListener( 'resize', measure );
		return () => {
			clearInterval( timer );
			if ( view ) view.removeEventListener( 'resize', measure );
		};
	}, [ tree, hoverId, selectedId, device ] );

	const stop = ( e ) => e.stopPropagation();
	return (
		<div className="hxb-ed-ov" aria-hidden="false">
			{ boxes.map( ( b ) => (
				<div
					key={ b.id + ( b.sel ? 's' : 'h' ) }
					className={ 'hxb-ed-box' + ( b.sel ? ' is-sel' : '' ) + ( b.height < 34 && b.top >= 26 ? ' is-out' : '' ) }
					style={ { left: b.left, top: b.top, width: b.width, height: b.height } }
				>
					{ b.parentId && (
						<button
							type="button"
							className="hxb-ed-ico hxb-ed-ico--l"
							title={ t( 'container_props' ) }
							aria-label={ t( 'container_props' ) }
							onMouseDown={ stop }
							onClick={ ( e ) => {
								e.stopPropagation();
								select( b.parentId );
							} }
						>
							{ ICON_BOX }
						</button>
					) }
					{ b.sel && b.board && (
						<button type="button" tabIndex={ -1 } className="hxb-ed-ico hxb-ed-ico--size" title={ t( 'board_resize' ) } aria-label={ t( 'board_resize' ) } onClick={ stop } onPointerDown={ ( e ) => { e.stopPropagation(); e.preventDefault(); startDrag( e.nativeEvent, stageRef.current, b.id, true ); } }>{ ICON_RESIZE }</button>
					) }
					{ b.sel && b.many && (
						<>
							<button type="button" disabled={ ! b.canUp } className="hxb-ed-ico hxb-ed-ico--r hxb-ed-ico--mv" style={ { right: 'calc(48px * var(--hxb-ed-k,1))' } } title={ t( 'move_up' ) + ' (Alt+↑)' } aria-label={ t( 'move_up' ) } onMouseDown={ stop } onClick={ ( e ) => { e.stopPropagation(); moveBy( b.id, -1 ); } }>↑</button>
							<button type="button" disabled={ ! b.canDown } className="hxb-ed-ico hxb-ed-ico--r hxb-ed-ico--mv" style={ { right: 'calc(24px * var(--hxb-ed-k,1))' } } title={ t( 'move_down' ) + ' (Alt+↓)' } aria-label={ t( 'move_down' ) } onMouseDown={ stop } onClick={ ( e ) => { e.stopPropagation(); moveBy( b.id, 1 ); } }>↓</button>
						</>
					) }
					<button
						type="button"
						className="hxb-ed-ico hxb-ed-ico--r"
						title={ b.container ? t( 'container_props' ) : t( 'element_props' ) }
						aria-label={ b.container ? t( 'container_props' ) : t( 'element_props' ) }
						onMouseDown={ stop }
						onClick={ ( e ) => {
							e.stopPropagation();
							select( b.id );
						} }
					>
						{ ICON_PROPS }
					</button>
				</div>
			) ) }
		</div>
	);
}

// CSS of extension effects (hover, section edges...) is generated by the server from the same tree.
function useExtCss( tree ) {
	const [ extCss, setExtCss ] = useState( '' );
	const enabled = !! ( cfg.extensions && cfg.extensions.css );
	useEffect( () => {
		if ( ! enabled ) return undefined;
		const ctrl = new AbortController();
		const timer = setTimeout( () => {
			fetch( cfg.restUrl + 'preview-css', {
				method: 'POST',
				credentials: 'same-origin',
				signal: ctrl.signal,
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify( { tree: { version: 2, root: tree } } ),
			} )
				.then( ( r ) => ( r.ok ? r.json() : null ) )
				.then( ( j ) => j && typeof j.css === 'string' && setExtCss( j.css ) )
				.catch( () => {} );
		}, 350 );
		return () => {
			clearTimeout( timer );
			ctrl.abort();
		};
	}, [ tree, enabled ] );
	return extCss;
}

function Stage() {
	const tree = useStore( ( s ) => s.tree );
	const select = useStore( ( s ) => s.select );
	const hover = useStore( ( s ) => s.hover );
	const tokensRev = useStore( ( s ) => s.tokensRev );
	const picking = useStore( ( s ) => !! s.picking );
	const stageRef = useRef( null );
	const css = useMemo( () => globalCss( cfg.tokens, cfg.containerWidth ) + '\n' + compile( tree, cfg.breakpoints, { editor: true } ), [ tree, tokensRev ] );
	const extCss = useExtCss( tree );
	const down = ( e ) => {
		if ( picking || e.target.closest( '.hxb-ed-ov' ) ) return;
		const { tree: now, device } = useStore.getState();
		// The innermost element under the pointer that stands on a free board.
		for ( let el = e.target.closest( '[data-hxb-id]' ); el; el = el.parentElement && el.parentElement.closest( '[data-hxb-id]' ) ) {
			if ( onBoard( now, el.dataset.hxbId, device ) ) {
				startDrag( e.nativeEvent, stageRef.current, el.dataset.hxbId, false );
				return;
			}
		}
	};
	return (
		<div className={ picking ? 'hxb-stage is-picking' : 'hxb-stage' } ref={ stageRef } onClick={ () => select( null ) } onMouseLeave={ () => hover( null ) } onPointerDown={ down } onDragStart={ ( e ) => e.preventDefault() }>
			<style>{ css }</style>
			{ extCss && <style>{ extCss }</style> }
			{ tree.length === 0 ? <div className="hxb-ed-empty-state">{ t( 'empty_tree' ) }</div> : tree.map( ( n ) => <NodeView key={ n.id } node={ n } /> ) }
			<Overlay stageRef={ stageRef } />
		</div>
	);
}

export function Canvas( { onFrameDoc } ) {
	const device = useStore( ( s ) => s.device );
	const ref = useRef( null );
	const [ doc, setDoc ] = useState( null );
	const srcDoc = useMemo( buildSrcDoc, [] );
	const width = deviceWidth( device );
	const wrapRef = useRef( null );
	const [ wrapW, setWrapW ] = useState( 0 );

	useEffect( () => {
		if ( doc && onFrameDoc ) onFrameDoc( doc );
	}, [ doc ] );

	useEffect( () => {
		const el = wrapRef.current;
		if ( ! el || typeof ResizeObserver === 'undefined' ) return undefined;
		const ro = new ResizeObserver( () => setWrapW( el.clientWidth ) );
		ro.observe( el );
		setWrapW( el.clientWidth );
		return () => ro.disconnect();
	}, [] );

	// The desktop view is never narrower than a real desktop: on a small screen it is rendered wider and scaled
	// down, so tablet/mobile rules (and widgets' own narrow-screen styles) do not leak into the desktop preview.
	const desktopMin = Math.max( 1200, ( parseInt( cfg.breakpoints.tablet, 10 ) || 1024 ) + 1 );
	const scale = ! width && wrapW && wrapW < desktopMin ? wrapW / desktopMin : 1;
	const sizer = scale < 1 ? { width: wrapW, height: '100%', position: 'relative', flex: 'none', overflow: 'hidden' } : { display: 'contents' };
	const frameStyle = scale < 1
		? { width: desktopMin, maxWidth: 'none', height: ( 100 / scale ) + '%', transform: 'scale(' + scale + ')', transformOrigin: '0 0', position: 'absolute', left: 0, top: 0, transition: 'none' }
		: { width: width ? width + 'px' : '100%' };

	// Keep the frame icons at their normal on-screen size when the desktop view is scaled down.
	useEffect( () => {
		if ( doc ) doc.documentElement.style.setProperty( '--hxb-ed-k', String( 1 / scale ) );
	}, [ doc, scale ] );

	return (
		<div className="hxb-canvas-wrap" ref={ wrapRef }>
			<div className="hxb-frame-sizer" style={ sizer }>
			<div className="hxb-frame" style={ frameStyle } data-device={ device } data-scale={ scale < 1 ? scale.toFixed( 3 ) : undefined }>
				<iframe
					ref={ ref }
					title="HexaBuilder canvas"
					srcDoc={ srcDoc }
					onLoad={ () => setDoc( ref.current.contentDocument ) }
				/>
				{ doc && createPortal( <Stage />, doc.getElementById( 'root' ) ) }
			</div>
			</div>
		</div>
	);
}
