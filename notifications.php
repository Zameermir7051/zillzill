<?php
require __DIR__.'/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$u=(($_GET['scope']??'')==='admin')?meAdmin():me();if(!$u){http_response_code(401);echo '{"unread":0}';exit;}
echo json_encode(['unread'=>unread((int)$u['id'])]);
