import { chromium } from 'playwright-core';
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099'; let fails=0; const ok=(n,c,d='')=>{console.log((c?'ok    ':'FAIL  ')+n+(c?'':' '+d)); if(!c) fails++;};
import { execSync } from 'node:child_process';
// fresh page with original content (builder takes over -> backup)
const ID=execSync('php mkpage.php 2>/dev/null',{encoding:'utf8'}).trim();
const b=await chromium.launch({executablePath: process.env.HEXA_CHROME || undefined,args:['--no-sandbox']});
const ctx=await b.newContext({viewport:{width:1400,height:900},permissions:[]}); const page=await ctx.newPage();
const errs=[]; page.on('pageerror',e=>errs.push(String(e))); const dialogs=[]; page.on('dialog',d=>{dialogs.push(d.message()); d.accept();});
await page.goto(BASE+'/wp-login.php'); await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill('#user_login','admin'); await page.fill('#user_pass','admin123'); await page.click('#wp-submit');
const ed=`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}`;
await page.goto(ed); await page.waitForSelector('.hxb-import');
// start from scratch, add preset + heading
await page.click('.hxb-import >> text=Start from scratch');
await page.click('.hxb-tab:has-text("Add")'); await page.click('.hxb-tile >> text=1 column');
await page.click('.hxb-tile >> text=Heading'); await page.waitForTimeout(300);
const frame=page.frameLocator('iframe');
ok('heading added', (await frame.locator('h2.hxb-heading').count())===1);
// copy/paste via keyboard (heading selected after add)
await page.keyboard.press('Control+c'); await page.keyboard.press('Control+v'); await page.waitForTimeout(300);
ok('ctrl+c / ctrl+v duplicates heading', (await frame.locator('h2.hxb-heading').count())===2);
// paste button + clipboard persisted in localStorage
ok('clipboard stored in localStorage', await page.evaluate(()=>!!localStorage.getItem('hexa_clipboard')));
await page.click('.hxb-inspector__actions button[aria-label="Paste"]'); await page.waitForTimeout(300);
ok('paste button adds a third heading', (await frame.locator('h2.hxb-heading').count())===3);
// cut
await page.keyboard.press('Control+x'); await page.waitForTimeout(300);
ok('ctrl+x removes selected', (await frame.locator('h2.hxb-heading').count())===2);
// unknown widget in clipboard is dropped
await page.evaluate(()=>localStorage.setItem('hexa_clipboard',JSON.stringify({v:1,node:{id:'x1',type:'widget',widget:'pro/unknown',data:{}}})));
await page.reload(); await page.waitForSelector('.hxb-import');
await page.click('.hxb-import >> text=Start from scratch');
await page.click('.hxb-tab:has-text("Add")'); await page.click('.hxb-tile >> text=1 column'); await page.waitForTimeout(300);
await page.keyboard.press('Control+v'); await page.waitForTimeout(300);
await page.click('.hxb-tab:has-text("Layers")'); const rows=await page.locator('.hxb-row').count(); ok('unknown widget in clipboard is ignored', rows===1, 'rows='+rows);
// Style panel
await page.click('.hxb-tab:has-text("Style")');
await page.waitForSelector('.hxb-style');
const before=await frame.locator('.hxb-btn').count();
const primary=page.locator('.hxb-tokrow input[type=text]').first();
await primary.fill('#ff0000');
ok('save styles enabled after change', await page.locator('.hxb-style__foot .hxb-btn-primary').isEnabled());
await page.click('.hxb-style__foot .hxb-btn-primary');
await page.waitForSelector('.hxb-style__msg');
ok('styles saved message', /saved/i.test(await page.locator('.hxb-style__msg').innerText()));
const rootCss=await frame.locator('body').evaluate(()=>getComputedStyle(document.documentElement).getPropertyValue('--hxb-color-primary').trim());
ok('canvas picks up new token live', rootCss==='#ff0000', rootCss);
// invalid value is flagged and save disabled
await primary.fill('not-a-color');
ok('invalid token disables save', await page.locator('.hxb-style__foot .hxb-btn-primary').isDisabled());
await primary.fill('#2563eb'); await page.click('.hxb-style__foot .hxb-btn-primary'); await page.waitForSelector('.hxb-style__msg');
// save layout -> backup + history + restore
await page.click('.hxb-tab:has-text("Add")'); await page.click('.hxb-tile >> text=Heading'); await page.waitForTimeout(300);
await page.click('.hxb-tab:has-text("Layers")');
await page.click('.hxb-top__right .hxb-btn-primary'); await page.waitForFunction(()=>document.querySelector('.hxb-status').textContent.trim()==='Saved');
await page.goto(ed); await page.waitForSelector('.hxb-row');
ok('More menu present after takeover', (await page.locator('.hxb-more').count())===1);
await page.click('.hxb-more summary');
ok('history link present', (await page.locator('.hxb-more__menu a').count())===1);
await Promise.all([ page.waitForURL(/post\.php/,{timeout:20000,waitUntil:'commit'}), page.click('.hxb-more__menu button:has-text("Restore")') ]);
ok('restore confirm shown', dialogs.some(d=>/Restore the original/.test(d)), JSON.stringify(dialogs));
const front=await (await ctx.request.get(`${BASE}/?page_id=${ID}&x=9`)).text();
ok('front shows original content again', front.includes('Old content that must be backed up') && !/<h2 class="hxb-w hxb-heading[^"]*"><\/h2>/.test(front));
// builder re-enable keeps layout
await page.goto(ed); await page.waitForSelector('.hxb-row');
ok('layout kept after restore', (await page.locator('.hxb-row').count())>=2);

// --- hardening: hostile clipboard ---
const ID2=execSync('php mkpage.php 2>/dev/null',{encoding:'utf8'}).trim();
await page.goto(`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID2}`); await page.waitForSelector('.hxb-import'); await page.click('.hxb-import >> text=Start from scratch');
await page.click('.hxb-tab:has-text("Add")'); await page.click('.hxb-tile >> text=1 column'); await page.waitForTimeout(300);
let deep={id:'leaf',type:'widget',widget:'hxb/heading',data:{text:'DEEP',tag:'h2'}};
for(let i=0;i<20;i++) deep={id:'d'+i,type:'container',props:{display:'flex'},children:[deep]};
await page.evaluate((deep)=>localStorage.setItem('hexa_clipboard',JSON.stringify({v:1,node:deep})),deep);
await page.keyboard.press('Control+v'); await page.waitForTimeout(400);
ok('deep clipboard: refused with message (selection inside 1 column)', /too deep/i.test(await page.locator('.hxb-toast, .hxb-error, [role=alert]').first().innerText().catch(()=> '')) || (await frame.locator('h2.hxb-heading').count())===0);
await page.evaluate(()=>{ const n={id:'x'.repeat(40),type:'container',props:{display:'flex;background:url(//evil)','padding':'1px;color:red','justify':'center'},responsive:{mobile:{padding:'<img src=x onerror=alert(1)>'}},children:[
 {id:'w1',type:'widget',widget:'hxb/text',data:{content:'<p onclick="alert(1)">ok</p><script>window.__pwn=1</script><img src=x onerror="window.__pwn=2">'}},
 {id:'w2',type:'widget',widget:'hxb/button',data:{text:'Go',url:'javascript:window.__pwn=3',style:'primary'}},
 {id:'w3',type:'widget',widget:'hxb/heading',data:{text:{evil:1},tag:'script'}}]};
 localStorage.setItem('hexa_clipboard',JSON.stringify({v:1,node:n})); });
await page.keyboard.press('Control+Escape'); 
await page.keyboard.press('Control+v'); await page.waitForTimeout(800);
const html=await frame.locator('body').innerHTML();
ok('hostile paste: no script/inline handlers in canvas', !/<script|onerror|onclick/i.test(html.replace(/<style[\s\S]*?<\/style>/g,'')), html.slice(0,300));
ok('hostile paste: window.__pwn never set', (await frame.locator('body').evaluate(()=>window.__pwn))===undefined);
const href=await frame.locator('a.hxb-btn').first().getAttribute('href').catch(()=>null);
ok('hostile paste: javascript: URL removed', !href || !/^javascript:/i.test(href), String(href));
ok('no js errors', errs.length===0, errs.join(' | '));
await b.close(); console.log(fails?'FAILED':'stage3 e2e: all passed');
