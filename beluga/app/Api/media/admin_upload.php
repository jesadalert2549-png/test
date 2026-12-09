<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, MediaService, Auth, Audit};

RBAC::guard('media.manage');

$assetKey = preg_replace('/[^a-z0-9_-]/', '', strtolower(Request::str('asset_key')));
if ($assetKey === '' || strlen($assetKey) > 80) {
  Response::fail('ต้องระบุรหัสสื่อที่ถูกต้อง', 422);
}

$allowedKeys = [
  'site_logo',
  'site_favicon',
  'homepage_hero',
  'homepage_banner',
  'seller_banner',
  'category_estates',
  'category_motors',
  'category_tech',
  'category_fashion',
  'category_home_living',
  'category_beauty_health',
  'category_food_beverage',
  'category_mom_baby',
  'category_sports_travel',
  'category_everything',
  'payment_qr_primary',
];
$isQrKey = str_starts_with($assetKey, 'payment_qr_');
$isCatKey = str_starts_with($assetKey, 'category_');
if (!in_array($assetKey, $allowedKeys, true) && !$isQrKey && !$isCatKey) {
  Response::fail('รหัสสื่อนี้ไม่ได้รับอนุญาต', 422);
}

$file = $_FILES['file'] ?? null;
if (!$file) Response::fail('ไม่พบไฟล์ที่อัปโหลด', 400);

try {
  // Support both image and short loop video upload
  $finfo = new \finfo(FILEINFO_MIME_TYPE);
  $uploadedMime = $finfo->file($file['tmp_name'] ?? '');
  
  if (array_key_exists($uploadedMime, MediaService::ALLOWED_VIDEO_MIMES)) {
    $result = MediaService::processVideoUpload($file);
    $result['thumb_url'] = ''; // Videos may not have thumb or use poster
  } else {
    $result = MediaService::processImageUpload($file);
  }
  $altText = Request::str('alt_text');

  $db = Database::i();
  $db->q(
    "INSERT INTO site_assets
      (asset_key, file_path, thumb_path, alt_text, mime_type, file_size, is_active, updated_by)
     VALUES (?,?,?,?,?,?,1,?)
     ON DUPLICATE KEY UPDATE
      file_path=VALUES(file_path),
      thumb_path=VALUES(thumb_path),
      alt_text=VALUES(alt_text),
      mime_type=VALUES(mime_type),
      file_size=VALUES(file_size),
      is_active=1,
      updated_by=VALUES(updated_by)",
    [$assetKey, $result['url'], $result['thumb_url'], $altText, $result['mime'], (int)$result['size'], Auth::id()]
  );

  $assetId = (int)$db->val("SELECT id FROM site_assets WHERE asset_key=?", [$assetKey]);
  Audit::log('media.asset.upload', 'site_assets', $assetId, [
    'asset_key' => $assetKey,
    'file_path' => $result['url'],
  ]);

  Response::ok([
    'asset_key' => $assetKey,
    'url' => $result['url'],
    'thumb_url' => $result['thumb_url'],
  ]);
} catch (Throwable $e) {
  Response::fail($e->getMessage(), 422);
}
