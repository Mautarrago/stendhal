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
