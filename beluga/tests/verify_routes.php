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

if (str_contains($html, 'Beluga') && (str_contains($html, 'หมวดหมู่ตลาดหลัก') || str_contains($html, 'มหาตลาดหลัก') || str_contains($html, 'หมวดหมู่'))) {
  echo "[PASS] Public Home page renders correctly with dynamic categories & builder\n";
} else {
  echo "[FAIL] Home page rendering missing expected content\n";
  exit(1);
}

// Test 2: Render Auth Modal / Login Gateway
ob_start();
require BELUGA_ROOT . '/views/auth/modal.php';
$loginHtml = ob_get_clean();
if (str_contains($loginHtml, 'เข้าสู่ระบบ') && str_contains($loginHtml, 'รหัสเชิญทีมงาน')) {
  echo "[PASS] Unified login entrance for both users and staff renders correctly\n";
} else {
  echo "[FAIL] Login modal rendering issue\n";
  exit(1);
}

// Test 3: Render Public Packages Page
try {
  ob_start();
  require BELUGA_ROOT . '/views/packages/index.php';
  $pkgHtml = ob_get_clean();
  if (str_contains($pkgHtml, 'เลือกแพ็กเกจ')) {
    echo "[PASS] Public packages picker renders synced live packages\n";
  } else {
    echo "[FAIL] Packages page rendering issue: 'เลือกแพ็กเกจ' not found\n";
    exit(1);
  }
} catch (\Throwable $e) {
  echo "[FAIL] Exception in packages page: " . $e->getMessage() . "\n";
  exit(1);
}

// Embedded package flow must not expose unrelated Escrow copy or leave the iframe on checkout.
try {
  $_GET = ['embed' => '1'];
  ob_start();
  require BELUGA_ROOT . '/views/packages/index.php';
  $embeddedPackagesHtml = ob_get_clean();
  if (stripos($embeddedPackagesHtml, 'escrow') !== false
    || !str_contains($embeddedPackagesHtml, 'embed=1')) {
    echo "[FAIL] Embedded package popup contains unrelated copy or loses its embed route\n";
    exit(1);
  }
  echo "[PASS] Embedded package picker keeps the payment flow in the dashboard popup\n";
} catch (\Throwable $e) {
  echo "[FAIL] Exception in embedded packages page: " . $e->getMessage() . "\n";
  exit(1);
} finally {
  $_GET = [];
}

// Test 4: Public comparison page and client module
try {
  ob_start();
  require BELUGA_ROOT . '/views/compare/index.php';
  $compareHtml = ob_get_clean();
  if (str_contains($compareHtml, 'data-compare-matrix') && str_contains($compareHtml, '/assets/js/compare.js')) {
    echo "[PASS] Compare page renders the matrix and loads its client module\n";
  } else {
    echo "[FAIL] Compare page is missing its matrix or client module\n";
    exit(1);
  }
} catch (\Throwable $e) {
  echo "[FAIL] Exception in compare page: " . $e->getMessage() . "\n";
  exit(1);
}

echo "\nALL ROUTE RENDER TESTS PASSED!\n";
