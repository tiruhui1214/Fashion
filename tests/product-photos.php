<?php
require __DIR__.'/../app/validation.php';require __DIR__.'/../app/gallery-service.php';
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE products(id INTEGER PRIMARY KEY);INSERT INTO products VALUES(1),(2);CREATE TABLE product_images(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,color TEXT,image TEXT);");
function db(){return $GLOBALS['pdo'];}function query($sql,$p=[]){$s=db()->prepare($sql);$s->execute($p);return $s;}function one($sql,$p=[]){return query($sql,$p)->fetch()?:null;}
function upload($field,$old='',$required=false){if(($GLOBALS['replacement']??'')!=='')return $GLOBALS['replacement'];if($required&&!$old)throw new FormValidationException('Choose an image.',['image'=>'Required']);return $old;}
$checks=0;function check($ok,$message){global $checks;if(!$ok)throw new RuntimeException($message);$checks++;}
$GLOBALS['replacement']='uploads/fixture.jpg';$id=save_product_photo(1,0,'Clay');$row=one('SELECT * FROM product_images WHERE id=?',[$id]);check($row['image']==='uploads/fixture.jpg'&&$row['product_id']==1,'Create photo failed');
$GLOBALS['replacement']='';save_product_photo(1,$id,'Black');$row=one('SELECT * FROM product_images WHERE id=?',[$id]);check($row['image']==='uploads/fixture.jpg'&&$row['color']==='Black','Empty replacement lost image');
$GLOBALS['replacement']='uploads/newfixture.jpg';save_product_photo(1,$id,'Clay');check(one('SELECT image FROM product_images WHERE id=?',[$id])['image']==='uploads/newfixture.jpg','Replacement failed');
foreach([[2,$id,'Clay'],[999,0,'Clay'],[1,999,'Clay'],[1,$id,'']] as $case){try{save_product_photo(...$case);}catch(RuntimeException|InvalidArgumentException $e){$checks++;continue;}throw new RuntimeException('Invalid gallery edit accepted');}
check((int)one('SELECT COUNT(*) n FROM product_images')['n']===1,'Photo rows duplicated');
echo "$checks product photo create/edit/ownership checks passed.\n";
