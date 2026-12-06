<?php
declare(strict_types=1);

/**
 * Beluga System Cron Trigger API
 * Accessible via CLI, Admin session, or Secret Token (?token=...)
 */

use Beluga\Core\{Request, Response, Auth, Database};

$token = Request::str('token');
$isAuthorized = false;

// 1. Authorized if Admin with system.status permission
if (Auth::check() && Beluga\Core\RBAC::has('system.status')) {
  $isAuthorized = true;
}

// 2. Authorized if valid token matching APP_KEY
if (!$isAuthorized && $token !== '' && hash_equals(APP_KEY, $token)) {
  $isAuthorized = true;
}

if (!$isAuthorized) {
  Response::fail('Unauthorized cron trigger', 403);
}

require_once BELUGA_ROOT . '/bin/cron_worker.php';

$worker = new CronWorker();
$results = $worker->run();

Response::ok($results);
