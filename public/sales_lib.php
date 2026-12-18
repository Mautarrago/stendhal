<?php
declare(strict_types=1);
/* Commercial receipts are separate from the platform's screen subscription invoices. */
function salesScope(array $d,array $u,array $p): array {
 $kind=$p['scope']??'company';
 if($kind==='admin'){
  if($u['role']!=='admin')fail('Somente administrador.',403);
  return ['@admin',''];
 }
 if($kind!=='company')fail('Financeiro inválido.');
 $c=company($d,$u,(string)($p['company']??''));return ['company:'.$c,$c];
}
function salesTargets(array $d,string $c): array {
 $out=[];
 if($c===''){
  $owner=$d['billing_settings']['owner_company']??'';
  foreach($d['companies'] as $id=>$row)if($id!==$owner&&empty($row['self_service'])&&!empty($row['active']))$out[$id]=['id'=>$id,'name'=>$row['name'],'count'=>finCount($d,(string)$id)];
 }else foreach(companyScreenIds($d,$c) as $id)$out[$id]=['id'=>$id,'name'=>$d['devices'][$id]['name'],'count'=>1];
 return $out;
}
function salesGenerate(array &$ledger,array $targets,string $month): void {
 if($month!==date('Y-m'))return;
 $last=(int)(new DateTimeImmutable($month.'-01'))->format('t');
 foreach($targets as $id=>$t){
  $price=$ledger['prices'][$id]??[];$cents=(int)($price['cents']??0);
  if($cents<=0)continue;
  $key=$month.':'.$id;
  if(isset($ledger['invoices'][$key]))continue;
  $due=$month.'-'.str_pad((string)min((int)$price['day'],$last),2,'0',STR_PAD_LEFT);
  $ledger['invoices'][$key]=['id'=>$key,'target'=>$id,'name'=>$t['name'],'month'=>$month,'total'=>$cents,'due'=>$due,'paid_on'=>null,'created_at'=>time()];
 }
}
function salesSummary(array $d,array $ledger,array $targets,string $c,string $month): array {
 $priceTotal=0;$billed=0;$received=0;$pending=0;$spent=0;$platformPaid=0;
 foreach($targets as $id=>$t){$price=$ledger['prices'][$id]??['cents'=>0,'day'=>10];$targets[$id]=$t+$price;$priceTotal+=(int)$price['cents'];}
 $rows=[];
 foreach($ledger['invoices']??[] as $i){
  if(empty($i['voided_at'])){
   if($i['month']===$month){$billed+=(int)$i['total'];if(empty($i['paid_on']))$pending+=(int)$i['total'];}
   if(!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$received+=(int)$i['total'];
  }
  if($i['month']===$month)$rows[]=$i;
 }
 $costs=[];
 foreach($ledger['expenses']??[] as $e)if(str_starts_with($e['date'],$month.'-')){$costs[]=$e;if(empty($e['voided_at']))$spent+=(int)$e['cents'];}
 if($c!=='')foreach($d['invoices']??[] as $i)if($i['company']===$c&&empty($i['voided_at'])&&!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$platformPaid+=(int)$i['total'];
 $platformEstimate=$c===''?0:finEstimate(finPlan($d['companies'][$c]),finCount($d,$c));
 usort($rows,fn($a,$b)=>[$a['due'],$a['name']]<=>[$b['due'],$b['name']]);usort($costs,fn($a,$b)=>strcmp($b['date'],$a['date']));
 return ['month'=>$month,'targets'=>array_values($targets),'invoices'=>$rows,'expenses'=>$costs,'totals'=>['projected_revenue'=>$priceTotal,'projected_platform'=>$platformEstimate,'projected_margin'=>$priceTotal-$platformEstimate,'billed'=>$billed,'received'=>$received,'pending'=>$pending,'spent'=>$spent,'platform_paid'=>$platformPaid,'balance'=>$received-$spent-$platformPaid]];
}
function salesAction(array &$d,array $u,string $action,array $p): array {
 [$key,$c]=salesScope($d,$u,$p);
 $d['sales'][$key]??=['prices'=>[],'invoices'=>[],'expenses'=>[]];
 $ledger=&$d['sales'][$key];$targets=salesTargets($d,$c);$id=(string)($p['id']??'');
 if($action==='sales_summary'){
  $month=finMonth($p['month']??date('Y-m'));salesGenerate($ledger,$targets,$month);return salesSummary($d,$ledger,$targets,$c,$month);
 }
 switch($action){
  case 'sales_price':
   if(!isset($targets[$id]))fail('Empresa ou TV indisponível.',404);
   $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
   $ledger['prices'][$id]=['cents'=>finMoney($p['price']??null),'day'=>$day];break;
  case 'sales_pay':
   $i=$ledger['invoices'][$id]??null;if(!$i||!empty($i['voided_at'])||!empty($i['paid_on']))fail('Mensalidade indisponível.',404);
   $date=finDate($p['date']??null);if($date>date('Y-m-d'))fail('Data futura.');
   $ledger['invoices'][$id]['paid_on']=$date;$ledger['invoices'][$id]['paid_by']=$u['id'];break;
  case 'sales_unpay':
   $i=$ledger['invoices'][$id]??null;if(!$i||empty($i['paid_on'])||!empty($i['voided_at']))fail('Recebimento indisponível.',404);
   $ledger['invoices'][$id]['reversals'][]=['paid_on'=>$i['paid_on'],'actor'=>$u['id'],'at'=>time()];
   $ledger['invoices'][$id]['paid_on']=null;unset($ledger['invoices'][$id]['paid_by']);break;
  case 'sales_invoice_void':
   $i=$ledger['invoices'][$id]??null;if(!$i||!empty($i['paid_on'])||!empty($i['voided_at']))fail('Mensalidade indisponível.',404);
   $ledger['invoices'][$id]['voided_at']=time();$ledger['invoices'][$id]['voided_by']=$u['id'];break;
  case 'sales_expense':
   $total=finMoney($p['amount']??null);if($total<=0)fail('Valor deve ser positivo.');
   $date=finDate($p['date']??null);if($date>date('Y-m-d'))fail('Data futura.');
   $id=id();$ledger['expenses'][$id]=['id'=>$id,'name'=>label($p['name']??null,160),'cents'=>$total,'date'=>$date,'actor'=>$u['id']];break;
  case 'sales_expense_void':
   $e=$ledger['expenses'][$id]??null;if(!$e||!empty($e['voided_at']))fail('Despesa indisponível.',404);
   $ledger['expenses'][$id]['voided_at']=time();$ledger['expenses'][$id]['voided_by']=$u['id'];break;
  default:fail('Operação desconhecida.',404);
 }
 return ['ok'=>true];
}
