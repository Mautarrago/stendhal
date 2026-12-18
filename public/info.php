<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
header('X-Content-Type-Options: nosniff');
function getRemote(string $url,int $limit=1000000): string {
  $ctx=stream_context_create(['http'=>['timeout'=>5,'user_agent'=>'MidiaTV/2.0 (RSS and forecast beta)','follow_location'=>0,'ignore_errors'=>false,'header'=>"Accept: application/json, application/rss+xml, application/xml, text/xml\r\n"],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
  $s=@file_get_contents($url,false,$ctx,0,$limit+1);
  if($s===false||strlen($s)>$limit)throw new RuntimeException('Fonte indisponível');
  return $s;
}
function cachedInfo(string $key,int $ttl,int $max,callable $load): ?array {
  $dir=storage().'/information';if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))return null;
  $path=$dir.'/'.hash('sha256',$key);$lock=fopen($path.'.lock','c');if(!$lock)return null;
  $old=is_file($path)?json_decode((string)@file_get_contents($path),true):null;
  if(is_array($old)&&($old['fetched']??0)>time()-$ttl){fclose($lock);return $old;}
  if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return is_array($old)&&($old['fetched']??0)>time()-$max?$old:null;}
  try{
    $old=is_file($path)?json_decode((string)@file_get_contents($path),true):null;
    if(is_array($old)&&($old['fetched']??0)>time()-$ttl)return $old;
    if(is_file($path.'.attempt')&&filemtime($path.'.attempt')>time()-120)return is_array($old)&&($old['fetched']??0)>time()-$max?$old:null;
    @touch($path.'.attempt');
    try{$val=$load();$val['fetched']=time();$tmp=tempnam($dir,'info-');if(!$tmp)throw new RuntimeException('cache');try{file_put_contents($tmp,json_encode($val,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));chmod($tmp,0600);rename($tmp,$path);}finally{if(is_file($tmp))unlink($tmp);}return $val;}
    catch(Throwable $e){return is_array($old)&&($old['fetched']??0)>time()-$max?$old:null;}
  }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function normalized(string $v): string {return strtolower(trim((string)iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$v)));}
try{
 if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['preview'])){startSession();$v=db(fn($d)=>previewDevice($d,(string)$_GET['preview']));session_write_close();}
 else{if($_SERVER['REQUEST_METHOD']!=='POST')fail('Método inválido',405);
 $p=input();$t=(string)($p['token']??'');
 $v=db(function($d)use($t){$v=deviceByToken($d,$t);if(!$v||!$v['company']||!$v['enabled']||!($d['companies'][$v['company']]['active']??false))fail('Não autorizado',403);return $v;});}
 $city=$v['city']??'Uruguaiana';$region=$v['state_region']??'Rio Grande do Sul';
 $weather=cachedInfo('weather:'.normalized($city).'|'.normalized($region),900,7200,function()use($city,$region){
   if(normalized($city)==='uruguaiana'&&normalized($region)==='rio grande do sul'){$lat=-29.7614;$lon=-57.0853;}
   elseif(normalized($city)==='sao borja'&&normalized($region)==='rio grande do sul'){$lat=-28.66;$lon=-56.00;}
   else{$geo=json_decode(getRemote('https://geocoding-api.open-meteo.com/v1/search?'.http_build_query(['name'=>$city,'count'=>30,'language'=>'pt','countryCode'=>'BR'])),true,512,JSON_THROW_ON_ERROR);
    $match=null;foreach($geo['results']??[] as $x){if(normalized((string)($x['name']??''))===normalized($city)&&normalized((string)($x['admin1']??''))===normalized($region)){$match=$x;break;}}if(!$match)throw new RuntimeException('Cidade não localizada');$lat=(float)$match['latitude'];$lon=(float)$match['longitude'];}
   $key=getenv('OPEN_METEO_API_KEY')?:'';$host=$key?'https://customer-api.open-meteo.com':'https://api.open-meteo.com';
   $q=['latitude'=>$lat,'longitude'=>$lon,'current'=>'temperature_2m,weather_code,is_day','daily'=>'temperature_2m_min,temperature_2m_max','timezone'=>'America/Sao_Paulo','forecast_days'=>1];if($key)$q['apikey']=$key;
   $j=json_decode(getRemote($host.'/v1/forecast?'.http_build_query($q)),true,512,JSON_THROW_ON_ERROR);$c=$j['current']??[];
   if(!is_numeric($c['temperature_2m']??null)||!is_numeric($c['weather_code']??null))throw new RuntimeException('Clima inválido');
   return ['temp'=>(float)$c['temperature_2m'],'code'=>(int)$c['weather_code'],'day'=>(bool)($c['is_day']??true),'min'=>$j['daily']['temperature_2m_min'][0]??null,'max'=>$j['daily']['temperature_2m_max'][0]??null];
 });
 $config=db(fn($d)=>newsConfig($d));$blocks=[];$news=null;
 foreach($config as $item){$source=newsSources()[$item['id']];
 $feed=cachedInfo('agencia-brasil-headlines-'.$item['id'],900,21600,function()use($source){
   $xml=getRemote($source['url'],2500000);
   if(!preg_match_all('~<item\b[^>]*>(.*?)</item>~is',$xml,$items))throw new RuntimeException('RSS inválido');
   $titles=[];foreach($items[1] as $item){if(!preg_match('~<title\b[^>]*>(.*?)</title>~is',$item,$m))continue;$s=preg_replace('~^<!\[CDATA\[(.*)\]\]>$~s','$1',trim($m[1]));$s=trim(preg_replace('/\s+/u',' ',strip_tags(html_entity_decode($s,ENT_QUOTES|ENT_XML1,'UTF-8')))??'');if($s!==''&&strlen($s)<500)$titles[]=$s;if(count($titles)>=12)break;}
   if(!$titles)throw new RuntimeException('RSS vazio');return ['titles'=>array_values(array_unique($titles))];
 });
 if($feed){$news??=$feed;$blocks[]=['label'=>$source['label'],'minutes'=>$item['minutes']]+$feed;}
 }
 respond(['city'=>$city,'region'=>$region,'weather'=>$weather,'news'=>$news,'news_blocks'=>$blocks,'news_enabled'=>count($config)>0]);
}catch(ApiError $e){http_response_code($e->status);respond(['error'=>$e->getMessage()]);}catch(Throwable $e){error_log((string)$e);http_response_code(500);respond(['error'=>'Informações indisponíveis']);}
