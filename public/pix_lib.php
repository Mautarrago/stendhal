<?php
declare(strict_types=1);
/* Pix exclusively for prepaid extra screens. Never trust the notification amount/status. */
function mpConfig(): array {
 $env=['token'=>getenv('MIDIA_MP_ACCESS_TOKEN')?:'','secret'=>getenv('MIDIA_MP_WEBHOOK_SECRET')?:'','url'=>getenv('MIDIA_PUBLIC_URL')?:''];
 if($env['token']!==''||$env['secret']!=='')return $env;
 $path=storage().'/pix-config.json';
 return is_file($path)?(json_decode(file_get_contents($path),true)?:[]):[];
}
function mpConfigured(): bool {
 $c=mpConfig();return str_starts_with($c['token']??'','APP_USR-')&&strlen($c['secret']??'')>=16&&preg_match('~^https://[A-Za-z0-9.-]+(?::[0-9]+)?(?:/[A-Za-z0-9_-]+)*/?$~D',$c['url']??'')===1;
}
function mpSaveConfig(array $p): void {
 if(getenv('MIDIA_MP_ACCESS_TOKEN')||getenv('MIDIA_MP_WEBHOOK_SECRET'))fail('Credenciais gerenciadas no servidor.');
 $token=trim((string)($p['mp_token']??''));$secret=trim((string)($p['mp_secret']??''));$url=rtrim(trim((string)($p['mp_url']??'')),'/');
 if(!preg_match('/^APP_USR-[A-Za-z0-9_-]{20,250}$/D',$token)||!preg_match('/^[A-Za-z0-9_-]{16,256}$/D',$secret)||!preg_match('~^https://[A-Za-z0-9.-]+(?::[0-9]+)?(?:/[A-Za-z0-9_-]+)*$~D',$url))fail('Informe as credenciais de produção e a URL HTTPS do painel.');
 $dir=storage();$tmp=tempnam($dir,'pix-');if(!$tmp)fail('Falha ao salvar Pix.',500);
 try{chmod($tmp,0600);if(file_put_contents($tmp,json_encode(['token'=>$token,'secret'=>$secret,'url'=>$url],JSON_THROW_ON_ERROR))===false||!rename($tmp,$dir.'/pix-config.json'))fail('Falha ao salvar Pix.',500);}finally{if(is_file($tmp))unlink($tmp);}
}
function mpRequest(string $path,?array $body=null,?string $key=null): array {
 if(!mpConfigured())fail('Pix automático ainda não configurado pelo administrador.',503);
 if(!preg_match('~^/v1/payments(?:/[0-9]+)?$~D',$path))throw new RuntimeException('Invalid payment API path');
 $h=['Authorization: Bearer '.mpConfig()['token'],'Accept: application/json','Content-Type: application/json'];
 if($key)$h[]='X-Idempotency-Key: '.$key;
 $ctx=stream_context_create(['http'=>['method'=>$body===null?'GET':'POST','header'=>implode("\r\n",$h),'content'=>$body===null?'':json_encode($body,JSON_THROW_ON_ERROR),'timeout'=>8,'ignore_errors'=>true,'follow_location'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
 $raw=@file_get_contents('https://api.mercadopago.com'.$path,false,$ctx,0,1048576);
 $status=0;foreach($http_response_header??[] as $line)if(preg_match('~^HTTP/\S+ (\d+)~',$line,$m))$status=(int)$m[1];
 $r=is_string($raw)?json_decode($raw,true):null;
 if($status<200||$status>=300||!is_array($r))fail('Não foi possível consultar o Pix. Tente novamente; nenhuma baixa foi registrada.',502);
 return $r;
}
function mpPaymentId(mixed $x): string {
 $id=(string)$x;if(!preg_match('/^[0-9]{1,24}$/D',$id))fail('Identificador de pagamento inválido.');return $id;
}
function mpInvoice(array $d,array $u,string $id): array {
 $i=$d['invoices'][$id]??null;
 if(!$i||($i['kind']??'')!=='screen'||empty($d['companies'][$i['company']]['self_service'])||($u['role']!=='admin'&&$u['company']!==$i['company']))fail('Cobrança não encontrada.',404);
 return $i;
}
function mpMatches(array $i,array $r): bool {
 $pix=$i['pix']??[];
 return isset($pix['ref'],$r['id'],$r['transaction_amount'])&&($r['external_reference']??'')===$pix['ref']
  &&($r['payment_method_id']??'')==='pix'&&($r['currency_id']??'')==='BRL'&&($r['live_mode']??false)===true
  &&is_numeric($r['transaction_amount'])&&abs((float)$r['transaction_amount']-(int)$i['total']/100)<0.000001
  &&(empty($pix['payment_id'])||(string)$r['id']===(string)$pix['payment_id']);
}
function mpApply(array &$d,string $id,array $r): array {
 $i=$d['invoices'][$id]??null;if(!$i||!mpMatches($i,$r))fail('Pagamento não corresponde à cobrança.',409);
 $payment=mpPaymentId($r['id']);$status=(string)($r['status']??'pending');
 $pix=$i['pix'];$pix['payment_id']=$payment;$pix['status']=$status;$pix['checked_at']=time();
 $td=$r['point_of_interaction']['transaction_data']??[];
 if(is_string($td['qr_code']??null)&&strlen($td['qr_code'])<4096)$pix['qr_code']=$td['qr_code'];
 if(is_string($td['qr_code_base64']??null)&&strlen($td['qr_code_base64'])<300000&&preg_match('/^[A-Za-z0-9+\/=]+$/D',$td['qr_code_base64']))$pix['qr_code_base64']=$td['qr_code_base64'];
 $d['invoices'][$id]['pix']=$pix;
 if($status==='approved'&&empty($i['paid_on'])){
  $at=strtotime((string)($r['date_approved']??''));if(!$at||$at>time()+60||$at<($i['created_at']??0)-60)fail('Data de aprovação inválida.',409);
  $date=date('Y-m-d',min(time(),$at));
  $c=$i['company'];$v=$i['device'];
  if(!empty($i['voided_at'])||!in_array($v,companyScreenIds($d,$c),true)||in_array($v,standardFreeIds($d,$c),true)){
   // A late Pix on an archived or converted screen must remain visible for reconciliation.
   unset($d['invoices'][$id]['voided_at']);$d['invoices'][$id]['paid_on']=$date;$d['invoices'][$id]['paid_by']='mercadopago';$d['invoices'][$id]['pix_review']=true;
  }else finPayInvoice($d,['id'=>'mercadopago'],$id,$date,$at);
 }elseif(in_array($status,['refunded','charged_back'],true)&&!empty($i['paid_on'])&&($i['paid_by']??'')==='mercadopago'&&empty($i['voided_at'])){
  $d['invoices'][$id]['voided_at']=time();$d['invoices'][$id]['void_reason']='Pix estornado pelo Mercado Pago';finEnsureCompany($d,$i['company']);
 }
 return ['status'=>$status,'paid'=>!empty($d['invoices'][$id]['paid_on'])&&empty($d['invoices'][$id]['voided_at']),'qr_code'=>$pix['qr_code']??'','qr_code_base64'=>$pix['qr_code_base64']??'','amount'=>$i['total'],'id'=>$id];
}
function mpCreate(string $id,array $u): array {
 if(!mpConfigured())fail('Pix automático ainda não configurado pelo administrador.',503);
 // Persist the stable idempotency key before calling the external API. No network I/O under DB lock.
 $i=db(function(&$d)use($u,$id){
  $i=mpInvoice($d,$u,$id);
  if(!empty($i['paid_on'])||!empty($i['voided_at']))fail('Cobrança já recebida ou cancelada.',409);
  $c=$i['company'];$v=$i['device'];
  if(!in_array($v,companyScreenIds($d,$c),true)||in_array($v,standardFreeIds($d,$c),true))fail('TV indisponível.',409);
  if(empty($i['pix']['key'])){$key=id();$d['invoices'][$id]['pix']=['key'=>$key,'ref'=>'midiatv:'.$id.':'.$key];}
  return $d['invoices'][$id];
 },true);
 $pix=$i['pix'];
 if(!empty($pix['payment_id'])){
  $r=mpRequest('/v1/payments/'.mpPaymentId($pix['payment_id']));
  $result=db(fn(&$d)=>mpApply($d,$id,$r),true);
  if(!in_array($result['status'],['cancelled','rejected'],true))return $result;
  // Only create another attempt after the provider confirms the previous one cannot settle.
  $i=db(function(&$d)use($id,$u,$pix){$i=mpInvoice($d,$u,$id);if(!empty($i['paid_on'])||!empty($i['voided_at'])||($i['pix']['key']??'')!==$pix['key'])fail('Atualize o painel.',409);$d['invoices'][$id]['pix_history'][]=['id'=>$pix['payment_id'],'status'=>$i['pix']['status']];$key=id();$d['invoices'][$id]['pix']=['key'=>$key,'ref'=>'midiatv:'.$id.':'.$key];return $d['invoices'][$id];},true);
  $pix=$i['pix'];
 }
 $email=db(function($d)use($u,$i){if($u['role']!=='admin')return $u['email'];foreach($d['users'] as $x)if(($x['company']??null)===$i['company']&&!empty($x['active']))return $x['email'];fail('Usuário não encontrado.',404);});
 $r=mpRequest('/v1/payments',['transaction_amount'=>$i['total']/100,'description'=>'MídiaTV - mensalidade de uma tela extra','payment_method_id'=>'pix','external_reference'=>$pix['ref'],'notification_url'=>rtrim(mpConfig()['url'],'/').'/pix_webhook.php','payer'=>['email'=>$email]],$pix['key']);
 return db(fn(&$d)=>mpApply($d,$id,$r),true);
}
function mpCheck(string $id,array $u): array {
 $i=db(fn($d)=>mpInvoice($d,$u,$id));if(empty($i['pix']['payment_id']))fail('Gere o Pix primeiro.');
 $r=mpRequest('/v1/payments/'.mpPaymentId($i['pix']['payment_id']));return db(fn(&$d)=>mpApply($d,$id,$r),true);
}
function mpSignature(string $id,string $requestId,string $signature,string $secret): bool {
 $parts=[];foreach(explode(',',$signature) as $p){$x=explode('=',trim($p),2);if(count($x)===2)$parts[$x[0]]=$x[1];}
 $ts=$parts['ts']??'';$v=$parts['v1']??'';
 if(!preg_match('/^[0-9]{10,13}$/D',$ts)||!preg_match('/^[a-f0-9]{64}$/D',$v)||$requestId===''||strlen($requestId)>200||$secret==='')return false;
 return hash_equals(hash_hmac('sha256','id:'.strtolower($id).';request-id:'.$requestId.';ts:'.$ts.';',$secret),$v);
}
