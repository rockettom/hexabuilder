import React, { useEffect, useState } from 'react';
import { cfg, t, tokenLabel } from './config.js';
import { useStore } from './store.js';
import { isColor, isLength } from './css.js';

const themeNames = new Set( cfg.themeTokens || [] );

/** Global design tokens: editable by administrators, theme colours are shown read-only. */
export function StylePanel() {
	const saving = useStore( ( s ) => s.savingTokens );
	const saveTokens = useStore( ( s ) => s.saveTokens );
	const tokensRev = useStore( ( s ) => s.tokensRev );
	const own = Object.entries( cfg.tokens || {} ).filter( ( [ n ] ) => ! themeNames.has( n ) );
	const [ draft, setDraft ] = useState( () => Object.fromEntries( own ) );
	const [ msg, setMsg ] = useState( null );
	const canManage = !! cfg.canManage;

	useEffect( () => {
		setDraft( Object.fromEntries( Object.entries( cfg.tokens || {} ).filter( ( [ n ] ) => ! themeNames.has( n ) ) ) );
	}, [ tokensRev ] );

	const isColorToken = ( n ) => n.startsWith( 'color-' );
	const valid = ( n, v ) => ( isColorToken( n ) ? isColor( v ) : isLength( v ) );
	const changed = own.some( ( [ n, v ] ) => draft[ n ] !== v );
	const invalid = Object.entries( draft ).some( ( [ n, v ] ) => ! valid( n, v ) );

	const onSave = async () => {
		const res = await saveTokens( draft );
		if ( res ) setMsg( res.rejected.length ? t( 'style_rejected' ) + ' ' + res.rejected.map( tokenLabel ).join( ', ' ) : t( 'style_saved' ) );
	};

	const group = ( title, items ) =>
		items.length > 0 && (
			<section className="hxb-section">
				<h4>{ title }</h4>
				{ items.map( ( [ n ] ) => (
					<div className="hxb-field" key={ n }>
						<div className="hxb-field__head"><label title={ 'token:' + n }>{ tokenLabel( n ) }</label></div>
						<div className="hxb-tokrow">
							{ isColorToken( n ) && isColor( draft[ n ] || '' ) && /^#([0-9a-f]{6})$/i.test( draft[ n ] ) && (
								<input type="color" value={ draft[ n ] } disabled={ ! canManage } onChange={ ( e ) => setDraft( { ...draft, [ n ]: e.target.value } ) } aria-label={ tokenLabel( n ) } />
							) }
							<input
								type="text"
								aria-label={ tokenLabel( n ) }
								value={ draft[ n ] ?? '' }
								disabled={ ! canManage }
								className={ valid( n, draft[ n ] ?? '' ) ? '' : 'is-invalid' }
								onChange={ ( e ) => setDraft( { ...draft, [ n ]: e.target.value } ) }
							/>
						</div>
					</div>
				) ) }
			</section>
		);

	return (
		<div className="hxb-style">
			<p className="hxb-device-note">{ t( 'style_note' ) }</p>
			{ group( t( 'style_colors' ), own.filter( ( [ n ] ) => isColorToken( n ) ) ) }
			{ group( t( 'style_spacing' ), own.filter( ( [ n ] ) => ! isColorToken( n ) ) ) }
			{ themeNames.size > 0 && (
				<section className="hxb-section">
					<h4>{ t( 'style_theme' ) }</h4>
					<div className="hxb-swatches">
						{ [ ...themeNames ].map( ( n ) => (
							<span key={ n } className="hxb-swatch" title={ n + ' ' + cfg.tokens[ n ] } style={ { background: cfg.tokens[ n ] } } />
						) ) }
					</div>
				</section>
			) }
			{ canManage ? (
				<div className="hxb-style__foot">
					<button type="button" className="hxb-btn-primary" onClick={ onSave } disabled={ saving || ! changed || invalid }>{ t( 'style_save' ) }</button>
					{ msg && <p className="hxb-style__msg" role="status">{ msg }</p> }
				</div>
			) : (
				<p className="hxb-empty">{ t( 'style_readonly' ) }</p>
			) }
		</div>
	);
}
