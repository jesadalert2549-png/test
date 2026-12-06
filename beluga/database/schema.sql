-- =====================================================================
-- BELUGA.COM — Universal Marketplace Empire
-- Phase 1: Database Schema (MySQL 8 / MariaDB 10.4+)
-- Charset: utf8mb4 (Thai + English), InnoDB (Transactions)
-- Rollback: DROP DATABASE beluga;
-- =====================================================================
CREATE DATABASE IF NOT EXISTS beluga
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beluga;

-- ---------------- CORE RBAC ----------------
DROP TABLE IF EXISTS audit_logs, omnichannel_messages, notifications, notification_channels, escrows, chat_messages, chat_threads, bookings, user_verifications, user_packages, payment_events, payment_accounts, payments, listings, packages, search_queries, listing_favorites, listing_images, category_attributes, categories, page_versions, pages, homepage_sections, component_registry, nav_items, nav_menus, redirects, maintenance_state, site_assets, settings, rate_limits, staff_invitations, user_sessions, users, role_permissions, permissions, roles;
CREATE TABLE roles (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,            -- founder, admin, finance...
  name_th VARCHAR(100) NOT NULL,
  name_en VARCHAR(100) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,     -- system roles cannot be deleted
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,            -- e.g. payments.approve, pages.edit
  description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id TINYINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- USERS / STAFF ----------------
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(100) NOT NULL DEFAULT '',
  last_name VARCHAR(100) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  avatar_path VARCHAR(255) NULL,
  role_id TINYINT UNSIGNED NULL,               -- NULL = ลูกค้าทั่วไป
  is_staff TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL,
  INDEX idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE user_sessions (
  id CHAR(64) PRIMARY KEY,                     -- session id hash
  user_id BIGINT UNSIGNED NOT NULL,
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  csrf_token CHAR(64) NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_sessions_activity (last_activity)
) ENGINE=InnoDB;

-- One-Time Staff Invitations (hash stored, not raw code)
CREATE TABLE staff_invitations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_hash CHAR(64) NOT NULL UNIQUE,
  role_id TINYINT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  max_uses TINYINT UNSIGNED NOT NULL DEFAULT 1,
  used_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used_by BIGINT UNSIGNED NULL,
  used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id),
  FOREIGN KEY (used_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
  rate_key VARCHAR(190) PRIMARY KEY,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  window_start DATETIME NOT NULL
) ENGINE=InnoDB;

-- ---------------- WEBSITE SETTINGS / SEO ----------------
CREATE TABLE settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_name VARCHAR(50) NOT NULL,             -- site, contact, social, system
  key_name VARCHAR(80) NOT NULL,
  value_text MEDIUMTEXT NULL,
  is_secret TINYINT(1) NOT NULL DEFAULT 0,     -- never sent to client
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_setting (group_name, key_name)
) ENGINE=InnoDB;

CREATE TABLE site_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_key VARCHAR(80) NOT NULL UNIQUE,
  file_path VARCHAR(255) NOT NULL,
  thumb_path VARCHAR(255) NULL,
  alt_text VARCHAR(255) NOT NULL DEFAULT '',
  mime_type VARCHAR(80) NOT NULL DEFAULT 'image/webp',
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
  updated_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_site_assets_active (is_active, asset_key)
) ENGINE=InnoDB;

CREATE TABLE maintenance_state (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  message TEXT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT INTO maintenance_state (id) VALUES (1);

CREATE TABLE redirects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_path VARCHAR(255) NOT NULL UNIQUE,
  to_path VARCHAR(255) NOT NULL,
  status_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- NAVIGATION & COMPONENT REGISTRY ----------------
CREATE TABLE nav_menus (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,            -- header, footer, admin-sidebar
  title VARCHAR(100) NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE nav_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  menu_id INT UNSIGNED NOT NULL,
  parent_id INT UNSIGNED NULL,
  label VARCHAR(100) NOT NULL,
  url VARCHAR(255) NOT NULL DEFAULT '#',
  permission_code VARCHAR(80) NULL,            -- RBAC filter: hide if no permission
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (menu_id) REFERENCES nav_menus(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES nav_items(id) ON DELETE CASCADE,
  INDEX idx_nav_menu (menu_id, parent_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE component_registry (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(50) NOT NULL UNIQUE,            -- hero, category_grid, featured_listings...
  title VARCHAR(100) NOT NULL,
  schema_json JSON NOT NULL,                   -- fields definition for the builder
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ---------------- HOMEPAGE VISUAL BUILDER ----------------
CREATE TABLE homepage_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_type VARCHAR(50) NOT NULL,
  title VARCHAR(150) NOT NULL DEFAULT '',
  config_json JSON NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (component_type) REFERENCES component_registry(type)
) ENGINE=InnoDB;

-- ---------------- PAGE CMS ----------------
CREATE TABLE pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL,
  title VARCHAR(200) NOT NULL,
  content_html LONGTEXT NOT NULL,
  status ENUM('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  seo_title VARCHAR(200) NULL,
  seo_description VARCHAR(300) NULL,
  seo_og_image VARCHAR(255) NULL,
  is_homepage_redirect TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pages_slug (slug),
  INDEX idx_pages_status (status, publish_at)
) ENGINE=InnoDB;

CREATE TABLE page_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page_id INT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  snapshot_json JSON NOT NULL,                 -- full page snapshot for rollback
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
  UNIQUE KEY uq_page_version (page_id, version_no)
) ENGINE=InnoDB;

-- ---------------- MARKETPLACE CATEGORIES ----------------
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,            -- estates, motors, tech, everything
  name_th VARCHAR(100) NOT NULL,
  name_en VARCHAR(100) NOT NULL,
  icon VARCHAR(50) NOT NULL DEFAULT '',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_enabled TINYINT(1) NOT NULL DEFAULT 0    -- enable only when backend is truly ready
) ENGINE=InnoDB;

CREATE TABLE category_attributes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  attr_key VARCHAR(80) NOT NULL,               -- brand, year, condition, province...
  attr_label VARCHAR(100) NOT NULL,
  attr_type ENUM('text','number','select','multiselect','boolean','range','date') NOT NULL DEFAULT 'text',
  options_json JSON NULL,                      -- for select types
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  is_filterable TINYINT(1) NOT NULL DEFAULT 1,
  is_comparable TINYINT(1) NOT NULL DEFAULT 1, -- shown in comparison table
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  UNIQUE KEY uq_attr (category_id, attr_key)
) ENGINE=InnoDB;

-- ---------------- PACKAGES (must exist before listings FK) ----------------
CREATE TABLE packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_th VARCHAR(150) NOT NULL,
  name_en VARCHAR(150) NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  price DECIMAL(14,2) NOT NULL DEFAULT 0,
  duration_days INT UNSIGNED NOT NULL DEFAULT 30,
  max_listings INT UNSIGNED NOT NULL DEFAULT 1,
  max_images_per_listing SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  features_json JSON NOT NULL,
  highlight_color VARCHAR(20) NOT NULL DEFAULT '',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,     -- sync with public package picker
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- LISTINGS ----------------
CREATE TABLE listings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(14,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'THB',
  province VARCHAR(100) NOT NULL DEFAULT '',
  owner_name VARCHAR(150) NULL,
  owner_contact VARCHAR(255) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  attrs_json JSON NOT NULL,                    -- category attribute values
  status ENUM('draft','pending','active','rejected','expired','sold','archived') NOT NULL DEFAULT 'pending',
  rejection_reason VARCHAR(255) NULL,
  package_id INT UNSIGNED NULL,                -- package that owns this listing slot
  video_type ENUM('direct','youtube','vimeo','tiktok') NULL,
  video_path VARCHAR(255) NULL,
  video_url VARCHAR(500) NULL,
  video_embed_url VARCHAR(500) NULL,
  view_count INT UNSIGNED NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  boosted_at DATETIME NULL,
  boost_count INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL,
  INDEX idx_listings_cat_status (category_id, status, published_at DESC),
  INDEX idx_listings_user (user_id),
  INDEX idx_listings_price (category_id, price),
  INDEX idx_listings_boosted (category_id, status, boosted_at DESC, published_at DESC),
  FULLTEXT KEY ft_listings (title, description)
) ENGINE=InnoDB;

CREATE TABLE listing_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id BIGINT UNSIGNED NOT NULL,
  image_url VARCHAR(255) NOT NULL,
  thumb_url VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_cover TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE listing_favorites (
  user_id BIGINT UNSIGNED NOT NULL,
  listing_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, listing_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE search_queries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  q VARCHAR(255) NOT NULL,
  category_id INT UNSIGNED NULL,
  filters_json JSON NULL,
  result_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- PAYMENTS ----------------
CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_no VARCHAR(30) NOT NULL UNIQUE,      -- e.g. PMT-20261130-0001
  user_id BIGINT UNSIGNED NOT NULL,
  package_id INT UNSIGNED NULL,
  amount DECIMAL(14,2) NOT NULL,
  subtotal_amount DECIMAL(14,2) NULL,
  vat_amount DECIMAL(14,2) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'THB',
  method ENUM('bank_transfer','qr_promptpay','credit_card','mobile_banking','other') NOT NULL DEFAULT 'bank_transfer',
  payment_account_snapshot MEDIUMTEXT NULL,
  reference_no VARCHAR(100) NOT NULL DEFAULT '',   -- server-verified transfer reference
  slip_path VARCHAR(255) NULL,                 -- evidence only, never trusted alone
  status ENUM('pending','pending_verification','processing','paid','rejected','failed','expired','refunded') NOT NULL DEFAULT 'pending',
  verified_amount DECIMAL(14,2) NULL,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  reject_reason VARCHAR(255) NULL,             -- REQUIRED when rejected
  idempotency_key CHAR(64) NOT NULL UNIQUE,    -- prevents double-approve
  request_key CHAR(64) NULL UNIQUE,            -- prevents duplicate checkout orders
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_payments_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE payment_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(30) NOT NULL,
  new_status VARCHAR(30) NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_accounts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(120) NOT NULL DEFAULT '',
  bank_name VARCHAR(120) NOT NULL DEFAULT '',
  account_name VARCHAR(180) NOT NULL DEFAULT '',
  account_number VARCHAR(80) NOT NULL DEFAULT '',
  promptpay VARCHAR(80) NOT NULL DEFAULT '',
  qr_image_path VARCHAR(255) NULL,
  is_primary TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_payment_accounts_active (is_active, is_primary, sort_order)
) ENGINE=InnoDB;

CREATE TABLE user_packages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  package_id INT UNSIGNED NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  listings_used INT UNSIGNED NOT NULL DEFAULT 0,
  starts_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  status ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (package_id) REFERENCES packages(id),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
  INDEX idx_up_user (user_id, status, expires_at)
) ENGINE=InnoDB;

-- ---------------- BOOKING (นัดชม) ----------------
CREATE TABLE bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id BIGINT UNSIGNED NOT NULL,
  buyer_id BIGINT UNSIGNED NOT NULL,
  seller_id BIGINT UNSIGNED NOT NULL,
  scheduled_at DATETIME NOT NULL,
  message TEXT NOT NULL DEFAULT '',
  status ENUM('pending','confirmed','rescheduled','completed','cancelled','declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_bookings_seller (seller_id, status, scheduled_at)
) ENGINE=InnoDB;

-- ---------------- CHAT & ESCROW ----------------
CREATE TABLE chat_threads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id BIGINT UNSIGNED NULL,
  buyer_id BIGINT UNSIGNED NOT NULL,
  seller_id BIGINT UNSIGNED NOT NULL,
  last_message_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_thread (listing_id, buyer_id, seller_id),
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  attachment_path VARCHAR(255) NULL,
  attachment_mime VARCHAR(100) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (thread_id) REFERENCES chat_threads(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id),
  INDEX idx_msg_thread (thread_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE escrows (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id BIGINT UNSIGNED NOT NULL,
  listing_id BIGINT UNSIGNED NOT NULL,
  buyer_id BIGINT UNSIGNED NOT NULL,
  seller_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  status ENUM('opened','funds_held','released','refunded','disputed','cancelled') NOT NULL DEFAULT 'opened',
  opened_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  released_at DATETIME NULL,
  FOREIGN KEY (thread_id) REFERENCES chat_threads(id) ON DELETE CASCADE,
  FOREIGN KEY (listing_id) REFERENCES listings(id),
  FOREIGN KEY (buyer_id) REFERENCES users(id),
  FOREIGN KEY (seller_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------- NOTIFICATIONS ----------------
CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(50) NOT NULL,                   -- payment_approved, booking_new, chat_new...
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL DEFAULT '',
  link_url VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read, created_at DESC)
) ENGINE=InnoDB;

CREATE TABLE notification_channels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel VARCHAR(50) NOT NULL UNIQUE,         -- email, line, sms, telegram
  is_enabled TINYINT(1) NOT NULL DEFAULT 0,
  config_json JSON NOT NULL                    -- secrets kept server-side
) ENGINE=InnoDB;

CREATE TABLE user_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  verification_type ENUM('individual','business') NOT NULL,
  document_type ENUM('national_id','business_registration','bank_book') NOT NULL,
  document_path VARCHAR(255) NOT NULL,
  selfie_path VARCHAR(255) NOT NULL,
  identifier_hash CHAR(64) NOT NULL DEFAULT '',
  identifier_masked VARCHAR(32) NOT NULL DEFAULT '',
  personal_data_ciphertext MEDIUMTEXT NULL,
  bank_account_masked VARCHAR(24) NULL,
  pdpa_consent_at DATETIME NULL,
  pdpa_notice_version VARCHAR(32) NULL,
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

CREATE TABLE omnichannel_messages (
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

-- ---------------- IMMUTABLE AUDIT LOGS ----------------
CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id BIGINT UNSIGNED NULL,
  actor_role VARCHAR(50) NOT NULL DEFAULT '',
  action VARCHAR(100) NOT NULL,                -- payment.approve, role.change, settings.update...
  entity_type VARCHAR(50) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details_json JSON NOT NULL,
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  prev_hash CHAR(64) NOT NULL DEFAULT '',      -- hash-chain => tamper-evident, immutable
  this_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_action (action, created_at),
  INDEX idx_audit_actor (actor_id, created_at)
) ENGINE=InnoDB;

-- ---------------- SEED DATA ----------------
INSERT INTO roles (code, name_th, name_en, is_system) VALUES
  ('founder','ผู้ก่อตั้ง','Founder / Super Admin',1),
  ('admin','ผู้ดูแลระบบ','Administrator',1),
  ('finance','เจ้าหน้าที่การเงิน','Finance Officer',1),
  ('payadmin','ผู้ดูแลการชำระเงิน','Payment Administrator',1),
  ('moderator','ผู้ตรวจเนื้อหา','Content Moderator',1),
  ('support','ฝ่ายบริการลูกค้า','Customer Support',1),
  ('marketing','ผู้จัดการการตลาด','Marketing Manager',1),
  ('developer','นักพัฒนา','Developer',1);

INSERT INTO permissions (code, description) VALUES
  ('admin.access','เข้าถึง Admin Control Center'),
  ('settings.view','ดูตั้งค่าเว็บไซต์'), ('settings.edit','แก้ไขตั้งค่าเว็บไซต์'),
  ('maintenance.toggle','เปิด/ปิดโหมดปรับปรุง'),
  ('homepage.view','ดู Homepage Builder'), ('homepage.edit','แก้ไขหน้าแรก'),
  ('pages.view','ดู Page CMS'), ('pages.edit','สร้าง/แก้ไขหน้า'), ('pages.delete','ลบหน้า'), ('pages.publish','เผยแพร่/Rollback หน้า'),
  ('nav.view','ดู Navigation Manager'), ('nav.edit','แก้ไขเมนู'),
  ('seo.view','ดู SEO & Redirects'), ('seo.edit','แก้ไข SEO'),
  ('users.view','ดูผู้ใช้'), ('users.edit','แก้ไขผู้ใช้'), ('users.suspend','ระงับบัญชี'),
  ('staff.view','ดูพนักงาน'), ('staff.invite','สร้างรหัสเชิญพนักงาน'), ('roles.edit','แก้ไขสิทธิ์ RBAC'),
  ('packages.view','ดูแพ็กเกจ'), ('packages.edit','เพิ่ม/แก้ไขแพ็กเกจ'), ('packages.archive','Archive แพ็กเกจ'),
  ('payments.view','ดูรายการชำระเงิน'), ('payments.approve','อนุมัติการชำระเงิน'), ('payments.reject','ปฏิเสธการชำระเงิน'), ('payments.refund','คืนเงิน'),
  ('payments.configure','จัดการบัญชีรับเงินและ QR PromptPay'),
  ('media.manage','จัดการรูปภาพและไฟล์สื่อเว็บไซต์'),
  ('categories.attributes','จัดการตัวกรองและสเปกหมวดหมู่'),
  ('verifications.review','ตรวจสอบเอกสารยืนยันตัวตน'),
  ('inbox.view','ดูบทสนทนาและข้อความเพื่อสนับสนุนผู้ใช้จาก Admin'),
  ('listings.view','ดูประกาศทั้งหมด'), ('listings.moderate','ตรวจ/อนุมัติ/ปฏิเสธประกาศ'),
  ('reports.view','ดูรายงาน'),
  ('audit.view','ดู Audit Logs'),
  ('system.status','ดูสถานะระบบ');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r, permissions p WHERE r.code='founder';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','settings.view','settings.edit','maintenance.toggle','homepage.view','homepage.edit',
  'pages.view','pages.edit','pages.delete','pages.publish','nav.view','nav.edit','seo.view','seo.edit',
  'users.view','users.edit','users.suspend','staff.view','staff.invite','packages.view','packages.edit',
  'packages.archive','payments.view','payments.approve','payments.reject','payments.configure','media.manage','listings.view','listings.moderate',
  'reports.view','audit.view','system.status','categories.attributes','verifications.review','inbox.view')
 WHERE r.code='admin';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','payments.view','payments.approve','payments.reject','payments.refund','payments.configure','reports.view','audit.view')
 WHERE r.code='finance';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','payments.view','payments.approve','payments.reject','payments.configure')
 WHERE r.code='payadmin';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','listings.view','listings.moderate') WHERE r.code='moderator';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','users.view','listings.view','inbox.view') WHERE r.code='support';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','homepage.view','homepage.edit','pages.view','pages.edit','pages.publish','nav.view','nav.edit','seo.view','seo.edit','reports.view')
 WHERE r.code='marketing';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN
 ('admin.access','system.status','audit.view') WHERE r.code='developer';

INSERT INTO nav_menus (slug, title) VALUES
 ('header','เมนุหน้าแรก'), ('footer','เมนุท้ายเว็บ'), ('admin-sidebar','เมนุหลังบ้าน');

INSERT INTO component_registry (type, title, schema_json, is_active) VALUES
 ('hero', 'Hero Banner', '{"fields":[{"key":"headline","label":"พาดหัว","type":"text"},{"key":"sub","label":"ข้อความรอง","type":"text"},{"key":"cta_label","label":"ปุ่ม CTA","type":"text"},{"key":"cta_url","label":"ลิงก์ปุ่ม","type":"text"},{"key":"bg_image","label":"ภาพพื้นหลัง","type":"text"}]}', 1),
 ('category_grid', 'ตารางหมวดหมู่ตลาด', '{"fields":[]}', 1),
 ('featured_listings', 'ประกาศแนะนำ', '{"fields":[{"key":"category","label":"หมวดหมู่","type":"text"},{"key":"limit","label":"จำนวน","type":"number"}]}', 1),
 ('cta_banner', 'แบนเนอร์ชวนลงประกาศ', '{"fields":[{"key":"headline","label":"พาดหัว","type":"text"},{"key":"cta_url","label":"ลิงก์","type":"text"}]}', 1),
 ('rich_text', 'ข้อความอิสระ', '{"fields":[{"key":"html","label":"เนื้อหา HTML","type":"textarea"}]}', 1);

INSERT INTO categories (code, name_th, name_en, icon, sort_order, is_enabled) VALUES
 ('estates','อสังหาริมทรัพย์','Estates','house',1,1),
 ('motors','ยานยนต์','Motors','car',2,1),
 ('tech','มือถือ & ไอที','Tech','device',3,1),
 ('everything','สินค้าสรรพสิ่ง','Everything','box',4,1),
 ('fashion','แฟชั่น','Fashion','shirt',5,0),
 ('home_living','บ้านและของใช้','Home & Living','sofa',6,0),
 ('services','บริการ','Services','wrench',7,0),
 ('auction','ประมูล','Auction','gavel',8,0);

INSERT INTO category_attributes (category_id, attr_key, attr_label, attr_type, options_json, is_required, sort_order) VALUES
 ((SELECT id FROM categories WHERE code='estates'),'property_type','ประเภททรัพย์','select','["บ้านเดี่ยว","ทาวน์โฮม","คอนโดมิเนียม","ที่ดิน","อาคารพาณิชย์","วิลล่า"]',1,1),
 ((SELECT id FROM categories WHERE code='estates'),'bedrooms','ห้องนอน','number',NULL,1,2),
 ((SELECT id FROM categories WHERE code='estates'),'area_sqm','พื้นที่ (ตร.ม.)','number',NULL,1,3),
 ((SELECT id FROM categories WHERE code='estates'),'province','จังหวัด','text',NULL,1,4),
 ((SELECT id FROM categories WHERE code='motors'),'brand','ยี่ห้อ','text',NULL,1,1),
 ((SELECT id FROM categories WHERE code='motors'),'model','รุ่น','text',NULL,1,2),
 ((SELECT id FROM categories WHERE code='motors'),'year','ปี','number',NULL,1,3),
 ((SELECT id FROM categories WHERE code='motors'),'mileage_km','เลขไมล์','number',NULL,1,4),
 ((SELECT id FROM categories WHERE code='motors'),'condition','สภาพรถ','select','["มือหนึ่ง (ป้ายแดง)","มือสองสภาพดีเยี่ยม","มือสองสภาพดี","มือสองสภาพใช้งาน","รถคลาสสิก/สะสม"]',1,5),
 ((SELECT id FROM categories WHERE code='tech'),'brand','ยี่ห้อ','text',NULL,1,1),
 ((SELECT id FROM categories WHERE code='tech'),'model','รุ่น','text',NULL,1,2),
 ((SELECT id FROM categories WHERE code='tech'),'storage','ความจุ','text',NULL,1,3),
 ((SELECT id FROM categories WHERE code='tech'),'condition','สภาพ','select','["มือหนึ่ง (ยังไม่แกะกล่อง)","มือสองสภาพเหมือนใหม่ (95-99%)","มือสองสภาพดี (85-94%)","มือสองมีรอยตามการใช้งาน","มีตำหนิ/อะไหล่"]',1,4),
 ((SELECT id FROM categories WHERE code='everything'),'item_age','อายุสินค้า (ปี)','number',NULL,0,1),
 ((SELECT id FROM categories WHERE code='everything'),'condition','สภาพ','select','["ของใหม่","มือสองสภาพดีมาก","มือสองสภาพดี","มือสองสภาพใช้งาน"]',1,2);

INSERT IGNORE INTO category_attributes
  (category_id, attr_key, attr_label, attr_type, is_required, is_filterable, is_comparable, sort_order)
SELECT id, 'location', 'ทำเล / สถานีใกล้เคียง', 'text', 0, 1, 1, 5
FROM categories WHERE code='estates';

INSERT INTO settings (group_name, key_name, value_text) VALUES
 ('site','site_name','Beluga.com'),
 ('site','site_tagline','ศูนย์รวมตลาดอสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง'),
 ('site','default_locale','th'),
 ('contact','email','contact@beluga.com'),
 ('system','items_per_page','24'),
 ('system','timezone','Asia/Bangkok');
