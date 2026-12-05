import { chromium } from 'playwright-core';
import { execSync } from 'node:child_process';
const BASE='http://127.0.0.1:8099'; let fails=0; const ok=(n,c,d='')=>{console.log((c?'ok    ':'FAIL  ')+n+(c?'':' '+d)); if(!c) fails++;};
const ID=execSync(`php -r "define('WP_ADMIN',true);require '/home/claude/wptest/wp/wp-load.php'; echo get_option('hexa_s5_id');"`).toString().trim();
const mode=(m)=>execSync(`php -r "require '/home/claude/wptest/wp/wp-load.php'; update_option('hexa_test_lic','${m}');"`);
// seed a tree with a pro widget while active
mode('active');
execSync(`php -r "define('WP_ADMIN',true);require '/home/claude/wptest/wp/wp-load.php'; wp_set_current_user(1); HexaBuilder\\Builder\\Storage::save(${ID},['version'=>2,'root'=>[['id'=>'c1','type'=>'container','props'=>['display'=>'flex'],'children'=>[['id'=>'h1','type'=>'widget','widget'=>'hxb/heading','data'=>['text'=>'Hello','tag'=>'h2']],['id'=>'p1','type'=>'widget','widget'=>'hxb/pro-note','data'=>['text'=>'Premium text']]]]]]);"`);
const b=await chromium.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox']}); const page=await (await b.newContext({viewport:{width:1400,height:900}})).newPage();
const errs=[]; page.on('pageerror',e=>errs.push(String(e)));
await page.goto(BASE+'/wp-login.php'); await page.fill('#user_login','admin'); await page.fill('#user_pass','admin123'); await page.click('#wp-submit');
const open=async()=>{ await page.goto(BASE+'/wp-admin/admin.php?page=hexa-editor&post='+ID); await page.waitForSelector('.hxb-tab'); };
const addTab=async()=>{ await page.click('.hxb-tab:has-text("Add")'); };
// expired
mode('expired'); await open();
ok('expired: banner shown', await page.locator('.hxb-lic.is-expired').count()===1);
await addTab(); const tile=page.locator('.hxb-tile:has-text("Pro Note")');
ok('expired: pro tile disabled', await tile.isDisabled());
ok('expired: free tile enabled', await page.locator('.hxb-tile:has-text("Heading")').isEnabled());
await page.click('.hxb-tab:has-text("Layers")'); await page.locator('.hxb-row:has-text("Pro Note")').first().click();
ok('expired: inspector shows read-only note', await page.locator('.hxb-lic-note').count()===1);
ok('expired: pro fields disabled', await page.locator('.hxb-fieldset input').first().isDisabled());
ok('expired: duplicate disabled', await page.locator('.hxb-inspector__actions button[aria-label="Duplicate"]').isDisabled());
ok('expired: delete still enabled', await page.locator('.hxb-inspector__actions button[aria-label="Delete"]').isEnabled());
// grace
mode('grace'); await open(); ok('grace: banner (warning)', await page.locator('.hxb-lic.is-grace').count()===1);
await addTab(); ok('grace: pro tile enabled', await page.locator('.hxb-tile:has-text("Pro Note")').isEnabled());
// active
mode('active'); await open(); ok('active: no banner', await page.locator('.hxb-lic').count()===0);
await addTab(); ok('active: pro tile enabled', await page.locator('.hxb-tile:has-text("Pro Note")').isEnabled());
// free
mode('none'); await open(); await addTab(); ok('free: pro tile locked with icon', await page.locator('.hxb-tile.is-locked:has-text("Pro Note")').count()===1 && await page.locator('.hxb-tile.is-locked').count()===7);
ok('no JS errors', errs.length===0, errs.join('|'));
mode('active'); await b.close(); process.exit(fails?1:0);
