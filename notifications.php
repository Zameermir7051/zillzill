<?php
require __DIR__.'/inc/bootstrap.php';
$adminScope=($_GET['scope']??'')==='admin';
$u=$adminScope?meAdmin():me();
if(isset($_GET['open'])){
 if(!$u)redir($adminScope?'/admin/index.php?page=login':'/?page=login');
 $nid=(int)$_GET['open'];
 $n=$nid>0?one('SELECT n.*,o.order_number,o.user_id AS order_user_id FROM notifications n LEFT JOIN orders o ON o.id=n.order_id WHERE n.id=? AND n.user_id=? LIMIT 1',[$nid,(int)$u['id']]):null;
 if(!$n)redir($adminScope?'/admin/index.php?page=notifications':'/?page=notifications');
 if(empty($n['read_at']))q('UPDATE notifications SET read_at=NOW() WHERE id=? AND user_id=? AND read_at IS NULL',[(int)$n['id'],(int)$u['id']]);
 $target=notificationTarget($n,$u,$adminScope);
 redir($target['url']);
}
header('Content-Type: application/json; charset=utf-8');
if(!$u){http_response_code(401);echo '{"unread":0}';exit;}
echo json_encode(['unread'=>unread((int)$u['id'])]);
