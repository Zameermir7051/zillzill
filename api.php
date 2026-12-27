<?php
declare(strict_types=1);
require __DIR__.'/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$act=(string)($_GET['action']??'');
try {
 switch($act){
  case 'quickview':
   $id=max(0,(int)($_GET['id']??0));
   $p=$id>0?product($id):null;
   if(!$p){http_response_code(404);echo json_encode(['ok'=>false,'error'=>'Product not found.']);exit;}
   echo json_encode(['ok'=>true,'product'=>productQuickViewPayload($p)],JSON_UNESCAPED_UNICODE);
   exit;

  case 'pincode':
   $pin=trim((string)($_GET['pin']??''));
   $subtotal=max(0,(int)($_GET['subtotal']??0));
   $res=checkPinDelivery($pin,$subtotal);
   if(empty($res['ok']))http_response_code(400);
   echo json_encode($res,JSON_UNESCAPED_UNICODE);
   exit;

  case 'recent':
   $raw=(string)($_GET['ids']??'');
   $exclude=max(0,(int)($_GET['exclude']??0));
   $ids=$raw!==''?array_map('intval',explode(',',$raw)):null;
   $items=recentlyViewedProducts($exclude,6,$ids);
   $rMap=productRatingsMap(array_column($items,'id'));
   $out=[];
   foreach($items as $x){
    $pid=(int)$x['id'];
    $out[]=[
     'id'=>$pid,
     'name'=>(string)$x['name'],
     'color'=>(string)$x['color'],
     'image'=>(string)$x['image'],
     'price'=>money($x['price_paise']),
     'compare'=>$x['compare_paise']>$x['price_paise']?money($x['compare_paise']):'',
     'stock'=>(int)$x['stock'],
     'url'=>'/?page=product&id='.$pid,
     'rating'=>$rMap[$pid]??null,
    ];
   }
   echo json_encode(['ok'=>true,'items'=>$out],JSON_UNESCAPED_UNICODE);
   exit;

  case 'suggest':
   $q=trim((string)($_GET['q']??''));
   $res=searchAutocomplete($q,6);
   echo json_encode(['ok'=>true]+$res,JSON_UNESCAPED_UNICODE);
   exit;

  default:
   http_response_code(400);
   echo json_encode(['ok'=>false,'error'=>'Unknown action.']);
   exit;
 }
} catch(Throwable $e) {
 http_response_code(500);
 echo json_encode(['ok'=>false,'error'=>'Unable to process request.']);
}
