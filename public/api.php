<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
require __DIR__.'/finance_lib.php';
require __DIR__.'/sales_lib.php';
require __DIR__.'/pix_lib.php';
header('X-Content-Type-Options: nosniff');
try {
$a=$_GET['a']??''; $method=$_SERVER['REQUEST_METHOD']; $p=$method==='POST'?input():[];
if($a==='status'&&$method==='GET') {startSession();respond(db(function($d){$u=null;try{$u=publicUser(user($d));}catch(ApiError $e){} $_SESSION['csrf']??=token();return ['installed'=>count($d['users'])>0,'user'=>$u,'csrf'=>$_SESSION['csrf'],'signup_enabled'=>($d['billing_settings']['signup_enabled']??true)];}));}
if(($a==='monitor'||$a==='preview')&&$method==='GET'){
 startSession();$out=db(function($d)use($a){$u=user($d);if($a==='preview'){$v=previewDevice($d,(string)($_GET['id']??''));return ['id'=>$v['id'],'name'=>$v['name'],'city'=>$v['city']??'Uruguaiana','state_region'=>$v['state_region']??'Rio Grande do Sul','entries'=>tvEntries($d,$v),'photo_duration'=>photoDefault($d,$v['company']),'house_ad'=>houseConfig($d)]+tvHealth($d,$v)+playbackSettings($d,$v);}
 $c=company($d,$u,(string)($_GET['company']??''));$result=[];foreach($d['devices'] as $v)if($v['company']===$c&&empty($v['archived']))$result[]=['id'=>$v['id'],'name'=>$v['name']]+tvHealth($d,$v);return ['devices'=>$result,'at'=>time()];});respond($out);
}
if($method!=='POST')fail('Método inválido.',405);
$ip=hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');
if($a==='register'){
    $out=db(function(&$d)use($ip){if(!$d['users']||!rate($d,'register'.$ip,30,3600))return null;foreach($d['devices'] as $k=>$v)if(!$v['company']&&$v['expires']<time())unset($d['devices'][$k]);if(count($d['devices'])>=1000)return null;do{$code=(string)random_int(10000000,99999999);$taken=false;foreach($d['devices'] as $v)if($v['code']===$code)$taken=true;}while($taken);$t=token();$i=id();$d['devices'][$i]=['id'=>$i,'token'=>hashToken($t),'code'=>$code,'expires'=>time()+900,'company'=>null,'name'=>'TV','last'=>0,'state'=>'pendente','enabled'=>true];return ['token'=>$t,'code'=>$code,'expires'=>time()+900];},true);if(!$out)fail('Limite de pareamento. Tente mais tarde.',429);respond($out);
}
if($a==='sync'||$a==='heartbeat'){
    $out=db(function(&$d)use($p,$a){$v=deviceByToken($d,(string)($p['token']??''));if(!$v)fail('Dispositivo não encontrado.',401);$i=$v['id'];if(!$v['company']){if($v['expires']<time())fail('Código expirado.',410);return ['paired'=>false,'code'=>$v['code'],'expires'=>$v['expires']];} $company=$d['companies'][$v['company']]??null;finEnsureCompany($d,$v['company']);$billing=screenBilling($d,$v);$enabled=$v['enabled']&&($company['active']??false)&&$billing['allowed'];$d['devices'][$i]['last']=time();$rawState=is_string($p['state']??null)?$p['state']:'sincronizando';preg_match('/^.{0,80}/us',$rawState,$statePrefix);$d['devices'][$i]['state']=$statePrefix[0]??'sincronizando';tvReport($d,$v,$p);reconnectAck($d,$v,$p);$command=$enabled?reconnectOffer($d['devices'][$i]):null;if(!$enabled)return ['paired'=>true,'enabled'=>false,'name'=>$v['name'],'reason'=>$billing['allowed']?'paused':($billing['type']==='commercial'?'commercial':'billing'),'server_ms'=>(int)round(microtime(true)*1000)];if($a==='heartbeat')return ['paired'=>true,'enabled'=>true,'command'=>$command,'billing_until'=>$billing['until']];$entries=tvEntries($d,$v);return ['paired'=>true,'enabled'=>true,'name'=>$v['name'],'city'=>$v['city']??'Uruguaiana','state_region'=>$v['state_region']??'Rio Grande do Sul','entries'=>$entries,'photo_duration'=>photoDefault($d,$v['company']),'house_ad'=>houseConfig($d),'command'=>$command,'billing_until'=>$billing['until']]+playbackSettings($d,$v);},true);respond($out);
}
startSession(); if(!hash_equals($_SESSION['csrf']??'!',(string)($p['csrf']??'')))fail('Sessão inválida. Atualize a página.',403);
if($a==='setup'){
 $uid=db(function(&$d)use($p){if($d['users'])fail('Já instalado.',409);if(strlen(SETUP_KEY)<24||!hash_equals(SETUP_KEY,(string)($p['key']??'')))fail('Chave incorreta.',403);$i=id();$d['users'][$i]=['id'=>$i,'email'=>email($p['email']??null),'password'=>password($p['password']??null),'role'=>'admin','company'=>null,'active'=>true];return $i;},true);session_regenerate_id(true);$_SESSION['uid']=$uid;respond(['ok'=>true]);
}
if($a==='signup'){
 $e=email($p['email']??null);$pass=$p['password']??null;if($pass!==($p['password_confirm']??null))fail('As senhas não conferem.');if(!is_string($pass)||strlen($pass)<12||strlen($pass)>72)fail('Senha: 12 a 72 bytes.');
 $name=label($p['name']??null);$city=label($p['city']??null,100);$region=label($p['region']??null,100);
 $out=db(function(&$d)use($e,$pass,$name,$city,$region,$ip){
  if(!$d['users']||!($d['billing_settings']['signup_enabled']??true))return ['error'=>'Cadastro público desativado.','status'=>403];
  if(!rate($d,'signup:'.$ip,8,3600)||!rate($d,'signup:global',100,86400))return ['error'=>'Limite de cadastros. Tente mais tarde.','status'=>429];
  foreach($d['users'] as $u)if($u['email']===$e)return ['error'=>'Não foi possível cadastrar este e-mail. Entre na conta ou fale com o suporte.','status'=>409];
  $c=id();$u=id();$d['companies'][$c]=['id'=>$c,'name'=>$name,'active'=>true,'city'=>$city,'region'=>$region,'segment'=>'','billing'=>['kind'=>'prepaid','day'=>10],'self_service'=>true,'created_at'=>time()];
  $d['users'][$u]=['id'=>$u,'email'=>$e,'password'=>password($pass),'role'=>'client','company'=>$c,'active'=>true];
  return ['uid'=>$u];
 },true);
 if(isset($out['error']))fail($out['error'],$out['status']);session_regenerate_id(true);$_SESSION['uid']=$out['uid'];respond(['ok'=>true]);
}
if($a==='login'){
 $u=db(function(&$d)use($p,$ip){if(!rate($d,'login'.$ip,12,900))return null;$e=strtolower(trim((string)($p['email']??'')));foreach($d['users'] as $u)if($u['email']===$e&&$u['active']&&password_verify((string)($p['password']??''),$u['password'])&&($u['role']==='admin'||(($d['companies'][$u['company']]['active']??false)&&!empty($d['companies'][$u['company']]['self_service']))))return $u;return null;},true);if(!$u)fail('Credenciais inválidas ou limite de tentativas.',401);session_regenerate_id(true);$_SESSION['uid']=$u['id'];respond(['ok'=>true]);
}
if($a==='logout'){$_SESSION=[];session_destroy();respond(['ok'=>true]);}
if($a==='pix_configure'){
 verifySensitive((string)($p['confirm_password']??''));db(function($d){if(user($d)['role']!=='admin')fail('Somente administrador.',403);});mpSaveConfig($p);respond(['ok'=>true]);
}
if(in_array($a,['pix_create','pix_check'],true)){
 $u=db(fn($d)=>user($d));$id=(string)($p['id']??'');session_write_close();respond($a==='pix_create'?mpCreate($id,$u):mpCheck($id,$u));
}
if(str_starts_with($a,'sales_')){
 if(in_array($a,['sales_unpay','sales_invoice_void','sales_expense_void'],true))verifySensitive((string)($p['confirm_password']??''));
 respond(db(fn(&$d)=>salesAction($d,user($d),$a,$p),true));
}
if($a==='finance_home'){respond(db(function(&$d){$u=user($d);$c=$u['role']==='admin'?'':$u['company'];$m=date('Y-m');if($c===''){finEnsureAll($d);$platform=finSummary($d,$m);$sales=salesHome($d,'',$m);return ['platform'=>$platform,'sales'=>$sales,'month'=>$m];}return ['sales'=>salesHome($d,$c,$m),'month'=>$m];},true));}
if($a==='finance'){respond(db(function(&$d)use($p){$u=user($d);if($u['role']!=='admin')fail('Somente administrador.',403);finEnsureAll($d);return finSummary($d,(string)($p['month']??date('Y-m')));},true));}
if(str_starts_with($a,'finance_')){
 if(in_array($a,['finance_unpay','finance_void_expense'],true))verifySensitive((string)($p['confirm_password']??''));
 respond(db(fn(&$d)=>finAction($d,user($d),$a,$p),true));
}
if($a==='operations'){respond(db(function(&$d){$u=user($d);if($u['role']!=='admin')fail('Somente administrador.',403);finEnsureAll($d);return operationalSummary($d)+['billing_settings'=>$d['billing_settings']??[],'pix_auto'=>mpConfigured()];},true));}
if($a==='dashboard'){respond(db(function(&$d)use($p){$u=user($d);$cs=array_values(array_filter($d['companies'],fn($c)=>$u['role']==='admin'||$c['id']===$u['company']));$c=$p['company']??($cs[0]['id']??'');if($c){company($d,$u,$c);finEnsureCompany($d,$c);}$devices=[];foreach($d['devices'] as $v)if($c&&$v['company']===$c&&empty($v['archived'])){unset($v['token'],$v['code']);$v=array_merge($v,tvHealth($d,$v),['effective_display'=>effectiveDisplay($d,$v),'group'=>tvGroup($d,$v)]);$devices[]=$v;}return ['companies'=>$cs,'company'=>$c,'photo_duration'=>$c?photoDefault($d,$c):15,'house_ad'=>$u['role']==='admin'?houseConfig($d):null,'trash'=>$c?trashList($d,$c):[],'billing'=>$c?finCompanyDetails($d,$c):null,'devices'=>$devices,'groups'=>$c?groupList($d,$c):[],'media'=>array_values(array_filter($d['media'],fn($m)=>$c&&$m['company']===$c)),'entries'=>array_values(array_filter($d['entries'],fn($e)=>$c&&$e['company']===$c)),'users'=>array_values(array_map('publicUser',array_filter($d['users'],fn($x)=>$c&&$x['company']===$c)))];},true));}
if($a==='brand_upload'){
 $f=$_FILES['file']??null;db(function($d){if(user($d)['role']!=='admin')fail('Somente administrador.',403);});if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']<1||$f['size']>8*1024*1024)fail('Imagem até 8 MB.');$info=@getimagesize($f['tmp_name']);$mime=$info['mime']??'';if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$info[0]>4096||$info[1]>4096)fail('Use JPG, PNG ou WEBP de até 4096 pixels por lado.');$i=id();$path=storage().'/media/brand-'.$i;if(!move_uploaded_file($f['tmp_name'],$path))fail('Falha ao armazenar.');chmod($path,0600);try{$old=db(function(&$d)use($i,$mime,$f){if(user($d)['role']!=='admin')fail('Somente administrador.',403);$old=$d['house_ad']['image']['id']??null;$d['house_ad']['image']=['id'=>$i,'mime'=>$mime,'bytes'=>$f['size']];$d['house_ad']['image_enabled']=true;return $old;},true);}catch(Throwable $e){@unlink($path);throw $e;}if(is_string($old)&&preg_match('/^[a-f0-9]{32}$/D',$old))@unlink(storage().'/media/brand-'.$old);respond(['ok'=>true]);
}
if($a==='upload'){
 db(function($d)use($p){company($d,user($d),(string)($p['company']??''));});$f=$_FILES['file']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)fail('Falha no envio. Verifique o limite PHP.');if($f['size']>MAX_MEDIA||$f['size']<1)fail('Arquivo até 100 MB.');$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$allow=['image/jpeg','image/png','image/webp','image/gif','video/mp4','video/webm'];if(!in_array($mime,$allow,true))fail('Formato não aceito. Use JPG, PNG, WEBP, GIF, MP4 ou WEBM.');$i=id();$path=storage().'/media/'.$i; if(!move_uploaded_file($f['tmp_name'],$path))fail('Falha ao armazenar.');chmod($path,0600);try{$out=db(function(&$d)use($p,$f,$i,$mime){$u=user($d);$c=company($d,$u,(string)($p['company']??''));$size=0;foreach($d['media'] as $m)if($m['company']===$c)$size+=$m['bytes'];foreach($d['trash']??[] as $t)if($t['company']===$c&&$t['kind']==='media')$size+=(int)($t['item']['bytes']??0);if($size+$f['size']>COMPANY_LIMIT)fail('Limite de armazenamento de 1 GB.');$d['media'][$i]=['id'=>$i,'company'=>$c,'name'=>substr(basename($f['name']),0,180),'mime'=>$mime,'bytes'=>$f['size']];return $d['media'][$i];},true);}catch(Throwable $e){unlink($path);throw $e;}respond($out);
}
if(in_array($a,['group_remove','change_password','trash_purge','device_repair'],true)||($a==='company_toggle'||$a==='user_toggle')&&!($p['enabled']??false))verifySensitive((string)($p['confirm_password']??''));
if(in_array($a,['pair','device_repair'],true)){
 $allowed=db(function(&$d)use($p){$u=user($d);company($d,$u,(string)($p['company']??''));return rate($d,'pair-attempt:'.$u['id'],60,900);},true);
 if(!$allowed)fail('Muitas tentativas de vinculação. Aguarde alguns minutos.',429);
}
$out=db(function(&$d)use($a,$p){$u=user($d);if($a==='change_password'){$d['users'][$u['id']]['password']=password($p['password']??null);return ['ok'=>true];}
if($a==='house_save'){
 if($u['role']!=='admin')fail('Somente administrador.',403);
 $contact=trim((string)($p['contact']??''));if(strlen($contact)>50)fail('Contato muito longo.');
 $weather=filter_var($p['weather_seconds']??houseConfig($d)['weather_seconds'],FILTER_VALIDATE_INT);
 $ad=filter_var($p['ad_seconds']??houseConfig($d)['ad_seconds'],FILTER_VALIDATE_INT);
 if($weather===false||$weather<10||$weather>600||$ad===false||$ad<5||$ad>120)fail('Intervalo de clima ou divulgação inválido.');
 $d['house_ad']=array_merge($d['house_ad']??[],['weather_seconds'=>$weather,'ad_seconds'=>$ad,'enabled'=>(bool)($p['enabled']??false),'title'=>label($p['title']??null,60),'description'=>label($p['description']??null,100),'contact'=>$contact,'image_enabled'=>array_key_exists('image_enabled',$p)?$p['image_enabled']==='true':(bool)($d['house_ad']['image_enabled']??false)]);return ['ok'=>true];
}
if($a==='news_save'){
 if($u['role']!=='admin')fail('Somente administrador.',403);
 $rows=[];foreach(newsSources() as $source=>$metadata)if(($p['news_'.$source]??'')==='1'){
 $m=filter_var($p['minutes_'.$source]??null,FILTER_VALIDATE_INT);if($m===false||$m<1||$m>60)fail('Intervalo de notícias: 1 a 60 minutos.');
 $rows[]=['id'=>$source,'minutes'=>$m];}
 $d['news_config']=$rows;return ['ok'=>true];
}
if($a==='signup_update'){if($u['role']!=='admin')fail('Somente administrador.',403);$d['billing_settings']['signup_enabled']=(bool)($p['enabled']??false);return ['ok'=>true];}
if($a==='company_create'){
 if($u['role']!=='admin')fail('Somente administrador.',403);
 $i=id();$price=finMoney($p['monthly_price']??'0');$day=filter_var($p['monthly_day']??10,FILTER_VALIDATE_INT);if($day===false||$day<1||$day>31)fail('Vencimento de 1 a 31.');
 $d['companies'][$i]=['id'=>$i,'name'=>label($p['name']??null),'active'=>true,'city'=>trim((string)($p['city']??''))===''?'':label($p['city'],100),'region'=>trim((string)($p['region']??''))===''?'':label($p['region'],100),'segment'=>trim((string)($p['segment']??''))===''?'':label($p['segment'],80),'billing'=>['kind'=>'exempt','day'=>10],'created_at'=>time(),'self_service'=>false];
 $d['sales']['@admin']??=['prices'=>[],'invoices'=>[],'expenses'=>[]];$d['sales']['@admin']['prices'][$i]=['cents'=>$price,'day'=>$day,'start_month'=>date('Y-m'),'created_on'=>date('Y-m-d')];
 return ['id'=>$i];
}
if($a==='subscriber_create'){
 if($u['role']!=='admin')fail('Somente administrador.',403);
 $e=email($p['email']??null);foreach($d['users'] as $x)if($x['email']===$e)fail('E-mail já usado.',409);
 $pass=$p['password']??null;if($pass!==($p['password_confirm']??null))fail('As senhas não conferem.');
 $c=id();$uid=id();$hash=password($pass);
 $d['companies'][$c]=['id'=>$c,'name'=>label($p['name']??null),'active'=>true,'city'=>label($p['city']??null,100),'region'=>label($p['region']??null,100),'segment'=>'','billing'=>['kind'=>'prepaid','day'=>10],'self_service'=>true,'created_at'=>time()];
 $d['users'][$uid]=['id'=>$uid,'email'=>$e,'password'=>$hash,'role'=>'client','company'=>$c,'active'=>true];return ['id'=>$c,'user_id'=>$uid];
}
$c=company($d,$u,(string)($p['company']??''));$i=(string)($p['id']??'');
if($a==='screen_due'){
 if(empty($d['companies'][$c]['self_service']))fail('Plano incompatível.');
 $day=filter_var($p['day']??null,FILTER_VALIDATE_INT);if(!in_array($day,[5,10,15],true))fail('Escolha dia 5, 10 ou 15.');
 if($day!==finPlan($d['companies'][$c])['day'])foreach($d['invoices']??[] as $x)if($x['company']===$c&&($x['kind']??'')==='screen'&&(!empty($x['paid_on'])||!empty($x['pix']['key'])))fail('Vencimento fixado após o primeiro Pix.');
 $d['companies'][$c]['billing']['day']=$day;return ['ok'=>true];
}
switch($a){
case 'company_display':$d['companies'][$c]['display']=parseDisplay($p);break;
case 'device_playlist':
 if(($d['devices'][$i]['company']??null)!==$c||!empty($d['devices'][$i]['archived']))fail('TV não encontrada.',404);
 if(tvGroup($d,$d['devices'][$i]))fail('TV em grupo usa programação compartilhada.');
 $mode=$p['playlist_mode']??'';
 if(!in_array($mode,['shared_plus','own'],true))fail('Modo de programação inválido.');
 $d['devices'][$i]['playlist_mode']=$mode;break;
case 'device_display':if(($d['devices'][$i]['company']??null)!==$c||!empty($d['devices'][$i]['archived']))fail('TV não encontrada.',404);if(($p['mode']??'')==='inherit')unset($d['devices'][$i]['display']);else $d['devices'][$i]['display']=parseDisplay($p);break;
case 'group_save':return groupSave($d,$c,$p);
case 'group_remove':if(($d['groups'][$i]['company']??null)!==$c)fail('Grupo não encontrado.',404);unset($d['groups'][$i]);break;
case 'company_update':if($u['role']!=='admin')fail('Somente administrador.',403);$d['companies'][$c]['name']=label($p['name']??null);foreach(['city'=>100,'region'=>100,'segment'=>80] as $k=>$max)$d['companies'][$c][$k]=trim((string)($p[$k]??''))===''?'':label($p[$k],$max);break;
case 'company_toggle':if($u['role']!=='admin')fail('Somente administrador.',403);$d['companies'][$c]['active']=(bool)($p['enabled']??false);break;
case 'user_create':fail('Cadastre usuários independentes pelo painel inicial.',403);
case 'user_toggle':if($u['role']!=='admin'||($d['users'][$i]['company']??null)!==$c)fail('Não autorizado.',403);$d['users'][$i]['active']=(bool)$p['enabled'];break;
case 'pair':finEnsureCompany($d,$c);if($u['role']!=='admin'&&standardPlan($d['companies'][$c])&&finCount($d,$c)>=2&&($p['accept_extra']??'')!=='1')fail('Confirme o plano de R$ 5 por 30 dias para a tela extra.');$code=(string)($p['code']??'');$found=null;foreach($d['devices'] as $k=>$v)if(!$v['company']&&$v['expires']>=time()&&$v['code']===$code)$found=$k;if(!$found)fail('Código inválido ou expirado.');$d['devices'][$found]['company']=$c;$d['devices'][$found]['code']=null;$d['devices'][$found]['name']=label($p['name']??null);$d['devices'][$found]['city']=($d['companies'][$c]['city']??'')?:'Uruguaiana';$d['devices'][$found]['state_region']=($d['companies'][$c]['region']??'')?:'Rio Grande do Sul';$d['devices'][$found]['paired_at']=time();finEnsureCompany($d,$c);return ['ok'=>true,'id'=>$found];
case 'device_repair':
 if(($p['confirm_replace']??'')!=='1')fail('Confirme a substituição do aparelho.');
 return replaceDevicePair($d,$c,$i,$p['code']??null,$u['id']);
case 'device_update':if(($d['devices'][$i]['company']??null)!==$c||!empty($d['devices'][$i]['archived']))fail('TV não encontrada.',404);$d['devices'][$i]['name']=label($p['name']??null);$d['devices'][$i]['city']=label($p['city']??'Uruguaiana',100);$d['devices'][$i]['state_region']=label($p['state_region']??'Rio Grande do Sul',100);if((tvGroup($d,$d['devices'][$i])['mode']??'')==='wall'&&($p['orientation']??'')==='vertical')fail('Desfaça o video wall antes de alterar a orientação.');$d['devices'][$i]['orientation']=($p['orientation']??'')==='vertical'?'vertical':'horizontal';$d['devices'][$i]['fit']='contain';$d['devices'][$i]['mute']=(bool)($p['mute']??true);$d['devices'][$i]['enabled']=(bool)($p['enabled']??true);break;
case 'device_reconnect':
 if(($d['devices'][$i]['company']??null)!==$c)fail('TV não encontrada.',404);
 $v=$d['devices'][$i];if(!empty($v['archived'])||!$v['enabled']||!($d['companies'][$c]['active']??false)||!tvBillingAllowed($d,$v))fail('Ative a televisão e regularize a mensalidade antes de reconectar.');
 $old=$v['reconnect']??null;if($old&&time()-$old['requested']<30)fail('Aguarde antes de enviar outro comando.',429);
 $d['devices'][$i]['reconnect']=['id'=>id(),'phase'=>'queued','requested'=>time(),'updated'=>time()];return ['ok'=>true,'phase'=>'queued'];
case 'device_delete':
 $v=$d['devices'][$i]??null;if(!$v||$v['company']!==$c||!empty($v['archived']))fail('TV não encontrada.',404);
 if(tvGroup($d,$v))fail('Retire a TV do grupo de exibição antes de excluir.');
 $removed=[];foreach($d['entries'] as $k=>$e)if($e['company']===$c&&$e['device']===$i){$removed[$k]=$e;unset($d['entries'][$k]);}
 archiveItem($d,$c,'device',$i,['enabled'=>$v['enabled']],$v['name'],$u['id'],$removed);
 $d['devices'][$i]['archived']=true;$d['devices'][$i]['enabled']=false;finEnsureCompany($d,$c);break;
case 'media_delete':if(($d['media'][$i]['company']??null)!==$c)fail('Mídia não encontrada.',404);foreach($d['entries'] as $e)if($e['media']===$i)fail('Remova a mídia da programação antes.');archiveItem($d,$c,'media',$i,$d['media'][$i],$d['media'][$i]['name'],$u['id']);unset($d['media'][$i]);break;
case 'photo_duration':
 $n=filter_var($p['duration']??null,FILTER_VALIDATE_INT);if($n===false||!in_array($n,[0,5,10,15,20,30,60],true))fail('Tempo inválido.');
 $d['companies'][$c]['photo_duration']=$n;
 if(!empty($p['apply_existing']))foreach($d['entries'] as $k=>$e)if($e['company']===$c&&str_starts_with($d['media'][$e['media']]['mime']??'','image/'))$d['entries'][$k]['duration']=$n;
 break;
case 'entry_reorder':
 $ids=$p['ids']??null;$prev=$p['previous']??null;
 $all=array_values(array_filter($d['entries'],fn($e)=>$e['company']===$c));
 usort($all,fn($x,$y)=>[$x['order'],$x['id']]<=>[$y['order'],$y['id']]);
 $expected=array_column($all,'id');
 if(!is_array($ids)||!is_array($prev)||$prev!==$expected||count($ids)!==count($expected))fail('A programação mudou. Atualize a página.',409);
 foreach($ids as $x)if(!is_string($x))fail('Sequência inválida.');
 $check=$ids;$valid=$expected;sort($check);sort($valid);if($check!==$valid)fail('Sequência inválida.');
 foreach($ids as $k=>$x)$d['entries'][$x]['order']=($k+1)*10;
 break;
case 'entry_save':$m=(string)($p['media']??'');$target=(string)($p['device']??'');if(($d['media'][$m]['company']??null)!==$c||($target&&(($d['devices'][$target]['company']??null)!==$c||!empty($d['devices'][$target]['archived']))))fail('Mídia ou TV inválida.');if($i&&($d['entries'][$i]['company']??null)!==$c)fail('Item não encontrado.',404);$i=$i?:id();$start=dt($p['start']??null);$end=dt($p['end']??null);if($start!==null&&$end!==null&&$start>=$end)fail('Fim deve ser posterior ao início.');$duration=filter_var($p['duration']??(str_starts_with($d['media'][$m]['mime'],'video/')?0:photoDefault($d,$c)),FILTER_VALIDATE_INT);if($duration===false||$duration<0||$duration>3600)fail('Tempo inválido (0 a 3600 segundos).');if(!$target&&$duration===0&&str_starts_with($d['media'][$m]['mime'],'video/')&&groupList($d,$c))fail('Grupos sincronizados precisam de duração explícita nos vídeos compartilhados.');$order=$d['entries'][$i]['order']??0;if(!$order){foreach($d['entries'] as $e)if($e['company']===$c)$order=max($order,$e['order']);$order+=10;}$d['entries'][$i]=['id'=>$i,'company'=>$c,'media'=>$m,'device'=>$target?:null,'duration'=>$duration,'order'=>$order,'start'=>$start,'end'=>$end,'paused'=>(bool)($d['entries'][$i]['paused']??false)];break;
case 'entry_pause':
 if(($d['entries'][$i]['company']??null)!==$c)fail('Item não encontrado.',404);
 if(!is_bool($p['paused']??null))fail('Estado inválido.');
 if(!$p['paused']&&empty($d['entries'][$i]['device'])&&$d['entries'][$i]['duration']===0&&str_starts_with($d['media'][$d['entries'][$i]['media']]['mime']??'','video/')&&groupList($d,$c))fail('Defina duração explícita para o vídeo compartilhado.');$d['entries'][$i]['paused']=$p['paused'];break;
case 'media_rename':
 if(($d['media'][$i]['company']??null)!==$c)fail('Mídia não encontrada.',404);
 $d['media'][$i]['name']=label($p['name']??null,180);break;
case 'entry_delete':if(($d['entries'][$i]['company']??null)!==$c)fail('Item não encontrado.',404);$e=$d['entries'][$i];archiveItem($d,$c,'entry',$i,$e,$d['media'][$e['media']]['name']??'Mídia',$u['id']);unset($d['entries'][$i]);break;
case 'trash_purge':
 $t=$d['trash'][$i]??null;if(!$t||$t['company']!==$c)fail('Item não encontrado.',404);
 $target=$t['target'];if(!is_string($target)||!preg_match('/^[a-f0-9]{32}$/D',$target))fail('Item inválido.');
 if($t['kind']==='device'){
  $v=$d['devices'][$target]??null;if(!$v||$v['company']!==$c||empty($v['archived']))fail('TV indisponível.');
  foreach($d['trash'] as $other)if($other['company']===$c&&$other['kind']==='entry'&&($other['item']['device']??null)===$target)fail('Exclua definitivamente os itens de programação desta TV que estão na lixeira primeiro.');
  unset($d['devices'][$target]);
 }elseif($t['kind']==='media'){
  if(isset($d['media'][$target]))fail('A mídia está ativa.');
  foreach($d['entries'] as $e)if($e['media']===$target)fail('A mídia ainda é utilizada.');
  foreach($d['trash'] as $other){
   if($other['company']!==$c)continue;
   if($other['kind']==='entry'&&($other['item']['media']??null)===$target)fail('A mídia ainda está vinculada a uma programação na lixeira. Exclua essa programação definitivamente primeiro.');
   if($other['kind']==='device')foreach($other['extra']??[] as $e)if(($e['media']??null)===$target)fail('A mídia ainda está vinculada a uma TV na lixeira. Resolva a programação da TV primeiro.');
  }
  unset($d['trash'][$i]);return ['ok'=>true,'purge_media'=>$target];
 }elseif($t['kind']!=='entry')fail('Tipo inválido.');
 unset($d['trash'][$i]);finEnsureCompany($d,$c);break;
case 'trash_restore':
 $t=$d['trash'][$i]??null;if(!$t||$t['company']!==$c)fail('Item não encontrado.',404);$target=$t['target'];
 if($t['kind']==='media'){if(!is_file(storage().'/media/'.$target)||isset($d['media'][$target]))fail('Arquivo indisponível.');$d['media'][$target]=$t['item'];}
 elseif($t['kind']==='entry'){$e=$t['item'];if(($d['media'][$e['media']]['company']??null)!==$c||($e['device']&&(($d['devices'][$e['device']]['company']??null)!==$c||!empty($d['devices'][$e['device']]['archived']))))fail('Restaure primeiro a mídia e a televisão.');$d['entries'][$target]=$e;}
 elseif($t['kind']==='device'){if($u['role']!=='admin'&&standardPlan($d['companies'][$c])&&finCount($d,$c)>=2&&($p['accept_extra']??'')!=='1')fail('Uma TV extra pode gerar cobrança. Solicite ao administrador a restauração.');if(($d['devices'][$target]['company']??null)!==$c||empty($d['devices'][$target]['archived']))fail('TV indisponível.');foreach($t['extra'] as $e)if(($d['media'][$e['media']]['company']??null)!==$c)fail('Restaure primeiro as mídias da TV.');foreach($t['extra'] as $k=>$e)$d['entries'][$k]=$e;$d['devices'][$target]['archived']=false;$d['devices'][$target]['enabled']=$t['item']['enabled'];}
 else fail('Tipo inválido.');
 unset($d['trash'][$i]);finEnsureCompany($d,$c);break;
default:fail('Operação desconhecida.',404);
}return ['ok'=>true];},true);
if(isset($out['purge_media'])){
 $file=storage().'/media/'.$out['purge_media'];unset($out['purge_media']);
 if(is_file($file)&&!@unlink($file)){error_log('Falha na limpeza de mídia excluída permanentemente.');$out['warning']='O item foi removido, mas a limpeza do arquivo no servidor falhou. Fale com o administrador.';}
}
respond($out);
} catch(ApiError $e){http_response_code($e->status);respond(['error'=>$e->getMessage()]);}catch(Throwable $e){error_log((string)$e);http_response_code(500);respond(['error'=>'Erro interno. Verifique o log e as permissões do servidor.']);}


