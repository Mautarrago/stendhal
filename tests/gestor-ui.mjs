import assert from 'node:assert/strict';
import {chromium,webkit} from 'playwright-core';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
const engine=process.env.MIDIA_BROWSER||'chromium';
const browser=engine==='webkit'?await webkit.launch({headless:true}):await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
const errors=[];page.on('pageerror',e=>errors.push(e.message));
async function ready(){await page.waitForFunction(()=>document.getElementById('message')?.textContent!=='Processando…');}
async function home(){await page.locator('#gestorHome').waitFor();await ready();}
async function back(){await page.getByRole('button',{name:'Início',exact:true}).click();await home();}
async function tile(id){await page.locator('.gestor-tile[data-id="'+id+'"]').click();await ready();}
async function artVisible(rootSelector){
 const visible=page.locator(rootSelector+' img.art:visible');assert.ok(await visible.count()>0,'Missing category illustrations: '+rootSelector);
 await page.waitForFunction(sel=>Array.from(document.querySelectorAll(sel+' img.art')).filter(e=>e.getClientRects().length).every(e=>e.complete&&e.naturalWidth>=200&&e.naturalHeight>=200),rootSelector);
 assert.ok(await visible.evaluateAll(els=>els.every(e=>{const b=e.getBoundingClientRect(),s=getComputedStyle(e);return e.naturalWidth===e.naturalHeight&&b.width>=30&&Math.abs(b.width-b.height)<=2&&s.objectFit==='contain'&&s.mixBlendMode==='normal'&&e.getAttribute('src').startsWith('art/')})),'Illustration clipped, mixed, distorted or missing');
}
async function noOverflow(){const viewport=page.viewportSize();assert.ok(await page.evaluate(w=>document.documentElement.scrollWidth<=w+1&&innerWidth<=w+1,viewport.width),'Horizontally overflowing viewport');}
async function periodFits(){assert.ok(await page.locator('.finance-period').evaluate(e=>{const r=e.getBoundingClientRect(),a=e.querySelector('input').getBoundingClientRect();return a.left>=r.left-1&&a.right<=r.right+1&&a.width>0}),'Month input escapes card');}
async function brandFits(){assert.ok(await page.locator('.gestor-header').evaluate(e=>{const r=e.getBoundingClientRect(),brand=e.querySelector('.brand').getBoundingClientRect(),actions=e.querySelector('.header-actions').getBoundingClientRect();return brand.right<=actions.left+1&&actions.right<=r.right+1&&brand.left>=r.left-1}),'Header overlaps on mobile');}
try{
 await page.goto(root);await page.getByLabel('E-mail').fill('admin@example.invalid');
 await page.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');
 await page.getByRole('button',{name:'Entrar',exact:true}).click();await home();
 assert.equal(await page.locator('.gestor-tile').count(),6);
 assert.ok(await page.locator('.gestor-status').innerText().then(t=>t.includes('com alerta')));
 await noOverflow();await artVisible('#gestorHome');await brandFits();assert.notEqual(await page.locator('.brand-symbol').evaluate(e=>getComputedStyle(e).animationName),'none');
 assert.ok(await page.locator('.gestor-tile').evaluateAll(els=>els.every(x=>x.getBoundingClientRect().height>=100&&x.getBoundingClientRect().width>=100)),'Category touch targets too small');
 await tile('empresas');
 await page.locator('.company-title').first().waitFor();
 assert.equal(await page.locator('.company-title').count(),2);await artVisible('#opsResults');await noOverflow();
 const companyButtons=page.locator('.company-card').first();assert.notEqual(await companyButtons.locator('[data-target=tvs]').evaluate(e=>getComputedStyle(e).backgroundColor),await companyButtons.locator('[data-target=programacao]').evaluate(e=>getComputedStyle(e).backgroundColor));
 await page.locator('.company-title').filter({hasText:'Bigao'}).click();
 await page.getByRole('heading',{name:'Bigao',exact:true}).waitFor();await ready();await artVisible('#app');
 await page.locator('.tabs [data-id=tvs]').click();await page.getByRole('heading',{name:'Vincular televisão'}).waitFor();await artVisible('#app');await noOverflow();
 await back();
 await page.locator('.gestor-status').click();await page.getByText('Bigao · TV Sala',{exact:true}).waitFor();await ready();await artVisible('#opsMetrics');await artVisible('#opsResults');await noOverflow();
 assert.equal(await page.locator('.ops-metrics .metric-card').first().evaluate(e=>getComputedStyle(e).backgroundColor),'rgb(234, 242, 255)','Company metric dark background regression');
 await page.getByRole('button',{name:'Reconectar',exact:true}).first().click();await page.locator('#actionDialog[open]').waitFor();await artVisible('#actionDialog');await page.locator('#actionDialog').getByRole('button',{name:'Cancelar',exact:true}).click();await page.locator('#actionDialog[open]').waitFor({state:'hidden'});
 await page.getByRole('button',{name:'Monitorar',exact:true}).click();await page.getByText('Televisão selecionada',{exact:true}).waitFor();await ready();
 await back();
 await tile('programacoes');await page.locator('.company-title').first().waitFor();await artVisible('#opsResults');assert.equal(await page.locator('.company-title').first().evaluate(e=>getComputedStyle(e).backgroundColor),'rgb(244, 239, 253)','Company heading must remain readable in Programming');await page.locator('.company-title').filter({hasText:'Bigao'}).click();
 await page.locator('#playlist').waitFor();await ready();await artVisible('#app');await noOverflow();assert.ok(await page.locator('#playlist').innerText().then(t=>t.includes('Oferta almoço')));
 await back();
 await tile('finance');await page.getByRole('heading',{name:'Mensalidade por televisão'}).waitFor();await ready();await artVisible('#app');await noOverflow();await periodFits();
 assert.equal(await page.locator('.finance-metric img.art').evaluateAll(es=>new Set(es.map(e=>e.getAttribute('src'))).size),6,'Each financial metric needs its own appropriate illustration');
 assert.equal(await page.locator('.finance-metric img.art-overdue').count(),1);
 await back();
 await tile('noticias');await page.getByRole('heading',{name:'Notícias nas TVs'}).waitFor();await ready();await artVisible('#app');await noOverflow();
 await back();
 await tile('divulgacao');await page.getByRole('heading',{name:'Divulgação MídiaTV'}).waitFor();await ready();await artVisible('#app');await noOverflow();
 await back();
 await page.setViewportSize({width:320,height:780});await noOverflow();await brandFits();await tile('central');await artVisible('#opsMetrics');await noOverflow();await back();await tile('finance');await periodFits();await noOverflow();await back();
 await page.setViewportSize({width:1280,height:900});await noOverflow();await brandFits();await page.emulateMedia({reducedMotion:'reduce'});assert.equal(await page.locator('.brand-symbol').evaluate(e=>getComputedStyle(e).animationName),'none');
 assert.deepEqual(errors,[],'Unexpected browser JS errors');
 console.log('Gestor '+engine+' checks passed: 320/390/1280 responsive layout, loaded square individual art, color regressions, month input, six distinct finance illustrations, animated/reduced-motion header, client selection, TV alert, playlist, finance, news and dialogs.');
}finally{await browser.close();}
