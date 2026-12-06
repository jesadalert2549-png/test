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
$ownerName = mb_substr(trim((string)($payload['owner_name'] ?? '')), 0, 150);
$ownerContact = mb_substr(trim((string)($payload['owner_contact'] ?? '')), 0, 255);
$attrs = (array)($payload['attrs'] ?? []);
$imagesProvided = array_key_exists('images', $payload);
$images = (array)($payload['images'] ?? []);
$videoUrl = trim((string)($payload['video_url'] ?? ''));
$videoType = trim((string)($payload['video_type'] ?? ''));
$videoEmbedUrl = trim((string)($payload['video_embed_url'] ?? ''));

if ($title === '' || !$categoryId || $description === '') {
  Response::fail('กรุณากรอกหัวข้อ หมวดหมู่ และรายละเอียดให้ครบ', 422);
}
if ($price < 0) Response::fail('ราคาไม่ถูกต้อง', 422);

$db = Database::i();
$cat = $db->one("SELECT * FROM categories WHERE id=? AND is_enabled=1", [$categoryId]);
if (!$cat) Response::fail('หมวดหมู่นี้ยังไม่เปิดให้ลงประกาศ', 422);

$attributeSchema = $db->all('SELECT attr_key, attr_label, attr_type, options_json, is_required FROM category_attributes WHERE category_id=?', [$categoryId]);
$knownAttributeKeys = array_column($attributeSchema, 'attr_key');
foreach (array_keys($attrs) as $key) {
  if (!is_string($key) || !in_array($key, $knownAttributeKeys, true)) {
    Response::fail('พบข้อมูลสเปกที่ไม่ได้กำหนดในหมวดหมู่นี้', 422);
  }
}
$validatedAttrs = [];
foreach ($attributeSchema as $attribute) {
  $key = (string)$attribute['attr_key'];
  $value = $attrs[$key] ?? null;
  $options = json_decode((string)$attribute['options_json'], true) ?: [];
  if ($value === null || $value === '' || $value === []) {
    if ((int)$attribute['is_required'] === 1) {
      Response::fail('กรุณากรอก' . $attribute['attr_label'], 422);
    }
    continue;
  }
  if ($attribute['attr_type'] === 'multiselect') {
    if (!is_array($value)) Response::fail('ข้อมูล' . $attribute['attr_label'] . 'ไม่ถูกต้อง', 422);
    $selected = array_values(array_unique(array_filter(array_map(
      static fn($item): string => is_scalar($item) ? trim((string)$item) : '',
      $value
    ), static fn(string $item): bool => $item !== '')));
    if (array_diff($selected, $options)) Response::fail('มีตัวเลือก' . $attribute['attr_label'] . 'ที่ไม่ถูกต้อง', 422);
    $validatedAttrs[$key] = $selected;
    continue;
  }
  if (!is_scalar($value)) Response::fail('ข้อมูล' . $attribute['attr_label'] . 'ไม่ถูกต้อง', 422);
  $value = trim((string)$value);
  if ($attribute['attr_type'] === 'boolean') {
    if (!in_array($value, ['0', '1'], true)) Response::fail('ข้อมูล' . $attribute['attr_label'] . 'ไม่ถูกต้อง', 422);
  } elseif (in_array($attribute['attr_type'], ['number', 'range'], true)) {
    if (!is_numeric($value) || !is_finite((float)$value)) Response::fail('กรุณาระบุ' . $attribute['attr_label'] . 'เป็นตัวเลข', 422);
    $value = (string)(0 + $value);
  } elseif ($attribute['attr_type'] === 'select') {
    if (!empty($options) && !in_array($value, $options, true)) {
      Response::fail('กรุณาเลือก' . $attribute['attr_label'] . 'จากรายการ', 422);
    }
  }
  if (mb_strlen($value) > 2000) Response::fail('ข้อมูล' . $attribute['attr_label'] . 'ยาวเกินกำหนด', 422);
  $validatedAttrs[$key] = $value;
}
$attrs = $validatedAttrs;

$uid = Beluga\Core\Auth::id();
$isStaff = Beluga\Core\Auth::isStaff();

// Check if user is assigned category admin for this category
$isCategoryAdmin = false;
if ($isStaff) {
  $isCategoryAdmin = true; // Founder or staff has full bypass
} else {
  $hasCatRole = (bool)$db->val(
    "SELECT 1 FROM staff_categories WHERE user_id=? AND category_id=? AND can_manage_listings=1",
    [$uid, $categoryId]
  );
  if ($hasCatRole) $isCategoryAdmin = true;
}

// User must hold an active package with remaining listing quota, UNLESS admin/staff/category admin
$pkg = null;
if ($isCategoryAdmin) {
  $maxImages = 30;
  $allowVideo = true;
} else {
  $pkg = $db->one(
    "SELECT up.id, up.package_id, p.max_listings, p.max_images_per_listing, p.allow_video
     FROM user_packages up JOIN packages p ON p.id=up.package_id
     WHERE up.user_id=? AND up.status='active' AND up.expires_at>NOW()
     ORDER BY up.expires_at DESC LIMIT 1", [$uid]);

  $maxImages = (int)($pkg['max_images_per_listing'] ?? 5);
  $allowVideo = (bool)($pkg['allow_video'] ?? 0);

  if (!$allowVideo && ($videoUrl !== '' || $videoEmbedUrl !== '')) {
    Response::fail('แพ็กเกจของคุณไม่อนุญาตให้ใส่วิดีโอ', 403);
  }
}

if (count($images) > $maxImages) {
  Response::fail("คุณสามารถใส่รูปภาพได้สูงสุด {$maxImages} รูป", 422);
}
if ($imagesProvided) {
  foreach ($images as $image) {
    if (is_string($image)) {
      $url = trim($image);
      $thumb = $url;
    } elseif (is_array($image)) {
      $url = trim((string)($image['url'] ?? ''));
      $thumb = trim((string)($image['thumb_url'] ?? $url));
    } else {
      Response::fail('ข้อมูลรูปภาพไม่ถูกต้อง', 422);
    }

    foreach ([$url, $thumb] as $path) {
      $localPath = ltrim($path, '/');
      if ($path === '' || $path !== $localPath || !str_starts_with($localPath, 'uploads/') || str_contains($localPath, '..')
          || str_contains($localPath, '\\') || !preg_match('/\.(?:jpe?g|png|webp)$/i', $localPath)) {
        Response::fail('รูปภาพต้องมาจากคลังอัปโหลดของ Beluga', 422);
      }
      $diskPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($localPath, strlen('uploads/')));
      if (!is_file($diskPath)) Response::fail('ไม่พบไฟล์รูปภาพที่เลือก', 422);
    }
  }
}

// Function helper to sync images
$syncImages = function(int $targetListingId, array $imgList) use ($db) {
  $db->q("DELETE FROM listing_images WHERE listing_id=?", [$targetListingId]);
  $hasCover = false;
  foreach ($imgList as $sortOrder => $img) {
    $url = is_string($img) ? $img : (string)($img['url'] ?? '');
    $thumb = is_string($img) ? $img : (string)($img['thumb_url'] ?? $url);
    $isCover = !empty($img['is_cover']) ? 1 : 0;
    if ($sortOrder === 0 && !$hasCover) {
      $isCover = 1;
    }
    if ($isCover === 1) $hasCover = true;
    if ($url !== '') {
      $db->insert(
        "INSERT INTO listing_images (listing_id, image_url, thumb_url, file_path, sort_order, is_cover) VALUES (?, ?, ?, ?, ?, ?)",
        [$targetListingId, $url, $thumb, $url, $sortOrder, $isCover]
      );
    }
  }
};

// Content moderation & Auto-approval logic
$autoApproveSetting = $db->val("SELECT value_text FROM settings WHERE group_name='system' AND key_name='listing_auto_approve'");
$autoApproveEnabled = ($autoApproveSetting === null || $autoApproveSetting === '1' || $autoApproveSetting === 'true');

$contentToScan = mb_strtolower($title . ' ' . $description);
$spamPatterns = [
  'เว็บพนัน', 'แทงบอล', 'บาคาร่า', 'คาสิโน', 'สล็อต777', 'สล็อต888', 'เครดิตฟรี',
  'บัญชีม้า', 'เงินกู้นอกระบบ', 'ปืนเถื่อน', 'อาวุธปืน'
];

$hasSuspiciousContent = false;
foreach ($spamPatterns as $spam) {
  if (mb_strpos($contentToScan, $spam) !== false) {
    $hasSuspiciousContent = true;
    break;
  }
}

if ($isCategoryAdmin) {
  $status = 'active';
} elseif ($hasSuspiciousContent) {
  $status = 'pending'; // Flagged for manual moderation review
} elseif ($autoApproveEnabled) {
  $status = 'active';  // Autonomous live publishing
} else {
  $status = 'pending';
}

if ($id > 0) {
  $own = $db->one("SELECT * FROM listings WHERE id=? AND user_id=?", [$id, $uid]);
  if (!$own && !$isStaff) Response::fail('ไม่พบประกาศของคุณ', 404);
  $db->transaction(function () use ($db, $categoryId, $title, $description, $price, $province, $ownerName, $ownerContact, $attrs, $videoUrl, $videoType, $videoEmbedUrl, $status, $id, $imagesProvided, $images, $syncImages): void {
    $publishedSql = $status === 'active' ? "published_at = COALESCE(published_at, NOW()), " : "";
    $db->q("UPDATE listings SET category_id=?, title=?, description=?, price=?, province=?, owner_name=?, owner_contact=?, attrs_json=?, video_url=?, video_type=?, video_embed_url=?, {$publishedSql}status=? WHERE id=?",
      [$categoryId, $title, $description, $price, $province, $ownerName, $ownerContact,
       json_encode($attrs, JSON_UNESCAPED_UNICODE), $videoUrl, $videoType, $videoEmbedUrl, $status, $id]);
    if ($imagesProvided) $syncImages($id, $images);
    Audit::log('listings.update', 'listings', $id, ['title' => $title]);
  });
  Response::ok(['id' => $id, 'status' => $status]);
} else {
  if (!$isCategoryAdmin) {
    if (!$pkg) Response::fail('ต้องซื้อแพ็กเกจก่อนลงประกาศ', 402);
    if ((int)$pkg['max_listings'] <= (int)$db->val(
        "SELECT COUNT(*) FROM listings
         WHERE user_id=? AND package_id=? AND status IN ('pending','active')", [$uid, $pkg['package_id']])) {
      Response::fail('แพ็กเกจของคุณใช้โควตาลงประกาศครบแล้ว', 402);
    }
  }
  $packageId = $pkg['package_id'] ?? null;
  $newId = $db->transaction(function () use ($db, $uid, $categoryId, $title, $description, $price, $province, $ownerName, $ownerContact, $attrs, $videoUrl, $videoType, $videoEmbedUrl, $status, $packageId, $imagesProvided, $images, $syncImages): int {
    $publishedAtVal = $status === 'active' ? date('Y-m-d H:i:s') : null;
    $listingId = $db->insert(
      "INSERT INTO listings (user_id, category_id, title, description, price, province, owner_name, owner_contact, attrs_json, video_url, video_type, video_embed_url, status, package_id, published_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
      [$uid, $categoryId, $title, $description, $price, $province, $ownerName, $ownerContact,
       json_encode($attrs, JSON_UNESCAPED_UNICODE), $videoUrl, $videoType, $videoEmbedUrl, $status, $packageId, $publishedAtVal]);
    if ($imagesProvided) $syncImages($listingId, $images);
    Audit::log('listings.create', 'listings', $listingId, ['title' => $title, 'category' => $categoryId]);
    return $listingId;
  });
  Response::ok(['id' => $newId, 'status' => $status]);
}
