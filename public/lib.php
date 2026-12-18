<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
date_default_timezone_set('America/Sao_Paulo');
function storage(): string {
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__) ?: __DIR__;
    $base = preg_match('~^(/home[^/]*/[^/]+)(?:/|$)~',$root,$matches) ? $matches[1] : dirname($root);
    $dir = getenv('MIDIA_STORAGE') ?: $base.'/.midia-'.substr(hash('sha256',__DIR__),0,16);
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Sem permissão para criar armazenamento privado.');
    $real=realpath($dir); if (!$real || $real===$root || str_starts_with($real,$root.DIRECTORY_SEPARATOR)) throw new RuntimeException('Armazenamento deve ficar fora da raiz web.');
    if (!is_dir($real.'/media') && !mkdir($real.'/media',0700,true) && !is_dir($real.'/media')) throw new RuntimeException('Sem permissão para mídias.');
    return $real;
}
function db(callable $fn, bool $write=false): mixed {
    $dir=storage(); $f=fopen($dir.'/lock','c'); if (!$f || !flock($f,$write?LOCK_EX:LOCK_SH)) throw new RuntimeException('Falha no bloqueio.');
    try {
        $path=$dir.'/data.json';
        $d=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):['users'=>[],'companies'=>[],'devices'=>[],'media'=>[],'entries'=>[],'attempts'=>[]];
        $result=$fn($d);
        if($write){ $tmp=tempnam($dir,'db-'); if(!$tmp) throw new RuntimeException('Falha de escrita.'); try { $s=json_encode($d,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); if(file_put_contents($tmp,$s)!==strlen($s)) throw new RuntimeException('Falha de escrita.'); chmod($tmp,0600); if(!rename($tmp,$path)) throw new RuntimeException('Falha ao salvar.'); } finally { if(is_file($tmp)) unlink($tmp); } }
        return $result;
    } finally {flock($f,LOCK_UN);fclose($f);}
}
class ApiError extends RuntimeException {public int $status; function __construct(string $message,int $status=400){parent::__construct($message);$this->status=$status;}}
function fail(string $msg,int $status=400): never {throw new ApiError($msg,$status);}
function id(): string {return bin2hex(random_bytes(16));}
function token(): string {return bin2hex(random_bytes(32));}
function hashToken(string $s): string{return hash('sha256',$s);}
function startSession(): void {if(session_status()===PHP_SESSION_ACTIVE)return; ini_set('session.use_strict_mode','1'); session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Strict','path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/']); session_start();}
function user(array $d): array { $u=$d['users'][$_SESSION['uid']??'']??null; if(!$u||!$u['active'])fail('Sessão expirada.',401); if($u['role']!=='admin'&&!($d['companies'][$u['company']]['active']??false))fail('Empresa desativada.',403); return $u; }
function company(array $d,array $u,string $c): string {if(!isset($d['companies'][$c])||($u['role']!=='admin'&&$u['company']!==$c))fail('Empresa não autorizada.',403);return $c;}
function label(mixed $s,int $max=100): string {if(!is_string($s)||trim($s)===''||strlen($s)>$max)fail('Texto inválido.');return trim($s);}
function email(mixed $s): string {if(!is_string($s)||strlen($s)>190||!filter_var($s,FILTER_VALIDATE_EMAIL))fail('E-mail inválido.');return strtolower(trim($s));}
function password(mixed $s): string {if(!is_string($s)||strlen($s)<12||strlen($s)>72)fail('Senha: 12 a 72 bytes.');return password_hash($s,PASSWORD_DEFAULT);}
function publicUser(array $u): array {unset($u['password']);return $u;}
function rate(array &$d,string $key,int $max,int $seconds): bool { $now=time(); foreach($d['attempts'] as $k=>$v)if($v['until']<=$now)unset($d['attempts'][$k]); $r=$d['attempts'][$key]??['n'=>0,'until'=>$now+$seconds]; if($r['n']>=$max)return false;$r['n']++;$d['attempts'][$key]=$r;return true;}
function deviceByToken(array $d,string $t): ?array {if(!preg_match('/^[a-f0-9]{64}$/D',$t))return null; $h=hashToken($t);foreach($d['devices'] as $v)if(hash_equals($v['token'],$h))return $v;return null;}
function input(): array {if(str_contains($_SERVER['CONTENT_TYPE']??'','application/json')){ $p=json_decode(file_get_contents('php://input'),true); if(!is_array($p))fail('JSON inválido.');return $p;}return $_POST;}
function dt(mixed $v): ?int {if($v===null||$v==='')return null;if(!is_string($v))fail('Data inválida.');$x=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v); if(!$x||$x->format('Y-m-d\TH:i')!==$v)fail('Data inválida.');return $x->getTimestamp();}
function respond(mixed $data): never {header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}

function tvEntries(array $d,array $v): array {
 $entries=[];foreach($d['entries'] as $e)if(empty($e['paused'])&&$e['company']===$v['company']&&(!$e['device']||$e['device']===$v['id'])&&isset($d['media'][$e['media']])&&($e['end']===null||$e['end']>time())){$m=$d['media'][$e['media']];$entries[]=array_merge($e,['mime'=>$m['mime'],'filename'=>$m['name'],'bytes'=>$m['bytes']]);}
 usort($entries,fn($x,$y)=>[$x['order'],$x['id']]<=>[$y['order'],$y['id']]);return $entries;
}
function tvHealth(array $d,array $v): array {
 $now=time();$enabled=$v['enabled']&&($d['companies'][$v['company']]['active']??false);$online=($v['last']??0)>$now-90;
 $entries=array_values(array_filter(tvEntries($d,$v),fn($e)=>$e['start']===null||$e['start']<=$now));
 $r=$v['report']??null;$fresh=is_array($r)&&($r['at']??0)>$now-90;$entry=null;
 if($fresh)foreach($entries as $e)if($e['id']===($r['entry']??'')){$entry=$e;break;}
 if(!$enabled)$state='paused';elseif(!$online)$state='offline';elseif(!$entries)$state='empty';elseif(!$fresh)$state='unknown';elseif(($r['kind']??'')==='playing'&&$entry)$state='playing';elseif(($r['kind']??'')==='loading'&&$now-($r['since']??0)<60)$state='loading';else $state='fault';
 return ['online'=>$online,'health'=>$state,'expected'=>count($entries),'last'=>$v['last']??0,'report_at'=>$r['at']??0,'reported_entry'=>$entry['id']??null,'reported_name'=>$entry['filename']??null,'position'=>$r['position']??0,'enabled'=>$enabled,'reconnect'=>reconnectState($v)];
}
function tvReport(array &$d,array $v,array $p): void {
 if(!isset($p['report'])||!is_array($p['report']))return;
 $r=$p['report'];$kind=$r['kind']??'unknown';if(!in_array($kind,['playing','loading','empty','fault','paused'],true))$kind='fault';
 $eid=is_string($r['entry']??null)?$r['entry']:'';
 if($kind==='playing'){ $ok=false;foreach(tvEntries($d,$v) as $e)if($e['id']===$eid&&($e['start']===null||$e['start']<=time())){$ok=true;break;}if(!$ok)$kind='fault';}
 $prev=$d['devices'][$v['id']]['report']??[];$since=($prev['kind']??'')===$kind?($prev['since']??time()):time();
 $d['devices'][$v['id']]['report']=['kind'=>$kind,'entry'=>preg_match('/^[a-f0-9]{32}$/D',$eid)?$eid:'','at'=>time(),'since'=>$since,'position'=>max(0,min(86400,is_numeric($r['position']??null)?(float)$r['position']:0))];
}
function previewDevice(array $d,string $id): array {
 $u=user($d);$v=$d['devices'][$id]??null;if(!$v||!$v['company']||!empty($v['archived']))fail('TV não encontrada.',404);company($d,$u,$v['company']);return $v;
}

function reconnectState(array $v): ?array {
 $c=$v['reconnect']??null;if(!is_array($c))return null;
 if(in_array($c['phase'],['queued','received','synced'],true)&&time()-$c['requested']>600)$c['phase']='timeout';
 return $c;
}
function reconnectAck(array &$d,array $v,array $p): void {
 $c=reconnectState($v);$ack=$p['reconnect_ack']??null;
 if(!$c||!is_array($ack)||($ack['id']??'')!==$c['id']||in_array($c['phase'],['timeout','playing','empty'],true))return;
 $phase=$ack['phase']??'';if(!in_array($phase,['received','synced','error'],true))return;
 if($phase==='received'&&$c['phase']!=='queued')return;
 $c['phase']=$phase;$c['updated']=time();
 if($phase==='synced'){
  $health=tvHealth($d,$d['devices'][$v['id']]);
  if($health['health']==='playing')$c['phase']='playing';
  elseif($health['expected']===0)$c['phase']='empty';
 }
 $d['devices'][$v['id']]['reconnect']=$c;
}
function reconnectOffer(array $v): ?array {
 $c=reconnectState($v);return $c&&in_array($c['phase'],['queued','received'],true)?['id'=>$c['id']]:null;
}

function houseConfig(array $d): array {
 $v=$d['house_ad']??[];
 return ['enabled'=>(bool)($v['enabled']??true),'title'=>$v['title']??'ANUNCIE AQUI!','description'=>$v['description']??'Sua empresa na televisão.','contact'=>$v['contact']??'','weather_seconds'=>max(10,min(600,(int)($v['weather_seconds']??60))),'ad_seconds'=>max(5,min(120,(int)($v['ad_seconds']??15)))];
}
function photoDefault(array $d,string $c): int {
 $n=(int)($d['companies'][$c]['photo_duration']??15);return in_array($n,[0,5,10,15,20,30,60],true)?$n:15;
}

function operationalSummary(array $d): array {
 $companies=[];$byCompany=[];
 foreach($d['companies'] as $c){$companies[$c['id']]=['id'=>$c['id'],'name'=>$c['name'],'active'=>$c['active'],'city'=>$c['city']??'','region'=>$c['region']??'','segment'=>$c['segment']??'','tv_count'=>0,'online'=>0,'playing'=>0,'alerts'=>0,'locations'=>[]];}
 foreach($d['entries'] as $e)$byCompany[$e['company']][]=$e;
 $devices=[];
 foreach($d['devices'] as $v){$c=$v['company']??'';if(!isset($companies[$c])||!empty($v['archived']))continue;
  $scope=['companies'=>$d['companies'],'media'=>$d['media'],'entries'=>$byCompany[$c]??[]];
  $city=$v['city']??'Uruguaiana';$region=$v['state_region']??'Rio Grande do Sul';
  $h=tvHealth($scope,$v);$devices[]=['id'=>$v['id'],'name'=>$v['name'],'company'=>$c,'company_name'=>$companies[$c]['name'],'segment'=>$companies[$c]['segment'],'city'=>$city,'region'=>$region]+$h;
  $companies[$c]['tv_count']++;if($h['online'])$companies[$c]['online']++;if($h['health']==='playing')$companies[$c]['playing']++;if($h['enabled']&&$h['health']!=='playing')$companies[$c]['alerts']++;
  $companies[$c]['locations'][$city.'|'.$region]=['city'=>$city,'region'=>$region];
 }
 foreach($companies as &$c)$c['locations']=array_values($c['locations']);unset($c);
 return ['companies'=>array_values($companies),'devices'=>$devices,'house_ad'=>houseConfig($d),'news_config'=>newsConfig($d),'at'=>time()];
}
function archiveItem(array &$d,string $company,string $kind,string $id,array $item,string $name,string $actor,array $extra=[]): void {
 $key=id();$d['trash'][$key]=['id'=>$key,'company'=>$company,'kind'=>$kind,'target'=>$id,'item'=>$item,'name'=>$name,'deleted_at'=>time(),'actor'=>$actor,'extra'=>$extra];
}
function trashList(array $d,string $c): array {
 $rows=[];foreach($d['trash']??[] as $t)if($t['company']===$c)$rows[]=['id'=>$t['id'],'kind'=>$t['kind'],'name'=>$t['name'],'deleted_at'=>$t['deleted_at']];
 usort($rows,fn($a,$b)=>$b['deleted_at']<=>$a['deleted_at']);return $rows;
}
function verifySensitive(string $password): void {
 $ok=db(function(&$d)use($password){$u=user($d);$key='sensitive:'.$u['id'];if(!rate($d,$key,8,900))return false;$valid=strlen($password)<=72&&password_verify($password,$u['password']);if($valid)unset($d['attempts'][$key]);return $valid;},true);
 if(!$ok)fail('Senha incorreta ou limite de tentativas. Aguarde antes de tentar novamente.',403);
}

function newsSources(): array {
 return ['general'=>['label'=>'Brasil e últimas notícias','url'=>'https://agenciabrasil.ebc.com.br/rss/ultimasnoticias/feed.xml'],
 'sports'=>['label'=>'Esportes e futebol','url'=>'https://agenciabrasil.ebc.com.br/rss/esportes/feed.xml'],
 'health'=>['label'=>'Saúde','url'=>'https://agenciabrasil.ebc.com.br/rss/saude/feed.xml']];
}
function newsConfig(array $d): array {
 if(!isset($d['news_config']))return [['id'=>'general','minutes'=>10]];
 $rows=[];foreach($d['news_config'] as $r)if(isset(newsSources()[$r['id']??'']))$rows[]=['id'=>$r['id'],'minutes'=>max(1,min(60,(int)($r['minutes']??10)))];
 return $rows;
}
