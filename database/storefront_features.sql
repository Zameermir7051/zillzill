-- ZillZill Clothes: Storefront Enhancement Tables
-- Auto-applied idempotently by inc/storefront-features.php

CREATE TABLE IF NOT EXISTS product_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  image_url VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  INDEX idx_product_images_pid (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_size_stock (
  product_id INT NOT NULL,
  size VARCHAR(80) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, size)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NULL,
  reviewer_name VARCHAR(120) NOT NULL,
  reviewer_email VARCHAR(254) NOT NULL DEFAULT '',
  rating TINYINT NOT NULL,
  title VARCHAR(160) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_product_reviews_pid (product_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS back_in_stock_alerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  size VARCHAR(80) NOT NULL DEFAULT '',
  email VARCHAR(254) NOT NULL,
  notified_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_bis_alert (product_id, size, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Allow guest checkout orders without a registered user_id
ALTER TABLE orders MODIFY COLUMN user_id INT NULL;

CREATE TABLE IF NOT EXISTS return_requests (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 order_number VARCHAR(40) NOT NULL,
 item_name VARCHAR(160) NOT NULL DEFAULT '',
 item_size VARCHAR(80) NOT NULL DEFAULT '',
 request_type VARCHAR(20) NOT NULL DEFAULT 'return',
 new_size VARCHAR(80) NOT NULL DEFAULT '',
 reason VARCHAR(160) NOT NULL DEFAULT '',
 notes TEXT NOT NULL,
 email VARCHAR(254) NOT NULL DEFAULT '',
 status VARCHAR(32) NOT NULL DEFAULT 'requested',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_return_requests_order (order_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS price_drop_alerts (
 id INT AUTO_INCREMENT PRIMARY KEY,
 product_id INT NOT NULL,
 email VARCHAR(254) NOT NULL,
 baseline_paise INT NOT NULL DEFAULT 0,
 notified_at TIMESTAMP NULL DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_pd_alert (product_id, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
