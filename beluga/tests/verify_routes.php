<?php
/**
 * Test HTTP responses on index and API endpoints.
 */
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Security, Auth};

echo "=== HTTP ROUTE AND ENDPOINT TEST ===\n";

// Test 1: Render Home Page View buffer
ob_start();
$uri = '/beluga/public/';
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['REQUEST_METHOD'] = 'GET';
require BELUGA_ROOT . '/views/pages/home.php';
$html = ob_get_clean();

if (str_contains($html, 'Beluga') && str_contains($html, 'หมวดหมู่ตลาดหลัก')) {
  echo "[PASS] Public Home page renders correctly with dynamic categories & builder\n";
} else {
  echo "[FAIL] Home page rendering missing expected content\n";
  exit(1);
}

// Test 2: Render Login Page View
ob_start();
require BELUGA_ROOT . '/views/auth/login.php';
$loginHtml = ob_get_clean();
if (str_contains($loginHtml, 'เข้าสู่ระบบ') && str_contains($loginHtml, 'รหัสเชิญทีมงาน')) {
  echo "[PASS] Unified login entrance for both users and staff renders correctly\n";
} else {
  echo "[FAIL] Login page rendering issue\n";
  exit(1);
}

// Test 3: Render Public Packages Page
ob_start();
require BELUGA_ROOT . '/views/packages/index.php';
$pkgHtml = ob_get_clean();
if (str_contains($pkgHtml, 'เลือกแพ็กเกจลงประกาศ') && str_contains($pkgHtml, 'Starter')) {
  echo "[PASS] Public packages picker renders synced live packages\n";
} else {
  echo "[FAIL] Packages page rendering issue\n";
  exit(1);
}

echo "\nALL ROUTE RENDER TESTS PASSED!\n";
