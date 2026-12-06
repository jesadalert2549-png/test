-- =========================================================
-- BELUGA.COM PRODUCTION DATABASE DUMP
-- Generated: 2026-12-06 14:27:11
-- MariaDB / MySQL 5.7+ / 8.0+ Compatible
-- =========================================================

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- ---------------------------------------------------------
-- Table structure for `roles`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_th` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `roles`
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('1', 'founder', 'ผู้ก่อตั้ง', 'Founder / Super Admin', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('2', 'admin', 'ผู้ดูแลระบบ', 'Administrator', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('3', 'finance', 'เจ้าหน้าที่การเงิน', 'Finance Officer', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('4', 'payadmin', 'ผู้ดูแลการชำระเงิน', 'Payment Administrator', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('5', 'moderator', 'ผู้ตรวจเนื้อหา', 'Content Moderator', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('6', 'support', 'ฝ่ายบริการลูกค้า', 'Customer Support', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('7', 'marketing', 'ผู้จัดการการตลาด', 'Marketing Manager', '1', '2026-11-30 14:18:07');
INSERT INTO `roles` (`id`, `code`, `name_th`, `name_en`, `is_system`, `created_at`) VALUES ('8', 'developer', 'นักพัฒนา', 'Developer', '1', '2026-11-30 14:18:07');

-- ---------------------------------------------------------
-- Table structure for `permissions`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `permissions`
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('1', 'admin.access', 'เข้าถึง Admin Control Center');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('2', 'settings.view', 'ดูตั้งค่าเว็บไซต์');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('3', 'settings.edit', 'แก้ไขตั้งค่าเว็บไซต์');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('4', 'maintenance.toggle', 'เปิด/ปิดโหมดปรับปรุง');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('5', 'homepage.view', 'ดู Homepage Builder');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('6', 'homepage.edit', 'แก้ไขหน้าแรก');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('7', 'pages.view', 'ดู Page CMS');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('8', 'pages.edit', 'สร้าง/แก้ไขหน้า');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('9', 'pages.delete', 'ลบหน้า');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('10', 'pages.publish', 'เผยแพร่/Rollback หน้า');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('11', 'nav.view', 'ดู Navigation Manager');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('12', 'nav.edit', 'แก้ไขเมนู');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('13', 'seo.view', 'ดู SEO & Redirects');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('14', 'seo.edit', 'แก้ไข SEO');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('15', 'users.view', 'ดูผู้ใช้');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('16', 'users.edit', 'แก้ไขผู้ใช้');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('17', 'users.suspend', 'ระงับบัญชี');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('18', 'staff.view', 'ดูพนักงาน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('19', 'staff.invite', 'สร้างรหัสเชิญพนักงาน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('20', 'roles.edit', 'แก้ไขสิทธิ์ RBAC');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('21', 'packages.view', 'ดูแพ็กเกจ');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('22', 'packages.edit', 'เพิ่ม/แก้ไขแพ็กเกจ');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('23', 'packages.archive', 'Archive แพ็กเกจ');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('24', 'payments.view', 'ดูรายการชำระเงิน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('25', 'payments.approve', 'อนุมัติการชำระเงิน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('26', 'payments.reject', 'ปฏิเสธการชำระเงิน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('27', 'payments.refund', 'คืนเงิน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('28', 'listings.view', 'ดูประกาศทั้งหมด');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('29', 'listings.moderate', 'ตรวจ/อนุมัติ/ปฏิเสธประกาศ');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('30', 'reports.view', 'ดูรายงาน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('31', 'audit.view', 'ดู Audit Logs');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('32', 'system.status', 'ดูสถานะระบบ');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('33', 'media.manage', 'จัดการรูปภาพและไฟล์สื่อเว็บไซต์');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('34', 'payments.configure', 'จัดการบัญชีรับเงินและ QR PromptPay');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('35', 'categories.attributes', 'จัดการตัวกรองและสเปกหมวดหมู่');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('36', 'verifications.review', 'ตรวจสอบเอกสารยืนยันตัวตน');
INSERT INTO `permissions` (`id`, `code`, `description`) VALUES ('41', 'inbox.view', 'ดูบทสนทนาและข้อความเพื่อสนับสนุนผู้ใช้จาก Admin');

-- ---------------------------------------------------------
-- Table structure for `role_permissions`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` tinyint(3) unsigned NOT NULL,
  `permission_id` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `role_permissions`
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '2');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '3');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '4');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '5');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '6');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '7');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '8');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '9');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '10');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '11');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '12');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '13');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '14');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '15');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '16');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '17');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '18');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '19');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '20');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '21');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '22');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '23');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '24');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '25');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '26');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '27');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '28');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '29');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '30');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '31');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '32');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '33');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '34');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '35');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '36');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('1', '41');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '2');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '3');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '4');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '5');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '6');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '7');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '8');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '9');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '10');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '11');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '12');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '13');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '14');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '15');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '16');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '17');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '18');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '19');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '21');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '22');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '23');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '24');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '25');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '26');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '28');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '29');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '30');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '31');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '32');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '33');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '34');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '35');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '36');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('2', '41');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '24');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '25');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '26');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '27');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '30');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '31');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('3', '34');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('4', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('4', '24');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('4', '25');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('4', '26');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('4', '34');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('5', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('5', '28');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('5', '29');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('6', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('6', '15');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('6', '28');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('6', '41');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '5');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '6');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '7');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '8');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '10');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '11');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '12');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '13');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '14');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('7', '30');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('8', '1');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('8', '31');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES ('8', '32');

-- ---------------------------------------------------------
-- Table structure for `users`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `oauth_provider` varchar(50) DEFAULT NULL,
  `oauth_id` varchar(100) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `role_id` tinyint(3) unsigned DEFAULT NULL,
  `is_staff` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','suspended','banned') NOT NULL DEFAULT 'active',
  `email_verified_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=148 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `user_sessions`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `user_sessions`;
CREATE TABLE `user_sessions` (
  `id` char(64) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `csrf_token` char(64) NOT NULL,
  `last_activity` int(10) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_sessions_activity` (`last_activity`),
  CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `staff_invitations`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `staff_invitations`;
CREATE TABLE `staff_invitations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code_hash` char(64) NOT NULL,
  `role_id` tinyint(3) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `email` varchar(190) NOT NULL DEFAULT '',
  `max_uses` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `used_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `used_by` bigint(20) unsigned DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code_hash` (`code_hash`),
  KEY `role_id` (`role_id`),
  KEY `created_by` (`created_by`),
  KEY `used_by` (`used_by`),
  CONSTRAINT `staff_invitations_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_invitations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `staff_invitations_ibfk_3` FOREIGN KEY (`used_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=74 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `staff_categories`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `staff_categories`;
CREATE TABLE `staff_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `can_manage_listings` tinyint(1) NOT NULL DEFAULT 1,
  `can_manage_attributes` tinyint(1) NOT NULL DEFAULT 1,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_staff_cat` (`user_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `staff_categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `rate_limits`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `rate_limits`;
CREATE TABLE `rate_limits` (
  `rate_key` varchar(190) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL,
  PRIMARY KEY (`rate_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `settings`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_name` varchar(50) NOT NULL,
  `key_name` varchar(80) NOT NULL,
  `value_text` mediumtext DEFAULT NULL,
  `is_secret` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting` (`group_name`,`key_name`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `settings`
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('1', 'site', 'site_name', 'Beluga.com', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('2', 'site', 'site_tagline', 'ศูนย์รวมตลาดอสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง', '0', '1', '2026-11-30 21:40:27');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('3', 'site', 'default_locale', 'th', '0', '1', '2026-11-30 21:40:27');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('4', 'contact', 'email', 'contact@beluga.com', '0', '1', '2026-12-02 16:54:33');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('5', 'system', 'items_per_page', '24', '0', NULL, '2026-11-30 14:18:07');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('6', 'system', 'timezone', 'Asia/Bangkok', '0', NULL, '2026-11-30 14:18:07');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('25', 'site', 'primary_color', '#0071e3', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('26', 'site', 'seller_color', '#ff6b00', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('27', 'site', 'announcement_enabled', '1', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('28', 'site', 'announcement_text', '?? ??????????????? Beluga ??????????????????????? ??????? ??????? 100%', '0', '1', '2026-12-05 23:50:34');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('29', 'site', 'announcement_link', '/packages', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('30', 'site', 'announcement_bg', 'linear-gradient(90deg, #0071e3 0%, #00c6ff 100%)', '0', '1', '2026-11-30 22:31:51');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('32', 'contact', 'phone', '095-906-5867', '0', '1', '2026-12-02 16:54:33');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('33', 'contact', 'address', 'Bangkok, Thailand', '0', '1', '2026-12-02 16:54:33');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('48', 'system', 'listing_auto_approve', '1', '0', NULL, '2026-12-06 14:07:37');
INSERT INTO `settings` (`id`, `group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`, `updated_at`) VALUES ('49', 'system', 'payment_auto_approve', '1', '0', NULL, '2026-12-06 14:12:33');

-- ---------------------------------------------------------
-- Table structure for `site_assets`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `site_assets`;
CREATE TABLE `site_assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_key` varchar(80) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `thumb_path` varchar(255) DEFAULT NULL,
  `alt_text` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(80) NOT NULL DEFAULT 'image/webp',
  `file_size` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_key` (`asset_key`),
  KEY `idx_site_assets_active` (`is_active`,`asset_key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `site_assets`
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('1', 'site_logo', 'uploads/images/2026/12/b08a53fe24a515f81591c135847c0993.webp', 'uploads/images/2026/12/b08a53fe24a515f81591c135847c0993_thumb.webp', 'site logo', 'image/webp', '1498481', '1', '1', '2026-12-01 11:52:18', '2026-12-01 11:52:18');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('2', 'category_estates', 'uploads/images/2026/12/4d508efe50a10d212f64c2f446a5ff1a.webp', 'uploads/images/2026/12/4d508efe50a10d212f64c2f446a5ff1a_thumb.webp', 'category estates', 'image/webp', '88303', '1', '1', '2026-12-01 12:13:19', '2026-12-01 12:13:19');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('3', 'category_tech', 'uploads/images/2026/12/0fee1c00a365a289ecce01e0a0799dfd.webp', 'uploads/images/2026/12/0fee1c00a365a289ecce01e0a0799dfd_thumb.webp', 'category tech', 'image/webp', '10057', '1', '1', '2026-12-01 13:20:56', '2026-12-01 13:20:56');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('4', 'category_fashion', 'uploads/categories/category_fashion_1796223630.jpg', 'uploads/categories/category_fashion_1796223630.jpg', 'category fashion', 'image/jpeg', '106057', '1', '1', '2026-12-02 22:00:31', '2026-12-02 22:00:31');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('5', 'category_home_living', 'uploads/categories/category_home_living_1796223631.jpg', 'uploads/categories/category_home_living_1796223631.jpg', 'category home living', 'image/jpeg', '170564', '1', '1', '2026-12-02 22:00:32', '2026-12-02 22:00:32');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('6', 'category_beauty_health', 'uploads/categories/category_beauty_health_1796223632.jpg', 'uploads/categories/category_beauty_health_1796223632.jpg', 'category beauty health', 'image/jpeg', '117471', '1', '1', '2026-12-02 22:00:33', '2026-12-02 22:00:33');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('7', 'category_food_beverage', 'uploads/categories/category_food_beverage_1796223633.jpg', 'uploads/categories/category_food_beverage_1796223633.jpg', 'category food beverage', 'image/jpeg', '295544', '1', '1', '2026-12-02 22:00:34', '2026-12-02 22:00:34');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('8', 'category_mom_baby', 'uploads/categories/category_mom_baby_1796223634.jpg', 'uploads/categories/category_mom_baby_1796223634.jpg', 'category mom baby', 'image/jpeg', '200785', '1', '1', '2026-12-02 22:00:34', '2026-12-02 22:00:34');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('9', 'category_everything', 'uploads/categories/category_everything_1796223635.jpg', 'uploads/categories/category_everything_1796223635.jpg', 'category everything', 'image/jpeg', '39185', '1', '1', '2026-12-02 22:00:36', '2026-12-02 22:00:36');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('10', 'category_sports_travel', 'uploads/categories/category_sports_travel_1796223650.jpg', 'uploads/categories/category_sports_travel_1796223650.jpg', 'category sports travel', 'image/jpeg', '132437', '1', '1', '2026-12-02 22:00:51', '2026-12-02 22:00:51');
INSERT INTO `site_assets` (`id`, `asset_key`, `file_path`, `thumb_path`, `alt_text`, `mime_type`, `file_size`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES ('11', 'category_motors', 'uploads/images/2026/12/4d508efe50a10d212f64c2f446a5ff1a.webp', NULL, 'ยานยนต์ & อะไหล่', 'image/webp', '0', '1', NULL, '2026-12-02 22:07:53', '2026-12-02 22:07:53');

-- ---------------------------------------------------------
-- Table structure for `maintenance_state`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `maintenance_state`;
CREATE TABLE `maintenance_state` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `message` text DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `maintenance_state`
INSERT INTO `maintenance_state` (`id`, `enabled`, `message`, `updated_by`, `updated_at`) VALUES ('1', '0', NULL, '1', '2026-11-30 16:52:04');

-- ---------------------------------------------------------
-- Table structure for `redirects`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `redirects`;
CREATE TABLE `redirects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `from_path` varchar(255) NOT NULL,
  `to_path` varchar(255) NOT NULL,
  `status_code` smallint(5) unsigned NOT NULL DEFAULT 301,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `from_path` (`from_path`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `nav_menus`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `nav_menus`;
CREATE TABLE `nav_menus` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `nav_menus`
INSERT INTO `nav_menus` (`id`, `slug`, `title`, `updated_by`, `updated_at`) VALUES ('1', 'header', 'เมนุหน้าแรก', NULL, '2026-11-30 14:18:07');
INSERT INTO `nav_menus` (`id`, `slug`, `title`, `updated_by`, `updated_at`) VALUES ('2', 'footer', 'เมนุท้ายเว็บ', NULL, '2026-11-30 14:18:07');
INSERT INTO `nav_menus` (`id`, `slug`, `title`, `updated_by`, `updated_at`) VALUES ('3', 'admin-sidebar', 'เมนุหลังบ้าน', NULL, '2026-11-30 14:18:07');

-- ---------------------------------------------------------
-- Table structure for `nav_items`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `nav_items`;
CREATE TABLE `nav_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` int(10) unsigned NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(255) NOT NULL DEFAULT '#',
  `permission_code` varchar(80) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `idx_nav_menu` (`menu_id`,`parent_id`,`sort_order`),
  CONSTRAINT `nav_items_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `nav_menus` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nav_items_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `nav_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `nav_items`
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('23', '1', NULL, 'อสังหาริมทรัพย์ & สินทรัพย์ใหญ่', '/categories/estates', NULL, '0', '1');
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('24', '1', NULL, 'ยานยนต์', '/categories/motors', NULL, '1', '1');
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('25', '1', NULL, 'ไอที', '/categories/tech', NULL, '2', '1');
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('26', '1', NULL, 'สรรพสิ่ง', '/categories/everything', NULL, '3', '1');
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('27', '1', NULL, 'แพ็กเกจ', '/packages', NULL, '4', '1');
INSERT INTO `nav_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `permission_code`, `sort_order`, `is_visible`) VALUES ('28', '1', NULL, 'แฟชั่น & เครื่องแต่งกาย', '#', NULL, '5', '1');

-- ---------------------------------------------------------
-- Table structure for `component_registry`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `component_registry`;
CREATE TABLE `component_registry` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `schema_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`schema_json`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `type` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `component_registry`
INSERT INTO `component_registry` (`id`, `type`, `title`, `schema_json`, `is_active`) VALUES ('1', 'hero', 'Hero Banner', '{\"fields\":[{\"key\":\"headline\",\"label\":\"พาดหัว\",\"type\":\"text\"},{\"key\":\"sub\",\"label\":\"ข้อความรอง\",\"type\":\"text\"},{\"key\":\"cta_label\",\"label\":\"ปุ่ม CTA\",\"type\":\"text\"},{\"key\":\"cta_url\",\"label\":\"ลิงก์ปุ่ม\",\"type\":\"text\"},{\"key\":\"bg_image\",\"label\":\"ภาพพื้นหลัง\",\"type\":\"text\"}]}', '1');
INSERT INTO `component_registry` (`id`, `type`, `title`, `schema_json`, `is_active`) VALUES ('2', 'category_grid', 'ตารางหมวดหมู่ตลาด', '{\"fields\":[]}', '1');
INSERT INTO `component_registry` (`id`, `type`, `title`, `schema_json`, `is_active`) VALUES ('3', 'featured_listings', 'ประกาศแนะนำ', '{\"fields\":[{\"key\":\"category\",\"label\":\"หมวดหมู่\",\"type\":\"text\"},{\"key\":\"limit\",\"label\":\"จำนวน\",\"type\":\"number\"}]}', '1');
INSERT INTO `component_registry` (`id`, `type`, `title`, `schema_json`, `is_active`) VALUES ('4', 'cta_banner', 'แบนเนอร์ชวนลงประกาศ', '{\"fields\":[{\"key\":\"headline\",\"label\":\"พาดหัว\",\"type\":\"text\"},{\"key\":\"cta_url\",\"label\":\"ลิงก์\",\"type\":\"text\"}]}', '1');
INSERT INTO `component_registry` (`id`, `type`, `title`, `schema_json`, `is_active`) VALUES ('5', 'rich_text', 'ข้อความอิสระ', '{\"fields\":[{\"key\":\"html\",\"label\":\"เนื้อหา HTML\",\"type\":\"textarea\"}]}', '1');

-- ---------------------------------------------------------
-- Table structure for `homepage_sections`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `homepage_sections`;
CREATE TABLE `homepage_sections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `component_type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL DEFAULT '',
  `config_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`config_json`)),
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `component_type` (`component_type`),
  CONSTRAINT `homepage_sections_ibfk_1` FOREIGN KEY (`component_type`) REFERENCES `component_registry` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `homepage_sections`
INSERT INTO `homepage_sections` (`id`, `component_type`, `title`, `config_json`, `sort_order`, `is_visible`, `updated_by`, `updated_at`) VALUES ('5', 'hero', 'Hero Banner', '{\"headline\":\"ค้นพบทุกสรรพสิ่งในอาณาจักรเดียว\",\"sub\":\"ศูนย์รวมมหาตลาดครบวงจร อสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง\",\"cta_label\":\"ค้นหาทันที\",\"cta_url\":\"\\/search\"}', '0', '1', NULL, '2026-11-30 22:31:02');
INSERT INTO `homepage_sections` (`id`, `component_type`, `title`, `config_json`, `sort_order`, `is_visible`, `updated_by`, `updated_at`) VALUES ('6', 'category_grid', '4 มหาตลาดหลัก', '[]', '1', '1', NULL, '2026-11-30 22:31:02');
INSERT INTO `homepage_sections` (`id`, `component_type`, `title`, `config_json`, `sort_order`, `is_visible`, `updated_by`, `updated_at`) VALUES ('7', 'featured_listings', 'สินค้าแนะนำประจำวัน (Daily Picks)', '{\"limit\":8}', '2', '1', NULL, '2026-11-30 22:30:40');
INSERT INTO `homepage_sections` (`id`, `component_type`, `title`, `config_json`, `sort_order`, `is_visible`, `updated_by`, `updated_at`) VALUES ('8', 'cta_banner', 'แบนเนอร์ชวนลงประกาศขาย', '{\"headline\":\"พร้อมเปิดร้านหรือขายสินค้าของคุณแล้วหรือยัง?\",\"cta_url\":\"\\/packages\"}', '3', '1', NULL, '2026-11-30 22:30:40');

-- ---------------------------------------------------------
-- Table structure for `pages`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(190) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content_html` longtext NOT NULL,
  `status` enum('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  `publish_at` datetime DEFAULT NULL,
  `seo_title` varchar(200) DEFAULT NULL,
  `seo_description` varchar(300) DEFAULT NULL,
  `seo_og_image` varchar(255) DEFAULT NULL,
  `is_homepage_redirect` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`),
  KEY `idx_pages_status` (`status`,`publish_at`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `pages`
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('1', 'terms-v2-1796025912', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:05:12', '1', '2026-11-30 15:05:12');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('2', 'terms-v2-1796025933', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:05:33', '1', '2026-11-30 15:05:33');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('3', 'terms-v2-1796025961', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:06:01', '1', '2026-11-30 15:06:01');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('4', 'terms-v2-1796026282', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:11:22', '1', '2026-11-30 15:11:22');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('5', 'terms-v2-1796027434', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:30:34', '1', '2026-11-30 15:30:34');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('6', 'terms-v2-1796028929', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 15:55:29', '1', '2026-11-30 15:55:29');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('7', 'terms-v2-1796030406', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 16:20:06', '1', '2026-11-30 16:20:06');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('8', 'terms-v2-1796031793', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 16:43:13', '1', '2026-11-30 16:43:13');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('9', 'terms-v2-1796032853', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 17:00:53', '1', '2026-11-30 17:00:53');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('10', 'terms-v2-1796049503', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 21:38:23', '1', '2026-11-30 21:38:23');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('11', 'terms-v2-1796050100', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 21:48:20', '1', '2026-11-30 21:48:20');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('12', 'terms-v2-1796052504', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:28:24', '1', '2026-11-30 22:28:24');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('13', 'terms-v2-1796053576', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:46:16', '1', '2026-11-30 22:46:16');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('14', 'terms-v2-1796053672', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:47:52', '1', '2026-11-30 22:47:52');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('15', 'terms-v2-1796053873', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:51:13', '1', '2026-11-30 22:51:13');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('16', 'terms-v2-1796054105', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:55:05', '1', '2026-11-30 22:55:05');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('17', 'terms-v2-1796054291', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 22:58:11', '1', '2026-11-30 22:58:11');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('18', 'terms-v2-1796054465', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:01:05', '1', '2026-11-30 23:01:05');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('19', 'terms-v2-1796054885', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:08:05', '1', '2026-11-30 23:08:05');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('20', 'terms-v2-1796055107', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:11:47', '1', '2026-11-30 23:11:47');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('21', 'terms-v2-1796055838', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:23:58', '1', '2026-11-30 23:23:58');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('22', 'terms-v2-1796056563', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:36:03', '1', '2026-11-30 23:36:03');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('23', 'terms-v2-1796056872', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-11-30 23:41:12', '1', '2026-11-30 23:41:12');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('24', 'terms-v2-1796080604', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 06:16:44', '1', '2026-12-01 06:16:44');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('25', 'terms-v2-1796084416', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 07:20:16', '1', '2026-12-01 07:20:16');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('26', 'terms-v2-1796084964', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 07:29:24', '1', '2026-12-01 07:29:24');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('27', 'terms-v2-1796088044', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 08:20:44', '1', '2026-12-01 08:20:44');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('28', 'terms-v2-1796101038', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 11:57:18', '1', '2026-12-01 11:57:18');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('29', 'terms-v2-1796101084', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 11:58:04', '1', '2026-12-01 11:58:04');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('30', 'terms-v2-1796103252', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 12:34:12', '1', '2026-12-01 12:34:12');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('31', 'terms-v2-1796106152', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 13:22:32', '1', '2026-12-01 13:22:32');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('32', 'terms-v2-1796106174', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-01 13:22:54', '1', '2026-12-01 13:22:54');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('33', 'terms-v2-1796196823', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 14:33:43', '1', '2026-12-02 14:33:43');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('34', 'terms-v2-1796197304', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 14:41:44', '1', '2026-12-02 14:41:44');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('35', 'terms-v2-1796198141', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 14:55:41', '1', '2026-12-02 14:55:41');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('36', 'terms-v2-1796200689', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 15:38:09', '1', '2026-12-02 15:38:09');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('37', 'terms-v2-1796200699', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 15:38:19', '1', '2026-12-02 15:38:19');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('38', 'terms-v2-1796205055', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 16:50:55', '1', '2026-12-02 16:50:55');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('39', 'terms-v2-1796213753', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 19:15:53', '1', '2026-12-02 19:15:53');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('40', 'terms-v2-1796216393', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 19:59:53', '1', '2026-12-02 19:59:53');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('41', 'terms-v2-1796216416', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 20:00:16', '1', '2026-12-02 20:00:16');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('42', 'terms-v2-1796225969', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 22:39:29', '1', '2026-12-02 22:39:29');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('43', 'terms-v2-1796226116', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 22:41:56', '1', '2026-12-02 22:41:56');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('44', 'terms-v2-1796226957', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-02 22:55:57', '1', '2026-12-02 22:55:57');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('45', 'terms-v2-1796486122', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 22:55:22', '1', '2026-12-05 22:55:22');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('46', 'terms-v2-1796486175', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 22:56:15', '1', '2026-12-05 22:56:15');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('47', 'terms-v2-1796486591', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 23:03:11', '1', '2026-12-05 23:03:11');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('48', 'terms-v2-1796488919', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 23:41:59', '1', '2026-12-05 23:41:59');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('49', 'terms-v2-1796488987', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 23:43:07', '1', '2026-12-05 23:43:07');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('50', 'terms-v2-1796489768', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-05 23:56:08', '1', '2026-12-05 23:56:08');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('51', 'terms-v2-1796525863', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 09:57:43', '1', '2026-12-06 09:57:43');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('52', 'terms-v2-1796533457', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:04:17', '1', '2026-12-06 12:04:17');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('53', 'terms-v2-1796533644', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:07:24', '1', '2026-12-06 12:07:24');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('54', 'terms-v2-1796533941', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:12:21', '1', '2026-12-06 12:12:21');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('55', 'terms-v2-1796534040', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:14:00', '1', '2026-12-06 12:14:00');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('56', 'terms-v2-1796534106', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:15:06', '1', '2026-12-06 12:15:06');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('57', 'terms-v2-1796534171', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:16:11', '1', '2026-12-06 12:16:11');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('58', 'terms-v2-1796534287', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:18:07', '1', '2026-12-06 12:18:07');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('59', 'terms-v2-1796534370', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:19:30', '1', '2026-12-06 12:19:30');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('60', 'terms-v2-1796534666', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:24:26', '1', '2026-12-06 12:24:26');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('61', 'terms-v2-1796534747', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:25:47', '1', '2026-12-06 12:25:47');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('62', 'terms-v2-1796534853', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:27:33', '1', '2026-12-06 12:27:33');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('63', 'terms-v2-1796534907', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:28:27', '1', '2026-12-06 12:28:27');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('64', 'terms-v2-1796534975', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:29:35', '1', '2026-12-06 12:29:35');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('65', 'terms-v2-1796535062', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 12:31:02', '1', '2026-12-06 12:31:02');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('66', 'terms-v2-1796540862', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 14:07:42', '1', '2026-12-06 14:07:42');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('67', 'terms-v2-1796541016', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 14:10:16', '1', '2026-12-06 14:10:16');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('68', 'terms-v2-1796541158', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 14:12:38', '1', '2026-12-06 14:12:38');
INSERT INTO `pages` (`id`, `slug`, `title`, `content_html`, `status`, `publish_at`, `seo_title`, `seo_description`, `seo_og_image`, `is_homepage_redirect`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES ('69', 'terms-v2-1796541229', 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', NULL, NULL, NULL, NULL, '0', '1', '2026-12-06 14:13:49', '1', '2026-12-06 14:13:49');

-- ---------------------------------------------------------
-- Table structure for `page_versions`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `page_versions`;
CREATE TABLE `page_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page_id` int(10) unsigned NOT NULL,
  `version_no` int(10) unsigned NOT NULL,
  `snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot_json`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_page_version` (`page_id`,`version_no`),
  CONSTRAINT `page_versions_ibfk_1` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `categories`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name_th` varchar(100) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT '',
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `categories`
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('1', 'estates', 'อสังหาริมทรัพย์ & สินทรัพย์ใหญ่', 'Real Estate & Big Assets', '🏢', '9', '1');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('2', 'motors', 'ยานยนต์ & อะไหล่', 'Motors & Parts', '🏎️', '8', '1');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('3', 'tech', 'อิเล็กทรอนิกส์ & ไอที', 'Electronics & IT', '💻', '1', '1');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('4', 'everything', 'สินค้าสรรพสิ่ง', 'Everything', '💎', '4', '1');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('5', 'fashion', 'แฟชั่น & เครื่องแต่งกาย', 'Fashion & Apparel', '👗', '2', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('6', 'home_living', 'บ้าน & การอยู่อาศัย', 'Home & Living', '🛋️', '3', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('7', 'services', 'บริการ', 'Services', '💼', '7', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('8', 'auction', 'ประมูล', 'Auction', '🔨', '8', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('9', 'beauty_health', 'ความงาม & สุขภาพ', 'Beauty & Health', '💄', '4', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('10', 'food_beverage', 'อาหาร & เครื่องดื่ม', 'Food & Beverage', '🍱', '5', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('11', 'mom_baby', 'แม่และเด็ก & ของเล่น', 'Mom & Baby, Toys', '🧸', '6', '0');
INSERT INTO `categories` (`id`, `code`, `name_th`, `name_en`, `icon`, `sort_order`, `is_enabled`) VALUES ('12', 'sports_travel', 'กีฬา & การเดินทาง', 'Sports & Travel', '⛺', '7', '1');

-- ---------------------------------------------------------
-- Table structure for `category_attributes`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `category_attributes`;
CREATE TABLE `category_attributes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `attr_key` varchar(80) NOT NULL,
  `attr_label` varchar(100) NOT NULL,
  `attr_type` enum('text','number','select','multiselect','boolean','range','date') NOT NULL DEFAULT 'text',
  `options_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options_json`)),
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `is_filterable` tinyint(1) NOT NULL DEFAULT 1,
  `is_comparable` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attr` (`category_id`,`attr_key`),
  CONSTRAINT `category_attributes_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `category_attributes`
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('1', '1', 'property_type', 'ประเภททรัพย์', 'select', '[\"บ้านเดี่ยว\",\"ทาวน์โฮม\",\"คอนโดมิเนียม\",\"ที่ดิน\",\"อาคารพาณิชย์\",\"วิลล่า\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('2', '1', 'bedrooms', 'ห้องนอน', 'number', NULL, '1', '1', '1', '2');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('3', '1', 'area_sqm', 'พื้นที่ (ตร.ม.)', 'number', NULL, '1', '1', '1', '3');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('4', '1', 'province', 'จังหวัด', 'text', NULL, '1', '1', '1', '4');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('5', '2', 'brand', 'ยี่ห้อ', 'text', NULL, '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('6', '2', 'model', 'รุ่น', 'text', NULL, '1', '1', '1', '2');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('7', '2', 'year', 'ปี', 'number', NULL, '1', '1', '1', '3');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('8', '2', 'mileage_km', 'เลขไมล์', 'number', NULL, '1', '1', '1', '4');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('9', '2', 'condition', 'สภาพรถ', 'select', '[\"มือหนึ่ง (ป้ายแดง)\",\"มือสองสภาพดีเยี่ยม\",\"มือสองสภาพดี\",\"มือสองสภาพใช้งาน\",\"รถคลาสสิก\\/สะสม\"]', '1', '1', '1', '5');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('10', '3', 'brand', 'ยี่ห้อ', 'text', NULL, '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('11', '3', 'model', 'รุ่น', 'text', NULL, '1', '1', '1', '2');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('12', '3', 'storage', 'ความจุ', 'text', NULL, '1', '1', '1', '3');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('13', '3', 'condition', 'สภาพ', 'select', '[\"มือหนึ่ง (ยังไม่แกะกล่อง)\",\"มือสองสภาพเหมือนใหม่ (95-99%)\",\"มือสองสภาพดี (85-94%)\",\"มือสองมีรอยตามการใช้งาน\",\"มีตำหนิ\\/อะไหล่\"]', '1', '1', '1', '4');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('14', '4', 'item_age', 'อายุสินค้า (ปี)', 'number', NULL, '0', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('15', '4', 'condition', 'สภาพ', 'select', '[\"ของใหม่\",\"มือสองสภาพดีมาก\",\"มือสองสภาพดี\",\"มือสองสภาพใช้งาน\"]', '1', '1', '1', '2');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('16', '1', 'location', 'ทำเล / สถานีใกล้เคียง', 'text', NULL, '0', '1', '1', '5');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('19', '3', 'subcategory', 'หมวดย่อย', 'select', '[\"คอมพิวเตอร์\",\"มือถือ\",\"อุปกรณ์เสริม\",\"แกดเจ็ต\",\"อะไหล่และอุปกรณ์ช่าง\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('20', '5', 'subcategory', 'หมวดย่อย', 'select', '[\"เสื้อผ้า\",\"รองเท้า\",\"กระเป๋า\",\"นาฬิกา\",\"เครื่องประดับ\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('21', '6', 'subcategory', 'หมวดย่อย', 'select', '[\"เฟอร์นิเจอร์\",\"ของแต่งบ้าน\",\"เครื่องใช้ไฟฟ้า\",\"อุปกรณ์ทำสวน\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('22', '9', 'subcategory', 'หมวดย่อย', 'select', '[\"สกินแคร์\",\"เครื่องสำอาง\",\"อาหารเสริม\",\"อุปกรณ์ดูแลสุขภาพ\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('23', '10', 'subcategory', 'หมวดย่อย', 'select', '[\"อาหารแห้ง\",\"ขนม\",\"เครื่องดื่ม\",\"วัตถุดิบปรุงอาหาร\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('24', '11', 'subcategory', 'หมวดย่อย', 'select', '[\"ของใช้เด็ก\",\"นมผง\",\"ของเล่นเสริมพัฒนาการ\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('25', '12', 'subcategory', 'หมวดย่อย', 'select', '[\"อุปกรณ์ออกกำลังกาย\",\"แคมป์ปิ้ง\",\"กระเป๋าเดินทาง\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('26', '2', 'subcategory', 'หมวดย่อย', 'select', '[\"รถยนต์\",\"มอเตอร์ไซค์\",\"อุปกรณ์แต่งรถ\",\"อะไหล่\",\"น้ำมันเครื่อง\"]', '1', '1', '1', '1');
INSERT INTO `category_attributes` (`id`, `category_id`, `attr_key`, `attr_label`, `attr_type`, `options_json`, `is_required`, `is_filterable`, `is_comparable`, `sort_order`) VALUES ('27', '1', 'subcategory', 'หมวดย่อย', 'select', '[\"บ้าน\",\"คอนโด\",\"ทาวน์โฮม\",\"ที่ดิน\",\"เช่า\",\"ซื้อ-ขาย\"]', '1', '1', '1', '1');

-- ---------------------------------------------------------
-- Table structure for `packages`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `packages`;
CREATE TABLE `packages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name_th` varchar(150) NOT NULL,
  `name_en` varchar(150) NOT NULL,
  `description` text NOT NULL DEFAULT '',
  `price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `duration_days` int(10) unsigned NOT NULL DEFAULT 30,
  `max_listings` int(10) unsigned NOT NULL DEFAULT 1,
  `max_images_per_listing` smallint(5) unsigned NOT NULL DEFAULT 5,
  `allow_video` tinyint(1) NOT NULL DEFAULT 1,
  `features_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`features_json`)),
  `highlight_color` varchar(20) NOT NULL DEFAULT '',
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `slug` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `packages`
INSERT INTO `packages` (`id`, `name_th`, `name_en`, `description`, `price`, `duration_days`, `max_listings`, `max_images_per_listing`, `allow_video`, `features_json`, `highlight_color`, `sort_order`, `is_active`, `is_archived`, `created_by`, `created_at`, `updated_by`, `updated_at`, `slug`) VALUES ('1', 'แพ็กเกจเริ่มต้น', 'Starter', '', '0.00', '30', '1', '3', '1', '[\"ลงประกาศฟรี 1 รายการ\",\"รูปได้ 3 รูป\"]', '#94a3b8', '1', '1', '0', '1', '2026-11-30 14:59:42', NULL, '2026-12-01 11:58:34', 'starter');
INSERT INTO `packages` (`id`, `name_th`, `name_en`, `description`, `price`, `duration_days`, `max_listings`, `max_images_per_listing`, `allow_video`, `features_json`, `highlight_color`, `sort_order`, `is_active`, `is_archived`, `created_by`, `created_at`, `updated_by`, `updated_at`, `slug`) VALUES ('2', 'แพ็กเกจธุรกิจ', 'Business', '', '590.00', '30', '10', '10', '1', '[\"ลงประกาศ 10 รายการ\",\"ไฮไลต์ในหน้าแรก\",\"สถิติผู้เข้าชม\"]', '#0a63e8', '2', '1', '0', '1', '2026-11-30 14:59:42', NULL, '2026-12-01 11:58:34', 'pkg-2');
INSERT INTO `packages` (`id`, `name_th`, `name_en`, `description`, `price`, `duration_days`, `max_listings`, `max_images_per_listing`, `allow_video`, `features_json`, `highlight_color`, `sort_order`, `is_active`, `is_archived`, `created_by`, `created_at`, `updated_by`, `updated_at`, `slug`) VALUES ('3', 'แพ็กเกจพรีเมียม', 'Premium', '', '1490.00', '90', '50', '20', '1', '[\"ลงประกาศ 50 รายการ\",\"ปักหมุดหน้าแรก\",\"ตารางเปรียบเทียบพิเศษ\",\"สนับสนุนลำดับแรก\"]', '#d97706', '3', '1', '0', '1', '2026-11-30 14:59:42', NULL, '2026-11-30 23:52:03', 'pkg-3');

-- ---------------------------------------------------------
-- Table structure for `listings`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `listings`;
CREATE TABLE `listings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'THB',
  `province` varchar(100) NOT NULL DEFAULT '',
  `owner_name` varchar(150) DEFAULT NULL,
  `owner_contact` varchar(255) DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `attrs_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`attrs_json`)),
  `video_path` varchar(255) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `video_embed_url` varchar(255) DEFAULT NULL,
  `status` enum('draft','pending','active','rejected','expired','sold','archived') NOT NULL DEFAULT 'pending',
  `rejection_reason` varchar(255) DEFAULT NULL,
  `package_id` int(10) unsigned DEFAULT NULL,
  `video_type` enum('direct','youtube','vimeo','tiktok') DEFAULT NULL,
  `view_count` int(10) unsigned NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `boosted_at` datetime DEFAULT NULL,
  `boost_count` int(10) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`),
  KEY `idx_listings_cat_status` (`category_id`,`status`,`published_at`),
  KEY `idx_listings_user` (`user_id`),
  KEY `idx_listings_price` (`category_id`,`price`),
  KEY `idx_listings_boosted` (`category_id`,`status`,`boosted_at`,`published_at`),
  FULLTEXT KEY `ft_listings` (`title`,`description`),
  CONSTRAINT `listings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `listings_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `listings_ibfk_3` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `listing_images`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `listing_images`;
CREATE TABLE `listing_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `listing_id` bigint(20) unsigned NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `thumb_url` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `is_cover` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `listing_id` (`listing_id`),
  CONSTRAINT `listing_images_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=167 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `listing_favorites`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `listing_favorites`;
CREATE TABLE `listing_favorites` (
  `user_id` bigint(20) unsigned NOT NULL,
  `listing_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`listing_id`),
  KEY `listing_id` (`listing_id`),
  CONSTRAINT `listing_favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `listing_favorites_ibfk_2` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `search_queries`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `search_queries`;
CREATE TABLE `search_queries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `q` varchar(255) NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `filters_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filters_json`)),
  `result_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `payments`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(30) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `package_id` int(10) unsigned DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `subtotal_amount` decimal(14,2) DEFAULT NULL,
  `vat_amount` decimal(14,2) DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'THB',
  `method` enum('bank_transfer','qr_promptpay','credit_card','mobile_banking','other') NOT NULL DEFAULT 'bank_transfer',
  `payment_account_snapshot` mediumtext DEFAULT NULL,
  `reference_no` varchar(100) NOT NULL DEFAULT '',
  `slip_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','pending_verification','processing','paid','rejected','failed','expired','refunded') NOT NULL DEFAULT 'pending',
  `verified_amount` decimal(14,2) DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `reject_reason` varchar(255) DEFAULT NULL,
  `idempotency_key` char(64) NOT NULL,
  `request_key` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  UNIQUE KEY `idempotency_key` (`idempotency_key`),
  UNIQUE KEY `request_key` (`request_key`),
  KEY `user_id` (`user_id`),
  KEY `package_id` (`package_id`),
  KEY `verified_by` (`verified_by`),
  KEY `idx_payments_status` (`status`,`created_at`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=118 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `payment_events`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `payment_events`;
CREATE TABLE `payment_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `old_status` varchar(30) NOT NULL,
  `new_status` varchar(30) NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `payment_id` (`payment_id`),
  CONSTRAINT `payment_events_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `payment_accounts`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `payment_accounts`;
CREATE TABLE `payment_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(120) NOT NULL DEFAULT '',
  `bank_name` varchar(120) NOT NULL DEFAULT '',
  `account_name` varchar(180) NOT NULL DEFAULT '',
  `account_number` varchar(80) NOT NULL DEFAULT '',
  `promptpay` varchar(80) NOT NULL DEFAULT '',
  `qr_image_path` varchar(255) DEFAULT NULL,
  `is_primary` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_payment_accounts_active` (`is_active`,`is_primary`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `user_packages`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `user_packages`;
CREATE TABLE `user_packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `package_id` int(10) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `listings_used` int(10) unsigned NOT NULL DEFAULT 0,
  `starts_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` enum('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`),
  KEY `payment_id` (`payment_id`),
  KEY `idx_up_user` (`user_id`,`status`,`expires_at`),
  CONSTRAINT `user_packages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_packages_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`),
  CONSTRAINT `user_packages_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `bookings`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `listing_id` bigint(20) unsigned NOT NULL,
  `buyer_id` bigint(20) unsigned NOT NULL,
  `seller_id` bigint(20) unsigned NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `message` text NOT NULL DEFAULT '',
  `status` enum('pending','confirmed','rescheduled','completed','cancelled','declined') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `listing_id` (`listing_id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `idx_bookings_seller` (`seller_id`,`status`,`scheduled_at`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `chat_threads`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `chat_threads`;
CREATE TABLE `chat_threads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `listing_id` bigint(20) unsigned DEFAULT NULL,
  `buyer_id` bigint(20) unsigned NOT NULL,
  `seller_id` bigint(20) unsigned NOT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_thread` (`listing_id`,`buyer_id`,`seller_id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `seller_id` (`seller_id`),
  CONSTRAINT `chat_threads_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chat_threads_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chat_threads_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `chat_messages`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE `chat_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_mime` varchar(100) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `idx_msg_thread` (`thread_id`,`created_at`),
  CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`thread_id`) REFERENCES `chat_threads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `escrows`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `escrows`;
CREATE TABLE `escrows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` bigint(20) unsigned NOT NULL,
  `listing_id` bigint(20) unsigned NOT NULL,
  `buyer_id` bigint(20) unsigned NOT NULL,
  `seller_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `status` enum('opened','funds_held','released','refunded','disputed','cancelled') NOT NULL DEFAULT 'opened',
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `released_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `thread_id` (`thread_id`),
  KEY `listing_id` (`listing_id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `seller_id` (`seller_id`),
  CONSTRAINT `escrows_ibfk_1` FOREIGN KEY (`thread_id`) REFERENCES `chat_threads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `escrows_ibfk_2` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`),
  CONSTRAINT `escrows_ibfk_3` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `escrows_ibfk_4` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `orders`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(40) NOT NULL,
  `listing_id` bigint(20) unsigned NOT NULL,
  `buyer_id` bigint(20) unsigned NOT NULL,
  `seller_id` bigint(20) unsigned NOT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 5.00,
  `commission_amount` decimal(14,2) NOT NULL,
  `seller_net_amount` decimal(14,2) NOT NULL,
  `shipping_name` varchar(150) NOT NULL DEFAULT '',
  `shipping_phone` varchar(50) NOT NULL DEFAULT '',
  `shipping_address` text NOT NULL,
  `courier_name` varchar(100) DEFAULT NULL,
  `tracking_no` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','paid','refunded') NOT NULL DEFAULT 'paid',
  `fulfillment_status` enum('pending','shipping','delivered','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payout_status` enum('pending','approved') NOT NULL DEFAULT 'pending',
  `payout_approved_by` bigint(20) unsigned DEFAULT NULL,
  `payout_approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `idx_orders_buyer` (`buyer_id`),
  KEY `idx_orders_seller` (`seller_id`),
  KEY `idx_orders_listing` (`listing_id`),
  KEY `idx_orders_status` (`fulfillment_status`,`payout_status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `order_trackings`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `order_trackings`;
CREATE TABLE `order_trackings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `status_key` varchar(50) NOT NULL,
  `status_title` varchar(150) NOT NULL,
  `status_desc` text DEFAULT NULL,
  `location_name` varchar(150) DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_trackings_order` (`order_id`),
  CONSTRAINT `order_trackings_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `notifications`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL DEFAULT '',
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `notification_channels`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `notification_channels`;
CREATE TABLE `notification_channels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `channel` varchar(50) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `config_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`config_json`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `channel` (`channel`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `notification_channels`
INSERT INTO `notification_channels` (`id`, `channel`, `is_enabled`, `config_json`) VALUES ('1', 'line', '1', '{\"webhook_secret\":\"d204983b4f2ca3e40e8af422b60cd55a2973439ac7bd9867b7ec85e124082bbe\"}');
INSERT INTO `notification_channels` (`id`, `channel`, `is_enabled`, `config_json`) VALUES ('2', 'whatsapp', '1', '{\"webhook_secret\":\"5bcc8c20d82bc50ead30d3b6471ef05eaabed6cd9eca4757beb43854004603bf\"}');
INSERT INTO `notification_channels` (`id`, `channel`, `is_enabled`, `config_json`) VALUES ('3', 'facebook', '1', '[]');
INSERT INTO `notification_channels` (`id`, `channel`, `is_enabled`, `config_json`) VALUES ('4', 'phone', '1', '[]');

-- ---------------------------------------------------------
-- Table structure for `user_verifications`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `user_verifications`;
CREATE TABLE `user_verifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_type` enum('buyer','seller') NOT NULL DEFAULT 'seller',
  `real_first_name` varchar(100) NOT NULL DEFAULT '',
  `real_last_name` varchar(100) NOT NULL DEFAULT '',
  `contact_phone` varchar(50) NOT NULL DEFAULT '',
  `contact_address` text DEFAULT NULL,
  `bank_name` varchar(100) NOT NULL DEFAULT '',
  `bank_account_no` varchar(50) NOT NULL DEFAULT '',
  `bank_account_name` varchar(150) NOT NULL DEFAULT '',
  `bank_book_path` varchar(255) DEFAULT NULL,
  `verification_type` enum('individual','business') DEFAULT 'individual',
  `document_type` enum('national_id','business_registration','bank_book') DEFAULT 'bank_book',
  `document_path` varchar(255) DEFAULT '',
  `selfie_path` varchar(255) DEFAULT '',
  `identifier_hash` char(64) DEFAULT '',
  `identifier_masked` varchar(32) DEFAULT '',
  `personal_data_ciphertext` mediumtext DEFAULT NULL,
  `bank_account_masked` varchar(24) DEFAULT NULL,
  `pdpa_consent_at` datetime DEFAULT NULL,
  `pdpa_notice_version` varchar(32) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `review_reason` varchar(500) DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `reviewed_by` (`reviewed_by`),
  KEY `idx_verification_review` (`status`,`created_at`),
  KEY `idx_verification_user` (`user_id`,`status`),
  CONSTRAINT `user_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_verifications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `omnichannel_messages`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `omnichannel_messages`;
CREATE TABLE `omnichannel_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `seller_id` bigint(20) unsigned NOT NULL,
  `listing_id` bigint(20) unsigned DEFAULT NULL,
  `channel` enum('beluga_chat','line','whatsapp','facebook','phone') NOT NULL,
  `external_contact` varchar(255) NOT NULL DEFAULT '',
  `external_reference` varchar(255) NOT NULL DEFAULT '',
  `external_event_id` varchar(190) DEFAULT NULL,
  `direction` enum('inbound','outbound') NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_omni_event` (`channel`,`external_event_id`),
  KEY `listing_id` (`listing_id`),
  KEY `idx_omni_seller_unread` (`seller_id`,`is_read`,`created_at`),
  KEY `idx_omni_thread` (`seller_id`,`external_reference`,`created_at`),
  CONSTRAINT `omnichannel_messages_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `omnichannel_messages_ibfk_2` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Table structure for `audit_logs`
-- ---------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_role` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `details_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`details_json`)),
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `prev_hash` char(64) NOT NULL DEFAULT '',
  `this_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_action` (`action`,`created_at`),
  KEY `idx_audit_actor` (`actor_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=447 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Default Founder Account (founder@beluga.com / Founder@2026)
-- ---------------------------------------------------------
INSERT INTO `users` (`id`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `oauth_provider`, `oauth_id`, `avatar_path`, `role_id`, `is_staff`, `status`, `email_verified_at`, `last_login_at`, `created_at`, `updated_at`) VALUES ('1', 'founder@beluga.com', '$2y$10$bnfE4twY5EUQReJyuJZDzOk7tVzmMp99/ifYMYMQ0Ixaf87mh8Vbq', 'Founder', 'Beluga', '', NULL, NULL, NULL, '1', '1', 'active', NULL, '2026-12-06 14:20:59', '2026-11-30 14:59:42', '2026-12-06 14:20:59');

SET FOREIGN_KEY_CHECKS=1;
