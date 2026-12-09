<?php
declare(strict_types=1);

/**
 * Generate a complete, clean production SQL export file
 * containing all 40 table definitions and essential seed data,
 * without test orders, test payments, or test chat messages.
 */

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

$db = Database::i();

$tables = [
  'roles',
  'permissions',
  'role_permissions',
  'users',
  'user_sessions',
  'staff_invitations',
  'staff_categories',
  'rate_limits',
  'settings',
  'site_assets',
  'maintenance_state',
  'redirects',
  'nav_menus',
  'nav_items',
  'component_registry',
  'homepage_sections',
  'pages',
  'page_versions',
  'categories',
  'category_attributes',
  'packages',
  'listings',
  'listing_images',
  'listing_favorites',
  'search_queries',
  'payments',
  'payment_events',
  'payment_accounts',
  'user_packages',
  'bookings',
  'chat_threads',
  'chat_messages',
  'escrows',
  'orders',
  'order_trackings',
  'notifications',
  'notification_channels',
  'user_verifications',
  'omnichannel_messages',
  'issue_reports',
  'issue_comments',
  'password_reset_requests',
  'audit_logs'
];

$seedTables = [
  'roles',
  'permissions',
  'role_permissions',
  'settings',
  'maintenance_state',
  'site_assets',
  'nav_menus',
  'nav_items',
  'component_registry',
  'homepage_sections',
  'pages',
  'categories',
  'category_attributes',
  'packages',
  'notification_channels'
];

$sql = "-- =========================================================\n";
$sql .= "-- BELUGA.COM PRODUCTION DATABASE DUMP\n";
$sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$sql .= "-- MariaDB / MySQL 5.7+ / 8.0+ Compatible\n";
$sql .= "-- =========================================================\n\n";
$sql .= "SET FOREIGN_KEY_CHECKS=0;\n";
$sql .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
$sql .= "SET NAMES utf8mb4;\n\n";

foreach ($tables as $t) {
  $create = $db->one("SHOW CREATE TABLE `{$t}`");
  if ($create) {
    $sql .= "-- ---------------------------------------------------------\n";
    $sql .= "-- Table structure for `{$t}`\n";
    $sql .= "-- ---------------------------------------------------------\n";
    $sql .= "DROP TABLE IF EXISTS `{$t}`;\n";
    $sql .= $create['Create Table'] . ";\n\n";

    // If it's a seed table, export the rows
    if (in_array($t, $seedTables, true)) {
      $rows = $db->all("SELECT * FROM `{$t}`");
      if (!empty($rows)) {
        $sql .= "-- Dumping data for table `{$t}`\n";
        foreach ($rows as $row) {
          $cols = array_keys($row);
          $vals = array_map(function($v) use ($db) {
            if ($v === null) return 'NULL';
            return Database::i()->pdo()->quote((string)$v);
          }, array_values($row));
          $sql .= "INSERT INTO `{$t}` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $vals) . ");\n";
        }
        $sql .= "\n";
      }
    }
  }
}

// Seed Founder user (super admin)
$founder = $db->one("SELECT * FROM users WHERE email='founder@beluga.com'");
if ($founder) {
  $sql .= "-- ---------------------------------------------------------\n";
  $sql .= "-- Default Founder Account (founder@beluga.com / Founder@2026)\n";
  $sql .= "-- ---------------------------------------------------------\n";
  $cols = array_keys($founder);
  $vals = array_map(function($v) {
    if ($v === null) return 'NULL';
    return Database::i()->pdo()->quote((string)$v);
  }, array_values($founder));
  $sql .= "INSERT INTO `users` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $vals) . ");\n\n";
}

$sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

file_put_contents(BELUGA_ROOT . '/database/production_clean.sql', $sql);
echo "Production SQL file generated successfully: beluga/database/production_clean.sql (" . strlen($sql) . " bytes)\n";
