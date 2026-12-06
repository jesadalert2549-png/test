<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit, Security};

RBAC::guard('settings.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$code = strtolower(trim((string)($payload['code'] ?? '')));
$nameTh = trim((string)($payload['name_th'] ?? ''));
$nameEn = trim((string)($payload['name_en'] ?? ''));
$icon = trim((string)($payload['icon'] ?? '📁'));
$sortOrder = (int)($payload['sort_order'] ?? 0);
$isEnabled = !empty($payload['is_enabled']) ? 1 : 0;
$subcategories = is_array($payload['subcategories'] ?? null) ? $payload['subcategories'] : [];

if ($nameTh === '') {
  Response::fail('กรุณาระบุชื่อหมวดหมู่ภาษาไทย', 422);
}

if ($code === '' || !preg_match('/^[a-z0-9_]{2,50}$/', $code)) {
  Response::fail('รหัสหมวดหมู่ต้องเป็นภาษาอังกฤษตัวพิมพ์เล็ก ตัวเลข หรือขีดล่าง (_) ความยาว 2-50 ตัวอักษร', 422);
}

$db = Database::i();

if ($id > 0) {
  // Update existing
  $existing = $db->one("SELECT * FROM categories WHERE id=?", [$id]);
  if (!$existing) {
    Response::fail('ไม่พบหมวดหมู่นี้ในระบบ', 404);
  }

  // Check code uniqueness with other categories
  $dup = $db->one("SELECT id FROM categories WHERE code=? AND id<>?", [$code, $id]);
  if ($dup) {
    Response::fail('รหัสหมวดหมู่นี้ซ้ำกับหมวดอื่นแล้ว', 422);
  }

  $db->q(
    "UPDATE categories SET code=?, name_th=?, name_en=?, icon=?, sort_order=?, is_enabled=? WHERE id=?",
    [$code, $nameTh, $nameEn, $icon, $sortOrder, $isEnabled, $id]
  );
  $catId = $id;

  Audit::log('categories.update', 'categories', $id, [
    'code' => $code,
    'name_th' => $nameTh,
    'is_enabled' => $isEnabled
  ]);
} else {
  // Insert new
  $dup = $db->one("SELECT id FROM categories WHERE code=?", [$code]);
  if ($dup) {
    Response::fail('รหัสหมวดหมู่นี้มีอยู่ในระบบแล้ว', 422);
  }

  $catId = (int)$db->insert(
    "INSERT INTO categories (code, name_th, name_en, icon, sort_order, is_enabled) VALUES (?, ?, ?, ?, ?, ?)",
    [$code, $nameTh, $nameEn, $icon, $sortOrder, $isEnabled]
  );

  Audit::log('categories.create', 'categories', $catId, [
    'code' => $code,
    'name_th' => $nameTh,
    'is_enabled' => $isEnabled
  ]);
}

// Update subcategories attribute if provided
if (!empty($subcategories)) {
  $cleanSubs = array_values(array_filter(array_map('trim', $subcategories)));
  if (!empty($cleanSubs)) {
    $subcatAttr = $db->one("SELECT * FROM category_attributes WHERE category_id=? AND attr_key='subcategory'", [$catId]);
    $optionsJson = json_encode($cleanSubs, JSON_UNESCAPED_UNICODE);
    if ($subcatAttr) {
      $db->q(
        "UPDATE category_attributes SET options_json=?, is_filterable=1, is_comparable=1 WHERE id=?",
        [$optionsJson, $subcatAttr['id']]
      );
    } else {
      $db->insert(
        "INSERT INTO category_attributes (category_id, attr_key, attr_label, attr_type, options_json, is_required, is_filterable, is_comparable, sort_order)
         VALUES (?, 'subcategory', 'หมวดย่อย', 'select', ?, 1, 1, 1, 1)",
        [$catId, $optionsJson]
      );
    }
  }
}

Response::ok([
  'id' => $catId,
  'code' => $code,
  'name_th' => $nameTh,
  'name_en' => $nameEn,
  'icon' => $icon,
  'sort_order' => $sortOrder,
  'is_enabled' => $isEnabled,
  'message' => 'บันทึกข้อมูลหมวดหมู่เรียบร้อยแล้ว'
]);
