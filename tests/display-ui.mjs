import assert from 'node:assert/strict';
import {chromium} from 'playwright-core';
await import('../public/display.js');
const {timeline}=globalThis.MidiaDisplay;
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
let cookie='',csrf='';
async function req(a,p=null,{status=200,admin=true}={}){
 const headers={};if(admin&&cookie)headers.Cookie=cookie;let body;
 if(p!==null){if(p instanceof FormData){if(admin)p.set('csrf',csrf);body=p;}else{headers['Content-Type']='application/json';body=JSON.stringify(admin?{...p,csrf}:p);}}
 const r=await fetch(root+'/api.php?a='+a,{headers,method:p===null?'GET':'POST',body});
 const set=r.headers.get('set-cookie');if(admin&&set)cookie=set.split(';')[0];
 const d=await r.json();assert.equal(r.status,status,a+': '+JSON.stringify(d));return d;
}
const sign=await req('status');csrf=sign.csrf;await req('login',{email:'admin@example.invalid',password:'Example-test-password-only-123'});csrf=(await req('status')).csrf;
const {id:company}=await req('company_create',{name:'Exibição teste',city:'Uruguaiana',region:'RS'});
await req('finance_plan',{company,kind:'custom',price:'0',day:10});
const tvs=[];for(let i=0;i<4;i++){const tv=await req('register',{}, {admin:false});await req('pair',{company,code:tv.code,name:'Painel '+(i+1)});tvs.push(tv);}
let dash=await req('dashboard',{company});const members=dash.devices.map(v=>v.id);
const profile=mode=>({mode,news:'1',weather:'1',ad:'1',interval_minutes:1,duration:5});
const synced=()=>Promise.all(tvs.map(v=>req('sync',{token:v.token},{admin:false})));
let manifests=await synced();assert.equal(manifests[0].display.mode,'complete');
await req('device_update',{company,id:members[0],name:'Painel 1',city:'Uruguaiana',state_region:'RS',orientation:'horizontal',fit:'cover',enabled:true,mute:true});
assert.equal((await synced())[0].fit,'contain','legacy crop request must be normalized');
assert.equal((await req('preview&id='+members[0])).fit,'contain');
await req('company_display',{company,...profile('full')});manifests=await synced();assert.ok(manifests.every(x=>!x.display.weather&&!x.display.news&&!x.display.ad));
await req('device_display',{company,id:members[0],...profile('complete'),news:false,weather:false,ad:'1'});manifests=await synced();assert.equal(manifests[0].display.mode,'complete');assert.equal(manifests[0].display.news,false);assert.equal(manifests[0].display.weather,false);assert.equal(manifests[0].display.ad,true);
await req('device_display',{company,id:members[0],mode:'inherit'});assert.equal((await synced())[0].display.mode,'full');
const png=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+Xx8sAAAAASUVORK5CYII=','base64');
const form=new FormData();form.set('company',company);form.set('file',new Blob([png],{type:'image/png'}),'wall.png');const m=await req('upload',form);await req('entry_save',{company,media:m.id,duration:10});await req('entry_save',{company,media:m.id,duration:15,device:members[0]});
await req('device_playlist',{company,id:members[0],playlist_mode:'own'});manifests=await synced();assert.equal(manifests[0].entries.length,1);assert.equal(manifests[0].entries[0].device,members[0]);assert.ok(manifests.slice(1).every(x=>x.entries.length===1&&!x.entries[0].device));
await req('device_playlist',{company,id:members[0],playlist_mode:'shared_plus'});assert.equal((await synced())[0].entries.length,2);
await req('company_display',{company,...profile('brand')});
const brand=new FormData();brand.set('file',new Blob([png],{type:'image/png'}),'marca.png');await req('brand_upload',brand);
manifests=await synced();assert.ok(manifests.every(x=>x.display.mode==='brand'&&x.display.ad&&x.house_ad.image.id));
const asset=await fetch(root+'/brand.php?id='+manifests[0].house_ad.image.id,{headers:{'X-Midia-Token':tvs[0].token}});assert.equal(asset.status,200);assert.equal((await asset.arrayBuffer()).byteLength,png.length);assert.equal((await fetch(root+'/brand.php?id='+manifests[0].house_ad.image.id)).status,401);
await req('group_save',{company,name:'Duplicado inválido',group_mode:'wall',members:[members[0],members[0],members[2],members[3]]},{status:400});
const group=await req('group_save',{company,name:'Painel espelhado',group_mode:'mirror',members});manifests=await synced();assert.ok(manifests.every(x=>x.group.id===group.id&&x.group.mode==='mirror'&&x.entries.length===1&&x.mute));
assert.equal(new Set(manifests.map(x=>x.group.epoch_ms)).size,1);
const entries=[{id:'a',duration:10},{id:'b',duration:20}];assert.equal(timeline(entries,12000,{mode:'full'}).entry.id,'b');assert.equal(timeline(entries,61000,{mode:'brand',ad:true,interval:60,duration:5}).brand,true);assert.equal(timeline(entries,66000,{mode:'brand',ad:true,interval:60,duration:5}).position,1);
await req('entry_save',{company,media:m.id,duration:20});
await req('group_save',{company,id:group.id,name:'Painel 2×2',group_mode:'wall',members});manifests=await synced();assert.deepEqual(manifests.map(x=>x.group.slot),[0,1,2,3]);assert.ok(manifests.every(x=>x.group.mode==='wall'&&x.fit==='contain'&&x.orientation==='horizontal'));
const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
try{
 const admin=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
 await admin.goto(root);await admin.getByLabel('E-mail').fill('admin@example.invalid');await admin.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');await admin.getByRole('button',{name:'Entrar',exact:true}).click();
 await admin.locator('#homeCompanyList .company-title').filter({hasText:'Exibição teste'}).click();await admin.locator('.local-tile[data-id=tvs]').click();await admin.locator('.local-tile[data-id=shared]').click();await admin.locator('.display-settings summary').click();
 assert.equal(await admin.locator('.display-profile').first().locator('.mode-illustration').count(),3);
 assert.ok(await admin.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
 await admin.getByRole('button',{name:'Televisões',exact:true}).click();await admin.locator('.local-tile[data-id=grupos]').click();await admin.locator('.display-group summary').filter({hasText:'Painel 2×2'}).click();assert.ok(await admin.locator('.display-group[open] .mode-illustration').count()>=3);
 const pairPage=await browser.newPage({viewport:{width:1280,height:720}});await pairPage.goto(root+'/player.html');await pairPage.locator('#pair-qr:not([hidden])').waitFor({timeout:15000});const qrCode=await pairPage.locator('#headline').innerText();assert.match(qrCode,/^\d{8}$/);assert.ok(await pairPage.locator('#pair-qr').evaluate(c=>c.width>=250&&c.getContext('2d').getImageData(0,0,c.width,c.height).data.some((v,i)=>i%4===0&&v===0)));await pairPage.close();
 const flow=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
 await flow.goto(root+'/?pair='+qrCode);await flow.getByLabel('E-mail').fill('admin@example.invalid');await flow.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');await flow.getByRole('button',{name:'Entrar',exact:true}).click();await flow.locator('#gestorHome').waitFor();
 await flow.locator('.new-company summary').click();await flow.getByLabel('Nome da empresa').fill('Fluxo simplificado teste');await flow.getByRole('button',{name:'Cadastrar empresa',exact:true}).click();await flow.getByRole('heading',{name:'Fluxo simplificado teste',exact:true}).waitFor();
 await flow.locator('.local-tile[data-id=midias]').click();await flow.locator('input[type=file]').setInputFiles({name:'Imagem A.png',mimeType:'image/png',buffer:png});await flow.getByRole('button',{name:'Enviar mídia',exact:true}).click();await flow.locator('.media-card').filter({hasText:'Imagem A.png'}).waitFor();
 await flow.locator('input[type=file]').setInputFiles({name:'Imagem B.png',mimeType:'image/png',buffer:png});await flow.getByRole('button',{name:'Enviar mídia',exact:true}).click();await flow.locator('.media-card').filter({hasText:'Imagem B.png'}).waitFor();await flow.getByRole('button',{name:'Fluxo simplificado teste',exact:true}).click();await flow.locator('.local-tile[data-id=tvs]').click();assert.equal(await flow.getByLabel('Código da TV').inputValue(),qrCode);
 await flow.getByLabel('Nome da TV').fill('TV nova');await flow.getByRole('button',{name:'Vincular TV',exact:true}).click();await flow.getByRole('heading',{name:'TV nova',exact:true}).waitFor();
 await flow.getByLabel('Programação',{exact:true}).selectOption('own');await flow.getByRole('button',{name:'Salvar escolha',exact:true}).click();await flow.waitForFunction(()=>document.getElementById('message')?.textContent!=='Processando…');assert.equal(await flow.getByLabel('Programação',{exact:true}).inputValue(),'own');
 await flow.getByRole('button',{name:'+ Adicionar mídia',exact:true}).click();await flow.getByLabel('Mídia',{exact:true}).selectOption({label:'Imagem A.png'});await flow.getByLabel('Tempo (segundos)').fill('10');await flow.getByRole('button',{name:'Salvar mídia',exact:true}).click();await flow.locator('#playlist .playlist-row').filter({hasText:'Imagem A.png'}).waitFor();
 await flow.getByRole('button',{name:'+ Adicionar mídia',exact:true}).click();await flow.getByLabel('Mídia',{exact:true}).selectOption({label:'Imagem B.png'});await flow.getByLabel('Tempo (segundos)').fill('20');await flow.getByRole('button',{name:'Salvar mídia',exact:true}).click();await flow.locator('#playlist .playlist-row').filter({hasText:'Imagem B.png'}).waitFor();
 await flow.locator('#playlist .playlist-row').filter({hasText:'Imagem B.png'}).getByRole('button',{name:'Subir'}).click();await flow.waitForFunction(()=>document.querySelector('#playlist .playlist-row')?.textContent.includes('Imagem B.png'));await flow.close();
 const pages=await Promise.all(tvs.map(async tv=>{const page=await browser.newPage({viewport:{width:640,height:360}});await page.addInitScript(token=>{if(!localStorage.getItem('midia-v1:/player.html'))localStorage.setItem('midia-v1:/player.html',JSON.stringify({token,manifest:null}));},tv.token);await page.goto(root+'/player.html');return page;}));
 await Promise.all(pages.map(page=>page.waitForFunction(()=>document.querySelector('#stage').classList.contains('wall')&&document.querySelector('#screen img')?.naturalWidth>0,{},{timeout:25000})));
 const layouts=await Promise.all(pages.map(page=>page.evaluate(()=>{const s=document.querySelector('#screen').getBoundingClientRect(),i=document.querySelector('#screen img').getBoundingClientRect();return {fit:getComputedStyle(document.querySelector('#screen img')).objectFit,x:Math.round((s.left-i.left)/s.width),y:Math.round((s.top-i.top)/s.height),w:Math.round(i.width/s.width),h:Math.round(i.height/s.height),entry:document.querySelector('#screen').dataset.entry};})));
 assert.ok(layouts.every(x=>x.fit==='contain'));assert.deepEqual(layouts.map(x=>[x.x,x.y,x.w,x.h]),[[0,0,2,2],[1,0,2,2],[0,1,2,2],[1,1,2,2]]);
 let aligned=new Set(layouts.map(x=>x.entry)).size===1;for(let i=0;!aligned&&i<4;i++){await new Promise(r=>setTimeout(r,400));const ids=await Promise.all(pages.map(p=>p.locator('#screen').getAttribute('data-entry')));aligned=ids.every(x=>x&&x===ids[0]);}assert.ok(aligned,'Group players did not converge on the same entry');
 await req('group_save',{company,id:group.id,name:'Painel espelhado',group_mode:'mirror',members});
 await Promise.all(pages.map(page=>page.waitForFunction(()=>!document.querySelector('#stage').classList.contains('wall')&&document.querySelector('#screen img')?.naturalWidth>0,{},{timeout:40000})));
 const sizes=await Promise.all(pages.map(page=>page.evaluate(()=>{const s=document.querySelector('#screen').getBoundingClientRect(),i=document.querySelector('#screen img').getBoundingClientRect();return Math.round(i.width/s.width);})));
 assert.deepEqual(sizes,[1,1,1,1]);await Promise.all(pages.map(p=>p.close()));
 const brandPage=await browser.newPage({viewport:{width:640,height:360}});await brandPage.addInitScript(token=>{localStorage.setItem('midia-v1:/player.html',JSON.stringify({token,manifest:null}));},tvs[0].token);await brandPage.route('**/api.php?a=sync',async route=>{const response=await route.fetch();const v=await response.json();if(v.group)v.group.epoch_ms=v.server_ms-61000;await route.fulfill({response,json:v});});await brandPage.goto(root+'/player.html');await brandPage.waitForFunction(()=>!document.querySelector('#full-brand').hidden&&document.querySelector('#full-brand img').naturalWidth>0,{},{timeout:25000});await brandPage.close();
 await req('group_remove',{company,id:group.id,confirm_password:'Example-test-password-only-123'});
 await req('company_display',{company,...profile('complete')});
 await req('device_update',{company,id:members[0],name:'Painel 1',city:'Uruguaiana',state_region:'RS',orientation:'horizontal',fit:'cover',enabled:true,mute:true});
 const preview=admin;await preview.setViewportSize({width:390,height:844});const now=(await synced())[0];
 await req('heartbeat',{token:tvs[0].token,report:{kind:'playing',entry:now.entries[0].id},player_version:'3.2.3'},{admin:false});
 await preview.goto(root+'/preview.php?id='+members[0]);
 await preview.waitForFunction(()=>document.querySelector('#screen img')?.naturalWidth>0);
 assert.equal(await preview.locator('#screen img').evaluate(img=>getComputedStyle(img).objectFit),'contain');
 await preview.waitForFunction(()=>document.querySelector('#stage').getBoundingClientRect().width>100);
 const measure=()=>preview.evaluate(()=>{const a=document.querySelector('#stage').getBoundingClientRect(),b=document.querySelector('#preview-status').getBoundingClientRect();return {ratio:a.width/a.height,top:a.top,header:b.bottom,left:a.left,right:a.right,bottom:a.bottom,w:innerWidth,h:innerHeight};});
 let bounds=await measure();assert.ok(Math.abs(bounds.ratio-16/9)<.01);assert.ok(bounds.top>=bounds.header&&bounds.left>=0&&bounds.right<=bounds.w&&bounds.bottom<=bounds.h);
 await req('device_update',{company,id:members[0],name:'Painel 1',city:'Uruguaiana',state_region:'RS',orientation:'vertical',fit:'cover',enabled:true,mute:true});
 await preview.waitForFunction(()=>document.querySelector('#stage').classList.contains('vertical'));
 bounds=await measure();assert.ok(Math.abs(bounds.ratio-9/16)<.01);assert.ok(bounds.top>=bounds.header&&bounds.left>=0&&bounds.right<=bounds.w&&bounds.bottom<=bounds.h);await preview.close();
 console.log('Display checks passed: inherited/individual modes, institutional upload, synchronized timeline, wall quadrants and mirror on 4 player windows, illustrated mobile controls.');
}finally{await browser.close();}


