<?php
function ensureSupportSchema(): void {
 static $ready=false;
 if($ready)return;
 $ready=true;
 global $db;
 $db->exec("CREATE TABLE IF NOT EXISTS support_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(32) NOT NULL UNIQUE,
  user_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  order_number VARCHAR(40) NOT NULL DEFAULT '',
  subject VARCHAR(160) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_support_tickets_user (user_id),
  INDEX idx_support_tickets_email (email),
  INDEX idx_support_tickets_status (status, updated_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $db->exec("CREATE TABLE IF NOT EXISTS support_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  sender_type VARCHAR(20) NOT NULL,
  sender_name VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_support_replies_ticket (ticket_id, id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function supportStatusLabel(string $status): string {
 return ['open'=>'Open','answered'=>'Answered','closed'=>'Closed'][$status]??ucfirst($status);
}

function supportOpenCount(): int {
 try {
  ensureSupportSchema();
  return (int)scalar("SELECT COUNT(*) FROM support_tickets WHERE status='open'");
 } catch(Throwable $e) {
  return 0;
 }
}

function supportFindTicket(string $number): ?array {
 ensureSupportSchema();
 $num=strtoupper(trim($number));
 if($num==='')return null;
 return one('SELECT * FROM support_tickets WHERE ticket_number=?',[$num]);
}

function supportFindTicketById(int $id): ?array {
 ensureSupportSchema();
 if($id<=0)return null;
 return one('SELECT * FROM support_tickets WHERE id=?',[$id]);
}

function supportReplies(int $ticketId): array {
 ensureSupportSchema();
 return all('SELECT * FROM support_replies WHERE ticket_id=? ORDER BY id ASC',[$ticketId]);
}

function supportCanAccessTicket(array $ticket,?array $u): bool {
 if($u){
  if($u['role']==='admin')return true;
  if(!empty($ticket['user_id'])&&(int)$ticket['user_id']===(int)$u['id'])return true;
  if(strtolower((string)$ticket['email'])===strtolower((string)$u['email']))return true;
 }
 $tracked=$_SESSION['tracked_tickets']??[];
 $key=strtoupper((string)$ticket['ticket_number']);
 return isset($tracked[$key])&&strtolower((string)$tracked[$key])===strtolower((string)$ticket['email']);
}

function supportRememberTicket(string $ticketNumber,string $email): void {
 if(!isset($_SESSION['tracked_tickets'])||!is_array($_SESSION['tracked_tickets']))$_SESSION['tracked_tickets']=[];
 $_SESSION['tracked_tickets'][strtoupper($ticketNumber)]=strtolower($email);
}

function supportUserTickets(array $u): array {
 ensureSupportSchema();
 return all('SELECT t.*,(SELECT COUNT(*) FROM support_replies r WHERE r.ticket_id=t.id) reply_count FROM support_tickets t WHERE t.user_id=? OR LOWER(t.email)=? ORDER BY t.updated_at DESC,t.id DESC LIMIT 100',[(int)$u['id'],strtolower((string)$u['email'])]);
}

function supportGenerateNumber(): string {
 for($i=0;$i<8;$i++){
  $num='SUP-'.strtoupper(bin2hex(random_bytes(4)));
  if(!one('SELECT id FROM support_tickets WHERE ticket_number=?',[$num]))return $num;
 }
 return 'SUP-'.strtoupper(bin2hex(random_bytes(6)));
}
