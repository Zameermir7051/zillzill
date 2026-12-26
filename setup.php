<?php
require __DIR__.'/inc/bootstrap.php';
try{
 if((int)scalar("SELECT COUNT(*) FROM users WHERE role='admin'")>0){http_response_code(404);exit('Setup is closed.');}
 if($config['setup_key']==='CHANGE_TO_A_LONG_RANDOM_SECRET'||strlen($config['setup_key'])<24){http_response_code(503);exit('Set a private setup key of at least 24 characters in inc/config.php first.');}
 if($_SERVER['REQUEST_METHOD']==='POST'){
 guard();rate('setup',5);
 if(!hash_equals($config['setup_key'],(string)($_POST['key']??'')))throw new RuntimeException('Incorrect setup key.');
 $name=val('name',120);$email=emailValue();$pass=passValue();
 $db->beginTransaction();q("SELECT name FROM settings WHERE name='store_open' FOR UPDATE");
 if((int)scalar("SELECT COUNT(*) FROM users WHERE role='admin'")>0)throw new RuntimeException('Setup already completed.');
 q("INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,'admin')",[$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);$db->commit();
 flash('Administrator created. Sign in and delete setup.php from hosting.');redir('/admin/index.php');
 }
}catch(Throwable $err){if($db->inTransaction())$db->rollBack();flash(safeError($err),'error');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Store setup</title><link rel="stylesheet" href="/style.css"><link rel="stylesheet" href="/live.css"></head><body><main class="wrap section"><div class="auth"><h1>Set up ZillZill</h1><?php showFlash();?><form method="post"><?=csrf()?><label>Private setup key<input name="key" type="password" required></label><label>Administrator name<input name="name" required maxlength="120"></label><label>Email<input name="email" type="email" required></label><label>Password (12–72 characters)<input name="password" type="password" minlength="12" maxlength="72" required></label><button class="btn">Create administrator</button></form></div></main></body></html>
