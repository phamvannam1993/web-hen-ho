CREATE TABLE IF NOT EXISTS live_permissions (
  user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  status ENUM('pending','approved','rejected','revoked') NOT NULL DEFAULT 'pending',
  reason VARCHAR(255) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by BIGINT UNSIGNED DEFAULT NULL,
  decided_at DATETIME DEFAULT NULL,
  KEY idx_live_permission_status (status, requested_at),
  CONSTRAINT fk_live_permission_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS live_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  room CHAR(32) NOT NULL,
  title VARCHAR(120) NOT NULL,
  cover VARCHAR(255) DEFAULT NULL,
  status ENUM('ready','live','ended') NOT NULL DEFAULT 'ready',
  created_at DATETIME NOT NULL,
  started_at DATETIME DEFAULT NULL,
  ended_at DATETIME DEFAULT NULL,
  host_seen_at DATETIME NOT NULL,
  peak_viewers INT UNSIGNED NOT NULL DEFAULT 0,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  end_reason VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_live_room (room),
  KEY idx_live_status (status, started_at),
  KEY idx_live_user (user_id, id),
  CONSTRAINT fk_live_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS live_viewers (
  live_id BIGINT UNSIGNED NOT NULL,
  viewer_key VARCHAR(80) NOT NULL,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  last_seen_at DATETIME NOT NULL,
  is_muted TINYINT NOT NULL DEFAULT 0,
  is_kicked TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (live_id, viewer_key),
  KEY idx_live_presence (live_id, last_seen_at),
  CONSTRAINT fk_live_viewer_session FOREIGN KEY (live_id) REFERENCES live_sessions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS live_comments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  live_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  kind ENUM('text','gift') NOT NULL DEFAULT 'text',
  content VARCHAR(255) NOT NULL,
  gift_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  deleted_at DATETIME DEFAULT NULL,
  KEY idx_live_comment (live_id, id),
  KEY idx_live_comment_user (user_id, created_at),
  CONSTRAINT fk_live_comment_session FOREIGN KEY (live_id) REFERENCES live_sessions (id) ON DELETE CASCADE,
  CONSTRAINT fk_live_comment_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
