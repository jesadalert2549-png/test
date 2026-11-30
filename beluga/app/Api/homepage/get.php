<?php
declare(strict_types=1);
use Beluga\Core\{Response, RBAC, Database};

RBAC::guard('homepage.view');
$sections = Database::i()->all("SELECT * FROM homepage_sections ORDER BY sort_order ASC");
foreach ($sections as &$s) {
  $s['config'] = json_decode((string)$s['config_json'], true) ?: [];
  unset($s['config_json']);
}
Response::ok(['sections' => $sections]);
