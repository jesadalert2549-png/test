<?php
declare(strict_types=1);
use Beluga\Core\{Response, RBAC, Database, Audit};

RBAC::guard('system.status');
// Read-only consistency probe: count rows in core tables (simulates a backup-read test)
$db = Database::i();
$rows = 0;
foreach (['users', 'listings', 'payments', 'audit_logs'] as $t) {
  $rows += (int)$db->val("SELECT COUNT(*) FROM `$t`");
}
Audit::log('system.backup_test', 'system', null, ['rows_checked' => $rows]);
Response::ok(['rows' => $rows]);
