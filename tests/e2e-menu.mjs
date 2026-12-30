// The HexaApp menu, "?" of widgets, filters and the shared data of the site (1.18.0).
import { chromium } from 'playwright-core';

const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099';
let fail = 0;
const ok = ( name, cond, detail = '' ) => { if ( cond ) console.log( 'ok   ', name ); else { fail++; console.log( 'FAIL ', name, JSON.stringify( detail ) ); } };
const browser = await chromium.launch( { executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ] } );
const page = await ( await browser.newContext( { viewport: { width: 1280, height: 900 } } ) ).newPage();
page.setDefaultTimeout( 12000 );
const errors = [];
page.on( 'pageerror', ( e ) => errors.push( e.message ) );
const admin = ( slug ) => page.goto( `${ BASE }/wp-admin/admin.php?page=${ slug }` );
const icon = '#wp-admin-bar-hexa-app > a';
const wide = () => page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );

await page.goto( BASE + '/wp-login.php' );
await page.waitForFunction( () => document.activeElement?.id === 'user_login' );
await page.fill( '#user_login', 'admin' );
await page.fill( '#user_pass', 'admin123' );
await Promise.all( [ page.waitForURL( /wp-admin/ ), page.click( '#wp-submit' ) ] );

// Left menu.
await admin( 'hexa-widgets' );
const left = await page.$$eval( '#toplevel_page_hexa-settings .wp-submenu li:not(.wp-submenu-head)', ( l ) => l.map( ( x ) => x.textContent.trim() ) );
ok( 'left: licences first', left[ 0 ] === 'Licences' && left[ 1 ] === 'HexaBuilder', left );
ok( 'left: the open screen is marked', await page.locator( '#toplevel_page_hexa-settings .wp-submenu .current' ).first().innerText() === 'Widgets' );

// Icon in the top bar.
await page.click( icon );
ok( 'the menu opens, the search has the focus', await page.locator( '#hexa-app' ).isVisible() && await page.evaluate( () => document.activeElement.id === 'hexa-app-q' ) );
const links = await page.$$eval( '#hexa-app .hexa-app__col a', ( l ) => l.map( ( a ) => a.href ) );
await page.fill( '#hexa-app-q', 'typeface' );
ok( 'search by other words', ( await page.locator( '#hexa-app .hexa-app__col li:visible' ).allInnerTexts() ).join().trim() === 'Fonts' );
await page.fill( '#hexa-app-q', 'zzzz' );
ok( 'nothing found is said', await page.locator( '.hexa-app__none' ).isVisible() );
await page.keyboard.press( 'Escape' );
if ( await page.locator( '#hexa-app' ).isVisible() ) await page.keyboard.press( 'Escape' );
ok( 'Escape closes and gives the focus back', ! await page.locator( '#hexa-app' ).isVisible() && await page.evaluate( ( s ) => document.activeElement === document.querySelector( s ), icon ) );
const bad = [];
for ( const url of links ) {
	const r = await page.goto( url );
	if ( r.status() !== 200 || await page.locator( 'text=/Fatal error|not allowed to access/' ).count() ) bad.push( `${ r.status() } ${ url }` );
}
ok( `all ${ links.length } addresses open`, ! bad.length, bad );

// Widgets: filter and "?".
await admin( 'hexa-widgets' );
await page.click( '.hxb-adm__tiers [data-tier=free]' );
ok( 'only Free', await page.locator( '.hxb-adm__group[data-tier=pro]:visible' ).count() === 0 && await page.locator( '.hxb-adm__group[data-tier=free]:visible' ).count() > 0 );
await page.click( '.hxb-adm__tiers [data-tier=""]' );
const help = page.locator( '.hxb-adm__card a[href*="help"], .hxb-adm__card [data-help]' ).first();
const address = await help.getAttribute( 'href' );
const r = await page.goto( new URL( address, page.url() ).href );
ok( 'the page behind "?" opens', r.status() === 200 && await page.locator( 'text=What it is for' ).count() > 0 );

// Shared data.
await admin( 'hexa-contact' );
if ( await page.locator( '[name="hexa_site[company]"]' ).count() ) {
	await page.fill( '[name="hexa_site[company]"]', 'Acme "Ltd"' );
	await Promise.all( [ page.waitForNavigation(), page.locator( 'form:has([name="hexa_site[company]"]) [type=submit]' ).click() ] );
	ok( 'the company name is saved', await page.inputValue( '[name="hexa_site[company]"]' ) === 'Acme "Ltd"' );
} else ok( 'the screen "Texts and contact" has its fields', false, page.url() );

// The front of the site, computer and phone.
await page.goto( BASE + '/' );
await page.click( icon );
ok( 'front: the menu opens', await page.locator( '#hexa-app' ).isVisible() );
await page.setViewportSize( { width: 390, height: 800 } );
await page.goto( BASE + '/wp-admin/admin.php?page=hexa-start' );
await page.click( icon );
ok( 'phone: opens and does not widen the page', await page.locator( '#hexa-app' ).isVisible() && await wide() <= 0, await wide() );
const visitor = await ( await browser.newContext() ).newPage();
await visitor.goto( BASE + '/' );
ok( 'a visitor gets nothing of it', ! ( await visitor.content() ).includes( 'hexa-app' ) );
ok( 'no JavaScript errors', ! errors.length, errors );
await browser.close();
process.exit( fail ? 1 : 0 );
