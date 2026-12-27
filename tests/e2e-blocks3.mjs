// Page and editor: free board, stairs, newspaper, cork board, leaflet, envelope, metro line, layers, letters, text around a shape (1.17.0).
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';

const [ PAGE, EDIT ] = readFileSync( 'blocks3_id.txt', 'utf8' ).trim().split( '\n' );
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099';
let fail = 0;
const ok = ( name, cond, detail = '' ) => { if ( cond ) console.log( 'ok   ', name ); else { fail++; console.log( 'FAIL ', name, JSON.stringify( detail ) ); } };
const near = ( a, b, d = 1.5 ) => Math.abs( a - b ) <= d;

const browser = await chromium.launch( { executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ] } );
const page = await ( await browser.newContext( { viewport: { width: 1280, height: 900 } } ) ).newPage();
page.setDefaultTimeout( 12000 );
const errors = [];
page.on( 'pageerror', ( e ) => errors.push( e.message ) );
page.on( 'dialog', ( d ) => d.accept() );
const rects = ( sel ) => page.evaluate( ( s ) => [ ...document.querySelectorAll( s ) ].map( ( e ) => { const r = e.getBoundingClientRect(); return { x: r.left, y: r.top, w: r.width, h: r.height, r: r.right, b: r.bottom }; } ), sel );
const one = async ( sel ) => ( await rects( sel ) )[ 0 ];
const wide = () => page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );

/** Checks that hold on every screen. */
async function both( where, k ) {
	const board = await one( '.hxb-bo' ), a = await one( '.hxb-bo1' ), b = await one( '.hxb-bo3' );
	ok( where + ': the board keeps its shape and the elements their places', near( board.h, board.w / 2 ) && near( a.x, board.x + board.w * .1 ) && near( a.y, board.y + board.h * .1 ) && near( a.w, board.w * .5 ) && near( b.x, board.x + board.w * .4 ) && near( b.w, board.w * .3 ), [ board, a, b ] );
	const heading = await one( '.hxb-bo2' );
	ok( where + ': texts are scaled with the board', near( heading.h / board.w, k.text ??= heading.h / board.w, .002 ), [ heading, k ] );
	const [ s1, s2, s3 ] = await Promise.all( [ '.hxb-st1', '.hxb-st2', '.hxb-st3' ].map( one ) );
	const st = await one( '.hxb-st' );
	ok( where + ': stairs go down and to the right, up to the edge', s2.y > s1.y + 5 && s3.y > s2.y + 5 && s2.x > s1.x + 5 && s3.x > s2.x + 5 && near( s3.r, st.r ) && near( s1.x, st.x ), [ s1, s2, s3, st ] );
	const note = await page.evaluate( () => [ '.hxb-ck1', '.hxb-ck2' ].map( ( q ) => getComputedStyle( document.querySelector( q ) ).backgroundColor ) );
	ok( where + ': notes are coloured, an own colour wins', note[ 0 ] === 'rgb(254, 240, 138)' && note[ 1 ] === 'rgb(255, 0, 0)', note );
	const word = await rects( '.hxb-pletters__word' ), box = await one( '.hxb-pl' );
	ok( where + ': even the widest letters stay inside', word.length === 2 && word.every( ( r ) => r.x >= box.x - 1 && r.r <= box.r + 1 ), [ word, box ] );
	ok( where + ': no sideways scroll', ( await wide() ) <= 0, await wide() );
}
const lines = ( sel ) => page.evaluate( ( q ) => { const r = document.createRange(); r.selectNodeContents( document.querySelector( q ) ); return [ ...new Set( [ ...r.getClientRects() ].map( ( x ) => Math.round( x.left ) ) ) ].sort( ( x, y ) => x - y ); }, sel );
const inert = ( sel ) => page.evaluate( ( q ) => document.querySelector( q ).inert, sel );

/** Leaflet, envelope and layers: closed at first, opened and closed again. */
async function opening( where, phone ) {
	ok( where + ': the leaflet is folded and its contents out of reach', ( await inert( '.hxb-leaflet__panel--mid' ) ) && await page.locator( '.hxb-leaflet__open' ).isVisible() );
	await page.click( '.hxb-leaflet__open' );
	await page.waitForTimeout( 1500 );
	const p = await rects( '.hxb-leaflet__panel' ), l = await one( '.hxb-lf' );
	ok( where + ': the leaflet unfolds to its three panels', phone ? p[ 1 ].y >= p[ 0 ].b - 1 && p[ 2 ].y >= p[ 1 ].b - 1 && near( p[ 0 ].w, l.w ) : near( p[ 0 ].x, l.x ) && near( p[ 1 ].x, p[ 0 ].r ) && near( p[ 2 ].x, p[ 1 ].r ) && near( p[ 2 ].r, l.r ), [ p, l ] );
	await page.locator( '.hxb-lfb' ).click( { timeout: 3000 } );
	ok( where + ': a button in the leaflet can be clicked', page.url().endsWith( '#x' ) );
	await page.click( '.hxb-leaflet__close' );
	ok( where + ': the leaflet folds back', await inert( '.hxb-leaflet__panel--mid' ) );
	const shut = await one( '.hxb-envelope__letter' );
	ok( where + ': the envelope is closed', shut.h < 1 && await inert( '.hxb-envelope__letter' ), shut );
	await page.click( '.hxb-envelope__btn' );
	await page.waitForTimeout( 1500 );
	const card = await one( '.hxb-envelope__card' ), env = await one( '.hxb-envelope__body' );
	ok( where + ': the card comes out and its end stays in the envelope', card.h > 100 && card.y < env.y - 50 && card.b > env.y && card.b < env.b, [ card, env ] );
	await page.locator( '.hxb-envelope__card a' ).click( { timeout: 3000 } );
	ok( where + ': a link on the card can be clicked', page.url().endsWith( '#y' ) );
	const gap = async () => { const r = await rects( '.hxb-layers__sheet' ); return r[ 2 ].y - r[ 0 ].y; };
	const together = await gap();
	await page.click( '.hxb-layers__btn' );
	await page.waitForTimeout( 1200 );
	const apart = await gap();
	ok( where + ': the layers move apart', together < 32 && apart > together + 60, [ together, apart ] );
	const sheet = await rects( '.hxb-layers__sheet' ), text = await rects( '.hxb-layers__body' );
	ok( where + ': every description is level with its layer', sheet.every( ( r, i ) => near( r.y + r.h / 2, text[ i ].y + text[ i ].h / 2, 3 ) ), [ sheet, text ] );
}

const k = {};
await page.goto( `${ BASE }/?page_id=${ PAGE }` );
await page.waitForTimeout( 400 );
await both( 'computer', k );
ok( 'computer: the text of the newspaper flows through three columns', ( await lines( '.hxb-np2 p' ) ).length === 3, await lines( '.hxb-np2 p' ) );
ok( 'computer: the heading takes the whole width', near( ( await one( '.hxb-np1' ) ).w, ( await one( '.hxb-np' ) ).w ) );
const stops = await rects( '.hxb-metro__title' ), side = await rects( '.hxb-metro__side' );
ok( 'computer: the line goes across, the branch goes down', stops.every( ( r, i ) => ! i || r.x > stops[ i - 1 ].x ) && side[ 0 ].y > stops[ 0 ].b && side[ 1 ].y >= side[ 0 ].b - 1, [ stops, side ] );
const edge = await lines( '.hxb-twrap__text p' );
ok( 'computer: the lines start along the edge of the circle', edge.length > 5, edge );
await opening( 'computer', false );

await page.setViewportSize( { width: 390, height: 800 } );
await page.goto( `${ BASE }/?page_id=${ PAGE }` );
await page.waitForTimeout( 400 );
await both( 'phone', k );
ok( 'phone: one column', ( await rects( '.hxb-np1' ) )[ 0 ].w === ( await rects( '.hxb-np2' ) )[ 0 ].w );
const down = await rects( '.hxb-metro__title' );
ok( 'phone: the line goes down', down.every( ( r, i ) => ! i || ( r.y > down[ i - 1 ].y && near( r.x, down[ 0 ].x ) ) ), down );
await opening( 'phone', true );
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks3_phone.png', fullPage: true } );

// --- without JavaScript everything is open
const plain = await ( await browser.newContext( { javaScriptEnabled: false, viewport: { width: 1280, height: 900 } } ) ).newPage();
await plain.goto( `${ BASE }/?page_id=${ PAGE }` );
ok( 'without JavaScript: leaflet, envelope and layers are open, without dead buttons', await plain.locator( '.hxb-lfb' ).isVisible() && await plain.locator( '.hxb-envelope__card a' ).isVisible() && ! await plain.locator( '.hxb-leaflet__open, .hxb-envelope__btn, .hxb-layers__btn' ).first().isVisible() );

// --- editor
await page.setViewportSize( { width: 1500, height: 900 } );
await page.goto( BASE + '/wp-login.php' );
await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill( '#user_login', 'admin' );
await page.fill( '#user_pass', 'admin123' );
await page.click( '#wp-submit' );
await page.waitForURL( /wp-admin/ );
await page.goto( `${ BASE }/wp-admin/admin.php?page=hexa-editor&post=${ EDIT }` );
await page.waitForSelector( '.hxb-left' );
const frame = page.frameLocator( 'iframe' );
const tab = ( name ) => page.click( `.hxb-left button[role=tab]:text-is("${ name }")` );
const add = async ( title ) => { await tab( 'Add' ); await page.locator( '.hxb-tile', { hasText: new RegExp( `^${ title }$` ) } ).click(); };
const first = async () => { await tab( 'Layers' ); await page.locator( '.hxb-row' ).first().click(); };
const field = ( label ) => page.locator( '.hxb-right .hxb-field', { has: page.locator( `:scope > .hxb-field__head label:text-is("${ label }")` ) } );


await add( 'Free board' );
const place = () => frame.locator( '.hxb-stage > section' ).evaluate( ( b ) => { const a = b.getBoundingClientRect(); return [ ...b.querySelectorAll( ':scope > .hxb-c, :scope > .hxb-ed-server > div > *, :scope > .hxb-heading' ) ].map( ( e ) => { const r = e.getBoundingClientRect(); return { x: ( r.left - a.left ) / a.width * 100, y: ( r.top - a.top ) / a.height * 100, w: r.width / a.width * 100 }; } ); } );
await frame.locator( '.hxb-stage > section .hxb-image' ).waitFor();
await frame.locator( '.hxb-stage > section > .hxb-c' ).scrollIntoViewIfNeeded();
/** Drags with the real mouse from the middle of an element (or from a point) by a part of the board. */
async function drag( from, dx, dy ) {
	const b = await frame.locator( '.hxb-stage > section' ).boundingBox();
	await page.mouse.move( from.x, from.y );
	await page.mouse.down();
	await page.mouse.move( from.x + ( b.width * dx ) / 200, from.y + ( b.height * dy ) / 200, { steps: 4 } );
	await page.mouse.move( from.x + ( b.width * dx ) / 100, from.y + ( b.height * dy ) / 100, { steps: 4 } );
	await page.mouse.up();
	await page.waitForTimeout( 350 );
}
const mid = async ( l, at = .5 ) => { const b = await l.boundingBox(); return { x: b.x + b.width * at, y: b.y + b.height * at }; };
const before = await place();
await drag( await mid( frame.locator( '.hxb-stage > section > .hxb-c .hxb-heading' ) ), 20, -10 );
const after = await place();
const inBoard = ( l ) => l.find( ( p ) => near( p.w, 42, .5 ) );
ok( 'editor: dragging moves the whole card on the board', near( inBoard( after ).x - inBoard( before ).x, 20, .6 ) && near( inBoard( after ).y - inBoard( before ).y, -10, .6 ), [ before, after ] );
ok( 'editor: the dragged element is selected and its place is in the settings', near( Number( await field( 'From the left (%)' ).locator( 'input' ).inputValue() ), 26, .6 ), await field( 'From the left (%)' ).locator( 'input' ).inputValue() );
await drag( await mid( frame.locator( '.hxb-ed-ico--size' ) ), 10, 0 );
ok( 'editor: the handle changes the width', ( await place() ).some( ( p ) => near( p.w, 52, .6 ) ), await place() );
await page.keyboard.press( 'Control+z' );
await page.waitForTimeout( 200 );
await page.keyboard.press( 'Control+z' );
await page.waitForTimeout( 350 );
ok( 'editor: every drag is one step back', JSON.stringify( inBoard( await place() ) ) === JSON.stringify( inBoard( before ) ), [ await place(), before ] );
await page.locator( '.hxb-toolbar, body' ).first().locator( 'button[aria-label="Mobile"], button[title*="Mobile"]' ).first().click();
await page.waitForTimeout( 500 );
ok( 'editor: on a phone the ready board stands in one column', ( await frame.locator( '.hxb-stage > section' ).evaluate( ( e ) => getComputedStyle( e ).display ) ) === 'flex' );
await page.locator( 'button[aria-label="Desktop"], button[title*="Desktop"]' ).first().click();
const none = () => frame.locator( '.hxb-stage' ).evaluate( ( e ) => e.click() ); // Nothing selected: the next element goes to the end of the page.
for ( const [ title, css ] of [ [ 'Stairs', 'grid' ], [ 'Newspaper', 'block' ], [ 'Cork board', 'grid' ] ] ) {
	await none();
	await add( title );
	ok( 'editor: ready ' + title.toLowerCase(), ( await frame.locator( '.hxb-stage > section' ).last().evaluate( ( e ) => getComputedStyle( e ).display ) ) === css );
}
for ( const [ title, sel ] of [ [ 'Folded leaflet', '.hxb-leaflet__panel' ], [ 'Envelope', '.hxb-envelope__card' ], [ 'Metro line', '.hxb-metro__side' ], [ 'Exploded layers', '.hxb-layers__sheet' ], [ 'Letters with photos', '.hxb-pletters__letter' ], [ 'Text around a shape', '.hxb-twrap__pic' ] ] ) {
	await none();
	await add( title );
	await frame.locator( sel ).first().waitFor();
	if ( title === 'Envelope' ) {
		await page.click( 'button:text-is("Put elements here")' );
		await add( 'Button' );
		await frame.locator( '.hxb-envelope__card .hxb-btn' ).waitFor();
		ok( 'editor: elements can be put into the envelope', true );
	}
}
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks3.png' } );
await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
ok( 'editor: saved without warnings', ( await page.locator( '.hxb-toast' ).count() ) === 0, await page.locator( '.hxb-toasts' ).innerText() );
ok( 'no JavaScript errors', errors.length === 0, errors );
await browser.close();
process.exit( fail ? 1 : 0 );
