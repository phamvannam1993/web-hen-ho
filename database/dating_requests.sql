CREATE TABLE IF NOT EXISTS dating_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(16) NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  gender VARCHAR(20) NOT NULL,
  location VARCHAR(100) NOT NULL,
  wishes TEXT NOT NULL,
  status ENUM('new','contacted','done','closed') NOT NULL DEFAULT 'new',
  admin_note TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_id (status, id),
  KEY idx_phone_created (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
