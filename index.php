<?php
require __DIR__.'/inc/bootstrap.php';
require __DIR__.'/inc/store-actions.php';
require __DIR__.'/inc/view.php';
// Only used after bootstrap.php. Every saved address is scoped to the signed-in user.
function addressBookRows(int $uid): ?array {
 try {
  return all('SELECT * FROM customer_addresses WHERE user_id=? ORDER BY is_default DESC,id ASC',[$uid]);
 } catch(PDOException $ex) {
  // Keep checkout operational if the optional migration has not been imported yet.
  error_log('ZillZill address book unavailable: '.(string)$ex->getCode());
  return null;
 }
}
function addressBookOne(int $uid,int $id): ?array {
 return one('SELECT * FROM customer_addresses WHERE user_id=? AND id=?',[$uid,$id]);
}
function addressBookInput(): array {
 $label=val('label',40);$recipient=val('recipient',120);$phone=val('phone',32);
 $address=val('address',1000);$city=val('city',120);$region=val('region',120);$pin=val('pin',6);
 $digits=preg_replace('/\D/','',$phone);
 if(!preg_match('/^[+0-9() -]{7,32}$/D',$phone)||strlen($digits)<7||strlen($digits)>15)
  throw new RuntimeException('Enter a valid delivery phone number.');
 if(!preg_match('/^[1-9][0-9]{5}$/D',$pin))throw new RuntimeException('Enter a valid six-digit Indian PIN code.');
 return [$label,$recipient,$phone,$address,$city,$region,$pin];
}
function addressBookAction(string $actionName): void {
 global $db;
 $u=requireUser();$uid=(int)$u['id'];
 $id=intValue('address_id',0,2147483647);
 if($actionName!=='address_save'&&$id===0)throw new RuntimeException('Address not found.');
 $input=$actionName==='address_save'?addressBookInput():[];
 $db->beginTransaction();
 // Serialise changes to one customer's address book, including default selection.
 if(!one('SELECT id FROM users WHERE id=? AND active=1 FOR UPDATE',[$uid]))throw new RuntimeException('Account unavailable.');
 $existing=$id?addressBookOne($uid,$id):null;
 if($id&&!$existing)throw new RuntimeException('Address not found.');
 if($actionName==='address_save'){
  $count=(int)scalar('SELECT COUNT(*) FROM customer_addresses WHERE user_id=?',[$uid]);
  if(!$id&&$count>=20)throw new RuntimeException('You can save up to 20 addresses. Remove an unused address first.');
  $default=$count===0||!empty($existing['is_default'])||($_POST['make_default']??'')==='1';
  if($default)q('UPDATE customer_addresses SET is_default=0 WHERE user_id=?',[$uid]);
  if($id){
   q('UPDATE customer_addresses SET label=?,recipient=?,phone=?,address=?,city=?,region=?,pin=?,is_default=? WHERE id=? AND user_id=?',array_merge($input,[$default?1:0,$id,$uid]));
  }else{
   q('INSERT INTO customer_addresses(label,recipient,phone,address,city,region,pin,is_default,user_id) VALUES (?,?,?,?,?,?,?,?,?)',array_merge($input,[$default?1:0,$uid]));
  }
  $message=$id?'Address updated.':'Address saved.';
 }elseif($actionName==='address_default'){
  q('UPDATE customer_addresses SET is_default=0 WHERE user_id=?',[$uid]);
  q('UPDATE customer_addresses SET is_default=1 WHERE user_id=? AND id=?',[$uid,$id]);
  $message='Default address updated.';
 }elseif($actionName==='address_delete'){
  q('DELETE FROM customer_addresses WHERE user_id=? AND id=?',[$uid,$id]);
  if((int)$existing['is_default']===1){
   $next=one('SELECT id FROM customer_addresses WHERE user_id=? ORDER BY id ASC LIMIT 1',[$uid]);
   if($next)q('UPDATE customer_addresses SET is_default=1 WHERE user_id=? AND id=?',[$uid,$next['id']]);
  }
  $message='Address removed.';
 }else throw new RuntimeException('Unknown address action.');
 $db->commit();flash($message);redir('/?page=addresses');
}
function addressBookFields(array $a): void {
 ?>
 <label>Address label<input name="label" maxlength="40" required value="<?=e($a['label']??'Home')?>" placeholder="Home, Work or Other"></label>
 <label>Recipient name<input name="recipient" required maxlength="120" autocomplete="shipping name" value="<?=e($a['recipient']??'')?>"></label>
 <label>Phone number<input type="tel" name="phone" required maxlength="32" autocomplete="shipping tel" value="<?=e($a['phone']??'')?>"></label>
 <label>Street address, house number and locality<textarea name="address" required maxlength="1000" autocomplete="shipping street-address"><?=e($a['address']??'')?></textarea></label>
 <label>City<input name="city" required maxlength="120" autocomplete="shipping address-level2" value="<?=e($a['city']??'')?>"></label>
 <label>State / union territory<input name="region" required maxlength="120" autocomplete="shipping address-level1" value="<?=e($a['region']??'')?>"></label>
 <label>PIN code<input name="pin" required maxlength="6" inputmode="numeric" pattern="[1-9][0-9]{5}" autocomplete="shipping postal-code" value="<?=e($a['pin']??'')?>"></label>
 <?php
}
function addressBookPage(array $u): void {
 $uid=(int)$u['id'];$rows=addressBookRows($uid);
 ?>
 <div class="section-head"><h1>Saved addresses</h1><a class="textlink" href="/?page=account">Back to account</a></div>
 <?php if($rows===null):?><div class="notice error">Saved addresses are not available yet. Please contact the store.</div><?php return;endif;
 $editId=max(0,(int)($_GET['edit']??0));$editing=null;
 if($editId)foreach($rows as $row)if((int)$row['id']===$editId){$editing=$row;break;}
 if($editId&&!$editing):?><div class="notice error">Address not found.</div><?php endif;?>
 <div class="account-links"><a class="btn light" href="/?page=addresses#address-form">Add address</a><a class="btn light" href="/?page=checkout">Go to checkout</a></div>
 <div class="two-col">
  <div>
   <h2>Your address book</h2>
   <?php if(!$rows):?><div class="empty">You have no saved addresses yet. Add one for faster checkout.</div><?php endif;?>
   <?php foreach($rows as $a):?>
   <article class="summary">
    <div class="section-head"><strong><?=e($a['label'])?></strong><?php if($a['is_default']):?><span class="eyebrow">Default</span><?php endif;?></div>
    <p><strong><?=e($a['recipient'])?></strong><br><?=nl2br(e($a['address']))?><br><?=e($a['city'])?>, <?=e($a['region'])?> <?=e($a['pin'])?><br>India<br><?=e($a['phone'])?></p>
    <div class="account-links">
     <a class="textlink" href="/?page=addresses&amp;edit=<?=(int)$a['id']?>#address-form">Edit</a>
     <?php if(!$a['is_default']):?><form method="post"><?php action('address_default')?><input type="hidden" name="address_id" value="<?=(int)$a['id']?>"><button class="linkbutton">Set default</button></form><?php endif;?>
     <form method="post"><?php action('address_delete')?><input type="hidden" name="address_id" value="<?=(int)$a['id']?>"><button class="linkbutton danger" data-confirm="Remove this saved address?">Remove</button></form>
    </div>
   </article>
   <?php endforeach;?>
  </div>
  <div id="address-form">
   <h2><?=$editing?'Edit address':'Add an address'?></h2>
   <form class="formbox" method="post" action="/?page=addresses">
    <?php action('address_save')?><input type="hidden" name="address_id" value="<?=(int)($editing['id']??0)?>">
    <?php addressBookFields($editing??['recipient'=>$u['name']]);?>
    <?php if(!$editing||!$editing['is_default']):?><label class="check"><input type="checkbox" name="make_default" value="1" <?=!$rows?'checked':''?>> Use as default address</label><?php else:?><p>This is your default delivery address.</p><?php endif;?>
    <button class="btn">Save address</button>
    <?php if($editing):?><a class="textlink" href="/?page=addresses#address-form">Cancel editing</a><?php endif;?>
   </form>
  </div>
 </div>
 <?php
}
function checkoutAddressChoice(array $u): array {
 $rows=addressBookRows((int)$u['id'])??[];
 $selected=isset($_GET['address_id'])?max(0,(int)$_GET['address_id']):(int)($rows[0]['id']??0);
 $details=null;
 foreach($rows as $a)if((int)$a['id']===$selected){$details=$a;break;}
 return [$rows,$details];
}
function checkoutAddressSelector(array $rows,?array $selected,bool $isBuyNow=false): void {
 ?>
 <?php if($rows):?>
 <form class="filterbar" method="get" action="/">
  <input type="hidden" name="page" value="checkout">
  <?php if($isBuyNow):?><input type="hidden" name="mode" value="buy_now"><?php endif;?>
  <label>Saved delivery address<select name="address_id">
   <option value="0" <?=$selected?'':'selected'?>>Enter a different address</option>
   <?php foreach($rows as $a):?><option value="<?=(int)$a['id']?>" <?=($selected&&(int)$selected['id']===(int)$a['id'])?'selected':''?>><?=e($a['label'].' · '.$a['recipient'].' · '.$a['city'].($a['is_default']?' (Default)':''))?></option><?php endforeach;?>
  </select></label><button class="btn light">Use address</button>
 </form>
 <?php endif;?>
 <p><a class="textlink" href="/?page=addresses">Manage saved addresses</a></p>
 <?php
}


if($_SERVER['REQUEST_METHOD']==='POST'){
 $addressAction=$_POST['action']??'';
 if(is_string($addressAction)&&in_array($addressAction,['address_save','address_default','address_delete'],true)){
  guard();
  try{addressBookAction($addressAction);}
  catch(Throwable $err){
   if($db->inTransaction())$db->rollBack();
   flash(safeError($err),'error');redir('/?page=addresses');
  }
 }else handleStoreAction();
}

$page=(string)($_GET['page']??'home');$u=me();$private=['account','edit-profile','change-password','addresses','wishlist','notifications','tickets'];if(in_array($page,$private,true)&&!$u)redir('/?page=login');
$names=['home'=>'Shop by category','shop'=>'Shop','category'=>'Category','product'=>'Product','cart'=>'Shopping bag','checkout'=>'Checkout','login'=>'Sign in','register'=>'Create account','forgot'=>'Reset password','reset'=>'Set new password','account'=>'My account','edit-profile'=>'Edit profile','change-password'=>'Change password','addresses'=>'Saved addresses','wishlist'=>'Wishlist','notifications'=>'Notifications','order'=>'Order details','about'=>'Our story','contact'=>'Contact & support','ticket'=>'Track support ticket','tickets'=>'Support tickets','invoice'=>'Order invoice','policy'=>'Shipping & returns','privacy'=>'Privacy'];
if(!isset($names[$page])){http_response_code(404);$page='notfound';}
$p=null;$activeCat=null;$parentCat=null;
if($page==='product'){$p=product(max(0,(int)($_GET['id']??0)));if(!$p)http_response_code(404);}
if($page==='category'){
 $catSlug=trim((string)($_GET['slug']??''));
 $activeCat=$catSlug!==''?findCategoryBySlug($catSlug):findCategoryById(max(0,(int)($_GET['id']??0)));
 if(!$activeCat){http_response_code(404);}
 elseif(!empty($activeCat['parent_id'])){$parentCat=findCategoryById((int)$activeCat['parent_id']);}
}
$headTitle=$names[$page]??'Not found';
if($p){$headTitle=$p['name'];}
elseif($activeCat){$headTitle=$parentCat?$parentCat['name'].' — '.$activeCat['name']:$activeCat['name'];}
$pageJsonLd=[];
if($page==='product'&&$p){
 $ldBase=rtrim((string)($config['site_url']??'https://zillzill.site.je'),'/');
 $ldUrl=$ldBase.'/?page=product&id='.(int)$p['id'];
 $ldImgs=[];
 foreach(productImages($p) as $im){
  $iu=(string)($im['url']??'');
  if($iu!=='')$ldImgs[]=preg_match('#^https?://#i',$iu)?$iu:($ldBase.'/'.ltrim($iu,'/'));
 }
 $ldSizeStock=productSizeStock($p);
 $ldAnyIn=false;foreach($ldSizeStock as $ldInfo){if($ldInfo['stock']>0){$ldAnyIn=true;break;}}
 $ldRating=productRatingStats((int)$p['id']);
 $ldProd=[
  '@context'=>'https://schema.org',
  '@type'=>'Product',
  'name'=>(string)$p['name'],
  'sku'=>(string)$p['sku'],
  'description'=>trim(strip_tags((string)$p['description'])),
  'color'=>(string)$p['color'],
  'brand'=>['@type'=>'Brand','name'=>'ZillZill Clothes'],
  'offers'=>[
   '@type'=>'Offer',
   'url'=>$ldUrl,
   'priceCurrency'=>'INR',
   'price'=>number_format(((int)$p['price_paise'])/100,2,'.',''),
   'availability'=>$ldAnyIn?'https://schema.org/InStock':'https://schema.org/OutOfStock',
   'itemCondition'=>'https://schema.org/NewCondition',
  ],
 ];
 if($ldImgs)$ldProd['image']=$ldImgs;
 if($ldRating['count']>0){
  $ldProd['aggregateRating']=[
   '@type'=>'AggregateRating',
   'ratingValue'=>round((float)$ldRating['avg'],1),
   'reviewCount'=>(int)$ldRating['count'],
  ];
 }
 $pageJsonLd[]=$ldProd;
}
head($headTitle,false,$pageJsonLd);
?>
<main id="main">
<?php if($page==='home'):?>
<?php if(isset($_SESSION['flash'])):?><div class="wrap"><?php showFlash();?></div><?php endif;?>
<?php $homeCats=topCategories(); ?>
<section class="section wrap home-categories">
 <div class="section-head">
  <div>
   <div class="eyebrow">Shop by category</div>
   <h1>Explore the collection</h1>
  </div>
 </div>
 <div class="cat-slider-wrap">
  <div class="cat-slider-track">
   <?php foreach($homeCats as $hc):
    $cover=$hc['image']!==''?$hc['image']:'/assets/p8.webp';
   ?>
   <a class="cat-slide-card" href="<?=e(categoryUrl($hc))?>">
    <div class="cat-slide-media">
     <img src="<?=e($cover)?>" alt="<?=e($hc['name'])?>" loading="lazy">
    </div>
    <div class="cat-slide-foot">
     <span class="cat-slide-name"><?=e($hc['name'])?></span>
    </div>
   </a>
   <?php endforeach;?>
  </div>
 </div>
</section>
<section class="section wrap"><div class="section-head"><h2>Shop the collection</h2></div><?php $ps=all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 ORDER BY p.created_at DESC,p.id DESC LIMIT 8');if(!$ps):?><div class="empty">Our collection is being prepared. Check back soon.</div><?php else:?><div class="products"><?php foreach($ps as $x)productCard($x);?></div><?php endif;?></section>
<?php $homeRecent=recentlyViewedProducts(0,4); ?>
<section class="section wrap recent-section" data-recent-shelf data-recent-exclude="0" <?=$homeRecent?'':'hidden'?>>
 <div class="section-head"><h2>Recently viewed</h2></div>
 <div class="products" data-recent-grid><?php foreach($homeRecent as $rx)productCard($rx);?></div>
</section>
<?php else: ?><div class="wrap section live-main"><?php showFlash();
switch($page):
case 'category':
 if(!$activeCat):?><h1>Category not found</h1><p>The category you are looking for is unavailable.</p><a class="btn" href="/">Back home</a><?php break;endif;
 $rootCat=$parentCat?:$activeCat;
 $siblingSubs=subCategories((int)$rootCat['id']);
 $catIds=$parentCat?[(int)$activeCat['id']]:categoryTreeIds((int)$activeCat['id']);
 $placeholders=implode(',',array_fill(0,count($catIds),'?'));
 // Collect available filter options from all active products in this category
 $facetRows=all("SELECT color,sizes,price_paise FROM products WHERE active=1 AND category_id IN ({$placeholders})",$catIds);
 $availColors=[];$availSizes=[];$facetMin=null;$facetMax=null;
 foreach($facetRows as $fr){
  $col=trim((string)($fr['color']??''));
  if($col!==''&&!in_array($col,$availColors,true))$availColors[]=$col;
  foreach(array_map('trim',explode(',',(string)($fr['sizes']??''))) as $sz){
   if($sz!==''&&!in_array($sz,$availSizes,true))$availSizes[]=$sz;
  }
  $pr=(int)round(((int)$fr['price_paise'])/100);
  if($facetMin===null||$pr<$facetMin)$facetMin=$pr;
  if($facetMax===null||$pr>$facetMax)$facetMax=$pr;
 }
 sort($availColors);
 $selColors=array_values(array_filter(array_map('trim',is_array($_GET['color']??null)?$_GET['color']:[]),static fn($v)=>$v!==''&&in_array($v,$availColors,true)));
 $selSizes=array_values(array_filter(array_map('trim',is_array($_GET['size']??null)?$_GET['size']:[]),static fn($v)=>$v!==''&&in_array($v,$availSizes,true)));
 $minPriceRaw=trim((string)($_GET['min_price']??''));
 $maxPriceRaw=trim((string)($_GET['max_price']??''));
 $minPrice=($minPriceRaw!==''&&is_numeric($minPriceRaw)&&((int)$minPriceRaw)>=0)?(int)$minPriceRaw:null;
 $maxPrice=($maxPriceRaw!==''&&is_numeric($maxPriceRaw)&&((int)$maxPriceRaw)>=0)?(int)$maxPriceRaw:null;
 $inStock=($_GET['in_stock']??'')==='1';
 $activeFilterCount=count($selColors)+count($selSizes)+($minPrice!==null?1:0)+($maxPrice!==null?1:0)+($inStock?1:0);
 $args=$catIds;
 $whereSql="WHERE p.active=1 AND c.active=1 AND p.category_id IN ({$placeholders})";
 if($selColors){
  $cPh=implode(',',array_fill(0,count($selColors),'?'));
  $whereSql.=" AND p.color IN ({$cPh})";
  $args=array_merge($args,$selColors);
 }
 if($selSizes){
  $sParts=[];
  foreach($selSizes as $sz){
   $sParts[]="CONCAT(',', REPLACE(p.sizes, ', ', ','), ',') LIKE ?";
   $args[]='%,'.$sz.',%';
  }
  $whereSql.=' AND ('.implode(' OR ',$sParts).')';
 }
 if($minPrice!==null){$whereSql.=' AND p.price_paise>=?';$args[]=$minPrice*100;}
 if($maxPrice!==null){$whereSql.=' AND p.price_paise<=?';$args[]=$maxPrice*100;}
 if($inStock){$whereSql.=' AND p.stock>0';}
 $pg=max(1,min(1000,(int)($_GET['pg']??1)));$offset=($pg-1)*24;
 $sort=(string)($_GET['sort']??'new');
 $order=['new'=>'p.id DESC','low'=>'p.price_paise ASC,p.id','high'=>'p.price_paise DESC,p.id','name'=>'p.name ASC,p.id'][$sort]??'p.id DESC';
 $ps=all("SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id {$whereSql} ORDER BY {$order} LIMIT 25 OFFSET {$offset}",$args);
 $more=count($ps)>24;$ps=array_slice($ps,0,24);
 $totalCount=(int)scalar("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id {$whereSql}",$args);
 $inStockCount=(int)scalar("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id {$whereSql} AND p.stock>0",$args);
 $filterQuery=['page'=>'category','slug'=>$activeCat['slug'],'sort'=>$sort];
 if($selColors)$filterQuery['color']=$selColors;
 if($selSizes)$filterQuery['size']=$selSizes;
 if($minPrice!==null)$filterQuery['min_price']=$minPrice;
 if($maxPrice!==null)$filterQuery['max_price']=$maxPrice;
 if($inStock)$filterQuery['in_stock']='1';
 ?>
 <nav class="cat-breadcrumb" aria-label="Breadcrumb">
  <a href="/">Home</a><span>/</span>
  <?php if($parentCat):?>
   <a href="<?=e(categoryUrl($parentCat))?>"><?=e($parentCat['name'])?></a><span>/</span>
   <span><?=e($activeCat['name'])?></span>
  <?php else:?>
   <span><?=e($activeCat['name'])?></span>
  <?php endif;?>
 </nav>
 <div class="cat-header">
  <div class="eyebrow"><?=$parentCat?e($parentCat['name']).' collection':'Category'?></div>
  <h1><?=$parentCat?e($parentCat['name'].' · '.$activeCat['name']):e($activeCat['name'])?></h1>
  <p class="cat-subtitle"><?php if($inStockCount===$totalCount):?><?=$totalCount?> <?=$totalCount===1?'item':'items'?> in stock<?php else:?><?=$totalCount?> <?=$totalCount===1?'product':'products'?> (<?=$inStockCount?> in stock)<?php endif;?></p>
 </div>
 <?php if($siblingSubs&&!$parentCat):?>
  <section class="subcat-showcase" aria-label="<?=e($rootCat['name'])?> subcategories">
   <div class="cat-slider-wrap">
    <div class="cat-slider-track">
     <?php foreach($siblingSubs as $sc):
      $scCover=$sc['image']!==''?$sc['image']:'/assets/p8.webp';
     ?>
     <a class="cat-slide-card" href="<?=e(categoryUrl($sc))?>">
      <div class="cat-slide-media">
       <img src="<?=e($scCover)?>" alt="<?=e($sc['name'])?>" loading="lazy">
      </div>
      <div class="cat-slide-foot">
       <span class="cat-slide-name"><?=e($sc['name'])?></span>
      </div>
     </a>
     <?php endforeach;?>
    </div>
   </div>
  </section>
 <?php endif;?>
 <div class="cat-controls-bar">
  <button type="button" class="cat-filter-trigger <?=$activeFilterCount?'is-active':''?>" data-filter-open aria-controls="cat-filter-modal" aria-expanded="false">
   <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
   <span>Filter</span>
   <?php if($activeFilterCount):?><span class="cat-filter-count"><?=$activeFilterCount?></span><?php endif;?>
  </button>
  <form class="cat-sort-form" method="get" action="/">
   <input type="hidden" name="page" value="category">
   <input type="hidden" name="slug" value="<?=e((string)$activeCat['slug'])?>">
   <?php foreach($selColors as $sc):?><input type="hidden" name="color[]" value="<?=e($sc)?>"><?php endforeach;?>
   <?php foreach($selSizes as $ss):?><input type="hidden" name="size[]" value="<?=e($ss)?>"><?php endforeach;?>
   <?php if($minPrice!==null):?><input type="hidden" name="min_price" value="<?=$minPrice?>"><?php endif;?>
   <?php if($maxPrice!==null):?><input type="hidden" name="max_price" value="<?=$maxPrice?>"><?php endif;?>
   <?php if($inStock):?><input type="hidden" name="in_stock" value="1"><?php endif;?>
   <label class="cat-sort-label"><span>Sort</span><select name="sort" data-auto-submit aria-label="Sort products"><?php foreach(['new'=>'Newest','low'=>'Price: low to high','high'=>'Price: high to low','name'=>'Name'] as $key=>$label):?><option value="<?=$key?>" <?=$key===$sort?'selected':''?>><?=$label?></option><?php endforeach;?></select></label>
  </form>
 </div>
 <div class="cat-filter-modal" id="cat-filter-modal" role="dialog" aria-modal="true" aria-labelledby="cat-filter-title" hidden>
  <div class="cat-filter-sheet">
   <div class="cat-filter-head">
    <h2 id="cat-filter-title">Filter <?=e($activeCat['name'])?></h2>
    <button type="button" class="cat-filter-close" data-filter-close aria-label="Close filters"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
   </div>
   <form class="cat-filter-form" method="get" action="/">
    <input type="hidden" name="page" value="category">
    <input type="hidden" name="slug" value="<?=e((string)$activeCat['slug'])?>">
    <input type="hidden" name="sort" value="<?=e($sort)?>">
    <div class="cat-filter-body">
     <?php if($availSizes):?>
     <fieldset class="cat-filter-group">
      <legend>Size</legend>
      <div class="filter-chip-grid">
       <?php foreach($availSizes as $sz):$chk=in_array($sz,$selSizes,true);?>
       <label class="filter-chip"><input type="checkbox" name="size[]" value="<?=e($sz)?>" <?=$chk?'checked':''?>><span><?=e($sz)?></span></label>
       <?php endforeach;?>
      </div>
     </fieldset>
     <?php endif;?>
     <?php if($availColors):?>
     <fieldset class="cat-filter-group">
      <legend>Color</legend>
      <div class="filter-chip-grid">
       <?php foreach($availColors as $col):$chk=in_array($col,$selColors,true);?>
       <label class="filter-chip"><input type="checkbox" name="color[]" value="<?=e($col)?>" <?=$chk?'checked':''?>><span><?=e($col)?></span></label>
       <?php endforeach;?>
      </div>
     </fieldset>
     <?php endif;?>
     <fieldset class="cat-filter-group">
      <legend>Price (&#8377;)</legend>
      <div class="filter-price-row">
       <label>Min<input type="number" name="min_price" min="0" step="100" value="<?=$minPrice!==null?$minPrice:''?>" placeholder="<?=$facetMin!==null?$facetMin:'0'?>"></label>
       <label>Max<input type="number" name="max_price" min="0" step="100" value="<?=$maxPrice!==null?$maxPrice:''?>" placeholder="<?=$facetMax!==null?$facetMax:'5000'?>"></label>
      </div>
     </fieldset>
     <fieldset class="cat-filter-group">
      <legend>Availability</legend>
      <label class="filter-check-row"><input type="checkbox" name="in_stock" value="1" <?=$inStock?'checked':''?>><span>In stock only</span></label>
     </fieldset>
    </div>
    <div class="cat-filter-foot">
     <a class="btn light" href="<?=e(categoryUrl($activeCat).($sort!=='new'?'&sort='.rawurlencode($sort):''))?>">Clear all</a>
     <button type="submit" class="btn">Apply</button>
    </div>
   </form>
  </div>
 </div>
 <?php if(!$ps):?><div class="empty">No products match your filters.<?php if($activeFilterCount):?> <a class="textlink" href="<?=e(categoryUrl($activeCat))?>">Clear filters</a><?php endif;?></div><?php else:?><div class="products"><?php foreach($ps as $x)productCard($x);?></div><?php endif;?>
 <div class="pager"><?php $base='/?'.http_build_query($filterQuery);if($pg>1):?><a class="btn light" href="<?=e($base.'&pg='.($pg-1))?>">Previous</a><?php endif;if($more):?><a class="btn light" href="<?=e($base.'&pg='.($pg+1))?>">Next</a><?php endif;?></div>
 <?php break;
case 'shop':
 $category=max(0,(int)($_GET['category']??0));
 $search=substr(trim((string)($_GET['q']??'')),0,100);
 $exactSearch=($_GET['exact']??'')==='1';
 $prevQ=substr(trim((string)($_GET['prev_q']??'')),0,100);
 $prevAuto=max(0,(int)($_GET['auto_cat']??0));
 if($prevAuto>0&&$category===$prevAuto&&strtolower($search)!==strtolower($prevQ))$category=0;
 $buildShopBase=static function(string $qStr,int $catId): array {
  $sm=catalogResolveSmartSearch($qStr,$catId);
  $eCat=$sm['category_id'];
  $aCat=$sm['auto_category'];
  $bArgs=[];$bWhere='WHERE p.active=1 AND c.active=1';
  if($eCat){$cIds=categoryTreeIds($eCat);$ph=implode(',',array_fill(0,count($cIds),'?'));$bWhere.=" AND p.category_id IN ({$ph})";$bArgs=array_merge($bArgs,$cIds);}
  if($sm['remaining_tokens']){[$sClause,$sArgs]=catalogSearchClause($qStr,$sm['remaining_tokens']);$bWhere.=$sClause;$bArgs=array_merge($bArgs,$sArgs);}
  elseif($qStr!==''&&!$aCat){[$sClause,$sArgs]=catalogSearchClause($qStr);$bWhere.=$sClause;$bArgs=array_merge($bArgs,$sArgs);}
  return [$sm,$eCat,$aCat,$bWhere,$bArgs];
 };
 $effectiveSearch=$search;
 $autoCorrectedTo=null;
 [$smart,$effectiveCat,$autoCat,$baseWhere,$baseArgs]=$buildShopBase($effectiveSearch,$category);

 // Collect filter facets from base search/category result set
 $facetRows=all("SELECT p.color,p.sizes,p.price_paise FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id {$baseWhere}",$baseArgs);
 $didYouMean=$search!==''?suggestSearchQuery($search):null;
 if(!$facetRows&&!$exactSearch&&$didYouMean!==null&&strtolower($didYouMean)!==strtolower($search)){
  [$fbSmart,$fbCat,$fbAuto,$fbWhere,$fbArgs]=$buildShopBase($didYouMean,$category);
  $fbFacets=all("SELECT p.color,p.sizes,p.price_paise FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id {$fbWhere}",$fbArgs);
  if($fbFacets){
   $smart=$fbSmart;$effectiveCat=$fbCat;$autoCat=$fbAuto;$baseWhere=$fbWhere;$baseArgs=$fbArgs;$facetRows=$fbFacets;
   $effectiveSearch=$didYouMean;$autoCorrectedTo=$didYouMean;
  }
 }
 $availColors=[];$availSizes=[];$facetMin=null;$facetMax=null;
 foreach($facetRows as $fr){
  $col=trim((string)($fr['color']??''));
  if($col!==''&&!in_array($col,$availColors,true))$availColors[]=$col;
  foreach(array_map('trim',explode(',',(string)($fr['sizes']??''))) as $sz){
   if($sz!==''&&!in_array($sz,$availSizes,true))$availSizes[]=$sz;
  }
  $pr=(int)round(((int)$fr['price_paise'])/100);
  if($facetMin===null||$pr<$facetMin)$facetMin=$pr;
  if($facetMax===null||$pr>$facetMax)$facetMax=$pr;
 }
 sort($availColors);
 $selColors=array_values(array_filter(array_map('trim',is_array($_GET['color']??null)?$_GET['color']:[]),static fn($v)=>$v!==''&&in_array($v,$availColors,true)));
 $selSizes=array_values(array_filter(array_map('trim',is_array($_GET['size']??null)?$_GET['size']:[]),static fn($v)=>$v!==''&&in_array($v,$availSizes,true)));
 $minPriceRaw=trim((string)($_GET['min_price']??''));
 $maxPriceRaw=trim((string)($_GET['max_price']??''));
 $minPrice=($minPriceRaw!==''&&is_numeric($minPriceRaw)&&((int)$minPriceRaw)>=0)?(int)$minPriceRaw:null;
 $maxPrice=($maxPriceRaw!==''&&is_numeric($maxPriceRaw)&&((int)$maxPriceRaw)>=0)?(int)$maxPriceRaw:null;
 $inStock=($_GET['in_stock']??'')==='1';
 $activeFilterCount=count($selColors)+count($selSizes)+($minPrice!==null?1:0)+($maxPrice!==null?1:0)+($inStock?1:0);

 $args=$baseArgs;$whereSql=$baseWhere;
 if($selColors){$cPh=implode(',',array_fill(0,count($selColors),'?'));$whereSql.=" AND p.color IN ({$cPh})";$args=array_merge($args,$selColors);}
 if($selSizes){
  $sParts=[];
  foreach($selSizes as $sz){$sParts[]="CONCAT(',', REPLACE(p.sizes, ', ', ','), ',') LIKE ?";$args[]='%,'.$sz.',%';}
  $whereSql.=' AND ('.implode(' OR ',$sParts).')';
 }
 if($minPrice!==null){$whereSql.=' AND p.price_paise>=?';$args[]=$minPrice*100;}
 if($maxPrice!==null){$whereSql.=' AND p.price_paise<=?';$args[]=$maxPrice*100;}
 if($inStock){$whereSql.=' AND p.stock>0';}

 $pg=max(1,min(1000,(int)($_GET['pg']??1)));$offset=($pg-1)*24;
 $sort=(string)($_GET['sort']??'new');
 $order=['new'=>'p.id DESC','low'=>'p.price_paise ASC,p.id','high'=>'p.price_paise DESC,p.id','name'=>'p.name ASC,p.id'][$sort]??'p.id DESC';
 $sql='SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id '.$whereSql;
 $ps=all($sql.' ORDER BY '.$order.' LIMIT 25 OFFSET '.$offset,$args);
 $more=count($ps)>24;$ps=array_slice($ps,0,24);
 $shopTotal=(int)scalar('SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id '.$whereSql,$args);
 $shopInStock=(int)scalar('SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id '.$whereSql.' AND p.stock>0',$args);
 $shopRootCat=null;$shopSubs=[];
 if($effectiveCat){
  $selCat=findCategoryById($effectiveCat);
  if($selCat){
   $shopRootCat=!empty($selCat['parent_id'])?findCategoryById((int)$selCat['parent_id']):$selCat;
   if($shopRootCat)$shopSubs=subCategories((int)$shopRootCat['id']);
  }
 }
 $shopFilterQuery=['page'=>'shop','category'=>$effectiveCat,'q'=>$search,'sort'=>$sort];
 if($selColors)$shopFilterQuery['color']=$selColors;
 if($selSizes)$shopFilterQuery['size']=$selSizes;
 if($minPrice!==null)$shopFilterQuery['min_price']=$minPrice;
 if($maxPrice!==null)$shopFilterQuery['max_price']=$maxPrice;
 if($inStock)$shopFilterQuery['in_stock']='1';
 ?>
 <h1><?=$search!==''?'Search: '.e($search):'Shop the collection'?></h1>
 <p class="cat-subtitle"><?php if($shopInStock===$shopTotal):?><?=$shopTotal?> <?=$shopTotal===1?'item':'items'?> in stock<?php else:?><?=$shopTotal?> <?=$shopTotal===1?'product':'products'?> (<?=$shopInStock?> in stock)<?php endif;?></p>
 <?php if($autoCorrectedTo!==null):?>
 <div class="did-you-mean">Showing results for <strong><?=e($autoCorrectedTo)?></strong>. Search instead for <a class="textlink" href="<?=e('/?'.http_build_query(['page'=>'shop','q'=>$search,'sort'=>$sort,'exact'=>'1']))?>"><?=e($search)?></a></div>
 <?php elseif($didYouMean):?>
 <div class="did-you-mean">Did you mean <a class="textlink" href="<?=e('/?'.http_build_query(['page'=>'shop','q'=>$didYouMean,'sort'=>$sort]))?>"><strong><?=e($didYouMean)?></strong></a>?</div>
 <?php endif;?>
 <div class="cat-controls-bar">
  <button type="button" class="cat-filter-trigger <?=$activeFilterCount?'is-active':''?>" data-filter-open aria-controls="cat-filter-modal" aria-expanded="false">
   <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
   <span>Filter</span>
   <?php if($activeFilterCount>0):?><span class="cat-filter-count"><?=$activeFilterCount?></span><?php endif;?>
  </button>
  <form class="cat-sort-form" method="get" action="/">
   <input type="hidden" name="page" value="shop">
   <input type="hidden" name="category" value="<?=$effectiveCat?>">
   <input type="hidden" name="q" value="<?=e($search)?>">
   <?php foreach($selColors as $scVal):?><input type="hidden" name="color[]" value="<?=e($scVal)?>"><?php endforeach;?>
   <?php foreach($selSizes as $ssVal):?><input type="hidden" name="size[]" value="<?=e($ssVal)?>"><?php endforeach;?>
   <?php if($minPrice!==null):?><input type="hidden" name="min_price" value="<?=$minPrice?>"><?php endif;?>
   <?php if($maxPrice!==null):?><input type="hidden" name="max_price" value="<?=$maxPrice?>"><?php endif;?>
   <?php if($inStock):?><input type="hidden" name="in_stock" value="1"><?php endif;?>
   <label class="cat-sort-label"><span>Sort</span><select name="sort" data-auto-submit aria-label="Sort products"><?php foreach(['new'=>'Newest','low'=>'Price: low to high','high'=>'Price: high to low','name'=>'Name'] as $key=>$label):?><option value="<?=$key?>" <?=$key===$sort?'selected':''?>><?=$label?></option><?php endforeach;?></select></label>
  </form>
 </div>
 <div class="cat-filter-modal" id="cat-filter-modal" role="dialog" aria-modal="true" aria-labelledby="cat-filter-title" hidden>
  <div class="cat-filter-sheet">
   <div class="cat-filter-head">
    <h2 id="cat-filter-title">Filter results</h2>
    <button type="button" class="cat-filter-close" data-filter-close aria-label="Close filters"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
   </div>
   <form class="cat-filter-form" method="get" action="/">
    <input type="hidden" name="page" value="shop">
    <input type="hidden" name="category" value="<?=$effectiveCat?>">
    <input type="hidden" name="q" value="<?=e($search)?>">
    <input type="hidden" name="sort" value="<?=e($sort)?>">
    <div class="cat-filter-body">
     <?php if($availSizes):?>
     <fieldset class="cat-filter-group"><legend>Size</legend><div class="filter-chip-grid"><?php foreach($availSizes as $sz):?><label class="filter-chip"><input type="checkbox" name="size[]" value="<?=e($sz)?>" <?=in_array($sz,$selSizes,true)?'checked':''?>><span><?=e($sz)?></span></label><?php endforeach;?></div></fieldset>
     <?php endif;?>
     <?php if($availColors):?>
     <fieldset class="cat-filter-group"><legend>Color</legend><div class="filter-chip-grid"><?php foreach($availColors as $col):?><label class="filter-chip"><input type="checkbox" name="color[]" value="<?=e($col)?>" <?=in_array($col,$selColors,true)?'checked':''?>><span><?=e($col)?></span></label><?php endforeach;?></div></fieldset>
     <?php endif;?>
     <fieldset class="cat-filter-group"><legend>Price (&#8377;)</legend><div class="filter-price-row"><label>Min<input type="number" name="min_price" min="0" step="100" value="<?=$minPrice!==null?$minPrice:''?>" placeholder="<?=$facetMin!==null?$facetMin:'0'?>"></label><label>Max<input type="number" name="max_price" min="0" step="100" value="<?=$maxPrice!==null?$maxPrice:''?>" placeholder="<?=$facetMax!==null?$facetMax:'5000'?>"></label></div></fieldset>
     <fieldset class="cat-filter-group"><legend>Availability</legend><label class="filter-check-row"><input type="checkbox" name="in_stock" value="1" <?=$inStock?'checked':''?>><span>In stock only</span></label></fieldset>
    </div>
    <div class="cat-filter-foot"><a class="btn light" href="<?=e('/?'.http_build_query(['page'=>'shop','category'=>$effectiveCat,'q'=>$search,'sort'=>$sort]))?>">Clear all</a><button type="submit" class="btn">Apply</button></div>
   </form>
  </div>
 </div>
 <?php if(!$ps):?><div class="empty">No products found.<?php if($didYouMean):?> Try searching for <a class="textlink" href="<?=e('/?'.http_build_query(['page'=>'shop','q'=>$didYouMean]))?>"><?=e($didYouMean)?></a>.<?php endif;?></div><?php else:?><div class="products"><?php foreach($ps as $x)productCard($x);?></div><?php endif;?><div class="pager"><?php $base='/?'.http_build_query($shopFilterQuery);if($pg>1):?><a class="btn light" href="<?=e($base.'&pg='.($pg-1))?>">Previous</a><?php endif;if($more):?><a class="btn light" href="<?=e($base.'&pg='.($pg+1))?>">Next</a><?php endif;?></div><?php break;
case 'product':
 if(!$p):?><h1>Product unavailable</h1><a class="btn" href="/?page=shop">Back to shop</a><?php break;endif;
 recordRecentlyViewed((int)$p['id']);
 $pCat=findCategoryById((int)$p['category_id']);
 $pParent=$pCat&&!empty($pCat['parent_id'])?findCategoryById((int)$pCat['parent_id']):null;
 $pImgs=productImages($p);
 $sizeStock=productSizeStock($p);
 $ratingStats=productRatingStats((int)$p['id']);
 $reviews=productReviews((int)$p['id'],30);
 $sizeChart=productSizeChart($p,$pCat,$pParent);
 $lookItems=completeTheLookProducts($p,3);
 $relatedItems=relatedProducts($p,4);
 $recentItems=recentlyViewedProducts((int)$p['id'],4);
 $disc=($p['compare_paise']>$p['price_paise'])?(int)round((($p['compare_paise']-$p['price_paise'])/$p['compare_paise'])*100):0;
 $reqSize=trim((string)($_GET['size']??''));
 $selectedSize='';$selectedStock=-1;
 if($reqSize!==''&&isset($sizeStock[$reqSize])){
  $selectedSize=$reqSize;$selectedStock=(int)$sizeStock[$reqSize]['stock'];
 }elseif(count($sizeStock)===1){
  $onlyKey=(string)array_key_first($sizeStock);
  $selectedSize=$onlyKey;$selectedStock=(int)$sizeStock[$onlyKey]['stock'];
 }
 $anyInStock=false;foreach($sizeStock as $szInfo){if($szInfo['stock']>0){$anyInStock=true;break;}}
 $allOut=!$anyInStock||($selectedSize!==''&&$selectedStock<=0);
 $inWishlist=$u&&one('SELECT product_id FROM wishlist WHERE user_id=? AND product_id=?',[$u['id'],$p['id']]);
 $shareUrl=rtrim((string)($config['site_url']??''),'/').'/?page=product&id='.(int)$p['id'];
 $totalLookPaise=(int)$p['price_paise'];foreach($lookItems as $li)$totalLookPaise+=(int)$li['price_paise'];
 ?>
 <div data-track-recent="<?=(int)$p['id']?>" hidden></div>
 <?php if($pCat):?>
 <nav class="cat-breadcrumb" aria-label="Breadcrumb">
  <a href="/">Home</a><span>/</span>
  <?php if($pParent):?><a href="<?=e(categoryUrl($pParent))?>"><?=e($pParent['name'])?></a><span>/</span><?php endif;?>
  <a href="<?=e(categoryUrl($pCat))?>"><?=e($pCat['name'])?></a><span>/</span>
  <span><?=e($p['name'])?></span>
 </nav>
 <?php endif;?>
 <div class="product-live pdp-layout">
  <div class="pdp-gallery" data-gallery>
   <div class="pdp-stage" data-zoom-stage>
    <img class="detail-img pdp-main-img" id="pdp-main-img" src="<?=e($pImgs[0]['url'])?>" alt="<?=e($pImgs[0]['alt'])?>" data-zoom-img>
    <?php if(count($pImgs)>1):?>
    <button type="button" class="pdp-nav pdp-prev" data-gallery-prev aria-label="Previous image"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
    <button type="button" class="pdp-nav pdp-next" data-gallery-next aria-label="Next image"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
    <span class="pdp-counter" data-gallery-counter>1 / <?=count($pImgs)?></span>
    <?php endif;?>
    <button type="button" class="pdp-zoom-btn" data-lightbox-open aria-label="Zoom product image">
     <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/></svg>
     <span>Zoom</span>
    </button>
   </div>
   <?php if(count($pImgs)>1):?>
   <div class="pdp-thumbs" role="list" aria-label="Product gallery thumbnails">
    <?php foreach($pImgs as $imgIdx=>$im):?>
    <button type="button" class="pdp-thumb <?=$imgIdx===0?'is-active':''?>" data-gallery-thumb="<?=$imgIdx?>" data-src="<?=e($im['url'])?>" data-alt="<?=e($im['alt'])?>" aria-label="View image <?=$imgIdx+1?>">
     <img src="<?=e($im['url'])?>" alt="<?=e($im['alt'])?>">
    </button>
    <?php endforeach;?>
   </div>
   <?php endif;?>
  </div>

  <div class="pdp-info">
   <div class="pdp-top-meta">
    <span class="eyebrow"><?=e($p['sku'])?></span>
    <div class="pdp-share-wrap">
     <button type="button" class="pdp-share-btn" data-share-trigger data-share-title="<?=e($p['name'].' | ZillZill Clothes')?>" data-share-url="<?=e($shareUrl)?>" aria-expanded="false">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
      <span>Share</span>
     </button>
     <div class="pdp-share-menu" data-share-menu hidden>
      <button type="button" data-share-copy="<?=e($shareUrl)?>">Copy product link</button>
      <a href="<?=e('https://wa.me/?text='.rawurlencode($p['name'].' — '.$shareUrl))?>" target="_blank" rel="noopener">Share on WhatsApp</a>
      <a href="<?=e('https://twitter.com/intent/tweet?text='.rawurlencode($p['name']).'&url='.rawurlencode($shareUrl))?>" target="_blank" rel="noopener">Share on X</a>
     </div>
    </div>
   </div>

   <h1 class="pdp-title"><?=e($p['name'])?></h1>

   <?php if($ratingStats['count']>0):?>
   <a class="pdp-rating-link" href="#reviews">
    <?=renderStars($ratingStats['avg'])?>
    <strong><?=e(number_format($ratingStats['avg'],1))?></strong>
    <span>(<?=$ratingStats['count']?> <?=$ratingStats['count']===1?'review':'reviews'?>)</span>
   </a>
   <?php endif;?>

   <div class="pdp-price-row">
    <span class="price"><?=money($p['price_paise'])?></span>
    <?php if($p['compare_paise']>$p['price_paise']):?><del><?=money($p['compare_paise'])?></del><?php endif;?>
    <?php if($disc>=5):?><span class="pdp-discount-badge"><?=$disc?>% OFF</span><?php endif;?>
   </div>
   <p class="pdp-tax-note">Inclusive of all taxes · Colour: <strong><?=e($p['color'])?></strong></p>

   <div class="pdp-size-section" data-size-selector>
    <div class="pdp-size-head">
     <span class="pdp-size-label">Select size</span>
     <button type="button" class="pdp-sizechart-btn" data-sizechart-open>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8h18v8H3zM7 8v3M11 8v4M15 8v3M19 8v4"/></svg>
      <span>Size chart</span>
     </button>
    </div>
    <div class="size-pill-grid" role="radiogroup" aria-label="Choose size">
     <?php foreach($sizeStock as $szKey=>$szInfo):
      $isSel=($selectedSize!==''&&$szKey===$selectedSize);
      $isOos=($szInfo['stock']<=0);
      $isLow=($szInfo['status']==='low');
     ?>
     <button type="button" class="size-pill <?=$isSel?'is-selected':''?> <?=$isOos?'is-oos':''?> <?=$isLow?'is-low':''?>" data-size-pill data-size="<?=e($szKey)?>" data-stock="<?=(int)$szInfo['stock']?>" data-status="<?=e($szInfo['status'])?>" role="radio" aria-checked="<?=$isSel?'true':'false'?>">
      <span class="size-pill-code"><?=e($szKey)?></span>
      <?php if($isOos):?><span class="size-pill-sub">Out</span><?php elseif($isLow):?><span class="size-pill-sub"><?=(int)$szInfo['stock']?> left</span><?php endif;?>
     </button>
     <?php endforeach;?>
    </div>
    <p class="pdp-stock-status <?=$selectedSize===''?($anyInStock?'':'is-out'):($selectedStock<=0?'is-out':($selectedStock<=3?'is-low':'is-in'))?>" id="pdp-stock-status">
     <?php if($selectedSize===''):?><?=$anyInStock?'Select a size to check availability.':'Currently sold out across all sizes. Select a size for restock alerts.'?><?php elseif($selectedStock<=0):?>Size <?=e($selectedSize)?> is currently out of stock.<?php elseif($selectedStock<=3):?>Hurry — only <?=$selectedStock?> left in size <?=e($selectedSize)?>.<?php else:?>In stock (<?=$selectedStock?> available in size <?=e($selectedSize)?>) · Ready to ship<?php endif;?>
    </p>
   </div>

   <form method="post" class="formbox pdp-add-form" id="pdp-add-form" <?=$allOut?'hidden':''?>>
    <?php action('add')?>
    <input type="hidden" name="id" value="<?=$p['id']?>">
    <input type="hidden" name="size" id="pdp-size-input" value="<?=e($selectedSize)?>">
    <div class="pdp-buy-row">
     <label class="pdp-qty-label">Qty<input type="number" name="qty" id="pdp-qty-input" value="1" min="1" max="<?=max(1,min(20,$selectedStock>0?$selectedStock:1))?>" required></label>
     <button type="submit" class="btn pdp-add-btn" id="pdp-add-btn" <?=$allOut?'disabled':''?>>Add to bag</button>
    </div>
    <button type="submit" name="buy_now" value="1" class="btn pdp-buy-now-btn" id="pdp-buy-now-btn" <?=$allOut?'disabled':''?>>Buy now</button>
   </form>

   <div class="pdp-bis-box" id="pdp-bis-box" <?=$allOut?'':'hidden'?>>
    <strong>Notify me when back in stock</strong>
    <p class="small">Enter your email to get an instant alert when size <span id="pdp-bis-size-label"><?=e($selectedSize)?></span> is restocked.</p>
    <form method="post" class="pdp-bis-form">
     <?php action('back_in_stock')?>
     <input type="hidden" name="id" value="<?=$p['id']?>">
     <input type="hidden" name="size" id="pdp-bis-size-input" value="<?=e($selectedSize)?>">
     <input type="email" name="email" value="<?=e($u['email']??'')?>" placeholder="you@example.com" required maxlength="254" aria-label="Email for restock alert">
     <button type="submit" class="btn">Notify me</button>
    </form>
   </div>

   <details class="pdp-alert-details">
    <summary>Get a price-drop alert for this item</summary>
    <form method="post" class="pdp-bis-form">
     <?php action('price_drop')?>
     <input type="hidden" name="id" value="<?=$p['id']?>">
     <input type="email" name="email" value="<?=e($u['email']??'')?>" placeholder="you@example.com" required maxlength="254" aria-label="Email for price-drop alert">
     <button type="submit" class="btn light">Alert me</button>
    </form>
   </details>

   <form method="post" class="pdp-wish-form">
    <?php action('wish')?>
    <input type="hidden" name="id" value="<?=$p['id']?>">
    <button class="btn light pdp-wish-btn"><?=$inWishlist?'Saved in wishlist ♥':'Save to wishlist'?></button>
   </form>

   <div class="pdp-pin-box">
    <div class="pdp-pin-head">
     <strong>Check delivery &amp; COD availability</strong>
    </div>
    <form class="pdp-pin-form" data-pin-form data-subtotal="<?=(int)$p['price_paise']?>" novalidate>
     <input type="text" name="pin" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" placeholder="Enter 6-digit PIN code" aria-label="Indian PIN code" required>
     <button type="submit" class="btn light">Check</button>
    </form>
    <div class="pdp-pin-result" data-pin-result hidden></div>
   </div>

   <div class="pdp-desc-box">
    <h3>Product details</h3>
    <p><?=nl2br(e($p['description']))?></p>
   </div>
  </div>
 </div>

 <?php if($lookItems):?>
 <section class="pdp-section look-section">
  <div class="section-head">
   <div>
    <div class="eyebrow">Styled pairing</div>
    <h2>Complete the look</h2>
   </div>
   <div class="look-total">Full look: <strong><?=money($totalLookPaise)?></strong></div>
  </div>
  <div class="look-grid">
   <?php foreach($lookItems as $li):
    $liSizes=sizes($li);
    $liFirst=$liSizes[0]??'One Size';
   ?>
   <article class="look-card">
    <a class="look-photo" href="/?page=product&id=<?=(int)$li['id']?>"><img loading="lazy" src="<?=e($li['image'])?>" alt="<?=e($li['name'])?>"></a>
    <div class="look-body">
     <a class="name" href="/?page=product&id=<?=(int)$li['id']?>"><?=e($li['name'])?></a>
     <div class="small"><?=e($li['color'])?></div>
     <div class="price"><?=money($li['price_paise'])?></div>
     <div class="look-actions">
      <button type="button" class="btn light look-qv-btn" data-quickview="<?=(int)$li['id']?>">Quick view</button>
      <a class="textlink" href="/?page=product&id=<?=(int)$li['id']?>">Details</a>
     </div>
    </div>
   </article>
   <?php endforeach;?>
  </div>
 </section>
 <?php endif;?>

 <section class="pdp-section reviews-section" id="reviews">
  <div class="section-head">
   <div>
    <div class="eyebrow">Customer feedback</div>
    <h2>Ratings &amp; verified reviews</h2>
   </div>
  </div>
  <div class="reviews-layout">
   <div class="reviews-summary">
    <div class="reviews-score">
     <strong><?=$ratingStats['count']?e(number_format($ratingStats['avg'],1)):'—'?></strong>
     <?=renderStars($ratingStats['avg'])?>
     <span class="small"><?=$ratingStats['count']?> <?=$ratingStats['count']===1?'review':'reviews'?></span>
    </div>
    <div class="reviews-bars">
     <?php for($st=5;$st>=1;$st--):
      $cnt=$ratingStats['dist'][$st]??0;
      $pct=$ratingStats['count']>0?(int)round(($cnt/$ratingStats['count'])*100):0;
     ?>
     <div class="rbar-row">
      <span><?=$st?> ★</span>
      <div class="rbar-track"><div class="rbar-fill" data-width="<?=$pct?>"></div></div>
      <span class="rbar-cnt"><?=$cnt?></span>
     </div>
     <?php endfor;?>
    </div>
    <form method="post" class="formbox review-form">
     <h3>Write a review</h3>
     <?php action('review_submit')?>
     <input type="hidden" name="id" value="<?=(int)$p['id']?>">
     <div class="star-picker" data-star-picker>
      <span class="small">Your rating</span>
      <div class="star-picker-btns">
       <?php for($rVal=1;$rVal<=5;$rVal++):?>
       <label class="star-pick-item"><input type="radio" name="rating" value="<?=$rVal?>" required><span><?=$rVal?> ★</span></label>
       <?php endfor;?>
      </div>
     </div>
     <?php if(!$u):?>
      <?php field('reviewer_name','Your name','','text',true,120);?>
      <?php field('reviewer_email','Your email (used to verify purchase)','','email',true,254);?>
     <?php endif;?>
     <?php field('title','Review headline','','text',false,160);?>
     <label>Your review<textarea name="body" required maxlength="2000" placeholder="Share how it fits, feels, and wears..."></textarea></label>
     <button type="submit" class="btn">Submit review</button>
    </form>
   </div>
   <div class="reviews-list">
    <?php if(!$reviews):?>
     <div class="empty">No reviews yet. Be the first to review <?=e($p['name'])?>.</div>
    <?php else:foreach($reviews as $rv):?>
     <article class="review-card">
      <div class="review-card-head">
       <div>
        <?=renderStars((float)$rv['rating'],true)?>
        <?php if($rv['title']!==''):?><strong><?=e($rv['title'])?></strong><?php endif;?>
       </div>
       <?php if(!empty($rv['verified_purchase'])):?><span class="verified-badge">✓ Verified buyer</span><?php endif;?>
      </div>
      <p><?=nl2br(e($rv['body']))?></p>
      <div class="review-card-foot">
       <span><?=e($rv['reviewer_name'])?></span>
       <span><?=e(substr((string)$rv['created_at'],0,10))?></span>
      </div>
     </article>
    <?php endforeach;endif;?>
   </div>
  </div>
 </section>

 <?php if($relatedItems):?>
 <section class="pdp-section">
  <div class="section-head">
   <h2>Related products</h2>
   <?php if($pCat):?><a class="textlink" href="<?=e(categoryUrl($pCat))?>">View all <?=e($pCat['name'])?></a><?php endif;?>
  </div>
  <div class="products"><?php foreach($relatedItems as $rel)productCard($rel);?></div>
 </section>
 <?php endif;?>

 <section class="pdp-section recent-section" data-recent-shelf data-recent-exclude="<?=(int)$p['id']?>" <?=$recentItems?'':'hidden'?>>
  <div class="section-head"><h2>Recently viewed</h2></div>
  <div class="products" data-recent-grid><?php foreach($recentItems as $rx)productCard($rx);?></div>
 </section>

 <div class="zz-modal" id="size-chart-modal" role="dialog" aria-modal="true" aria-labelledby="size-chart-title" hidden>
  <div class="zz-modal-panel sizechart-panel">
   <div class="cat-filter-head">
    <h2 id="size-chart-title"><?=e($sizeChart['title'])?></h2>
    <button type="button" class="cat-filter-close" data-sizechart-close aria-label="Close size chart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
   </div>
   <div class="sizechart-body">
    <div class="sizechart-unit-bar">
     <span class="small">Unit:</span>
     <button type="button" class="unit-btn is-active" data-unit-toggle="in">Inches</button>
     <button type="button" class="unit-btn" data-unit-toggle="cm">CM</button>
    </div>
    <div class="table-scroll">
     <table class="admin-table sizechart-table" data-unit-table="in">
      <thead><tr><?php foreach($sizeChart['headers'] as $h):?><th><?=e($h)?></th><?php endforeach;?></tr></thead>
      <tbody><?php foreach($sizeChart['rows_in'] as $row):?><tr><?php foreach($row as $cell):?><td><?=e($cell)?></td><?php endforeach;?></tr><?php endforeach;?></tbody>
     </table>
     <table class="admin-table sizechart-table" data-unit-table="cm" hidden>
      <thead><tr><?php foreach($sizeChart['headers'] as $h):?><th><?=e($h)?></th><?php endforeach;?></tr></thead>
      <tbody><?php foreach($sizeChart['rows_cm'] as $row):?><tr><?php foreach($row as $cell):?><td><?=e($cell)?></td><?php endforeach;?></tr><?php endforeach;?></tbody>
     </table>
    </div>
    <p class="small sizechart-note"><?=e($sizeChart['note'])?></p>
   </div>
  </div>
 </div>

 <div class="zz-modal lightbox-modal" id="pdp-lightbox" role="dialog" aria-modal="true" aria-label="Zoomed product image" hidden>
  <button type="button" class="lightbox-close" data-lightbox-close aria-label="Close zoom"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  <?php if(count($pImgs)>1):?>
  <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="Previous image"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
  <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="Next image"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
  <?php endif;?>
  <div class="lightbox-stage" data-lightbox-stage>
   <img id="pdp-lightbox-img" src="<?=e($pImgs[0]['url'])?>" alt="<?=e($pImgs[0]['alt'])?>">
  </div>
  <div class="lightbox-hint">Click or tap image to toggle 2× zoom</div>
 </div>
 <div class="pdp-sticky-bar" id="pdp-sticky-bar">
  <div class="pdp-sticky-price">
   <strong><?=money($p['price_paise'])?></strong>
   <span id="pdp-sticky-size"><?=$selectedSize!==''?'Size '.e($selectedSize):'Choose size'?></span>
  </div>
  <div class="pdp-sticky-actions">
   <button type="button" class="btn light pdp-sticky-cta" id="pdp-sticky-cta"><?=$allOut?'Notify me':'Add to bag'?></button>
   <button type="button" class="btn pdp-sticky-buy" id="pdp-sticky-buy" <?=$allOut?'hidden':''?>>Buy now</button>
  </div>
 </div>
 <link rel="stylesheet" href="/assets/buy-now.css">
 <script defer src="/assets/buy-now.js"></script>
 <?php break;
case 'cart':
 $rows=cartRows();$total=totalRows($rows);$valid=$rows&&!in_array(false,array_column($rows,'valid'),true);?>
 <h1>Your shopping bag</h1><?php if(!$rows):?><div class="empty">Your bag is empty. <a class="textlink" href="/?page=shop">Continue shopping</a></div><?php else:?><div class="two-col"><div><?php foreach($rows as $r):$x=$r['product'];$maxQty=max(0,min(20,(int)($r['avail']??0)));$pSizeMap=$x?productSizeStock($x):[];?><article class="bag-row"><?php if($x):?><a href="/?page=product&id=<?=(int)$x['id']?>"><img src="<?=e($x['image'])?>" alt="<?=e($x['name'])?>"></a><?php endif;?><div><strong><a href="/?page=product&id=<?=(int)($x['id']??0)?>"><?=e($x['name']??'Unavailable product')?></a></strong><p><?=e($r['size'])?> · <?=$x?money($x['price_paise']):''?><?php if($x&&$maxQty>0&&$maxQty<=5):?> · <span class="low-stock-note">Only <?=$maxQty?> left</span><?php endif;?></p><?php if(!$r['valid']):?><p class="error">Only <?=$maxQty?> available in size <?=e($r['size'])?>. Adjust quantity or switch size.</p><?php endif;?><form class="inline-form bag-edit-form" method="post"><?php action('cart_update')?><input type="hidden" name="key" value="<?=e($r['key'])?>"><?php if(count($pSizeMap)>1):?><label>Size<select name="new_size"><?php foreach($pSizeMap as $szK=>$szV):?><option value="<?=e($szK)?>" data-stock="<?=max(0,min(20,(int)$szV['stock']))?>" <?=$szK===$r['size']?'selected':''?> <?=$szV['stock']<=0&&$szK!==$r['size']?'disabled':''?>><?=e($szK)?><?=$szV['stock']<=0?' (Out)':''?></option><?php endforeach;?></select></label><?php endif;?><label>Qty<input type="number" name="qty" min="0" max="<?=$maxQty?>" value="<?=$r['qty']?>" required></label><button class="btn light">Update</button></form><form method="post"><?php action('cart_update')?><input type="hidden" name="key" value="<?=e($r['key'])?>"><input type="hidden" name="qty" value="0"><button class="linkbutton">Remove</button></form></div></article><?php endforeach;?></div><aside class="summary"><h2>Order summary</h2><p>Subtotal: <strong><?=money($total)?></strong></p><p>Shipping: <?=money(setting('shipping_paise','0'))?></p><p>Total: <strong><?=money($total+(int)setting('shipping_paise','0'))?></strong></p><?php if($valid&&setting('store_open')==='1'):?><a class="btn" href="/?page=checkout">Checkout</a><?php else:?><p>Checkout unavailable. Review your bag or check back later.</p><?php endif;?></aside></div><?php endif;break;
case 'checkout':
 $isBuyNow=(($_GET['mode']??'')==='buy_now');
 $rows=$isBuyNow?cartRows(buyNowItems()):cartRows();
 if(!$rows||in_array(false,array_column($rows,'valid'),true)||setting('store_open')!=='1'):?><h1>Checkout unavailable</h1><a class="btn" href="<?=$isBuyNow?'/?page=shop':'/?page=cart'?>"><?=$isBuyNow?'Back to shop':'Review your bag'?></a><?php break;endif;
 $_SESSION['checkout_mode']=$isBuyNow?'buy_now':'cart';
 $_SESSION['checkout_token']=bin2hex(random_bytes(32));$subtotal=totalRows($rows);$shipping=(int)setting('shipping_paise','0');$_SESSION['checkout_quote']=$subtotal+$shipping;
 $savedAddresses=[];$delivery=null;if($u){[$savedAddresses,$delivery]=checkoutAddressChoice($u);}
 $initPin=trim((string)($delivery['pin']??''));
 $initEta=preg_match('/^[1-9][0-9]{5}$/',$initPin)?checkPinDelivery($initPin,$subtotal):null;
 ?>
 <h1><?=$isBuyNow?($u?'Express checkout':'Guest express checkout'):($u?'Checkout':'Guest checkout')?></h1>
 <?php if($isBuyNow&&cart()):?><div class="guest-banner"><strong>Direct Buy Now checkout</strong> — items currently in your shopping bag will remain saved.</div><?php endif;?>
 <?php if(!$u):?><div class="guest-banner"><strong>Checking out as a guest</strong> — no account needed. Already have one? <a class="textlink" href="/?page=login&amp;next=<?=$isBuyNow?'checkout_buy_now':'checkout'?>">Sign in</a> to use saved addresses and return straight here.</div><?php endif;?>
 <div class="two-col"><div><?php if($u)checkoutAddressSelector($savedAddresses,$delivery,$isBuyNow);?><form class="formbox" method="post"><?php action('place_order')?><input type="hidden" name="mode" value="<?=$isBuyNow?'buy_now':'cart'?>"><input type="hidden" name="token" value="<?=e($_SESSION['checkout_token'])?>"><h2>Delivery details</h2><?php field('name','Full name',$delivery['recipient']??($u['name']??''),'text',true,120);if(!$u){field('email','Email address (for order confirmation & tracking)','','email',true,254);}?><label>Phone number<input name="phone" type="tel" inputmode="tel" autocomplete="shipping tel" minlength="7" maxlength="32" pattern="[+0-9() -]{7,32}" title="Enter a valid phone number (7–15 digits)" value="<?=e($delivery['phone']??'')?>" required></label><?php ?><label>Delivery address<textarea name="address" required maxlength="1000"><?=e($delivery['address']??'')?></textarea></label><?php field('city','City',$delivery['city']??'','text',true,120);field('region','State / union territory',$delivery['region']??'','text',true,120);?><label>PIN code<input name="pin" id="checkout-pin-input" type="text" inputmode="numeric" pattern="[1-9][0-9]{5}" title="Enter a valid 6-digit Indian PIN code starting with 1–9" value="<?=e($initPin)?>" maxlength="6" data-checkout-pin data-subtotal="<?=$subtotal?>" required></label><div class="checkout-eta-box" id="checkout-eta-box" <?=$initEta&&!empty($initEta['ok'])?'':'hidden'?>><?php if($initEta&&!empty($initEta['ok'])):?><strong>Estimated delivery: <?=e($initEta['eta'])?></strong> <span>(<?=e($initEta['zone'])?> · <?=e($initEta['speed'])?>)</span><?php endif;?></div><h3>Payment method</h3><div class="pay-methods" role="radiogroup" aria-label="Payment method"><?php foreach(paymentMethods() as $pk=>$pm):$pmOn=!empty($pm['enabled']);?><label class="pay-option<?=$pmOn?'':' is-disabled'?>"><input type="radio" name="payment_method" value="<?=e($pk)?>" <?=$pk==='cod'?'checked':''?> <?=$pmOn?'':'disabled'?> data-pay-method><span class="pay-option-body"><strong><?=e($pm['label'])?><?php if(!$pmOn):?><span class="pay-soon-badge">Coming soon</span><?php endif;?></strong><small><?=e($pm['sub'])?></small></span></label><?php endforeach;?></div><p class="pay-note" id="pay-note">Online payments (UPI, cards, net banking &amp; wallets) will be enabled once the payment gateway is connected. Please use Cash on Delivery for now.</p><label class="check"><input type="checkbox" name="agree" value="1" required>I have reviewed the <a href="/?page=policy" target="_blank" rel="noopener">shipping and returns policy</a>.</label><button class="btn">Place order · <?=money($subtotal+$shipping)?></button></form></div><aside class="summary"><h2>Order summary</h2><?php foreach($rows as $r):?><p><?=e($r['product']['name'])?> (<?=e($r['size'])?>) × <?=$r['qty']?> · <?=money($r['product']['price_paise']*$r['qty'])?></p><?php endforeach;?><hr><p>Subtotal: <?=money($subtotal)?></p><p>Shipping: <?=money($shipping)?></p><p class="small" id="checkout-summary-eta"><?=$initEta&&!empty($initEta['ok'])?'Est. delivery: '.e($initEta['eta']):'Enter your 6-digit PIN for delivery date'?></p><h3>Total: <?=money($subtotal+$shipping)?></h3></aside></div><?php break;
case 'login':
 $nextDest=trim((string)($_GET['next']??''));
 if(!preg_match('/^(?:checkout|checkout_buy_now|cart|wishlist|account|orders)$/',$nextDest))$nextDest='';
 ?><div class="auth"><h1>Sign in</h1><?php if($nextDest==='checkout'||$nextDest==='checkout_buy_now'):?><p class="small">Sign in to continue directly to checkout with your saved addresses.</p><?php endif;?><form class="formbox" method="post"><?php action('login');?><?php if($nextDest!==''):?><input type="hidden" name="next" value="<?=e($nextDest)?>"><?php endif;?><?php field('email','Email address','','email',true,254);field('password','Password','','password',true,72);?><button class="btn">Sign in</button></form><p><a class="textlink" href="/?page=register">Create account</a> · <a class="textlink" href="/?page=forgot">Forgot password?</a></p></div><?php break;
case 'register':
 $pendingEmail=strtolower(trim((string)($_SESSION['pending_signup_email']??'')));
 $isVerify=($_GET['step']??'')==='verify'&&$pendingEmail!==''&&otpHasPending('signup',$pendingEmail);
 ?><div class="auth"><h1><?=$isVerify?'Verify your email':'Create account'?></h1>
 <?php if($isVerify):?>
  <p class="small">Enter the 6-digit verification code sent to <strong><?=e($pendingEmail)?></strong>.</p>
  <form class="formbox" method="post"><?php action('register_verify');?><label>Verification code (6 digits)<input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000"></label><button class="btn">Verify &amp; create account</button></form>
  <div class="account-links"><form method="post"><?php action('register_resend');?><button class="btn light">Resend code</button></form><form method="post"><?php action('register_cancel');?><button class="linkbutton">Use a different email</button></form></div>
 <?php else:?>
  <form class="formbox" method="post"><?php action('register');field('name','Full name','','text',true,120);field('email','Email address','','email',true,254);field('password','Password (12–72 characters)','','password',true,72);field('password_confirm','Confirm password','','password',true,72);?><label class="check"><input type="checkbox" name="privacy_ack" value="1" required>I have read the <a href="/?page=privacy" target="_blank" rel="noopener">privacy notice</a>.</label><button class="btn">Send verification code</button></form>
  <a class="textlink" href="/?page=login">Back to sign in</a>
 <?php endif;?></div><?php break;
case 'forgot':
 ?><div class="auth"><h1>Reset password</h1><p class="small">Enter your account email and we'll send you a 6-digit verification code.</p><form class="formbox" method="post"><?php action('forgot');field('email','Email address','','email',true,254);?><button class="btn">Send verification code</button></form><a class="textlink" href="/?page=login">Back to sign in</a></div><?php break;
case 'reset':
 $legacyToken=trim((string)($_GET['token']??''));
 $resetEmail=strtolower(trim((string)($_SESSION['pending_reset_email']??'')));
 ?><div class="auth"><h1>Set new password</h1>
 <?php if($legacyToken!==''):?>
  <form class="formbox" method="post"><?php action('reset');?><input type="hidden" name="token" value="<?=e($legacyToken)?>"><?php field('password','Password (12–72 characters)','','password',true,72);field('password_confirm','Confirm new password','','password',true,72);?><button class="btn">Set new password</button></form>
 <?php else:?>
  <p class="small">Enter the 6-digit code sent to your email along with your new password.</p>
  <form class="formbox" method="post"><?php action('reset_otp');field('email','Email address',$resetEmail,'email',true,254);?><label>Verification code (6 digits)<input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000"></label><?php field('password','New password (12–72 characters)','','password',true,72);field('password_confirm','Confirm new password','','password',true,72);?><button class="btn">Verify &amp; reset password</button></form>
  <?php if($resetEmail!==''):?><form method="post"><?php action('forgot_resend');?><button class="linkbutton">Resend verification code</button></form><?php endif;?>
 <?php endif;?>
 <p><a class="textlink" href="/?page=login">Back to sign in</a></p></div><?php break;
case 'account':
 $loyalty=userLoyaltySummary($u);
 ?><h1>Welcome, <?=e($u['name'])?></h1>
 <div class="loyalty-banner">
  <div><span class="eyebrow">ZillZill Rewards · <?=e($loyalty['tier'])?></span><strong><?=$loyalty['points']?> points</strong><p class="small">Earn 1 point per ₹100 on delivered orders.</p></div>
  <div class="loyalty-ref"><span class="small">Your referral code</span><code><?=e($loyalty['ref_code'])?></code></div>
 </div>
 <div class="account-links"><a class="btn light" href="/?page=wishlist">Wishlist</a><a class="btn light" href="/?page=addresses">Addresses</a><a class="btn light" href="/?page=edit-profile">Edit profile</a><a class="btn light" href="/?page=change-password">Change password</a><a class="btn light" href="/?page=tickets">Support tickets</a><a class="btn light" href="/?page=notifications">Notifications</a><?php if($u['role']==='admin'):?><a class="btn" href="/admin/index.php">Admin control panel</a><?php endif;?><form method="post"><?php action('logout')?><button class="btn light">Sign out</button></form></div><div id="orders"><h2>Your orders</h2><?php $os=all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 100',[$u['id']]);if(!$os):?><div class="empty">You haven't placed an order yet.</div><?php endif;foreach($os as $o):?><article class="notice-item"><div><strong><?=e($o['order_number'])?></strong><p><?=money($o['total_paise'])?> · <?=e(stateLabel($o['status']))?></p><small><?=e($o['created_at'])?> UTC</small></div><a class="textlink" href="/?page=order&number=<?=e($o['order_number'])?>">Details</a></article><?php endforeach;?></div><?php break;
case 'edit-profile':
 ?><div class="auth"><h1>Edit profile</h1><form class="formbox" method="post"><?php action('profile');field('name','Full name',$u['name'],'text',true,120);?><p>Email: <?=e($u['email'])?></p><button class="btn">Save profile</button></form><?php if(one('SELECT email FROM subscribers WHERE email=?',[$u['email']])):?><form method="post"><?php action('unsubscribe')?><button class="linkbutton">Unsubscribe from mailing list</button></form><?php endif;?><p><a class="textlink" href="/?page=account">Back to account</a> · <a class="textlink" href="/?page=change-password">Change password</a></p></div><?php break;
case 'change-password':
 $pwPending=!empty($_SESSION['pending_pw_change'])&&otpHasPending('change_password',$u['email']);
 ?><div class="auth"><h1>Change password</h1><?php if($pwPending):?><form class="formbox" method="post" id="password-otp"><?php action('profile_pw_verify');?><h3>Confirm password change</h3><p class="small">Enter the 6-digit verification code sent to <strong><?=e($u['email'])?></strong>.</p><label>Verification code (6 digits)<input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000"></label><button class="btn">Verify &amp; update password</button></form><div class="account-links"><form method="post"><?php action('profile_pw_resend');?><button class="btn light">Resend code</button></form><form method="post"><?php action('profile_pw_cancel');?><button class="linkbutton">Cancel</button></form></div><?php else:?><form class="formbox" method="post"><?php action('profile_pw_change');field('current','Current password','','password',true,72);field('password','New password (12–72 characters)','','password',true,72);field('password_confirm','Confirm new password','','password',true,72);?><p class="small">A 6-digit verification code will be sent to <strong><?=e($u['email'])?></strong> to confirm the change.</p><button class="btn">Send verification code</button></form><?php endif;?><p><a class="textlink" href="/?page=account">Back to account</a> · <a class="textlink" href="/?page=edit-profile">Edit profile</a></p></div><?php break;
case 'addresses': addressBookPage($u);break;
case 'wishlist':
 ?><h1>Your wishlist</h1><?php $ps=all('SELECT p.* FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON p.category_id=c.id WHERE w.user_id=? AND p.active=1 AND c.active=1',[$u['id']]);if(!$ps):?><div class="empty">Nothing saved yet.</div><?php else:?><div class="products"><?php foreach($ps as $x):?><div class="wish-card-wrap"><?php productCard($x);?><form method="post" class="wish-remove-form"><?php action('wish')?><input type="hidden" name="id" value="<?=(int)$x['id']?>"><input type="hidden" name="return_to" value="/?page=wishlist"><button type="submit" class="btn light wish-remove-btn">Remove</button></form></div><?php endforeach;?></div><?php endif;break;
case 'notifications': notificationsList($u);break;
case 'order':
 $ordNum=strtoupper(trim((string)($_GET['number']??'')));
 $o=$ordNum!==''?one('SELECT * FROM orders WHERE order_number=?',[$ordNum]):null;
 if(!$o||!canViewGuestOrder($o,$u)):?>
 <div class="auth">
  <h1>Track your order</h1>
  <p class="small">Enter your order number and the email address used at checkout to check live delivery status.</p>
  <form class="formbox" method="post">
   <?php action('order_track')?>
   <?php field('order_number','Order number',$ordNum,'text',true,40);?>
   <?php field('email','Email address',$u['email']??'','email',true,254);?>
   <button class="btn">Track order</button>
  </form>
  <?php if(!$u):?><p><a class="textlink" href="/?page=login">Sign in to view all account orders</a></p><?php endif;?>
 </div>
 <?php break;endif;
 $orderItems=all('SELECT * FROM order_items WHERE order_id=?',[$o['id']]);
 $trackInfo=courierTrackingInfo($o['tracking']??'',$o['status']);
 $retReqs=orderReturnRequests((int)$o['id']);
 ?>
 <div class="section-head">
  <h1>Order <?=e($o['order_number'])?></h1>
  <a class="btn light" href="/?page=invoice&amp;number=<?=rawurlencode($o['order_number'])?>">Download / print invoice</a>
 </div>
 <div class="two-col">
  <div>
   <div class="notice-item">
    <div>
     <strong>Status: <?=e(stateLabel($o['status']))?></strong>
     <p><?=e(paymentMethodLabel((string)($o['payment_method']??'cod')))?> · <?=e(stateLabel($o['payment_status']))?></p>
     <?php if($trackInfo['has_tracking']):?>
      <p>Courier tracking: <strong><?=e($trackInfo['text'])?></strong> · <a class="textlink" href="<?=e($trackInfo['url'])?>" target="_blank" rel="noopener">Track shipment &rarr;</a></p>
     <?php elseif($trackInfo['pending']):?>
      <p class="small"><?=e($trackInfo['text'])?></p>
     <?php endif;?>
    </div>
   </div>
   <?php foreach($orderItems as $i):?>
    <article class="notice-item"><div><strong><?=e($i['product_name'])?></strong><p><?=e($i['size'])?> · <?=e($i['sku'])?> · Qty <?=$i['quantity']?></p></div><strong><?=money($i['quantity']*$i['price_paise'])?></strong></article>
   <?php endforeach;?>

   <?php if($retReqs):?>
   <div class="order-returns-box">
    <h3>Return &amp; exchange requests</h3>
    <?php foreach($retReqs as $rr):?>
     <article class="notice-item"><div><strong><?=e(ucfirst($rr['request_type']))?> · <?=e($rr['item_name'])?> (<?=e($rr['item_size'])?>)</strong><p><?=e($rr['reason'])?><?=$rr['new_size']!==''?' · Requested size: '.e($rr['new_size']):''?></p><small>Status: <?=e(stateLabel($rr['status']))?> · <?=e(substr((string)$rr['created_at'],0,10))?></small></div></article>
    <?php endforeach;?>
   </div>
   <?php endif;?>

   <?php if($o['status']==='delivered'):?>
   <details class="order-returns-box">
    <summary class="btn light">Request a return or exchange (7-day window)</summary>
    <form method="post" class="formbox">
     <?php action('return_request')?>
     <input type="hidden" name="order_number" value="<?=e($o['order_number'])?>">
     <label>Request type<select name="request_type" required><option value="exchange">Size exchange</option><option value="return">Return for refund</option></select></label>
     <label>Select item<select name="item_label" required><?php foreach($orderItems as $i):?><option value="<?=e($i['product_name'].'|'.$i['size'])?>"><?=e($i['product_name'])?> (<?=e($i['size'])?>)</option><?php endforeach;?></select></label>
     <?php field('new_size','Preferred replacement size (for exchanges only)','','text',false,80);?>
     <label>Reason<select name="reason" required><option value="Size too small">Size too small</option><option value="Size too large">Size too large</option><option value="Item damaged or defective">Item damaged or defective</option><option value="Different from description">Different from description</option><option value="Changed my mind">Changed my mind</option></select></label>
     <label>Additional notes<textarea name="notes" maxlength="1000" placeholder="Optional details for pickup or exchange..."></textarea></label>
     <button type="submit" class="btn">Submit request</button>
    </form>
   </details>
   <?php endif;?>
  </div>
  <aside class="summary">
   <h2>Order details</h2>
   <p><?=e($o['customer_name'])?></p>
   <p><?=e($o['email'])?></p>
   <p><?=e($o['address'])?></p>
   <p><?=e($o['phone'])?></p>
   <p>Subtotal: <?=money($o['subtotal_paise'])?></p>
   <p>Shipping: <?=money($o['shipping_paise'])?></p>
   <h3>Total: <?=money($o['total_paise'])?></h3>
   <p><a class="textlink" href="/?page=contact&amp;order=<?=rawurlencode($o['order_number'])?>">Need help with this order?</a></p>
  </aside>
 </div><?php break;

case 'invoice':
 $ordNum=strtoupper(trim((string)($_GET['number']??'')));
 $o=$ordNum!==''?one('SELECT * FROM orders WHERE order_number=?',[$ordNum]):null;
 if(!$o||!canViewGuestOrder($o,$u)):?><h1>Invoice unavailable</h1><p>Sign in or verify your order number to view this invoice.</p><a class="btn" href="/?page=order">Track order</a><?php break;endif;
 $invItems=all('SELECT * FROM order_items WHERE order_id=?',[$o['id']]);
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
    <p><strong>Status:</strong> <?=e(stateLabel($o['status']))?></p>
    <button type="button" class="btn no-print" data-print-invoice>Download / Print PDF</button>
   </div>
  </div>
  <div class="invoice-bill">
   <strong>Billed &amp; shipped to</strong>
   <p><?=e($o['customer_name'])?></p>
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
  <p class="small">Returns &amp; exchanges are accepted within 7 days of delivery for unworn items with original tags intact.</p>
 </div><?php break;
case 'about':?><h1>Our story</h1><section class="split"><img src="/assets/story.webp" alt="ZillZill collection"><div class="split-copy"><h2>Made for the way you live.</h2><p>ZillZill Clothes brings together everyday styles and accessories. Explore our collection and contact us for more information.</p></div></section><?php break;
case 'contact':
 $prefillOrder=strtoupper(substr(trim((string)($_GET['order']??'')),0,40));?>
 <h1>Contact &amp; support</h1>
 <div class="two-col">
  <form class="formbox" method="post">
   <h2>Create a support ticket</h2>
   <?php action('contact');field('name','Your name',$u['name']??'','text',true,120);field('email','Email',$u['email']??'','email',true,254);field('order_number','Order number (optional)',$prefillOrder,'text',false,40);field('subject','Subject','','text',true,160);?>
   <label>Message<textarea name="message" maxlength="3000" required></textarea></label>
   <button class="btn">Create support ticket</button>
  </form>
  <div>
   <form class="formbox" method="post">
    <h2>Track a ticket</h2>
    <p class="small">Enter your ticket number (e.g. SUP-1A2B3C4D) and the email you used to view status and replies.</p>
    <?php action('ticket_track');field('ticket_number','Ticket number','','text',true,32);field('email','Email',$u['email']??'','email',true,254);?>
    <button class="btn light">Track ticket</button>
   </form>
   <?php if($u):?><p><a class="textlink" href="/?page=tickets">View all your support tickets</a></p><?php endif;?>
  </div>
 </div><?php break;
case 'tickets':
 $ts=supportUserTickets($u);?>
 <div class="section-head"><h1>Your support tickets</h1><a class="btn" href="/?page=contact">New ticket</a></div>
 <?php if(!$ts):?><div class="empty">You haven't created any support tickets yet. <a class="textlink" href="/?page=contact">Contact support</a></div>
 <?php else: foreach($ts as $t):?>
 <article class="notice-item">
  <div>
   <strong><?=e($t['ticket_number'])?> · <?=e($t['subject'])?></strong>
   <p><span class="ticket-status status-<?=e($t['status'])?>"><?=e(supportStatusLabel($t['status']))?></span><?php if($t['order_number']):?> · Order <?=e($t['order_number'])?><?php endif;?> · <?=(int)$t['reply_count']?> <?=(int)$t['reply_count']===1?'message':'messages'?></p>
   <small>Updated <?=e($t['updated_at'])?> UTC</small>
  </div>
  <a class="textlink" href="/?page=ticket&amp;number=<?=rawurlencode($t['ticket_number'])?>">View &amp; reply</a>
 </article>
 <?php endforeach; endif; break;
case 'ticket':
 $num=strtoupper(trim((string)($_GET['number']??'')));
 $t=$num!==''?supportFindTicket($num):null;
 $allowed=$t&&supportCanAccessTicket($t,$u);
 if(!$allowed):?>
 <div class="auth">
  <h1>Track support ticket</h1>
  <p>Enter your ticket number and email address to view your support conversation and replies.</p>
  <form class="formbox" method="post">
   <?php action('ticket_track');field('ticket_number','Ticket number',$num,'text',true,32);field('email','Email',$u['email']??'','email',true,254);?>
   <button class="btn">Track ticket</button>
  </form>
  <p><a class="textlink" href="/?page=contact">Create a new support ticket</a><?php if($u):?> · <a class="textlink" href="/?page=tickets">My support tickets</a><?php endif;?></p>
 </div>
 <?php else:
  $replies=supportReplies((int)$t['id']);?>
  <div class="section-head">
   <div>
    <div class="eyebrow"><?=e($t['ticket_number'])?></div>
    <h1><?=e($t['subject'])?></h1>
   </div>
   <span class="ticket-status status-<?=e($t['status'])?>"><?=e(supportStatusLabel($t['status']))?></span>
  </div>
  <div class="two-col">
   <div>
    <div class="ticket-thread">
     <?php foreach($replies as $r):?>
     <article class="ticket-msg <?=$r['sender_type']==='admin'?'is-admin':'is-customer'?>">
      <div class="ticket-msg-head">
       <strong><?=$r['sender_type']==='admin'?'ZillZill Support ('.e($r['sender_name']).')':e($r['sender_name'])?></strong>
       <small><?=e($r['created_at'])?> UTC</small>
      </div>
      <p><?=nl2br(e($r['message']))?></p>
     </article>
     <?php endforeach;?>
    </div>
    <form class="formbox" method="post">
     <?php action('ticket_reply')?><input type="hidden" name="ticket_number" value="<?=e($t['ticket_number'])?>">
     <h2><?=$t['status']==='closed'?'Reopen &amp; send a follow-up':'Send a reply'?></h2>
     <label>Your reply<textarea name="message" maxlength="3000" required placeholder="Add more details or reply to our support team..."></textarea></label>
     <button class="btn">Send reply</button>
    </form>
   </div>
   <aside class="summary">
    <h2>Ticket details</h2>
    <p><strong>Ticket:</strong> <?=e($t['ticket_number'])?></p>
    <p><strong>Status:</strong> <span class="ticket-status status-<?=e($t['status'])?>"><?=e(supportStatusLabel($t['status']))?></span></p>
    <p><strong>Name:</strong> <?=e($t['name'])?></p>
    <p><strong>Email:</strong> <?=e($t['email'])?></p>
    <?php if($t['order_number']):?><p><strong>Order:</strong> <?=e($t['order_number'])?></p><?php endif;?>
    <p><strong>Created:</strong> <?=e($t['created_at'])?> UTC</p>
    <p><strong>Last updated:</strong> <?=e($t['updated_at'])?> UTC</p>
    <?php if($u):?><p><a class="textlink" href="/?page=tickets">Back to all tickets</a></p><?php endif;?>
   </aside>
  </div>
 <?php endif; break;
case 'policy':?>
 <h1>Shipping and returns</h1>
 <div class="copy">
  <h2>Shipping &amp; delivery</h2>
  <p>Orders across India typically arrive within <strong>2–4 business days</strong> in metro cities and <strong>3–7 business days</strong> across other PIN codes. Current shipping fee: <strong><?=money(setting('shipping_paise','0'))?></strong>. Payment is currently via Cash on Delivery (online payment methods coming soon).</p>
  <h2>Easy 7-day returns &amp; exchanges</h2>
  <p>You can request a <strong>return or size exchange within 7 days of delivery</strong> directly from your <a class="textlink" href="/?page=order">Order Tracking</a> page (or via <a class="textlink" href="/?page=contact">Contact &amp; support</a>).</p>
  <ul>
   <li>Items must be unworn, unwashed, and returned with original tags and packaging intact.</li>
   <li><strong>Exchanges:</strong> Subject to size availability; replacement ships once the original item is picked up.</li>
   <li><strong>Refunds (COD orders):</strong> Issued to your bank account or UPI ID within <strong>5–7 business days</strong> after quality inspection.</li>
  </ul>
 </div><?php break;
case 'privacy':?><h1>Privacy</h1><div class="copy"><p><?=nl2br(e(setting('privacy')))?></p><a class="textlink" href="/?page=contact">Contact the store</a></div><?php break;
default:?><h1>Page not found</h1><a class="btn" href="/">Back home</a><?php endswitch;?></div><?php endif;?>
</main><?php foot();?>
