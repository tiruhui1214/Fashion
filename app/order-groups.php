<?php
function customer_order_groups():array {
 return ['all'=>['All',[]],'pending'=>['To pay',['PendingPayment']],'progress'=>['In progress',['Confirmed','Processing','Shipped']],'completed'=>['Completed',['Completed']],'cancelled'=>['Cancelled',['Cancelled','Expired','PaymentFailed']]];
}
function customer_order_group(mixed $value):string {
 return is_string($value)&&array_key_exists($value,customer_order_groups())?$value:'all';
}
