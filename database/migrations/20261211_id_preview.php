<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once dirname(__DIR__,2).'/app/entity-keys.php';

// Deliberately bypass application configuration. No configurable host or source.
const SOURCE_DB='hifive_migration_test';
const TARGET_DB='hifive_id_preview';
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname='.SOURCE_DB.';charset=utf8mb4','root',getenv('HIFIVE_LOCAL_DB_PASSWORD')?:'',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false,PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false
]);
$staged=false;
require __DIR__.'/id-copy-core.php';
