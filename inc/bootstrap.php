<?php
declare(strict_types=1);
ini_set('display_errors','0');
error_reporting(E_ALL);
$configPath=__DIR__.'/config.php';
if(!is_file($configPath)){
 http_response_code(503);
 exit('Store configuration missing. Copy inc/config.example.php to inc/config.php and enter your database details.');
}
$config=require $configPath;
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Cache-Control: no-store');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');
session_start();
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
try {
 $db=new PDO('mysql:host='.$config['db_host'].';dbname='.$config['db_name'].';charset=utf8mb4',$config['db_user'],$config['db_pass'],[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
 $db->exec("SET time_zone = '+00:00'");
} catch(Throwable $e) {
 http_response_code(503); exit('Store temporarily unavailable. The owner must configure the database in inc/config.php and import database/schema.sql.');
}
function q(string $sql,array $args=[]): PDOStatement {global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function one(string $sql,array $args=[]): ?array {return q($sql,$args)->fetch()?:null;}
function all(string $sql,array $args=[]): array {return q($sql,$args)->fetchAll();}
function scalar(string $sql,array $args=[]) {return q($sql,$args)->fetchColumn();}
function e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money($p): string {return '₹'.number_format(((int)$p)/100,2);}
function redir(string $path): void {header('Location: '.$path, true,303);exit;}
function csrf(): string {return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function guard(): void {if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){http_response_code(403);exit('Invalid form session. Reload the page.');}}
function val(string $key,int $limit=255,bool $required=true): string {
 $v=trim((string)($_POST[$key]??''));if(($required && $v==='')||strlen($v)>$limit) throw new RuntimeException('Please check the '.$key.' field.');return $v;
}
function emailValue(string $key='email'): string {$v=strtolower(val($key,254));if(!filter_var($v,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');return $v;}
function passValue(string $key='password'): string {$p=(string)($_POST[$key]??'');if(strlen($p)<12||strlen($p)>72) throw new RuntimeException('Use a password of 12–72 characters.');return $p;}
function confirmPassValue(string $pass,string $key='password_confirm'): void {if(!hash_equals($pass,(string)($_POST[$key]??'')))throw new RuntimeException('Passwords do not match.');}
function intValue(string $key,int $min,int $max): int {$v=filter_var($_POST[$key]??null,FILTER_VALIDATE_INT);if($v===false||$v<$min||$v>$max) throw new RuntimeException('Invalid '.$key.'.');return $v;}
function paise(string $key): int {$v=val($key,14);if(!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D',$v))throw new RuntimeException('Enter a valid rupee amount.');return (int)round((float)$v*100);}
function flash(string $msg,string $type='ok'): void {$_SESSION['flash']=[$msg,$type];}
function showFlash(): void {if(isset($_SESSION['flash'])){[$s,$t]=$_SESSION['flash'];unset($_SESSION['flash']);echo '<div role="status" class="notice '.($t==='error'?'error':'').'">'.e($s).'</div>';}}
function setting(string $name,string $default=''): string {$r=scalar('SELECT value FROM settings WHERE name=?',[$name]);return $r===false?$default:(string)$r;}
function setSetting(string $name,string $value): void {q('INSERT INTO settings(name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$name,$value]);}
function me(): ?array {
 static $done=false,$u=null;if($done)return $u;$done=true;
 if(!empty($_SESSION['uid'])){$u=one('SELECT * FROM users WHERE id=? AND active=1',[(int)$_SESSION['uid']]);if(!$u||(int)$u['session_version']!==(int)($_SESSION['session_version']??0)){unset($_SESSION['uid'],$_SESSION['session_version']);$u=null;}}
 return $u;
}
function meAdmin(): ?array {
 static $done=false,$u=null;if($done)return $u;$done=true;
 if(!empty($_SESSION['admin_uid'])){$u=one("SELECT * FROM users WHERE id=? AND role='admin' AND active=1",[(int)$_SESSION['admin_uid']]);if(!$u||(int)$u['session_version']!==(int)($_SESSION['admin_session_version']??0)){unset($_SESSION['admin_uid'],$_SESSION['admin_session_version']);$u=null;}}
 return $u;
}
function requireUser(bool $admin=false): array {$u=$admin?meAdmin():me();if(!$u)redir($admin?'/admin/index.php':'/?page=login');if($admin&&$u['role']!=='admin'){http_response_code(403);exit('Admin access required.');}return $u;}
function loginUser(array $u): void {session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];$_SESSION['session_version']=(int)$u['session_version'];$_SESSION['csrf']=bin2hex(random_bytes(32));}
function loginAdmin(array $u): void {session_regenerate_id(true);if((int)($_SESSION['uid']??0)===(int)$u['id'])unset($_SESSION['uid'],$_SESSION['session_version']);$_SESSION['admin_uid']=(int)$u['id'];$_SESSION['admin_session_version']=(int)$u['session_version'];$_SESSION['csrf']=bin2hex(random_bytes(32));}
function logoutAdmin(): void {unset($_SESSION['admin_uid'],$_SESSION['admin_session_version']);session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));}
function rate(string $type,int $max=8,int $minutes=15): void {
 $hash=hash('sha256',$type.'|'.($_SERVER['REMOTE_ADDR']??'unknown'));
 q('INSERT INTO login_attempts(key_hash,attempts,expires_at) VALUES (?,1,DATE_ADD(NOW(),INTERVAL '.$minutes.' MINUTE)) ON DUPLICATE KEY UPDATE attempts=IF(expires_at<NOW(),1,attempts+1),expires_at=IF(expires_at<NOW(),DATE_ADD(NOW(),INTERVAL '.$minutes.' MINUTE),expires_at)',[$hash]);
 if((int)scalar('SELECT attempts FROM login_attempts WHERE key_hash=?',[$hash])>$max)throw new RuntimeException('Too many requests. Please try again later.');
}
function authenticate(): array {
 rate('login');$email=emailValue();$p=(string)($_POST['password']??'');
 $u=one('SELECT * FROM users WHERE email=? AND active=1',[$email]);
 if(!$u||!password_verify($p,$u['password_hash']))throw new RuntimeException('Invalid email or password.');
 if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT))q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($p,PASSWORD_DEFAULT),$u['id']]);
 return $u;
}
function notif(int $uid,?int $oid,string $title,string $message): void {q('INSERT INTO notifications(user_id,order_id,title,message) VALUES (?,?,?,?)',[$uid,$oid,$title,$message]);}
function unread(int $uid): int {return (int)scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL',[$uid]);}
function notificationTarget(array $n,array $u,bool $admin=false): array { $text=(string)($n['title']??'').' '.(string)($n['message']??''); $isAdminRole=($u['role']??'')==='admin'; $isReturn=(bool)preg_match('/^(return|exchange)\s+request\b/i',trim((string)($n['title']??''))); $ordNum=(string)($n['order_number']??''); if($ordNum===''&&preg_match('/\b(ZZ-[A-Z0-9]{6,20})\b/',$text,$om))$ordNum=$om[1]; $tMatch=preg_match('/\b(SUP-[A-F0-9]{8,12})\b/',$text,$tm)?$tm[1]:null; if($isReturn&&$admin)return ['url'=>'/admin/index.php?page=returns','label'=>'View return']; if($ordNum!==''){ $ownOrder=isset($n['order_user_id'])&&(int)$n['order_user_id']===(int)$u['id']; $useAdmin=$admin||($isAdminRole&&!$ownOrder&&!empty($n['order_id'])); if($useAdmin)return ['url'=>!empty($n['order_id'])?'/admin/index.php?page=order&id='.(int)$n['order_id']:'/admin/index.php?page=orders&q='.rawurlencode($ordNum),'label'=>'View order']; return ['url'=>'/?page=order&number='.rawurlencode($ordNum),'label'=>'View order']; } if($tMatch)return ['url'=>($admin?'/admin/index.php?page=ticket&number=':'/?page=ticket&number=').rawurlencode($tMatch),'label'=>'View ticket']; if($admin||$isAdminRole)return ['url'=>'/admin/index.php?page=messages','label'=>'View messages']; return ['url'=>'/?page=account','label'=>'View account']; }
function mailConfigured(): bool {global $config;return !empty($config['mail_api_key'])&&filter_var($config['mail_sender'],FILTER_VALIDATE_EMAIL)&&function_exists('curl_init');}
function sendEmail(string $to,string $subject,string $body): bool {
 global $config;if(!mailConfigured())return false;
 $h=curl_init('https://api.brevo.com/v3/smtp/email');
 curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_HTTPHEADER=>['accept: application/json','content-type: application/json','api-key: '.$config['mail_api_key']],CURLOPT_POSTFIELDS=>json_encode(['sender'=>['name'=>$config['mail_sender_name'],'email'=>$config['mail_sender']],'to'=>[['email'=>$to]],'subject'=>$subject,'textContent'=>$body],JSON_THROW_ON_ERROR)]);
 curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_HTTP_CODE);curl_close($h);return $code>=200&&$code<300;
}
function queueEmail(string $to,string $subject,string $body): int {
 if(!mailConfigured())return 0;global $db;q('INSERT INTO mail_outbox(recipient,subject,message) VALUES (?,?,?)',[$to,$subject,$body]);return (int)$db->lastInsertId();
}
function sendQueued(int $id): bool {
 if(!$id||!mailConfigured())return false;
 $claimed=q("UPDATE mail_outbox SET state='sending',attempts=attempts+1 WHERE id=? AND (state IN ('pending','failed') OR (state='sending' AND updated_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)))",[$id])->rowCount();
 if(!$claimed)return false;$m=one('SELECT * FROM mail_outbox WHERE id=?',[$id]);$ok=false;
 try{$ok=sendEmail($m['recipient'],$m['subject'],$m['message']);}catch(Throwable $err){$ok=false;}
 q('UPDATE mail_outbox SET state=?,last_error=? WHERE id=?',[$ok?'sent':'failed',$ok?null:'Provider request failed; check verified sender and API key.', $id]);return $ok;
}
function deliver(array $ids): void {foreach(array_slice($ids,0,2) as $id){try{sendQueued((int)$id);}catch(Throwable $e){error_log('ZillZill email delivery failed');}}}
function ensureCartSchema(): void {
 global $db;
 static $ready=false;
 if($ready)return;
 $ready=true;
 $db->exec("CREATE TABLE IF NOT EXISTS user_cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  size VARCHAR(80) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_cart_item (user_id, product_id, size),
  INDEX idx_user_cart_uid (user_id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function dbCartLoad(int $uid): array {
 ensureCartSchema();
 $rows=all('SELECT product_id,size,quantity FROM user_cart WHERE user_id=? ORDER BY id ASC',[$uid]);
 $items=[];
 foreach($rows as $r){
  $pid=(int)$r['product_id'];$sz=(string)$r['size'];$qty=max(1,min(20,(int)$r['quantity']));
  $items[$pid.'|'.$sz]=['id'=>$pid,'size'=>$sz,'qty'=>$qty];
 }
 return $items;
}
function dbCartSave(int $uid,array $items): void {
 ensureCartSchema();
 q('DELETE FROM user_cart WHERE user_id=?',[$uid]);
 foreach($items as $i){
  $pid=(int)($i['id']??0);$sz=trim((string)($i['size']??''));$qty=max(0,min(20,(int)($i['qty']??0)));
  if($pid>0&&$sz!==''&&$qty>0){
   q('INSERT INTO user_cart(user_id,product_id,size,quantity) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),updated_at=NOW()',[$uid,$pid,$sz,$qty]);
  }
 }
}
function cart(): array {
 $u=me();
 if($u){
  static $loadedUid=0;
  if($loadedUid!==(int)$u['id']){
   $_SESSION['cart']=dbCartLoad((int)$u['id']);
   $loadedUid=(int)$u['id'];
  }
 }
 return $_SESSION['cart']??[];
}
function saveCart(array $items): void {
 $_SESSION['cart']=$items;
 $u=me();
 if($u)dbCartSave((int)$u['id'],$items);
}
function mergeGuestCartIntoUser(int $uid): void {
 $guest=$_SESSION['cart']??[];
 $dbItems=dbCartLoad($uid);
 if($guest){
  foreach($guest as $gi){
   $pid=(int)($gi['id']??0);$sz=trim((string)($gi['size']??''));$qty=max(1,min(20,(int)($gi['qty']??1)));
   if($pid<=0||$sz==='')continue;
   $p=product($pid);
   if(!$p||!in_array($sz,sizes($p),true))continue;
   $avail=productSizeAvailable($p,$sz);
   if($avail<=0)continue;
   $k=$pid.'|'.$sz;
   $merged=min(20,$avail,((int)($dbItems[$k]['qty']??0))+$qty);
   $dbItems[$k]=['id'=>$pid,'size'=>$sz,'qty'=>$merged];
  }
  dbCartSave($uid,$dbItems);
 }
 $_SESSION['cart']=$dbItems;
}
function buyNowItems(): array {return $_SESSION['buy_now']??[];}
function cartCount(): int {return array_sum(array_column(cart(),'qty'));}
function sizes(array $p): array {return array_values(array_filter(array_map('trim',explode(',',$p['sizes']))));}
function product(int $id,bool $lock=false): ?array {return one('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.active=1 AND c.active=1'.($lock?' FOR UPDATE':''),[$id]);}
function cartRows(?array $source=null): array {$rows=[];foreach(($source??cart()) as $key=>$i){$p=product((int)$i['id']);$avail=$p?productSizeAvailable($p,(string)$i['size']):0;$rows[]=['key'=>$key,'product'=>$p,'id'=>$i['id'],'size'=>$i['size'],'qty'=>$i['qty'],'avail'=>$avail,'valid'=>$p&&in_array($i['size'],sizes($p),true)&&$i['qty']<=$avail];}return $rows;}
function totalRows(array $rows): int {$n=0;foreach($rows as $r)if($r['product'])$n+=(int)$r['product']['price_paise']*(int)$r['qty'];return $n;}
function stateLabel(string $s): string {return ucfirst($s);}
function paymentMethods(): array {
 return [
  'cod' => ['label' => 'Cash on Delivery', 'sub' => 'Pay cash or UPI when your order arrives', 'enabled' => true],
  'upi' => ['label' => 'UPI (GPay / PhonePe / Paytm)', 'sub' => 'Coming soon — online gateway not connected yet', 'enabled' => false],
  'card' => ['label' => 'Credit / Debit Card', 'sub' => 'Coming soon — online gateway not connected yet', 'enabled' => false],
  'netbanking' => ['label' => 'Net Banking', 'sub' => 'Coming soon — online gateway not connected yet', 'enabled' => false],
  'wallet' => ['label' => 'Wallets', 'sub' => 'Coming soon — online gateway not connected yet', 'enabled' => false],
 ];
}
function paymentMethodEnabled(string $m): bool {
 $methods = paymentMethods();
 return !empty($methods[strtolower(trim($m))]['enabled']);
}
function normalizePaymentMethod(string $m): string {
 $m = strtolower(trim($m));
 $methods = paymentMethods();
 return (isset($methods[$m]) && !empty($methods[$m]['enabled'])) ? $m : 'cod';
}
function paymentMethodLabel(string $m): string {
 $methods = paymentMethods();
 $k = normalizePaymentMethod($m);
 return $methods[$k]['label'];
}
function ensurePaymentMethodSchema(): void {
 static $ready = false;
 if ($ready) return;
 $ready = true;
 global $db;
 try {
  $col = one("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='payment_method'");
  if (!$col) {
   $db->exec("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(32) NOT NULL DEFAULT 'cod' AFTER payment_status");
  }
 } catch (Throwable $e) {
  error_log('ZillZill payment_method alter skipped: ' . $e->getMessage());
 }
}

function uploadImage(string $old=''): string {
 if(!isset($_FILES['image'])||$_FILES['image']['error']===UPLOAD_ERR_NO_FILE)return $old;
 $f=$_FILES['image'];if($f['error']!==UPLOAD_ERR_OK||$f['size']>2*1024*1024||!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Upload a JPEG, PNG or WebP image under 2 MB.');
 $info=@getimagesize($f['tmp_name']);$types=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
 if(!$info||!isset($types[$info[2]])||$info[0]>5000||$info[1]>5000)throw new RuntimeException('Invalid image.');
 $path='/uploads/'.bin2hex(random_bytes(16)).'.'.$types[$info[2]];
 if(!move_uploaded_file($f['tmp_name'],dirname(__DIR__).$path))throw new RuntimeException('Unable to save image.');return $path;
}
function safeError(Throwable $e): string {if($e instanceof PDOException){error_log('ZillZill database operation failed: '.$e->getCode());return 'Could not save the request. Check for duplicate records or database configuration.';}return $e instanceof RuntimeException?$e->getMessage():'Something went wrong. Please try again.';}
require_once __DIR__.'/support.php';
require_once __DIR__.'/otp.php';
require_once __DIR__.'/catalog.php';
require_once __DIR__.'/storefront-features.php';
