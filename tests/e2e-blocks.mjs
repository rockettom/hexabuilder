// Page and editor: honeycomb, even cards, connector, dimensions on a photo, stamp (1.15.0).
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';

const [ PAGE, EDIT ] = readFileSync( 'blocks_id.txt', 'utf8' ).trim().split( '\n' );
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
const rects = ( ids ) => page.evaluate( ( list ) => list.map( ( i ) => { const r = document.querySelector( '.hxb-' + i ).getBoundingClientRect(); return { x: r.left, y: r.top, w: r.width, h: r.height, b: r.bottom }; } ), ids );
/** End points of a connector's line on the screen. */
const line = ( id ) => page.evaluate( ( i ) => {
	const el = document.querySelector( '.hxb-' + i ), p = el.querySelector( '.hxb-conn__line' ), o = el.getBoundingClientRect(), n = p.getTotalLength();
	const at = ( l ) => { const q = p.getPointAtLength( l ); return { x: q.x + o.left, y: q.y + o.top }; };
	return { on: el.classList.contains( 'is-on' ), a: at( 0 ), m: at( n / 2 ), z: at( n ) };
}, id );
const wide = () => page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );

// --- page, computer
await page.goto( `${ BASE }/?page_id=${ PAGE }` );
await page.waitForTimeout( 300 );
let [ x1, x2, x3, x4, x5, x6, honey ] = await rects( [ 'x1', 'x2', 'x3', 'x4', 'x5', 'x6', 'honey' ] );
ok( 'honeycomb: three, then two in between', near( x1.y, x3.y ) && near( x4.y, x5.y ) && near( x4.x, ( x1.x + x2.x ) / 2 ) && near( x5.x, ( x2.x + x3.x ) / 2 ), [ x1, x2, x3, x4, x5 ] );
ok( 'honeycomb: regular hexagons, the same distance in every direction', near( x1.h / x1.w, 1.1547, 0.01 ) && near( x2.x - x1.x, Math.hypot( x4.x - x1.x, x4.y - x1.y ) ), [ x1, x2, x4 ] );
ok( 'honeycomb: the last one moves to the middle', near( x6.x, x2.x ) && x6.y > x5.y, x6 );
ok( 'honeycomb: the container holds the whole last row', near( honey.b, x6.b, 2 ), [ honey, x6 ] );
let [ h1, h2, h3, t1, t2, t3, b1, b2, b3 ] = await rects( [ 'k1_h', 'k2_h', 'k3_h', 'k1_t', 'k2_t', 'k3_t', 'k1_b', 'k2_b', 'k3_b' ] );
ok( 'cards: titles, texts and buttons line up', near( h1.y, h2.y ) && near( h2.y, h3.y ) && near( t1.y, t2.y ) && near( t2.y, t3.y ) && near( b1.y, b2.y ) && near( b2.y, b3.y ), [ t1, t2, b1, b2, b3 ] );
ok( 'cards: the button keeps its width', b1.w < 200, b1 );
let [ k1, k2, k3 ] = await rects( [ 'k1', 'k2', 'k3' ] );
let l = await line( 'l1' );
ok( 'connector: from the right side of one element to the left side of the other', l.on && l.a.x > k1.x + k1.w && l.z.x < k2.x && l.a.y > k1.y && l.a.y < k1.b, l );
l = await line( 'l2' );
ok( 'connector: goes under the element in between', l.on && l.m.y > k2.b, [ l, k2 ] );
ok( 'no sideways scroll', ( await wide() ) <= 0 );

// --- page, phone
await page.setViewportSize( { width: 390, height: 800 } );
await page.waitForTimeout( 400 );
[ x1, x2, x3, x5, x6 ] = await rects( [ 'x1', 'x2', 'x3', 'x5', 'x6' ] );
ok( 'honeycomb: two and one on a phone, a hidden element leaves no hole', near( x1.y, x2.y ) && near( x3.x, ( x1.x + x2.x ) / 2 ) && near( x5.y, x6.y ) && near( x5.x, x1.x ), [ x1, x2, x3, x5, x6 ] );
[ k1, k2, k3 ] = await rects( [ 'k1', 'k2', 'k3' ] );
l = await line( 'l1' );
ok( 'connector: turns downwards when the cards are one under another', k2.y > k1.b && l.a.y >= k1.b && l.z.y <= k2.y && near( l.a.x, l.z.x ), l );
l = await line( 'l2' );
ok( 'connector: goes beside the card in between', l.m.x > k2.x + k2.w && l.m.x < 390, l );
ok( 'phone: no sideways scroll', ( await wide() ) <= 0, await wide() );
const out = await page.evaluate( () => [ ...document.querySelectorAll( '.hxb-dim__label' ) ].filter( ( e ) => { const r = e.getBoundingClientRect(), b = e.closest( '.hxb-dim__box' ).getBoundingClientRect(); return r.left < b.left - 1 || r.right > b.right + 1; } ).length );
ok( 'dimensions: texts stay on the photo', out === 0, out );
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks_phone.png', fullPage: true } );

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
const field = ( label ) => page.locator( '.hxb-right .hxb-field', { has: page.locator( `:scope > .hxb-field__head label:text-is("${ label }")` ) } );

await add( 'Even cards' );
const tops = await frame.locator( '.hxb-btn' ).evaluateAll( ( list ) => list.map( ( e ) => Math.round( e.getBoundingClientRect().top ) ) );
ok( 'editor: buttons of the ready cards line up', tops.length === 3 && new Set( tops ).size === 1, tops );
ok( 'editor: the layout is explained', ( await field( 'Display' ).locator( '.hxb-hint' ).count() ) === 1 && ( await field( 'Direction' ).count() ) === 0 && ( await field( 'Columns' ).count() ) === 1 );
await add( 'Connector' ); // Goes inside the selected section.
await frame.locator( '.hxb-conn-empty' ).waitFor();
const cards = frame.locator( '.hxb-stage > section > .hxb-c' );
await field( 'From element' ).locator( 'button' ).click();
await cards.nth( 0 ).click( { position: { x: 5, y: 60 } } );
ok( 'editor: clicking on the page chooses the element', /^n_/.test( await field( 'From element' ).locator( 'select' ).inputValue() ) );
await field( 'To element' ).locator( 'button' ).click();
await page.keyboard.press( 'Escape' );
ok( 'editor: Escape cancels', ( await page.locator( '.hxb-btn-outline.is-active' ).count() ) === 0 && ( await field( 'To element' ).count() ) === 1 );
await field( 'To element' ).locator( 'button' ).click();
await cards.nth( 1 ).click( { position: { x: 5, y: 60 } } );
await frame.locator( '.hxb-conn.is-on' ).waitFor( { state: 'attached' } );
ok( 'editor: the line is drawn', ( await frame.locator( '.hxb-conn__line' ).getAttribute( 'd' ) ).startsWith( 'M' ) );

// A copy of the section has a connector between the copied cards.
await tab( 'Layers' );
await page.locator( '.hxb-row' ).first().click();
await page.locator( '.hxb-inspector__actions button[aria-label="Duplicate"]' ).click();
await frame.locator( '.hxb-conn.is-on' ).nth( 1 ).waitFor( { state: 'attached' } );
const linked = await frame.locator( '.hxb-conn' ).evaluateAll( ( list ) => list.map( ( c ) => [ 'from', 'to' ].every( ( k ) => c.closest( 'section' ).querySelector( '.hxb-' + c.dataset[ k ] ) ) ) );
ok( 'editor: a copied connector joins the copies', linked.length === 2 && linked.every( Boolean ), linked );

await page.locator( '.hxb-row' ).first().click();
await add( 'Honeycomb' );
ok( 'editor: ready honeycomb has five hexagons', ( await frame.locator( '.hxb-c' ).evaluateAll( ( l ) => l.filter( ( e ) => getComputedStyle( e ).clipPath.startsWith( 'polygon' ) ).length ) ) === 5 );
await tab( 'Layers' );
await page.locator( '.hxb-row' ).first().click();
await add( 'Dimensions on a photo' );
await frame.locator( '.hxb-dim__label' ).first().waitFor();
await page.locator( '.hxb-repeater__item' ).first().locator( 'input[type=number]' ).first().fill( '33' );
await page.waitForFunction( () => /left:\s*33%/.test( document.querySelector( 'iframe' ).contentDocument.querySelector( '.hxb-dim__line' ).getAttribute( 'style' ) ) );
ok( 'editor: a dimension moves with its number', true );
await add( 'Stamp' );
await frame.locator( '.hxb-stamp' ).waitFor();
await page.waitForTimeout( 600 );
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks.png' } );
await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
ok( 'editor: saved without warnings', ( await page.locator( '.hxb-toast' ).count() ) === 0, await page.locator( '.hxb-toasts' ).innerText() );
ok( 'no JavaScript errors', errors.length === 0, errors );
await browser.close();
process.exit( fail ? 1 : 0 );
