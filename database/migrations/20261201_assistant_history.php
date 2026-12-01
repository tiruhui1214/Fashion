<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{
 $root=dirname(__DIR__,2);$c=require is_file($root.'/config.local.php')?$root.'/config.local.php':$root.'/config.example.php';
 $pdo=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>15]);
 $pdo->exec(file_get_contents(dirname(__DIR__).'/assistant-history.sql'));echo "Assistant history table ready. Existing records preserved.\n";
}catch(Throwable $e){fwrite(STDERR,"Assistant history migration failed. Check database connection, users table and CREATE permission.\n");exit(1);}
