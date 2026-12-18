<?php
declare(strict_types=1);
require '/var/www/html/lib.php';
require '/var/www/html/finance_lib.php';
require '/var/www/html/sales_lib.php';
require '/var/www/html/pix_lib.php';
function check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$d=['companies'=>['a'=>['id'=>'a','name'=>'Bigao','active'=>true,'segment'=>'Lancheria'],'b'=>['id'=>'b','name'=>'Farmacia','active'=>true]],'devices'=>['tv1'=>['id'=>'tv1','company'=>'a','name'=>'TV1','enabled'=>true,'last'=>time(),'city'=>'Uruguaiana'],'tv2'=>['id'=>'tv2','company'=>'b','name'=>'TV2','enabled'=>true,'last'=>0,'city'=>'Alegrete'],'archived'=>['id'=>'archived','company'=>'a','name'=>'Archived','enabled'=>false,'archived'=>true]],'media'=>['m'=>['id'=>'m','company'=>'a','mime'=>'image/jpeg','name'=>'Oferta','bytes'=>10]],'entries'=>['e'=>['id'=>'e','company'=>'a','media'=>'m','device'=>null,'start'=>null,'end'=>null,'order'=>10,'duration'=>15]]];
$o=operationalSummary($d);
check(count($o['companies'])===2,'two companies');
check(count($o['devices'])===2,'archived device hidden');
check($o['companies'][0]['tv_count']===1,'scoped count');
check($o['devices'][1]['health']==='offline','offline state');
check(count(tvEntries($d,$d['devices']['tv1']))===1,'company A media');
check(count(tvEntries($d,$d['devices']['tv2']))===0,'company B isolated');
try{company($d,['role'=>'client','company'=>'a'],'b');throw new RuntimeException('tenant bypass');}catch(ApiError $e){check($e->status===403,'tenant denied');}
archiveItem($d,'a','entry','e',$d['entries']['e'],'Oferta','admin');
check(count(trashList($d,'a'))===1,'archive listed');
check(count(trashList($d,'b'))===0,'archive tenant isolated');
echo "Operations regression checks passed\n";

// Pausar mídia mantém cadastro, mas exclui a mídia da programação efetiva.
$pauseSample=['entries'=>['x'=>['id'=>'x','company'=>'a','device'=>null,'media'=>'m','start'=>null,'end'=>null,'order'=>10,'paused'=>true], 'y'=>['id'=>'y','company'=>'a','device'=>null,'media'=>'m','start'=>null,'end'=>null,'order'=>20]],'media'=>['m'=>['mime'=>'image/png','name'=>'Foto','bytes'=>123]]];
check(array_column(tvEntries($pauseSample,['id'=>'tv','company'=>'a']),'id')===['y'],'Pausa deve manter item fora do player, e itens legados ativos');
$pauseSample['entries']['x']['paused']=false;
check(array_column(tvEntries($pauseSample,['id'=>'tv','company'=>'a']),'id')===['x','y'],'Retomar preserva a ordem');

$fin=['companies'=>['a'=>['name'=>'Bigao','active'=>true,'billing'=>['cents'=>3990,'day'=>31]],'b'=>['name'=>'Farmacia','active'=>false,'billing'=>['cents'=>1000,'day'=>10]]],'devices'=>['one'=>['company'=>'a'],'two'=>['company'=>'a','enabled'=>false],'three'=>['company'=>'a','archived'=>true],'other'=>['company'=>'b']]];
$actor=['id'=>'admin','role'=>'admin'];
check(finMoney('39,90')===3990,'Centavos precisos');
check(finMoney('1.2')===120,'Decimal de uma casa');
check(finAction($fin,$actor,'finance_generate',['month'=>'2026-02'])['created']===1,'Só cliente ativo com TVs gera cobrança');
check(finAction($fin,$actor,'finance_generate',['month'=>'2026-02'])['created']===0,'Não gera duplicidade');
check($fin['invoices']['2026-02:a']['total']===7980&&$fin['invoices']['2026-02:a']['due']==='2026-02-28','Snapshot de dois aparelhos e vencimento ajustado');
finAction($fin,$actor,'finance_plan',['company'=>'a','kind'=>'custom','price'=>'50,00','day'=>10]);
check($fin['invoices']['2026-02:a']['total']===7980,'Mensalidade histórica preservada');
finAction($fin,$actor,'finance_paid',['id'=>'2026-02:a','date'=>'2026-02-28']);
finAction($fin,$actor,'finance_expense',['amount'=>'12,50','name'=>'Internet','date'=>'2026-02-27']);
$summary=finSummary($fin,'2026-02');
check($summary['totals']['balance']===6730&&$summary['totals']['billed']===7980,'Caixa e faturamento separados');
try{finAction($fin,['id'=>'client','role'=>'client'],'finance_generate',['month'=>'2026-02']);throw new RuntimeException('finance access bypass');}catch(ApiError $e){check($e->status===403,'Financeiro somente ADM');}
finAction($fin,$actor,'finance_unpay',['id'=>'2026-02:a']);
check(finSummary($fin,'2026-02')['totals']['received']===0,'Estorno preserva cobrança sem contar recebimento');
echo "Finance and media pause regression checks passed\n";

check(newsConfig([])===[['id'=>'general','minutes'=>10]],'Configuração antiga preservada');
check(newsConfig(['news_config'=>[['id'=>'sports','minutes'=>10],['id'=>'invalid','minutes'=>8]]])===[['id'=>'sports','minutes'=>10]],'Somente fontes permitidas');
check(houseConfig([])['weather_seconds']===60&&houseConfig([])['ad_seconds']===15,'Preserva intervalo anterior');



// Prepaid screen rights: two free for life, extras require a paid 30-day term;
// each extra has exactly two days of grace, independent of the others.
$now=time();$d=['companies'=>['c'=>['name'=>'Prepaid','active'=>true,'billing'=>['kind'=>'prepaid','day'=>10]]],'devices'=>[],'invoices'=>[]];
foreach(['first','second','third','fourth'] as $id)$d['devices'][$id]=['id'=>$id,'company'=>'c','name'=>$id,'enabled'=>true];
check(finEstimate(finPlan($d['companies']['c']),4)===1000,'Two extras cost R$10');
check(finEstimate(finPlan($d['companies']['c']),2)===0,'Two free forever');
check(finEnsureCompany($d,'c',$now)===2&&finEnsureCompany($d,'c',$now)===0,'One activation invoice for each unpaid extra, no duplicates');
check(screenBilling($d,$d['devices']['first'],$now)['type']==='free','First free');
check(screenBilling($d,$d['devices']['second'],$now)['allowed'],'Second free');
check(!screenBilling($d,$d['devices']['third'],$now)['allowed'],'Initial extra blocked until payment');
$ids=array_keys($d['invoices']);finAction($d,$actor,'finance_paid_batch',['company'=>'c','ids'=>$ids,'date'=>date('Y-m-d')]);
$end=screenPaidUntil($d,'c','third');check($end>=$now+2591999,'30-day payment grants 30 days');
check(screenBilling($d,$d['devices']['third'],$end-1)['type']==='active','Paid term');
check(screenBilling($d,$d['devices']['third'],$end)['type']==='grace','Two-day grace begins at expiry');
check(screenBilling($d,$d['devices']['third'],$end+172799)['allowed'],'Last second of grace');
check(!screenBilling($d,$d['devices']['third'],$end+172800)['allowed'],'Blocks at exactly two days');
check(screenBilling($d,$d['devices']['first'],$end+999999)['allowed'],'Free screen always stays allowed');
check(finEnsureCompany($d,'c',max($end,screenPaidUntil($d,'c','fourth'))-259200)===2,'Create individual renewals three days before expiry');
check(finEnsureCompany($d,'c',max($end,screenPaidUntil($d,'c','fourth'))-200000)===0,'No duplicate renewal');
$thirdOld=$ids[0];finAction($d,$actor,'finance_unpay',['id'=>$thirdOld]);
check(!screenBilling($d,$d['devices']['third'],time())['allowed'],'Reversal locks only this extra');
check(screenBilling($d,$d['devices']['fourth'],time())['allowed'],'Other paid screen unaffected');
echo "Prepaid screen billing, expiry, free rights and payment regression checks passed\n";

$legacy=['companies'=>['small'=>['name'=>'Sem preço','active'=>true],'large'=>['name'=>'Já usa 3','active'=>true],'custom'=>['name'=>'Contrato','active'=>true,'billing'=>['cents'=>1200,'day'=>15]]],'devices'=>['a'=>['company'=>'small'],'b'=>['company'=>'large'],'c'=>['company'=>'large'],'d'=>['company'=>'large']]];
finEnsureAll($legacy);
check(standardPlan($legacy['companies']['small']),'Plano grátis adotado para empresa sem cobrança com até duas TVs');
check(!standardPlan($legacy['companies']['large']),'Não bloqueia legado com mais de duas TVs sem escolha');
check(finPlan($legacy['companies']['custom'])['cents']===1200,'Preserva contrato explícito');


// Legacy status must be recent, explicitly identify an active programmed file,
// never override a detailed fault, and never resurrect a paused/expired entry.
$eid=str_repeat('a',32);$mid=str_repeat('b',32);$vid=str_repeat('c',32);
$old=['companies'=>['c'=>['id'=>'c','name'=>'Old browser','active'=>true]],'devices'=>[$vid=>['id'=>$vid,'company'=>'c','name'=>'TV','enabled'=>true,'last'=>time()]],'media'=>[$mid=>['id'=>$mid,'company'=>'c','name'=>'Foto antiga çã.png','mime'=>'image/png','bytes'=>25]],'entries'=>[$eid=>['id'=>$eid,'company'=>'c','media'=>$mid,'device'=>null,'start'=>null,'end'=>null,'duration'=>0,'order'=>1]]];
$payload=['state'=>'reproduzindo: Foto antiga çã.png'];
tvReport($old,$old['devices'][$vid],$payload);
check(tvHealth($old,$old['devices'][$vid])['health']==='playing','Old positive playback report');
check(tvHealth($old,$old['devices'][$vid])['report_source']==='legacy','Old source labeled');
$old['devices'][$vid]['report']['at']=time()-91;
check(tvHealth($old,$old['devices'][$vid])['health']==='unknown','Stale old report not accepted');
$old['devices'][$vid]['last']=time()-91;
check(tvHealth($old,$old['devices'][$vid])['health']==='offline','No recent contact remains an alert');
$old['devices'][$vid]['last']=time();
$old['entries'][$eid]['paused']=true;tvReport($old,$old['devices'][$vid],$payload);
check(tvHealth($old,$old['devices'][$vid])['health']==='empty','Paused item does not falsely play');
$old['entries'][$eid]['paused']=false;
tvReport($old,$old['devices'][$vid],['state'=>'online']);
check(tvHealth($old,$old['devices'][$vid])['health']==='unknown','Connectivity is not playback');
tvReport($old,$old['devices'][$vid],$payload+['report'=>['kind'=>'fault','entry'=>$eid]]);
check(tvHealth($old,$old['devices'][$vid])['health']==='fault','Explicit detailed fault beats legacy state');
echo "Legacy monitor regression checks passed\n";

/* Device replacement: stable logical ID, plan, media, wall groups and tenant. */
$old='1111111111111111111111111111111111111111111111111111111111111111';
$new='2222222222222222222222222222222222222222222222222222222222222222';
$oldHash=hashToken($old);$newHash=hashToken($new);
$originalTv=['id'=>'live','company'=>'a','name'=>'Bigao TV','token'=>$oldHash,'code'=>null,'expires'=>0,'enabled'=>true,'city'=>'Uruguaiana','fit'=>'contain','orientation'=>'horizontal','playlist_mode'=>'own','paired_at'=>123,'last'=>456,'state'=>'playing','display'=>['mode'=>'clean'],'report'=>['kind'=>'playing'],'player_version'=>'3.2.3','reconnect'=>['id'=>'old']];
$pending=['id'=>'new','company'=>null,'token'=>$newHash,'code'=>'12345678','expires'=>time()+900,'name'=>'TV'];
$fixture=['devices'=>['live'=>$originalTv,'new'=>$pending,'other'=>['id'=>'other','company'=>'b','token'=>hashToken(str_repeat('3',64)),'code'=>null]],'entries'=>['entry'=>['device'=>'live','media'=>'abc']],'groups'=>['wall'=>['members'=>['live','other']]],'companies'=>['a'=>['billing'=>['free_ids'=>['live']]]]];
$before=$fixture;
foreach([['b','live','12345678',404],['a','live','00000000',400],['a','other','12345678',404]] as [$company,$id,$code,$expected]){
 try{replaceDevicePair($fixture,$company,$id,$code,'admin');throw new RuntimeException('Invalid replacement accepted');}catch(ApiError $e){check($e->status===$expected,'Invalid replacement rejected');}
 check($fixture===$before,'Failed replacement did not modify data');
}
$fixture['devices']['new']['expires']=time()-1;
try{replaceDevicePair($fixture,'a','live','12345678','admin');throw new RuntimeException('Expired QR accepted');}catch(ApiError $e){check($e->status===400,'Expired code rejected');}
$fixture=$before;
check(replaceDevicePair($fixture,'a','live','12345678','admin')['id']==='live','Same logical ID');
check(!isset($fixture['devices']['new']),'Pending code consumed');
check(deviceByToken($fixture,$new)['id']==='live','New token authenticates old ID');
check(deviceByToken($fixture,$old)===null,'Previous token revoked');
foreach(['name','company','city','fit','orientation','playlist_mode','paired_at','enabled','display'] as $key)check($fixture['devices']['live'][$key]===$originalTv[$key],'Preserved field '.$key);
foreach(['entries','groups','companies'] as $key)check($fixture[$key]===$before[$key],'Preserved '.$key);
check($fixture['devices']['live']['last']===0&&!isset($fixture['devices']['live']['report'],$fixture['devices']['live']['reconnect'],$fixture['devices']['live']['player_version']),'Monitor reset');
try{replaceDevicePair($fixture,'a','live','12345678','admin');throw new RuntimeException('Reused code accepted');}catch(ApiError $e){check($e->status===400,'Code cannot be reused');}
echo "Device replacement regression checks passed\n";

$exempt=['companies'=>['x'=>['name'=>'Minha empresa','active'=>true,'billing'=>['kind'=>'exempt','day'=>10]]],'devices'=>[],'invoices'=>[]];
for($i=0;$i<5;$i++)$exempt['devices']['x'.$i]=['id'=>'x'.$i,'company'=>'x','name'=>'TV '.$i,'enabled'=>true];
check(finPlan($exempt['companies']['x'])['kind']==='exempt','ADM explicit exemption');
check(finEnsureCompany($exempt,'x')===0&&finEstimate(finPlan($exempt['companies']['x']),5)===0,'Isenta com TVs ilimitadas');
check(screenBilling($exempt,$exempt['devices']['x4'])['allowed'],'Isenta never blocks an extra');
echo "Isenção explícita de empresa própria: cobrança zero e reprodução liberada.\n";

$policy=['billing_settings'=>['pricing_policy_325'=>true,'owner_company'=>'own'],'companies'=>[
 'client-before'=>['name'=>'Cliente anterior','active'=>true,'self_service'=>true,'billing'=>['cents'=>2990,'day'=>10]],
 'own'=>['name'=>'Bigao','active'=>true,'billing'=>['cents'=>2990,'day'=>10]],
 'client-after'=>['name'=>'Cliente posterior','active'=>true,'billing'=>['kind'=>'custom','cents'=>2990,'day'=>10]]
],'devices'=>[],'invoices'=>[
 'paid'=>['company'=>'own','total'=>8970,'paid_on'=>'2026-12-01'],
 'unpaid'=>['company'=>'client-after','total'=>8970,'paid_on'=>null,'kind'=>'screen'],
 'client-unpaid'=>['company'=>'client-before','total'=>500,'paid_on'=>null,'kind'=>'screen']
]];
foreach(['client-before','own','client-after'] as $c)for($i=0;$i<3;$i++)$policy['devices'][$c.$i]=['id'=>$c.$i,'company'=>$c,'name'=>'TV '.$i,'enabled'=>true];
finApplyPricingPolicy($policy);
check(!isset($policy['billing_settings']['owner_company'])&&$policy['billing_settings']['pricing_policy_327'],'Previous first-company policy replaced');
check(exemptPlan($policy['companies']['own'])&&finEstimate(finPlan($policy['companies']['own']),3)===0,'ADM no charge');
check(standardPlan($policy['companies']['client-before'])&&exemptPlan($policy['companies']['client-after']),'Only independent users pay extras; all ADM companies exempt');
check(finEstimate(finPlan($policy['companies']['client-before']),3)===500,'Independent user 3 TVs = R$5');
check(finEstimate(finPlan($policy['companies']['client-after']),3)===0&&screenBilling($policy,$policy['devices']['client-after2'])['allowed'],'Second ADM company free, including third TV');
check(empty($policy['invoices']['client-unpaid']['voided_at']),'Independent screen invoice preserved');
check($policy['invoices']['paid']['total']===8970&&empty($policy['invoices']['paid']['voided_at']),'Paid history intact');
check(!empty($policy['invoices']['unpaid']['voided_at']),'Obsolete unpaid invoice voided');
$stable=$policy;finApplyPricingPolicy($policy);check($policy===$stable,'Policy idempotent');
echo "Política: todas as empresas do ADM isentas; usuários independentes 2 grátis + R$ 5 por extra.\n";

// Commercial payment alerts, tenant separation, and grace boundaries.
$now=time();$today=date('Y-m-d',$now);$day=date('j',$now);
$b=['companies'=>['direct'=>['name'=>'Bigao','active'=>true,'billing'=>['kind'=>'exempt'],'self_service'=>false],'reseller'=>['name'=>'Revenda','active'=>true,'self_service'=>true,'billing'=>['kind'=>'prepaid','day'=>5]]],'devices'=>[],'customers'=>['reseller'=>['customer'=>['name'=>'Cliente','active'=>true]]],'sales'=>[],'invoices'=>[]];
foreach(['a','b','c'] as $id)$b['devices'][$id]=['id'=>$id,'company'=>'direct','name'=>$id,'enabled'=>true];
foreach(['x','y','z'] as $id)$b['devices'][$id]=['id'=>$id,'company'=>'reseller','name'=>$id,'enabled'=>true,'customer'=>$id==='x'?'customer':''];
$due=date('Y-m-d',strtotime('-3 days',$now));$month=substr($due,0,7);
$b['sales']['@admin']=['prices'=>['direct'=>['cents'=>3500,'day'=>10]],'invoices'=>['test'=>['id'=>'test','target'=>'direct','name'=>'Bigao','total'=>3500,'month'=>$month,'due'=>$due,'paid_on'=>null]],'expenses'=>[]];
$b['sales']['company:reseller']=['prices'=>['customer'=>['cents'=>2000,'day'=>10]],'invoices'=>['c'=>['id'=>'c','target'=>'customer','name'=>'Cliente','total'=>2000,'month'=>$month,'due'=>$due,'paid_on'=>null]],'expenses'=>[]];
$end=salesDeadline($due);
check(screenBilling($b,$b['devices']['a'],$end-1)['allowed'],'Commercial grace allows all direct screens');
check(!screenBilling($b,$b['devices']['a'],$end)['allowed']&&!screenBilling($b,$b['devices']['b'],$end)['allowed'],'All direct customer TVs block after two complete days');
check(!screenBilling($b,$b['devices']['x'],$end)['allowed']&&screenBilling($b,$b['devices']['y'],$end)['allowed'],'Only assigned customer screens block; other free TVs unaffected');
$b['sales']['@admin']['invoices']['test']['paid_on']=$today;
check(screenBilling($b,$b['devices']['a'],$end)['allowed'],'Manual receipt unblocks direct company');
check(salesHome($b,'',substr($today,0,7))['totals']['received']===3500,'Company receipt reflected in dashboard');
check(!screenBilling($b,$b['devices']['z'],$now)['allowed'],'Platform extra still awaits separate Pix');
finEnsureCompany($b,'reseller',$now);
$invoice=array_key_first($b['invoices']);$b['invoices'][$invoice]['pix']=['key'=>'k','ref'=>'ref'];
$fake=['id'=>'12345','external_reference'=>'ref','payment_method_id'=>'pix','currency_id'=>'BRL','live_mode'=>true,'transaction_amount'=>5,'status'=>'approved','date_approved'=>date(DATE_ATOM)];
$wrong=$fake;$wrong['transaction_amount']=1;check(!mpMatches($b['invoices'][$invoice],$wrong),'Wrong amount cannot authorize payment');
$wrong=$fake;$wrong['live_mode']=false;check(!mpMatches($b['invoices'][$invoice],$wrong),'Test payment cannot authorize production');
mpApply($b,$invoice,$fake);$paidEnd=screenPaidUntil($b,'reseller','z');
check(date('j',$paidEnd-1)==='5','Fixed due day 5');check(screenBilling($b,$b['devices']['z'],$now)['allowed'],'Approved provider payment releases extra');
mpApply($b,$invoice,$fake);check(screenPaidUntil($b,'reseller','z')===$paidEnd,'Duplicate webhook never extends rights twice');
check(mpSignature('123','req','ts=1234567890,v1='.hash_hmac('sha256','id:123;request-id:req;ts:1234567890;','secret'),'secret'),'Authentic signature accepted');
check(!mpSignature('124','req','ts=1234567890,v1='.hash_hmac('sha256','id:123;request-id:req;ts:1234567890;','secret'),'secret'),'Tampered signature rejected');
echo "Commercial blocking, separate receipts, fixed billing and verified Pix fixture checks passed\n";
