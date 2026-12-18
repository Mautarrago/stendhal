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
    return ['cents'=>(int)($c['billing']['cents']??0),'day'=>(int)($c['billing']['day']??10)];
}
function finCount(array $d,string $company): int {
    return count(array_filter($d['devices'],fn($v)=>($v['company']??null)===$company&&empty($v['archived'])));
}
function finSummary(array $d,string $month): array {
    $month=finMonth($month);
    $companies=[];$billed=0;$received=0;$expenses=0;$outstanding=0;$overdue=0;$now=date('Y-m-d');
    foreach($d['companies'] as $id=>$c){
        $plan=finPlan($c);$n=finCount($d,$id);
        $companies[]=['id'=>$id,'name'=>$c['name'],'city'=>$c['city']??'','active'=>$c['active'],'count'=>$n,'cents'=>$plan['cents'],'day'=>$plan['day'],'estimate'=>$n*$plan['cents']];
    }
    $invoices=[];foreach($d['invoices']??[] as $i){
        if($i['month']===$month){$billed+=$i['total'];$invoices[]=$i;}
        if(!empty($i['paid_on'])&&str_starts_with($i['paid_on'],$month.'-'))$received+=$i['total'];
        if(empty($i['paid_on'])){$outstanding+=$i['total'];if($i['due']<$now)$overdue+=$i['total'];}
    }
    $costs=[];foreach($d['expenses']??[] as $e)if(str_starts_with($e['date'],$month.'-')&&empty($e['voided_at'])){$expenses+=$e['cents'];$costs[]=$e;}
    usort($companies,fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    usort($invoices,fn($a,$b)=>[$a['due'],$a['name']]<=>[$b['due'],$b['name']]);
    usort($costs,fn($a,$b)=>$b['date']<=>$a['date']);
    return ['month'=>$month,'companies'=>$companies,'invoices'=>$invoices,'expenses'=>$costs,'totals'=>['billed'=>$billed,'received'=>$received,'spent'=>$expenses,'balance'=>$received-$expenses,'outstanding'=>$outstanding,'overdue'=>$overdue]];
}
function finAction(array &$d,array $u,string $action,array $p): array {
    if(($u['role']??null)!=='admin')fail('Somente administrador.',403);
    $c=(string)($p['company']??'');$id=(string)($p['id']??'');
    switch($action){
        case 'finance_plan':
            if(!isset($d['companies'][$c]))fail('Empresa não encontrada.',404);
            $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);
            if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
            $d['companies'][$c]['billing']=['cents'=>finMoney($p['price']??null),'day'=>$day];break;
        case 'finance_generate':
            $month=finMonth($p['month']??null);$made=0;
            foreach($d['companies'] as $key=>$company){
                $plan=finPlan($company);$n=finCount($d,$key);
                $invoiceId=$month.':'.$key;
                if(!$company['active']||!$n||$plan['cents']<=0||isset($d['invoices'][$invoiceId]))continue;
                $last=(int)(new DateTimeImmutable($month.'-01'))->format('t');
                $due=$month.'-'.str_pad((string)min($plan['day'],$last),2,'0',STR_PAD_LEFT);
                $d['invoices'][$invoiceId]=['id'=>$invoiceId,'company'=>$key,'name'=>$company['name'],'month'=>$month,'count'=>$n,'unit'=>$plan['cents'],'total'=>$n*$plan['cents'],'due'=>$due,'paid_on'=>null,'created_at'=>time(),'created_by'=>$u['id']];
                $made++;
            }
            return ['ok'=>true,'created'=>$made];
        case 'finance_paid':
            if(!isset($d['invoices'][$id]))fail('Cobrança não encontrada.',404);
            if(!empty($d['invoices'][$id]['paid_on']))fail('Cobrança já recebida.',409);
            $date=finDate($p['date']??null);if($date>date('Y-m-d'))fail('Data de recebimento não pode ser futura.');
            $d['invoices'][$id]['paid_on']=$date;$d['invoices'][$id]['paid_by']=$u['id'];break;
        case 'finance_unpay':
            if(!isset($d['invoices'][$id])||empty($d['invoices'][$id]['paid_on']))fail('Recebimento não encontrado.',404);
            $d['invoices'][$id]['reversals'][]=['date'=>$d['invoices'][$id]['paid_on'],'actor'=>$u['id'],'at'=>time()];
            $d['invoices'][$id]['paid_on']=null;unset($d['invoices'][$id]['paid_by']);break;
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
