<?php
declare(strict_types=1);
use Beluga\Core\{Response, Auth, Audit};

if (Auth::check()) {
  Audit::log('auth.logout', 'user', Auth::id(), []);
}
Auth::logout();
Response::ok(['redirect' => BASE_URL . '/login']);
