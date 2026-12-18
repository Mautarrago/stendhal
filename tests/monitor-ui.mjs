import assert from 'node:assert/strict';
import {chromium} from 'playwright-core';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
let cookie='',csrf='';
async function req(a,p=null,admin=true){
 const headers={};if(admin&&cookie)headers.Cookie=cookie;let body;
 if(p!==null){if(p instanceof FormData){p.set('csrf',csrf);body=p;}else{headers['Content-Type']='application/json';body=JSON.stringify(admin?{...p,csrf}:p);}}
 const r=await fetch(root+'/api.php?a='+a,{headers,method:p===null?'GET':'POST',body});const set=r.headers.get('set-cookie');if(admin&&set)cookie=set.split(';')[0];const d=await r.json();assert.equal(r.status,200,a+': '+JSON.stringify(d));if(d.csrf&&admin)csrf=d.csrf;return d;
}
await req('status');await req('login',{email:'admin@example.invalid',password:'Example-test-password-only-123'});await req('status');
const {id:company}=await req('company_create',{name:'Monitoramento navegador',city:'Uruguaiana',region:'RS'});
const tv=await req('register',{},false);await req('pair',{company,code:tv.code,name:'TV Web'});
await req('company_display',{company,mode:'full',interval_minutes:10,duration:5});
const form=new FormData();form.set('company',company);form.set('file',new Blob([Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+Xx8sAAAAASUVORK5CYII=','base64')],{type:'image/png'}),'foto-monitor.png');
const media=await req('upload',form);await req('entry_save',{company,media:media.id,duration:0});
const dash=await req('dashboard',{company}),eid=dash.entries[0].id;assert.equal(dash.devices[0].health,'offline');
const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
try{
 const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.goto(root);await page.getByLabel('E-mail').fill('admin@example.invalid');await page.getByLabel('Senha',{exact:true}).fill('Example-test-password-only-123');await page.getByRole('button',{name:'Entrar',exact:true}).click();
 await page.locator('#homeCompanyList .company-title').filter({hasText:'Monitoramento navegador'}).click();await page.locator('.local-tile[data-id=tvs]').click();
 const list=page.locator('.tv-list-card').filter({hasText:'TV Web'});await list.locator('.health-offline').waitFor();
 await list.click();await page.locator('.tv-detail-status .health-offline').waitFor();
 await page.locator('.tv-settings summary').click();await page.locator('.tv-settings input[name=name]').fill('Rascunho não salvo');
 const player=await browser.newPage({viewport:{width:1280,height:720}});await player.addInitScript(token=>{if(!localStorage.getItem('midia-v1:/player.html'))localStorage.setItem('midia-v1:/player.html',JSON.stringify({token,manifest:null}));},tv.token);
 const ack=player.waitForResponse(r=>r.url().includes('a=heartbeat')&&r.ok(),{timeout:12000});await player.goto(root+'/player.html');
 await player.waitForFunction(()=>document.querySelector('#screen img')?.naturalWidth>0&&document.querySelector('#overlay').classList.contains('hidden'),{},{timeout:10000});await ack;
 await page.locator('.tv-detail-status .health-playing').waitFor({timeout:20000});assert.equal(await page.locator('.tv-settings input[name=name]').inputValue(),'Rascunho não salvo');assert.equal(await page.locator('.tv-settings[open]').count(),1);
 assert.match(await page.locator('.tv-detail-status').innerText(),/foto-monitor/);
 await page.getByRole('button',{name:'Televisões',exact:true}).click();await list.locator('.health-playing').waitFor();await player.close();
 await req('heartbeat',{token:tv.token,report:{kind:'fault',entry:eid}},false);await list.locator('.health-fault').waitFor({timeout:20000});
 await req('heartbeat',{token:tv.token,report:{kind:'playing',entry:eid}},false);await list.locator('.health-playing').waitFor({timeout:20000});
 assert.deepEqual(errors,[]);console.log('Live monitor passed: real web player, immediate playback heartbeat, detail and list auto-update, fault recovery, preserved unsaved TV settings.');
}finally{await browser.close();}
