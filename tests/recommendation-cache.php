<?php
declare(strict_types=1);
$dir=sys_get_temp_dir().'/hifive-rec-cache-'.bin2hex(random_bytes(6));mkdir($dir);
ini_set('session.save_path',$dir);ini_set('session.use_cookies','0');ini_set('session.cache_limiter','');session_id('fixture'.bin2hex(random_bytes(8)));session_start();$_SESSION['uid']=7;
register_shutdown_function(static function()use($dir){if(session_status()===PHP_SESSION_ACTIVE)session_write_close();foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);});
$calls=0;$checks=0;function cache_check($ok,string $label):void{global $checks;$checks++;if(!$ok)throw new RuntimeException($label);}
require dirname(__DIR__).'/app/recommendation-cache.php';
$compute=static function()use(&$calls){$calls++;cache_check(session_status()!==PHP_SESSION_ACTIVE,'AI computes without holding session lock');return ['items'=>[['id'=>1]]];};
$result=recommendation_cached('fixture-key',$compute,fn($r)=>$r,fn()=>'fixture-key');cache_check($result['items'][0]['id']===1,'result returned');
session_start();cache_check(isset($_SESSION['cart_recommendations']),'cache persisted across requests');
recommendation_cached('fixture-key',$compute,fn($r)=>$r,fn()=>'fixture-key');cache_check($calls===1,'second identical request is cache hit');
unset($_SESSION['cart_recommendations']);recommendation_cached('old-key',$compute,fn($r)=>$r,fn()=>'new-key');session_start();cache_check(!isset($_SESSION['cart_recommendations']),'obsolete result not cached');
$changeOwner=static function(){session_start();$_SESSION['uid']=8;session_write_close();return ['items'=>[]];};
recommendation_cached('owner-key',$changeOwner,fn($r)=>$r,fn()=>'owner-key');session_start();cache_check(!isset($_SESSION['cart_recommendations']),'logged-out or changed account cannot receive old cache');session_write_close();
echo "$checks recommendation cache checks passed.\n";
