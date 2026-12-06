CREATE TABLE IF NOT EXISTS user_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  verification_type ENUM('individual','business') NOT NULL,
  document_type ENUM('national_id','business_registration','bank_book') NOT NULL,
  document_path VARCHAR(255) NOT NULL,
  selfie_path VARCHAR(255) NOT NULL,
  identifier_hash CHAR(64) NOT NULL DEFAULT '',
  identifier_masked VARCHAR(32) NOT NULL DEFAULT '',
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  review_reason VARCHAR(500) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_verification_review (status, created_at),
  INDEX idx_verification_user (user_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS omnichannel_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id BIGINT UNSIGNED NOT NULL,
  listing_id BIGINT UNSIGNED NULL,
  channel ENUM('beluga_chat','line','whatsapp','facebook','phone') NOT NULL,
  external_contact VARCHAR(255) NOT NULL DEFAULT '',
  external_reference VARCHAR(255) NOT NULL DEFAULT '',
  external_event_id VARCHAR(190) NULL,
  direction ENUM('inbound','outbound') NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
  INDEX idx_omni_seller_unread (seller_id, is_read, created_at),
  INDEX idx_omni_thread (seller_id, external_reference, created_at),
  UNIQUE KEY uq_omni_event (channel, external_event_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (code, description)
VALUES ('inbox.view', 'ดูบทสนทนาและข้อความเพื่อสนับสนุนผู้ใช้จาก Admin');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.code='inbox.view'
WHERE r.code IN ('founder','admin','support');
