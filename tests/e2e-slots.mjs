// Editor and page: elements inside a tab and an accordion item, icon in a button, HTML widget, carousel (1.14.0).
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';

const [ ID ] = readFileSync( 'media_id.txt', 'utf8' ).trim().split( '\n' );
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099';
let fail = 0;
const ok = ( name, cond, detail = '' ) => { if ( cond ) console.log( 'ok   ', name ); else { fail++; console.log( 'FAIL ', name, detail ); } };

const browser = await chromium.launch( { executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ] } );
const page = await ( await browser.newContext( { viewport: { width: 1500, height: 900 } } ) ).newPage();
const errors = [];
page.on( 'pageerror', ( e ) => errors.push( e.message ) );
page.on( 'dialog', ( d ) => d.accept() );
await page.goto( BASE + '/wp-login.php' );
await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill( '#user_login', 'admin' );
await page.fill( '#user_pass', 'admin123' );
await page.click( '#wp-submit' );
await page.waitForURL( /wp-admin/ );
await page.goto( `${ BASE }/wp-admin/admin.php?page=hexa-editor&post=${ ID }` );
await page.waitForSelector( '.hxb-row' );
const frame = page.frameLocator( 'iframe' );
const tab = ( name ) => page.click( `.hxb-left button[role=tab]:text-is("${ name }")` );
const add = async ( title ) => { await tab( 'Add' ); await page.locator( '.hxb-tile', { hasText: new RegExp( `^${ title }$` ) } ).click(); };
const field = ( label ) => page.locator( '.hxb-right .hxb-field', { has: page.locator( `:scope > .hxb-field__head label:text-is("${ label }")` ) } );
const rows = async () => { await tab( 'Layers' ); return ( await page.locator( '.hxb-row__label' ).allInnerTexts() ); };
const item = ( n ) => page.locator( '.hxb-repeater__item' ).nth( n );

// Tabs: put a button and a heading into the second tab
await tab( 'Layers' );
await page.locator( '.hxb-row' ).first().click();
await add( 'Tabs' );
await frame.locator( '.hxb-tabs' ).waitFor();
await item( 1 ).getByRole( 'button', { name: 'Put elements here' } ).click();
ok( 'the list of widgets opens for the new place', ( await page.locator( '.hxb-add' ).count() ) === 1 && ( await page.locator( '.hxb-slotnote' ).count() ) === 1 );
await add( 'Button' );
const inTab = frame.locator( '.hxb-tabs__panel' ).nth( 1 ).locator( '.hxb-btn' );
await inTab.waitFor();
ok( 'the new widget is inside the second tab', ( await frame.locator( '.hxb-tabs__panel' ).nth( 0 ).locator( '.hxb-btn' ).count() ) === 0 );

// Button icon in the live preview
await field( 'Icon' ).locator( '.hxb-iconpick__current' ).click();
await page.fill( '.hxb-iconpick__head input', 'arrow right' );
await page.locator( '.hxb-iconpick__tile[aria-label="arrow right"]' ).click();
await field( 'Icon position' ).locator( 'select' ).selectOption( 'after' );
ok( 'button icon is shown after the text', await inTab.evaluate( ( el ) => el.lastElementChild.matches( 'svg.hxb-btn__icon' ) && el.lastElementChild.innerHTML !== '' ) );
ok( 'layers: tab name, widget inside', JSON.stringify( await rows() ).includes( '"Tab two","Button' ), JSON.stringify( await rows() ) );

// The text of a tab can change without losing the elements inside; clicks select them
await inTab.click();
await page.locator( '.hxb-row__label:text-is("Tab two")' ).click();
ok( 'the place cannot be moved or duplicated', await page.locator( '.hxb-inspector__actions button[aria-label="Duplicate"]' ).isDisabled() && await page.locator( '.hxb-inspector__actions button[aria-label="Move up"]' ).isDisabled() );
await page.locator( '.hxb-slotnote button' ).click();
await item( 1 ).locator( 'input[type=text]' ).first().fill( 'Prices' );
await frame.locator( '.hxb-tabs__heading:text-is("Prices")' ).waitFor();
await page.waitForTimeout( 100 );
ok( 'elements stay after the preview is refreshed', ( await inTab.count() ) === 1 );

// Move the tab up: the elements go with it
await item( 1 ).locator( 'button[aria-label="Move up"]' ).click();
await frame.locator( '.hxb-tabs__panel' ).nth( 0 ).locator( '.hxb-btn' ).waitFor();
ok( 'elements move with their tab', true );
// Duplicate and undo
const n = ( await rows() ).length;
await page.locator( '.hxb-inspector__actions button[aria-label="Duplicate"]' ).click();
ok( 'a copy of the widget has copies of the elements', ( await rows() ).length === n + 3 );
await page.keyboard.press( 'Control+z' );
await page.waitForTimeout( 300 );
ok( 'undo', ( await rows() ).length === n );

// Accordion inside the tab, with elements of its own
await page.locator( '.hxb-row__label:text-is("Prices")' ).click();
await add( 'Accordion / FAQ' );
await item( 0 ).getByRole( 'button', { name: 'Put elements here' } ).click();
await add( 'Heading' );
await frame.locator( '.hxb-tabs .hxb-acc__item[open] .hxb-heading' ).waitFor();
ok( 'accordion in a tab: the item with elements is open in the editor', true );
await page.locator( '.hxb-slotnote' ).count();

// HTML widget: preview is safe, the code runs on the page
await tab( 'Layers' );
await page.locator( '.hxb-row' ).first().click();
await add( 'HTML' );
await page.fill( '.hxb-code', '<p class="own">Own</p><script>document.documentElement.dataset.own = 1 < 2 && "yes";</script><img src="x" onerror="top.hacked=1">' );
await frame.locator( '.hxb-html .own' ).waitFor();
ok( 'html: nothing runs in the editor', ( await page.evaluate( () => window.hacked ) ) === undefined );

await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
ok( 'saved without warnings', ( await page.locator( '.hxb-toast' ).count() ) === 0, await page.locator( '.hxb-toasts' ).innerText() );
if ( process.env.HEXA_SHOTS ) await page.screenshot( { path: 'shot_slots.png' } );
await page.reload();
await frame.locator( '.hxb-tabs .hxb-acc .hxb-heading' ).waitFor();
ok( 'elements are back after a reload', ( await frame.locator( '.hxb-tabs .hxb-btn--icon svg' ).count() ) === 1 );

// Removing the elements keeps the tab
await page.locator( '.hxb-row__label', { hasText: /^Tabs/ } ).click();
await item( 0 ).getByRole( 'button', { name: 'Remove elements' } ).click();
ok( 'removing the elements keeps the item', ( await page.locator( '.hxb-row__label:text-is("Prices")' ).count() ) === 0 );

// The page
await page.goto( `${ BASE }/?page_id=${ ID }` );
ok( 'page: the code of the HTML widget runs', ( await page.evaluate( () => document.documentElement.dataset.own ) ) === 'yes' );
ok( 'page: tabs switch with elements inside', await page.locator( '.hxb-tabs .hxb-btn' ).isVisible() );
await page.locator( '.hxb-tabs__tab' ).nth( 1 ).click();
ok( 'page: other tab hides them', ! await page.locator( '.hxb-tabs .hxb-btn' ).isVisible() );

// Carousel, made by widgets_1140_test.php inside a tab
const list = await ( await page.request.get( `${ BASE }/?rest_route=/wp/v2/pages&search=Slots+1140&_fields=link` ) ).json();
if ( list.length ) {
	await page.goto( list[ 0 ].link );
	const car = page.locator( '.hxb-car' );
	ok( 'carousel: all images fit, no arrows', await car.locator( '.hxb-car__nav' ).evaluate( ( el ) => el.hidden ) );
	await page.setViewportSize( { width: 700, height: 800 } );
	await car.locator( '.hxb-car__dot' ).nth( 2 ).waitFor();
	const left = () => car.locator( '.hxb-car__track' ).evaluate( ( el ) => Math.round( el.scrollLeft / el.clientWidth ) );
	await car.locator( '.hxb-car__next' ).click();
	await page.waitForTimeout( 900 );
	ok( 'carousel: next', ( await left() ) === 1 && ( await car.locator( '.hxb-car__dot[aria-current=true]' ).getAttribute( 'aria-label' ) ).includes( '2' ), String( await left() ) );
	await car.locator( '.hxb-car__track' ).press( 'ArrowRight' );
	await page.waitForTimeout( 900 );
	await car.locator( '.hxb-car__next' ).click();
	await page.waitForTimeout( 900 );
	ok( 'carousel: keyboard, and back to the start after the last', ( await left() ) === 0, String( await left() ) );
	await car.locator( 'a' ).first().click();
	ok( 'carousel: lightbox', await page.locator( 'dialog.hxb-lb[open] img' ).isVisible() );
	ok( 'no sideways scroll on a phone', await page.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth ) );
} else ok( 'the page of widgets_1140_test.php exists', false );

ok( 'no JS errors', errors.length === 0, errors.join( ' | ' ) );
await browser.close();
process.exit( fail ? 1 : 0 );
