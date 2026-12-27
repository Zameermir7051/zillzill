<?php
declare(strict_types=1);

function ensureStorefrontFeaturesSchema(): void {
 static $done=false;
 if($done)return;
 $done=true;
 global $db;
 try {
  $db->exec("CREATE TABLE IF NOT EXISTS product_images (
   id INT AUTO_INCREMENT PRIMARY KEY,
   product_id INT NOT NULL,
   image_url VARCHAR(255) NOT NULL,
   alt_text VARCHAR(255) NOT NULL DEFAULT '',
   sort_order INT NOT NULL DEFAULT 0,
   INDEX idx_product_images_pid (product_id, sort_order)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $db->exec("CREATE TABLE IF NOT EXISTS product_size_stock (
   product_id INT NOT NULL,
   size VARCHAR(80) NOT NULL,
   stock INT NOT NULL DEFAULT 0,
   PRIMARY KEY (product_id, size)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $db->exec("CREATE TABLE IF NOT EXISTS product_reviews (
   id INT AUTO_INCREMENT PRIMARY KEY,
   product_id INT NOT NULL,
   user_id INT NULL,
   reviewer_name VARCHAR(120) NOT NULL,
   reviewer_email VARCHAR(254) NOT NULL DEFAULT '',
   rating TINYINT NOT NULL,
   title VARCHAR(160) NOT NULL DEFAULT '',
   body TEXT NOT NULL,
   verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   INDEX idx_product_reviews_pid (product_id, id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $db->exec("CREATE TABLE IF NOT EXISTS back_in_stock_alerts (
   id INT AUTO_INCREMENT PRIMARY KEY,
   product_id INT NOT NULL,
   size VARCHAR(80) NOT NULL DEFAULT '',
   email VARCHAR(254) NOT NULL,
   notified_at TIMESTAMP NULL DEFAULT NULL,
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uniq_bis_alert (product_id, size, email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  // Allow guest checkout by making orders.user_id nullable (preserving exact integer type)
  $col=one("SELECT COLUMN_TYPE, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='user_id'");
  if($col&&strtoupper((string)$col['IS_NULLABLE'])==='NO'){
   $type=(string)$col['COLUMN_TYPE'];
   if(preg_match('/^(?:int|bigint|smallint|mediumint)(?:\(\d+\))?(?:\s+unsigned)?$/i',$type)){
    try{$db->exec("ALTER TABLE orders MODIFY COLUMN user_id {$type} NULL");}catch(Throwable $ex){error_log('ZillZill guest orders alter skipped: '.$ex->getMessage());}
   }
  }

  $db->exec("CREATE TABLE IF NOT EXISTS return_requests (
   id INT AUTO_INCREMENT PRIMARY KEY,
   order_id INT NOT NULL,
   order_number VARCHAR(40) NOT NULL,
   item_name VARCHAR(160) NOT NULL DEFAULT '',
   item_size VARCHAR(80) NOT NULL DEFAULT '',
   request_type VARCHAR(20) NOT NULL DEFAULT 'return',
   new_size VARCHAR(80) NOT NULL DEFAULT '',
   reason VARCHAR(160) NOT NULL DEFAULT '',
   notes TEXT NOT NULL,
   email VARCHAR(254) NOT NULL DEFAULT '',
   status VARCHAR(32) NOT NULL DEFAULT 'requested',
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   INDEX idx_return_requests_order (order_id, id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $db->exec("CREATE TABLE IF NOT EXISTS price_drop_alerts (
   id INT AUTO_INCREMENT PRIMARY KEY,
   product_id INT NOT NULL,
   email VARCHAR(254) NOT NULL,
   baseline_paise INT NOT NULL DEFAULT 0,
   notified_at TIMESTAMP NULL DEFAULT NULL,
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uniq_pd_alert (product_id, email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  if(setting('storefront_qa_fixes_v1')!=='1'){
   fixOrphanedSubcategoryProducts();
   setSetting('storefront_qa_fixes_v1','1');
  }

  if(setting('storefront_features_v1')!=='1'){
   seedStorefrontFeaturesDemo();
   setSetting('storefront_features_v1','1');
  }
 } catch(Throwable $e) {
  error_log('ZillZill storefront features schema warning: '.$e->getMessage());
 }
}

function seedStorefrontFeaturesDemo(): void {
 $products=all('SELECT p.*, c.name AS cat_name, pc.name AS parent_name FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id WHERE p.active=1 ORDER BY p.id ASC');
 if(!$products)return;

 // Curated secondary studio gallery pools by category/theme
 $galleryPool=[
  'men_top'=>['/assets/p2.webp','/assets/p3.webp','/assets/p8.webp','/assets/p11.webp'],
  'men_outer'=>['/assets/p8.webp','/assets/p11.webp','/assets/p12.webp','/assets/story.webp'],
  'men_bottom'=>['/assets/p5.webp','/assets/p6.webp','/assets/p13.webp','/assets/p14.webp'],
  'women_top'=>['/assets/p7.webp','/assets/p10.webp','/assets/p9.webp','/assets/story.webp'],
  'women_outer'=>['/assets/p9.webp','/assets/story.webp','/assets/p10.webp','/assets/p7.webp'],
  'women_bottom'=>['/assets/p4.webp','/assets/p9.webp','/assets/story.webp','/assets/p7.webp'],
  'watch'=>['/assets/p15.webp','/assets/watch-women-gold.svg','/assets/p12.webp'],
  'footwear'=>['/assets/footwear-men-loafer.svg','/assets/footwear-men-sneaker.svg','/assets/footwear-women-mule.svg'],
  'acc'=>['/assets/acc-men-leather.svg','/assets/acc-women-sunglasses.svg','/assets/story.webp'],
  'jewellery'=>['/assets/jewellery-pendant.svg','/assets/jewellery-hoops-cuff.svg','/assets/story.webp'],
 ];

 $reviewTemplates=[
  ['name'=>'Aarav Mehta','rating'=>5,'title'=>'Superb fabric & drape','body'=>'The stitching and fabric weight feel far more expensive than the price. Fits true to size right out of the box.','verified'=>1],
  ['name'=>'Meera Nair','rating'=>5,'title'=>'Clean minimalist finish','body'=>'Exactly the understated silhouette I was looking for. Washed once already and it held its shape neatly.','verified'=>1],
  ['name'=>'Rohan Kulkarni','rating'=>4,'title'=>'Great everyday staple','body'=>'Comfortable all day in warm weather and pairs effortlessly with neutrals. Delivery arrived ahead of schedule.','verified'=>1],
  ['name'=>'Ananya Sharma','rating'=>5,'title'=>'Worth every rupee','body'=>'Tailoring around the shoulders is spot on. Easily one of my most reached-for pieces this season.','verified'=>1],
  ['name'=>'Kabir Verma','rating'=>4,'title'=>'Solid quality, neat packaging','body'=>'Nicely finished seams and accurate colour compared to the studio photos. Would order another colourway.','verified'=>0],
  ['name'=>'Zoya Khan','rating'=>5,'title'=>'Effortless fit','body'=>'Soft texture, flattering cut, and zero stiffness. Checked the size chart before ordering and it was accurate.','verified'=>1],
 ];

 foreach($products as $idx=>$p){
  $pid=(int)$p['id'];
  $primary=(string)$p['image'];
  $catStr=strtolower((string)($p['parent_name']??'').' '.(string)($p['cat_name']??'').' '.(string)$p['name']);

  // 1. Seed multi-image gallery if not present
  $existingImgs=(int)scalar('SELECT COUNT(*) FROM product_images WHERE product_id=?',[$pid]);
  if($existingImgs===0){
   $poolKey='men_top';
   if(strpos($catStr,'watch')!==false)$poolKey='watch';
   elseif(strpos($catStr,'footwear')!==false||strpos($catStr,'loafer')!==false||strpos($catStr,'sneaker')!==false||strpos($catStr,'mule')!==false)$poolKey='footwear';
   elseif(strpos($catStr,'jewel')!==false||strpos($catStr,'pendant')!==false||strpos($catStr,'hoop')!==false)$poolKey='jewellery';
   elseif(strpos($catStr,'accessor')!==false||strpos($catStr,'tote')!==false||strpos($catStr,'sunglass')!==false||strpos($catStr,'belt')!==false)$poolKey='acc';
   elseif(strpos($catStr,'women')!==false){
    if(strpos($catStr,'trouser')!==false||strpos($catStr,'bottom')!==false||strpos($catStr,'pant')!==false)$poolKey='women_bottom';
    elseif(strpos($catStr,'blazer')!==false||strpos($catStr,'outer')!==false)$poolKey='women_outer';
    else $poolKey='women_top';
   }else{
    if(strpos($catStr,'trouser')!==false||strpos($catStr,'pant')!==false||strpos($catStr,'cargo')!==false)$poolKey='men_bottom';
    elseif(strpos($catStr,'jacket')!==false||strpos($catStr,'hoodie')!==false||strpos($catStr,'overshirt')!==false||strpos($catStr,'shacket')!==false)$poolKey='men_outer';
    else $poolKey='men_top';
   }
   $candidates=array_values(array_unique(array_merge([$primary],$galleryPool[$poolKey])));
   $angles=['Front studio view','Detail & drape view','Styled look','Texture & finish'];
   foreach(array_slice($candidates,0,4) as $sortIdx=>$imgUrl){
    q('INSERT INTO product_images(product_id,image_url,alt_text,sort_order) VALUES (?,?,?,?)',[$pid,$imgUrl,$p['name'].' — '.($angles[$sortIdx]??'Gallery view'),$sortIdx]);
   }
  }

  // 2. Seed size-specific stock if not present
  ensureProductSizeStockRows($p,true);

  // 3. Seed realistic verified reviews if none exist
  $existingRevs=(int)scalar('SELECT COUNT(*) FROM product_reviews WHERE product_id=?',[$pid]);
  if($existingRevs===0){
   $count=($idx%2===0)?3:2;
   for($r=0;$r<$count;$r++){
    $tpl=$reviewTemplates[($idx+$r)%count($reviewTemplates)];
    q('INSERT INTO product_reviews(product_id,user_id,reviewer_name,reviewer_email,rating,title,body,verified_purchase) VALUES (?,NULL,?,?,?,?,?,?)',[$pid,$tpl['name'],'',$tpl['rating'],$tpl['title'],$tpl['body'],$tpl['verified']]);
   }
  }
 }
}

function ensureProductSizeStockRows(array $p,bool $allowDemoOos=false): void {
 $pid=(int)$p['id'];
 $szList=sizes($p);
 if(!$szList)return;
 $existing=all('SELECT size, stock FROM product_size_stock WHERE product_id=?',[$pid]);
 $existingMap=[];
 foreach($existing as $row)$existingMap[(string)$row['size']]=(int)$row['stock'];
 $missing=[];
 foreach($szList as $sz){if(!array_key_exists($sz,$existingMap))$missing[]=$sz;}
 if(!$missing)return;

 $totalStock=max(0,(int)$p['stock']);
 $n=count($szList);
 if($totalStock===0){
  foreach($missing as $sz)q('INSERT IGNORE INTO product_size_stock(product_id,size,stock) VALUES (?,?,0)',[$pid,$sz]);
  return;
 }

 // Distribute total stock across sizes cleanly
 $weights=[];
 foreach($szList as $i=>$sz){
  if($allowDemoOos&&$n>=4&&$i===$n-1&&($pid%3===0)){
   $weights[$i]=0; // One realistic sold-out size on every 3rd multi-size item to showcase Back-in-Stock alerts
  }elseif($n>=3&&$i===0&&$totalStock>=6){
   $weights[$i]=1; // Low stock on first size
  }else{
   $weights[$i]=3;
  }
 }
 $wSum=array_sum($weights);
 if($wSum<=0){$weights=array_fill(0,$n,1);$wSum=$n;}
 $allocated=0;
 $perSize=[];
 foreach($szList as $i=>$sz){
  $share=$weights[$i]===0?0:max(1,(int)floor($totalStock*$weights[$i]/$wSum));
  $perSize[$sz]=$share;
  $allocated+=$share;
 }
 $rem=$totalStock-$allocated;
 if($rem!==0){
  foreach($szList as $i=>$sz){
   if($weights[$i]>0){$perSize[$sz]=max(0,$perSize[$sz]+$rem);break;}
  }
 }
 foreach($missing as $sz){
  q('INSERT IGNORE INTO product_size_stock(product_id,size,stock) VALUES (?,?,?)',[$pid,$sz,max(0,(int)($perSize[$sz]??1))]);
 }
}

function productImages(array $p): array {
 ensureStorefrontFeaturesSchema();
 $pid=(int)$p['id'];
 $rows=all('SELECT image_url, alt_text FROM product_images WHERE product_id=? ORDER BY sort_order ASC, id ASC',[$pid]);
 $out=[];$seen=[];
 $primary=(string)$p['image'];
 if($primary!==''){$out[]=['url'=>$primary,'alt'=>(string)$p['name']];$seen[$primary]=true;}
 foreach($rows as $r){
  $u=(string)$r['image_url'];
  if($u!==''&&!isset($seen[$u])){$out[]=['url'=>$u,'alt'=>(string)($r['alt_text']?:$p['name'])];$seen[$u]=true;}
 }
 return $out?:[['url'=>'/assets/p8.webp','alt'=>(string)$p['name']]];
}

function productSizeStock(array $p): array {
 ensureStorefrontFeaturesSchema();
 ensureProductSizeStockRows($p,false);
 $pid=(int)$p['id'];
 $szList=sizes($p);
 $rows=all('SELECT size, stock FROM product_size_stock WHERE product_id=?',[$pid]);
 $map=[];
 foreach($rows as $r)$map[(string)$r['size']]=max(0,(int)$r['stock']);
 $out=[];
 foreach($szList as $sz){
  $st=$map[$sz]??max(0,(int)$p['stock']);
  $status=$st<=0?'out':($st<=3?'low':'in');
  $out[$sz]=['size'=>$sz,'stock'=>$st,'status'=>$status];
 }
 return $out;
}

function productSizeAvailable(array $p,string $size): int {
 $map=productSizeStock($p);
 if(!isset($map[$size]))return 0;
 return min((int)$p['stock'],(int)$map[$size]['stock']);
}

function decrementSizeStock(int $productId,string $size,int $qty): void {
 ensureStorefrontFeaturesSchema();
 q('UPDATE product_size_stock SET stock=GREATEST(0,stock-?) WHERE product_id=? AND size=?',[$qty,$productId,$size]);
}

function restoreSizeStock(int $productId,string $size,int $qty): void {
 ensureStorefrontFeaturesSchema();
 q('INSERT INTO product_size_stock(product_id,size,stock) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stock=stock+VALUES(stock)',[$productId,$size,$qty]);
}

function productRatingStats(int $productId): array {
 ensureStorefrontFeaturesSchema();
 $rows=all('SELECT rating, COUNT(*) AS cnt FROM product_reviews WHERE product_id=? GROUP BY rating',[$productId]);
 $dist=[5=>0,4=>0,3=>0,2=>0,1=>0];$total=0;$sum=0;
 foreach($rows as $r){
  $star=max(1,min(5,(int)$r['rating']));
  $c=(int)$r['cnt'];
  $dist[$star]=$c;$total+=$c;$sum+=$star*$c;
 }
 return ['avg'=>$total?round($sum/$total,1):0.0,'count'=>$total,'dist'=>$dist];
}

function productRatingsMap(array $productIds): array {
 ensureStorefrontFeaturesSchema();
 $ids=array_values(array_unique(array_filter(array_map('intval',$productIds))));
 if(!$ids)return [];
 $ph=implode(',',array_fill(0,count($ids),'?'));
 $rows=all("SELECT product_id, ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS cnt FROM product_reviews WHERE product_id IN ({$ph}) GROUP BY product_id",$ids);
 $out=[];
 foreach($rows as $r)$out[(int)$r['product_id']]=['avg'=>(float)$r['avg_rating'],'count'=>(int)$r['cnt']];
 return $out;
}

function productReviews(int $productId,int $limit=30): array {
 ensureStorefrontFeaturesSchema();
 return all('SELECT * FROM product_reviews WHERE product_id=? ORDER BY verified_purchase DESC, id DESC LIMIT '.max(1,min(100,$limit)),[$productId]);
}

function hasVerifiedPurchase(int $productId,?int $uid,string $email): bool {
 if($uid&&$uid>0){
  $hit=one("SELECT o.id FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.user_id=? AND oi.product_id=? AND o.status<>'cancelled' LIMIT 1",[$uid,$productId]);
  if($hit)return true;
 }
 $email=strtolower(trim($email));
 if($email!==''){
  $hit=one("SELECT o.id FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE LOWER(o.email)=? AND oi.product_id=? AND o.status<>'cancelled' LIMIT 1",[$email,$productId]);
  if($hit)return true;
 }
 return false;
}

function renderStars(float $avg,bool $compact=false): string {
 $full=(int)floor($avg);
 $half=($avg-$full)>=0.4?1:0;
 $html='<span class="zz-stars'.($compact?' is-compact':'').'" aria-label="'.e(number_format($avg,1)).' out of 5 stars">';
 for($i=1;$i<=5;$i++){
  $cls=$i<=$full?'is-full':($half&&$i===$full+1?'is-half':'is-empty');
  $html.='<svg class="zz-star '.$cls.'" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9L12 2.5z"/></svg>';
 }
 $html.='</span>';
 return $html;
}

function productSizeChart(array $p,?array $cat=null,?array $parent=null): array {
 $ctx=strtolower((string)($parent['name']??'').' '.(string)($cat['name']??'').' '.(string)$p['name']);
 if(strpos($ctx,'footwear')!==false||strpos($ctx,'loafer')!==false||strpos($ctx,'sneaker')!==false||strpos($ctx,'mule')!==false){
  return [
   'title'=>'Footwear Size Chart',
   'note'=>'Measure from heel to longest toe while standing. If between sizes, size up for relaxed comfort.',
   'headers'=>['Size','UK','EU','Foot Length'],
   'rows_in'=>[
    ['UK 6','6','40','9.6 in'],
    ['UK 7','7','41','9.9 in'],
    ['UK 8','8','42','10.2 in'],
    ['UK 9','9','43','10.6 in'],
    ['UK 10','10','44','10.9 in'],
    ['UK 11','11','45','11.2 in'],
   ],
   'rows_cm'=>[
    ['UK 6','6','40','24.4 cm'],
    ['UK 7','7','41','25.2 cm'],
    ['UK 8','8','42','26.0 cm'],
    ['UK 9','9','43','26.8 cm'],
    ['UK 10','10','44','27.7 cm'],
    ['UK 11','11','45','28.5 cm'],
   ],
  ];
 }
 if(strpos($ctx,'watch')!==false||strpos($ctx,'jewel')!==false||strpos($ctx,'accessor')!==false){
  return [
   'title'=>'Sizing & Fit Guide',
   'note'=>'One-size adjustable designs crafted for everyday comfort. Wrist and strap measurements listed below.',
   'headers'=>['Fit','Wrist / Strap','Dial / Width','Adjustment'],
   'rows_in'=>[
    ['Standard / One Size','6.0 – 8.2 in','1.5 – 1.6 in','Micro-buckle / Clasp'],
   ],
   'rows_cm'=>[
    ['Standard / One Size','15.2 – 20.8 cm','3.8 – 4.1 cm','Micro-buckle / Clasp'],
   ],
  ];
 }
 if(strpos($ctx,'trouser')!==false||strpos($ctx,'pant')!==false||strpos($ctx,'bottom')!==false||strpos($ctx,'cargo')!==false){
  return [
   'title'=>'Trousers & Bottoms Size Chart',
   'note'=>'Garment measurements taken flat. Choose your regular waist size for a tailored drape.',
   'headers'=>['Size','Waist','Hip','Inseam','Outseam'],
   'rows_in'=>[
    ['XS / 28','28.0','36.5','29.5','39.5'],
    ['S / 30','30.0','38.5','30.0','40.2'],
    ['M / 32','32.0','40.5','30.5','41.0'],
    ['L / 34','34.0','42.5','31.0','41.8'],
    ['XL / 36','36.0','44.5','31.5','42.5'],
   ],
   'rows_cm'=>[
    ['XS / 28','71.1','92.7','74.9','100.3'],
    ['S / 30','76.2','97.8','76.2','102.1'],
    ['M / 32','81.3','102.9','77.5','104.1'],
    ['L / 34','86.4','108.0','78.7','106.2'],
    ['XL / 36','91.4','113.0','80.0','108.0'],
   ],
  ];
 }
 if(strpos($ctx,'women')!==false){
  return [
   'title'=>'Women’s Apparel Size Chart',
   'note'=>'Relaxed modern tailoring. Measure across the fullest part of the bust and natural waist.',
   'headers'=>['Size','Bust','Waist','Shoulder','Length'],
   'rows_in'=>[
    ['XS','32.5','26.0','14.5','24.0'],
    ['S','34.5','28.0','15.0','24.8'],
    ['M','36.5','30.0','15.5','25.5'],
    ['L','39.0','32.5','16.2','26.3'],
    ['XL','41.5','35.0','17.0','27.0'],
   ],
   'rows_cm'=>[
    ['XS','82.6','66.0','36.8','61.0'],
    ['S','87.6','71.1','38.1','63.0'],
    ['M','92.7','76.2','39.4','64.8'],
    ['L','99.1','82.6','41.1','66.8'],
    ['XL','105.4','88.9','43.2','68.6'],
   ],
  ];
 }
 return [
  'title'=>'Men’s Apparel Size Chart',
  'note'=>'Measured flat across the garment. For an oversized streetwear drape, consider sizing up by one.',
  'headers'=>['Size','Chest','Shoulder','Length','Sleeve'],
  'rows_in'=>[
   ['S','39.0','17.5','27.0','8.5 / 24.5'],
   ['M','41.0','18.2','28.0','9.0 / 25.2'],
   ['L','43.0','19.0','29.0','9.4 / 26.0'],
   ['XL','45.5','19.8','30.0','9.8 / 26.8'],
   ['XXL','48.0','20.6','31.0','10.2 / 27.5'],
  ],
  'rows_cm'=>[
   ['S','99.1','44.5','68.6','21.6 / 62.2'],
   ['M','104.1','46.2','71.1','22.9 / 64.0'],
   ['L','109.2','48.3','73.7','23.9 / 66.0'],
   ['XL','115.6','50.3','76.2','24.9 / 68.1'],
   ['XXL','121.9','52.3','78.7','25.9 / 69.9'],
  ],
 ];
}

function checkPinDelivery(string $pin,int $subtotalPaise=0): array {
 $pin=trim($pin);
 if(!preg_match('/^[1-9][0-9]{5}$/',$pin)){
  return ['ok'=>false,'error'=>'Please enter a valid 6-digit Indian PIN code (e.g., 110001 or 400001).'];
 }
 $p2=(int)substr($pin,0,2);
 $metros=[
  11=>'Delhi NCR',12=>'Haryana / NCR',20=>'Noida / UP NCR',
  40=>'Mumbai / Navi Mumbai',41=>'Pune / Maharashtra',
  50=>'Hyderabad / Telangana',56=>'Bengaluru / Karnataka',
  60=>'Chennai / Tamil Nadu',70=>'Kolkata / West Bengal',
  38=>'Ahmedabad / Gujarat',30=>'Jaipur / Rajasthan',
 ];
 $regionMap=[
  1=>'North India',2=>'Uttar Pradesh / Uttarakhand',3=>'West India',
  4=>'Maharashtra / Central India',5=>'South India',6=>'Tamil Nadu / Kerala',
  7=>'East & North-East India',8=>'Bihar / Jharkhand',9=>'Army Postal Service',
 ];
 $isMetro=isset($metros[$p2]);
 $isRemote=($p2===19||$p2===79||$p2===74||$p2>=90);
 $zoneLabel=$metros[$p2]??($p2===19?'Jammu & Kashmir / Ladakh':($regionMap[(int)$pin[0]]??'India'));

 $minDays=$isMetro?2:($isRemote?5:3);
 $maxDays=$isMetro?4:($isRemote?7:5);
 $tz=new DateTimeZone('Asia/Kolkata');
 $now=new DateTimeImmutable('now',$tz);
 $fromDate=$now->modify('+'.$minDays.' days')->format('D, j M');
 $toDate=$now->modify('+'.$maxDays.' days')->format('D, j M');

 $shippingPaise=(int)setting('shipping_paise','0');
 $shippingText=$shippingPaise>0?money($shippingPaise).' flat shipping':'Free shipping across India';

 return [
  'ok'=>true,
  'pin'=>$pin,
  'zone'=>$zoneLabel,
  'serviceable'=>true,
  'eta'=>$fromDate.' – '.$toDate,
  'speed'=>$isMetro?'Express Metro Delivery':'Standard Pan-India Delivery',
  'cod'=>true,
  'cod_text'=>'Cash on Delivery available',
  'shipping'=>$shippingText,
  'returns'=>'Easy 7-day returns & exchanges',
 ];
}

function relatedProducts(array $p,int $limit=4): array {
 $pid=(int)$p['id'];
 $catId=(int)$p['category_id'];
 $cat=findCategoryById($catId);
 $parentId=$cat&&!empty($cat['parent_id'])?(int)$cat['parent_id']:0;

 $items=all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id<>? AND p.category_id=? ORDER BY p.id DESC LIMIT '.$limit,[$pid,$catId]);
 $seen=[$pid=>true];
 foreach($items as $it)$seen[(int)$it['id']]=true;

 if(count($items)<$limit&&$parentId>0){
  $treeIds=categoryTreeIds($parentId);
  if($treeIds){
   $ph=implode(',',array_fill(0,count($treeIds),'?'));
   $need=$limit-count($items);
   $more=all("SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id<>? AND p.category_id IN ({$ph}) ORDER BY p.id DESC LIMIT ".($need+6),array_merge([$pid],$treeIds));
   foreach($more as $m){
    if(!isset($seen[(int)$m['id']])){$items[]=$m;$seen[(int)$m['id']]=true;if(count($items)>=$limit)break;}
   }
  }
 }
 if(count($items)<$limit){
  $need=$limit-count($items);
  $more=all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id<>? ORDER BY p.id DESC LIMIT '.($need+6),[$pid]);
  foreach($more as $m){
   if(!isset($seen[(int)$m['id']])){$items[]=$m;$seen[(int)$m['id']]=true;if(count($items)>=$limit)break;}
  }
 }
 return array_slice($items,0,$limit);
}

function completeTheLookProducts(array $p,int $limit=3): array {
 $pid=(int)$p['id'];
 $cat=findCategoryById((int)$p['category_id']);
 $parent=$cat&&!empty($cat['parent_id'])?findCategoryById((int)$cat['parent_id']):null;
 $catSlug=strtolower((string)($cat['slug']??''));
 $parentSlug=strtolower((string)($parent['slug']??$catSlug));

 $isWomen=(strpos($catSlug,'women')!==false||$parentSlug==='women');
 $isBottom=(strpos($catSlug,'trouser')!==false||strpos($catSlug,'pant')!==false||strpos($catSlug,'bottom')!==false);
 $isOuter=(strpos($catSlug,'jacket')!==false||strpos($catSlug,'blazer')!==false||strpos($catSlug,'overshirt')!==false);
 $isAcc=(in_array($parentSlug,['watches','footwear','accessories','jewellery'],true));

 $targetSlugs=[];
 if($isAcc){
  $targetSlugs=$isWomen?['women-blazers-outerwear','women-tops-tees','women-trousers-bottoms']:['men-shirts','men-trousers','men-jackets-hoodies'];
 }elseif($isWomen){
  if($isBottom)$targetSlugs=['women-tops-tees','women-blazers-outerwear','jewellery','footwear-women','watches-women'];
  elseif($isOuter)$targetSlugs=['women-tops-tees','women-trousers-bottoms','jewellery','footwear-women'];
  else $targetSlugs=['women-trousers-bottoms','women-blazers-outerwear','jewellery','watches-women','footwear-women'];
 }else{
  if($isBottom)$targetSlugs=['men-shirts','men-jackets-hoodies','footwear-men','watches-men'];
  elseif($isOuter)$targetSlugs=['men-t-shirts','men-trousers','footwear-men','watches-men'];
  else $targetSlugs=['men-trousers','men-jackets-hoodies','footwear-men','watches-men','accessories-men'];
 }

 $picks=[];$seen=[$pid=>true];
 foreach($targetSlugs as $slug){
  if(count($picks)>=$limit)break;
  $tCat=findCategoryBySlug($slug);
  if(!$tCat)continue;
  $ids=categoryTreeIds((int)$tCat['id']);
  if(!$ids)continue;
  $ph=implode(',',array_fill(0,count($ids),'?'));
  $row=one("SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.stock>0 AND p.id<>? AND p.category_id IN ({$ph}) ORDER BY p.id DESC LIMIT 1",array_merge([$pid],$ids));
  if($row&&!isset($seen[(int)$row['id']])){$picks[]=$row;$seen[(int)$row['id']]=true;}
 }

 // Fallback fill from different categories if needed
 if(count($picks)<$limit){
  $more=all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.stock>0 AND p.id<>? AND p.category_id<>? ORDER BY p.id DESC LIMIT 12',[$pid,(int)$p['category_id']]);
  foreach($more as $m){
   if(!isset($seen[(int)$m['id']])){$picks[]=$m;$seen[(int)$m['id']]=true;if(count($picks)>=$limit)break;}
  }
 }
 return array_slice($picks,0,$limit);
}

function recordRecentlyViewed(int $productId): void {
 if($productId<=0)return;
 $list=is_array($_SESSION['recent_products']??null)?$_SESSION['recent_products']:[];
 $list=array_values(array_filter(array_map('intval',$list),static fn(int $id)=>$id>0&&$id!==$productId));
 array_unshift($list,$productId);
 $_SESSION['recent_products']=array_slice($list,0,10);
}

function recentlyViewedProducts(int $excludeId=0,int $limit=6,?array $overrideIds=null): array {
 $ids=$overrideIds!==null?$overrideIds:(is_array($_SESSION['recent_products']??null)?$_SESSION['recent_products']:[]);
 $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn(int $id)=>$id>0&&$id!==$excludeId)));
 $ids=array_slice($ids,0,$limit);
 if(!$ids)return [];
 $ph=implode(',',array_fill(0,count($ids),'?'));
 $rows=all("SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id IN ({$ph})",$ids);
 $byId=[];foreach($rows as $r)$byId[(int)$r['id']]=$r;
 $ordered=[];foreach($ids as $id)if(isset($byId[$id]))$ordered[]=$byId[$id];
 return $ordered;
}

function saveBackInStockAlert(int $productId,string $size,string $email): void {
 ensureStorefrontFeaturesSchema();
 q('INSERT IGNORE INTO back_in_stock_alerts(product_id,size,email) VALUES (?,?,?)',[$productId,$size,strtolower(trim($email))]);
}

function rememberGuestOrder(string $orderNumber,string $email): void {
 if(!isset($_SESSION['guest_orders'])||!is_array($_SESSION['guest_orders']))$_SESSION['guest_orders']=[];
 $_SESSION['guest_orders'][$orderNumber]=strtolower(trim($email));
}

function canViewGuestOrder(array $o,?array $u): bool {
 if($u&&(int)$o['user_id']===(int)$u['id'])return true;
 if($u&&strtolower((string)$o['email'])===strtolower((string)$u['email']))return true;
 $sessEmail=$_SESSION['guest_orders'][$o['order_number']]??null;
 if(is_string($sessEmail)&&strtolower($sessEmail)===strtolower((string)$o['email']))return true;
 return false;
}

function productQuickViewPayload(array $p): array {
 $imgs=productImages($p);
 $szStock=array_values(productSizeStock($p));
 $stats=productRatingStats((int)$p['id']);
 $discount=($p['compare_paise']>$p['price_paise'])?(int)round((($p['compare_paise']-$p['price_paise'])/$p['compare_paise'])*100):0;
 return [
  'id'=>(int)$p['id'],
  'name'=>(string)$p['name'],
  'sku'=>(string)$p['sku'],
  'color'=>(string)$p['color'],
  'description'=>(string)$p['description'],
  'price'=>money($p['price_paise']),
  'compare'=>$p['compare_paise']>$p['price_paise']?money($p['compare_paise']):'',
  'discount'=>$discount,
  'stock'=>(int)$p['stock'],
  'url'=>'/?page=product&id='.(int)$p['id'],
  'images'=>$imgs,
  'sizes'=>$szStock,
  'rating'=>$stats,
 ];
}

function fixOrphanedSubcategoryProducts(): void {
 try {
  $parents=all("SELECT id,name FROM categories WHERE parent_id IS NULL AND active=1");
  foreach($parents as $par){
   $subs=all("SELECT id,name FROM categories WHERE parent_id=? AND active=1",[(int)$par['id']]);
   if(!$subs)continue;
   $menSub=null;$womenSub=null;
   foreach($subs as $sc){
    $sn=strtolower(trim((string)$sc['name']));
    if($sn==='men')$menSub=(int)$sc['id'];
    elseif($sn==='women')$womenSub=(int)$sc['id'];
   }
   if(!$menSub||!$womenSub)continue;
   $orphans=all("SELECT id,name,description,sku FROM products WHERE category_id=?",[(int)$par['id']]);
   foreach($orphans as $op){
    $hay=strtolower((string)$op['name'].' '.(string)$op['description'].' '.(string)$op['sku']);
    $isWomen=(bool)preg_match('/\b(women|woman|womens|ladies|lady|her|female|rose\s*gold|pearl|tote|clutch|satchel|mini\s*bag|scarf|earring|pendant|bracelet|bangle|heel|ballet|mule|floral)\b/i',$hay);
    $isMen=(bool)preg_match('/\b(men|man|mens|him|male|gentleman|chronograph|diver|bifold|wallet|oxford|derby|brogue|loafer)\b/i',$hay);
    $targetId=($isWomen&&!$isMen)?$womenSub:$menSub;
    q("UPDATE products SET category_id=? WHERE id=?",[$targetId,(int)$op['id']]);
   }
  }
 } catch(Throwable $ex) {
  error_log('ZillZill fixOrphanedSubcategoryProducts: '.$ex->getMessage());
 }
}

function suggestSearchQuery(string $query): ?string {
 $q=strtolower(trim($query));
 if($q===''||strlen($q)<3)return null;
 static $vocab=null;
 if($vocab===null){
  $vocab=[
   'sneaker','sneakers','shoe','shoes','footwear','loafer','loafers','boot','boots','sandal','sandals','heel','heels','slides',
   't-shirt','t-shirts','tshirt','tshirts','shirt','shirts','overshirt','overshirts','jacket','jackets','hoodie','hoodies',
   'pant','pants','trouser','trousers','chino','chinos','cargo','denim','jeans','blazer','blazers','outerwear',
   'top','tops','tee','tees','knitwear','sweater','sweaters','cardigan','bottom','bottoms',
   'watches','watch','chronograph','accessory','accessories','belt','belts','wallet','wallets','bag','bags','tote',
   'jewellery','jewelry','necklace','pendant','earring','earrings','ring','bracelet',
   'men','women','black','white','olive','beige','camel','charcoal','navy','tan','brown','cotton','linen','leather','suede'
  ];
  try {
   foreach(all("SELECT name FROM categories WHERE active=1") as $c){
    foreach(preg_split('/[^a-z0-9-]+/i',strtolower((string)$c['name']))?:[] as $w){
     if(strlen($w)>=3)$vocab[]=$w;
    }
   }
   foreach(all("SELECT name,color FROM products WHERE active=1") as $p){
    foreach(preg_split('/[^a-z0-9-]+/i',strtolower((string)$p['name'].' '.(string)$p['color']))?:[] as $w){
     if(strlen($w)>=3)$vocab[]=$w;
    }
   }
  } catch(Throwable $ex){}
  $vocab=array_values(array_unique($vocab));
 }
 $tokens=preg_split('/\s+/',$q)?:[];
 $changed=false;
 $out=[];
 foreach($tokens as $tok){
  $clean=preg_replace('/[^a-z0-9-]/','',$tok)??'';
  static $stopWords=['for','and','the','with','from','under','over','above','below','new','all','best','cheap','sale','buy','shop','online','mens','womens','man','woman','boy','boys','girl','girls','unisex'];
  if(strlen($clean)<3||in_array($clean,$stopWords,true)||in_array($clean,$vocab,true)){$out[]=$tok;continue;}
  $bestWord=null;$bestDist=99;
  $maxDist=strlen($clean)<=5?1:2;
  foreach($vocab as $w){
   if(abs(strlen($w)-strlen($clean))>$maxDist)continue;
   $d=levenshtein($clean,$w);
   if($d>0&&$d<=$maxDist&&$d<$bestDist){
    $bestDist=$d;$bestWord=$w;
   }
  }
  if($bestWord!==null){$out[]=$bestWord;$changed=true;}
  else{$out[]=$tok;}
 }
 if(!$changed)return null;
 $suggested=implode(' ',$out);
 return strtolower($suggested)!==$q?$suggested:null;
}

function searchAutocomplete(string $q,int $limit=6): array {
 $q=substr(trim($q),0,80);
 if(strlen($q)<2)return ['items'=>[],'categories'=>[],'suggestion'=>null];
 $suggestion=suggestSearchQuery($q);
 $like='%'.$q.'%';
 $cats=all("SELECT c.id,c.name,c.slug,pc.name AS parent_name FROM categories c LEFT JOIN categories pc ON pc.id=c.parent_id WHERE c.active=1 AND (c.name LIKE ? OR pc.name LIKE ?) ORDER BY c.parent_id IS NOT NULL, c.name ASC LIMIT 4",[$like,$like]);
 $catOut=[];
 foreach($cats as $c){
  $catOut[]=[
   'label'=>!empty($c['parent_name'])?$c['parent_name'].' · '.$c['name']:$c['name'],
   'url'=>'/?page=category&slug='.rawurlencode((string)$c['slug']),
  ];
 }
 $prods=all("SELECT p.id,p.name,p.color,p.image,p.price_paise,p.stock FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND (p.name LIKE ? OR p.color LIKE ? OR p.description LIKE ? OR c.name LIKE ?) ORDER BY p.stock DESC, p.id DESC LIMIT ".$limit,[$like,$like,$like,$like]);
 if(!$prods&&$suggestion){
  $sLike='%'.$suggestion.'%';
  $prods=all("SELECT p.id,p.name,p.color,p.image,p.price_paise,p.stock FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND (p.name LIKE ? OR p.color LIKE ? OR p.description LIKE ? OR c.name LIKE ?) ORDER BY p.stock DESC, p.id DESC LIMIT ".$limit,[$sLike,$sLike,$sLike,$sLike]);
 }
 $items=[];
 foreach($prods as $p){
  $items[]=[
   'id'=>(int)$p['id'],
   'name'=>(string)$p['name'],
   'color'=>(string)$p['color'],
   'image'=>(string)$p['image'],
   'price'=>money((int)$p['price_paise']),
   'stock'=>(int)$p['stock'],
   'url'=>'/?page=product&id='.(int)$p['id'],
  ];
 }
 return ['items'=>$items,'categories'=>$catOut,'suggestion'=>$suggestion];
}

function orderReturnRequests(int $orderId): array {
 ensureStorefrontFeaturesSchema();
 return all('SELECT * FROM return_requests WHERE order_id=? ORDER BY id DESC',[$orderId]);
}

function saveReturnRequest(int $orderId,string $orderNumber,string $itemName,string $itemSize,string $type,string $newSize,string $reason,string $notes,string $email): void {
 ensureStorefrontFeaturesSchema();
 q('INSERT INTO return_requests(order_id,order_number,item_name,item_size,request_type,new_size,reason,notes,email,status) VALUES (?,?,?,?,?,?,?,?,?,?)',
  [$orderId,$orderNumber,$itemName,$itemSize,$type,$newSize,$reason,$notes,$email,'requested']);
}

function savePriceDropAlert(int $productId,string $email,int $baselinePaise): void {
 ensureStorefrontFeaturesSchema();
 q('INSERT INTO price_drop_alerts(product_id,email,baseline_paise,notified_at) VALUES (?,?,?,NULL) ON DUPLICATE KEY UPDATE baseline_paise=VALUES(baseline_paise), notified_at=NULL',
  [$productId,$email,$baselinePaise]);
}

function courierTrackingInfo(?string $tracking,string $status): array {
 $t=trim((string)$tracking);
 if($t!==''){
  $isUrl=(bool)preg_match('#^https?://#i',$t);
  return [
   'has_tracking'=>true,
   'text'=>$t,
   'url'=>$isUrl?$t:('https://www.17track.net/en#nums='.rawurlencode($t)),
   'is_direct_url'=>$isUrl,
   'pending'=>false,
  ];
 }
 if($status==='shipped'){
  return [
   'has_tracking'=>false,
   'text'=>'Tracking details pending from courier — your tracking number will appear here once scanned.',
   'url'=>'',
   'is_direct_url'=>false,
   'pending'=>true,
  ];
 }
 return ['has_tracking'=>false,'text'=>'','url'=>'','is_direct_url'=>false,'pending'=>false];
}

function userLoyaltySummary(array $u): array {
 $uid=(int)$u['id'];
 $spentPaise=(int)scalar("SELECT COALESCE(SUM(total_paise),0) FROM orders WHERE user_id=? AND status='delivered'",[$uid]);
 $ordersCount=(int)scalar("SELECT COUNT(*) FROM orders WHERE user_id=? AND status='delivered'",[$uid]);
 $points=(int)floor($spentPaise/10000);
 $tier=$points>=250?'Gold Member':($points>=75?'Silver Member':'Classic Member');
 $refCode='ZZ'.strtoupper(substr(hash('sha256','zillzill-ref-'.$uid),0,6));
 return ['points'=>$points,'spent_paise'=>$spentPaise,'orders'=>$ordersCount,'tier'=>$tier,'ref_code'=>$refCode];
}
