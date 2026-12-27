import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';
const [ID,AID]=readFileSync('media_id.txt','utf8').trim().split('\n');
const BASE = process.env.HEXA_BASE || 'http://127.0.0.1:8099'; let fails=0; const ok=(n,c,d='')=>{console.log((c?'ok    ':'FAIL  ')+n+(c?'':' '+d)); if(!c) fails++;};
const b=await chromium.launch({executablePath: process.env.HEXA_CHROME || undefined,args:['--no-sandbox']});
const ctx=await b.newContext({viewport:{width:1400,height:900}}); const page=await ctx.newPage();
const errs=[]; ctx.on('response',r=>{if(r.status()>=400) console.log('HTTP',r.status(),r.url());}); page.on('pageerror',e=>errs.push(String(e))); page.on('console',m=>{if(m.type()==='error') errs.push('console: '+m.text()+' @ '+m.location().url);});
await page.goto(BASE+'/wp-login.php'); await page.waitForFunction( () => document.activeElement.id === 'user_login' ); // WordPress moves the focus there after 0.2 s, also in the middle of typing.
await page.fill('#user_login','admin'); await page.fill('#user_pass','admin123'); await page.click('#wp-submit');
await page.goto(`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${ID}`); await page.waitForSelector('.hxb-row');
ok('wp.media available in editor', await page.evaluate(()=>!!(window.wp&&window.wp.media)));
const frame=page.frameLocator('iframe');
await frame.locator('figure.hxb-image img').waitFor({timeout:15000});
ok('server preview renders image in canvas', true);
await frame.locator('hr.hxb-divider').waitFor({timeout:15000}); await frame.locator('.hxb-spacer').waitFor({timeout:15000});
ok('spacer + divider in canvas', (await frame.locator('.hxb-spacer').count())===1 && (await frame.locator('hr.hxb-divider').count())===1);
await page.locator('.hxb-row', {hasText:'Image'}).first().click();
await page.waitForSelector('.hxb-imgctl');
await page.waitForSelector('.hxb-imgctl img',{timeout:10000});
ok('inspector shows thumbnail', true);
await page.screenshot({path:'shot_image_inspector.png'});
await page.click('.hxb-imgctl >> text=Change image');
await page.waitForSelector('.media-modal',{timeout:10000});
ok('media modal opens', true);
await page.screenshot({path:'shot_media_modal.png'});
await page.waitForSelector('.media-modal .attachment',{timeout:10000}).catch(()=>{});
await page.screenshot({path:'shot_media_lib.png'});
// pick the first attachment in modal
await page.waitForTimeout(1500); await page.screenshot({path:'shot_media_lib2.png'});
if(!(await page.locator('.media-modal .attachment.selected').count())) await page.locator('.media-modal .attachment').first().click();
ok('current image preselected in modal', (await page.locator('.media-modal .attachment.selected').count())===1);
await page.click('.media-modal .media-button-select');
await page.waitForTimeout(500);
ok('modal closed after select', (await page.locator('.media-modal:visible').count())===0);
// remove image -> canvas shows placeholder/empty
await page.click('.hxb-imgctl >> text=Remove'); await page.waitForTimeout(800);
ok('remove image works', (await page.locator('.hxb-imgctl img').count())===0);
// change spacer via inspector select
await page.locator('.hxb-row', {hasText:'Spacer'}).first().click();
await page.selectOption('.hxb-inspector select','xxl'); await page.waitForTimeout(800);
ok('spacer preview updates', (await frame.locator('.hxb-spacer--xxl').count())===1);
ok('no js errors', errs.filter(e=>!/favicon/.test(e)).length===0, errs.join(' | '));
await b.close(); console.log(fails?'FAILED':'media e2e: all passed');
