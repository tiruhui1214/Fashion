<?php
declare(strict_types=1);
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE orders(id INTEGER PRIMARY KEY,user_id INTEGER,reference TEXT,total TEXT,status TEXT,created_at TEXT)');
function all($sql,$params=[]):array{global $pdo;$q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll();}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v):string{return 'RM '.$v;}
function url($page,$params=[]):string{return 'index.php?'.http_build_query(['page'=>$page]+$params);}
$q=$pdo->prepare('INSERT INTO orders VALUES(?,?,?,?,?,?)');
foreach(['PendingPayment','Confirmed','Processing','Shipped','Completed','Cancelled','Expired','PaymentFailed'] as $i=>$status)$q->execute([$i+1,1,'OWN-'.($i+1),'25.00',$status,'2026-12-02']);
$q->execute([99,2,'OTHER-CUSTOMER','99.00','PendingPayment','2026-12-02']);
function render_orders($status,$page=1):string{$uid=1;$_GET=['status'=>$status,'list_page'=>$page];ob_start();require dirname(__DIR__).'/app/customer-orders.php';return ob_get_clean();}
$checks=0;function check($v,$message):void{global $checks;$checks++;if(!$v)throw new RuntimeException($message);}
$html=render_orders('pending');check(str_contains($html,'OWN-1')&&!str_contains($html,'OWN-2')&&!str_contains($html,'OTHER-CUSTOMER'),'pending and ownership filtering');check(str_contains($html,'Continue payment')&&str_contains($html,'page=payment'),'resume destination');
$html=render_orders('progress');check(str_contains($html,'OWN-2')&&str_contains($html,'OWN-4')&&!str_contains($html,'OWN-5'),'paid order not completed before fulfilment');
$html=render_orders('cancelled');check(str_contains($html,'OWN-6')&&str_contains($html,'Expired')&&str_contains($html,'Payment failed'),'closed payments preserve specific states');
$html=render_orders(['bad']);check(str_contains($html,'OWN-1')&&str_contains($html,'OWN-8'),'invalid filter defaults safely');
for($id=10;$id<24;$id++)$q->execute([$id,1,'PAGE-'.$id,'25.00','Completed','2026-12-02']);
$html=render_orders('completed',2);check(str_contains($html,'Page 2')&&str_contains($html,'status=completed')&&!str_contains($html,'PAGE-23'),'pagination preserves filter');
echo "$checks customer order checks passed.\n";
