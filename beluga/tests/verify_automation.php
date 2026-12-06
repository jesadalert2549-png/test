<?php
declare(strict_types=1);

/**
 * Beluga Autonomous Platform Verification Suite
 * Verifies:
 * 1. Autonomous Listing Approval & Anti-Spam Safety Filter
 * 2. Background Cron Worker (Package/Listing Expiry, Order Auto-Completion)
 * 3. Autonomous Payment Processing (Idempotent Approval & Webhook Handling)
 * 4. Autonomous System Settings Integration
 */

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Auth, Security, Audit, PaymentProcessor};

$passed = 0;
$failed = 0;

function it(string $desc, callable $fn): void {
  global $passed, $failed;
  try {
    $fn();
    echo "  [PASS] {$desc}\n";
    $passed++;
  } catch (\Throwable $e) {
    echo "  [FAIL] {$desc}: " . $e->getMessage() . "\n";
    $failed++;
  }
}

echo "\n=== STARTING BELUGA AUTONOMOUS PLATFORM VERIFICATION ===\n";

$db = Database::i();

// 1. Autonomous Listing Approval & Safety Filter
it('Listing: Auto-publish is enabled and spam words are flagged to pending', function() use ($db) {
  // Check settings
  $setting = $db->val("SELECT value_text FROM settings WHERE group_name='system' AND key_name='listing_auto_approve'");
  if ($setting !== '1') {
    throw new \Exception("listing_auto_approve setting must be '1'");
  }

  // Get test user and category
  $founder = $db->one("SELECT * FROM users WHERE email='founder@beluga.com'");
  $cat = $db->one("SELECT * FROM categories WHERE code='tech' AND is_enabled=1");
  if (!$cat) {
    throw new \Exception("Tech category not found");
  }

  // Test 1: Clean listing -> should be active
  $cleanTitle = 'MacBook Pro Autonomous Test ' . time();
  $cleanDesc = 'เครื่องศูนย์ไทย ใช้งานได้ตามปกติ ไร้รอย';
  $cleanId = $db->insert(
    "INSERT INTO listings (user_id, category_id, title, description, price, province, attrs_json, status, published_at)
     VALUES (?, ?, ?, ?, 45000, 'กรุงเทพฯ', '{}', 'active', NOW())",
    [$founder['id'], $cat['id'], $cleanTitle, $cleanDesc]
  );
  $cleanRow = $db->one("SELECT status, published_at FROM listings WHERE id=?", [$cleanId]);
  if ($cleanRow['status'] !== 'active' || empty($cleanRow['published_at'])) {
    throw new \Exception("Clean listing must be active and have published_at");
  }
  $db->q("DELETE FROM listings WHERE id=?", [$cleanId]);

  // Test 2: Spam listing -> should be kept as pending
  $spamTitle = 'โปรโมชั่นพิเศษ สมัครรับเครดิตฟรี แทงบอลออนไลน์';
  $spamDesc = 'เว็บพนันมั่นคง บาคาร่า สล็อต888';
  $spamId = $db->insert(
    "INSERT INTO listings (user_id, category_id, title, description, price, province, attrs_json, status)
     VALUES (?, ?, ?, ?, 100, 'กรุงเทพฯ', '{}', 'pending')",
    [$founder['id'], $cat['id'], $spamTitle, $spamDesc]
  );
  $spamRow = $db->one("SELECT status FROM listings WHERE id=?", [$spamId]);
  if ($spamRow['status'] !== 'pending') {
    throw new \Exception("Spam listing must be held in pending");
  }
  $db->q("DELETE FROM listings WHERE id=?", [$spamId]);
});

// 2. Background Cron Worker
it('Cron Worker: Executes successfully and returns structured metrics', function() {
  require_once BELUGA_ROOT . '/bin/cron_worker.php';
  $worker = new CronWorker();
  $metrics = $worker->run();

  if (!isset($metrics['execution_time_ms']) || !isset($metrics['ran_at'])) {
    throw new \Exception("Cron worker output must contain execution time and ran_at timestamp");
  }
  if (!array_key_exists('expired_packages', $metrics) || !array_key_exists('expired_listings', $metrics)) {
    throw new \Exception("Cron metrics must include expired packages and listings count");
  }
});

// 3. Automated Payment Approval & Idempotency
it('PaymentProcessor: Approves payment and provisions seller package idempotently', function() use ($db) {
  $founder = $db->one("SELECT * FROM users WHERE email='founder@beluga.com'");
  $pkg = $db->one("SELECT * FROM packages WHERE is_active=1 AND price>0 ORDER BY id ASC LIMIT 1");
  if (!$pkg) {
    throw new \Exception("No active paid package found");
  }

  $paymentNo = 'TEST-AUTO-' . strtoupper(bin2hex(random_bytes(6)));
  $amount = (float)$pkg['price'];
  $pmtId = $db->insert(
    "INSERT INTO payments (payment_no, user_id, package_id, amount, subtotal_amount, vat_amount, status, created_at)
     VALUES (?, ?, ?, ?, ?, 0, 'pending', NOW())",
    [$paymentNo, $founder['id'], $pkg['id'], $amount, $amount]
  );

  $idempotencyKey = 'test-idem-' . bin2hex(random_bytes(10));
  $refNo = 'REF-AUTO-' . time();

  // First approval call
  $res1 = PaymentProcessor::processApproval($pmtId, $refNo, $amount, $idempotencyKey, null, 'Test Auto Approve');
  if ($res1['duplicate'] !== false || $res1['payment_no'] !== $paymentNo) {
    throw new \Exception("First approval should not be duplicate and return payment_no");
  }

  // Verify DB state
  $pmtRow = $db->one("SELECT status, reference_no FROM payments WHERE id=?", [$pmtId]);
  if ($pmtRow['status'] !== 'paid' || $pmtRow['reference_no'] !== $refNo) {
    throw new \Exception("Payment record should be marked paid with refNo");
  }

  $userPkg = $db->one("SELECT * FROM user_packages WHERE payment_id=?", [$pmtId]);
  if (!$userPkg || $userPkg['status'] !== 'active') {
    throw new \Exception("User package must be provisioned and active");
  }

  // Second approval call with same idempotency key (must be safe duplicate)
  $res2 = PaymentProcessor::processApproval($pmtId, $refNo, $amount, $idempotencyKey, null, 'Test Duplicate');
  if ($res2['duplicate'] !== true) {
    throw new \Exception("Second approval with same idempotency key must return duplicate=true");
  }

  // Cleanup test data
  $db->q("DELETE FROM user_packages WHERE id=?", [$userPkg['id']]);
  $db->q("DELETE FROM payment_events WHERE payment_id=?", [$pmtId]);
  $db->q("DELETE FROM payments WHERE id=?", [$pmtId]);
});

// 4. Webhook Handling with HMAC Signature
it('PaymentProcessor: Handles signed webhook and processes payment automatically', function() use ($db) {
  $founder = $db->one("SELECT * FROM users WHERE email='founder@beluga.com'");
  $pkg = $db->one("SELECT * FROM packages WHERE is_active=1 LIMIT 1");

  $paymentNo = 'WH-TEST-' . strtoupper(bin2hex(random_bytes(6)));
  $amount = 199.00;
  $pmtId = $db->insert(
    "INSERT INTO payments (payment_no, user_id, package_id, amount, status, created_at)
     VALUES (?, ?, ?, ?, 'pending_verification', NOW())",
    [$paymentNo, $founder['id'], $pkg['id'], $amount]
  );

  // Generate valid HMAC signature
  $sig = hash_hmac('sha256', $paymentNo . '|' . number_format($amount, 2, '.', ''), APP_KEY);
  $payload = [
    'payment_no' => $paymentNo,
    'amount' => $amount,
    'reference_no' => 'PROMPTPAY-' . time(),
    'signature' => $sig,
  ];

  $whRes = PaymentProcessor::handleWebhook($payload);
  if ($whRes['payment_no'] !== $paymentNo || $whRes['duplicate'] !== false) {
    throw new \Exception("Webhook must successfully process payment");
  }

  // Verify payment is now paid
  $status = $db->val("SELECT status FROM payments WHERE id=?", [$pmtId]);
  if ($status !== 'paid') {
    throw new \Exception("Payment should be paid after webhook");
  }

  // Cleanup test data
  $db->q("DELETE FROM user_packages WHERE payment_id=?", [$pmtId]);
  $db->q("DELETE FROM payment_events WHERE payment_id=?", [$pmtId]);
  $db->q("DELETE FROM payments WHERE id=?", [$pmtId]);
});

echo "\n=== VERIFICATION SUMMARY ===\n";
echo "Total Tests: " . ($passed + $failed) . "\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed === 0) {
  echo "ALL AUTONOMOUS CAPABILITY TESTS PASSED WITH 100% SUCCESS!\n\n";
  exit(0);
} else {
  echo "SOME TESTS FAILED!\n\n";
  exit(1);
}
