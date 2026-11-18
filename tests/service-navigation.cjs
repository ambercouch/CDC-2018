/* Run with Node 24; uses the existing shared Playwright installation, no installs. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const { chromium } = require(process.env.CDC_PLAYWRIGHT_PATH || path.join(os.homedir(), 'Tools/ac-timber-browser/node_modules/playwright'));
const origin = process.env.CDC_TEST_ORIGIN || 'https://cathedraldentalclinic.ddev.site';
const output = process.env.CDC_TEST_OUTPUT || '/tmp/cdc-service-navigation-tests';
const targets = [
    {name:'implant', path:'/dental-implant-cardiff/implant-denture/', context:'prosthodontics', parent:'implants', alternate:['nav_menu-42'], defaults:['nav_menu-17','nav_menu-50']},
    {name:'tmj', path:'/private-dentist-cardiff/tmj-syndrome/', context:'facial-aesthetics', parent:'general-dentistry', alternate:['nav_menu-43','nav_menu-44','nav_menu-45'], defaults:['nav_menu-33']}
];
const entries = [
    {path:'/prosthodontics/', item:9124, target:0, context:'prosthodontics'},
    {path:'/dental-implant-cardiff/', item:1960, target:0, context:'implants'},
    {path:'/facial-aesthetics/', item:53548, target:1, context:'facial-aesthetics'},
    {path:'/private-dentist-cardiff/', item:4728, target:1, context:'general-dentistry'}
];
const results = [], errors = [], requests = [], warnings = [];
fs.mkdirSync(output, {recursive:true});
let browser;
async function test(name, fn) {
    try { await fn(); results.push({name,pass:true}); console.log('PASS',name); }
    catch(error) { results.push({name,pass:false,error:error.stack}); console.error('FAIL',name,error.message); }
}
async function context(options={}) {
    const c=await browser.newContext({ignoreHTTPSErrors:true,...options});
    // Isolate navigation from external tracking/embedded video. Preserve actual jQuery/fonts.
    await c.route('**/*',r=>{
        const host=new URL(r.request().url()).hostname;
        if(host===new URL(origin).hostname || /(^|\.)(googleapis\.com|typekit\.net|gstatic\.com|assetcdn\.net)$/.test(host) || (/(^|\.)google\.com$/.test(host) && new URL(r.request().url()).pathname.startsWith('/recaptcha/')))return r.continue();
        return r.abort();
    });
    c.on('page', p=>{
        p.on('pageerror',e=>errors.push({url:p.url(),message:e.message}));
        p.on('console',m=>{if(['warning','error'].includes(m.type()))warnings.push({url:p.url(),message:m.text()});});
        p.on('response',r=>{if(r.status()>=400)requests.push({url:r.url(),status:r.status()});});
        p.on('requestfailed',r=>{if(new URL(r.url()).origin===origin)requests.push({url:r.url(),failure:r.failure()});});
    });
    return c;
}
async function goto(page,url,ready=true) {
    const response=await page.goto(url,{waitUntil:'load',timeout:60000});
    if (response) assert.equal(response.status(),200);
    if(ready)await page.waitForSelector('[data-cdc-menu-ready]',{state:'attached'});
}
async function check(page,target,alternate) {
    const expected=alternate?target.alternate:target.defaults;
    const state=await page.evaluate(()=>{
        const widgets=[...document.querySelectorAll('[data-cdc-context-group]')];
        return {
            visible:widgets.filter(w=>getComputedStyle(w).display!=='none').map(w=>w.id),
            ids:widgets.flatMap(w=>[w.id,...[...w.querySelectorAll('[id]')].map(e=>e.id)]),
            main:document.querySelectorAll('#main').length,
            globalDuplicates:widgets.flatMap(w=>[w.id,...[...w.querySelectorAll('[id]')].map(e=>e.id)]).filter(id=>[...document.querySelectorAll('[id]')].filter(e=>e.id===id).length!==1),
            canonicals:[...document.querySelectorAll('link[rel="canonical"]')].map(e=>e.href),
            meta:[...document.querySelectorAll('meta[property="og:url"]')].map(e=>e.content),
            schema:[...document.querySelectorAll('script[type="application/ld+json"]')].map(e=>e.textContent),
            content:document.querySelector('.page__content').textContent,
            hash:location.hash
        };
    });
    assert.deepEqual(state.visible.sort(),expected.slice().sort());
    assert.equal(new Set(state.ids).size,state.ids.length,'duplicate managed IDs');
    assert.equal(state.main,1);
    assert.deepEqual(state.globalDuplicates,[],'managed IDs collide elsewhere on page');
    assert.ok(state.canonicals.length>0);
    state.canonicals.forEach(c=>assert.equal(c,origin+target.path));
    state.meta.forEach(c=>assert.equal(c,origin+target.path));
    state.schema.forEach(c=>assert.ok(!c.includes('service_context'),'schema context leak'));
    assert.ok(!page.url().includes('#main#'));
    return state;
}
(async()=>{
    browser=await chromium.launch({headless:true});
    try {
        for(const width of [1440,390]) {
            const c=await context({viewport:{width,height:1000}}), page=await c.newPage();
            for(const entry of entries)await test(`entry ${entry.context} ${width}`,async()=>{
                await goto(page,origin+entry.path,false);
                const link=page.locator('#menu-item-'+entry.item+' > a').first();
                const href=await link.getAttribute('href');
                assert.equal(href,origin+targets[entry.target].path+'?service_context='+entry.context+'#main');
                if(width===390){const widget=link.locator('xpath=ancestor::aside');const toggle=widget.locator('.menu__toggle--page');if(await toggle.count())await toggle.click();}
                await link.click();await page.waitForURL(href);await page.waitForSelector('[data-cdc-menu-ready]',{state:'attached'});
                await check(page,targets[entry.target],entry.context===targets[entry.target].context);
                assert.equal(new URL(page.url()).hash,'#main');
                const y=await page.evaluate(()=>({scroll:scrollY,top:document.getElementById('main').getBoundingClientRect().top}));
                assert.ok(y.scroll>0 && Math.abs(y.top)<10,'#main jump failed: '+JSON.stringify(y));
            });
            for(const t of targets) {
                let clean;
                await test(`direct ${t.name} ${width}`,async()=>{await goto(page,origin+t.path+'#main');clean=await check(page,t,false);});
                const invalid=['?service_context=invalid','?service_context[]='+t.context,'?service_context='+t.context+'&service_context='+t.context,'?service_context='+t.context+'&service_context[]=x','?service_context='+targets.find(x=>x!==t).context];
                for(const query of invalid)await test(`fallback ${t.name} ${width} ${query}`,async()=>{await goto(page,origin+t.path+query+'#main');await check(page,t,false);});
                await test(`refresh/history/new tab ${t.name} ${width}`,async()=>{
                    const url=origin+t.path+'?service_context='+t.context+'#main';
                    await goto(page,url);const alternate=await check(page,t,true);assert.equal(alternate.content,clean.content);
                    await page.reload({waitUntil:'load'});await check(page,t,true);
                    await goto(page,origin+t.path+'#main');await page.goBack({waitUntil:'load'});await check(page,t,true);
                    await page.goForward({waitUntil:'load'});await check(page,t,false);
                    const tab=await c.newPage();await goto(tab,url);await check(tab,t,true);await tab.close();
                    // Same-document popstate, also used by back/forward cache restoration.
                    await page.evaluate(context=>{history.pushState({},'', '?service_context='+context+'#main');dispatchEvent(new PopStateEvent('popstate'));},t.context);
                    await check(page,t,true);
                });
                await test(`keyboard/toggles ${t.name} ${width}`,async()=>{
                    await goto(page,origin+t.path+'?service_context='+t.context+'#main');
                    for(const id of t.alternate){const widget=page.locator('#'+id);const button=widget.locator('button.menu__toggle--page');const menu=widget.locator('ul.menu');
                        assert.equal(await button.getAttribute('aria-controls'),await menu.getAttribute('id'));
                        if(width===390){assert.equal(await button.getAttribute('aria-expanded'),'false');assert.equal(await menu.evaluate(el=>el.hidden),true);await button.focus();await page.keyboard.press('Enter');assert.equal(await button.getAttribute('aria-expanded'),'true');await page.keyboard.press('Tab');assert.ok(await menu.evaluate(el=>el.contains(document.activeElement)));await button.focus();await page.keyboard.press('Space');assert.equal(await menu.evaluate(el=>el.hidden),true);}
                        else assert.equal(await button.isVisible(),false);
                    }
                    if(width===390){
                        await page.setViewportSize({width:1000,height:1000});
                        await page.waitForFunction(ids=>ids.every(id=>document.querySelector('#'+id+' button').hidden),t.alternate);
                        for(const id of t.alternate){assert.equal(await page.locator('#'+id+' button').isVisible(),false);assert.equal(await page.locator('#'+id+' ul.menu').evaluate(el=>el.hidden),false);}
                        await page.setViewportSize({width,height:1000});
                        await page.waitForFunction(ids=>ids.every(id=>document.querySelector('#'+id+' ul.menu').hidden),t.alternate);
                        for(const id of t.alternate)assert.equal(await page.locator('#'+id+' ul.menu').evaluate(el=>el.hidden),true);
                    }
                    const hiddenFocus=await page.evaluate(()=>[...document.querySelectorAll('[data-cdc-context-group] a')].filter(a=>!a.getClientRects().length).some(a=>{a.focus();return document.activeElement===a;}));
                    assert.equal(hiddenFocus,false,'hidden links can receive focus');
                    await page.screenshot({path:path.join(output,`${t.name}-${width}.png`),fullPage:true});
                });
            }
            await test(`unrelated page ${width}`,async()=>{await goto(page,origin+'/private-dentist-cardiff/?service_context=facial-aesthetics#main',false);assert.equal(await page.locator('[data-cdc-context-group]').count(),0);assert.equal(await page.locator('#nav_menu-33').isVisible(),true);});
            await test(`separate TMJ page untouched ${width}`,async()=>{await goto(page,origin+'/facial-aesthetics/botox/tmj/?service_context=facial-aesthetics#main',false);assert.equal(await page.locator('[data-cdc-context-group]').count(),0);assert.equal(await page.locator('#post-24219').count(),1);});
            await c.close();
        }
        for(const width of [1440,390]) {
            const c=await context({javaScriptEnabled:false,viewport:{width,height:1000}}),p=await c.newPage();
            for(const t of targets)for(const query of ['', '?service_context='+t.context])await test(`no JS ${t.name} ${width} ${query}`,async()=>{await goto(p,origin+t.path+query+'#main',false);await check(p,t,false);assert.equal(await p.locator('#'+t.defaults[0]+' ul.menu > li > a').first().isVisible(),true);});
            await c.close();
        }
        // Fulfil every document navigation with EXACTLY the clean response bytes.
        // This deliberately models an upstream cache ignoring service_context.
        for(const t of targets)await test(`identical cached HTML / repeated alternation ${t.name}`,async()=>{
            const c=await context(),p=await c.newPage();
            const response=await c.request.get(origin+t.path);assert.equal(response.status(),200);
            const html=await response.text();fs.writeFileSync(path.join(output,t.name+'-cached.html'),html);
            await p.addInitScript(({alternate,defaults,context})=>{
                window.cdcWrongMenuFrames=[];
                function sample(){const params=new URLSearchParams(location.search),values=params.getAll('service_context');const alt=values.length===1&&values[0]===context;const wrong=alt?defaults:alternate;for(const id of wrong){const el=document.getElementById(id);if(el&&getComputedStyle(el).display!=='none')window.cdcWrongMenuFrames.push(id);}requestAnimationFrame(sample)}requestAnimationFrame(sample);
            },t);
            await p.route(origin+t.path+'*',r=>r.request().isNavigationRequest()?r.fulfill({body:html,contentType:'text/html'}):r.continue());
            for(const token of [t.context,t.parent,t.context,'invalid',t.context,'',t.context,t.parent]){
                await goto(p,origin+t.path+(token?'?service_context='+token:'')+'#main');await check(p,t,token===t.context);assert.deepEqual(await p.evaluate(()=>window.cdcWrongMenuFrames),[],'wrong menu flashed');
            }
            await c.close();
        });
        await test('no new JavaScript or first-party request errors',async()=>{
            assert.deepEqual(errors.filter(e=>e.message!=='wp.customize is not a function'),[]);
            assert.deepEqual(requests.filter(r=>new URL(r.url).origin===origin),[]);
        });
    } finally {
        await browser.close();
        fs.writeFileSync(path.join(output,'results.json'),JSON.stringify({results,errors,requests,warnings},null,2));
        console.log(`${results.filter(r=>r.pass).length}/${results.length} checks passed. Results: ${output}`);
        if(results.some(r=>!r.pass))process.exitCode=1;
    }
})().catch(e=>{console.error(e);process.exitCode=1});
