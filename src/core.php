<?php
declare(strict_types=1);
const LEVELS = ['Seconde','Première','Terminale'];
const DEFAULT_CATS = ['Réseaux','Systèmes','Cybersécurité','Électronique','Programmation','Informatique'];
const MAX_PACK = 25 * 1024 * 1024;
function e(mixed $s): string {return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
function fail(string $s): never {throw new RuntimeException($s);}
function root(): string {return rtrim(getenv('CIEL_DATA') ?: dirname(__DIR__).'/local-data','/');}
function ensureDir(string $p): void {if(!is_dir($p)&&!mkdir($p,0770,true)&&!is_dir($p)) fail('Stockage inaccessible.');}
function jsonRead(string $p): array {$v=json_decode((string)file_get_contents($p),true,512,JSON_THROW_ON_ERROR); if(!is_array($v)) fail('JSON invalide.'); return $v;}
function jsonStr(array $v): string {return json_encode($v,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";}
function atomic(string $p,string $s): void {ensureDir(dirname($p)); $tmp=tempnam(dirname($p),'.tmp-'); if($tmp===false) fail('Écriture impossible.'); try {if(file_put_contents($tmp,$s)!==strlen($s)||!rename($tmp,$p)) fail('Écriture impossible.');} finally {if(is_file($tmp)) unlink($tmp);}}
function locked(callable $fn): mixed {ensureDir(root()); $h=fopen(root().'/.lock','c'); if(!$h||!flock($h,LOCK_EX)) fail('Verrou indisponible.'); try{return $fn();}finally{flock($h,LOCK_UN);fclose($h);}}
function slugOK(mixed $s): bool {return is_string($s)&&preg_match('/\A[a-z0-9][a-z0-9-]{0,79}\z/D',$s)===1;}
function strField(mixed $s,int $max,bool $empty=false): string {if(!is_string($s)||strlen($s)>$max||!preg_match('//u',$s)||(!$empty&&trim($s)==='')) fail('Champ texte invalide ou trop long.'); return trim($s);}
function versionOK(mixed $s): bool {return is_string($s)&&preg_match('/\A\d{1,6}\.\d{1,6}\.\d{1,6}\z/D',$s)===1;}
function assetOK(string $s): bool {return preg_match('/\A(?:images|ressources)\/[a-zA-Z0-9][a-zA-Z0-9._-]{0,120}\.(?:png|jpe?g|webp|gif|svg|pdf|txt)\z/iD',$s)===1;}
function cats(): array {return is_file(root().'/categories.json')?jsonRead(root().'/categories.json'):DEFAULT_CATS;}
function validate(array $m,array $files): array {
 if(!slugOK($m['id']??null)||!versionOK($m['version']??null)) fail('Identifiant ou version invalide (x.y.z).');
 $out=['id'=>$m['id'],'version'=>$m['version'],'title'=>strField($m['title']??null,160),'description'=>strField($m['description']??'',700,true),'category'=>strField($m['category']??null,100),'level'=>$m['level']??null,'status'=>$m['status']??'draft','fiches'=>[]];
 if(!in_array($out['level'],LEVELS,true)||!in_array($out['status'],['draft','published'],true)) fail('Niveau ou état invalide.');
 if(!is_array($m['fiches']??null)||count($m['fiches'])<1||count($m['fiches'])>100) fail('Le cours doit contenir 1 à 100 fiches.');
 $seen=[];$total=0;
 foreach($m['fiches'] as $f){if(!is_array($f)||!slugOK($f['id']??null)||isset($seen[$f['id']])) fail('Identifiant de fiche invalide ou doublon.'); $id=$f['id'];$seen[$id]=true;$path="fiches/$id.md"; if(!isset($files[$path])) fail("Fiche absente : $path"); strField($files[$path],500000); $out['fiches'][]=['id'=>$id,'title'=>strField($f['title']??null,160)];}
 foreach($files as $p=>$s){if(!is_string($p)||!is_string($s)||(!assetOK($p)&&!preg_match('/\Afiches\/([a-z0-9-]+)\.md\z/D',$p,$match))) fail('Fichier non autorisé : '.$p); if(!assetOK($p)&&!isset($seen[$match[1]])) fail('Fiche non déclarée : '.$p); $total+=strlen($s); if($total>MAX_PACK||strlen($s)>12*1024*1024) fail('Pack trop volumineux.');}
 return $out;
}
function currentRev(string $id): ?string {if(!slugOK($id)) return null; $p=root()."/courses/$id/current"; if(!is_file($p))return null; $r=trim((string)file_get_contents($p)); return preg_match('/\A[a-f0-9]{24}\z/D',$r)?$r:null;}
function revision(string $id,?string $r=null): ?array {if(!slugOK($id))return null;$r??=currentRev($id);if(!$r||!preg_match('/\A[a-f0-9]{24}\z/D',$r))return null;$base=root()."/courses/$id/revisions/$r";if(!is_file($base.'/manifest.json'))return null;return ['manifest'=>jsonRead($base.'/manifest.json'),'base'=>$base,'rev'=>$r];}
function catalog(): array {$out=[];foreach(glob(root().'/courses/*',GLOB_ONLYDIR)?:[] as $p){$r=revision(basename($p));if($r)$out[]=$r;}usort($out,fn($a,$b)=>strnatcasecmp($a['manifest']['title'],$b['manifest']['title']));return $out;}
function readFiles(array $r): array {$out=[];foreach(['fiches','images','ressources'] as $sub)foreach(glob($r['base'].'/'.$sub.'/*')?:[] as $p)if(is_file($p))$out[$sub.'/'.basename($p)]=(string)file_get_contents($p);return $out;}
function saveCourse(array $m,array $files,?string $expected=null,bool $check=false): string {$m=validate($m,$files);$id=$m['id'];if($check&&currentRev($id)!==$expected)fail('Le cours a changé depuis son ouverture. Recharge la page.');$r=bin2hex(random_bytes(12));$base=root()."/courses/$id/revisions/$r";foreach($files as $p=>$s)atomic("$base/$p",$s);atomic($base.'/manifest.json',jsonStr($m));atomic($base.'/saved.json',jsonStr(['date'=>date(DATE_ATOM)]));atomic(root()."/courses/$id/current",$r);return $r;}
function history(string $id): array {$out=[];if(!slugOK($id))return [];foreach(glob(root()."/courses/$id/revisions/*",GLOB_ONLYDIR)?:[] as $p){$r=revision($id,basename($p));if($r&&is_file($p.'/saved.json')){$r['date']=jsonRead($p.'/saved.json')['date'];$out[]=$r;}}usort($out,fn($a,$b)=>strcmp($b['date'],$a['date']));return $out;}
function init(): void {ensureDir(root());if(is_file(root().'/.initialized'))return;locked(function(){if(is_file(root().'/.initialized'))return;foreach(glob(dirname(__DIR__).'/seed/*.json')?:[] as $p){$s=jsonRead($p);if(!currentRev($s['manifest']['id']))saveCourse($s['manifest'],$s['files']);}atomic(root().'/.initialized','1');});}
function upload(string $key): string {$u=$_FILES[$key]??null;if(!$u||$u['error']!==UPLOAD_ERR_OK||!is_uploaded_file($u['tmp_name'])||$u['size']>32*1024*1024)fail('Fichier absent, invalide ou supérieur à 32 Mo.');return $u['tmp_name'];}
function zipOpen(string $path): ZipArchive {if(!class_exists('ZipArchive'))fail('Extension ZIP PHP indisponible.');$z=new ZipArchive();if($z->open($path)!==true)fail('Archive ZIP illisible.');return $z;}
function zipEntries(string $path,int $max=MAX_PACK): array {$z=zipOpen($path);try{if($z->numFiles>2500)fail('Trop de fichiers.');$out=[];$total=0;for($i=0;$i<$z->numFiles;$i++){$st=$z->statIndex($i);if(!$st)fail('Entrée ZIP invalide.');$n=$st['name'];if(!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._\/-]*\z/D',$n)||str_contains($n,'//')||in_array('..',explode('/',$n),true)||in_array('.',explode('/',$n),true))fail('Chemin ZIP interdit.');if(str_ends_with($n,'/'))continue;if(isset($out[$n])||$st['size']>12*1024*1024||($total+=$st['size'])>$max)fail('Archive trop grande ou doublon.');$s=$z->getFromIndex($i);if($s===false||strlen($s)!==$st['size'])fail('Entrée ZIP illisible.');$out[$n]=$s;}return $out;}finally{$z->close();}}
function parsePack(array $entries): array {if(!isset($entries['manifest.json']))fail('manifest.json manquant.');$m=json_decode($entries['manifest.json'],true,512,JSON_THROW_ON_ERROR);unset($entries['manifest.json']);if(!is_array($m))fail('Manifest invalide.');return ['manifest'=>validate($m,$entries),'files'=>$entries];}
function packEntries(array $r): array {return ['manifest.json'=>jsonStr($r['manifest'])]+readFiles($r);}
function sendZip(array $entries,string $name): never {if(!class_exists('ZipArchive'))fail('Extension ZIP PHP indisponible.');$tmp=tempnam(sys_get_temp_dir(),'ciel-');$z=new ZipArchive();try{if($z->open($tmp,ZipArchive::OVERWRITE)!==true)fail('Export impossible.');foreach($entries as $p=>$s)if(!$z->addFromString($p,$s))fail('Export impossible.');if(!$z->close())fail('Export impossible.');header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.$name.'"');header('Content-Length: '.filesize($tmp));readfile($tmp);}finally{unlink($tmp);}exit;}
function url(array $q=[]): string{return '?'.http_build_query($q);}
function redirect(array $q=[]): never {header('Location: '.url($q),true,303);exit;}
function auth(): bool{return in_array(identity()['role']??'', ['admin','editor'],true);}
function csrf(): string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function token(): string{return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function checkCsrf(): void {if(!is_string($_POST['csrf']??null)||!hash_equals(csrf(),$_POST['csrf']))fail('Session expirée. Recharge la page.');}
function flash(string $s): void {$_SESSION['flash']=$s;}
function adminHash(): string {if(is_file(root().'/admin-password.json'))return (string)(jsonRead(root().'/admin-password.json')['hash']??'');return legacyAdminHash();}
function legacyAdminHash(): string {$p=getenv('CIEL_ADMIN_HASH_FILE');return trim($p?(string)@file_get_contents($p):(getenv('CIEL_ADMIN_HASH')?:''));}
function latestRelease(): ?array {$repo=getenv('CIEL_GITHUB_REPO')?:'';if(!preg_match('/\A[a-zA-Z0-9_.-]+\/[a-zA-Z0-9_.-]+\z/D',$repo))return null;$ctx=stream_context_create(['http'=>['timeout'=>3,'header'=>"User-Agent: CIEL-Manager\r\nAccept: application/vnd.github+json\r\n",'follow_location'=>0]]);$s=@file_get_contents('https://api.github.com/repos/'.$repo.'/releases/latest',false,$ctx,0,200000);if(!$s)return null;$r=json_decode($s,true);$v=ltrim($r['tag_name']??'','v');return versionOK($v)?['version'=>$v,'url'=>'https://github.com/'.$repo.'/releases/latest']:null;}
