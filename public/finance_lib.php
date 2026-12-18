<?php
declare(strict_types=1);
function finMoney(mixed $value): int {
    if(!is_string($value)&&!is_int($value))fail('Valor inválido.');
    $v=trim((string)$value);
    if(!preg_match('/^(\d{1,7})(?:[,.](\d{1,2}))?$/D',$v,$m))fail('Informe um valor em reais, com até 2 centavos.');
    return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
}
function finMonth(mixed $m): string {
    if(!is_string($m)||!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D',$m))fail('Competência inválida.');
    return $m;
}
function finDate(mixed $d): string {
    if(!is_string($d)||!preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/D',$d,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))fail('Data inválida.');
    return $d;
}
function finPlan(array $c): array {
 $standard=standardPlan($c);$exempt=exemptPlan($c);
 return ['kind'=>$exempt?'exempt':($standard?'prepaid':'custom'),'included'=>$standard?2:0,'cents'=>$exempt?0:($standard?500:(int)($c['billing']['cents']??0)),'day'=>$standard?(in_array((int)($c['billing']['day']??10),[5,10,15],true)?(int)$c['billing']['day']:10):(int)($c['billing']['day']??10)];
}
function screenDueSelect(array &$d,string $c,mixed $raw): void {
 if(empty($d['companies'][$c]['self_service']))fail('Plano incompatível.');
 $day=filter_var($raw,FILTER_VALIDATE_INT);if(!in_array($day,[5,10,15],true))fail('Escolha dia 5, 10 ou 15.');
 if($day!==finPlan($d['companies'][$c])['day'])foreach($d['invoices']??[] as $x)if($x['company']===$c&&($x['kind']??'')==='screen'&&(!empty($x['paid_on'])||!empty($x['pix']['key'])))fail('Vencimento fixado após o primeiro Pix.');
 $d['companies'][$c]['billing']['day']=$day;
}
function finCount(array $d,string $company): int {return count(companyScreenIds($d,$company));}
function finEstimate(array $plan,int $count): int {return max(0,$count-$plan['included'])*$plan['cents'];}
function finScreenInvoiceOpen(array $i): bool{return ($i['kind']??'')==='screen'&&empty($i['paid_on'])&&empty($i['voided_at']);}
/* Origin-based billing: public or ADM-created independent users pay per extra TV; direct ADM companies are exempt. */
function finApplyPricingPolicy(array &$d,?int $now=null): void {
 $now??=time();$settings=$d['billing_settings']??[];
 if(!empty($settings['pricing_policy_327']))return;
 $settings['pricing_policy_327']=true;unset($settings['owner_company']);$d['billing_settings']=$settings;
 foreach($d['companies']??[] as $id=>$company){
  $old=$company['billing']??[];$wanted=!empty($company['self_service'])?'prepaid':'exempt';
  if(($old['kind']??'')!==$wanted){
   if($old&&!isset($company['billing_before_327']))$d['companies'][$id]['billing_before_327']=$old;
   $d['companies'][$id]['billing']=$wanted==='exempt'?['kind'=>'exempt','day'=>(int)($old['day']??10)]:['kind'=>'prepaid','day'=>(int)($old['day']??10),'free_ids'=>$old['free_ids']??[]];
  }
  foreach($d['invoices']??[] as $key=>$invoice)if(($invoice['company']??'')===(string)$id&&empty($invoice['paid_on'])&&empty($invoice['voided_at'])&&($wanted==='exempt'||($invoice['kind']??'')!=='screen')){
   $d['invoices'][$key]['voided_at']=$now;$d['invoices'][$key]['void_reason']='Correção: cadastro direto do ADM sem cobrança por tela';
  }
 }
}
function finEnsureCompany(array &$d,string $c,?int $now=null): int {
 $now??=time();$company=$d['companies'][$c]??[];if(!$company)return 0;
 $ids=companyScreenIds($d,$c);
 // Adopt the free plan for existing unpriced companies without disrupting a
 // legacy company already using three or more TVs or an explicit contract.
 if(!isset($company['billing'])&&count($ids)<=2){$d['companies'][$c]['billing']=['kind'=>'prepaid','day'=>10];$company=$d['companies'][$c];}
 $free=standardFreeIds($d,$c);
 $paidPlan=standardPlan($company)&&!empty($company['active']);
 $extra=$paidPlan?array_values(array_diff($ids,$free)):[];
 $pending=[];$made=0;
 foreach($d['invoices']??[] as $id=>$i)if(($i['company']??'')===$c&&finScreenInvoiceOpen($i)){
  $device=$i['device']??'';
  if(!in_array($device,$extra,true)||isset($pending[$device])){$d['invoices'][$id]['voided_at']=$now;$d['invoices'][$id]['void_reason']='Tela gratuita, arquivada ou plano alterado';}
  else $pending[$device]=$id;
 }
 foreach($extra as $device){
  if(isset($pending[$device]))continue;
  $paid=screenPaidUntil($d,$c,$device);if($paid>$now+(!empty($company['self_service'])?604800:259200))continue;
  $id='screen:'.id();$due=$paid?:$now;$fixed=!empty($company['self_service']);$dueDate=date('Y-m-d',$fixed&&$paid?$paid-1:$due);
  $d['invoices'][$id]=['id'=>$id,'kind'=>'screen','company'=>$c,'device'=>$device,'device_name'=>$d['devices'][$device]['name']??'TV','name'=>$company['name'],'month'=>substr($dueDate,0,7),'count'=>1,'unit'=>500,'total'=>500,'due'=>$dueDate,'due_at'=>$due,'paid_on'=>null,'created_at'=>$now,'created_by'=>'system'];
  $made++;
 }
 return $made;
}
function finEnsureAll(array &$d): int {$n=0;foreach(array_keys($d['companies']) as $c)$n+=finEnsureCompany($d,(string)$c);return $n;}
function finCompanyDetails(array $d,string $c): array {
 $company=$d['companies'][$c];$plan=finPlan($company);$n=finCount($d,$c);$screens=[];
 foreach(companyScreenIds($d,$c) as $id){$v=$d['devices'][$id];$screens[]=['id'=>$id,'name'=>$v['name']]+screenBilling($d,$v);}
 $invoices=array_values(array_filter($d['invoices']??[],fn($i)=>$i['company']===$c&&empty($i['voided_at'])));
 usort($invoices,fn($a,$b)=>[$b['created_at'],$b['id']]<=>[$a['created_at'],$a['id']]);
 $pending=array_values(array_filter($invoices,fn($i)=>empty($i['paid_on'])));
 $pendingTotal=array_sum(array_column($pending,'total'));
 return $plan+['count'=>$n,'estimate'=>finEstimate($plan,$n),'screens'=>$screens,'pending'=>$pending,'pending_total'=>$pendingTotal,'history'=>array_slice($invoices,0,30),'free_ids'=>standardFreeIds($d,$c),'pix_key'=>$d['billing_settings']['pix_key']??'','pix_name'=>$d['billing_settings']['pix_name']??'','pix_auto'=>function_exists('mpConfigured')&&mpConfigured(),'due_locked'=>count(array_filter($invoices,fn($i)=>($i['kind']??'')==='screen'&&(!empty($i['paid_on'])||!empty($i['pix']['key']))))>0];
}
function finPayInvoice(array &$d,array $u,string $id,string $date,?int $approvedAt=null): void {
 if(!isset($d['invoices'][$id])||!empty($d['invoices'][$id]['voided_at']))fail('Cobrança não encontrada ou cancelada.',404);
 $i=$d['invoices'][$id];if(!empty($i['paid_on']))fail('Cobrança já recebida.',409);
 if($date>date('Y-m-d'))fail('Data de recebimento não pode ser futura.');
 if(($i['kind']??'')==='screen'){
  $c=$i['company'];$device=$i['device'];if(!standardPlan($d['companies'][$c]??[])||!in_array($device,companyScreenIds($d,$c),true)||in_array($device,standardFreeIds($d,$c),true))fail('TV não está no plano pré-pago.',409);
  if($date<date('Y-m-d',$i['created_at']))fail('Data anterior à criação da cobrança.');
  $previous=screenPaidUntil($d,$c,$device);$paidTime=$approvedAt??($date===date('Y-m-d')?time():(int)strtotime($date.' 00:00:00'));
  $from=$previous&&$paidTime<=$previous+172800?$previous:$paidTime;
  $end=$from+2592000;
  if(!empty($d['companies'][$c]['self_service'])){
   $day=finPlan($d['companies'][$c])['day'];$base=$previous&&$paidTime<=$previous+172800?$previous-1:$paidTime;
   $next=(new DateTimeImmutable(date('Y-m-01',$base)))->modify('+1 month')->format('Y-m');
   $end=(int)strtotime($next.'-'.str_pad((string)$day,2,'0',STR_PAD_LEFT).' 00:00:00 +1 day');
   // A legacy renewal must never shorten an already paid lease.
   if($end<=$from)$end=(int)strtotime('+1 month',$end);
  }
  $d['invoices'][$id]['coverage_start']=$from;$d['invoices'][$id]['coverage_end']=$end;
 }
 $d['invoices'][$id]['paid_on']=$date;$d['invoices'][$id]['paid_by']=$u['id'];
}
function finSummary(array $d,string $month): array {
    $month=finMonth($month);
    $screenCounts=['upcoming'=>0,'overdue'=>0,'blocked'=>0,'pending'=>0];$screens=[];$companies=[];$billed=0;$received=0;$expenses=0;$outstanding=0;$overdue=0;$now=date('Y-m-d');
    $separate=!empty($d['billing_settings']['pricing_policy_327']);
    foreach($d['companies'] as $id=>$c){
        if($separate&&empty($c['self_service']))continue;
        $plan=finPlan($c);$n=finCount($d,$id);
        foreach(companyScreenIds($d,(string)$id) as $vid){
          if(!standardPlan($c)||in_array($vid,standardFreeIds($d,(string)$id),true))continue;
          $paid=screenPaidUntil($d,(string)$id,$vid);$nowTime=time();
          $state=!$paid?'pending':($nowTime>=$paid+172800?'blocked':($nowTime>=$paid?'overdue':($paid<=$nowTime+7*86400?'upcoming':'current')));
          if(isset($screenCounts[$state]))$screenCounts[$state]++;
          $screens[]=['company'=>$id,'name'=>$c['name'],'device'=>$vid,'device_name'=>$d['devices'][$vid]['name'],'status'=>$state,'due'=>$paid?date('Y-m-d',$paid-1):null];
        }
        $companies[]=['id'=>$id,'name'=>$c['name'],'city'=>$c['city']??'','active'=>$c['active'],'count'=>$n,'kind'=>$plan['kind'],'included'=>$plan['included'],'cents'=>$plan['cents'],'day'=>$plan['day'],'estimate'=>finEstimate($plan,$n),'pending_total'=>array_sum(array_map(fn($i)=>$i['company']===$id&&finScreenInvoiceOpen($i)?$i['total']:0,$d['invoices']??[]))];
    }
    $invoices=[];foreach($d['invoices']??[] as $i){
        if(!empty($i['voided_at'])||($separate&&empty($d['companies'][$i['company']]['self_service'])))continue;
        if($i['month']===$month){$billed+=$i['total'];$invoices[]=$i;}
        if(!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$received+=$i['total'];
        if(empty($i['paid_on'])){$outstanding+=$i['total'];if($i['due']<$now)$overdue+=$i['total'];}
    }
    $costs=[];foreach($d['expenses']??[] as $e)if(str_starts_with($e['date'],$month.'-')&&empty($e['voided_at'])){$expenses+=$e['cents'];$costs[]=$e;}
    usort($companies,fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    usort($invoices,fn($a,$b)=>[$a['due'],$a['name']]<=>[$b['due'],$b['name']]);
    usort($costs,fn($a,$b)=>$b['date']<=>$a['date']);
    return ['month'=>$month,'companies'=>$companies,'screens'=>$screens,'screen_counts'=>$screenCounts,'pix_auto'=>function_exists('mpConfigured')&&mpConfigured(),'invoices'=>$invoices,'expenses'=>$costs,'totals'=>['billed'=>$billed,'received'=>$received,'spent'=>$expenses,'balance'=>$received-$expenses,'outstanding'=>$outstanding,'overdue'=>$overdue]];
}
function finAction(array &$d,array $u,string $action,array $p): array {
    if(($u['role']??null)!=='admin')fail('Somente administrador.',403);
    $c=(string)($p['company']??'');$id=(string)($p['id']??'');
    switch($action){
        case 'finance_plan':
            if(!isset($d['companies'][$c]))fail('Empresa não encontrada.',404);
            $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);
            if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
            $kind=$p['kind']??'prepaid';if(!in_array($kind,['custom','prepaid','exempt'],true))fail('Plano inválido.');
            if(!empty($d['billing_settings']['pricing_policy_327'])){
             $expected=!empty($d['companies'][$c]['self_service'])?'prepaid':'exempt';
             if($kind!==$expected)fail('Cadastro direto do ADM: isento. Usuários independentes: duas TVs grátis e R$ 5 por extra.');
            }
            $old=$d['companies'][$c]['billing']??[];
            if($kind==='prepaid'&&!empty($d['companies'][$c]['self_service'])){
              if(!in_array($day,[5,10,15],true))fail('Vencimento: dia 5, 10 ou 15.');
              if($day!==finPlan($d['companies'][$c])['day'])foreach($d['invoices']??[] as $i)if($i['company']===$c&&($i['kind']??'')==='screen'&&(!empty($i['paid_on'])||!empty($i['pix']['key'])))fail('Vencimento fixado após o primeiro Pix.');
            }
            $d['companies'][$c]['billing']=$kind==='prepaid'?['kind'=>'prepaid','day'=>$day,'free_ids'=>$old['free_ids']??[]]:($kind==='exempt'?['kind'=>'exempt','day'=>$day]:['kind'=>'custom','cents'=>finMoney($p['price']??null),'day'=>$day]);
            if($kind!=='custom')foreach($d['invoices']??[] as $key=>$invoice)if($invoice['company']===$c&&($invoice['kind']??'')!=='screen'&&empty($invoice['paid_on'])&&empty($invoice['voided_at'])){
                $d['invoices'][$key]['voided_at']=time();$d['invoices'][$key]['void_reason']='Plano atualizado pelo administrador';
            }
            finEnsureCompany($d,$c);break;
        case 'finance_free_screens':
            if(!isset($d['companies'][$c])||!standardPlan($d['companies'][$c]))fail('Plano incompatível.');
            $ids=$p['ids']??null;$all=companyScreenIds($d,$c);
            if(!is_array($ids)||count($ids)!==min(2,count($all))||array_filter($ids,fn($id)=>!is_string($id))||count(array_unique($ids))!==count($ids)||array_diff($ids,$all))fail('Selecione as duas TVs gratuitas.');
            $d['companies'][$c]['billing']['free_ids']=array_values($ids);finEnsureCompany($d,$c);break;
        case 'finance_payment_settings':
            $key=trim((string)($p['pix_key']??''));$name=trim((string)($p['pix_name']??''));if(strlen($key)>140||strlen($name)>100)fail('Dados Pix muito longos.');
            $d['billing_settings']=array_merge($d['billing_settings']??[],['pix_key'=>$key,'pix_name'=>$name]);break;
        case 'finance_generate':
            $month=finMonth($p['month']??null);$made=0;
            foreach($d['companies'] as $key=>$company){
                $plan=finPlan($company);$n=finCount($d,$key);
                $invoiceId=$month.':'.$key;
                if($plan['kind']==='prepaid'||!$company['active']||!$n||$plan['cents']<=0||isset($d['invoices'][$invoiceId]))continue;
                $last=(int)(new DateTimeImmutable($month.'-01'))->format('t');
                $due=$month.'-'.str_pad((string)min($plan['day'],$last),2,'0',STR_PAD_LEFT);
                $d['invoices'][$invoiceId]=['id'=>$invoiceId,'company'=>$key,'name'=>$company['name'],'month'=>$month,'count'=>$n,'unit'=>$plan['cents'],'total'=>$n*$plan['cents'],'due'=>$due,'paid_on'=>null,'created_at'=>time(),'created_by'=>$u['id']];
                $made++;
            }
            if($month===date('Y-m'))$made+=finEnsureAll($d);return ['ok'=>true,'created'=>$made];
        case 'finance_paid':
            if(function_exists('mpConfigured')&&mpConfigured()&&($d['invoices'][$id]['kind']??'')==='screen')fail('A baixa das TVs é automática pelo Pix.',403);
            finPayInvoice($d,$u,$id,finDate($p['date']??null));break;
        case 'finance_paid_batch':
            if(function_exists('mpConfigured')&&mpConfigured())fail('A baixa das TVs é automática pelo Pix.',403);
            if(!isset($d['companies'][$c]))fail('Empresa não encontrada.');
            $ids=$p['ids']??[];$date=finDate($p['date']??null);
            if(!is_array($ids)||!$ids||count($ids)>100||array_filter($ids,fn($id)=>!is_string($id))||count(array_unique($ids))!==count($ids))fail('Seleção inválida.');
            foreach($ids as $x){$i=$d['invoices'][$x]??null;if(!$i||$i['company']!==$c||!finScreenInvoiceOpen($i))fail('Cobrança inválida ou já recebida.',409);}
            foreach($ids as $x)finPayInvoice($d,$u,$x,$date);
            break;
        case 'finance_unpay':
            if(($d['invoices'][$id]['paid_by']??'')==='mercadopago')fail('Estornos Pix devem ser processados no provedor.',403);
            if(!isset($d['invoices'][$id])||empty($d['invoices'][$id]['paid_on']))fail('Recebimento não encontrado.',404);
            $d['invoices'][$id]['reversals'][]=['date'=>$d['invoices'][$id]['paid_on'],'actor'=>$u['id'],'at'=>time()];
            $d['invoices'][$id]['paid_on']=null;unset($d['invoices'][$id]['paid_by']);
            if(($d['invoices'][$id]['kind']??'')==='screen'){$d['invoices'][$id]['voided_at']=time();$d['invoices'][$id]['void_reason']='Pagamento estornado';finEnsureCompany($d,$d['invoices'][$id]['company']);}
            break;
        case 'finance_expense':
            $amount=finMoney($p['amount']??null);if($amount<=0)fail('Despesa deve ser positiva.');
            $date=finDate($p['date']??null);if($date>date('Y-m-d'))fail('Data da despesa não pode ser futura.');
            $id=id();$d['expenses'][$id]=['id'=>$id,'date'=>$date,'name'=>label($p['name']??null,160),'cents'=>$amount,'actor'=>$u['id'],'created_at'=>time()];break;
        case 'finance_void_expense':
            if(!isset($d['expenses'][$id])||!empty($d['expenses'][$id]['voided_at']))fail('Despesa não encontrada.',404);
            $d['expenses'][$id]['voided_at']=time();$d['expenses'][$id]['voided_by']=$u['id'];break;
        default:fail('Operação financeira desconhecida.',404);
    }
    return ['ok'=>true];
}

