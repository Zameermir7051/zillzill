<?php
function handleStoreAction(): void {
 global $db,$config;guard();$action=val('action',40);$back='/?page=shop';
 try{
 switch($action){
 case 'register':
  $back='/?page=register';if(setting('store_open')!=='1')throw new RuntimeException('Registration will open when the store is ready.');if(($_POST['privacy_ack']??'')!=='1')throw new RuntimeException('Please review the privacy notice.');rate('register',6);$email=emailValue();$name=val('name',120);$pass=passValue();confirmPassValue($pass);
  if(one('SELECT id FROM users WHERE email=? LIMIT 1',[$email]))throw new RuntimeException('An account with this email already exists. Try signing in.');
  otpIssue('signup',$email,null,['name'=>$name,'password_hash'=>password_hash($pass,PASSWORD_DEFAULT)],'Verify your ZillZill Clothes account','Enter this code to finish creating your ZillZill Clothes account.');
  $_SESSION['pending_signup_email']=$email;
  flash('We sent a 6-digit verification code to '.$email.'.');redir('/?page=register&step=verify');
 case 'register_verify':
  $back='/?page=register&step=verify';rate('register_verify',10);
  $email=strtolower(trim((string)($_SESSION['pending_signup_email']??'')));
  if($email===''){$back='/?page=register';throw new RuntimeException('Your signup session expired. Please register again.');}
  $code=otpCodeValue();$row=otpVerify('signup',$email,$code);$payload=$row['payload'];
  if(empty($payload['name'])||empty($payload['password_hash'])){$back='/?page=register';throw new RuntimeException('Signup details expired. Please register again.');}
  $db->beginTransaction();
  if(one('SELECT id FROM users WHERE email=? LIMIT 1',[$email]))throw new RuntimeException('An account with this email already exists. Try signing in.');
  q('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)',[(string)$payload['name'],$email,(string)$payload['password_hash']]);
  $newId=(int)$db->lastInsertId();$db->commit();
  unset($_SESSION['pending_signup_email']);
  loginUser(one('SELECT * FROM users WHERE id=?',[$newId]));mergeGuestCartIntoUser($newId);flash('Email verified. Your account is ready.');redir('/?page=account');
 case 'register_resend':
  $back='/?page=register&step=verify';rate('register_resend',6);
  $email=strtolower(trim((string)($_SESSION['pending_signup_email']??'')));
  if($email===''){$back='/?page=register';throw new RuntimeException('Your signup session expired. Please register again.');}
  otpResend('signup',$email,'Verify your ZillZill Clothes account','Enter this code to finish creating your ZillZill Clothes account.');
  flash('A new 6-digit verification code was sent to '.$email.'.');redir($back);
 case 'register_cancel':
  $email=strtolower(trim((string)($_SESSION['pending_signup_email']??'')));
  if($email!=='')otpClear('signup',$email);
  unset($_SESSION['pending_signup_email']);redir('/?page=register');
 case 'login':
  $next=trim((string)($_POST['next']??''));
  $safeNext=$next==='checkout_buy_now'?'/?page=checkout&mode=buy_now':(($next!==''&&preg_match('/^(?:checkout|cart|wishlist|account|orders)$/',$next))?'/?page='.$next:'/?page=account');
  $back=$next!==''?'/?page=login&next='.rawurlencode($next):'/?page=login';
  $u=authenticate();loginUser($u);mergeGuestCartIntoUser((int)$u['id']);flash('Welcome back.');redir($safeNext);
 case 'logout':
  unset($_SESSION['uid'],$_SESSION['session_version'],$_SESSION['cart'],$_SESSION['buy_now'],$_SESSION['checkout_mode'],$_SESSION['checkout_token']);session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));redir('/');
 case 'forgot':
  $back='/?page=forgot';rate('reset',5);$email=emailValue();$u=one('SELECT id,email FROM users WHERE email=? AND active=1',[$email]);
  if($u&&mailConfigured()){
   try{otpIssue('forgot_password',$u['email'],(int)$u['id'],[],'Your ZillZill Clothes password reset code','Enter this code to reset your ZillZill Clothes password.');}catch(Throwable $err){error_log('Password reset OTP email unavailable');}
  }
  $_SESSION['pending_reset_email']=$email;
  flash('If that account exists and email is configured, a 6-digit verification code has been sent.');redir('/?page=reset');
 case 'forgot_resend':
  $back='/?page=reset';rate('reset_resend',5);
  $email=strtolower(trim((string)($_SESSION['pending_reset_email']??'')));
  if($email===''){$back='/?page=forgot';throw new RuntimeException('Enter your email address first.');}
  $u=one('SELECT id,email FROM users WHERE email=? AND active=1',[$email]);
  if($u&&mailConfigured()){
   try{otpResend('forgot_password',$u['email'],'Your ZillZill Clothes password reset code','Enter this code to reset your ZillZill Clothes password.');}catch(Throwable $err){if(strpos($err->getMessage(),'wait')!==false)throw $err;error_log('Password reset OTP resend unavailable');}
  }
  flash('If that account exists, a fresh verification code has been sent.');redir($back);
 case 'reset_otp':
  $back='/?page=reset';rate('reset_verify',10);$email=emailValue();$code=otpCodeValue();$pass=passValue();confirmPassValue($pass);
  $_SESSION['pending_reset_email']=$email;
  $row=otpVerify('forgot_password',$email,$code);
  $uid=(int)($row['user_id']??0);
  if(!$uid)throw new RuntimeException('Account not found.');
  $db->beginTransaction();
  q('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=? AND active=1',[password_hash($pass,PASSWORD_DEFAULT),$uid]);
  q('DELETE FROM password_resets WHERE user_id=?',[$uid]);
  $db->commit();
  unset($_SESSION['pending_reset_email']);
  flash('Password updated. Sign in with your new password.');redir('/?page=login');
 case 'reset':
  $token=val('token',64);$back='/?page=reset&token='.rawurlencode($token);$pass=passValue();confirmPassValue($pass);$db->beginTransaction();
  $r=one('SELECT * FROM password_resets WHERE token_hash=? AND expires_at>NOW() FOR UPDATE',[hash('sha256',$token)]);
  if(!$r)throw new RuntimeException('Invalid or expired reset link.');
  q('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=? AND active=1',[password_hash($pass,PASSWORD_DEFAULT),$r['user_id']]);q('DELETE FROM password_resets WHERE user_id=?',[$r['user_id']]);$db->commit();flash('Password updated. Sign in again.');redir('/?page=login');
 case 'add':
  $id=intValue('id',1,2147483647);$rawSize=trim((string)($_POST['size']??''));
  $back='/?page=product&id='.$id.($rawSize!==''?'&size='.rawurlencode($rawSize):'');
  $p=product($id);if(!$p)throw new RuntimeException('Product unavailable.');
  if($rawSize==='')throw new RuntimeException('Please select a size first.');
  $size=val('size',80);$qty=intValue('qty',1,20);if(!in_array($size,sizes($p),true))throw new RuntimeException('Choose a valid size.');
  $sizeAvail=productSizeAvailable($p,$size);
  if($sizeAvail<=0)throw new RuntimeException('Size '.$size.' is currently out of stock.');
  $isBuyNow=(($_POST['buy_now']??'')==='1');
  $key=$id.'|'.$size;
  if($isBuyNow){
   if(setting('store_open')!=='1')throw new RuntimeException('Checkout is currently unavailable.');
   if($qty>$sizeAvail)throw new RuntimeException('Only '.$sizeAvail.' left in size '.$size.'.');
   if($qty>$p['stock']||$qty>20)throw new RuntimeException('Not enough available stock.');
   $_SESSION['buy_now']=[$key=>['id'=>$id,'size'=>$size,'qty'=>$qty]];
   unset($_SESSION['checkout_token']);
   redir('/?page=checkout&mode=buy_now');
  }
  $items=cart();$existingKeyQty=(int)($items[$key]['qty']??0);
  if($existingKeyQty+$qty>$sizeAvail)throw new RuntimeException('Only '.$sizeAvail.' left in size '.$size.'.');
  $sum=$qty;foreach($items as $i)if((int)$i['id']===$id)$sum+=$i['qty'];if($sum>$p['stock']||$sum>20)throw new RuntimeException('Not enough available stock.');
  $items[$key]=['id'=>$id,'size'=>$size,'qty'=>$existingKeyQty+$qty];saveCart($items);
  $ret=trim((string)($_POST['return_to']??''));
  $dest=($ret!==''&&preg_match('#^/\?[A-Za-z0-9_=&%.\-\#]+$#',$ret))?$ret:'/?page=cart';
  flash('Added '.$p['name'].' ('.$size.') to your bag.');redir($dest);
 case 'cart_update':
  $back='/?page=cart';$key=val('key',160);$items=cart();if(!isset($items[$key]))throw new RuntimeException('Item no longer in bag.');
  $qty=intValue('qty',0,20);
  $newSize=trim((string)($_POST['new_size']??''));
  if($qty===0){
   unset($items[$key]);
  }else{
   $pid=(int)$items[$key]['id'];
   $p=product($pid);
   $targetSize=$newSize!==''?$newSize:(string)$items[$key]['size'];
   if(!$p||!in_array($targetSize,sizes($p),true))throw new RuntimeException('Item or size unavailable.');
   $sizeAvail=productSizeAvailable($p,$targetSize);
   if($sizeAvail<=0)throw new RuntimeException('Size '.$targetSize.' is currently out of stock.');
   $targetKey=$pid.'|'.$targetSize;
   $mergedQty=($targetKey!==$key&&isset($items[$targetKey]))?((int)$items[$targetKey]['qty']+$qty):$qty;
   if($mergedQty>$sizeAvail)throw new RuntimeException('Only '.$sizeAvail.' available in size '.$targetSize.'.');
   $sum=$mergedQty;
   foreach($items as $k=>$i){if($k!==$key&&$k!==$targetKey&&(int)$i['id']===$pid)$sum+=(int)$i['qty'];}
   if($sum>$p['stock']||$sum>20)throw new RuntimeException('Not enough stock.');
   if($targetKey!==$key){unset($items[$key]);}
   $items[$targetKey]=['id'=>$pid,'size'=>$targetSize,'qty'=>$mergedQty];
  }
  saveCart($items);unset($_SESSION['checkout_token']);flash('Bag updated.');redir($back);
 case 'wish':
  $u=requireUser();$id=intValue('id',1,2147483647);
  $ret=trim((string)($_POST['return_to']??''));
  $back=($ret!==''&&preg_match('#^/\?[A-Za-z0-9_=&%.\-]+$#',$ret))?$ret:'/?page=product&id='.$id;
  if(!product($id))throw new RuntimeException('Product unavailable.');
  if(one('SELECT product_id FROM wishlist WHERE user_id=? AND product_id=?',[$u['id'],$id])){q('DELETE FROM wishlist WHERE user_id=? AND product_id=?',[$u['id'],$id]);flash('Removed from wishlist.');}
  else{q('INSERT INTO wishlist(user_id,product_id) VALUES (?,?)',[$u['id'],$id]);flash('Saved to wishlist.');}
  redir($back);
 case 'place_order':
  $isBuyNow=(($_POST['mode']??'')==='buy_now')&&(($_SESSION['checkout_mode']??'')==='buy_now');
  $back=$isBuyNow?'/?page=checkout&mode=buy_now':'/?page=checkout';$u=me();$token=val('token',64);ensureStorefrontFeaturesSchema();
  $existing=one('SELECT order_number,email FROM orders WHERE checkout_token=?',[$token]);
  if($existing){rememberGuestOrder((string)$existing['order_number'],(string)$existing['email']);redir('/?page=order&number='.rawurlencode($existing['order_number']));}
  if(empty($_SESSION['checkout_token'])||!hash_equals($_SESSION['checkout_token'],$token))throw new RuntimeException('Checkout expired. Reload and try again.');
  if(($_POST['agree']??'')!=='1')throw new RuntimeException('Please accept the shipping and return policy.');
  $name=val('name',120);$email=$u?(string)$u['email']:emailValue('email');$uid=$u?(int)$u['id']:null;
  $phone=val('phone',32);$phoneDigits=preg_replace('/\D/','',$phone);if(!preg_match('/^[+0-9() -]{7,32}$/D',$phone)||strlen($phoneDigits)<7||strlen($phoneDigits)>15)throw new RuntimeException('Enter a valid phone number (7–15 digits).');
  $addr=val('address',1000);$city=val('city',120);$region=val('region',120);$pin=val('pin',6);if(!preg_match('/^[1-9][0-9]{5}$/D',$pin))throw new RuntimeException('Enter a valid Indian PIN code.');
  $items=$isBuyNow?buyNowItems():cart();if(!$items)throw new RuntimeException($isBuyNow?'Buy now session expired. Select the item again.':'Bag is empty.');
  $db->beginTransaction();$open=q("SELECT value FROM settings WHERE name='store_open' FOR UPDATE")->fetchColumn();if($open!=='1')throw new RuntimeException('The store is not accepting orders yet.');
  $group=[];foreach($items as $i)$group[(int)$i['id']]=($group[(int)$i['id']]??0)+(int)$i['qty'];ksort($group);
  $products=[];foreach($group as $id=>$qty){$p=product($id,true);if(!$p||$qty>$p['stock'])throw new RuntimeException('Stock changed. Please review your bag.');$products[$id]=$p;}
  $subtotal=0;foreach($items as $i){$p=$products[$i['id']];if(!in_array($i['size'],sizes($p),true)||$i['qty']>productSizeAvailable($p,(string)$i['size']))throw new RuntimeException('Selected size stock changed. Please review your bag.');$subtotal+=(int)$p['price_paise']*(int)$i['qty'];}
  $shipping=(int)setting('shipping_paise','0');$total=$subtotal+$shipping;if($total!==(int)($_SESSION['checkout_quote']??-1))throw new RuntimeException('Prices or shipping changed. Review the updated total.');if($total>4294967295)throw new RuntimeException('Order value too high.');
  $number='ZZ-'.strtoupper(bin2hex(random_bytes(7)));$full=implode(', ',[$addr,$city,$region,$pin,'India']);
  ensurePaymentMethodSchema();$rawPayMethod=strtolower(val('payment_method',32,false));if($rawPayMethod!==''&&!paymentMethodEnabled($rawPayMethod))throw new RuntimeException('That online payment method is not available yet. Please choose Cash on Delivery.');$payMethod=normalizePaymentMethod($rawPayMethod);$payLabel=paymentMethodLabel($payMethod);q('INSERT INTO orders(user_id,order_number,checkout_token,customer_name,email,phone,address,subtotal_paise,shipping_paise,total_paise,payment_method) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$uid,$number,$token,$name,$email,$phone,$full,$subtotal,$shipping,$total,$payMethod]);$oid=(int)$db->lastInsertId();
  foreach($items as $i){$p=$products[$i['id']];q('INSERT INTO order_items(order_id,product_id,product_name,sku,size,quantity,price_paise) VALUES (?,?,?,?,?,?,?)',[$oid,$p['id'],$p['name'],$p['sku'],$i['size'],$i['qty'],$p['price_paise']]);decrementSizeStock((int)$p['id'],(string)$i['size'],(int)$i['qty']);}
  foreach($group as $id=>$qty)q('UPDATE products SET stock=stock-?,row_version=row_version+1 WHERE id=?',[$qty,$id]);
  $title='Order received: '.$number;$msg='Your '.$payLabel.' order of '.money($total).' has been placed'.($payMethod==='cod'?'':' (payment pending — online gateway will be enabled soon)').'. Order number: '.$number.'.';
  if($uid)notif($uid,$oid,$title,$msg);
  $emails=[queueEmail($email,$title,$msg)];
  foreach(all("SELECT id,email FROM users WHERE role='admin' AND active=1") as $a){$t='New order: '.$number;$m='A new '.($uid?'':'guest ').$payLabel.' order of '.money($total).' needs your attention in the admin panel.';notif((int)$a['id'],$oid,$t,$m);$emails[]=queueEmail($a['email'],$t,$m);}
  $db->commit();rememberGuestOrder($number,$email);if($isBuyNow){unset($_SESSION['buy_now'],$_SESSION['checkout_mode']);}else{saveCart([]);unset($_SESSION['checkout_mode']);}unset($_SESSION['checkout_token']);deliver($emails);flash('Order placed successfully. Save your order number '.$number.' to track delivery.');redir('/?page=order&number='.rawurlencode($number));
 case 'order_track':
  $back='/?page=order';rate('order_track',12);
  $num=strtoupper(val('order_number',40));$email=emailValue('email');
  $o=one('SELECT order_number,email FROM orders WHERE order_number=? AND LOWER(email)=?',[$num,$email]);
  if(!$o)throw new RuntimeException('No order found matching that order number and email.');
  rememberGuestOrder((string)$o['order_number'],(string)$o['email']);
  redir('/?page=order&number='.rawurlencode($o['order_number']));
 case 'review_submit':
  $id=intValue('id',1,2147483647);$back='/?page=product&id='.$id.'#reviews';rate('review_submit',8);ensureStorefrontFeaturesSchema();
  $p=product($id);if(!$p)throw new RuntimeException('Product unavailable.');
  $u=me();$rating=intValue('rating',1,5);$title=val('title',160,false);$body=val('body',2000);
  $rName=$u?(string)$u['name']:val('reviewer_name',120);
  $rEmail=$u?(string)$u['email']:emailValue('reviewer_email');
  $uid=$u?(int)$u['id']:null;
  $verified=hasVerifiedPurchase($id,$uid,$rEmail)?1:0;
  q('INSERT INTO product_reviews(product_id,user_id,reviewer_name,reviewer_email,rating,title,body,verified_purchase) VALUES (?,?,?,?,?,?,?,?)',[$id,$uid,$rName,$rEmail,$rating,$title,$body,$verified]);
  flash($verified?'Thank you! Your verified review has been published.':'Thank you! Your review has been published.');
  redir($back);
 case 'back_in_stock':
  $id=intValue('id',1,2147483647);$back='/?page=product&id='.$id;rate('back_in_stock',8);ensureStorefrontFeaturesSchema();
  $p=product($id);if(!$p)throw new RuntimeException('Product unavailable.');
  $size=val('size',80,false);$u=me();$email=$u?(string)$u['email']:emailValue('email');
  saveBackInStockAlert($id,$size,$email);
  flash('You’re on the list! We’ll email '.$email.' as soon as '.$p['name'].($size?' ('.$size.')':'').' is back in stock.');
  redir($back);
 case 'price_drop':
  $id=intValue('id',1,2147483647);$back='/?page=product&id='.$id;rate('price_drop',8);ensureStorefrontFeaturesSchema();
  $p=product($id);if(!$p)throw new RuntimeException('Product unavailable.');
  $u=me();$email=$u?(string)$u['email']:emailValue('email');
  savePriceDropAlert($id,$email,(int)$p['price_paise']);
  flash('Price-drop alert set! We’ll email '.$email.' if '.$p['name'].' drops in price.');
  redir($back);
 case 'return_request':
  $ordNum=strtoupper(val('order_number',40));$back='/?page=order&number='.rawurlencode($ordNum);
  rate('return_request',6);ensureStorefrontFeaturesSchema();
  $o=one('SELECT * FROM orders WHERE order_number=?',[$ordNum]);
  $u=me();
  if(!$o||!canViewGuestOrder($o,$u))throw new RuntimeException('Order not found or access denied.');
  if($o['status']!=='delivered')throw new RuntimeException('Returns and exchanges can be requested once an order is delivered.');
  $reqType=val('request_type',20);
  if(!in_array($reqType,['return','exchange'],true))throw new RuntimeException('Choose Return or Exchange.');
  $itemLabel=val('item_label',200);
  $parts=explode('|',$itemLabel,2);
  $itemName=trim($parts[0]??'');$itemSize=trim($parts[1]??'');
  $newSize=$reqType==='exchange'?val('new_size',80,false):'';
  $reason=val('reason',160);
  $notes=val('notes',1000,false);
  saveReturnRequest((int)$o['id'],(string)$o['order_number'],$itemName,$itemSize,$reqType,$newSize,$reason,$notes,(string)$o['email']);
  flash(ucfirst($reqType).' request submitted for '.$itemName.'. Our team will confirm pickup details shortly.');
  redir($back);
 case 'read_notifications':
  $u=requireUser();q('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL',[$u['id']]);redir('/?page=notifications');
 case 'profile':
  $back='/?page=edit-profile';$u=requireUser();$name=val('name',120);
  q('UPDATE users SET name=? WHERE id=?',[$name,$u['id']]);flash('Profile updated.');redir('/?page=account');
 case 'profile_pw_change':
  $back='/?page=change-password';$u=requireUser();rate('pw_change_otp',6);
  $current=(string)($_POST['current']??'');
  if(!password_verify($current,$u['password_hash']))throw new RuntimeException('Current password is incorrect.');
  $p=passValue();confirmPassValue($p);
  otpIssue('change_password',$u['email'],(int)$u['id'],['password_hash'=>password_hash($p,PASSWORD_DEFAULT)],'Confirm your ZillZill Clothes password change','Enter this code to confirm changing your account password.');
  $_SESSION['pending_pw_change']=true;
  flash('We sent a 6-digit verification code to '.$u['email'].' to confirm your password change.');redir($back);
 case 'profile_pw_verify':
  $back='/?page=change-password';$u=requireUser();rate('pw_change_verify',10);
  $row=otpVerify('change_password',$u['email'],otpCodeValue());
  $hash=(string)($row['payload']['password_hash']??'');
  if($hash==='')throw new RuntimeException('Password change request expired. Please submit your new password again.');
  q('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[$hash,$u['id']]);
  $_SESSION['session_version']=(int)$u['session_version']+1;
  unset($_SESSION['pending_pw_change']);
  flash('Password updated successfully.');redir('/?page=account');
 case 'profile_pw_resend':
  $back='/?page=change-password';$u=requireUser();rate('pw_change_resend',6);
  otpResend('change_password',$u['email'],'Confirm your ZillZill Clothes password change','Enter this code to confirm changing your account password.');
  flash('A new 6-digit verification code was sent to '.$u['email'].'.');redir($back);
 case 'profile_pw_cancel':
  $back='/?page=change-password';$u=requireUser();
  otpClear('change_password',$u['email']);
  unset($_SESSION['pending_pw_change']);
  flash('Password change cancelled.');redir($back);
 case 'contact':
  $back='/?page=contact';rate('contact',6);ensureSupportSchema();
  $u=me();$name=val('name',120);$email=emailValue();$subject=val('subject',160);$orderNum=strtoupper(val('order_number',40,false));$message=val('message',3000);
  $ticketNumber=supportGenerateNumber();$uid=$u?(int)$u['id']:null;
  $db->beginTransaction();
  q('INSERT INTO support_tickets(ticket_number,user_id,name,email,order_number,subject,status) VALUES (?,?,?,?,?,?,?)',[$ticketNumber,$uid,$name,$email,$orderNum,$subject,'open']);
  $tid=(int)$db->lastInsertId();
  q('INSERT INTO support_replies(ticket_id,sender_type,sender_name,message) VALUES (?,?,?,?)',[$tid,'customer',$name,$message]);
  $title='New support ticket '.$ticketNumber.': '.substr($subject,0,80);
  $preview=strlen($message)>140?substr($message,0,140).'...':$message;
  $notifMsg=substr($name.' ('.$email.'): '.$preview,0,250);
  $adminBody="New support ticket on ZillZill Clothes\n\nTicket: ".$ticketNumber."\nSubject: ".$subject.($orderNum?"\nOrder: ".$orderNum:'')."\nFrom: ".$name."\nEmail: ".$email."\n\nMessage:\n".$message."\n\nReply in the admin panel under Messages.";
  $emails=[];$sentTo=[];
  foreach(all("SELECT id,email FROM users WHERE role='admin' AND active=1") as $a){
   notif((int)$a['id'],null,$title,$notifMsg);
   $addr=strtolower((string)$a['email']);
   if($addr!==''&&!isset($sentTo[$addr])){$emails[]=queueEmail($a['email'],$title,$adminBody);$sentTo[$addr]=true;}
  }
  $support=strtolower(trim(setting('contact_email')));
  if($support!==''&&filter_var($support,FILTER_VALIDATE_EMAIL)&&!isset($sentTo[$support])){$emails[]=queueEmail($support,$title,$adminBody);}
  $trackLink=rtrim((string)($config['site_url']??''),'/').'/?page=ticket&number='.rawurlencode($ticketNumber);
  $custBody="We have received your support request on ZillZill Clothes.\n\nTicket number: ".$ticketNumber."\nSubject: ".$subject."\n\nTrack your ticket and view replies here:\n".$trackLink."\n\nKeep your ticket number and email address handy to check status updates.";
  $emails[]=queueEmail($email,'Support ticket received: '.$ticketNumber,$custBody);
  $db->commit();
  supportRememberTicket($ticketNumber,$email);
  deliver($emails);
  flash('Support ticket '.$ticketNumber.' created. Save this number to track replies.');
  redir('/?page=ticket&number='.rawurlencode($ticketNumber));
 case 'ticket_track':
  $back='/?page=ticket';rate('ticket_track',12);ensureSupportSchema();
  $ticketNumber=strtoupper(val('ticket_number',32));$email=emailValue();
  $t=supportFindTicket($ticketNumber);
  if(!$t||strtolower((string)$t['email'])!==$email)throw new RuntimeException('No support ticket found matching that ticket number and email.');
  supportRememberTicket($ticketNumber,$email);
  redir('/?page=ticket&number='.rawurlencode($ticketNumber));
 case 'ticket_reply':
  $ticketNumber=strtoupper(val('ticket_number',32));$back='/?page=ticket&number='.rawurlencode($ticketNumber);
  rate('ticket_reply',10);ensureSupportSchema();
  $u=me();$t=supportFindTicket($ticketNumber);
  if(!$t||!supportCanAccessTicket($t,$u))throw new RuntimeException('Support ticket not found.');
  $message=val('message',3000);$senderName=$u?$u['name']:$t['name'];
  $db->beginTransaction();
  q('INSERT INTO support_replies(ticket_id,sender_type,sender_name,message) VALUES (?,?,?,?)',[(int)$t['id'],'customer',$senderName,$message]);
  q("UPDATE support_tickets SET status='open',updated_at=NOW() WHERE id=?",[(int)$t['id']]);
  $title='Reply on ticket '.$t['ticket_number'].': '.substr($t['subject'],0,70);
  $preview=strlen($message)>140?substr($message,0,140).'...':$message;
  $notifMsg=substr($senderName.' ('.$t['email'].'): '.$preview,0,250);
  $adminBody="Customer replied to support ticket ".$t['ticket_number']."\n\nSubject: ".$t['subject']."\nFrom: ".$senderName." (".$t['email'].")\n\nReply:\n".$message."\n\nOpen Messages in the admin panel to respond.";
  $emails=[];$sentTo=[];
  foreach(all("SELECT id,email FROM users WHERE role='admin' AND active=1") as $a){
   notif((int)$a['id'],null,$title,$notifMsg);
   $addr=strtolower((string)$a['email']);
   if($addr!==''&&!isset($sentTo[$addr])){$emails[]=queueEmail($a['email'],$title,$adminBody);$sentTo[$addr]=true;}
  }
  $support=strtolower(trim(setting('contact_email')));
  if($support!==''&&filter_var($support,FILTER_VALIDATE_EMAIL)&&!isset($sentTo[$support])){$emails[]=queueEmail($support,$title,$adminBody);}
  $db->commit();deliver($emails);
  flash('Your reply has been sent.');redir($back);
 case 'subscribe':
  $back='/';rate('subscribe',8);$email=emailValue();q('INSERT IGNORE INTO subscribers(email) VALUES (?)',[$email]);flash('Your subscription was saved.');redir('/');
 case 'unsubscribe':
  $back='/?page=account';$u=requireUser();q('DELETE FROM subscribers WHERE email=?',[$u['email']]);flash('Unsubscribed.');redir($back);
 default: throw new RuntimeException('Unknown request.');
 }
 }catch(Throwable $err){if($db->inTransaction())$db->rollBack();flash(safeError($err),'error');redir($back);}
}
