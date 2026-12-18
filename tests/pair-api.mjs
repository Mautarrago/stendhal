import assert from 'node:assert/strict';
const root=process.env.MIDIA_TEST_URL||'http://127.0.0.1:8080';
const pass='MidiaTest-123456789', key=process.env.MIDIA_SETUP_KEY;
let cookie='',csrf='';
async function req(a,p=null,expected=200,admin=true){
 const headers={};if(admin&&cookie)headers.Cookie=cookie;
 let body;if(p!==null){headers['Content-Type']='application/json';body=JSON.stringify({...p,...(admin?{csrf}:{})});}
 const r=await fetch(root+'/api.php?a='+a,{method:p===null?'GET':'POST',headers,body});
 if(admin){const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];}
 const d=await r.json();assert.equal(r.status,expected,a+': '+JSON.stringify(d));return d;
}
csrf=(await req('status')).csrf;
await req('setup',{key,email:'admin@example.invalid',password:pass});
const company=(await req('company_create',{name:'Bigao',city:'Uruguaiana',region:'Rio Grande do Sul'})).id;
const original=await req('register',{},200,false);
const tv=(await req('pair',{company,name:'TV Bigao',code:original.code})).id;
await req('device_update',{company,id:tv,name:'TV Bigao editada',city:'Uruguaiana',state_region:'Rio Grande do Sul',orientation:'horizontal',mute:false,enabled:true});
await req('device_playlist',{company,id:tv,playlist_mode:'own'});
const before=await req('dashboard',{company});
const newPlayer=await req('register',{},200,false);
const payload={company,id:tv,code:newPlayer.code,confirm_replace:'1',confirm_password:pass};
await req('device_repair',{...payload,confirm_password:'wrong'},403);
await req('device_repair',{...payload,confirm_replace:'0'},400);
const resp=await req('device_repair',payload);assert.equal(resp.id,tv);
const after=await req('dashboard',{company});
assert.equal(after.devices.length,before.devices.length);
assert.equal(after.billing.count,before.billing.count);
for(const field of ['id','name','city','orientation','mute','playlist_mode','paired_at'])assert.deepEqual(after.devices[0][field],before.devices[0][field],field);
assert.deepEqual(after.entries,before.entries);
assert.equal((await req('sync',{token:newPlayer.token},200,false)).name,'TV Bigao editada');
await req('sync',{token:original.token},401,false);
await req('device_repair',payload,400);
console.log('API: substituição segura, sem TV extra, token antigo revogado.');
