<?php
declare(strict_types=1);
namespace Beluga\Core;

use Throwable;

final class DatabaseMigrator {

  private static bool $checked = false;

  /**
   * Run auto-migration safely if missing schema elements are detected.
   * Safe to call multiple times; executes only if necessary.
   */
  public static function ensureSchema(): array {
    if (self::$checked) {
      return ['status' => 'already_checked', 'changes' => 0];
    }
    self::$checked = true;

    $db = Database::i();
    $executed = 0;
    $errors = [];

    // Check if auto-migration is needed
    $needsMigration = false;
    try {
      $hasIssueReports = $db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'issue_reports'");
      $hasOrders = $db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'orders'");
      $hasVideoCol = $db->val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'packages' AND column_name = 'allow_video'");

      if (!$hasIssueReports || !$hasOrders || !$hasVideoCol) {
        $needsMigration = true;
      }
    } catch (Throwable $e) {
      $needsMigration = true;
    }

    if (!$needsMigration) {
      return ['status' => 'up_to_date', 'changes' => 0];
    }

    $statements = [
      // 1. Packages missing columns
      "ALTER TABLE `packages` ADD COLUMN IF NOT EXISTS `allow_video` TINYINT(1) NOT NULL DEFAULT 1",
      "ALTER TABLE `packages` ADD COLUMN IF NOT EXISTS `slug` VARCHAR(64) NULL",
      "ALTER TABLE `packages` ADD COLUMN IF NOT EXISTS `highlight_color` VARCHAR(20) NULL",
      "ALTER TABLE `packages` ADD COLUMN IF NOT EXISTS `is_archived` TINYINT(1) NOT NULL DEFAULT 0",

      // 2. Users missing columns
      "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `oauth_provider` VARCHAR(50) NULL",
      "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `oauth_id` VARCHAR(100) NULL",

      // 3. Listings missing columns
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `video_path` VARCHAR(255) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `video_url` VARCHAR(500) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `video_embed_url` VARCHAR(255) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `video_type` ENUM('direct','youtube','vimeo','tiktok') NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `owner_name` VARCHAR(150) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `owner_contact` VARCHAR(255) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `lat` DECIMAL(10,7) NULL",
      "ALTER TABLE `listings` ADD COLUMN IF NOT EXISTS `lng` DECIMAL(10,7) NULL",

      // 4. Orders table & columns
      "CREATE TABLE IF NOT EXISTS `orders` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `order_no` VARCHAR(40) NOT NULL UNIQUE,
        `buyer_id` BIGINT UNSIGNED NOT NULL,
        `seller_id` BIGINT UNSIGNED NOT NULL,
        `listing_id` BIGINT UNSIGNED NOT NULL,
        `unit_price` DECIMAL(14,2) NOT NULL,
        `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
        `total_amount` DECIMAL(14,2) NOT NULL,
        `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
        `commission_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        `seller_net_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        `shipping_name` VARCHAR(150) NOT NULL DEFAULT '',
        `shipping_phone` VARCHAR(50) NOT NULL DEFAULT '',
        `shipping_address` TEXT NOT NULL DEFAULT '',
        `order_notes` TEXT NULL,
        `courier_name` VARCHAR(100) NULL,
        `tracking_no` VARCHAR(100) NULL,
        `payment_status` ENUM('pending','paid','refunded') NOT NULL DEFAULT 'paid',
        `payment_method` VARCHAR(50) NOT NULL DEFAULT 'qr_promptpay',
        `slip_path` VARCHAR(255) NULL,
        `paid_at` DATETIME NULL,
        `fulfillment_status` ENUM('pending','shipping','delivered','completed','cancelled') NOT NULL DEFAULT 'pending',
        `payout_status` ENUM('pending','approved') NOT NULL DEFAULT 'pending',
        `payout_approved_by` BIGINT UNSIGNED NULL,
        `payout_approved_at` DATETIME NULL,
        `status` ENUM('pending_payment','escrow_locked','shipping','delivered','completed','cancelled','disputed') NOT NULL DEFAULT 'pending_payment',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_orders_buyer` (`buyer_id`),
        INDEX `idx_orders_seller` (`seller_id`),
        INDEX `idx_orders_listing` (`listing_id`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

      "CREATE TABLE IF NOT EXISTS `order_trackings` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `order_id` BIGINT UNSIGNED NOT NULL,
        `status` VARCHAR(50) NOT NULL,
        `location` VARCHAR(150) NOT NULL DEFAULT '',
        `note` VARCHAR(255) NOT NULL DEFAULT '',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_track_order` (`order_id`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 5.00",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `commission_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `seller_net_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_name` VARCHAR(150) NOT NULL DEFAULT ''",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_phone` VARCHAR(50) NOT NULL DEFAULT ''",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_address` TEXT NOT NULL DEFAULT ''",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `order_notes` TEXT NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `courier_name` VARCHAR(100) NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `tracking_no` VARCHAR(100) NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payment_status` ENUM('pending','paid','refunded') NOT NULL DEFAULT 'paid'",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(50) NOT NULL DEFAULT 'qr_promptpay'",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `slip_path` VARCHAR(255) NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `paid_at` DATETIME NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `fulfillment_status` ENUM('pending','shipping','delivered','completed','cancelled') NOT NULL DEFAULT 'pending'",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payout_status` ENUM('pending','approved') NOT NULL DEFAULT 'pending'",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payout_approved_by` BIGINT UNSIGNED NULL",
      "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payout_approved_at` DATETIME NULL",

      // 5. Issue Reports table
      "CREATE TABLE IF NOT EXISTS `issue_reports` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `ticket_no` VARCHAR(40) NOT NULL UNIQUE,
        `user_id` BIGINT UNSIGNED NULL,
        `guest_email` VARCHAR(190) NULL,
        `guest_name` VARCHAR(100) NULL,
        `guest_phone` VARCHAR(50) NULL,
        `order_id` BIGINT UNSIGNED NULL,
        `listing_id` BIGINT UNSIGNED NULL,
        `category` ENUM('order_dispute','fraud_report','payment_issue','technical_bug','account_issue','other') NOT NULL DEFAULT 'other',
        `subject` VARCHAR(200) NOT NULL,
        `description` TEXT NOT NULL,
        `priority` ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
        `status` ENUM('open','investigating','awaiting_user','resolved','rejected') NOT NULL DEFAULT 'open',
        `dispute_amount` DECIMAL(14,2) NULL,
        `money_action` ENUM('none','hold_payout','refund_buyer','release_seller') NOT NULL DEFAULT 'none',
        `assigned_staff_id` BIGINT UNSIGNED NULL,
        `resolution_notes` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_issues_status` (`status`),
        INDEX `idx_issues_user` (`user_id`),
        INDEX `idx_issues_order` (`order_id`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

      // 6. Issue Comments table
      "CREATE TABLE IF NOT EXISTS `issue_comments` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `issue_id` BIGINT UNSIGNED NOT NULL,
        `user_id` BIGINT UNSIGNED NULL,
        `is_staff` TINYINT(1) NOT NULL DEFAULT 0,
        `body` TEXT NOT NULL,
        `attachment_path` VARCHAR(255) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`issue_id`) REFERENCES `issue_reports`(`id`) ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

      // 7. Password Reset Requests table
      "CREATE TABLE IF NOT EXISTS `password_reset_requests` (
        `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `token_hash` VARCHAR(64) NOT NULL UNIQUE,
        `expires_at` DATETIME NOT NULL,
        `is_used` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

      // 8. Traffic default settings
      "INSERT IGNORE INTO `settings` (`group_name`, `key_name`, `value_text`, `is_secret`, `updated_by`) VALUES
       ('site', 'traffic_counter_enabled', '1', 0, 1),
       ('site', 'traffic_counter_mode', 'simulated', 0, 1),
       ('site', 'traffic_base_count', '1458', 0, 1),
       ('site', 'traffic_fluctuation_range', '25', 0, 1),
       ('site', 'traffic_multiplier', '3.5', 0, 1),
       ('site', 'traffic_category_ratios', '{\"motors\":0.32,\"estates\":0.28,\"tech\":0.22,\"everything\":0.12,\"fashion\":0.06}', 0, 1)"
    ];

    foreach ($statements as $sql) {
      try {
        $db->pdo()->exec($sql);
        $executed++;
      } catch (Throwable $e) {
        $errors[] = $e->getMessage();
      }
    }

    return [
      'status' => 'migrated',
      'changes' => $executed,
      'errors' => $errors
    ];
  }
}
