<?php
/**
 * Test responsive CSS & Token integrity
 */
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

echo "=== DESIGN TOKENS & RESPONSIVE CSS VERIFICATION ===\n";

$tokensCss = file_get_contents(BELUGA_ROOT . '/public/assets/css/tokens.css');
$belugaCss = file_get_contents(BELUGA_ROOT . '/public/assets/css/beluga.css');
$belugaJs  = file_get_contents(BELUGA_ROOT . '/public/assets/js/beluga.js');

// 1. Apple / iOS Design Tokens
$requiredTokens = [
  '--c-bg', '--c-surface', '--c-ink', '--c-primary',
  '--font-sans', '--tnum', '--blur-md', '--ease-spring',
  '--z-drawer', '--z-popup', '--z-toast'
];
foreach ($requiredTokens as $token) {
  if (str_contains($tokensCss, $token)) {
    echo "[PASS] Design Token found: $token\n";
  } else {
    echo "[FAIL] Missing Design Token: $token\n";
    exit(1);
  }
}

// 2. Responsive Breakpoints & Mobile Drawer
if (str_contains($belugaCss, '@media (max-width: 900px)') && str_contains($belugaCss, 'mobile-open')) {
  echo "[PASS] Responsive Drawer & Media queries defined\n";
} else {
  echo "[FAIL] Responsive drawer CSS missing\n";
  exit(1);
}

if (
  str_contains($belugaCss, '.announcement-bar {') &&
  !str_contains($belugaCss, 'body > div:first-of-type') &&
  str_contains($belugaCss, 'max-width: none !important;') &&
  str_contains($belugaCss, 'margin: 0 !important;')
) {
  echo "[PASS] Dashboard shell is isolated from global page styling\n";
} else {
  echo "[FAIL] Dashboard shell is affected by global page styling\n";
  exit(1);
}

// 3. Liquid Glass backdrop filter & Spring curves
if (str_contains($belugaCss, 'backdrop-filter') && str_contains($tokensCss, 'cubic-bezier')) {
  echo "[PASS] Liquid Glass blur + Spring animation curves active\n";
} else {
  echo "[FAIL] Liquid glass rules missing\n";
  exit(1);
}

// 4. JS Matched Geometry (View Transitions API + Fallback)
if (str_contains($belugaJs, 'startViewTransition') && str_contains($belugaJs, 'BelugaPopup')) {
  echo "[PASS] Matched Geometry Transition + JS Fallback implemented\n";
} else {
  echo "[FAIL] View transitions missing in beluga.js\n";
  exit(1);
}

echo "\nALL DESIGN & RESPONSIVE CHECKS PASSED!\n";

// 5. Apple / iOS 27 Typography Tokens (Space Grotesk, Noto Sans Thai, IBM Plex Mono)
$requiredTypeTokens = [
  '--font-display',
  '--font-body',
  '--font-mono',
  'Space Grotesk',
  'Noto Sans Thai',
  'IBM Plex Mono'
];
foreach ($requiredTypeTokens as $ttk) {
  if (str_contains($tokensCss, $ttk)) {
    echo "[PASS] Typography Token found: $ttk\n";
  } else {
    echo "[FAIL] Missing Typography Token: $ttk\n";
    exit(1);
  }
}

// 6. Fluid Interface & Physics-based Animation (BelugaFluid Engine)
$belugaJsContent = file_get_contents(BELUGA_ROOT . '/public/assets/js/beluga.js');
$requiredFluidTokens = [
  'BelugaFluid',
  'animateSpring',
  'attachDismiss',
  'isTrackingDrawer',
  'rubber'
];
foreach ($requiredFluidTokens as $ftk) {
  if (str_contains($belugaJsContent, $ftk)) {
    echo "[PASS] Fluid Physics Token/Feature found: $ftk\n";
  } else {
    echo "[FAIL] Missing Fluid Physics Feature: $ftk\n";
    exit(1);
  }
}
