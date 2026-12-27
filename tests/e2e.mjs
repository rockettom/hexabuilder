import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';

const ID = readFileSync( 'e2e_id.txt', 'utf8' ).trim();
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099';
let fail = 0;
const ok = ( name, cond, detail = '' ) => { if ( cond ) console.log( 'ok   ', name ); else { fail++; console.log( 'FAIL ', name, detail ); } };

const browser = await chromium.launch( { executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ], headless: true } );
const ctx = await browser.newContext( { viewport: { width: 1500, height: 900 } } );
const page = await ctx.newPage();
const errors = [];
const bad = [];
page.on( 'response', ( r ) => { if ( r.status() >= 400 ) bad.push( r.status() + ' ' + r.url() ); } );
page.on( 'pageerror', ( e ) => errors.push( 'pageerror: ' + e.message ) );
page.on( 'console', ( m ) => { if ( m.type() === 'error' ) errors.push( 'console: ' + m.text() ); } );
const dialogs = [];
page.on( 'dialog', async ( d ) => { dialogs.push( d.message() ); await d.accept(); } );

// login
await page.goto( BASE + '/wp-login.php' );
await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill( '#user_login', 'admin' );
await page.fill( '#user_pass', 'admin123' );
await page.click( '#wp-submit' );
await page.waitForURL( /wp-admin/ );

// open editor
await page.goto( `${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}` );
await page.waitForSelector( '.hxb-app' );
ok( 'editor app mounted', true );
const frame = page.frameLocator( 'iframe' );
await frame.locator( '.hxb-ed-empty-state' ).waitFor();
ok( 'empty state shown in canvas', true );
ok( 'no admin menu in editor', ( await page.locator( '#adminmenu' ).count() ) === 0 );

// add 2-column preset
await page.click( 'button[role=tab]:has-text("Add")' );
await page.click( '.hxb-tile:has-text("2 columns")' );
await page.click( 'button[role=tab]:has-text("Layers")' );
ok( 'layers: section + 2 columns', ( await page.locator( '.hxb-row' ).count() ) === 3, String( await page.locator( '.hxb-row' ).count() ) );
ok( 'canvas renders section', ( await frame.locator( 'section.hxb-c' ).count() ) === 1 );

// select first column, add widgets
await page.locator( '.hxb-row' ).nth( 1 ).click();
await page.click( 'button[role=tab]:has-text("Add")' );
await page.click( '.hxb-tile:has-text("Heading")' );
await page.click( 'button[role=tab]:has-text("Add")' );
await page.locator( '.hxb-tile', { hasText: /^Text$/ } ).click();
await page.click( 'button[role=tab]:has-text("Add")' );
await page.click( '.hxb-tile:has-text("Button")' );
ok( 'widgets in canvas', ( await frame.locator( 'h2.hxb-heading' ).count() ) === 1 && ( await frame.locator( '.hxb-text' ).count() ) === 1 && ( await frame.locator( 'a.hxb-btn' ).count() ) === 1 );

// edit heading text via inspector (button currently selected: select heading in canvas)
await frame.locator( 'h2.hxb-heading' ).click();
const textInput = page.locator( '.hxb-field:has(label:text-is("Text")) input' ).first();
await textInput.fill( 'Hello E2E' );
ok( 'canvas updates live from inspector', ( await frame.locator( 'h2.hxb-heading' ).innerText() ) === 'Hello E2E' );

// text widget: sanitizer strips scripts
await frame.locator( '.hxb-text' ).click();
await page.locator( '.hxb-rt__btn[aria-label="HTML view"]' ).click();
await page.locator( '.hxb-rt__src' ).fill( 'Safe <strong>bold</strong><script>window.__x=1</script><img src=x onerror="window.__y=1">' );
const textHtml = await frame.locator( '.hxb-text' ).innerHTML();
ok( 'preview sanitizes rich text', textHtml.includes( '<strong>bold</strong>' ) && ! textHtml.includes( 'script' ) && ! textHtml.includes( 'onerror' ) && ! textHtml.includes( '<img' ), textHtml );

// container props: select section, change padding + gap on desktop
await page.click( 'button[role=tab]:has-text("Layers")' );
await page.locator( '.hxb-row' ).nth( 0 ).click();
const spacing = page.locator( '.hxb-sec:has(.hxb-sec__head:has-text("Spacing")) .hxb-sec__head, .hxb-sec__head:has-text("spacing")' ).first();
if ( ( await spacing.getAttribute( 'aria-expanded' ) ) !== 'true' ) { await spacing.click(); }
const padField = page.locator( '.hxb-field:has(label:text-is("Padding")) input' ).first();
await padField.fill( '77px' );
let pad = await frame.locator( 'section.hxb-c' ).evaluate( ( el ) => getComputedStyle( el ).paddingTop );
ok( 'desktop padding applied', pad === '77px', pad );
await padField.fill( 'abc' );
ok( 'invalid value shows error', ( await page.locator( '.hxb-error' ).count() ) === 1 );
await padField.fill( '77px' );

// responsive: mobile override
await page.click( 'button[aria-label="Mobile"]' );
await page.waitForFunction( () => document.querySelector( '.hxb-frame' ).getBoundingClientRect().width < 450 );
const frameWidth = await page.locator( '.hxb-frame' ).evaluate( ( el ) => el.getBoundingClientRect().width );
ok( 'mobile frame is narrow', frameWidth < 450, String( frameWidth ) );
await padField.fill( '9px' );
pad = await frame.locator( 'section.hxb-c' ).evaluate( ( el ) => getComputedStyle( el ).paddingTop );
ok( 'mobile padding override applied in iframe', pad === '9px', pad );
ok( 'override can be reset', ( await page.locator( '.hxb-field.is-overridden .hxb-link' ).count() ) >= 1 );
await page.click( 'button[aria-label="Desktop"]' );
await page.waitForFunction( () => document.querySelector( '.hxb-frame' ).getBoundingClientRect().width > 800 );
pad = await frame.locator( 'section.hxb-c' ).evaluate( ( el ) => getComputedStyle( el ).paddingTop );
ok( 'desktop padding intact after mobile edit', pad === '77px', pad );

// padding and margin of one side: hidden until asked for, over the common value, per device
const side = ( prop, name ) => page.locator( '.hxb-field', { has: page.locator( `:scope > .hxb-field__head label:text-is("${ prop }")` ) } ).locator( '.hxb-sides .hxb-field', { hasText: name } ).locator( 'input' );
const box = ( prop ) => frame.locator( 'section.hxb-c' ).evaluate( ( el, p ) => [ 'Top', 'Right', 'Bottom', 'Left' ].map( ( s ) => getComputedStyle( el )[ p + s ] ).join( ' ' ), prop );
await page.locator( '.hxb-row' ).nth( 0 ).click();
ok( 'single sides are folded at first', ( await page.locator( '.hxb-sides__toggle' ).count() ) === 2 && ( await page.locator( '.hxb-sides__grid' ).count() ) === 0 );
await page.locator( '.hxb-sides__toggle' ).nth( 0 ).click();
ok( 'an empty side shows the common value', ( await side( 'Padding', 'Left' ).getAttribute( 'placeholder' ) ) === '77px' );
await side( 'Padding', 'Left' ).fill( '5px' );
ok( 'padding of one side', ( await box( 'padding' ) ) === '77px 77px 77px 5px', await box( 'padding' ) );
await page.locator( '.hxb-sides__toggle' ).nth( 1 ).click();
await side( 'Margin', 'Top' ).fill( '13px' );
await side( 'Margin', 'Bottom' ).fill( '21px' );
ok( 'margin of two sides', /^13px \S+ 21px /.test( await box( 'margin' ) ), await box( 'margin' ) );
await page.click( 'button[aria-label="Mobile"]' );
await page.waitForFunction( () => document.querySelector( '.hxb-frame' ).getBoundingClientRect().width < 450 );
ok( 'mobile: common value replaces the desktop side', ( await box( 'padding' ) ) === '9px 9px 9px 9px', await box( 'padding' ) );
await page.locator( '.hxb-sides__toggle' ).nth( 1 ).click();
ok( 'mobile: an empty side shows the desktop side', ( await side( 'Margin', 'Top' ).getAttribute( 'placeholder' ) ) === '13px' );
await page.click( 'button[aria-label="Desktop"]' );
await page.waitForFunction( () => document.querySelector( '.hxb-frame' ).getBoundingClientRect().width > 800 );
ok( 'sides in use are open when the element is shown again', ( await page.locator( '.hxb-sides__grid' ).count() ) === 2 );
await side( 'Padding', 'Left' ).fill( '' );
ok( 'emptied side follows the common value', ( await box( 'padding' ) ) === '77px 77px 77px 77px', await box( 'padding' ) );

// undo / redo
await page.locator( '.hxb-row' ).nth( 0 ).click();
const before = await page.locator( '.hxb-row' ).count();
await page.keyboard.press( 'Delete' );
ok( 'delete via keyboard', ( await page.locator( '.hxb-row' ).count() ) < before );
await page.keyboard.press( 'Control+z' );
ok( 'undo restores', ( await page.locator( '.hxb-row' ).count() ) === before );
await page.keyboard.press( 'Control+Shift+z' );
ok( 'redo removes again', ( await page.locator( '.hxb-row' ).count() ) < before );
await page.keyboard.press( 'Control+z' );

// drag & drop in layers: move button row above the heading row
const rows = page.locator( '.hxb-row' );
const labels = async () => ( await rows.allInnerTexts() ).map( ( s ) => s.replace( /[▾▸]/g, '' ).trim().split( '\n' )[ 0 ] );
const l0 = await labels();
const btnIdx = l0.findIndex( ( l ) => l.startsWith( 'Button' ) );
const headIdx = l0.findIndex( ( l ) => l.startsWith( 'Heading' ) );
await rows.nth( btnIdx ).dragTo( rows.nth( headIdx ), { targetPosition: { x: 60, y: 3 } } );
const l1 = await labels();
ok( 'drag&drop reorders layers', l1.findIndex( ( l ) => l.startsWith( 'Button' ) ) < l1.findIndex( ( l ) => l.startsWith( 'Heading' ) ), JSON.stringify( [ l0, l1 ] ) );

// canvas template + save (confirm dialog about replacing content)
const layout = async ( v ) => { await page.click( '.hxb-more summary' ); const s = page.locator( '.hxb-more__tpl select' ); if ( v ) { await s.selectOption( v ); } const now = await s.inputValue(); await page.keyboard.press( 'Escape' ); return now; };
await layout( 'canvas' );
await page.screenshot( { path: 'shot_editor.png' } );
await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
ok( 'replace-content confirm shown', dialogs.some( ( d ) => d.includes( 'already has content' ) ), JSON.stringify( dialogs ) );
ok( 'saved status', true );

// front-end
const res = await ctx.request.get( `${BASE}/?page_id=${ID}` );
const html = await res.text();
ok( 'front: contains edited heading', html.includes( 'Hello E2E' ) );
ok( 'front: canvas body class', html.includes( 'hxb-canvas' ) );
ok( 'front: old content replaced', ! html.includes( 'Old content that must be backed up' ) );
ok( 'front: no script from text widget', ! /<script[^>]*>[^<]*window\.__x/.test( html ) && ! html.includes( 'window.__y' ) );
ok( 'front: per-post css linked', html.includes( `post-${ID}.css` ) );
const cssUrl = html.match( new RegExp( `href='([^']*post-${ID}\\.css[^']*)'` ) )[ 1 ];
const css = await ( await ctx.request.get( cssUrl ) ).text();
ok( 'front css has desktop + mobile rules', css.includes( 'padding:77px' ) && css.includes( 'padding:9px' ) && css.includes( '@media (max-width:768px)' ), css );

// reload editor: state persisted
await page.goto( `${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}` );
await page.waitForSelector( '.hxb-row' );
ok( 'reload: layers persisted', ( await page.locator( '.hxb-row' ).count() ) >= 5, String( await page.locator( '.hxb-row' ).count() ) );
ok( 'reload: template persisted', ( await layout() ) === 'canvas' );
ok( 'preview iframe loads theme stylesheet', ( await page.frameLocator( 'iframe' ).locator( 'link[href*="/themes/"]' ).count() ) >= 1 );
ok( 'reload: heading text persisted', ( await page.frameLocator( 'iframe' ).locator( 'h2.hxb-heading' ).innerText() ) === 'Hello E2E' );
// wide template: theme header/footer kept
await layout( 'wide' );
await page.click( '.hxb-btn-primary' );
await page.waitForFunction( () => document.querySelector( '.hxb-status' ).textContent.trim() === 'Saved' );
const html2 = await ( await ctx.request.get( `${BASE}/?page_id=${ID}&x=2` ) ).text();
ok( 'front wide: body class + wrapper', html2.includes( 'hxb-wide' ) && html2.includes( 'hxb-wide-main' ) && ! html2.includes( 'hxb-canvas' ) );
ok( 'front wide: theme header and footer present', /<header|id="branding"|id="masthead"/.test( html2 ) && /<footer|id="colophon"/.test( html2 ) );
await page.screenshot( { path: 'shot_reload.png' } );

console.log( 'HTTP >=400:', JSON.stringify( bad ) );
ok( 'no page JS errors', errors.filter( ( e ) => ! e.startsWith( 'console: Failed to load resource' ) ).length === 0, JSON.stringify( errors ) );
await browser.close();
console.log( fail ? `\n${fail} FAILED` : '\nE2E: all passed' );
process.exit( fail ? 1 : 0 );
