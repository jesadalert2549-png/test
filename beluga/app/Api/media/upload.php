<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, MediaService, Auth};

RBAC::guardUser();

$action = Request::str('action', 'images'); // images | video | parse_video
$db = Database::i();
$userId = Auth::id();

// Verify user package limits
$pkg = $db->one(
  "SELECT up.id, up.package_id, p.max_images_per_listing, p.allow_video, p.name_th as package_name
   FROM user_packages up JOIN packages p ON p.id=up.package_id
   WHERE up.user_id=? AND up.status='active' AND up.expires_at>NOW()
   ORDER BY up.expires_at DESC LIMIT 1", [$userId]);

if (!$pkg) {
  Response::fail('ต้องมีแพ็กเกจที่ยังไม่หมดอายุจึงจะสามารถอัปโหลดสื่อได้', 402);
}

$maxImages = (int)($pkg['max_images_per_listing'] ?? 5);
$allowVideo = (bool)($pkg['allow_video'] ?? 0);

if ($action === 'parse_video') {
  if (!$allowVideo) {
    Response::fail('แพ็กเกจปัจจุบันของคุณไม่อนุญาตให้ใส่วิดีโอ', 403);
  }
  $body = Request::jsonBody();
  $url = trim((string)($body['url'] ?? ''));
  if ($url === '') {
    Response::fail('กรุณาระบุ URL วิดีโอ', 422);
  }
  try {
    $parsed = MediaService::parseVideoUrl($url);
    Response::ok($parsed);
  } catch (\Throwable $e) {
    Response::fail($e->getMessage(), 422);
  }
}

if ($action === 'video') {
  if (!$allowVideo) {
    Response::fail('แพ็กเกจปัจจุบันของคุณไม่อนุญาตให้อัปโหลดวิดีโอ', 403);
  }
  if (empty($_FILES['video'])) {
    Response::fail('ไม่พบไฟล์วิดีโอที่อัปโหลด', 400);
  }
  try {
    $result = MediaService::processVideoUpload($_FILES['video']);
    Response::ok($result);
  } catch (\Throwable $e) {
    Response::fail($e->getMessage(), 422);
  }
}

// Default: upload images
if (empty($_FILES['images']) && empty($_FILES['image'])) {
  Response::fail('ไม่พบไฟล์รูปภาพที่อัปโหลด', 400);
}

$files = [];
if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
  $c = count($_FILES['images']['name']);
  for ($i = 0; $i < $c; $i++) {
    if ($_FILES['images']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
    $files[] = [
      'name' => $_FILES['images']['name'][$i],
      'type' => $_FILES['images']['type'][$i],
      'tmp_name' => $_FILES['images']['tmp_name'][$i],
      'error' => $_FILES['images']['error'][$i],
      'size' => $_FILES['images']['size'][$i],
    ];
  }
} elseif (!empty($_FILES['image'])) {
  $files[] = $_FILES['image'];
}

if (count($files) === 0) {
  Response::fail('ไม่พบไฟล์รูปภาพที่ถูกต้อง', 400);
}

if (count($files) > $maxImages) {
  Response::fail("แพ็กเกจของคุณอนุญาตให้อัปโหลดรูปภาพได้สูงสุด {$maxImages} รูปต่อประกาศ", 422);
}

$uploaded = [];
$errors = [];

foreach ($files as $idx => $f) {
  try {
    $res = MediaService::processImageUpload($f);
    $res['original_name'] = $f['name'];
    $uploaded[] = $res;
  } catch (\Throwable $e) {
    $errors[] = "ไฟล์ '{$f['name']}': " . $e->getMessage();
  }
}

if (count($uploaded) === 0 && count($errors) > 0) {
  Response::fail(implode(', ', $errors), 422);
}

Response::ok([
  'images' => $uploaded,
  'errors' => $errors,
  'max_allowed' => $maxImages,
]);
