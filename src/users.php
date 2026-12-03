<?php
function users(): array {return is_file(root().'/users.json')?jsonRead(root().'/users.json'):[];}
function identity(): ?array {
 $name=$_SESSION['user']??''; if(!is_string($name)||$name==='')return null;
 $u=$name==='admin'?['role'=>'admin','active'=>true,'hash'=>adminHash()]: (users()[$name]??null);
 if(!$u||!$u['active']||!$u['hash']||!hash_equals(hash('sha256',$u['hash'].'|'.$u['role'].'|'.($u['revision']??'')),$_SESSION['proof']??''))return null;
 return ['name'=>$name,'role'=>$u['role']];
}
function loginUser(string $name,string $password): bool {
 return locked(function()use($name,$password){
 $p=root().'/rate/'.hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown').'.json';$a=is_file($p)?jsonRead($p):['time'=>time(),'count'=>0];if(time()-$a['time']>300)$a=['time'=>time(),'count'=>0];if($a['count']>=8)return false;
 $u=$name==='admin'?['role'=>'admin','active'=>true,'hash'=>adminHash()]:(users()[$name]??null);
 $ok=password_verify($password,$u['hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
 if(!$ok||!$u||!$u['active']){$a['count']++;atomic($p,jsonStr($a));return false;}
 recordLogin($name);if(is_file($p))unlink($p);session_regenerate_id(true);$_SESSION=['user'=>$name,'proof'=>hash('sha256',$u['hash'].'|'.$u['role'].'|'.($u['revision']??'')),'csrf'=>bin2hex(random_bytes(32))];return true;
 });
}
function manageUser(string $name,string $role,string $password,bool $active,bool $delete,bool $create): void {
 if(!preg_match('/\A[a-z][a-z0-9._-]{2,39}\z/D',$name)||$name==='admin')fail('Identifiant invalide ou réservé.');
 if(!in_array($role,['reader','editor','admin'],true))fail('Rôle invalide.');
 locked(function()use($name,$role,$password,$active,$delete,$create){$all=users();$old=$all[$name]??null;if($create&&$old)fail('Identifiant déjà utilisé.');if(!$create&&!$old)fail('Compte absent.');if($delete){$log=loginLogPath($name);if(is_file($log)&&!unlink($log))fail('Suppression du journal impossible.');unset($all[$name]);}else{if(!$old||$password!==''){if(strlen($password)<12||strlen($password)>72)fail('Mot de passe : 12 à 72 octets.');$hash=password_hash($password,PASSWORD_DEFAULT);}else $hash=$old['hash'];$all[$name]=['role'=>$role,'active'=>$active,'hash'=>$hash,'revision'=>bin2hex(random_bytes(16))];}atomic(root().'/users.json',jsonStr($all));});
}
function isAdmin(): bool {return (identity()['role']??'')==='admin';}

function needsAdminSetup(): bool {return !is_file(root().'/admin-password.json');}
function setInitialAdminPassword(string $old,string $password,string $confirm): void {
 locked(function()use($old,$password,$confirm){
 if(!needsAdminSetup())fail('Compte déjà initialisé.');
 $legacy=legacyAdminHash();
 if($legacy!==''&&(!password_verify($old,$legacy)|| (identity()['name']??'')!=='admin'))fail('Connecte-toi avec le compte administrateur existant.');
 if($legacy===''&&users())fail('Initialisation interdite : des comptes existent déjà.');
 validateNewPassword($password,$confirm);
 atomic(root().'/admin-password.json',jsonStr(['hash'=>password_hash($password,PASSWORD_DEFAULT)]));
 });
}
function validateNewPassword(string $password,string $confirm): void {
 if($password!==$confirm)fail('Les mots de passe ne correspondent pas.');
 if(strlen($password)<12||strlen($password)>72)fail('Mot de passe : 12 à 72 octets.');
}
function changeOwnPassword(string $old,string $password,string $confirm): void {
 locked(function()use($old,$password,$confirm){
 $who=identity();if(!$who)fail('Authentification requise.');
 $name=$who['name'];$all=users();$hash=$name==='admin'?adminHash():$all[$name]['hash'];
 if(!password_verify($old,$hash))fail('Mot de passe actuel incorrect.');
 validateNewPassword($password,$confirm);
 $new=password_hash($password,PASSWORD_DEFAULT);
 if($name==='admin'){atomic(root().'/admin-password.json',jsonStr(['hash'=>$new]));}
 else{$all[$name]['hash']=$new;$all[$name]['revision']=bin2hex(random_bytes(16));atomic(root().'/users.json',jsonStr($all));}
 });
}

function loginLogPath(string $name): string {return root().'/login-history/'.hash('sha256',$name).'.json';}
function loginHistory(string $name): array {$p=loginLogPath($name);return is_file($p)?array_slice(jsonRead($p),0,10):[];}
function recordLogin(string $name): void {
 $ip=$_SERVER['REMOTE_ADDR']??'';
 $entries=loginHistory($name);
 array_unshift($entries,['time'=>time(),'ip'=>filter_var($ip,FILTER_VALIDATE_IP)?$ip:'']);
 ensureDir(root().'/login-history');
 atomic(loginLogPath($name),jsonStr(array_slice($entries,0,10)));
}
