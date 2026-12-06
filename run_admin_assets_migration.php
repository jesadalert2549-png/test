<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BELUGA_ROOT', __DIR__ . '/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

try {
  $db = Beluga\Core\Database::i();
  $sql = file_get_contents(BELUGA_ROOT . '/database/admin_assets_migration.sql');
  if ($sql === false) throw new RuntimeException('Cannot read migration file');

  foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    $db->q($statement);
  }

  $db->q("INSERT IGNORE INTO permissions (code, description) VALUES
    ('media.manage','จัดการรูปภาพและไฟล์สื่อเว็บไซต์'),
    ('payments.configure','จัดการบัญชีรับเงินและ QR PromptPay')");

  foreach (['founder', 'admin'] as $roleCode) {
    $db->q(
      "INSERT IGNORE INTO role_permissions (role_id, permission_id)
       SELECT r.id, p.id FROM roles r JOIN permissions p
       ON p.code IN ('media.manage','payments.configure')
       WHERE r.code=?",
      [$roleCode]
    );
  }

  foreach (['finance', 'payadmin'] as $roleCode) {
    $db->q(
      "INSERT IGNORE INTO role_permissions (role_id, permission_id)
       SELECT r.id, p.id FROM roles r JOIN permissions p
       ON p.code='payments.configure'
       WHERE r.code=?",
      [$roleCode]
    );
  }

  echo "Admin assets migration completed successfully.\n";
} catch (Throwable $e) {
  echo "ERROR: " . $e->getMessage() . "\n";
  exit(1);
}
