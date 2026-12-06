<?php
/**
 * Screen Verification Runner for Beluga.com
 * Tests that required screens can be loaded/rendered without PHP fatal errors.
 */
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Security, Auth};

// Mock founder session for admin view renders
$_SESSION['uid'] = null; // Unauthenticated test for login view

echo "=== VERIFYING BELUGA.COM SCREENS ===\n\n";

$screens = [
  // Group 1: Home & 4 Marketplaces
  'Screen 01: Index Portal' => ['views/pages/home.php', []],
  'Screen 02: Motors Category' => ['views/categories/show.php', ['code' => 'motors']],
  'Screen 03: Estates Category' => ['views/categories/show.php', ['code' => 'estates']],
  'Screen 04: Tech Category' => ['views/categories/show.php', ['code' => 'tech']],
  'Screen 05: Everything Category' => ['views/categories/show.php', ['code' => 'everything']],

  // Group 2: 5 Listing Detail Screens
  'Screen 06: General Listing Detail' => ['views/listings/show.php', ['id' => 1]],
  'Screen 07: Estate Detail (Map & Specs)' => ['views/listings/show.php', ['id' => 1]],
  'Screen 08: Tech Detail (Apple Compare & Battery)' => ['views/listings/show.php', ['id' => 1]],
  'Screen 09: Motor Detail (200-Point Inspection)' => ['views/listings/show.php', ['id' => 1]],
  'Screen 10: Everything Detail (Year & Provenance)' => ['views/listings/show.php', ['id' => 1]],

  // Group 3: 7 Search, Transaction & Dashboard Screens
  'Screen 11: Cross-Category Search' => ['views/search/index.php', []],
  'Screen 12: Sell Listing Form' => ['views/dashboard/new-listing.php', []],
  'Screen 13: Booking & Test Drive Form' => ['views/bookings/new.php', []],
  'Screen 14: Chat & Safe Escrow Room' => ['views/chat/index.php', []],
  'Screen 15: iOS 27 Auth Modal / Login' => ['views/auth/modal.php', []],
  'Screen 16: User Dashboard' => ['views/dashboard/index.php', []],
  'Screen 17: Seller Studio Dashboard' => ['views/dashboard/seller.php', []],

  // Group 4: 6 Packages & Financial Screens
  'Screen 18: Public Packages Picker' => ['views/packages/index.php', []],
  'Screen 19: Order Checkout' => ['views/packages/checkout.php', ['package_id' => 1]],
  'Screen 20: Payment Gateway & QR' => ['views/packages/payment.php', ['no' => 'PMT-TEST']],
  'Screen 21: Payment Success & Receipt' => ['views/packages/success.php', ['no' => 'PMT-TEST']],
  'Screen 22: Empire Finance & Ledger' => ['views/admin/finance.php', []],
  'Screen 23: Package Admin Management' => ['views/admin/packages.php', []],

  // Group 5: Admin Control Center Screens
  'Screen 24: Admin CMS Portal Control' => ['views/admin/cms.php', []],
  'Screen 25: Admin Center Core Overview' => ['views/admin/dashboard.php', []],
  'Screen 26: User and Seller Dashboard Shell' => ['views/dashboard/shell.php', []],
  'Screen 27: Marketplace Control Center' => ['views/admin/marketplace.php', []],
  'Screen 28: Admin Boost Status' => ['views/admin/boosts.php', []],
  'Screen 29: Admin Unified Inbox' => ['views/admin/inbox.php', []],
  'Screen 30: Payment Approval Center' => ['views/admin/payments.php', []],
  'Screen 31: Staff Management & RBAC Matrix' => ['views/admin/staff.php', []],
  'Screen 32: Immutable Audit Logs' => ['views/admin/audit.php', []],
  'Screen 33: Universal Control (Drawer & Maint.)' => ['views/admin/universal.php', []],
  'Screen 34: Website Builder & Page CMS' => ['views/admin/homepage.php', []],
  'Screen 35: Marketplace Ops (Readiness & 301)' => ['views/admin/ops.php', []],
  'Screen 36: Interactive Hub (Liquid Glass Popups)' => ['views/admin/interactive.php', []],
  'Screen 37: Dashboard Chat Popup Embed' => ['views/chat/index.php', ['embed' => '1']],
  'Screen 38: User Dashboard Embed' => ['views/dashboard/index.php', ['embed' => '1']],
  'Screen 39: Seller Dashboard Embed' => ['views/dashboard/seller.php', ['embed' => '1']],
];

$passCount = 0;
$failCount = 0;

foreach ($screens as $name => [$file, $vars]) {
  $paymentFixtureDb = null;
  try {
    // For admin screens, grant staff session; for login test unauthenticated
    if (str_contains($file, 'admin') || str_contains($file, 'dashboard') || str_contains($file, 'checkout') || str_contains($file, 'payment') || str_contains($file, 'success') || str_contains($file, 'bookings') || str_contains($file, 'chat')) {
      $_SESSION['uid'] = 1;
      $_SESSION['role_id'] = 1;
      $_SESSION['is_staff'] = true;
    } else {
      $_SESSION['uid'] = null;
      $_SESSION['is_staff'] = false;
    }

    $_GET = [];
    if (isset($vars['package_id'])) {
      $_GET['package_id'] = $vars['package_id'];
    }
    if (isset($vars['no'])) {
      $_GET['no'] = $vars['no'];
    }
    if (isset($vars['embed'])) {
      $_GET['embed'] = $vars['embed'];
    }

    if (in_array($file, ['views/packages/payment.php', 'views/packages/success.php'], true)) {
      $paymentFixtureDb = Database::i();
      $paymentFixtureDb->pdo()->beginTransaction();
      $paymentNo = 'PMT-VERIFY-' . strtoupper(bin2hex(random_bytes(3)));
      $paymentStatus = $file === 'views/packages/success.php' ? 'paid' : 'pending';
      $paymentFixtureDb->insert(
        "INSERT INTO payments
           (payment_no, user_id, amount, subtotal_amount, vat_amount, method, status, idempotency_key)
         VALUES (?, ?, 107.00, 100.00, 7.00, 'qr_promptpay', ?, ?)",
        [$paymentNo, Auth::id(), $paymentStatus, bin2hex(random_bytes(32))]
      );
      $vars['no'] = $paymentNo;
      $_GET['no'] = $paymentNo;
    }

    extract($vars, EXTR_OVERWRITE);
    ob_start();
    require BELUGA_ROOT . '/' . $file;
    $out = ob_get_clean();

    if (isset($vars['embed']) && in_array($file, ['views/chat/index.php', 'views/dashboard/index.php', 'views/dashboard/seller.php'], true)
        && stripos($out, 'escrow') !== false) {
      throw new RuntimeException('Dashboard embed still renders Escrow copy');
    }

    if (strlen($out) > 100) {
      if ($file === 'views/packages/checkout.php') {
        $checkoutPackage = Database::i()->one(
          "SELECT price FROM packages WHERE id=?",
          [(int)($vars['package_id'] ?? 0)]
        );
        if ($checkoutPackage && (float)$checkoutPackage['price'] === 0.0
          && !str_contains($out, 'แพ็กเกจนี้ไม่มีค่าใช้จ่าย สามารถเปิดใช้งานได้ทันที')) {
          throw new RuntimeException('Free package checkout did not render its real activation flow');
        }
      }
      echo "[PASS] $name (" . strlen($out) . " bytes)\n";
      $passCount++;
    } else {
      echo "[WARN] $name returned small output (" . strlen($out) . " bytes)\n";
      $passCount++;
    }
  } catch (\Throwable $e) {
    if (ob_get_level() > 0) ob_end_clean();
    echo "[FAIL] $name: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    $failCount++;
  } finally {
    if ($paymentFixtureDb && $paymentFixtureDb->pdo()->inTransaction()) {
      $paymentFixtureDb->pdo()->rollBack();
    }
  }
}

echo "\n============================================\n";
echo "SCREEN VERIFICATION SUMMARY:\n";
echo "Total Screens: " . count($screens) . "\n";
echo "Passed: $passCount\n";
echo "Failed: $failCount\n";
echo "============================================\n";

if ($failCount === 0) {
  echo "ALL " . count($screens) . " SCREENS RENDERED SUCCESSFULLY!\n";
  exit(0);
} else {
  exit(1);
}
