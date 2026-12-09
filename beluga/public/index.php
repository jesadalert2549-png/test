<?php
declare(strict_types=1);
/**
 * BELUGA.COM front controller — public + admin entry.
 */
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Request, Response, Security, RBAC, Auth};

// ----- Tiny router -----
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$route = '/' . ltrim((string)preg_replace('#^' . preg_quote(BASE_URL, '#') . '#', '', $uri), '/');
if ($route === '') $route = '/';

// Maintenance Mode guard: staff can browse freely, non-staff get 503
$mState = Beluga\Core\Database::i()->one("SELECT enabled, message FROM maintenance_state WHERE id=1");
if (!empty($mState['enabled']) && !Auth::isStaff() && !str_starts_with($route, '/login') && !str_starts_with($route, '/admin')) {
  http_response_code(503);
  $maintenanceMsg = $mState['message'] ?: 'เว็บไซต์กำลังอยู่ระหว่างการปรับปรุงระบบ กรุณากลับมาใหม่ในภายหลัง';
  require BELUGA_ROOT . '/views/errors/maintenance.php';
  exit;
}

try {
  // Route map: [pattern, file, guard-permission?]
  $routes = [
    '/'                        => ['pages/home.php', null],
    '/login'                   => ['auth/login.php', null],
    '/logout'                  => ['auth/logout.php', null],
    '/packages'                => ['packages/index.php', null],
    '/packages/checkout'       => ['packages/checkout.php', 'user'],
    '/packages/payment'        => ['packages/payment.php', 'user'],
    '/packages/success'        => ['packages/success.php', 'user'],
    '/categories/{code}'       => ['categories/show.php', null],
    '/listing/{id}'            => ['listings/show.php', null],
    '/search'                  => ['search/index.php', null],
    '/compare'                 => ['compare/index.php', null],
    '/booking/new'             => ['bookings/new.php', 'user'],
    '/chat'                    => ['chat/index.php', 'user'],
    '/orders'                  => ['orders/index.php', 'user'],
    '/orders/detail'           => ['orders/detail.php', 'user'],
    '/dashboard'               => ['dashboard/shell.php', 'user'],
    '/dashboard/seller'        => ['dashboard/shell.php', 'user'],
    '/dashboard/new-listing'   => ['dashboard/shell.php', 'user'],
    '/dashboard/verification'  => ['dashboard/shell.php', 'user'],
    '/dashboard/inbox'         => ['dashboard/shell.php', 'user'],
    '/dashboard/chat'          => ['dashboard/shell.php', 'user'],
    '/dashboard/profile'       => ['dashboard/shell.php', 'user'],
    '/dashboard/packages'      => ['dashboard/shell.php', 'user'],
    '/dashboard/issues'        => ['dashboard/issues.php', 'user'],
    '/dashboard/content/overview' => ['dashboard/index.php', 'user'],
    '/dashboard/content/seller' => ['dashboard/seller.php', 'user'],
    '/dashboard/content/new-listing' => ['dashboard/new-listing.php', 'user'],
    '/dashboard/content/verification' => ['dashboard/verification.php', 'user'],
    '/dashboard/content/issues' => ['dashboard/issues.php', 'user'],
    '/dashboard/content/inbox' => ['dashboard/inbox.php', 'user'],
    // ---- Admin Control Center ----
    '/admin'                   => ['admin/dashboard.php', 'staff'],
    '/admin/dashboard'         => ['admin/dashboard.php', 'staff'],
    '/admin/marketplace'        => ['admin/marketplace.php', 'admin.access'],
    '/admin/boosts'             => ['admin/boosts.php', 'listings.view'],
    '/admin/inbox'              => ['admin/inbox.php', 'inbox.view'],
    '/admin/settings'          => ['admin/settings.php', 'settings.view'],
    '/admin/homepage'          => ['admin/homepage.php', 'homepage.view'],
    '/admin/pages'             => ['admin/pages.php', 'pages.view'],
    '/admin/navigation'        => ['admin/navigation.php', 'nav.view'],
    '/admin/seo'               => ['admin/seo.php', 'seo.view'],
    '/admin/users'             => ['admin/users.php', 'users.view'],
    '/admin/staff'             => ['admin/staff.php', 'staff.view'],
    '/admin/packages'          => ['admin/packages.php', 'packages.view'],
    '/admin/orders'            => ['admin/orders.php', 'payments.view'],
    '/admin/payments'          => ['admin/payments.php', 'payments.view'],
    '/admin/finance'           => ['admin/finance.php', 'payments.view'],
    '/admin/issues'            => ['admin/issues.php', 'issues.view'],
    '/admin/listings'          => ['admin/listings.php', 'listings.view'],
    '/admin/audit'             => ['admin/audit.php', 'audit.view'],
    '/admin/system'            => ['admin/system.php', 'system.status'],
    '/admin/cms'               => ['admin/cms.php', 'settings.view'],
    '/admin/categories'        => ['admin/categories.php', 'categories.attributes'],
    '/admin/verifications'     => ['admin/verifications.php', 'verifications.review'],
    '/admin/integrations'      => ['admin/integrations.php', 'settings.edit'],
    '/admin/media'             => ['admin/media.php', 'media.manage'],
    '/admin/payment-accounts'  => ['admin/payment_accounts.php', 'payments.configure'],
    '/admin/universal'         => ['admin/universal.php', 'settings.view'],
    '/admin/ops'               => ['admin/ops.php', 'seo.view'],
    '/admin/interactive'       => ['admin/interactive.php', 'admin.access'],
  ];

  foreach ($routes as $pattern => [$file, $guard]) {
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[A-Za-z0-9_-]+)', $pattern) . '$#';
    if (preg_match($regex, $route, $m)) {
      // Guards
      if ($guard === 'staff') {
        RBAC::guardStaff();
      } elseif ($guard === 'user') {
        RBAC::guardUser();
      } elseif (is_string($guard)) {
        RBAC::guard($guard);
      }
      if ($guard === 'staff' || (is_string($guard) && $guard !== 'user')) {
        Security::checkCsrf();
      }
      // Release session file lock before rendering view so other requests and polling never get blocked
      if (!in_array($route, ['/login', '/logout'], true)) {
        Auth::releaseSessionLock();
      }
      extract($m, EXTR_SKIP);
      ob_start([Beluga\Core\HTMLMinifier::class, 'minify']);
      require BELUGA_ROOT . '/views/' . $file;
      ob_end_flush();
      exit;
    }
  }

  // No route matched → try Page CMS slug, then 404
  $slug = trim($route, '/');
  if ($slug !== '' && !str_starts_with($slug, 'api/')) {
    $page = Beluga\Core\Database::i()->one(
      "SELECT * FROM pages WHERE slug=? AND status='published' AND (publish_at IS NULL OR publish_at<=NOW())",
      [$slug]);
    if ($page) {
      // enforce 301 redirects on changed slugs
      $red = Beluga\Core\Database::i()->one("SELECT to_path FROM redirects WHERE from_path=?", ['/' . $slug]);
      if ($red) { header('Location: ' . $red['to_path'], true, 301); exit; }
      ob_start([Beluga\Core\HTMLMinifier::class, 'minify']);
      require BELUGA_ROOT . '/views/pages/page.php';
      ob_end_flush();
      exit;
    }
  }

  http_response_code(404);
  require BELUGA_ROOT . '/views/errors/404.php';
} catch (Throwable $e) {
  error_log('Beluga error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
  http_response_code(500);
  $errorException = $e;
  require BELUGA_ROOT . '/views/errors/500.php';
}
