import React, { useCallback, useEffect } from 'react';
import { cfg, t, cx } from './config.js';
import { Ico } from './icons.jsx';
import { useStore } from './store.js';
import { Canvas } from './Canvas.jsx';
import { Layers } from './Layers.jsx';
import { AddPanel } from './AddPanel.jsx';
import { LibraryPanel } from './LibraryPanel.jsx';
import { Inspector } from './Inspector.jsx';
import { TokenLists } from './controls.jsx';
import { StylePanel } from './StylePanel.jsx';

const DEVICES = [ [ 'desktop', 'monitor' ], [ 'tablet', 'tablet' ], [ 'mobile', 'smartphone' ] ];

function HistoryButton() {
	const [ open, setOpen ] = React.useState( false );
	const past = useStore( ( s ) => s.past );
	const pastL = useStore( ( s ) => s.pastL );
	const curL = useStore( ( s ) => s.curL );
	const futureL = useStore( ( s ) => s.futureL );
	const jumpTo = useStore( ( s ) => s.jumpTo );
	const labels = [ ...pastL, curL, ...futureL ];
	const current = past.length;
	return (
		<span className="hxb-hist">
			<button type="button" className="hxb-btn-ghost" aria-expanded={ open } title={ t( 'history_changes' ) } aria-label={ t( 'history_changes' ) } onClick={ () => setOpen( ! open ) }><Ico name="clock-arrow-left" /></button>
			{ open && (
				<div className="hxb-hist__panel" role="dialog" aria-label={ t( 'history_changes' ) }>
					<div className="hxb-hist__head"><strong>{ t( 'history_changes' ) }</strong><button type="button" aria-label={ t( 'dismiss' ) } onClick={ () => setOpen( false ) }><Ico name="x" /></button></div>
					<ol className="hxb-hist__list">
						{ labels.map( ( label, i ) => (
							<li key={ i } className={ cx( i === current && 'is-current', i > current && 'is-future' ) }>
								<button type="button" onClick={ () => jumpTo( i ) } aria-current={ i === current ? 'step' : undefined }>
									<span className="hxb-hist__n">{ i }</span> { label }
								</button>
							</li>
						) ).reverse() }
					</ol>
					<p className="hxb-hist__note">{ t( 'history_hint' ) }</p>
				</div>
			) }
		</span>
	);
}

function TopBar() {
	const { undo, redo, save, setDevice, setTemplate } = useStore();
	const device = useStore( ( s ) => s.device );
	const canUndo = useStore( ( s ) => s.past.length > 0 );
	const canRedo = useStore( ( s ) => s.future.length > 0 );
	const dirty = useStore( ( s ) => s.dirty );
	const saving = useStore( ( s ) => s.saving );
	const template = useStore( ( s ) => s.template );
	const restoreOriginal = useStore( ( s ) => s.restoreOriginal );
	const exportJson = useStore( ( s ) => s.exportJson );
	const importJson = useStore( ( s ) => s.importJson );
	const selectedId = useStore( ( s ) => s.selectedId );
	const title = useStore( ( s ) => s.title );
	const status = useStore( ( s ) => s.status );
	const viewUrl = useStore( ( s ) => s.viewUrl );
	const published = [ 'publish', 'private', 'future' ].includes( status );

	// "View page": unsaved changes are saved first, otherwise the page would show the old version (or a 404 for a new page).
	const view = async ( e ) => {
		if ( ! dirty ) return;
		e.preventDefault();
		const win = window.open( '', '_blank' );
		const ok = await useStore.getState().save();
		const url = useStore.getState().viewUrl;
		if ( ok && win ) win.location.href = url;
		else if ( win ) win.close();
	};

	const leave = ( e ) => {
		if ( dirty && ! window.confirm( t( 'confirm_leave' ) ) ) e.preventDefault();
	};

	// The "More" menu closes with a click outside it (also in the canvas, which is a separate document) or with Escape.
	const more = React.useRef( null );
	useEffect( () => {
		const close = ( e ) => {
			const el = more.current;
			if ( el && el.open && ( e.type !== 'keydown' || e.key === 'Escape' ) && ! ( e.type === 'mousedown' && el.contains( e.target ) ) ) el.open = false;
		};
		document.addEventListener( 'mousedown', close );
		document.addEventListener( 'keydown', close );
		window.addEventListener( 'blur', close );
		return () => {
			document.removeEventListener( 'mousedown', close );
			document.removeEventListener( 'keydown', close );
			window.removeEventListener( 'blur', close );
		};
	}, [] );

	return (
		<header className="hxb-top">
			<div className="hxb-top__left">
				<a className="hxb-btn-ghost" href={ cfg.exitUrl } onClick={ leave }><Ico name="arrow-left" size={ 15 } /> { t( 'exit' ) }</a>
				<input
					type="text"
					className="hxb-top__title"
					value={ title }
					placeholder={ t( 'add_title' ) }
					aria-label={ t( 'page_title' ) }
					onChange={ ( e ) => useStore.getState().setTitle( e.target.value ) }
				/>
				{ ! published && <span className="hxb-badge">{ t( 'draft' ) }</span> }
			</div>
			<div className="hxb-top__center" role="group" aria-label={ t( 'devices' ) }>
				{ DEVICES.map( ( [ d, icon ] ) => (
					<button
						key={ d }
						type="button"
						className={ cx( 'hxb-device', device === d && 'is-active' ) }
						title={ t( d ) }
						aria-label={ t( d ) }
						aria-pressed={ device === d }
						onClick={ () => setDevice( d ) }
					>
						<Ico name={ icon } size={ 18 } />
					</button>
				) ) }
			</div>
			<div className="hxb-top__right">
				<HistoryButton />
				<button type="button" className="hxb-btn-ghost" onClick={ undo } disabled={ ! canUndo } title={ t( 'undo' ) + ' (Ctrl+Z)' } aria-label={ t( 'undo' ) }><Ico name="undo-2" /></button>
				<button type="button" className="hxb-btn-ghost" onClick={ redo } disabled={ ! canRedo } title={ t( 'redo' ) + ' (Ctrl+Shift+Z)' } aria-label={ t( 'redo' ) }><Ico name="redo-2" /></button>
				<details className="hxb-more" ref={ more }>
					<summary className="hxb-btn-ghost">{ t( 'more' ) } <Ico name="chevron-down" size={ 14 } /></summary>
					<div className="hxb-more__menu">
						<label className="hxb-more__tpl"><span>{ t( 'template' ) }</span>
							<select value={ template } onChange={ ( e ) => setTemplate( e.target.value ) }>
								<option value="default">{ t( 'tpl_default' ) }</option>
								<option value="wide">{ t( 'tpl_wide' ) }</option>
								<option value="canvas">{ t( 'tpl_canvas' ) }</option>
							</select>
						</label>
						<button type="button" onClick={ () => exportJson( false ) }>{ t( 'export_page' ) }</button>
						<button type="button" onClick={ () => exportJson( true ) } disabled={ ! selectedId }>{ t( 'export_selection' ) }</button>
						<label className="hxb-more__file">
							{ t( 'import_json' ) }
							<input type="file" accept=".json,application/json" onChange={ ( e ) => {
								const file = e.target.files && e.target.files[ 0 ];
								e.target.value = '';
								if ( ! file || file.size > 2000000 ) return;
								file.text().then( ( txt ) => importJson( txt ) );
							} } />
						</label>
						{ ( Array.isArray( cfg.menu ) ? cfg.menu : [] ).map( ( item ) => (
							<button key={ item.event } type="button" onClick={ ( e ) => {
								e.currentTarget.closest( 'details' ).open = false;
								document.dispatchEvent( new CustomEvent( item.event ) );
							} }>{ item.label }</button>
						) ) }
						{ cfg.historyUrl && <a href={ cfg.historyUrl } target="_blank" rel="noopener noreferrer">{ t( 'history' ) } <Ico name="arrow-up-right" size={ 14 } /></a> }
						{ cfg.hasBackup && <button type="button" onClick={ restoreOriginal }>{ t( 'restore_orig' ) }</button> }
					</div>
				</details>
				<a className="hxb-btn-ghost" href={ viewUrl } target="_blank" rel="noopener noreferrer" onClick={ view }>{ published ? t( 'view' ) : t( 'preview' ) } <Ico name="arrow-up-right" size={ 14 } /></a>
				<span className="hxb-status" aria-live="polite">{ saving ? t( 'saving' ) : dirty ? t( 'unsaved' ) : t( 'saved' ) }</span>
				{ published ? (
					<button type="button" className="hxb-btn-primary" onClick={ () => save() } disabled={ saving || ! dirty }>{ t( 'save' ) }</button>
				) : (
					<>
						<button type="button" className="hxb-btn-ghost hxb-btn-outline" onClick={ () => save() } disabled={ saving || ! dirty }>{ t( 'save_draft' ) }</button>
						{ cfg.canPublish && (
							<button type="button" className="hxb-btn-primary" onClick={ () => save( true ) } disabled={ saving }>{ t( 'publish' ) }</button>
						) }
					</>
				) }
			</div>
		</header>
	);
}

function Toasts() {
	const error = useStore( ( s ) => s.error );
	const warnings = useStore( ( s ) => s.warnings );
	const { dismissError, dismissWarnings } = useStore();
	return (
		<div className="hxb-toasts">
			{ error && (
				<div className="hxb-toast is-error" role="alert">
					<span>{ t( 'save_failed' ) } { error }</span>
					<button type="button" onClick={ dismissError }>{ t( 'dismiss' ) }</button>
				</div>
			) }
			{ warnings.length > 0 && (
				<div className="hxb-toast is-warn">
					<div>
						<strong>{ t( 'warnings' ) }</strong>
						<ul>{ warnings.slice( 0, 5 ).map( ( w, i ) => <li key={ i }>{ w }</li> ) }</ul>
					</div>
					<button type="button" onClick={ dismissWarnings }>{ t( 'dismiss' ) }</button>
				</div>
			) }
		</div>
	);
}

/** The editor needs room for two panels: on a phone it says so, and still lets the user in. */
function NarrowNote() {
	const [ open, setOpen ] = React.useState( () => window.matchMedia( '(max-width: 820px)' ).matches );
	if ( ! open ) return null;
	return (
		<div className="hxb-narrow" role="dialog" aria-modal="true" aria-labelledby="hxb-narrow-t">
			<div>
				<h2 id="hxb-narrow-t">{ t( 'narrow_title' ) }</h2>
				<p>{ t( 'narrow_text' ) }</p>
				<a className="hxb-btn-primary" href={ cfg.exitUrl }>{ t( 'exit' ) }</a>
				<button type="button" className="hxb-btn-ghost hxb-btn-outline" onClick={ () => setOpen( false ) }>{ t( 'narrow_go' ) }</button>
			</div>
		</div>
	);
}

export function App() {
	const tab = useStore( ( s ) => s.leftTab );
	const setLeftTab = useStore( ( s ) => s.setLeftTab );
	const dirty = useStore( ( s ) => s.dirty );

	// Keyboard shortcuts: attached to the main document and to the canvas iframe.
	const onKey = useCallback( ( e ) => {
		const el = e.target;
		const typing = el && ( el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT' || el.isContentEditable );
		const mod = e.ctrlKey || e.metaKey;
		const s = useStore.getState();
		if ( mod && e.key.toLowerCase() === 's' ) {
			e.preventDefault();
			s.save();
		} else if ( mod && ! typing && e.key.toLowerCase() === 'z' ) {
			e.preventDefault();
			e.shiftKey ? s.redo() : s.undo();
		} else if ( mod && ! typing && e.key.toLowerCase() === 'y' ) {
			e.preventDefault();
			s.redo();
		} else if ( mod && ! typing && e.key.toLowerCase() === 'd' && s.selectedId ) {
			e.preventDefault();
			s.duplicateNode( s.selectedId );
		} else if ( mod && ! typing && e.key.toLowerCase() === 'c' && s.selectedId ) {
			e.preventDefault();
			s.copyNode( s.selectedId );
		} else if ( mod && ! typing && e.key.toLowerCase() === 'x' && s.selectedId ) {
			e.preventDefault();
			s.cutNode( s.selectedId );
		} else if ( mod && ! typing && e.key.toLowerCase() === 'v' && s.hasClip ) {
			e.preventDefault();
			s.pasteNode();
		} else if ( ! typing && ( e.key === 'Delete' || e.key === 'Backspace' ) && s.selectedId ) {
			e.preventDefault();
			s.removeNode( s.selectedId );
		} else if ( e.altKey && ! mod && ! typing && ( e.key === 'ArrowUp' || e.key === 'ArrowDown' ) && s.selectedId ) {
			e.preventDefault();
			s.moveBy( s.selectedId, e.key === 'ArrowUp' ? -1 : 1 );
		} else if ( e.key === 'Escape' && s.picking ) {
			s.pick( null );
		} else if ( ! typing && e.key === 'Escape' ) {
			s.select( null );
		}
	}, [] );

	useEffect( () => {
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ onKey ] );

	useEffect( () => {
		const warn = ( e ) => {
			if ( useStore.getState().dirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [] );

	// Keep the edit lock alive.
	useEffect( () => {
		const ping = () =>
			fetch( cfg.restUrl + 'lock/' + cfg.postId, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': cfg.nonce },
			} ).catch( () => {} );
		const id = setInterval( ping, 60000 );
		return () => clearInterval( id );
	}, [] );

	const frameDoc = useCallback( ( doc ) => {
		doc.addEventListener( 'keydown', onKey );
		// Links inside the preview (e.g. server-rendered widgets) must never navigate the canvas.
		doc.addEventListener(
			'click',
			( e ) => {
				if ( e.target && e.target.closest && e.target.closest( 'a' ) ) e.preventDefault();
			},
			true
		);
	}, [ onKey ] );

	const importOpen = useStore( ( s ) => s.importOpen );
	const importing = useStore( ( s ) => s.importing );
	const { importContent, dismissImport } = useStore.getState();

	return (
		<div className="hxb-app" data-dirty={ dirty }>
			<TokenLists />
			<TopBar />
			<aside className="hxb-left" aria-label={ t( 'layers' ) }>
				<div className="hxb-tabs" role="tablist">
					{ [ [ 'layers', t( 'layers' ) ], [ 'add', t( 'add' ) ], ...( cfg.extensions && cfg.extensions.library ? [ [ 'library', cfg.extensions.library.strings.tab ] ] : [] ), [ 'style', t( 'tab_style' ) ] ].map( ( [ k, l ] ) => (
						<button key={ k } role="tab" aria-selected={ tab === k } type="button" className={ cx( 'hxb-tab', tab === k && 'is-active' ) } onClick={ () => setLeftTab( k ) }>{ l }</button>
					) ) }
				</div>
				<div className="hxb-left__body">{ tab === 'layers' ? <Layers /> : tab === 'add' ? <AddPanel /> : tab === 'library' && cfg.extensions && cfg.extensions.library ? <LibraryPanel /> : <StylePanel /> }</div>
			</aside>
			<main className="hxb-center">
				{ [ 'grace', 'expired' ].includes( cfg.license && cfg.license.state ) && (
					<div className={ cx( 'hxb-lic', 'is-' + cfg.license.state ) } role="status">
						{ t( { grace: 'lic_grace', expired: 'lic_expired' }[ cfg.license.state ] ) }
						{ cfg.license.account_url && (
							<> <a href={ cfg.license.account_url } target="_blank" rel="noopener noreferrer">{ t( 'lic_manage' ) }</a></>
						) }
					</div>
				) }
				{ importOpen && (
					<div className="hxb-import" role="region" aria-label={ t( 'import_title' ) }>
						<div>
							<strong>{ t( 'import_title' ) }</strong>
							<span>{ t( 'import_note' ) }</span>
						</div>
						<div className="hxb-import__btns">
							<button type="button" className="hxb-btn-primary" onClick={ importContent } disabled={ importing }>{ importing ? t( 'importing' ) : t( 'import_btn' ) }</button>
							<button type="button" className="hxb-btn-ghost" onClick={ dismissImport } disabled={ importing }>{ t( 'start_empty' ) }</button>
						</div>
					</div>
				) }
				<Canvas onFrameDoc={ frameDoc } />
			</main>
			<aside className="hxb-right" aria-label={ t( 'properties' ) }>
				<div className="hxb-tabs"><span className="hxb-tab is-active">{ t( 'properties' ) }</span></div>
				<div className="hxb-right__body"><Inspector /></div>
			</aside>
			<Toasts />
			<NarrowNote />
		</div>
	);
}
