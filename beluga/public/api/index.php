<?php
declare(strict_types=1);
/**
 * BELUGA.COM API front controller — every endpoint is server-guarded.
 * All state-changing calls require CSRF token (checked below).
 */
define('BELUGA_ROOT', dirname(__DIR__, 2));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Request, Response, Security, RBAC, Auth, Audit, Database};

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$api = '/' . ltrim((string)preg_replace('#^' . preg_quote(BASE_URL . '/api', '#') . '#', '', $uri), '/');
$method = Request::method();

// CSRF for anything not GET
Security::checkCsrf();

$routes = [
  'POST /auth/login'      => ['auth/login.php'],
  'POST /auth/register'   => ['auth/register.php'],
  'POST /auth/logout'     => ['auth/logout.php'],
  'POST /auth/invite'     => ['auth/invite.php'],        // redeem staff invitation
  'GET  /settings'        => ['settings/get.php'],
  'POST /settings'        => ['settings/update.php'],
  'GET  /homepage'        => ['homepage/get.php'],
  'POST /homepage/save'   => ['homepage/save.php'],
  'POST /pages/save'      => ['pages/save.php'],
  'POST /pages/delete'    => ['pages/delete.php'],
  'POST /pages/rollback'  => ['pages/rollback.php'],
  'POST /nav/save'        => ['nav/save.php'],
  'POST /seo/save'        => ['seo/save.php'],
  'GET  /users'           => ['users/index.php'],
  'POST /users/save'      => ['users/save.php'],
  'POST /users/suspend'   => ['users/suspend.php'],
  'GET  /staff/invite'    => ['staff/invite_create.php'],
  'POST /staff/invite'    => ['staff/invite_create.php'],
  'POST /packages/save'   => ['packages/save.php'],
  'POST /packages/archive'=> ['packages/archive.php'],
  'POST /payments/create' => ['payments/create.php'],
  'GET  /payments'        => ['payments/index.php'],
  'POST /payments/approve'=> ['payments/approve.php'],
  'POST /payments/reject' => ['payments/reject.php'],
  'POST /payments/refund' => ['payments/refund.php'],
  'GET  /listings'        => ['listings/index.php'],
  'POST /listings/save'   => ['listings/save.php'],
  'POST /listings/moderate'=>['listings/moderate.php'],
  'POST /bookings/save'   => ['bookings/save.php'],
  'POST /bookings/status' => ['bookings/status.php'],
  'GET  /chat/messages'   => ['chat/messages.php'],
  'POST /chat/send'       => ['chat/send.php'],
  'POST /escrow/open'     => ['escrow/open.php'],
  'POST /escrow/release'  => ['escrow/release.php'],
  'GET  /notifications'   => ['notifications/index.php'],
  'POST /notifications/read'=>['notifications/read.php'],
  'GET  /system/backup-test'=>['system/backup-test.php'],
];

foreach ($routes as $key => [$file]) {
  [$m, $p] = explode(' ', $key, 2);
  if ($m === $method && $p === $api) {
    require BELUGA_ROOT . '/app/Api/' . $file;
    exit;
  }
}

Response::fail('API endpoint ไม่พบ: ' . $api, 404);
