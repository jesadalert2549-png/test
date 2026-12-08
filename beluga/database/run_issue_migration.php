<?php
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/Database.php';

$db = Beluga\Core\Database::i();
$pdo = $db->pdo();

echo "Running Issue Reports & Money Dispute Migration...\n";

try {
  // 1. Table: issue_reports
  $pdo->exec("
  CREATE TABLE IF NOT EXISTS `issue_reports` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ticket_no` VARCHAR(24) NOT NULL UNIQUE,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `category` VARCHAR(32) NOT NULL DEFAULT 'other',
    `subtype` VARCHAR(40) NOT NULL DEFAULT 'other',
    `priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `status` ENUM('open', 'investigating', 'waiting_user', 'resolved', 'closed', 'rejected') NOT NULL DEFAULT 'open',
    `subject` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `payment_id` BIGINT UNSIGNED DEFAULT NULL,
    `order_id` BIGINT UNSIGNED DEFAULT NULL,
    `listing_id` BIGINT UNSIGNED DEFAULT NULL,
    `disputed_amount` DECIMAL(14,2) DEFAULT NULL,
    `refund_status` ENUM('none', 'requested', 'approved', 'rejected', 'refunded') NOT NULL DEFAULT 'none',
    `refund_amount` DECIMAL(14,2) DEFAULT NULL,
    `refund_reference` VARCHAR(100) DEFAULT NULL,
    `refund_proof_path` VARCHAR(255) DEFAULT NULL,
    `proof_image` VARCHAR(255) DEFAULT NULL,
    `admin_reply` TEXT DEFAULT NULL,
    `internal_note` TEXT DEFAULT NULL,
    `assigned_to` BIGINT UNSIGNED DEFAULT NULL,
    `resolved_by` BIGINT UNSIGNED DEFAULT NULL,
    `resolved_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_issue_user` (`user_id`),
    INDEX `idx_issue_status` (`status`),
    INDEX `idx_issue_category` (`category`),
    INDEX `idx_issue_priority` (`priority`),
    INDEX `idx_issue_payment` (`payment_id`),
    INDEX `idx_issue_order` (`order_id`),
    INDEX `idx_issue_assigned` (`assigned_to`),
    INDEX `idx_issue_created` (`created_at`),
    CONSTRAINT `fk_issue_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issue_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issue_resolved` FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issue_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issue_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issue_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE SET NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  ");
  echo "✓ Table issue_reports created or verified.\n";

  // 2. Table: issue_comments
  $pdo->exec("
  CREATE TABLE IF NOT EXISTS `issue_comments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `report_id` BIGINT UNSIGNED NOT NULL,
    `author_id` BIGINT UNSIGNED DEFAULT NULL,
    `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
    `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
    `message` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_comment_report` (`report_id`),
    INDEX `idx_comment_author` (`author_id`),
    CONSTRAINT `fk_issue_comment_report` FOREIGN KEY (`report_id`) REFERENCES `issue_reports`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issue_comment_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  ");
  echo "✓ Table issue_comments created or verified.\n";

  // 3. Permissions
  $perms = [
    ['issues.view', 'ดูรายงานปัญหาและข้อพิพาทการเงิน (Issue & Dispute Center)'],
    ['issues.manage', 'จัดการ ตอบกลับ มอบหมาย และเปลี่ยนสถานะเคสปัญหา'],
    ['issues.money.approve', 'อนุมัติการแก้ไขธุรกรรมการเงินและคืนเงิน (Financial Dispute Approval)'],
    ['issues.close', 'ปิดเคสหรือปฏิเสธคำร้องเรียน (Close/Reject Ticket)'],
  ];

  foreach ($perms as [$code, $desc]) {
    $existing = $db->one("SELECT id FROM permissions WHERE code = ?", [$code]);
    if (!$existing) {
      $db->q("INSERT INTO permissions (code, description) VALUES (?, ?)", [$code, $desc]);
      echo "  + Permission inserted: $code\n";
    }
  }

  // 4. Role Permission Mapping
  $rolePermMap = [
    'founder'  => ['issues.view', 'issues.manage', 'issues.money.approve', 'issues.close'],
    'admin'    => ['issues.view', 'issues.manage', 'issues.money.approve', 'issues.close'],
    'finance'  => ['issues.view', 'issues.manage', 'issues.money.approve', 'issues.close'],
    'payadmin' => ['issues.view', 'issues.manage', 'issues.money.approve'],
    'support'  => ['issues.view', 'issues.manage'],
    'moderator'=> ['issues.view', 'issues.manage'],
  ];

  foreach ($rolePermMap as $roleCode => $permCodes) {
    $role = $db->one("SELECT id FROM roles WHERE code = ?", [$roleCode]);
    if (!$role) continue;
    $roleId = (int)$role['id'];

    foreach ($permCodes as $pCode) {
      $perm = $db->one("SELECT id FROM permissions WHERE code = ?", [$pCode]);
      if (!$perm) continue;
      $permId = (int)$perm['id'];

      $exists = $db->one("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission_id = ?", [$roleId, $permId]);
      if (!$exists) {
        $db->q("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)", [$roleId, $permId]);
      }
    }
  }
  echo "✓ Role permissions assigned.\n";

  echo "Migration finished successfully!\n";
} catch (Throwable $e) {
  echo "MIGRATION ERROR: " . $e->getMessage() . "\n";
  exit(1);
}
