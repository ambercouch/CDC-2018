import {chromium, origin, output} from './browser.mjs';
import assert from 'node:assert/strict';import {writeFile} from 'node:fs/promises';
const b=await chromium.launch();const c=await b.newContext({ignoreHTTPSErrors:true});const p=await c.newPage();const base=origin;const report={};
await p.goto(base+'/lp/new-patients/',{waitUntil:'networkidle'});
report.images=await p.locator('img').evaluateAll(ns=>ns.map(n=>({alt:n.alt,loaded:n.complete&&n.naturalWidth>0})));assert.ok(report.images.every(i=>i.loaded&&i.alt));
report.unlabelled=await p.locator('input:not([type=hidden]):not([type=submit])').evaluateAll(ns=>ns.filter(n=>!n.labels?.length).map(n=>n.name));assert.equal(report.unlabelled.length,0);
await p.keyboard.press('Tab');report.firstFocus=await p.evaluate(()=>document.activeElement.textContent);assert.match(report.firstFocus,/Skip to content/);
await p.keyboard.press('Enter');assert.equal(await p.evaluate(()=>document.activeElement.id),'main');
report.widths={};for(const w of [320,390,768,1440]){await p.setViewportSize({width:w,height:900});report.widths[w]=await p.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,h1:document.querySelectorAll('h1').length}));assert.equal(report.widths[w].overflow,false);}
await p.evaluate(()=>{document.activeElement.blur();window.scrollTo({top:0,behavior:'instant'})});await p.setViewportSize({width:1440,height:1000});await p.screenshot({path:output+'/desktop.png',fullPage:true});await p.screenshot({path:output+'/desktop-top.png'});await p.setViewportSize({width:390,height:844});await p.screenshot({path:output+'/mobile.png',fullPage:true});await p.screenshot({path:output+'/mobile-top.png'});
report.sitemaps=[];const queue=['/sitemap_index.xml','/wp-sitemap.xml','/sitemap.xml'];const seen=new Set();
while(queue.length&&seen.size<30){const path=queue.shift();if(seen.has(path))continue;seen.add(path);const r=await c.request.get(base+path);const xml=await r.text();report.sitemaps.push({path,status:r.status(),containsCampaign:xml.includes('/lp/new-patients/')});assert.ok(!xml.includes('/lp/new-patients/'));for(const m of xml.matchAll(/<loc>([^<]+\.xml)<\/loc>/g)){const url=new URL(m[1]);if(url.origin===base)queue.push(url.pathname);}}
const home=await c.request.get(base+'/');const html=await home.text();report.homeLinksCampaign=html.includes('/lp/new-patients/');assert.equal(report.homeLinksCampaign,false);
const robots=await c.request.get(base+'/robots.txt');report.robotsTxt=await robots.text();
const adsbot=await c.request.get(base+'/lp/new-patients/',{headers:{'User-Agent':'AdsBot-Google (+http://www.google.com/adsbot.html)'}});report.adsbotStatus=adsbot.status();assert.equal(adsbot.status(),200);
await writeFile(output+'/exclusions.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));await b.close();
