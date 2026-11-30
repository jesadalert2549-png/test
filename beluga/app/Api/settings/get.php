<?php
declare(strict_types=1);
use Beluga\Core\{Response, RBAC, Database};

RBAC::guard('settings.view');
// is_secret=1 rows are NEVER sent to the client
$rows = Database::i()->all(
  "SELECT group_name, key_name, value_text, updated_at FROM settings WHERE is_secret=0 ORDER BY group_name, key_name");
Response::ok(['settings' => $rows]);
