import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099', ID=readFileSync('imp_id.txt','utf8').trim();
let fails=0; const ok=(n,c,d='')=>{console.log((c?'ok    ':'FAIL  ')+n+(c?'':' '+d)); if(!c) fails++;};
const b=await chromium.launch({executablePath: process.env.HEXA_CHROME || undefined,args:['--no-sandbox']});
const ctx=await b.newContext({viewport:{width:1400,height:900}}); const page=await ctx.newPage();
const errs=[]; page.on('pageerror',e=>errs.push(String(e))); const dialogs=[]; page.on('dialog',d=>{dialogs.push(d.message()); d.accept();});
await page.goto(BASE+'/wp-login.php'); await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill('#user_login','admin'); await page.fill('#user_pass','admin123'); await page.click('#wp-submit');
await page.goto(`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}`);
await page.waitForSelector('.hxb-import');
ok('banner shown for page with content', true);
await page.screenshot({path:'shot_import_banner.png'});
await page.click('.hxb-import .hxb-btn-primary');
await page.waitForSelector('.hxb-row');
ok('banner hidden after import', (await page.locator('.hxb-import').count())===0);
const labels=await page.locator('.hxb-row').allInnerTexts();
ok('layers created from content', labels.length>=2, JSON.stringify(labels));
const frame=page.frameLocator('iframe');
const txt=await frame.locator('.hxb-text').first().innerText();
ok('canvas shows imported text', txt.includes('Cześć') && txt.includes('Firma XYZ') && txt.includes('Dobrej zabawy'), txt);
await page.screenshot({path:'shot_import_done.png'});
// undo returns to empty
await page.keyboard.press('Control+z'); // focus might be in page body
await page.waitForTimeout(300);
const emptyAfterUndo = await frame.locator('.hxb-ed-empty-state').count();
ok('undo restores empty tree', emptyAfterUndo===1);
await page.keyboard.press('Control+Shift+z'); await page.waitForTimeout(300);
await page.click('.hxb-btn-primary:has-text("Save"), .hxb-top__right .hxb-btn-primary');
await page.waitForFunction(()=>document.querySelector('.hxb-status').textContent.trim()==='Saved');
ok('replace-content confirm shown', dialogs.some(d=>d.includes('already has content')));
const html=await (await ctx.request.get(`${BASE}/?page_id=${ID}&x=1`)).text();
ok('front shows imported content', html.includes('Cześć') && html.includes('Firma XYZ') && html.includes('hxb-text'));
// reopen: no banner now
await page.goto(`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}`); await page.waitForSelector('.hxb-row');
ok('no banner after builder owns the page', (await page.locator('.hxb-import').count())===0);
ok('no js errors', errs.length===0, errs.join('|'));
await b.close(); console.log(fails?'FAILED':'import e2e: all passed');
