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

// Signed integration webhooks, payment webhooks, and cron triggers use their own authentication instead of browser CSRF.
$csrfExempt = ['/integrations/inbound', '/payments/webhook', '/system/cron-run'];
if (!($method === 'POST' && in_array($api, $csrfExempt, true))) Security::checkCsrf();

// Release session lock for GET/Read-only API requests so background polling NEVER blocks concurrent page views
if ($method === 'GET') {
  Auth::releaseSessionLock();
}

$routes = [
  'POST /auth/login'      => ['auth/login.php'],
  'POST /auth/social'     => ['auth/social.php'],
  'POST /auth/register'   => ['auth/register.php'],
  'POST /auth/logout'     => ['auth/logout.php'],
  'POST /auth/invite'      => ['auth/invite.php'],        // redeem staff invitation
  'POST /auth/forgot-password' => ['auth/forgot-password.php'],
  'GET  /settings'        => ['settings/get.php'],
  'POST /settings'        => ['settings/update.php'],
  'GET  /homepage'        => ['homepage/get.php'],
  'GET  /homepage/stats'  => ['homepage/stats.php'],
  'POST /homepage/save'   => ['homepage/save.php'],
  'POST /pages/save'      => ['pages/save.php'],
  'POST /pages/delete'    => ['pages/delete.php'],
  'POST /pages/rollback'  => ['pages/rollback.php'],
  'POST /nav/save'        => ['nav/save.php'],
  'POST /seo/save'        => ['seo/save.php'],
  'GET  /users'           => ['users/index.php'],
  'POST /users/save'      => ['users/save.php'],
  'POST /users/suspend'   => ['users/suspend.php'],
  'POST /users/delete'    => ['users/delete.php'],
  'GET  /staff/invite'    => ['staff/invite_create.php'],
  'POST /staff/invite'    => ['staff/invite_create.php'],
  'POST /staff/assign-category' => ['admin/assign_category.php'],
  'POST /packages/save'   => ['packages/save.php'],
  'POST /packages/activate' => ['packages/activate.php'],
  'POST /packages/archive'=> ['packages/archive.php'],
  'POST /payments/create' => ['payments/create.php'],
  'GET  /payments/status' => ['payments/status.php'],
  'GET  /payments/proof' => ['payments/proof.php'],
  'POST /payments/proof' => ['payments/proof.php'],
  'GET  /payments'        => ['payments/index.php'],
  'POST /payments/approve'=> ['payments/approve.php'],
  'POST /payments/webhook'=> ['payments/webhook.php'],
  'POST /payments/reject' => ['payments/reject.php'],
  'POST /payments/refund' => ['payments/refund.php'],
  'GET  /listings'        => ['listings/index.php'],
  'POST /listings/save'   => ['listings/save.php'],
  'POST /listings/boost'  => ['listings/boost.php'],
  'POST /listings/favorite' => ['listings/favorite.php'],
  'GET  /compare/listings' => ['listings/compare.php'],
  'POST /verifications/submit' => ['verifications/submit.php'],
  'POST /verifications/submit-trust' => ['verifications/submit_trust.php'],
  'GET  /verifications/file' => ['verifications/file.php'],
  'GET  /verifications' => ['verifications/index.php'],
  'POST /verifications/review' => ['verifications/review.php'],
  'POST /profile/avatar' => ['profile/avatar.php'],
  'GET  /inbox' => ['inbox/index.php'],
  'GET  /admin/inbox' => ['admin/inbox.php'],
  'POST /integrations/configure' => ['integrations/configure.php'],
  'POST /integrations/inbound' => ['integrations/inbound.php'],
  'POST /listings/moderate'=>['listings/moderate.php'],
  'POST /bookings/save'   => ['bookings/save.php'],
  'POST /bookings/status' => ['bookings/status.php'],
  'GET  /chat/messages'   => ['chat/messages.php'],
  'POST /chat/send'       => ['chat/send.php'],
  'GET  /chat/attachment' => ['chat/attachment.php'],
  'POST /escrow/open'     => ['escrow/open.php'],
  'POST /escrow/release'  => ['escrow/release.php'],
  'GET  /notifications'   => ['notifications/index.php'],
  'POST /notifications/read'=>['notifications/read.php'],
  'GET  /system/live-traffic' => ['system/live_traffic.php'],
  'POST /admin/traffic/settings' => ['admin/traffic_settings.php'],
  'GET  /system/backup-test'=>['system/backup-test.php'],
  'GET  /system/cron-run' => ['system/cron.php'],
  'POST /system/cron-run' => ['system/cron.php'],
  'POST /categories/toggle'=> ['categories/toggle.php'],
  'POST /categories/save'  => ['categories/save.php'],
  'GET  /categories/attributes' => ['categories/attributes.php'],
  'POST /categories/attributes/save' => ['categories/attributes_save.php'],
  'POST /orders/create'   => ['orders/create.php'],
  'POST /orders/ship'     => ['orders/ship.php'],
  'POST /orders/deliver'  => ['orders/deliver.php'],
  'POST /orders/receive'  => ['orders/receive.php'],
  'GET  /orders/track'    => ['orders/track.php'],
  'POST /orders/proof'    => ['orders/proof.php'],
  'GET  /orders/proof'    => ['orders/proof.php'],
  'POST /admin/orders/payout' => ['orders/payout.php'],
  'POST /media/upload'    => ['media/upload.php'],
  'POST /media/admin-upload' => ['media/admin_upload.php'],
  'POST /payments/accounts/save' => ['payments/accounts_save.php'],
  'POST /payments/accounts/action' => ['payments/accounts_action.php'],
  // ---- Issue Reports & Money Dispute Center ----
  'GET  /issues'          => ['issues/index.php'],
  'GET  /issues/detail'   => ['issues/detail.php'],
  'POST /issues/create'   => ['issues/create.php'],
  'POST /issues/comment'  => ['issues/comment.php'],
  'POST /issues/status'   => ['issues/status.php'],
  'POST /issues/assign'   => ['issues/assign.php'],
  'POST /issues/money-action' => ['issues/money_action.php'],
  'GET  /issues/file'     => ['issues/file.php'],
];

foreach ($routes as $key => [$file]) {
  [$m, $p] = preg_split('/\s+/', trim($key), 2);
  if ($m === $method && $p === $api) {
    require BELUGA_ROOT . '/app/Api/' . $file;
    exit;
  }
}

Response::fail('API endpoint ไม่พบ: ' . $api, 404);
