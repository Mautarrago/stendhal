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
  foreach($d['companies'] as $id=>$row)if(empty($row['self_service'])&&!empty($row['active']))$out[$id]=['id'=>$id,'name'=>$row['name'],'count'=>finCount($d,(string)$id),'kind'=>'company'];
 }else{
  foreach($d['customers'][$c]??[] as $id=>$row){
   if(empty($row['active']))continue;
   $ids=array_values(array_filter(companyScreenIds($d,$c),fn($v)=>($d['devices'][$v]['customer']??'')===$id));
   $out[$id]=['id'=>$id,'name'=>$row['name'],'count'=>count($ids),'kind'=>'customer','devices'=>$ids];
  }
  // Keep previous per-TV commercial contracts and history; new contracts are by customer.
  foreach(companyScreenIds($d,$c) as $id)if(empty($d['devices'][$id]['customer'])&&isset($d['sales']['company:'.$c]['prices'][$id]))$out[$id]=['id'=>$id,'name'=>$d['devices'][$id]['name'],'count'=>1,'kind'=>'legacy'];
 }
 return $out;
}
function salesDue(string $month,int $day): string {
 return $month.'-'.str_pad((string)min(max(1,$day),(int)(new DateTimeImmutable($month.'-01'))->format('t')),2,'0',STR_PAD_LEFT);
}
function salesDeadline(string $due): int {return (int)strtotime($due.' 00:00:00 +3 days');}
function salesGenerate(array &$ledger,array $targets,string $month): void {
 if($month!==date('Y-m'))return;
 foreach($targets as $id=>$t){
  $price=$ledger['prices'][$id]??[];$cents=(int)($price['cents']??0);
  if($cents<=0)continue;
  $start=$price['start_month']??$month;
  if(!isset($price['start_month'])) {
   foreach($ledger['invoices']??[] as $old)if($old['target']===$id&&$old['month']<$start)$start=$old['month'];
   $ledger['prices'][$id]['start_month']=$start;
  }
  // Generate continuously from the configured start, without inventing older charges.
  $cursor=new DateTimeImmutable($start.'-01');$next=(new DateTimeImmutable($month.'-01'))->modify('+1 month')->format('Y-m');$limit=salesDue($next,(int)$price['day'])<=date('Y-m-d',strtotime('+7 days'))?$next:$month;
  for($n=0;$n<120&&($m=$cursor->format('Y-m'))<=$limit;$n++,$cursor=$cursor->modify('+1 month')){
   $key=$m.':'.$id;
   if(isset($ledger['invoices'][$key]))continue;
   $due=salesDue($m,(int)$price['day']);
   // A newly established contract cannot already be overdue on its own first day.
   if($m===$start&&!empty($price['created_on'])&&$due<$price['created_on'])$due=$price['created_on'];
   $ledger['invoices'][$key]=['id'=>$key,'target'=>$id,'name'=>$t['name'],'month'=>$m,'total'=>$cents,'due'=>$due,'paid_on'=>null,'created_at'=>time()];
  }
 }
}
function salesMaintain(array &$d): void {
 foreach($d['sales']??[] as $key=>$_){
  $c=$key==='@admin'?'':(str_starts_with($key,'company:')?substr($key,8):null);
  if($c===null||($c!==''&&!isset($d['companies'][$c])))continue;
  salesGenerate($d['sales'][$key],salesTargets($d,$c),date('Y-m'));
 }
}
function salesTargetStatus(array $ledger,string $id,int $now): array {
 $open=[];foreach($ledger['invoices']??[] as $i)if($i['target']===$id&&empty($i['paid_on'])&&empty($i['voided_at']))$open[]=$i;
 usort($open,fn($a,$b)=>[$a['due'],$a['id']]<=>[$b['due'],$b['id']]);
 $i=$open[0]??null;$today=date('Y-m-d',$now);$due=$i['due']??null;
 if($i){$until=salesDeadline($due);$status=$now>=$until?'blocked':($due<$today?'overdue':($due<=date('Y-m-d',strtotime('+7 days',$now))?'upcoming':'current'));}
 else{
  $price=$ledger['prices'][$id]??[];$until=null;$status='current';
  if(($price['cents']??0)>0){$last=date('Y-m',$now);foreach($ledger['invoices']??[] as $old)if($old['target']===$id&&!empty($old['paid_on'])&&empty($old['voided_at'])&&$old['month']>$last)$last=$old['month'];$next=(new DateTimeImmutable($last.'-01'))->modify('+1 month')->format('Y-m');$due=salesDue($next,(int)$price['day']);$until=salesDeadline($due);if($due<=date('Y-m-d',strtotime('+7 days',$now)))$status='upcoming';}
 }
 return ['status'=>$status,'due'=>$due,'until'=>$until,'invoice'=>$i,'outstanding'=>array_sum(array_column($open,'total'))];
}
function salesScreenBilling(array $d,array $v,int $now): ?array {
 $c=(string)($v['company']??'');$co=$d['companies'][$c]??null;if(!$co)return null;
 $key=empty($co['self_service'])?'@admin':'company:'.$c;
 $target=empty($co['self_service'])?$c:($v['customer']??'');
 if(!$target||($key!=='@admin'&&empty($d['customers'][$c][$target]['active'])))return null;
 $ledger=$d['sales'][$key]??[];if(!$ledger)return null;
 return salesTargetStatus($ledger,$target,$now);
}
function salesHome(array $d,string $c,string $month): array {
 $key=$c===''?'@admin':'company:'.$c;
 $ledger=$d['sales'][$key]??[];return salesSummary($d,$ledger,salesTargets($d,$c),$c,$month);
}
function salesSummary(array $d,array $ledger,array $targets,string $c,string $month): array {
 $priceTotal=0;$billed=0;$received=0;$pending=0;$spent=0;$platformPaid=0;
 foreach($targets as $id=>$t){$price=$ledger['prices'][$id]??['cents'=>0,'day'=>10];$targets[$id]=$t+$price+salesTargetStatus($ledger,(string)$id,time());$priceTotal+=(int)$price['cents'];}
 $rows=[];$openRows=[];$statuses=['upcoming'=>0,'overdue'=>0,'blocked'=>0];foreach($targets as $t)if(isset($statuses[$t['status']]))$statuses[$t['status']]++;
 foreach($ledger['invoices']??[] as $i){
  if(empty($i['voided_at'])){
   if($i['month']===$month){$billed+=(int)$i['total'];if(empty($i['paid_on']))$pending+=(int)$i['total'];}
   if(!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$received+=(int)$i['total'];
  }
  if($i['month']===$month)$rows[]=$i;if(empty($i['paid_on'])&&empty($i['voided_at']))$openRows[]=$i;
 }
 $costs=[];
 foreach($ledger['expenses']??[] as $e)if(str_starts_with($e['date'],$month.'-')){$costs[]=$e;if(empty($e['voided_at']))$spent+=(int)$e['cents'];}
 if($c!=='')foreach($d['invoices']??[] as $i)if($i['company']===$c&&empty($i['voided_at'])&&!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$platformPaid+=(int)$i['total'];
 $platformEstimate=$c===''?0:finEstimate(finPlan($d['companies'][$c]),finCount($d,$c));
 usort($rows,fn($a,$b)=>[$a['due'],$a['name']]<=>[$b['due'],$b['name']]);usort($costs,fn($a,$b)=>strcmp($b['date'],$a['date']));
 return ['month'=>$month,'targets'=>array_values($targets),'invoices'=>$rows,'open_invoices'=>$openRows,'statuses'=>$statuses,'expenses'=>$costs,'totals'=>['projected_revenue'=>$priceTotal,'projected_platform'=>$platformEstimate,'projected_margin'=>$priceTotal-$platformEstimate,'billed'=>$billed,'received'=>$received,'pending'=>$pending,'spent'=>$spent,'platform_paid'=>$platformPaid,'balance'=>$received-$spent-$platformPaid]];
}
function salesAction(array &$d,array $u,string $action,array $p): array {
 [$key,$c]=salesScope($d,$u,$p);
 $d['sales'][$key]??=['prices'=>[],'invoices'=>[],'expenses'=>[]];
 $ledger=&$d['sales'][$key];$targets=salesTargets($d,$c);$id=(string)($p['id']??'');
 if($action==='sales_summary'){
  $month=finMonth($p['month']??date('Y-m'));salesGenerate($ledger,$targets,$month);return salesSummary($d,$ledger,$targets,$c,$month);
 }
 switch($action){
  case 'sales_customer_create':
   if($c===''||empty($d['companies'][$c]['self_service']))fail('Cadastro de cliente disponível para usuários independentes.',403);
   $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
   $id=id();$d['customers'][$c][$id]=['id'=>$id,'name'=>label($p['name']??null),'active'=>true,'created_at'=>time()];
   $ledger['prices'][$id]=['cents'=>finMoney($p['price']??null),'day'=>$day,'start_month'=>date('Y-m'),'created_on'=>date('Y-m-d')];
   return ['ok'=>true,'id'=>$id];
  case 'sales_customer_assign':
   if($c===''||empty($d['customers'][$c][$id]['active']))fail('Cliente não encontrado.',404);
   $ids=$p['ids']??null;if(!is_array($ids)||array_filter($ids,fn($i)=>!is_string($i))||array_diff($ids,companyScreenIds($d,$c)))fail('Seleção de TVs inválida.');
   foreach($ids as $v) {
    $old=$d['devices'][$v]['customer']??'';if($old!==''&&$old!==$id)fail('Retire a TV do cliente anterior antes de transferir.');
    if(($ledger['prices'][$v]['cents']??0)>0)fail('Desative primeiro a mensalidade individual antiga desta TV.');
   }
   foreach(companyScreenIds($d,$c) as $v)if(($d['devices'][$v]['customer']??'')===$id||in_array($v,$ids,true)){
    if(in_array($v,$ids,true))$d['devices'][$v]['customer']=$id;else unset($d['devices'][$v]['customer']);
   }
   break;
  case 'sales_price':
   if(!isset($targets[$id])&&!($c!==''&&in_array($id,companyScreenIds($d,$c),true)&&empty($d['devices'][$id]['customer'])))fail('Empresa ou TV indisponível.',404);
   $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
   $old=$ledger['prices'][$id]??[];$price=finMoney($p['price']??null);$ledger['prices'][$id]=['cents'=>$price,'day'=>$day,'start_month'=>$old['start_month']??date('Y-m'),'created_on'=>$old['created_on']??date('Y-m-d')];
   $key=date('Y-m').':'.$id;$i=$ledger['invoices'][$key]??null;
   if(($targets[$id]['kind']??'legacy')!=='legacy'&&$i&&empty($i['paid_on'])&&empty($i['voided_at'])){
    if($price===0){$ledger['invoices'][$key]['voided_at']=time();$ledger['invoices'][$key]['voided_by']=$u['id'];}
    else{$ledger['invoices'][$key]['total']=$price;$due=salesDue(date('Y-m'),$day);$first=$ledger['prices'][$id]['created_on'];$ledger['invoices'][$key]['due']=max($due,substr($first,0,7)===date('Y-m')?$first:$due);}
   }
   break;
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
