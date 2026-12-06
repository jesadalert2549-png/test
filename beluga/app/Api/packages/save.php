<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('packages.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$nameTh = trim((string)($payload['name_th'] ?? ''));
$nameEn = trim((string)($payload['name_en'] ?? '')) ?: $nameTh;
$price = (float)($payload['price'] ?? 0);
$durationDays = max(1, (int)($payload['duration_days'] ?? 30));
$maxListings = max(1, (int)($payload['max_listings'] ?? 1));
$maxImages = max(1, min(30, (int)($payload['max_images_per_listing'] ?? 5)));
$features = (array)($payload['features'] ?? []);
$isActive = !empty($payload['is_active']);
$highlightColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($payload['highlight_color'] ?? '')) ? $payload['highlight_color'] : '';
$db = Database::i();
$featuresJson = null;

if ($id > 0) {
  $old = $db->one("SELECT * FROM packages WHERE id=?", [$id]);
  if (!$old) Response::fail('ไม่พบแพ็กเกจ', 404);
  if ($nameTh === '') $nameTh = $old['name_th'];
  if ($nameEn === '') $nameEn = $old['name_en'];
  if (!isset($payload['price'])) $price = (float)$old['price'];
  if (!isset($payload['duration_days'])) $durationDays = (int)$old['duration_days'];
  if (!isset($payload['max_listings'])) $maxListings = (int)$old['max_listings'];
  if (!isset($payload['features'])) $featuresJson = (string)$old['features_json'];
} elseif ($nameTh === '') {
  Response::fail('กรุณาตั้งชื่อแพ็กเกจ (ไทย)', 422);
}
if ($price < 0) Response::fail('ราคาไม่ถูกต้อง', 422);

$featuresJson = $featuresJson ?? json_encode(array_values(array_filter(array_map('trim', $features))), JSON_UNESCAPED_UNICODE);
$uid = Beluga\Core\Auth::id();

if ($id > 0) {
  $db->q("UPDATE packages SET name_th=?, name_en=?, price=?, duration_days=?, max_listings=?, max_images_per_listing=?, features_json=?, is_active=?, highlight_color=?, updated_by=? WHERE id=?",
    [$nameTh, $nameEn, $price, $durationDays, $maxListings, $maxImages, $featuresJson, $isActive ? 1 : 0, $highlightColor, $uid, $id]);
  Audit::log('packages.update', 'packages', $id, ['name' => $nameTh, 'active' => $isActive]);
  Response::ok(['id' => $id]);
} else {
  $newId = $db->insert(
    "INSERT INTO packages (name_th, name_en, price, duration_days, max_listings, max_images_per_listing, features_json, is_active, highlight_color, created_by)
     VALUES (?,?,?,?,?,?,?,?,?,?)",
    [$nameTh, $nameEn, $price, $durationDays, $maxListings, $maxImages, $featuresJson, $isActive ? 1 : 0, $highlightColor, $uid]);
  Audit::log('packages.create', 'packages', $newId, ['name' => $nameTh]);
  Response::ok(['id' => $newId]);
}
