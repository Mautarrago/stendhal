<?php
declare(strict_types=1);
require '/var/www/html/lib.php';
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
