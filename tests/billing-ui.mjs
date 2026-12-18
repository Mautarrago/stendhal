import assert from 'node:assert/strict';
import {chromium} from 'playwright-core';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
function session(){let cookie='',csrf='';return async(a,p=null,status=200)=>{const headers={};if(cookie)headers.Cookie=cookie;let body;if(p!==null){headers['Content-Type']='application/json';body=JSON.stringify({...p,csrf});}const r=await fetch(root+'/api.php?a='+a,{headers,method:p===null?'GET':'POST',body});const set=r.headers.get('set-cookie');if(set)cookie=set.split(';')[0];const d=await r.json();assert.equal(r.status,status,a+': '+JSON.stringify(d));if(d.csrf)csrf=d.csrf;return d;};}
const admin=session();await admin('status');await admin('login',{email:'admin@example.invalid',password:'Example-test-password-only-123'});await admin('status');
const client=session();await client('status');await client('signup',{name:'Cliente teste pré-pago',city:'Uruguaiana',region:'RS',email:'prepaid@example.invalid',password:'Client-test-password-123',password_confirm:'Client-test-password-123'});const who=await client('status');assert.equal(who.user.role,'client');const company=who.user.company;
const first=await client('dashboard',{company});assert.equal(first.billing.kind,'prepaid');assert.equal(first.billing.estimate,0);
await client('finance',{month:'2026-12'},403);await client('operations',{},403);
const ops=await admin('operations',{}),other=ops.companies.find(c=>c.id!==company).id;await client('dashboard',{company:other},403);await client('company_display',{company:other,mode:'full'},403);
const tvs=[];for(let i=0;i<4;i++){const p=await fetch(root+'/api.php?a=register',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'});assert.equal(p.status,200);const v=await p.json();if(i===2)await client('pair',{company,code:v.code,name:'Extra '+i},400);const r=await client('pair',{company,code:v.code,name:'Tela '+(i+1),accept_extra:'1'});tvs.push({...v,id:r.id});}
const sync=async v=>{const r=await fetch(root+'/api.php?a=sync',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:v.token})});assert.equal(r.status,200);return r.json();};
let manifests=await Promise.all(tvs.map(sync));assert.ok(manifests[0].enabled&&manifests[1].enabled);assert.equal(manifests[2].reason,'billing');assert.equal(manifests[3].reason,'billing');
let before=await client('dashboard',{company});assert.equal(before.billing.estimate,1000);assert.equal(before.billing.pending_total,1000);assert.equal(before.billing.pending.length,2);assert.ok(before.billing.pending.every(i=>i.total===500));
await client('finance_paid_batch',{company,ids:before.billing.pending.map(x=>x.id),date:new Date().toISOString().slice(0,10)},403);
await client('device_display',{company,id:tvs[0].id,mode:'full',interval_minutes:10,duration:5});
const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
try{
 const page=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
 await page.goto(root);await page.getByRole('button',{name:'Criar minha conta',exact:true}).waitFor();
 await page.getByLabel('E-mail').fill('prepaid@example.invalid');await page.getByLabel('Senha',{exact:true}).fill('Client-test-password-123');await page.getByRole('button',{name:'Entrar',exact:true}).click();await page.getByRole('heading',{name:'Cliente teste pré-pago',exact:true}).waitFor();
 await page.locator('.plan-panel summary').first().click();await page.getByText('Pagamento necessário:',{exact:false}).waitFor();assert.ok((await page.locator('.plan-panel').innerText()).includes('R$ 10,00'));assert.ok(!(await page.locator('.plan-panel').innerText()).includes('Editar plano e valores'));assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
 await page.locator('.local-tile[data-id=tvs]').click();await page.locator('.tv-list-card').filter({hasText:'Tela 3'}).click();await page.getByText('Esta TV é extra',{exact:false}).waitFor();
 await page.locator('.display-settings summary').click();assert.equal(await page.locator('.display-profile .mode-illustration').count(),3);
 const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'America/Sao_Paulo',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 await admin('finance_paid_batch',{company,ids:before.billing.pending.map(x=>x.id),date:today});
 manifests=await Promise.all(tvs.map(sync));assert.ok(manifests.every(x=>x.enabled));assert.ok(manifests[2].billing_until>Math.floor(Date.now()/1000)+31*86400);assert.equal(manifests[0].billing_until,null);
 let d=await client('dashboard',{company});assert.equal(d.billing.pending_total,0);assert.equal(d.billing.history.filter(i=>i.paid_on).length,2);
 await admin('finance_unpay',{id:before.billing.pending[0].id,confirm_password:'Example-test-password-only-123'});
 manifests=await Promise.all(tvs.map(sync));assert.ok(manifests[0].enabled&&manifests[1].enabled);assert.equal(manifests.filter(x=>!x.enabled).length,1);
 await page.close();
 console.log('Billing checks passed: signup, isolated client access, two free, immediate additional screen payment, batch receipt, 32-day lease including grace, reversal and mobile client UI.');
}finally{await browser.close();}
