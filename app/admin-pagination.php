<?php
/** Page arithmetic is shared and independent of the database. */
function admin_page_window(int $total,mixed $requested,int $size=20):array {
 $size=max(1,min(100,$size));$pages=max(1,(int)ceil(max(0,$total)/$size));
 $value=is_scalar($requested)?filter_var($requested,FILTER_VALIDATE_INT):false;
 $page=max(1,min($pages,$value===false?1:(int)$value));
 return ['total'=>max(0,$total),'size'=>$size,'pages'=>$pages,'page'=>$page,'offset'=>($page-1)*$size];
}
function admin_page_links(array $paging):void {
 $params=array_intersect_key($_GET,array_flip(['section','search','product_id']));
 $link=static fn(int $page)=>url('admin',array_merge($params,['list_page'=>$page]));
 $from=$paging['total']?$paging['offset']+1:0;$to=min($paging['total'],$paging['offset']+$paging['size']);
 echo '<nav class="admin-pagination" aria-label="List pages"><p>'.e($from.'–'.$to.' of '.$paging['total']).'</p>';
 if($paging['pages']>1){
  echo '<div>';
  if($paging['page']>1)echo '<a href="'.e($link($paging['page']-1)).'" aria-label="Previous page">← Previous</a>';
  $numbers=array_unique(array_merge([1],range(max(1,$paging['page']-2),min($paging['pages'],$paging['page']+2)),[$paging['pages']]));sort($numbers);$previous=0;
  foreach($numbers as $number){if($previous&&$number>$previous+1)echo '<span aria-hidden="true">…</span>';echo '<a href="'.e($link($number)).'" '.($number===$paging['page']?'aria-current="page"':'').' aria-label="Page '.$number.'">'.$number.'</a>';$previous=$number;}
  if($paging['page']<$paging['pages'])echo '<a href="'.e($link($paging['page']+1)).'" aria-label="Next page">Next →</a>';
  echo '</div>';
 }
 echo '</nav>';
}
