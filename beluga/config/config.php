<?php
declare(strict_types=1);

// Auto-detect base URL dynamic path from request URI
// Works whether accessed via:
// 1) /beluga/public
// 2) /test/beluga/public
// 3) /sub/folder/.../beluga/public
if (!defined('BELUGA_ROOT')) define('BELUGA_ROOT', dirname(__DIR__));
define('BELUGA_VERSION', '1.0.0');

// Dynamic base URL detection
$reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (preg_match('#^(.*?/beluga/public)#', $reqUri, $matches)) {
  define('BASE_URL', rtrim($matches[1], '/'));
} else {
  define('BASE_URL', '/test/beluga/public');
}

// --- Database ---
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'beluga');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default; change in production
define('DB_CHARSET', 'utf8mb4');

// --- Security ---
define('APP_KEY', 'change-me-32-bytes-random-hex-secret'); // pepper for hashes; rotate carefully
define('SESSION_IDLE_TIMEOUT', 3600);       // 1h idle logout
define('SESSION_ABSOLUTE_TIMEOUT', 43200);  // 12h forced re-login
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 600);

// --- App ---
define('DEFAULT_LOCALE', 'th');
define('ITEMS_PER_PAGE', 24);
define('UPLOAD_DIR', BELUGA_ROOT . '/storage/uploads');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5MB

error_reporting(E_ALL);
ini_set('display_errors', '0');   // never leak errors to users
ini_set('log_errors', '1');
ini_set('error_log', BELUGA_ROOT . '/storage/logs/php-error.log');
date_default_timezone_set('Asia/Bangkok');
