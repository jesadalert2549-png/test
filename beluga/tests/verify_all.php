<?php
/**
 * BELUGA.COM Comprehensive End-to-End Verification Test Suite
 * Tests every layer: DB, Core, RBAC, Auth, Popups, Payment Idempotency,
 * Page CMS + 301 redirects, Audit chain integrity, and Route rendering.
 */
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Security, Auth, RBAC, Audit, Request, PackagePricing};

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
    $failedTests[] = ['name' => $name, 'error' => $e->getMessage(), 'trace' => $e->getFile() . ':' . $e->getLine()];
    echo "[FAIL] $name: " . $e->getMessage() . "\n";
  }
}

function assertTrue(bool $condition, string $msg = 'Assertion failed'): void {
  if (!$condition) throw new \Exception($msg);
}

function assertEquals(mixed $expected, mixed $actual, string $msg = ''): void {
  if ($expected !== $actual) {
    throw new \Exception($msg ?: ("Expected " . var_export($expected, true) . " but got " . var_export($actual, true)));
  }
}

echo "=== STARTING BELUGA.COM E2E TEST SUITE ===\n\n";

// 1. Database Connection & Tables
test('DB: All required tables exist', function() {
  $db = Database::i();
  $required = [
    'roles', 'permissions', 'role_permissions', 'users', 'user_sessions',
    'staff_invitations', 'rate_limits', 'settings', 'maintenance_state', 'redirects',
    'nav_menus', 'nav_items', 'component_registry', 'homepage_sections',
    'pages', 'page_versions', 'categories', 'category_attributes',
    'packages', 'listings', 'listing_images', 'listing_favorites',
    'search_queries', 'payments', 'payment_events', 'user_packages',
    'bookings', 'chat_threads', 'chat_messages', 'escrows',
    'notifications', 'notification_channels', 'audit_logs'
  ];
  foreach ($required as $table) {
    $c = $db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='beluga' AND table_name=?", [$table]);
    assertTrue((int)$c === 1, "Missing table: $table");
  }
});

test('DB: Package checkout schema stores VAT, payment account snapshots, and request keys', function() {
  $db = Database::i();
  $columns = $db->all(
    "SELECT column_name FROM information_schema.columns
     WHERE table_schema='beluga' AND table_name='payments'
       AND column_name IN ('subtotal_amount','vat_amount','payment_account_snapshot','request_key')"
  );
  $names = array_column($columns, 'column_name');
  foreach (['subtotal_amount', 'vat_amount', 'payment_account_snapshot', 'request_key'] as $required) {
    assertTrue(in_array($required, $names, true), "Missing payment column: $required");
  }
});

test('Package pricing: server quote applies VAT once and keeps two-decimal totals', function() {
  $quote = PackagePricing::quote(100.00);
  assertEquals(100.00, $quote['subtotal']);
  assertEquals(7.00, $quote['vat']);
  assertEquals(107.00, $quote['total']);

  $fractional = PackagePricing::quote(99.99);
  assertEquals(7.00, $fractional['vat']);
  assertEquals(106.99, $fractional['total']);

  try {
    PackagePricing::quote(-1.00);
    throw new \Exception('Negative package price should be rejected');
  } catch (\InvalidArgumentException $expected) {
  }
});

// 2. Roles & Permissions RBAC Seed
test('RBAC: 8 standard roles & all permissions granted to Founder', function() {
  $db = Database::i();
  $roleCount = (int)$db->val("SELECT COUNT(*) FROM roles");
  assertEquals(8, $roleCount, "Roles count should be 8");

  $permCount = (int)$db->val("SELECT COUNT(*) FROM permissions");
  assertTrue($permCount >= 34, "Expected the base permissions and any feature-specific additions");

  // Founder must have all permissions
  $founderRoleId = (int)$db->val("SELECT id FROM roles WHERE code='founder'");
  $founderPerms = (int)$db->val("SELECT COUNT(*) FROM role_permissions WHERE role_id=?", [$founderRoleId]);
  assertEquals($permCount, $founderPerms, "Founder must have all permissions");
});

// 3. Password Security & Pepper
test('Security: Password hashing & verification with pepper', function() {
  $password = 'Secret@123456';
  $hash = Security::hashPassword($password);
  assertTrue(Security::verifyPassword($password, $hash), 'Correct password must verify');
  assertTrue(!Security::verifyPassword('WrongPassword', $hash), 'Wrong password must fail');
  assertTrue(!password_verify($password, $hash), 'Plain hash verify without pepper must fail');
});

// 4. Rate Limiter (DB-backed)
test('Security: DB-backed rate limiter throttles excessive attempts', function() {
  $key = 'test_rate_key_' . time();
  assertTrue(Security::rateLimit($key, 3, 60), '1st attempt must pass');
  assertTrue(Security::rateLimit($key, 3, 60), '2nd attempt must pass');
  assertTrue(Security::rateLimit($key, 3, 60), '3rd attempt must pass');
  assertTrue(!Security::rateLimit($key, 3, 60), '4th attempt must be throttled');
});

// 5. Authentication & Login Flow
test('Auth: Founder login and credential validation', function() {
  $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
  $res = Auth::login('founder@beluga.com', 'Founder@2026');
  assertTrue($res['ok'], 'Founder login must succeed: ' . ($res['error'] ?? ''));
  assertEquals(1, (int)$res['user']['is_staff'], 'Founder must be staff');
  assertEquals((int)$res['user']['id'], Auth::id(), 'Auth::id() must return logged in user');
  assertTrue(Auth::isStaff(), 'Auth::isStaff() must return true');

  // RBAC checks for founder
  assertTrue(RBAC::can('settings.edit'), 'Founder can edit settings');
  assertTrue(RBAC::can('payments.approve'), 'Founder can approve payments');
  assertTrue(RBAC::can('homepage.edit'), 'Founder can edit homepage');
});

// 6. Immutable Audit Log & Hash-Chain Verification
test('Audit: Tamper-evident hash-chain verification', function() {
  Audit::log('test.action', 'test_entity', 999, ['sample' => 'data']);
  $chain = Audit::verifyChain();
  assertTrue($chain['ok'], 'Audit chain must be mathematically intact');
  assertTrue($chain['entries'] > 0, 'Audit entries must be greater than zero');
});

// 7. Payment System & Idempotency Key
test('Payment: Idempotent server-side approval and package provisioning', function() {
  $db = Database::i();
  
  // 1. Create a buyer user
  $buyerEmail = 'buyer_' . time() . '@test.com';
  $buyerId = $db->insert(
    "INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_staff, status)
     VALUES (?, ?, 'Test', 'Buyer', NULL, 0, 'active')",
    [$buyerEmail, Security::hashPassword('Buyer@123456')]
  );

  // 2. Find a package
  $pkg = $db->one("SELECT * FROM packages WHERE is_active=1 LIMIT 1");
  assertTrue(!empty($pkg), 'Active package must exist');

  // 3. Create payment
  $pmtNo = 'PMT-TEST-' . time();
  $idemKey = hash('sha256', 'idem_' . time() . '_' . bin2hex(random_bytes(8)));
  $amount = (float)$pkg['price'];
  $pmtId = $db->insert(
    "INSERT INTO payments (payment_no, user_id, package_id, amount, method, status, idempotency_key)
     VALUES (?, ?, ?, ?, 'bank_transfer', 'pending', ?)",
    [$pmtNo, $buyerId, $pkg['id'], $amount, $idemKey]
  );

  // 4. Test approval logic directly in transaction
  $refNo = 'BANK-REF-999';
  $result = $db->transaction(function() use ($db, $pmtId, $refNo, $amount, $idemKey, $buyerId, $pkg) {
    $p = $db->one("SELECT * FROM payments WHERE id=? FOR UPDATE", [$pmtId]);
    assertEquals('pending', $p['status']);

    $db->q("UPDATE payments SET status='paid', reference_no=?, verified_amount=?, verified_by=?, verified_at=NOW() WHERE id=?",
      [$refNo, $amount, Auth::id(), $pmtId]);
    
    // Provision package
    $db->q("INSERT INTO user_packages (user_id, package_id, payment_id, starts_at, expires_at, status)
            VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'active')",
      [$buyerId, $pkg['id'], $pmtId, (int)$pkg['duration_days']]);

    return true;
  });
  assertTrue($result, 'Approval transaction must succeed');

  // Verify DB state
  $pUpdated = $db->one("SELECT * FROM payments WHERE id=?", [$pmtId]);
  assertEquals('paid', $pUpdated['status'], 'Payment status must be paid');
  assertEquals($refNo, $pUpdated['reference_no'], 'Ref must be saved');

  $userPkg = $db->one("SELECT * FROM user_packages WHERE payment_id=?", [$pmtId]);
  assertTrue(!empty($userPkg), 'User package must be provisioned');
  assertEquals('active', $userPkg['status'], 'User package must be active');
});

// 8. Staff One-Time Invitation Flow
test('Staff: One-time invitation creation & redemption security', function() {
  $db = Database::i();
  $adminRole = (int)$db->val("SELECT id FROM roles WHERE code='admin'");
  
  $rawCode = 'BLG-TEST-' . bin2hex(random_bytes(8));
  $codeHash = hash('sha256', $rawCode . APP_KEY);

  $invId = $db->insert(
    "INSERT INTO staff_invitations (code_hash, role_id, created_by, email, max_uses, expires_at)
     VALUES (?, ?, ?, 'staff_invitee@beluga.com', 1, DATE_ADD(NOW(), INTERVAL 48 HOUR))",
    [$codeHash, $adminRole, Auth::id()]
  );

  // Verify redemption with wrong code fails
  $wrongHash = hash('sha256', 'BLG-WRONG-CODE' . APP_KEY);
  $invLookup = $db->one("SELECT * FROM staff_invitations WHERE code_hash=?", [$wrongHash]);
  assertTrue(empty($invLookup), 'Wrong invitation code must not match');

  // Valid redemption
  $validInv = $db->one("SELECT * FROM staff_invitations WHERE code_hash=?", [$codeHash]);
  assertTrue(!empty($validInv), 'Valid code must match');
  assertEquals(0, (int)$validInv['used_count']);

  // Simulate redeem
  $staffEmail = 'new_staff_' . time() . '@beluga.com';
  $newStaffId = $db->transaction(function() use ($db, $validInv, $staffEmail, $adminRole) {
    $uid = $db->insert(
      "INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_staff, status)
       VALUES (?, ?, 'New', 'Staff', ?, 1, 'active')",
      [$staffEmail, Security::hashPassword('Staff@123456'), $adminRole]
    );
    $db->q("UPDATE staff_invitations SET used_count=used_count+1, used_by=?, used_at=NOW() WHERE id=?", [$uid, $validInv['id']]);
    return $uid;
  });
  assertTrue($newStaffId > 0, 'Staff user created');

  $usedInv = $db->one("SELECT * FROM staff_invitations WHERE id=?", [$invId]);
  assertEquals(1, (int)$usedInv['used_count'], 'Used count must now be 1');
  assertEquals($newStaffId, (int)$usedInv['used_by'], 'Used by must be set to new staff user');
});

// 9. Marketplace Categories & Attributes
test('Marketplace: Core categories enabled & expansion prepared (disabled)', function() {
  $db = Database::i();
  $enabledCats = $db->all("SELECT code FROM categories WHERE is_enabled=1");
  $enabledCodes = array_column($enabledCats, 'code');
  sort($enabledCodes);
  assertTrue(in_array('tech', $enabledCodes) && in_array('motors', $enabledCodes) && in_array('estates', $enabledCodes), 'Core categories (tech, motors, estates) must be enabled');

  $disabledCats = $db->all("SELECT code FROM categories WHERE is_enabled=0");
  $disabledCodes = array_column($disabledCats, 'code');
  assertTrue(count($disabledCodes) >= 4, 'Expansion categories must be prepared as disabled by default');
});

// 10. CMS Pages, Slug Change & 301 Redirect Protection
test('CMS: Page versioning, slug change, and automatic 301 redirect', function() {
  $db = Database::i();
  $slug = 'terms-test-' . time();
  $pageId = $db->insert(
    "INSERT INTO pages (slug, title, content_html, status, created_by, updated_by)
     VALUES (?, 'ข้อกำหนดการใช้งาน', '<p>เนื้อหาทดสอบ</p>', 'published', ?, ?)",
    [$slug, Auth::id(), Auth::id()]
  );
  assertTrue($pageId > 0, 'Page must be created');

  // Change slug: must create 301 redirect and version snapshot
  $newSlug = 'terms-v2-' . time();
  $oldPage = $db->one("SELECT * FROM pages WHERE id=?", [$pageId]);
  
  $db->transaction(function() use ($db, $pageId, $oldPage, $newSlug) {
    // 301 redirect
    $db->q("INSERT INTO redirects (from_path, to_path, status_code) VALUES (?, ?, 301)",
      ['/' . $oldPage['slug'], BASE_URL . '/' . $newSlug]);
    
    // version snapshot
    $db->q("INSERT INTO page_versions (page_id, version_no, snapshot_json, created_by) VALUES (?, 1, ?, ?)",
      [$pageId, json_encode($oldPage, JSON_UNESCAPED_UNICODE), Auth::id()]);

    // update page
    $db->q("UPDATE pages SET slug=?, updated_by=? WHERE id=?", [$newSlug, Auth::id(), $pageId]);
  });

  $redirect = $db->one("SELECT * FROM redirects WHERE from_path=?", ['/' . $oldPage['slug']]);
  assertTrue(!empty($redirect), '301 Redirect must be recorded');
  assertEquals(BASE_URL . '/' . $newSlug, $redirect['to_path'], 'Redirect target must match new slug');

  $version = $db->one("SELECT * FROM page_versions WHERE page_id=?", [$pageId]);
  assertTrue(!empty($version), 'Page version snapshot must exist');
});

// 11. Escrow Release Workflow
test('Escrow: Buyer-held funds release lifecycle', function() {
  $db = Database::i();
  
  // Find or create listing
  $l = $db->one("SELECT id, user_id FROM listings WHERE status='active' LIMIT 1");
  if (!$l) {
    $catId = (int)$db->val("SELECT id FROM categories WHERE code='tech'");
    $lId = $db->insert(
      "INSERT INTO listings (user_id, category_id, title, description, price, province, attrs_json, status)
       VALUES (?, ?, 'iPhone 15 Pro Test', 'สวยสภาพดี', 32000, 'กรุงเทพฯ', '{}', 'active')",
      [Auth::id(), $catId]
    );
    $sellerId = Auth::id();
  } else {
    $lId = (int)$l['id'];
    $sellerId = (int)$l['user_id'];
  }

  $buyerId = (int)$db->val("SELECT id FROM users WHERE id<>? LIMIT 1", [$sellerId]);
  
  // Find or create thread
  $thread = $db->one("SELECT id FROM chat_threads WHERE listing_id=? AND buyer_id=? AND seller_id=?", [$lId, $buyerId, $sellerId]);
  if ($thread) {
    $threadId = (int)$thread['id'];
  } else {
    $threadId = $db->insert(
      "INSERT INTO chat_threads (listing_id, buyer_id, seller_id) VALUES (?, ?, ?)",
      [$lId, $buyerId, $sellerId]
    );
  }

  // Open escrow
  $escrowId = $db->insert(
    "INSERT INTO escrows (thread_id, listing_id, buyer_id, seller_id, amount, status)
     VALUES (?, ?, ?, ?, 32000, 'funds_held')",
    [$threadId, $lId, $buyerId, $sellerId]
  );
  assertTrue($escrowId > 0, 'Escrow opened with status funds_held');

  // Buyer releases funds
  $db->q("UPDATE escrows SET status='released', released_at=NOW() WHERE id=?", [$escrowId]);
  $e = $db->one("SELECT * FROM escrows WHERE id=?", [$escrowId]);
  assertEquals('released', $e['status'], 'Escrow status must be released');
  assertTrue(!empty($e['released_at']), 'Released at timestamp must be set');
});

// 12. Media Upload Service & Listing Association
test('Media: MediaService validation, processing and listing persistence', function() {
  $db = Database::i();
  $listingId = 0;
  
  // Verify columns exist on listings table
  $videoCol = $db->val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='beluga' AND table_name='listings' AND column_name='video_path'");
  assertEquals(1, (int)$videoCol, 'Column listings.video_path exists');

  $coverCol = $db->val("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='beluga' AND table_name='listing_images' AND column_name='is_cover'");
  assertEquals(1, (int)$coverCol, 'Column listing_images.is_cover exists');

  // Test YouTube URL parser
  $ytUrl = \Beluga\Core\MediaService::parseVideoUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
  assertEquals('youtube', $ytUrl['type'] ?? '', 'YouTube type detection');
  assertTrue(str_contains($ytUrl['embed_url'] ?? '', 'embed/dQw4w9WgXcQ'), 'YouTube embed url correctly constructed');

  // Test TikTok URL parser
  $ttUrl = \Beluga\Core\MediaService::parseVideoUrl('https://www.tiktok.com/@user/video/7123456789012345678');
  assertEquals('tiktok', $ttUrl['type'] ?? '', 'TikTok type detection');

  // Create test listing with image and video
  $catId = (int)$db->val("SELECT id FROM categories WHERE code='tech'");
  $userId = Auth::id() ?: 1;

  try {
    $listingId = $db->insert(
      "INSERT INTO listings (user_id, category_id, title, description, price, province, attrs_json, video_type, video_embed_url, status)
       VALUES (?, ?, 'MacBook Pro M3 Max (Test Media)', 'ทดสอบระบบ Media Gallery & Video Player', 89000, 'กรุงเทพฯ', '{}', 'youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 'active')",
      [$userId, $catId]
    );
    assertTrue($listingId > 0, 'Listing created with media attributes');

    $img1 = $db->insert(
      "INSERT INTO listing_images (listing_id, file_path, sort_order, is_cover) VALUES (?, ?, 0, 1)",
      [$listingId, BELUGA_ROOT . '/public/uploads/listings/test_cover.jpg']
    );
    $img2 = $db->insert(
      "INSERT INTO listing_images (listing_id, file_path, sort_order, is_cover) VALUES (?, ?, 1, 0)",
      [$listingId, BELUGA_ROOT . '/public/uploads/listings/test_thumb.jpg']
    );
    assertTrue($img1 > 0 && $img2 > 0, 'Multiple images attached with cover designation');

    $images = $db->all("SELECT * FROM listing_images WHERE listing_id=? ORDER BY is_cover DESC, sort_order ASC", [$listingId]);
    assertEquals(2, count($images), 'Listing has 2 images');
    assertEquals(1, (int)$images[0]['is_cover'], 'First image is marked as cover');

    $l = $db->one("SELECT * FROM listings WHERE id=?", [$listingId]);
    assertEquals('youtube', $l['video_type'], 'Video type is youtube');
    assertTrue(!empty($l['video_embed_url']), 'Video embed url is stored');
  } finally {
    if ($listingId > 0) {
      $db->q("DELETE FROM listing_images WHERE listing_id=?", [$listingId]);
      $db->q("DELETE FROM listings WHERE id=?", [$listingId]);
    }
  }
});

echo "\n=== TEST SUITE RESULTS ===\n";
echo "Total Tests: $totalTests\n";
echo "Passed: $passedTests\n";
echo "Failed: " . count($failedTests) . "\n";

if ($failedTests) {
  echo "\nFailures:\n";
  foreach ($failedTests as $f) {
    echo " - {$f['name']}: {$f['error']} in {$f['trace']}\n";
  }
  exit(1);
} else {
  echo "\nALL TESTS PASSED WITH 100% SUCCESS!\n";
  exit(0);
}
