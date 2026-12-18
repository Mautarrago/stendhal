<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
require __DIR__.'/finance_lib.php';
require __DIR__.'/sales_lib.php';
require __DIR__.'/pix_lib.php';
try{
 if($_SERVER['REQUEST_METHOD']!=='POST'||!mpConfigured())fail('Webhook indisponível.',403);
 $id=mpPaymentId($_GET['data_id']??'');
 if(!mpSignature($id,(string)($_SERVER['HTTP_X_REQUEST_ID']??''),(string)($_SERVER['HTTP_X_SIGNATURE']??''),mpConfig()['secret']))fail('Assinatura inválida.',401);
 $r=mpRequest('/v1/payments/'.$id);
 $ref=(string)($r['external_reference']??'');
 if(!preg_match('/^midiatv:(screen:[a-f0-9]{32}):[a-f0-9]{32}$/D',$ref,$m))respond(['ok'=>true]);
 db(function(&$d)use($m,$r){if(isset($d['invoices'][$m[1]])&&mpMatches($d['invoices'][$m[1]],$r))mpApply($d,$m[1],$r);},true);
 respond(['ok'=>true]);
}catch(ApiError $e){http_response_code($e->status);respond(['error'=>$e->getMessage()]);}catch(Throwable $e){http_response_code(500);respond(['error'=>'Falha temporária.']);}
