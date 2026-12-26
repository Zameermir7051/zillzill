CREATE TABLE IF NOT EXISTS email_otps (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
