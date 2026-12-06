<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('settings.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$isEnabled = !empty($payload['is_enabled']) ? 1 : 0;

if (!$id) {
  Response::fail('ต้องระบุหมวดหมู่', 422);
}

$db = Database::i();
$cat = $db->one("SELECT * FROM categories WHERE id=?", [$id]);
if (!$cat) {
  Response::fail('ไม่พบหมวดหมู่นี้', 404);
}

$db->q("UPDATE categories SET is_enabled=? WHERE id=?", [$isEnabled, $id]);

Audit::log('categories.toggle', 'categories', $id, [
  'code' => $cat['code'],
  'is_enabled' => $isEnabled
]);

Response::ok([
  'id' => $id,
  'is_enabled' => $isEnabled,
  'message' => 'อัปเดตสถานะหมวดหมู่สำเร็จ'
]);
