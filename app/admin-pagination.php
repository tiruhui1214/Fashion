<?php
/** Page arithmetic is shared and independent of the database. */
function admin_page_window(int $total,mixed $requested,int $size=20):array {
 $size=max(1,min(100,$size));$pages=max(1,(int)ceil(max(0,$total)/$size));
 $value=is_scalar($requested)?filter_var($requested,FILTER_VALIDATE_INT):false;
 $page=max(1,min($pages,$value===false?1:(int)$value));
 return ['total'=>max(0,$total),'size'=>$size,'pages'=>$pages,'page'=>$page,'offset'=>($page-1)*$size];
}
function page_number_links(array $paging,string $route,array $keys,string $class='page-pagination'):void {
 $params=array_filter(array_intersect_key($_GET,array_flip($keys)),static fn($value,$key)=>is_scalar($value) || ($route==='catalog' && in_array($key,['category','color','size','kids_audience'],true) && is_array($value)), ARRAY_FILTER_USE_BOTH);
 $link=static fn(int $page)=>url($route,array_merge($params,['list_page'=>$page]));
 $from=$paging['total']?$paging['offset']+1:0;$to=min($paging['total'],$paging['offset']+$paging['size']);
 echo '<nav class="'.e($class).'" aria-label="List pages"><p>'.e($from.'–'.$to.' of '.$paging['total']).'</p>';
 if($paging['pages']>1){
  echo '<div>';
  if($paging['page']>1)echo '<a href="'.e($link($paging['page']-1)).'" aria-label="Previous page">← Previous</a>';
  $start=max(1,min($paging['page']-2,$paging['pages']-4));$end=min($paging['pages'],$start+4);
  $nearStart=max(1,min($paging['page']-1,$paging['pages']-2));$nearEnd=min($paging['pages'],$nearStart+2);
  $numbers=array_unique(array_merge([1],range($start,$end),[$paging['pages']]));sort($numbers);$previous=0;
  foreach($numbers as $number){if($previous&&$number>$previous+1)echo '<span aria-hidden="true">…</span>';echo '<a href="'.e($link($number)).'" data-page-number="'.$number.'" '.($number>=$start&&$number<=$end?'data-page-window ':'').($number>=$nearStart&&$number<=$nearEnd?'data-page-near ':'').($number===$paging['page']?'aria-current="page"':'').' aria-label="Page '.$number.'">'.$number.'</a>';$previous=$number;}
  if($paging['page']<$paging['pages'])echo '<a href="'.e($link($paging['page']+1)).'" aria-label="Next page">Next →</a>';
  echo '</div>';
 }
 echo '</nav>';
}
function admin_page_links(array $paging):void {
 page_number_links($paging,'admin',['section','search','product_id','status','visibility'],'admin-pagination');
}

function admin_list_return(string $section,array $extra=[]):array {
 $params=['section'=>$section,'list_page'=>max(1,(int)scalar_value($_POST,'list_page','1'))];
 foreach(['search'=>'list_search','status'=>'list_status','visibility'=>'list_visibility'] as $key=>$field){$value=mb_substr(scalar_value($_POST,$field),0,100);if($value!=='')$params[$key]=$value;}
 return array_merge($params,$extra);
}
