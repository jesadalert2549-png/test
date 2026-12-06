<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database};

RBAC::guard('categories.attributes');
$categoryId = Request::int('category_id');
if ($categoryId < 1) Response::fail('ต้องเลือกหมวดหมู่', 422);

$db = Database::i();
$category = $db->one('SELECT id FROM categories WHERE id=?', [$categoryId]);
if (!$category) Response::fail('ไม่พบหมวดหมู่', 404);

Response::ok([
  'attributes' => $db->all(
    'SELECT id, category_id, attr_key, attr_label, attr_type, options_json, is_required, is_filterable, is_comparable, sort_order
     FROM category_attributes WHERE category_id=? ORDER BY sort_order, id',
    [$categoryId]
  ),
]);
