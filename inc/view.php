<?php
function head(string $title,bool $admin=false): void {global $config;$u=$admin?meAdmin():me();$n=$u?unread((int)$u['id']):0;$topCats=$admin?[]:topCategories();
?><!doctype html><html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | ZillZill Clothes</title><link rel="icon" type="image/svg+xml" href="/assets/favicon.svg?v=2"><link rel="stylesheet" href="/style.css"><meta name="csrf-token" content="<?=e($_SESSION['csrf'])?>"><link rel="stylesheet" href="/live.css?v=nav10"><script defer src="/live.js?v=nav8"></script></head><body class="<?=$admin?'admin-body':''?>"><a class="skip" href="#main">Skip to content</a>
<?php if($admin): ?><header class="admin-header"><a class="logo brand-logo admin-brand-logo" href="/admin/index.php" aria-label="ZillZill Clothes Management"><img class="brand-logo-img" src="/assets/logo.svg?v=2" alt="ZillZill Clothes" width="58" height="48"><span class="admin-brand-tag">Management</span></a><div class="admin-head-links"><a href="/">View store</a><?php if($u&&$u['role']==='admin'):?><a href="/admin/index.php?page=notifications">Notifications <span class="live-badge" data-notify-count data-notify-scope="admin" <?=$n?'':'hidden'?>><?=$n?></span></a><form method="post" action="/admin/index.php"><?=csrf()?><input type="hidden" name="action" value="admin_logout"><button class="linkbutton">Sign out</button></form><?php endif;?></div></header>
<?php else: ?>
<div class="topbar">ZILLZILL CLOTHES · INDIA</div>
<header class="header">
 <?php $navSearchQ=(($_GET['page']??'')==='shop')?substr(trim((string)($_GET['q']??'')),0,100):''; ?>
 <div class="nav wrap storefront-nav<?=$navSearchQ!==''?' has-search-keyword':''?>">
  <?php if($navSearchQ!==''):?>
  <a class="nav-back" href="/" data-nav-back aria-label="Go back"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></a>
  <?php endif;?>
  <a class="logo brand-logo" href="/" aria-label="ZillZill Clothes"><img class="brand-logo-img" src="/assets/logo.svg?v=2" alt="ZillZill Clothes" width="66" height="54"></a>
  <?php if($navSearchQ!==''):?>
  <button type="button" class="nav-search-keyword" data-search-toggle aria-controls="nav-search-bar" aria-expanded="false" title="Search: <?=e($navSearchQ)?>"><?=e($navSearchQ)?></button>
  <?php endif;?>
  <nav class="live-nav" id="storefront-links" aria-label="Shop navigation">
   <a href="/">Home</a>
   <a href="/?page=<?= $u?'account':'login' ?>">Account</a>
   <a href="/?page=account#orders">My orders</a>
   <a href="/?page=wishlist">Wishlist</a>
   <details class="nav-dropdown">
    <summary><span>Shop by category</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></summary>
    <div class="nav-dropdown-menu">
     <a href="/?page=shop">Shop all</a>
     <?php foreach($topCats as $c):?><a href="<?=e(categoryUrl($c))?>"><?=e($c['name'])?></a><?php endforeach;?>
    </div>
   </details>
   <a href="/?page=contact">Contact &amp; Support</a>
   <?php if($u):?><form class="nav-signout-form" method="post" action="/"><?=csrf()?><input type="hidden" name="action" value="logout"><button type="submit" class="nav-signout-btn">Sign out</button></form><?php endif;?>
  </nav>
  <div class="tools live-tools">
   <button type="button" class="nav-action" data-search-toggle aria-controls="nav-search-bar" aria-expanded="false" aria-label="Search products" title="Search">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
   </button>
   <a class="nav-action" href="/?page=notifications" title="Notifications">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18 8a6 6 0 0 0-12 0c0 7-2.5 7.5-2.5 9h17c0-1.5-2.5-2-2.5-9M10 21h4"/></svg>
    <span class="nav-sr">Notifications<?=$u?', unread:':''?></span><?php if($u):?><span class="live-badge nav-count" data-notify-count <?=$n?'':'hidden'?>><?=$n?></span><?php endif;?>
   </a>
   <?php $bagCount=cartCount(); ?>
   <a class="nav-action" href="/?page=cart" title="Shopping bag">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 8h14l1.5 13h-17L5 8Z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/></svg>
    <span class="nav-sr">Shopping bag, items: </span><span class="live-badge nav-count" <?=$bagCount?'':'hidden'?>><?=$bagCount?></span>
   </a>
   <button type="button" class="icon menu nav-menu" data-menu aria-controls="storefront-links" aria-expanded="false" aria-label="Toggle menu">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
   </button>
  </div>
 </div>
 <div class="nav-search-bar" id="nav-search-bar" hidden>
  <form class="wrap nav-search-form" method="get" action="/" role="search">
   <input type="hidden" name="page" value="shop">
   <input type="search" name="q" value="<?=e(substr(trim((string)($_GET['q']??'')),0,100))?>" placeholder="Search clothes, watches, footwear..." aria-label="Search products" autocomplete="off" data-search-autocomplete="nav-search-suggest">
   <button type="submit" class="btn nav-search-submit">Search</button>
   <button type="button" class="nav-search-close" data-search-close aria-label="Close search"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  </form>
  <div class="wrap"><div class="search-suggest-box" id="nav-search-suggest" hidden></div></div>
 </div>
</header><?php endif;?>
<?php }
function foot(bool $admin=false): void {
 if(!$admin):$topCats=topCategories();?><footer class="footer"><div class="wrap"><div class="footer-grid"><div><a class="logo brand-logo footer-brand-logo" href="/" aria-label="ZillZill Clothes"><img class="brand-logo-img" src="/assets/logo-light.svg?v=2" alt="ZillZill Clothes" width="90" height="74"></a><p>Thoughtful everyday style.</p></div><div><h3>Explore</h3><a href="/?page=shop">Shop all</a><?php foreach(array_slice($topCats,0,6) as $c):?><a href="<?=e(categoryUrl($c))?>"><?=e($c['name'])?></a><?php endforeach;?><a href="/?page=about">Our story</a></div><div><h3>Customer care</h3><a href="/?page=contact">Contact &amp; support</a><a href="/?page=order">Track order</a><a href="/?page=ticket">Track support ticket</a><a href="/?page=policy">Shipping &amp; returns</a><a href="/?page=privacy">Privacy</a></div><div><h3>Your account</h3><a href="/?page=account">Orders and profile</a><a href="/?page=tickets">Support tickets</a><a href="/?page=wishlist">Wishlist</a></div></div><small>© <?=date('Y')?> ZillZill Clothes.</small></div></footer>
<div class="zz-modal" id="qv-modal" role="dialog" aria-modal="true" aria-labelledby="qv-title" hidden>
 <div class="zz-modal-panel qv-panel">
  <button type="button" class="zz-modal-close" data-qv-close aria-label="Close quick preview"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  <div class="qv-body" id="qv-body"><div class="qv-loading">Loading preview...</div></div>
 </div>
</div>
<?php $waRaw=preg_replace('/[^0-9]/','',(string)setting('whatsapp_phone',''))??''; $supportHref=$waRaw!==''?('https://wa.me/'.$waRaw.'?text='.rawurlencode('Hi ZillZill Clothes, I need help with an order or product.')):'/?page=contact'; ?>
<a class="zz-support-fab" href="<?=e($supportHref)?>" <?=$waRaw!==''?'target="_blank" rel="noopener"':''?> aria-label="<?=$waRaw!==''?'Chat on WhatsApp':'Contact customer support'?>">
 <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
 <span><?=$waRaw!==''?'WhatsApp':'Help'?></span>
</a>
<div class="zz-toast" id="zz-toast" role="status" aria-live="polite" hidden></div>
<?php endif;?></body></html><?php
}
function field(string $name,string $label,string $value='',string $type='text',bool $required=true,int $max=255): void {if($type==='password'){echo '<label>'.e($label).'<span class="pw-wrap"><input name="'.e($name).'" type="password" value="'.e($value).'" maxlength="'.$max.'" '.($required?'required':'').'><button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password" aria-pressed="false"><svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="pw-eye-off" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.4 4.5M6.6 6.6A18.4 18.4 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 4.8-1.2"/></svg></button></span></label>';return;}echo '<label>'.e($label).'<input name="'.e($name).'" type="'.e($type).'" value="'.e($value).'" maxlength="'.$max.'" '.($required?'required':'').'></label>';}
function action(string $a): void {echo csrf().'<input type="hidden" name="action" value="'.e($a).'">';}
function productCardRating(int $pid): ?array {
 static $cache=null;
 if($cache===null){
  ensureStorefrontFeaturesSchema();
  $cache=[];
  foreach(all('SELECT product_id, ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS cnt FROM product_reviews GROUP BY product_id') as $r){
   $cache[(int)$r['product_id']]=['avg'=>(float)$r['avg_rating'],'count'=>(int)$r['cnt']];
  }
 }
 return $cache[$pid]??null;
}
function productCard(array $p): void {
 $pid=(int)$p['id'];
 $r=productCardRating($pid);
 $disc=($p['compare_paise']>$p['price_paise'])?(int)round((($p['compare_paise']-$p['price_paise'])/$p['compare_paise'])*100):0;
 ?><article class="card"><div class="card-media"><a class="photo" href="/?page=product&id=<?=$pid?>"><img loading="lazy" src="<?=e($p['image'])?>" alt="<?=e($p['name'])?>"><?php if(!$p['stock']):?><span class="pill">Sold out</span><?php elseif($disc>=10):?><span class="pill pill-sale">-<?=$disc?>%</span><?php endif;?></a><button type="button" class="card-qv-btn" data-quickview="<?=$pid?>" aria-label="Quick preview <?=e($p['name'])?>">Quick view</button></div><div class="card-info"><a class="name" href="/?page=product&id=<?=$pid?>"><?=e($p['name'])?></a><div class="card-meta-row"><span class="small"><?=e($p['color'])?></span><?php if($r&&$r['count']>0):?><span class="card-rating" aria-label="<?=e(number_format($r['avg'],1))?> stars from <?=$r['count']?> reviews"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9L12 2.5z"/></svg><?=e(number_format($r['avg'],1))?> <em>(<?=$r['count']?>)</em></span><?php endif;?></div><div class="price"><?=money($p['price_paise'])?> <?php if($p['compare_paise']>$p['price_paise']):?><del><?=money($p['compare_paise'])?></del><?php endif;?></div></div></article><?php }
function notificationsList(array $u,bool $admin=false): void { $ns=all('SELECT n.*,o.order_number FROM notifications n LEFT JOIN orders o ON o.id=n.order_id WHERE n.user_id=? ORDER BY n.id DESC LIMIT 100',[$u['id']]);$isAdmin=$admin||($u['role']==='admin');?>
<div class="section-head"><h1>Notifications</h1><form method="post"><?php action($admin?'read_admin':'read_notifications')?><button class="btn light">Mark all as read</button></form></div>
<?php if(!$ns):?><div class="empty">No notifications yet.</div><?php endif;foreach($ns as $n):$tMatch=null;if(preg_match('/\b(SUP-[A-F0-9]{8,12})\b/',(string)$n['title'].' '.(string)$n['message'],$m))$tMatch=$m[1];?><article class="notice-item <?=$n['read_at']?'':'unread'?>"><div><strong><?=e($n['title'])?></strong><p><?=e($n['message'])?></p><small><?=e($n['created_at'])?> UTC</small></div><?php if($n['order_number']):?><a class="textlink" href="<?=$isAdmin?'/admin/index.php?page=order&id='.(int)$n['order_id']:'/?page=order&number='.rawurlencode($n['order_number'])?>">View order</a><?php elseif($tMatch):?><a class="textlink" href="<?=$isAdmin?'/admin/index.php?page=ticket&number='.rawurlencode($tMatch):'/?page=ticket&number='.rawurlencode($tMatch)?>">View ticket</a><?php elseif($isAdmin):?><a class="textlink" href="/admin/index.php?page=messages">View messages</a><?php endif;?></article><?php endforeach; }
