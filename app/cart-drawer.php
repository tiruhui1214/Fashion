<?php
declare(strict_types=1);
require_once __DIR__.'/cart-service.php';
function cart_drawer_payload(int $uid,bool $recommend=false): array {
    $pendingPayment=stripe_pending_order($uid);
    $allRows=cart_rows($uid);
    $rows=array_values(array_filter($allRows,fn($r)=>(bool)$r['is_selected']));
    $quote=checkout_quote($rows);
    $unavailable=(bool)array_filter($rows,fn($r)=>!$r['active']||(int)$r['quantity']>(int)$r['stock']);
    $variantOptions=$pendingPayment?[]:cart_variant_options($allRows);
    $selectionKey=hash('sha256',json_encode(array_map(fn($r)=>[(int)$r['id'],(int)$r['variant_id'],(int)$r['quantity']],$rows)));
    ob_start();
    try { require __DIR__.'/cart-drawer-content.php'; $html=ob_get_contents(); }
    finally { ob_end_clean(); }
    $payload=['ok'=>true,'count'=>array_sum(array_map('intval',array_column($allRows,'quantity'))),'html'=>$html,'selection_key'=>$selectionKey,'refine_recommendations'=>false];
    if($rows&&!$pendingPayment){
        require_once __DIR__.'/recommendations.php';
        $config=ai_settings();$payload['refine_recommendations']=!empty($config['enabled'])&&!empty($config['cart_ai_enabled'])&&!empty($config['api_key'])&&!empty($config['model']);
        if (!$recommend) return $payload;
        ob_start();
        try { render_recommendations($recommend?cart_recommendation_result($rows):recommendations([], '', [], $rows),true,true); $payload['recommendations_html']=ob_get_contents(); }
        finally { ob_end_clean(); }
    }
    return $payload;
}
