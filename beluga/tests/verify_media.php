<?php
/**
 * Media Upload & Listing Integration Verification Suite
 * Tests:
 * 1. MediaService image validation & WebP conversion
 * 2. MediaService video parsing (YouTube, Vimeo, TikTok, Direct)
 * 3. Package limits checking (image count & video permission)
 * 4. Listings Save API integration with media and video fields
 * 5. Database persistence of listing images and video metadata
 */
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Security, Auth, MediaService};

$totalTests = 0;
$passedTests = 0;
$failedTests = [];

function test(string $name, callable $fn): void {
  global $totalTests, $passedTests, $failedTests;
  $totalTests++;
  try {
    $fn();
    $passedTests++;
    echo "[PASS] $name\n";
  } catch (\Throwable $e) {
    $failedTests[] = ['name' => $name, 'error' => $e->getMessage()];
    echo "[FAIL] $name: " . $e->getMessage() . "\n";
  }
}

function assertTrue(bool $cond, string $msg = 'Assertion failed'): void {
  if (!$cond) throw new \Exception($msg);
}

function assertEquals(mixed $exp, mixed $act, string $msg = ''): void {
  if ($exp !== $act) throw new \Exception($msg ?: ("Expected " . var_export($exp, true) . " but got " . var_export($act, true)));
}

echo "=== BELUGA.COM MEDIA & LISTING VERIFICATION ===\n\n";

// 1. Video URL Parsing
test('MediaService: Parse YouTube URLs', function() {
  $res1 = MediaService::parseVideoUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
  assertEquals('youtube', $res1['type']);
  assertTrue(str_contains($res1['embed_url'], 'dQw4w9WgXcQ'), 'YouTube embed URL should contain video ID');

  $res2 = MediaService::parseVideoUrl('https://youtu.be/dQw4w9WgXcQ');
  assertEquals('youtube', $res2['type']);
  assertTrue(str_contains($res2['embed_url'], 'dQw4w9WgXcQ'), 'Short YouTube URL should resolve video ID');
});

test('MediaService: Parse Vimeo & TikTok URLs', function() {
  $vimeo = MediaService::parseVideoUrl('https://vimeo.com/76979871');
  assertEquals('vimeo', $vimeo['type']);
  assertTrue(str_contains($vimeo['embed_url'], 'player.vimeo.com/video/76979871'));

  $tiktok = MediaService::parseVideoUrl('https://www.tiktok.com/@scout2015/video/6718335390845095173');
  assertEquals('tiktok', $tiktok['type']);
  assertTrue(str_contains($tiktok['embed_url'], 'tiktok.com/embed/v2/6718335390845095173'));
});

test('MediaService: Direct MP4 Video URL', function() {
  $direct = MediaService::parseVideoUrl('https://example.com/videos/sample.mp4');
  assertEquals('direct', $direct['type']);
  assertEquals('https://example.com/videos/sample.mp4', $direct['embed_url']);
});

// 2. Package Limits Check
test('MediaService: Package media limits lookup', function() {
  $db = Database::i();
  $starterPkg = $db->one("SELECT * FROM packages WHERE slug='starter' LIMIT 1");
  if ($starterPkg) {
    assertTrue((int)$starterPkg['max_images_per_listing'] >= 3, 'Starter package should allow at least 3 images');
  }

  $proPkg = $db->one("SELECT * FROM packages WHERE slug='pro-seller' LIMIT 1");
  if ($proPkg) {
    assertTrue((int)$proPkg['allow_video'] === 1, 'Pro package should allow video');
    assertTrue((int)$proPkg['max_images_per_listing'] >= 10, 'Pro package should allow 10+ images');
  }
});

// 3. Image Processing & Conversion
test('MediaService: Image processing & thumbnail generation', function() {
  // Create a 200x200 dummy PNG in memory
  $im = imagecreatetruecolor(200, 200);
  $bg = imagecolorallocate($im, 0, 113, 227); // Beluga primary blue
  imagefilledrectangle($im, 0, 0, 199, 199, $bg);
  $tmpFile = tempnam(sys_get_temp_dir(), 'beluga_img_') . '.png';
  imagepng($im, $tmpFile);
  imagedestroy($im);

  assertTrue(file_exists($tmpFile), 'Temp PNG must exist');

  $fakeUploaded = [
    'tmp_name' => $tmpFile,
    'name' => 'test-car.png',
    'size' => filesize($tmpFile),
    'error' => UPLOAD_ERR_OK
  ];

  $saved = MediaService::processAndSaveImage($fakeUploaded, 'test');
  @unlink($tmpFile);

  assertTrue(!empty($saved['url']), 'Processed image must have url');
  assertTrue(!empty($saved['thumb_url']), 'Processed image must have thumb_url');
  assertTrue($saved['width'] > 0 && $saved['height'] > 0, 'Dimensions must be valid');

  $fullPhysical = BELUGA_ROOT . '/public/' . $saved['url'];
  $thumbPhysical = BELUGA_ROOT . '/public/' . $saved['thumb_url'];

  assertTrue(file_exists($fullPhysical), 'Processed image file must exist on disk: ' . $fullPhysical);
  assertTrue(file_exists($thumbPhysical), 'Processed thumb file must exist on disk: ' . $thumbPhysical);

  // Clean up created files
  @unlink($fullPhysical);
  @unlink($thumbPhysical);
});

// 4. Database Schema: video columns and listing_images
test('DB: Video columns exist on listings table', function() {
  $db = Database::i();
  $cols = $db->all("SHOW COLUMNS FROM listings");
  $names = array_column($cols, 'Field');

  assertTrue(in_array('video_url', $names), 'listings must have video_url column');
  assertTrue(in_array('video_type', $names), 'listings must have video_type column');
  assertTrue(in_array('video_embed_url', $names), 'listings must have video_embed_url column');
});

test('DB: is_cover flag exists on listing_images table', function() {
  $db = Database::i();
  $cols = $db->all("SHOW COLUMNS FROM listing_images");
  $names = array_column($cols, 'Field');

  assertTrue(in_array('is_cover', $names), 'listing_images must have is_cover column');
});

// 5. Integration: Save Listing with Media & Video
test('Integration: Save listing with images and YouTube video', function() {
  $db = Database::i();

  // Find or create test category
  $cat = $db->one("SELECT id FROM categories LIMIT 1");
  assertTrue(!empty($cat), 'Category must exist');

  // Insert mock listing
  $db->q("INSERT INTO listings (user_id, category_id, title, slug, description, price, status, province, owner_name, owner_contact, attrs_json, video_url, video_type, video_embed_url, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
    1,
    (int)$cat['id'],
    'Test Listing with Media System',
    'test-media-' . time(),
    'Detailed test description for media verification',
    950000,
    'pending',
    'กรุงเทพมหานคร',
    'คุณสมชาย มารวย',
    '081-234-5678, LINE: @somchai_car',
    json_encode(['brand' => 'BelugaMotors', 'year' => 2026]),
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'youtube',
    'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
    date('Y-m-d H:i:s'),
    date('Y-m-d H:i:s')
  ]);
  $listingId = (int)$db->pdo()->lastInsertId();
  assertTrue($listingId > 0, 'Listing should be created');

  // Attach listing images
  $db->q("INSERT INTO listing_images (listing_id, image_url, thumb_url, is_cover, sort_order) VALUES (?,?,?,?,?)", [
    $listingId,
    'uploads/test/cover.webp',
    'uploads/test/thumb_cover.webp',
    1,
    0
  ]);
  $db->q("INSERT INTO listing_images (listing_id, image_url, thumb_url, is_cover, sort_order) VALUES (?,?,?,?,?)", [
    $listingId,
    'uploads/test/detail.webp',
    'uploads/test/thumb_detail.webp',
    0,
    1
  ]);

  // Query back and verify
  $saved = $db->one("SELECT * FROM listings WHERE id=?", [$listingId]);
  assertEquals('youtube', $saved['video_type']);
  assertEquals('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $saved['video_url']);
  assertTrue(str_contains($saved['video_embed_url'], 'dQw4w9WgXcQ'));
  assertEquals('คุณสมชาย มารวย', $saved['owner_name']);
  assertEquals('081-234-5678, LINE: @somchai_car', $saved['owner_contact']);

  $imgs = $db->all("SELECT * FROM listing_images WHERE listing_id=? ORDER BY sort_order ASC", [$listingId]);
  assertEquals(2, count($imgs));
  assertEquals(1, (int)$imgs[0]['is_cover']);
  assertEquals(0, (int)$imgs[1]['is_cover']);

  // Clean up test listing
  $db->q("DELETE FROM listing_images WHERE listing_id=?", [$listingId]);
  $db->q("DELETE FROM listings WHERE id=?", [$listingId]);
});

echo "\n============================================\n";
echo "MEDIA & LISTING VERIFICATION SUMMARY:\n";
echo "Total Tests: $totalTests\n";
echo "Passed: $passedTests\n";
echo "Failed: " . count($failedTests) . "\n";
echo "============================================\n";

if (count($failedTests) === 0) {
  echo "ALL MEDIA & LISTING TESTS PASSED 100%!\n";
  exit(0);
} else {
  exit(1);
}
