<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||!isset($staged,$db))exit(1);
function require_ok(bool $ok,string $message):void {
    if(!$ok) throw new RuntimeException($message);
}
function ident(string $s):string {
    require_ok((bool)preg_match('/^[a-zA-Z0-9_]+$/D',$s),'Invalid identifier');
    return "`$s`";
}
function rows(string $q):array { global $db; return $db->query($q)->fetchAll(); }
function val(string $q):mixed { global $db; return $db->query($q)->fetchColumn(); }
function table_name(string $schema,string $table):string {return ident($schema).'.'.ident($table);}
function mapped(string $entity,string $column):string {
    $prefix=ENTITY_KEYS[$entity][1];
    return "CONCAT('$prefix',LPAD($column,GREATEST(3,CHAR_LENGTH($column)),'0'))";
}
$mode=$argv[1]??'check';
require_ok(in_array($mode,['check','build','verify'],true),'Use check, build or verify.');
require_ok(val('SELECT DATABASE()')===SOURCE_DB,'Wrong source');
$tables=rows("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' ORDER BY TABLE_NAME");
require_ok((int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")===29,'Unexpected source objects');
require_ok(count($tables)===29,'Expected 29 InnoDB tables.');
require_ok(!val('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()'),'Unexpected triggers');
$links=rows("SELECT k.TABLE_NAME t,k.COLUMN_NAME c,k.REFERENCED_TABLE_NAME parent,k.CONSTRAINT_NAME fk,r.DELETE_RULE del,r.UPDATE_RULE upd
 FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
 ON k.CONSTRAINT_SCHEMA=r.CONSTRAINT_SCHEMA AND k.TABLE_NAME=r.TABLE_NAME AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME
 WHERE k.TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_COLUMN_NAME='id'");
require_ok((int)val("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE()")===32,'Unmapped foreign keys');
require_ok(count($links)===32,'Unexpected foreign key count.');
$map=['stripe_cart_items'=>['cart_item_id'=>'cart_items','variant_id'=>'variants']];
foreach($links as $link){
    require_ok(isset(ENTITY_KEYS[$link['parent']]),'Unmapped parent');
    $map[$link['t']][$link['c']]=$link['parent'];
}
foreach(ENTITY_KEYS as $t=>[$pk,$prefix]) $map[$t]['id']=$t;
$exists=val("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='".TARGET_DB."'");
if($staged){
    require_ok((bool)$exists,'Provision a separate empty target schema first.');
    if($mode!=='verify'){
        require_ok(!val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='".TARGET_DB."'"),'Refusing nonempty target.');
    }
}
if($mode==='build'){
    if(!$staged){
    require_ok(!$exists,'Preview already exists. Use verify. No overwrite allowed.');
    $db->exec('CREATE DATABASE '.ident(TARGET_DB).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
    $db->exec('CREATE TABLE '.table_name(TARGET_DB,'id_sequences').' (entity VARCHAR(40) PRIMARY KEY,last_number INT UNSIGNED NOT NULL) ENGINE=InnoDB');
}
if($mode==='verify') require_ok((bool)$exists,'Preview missing.');
$total=0;
foreach($tables as $table){
    $t=$table['TABLE_NAME'];
    $src=table_name(SOURCE_DB,$t);$dst=table_name(TARGET_DB,$t);
    $cols=rows("SHOW FULL COLUMNS FROM $src");
    $pk=ENTITY_KEYS[$t][0]??null;
    $definitions=[];$names=[];$expressions=[];$check=[];$join=[];
    foreach($cols as $col){
        $key=$col['Field'];$old=ident($key);$name=($key==='id' && $pk)?ident($pk):$old;
        $expr="s.$old";
        if(isset($map[$t][$key])){
            $expr=mapped($map[$t][$key],$expr);
            $definitions[]="CHANGE COLUMN $old $name VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin ".($col['Null']==='YES'?'NULL DEFAULT NULL':'NOT NULL');
        }
        if(!str_contains($col['Extra'],'GENERATED')){$names[]=$name;$expressions[]=$expr;}
        $check[]="(BINARY d.$name <=> BINARY $expr)";
        if($col['Key']==='PRI')$join[]="d.$name=$expr";
    }
    require_ok((bool)$join,"Missing primary key in $t");
    $count=(int)val("SELECT COUNT(*) FROM $src");$total+=$count;
    if($mode==='check')continue;
    if($mode==='build'){
        $db->exec("CREATE TABLE $dst LIKE $src");
        if($definitions)$db->exec("ALTER TABLE $dst ".implode(',',$definitions));
        $db->exec("INSERT INTO $dst (".implode(',',$names).') SELECT '.implode(',',$expressions)." FROM $src s");
        if($pk){
            $high=max((int)$table['AUTO_INCREMENT']-1,(int)val("SELECT MAX(id) FROM $src"));
            $db->prepare('INSERT INTO '.table_name(TARGET_DB,'id_sequences').' VALUES (?,?)')->execute([$t,$high]);
        }elseif($table['AUTO_INCREMENT'])$db->exec("ALTER TABLE $dst AUTO_INCREMENT=".(int)$table['AUTO_INCREMENT']);
    }
    if(isset(ENTITY_KEYS[$t])){
        $floor=max((int)$table['AUTO_INCREMENT']-1,(int)val("SELECT MAX(id) FROM $src"));
        $counter=$db->prepare('SELECT last_number FROM '.table_name(TARGET_DB,'id_sequences').' WHERE entity=?');
        $counter->execute([$t]);
        $number=$counter->fetchColumn();
        require_ok($number!==false && (int)$number>=$floor && (int)$number<4294967295,"Missing, stale or exhausted sequence: $t");
    }
    require_ok($count===(int)val("SELECT COUNT(*) FROM $dst"),"Row count mismatch: $t");
    $matched=val("SELECT COUNT(*) FROM $src s JOIN $dst d ON ".implode(' AND ',$join).' WHERE '.implode(' AND ',$check));
    require_ok($count===(int)$matched,"Value mismatch: $t");
}
if($mode==='build')foreach($links as $l){
    $child=table_name(TARGET_DB,$l['t']);$parent=table_name(TARGET_DB,$l['parent']);
    $db->exec("ALTER TABLE $child ADD CONSTRAINT ".ident($l['fk']).' FOREIGN KEY ('.ident($l['c']).") REFERENCES $parent (".ident(ENTITY_KEYS[$l['parent']][0]).") ON DELETE ".$l['del'].' ON UPDATE '.$l['upd']);
}
if($mode!=='check'){
    require_ok((int)val("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='".TARGET_DB."' AND UNIQUE_CONSTRAINT_SCHEMA='".TARGET_DB."'")===count($links),'Foreign keys missing.');
    require_ok((int)val('SELECT COUNT(*) FROM '.table_name(TARGET_DB,'id_sequences'))===count(ENTITY_KEYS),'Sequences missing.');
}
if($mode!=='check'){
    $actual=rows("SELECT k.TABLE_NAME t,k.COLUMN_NAME c,k.REFERENCED_TABLE_NAME parent,k.CONSTRAINT_NAME fk,r.DELETE_RULE del,r.UPDATE_RULE upd,k.REFERENCED_COLUMN_NAME pk
        FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
        ON k.CONSTRAINT_SCHEMA=r.CONSTRAINT_SCHEMA AND k.TABLE_NAME=r.TABLE_NAME AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME
        WHERE k.TABLE_SCHEMA='".TARGET_DB."' AND k.REFERENCED_TABLE_SCHEMA='".TARGET_DB."'");
    foreach($links as $link){
        $link['pk']=ENTITY_KEYS[$link['parent']][0];
        require_ok(in_array($link,$actual,true),'Incorrect relation: '.$link['fk']);
    }
    if($staged){
        $ready=table_name(TARGET_DB,'id_migration_ready');
        if($mode==='build'){
            $db->exec("CREATE TABLE $ready (version INT PRIMARY KEY) ENGINE=InnoDB");
            $db->exec("INSERT INTO $ready VALUES (1)");
        }
        require_ok((int)val("SELECT version FROM $ready")===1,'Incomplete target');
    }
}
echo "$mode OK: 29 tables, $total rows, ".count($links)." foreign keys.\n";
