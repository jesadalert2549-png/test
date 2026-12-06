<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('categories.attributes');
$payload = Request::jsonBody();
$action = (string)($payload['action'] ?? 'save');
$id = filter_var($payload['id'] ?? 0, FILTER_VALIDATE_INT);
$categoryId = filter_var($payload['category_id'] ?? 0, FILTER_VALIDATE_INT);
$db = Database::i();

if ($action === 'delete') {
  if (!$id) Response::fail('ต้องระบุฟิลด์ที่ต้องการลบ', 422);
  $attribute = $db->one('SELECT id, category_id, attr_key, attr_label FROM category_attributes WHERE id=?', [$id]);
  if (!$attribute) Response::fail('ไม่พบฟิลด์นี้', 404);
  $db->transaction(function () use ($db, $attribute): void {
    $db->q('DELETE FROM category_attributes WHERE id=?', [$attribute['id']]);
    Audit::log('categories.attribute.delete', 'category_attributes', (int)$attribute['id'], [
      'category_id' => (int)$attribute['category_id'],
      'attr_key' => $attribute['attr_key'],
    ]);
  });
  Response::ok(['id' => (int)$id, 'deleted' => true]);
}

$key = strtolower(trim((string)($payload['attr_key'] ?? '')));
$label = trim((string)($payload['attr_label'] ?? ''));
$type = (string)($payload['attr_type'] ?? 'text');
$validTypes = ['text', 'number', 'select', 'multiselect', 'boolean', 'range'];
$options = $payload['options'] ?? [];
$required = !empty($payload['is_required']) ? 1 : 0;
$filterable = !empty($payload['is_filterable']) ? 1 : 0;
$comparable = !empty($payload['is_comparable']) ? 1 : 0;
$sortOrder = filter_var($payload['sort_order'] ?? 0, FILTER_VALIDATE_INT);

if (!$categoryId || !$db->val('SELECT id FROM categories WHERE id=?', [$categoryId])) {
  Response::fail('ไม่พบหมวดหมู่', 404);
}
if (!preg_match('/^[a-z][a-z0-9_]{0,79}$/', $key)) {
  Response::fail('รหัสฟิลด์ต้องขึ้นต้นด้วย a-z และใช้ได้เฉพาะ a-z, 0-9, _', 422);
}
if ($label === '' || mb_strlen($label) > 100) Response::fail('กรุณาระบุชื่อฟิลด์ไม่เกิน 100 ตัวอักษร', 422);
if (!in_array($type, $validTypes, true)) Response::fail('ชนิดฟิลด์ไม่รองรับ', 422);
if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 65535) Response::fail('ลำดับการแสดงผลไม่ถูกต้อง', 422);

if (!is_array($options)) Response::fail('ตัวเลือกต้องเป็นรายการข้อความ', 422);
$options = array_values(array_unique(array_filter(array_map(
  static fn($value): string => is_scalar($value) ? trim((string)$value) : '',
  $options
), static fn(string $value): bool => $value !== '')));
if (count($options) > 100 || array_filter($options, static fn(string $v): bool => mb_strlen($v) > 120)) {
  Response::fail('ตัวเลือกต้องไม่เกิน 100 ค่า และแต่ละค่าไม่เกิน 120 ตัวอักษร', 422);
}
if (in_array($type, ['select', 'multiselect'], true) && !$options) {
  Response::fail('ฟิลด์แบบเลือกต้องมีตัวเลือกอย่างน้อยหนึ่งค่า', 422);
}
$optionsJson = in_array($type, ['select', 'multiselect'], true)
  ? json_encode($options, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
  : null;

$duplicate = $db->one(
  'SELECT id FROM category_attributes WHERE category_id=? AND attr_key=? AND id<>?',
  [$categoryId, $key, $id ?: 0]
);
if ($duplicate) Response::fail('รหัสฟิลด์นี้มีอยู่ในหมวดหมู่แล้ว', 409);

if ($id) {
  $old = $db->one('SELECT * FROM category_attributes WHERE id=?', [$id]);
  if (!$old || (int)$old['category_id'] !== (int)$categoryId) Response::fail('ไม่พบฟิลด์ในหมวดหมู่นี้', 404);
  $db->transaction(function () use ($db, $id, $key, $label, $type, $optionsJson, $required, $filterable, $comparable, $sortOrder): void {
    $db->q(
      'UPDATE category_attributes
       SET attr_key=?, attr_label=?, attr_type=?, options_json=?, is_required=?, is_filterable=?, is_comparable=?, sort_order=?
       WHERE id=?',
      [$key, $label, $type, $optionsJson, $required, $filterable, $comparable, $sortOrder, $id]
    );
    Audit::log('categories.attribute.update', 'category_attributes', (int)$id, [
      'attr_key' => $key, 'attr_type' => $type, 'is_filterable' => $filterable,
      'is_comparable' => $comparable, 'is_required' => $required,
    ]);
  });
} else {
  $id = $db->transaction(function () use ($db, $categoryId, $key, $label, $type, $optionsJson, $required, $filterable, $comparable, $sortOrder): int {
    $newId = $db->insert(
      'INSERT INTO category_attributes
       (category_id, attr_key, attr_label, attr_type, options_json, is_required, is_filterable, is_comparable, sort_order)
       VALUES (?,?,?,?,?,?,?,?,?)',
      [$categoryId, $key, $label, $type, $optionsJson, $required, $filterable, $comparable, $sortOrder]
    );
    Audit::log('categories.attribute.create', 'category_attributes', $newId, [
      'category_id' => $categoryId, 'attr_key' => $key, 'attr_type' => $type,
      'is_filterable' => $filterable, 'is_comparable' => $comparable, 'is_required' => $required,
    ]);
    return $newId;
  });
}

Response::ok(['id' => (int)$id, 'message' => 'บันทึกฟิลด์แล้ว']);
