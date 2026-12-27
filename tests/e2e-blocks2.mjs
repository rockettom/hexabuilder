// Page and editor: brace, winding path, photo in parts, paper photo, trait scale, torn paper edge (1.16.0).
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';

const [ PAGE, EDIT ] = readFileSync( 'blocks2_id.txt', 'utf8' ).trim().split( '\n' );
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
async function both( where ) {
	const c = await one( '.hxb-brc' ), s = await one( '.hxb-b1 .hxb-brace__sign' );
	ok( where + ': the brace is as tall as the elements beside it', near( c.h, s.h ) && s.x >= c.r, [ c, s ] );
	const h = await one( '.hxb-bc' ), u = await one( '.hxb-b2 .hxb-brace__sign' ), h4 = await one( '.hxb-h4' );
	ok( where + ': the brace under the elements is as wide as they are', near( h.w, u.w ) && u.y >= h4.b, [ h, u ] );
	const items = await rects( '.hxb-path__item' );
	ok( where + ': all rows of the path have the same height', items.length === 3 && near( items[ 0 ].h, items[ 1 ].h ) && near( items[ 1 ].h, items[ 2 ].h ), items );
	const dots = await rects( '.hxb-path__dot' ), roads = await rects( '.hxb-path__road' );
	ok( where + ': the stages stand on the two sides of the path in turn', dots[ 0 ].x > dots[ 1 ].x + 20 && near( dots[ 0 ].x, dots[ 2 ].x ) && roads.length === 2, dots );
	const imgs = await rects( '.hxb-split__img' ), box = await one( '.hxb-split__box' );
	ok( where + ': every part shows its place of the same photo', imgs.length === 5 && imgs.every( ( i ) => near( i.x, box.x ) && near( i.y, box.y ) && near( i.w, box.w ) && near( i.h, box.h ) ), [ box, imgs ] );
	const card = await one( '.hxb-paper__card' ), paper = await one( '.hxb-f1' );
	ok( where + ': a wide paper photo stays in its column', card.x >= paper.x - 1 && card.r <= paper.r + 1, [ card, paper ] );
	const track = await one( '.hxb-scale__track' ), mark = await one( '.hxb-scale__track i' );
	ok( where + ': the marker is in the middle of the scale', near( mark.x + mark.w / 2, track.x + track.w / 2 ), [ track, mark ] );
	ok( where + ': no sideways scroll', ( await wide() ) <= 0, await wide() );
}
const clip = () => page.evaluate( () => getComputedStyle( document.querySelector( '.hxb-t1' ) ).clipPath );

await page.goto( `${ BASE }/?page_id=${ PAGE }` );
await page.waitForTimeout( 300 );
await both( 'computer' );
const texts = await rects( '.hxb-path__body' ), way = await one( '.hxb-path__way' );
ok( 'computer: texts on both sides of the path', texts[ 0 ].x >= way.r - 1 && texts[ 1 ].r <= way.x + 1, [ texts, way ] );
ok( 'computer: torn paper edge', ( await clip() ).startsWith( 'polygon' ) );

await page.setViewportSize( { width: 390, height: 800 } );
await page.waitForTimeout( 300 );
await both( 'phone' );
const t2 = await rects( '.hxb-path__body' ), w2 = await one( '.hxb-path__way' );
ok( 'phone: all texts to the right of the path', t2.every( ( t ) => t.x >= w2.r - 1 ), [ t2, w2 ] );
ok( 'phone: the edge can be switched off', ( await clip() ) === 'none' );
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks2_phone.png', fullPage: true } );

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

await add( 'Elements with a brace' );
await frame.locator( '.hxb-brace__sign' ).waitFor();
const [ list, sign ] = await Promise.all( [ '.hxb-stage > section > .hxb-c', '.hxb-brace__sign' ].map( ( s ) => frame.locator( s ).first().boundingBox() ) );
ok( 'editor: the brace embraces the ready elements', near( list.height, sign.height, 2 ), [ list, sign ] );
await first();
await add( 'Torn paper' );
ok( 'editor: ready torn paper', ( await frame.locator( '.hxb-c' ).evaluateAll( ( l ) => l.filter( ( e ) => getComputedStyle( e ).clipPath.startsWith( 'polygon' ) ).length ) ) === 1 );
for ( const [ title, sel ] of [ [ 'Winding path', '.hxb-path__road' ], [ 'Photo in parts', '.hxb-split__part' ], [ 'Paper photo', '.hxb-paper__tape' ], [ 'Trait scale', '.hxb-scale__track' ] ] ) {
	await first();
	await add( title );
	await frame.locator( sel ).first().waitFor( { state: 'attached' } );
}
await page.locator( '.hxb-repeater__item' ).first().locator( 'input[type=number]' ).first().fill( '60' );
await page.waitForFunction( () => document.querySelector( 'iframe' ).contentDocument.querySelector( '.hxb-scale__track i' ).style.left === '60%' );
ok( 'editor: the marker moves with its number', true );
await field( 'Look' ).locator( 'select' ).selectOption( 'dots' );
await frame.locator( '.hxb-scale--dots' ).waitFor();
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_blocks2.png' } );
await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
ok( 'editor: saved without warnings', ( await page.locator( '.hxb-toast' ).count() ) === 0, await page.locator( '.hxb-toasts' ).innerText() );
ok( 'no JavaScript errors', errors.length === 0, errors );
await browser.close();
process.exit( fail ? 1 : 0 );
