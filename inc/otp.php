<?php
function ensureOtpSchema(): void {
 static $ready=false;if($ready)return;$ready=true;
 q("CREATE TABLE IF NOT EXISTS email_otps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purpose VARCHAR(32) NOT NULL,
  email VARCHAR(254) NOT NULL,
  user_id INT UNSIGNED NULL,
  code_hash CHAR(64) NOT NULL,
  payload_json TEXT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_otp_lookup (purpose, email, expires_at),
  INDEX idx_otp_expires (expires_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function otpCodeValue(string $key='otp'): string {
 $v=preg_replace('/\s+/','',trim((string)($_POST[$key]??'')));
 if(!preg_match('/^\d{6}$/D',$v))throw new RuntimeException('Enter the 6-digit verification code sent to your email.');
 return $v;
}
function otpIssue(string $purpose,string $email,?int $userId,array $payload,string $subject,string $headline): void {
 global $db;ensureOtpSchema();
 if(!mailConfigured())throw new RuntimeException('Email verification is unavailable because email delivery is not configured.');
 $email=strtolower(trim($email));
 $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
 $hash=hash('sha256',$purpose.'|'.$email.'|'.$code);
 $json=$payload?json_encode($payload,JSON_THROW_ON_ERROR):null;
 q('DELETE FROM email_otps WHERE expires_at<NOW() OR (purpose=? AND email=?)',[$purpose,$email]);
 q('INSERT INTO email_otps(purpose,email,user_id,code_hash,payload_json,expires_at) VALUES (?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 10 MINUTE))',[$purpose,$email,$userId,$hash,$json]);
 $id=(int)$db->lastInsertId();
 $body=$headline."\n\nYour ZillZill Clothes verification code is: ".$code."\n\nThis code expires in 10 minutes. If you did not request this, you can safely ignore this email.";
 $sent=false;
 try{$sent=sendEmail($email,$subject,$body);}catch(Throwable $err){$sent=false;}
 if(!$sent){
  q('DELETE FROM email_otps WHERE id=?',[$id]);
  throw new RuntimeException('Could not send the verification code email. Please try again in a moment.');
 }
}
function otpResend(string $purpose,string $email,string $subject,string $headline): void {
 ensureOtpSchema();$email=strtolower(trim($email));
 $row=one('SELECT *,TIMESTAMPDIFF(SECOND,created_at,NOW()) AS age_sec FROM email_otps WHERE purpose=? AND email=? ORDER BY id DESC LIMIT 1',[$purpose,$email]);
 if(!$row)throw new RuntimeException('Your verification session expired. Please start again.');
 if((int)$row['age_sec']<45)throw new RuntimeException('Please wait a few seconds before requesting a new code.');
 $payload=$row['payload_json']?json_decode((string)$row['payload_json'],true):[];
 if(!is_array($payload))$payload=[];
 otpIssue($purpose,$email,$row['user_id']!==null?(int)$row['user_id']:null,$payload,$subject,$headline);
}
function otpVerify(string $purpose,string $email,string $code): array {
 ensureOtpSchema();$email=strtolower(trim($email));
 $row=one('SELECT * FROM email_otps WHERE purpose=? AND email=? AND expires_at>NOW() ORDER BY id DESC LIMIT 1',[$purpose,$email]);
 if(!$row)throw new RuntimeException('Verification code expired or not found. Request a new code.');
 if((int)$row['attempts']>=5){
  q('DELETE FROM email_otps WHERE purpose=? AND email=?',[$purpose,$email]);
  throw new RuntimeException('Too many incorrect attempts. Please request a new verification code.');
 }
 $expected=hash('sha256',$purpose.'|'.$email.'|'.$code);
 if(!hash_equals((string)$row['code_hash'],$expected)){
  q('UPDATE email_otps SET attempts=attempts+1 WHERE id=?',[$row['id']]);
  throw new RuntimeException('Incorrect verification code. Please check your email and try again.');
 }
 q('DELETE FROM email_otps WHERE purpose=? AND email=?',[$purpose,$email]);
 $payload=$row['payload_json']?json_decode((string)$row['payload_json'],true):[];
 $row['payload']=is_array($payload)?$payload:[];
 return $row;
}
function otpHasPending(string $purpose,string $email): bool {
 ensureOtpSchema();
 return (bool)one('SELECT id FROM email_otps WHERE purpose=? AND email=? AND expires_at>NOW() LIMIT 1',[$purpose,strtolower(trim($email))]);
}
function otpClear(string $purpose,string $email): void {
 ensureOtpSchema();
 q('DELETE FROM email_otps WHERE purpose=? AND email=?',[$purpose,strtolower(trim($email))]);
}
