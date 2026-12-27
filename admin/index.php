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
$page=(string)($_GET['page']??'dashboard');$nav=['dashboard'=>'Overview','orders'=>'Orders','products'=>'Products','categories'=>'Categories','users'=>'Customers','notifications'=>'Notifications','messages'=>'Support tickets','subscribers'=>'Subscribers','mail'=>'Email delivery','settings'=>'Settings'];
$selected=['product'=>'products','order'=>'orders','user'=>'users','ticket'=>'messages'][$page]??$page;
function adminUrl(string $page): string{return '/admin/index.php?page='.$page;}
function adminPagination(string $page,int $pg,bool $more,string $search=''): void{?><div class="pager"><?php $base=adminUrl($page).'&q='.rawurlencode($search);if($pg>1):?><a class="btn light" href="<?=e($base.'&pg='.($pg-1))?>">Previous</a><?php endif;if($more):?><a class="btn light" href="<?=e($base.'&pg='.($pg+1))?>">Next</a><?php endif;?></div><?php }
function adminSearch(string $page,string $s): void{?><form method="get" class="filterbar"><input type="hidden" name="page" value="<?=e($page)?>"><label>Search<input name="q" value="<?=e($s)?>" maxlength="100"></label><button class="btn">Search</button></form><?php }
$pg=max(1,min(1000,(int)($_GET['pg']??1)));$offset=($pg-1)*30;$s=substr(trim((string)($_GET['q']??'')),0,100);$like='%'.$s.'%';
$openTickets=supportOpenCount();
head($nav[$selected]??'Management',true);
?><div class="admin-layout"><aside class="admin-nav"><nav aria-label="Management"><?php foreach($nav as $key=>$label):?><a class="<?=$selected===$key?'selected':''?>" href="<?=adminUrl($key)?>"><?=e($label)?><?php if($key==='notifications'&&unread((int)$u['id'])):?><span class="live-badge"><?=unread((int)$u['id'])?></span><?php elseif($key==='messages'&&$openTickets):?><span class="live-badge"><?=$openTickets?></span><?php endif;?></a><?php endforeach;?></nav></aside><main class="admin-main" id="main"><?php showFlash();switch($page):
case 'dashboard':
 $count=(int)scalar("SELECT COUNT(*) FROM orders WHERE status='pending'");$revenue=(int)scalar("SELECT COALESCE(SUM(total_paise),0) FROM orders WHERE payment_status='paid' AND status='delivered'");?>
 <h1>Overview</h1><p>Welcome, <?=e($u['name'])?>. Store is <?=setting('store_open')==='1'?'accepting orders':'closed to orders'?>.</p><div class="stats"><a href="<?=adminUrl('orders')?>"><span>Pending orders</span><strong><?=$count?></strong></a><a href="<?=adminUrl('messages')?>"><span>Open tickets</span><strong><?=$openTickets?></strong></a><a href="<?=adminUrl('products')?>"><span>Active products</span><strong><?=scalar('SELECT COUNT(*) FROM products WHERE active=1')?></strong></a><a href="<?=adminUrl('orders')?>"><span>Paid delivered sales</span><strong><?=money($revenue)?></strong></a></div>
 <h2>Recent orders</h2><?php $os=all('SELECT * FROM orders ORDER BY id DESC LIMIT 8');if(!$os):?><div class="empty">No orders yet. Verify your catalogue and open the store in Settings.</div><?php endif;foreach($os as $o):?><article class="notice-item"><div><strong><?=e($o['order_number'])?></strong><p><?=e($o['customer_name'])?> · <?=e(stateLabel($o['status']))?></p></div><div><strong><?=money($o['total_paise'])?></strong> <a class="textlink" href="<?=adminUrl('order')?>&id=<?=$o['id']?>">View</a></div></article><?php endforeach;break;
case 'products':
 ensureCatalogSchema();
 ?><div class="section-head"><h1>Products</h1><a class="btn" href="<?=adminUrl('product')?>&id=0">Add product</a></div><?php adminSearch($page,$s);$rows=all('SELECT p.*,c.name category,pc.name parent_category FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id WHERE p.name LIKE ? OR p.sku LIKE ? ORDER BY p.id DESC LIMIT 31 OFFSET '.$offset,[$like,$like]);$more=count($rows)>30;?>
 <div class="table-scroll"><table class="admin-table"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Listing</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $p):$catLabel=$p['parent_category']?$p['parent_category'].' — '.$p['category']:$p['category'];?><tr><td><div class="table-product"><img src="<?=e($p['image'])?>" alt=""><div><strong><?=e($p['name'])?></strong><small><?=e($p['sku'])?></small></div></div></td><td><?=e($catLabel)?></td><td><?=money($p['price_paise'])?></td><td><?=$p['stock']?></td><td><?=$p['active']?'Published':'Hidden'?></td><td><a class="textlink" href="<?=adminUrl('product')?>&id=<?=$p['id']?>">Edit</a><form method="post"><?php action('product_remove')?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="linkbutton danger" data-confirm="Remove this product?">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;
case 'product':
 ensureCatalogSchema();
 $id=(int)($_GET['id']??0);$p=$id?one('SELECT * FROM products WHERE id=?',[$id]):null;if($id&&!$p){echo '<h1>Product not found</h1>';break;}
 ?><h1><?=$id?'Edit product':'Add product'?></h1><form method="post" enctype="multipart/form-data" class="formbox admin-form"><?php action('product_save')?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="row_version" value="<?=$p['row_version']??1?>"><?php field('name','Product name',$p['name']??'','text',true,160);field('sku','SKU',$p['sku']??'','text',true,80);?><label>Category<select name="category" required><?php foreach(allCategoriesHierarchical(false) as $c):?><option value="<?=$c['id']?>" <?=($p['category_id']??null)==$c['id']?'selected':''?>><?=e($c['display_name'])?><?=$c['active']?'':' (hidden)'?></option><?php endforeach;?></select></label><label>Description<textarea name="description" maxlength="5000" required><?=e($p['description']??'')?></textarea></label><?php field('color','Colour',$p['color']??'','text',false,80);field('sizes','Sizes, comma separated',$p['sizes']??'One size','text',true,255);field('price','Price (INR)',number_format(($p['price_paise']??0)/100,2,'.',''));field('compare','Original price (INR, 0 if none)',number_format(($p['compare_paise']??0)/100,2,'.',''));?><label>Available stock (across all sizes)<input type="number" name="stock" min="0" max="1000000" value="<?=$p['stock']??0?>" required></label><?php if($p):?><img class="preview-img" src="<?=e($p['image'])?>" alt="Current image"><?php endif;?><label>Product image (JPEG / PNG / WebP, max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?=$p?'':'required'?>></label><label class="check"><input type="checkbox" name="active" <?=$p&&$p['active']?'checked':''?>> Publish product</label><div><button class="btn">Save product</button> <a class="btn light" href="<?=adminUrl('products')?>">Cancel</a></div></form><?php break;
case 'categories':
 ensureCatalogSchema();
 $topCatsAdmin=topCategories(false);
 $allCatsAdmin=allCategoriesHierarchical(false);
 ?><h1>Categories</h1><form method="post" class="filterbar"><?php action('category_save')?><input type="hidden" name="id" value="0"><?php field('name','New category','','text',true,100);?><label>Parent category<select name="parent_id"><option value="0">None (top-level)</option><?php foreach($topCatsAdmin as $tc):?><option value="<?=$tc['id']?>"><?=e($tc['name'])?></option><?php endforeach;?></select></label><label class="check"><input type="checkbox" name="active" checked>Visible</label><button class="btn">Add category</button></form><?php foreach($allCatsAdmin as $c):?><div class="notice-item"><form method="post" class="filterbar"><?php action('category_save')?><input type="hidden" name="id" value="<?=$c['id']?>"><?php field('name',$c['is_sub']?'Subcategory name':'Category name',$c['name'],'text',true,100);?><label>Parent<select name="parent_id"><option value="0">None (top-level)</option><?php foreach($topCatsAdmin as $tc):if((int)$tc['id']===(int)$c['id'])continue;?><option value="<?=$tc['id']?>" <?=(int)($c['parent_id']??0)===(int)$tc['id']?'selected':''?>><?=e($tc['name'])?></option><?php endforeach;?></select></label><label class="check"><input type="checkbox" name="active" <?=$c['active']?'checked':''?>>Visible</label><button class="btn light">Save</button></form><form method="post"><?php action('category_remove')?><input type="hidden" name="id" value="<?=$c['id']?>"><button class="linkbutton danger" data-confirm="Remove this category?">Remove</button></form></div><?php endforeach;break;
case 'users':
 ?><div class="section-head"><h1>Customers</h1><a class="btn" href="<?=adminUrl('user')?>&id=0">Add customer</a></div><?php adminSearch($page,$s);$rows=all("SELECT * FROM users WHERE role='customer' AND (name LIKE ? OR email LIKE ?) ORDER BY id DESC LIMIT 31 OFFSET ".$offset,[$like,$like]);$more=count($rows)>30;?><div class="table-scroll"><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Active</th><th>Created</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $c):?><tr><td><?=e($c['name'])?></td><td><?=e($c['email'])?></td><td><?=$c['active']?'Yes':'No'?></td><td><?=e($c['created_at'])?></td><td><a class="textlink" href="<?=adminUrl('user')?>&id=<?=$c['id']?>">Edit</a><form method="post"><?php action('user_remove')?><input type="hidden" name="id" value="<?=$c['id']?>"><button class="linkbutton danger" data-confirm="Remove this customer? Historical orders will be retained.">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;
case 'user':
 $id=(int)($_GET['id']??0);$c=$id?one("SELECT * FROM users WHERE id=? AND role='customer'",[$id]):null;if($id&&!$c){echo '<h1>Customer not found</h1>';break;}
 ?><h1><?=$id?'Edit customer':'Add customer'?></h1><form method="post" class="formbox admin-form"><?php action('user_save')?><input type="hidden" name="id" value="<?=$id?>"><?php field('name','Name',$c['name']??'','text',true,120);field('email','Email',$c['email']??'','email',true,254);field('password',$id?'New password (leave blank to keep current)':'Initial password (12–72 characters)','','password',!$id,72);?><label class="check"><input type="checkbox" name="active" <?=(!$id||$c['active'])?'checked':''?>>Active account</label><button class="btn">Save customer</button></form><?php break;
case 'orders':
 ?><h1>Orders</h1><?php adminSearch($page,$s);$rows=all('SELECT * FROM orders WHERE order_number LIKE ? OR customer_name LIKE ? OR email LIKE ? OR status LIKE ? ORDER BY id DESC LIMIT 31 OFFSET '.$offset,[$like,$like,$like,$like]);$more=count($rows)>30;?><div class="table-scroll"><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Manage</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $o):?><tr><td><strong><?=e($o['order_number'])?></strong><small><?=e($o['created_at'])?> UTC</small></td><td><?=e($o['customer_name'])?></td><td><?=money($o['total_paise'])?></td><td><?=e(stateLabel($o['status']))?></td><td><?=e(stateLabel($o['payment_status']))?></td><td><a class="textlink" href="<?=adminUrl('order')?>&id=<?=$o['id']?>">Manage</a></td></tr><?php endforeach;?></tbody></table></div><?php adminPagination($page,$pg,$more,$s);break;
case 'order':
 $id=(int)($_GET['id']??0);$o=one('SELECT * FROM orders WHERE id=?',[$id]);if(!$o){echo '<h1>Order not found</h1>';break;}
 $trans=['pending'=>['pending','confirmed','cancelled'],'confirmed'=>['confirmed','shipped','cancelled'],'shipped'=>['shipped','delivered','cancelled'],'delivered'=>['delivered'],'cancelled'=>['cancelled']];
 ?><h1><?=e($o['order_number'])?></h1><div class="two-col"><div><h2>Items</h2><?php foreach(all('SELECT * FROM order_items WHERE order_id=?',[$id]) as $i):?><div class="notice-item"><div><strong><?=e($i['product_name'])?></strong><p><?=e($i['sku'])?> · <?=e($i['size'])?> · Qty <?=$i['quantity']?></p></div><strong><?=money($i['quantity']*$i['price_paise'])?></strong></div><?php endforeach;?><div class="summary"><p>Subtotal: <?=money($o['subtotal_paise'])?></p><p>Shipping: <?=money($o['shipping_paise'])?></p><h3>Total: <?=money($o['total_paise'])?></h3></div><h2>Delivery</h2><p><?=e($o['customer_name'])?><br><?=e($o['phone'])?><br><?=e($o['email'])?><br><?=e($o['address'])?></p></div><form class="formbox" method="post"><?php action('order_update')?><input type="hidden" name="id" value="<?=$id?>"><h2>Update order</h2><label>Order status<select name="status"><?php foreach($trans[$o['status']] as $st):?><option <?=$st===$o['status']?'selected':''?> value="<?=$st?>"><?=e(stateLabel($st))?></option><?php endforeach;?></select></label><label>COD payment<select name="payment"><option value="unpaid" <?=$o['payment_status']==='unpaid'?'selected':''?>>Unpaid</option><option value="paid" <?=$o['payment_status']==='paid'?'selected':''?>>Paid (delivered)</option></select></label><?php field('tracking','Tracking reference',$o['tracking'],'text',false,255);?><p class="small">Updates notify the customer. Cancelling automatically restores stock; verify returned stock first for shipped orders.</p><button class="btn" data-confirm="Save this order update?">Save update</button></form></div><?php break;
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
 ?><h1>Store settings</h1><div class="two-col"><form method="post" class="formbox"><?php action('settings')?><h2>Store operation</h2><?php field('shipping','Flat shipping fee (INR)',number_format((int)setting('shipping_paise')/100,2,'.',''));field('contact_email','Support email',setting('contact_email'),'email',false,254);?><label>Shipping, returns and business policy<textarea name="policy" maxlength="10000" required><?=e(setting('policy'))?></textarea></label><label>Privacy notice<textarea name="privacy" maxlength="10000" required><?=e(setting('privacy'))?></textarea></label><label class="check"><input type="checkbox" name="store_open" <?=setting('store_open')==='1'?'checked':''?>>Accept orders</label><p class="small">Checkout uses cash on delivery. Review your product stock, policy, privacy notice and support contact before opening the store.</p><button class="btn">Save settings</button></form><div><?php $adminPwPending=!empty($_SESSION['pending_admin_pw_change'])&&otpHasPending('admin_change_password',$u['email']);if($adminPwPending):?><form method="post" class="formbox"><?php action('admin_password_verify')?><h2>Verify administrator password change</h2><p class="small">Enter the 6-digit code sent to <strong><?=e($u['email'])?></strong>.</p><label>Verification code (6 digits)<input name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="000000"></label><button class="btn">Verify &amp; update password</button></form><div class="account-links"><form method="post"><?php action('admin_password_resend')?><button class="btn light">Resend code</button></form><form method="post"><?php action('admin_password_cancel')?><button class="linkbutton">Cancel</button></form></div><?php else:?><form method="post" class="formbox"><?php action('admin_password')?><h2>Change administrator password</h2><p class="small">Password changes require a 6-digit email verification code.</p><?php field('current','Current password','','password',true,72);field('password','New password (12–72 characters)','','password',true,72);field('password_confirm','Confirm new password','','password',true,72);?><button class="btn">Send verification code</button></form><?php endif;?></div></div><?php break;
default: ?><h1>Page not found</h1><?php endswitch;?></main></div><?php foot(true);?>
