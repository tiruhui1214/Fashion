<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__,2).'/app/entity-keys.php';
set_exception_handler(static function(Throwable $error):void {
    fwrite(STDERR, 'Migration stopped: '.($error instanceof PDOException ? 'Database operation failed ('.$error->getCode().').' : $error->getMessage()).PHP_EOL);
    exit(1);
});
function migration_setting(string $name):string {
    $value=getenv('HIFIVE_MIGRATION_'.$name);
    if($value===false || $value==='')throw new RuntimeException("Missing migration setting: $name");
    return $value;
}
define('SOURCE_DB',migration_setting('SOURCE'));
define('TARGET_DB',migration_setting('TARGET'));
$host=migration_setting('HOST');
$port=getenv('HIFIVE_MIGRATION_PORT')?:'3306';
foreach([SOURCE_DB,TARGET_DB] as $schema){
    if(!preg_match('/^[a-zA-Z0-9_]{1,64}$/D',$schema))throw new RuntimeException('Invalid schema name.');
}
if(!strcasecmp(SOURCE_DB,TARGET_DB))throw new RuntimeException('Separate target required.');
if(!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)||!ctype_digit($port)||(int)$port<1||(int)$port>65535)throw new RuntimeException('Invalid server.');
if(($argv[1]??'check')==='build' && ($argv[2]??'')!=='--build-empty='.TARGET_DB)throw new RuntimeException('Explicit target confirmation required.');
$password=getenv('HIFIVE_MIGRATION_PASSWORD');
if($host!=='127.0.0.1' && !$password)throw new RuntimeException('Password required.');
$db=new PDO("mysql:host=$host;port=$port;dbname=".SOURCE_DB.";charset=utf8mb4",migration_setting('USER'),$password===false?'':$password,[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false,PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false
]);
$staged=true;
require __DIR__.'/id-copy-core.php';
