<?php
declare(strict_types=1);

// Auto-detect base URL dynamic path from request URI
// Works whether accessed via:
// 1) /beluga/public
// 2) /test/beluga/public
// 3) /sub/folder/.../beluga/public
if (!defined('BELUGA_ROOT')) define('BELUGA_ROOT', dirname(__DIR__));
define('BELUGA_VERSION', '1.0.0');

// Load environment variables from .env if present
$envFile = BELUGA_ROOT . '/.env';
if (is_file($envFile)) {
  $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) continue;
    if (strpos($line, '=') !== false) {
      [$k, $v] = explode('=', $line, 2);
      $k = trim($k);
      $v = trim($v, " \t\n\r\0\x0B\"'");
      if (!array_key_exists($k, $_SERVER) && !array_key_exists($k, $_ENV)) {
        putenv("{$k}={$v}");
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
      }
    }
  }
}

// --- Environment Check ---
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)
  || (PHP_SAPI === 'cli' && getenv('APP_ENV') !== 'production');

// Dynamic base URL detection or environment override
$envBase = getenv('BASE_URL');
if ($envBase !== false && $envBase !== '') {
  define('BASE_URL', rtrim($envBase, '/'));
} else {
  $reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
  if (preg_match('#^(.*?/beluga/public)#', $reqUri, $matches)) {
    define('BASE_URL', rtrim($matches[1], '/'));
  } elseif ($isLocal && preg_match('#^(/test)#', $reqUri, $matches)) {
    define('BASE_URL', '/test');
  } else {
    // Production default when webroot is pointed directly to public/
    define('BASE_URL', '');
  }
}

// --- Database Configuration (Reads from environment or .env with smart fallbacks) ---
if ($isLocal) {
  // Local development defaults (XAMPP)
  define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
  define('DB_PORT', getenv('DB_PORT') ?: '3306');
  define('DB_NAME', getenv('DB_NAME') ?: 'beluga');
  define('DB_USER', getenv('DB_USER') ?: 'root');
  define('DB_PASS', getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '');
} else {
  // Hostinger Production defaults (Ignore accidental local XAMPP .env values like user=root or port=3307)
  $prodHost = getenv('DB_HOST');
  $prodUser = getenv('DB_USER');
  $prodPass = getenv('DB_PASS');
  $prodName = getenv('DB_NAME');
  $prodPort = getenv('DB_PORT');

  // If environment has accidental local dev defaults, fallback to Hostinger credentials
  if ($prodUser === 'root' || $prodHost === '127.0.0.1' || empty($prodUser)) {
    $prodHost = 'localhost';
    $prodPort = '3306';
    $prodName = 'u627869772_jesada';
    $prodUser = 'u627869772_jesada';
    $prodPass = 'Jesada10032549';
  }

  define('DB_HOST', $prodHost ?: 'localhost');
  define('DB_PORT', $prodPort ?: '3306');
  define('DB_NAME', $prodName ?: 'u627869772_jesada');
  define('DB_USER', $prodUser ?: 'u627869772_jesada');
  define('DB_PASS', $prodPass !== false ? (string)$prodPass : 'Jesada10032549');
}
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Default fallback for PII encryption key if not provided in environment
if (!getenv('BELUGA_PII_ENCRYPTION_KEY')) {
  putenv('BELUGA_PII_ENCRYPTION_KEY=beluga-secure-pii-key-32bytes-secret-production-2026');
}

// --- Security ---
define('APP_KEY', getenv('APP_KEY') ?: 'change-me-32-bytes-random-hex-secret'); // pepper for hashes; rotate carefully
define('SESSION_IDLE_TIMEOUT', 3600);       // 1h idle logout
define('SESSION_ABSOLUTE_TIMEOUT', 43200);  // 12h forced re-login
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 600);

// --- App ---
define('DEFAULT_LOCALE', 'th');
define('ITEMS_PER_PAGE', 24);
define('UPLOAD_DIR', BELUGA_ROOT . '/public/uploads');
define('UPLOAD_MAX_IMAGE_BYTES', 8 * 1024 * 1024); // 8MB
define('UPLOAD_MAX_VIDEO_BYTES', 50 * 1024 * 1024); // 50MB

error_reporting(E_ALL);
ini_set('display_errors', '0');   // never leak errors to users
ini_set('log_errors', '1');
ini_set('error_log', BELUGA_ROOT . '/storage/logs/php-error.log');
date_default_timezone_set('Asia/Bangkok');
