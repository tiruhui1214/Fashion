<?php
// Shared context links use existing routes; no duplicate product/image storage.
function admin_product_navigation(array $product,string $active,array $returnParams=[]): void {
 $id=(int)$product['id'];
 $details=url('admin',array_merge($returnParams,['section'=>'products','edit'=>$id]));
 $inventory=url('admin',['section'=>'inventory','product_id'=>$id]);
 ?>
 <section class="admin-workspace-context" aria-label="Product workspace">
  <a class="text-link admin-back-link" href="<?=e(url('admin',$returnParams+['section'=>'products']))?>" aria-label="Back to products">← Back</a>
  <p class="admin-workspace-title"><?=e($product['name'])?></p>
  <nav class="admin-workspace-tabs" aria-label="Product management">
   <a href="<?=e($details)?>" <?=$active==='details'?'aria-current="page"':''?>>Details</a>
   <a href="<?=e($inventory)?>" <?=$active==='inventory'?'aria-current="page"':''?>>Colours, images & stock</a>
  </nav>
 </section>
 <?php
}
function admin_website_navigation(string $section): void {
 $tabs=['content'=>'Homepage','catalog'=>'Category banners','signin-image'=>'Sign-in image','settings'=>'Brand & contact'];
 if(!isset($tabs[$section]))return;
 ?>
 <nav class="admin-workspace-tabs admin-website-tabs" aria-label="Website content">
 <?php foreach($tabs as $key=>$label):?><a href="<?=e(url('admin',['section'=>$key]))?>" <?=$section===$key?'aria-current="page"':''?>><?=e($label)?></a><?php endforeach;?>
 </nav>
 <?php
}
