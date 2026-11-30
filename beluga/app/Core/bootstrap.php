<?php
declare(strict_types=1);
/**
 * Application bootstrap — include this on every entry point.
 * Order matters: config → autoload → session → runtime hardening.
 */
require_once BELUGA_ROOT . '/config/config.php';

spl_autoload_register(function (string $class): void {
  if (str_starts_with($class, 'Beluga\\')) {
    $rel = str_replace('\\', '/', substr($class, strlen('Beluga\\')));
    $file = BELUGA_ROOT . '/app/' . $rel . '.php';
    if (is_file($file)) require_once $file;
  }
});

// Runtime hardening (HTTP only, skip in CLI)
if (php_sapi_name() !== 'cli') {
  header('X-Frame-Options: DENY');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'");
  Beluga\Core\Auth::bootSession();
}

if (!is_dir(BELUGA_ROOT . '/storage/logs')) { @mkdir(BELUGA_ROOT . '/storage/logs', 0775, true); }
if (!is_dir(BELUGA_ROOT . '/storage/uploads')) { @mkdir(BELUGA_ROOT . '/storage/uploads', 0775, true); }
