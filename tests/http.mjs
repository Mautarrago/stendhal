import assert from 'node:assert/strict';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
let cookie='',csrf='';
async function request(action,p=null,{admin=true,status=200}={}){
 const headers={};if(admin&&cookie)headers.Cookie=cookie;
 let body;
 if(p!==null){if(p instanceof FormData){if(admin)p.set('csrf',csrf);body=p;}else{headers['Content-Type']='application/json';body=JSON.stringify(admin?{...p,csrf}:p);}}
 const r=await fetch(root+'/api.php?a='+action,{headers,method:p===null?'GET':'POST',body});
 const set=r.headers.get('set-cookie');if(admin&&set)cookie=set.split(';')[0];
 const json=await r.json();assert.equal(r.status,status,action+': '+JSON.stringify(json));return json;
}
let r=await request('status');csrf=r.csrf;assert.equal(r.installed,false);
await request('setup',{key:'local-integration-test-key-only-12345',email:'admin@example.invalid',password:'Example-test-password-only-123'});
r=await request('status');csrf=r.csrf;assert.equal(r.user.role,'admin');
const {id:company}=await request('company_create',{name:'Bigao',city:'Uruguaiana',region:'Rio Grande do Sul',segment:'Lancheria'});
const {id:other}=await request('company_create',{name:'Farmacia',city:'Alegrete',region:'Rio Grande do Sul'});
const tv=await request('register',{}, {admin:false});
await request('pair',{company,code:tv.code,name:'TV Sala'});
const form=new FormData();form.set('company',company);form.set('file',new Blob([Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+Xx8sAAAAASUVORK5CYII=','base64')],{type:'image/png'}),'foto.png');
const media=await request('upload',form);
await request('entry_save',{company,media:media.id,duration:10});
let dashboard=await request('dashboard',{company});
assert.equal(dashboard.entries.length,1);
const id=dashboard.entries[0].id;
let sync=await request('sync',{token:tv.token},{admin:false});
assert.equal(sync.entries.length,1);assert.equal(sync.entries[0].duration,10);
await request('entry_pause',{company:other,id,paused:true},{status:404});
await request('entry_pause',{company,id,paused:true});
sync=await request('sync',{token:tv.token},{admin:false});assert.equal(sync.entries.length,0);
dashboard=await request('dashboard',{company});assert.equal(dashboard.entries[0].paused,true);
await request('entry_pause',{company,id,paused:false});
await request('media_rename',{company,id:media.id,name:'Oferta almoço'});
sync=await request('sync',{token:tv.token},{admin:false});assert.equal(sync.entries[0].filename,'Oferta almoço');
// Same payload as the original v1/v2 web player: no detailed report.
const oldStatus='reproduzindo: Oferta almoço';
await request('heartbeat',{token:tv.token,state:oldStatus},{admin:false});
let health=(await request('monitor&company='+company)).devices[0];
assert.equal(health.health,'playing');assert.equal(health.report_source,'legacy');assert.equal(health.reported_entry,id);
let legacyOps=await request('operations',{});
assert.equal(legacyOps.companies.find(x=>x.id===company).alerts,0);
await request('sync',{token:tv.token,state:'reproduzindo: Arquivo não programado'},{admin:false});
health=(await request('monitor&company='+company)).devices[0];assert.equal(health.health,'unknown');
await request('heartbeat',{token:tv.token,state:oldStatus,report:{kind:'fault',entry:id},player_version:'3.2.2'},{admin:false});
health=(await request('monitor&company='+company)).devices[0];assert.equal(health.health,'fault');assert.equal(health.report_source,'detailed');assert.equal(health.player_version,'3.2.2');
await request('heartbeat',{token:tv.token,state:oldStatus,report:{kind:'playing',entry:id},player_version:'3.2.2'},{admin:false});
health=(await request('monitor&company='+company)).devices[0];assert.equal(health.health,'playing');assert.equal(health.report_source,'detailed');
await request('heartbeat',{token:tv.token,report:{kind:'fault',entry:id}},{admin:false});
console.log('Legacy live playback: authenticated old status, valid programmed filename, correct alert counts, unknown file rejected and detailed reports authoritative.');

await request('device_reconnect',{company,id:dashboard.devices[0].id});
sync=await request('sync',{token:tv.token},{admin:false});assert.ok(sync.command.id);
await request('finance_plan',{company,price:'39,90',day:31});
assert.equal((await request('finance_generate',{month:'2026-02'})).created,1);
assert.equal((await request('finance_generate',{month:'2026-02'})).created,0);
let f=await request('finance',{month:'2026-02'});assert.equal(f.totals.billed,3990);assert.equal(f.invoices[0].due,'2026-02-28');
await request('finance_paid',{id:f.invoices[0].id,date:'2026-02-28'});
await request('finance_expense',{amount:'15,00',name:'Internet',date:'2026-02-28'});
f=await request('finance',{month:'2026-02'});assert.equal(f.totals.balance,2490);
await request('house_save',{enabled:true,title:'MídiaTV',description:'Anuncie aqui',contact:'WhatsApp',weather_seconds:30,ad_seconds:10});
await request('news_save',{news_general:'1',minutes_general:10,news_sports:'1',minutes_sports:10});
const ops=await request('operations',{});
assert.equal(ops.house_ad.weather_seconds,30);assert.equal(ops.news_config.length,2);
console.log('HTTP integration checks passed (setup, isolation, pair, upload, pause, rename, reconnect, finance, news/config)');

