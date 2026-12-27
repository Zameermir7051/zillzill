<?php
function adminAction(array $admin): void {
 global $db,$config;guard();$a=val('action',40);$back='/admin/index.php';
 try{
 switch($a){
 case 'product_save':
  $id=intValue('id',0,2147483647);$back='/admin/index.php?page=product&id='.$id;
  $old=$id?one('SELECT * FROM products WHERE id=?',[$id]):null;if($id&&!$old)throw new RuntimeException('Product not found.');
  $name=val('name',160);$sku=val('sku',80);$description=val('description',5000);$color=val('color',80,false);$cat=intValue('category',1,2147483647);
  if(!one('SELECT id FROM categories WHERE id=?',[$cat]))throw new RuntimeException('Category not found.');
  $price=paise('price');$compare=paise('compare');$stock=intValue('stock',0,1000000);$sizes=val('sizes',255);$parts=array_unique(array_filter(array_map('trim',explode(',',$sizes))));if(!$parts||count($parts)>20)throw new RuntimeException('Enter up to 20 sizes.');foreach($parts as $s)if(strlen($s)>80)throw new RuntimeException('A size is too long.');$sizes=implode(',',$parts);
  $active=isset($_POST['active'])?1:0;if($price<=0&&$active)throw new RuntimeException('Published products need a positive price.');
  $image=uploadImage($old['image']??'');if(!$image)throw new RuntimeException('Upload a product image.');
  $args=[$cat,$sku,$name,$description,$color,$image,$sizes,$price,$compare,$stock,$active];
  if($id){$args[]=$id;$args[]=intValue('row_version',1,2147483647);$updated=q('UPDATE products SET category_id=?,sku=?,name=?,description=?,color=?,image=?,sizes=?,price_paise=?,compare_paise=?,stock=?,active=?,row_version=row_version+1 WHERE id=? AND row_version=?',$args)->rowCount();if(!$updated)throw new RuntimeException('Product stock or details changed. Reload and try again.');}
  else q('INSERT INTO products(category_id,sku,name,description,color,image,sizes,price_paise,compare_paise,stock,active) VALUES (?,?,?,?,?,?,?,?,?,?,?)',$args);
  flash('Product saved.');redir('/admin/index.php?page=products');
 case 'product_remove':
  $back='/admin/index.php?page=products';$id=intValue('id',1,2147483647);$db->beginTransaction();$p=one('SELECT * FROM products WHERE id=? FOR UPDATE',[$id]);if(!$p)throw new RuntimeException('Product not found.');
  if(one('SELECT id FROM order_items WHERE product_id=? LIMIT 1',[$id])){q('UPDATE products SET active=0,row_version=row_version+1 WHERE id=?',[$id]);flash('Product removed from the store; historical orders retained.');}else{q('DELETE FROM products WHERE id=?',[$id]);flash('Product deleted.');}
  $db->commit();redir($back);
 case 'category_save':
  ensureCatalogSchema();
  $back='/admin/index.php?page=categories';$id=intValue('id',0,2147483647);$name=val('name',100);$on=isset($_POST['active'])?1:0;
  $parentRaw=(int)($_POST['parent_id']??0);
  $parentId=$parentRaw>0?$parentRaw:null;
  if($parentId!==null){
   if($id&&$parentId===$id)throw new RuntimeException('A category cannot be its own parent.');
   $parentRow=one('SELECT id,parent_id FROM categories WHERE id=?',[$parentId]);
   if(!$parentRow||!empty($parentRow['parent_id']))throw new RuntimeException('Choose a top-level parent category.');
  }
  $slug=catalogUniqueSlug($name,$parentId,$id);
  if($id){
   q('UPDATE categories SET name=?,parent_id=?,slug=?,active=? WHERE id=?',[$name,$parentId,$slug,$on,$id]);
  }else{
   $nextOrder=(int)scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories WHERE '.($parentId===null?'parent_id IS NULL':'parent_id=?'),$parentId===null?[]:[$parentId]);
   q("INSERT INTO categories(parent_id,name,slug,image,sort_order,active) VALUES (?,?,?,'',?,?)",[$parentId,$name,$slug,$nextOrder,$on]);
  }
  flash('Category saved.');redir($back);
 case 'category_remove':
  ensureCatalogSchema();
  $back='/admin/index.php?page=categories';$id=intValue('id',1,2147483647);
  if(one('SELECT id FROM products WHERE category_id=? LIMIT 1',[$id])||one('SELECT id FROM categories WHERE parent_id=? LIMIT 1',[$id])){
   q('UPDATE categories SET active=0 WHERE id=?',[$id]);
  }else{
   q('DELETE FROM categories WHERE id=?',[$id]);
  }
  flash('Category removed or hidden with its existing products.');redir($back);
 case 'user_save':
  $id=intValue('id',0,2147483647);$back='/admin/index.php?page=user&id='.$id;$name=val('name',120);$email=emailValue();$active=isset($_POST['active'])?1:0;$pass=(string)($_POST['password']??'');
  if($id){$u=one("SELECT * FROM users WHERE id=? AND role='customer'",[$id]);if(!$u)throw new RuntimeException('Only customer accounts are managed here.');
   if($pass!==''){$pass=passValue();q("UPDATE users SET name=?,email=?,active=?,password_hash=?,session_version=session_version+1 WHERE id=? AND role='customer'",[$name,$email,$active,password_hash($pass,PASSWORD_DEFAULT),$id]);}
   else q("UPDATE users SET name=?,email=?,active=?,session_version=session_version+1 WHERE id=? AND role='customer'",[$name,$email,$active,$id]);q('DELETE FROM password_resets WHERE user_id=?',[$id]);
  }else{$pass=passValue();q("INSERT INTO users(name,email,password_hash,active,role) VALUES (?,?,?,?,'customer')",[$name,$email,password_hash($pass,PASSWORD_DEFAULT),$active]);}
  flash('Customer account saved.');redir('/admin/index.php?page=users');
 case 'user_remove':
  $back='/admin/index.php?page=users';$id=intValue('id',1,2147483647);$u=one("SELECT * FROM users WHERE id=? AND role='customer'",[$id]);if(!$u)throw new RuntimeException('Customer not found.');
  if(one('SELECT id FROM orders WHERE user_id=? LIMIT 1',[$id])){q("UPDATE users SET active=0,session_version=session_version+1 WHERE id=? AND role='customer'",[$id]);flash('Customer disabled; order records retained.');}else{q("DELETE FROM users WHERE id=? AND role='customer'",[$id]);flash('Customer account deleted.');}redir($back);
 case 'order_update':
  $id=intValue('id',1,2147483647);$back='/admin/index.php?page=order&id='.$id;$status=val('status',20);$pay=val('payment',20);$tracking=val('tracking',255,false);
  $db->beginTransaction();$o=one('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id]);if(!$o)throw new RuntimeException('Order not found.');
  $trans=['pending'=>['pending','confirmed','cancelled'],'confirmed'=>['confirmed','shipped','cancelled'],'shipped'=>['shipped','delivered','cancelled'],'delivered'=>['delivered'],'cancelled'=>['cancelled']];
  if(!in_array($status,$trans[$o['status']],true)||!in_array($pay,['paid','unpaid'],true))throw new RuntimeException('Invalid order status transition.');
  if($status==='cancelled'&&$pay==='paid')throw new RuntimeException('Record payment as unpaid only after resolving any refund outside the system.');
  if($pay==='paid'&&$status!=='delivered')throw new RuntimeException('Mark COD paid only once delivered.');
  if($status==='cancelled'&&$o['status']!=='cancelled'){foreach(all('SELECT product_id,size,quantity FROM order_items WHERE order_id=?',[$id]) as $si)restoreSizeStock((int)$si['product_id'],(string)$si['size'],(int)$si['quantity']);foreach(all('SELECT product_id,SUM(quantity) qty FROM order_items WHERE order_id=? GROUP BY product_id ORDER BY product_id',[$id]) as $i)q('UPDATE products SET stock=stock+?,row_version=row_version+1 WHERE id=?',[$i['qty'],$i['product_id']]);}
  q('UPDATE orders SET status=?,payment_status=?,tracking=? WHERE id=?',[$status,$pay,$tracking,$id]);$emails=[];
  if($o['status']!==$status||$o['tracking']!==$tracking||$o['payment_status']!==$pay){
   $title='Order '.$o['order_number'].': '.stateLabel($status);$msg='Order status: '.stateLabel($status).'. Payment: '.stateLabel($pay).'.'.($tracking?' Tracking: '.$tracking:'');
   if(!empty($o['user_id']))notif((int)$o['user_id'],$id,$title,$msg);$emails[]=queueEmail($o['email'],$title,$msg);
   foreach(all("SELECT id FROM users WHERE role='admin' AND active=1 AND id<>?",[$admin['id']]) as $a2)notif((int)$a2['id'],$id,$title,$msg);
  }
  $db->commit();deliver($emails);flash('Order updated.');redir($back);
 case 'read_admin':
  q('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL',[$admin['id']]);redir('/admin/index.php?page=notifications');
 case 'test_mail':
  $back='/admin/index.php?page=mail';rate('test_email',5);if(!mailConfigured())throw new RuntimeException('Complete email configuration first.');$mid=queueEmail($admin['email'],'ZillZill order email test','This confirms that the store can pass transactional email to the configured provider.');flash(sendQueued($mid)?'Test email accepted by provider. Check your inbox.':'Test failed. Check the delivery queue.');redir($back);
 case 'retry_mail':
  $back='/admin/index.php?page=mail';$id=intValue('id',1,2147483647);flash(sendQueued($id)?'Email sent to provider.':'Email not sent; check configuration or retry later.');redir($back);
 case 'ticket_reply':
  ensureSupportSchema();$id=intValue('id',1,2147483647);$back='/admin/index.php?page=ticket&id='.$id;
  $message=val('message',3000);$status=val('status',20);
  if(!in_array($status,['open','answered','closed'],true))throw new RuntimeException('Invalid ticket status.');
  $db->beginTransaction();
  $t=one('SELECT * FROM support_tickets WHERE id=? FOR UPDATE',[$id]);if(!$t)throw new RuntimeException('Support ticket not found.');
  q('INSERT INTO support_replies(ticket_id,sender_type,sender_name,message) VALUES (?,?,?,?)',[$id,'admin',$admin['name'],$message]);
  q('UPDATE support_tickets SET status=?,updated_at=NOW() WHERE id=?',[$status,$id]);
  $title='Support reply on '.$t['ticket_number'];
  $preview=strlen($message)>160?substr($message,0,160).'...':$message;
  $custUid=!empty($t['user_id'])?(int)$t['user_id']:0;
  if(!$custUid){$cu=one('SELECT id FROM users WHERE LOWER(email)=? AND active=1 LIMIT 1',[strtolower((string)$t['email'])]);if($cu)$custUid=(int)$cu['id'];}
  if($custUid)notif($custUid,null,$title,$preview);
  $trackLink=rtrim((string)($config['site_url']??''),'/').'/?page=ticket&number='.rawurlencode($t['ticket_number']);
  $mailBody="You have a new reply from ZillZill Clothes Support.\n\nTicket: ".$t['ticket_number']."\nSubject: ".$t['subject']."\nStatus: ".supportStatusLabel($status)."\n\nReply:\n".$message."\n\nView full conversation and reply here:\n".$trackLink;
  $emails=[queueEmail($t['email'],$title.': '.$t['subject'],$mailBody)];
  $db->commit();deliver($emails);
  flash('Reply sent to customer.');redir($back);
 case 'ticket_status':
  ensureSupportSchema();$id=intValue('id',1,2147483647);$back='/admin/index.php?page=ticket&id='.$id;
  $status=val('status',20);if(!in_array($status,['open','answered','closed'],true))throw new RuntimeException('Invalid ticket status.');
  $t=supportFindTicketById($id);if(!$t)throw new RuntimeException('Support ticket not found.');
  q('UPDATE support_tickets SET status=?,updated_at=NOW() WHERE id=?',[$status,$id]);
  flash('Ticket status updated to '.supportStatusLabel($status).'.');redir($back);
 case 'contact_toggle':
  $back='/admin/index.php?page=messages';$id=intValue('id',1,2147483647);q('UPDATE contacts SET resolved=1-resolved WHERE id=?',[$id]);flash('Message updated.');redir($back);
 case 'subscriber_remove':
  $back='/admin/index.php?page=subscribers';q('DELETE FROM subscribers WHERE email=?',[emailValue()]);flash('Subscriber removed.');redir($back);
 case 'settings':
  $back='/admin/index.php?page=settings';$ship=paise('shipping');$email=val('contact_email',254,false);if($email&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid support email.');$policy=val('policy',10000);$privacy=val('privacy',10000);$open=isset($_POST['store_open'])?'1':'0';
  if($open==='1'&&(!$email||strlen($policy)<40||strlen($privacy)<40||!one('SELECT p.id FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND p.stock>0 AND c.active=1 LIMIT 1')))throw new RuntimeException('To open the store, enter a support email, approved policy and at least one stocked active product.');
  $db->beginTransaction();setSetting('store_open',$open);setSetting('shipping_paise',(string)$ship);setSetting('contact_email',$email);setSetting('policy',$policy);setSetting('privacy',$privacy);$db->commit();flash('Store settings saved.');redir($back);
 case 'admin_logout':
  logoutAdmin();flash('Signed out of admin panel.');redir('/admin/index.php');
 case 'admin_password':
  $back='/admin/index.php?page=settings';rate('admin_pw_otp',6);$current=(string)($_POST['current']??'');if(!password_verify($current,$admin['password_hash']))throw new RuntimeException('Current password does not match.');$pass=passValue();confirmPassValue($pass);
  otpIssue('admin_change_password',$admin['email'],(int)$admin['id'],['password_hash'=>password_hash($pass,PASSWORD_DEFAULT)],'Confirm ZillZill administrator password change','Enter this code to confirm changing your ZillZill Clothes administrator password.');
  $_SESSION['pending_admin_pw_change']=true;
  flash('We sent a 6-digit verification code to '.$admin['email'].' to confirm your password change.');redir($back);
 case 'admin_password_verify':
  $back='/admin/index.php?page=settings';rate('admin_pw_verify',10);
  $row=otpVerify('admin_change_password',$admin['email'],otpCodeValue());
  $hash=(string)($row['payload']['password_hash']??'');
  if($hash==='')throw new RuntimeException('Password change request expired. Please submit your new password again.');
  q('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[$hash,$admin['id']]);
  $_SESSION['admin_session_version']=(int)$admin['session_version']+1;
  unset($_SESSION['pending_admin_pw_change']);
  flash('Administrator password updated.');redir($back);
 case 'admin_password_resend':
  $back='/admin/index.php?page=settings';rate('admin_pw_resend',6);
  otpResend('admin_change_password',$admin['email'],'Confirm ZillZill administrator password change','Enter this code to confirm changing your ZillZill Clothes administrator password.');
  flash('A new 6-digit verification code was sent to '.$admin['email'].'.');redir($back);
 case 'admin_password_cancel':
  $back='/admin/index.php?page=settings';
  otpClear('admin_change_password',$admin['email']);
  unset($_SESSION['pending_admin_pw_change']);
  flash('Administrator password change cancelled.');redir($back);
 default:throw new RuntimeException('Unknown management action.');
 }
 }catch(Throwable $err){if($db->inTransaction())$db->rollBack();flash(safeError($err),'error');redir($back);}
}
