<?php
require __DIR__.'/../inc/bootstrap.php';
require __DIR__.'/../inc/view.php';
require __DIR__.'/../inc/admin-actions.php';
$u=meAdmin();
if(!$u||$u['role']!=='admin'){
 if($_SERVER['REQUEST_METHOD']==='POST'){
  try{guard();$a=authenticate();if($a['role']!=='admin')throw new RuntimeException('Invalid administrator credentials.');loginAdmin($a);redir('/admin/index.php');}catch(Throwable $err){flash(safeError($err),'error');redir('/admin/index.php');}
 }
 head('Administrator sign in',true);?><main class="wrap section"><div class="auth"><h1>Administrator sign in</h1><?php showFlash();?><form class="formbox" method="post"><?php action('admin_login');field('email','Email','','email',true,254);field('password','Password','','password',true,72);?><button class="btn">Sign in</button></form><a class="textlink" href="/">Go to storefront</a></div></main><?php foot(true);exit;
}
if($_SERVER['REQUEST_METHOD']==='POST')adminAction($u);
ensureCatalogSchema();
ensureStorefrontFeaturesSchema();
$page=(string)($_GET['page']??'dashboard');
$nav=[
 'dashboard'=>'Overview',
 'orders'=>'Orders',
 'returns'=>'Returns & exchanges',
 'products'=>'Products',
 'categories'=>'Categories',
 'reviews'=>'Reviews',
 'alerts'=>'Stock & price alerts',
 'users'=>'Customers',
 'notifications'=>'Notifications',
 'messages'=>'Support tickets',
 'subscribers'=>'Subscribers',
 'mail'=>'Email delivery',
 'settings'=>'Settings',
];
$selected=['product'=>'products','order'=>'orders','invoice'=>'orders','user'=>'users','ticket'=>'messages'][$page]??$page;
function adminUrl(string $page): string{return '/admin/index.php?page='.$page;}
function adminPagination(string $page,int $pg,bool $more,string $search='',string $extra=''): void{?><div class="pager"><?php $base=adminUrl($page).'&q='.rawurlencode($search).$extra;if($pg>1):?><a class="btn light" href="<?=e($base.'&pg='.($pg-1))?>">Previous</a><?php endif;if($more):?><a class="btn light" href="<?=e($base.'&pg='.($pg+1))?>">Next</a><?php endif;?></div><?php }
function adminSearch(string $page,string $s,string $placeholder=''): void{?><form method="get" class="filterbar"><input type="hidden" name="page" value="<?=e($page)?>"><label>Search<input name="q" value="<?=e($s)?>" maxlength="100" <?=$placeholder!==''?'placeholder="'.e($placeholder).'"':''?>></label><button class="btn">Search</button></form><?php }
$pg=max(1,min(1000,(int)($_GET['pg']??1)));$offset=($pg-1)*30;$s=substr(trim((string)($_GET['q']??'')),0,100);$like='%'.$s.'%';
$openTickets=supportOpenCount();
$pendingReturns=(int)scalar("SELECT COUNT(*) FROM return_requests WHERE status='requested'");
$pendingAlerts=(int)scalar('SELECT COUNT(*) FROM back_in_stock_alerts WHERE notified_at IS NULL')+(int)scalar('SELECT COUNT(*) FROM price_drop_alerts WHERE notified_at IS NULL');
$unreadAdmin=unread((int)$u['id']);
head($nav[$selected]??'Management',true);
?><div class="admin-layout"><aside class="admin-nav"><nav aria-label="Management"><?php foreach($nav as $key=>$label):?><a class="<?=$selected===$key?'selected':''?>" href="<?=adminUrl($key)?>"><?=e($label)?><?php if($key==='notifications'&&$unreadAdmin):?><span class="live-badge"><?=$unreadAdmin?></span><?php elseif($key==='messages'&&$openTickets):?><span class="live-badge"><?=$openTickets?></span><?php elseif($key==='returns'&&$pendingReturns):?><span class="live-badge"><?=$pendingReturns?></span><?php elseif($key==='alerts'&&$pendingAlerts):?><span class="live-badge"><?=$pendingAlerts?></span><?php endif;?></a><?php endforeach;?></nav></aside><main class="admin-main" id="main"><?php showFlash();switch($page):
case 'dashboard':
 $count=(int)scalar("SELECT COUNT(*) FROM orders WHERE status='pending'");
 $revenue=(int)scalar("SELECT COALESCE(SUM(total_paise),0) FROM orders WHERE payment_status='paid' AND status='delivered'");
 $activeProds=(int)scalar('SELECT COUNT(*) FROM products WHERE active=1');
 $oosProds=(int)scalar('SELECT COUNT(*) FROM products WHERE active=1 AND stock<=0');
 $reviewCount=(int)scalar('SELECT COUNT(*) FROM product_reviews');
 $avgRatingRow=one('SELECT ROUND(AVG(rating),1) AS avg_r FROM product_reviews');
 $avgRating=$avgRatingRow&&$avgRatingRow['avg_r']!==null?number_format((float)$avgRatingRow['avg_r'],1).' ★':'—';
 ?>
 <h1>Overview</h1>
 <p>Welcome, <?=e($u['name'])?>. Store is <?=setting('store_open')==='1'?'accepting orders':'closed to orders'?>.</p>
 <div class="stats">
  <a href="<?=adminUrl('orders')?>"><span>Pending orders</span><strong><?=$count?></strong></a>
  <a href="<?=adminUrl('returns')?>"><span>Pending returns</span><strong><?=$pendingReturns?></strong></a>
  <a href="<?=adminUrl('messages')?>"><span>Open tickets</span><strong><?=$openTickets?></strong></a>
  <a href="<?=adminUrl('alerts')?>"><span>Pending alerts</span><strong><?=$pendingAlerts?></strong></a>
  <a href="<?=adminUrl('products')?>"><span>Active products<?=$oosProds?' ('.$oosProds.' sold out)':''?></span><strong><?=$activeProds?></strong></a>
  <a href="<?=adminUrl('reviews')?>"><span>Reviews (<?=e($avgRating)?>)</span><strong><?=$reviewCount?></strong></a>
  <a href="<?=adminUrl('orders')?>"><span>Paid delivered sales</span><strong><?=money($revenue)?></strong></a>
 </div>
 <h2>Recent orders</h2>
 <?php $os=all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');if(!$os):?><div class="empty">No orders yet. Verify your catalogue and open the store in Settings.</div><?php endif;foreach($os as $o):?><article class="notice-item"><div><strong><?=e($o['order_number'])?></strong> <?php if(empty($o['user_id'])):?><span class="admin-pill">Guest</span><?php endif;?><p><?=e($o['customer_name'])?> · <?=e(stateLabel($o['status']))?></p></div><div><strong><?=money($o['total_paise'])?></strong> <a class="textlink" href="<?=adminUrl('order')?>&id=<?=$o['id']?>">View</a></div></article><?php endforeach;break;

case 'products':
 ?><div class="section-head"><h1>Products</h1><a class="btn" href="<?=adminUrl('product')?>&id=0">Add product</a></div><?php adminSearch($page,$s,'Product name or SKU');$rows=all('SELECT p.*,c.name category,pc.name parent_category,(SELECT COUNT(*) FROM product_images pi WHERE pi.product_id=p.id) img_count,(SELECT COUNT(*) FROM product_size_stock ps WHERE ps.product_id=p.id AND ps.stock<=0) oos_sizes FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id WHERE p.name LIKE ? OR p.sku LIKE ? ORDER BY p.id DESC LIMIT 31 OFFSET '.$offset,[$like,$like]);$more=count($rows)>30;?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Rating</th><th>Listing</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $p):$catLabel=$p['parent_category']?$p['parent_category'].' — '.$p['category']:$p['category'];$rt=productCardRating((int)$p['id']);?><tr><td><div class="table-product"><img src="<?=e($p['image'])?>" alt=""><div><strong><?=e($p['name'])?></strong><small><?=e($p['sku'])?> · <?=(int)$p['img_count']?> photo<?=(int)$p['img_count']===1?'':'s'?></small></div></div></td><td><?=e($catLabel)?></td><td><?=money($p['price_paise'])?><?php if((int)$p['compare_paise']>(int)$p['price_paise']):?><small><del><?=money($p['compare_paise'])?></del></small><?php endif;?></td><td><strong><?=$p['stock']?></strong><?php if((int)$p['oos_sizes']>0):?><small class="danger"><?=(int)$p['oos_sizes']?> size<?=(int)$p['oos_sizes']===1?'':'s'?> sold out</small><?php endif;?></td><td><?=$rt&&$rt['count']>0?e(number_format($rt['avg'],1)).' ★ ('.$rt['count'].')':'—'?></td><td><?=$p['active']?'Published':'Hidden'?></td><td><a class="textlink" href="<?=adminUrl('product')?>&id=<?=$p['id']?>">Edit</a><form method="post"><?php action('product_remove')?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="linkbutton danger" data-confirm="Remove this product?">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;

case 'product':
 $id=(int)($_GET['id']??0);$p=$id?one('SELECT * FROM products WHERE id=?',[$id]):null;if($id&&!$p){echo '<h1>Product not found</h1>';break;}
 $allCatsProd=allCategoriesHierarchical(false);
 $defaultCatId=(int)($p['category_id']??($allCatsProd[0]['id']??0));
 $skuByCat=[];
 foreach($allCatsProd as $cItem)$skuByCat[(int)$cItem['id']]=adminCategorySkuNext((int)$cItem['id']);
 $initialSku=$p?(string)$p['sku']:($skuByCat[$defaultCatId]??'ZZ-GEN-001');
 $sizeMap=$p?productSizeStock($p):[];
 $selectedSizes=$p?array_keys($sizeMap):['S','M','L','XL'];
 $sizeGroups=[
  'Apparel'=>['XS','S','M','L','XL','XXL'],
  'Waist / Bottoms'=>['28','30','32','34','36','38'],
  'Footwear'=>['UK 5','UK 6','UK 7','UK 8','UK 9','UK 10','UK 11'],
  'Universal'=>['One size'],
 ];
 $knownSizes=array_merge(...array_values($sizeGroups));
 $extraSizes=array_values(array_diff($selectedSizes,$knownSizes));
 if($extraSizes)$sizeGroups['Other']=$extraSizes;
 $initialTotalStock=$p?(int)$p['stock']:0;
 $galleryRows=$p?all('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order ASC, id ASC',[$id]):[];
 ?>
 <div class="section-head">
  <h1><?=$id?'Edit product':'Add product'?></h1>
  <a class="textlink" href="<?=adminUrl('products')?>">Back to products</a>
 </div>
 <div class="<?=$p?'two-col':''?>">
  <form method="post" enctype="multipart/form-data" class="formbox admin-form" data-admin-product-form>
   <?php action('product_save')?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="row_version" value="<?=$p['row_version']??1?>">
   <?php field('name','Product name',$p['name']??'','text',true,160);?>
   <label>Category<select name="category" required data-admin-cat-select><?php foreach($allCatsProd as $c):?><option value="<?=$c['id']?>" data-sku-next="<?=e($skuByCat[(int)$c['id']]??'ZZ-GEN-001')?>" <?=$defaultCatId===(int)$c['id']?'selected':''?>><?=e($c['display_name'])?><?=$c['active']?'':' (hidden)'?></option><?php endforeach;?></select></label>
   <label>SKU (auto-generated from category &amp; sub-category)
    <span class="admin-sku-row">
     <input name="sku" type="text" value="<?=e($initialSku)?>" maxlength="80" required data-admin-sku-input data-auto-sku="<?=$id?'0':'1'?>">
     <button type="button" class="btn light admin-sku-btn" data-admin-sku-regen>Auto</button>
    </span>
   </label>
   <label>Description<textarea name="description" maxlength="5000" required><?=e($p['description']??'')?></textarea></label>
   <?php field('color','Colour',$p['color']??'','text',false,80);?>

   <div class="admin-size-box">
    <strong>Available sizes</strong>
    <p class="small">Select all sizes for this product. Stock inputs below update automatically for each checked size.</p>
    <?php foreach($sizeGroups as $grpLabel=>$grpSizes):?>
    <div class="admin-size-group">
     <span class="admin-size-group-label"><?=e($grpLabel)?></span>
     <div class="filter-chip-grid">
      <?php foreach($grpSizes as $szOpt):$isChk=in_array($szOpt,$selectedSizes,true);?>
      <label class="filter-chip">
       <input type="checkbox" name="sizes_arr[]" value="<?=e($szOpt)?>" <?=$isChk?'checked':''?> data-admin-size-cb>
       <span><?=e($szOpt)?></span>
      </label>
      <?php endforeach;?>
     </div>
    </div>
    <?php endforeach;?>
   </div>

   <?php field('price','Price (INR)',number_format(($p['price_paise']??0)/100,2,'.',''));field('compare','Original price (INR, 0 if none)',number_format(($p['compare_paise']??0)/100,2,'.',''));?>

   <div class="admin-size-box">
    <div class="admin-stock-head">
     <strong>Stock per selected size</strong>
     <span class="admin-pill">Total stock: <span data-admin-total-stock><?=$initialTotalStock?></span></span>
    </div>
    <p class="small">Enter available units for each selected size. Restocking a sold-out size or lowering the price automatically notifies waiting alert subscribers.</p>
    <input type="hidden" name="stock" value="<?=$initialTotalStock?>" data-admin-total-stock-input>
    <div class="admin-size-grid" data-admin-size-stock-wrap>
     <?php foreach($selectedSizes as $szKey):$szVal=$p?(int)($sizeMap[$szKey]['stock']??0):0;?>
     <label class="admin-size-stock-item" data-size-stock-for="<?=e($szKey)?>">
      <span><?=e($szKey)?></span>
      <input type="number" name="size_stock[<?=e($szKey)?>]" min="0" max="1000000" value="<?=$szVal?>" data-size-stock-input required>
     </label>
     <?php endforeach;?>
    </div>
   </div>

   <?php if($p):?><img class="preview-img" src="<?=e($p['image'])?>" alt="Current primary image"><?php endif;?>
   <label>Primary product image (JPEG / PNG / WebP, max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?=$p?'':'required'?>></label>
   <label>Additional product images (optional — select multiple, max 2 MB each)<input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple></label>
   <label class="check"><input type="checkbox" name="active" <?=$p&&$p['active']?'checked':''?>> Publish product</label>
   <div><button class="btn">Save product</button> <a class="btn light" href="<?=adminUrl('products')?>">Cancel</a></div>
  </form>

  <?php if($p):?>
  <div class="admin-side-stack">
   <div class="formbox">
    <h2>Gallery images (<?=count($galleryRows)?>)</h2>
    <p class="small">Additional angles shown in the product image gallery and Quick View modal.</p>
    <?php if($galleryRows):?>
    <div class="admin-gallery-grid">
     <?php foreach($galleryRows as $gi):?>
     <div class="admin-gallery-item">
      <img src="<?=e($gi['image_url'])?>" alt="<?=e($gi['alt_text'])?>">
      <small><?=e($gi['alt_text']?:'Gallery image')?></small>
      <form method="post">
       <?php action('product_image_remove')?>
       <input type="hidden" name="product_id" value="<?=$id?>">
       <input type="hidden" name="image_id" value="<?=(int)$gi['id']?>">
       <button class="linkbutton danger" data-confirm="Remove this gallery image?">Remove</button>
      </form>
     </div>
     <?php endforeach;?>
    </div>
    <?php else:?>
    <p class="small">No extra gallery images yet.</p>
    <?php endif;?>
    <form method="post" enctype="multipart/form-data" class="formbox admin-subform">
     <?php action('product_image_add')?>
     <input type="hidden" name="product_id" value="<?=$id?>">
     <label>Add gallery images (JPEG / PNG / WebP, max 2 MB each)<input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
     <?php field('alt_text','Alt text (optional)','','text',false,255);?>
     <button class="btn light">Upload gallery images</button>
    </form>
   </div>
  </div>
  <?php endif;?>
 </div><?php break;

case 'categories':
 $topCatsAdmin=topCategories(false);
 $allCatsAdmin=allCategoriesHierarchical(false);
 ?><h1>Categories</h1>
 <form method="post" enctype="multipart/form-data" class="filterbar admin-cat-create">
  <?php action('category_save')?><input type="hidden" name="id" value="0">
  <?php field('name','New category','','text',true,100);?>
  <label>Parent category<select name="parent_id"><option value="0">None (top-level)</option><?php foreach($topCatsAdmin as $tc):?><option value="<?=$tc['id']?>"><?=e($tc['name'])?></option><?php endforeach;?></select></label>
  <label>Category image (optional, max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  <label class="check"><input type="checkbox" name="active" checked>Visible</label>
  <button class="btn">Add category</button>
 </form>
 <?php foreach($allCatsAdmin as $c):?>
 <div class="notice-item admin-cat-row">
  <?php if(!empty($c['image'])):?>
  <img class="admin-cat-thumb" src="<?=e($c['image'])?>" alt="<?=e($c['name'])?>">
  <?php else:?>
  <div class="admin-cat-thumb admin-cat-thumb-empty">No image</div>
  <?php endif;?>
  <form method="post" enctype="multipart/form-data" class="filterbar">
   <?php action('category_save')?><input type="hidden" name="id" value="<?=$c['id']?>">
   <?php field('name',$c['is_sub']?'Subcategory name':'Category name',$c['name'],'text',true,100);?>
   <label>Parent<select name="parent_id"><option value="0">None (top-level)</option><?php foreach($topCatsAdmin as $tc):if((int)$tc['id']===(int)$c['id'])continue;?><option value="<?=$tc['id']?>" <?=(int)($c['parent_id']??0)===(int)$tc['id']?'selected':''?>><?=e($tc['name'])?></option><?php endforeach;?></select></label>
   <label>Image (optional)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
   <label class="check"><input type="checkbox" name="active" <?=$c['active']?'checked':''?>>Visible</label>
   <button class="btn light">Save</button>
  </form>
  <form method="post"><?php action('category_remove')?><input type="hidden" name="id" value="<?=$c['id']?>"><button class="linkbutton danger" data-confirm="Remove this category?">Remove</button></form>
 </div>
 <?php endforeach;break;

case 'users':
 ?><div class="section-head"><h1>Customers</h1><a class="btn" href="<?=adminUrl('user')?>&id=0">Add customer</a></div><?php adminSearch($page,$s,'Name or email');$rows=all("SELECT * FROM users WHERE role='customer' AND (name LIKE ? OR email LIKE ?) ORDER BY id DESC LIMIT 31 OFFSET ".$offset,[$like,$like]);$more=count($rows)>30;?><div class="table-scroll"><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Loyalty</th><th>Active</th><th>Created</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $c):$loy=userLoyaltySummary($c);?><tr><td><?=e($c['name'])?></td><td><?=e($c['email'])?></td><td><strong><?=e($loy['tier'])?></strong><small><?=$loy['points']?> pts · <?=$loy['orders']?> delivered</small></td><td><?=$c['active']?'Yes':'No'?></td><td><?=e($c['created_at'])?></td><td><a class="textlink" href="<?=adminUrl('user')?>&id=<?=$c['id']?>">Edit</a><form method="post"><?php action('user_remove')?><input type="hidden" name="id" value="<?=$c['id']?>"><button class="linkbutton danger" data-confirm="Remove this customer? Historical orders will be retained.">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;

case 'user':
 $id=(int)($_GET['id']??0);$c=$id?one("SELECT * FROM users WHERE id=? AND role='customer'",[$id]):null;if($id&&!$c){echo '<h1>Customer not found</h1>';break;}
 $loy=$c?userLoyaltySummary($c):null;
 ?><h1><?=$id?'Edit customer':'Add customer'?></h1>
 <?php if($loy):?>
 <div class="summary admin-loyalty-summary">
  <strong><?=e($loy['tier'])?></strong> · <?=$loy['points']?> loyalty points · <?=$loy['orders']?> delivered orders (<?=money($loy['spent_paise'])?>) · Referral code: <code><?=e($loy['ref_code'])?></code>
 </div>
 <?php endif;?>
 <form method="post" class="formbox admin-form"><?php action('user_save')?><input type="hidden" name="id" value="<?=$id?>"><?php field('name','Name',$c['name']??'','text',true,120);field('email','Email',$c['email']??'','email',true,254);field('password',$id?'New password (leave blank to keep current)':'Initial password (12–72 characters)','','password',!$id,72);?><label class="check"><input type="checkbox" name="active" <?=(!$id||$c['active'])?'checked':''?>>Active account</label><button class="btn">Save customer</button></form><?php break;

case 'orders':
 ?><h1>Orders</h1><?php adminSearch($page,$s,'Order #, customer, email or status');$rows=all('SELECT * FROM orders WHERE order_number LIKE ? OR customer_name LIKE ? OR email LIKE ? OR status LIKE ? ORDER BY id DESC LIMIT 31 OFFSET '.$offset,[$like,$like,$like,$like]);$more=count($rows)>30;?><div class="table-scroll"><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $o):?><tr><td><strong><?=e($o['order_number'])?></strong><small><?=e($o['created_at'])?> UTC</small></td><td><?=e($o['customer_name'])?> <?php if(empty($o['user_id'])):?><span class="admin-pill">Guest</span><?php endif;?><small><?=e($o['email'])?></small></td><td><?=money($o['total_paise'])?></td><td><?=e(stateLabel($o['status']))?><?php if(!empty($o['tracking'])):?><small>Tracking set</small><?php endif;?></td><td><?=e(stateLabel($o['payment_status']))?><small><?=e(paymentMethodLabel((string)($o['payment_method']??'cod')))?></small></td><td><a class="textlink" href="<?=adminUrl('order')?>&id=<?=$o['id']?>">Manage</a> · <a class="textlink" href="<?=adminUrl('invoice')?>&id=<?=$o['id']?>">Invoice</a></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;

case 'order':
 $id=(int)($_GET['id']??0);$o=one('SELECT * FROM orders WHERE id=?',[$id]);if(!$o){echo '<h1>Order not found</h1>';break;}
 $trans=['pending'=>['pending','confirmed','cancelled'],'confirmed'=>['confirmed','shipped','cancelled'],'shipped'=>['shipped','delivered','cancelled'],'delivered'=>['delivered'],'cancelled'=>['cancelled']];
 $trackInfo=courierTrackingInfo($o['tracking']??'',$o['status']);
 $orderRets=orderReturnRequests($id);
 ?>
 <div class="section-head">
  <div>
   <h1><?=e($o['order_number'])?> <?php if(empty($o['user_id'])):?><span class="admin-pill">Guest order</span><?php endif;?></h1>
  </div>
  <a class="btn light" href="<?=adminUrl('invoice')?>&id=<?=$id?>">Download / print invoice</a>
 </div>
 <div class="two-col">
  <div>
   <h2>Items</h2>
   <?php foreach(all('SELECT * FROM order_items WHERE order_id=?',[$id]) as $i):?><div class="notice-item"><div><strong><?=e($i['product_name'])?></strong><p><?=e($i['sku'])?> · <?=e($i['size'])?> · Qty <?=$i['quantity']?></p></div><strong><?=money($i['quantity']*$i['price_paise'])?></strong></div><?php endforeach;?>
   <div class="summary"><p>Subtotal: <?=money($o['subtotal_paise'])?></p><p>Shipping: <?=money($o['shipping_paise'])?></p><h3>Total: <?=money($o['total_paise'])?></h3></div>
   <h2>Delivery</h2>
   <p><?=e($o['customer_name'])?><?php if(!empty($o['user_id'])):?> · <a class="textlink" href="<?=adminUrl('user')?>&id=<?=(int)$o['user_id']?>">Customer profile</a><?php endif;?><br><?=e($o['phone'])?><br><?=e($o['email'])?><br><?=e($o['address'])?></p>
   <?php if($trackInfo['has_tracking']):?>
   <p><strong>Tracking link:</strong> <a class="textlink" href="<?=e($trackInfo['url'])?>" target="_blank" rel="noopener"><?=e($trackInfo['text'])?> &rarr;</a></p>
   <?php elseif($trackInfo['pending']):?>
   <p class="small">Shipped without tracking number yet — customer currently sees a tracking-pending notice.</p>
   <?php endif;?>

   <?php if($orderRets):?>
   <h2>Return &amp; exchange requests</h2>
   <?php foreach($orderRets as $rr):?>
   <article class="notice-item">
    <div>
     <strong><?=e(ucfirst($rr['request_type']))?> · <?=e($rr['item_name'])?> (<?=e($rr['item_size'])?>)</strong>
     <p><?=e($rr['reason'])?><?=$rr['new_size']!==''?' · New size: '.e($rr['new_size']):''?></p>
     <?php if(trim((string)$rr['notes'])!==''):?><p class="small"><?=nl2br(e($rr['notes']))?></p><?php endif;?>
     <small><?=e($rr['created_at'])?> UTC · Status: <?=e(stateLabel($rr['status']))?></small>
    </div>
    <form method="post" class="inline-form">
     <?php action('return_status')?>
     <input type="hidden" name="id" value="<?=(int)$rr['id']?>">
     <input type="hidden" name="return_to" value="<?=e(adminUrl('order').'&id='.$id)?>">
     <select name="status" aria-label="Return status">
      <?php foreach(['requested'=>'Requested','approved'=>'Approved','completed'=>'Completed','rejected'=>'Rejected'] as $rk=>$rl):?>
      <option value="<?=$rk?>" <?=$rr['status']===$rk?'selected':''?>><?=$rl?></option>
      <?php endforeach;?>
     </select>
     <button class="btn light">Update</button>
    </form>
   </article>
   <?php endforeach;?>
   <?php endif;?>
  </div>
  <form class="formbox" method="post"><?php action('order_update')?><input type="hidden" name="id" value="<?=$id?>"><h2>Update order</h2><label>Order status<select name="status"><?php foreach($trans[$o['status']] as $st):?><option <?=$st===$o['status']?'selected':''?> value="<?=$st?>"><?=e(stateLabel($st))?></option><?php endforeach;?></select></label><label>Payment (<?=e(paymentMethodLabel((string)($o['payment_method']??'cod')))?>)<select name="payment"><option value="unpaid" <?=$o['payment_status']==='unpaid'?'selected':''?>>Unpaid / Pending</option><option value="paid" <?=$o['payment_status']==='paid'?'selected':''?>>Paid</option></select></label><?php field('tracking','Tracking number or courier URL',$o['tracking'],'text',false,255);?><p class="small">Enter a courier tracking number (links via 17TRACK) or a direct https:// courier tracking URL. Cancelling automatically restores per-size and total stock.</p><button class="btn" data-confirm="Save this order update?">Save update</button></form>
 </div><?php break;

case 'invoice':
 $id=(int)($_GET['id']??0);$o=one('SELECT * FROM orders WHERE id=?',[$id]);if(!$o){echo '<h1>Order not found</h1>';break;}
 $invItems=all('SELECT * FROM order_items WHERE order_id=?',[$id]);
 ?>
 <div class="invoice-sheet">
  <div class="invoice-head">
   <div>
    <div class="eyebrow">Tax Invoice / Order Receipt</div>
    <h1>ZillZill Clothes</h1>
    <p class="small">India · <?=e(paymentMethodLabel((string)($o['payment_method']??'cod')))?></p>
   </div>
   <div class="invoice-meta">
    <p><strong>Invoice #:</strong> <?=e($o['order_number'])?></p>
    <p><strong>Date:</strong> <?=e(substr((string)$o['created_at'],0,10))?></p>
    <p><strong>Status:</strong> <?=e(stateLabel($o['status']))?> (<?=e(stateLabel($o['payment_status']))?>)</p>
    <div class="no-print">
     <button type="button" class="btn" data-print-invoice>Download / Print PDF</button>
     <a class="btn light" href="<?=adminUrl('order')?>&id=<?=$id?>">Back to order</a>
    </div>
   </div>
  </div>
  <div class="invoice-bill">
   <strong>Billed &amp; shipped to</strong>
   <p><?=e($o['customer_name'])?><?php if(empty($o['user_id'])):?> (Guest)<?php endif;?></p>
   <p><?=e($o['address'])?></p>
   <p><?=e($o['phone'])?> · <?=e($o['email'])?></p>
  </div>
  <div class="table-scroll">
   <table class="admin-table">
    <thead><tr><th>Item</th><th>SKU</th><th>Size</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead>
    <tbody>
     <?php foreach($invItems as $it):?>
     <tr><td><?=e($it['product_name'])?></td><td><?=e($it['sku'])?></td><td><?=e($it['size'])?></td><td><?=(int)$it['quantity']?></td><td><?=money($it['price_paise'])?></td><td><?=money($it['quantity']*$it['price_paise'])?></td></tr>
     <?php endforeach;?>
    </tbody>
   </table>
  </div>
  <div class="invoice-totals">
   <p><span>Subtotal</span><strong><?=money($o['subtotal_paise'])?></strong></p>
   <p><span>Shipping</span><strong><?=money($o['shipping_paise'])?></strong></p>
   <p class="invoice-grand"><span>Grand Total (incl. taxes)</span><strong><?=money($o['total_paise'])?></strong></p>
  </div>
 </div><?php break;

case 'returns':
 $stFilter=(string)($_GET['status']??'');
 $rWhere='(r.order_number LIKE ? OR r.item_name LIKE ? OR r.email LIKE ? OR r.reason LIKE ?)';
 $rArgs=[$like,$like,$like,$like];
 if(in_array($stFilter,['requested','approved','completed','rejected'],true)){$rWhere.=' AND r.status=?';$rArgs[]=$stFilter;}
 $rows=all("SELECT r.* FROM return_requests r WHERE {$rWhere} ORDER BY FIELD(r.status,'requested','approved','completed','rejected'), r.id DESC LIMIT 31 OFFSET ".$offset,$rArgs);
 $more=count($rows)>30;
 ?>
 <h1>Returns &amp; exchanges</h1>
 <form method="get" class="filterbar">
  <input type="hidden" name="page" value="returns">
  <label>Search<input name="q" value="<?=e($s)?>" maxlength="100" placeholder="Order #, item, email or reason"></label>
  <label>Status<select name="status">
   <option value="">All statuses</option>
   <?php foreach(['requested'=>'Requested','approved'=>'Approved','completed'=>'Completed','rejected'=>'Rejected'] as $k=>$lbl):?><option value="<?=$k?>" <?=$stFilter===$k?'selected':''?>><?=$lbl?></option><?php endforeach;?>
  </select></label>
  <button class="btn">Filter</button>
 </form>
 <?php if(!$rows):?><div class="empty">No return or exchange requests yet.</div>
 <?php else:?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Order</th><th>Item</th><th>Type &amp; reason</th><th>Customer</th><th>Status</th></tr></thead><tbody>
 <?php foreach(array_slice($rows,0,30) as $rr):?>
 <tr>
  <td><a class="textlink" href="<?=adminUrl('order')?>&id=<?=(int)$rr['order_id']?>"><strong><?=e($rr['order_number'])?></strong></a><small><?=e($rr['created_at'])?> UTC</small></td>
  <td><strong><?=e($rr['item_name'])?></strong><small>Size: <?=e($rr['item_size'])?><?=$rr['new_size']!==''?' &rarr; '.e($rr['new_size']):''?></small></td>
  <td><span class="admin-pill"><?=e(ucfirst($rr['request_type']))?></span> <?=e($rr['reason'])?><?php if(trim((string)$rr['notes'])!==''):?><small><?=e($rr['notes'])?></small><?php endif;?></td>
  <td><?=e($rr['email'])?></td>
  <td>
   <form method="post" class="inline-form">
    <?php action('return_status')?>
    <input type="hidden" name="id" value="<?=(int)$rr['id']?>">
    <select name="status" aria-label="Status">
     <?php foreach(['requested'=>'Requested','approved'=>'Approved','completed'=>'Completed','rejected'=>'Rejected'] as $k=>$lbl):?><option value="<?=$k?>" <?=$rr['status']===$k?'selected':''?>><?=$lbl?></option><?php endforeach;?>
    </select>
    <button class="btn light">Save</button>
   </form>
  </td>
 </tr>
 <?php endforeach;?>
 </tbody></table></div>
 <?php endif;adminPagination($page,$pg,$more,$s,'&status='.rawurlencode($stFilter));break;

case 'reviews':
 $rFilter=(int)($_GET['rating']??0);
 $revWhere='(p.name LIKE ? OR r.reviewer_name LIKE ? OR r.reviewer_email LIKE ? OR r.title LIKE ? OR r.body LIKE ?)';
 $revArgs=[$like,$like,$like,$like,$like];
 if($rFilter>=1&&$rFilter<=5){$revWhere.=' AND r.rating=?';$revArgs[]=$rFilter;}
 $rows=all("SELECT r.*,p.name AS product_name FROM product_reviews r JOIN products p ON p.id=r.product_id WHERE {$revWhere} ORDER BY r.id DESC LIMIT 31 OFFSET ".$offset,$revArgs);
 $more=count($rows)>30;
 ?>
 <h1>Customer reviews</h1>
 <form method="get" class="filterbar">
  <input type="hidden" name="page" value="reviews">
  <label>Search<input name="q" value="<?=e($s)?>" maxlength="100" placeholder="Product, reviewer or comment"></label>
  <label>Rating<select name="rating">
   <option value="0">All ratings</option>
   <?php for($st=5;$st>=1;$st--):?><option value="<?=$st?>" <?=$rFilter===$st?'selected':''?>><?=$st?> stars</option><?php endfor;?>
  </select></label>
  <button class="btn">Filter</button>
 </form>
 <?php if(!$rows):?><div class="empty">No customer reviews found.</div>
 <?php else:?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Product</th><th>Reviewer</th><th>Rating</th><th>Review</th><th>Manage</th></tr></thead><tbody>
 <?php foreach(array_slice($rows,0,30) as $rv):?>
 <tr>
  <td><a class="textlink" href="<?=adminUrl('product')?>&id=<?=(int)$rv['product_id']?>"><?=e($rv['product_name'])?></a></td>
  <td><strong><?=e($rv['reviewer_name'])?></strong><?php if($rv['verified_purchase']):?> <span class="admin-pill admin-pill-ok">Verified</span><?php endif;?><?php if($rv['reviewer_email']):?><small><?=e($rv['reviewer_email'])?></small><?php endif;?><small><?=e($rv['created_at'])?> UTC</small></td>
  <td><strong><?=(int)$rv['rating']?> ★</strong></td>
  <td><?php if($rv['title']):?><strong><?=e($rv['title'])?></strong><br><?php endif;?><?=e($rv['body'])?></td>
  <td>
   <form method="post"><?php action('review_verify_toggle')?><input type="hidden" name="id" value="<?=(int)$rv['id']?>"><button class="linkbutton"><?=$rv['verified_purchase']?'Unverify':'Mark verified'?></button></form>
   <form method="post"><?php action('review_remove')?><input type="hidden" name="id" value="<?=(int)$rv['id']?>"><button class="linkbutton danger" data-confirm="Delete this review?">Delete</button></form>
  </td>
 </tr>
 <?php endforeach;?>
 </tbody></table></div>
 <?php endif;adminPagination($page,$pg,$more,$s,'&rating='.$rFilter);break;

case 'alerts':
 $bisRows=all('SELECT a.*,p.name AS product_name,p.stock AS product_stock,ps.stock AS size_stock FROM back_in_stock_alerts a JOIN products p ON p.id=a.product_id LEFT JOIN product_size_stock ps ON ps.product_id=a.product_id AND ps.size=a.size ORDER BY a.notified_at IS NOT NULL, a.id DESC LIMIT 100');
 $pdRows=all('SELECT a.*,p.name AS product_name,p.price_paise AS current_paise FROM price_drop_alerts a JOIN products p ON p.id=a.product_id ORDER BY a.notified_at IS NOT NULL, a.id DESC LIMIT 100');
 ?>
 <h1>Stock &amp; price alerts</h1>
 <p class="small">Restocking a size or lowering a product price on the Edit Product page sends these alerts automatically. You can also send or clear individual alerts here.</p>

 <h2>Back-in-stock alerts (<?=count($bisRows)?>)</h2>
 <?php if(!$bisRows):?><div class="empty">No back-in-stock alert requests yet.</div>
 <?php else:?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Product</th><th>Size</th><th>Shopper email</th><th>Current stock</th><th>Status</th><th>Manage</th></tr></thead><tbody>
 <?php foreach($bisRows as $al):$curSt=$al['size']!==''?(int)($al['size_stock']??0):(int)$al['product_stock'];?>
 <tr>
  <td><a class="textlink" href="<?=adminUrl('product')?>&id=<?=(int)$al['product_id']?>"><?=e($al['product_name'])?></a></td>
  <td><?=e($al['size']?:'Any')?></td>
  <td><?=e($al['email'])?><small><?=e($al['created_at'])?> UTC</small></td>
  <td><?=$curSt?></td>
  <td><?=$al['notified_at']?'Notified '.e(substr((string)$al['notified_at'],0,10)):'Pending'?></td>
  <td>
   <form method="post"><?php action('bis_notify_now')?><input type="hidden" name="id" value="<?=(int)$al['id']?>"><button class="linkbutton">Send alert</button></form>
   <form method="post"><?php action('bis_remove')?><input type="hidden" name="id" value="<?=(int)$al['id']?>"><button class="linkbutton danger" data-confirm="Remove this alert?">Remove</button></form>
  </td>
 </tr>
 <?php endforeach;?>
 </tbody></table></div>
 <?php endif;?>

 <h2>Price-drop alerts (<?=count($pdRows)?>)</h2>
 <?php if(!$pdRows):?><div class="empty">No price-drop alert requests yet.</div>
 <?php else:?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Product</th><th>Shopper email</th><th>Tracked vs current</th><th>Status</th><th>Manage</th></tr></thead><tbody>
 <?php foreach($pdRows as $al):?>
 <tr>
  <td><a class="textlink" href="<?=adminUrl('product')?>&id=<?=(int)$al['product_id']?>"><?=e($al['product_name'])?></a></td>
  <td><?=e($al['email'])?><small><?=e($al['created_at'])?> UTC</small></td>
  <td><?=money((int)$al['baseline_paise'])?> &rarr; <strong><?=money((int)$al['current_paise'])?></strong></td>
  <td><?=$al['notified_at']?'Notified '.e(substr((string)$al['notified_at'],0,10)):'Pending'?></td>
  <td>
   <form method="post"><?php action('pd_notify_now')?><input type="hidden" name="id" value="<?=(int)$al['id']?>"><button class="linkbutton">Send alert</button></form>
   <form method="post"><?php action('pd_remove')?><input type="hidden" name="id" value="<?=(int)$al['id']?>"><button class="linkbutton danger" data-confirm="Remove this alert?">Remove</button></form>
  </td>
 </tr>
 <?php endforeach;?>
 </tbody></table></div>
 <?php endif;break;

case 'notifications':notificationsList($u,true);break;
case 'messages':
 ensureSupportSchema();
 $stFilter=(string)($_GET['status']??'');
 $tWhere='(t.ticket_number LIKE ? OR t.name LIKE ? OR t.email LIKE ? OR t.subject LIKE ? OR t.order_number LIKE ?)';
 $tArgs=[$like,$like,$like,$like,$like];
 if(in_array($stFilter,['open','answered','closed'],true)){$tWhere.=' AND t.status=?';$tArgs[]=$stFilter;}
 $tickets=all("SELECT t.*,(SELECT COUNT(*) FROM support_replies r WHERE r.ticket_id=t.id) reply_count FROM support_tickets t WHERE $tWhere ORDER BY FIELD(t.status,'open','answered','closed'),t.updated_at DESC,t.id DESC LIMIT 31 OFFSET ".$offset,$tArgs);
 $more=count($tickets)>30;?>
 <h1>Support tickets</h1>
 <form method="get" class="filterbar">
  <input type="hidden" name="page" value="messages">
  <label>Search<input name="q" value="<?=e($s)?>" maxlength="100" placeholder="Ticket #, name, email or subject"></label>
  <label>Status<select name="status">
   <option value="">All statuses</option>
   <?php foreach(['open'=>'Open','answered'=>'Answered','closed'=>'Closed'] as $k=>$lbl):?><option value="<?=$k?>" <?=$stFilter===$k?'selected':''?>><?=$lbl?></option><?php endforeach;?>
  </select></label>
  <button class="btn">Filter</button>
 </form>
 <?php if(!$tickets):?><div class="empty">No support tickets found.</div>
 <?php else:?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Ticket</th><th>Customer</th><th>Subject</th><th>Status</th><th>Replies</th><th>Manage</th></tr></thead><tbody>
 <?php foreach(array_slice($tickets,0,30) as $t):?>
 <tr>
  <td><strong><?=e($t['ticket_number'])?></strong><small><?=e($t['updated_at'])?> UTC</small></td>
  <td><?=e($t['name'])?><small><?=e($t['email'])?></small></td>
  <td><?=e($t['subject'])?><?php if($t['order_number']):?><small>Order: <?=e($t['order_number'])?></small><?php endif;?></td>
  <td><span class="ticket-status status-<?=e($t['status'])?>"><?=e(supportStatusLabel($t['status']))?></span></td>
  <td><?=(int)$t['reply_count']?></td>
  <td><a class="textlink" href="<?=adminUrl('ticket')?>&id=<?=(int)$t['id']?>">View &amp; reply</a></td>
 </tr>
 <?php endforeach;?>
 </tbody></table></div>
 <?php endif;?>
 <div class="pager"><?php $base=adminUrl('messages').'&q='.rawurlencode($s).'&status='.rawurlencode($stFilter);if($pg>1):?><a class="btn light" href="<?=e($base.'&pg='.($pg-1))?>">Previous</a><?php endif;if($more):?><a class="btn light" href="<?=e($base.'&pg='.($pg+1))?>">Next</a><?php endif;?></div>
 <?php $legacy=all('SELECT * FROM contacts ORDER BY resolved,id DESC LIMIT 20'); if($legacy):?>
 <h2>Earlier contact messages</h2>
 <?php foreach($legacy as $c):?><article class="notice-item"><div><strong><?=e($c['name'])?> · <?=e($c['email'])?></strong><p><?=nl2br(e($c['message']))?></p><small><?=e($c['created_at'])?> UTC · <?=$c['resolved']?'Resolved':'New'?></small></div><form method="post"><?php action('contact_toggle')?><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn light"><?=$c['resolved']?'Reopen':'Resolve'?></button></form></article><?php endforeach; endif; break;

case 'ticket':
 ensureSupportSchema();
 $tid=(int)($_GET['id']??0);
 $t=$tid?supportFindTicketById($tid):supportFindTicket((string)($_GET['number']??''));
 if(!$t){echo '<h1>Support ticket not found</h1><a class="btn light" href="'.adminUrl('messages').'">Back to tickets</a>';break;}
 $replies=supportReplies((int)$t['id']);
 $linkedOrder=$t['order_number']?one('SELECT id,order_number FROM orders WHERE order_number=?',[$t['order_number']]):null;?>
 <div class="section-head">
  <div>
   <div class="eyebrow"><?=e($t['ticket_number'])?></div>
   <h1><?=e($t['subject'])?></h1>
  </div>
  <a class="textlink" href="<?=adminUrl('messages')?>">Back to tickets</a>
 </div>
 <div class="two-col">
  <div>
   <div class="ticket-thread">
    <?php foreach($replies as $r):?>
    <article class="ticket-msg <?=$r['sender_type']==='admin'?'is-admin':'is-customer'?>">
     <div class="ticket-msg-head">
      <strong><?=$r['sender_type']==='admin'?'Support ('.e($r['sender_name']).')':e($r['sender_name'])?></strong>
      <small><?=e($r['created_at'])?> UTC</small>
     </div>
     <p><?=nl2br(e($r['message']))?></p>
    </article>
    <?php endforeach;?>
   </div>
   <form class="formbox" method="post">
    <?php action('ticket_reply')?><input type="hidden" name="id" value="<?=(int)$t['id']?>">
    <h2>Reply to customer</h2>
    <label>Reply message<textarea name="message" maxlength="3000" required placeholder="Write your response to the customer..."></textarea></label>
    <label>Set status after reply<select name="status">
     <option value="answered" selected>Answered</option>
     <option value="open">Open</option>
     <option value="closed">Closed</option>
    </select></label>
    <p class="small">Sending a reply updates the customer's tracking page, adds an in-app notification if they have an account, and sends an email via Brevo when configured.</p>
    <button class="btn">Send reply</button>
   </form>
  </div>
  <div>
   <div class="summary">
    <h2>Ticket details</h2>
    <p><strong>Ticket:</strong> <?=e($t['ticket_number'])?></p>
    <p><strong>Status:</strong> <span class="ticket-status status-<?=e($t['status'])?>"><?=e(supportStatusLabel($t['status']))?></span></p>
    <p><strong>Customer:</strong> <?=e($t['name'])?></p>
    <p><strong>Email:</strong> <?=e($t['email'])?></p>
    <?php if($t['order_number']):?><p><strong>Order:</strong> <?php if($linkedOrder):?><a class="textlink" href="<?=adminUrl('order')?>&id=<?=(int)$linkedOrder['id']?>"><?=e($t['order_number'])?></a><?php else:?><?=e($t['order_number'])?><?php endif;?></p><?php endif;?>
    <p><strong>Created:</strong> <?=e($t['created_at'])?> UTC</p>
    <p><strong>Updated:</strong> <?=e($t['updated_at'])?> UTC</p>
   </div>
   <form class="formbox" method="post">
    <?php action('ticket_status')?><input type="hidden" name="id" value="<?=(int)$t['id']?>">
    <h2>Change status</h2>
    <label>Status<select name="status">
     <?php foreach(['open'=>'Open','answered'=>'Answered','closed'=>'Closed'] as $k=>$lbl):?><option value="<?=$k?>" <?=$t['status']===$k?'selected':''?>><?=$lbl?></option><?php endforeach;?>
    </select></label>
    <button class="btn light">Update status</button>
   </form>
  </div>
 </div><?php break;

case 'subscribers':
 ?><h1>Mailing list</h1><?php $rows=all('SELECT * FROM subscribers ORDER BY created_at DESC LIMIT 31 OFFSET '.$offset);$more=count($rows)>30;foreach(array_slice($rows,0,30) as $c):?><article class="notice-item"><div><strong><?=e($c['email'])?></strong><small><?=e($c['created_at'])?> UTC</small></div><form method="post"><?php action('subscriber_remove')?><input type="hidden" name="email" value="<?=e($c['email'])?>"><button class="linkbutton danger" data-confirm="Remove subscriber?">Remove</button></form></article><?php endforeach;adminPagination($page,$pg,$more);break;

case 'mail':
 ?><h1>Email delivery</h1><p><?=mailConfigured()?'Email provider is configured. Sent means accepted by provider, not guaranteed delivery.':'Email is not configured; in-app notifications still work. Configure Brevo in inc/config.php to enable email.'?></p><form method="post" class="inline-form"><?php action('test_mail')?><button class="btn light" <?=mailConfigured()?'':'disabled'?>>Send test email to administrator</button></form><?php $rows=all('SELECT id,recipient,subject,state,attempts,last_error,created_at FROM mail_outbox ORDER BY id DESC LIMIT 31 OFFSET '.$offset);$more=count($rows)>30;foreach(array_slice($rows,0,30) as $m):?><article class="notice-item"><div><strong><?=e($m['subject'])?></strong><p><?=e($m['recipient'])?> · <?=e($m['state'])?> · Attempts <?=$m['attempts']?></p><?php if($m['last_error']):?><small><?=e($m['last_error'])?></small><?php endif;?></div><?php if($m['state']!=='sent'):?><form method="post"><?php action('retry_mail')?><input type="hidden" name="id" value="<?=$m['id']?>"><button class="btn light" <?=mailConfigured()?'':'disabled'?>>Retry</button></form><?php endif;?></article><?php endforeach;adminPagination($page,$pg,$more);break;

case 'settings':
 ?><h1>Store settings</h1><div class="two-col"><form method="post" class="formbox"><?php action('settings')?><h2>Store operation</h2><?php field('shipping','Flat shipping fee (INR)',number_format((int)setting('shipping_paise')/100,2,'.',''));field('contact_email','Support email',setting('contact_email'),'email',false,254);field('whatsapp_phone','WhatsApp support number (country code + digits, e.g. 919876543210; blank = Help form)',setting('whatsapp_phone',''),'tel',false,24);?><label>Shipping, returns and business policy<textarea name="policy" maxlength="10000" required><?=e(setting('policy'))?></textarea></label><label>Privacy notice<textarea name="privacy" maxlength="10000" required><?=e(setting('privacy'))?></textarea></label><label class="check"><input type="checkbox" name="store_open" <?=setting('store_open')==='1'?'checked':''?>>Accept orders</label><p class="small">Checkout uses cash on delivery. Review your product stock, policy, privacy notice and support contact before opening the store.</p><button class="btn">Save settings</button></form><div><?php $adminPwPending=!empty($_SESSION['pending_admin_pw_change'])&&otpHasPending('admin_change_password',$u['email']);if($adminPwPending):?><form method="post" class="formbox"><?php action('admin_password_verify')?><h2>Verify administrator password change</h2><p class="small">Enter the 6-digit code sent to <strong><?=e($u['email'])?></strong>.</p><label>Verification code (6 digits)<input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000"></label><button class="btn">Verify &amp; update password</button></form><div class="account-links"><form method="post"><?php action('admin_password_resend')?><button class="btn light">Resend code</button></form><form method="post"><?php action('admin_password_cancel')?><button class="linkbutton">Cancel</button></form></div><?php else:?><form method="post" class="formbox"><?php action('admin_password')?><h2>Change administrator password</h2><p class="small">Password changes require a 6-digit email verification code.</p><?php field('current','Current password','','password',true,72);field('password','New password (12–72 characters)','','password',true,72);field('password_confirm','Confirm new password','','password',true,72);?><button class="btn">Send verification code</button></form><?php endif;?></div></div><?php break;

default: ?><h1>Page not found</h1><?php endswitch;?></main></div><?php foot(true);?>
