import assert from 'node:assert/strict';
import {chromium,webkit} from 'playwright-core';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
const engine=process.env.MIDIA_BROWSER||'chromium';
const browser=engine==='webkit'?await webkit.launch({headless:true}):await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
const errors=[];page.on('pageerror',e=>errors.push(e.message));
async function ready(){await page.waitForFunction(()=>document.getElementById('message')?.textContent!=='Processando…');}
async function login(){await page.getByLabel('E-mail').fill('admin@example.invalid');await page.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');await page.getByRole('button',{name:'Entrar',exact:true}).click();await page.locator('#gestorHome').waitFor();await ready();}
async function home(){await page.getByRole('button',{name:'Início',exact:true}).click();await page.locator('#gestorHome').waitFor();await ready();}
async function openCompany(name='Bigao'){await page.locator('#homeCompanyList .company-title').filter({hasText:name}).click();await page.getByRole('heading',{name,exact:true}).waitFor();await ready();}
async function tab(id){await page.locator('.local-tile[data-id="'+id+'"]').click();await ready();}
async function noOverflow(){const v=page.viewportSize();assert.ok(await page.evaluate(w=>document.documentElement.scrollWidth<=w+1&&innerWidth<=w+1,v.width),'Horizontally overflowing viewport');}
async function arts(sel){const es=page.locator(sel+' img.art:visible');assert.ok(await es.count()>0);await page.waitForFunction(sel=>Array.from(document.querySelectorAll(sel+' img.art')).filter(e=>e.getClientRects().length).every(e=>e.complete&&e.naturalWidth>=200),sel);assert.ok(await es.evaluateAll(els=>els.every(e=>{const b=e.getBoundingClientRect(),s=getComputedStyle(e);return b.width>=30&&Math.abs(b.width-b.height)<=2&&s.objectFit==='contain'&&s.mixBlendMode==='normal'})));}
async function periodFits(){assert.ok(await page.locator('.finance-period').evaluate(e=>{const r=e.getBoundingClientRect(),a=e.querySelector('input').getBoundingClientRect();return a.left>=r.left-1&&a.right<=r.right+1&&a.width>0}));}
try{
 await page.goto(root);await login();
 assert.equal(await page.locator('.home-stat').count(),3);
 assert.equal(await page.locator('.tabs,.gestor-tile').count(),0);
 assert.equal(await page.locator('#homeCompanyList .company-title').count(),2);
 await arts('#gestorHome');await noOverflow();
 assert.notEqual(await page.locator('.brand-symbol').evaluate(e=>getComputedStyle(e).animationName),'none');
 await page.locator('#homeSearch').fill('Bigao');assert.equal(await page.locator('#homeCompanyList .company-title').count(),1);
 await openCompany();assert.equal(await page.locator('.local-actions .local-tile').count(),2);assert.equal(await page.locator('.tabs').count(),0);await arts('#app');
 await tab('midias');await page.getByRole('heading',{name:'Mídias enviadas',exact:false}).waitFor();await noOverflow();await page.getByRole('button',{name:'‹ Bigao',exact:true}).click();
 await tab('tvs');await page.locator('.tv-list-card').first().waitFor();await noOverflow();
 await page.locator('.pair-panel summary').click();await page.getByLabel('Código da TV').waitFor();
 await page.locator('.tv-list-card').first().click();await page.locator('.tv-detail-status').waitFor();await noOverflow();
 await page.locator('.display-settings summary').click();assert.equal(await page.locator('.display-profile .mode-illustration').count(),3);
 assert.equal(await page.locator('form[data-form=device_playlist]').count(),1);
 await page.getByRole('button',{name:'‹ Televisões',exact:true}).click();await tab('shared');
 await page.locator('#playlist').waitFor();assert.ok(await page.locator('#playlist').innerText().then(t=>t.includes('Oferta almoço')));await noOverflow();
 await page.getByRole('button',{name:'‹ Televisões',exact:true}).click();await page.getByRole('button',{name:'‹ Bigao',exact:true}).click();await home();
 await page.locator('.home-stat[data-id=central]').click();await page.getByText('Bigao · TV Sala',{exact:true}).waitFor();await ready();await noOverflow();
 await page.getByRole('button',{name:'Reconectar',exact:true}).first().click();await page.locator('#actionDialog[open]').waitFor();await arts('#actionDialog');await page.locator('#actionDialog').getByRole('button',{name:'Cancelar',exact:true}).click();
 await page.getByRole('button',{name:'Abrir televisão',exact:true}).first().click();await page.locator('.tv-detail-status').waitFor();await page.getByRole('button',{name:'‹ Televisões',exact:true}).click();await page.getByRole('button',{name:'‹ Bigao',exact:true}).click();await home();
 await page.locator('.home-stat[data-id=finance]').first().click();await page.getByRole('heading',{name:'Mensalidade por televisão'}).waitFor();await ready();await arts('#app');await noOverflow();await periodFits();
 assert.equal(await page.locator('.finance-metric img.art').evaluateAll(es=>new Set(es.map(e=>e.getAttribute('src'))).size),6);
 await home();
 await page.getByRole('button',{name:'⚙ Configurações',exact:true}).click();await page.locator('.gestor-tile[data-id=noticias]').click();await page.getByRole('heading',{name:'Notícias nas TVs'}).waitFor();await ready();await noOverflow();
 await page.getByRole('button',{name:'Configurações',exact:false}).first().click();await page.locator('.gestor-tile[data-id=divulgacao]').click();await page.getByRole('heading',{name:'Divulgação MídiaTV'}).waitFor();await ready();await noOverflow();
 await page.getByRole('button',{name:'Configurações',exact:false}).first().click();await home();
 // Test QR-link handoff: company is explicitly selected before submitting.
 await page.goto(root+'/?pair=12345678');await page.locator('#gestorHome').waitFor();await page.getByText('QR Code recebido').waitFor();await page.locator('#homeCompanyList .company-title').filter({hasText:'Bigao'}).click();await page.getByLabel('Código da TV').waitFor();assert.equal(await page.getByLabel('Código da TV').inputValue(),'12345678');
 await page.getByRole('button',{name:'‹ Bigao',exact:true}).click();await home();await page.getByRole('button',{name:'Cancelar pareamento'}).click();
 await page.setViewportSize({width:320,height:780});await noOverflow();await arts('#gestorHome');await page.locator('.home-stat[data-id=finance]').first().click();await ready();await periodFits();await noOverflow();await home();
 await page.setViewportSize({width:1280,height:900});await noOverflow();await page.emulateMedia({reducedMotion:'reduce'});assert.equal(await page.locator('.brand-symbol').evaluate(e=>getComputedStyle(e).animationName),'none');
 assert.deepEqual(errors,[],'Unexpected browser JS errors');
 console.log('Gestor '+engine+' checks passed: simplified home, company media/TV navigation, per-TV profile, shared playlist, direct alerts, finance, QR link and responsive layouts.');
}finally{await browser.close();}
