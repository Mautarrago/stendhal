import assert from 'node:assert/strict';
import {chromium} from 'playwright-core';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
const errors=[];page.on('pageerror',e=>errors.push(e.message));
async function ready(){await page.waitForFunction(()=>document.getElementById('message')?.textContent!=='Processando…');}
async function home(){await page.locator('#gestorHome').waitFor();await ready();}
async function back(){await page.getByRole('button',{name:'Início',exact:true}).click();await home();}
async function tile(id){await page.locator('.gestor-tile[data-id="'+id+'"]').click();await ready();}
async function noOverflow(){assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Horizontally overflowing viewport');}
try{
 await page.goto(root);await page.getByLabel('E-mail').fill('admin@example.invalid');
 await page.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');
 await page.getByRole('button',{name:'Entrar',exact:true}).click();await home();
 assert.equal(await page.locator('.gestor-tile').count(),6);
 assert.ok(await page.locator('.gestor-status').innerText().then(t=>t.includes('com alerta')));
 await noOverflow();
 assert.ok(await page.locator('.gestor-tile').evaluateAll(els=>els.every(x=>x.getBoundingClientRect().height>=100&&x.getBoundingClientRect().width>=100)),'Category touch targets too small');
 await tile('empresas');
 await page.locator('.company-title').first().waitFor();
 assert.equal(await page.locator('.company-title').count(),2);
 await page.locator('.company-title').filter({hasText:'Bigao'}).click();
 await page.getByRole('heading',{name:'Bigao',exact:true}).waitFor();await ready();
 await back();
 await page.locator('.gestor-status').click();await page.getByText('Bigao · TV Sala',{exact:true}).waitFor();await ready();
 await page.getByRole('button',{name:'Monitorar',exact:true}).click();await page.getByText('Televisão selecionada',{exact:true}).waitFor();await ready();
 await back();
 await tile('programacoes');await page.locator('.company-title').filter({hasText:'Bigao'}).click();
 await page.locator('#playlist').waitFor();await ready();assert.ok(await page.locator('#playlist').innerText().then(t=>t.includes('Oferta almoço')));
 await back();
 await tile('finance');await page.getByRole('heading',{name:'Mensalidade por televisão'}).waitFor();await ready();await noOverflow();
 await back();
 await tile('noticias');await page.getByRole('heading',{name:'Notícias nas TVs'}).waitFor();await ready();
 await back();
 await tile('divulgacao');await page.getByRole('heading',{name:'Divulgação MídiaTV'}).waitFor();await ready();
 await back();
 await page.setViewportSize({width:1280,height:900});await noOverflow();
 assert.deepEqual(errors,[],'Unexpected browser JS errors');
 console.log('Gestor browser checks passed: responsive layout, six categories, client selection, exact TV alert, playlist, finance, news, branding.');
}finally{await browser.close();}
