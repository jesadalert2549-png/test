<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database};

$rawIds = explode(',', Request::str('ids'));
$ids = [];
foreach ($rawIds as $rawId) {
  $id = filter_var($rawId, FILTER_VALIDATE_INT);
  if ($id && $id > 0) $ids[] = (int)$id;
}
$ids = array_values(array_unique($ids));
if (!$ids || count($ids) > 5) Response::fail('เลือกประกาศเพื่อเปรียบเทียบ 1 ถึง 5 รายการ', 422);

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$db = Database::i();
$rows = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, l.category_id,
          c.code AS category_code, c.name_th AS category_name,
          u.first_name, u.last_name, v.user_id AS verified_seller_id,
          li.image_url, li.thumb_url, li.file_path
   FROM listings l
   JOIN categories c ON c.id=l.category_id
   JOIN users u ON u.id=l.user_id
   LEFT JOIN (SELECT user_id, MAX(reviewed_at) AS reviewed_at FROM user_verifications
              WHERE status='approved' GROUP BY user_id) v ON v.user_id=l.user_id
   LEFT JOIN listing_images li ON li.listing_id=l.id AND li.is_cover=1
   WHERE l.status='active' AND l.id IN ({$placeholders})
   ORDER BY FIELD(l.id, " . implode(',', $ids) . ')',
  $ids
);
$schema = [];
if ($rows) {
  $categoryIds = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['category_id'], $rows)));
  $categoryPlaceholders = implode(',', array_fill(0, count($categoryIds), '?'));
  foreach ($db->all(
    "SELECT category_id, attr_key, attr_label FROM category_attributes
     WHERE is_comparable=1 AND category_id IN ({$categoryPlaceholders}) ORDER BY sort_order, id",
    $categoryIds
  ) as $attribute) {
    $schema[(int)$attribute['category_id']][] = $attribute;
  }
}
foreach ($rows as &$row) {
  $row['attrs'] = json_decode((string)$row['attrs_json'], true) ?: [];
  unset($row['attrs_json']);
  $row['specifications'] = $schema[(int)$row['category_id']] ?? [];
}
unset($row);

Response::ok(['listings' => $rows]);
