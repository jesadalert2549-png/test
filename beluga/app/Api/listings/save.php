<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit, Security};

RBAC::guardUser();

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$categoryId = (int)($payload['category_id'] ?? 0);
$title = mb_substr(trim((string)($payload['title'] ?? '')), 0, 200);
$description = trim((string)($payload['description'] ?? ''));
$price = (float)($payload['price'] ?? 0);
$province = trim((string)($payload['province'] ?? ''));
$attrs = (array)($payload['attrs'] ?? []);

if ($title === '' || !$categoryId || $description === '') {
  Response::fail('กรุณากรอกหัวข้อ หมวดหมู่ และรายละเอียดให้ครบ', 422);
}
if ($price < 0) Response::fail('ราคาไม่ถูกต้อง', 422);

$db = Database::i();
$cat = $db->one("SELECT * FROM categories WHERE id=? AND is_enabled=1", [$categoryId]);
if (!$cat) Response::fail('หมวดหมู่นี้ยังไม่เปิดให้ลงประกาศ', 422);

// User must hold an active package with remaining listing quota
$pkg = $db->one(
  "SELECT up.id, up.package_id, p.max_listings, p.max_images_per_listing
   FROM user_packages up JOIN packages p ON p.id=up.package_id
   WHERE up.user_id=? AND up.status='active' AND up.expires_at>NOW()
   ORDER BY up.expires_at DESC LIMIT 1", [Beluga\Core\Auth::id()]);

$status = 'pending';   // always moderated before going live
if ($id > 0) {
  $own = $db->one("SELECT * FROM listings WHERE id=? AND user_id=?", [$id, Beluga\Core\Auth::id()]);
  if (!$own) Response::fail('ไม่พบประกาศของคุณ', 404);
  $db->q("UPDATE listings SET category_id=?, title=?, description=?, price=?, province=?, attrs_json=?, status=? WHERE id=?",
    [$categoryId, $title, $description, $price, $province,
     json_encode($attrs, JSON_UNESCAPED_UNICODE), $status, $id]);
  Audit::log('listings.update', 'listings', $id, ['title' => $title]);
  Response::ok(['id' => $id, 'status' => $status]);
} else {
  if (!$pkg) Response::fail('ต้องซื้อแพ็กเกจก่อนลงประกาศ', 402);
  if ((int)$pkg['max_listings'] <= (int)$db->val(
      "SELECT COUNT(*) FROM listings
       WHERE user_id=? AND package_id=? AND status IN ('pending','active')", [Beluga\Core\Auth::id(), $pkg['package_id']])) {
    Response::fail('แพ็กเกจของคุณใช้โควตาลงประกาศครบแล้ว', 402);
  }
  $newId = $db->insert(
    "INSERT INTO listings (user_id, category_id, title, description, price, province, attrs_json, status, package_id)
     VALUES (?,?,?,?,?,?,?,?,?)",
    [Beluga\Core\Auth::id(), $categoryId, $title, $description, $price, $province,
     json_encode($attrs, JSON_UNESCAPED_UNICODE), $status, $pkg['package_id']]);
  Audit::log('listings.create', 'listings', $newId, ['title' => $title, 'category' => $categoryId]);
  Response::ok(['id' => $newId, 'status' => $status]);
}
