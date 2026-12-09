<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Audit, Database, Request, Response, RBAC};

RBAC::guardStaff();
$db = Database::i();

if (Request::method() !== 'POST') {
  Response::fail('Method not allowed', 405);
}

$payload = Request::jsonBody();

$mode = trim((string)($payload['mode'] ?? 'simulated'));
if (!in_array($mode, ['simulated', 'hybrid', 'realtime'], true)) {
  $mode = 'simulated';
}

$enabled = !empty($payload['enabled']) ? '1' : '0';
$baseCount = max(10, (int)($payload['base_count'] ?? 1450));
$fluctuation = max(1, (int)($payload['fluctuation'] ?? 18));
$multiplier = max(1.0, min(50.0, (float)($payload['multiplier'] ?? 3.5)));

$updates = [
  'traffic_counter_enabled' => (string)$enabled,
  'traffic_counter_mode' => $mode,
  'traffic_base_count' => (string)$baseCount,
  'traffic_fluctuation_range' => (string)$fluctuation,
  'traffic_multiplier' => (string)$multiplier,
];

foreach ($updates as $key => $val) {
  $existing = $db->val("SELECT id FROM settings WHERE group_name='site' AND key_name=?", [$key]);
  if ($existing) {
    $db->q("UPDATE settings SET value_text=?, updated_by=?, updated_at=NOW() WHERE id=?", [$val, Auth::id(), $existing]);
  } else {
    $db->insert("INSERT INTO settings (group_name, key_name, value_text, is_secret, updated_by, updated_at) VALUES ('site', ?, ?, 0, ?, NOW())", [$key, $val, Auth::id()]);
  }
}

Audit::log('traffic_settings.updated', 'settings', 0, [
  'mode' => $mode,
  'base_count' => $baseCount,
  'multiplier' => $multiplier,
  'enabled' => $enabled
]);

Response::ok([
  'message' => 'บันทึกการตั้งค่าระบบผู้เข้าชมสดเรียบร้อยแล้ว',
  'mode' => $mode,
  'base_count' => $baseCount,
  'fluctuation' => $fluctuation,
  'multiplier' => $multiplier,
  'enabled' => $enabled === '1'
]);
