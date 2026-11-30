<?php
declare(strict_types=1);
function cart_drawer_payload(int $uid,bool $recommend=false): array {
    $pendingPayment=stripe_pending_order($uid);
    $allRows=cart_rows($uid);
    $rows=array_values(array_filter($allRows,fn($r)=>(bool)$r['is_selected']));
    $quote=checkout_quote($rows);
    $unavailable=(bool)array_filter($rows,fn($r)=>!$r['active']||(int)$r['quantity']>(int)$r['stock']);
    ob_start();
    try { require __DIR__.'/cart-drawer-content.php'; $html=ob_get_contents(); }
    finally { ob_end_clean(); }
    $payload=['ok'=>true,'count'=>array_sum(array_map('intval',array_column($allRows,'quantity'))),'html'=>$html];
    if($recommend&&$rows&&!$pendingPayment){
        require_once __DIR__.'/recommendations.php';
        ob_start();
        try { render_recommendations(cart_recommendation_result($rows)); $payload['recommendations_html']=ob_get_contents(); }
        finally { ob_end_clean(); }
    }
    return $payload;
}
