<?php
declare(strict_types=1);
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

$db = Database::i();
$expectedColumns = [
  'category_attributes' => ['is_filterable', 'attr_type'],
  'listings' => ['boosted_at', 'boost_count'],
  'omnichannel_messages' => ['external_event_id', 'external_reference'],
  'user_verifications' => ['identifier_hash', 'identifier_masked', 'status'],
];
foreach ($expectedColumns as $table => $columns) {
  $actual = array_column($db->all("SHOW COLUMNS FROM `{$table}`"), 'Field');
  foreach ($columns as $column) {
    if (!in_array($column, $actual, true)) throw new RuntimeException("Missing {$table}.{$column}");
  }
}
$rangeType = $db->one("SHOW COLUMNS FROM category_attributes LIKE 'attr_type'");
if (!$rangeType || strpos((string)$rangeType['Type'], "'range'") === false) {
  throw new RuntimeException('Range attribute type is not enabled');
}
$permissionCount = (int)$db->val(
  "SELECT COUNT(*) FROM role_permissions rp
   JOIN roles r ON r.id=rp.role_id
   JOIN permissions p ON p.id=rp.permission_id
   WHERE r.code='admin' AND p.code IN ('categories.attributes','verifications.review','inbox.view')"
);
if ($permissionCount !== 3) throw new RuntimeException('Required RBAC grants are missing for admin role');
$supportInboxPermission = (int)$db->val(
  "SELECT COUNT(*) FROM role_permissions rp
   JOIN roles r ON r.id=rp.role_id
   JOIN permissions p ON p.id=rp.permission_id
   WHERE r.code='support' AND p.code='inbox.view'"
);
if ($supportInboxPermission !== 1) throw new RuntimeException('Support role must be granted inbox access');
echo "Marketplace schema, range type and admin RBAC checks passed." . PHP_EOL;
