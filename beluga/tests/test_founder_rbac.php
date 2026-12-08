<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/bootstrap.php';
use Beluga\Core\{Auth, RBAC, Database};

$db = Database::i();
$founder = $db->one("SELECT * FROM users WHERE email='founder@beluga.com'");
print_r($founder);

$role = $db->one("SELECT * FROM roles WHERE id=?", [$founder['role_id']]);
print_r($role);

$perms = $db->all(
  "SELECT p.code FROM role_permissions rp
   JOIN permissions p ON p.id = rp.permission_id
   WHERE rp.role_id = ?",
  [$founder['role_id']]
);
echo "Founder permissions count: " . count($perms) . "\n";
print_r(array_column($perms, 'code'));

// Now simulate Auth::login
$res = Auth::login('founder@beluga.com', 'Founder@2026');
echo "Login result:\n";
print_r($res);

echo "RBAC::can('issues.view') for founder: " . (RBAC::can('issues.view') ? 'YES' : 'NO') . "\n";
