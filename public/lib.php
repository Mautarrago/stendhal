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
        if($write&&function_exists('finApplyPricingPolicy'))finApplyPricingPolicy($d);
        if($write&&function_exists('salesMaintain'))salesMaintain($d);
        $result=$fn($d);
        if($write){ if(function_exists('salesMaintain'))salesMaintain($d); $tmp=tempnam($dir,'db-'); if(!$tmp) throw new RuntimeException('Falha de escrita.'); try { $s=json_encode($d,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); if(file_put_contents($tmp,$s)!==strlen($s)) throw new RuntimeException('Falha de escrita.'); chmod($tmp,0600); if(!rename($tmp,$path)) throw new RuntimeException('Falha ao salvar.'); } finally { if(is_file($tmp)) unlink($tmp); } }
        return $result;
    } finally {flock($f,LOCK_UN);fclose($f);}
}
class ApiError extends RuntimeException {public int $status; function __construct(string $message,int $status=400){parent::__construct($message);$this->status=$status;}}
function fail(string $msg,int $status=400): never {throw new ApiError($msg,$status);}
function id(): string {return bin2hex(random_bytes(16));}
function token(): string {return bin2hex(random_bytes(32));}
function hashToken(string $s): string{return hash('sha256',$s);}
function startSession(): void {if(session_status()===PHP_SESSION_ACTIVE)return; ini_set('session.use_strict_mode','1'); session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Strict','path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/']); session_start();}
function user(array $d): array { $u=$d['users'][$_SESSION['uid']??'']??null; if(!$u||!$u['active'])fail('Sessão expirada.',401); if($u['role']!=='admin'&&(!($d['companies'][$u['company']]['active']??false)||empty($d['companies'][$u['company']]['self_service'])))fail('Acesso exclusivo dos usuários da plataforma.',403); return $u; }
function company(array $d,array $u,string $c): string {if(!isset($d['companies'][$c])||($u['role']!=='admin'&&$u['company']!==$c))fail('Empresa não autorizada.',403);return $c;}
function label(mixed $s,int $max=100): string {if(!is_string($s)||trim($s)===''||strlen($s)>$max)fail('Texto inválido.');return trim($s);}
function email(mixed $s): string {if(!is_string($s)||strlen($s)>190||!filter_var($s,FILTER_VALIDATE_EMAIL))fail('E-mail inválido.');return strtolower(trim($s));}
function password(mixed $s): string {if(!is_string($s)||strlen($s)<12||strlen($s)>72)fail('Senha: 12 a 72 bytes.');return password_hash($s,PASSWORD_DEFAULT);}
function publicUser(array $u): array {unset($u['password']);return $u;}
function rate(array &$d,string $key,int $max,int $seconds): bool { $now=time(); foreach($d['attempts'] as $k=>$v)if($v['until']<=$now)unset($d['attempts'][$k]); $r=$d['attempts'][$key]??['n'=>0,'until'=>$now+$seconds]; if($r['n']>=$max)return false;$r['n']++;$d['attempts'][$key]=$r;return true;}
function deviceByToken(array $d,string $t): ?array {if(!preg_match('/^[a-f0-9]{64}$/D',$t))return null; $h=hashToken($t);foreach($d['devices'] as $v)if(hash_equals($v['token'],$h))return $v;return null;}
/* Swap the authentication token, never the logical TV ID or its contract/programme. */
function replaceDevicePair(array &$d,string $c,string $i,mixed $code,string $actor): array {
 $v=$d['devices'][$i]??null;
 if(!$v||($v['company']??null)!==$c||!empty($v['archived']))fail('TV não encontrada.',404);
 if(!is_string($code)||!preg_match('/^[0-9]{8}$/D',$code))fail('Informe os 8 números exibidos na TV.');
 $found=null;$now=time();
 foreach($d['devices'] as $k=>$pending){
  if(empty($pending['company'])&&empty($pending['archived'])&&($pending['expires']??0)>=$now&&($pending['code']??null)===$code){$found=$k;break;}
 }
 if($found===null||$found===$i)fail('Código inválido, já utilizado ou expirado.');
 $newToken=$d['devices'][$found]['token']??'';
 if(!is_string($newToken)||!preg_match('/^[a-f0-9]{64}$/D',$newToken))fail('Código inválido.');
 $d['devices'][$i]['token']=$newToken;
 $d['devices'][$i]['code']=null;
 $d['devices'][$i]['last']=0;
 $d['devices'][$i]['state']='aguardando sincronização';
 $d['devices'][$i]['repaired_at']=$now;
 $d['devices'][$i]['repaired_by']=$actor;
 unset($d['devices'][$i]['report'],$d['devices'][$i]['player_version'],$d['devices'][$i]['reconnect']);
 unset($d['devices'][$found]);
 return ['ok'=>true,'id'=>$i];
}
function input(): array {if(str_contains($_SERVER['CONTENT_TYPE']??'','application/json')){ $p=json_decode(file_get_contents('php://input'),true); if(!is_array($p))fail('JSON inválido.');return $p;}return $_POST;}
function dt(mixed $v): ?int {if($v===null||$v==='')return null;if(!is_string($v))fail('Data inválida.');$x=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v); if(!$x||$x->format('Y-m-d\TH:i')!==$v)fail('Data inválida.');return $x->getTimestamp();}
function respond(mixed $data): never {header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}

/* Standard prepaid plan: two free screens, each extra is R$5 / 30 days. */
function standardPlan(array $company): bool {return ($company['billing']['kind']??'')==='prepaid';}
function exemptPlan(array $company): bool {return ($company['billing']['kind']??'')==='exempt';}
function companyScreenIds(array $d,string $c): array {
 $ids=[];foreach($d['devices']??[] as $id=>$v)if(($v['company']??null)===$c&&empty($v['archived']))$ids[]=(string)$id;
 return $ids;
}
function standardFreeIds(array $d,string $c): array {
 $ids=companyScreenIds($d,$c);$chosen=[];
 foreach($d['companies'][$c]['billing']['free_ids']??[] as $id)if(in_array($id,$ids,true)&&!in_array($id,$chosen,true)&&count($chosen)<2)$chosen[]=$id;
 foreach($ids as $id)if(count($chosen)<2&&!in_array($id,$chosen,true))$chosen[]=$id;
 return $chosen;
}
function screenPaidUntil(array $d,string $company,string $id): int {
 $until=0;foreach($d['invoices']??[] as $invoice)if(($invoice['kind']??'')==='screen'&&$invoice['company']===$company&&($invoice['device']??'')===$id&&!empty($invoice['paid_on'])&&empty($invoice['voided_at']))$until=max($until,(int)($invoice['coverage_end']??0));return $until;
}
function screenBilling(array $d,array $v,?int $now=null): array {
 $now??=time();$c=(string)($v['company']??'');$id=(string)($v['id']??'');$company=$d['companies'][$c]??[];
 $commercial=function_exists('salesScreenBilling')?salesScreenBilling($d,$v,$now):null;
 if(($commercial['status']??'')==='blocked')return ['type'=>'commercial','allowed'=>false,'paid_until'=>null,'until'=>$commercial['until']];
 $lease=$commercial['until']??null;
 if(exemptPlan($company))return ['type'=>'exempt','allowed'=>true,'paid_until'=>null,'until'=>$lease];
 if(!standardPlan($company))return ['type'=>'custom','allowed'=>true,'paid_until'=>null,'until'=>$lease];
 if(in_array($id,standardFreeIds($d,$c),true))return ['type'=>'free','allowed'=>true,'paid_until'=>null,'until'=>$lease];
 $paid=screenPaidUntil($d,$c,$id);$until=$paid?$paid+172800:0;
 $type=!$paid?'pending':($now<$paid?'active':($now<$until?'grace':'blocked'));
 return ['type'=>$type,'allowed'=>$now<$until,'paid_until'=>$paid?:null,'until'=>$until?($lease?min($until,$lease):$until):null];
}
function tvBillingAllowed(array $d,array $v): bool{return screenBilling($d,$v)['allowed'];}

function tvEntries(array $d,array $v): array {
 $group=tvGroup($d,$v);
 $entries=[];foreach($d['entries'] as $e)if(empty($e['paused'])&&$e['company']===$v['company']&&((!$e['device']&&($group||($v['playlist_mode']??'shared_plus')!=='own'))||(!$group&&$e['device']===$v['id']))&&isset($d['media'][$e['media']])&&($e['end']===null||$e['end']>time())){$m=$d['media'][$e['media']];$entries[]=array_merge($e,['mime'=>$m['mime'],'filename'=>$m['name'],'bytes'=>$m['bytes']]);}
 usort($entries,fn($x,$y)=>[$x['order'],$x['id']]<=>[$y['order'],$y['id']]);return $entries;
}
function tvHealth(array $d,array $v): array {
 $now=time();$configured=(bool)$v['enabled'];$billing=screenBilling($d,$v,$now);$enabled=$configured&&($d['companies'][$v['company']]['active']??false)&&$billing['allowed'];$online=($v['last']??0)>$now-90;
 $entries=array_values(array_filter(tvEntries($d,$v),fn($e)=>$e['start']===null||$e['start']<=$now));
 $r=$v['report']??null;$fresh=is_array($r)&&($r['at']??0)>$now-90;$entry=null;
 if($fresh)foreach($entries as $e)if($e['id']===($r['entry']??'')){$entry=$e;break;}
 if(!$billing['allowed']&&$configured&&($d['companies'][$v['company']]['active']??false))$state='billing';elseif(!$enabled)$state='paused';elseif(!$online)$state='offline';elseif(!$entries)$state='empty';elseif(!$fresh||($r['kind']??'')==='unknown')$state='unknown';elseif(($r['kind']??'')==='playing'&&$entry)$state='playing';elseif(($r['kind']??'')==='loading'&&$now-($r['since']??0)<60)$state='loading';else $state='fault';
 return ['online'=>$online,'health'=>$state,'expected'=>count($entries),'last'=>$v['last']??0,'report_at'=>$r['at']??0,'report_source'=>$fresh?($r['source']??'detailed'):null,'player_version'=>$v['player_version']??null,'reported_entry'=>$entry['id']??null,'reported_name'=>$entry['filename']??null,'position'=>$r['position']??0,'enabled'=>$enabled,'configured_enabled'=>$configured,'billing'=>$billing,'reconnect'=>reconnectState($v)];
}
/* The original web player sent only state="reproduzindo: filename".
 * Accept its current report only when it unambiguously identifies an active
 * programmed entry. A heartbeat alone, or an unknown file, never proves playback.
 * Detailed reports take precedence and legacy reports are labeled in the UI. */
function tvReport(array &$d,array $v,array $p): void {
 $now=time();$id=$v['id'];$version=$p['player_version']??null;
 if(is_string($version)&&preg_match('/^[0-9]+(?:\.[0-9]+){1,3}$/D',$version)&&strlen($version)<=24)$d['devices'][$id]['player_version']=$version;
 $source='detailed';$r=$p['report']??null;
 if(!array_key_exists('report',$p)){
  $source='legacy';$state=$p['state']??null;
  if(!is_string($state))return;
  $kind='unknown';$eid='';
  if(str_starts_with($state,'reproduzindo: ')){
   $name=substr($state,strlen('reproduzindo: '));
   $matches=array_values(array_filter(tvEntries($d,$v),fn($e)=>$e['filename']===$name&&($e['start']===null||$e['start']<=$now)));
   if(count($matches)===1){$kind='playing';$eid=$matches[0]['id'];}
   elseif(count($matches)>1&&count(array_unique(array_column($matches,'media')))===1){$kind='playing';$eid=$matches[0]['id'];}
  }elseif(in_array($state,['iniciando','carregando','sincronizando'],true))$kind='loading';
  elseif($state==='sem programação')$kind='empty';
  elseif($state==='pausada')$kind='paused';
  elseif(in_array($state,['falha de mídia','falha de sincronização'],true))$kind='fault';
  $r=['kind'=>$kind,'entry'=>$eid,'position'=>0];
 }elseif(!is_array($r))return;
 $kind=$r['kind']??'unknown';if(!in_array($kind,['playing','loading','empty','fault','paused','unknown'],true))$kind='fault';
 $eid=is_string($r['entry']??null)?$r['entry']:'';
 if($kind==='playing'){ $ok=false;foreach(tvEntries($d,$v) as $e)if($e['id']===$eid&&($e['start']===null||$e['start']<=$now)){$ok=true;break;}if(!$ok)$kind='fault';}
 $prev=$d['devices'][$id]['report']??[];$since=($prev['kind']??'')===$kind?($prev['since']??$now):$now;
 $d['devices'][$id]['report']=['kind'=>$kind,'entry'=>preg_match('/^[a-f0-9]{32}$/D',$eid)?$eid:'','at'=>$now,'since'=>$since,'position'=>max(0,min(86400,is_numeric($r['position']??null)?(float)$r['position']:0)),'source'=>$source];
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
 return ['enabled'=>(bool)($v['enabled']??true),'title'=>$v['title']??'ANUNCIE AQUI!','description'=>$v['description']??'Sua empresa na televisão.','contact'=>$v['contact']??'','weather_seconds'=>max(10,min(600,(int)($v['weather_seconds']??60))),'ad_seconds'=>max(5,min(120,(int)($v['ad_seconds']??15))),'image'=>!empty($v['image_enabled'])?($v['image']??null):null,'image_available'=>$v['image']??null,'image_enabled'=>(bool)($v['image_enabled']??false)];
}
function photoDefault(array $d,string $c): int {
 $n=(int)($d['companies'][$c]['photo_duration']??15);return in_array($n,[0,5,10,15,20,30,60],true)?$n:15;
}

function operationalSummary(array $d): array {
 $companies=[];$byCompany=[];
 foreach($d['companies'] as $c){$companies[$c['id']]=['id'=>$c['id'],'name'=>$c['name'],'active'=>$c['active'],'city'=>$c['city']??'','region'=>$c['region']??'','segment'=>$c['segment']??'','self_service'=>!empty($c['self_service']),'tv_count'=>0,'online'=>0,'playing'=>0,'alerts'=>0,'locations'=>[]];}
 foreach($d['entries'] as $e)$byCompany[$e['company']][]=$e;
 $devices=[];
 foreach($d['devices'] as $v){$c=$v['company']??'';if(!isset($companies[$c])||!empty($v['archived']))continue;
  $scope=['companies'=>$d['companies'],'media'=>$d['media'],'entries'=>$byCompany[$c]??[],'groups'=>$d['groups']??[],'news_config'=>$d['news_config']??null,'house_ad'=>$d['house_ad']??[],'devices'=>$d['devices']??[],'invoices'=>$d['invoices']??[],'sales'=>$d['sales']??[],'customers'=>$d['customers']??[]];
  $city=$v['city']??'Uruguaiana';$region=$v['state_region']??'Rio Grande do Sul';
  $h=tvHealth($scope,$v);$devices[]=['id'=>$v['id'],'name'=>$v['name'],'company'=>$c,'company_name'=>$companies[$c]['name'],'segment'=>$companies[$c]['segment'],'city'=>$city,'region'=>$region,'display'=>effectiveDisplay($d,$v),'group'=>tvGroup($d,$v)]+$h;
  $companies[$c]['tv_count']++;if($h['online'])$companies[$c]['online']++;if($h['health']==='playing')$companies[$c]['playing']++;if($h['configured_enabled']&&$h['health']!=='playing')$companies[$c]['alerts']++;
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

/* Version 3.0: display profiles and synchronized groups. Existing setups keep the complete mode. */
function displayDefaults(): array {return ['mode'=>'complete','news'=>true,'weather'=>true,'ad'=>true,'interval'=>600,'duration'=>5];}
function normalizeDisplay(mixed $input): array {
 $v=is_array($input)?$input:[];$def=displayDefaults();$mode=in_array($v['mode']??'', ['complete','full','brand'],true)?$v['mode']:'complete';
 return ['mode'=>$mode,'news'=>(bool)($v['news']??true),'weather'=>(bool)($v['weather']??true),'ad'=>(bool)($v['ad']??true),'interval'=>max(60,min(7200,(int)($v['interval']??600))),'duration'=>max(3,min(30,(int)($v['duration']??5)))];
}
function parseDisplay(array $p): array {
 $mode=(string)($p['mode']??'');if(!in_array($mode,['complete','full','brand'],true))fail('Modo de exibição inválido.');
 $minutes=filter_var($p['interval_minutes']??null,FILTER_VALIDATE_INT);$duration=filter_var($p['duration']??null,FILTER_VALIDATE_INT);
 if($minutes===false||$minutes<1||$minutes>120||$duration===false||$duration<3||$duration>30)fail('Intervalo de 1 a 120 minutos e duração de 3 a 30 segundos.');
 return ['mode'=>$mode,'news'=>($p['news']??false)==='1'||($p['news']??false)===true,'weather'=>($p['weather']??false)==='1'||($p['weather']??false)===true,'ad'=>($p['ad']??false)==='1'||($p['ad']??false)===true,'interval'=>$minutes*60,'duration'=>$duration];
}
function tvGroup(array $d,array $v): ?array {
 foreach($d['groups']??[] as $g){if($g['company']!==($v['company']??null))continue;$slot=array_search($v['id'],$g['members'],true);if($slot===false)continue;return ['id'=>$g['id'],'name'=>$g['name'],'mode'=>$g['mode'],'slot'=>$slot,'members'=>$g['members'],'epoch_ms'=>$g['epoch_ms']];}return null;
}
function effectiveDisplay(array $d,array $v): array {
 $g=tvGroup($d,$v);$value=normalizeDisplay($g?($d['companies'][$v['company']]['display']??null):($v['display']??$d['companies'][$v['company']]['display']??null));
 if($g&&$g['mode']==='wall'){$value['mode']=$value['mode']==='brand'?'brand':'full';}
 $mode=$value['mode'];$value['news']=$mode==='complete'&&$value['news']&&count(newsConfig($d))>0;
 $value['weather']=$mode==='complete'&&$value['weather'];$value['ad']=$mode!=='full'&&($mode==='brand'||$value['ad'])&&houseConfig($d)['enabled'];
 return $value;
}
function groupList(array $d,string $company): array {return array_values(array_filter($d['groups']??[],fn($g)=>$g['company']===$company));}
function groupSave(array &$d,string $company,array $p): array {
 $i=(string)($p['id']??'');$old=$i?($d['groups'][$i]??null):null;if($i&&(!$old||$old['company']!==$company))fail('Grupo não encontrado.',404);
 $mode=(string)($p['group_mode']??'');$members=$p['members']??null;
 if(!in_array($mode,['mirror','wall'],true)||!is_array($members)||!array_is_list($members)||count($members)<2||count($members)>16||($mode==='wall'&&count($members)!==4))fail('Espelhamento: 2 a 16 TVs. Video wall: exatamente 4 TVs.');
 $seen=[];foreach($members as $member){if(!is_string($member)||isset($seen[$member]))fail('Selecione TVs diferentes.');$seen[$member]=true;$v=$d['devices'][$member]??null;if(!$v||$v['company']!==$company||!empty($v['archived']))fail('TV indisponível.',403);if($mode==='wall'&&($v['orientation']??'horizontal')!=='horizontal')fail('O video wall 2×2 exige TVs horizontais.');$other=tvGroup($d,$v);if($other&&$other['id']!==$i)fail('Uma TV selecionada já está em outro grupo.');}
 foreach($d['entries'] as $entry)if($entry['company']===$company&&empty($entry['device'])&&empty($entry['paused'])&&str_starts_with($d['media'][$entry['media']]['mime']??'','video/')&&(int)$entry['duration']===0)fail('Defina o tempo de todos os vídeos compartilhados antes de sincronizar.');
 $i=$i?:id();$g=['id'=>$i,'company'=>$company,'name'=>label($p['name']??null,80),'mode'=>$mode,'members'=>$members,'epoch_ms'=>$old['epoch_ms']??(int)floor(microtime(true)*1000)];$d['groups'][$i]=$g;return ['ok'=>true,'id'=>$i];
}
function playbackSettings(array $d,array $v): array {
 $group=tvGroup($d,$v);return ['display'=>effectiveDisplay($d,$v),'group'=>$group,'server_ms'=>(int)floor(microtime(true)*1000),'orientation'=>$group&&$group['mode']==='wall'?'horizontal':($v['orientation']??'horizontal'),'fit'=>'contain','mute'=>$group?true:($v['mute']??true)];
}


