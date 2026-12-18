<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
try{$id=(string)($_GET['id']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$id))fail('Não encontrado.',404);
 $token=(string)($_SERVER['HTTP_X_MIDIA_TOKEN']??'');if(!$token)startSession();
 $img=db(function($d)use($id,$token){if($token){$v=deviceByToken($d,$token);if(!$v||!$v['enabled']||!tvBillingAllowed($d,$v)||!($d['companies'][$v['company']]['active']??false))fail('Não autorizado.',403);}else user($d);$img=houseConfig($d)['image_available'];if(!is_array($img)||$img['id']!==$id)fail('Não encontrado.',404);return $img;});
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();$path=storage().'/media/brand-'.$id;if(!is_file($path))fail('Não encontrado.',404);
 header('Content-Type: '.$img['mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Length: '.filesize($path));if($_SERVER['REQUEST_METHOD']!=='HEAD')readfile($path);
}catch(ApiError $e){http_response_code($e->status);}catch(Throwable $e){error_log((string)$e);http_response_code(500);}

