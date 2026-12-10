<?php
if(($argv[1]??'')==='child'){
 $case=$argv[2];$fixture=sys_get_temp_dir().'/hifive-profile-'.bin2hex(random_bytes(6));mkdir($fixture);define('ROOT',$fixture);
 file_put_contents($fixture.'/auth.local.php','<?php return '.var_export(['email_enabled'=>true,'email_secret'=>str_repeat('fixture-key-',4),'smtp_username'=>'fixture@example.test','smtp_from'=>'fixture@example.test','smtp_password'=>'fixture-only'],true).';');
 session_save_path(sys_get_temp_dir());session_start();$_SESSION['uid']=2;
 require __DIR__.'/../app/feature-rules.php';require __DIR__.'/../app/navigation.php';require __DIR__.'/../app/email-auth.php';
 function db(){return $GLOBALS['pdo'];}
 function query($sql,$params=[]){$sql=str_replace([' FOR UPDATE','INSERT IGNORE'],['','INSERT OR IGNORE'],$sql);$q=db()->prepare($sql);$q->execute($params);return $q;}
 function one($sql,$params=[]){return query($sql,$params)->fetch()?:null;}
 function text_input($name,$max=255){$v=scalar_value($_POST,$name);if($v===''||mb_strlen($v)>$max)throw new FormValidationException('Invalid field',[$name=>'Invalid field']);return $v;}
 function flash($message,$type='success'){}
 function url($page='home',$params=[]){return 'index.php?'.http_build_query(['page'=>$page]+$params);}
 function go($page='home',$params=[]){if(($GLOBALS['case']??null)==='reset')exit;echo json_encode(['ok'=>true,'record'=>one('SELECT email,phone FROM users WHERE id=2')]);exit;}
 $pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec("CREATE TABLE users(id INTEGER PRIMARY KEY,name TEXT,email TEXT UNIQUE,phone TEXT,password_hash TEXT,active INTEGER,role TEXT);CREATE TABLE auth_security(user_id INTEGER PRIMARY KEY,session_version INTEGER,email_verified_at INTEGER);CREATE TABLE auth_email_limits(rate_key TEXT PRIMARY KEY,window_start INTEGER,requests INTEGER);CREATE TABLE auth_email_challenges(id TEXT PRIMARY KEY,purpose TEXT,email TEXT,code_hash TEXT,payload TEXT,attempts INTEGER,created_at INTEGER,expires_at INTEGER,used_at INTEGER,revoked_at INTEGER);CREATE TABLE auth_email_queue(id INTEGER PRIMARY KEY AUTOINCREMENT,challenge_id TEXT,payload TEXT,status TEXT,attempts INTEGER,available_at INTEGER,expires_at INTEGER,claimed_at INTEGER);");
 query('INSERT INTO users VALUES(2,?,?,?,?,1,?)',['Customer','old@example.test','0123456789',password_hash('FixturePass123!',PASSWORD_DEFAULT),'customer']);query('INSERT INTO auth_security VALUES(2,0,1000)');
 $u=['id'=>2,'email'=>'old@example.test','role'=>'customer'];$uid=2;$action=$case==='reset'?'profile_password_change':'profile';
 $_POST=['name'=>'Updated customer','email'=>$case==='same'?'old@example.test':'new@example.test','phone'=>'60112345678','confirm_email'=>'new@example.test','current_password'=>'FixturePass123!'];
 if($case==='missing-confirm')$_POST['confirm_email']='';if($case==='wrong-password')$_POST['current_password']='wrong';
 register_shutdown_function(function()use($fixture){unlink($fixture.'/auth.local.php');rmdir($fixture);session_destroy();});
 if($case==='reset'){$_POST['password']='Fixture New Passphrase!';$_POST['confirm_password']=$_POST['password'];}
 if($case==='reset')register_shutdown_function(function(){echo json_encode(['ok'=>true,'signed_in'=>$_SESSION['uid']===2,'version'=>$_SESSION['auth_version'],'password_changed'=>password_verify('Fixture New Passphrase!',one('SELECT password_hash FROM users WHERE id=2')['password_hash']),'queued'=>(int)one('SELECT COUNT(*) n FROM auth_email_queue')['n']]);});
 try{require __DIR__.'/../app/feature-actions.php';}catch(FormValidationException $e){echo json_encode(['ok'=>false,'errors'=>$e->errors,'email'=>one('SELECT email FROM users WHERE id=2')['email']]);}
 exit;
}
$checks=0;
foreach(['same','missing-confirm','wrong-password','changed','reset'] as $case){
 $proc=proc_open([PHP_BINARY,__FILE__,'child',$case],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($proc);$data=json_decode($out,true);
 if($status!==0||!is_array($data))throw new RuntimeException($case.': '.$out.$error);
 if($case==='missing-confirm'||$case==='wrong-password'){if($data['ok']!==false||$data['email']!=='old@example.test'||!isset($data['errors'][$case==='missing-confirm'?'confirm_email':'current_password']))throw new RuntimeException('Email protection failed.');}
 elseif($case==='reset'){if(!$data['signed_in']||$data['version']!==1||!$data['password_changed']||$data['queued']!==0)throw new RuntimeException('Profile reset failed.');}
 elseif(!$data['ok']||$data['record']['phone']!=='+60112345678'||$data['record']['email']!==($case==='same'?'old@example.test':'new@example.test'))throw new RuntimeException('Profile update failed.');
 $checks++;
}
echo "$checks profile email protection and password-reset checks passed.\n";
