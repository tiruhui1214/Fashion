<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/stripe-service.php';
$checks=0;function check($v,$m){global $checks;$checks++;if(!$v)throw new RuntimeException($m);}
check(stripe_order_payment_methods([])===['card'],'legacy orders stay card-only');
check(stripe_order_payment_methods(['stripe_payment_methods'=>null])===['card'],'null snapshot stays legacy');
check(stripe_order_payment_methods(['stripe_payment_methods'=>'["card","fpx"]'])===['card','fpx'],'new method snapshot');
foreach(['[]','["card","sepa_debit"]','["card","card"]','{"card":true}','invalid'] as $bad){try{stripe_order_payment_methods(['stripe_payment_methods'=>$bad]);throw new LogicException('invalid list accepted');}catch(InvalidArgumentException $e){check(true,'invalid snapshot rejected');}}
echo "$checks payment method checks passed.\n";
