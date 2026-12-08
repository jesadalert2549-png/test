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
  $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
  $basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
  $routePath = $basePath !== '' && strpos($requestPath, $basePath) === 0
    ? substr($requestPath, strlen($basePath)) ?: '/'
    : $requestPath;
  $embeddableRoutes = [
    '/dashboard/content/overview',
    '/dashboard/content/seller',
    '/dashboard/content/new-listing',
    '/dashboard/content/verification',
    '/dashboard/content/issues',
    '/dashboard/content/inbox',
    '/chat',
    '/packages',
    '/packages/checkout',
    '/packages/payment',
    '/packages/success',
  ];
  $isDashboardEmbed = (string)($_GET['embed'] ?? '') === '1' && in_array($routePath, $embeddableRoutes, true);
  header('X-Frame-Options: ' . ($isDashboardEmbed ? 'SAMEORIGIN' : 'DENY'));
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  $frameAncestors = $isDashboardEmbed ? " frame-ancestors 'self';" : '';
  header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; media-src 'self' data: https: blob:; frame-src 'self' https://www.youtube.com https://youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.tiktok.com; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:; font-src 'self' data: https:;" . $frameAncestors);
  Beluga\Core\Auth::bootSession();
}

if (!is_dir(BELUGA_ROOT . '/storage/logs')) { @mkdir(BELUGA_ROOT . '/storage/logs', 0775, true); }
if (!is_dir(BELUGA_ROOT . '/storage/uploads')) { @mkdir(BELUGA_ROOT . '/storage/uploads', 0775, true); }
if (!is_dir(BELUGA_ROOT . '/public/uploads')) { @mkdir(BELUGA_ROOT . '/public/uploads', 0775, true); }
