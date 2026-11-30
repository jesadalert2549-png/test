<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('settings.edit');

$group = Request::str('group', 'site');
$allowedGroups = ['site', 'contact', 'social', 'system'];
if (!in_array($group, $allowedGroups, true)) Response::fail('กลุ่มการตั้งค่าไม่ถูกต้อง');

$payload = Request::jsonBody();
$values = $payload['values'] ?? [];
if (!is_array($values) || $values === []) Response::fail('ไม่มีข้อมูลให้บันทึก', 422);

$db = Database::i();
$saved = 0;
$db->transaction(function () use ($db, $group, $values, &$saved) {
  foreach ($values as $key => $value) {
    if ($key === 'maintenance_enabled') {
      $en = $value === '1' || $value === 1 || $value === true ? 1 : 0;
      $db->q("UPDATE maintenance_state SET enabled=?, updated_by=? WHERE id=1", [$en, Beluga\Core\Auth::id()]);
      $saved++;
      continue;
    }
    $key = preg_replace('/[^a-z0-9_]/', '', (string)$key);
    if ($key === '') continue;
    $db->q(
      "INSERT INTO settings (group_name, key_name, value_text, updated_by)
       VALUES (?,?,?,?)
       ON DUPLICATE KEY UPDATE value_text=VALUES(value_text), updated_by=VALUES(updated_by)",
      [$group, $key, (string)$value, Beluga\Core\Auth::id()]
    );
    $saved++;
  }
});

Audit::log('settings.update', 'settings', null, ['group' => $group, 'keys' => array_keys($values)]);
Response::ok(['saved' => $saved]);
