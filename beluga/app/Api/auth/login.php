<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Auth, Security, RBAC, Database};

$email = Request::email('email');
$password = Request::str('password');

if (!$email || $password === '') {
  Response::fail('กรุณากรอกอีเมลและรหัสผ่านให้ครบถ้วน', 422);
}

$result = Auth::login($email, $password);
if (!$result['ok']) {
  Response::fail($result['error'], 401);
}

$user = $result['user'];
Response::ok([
  'redirect' => $user['is_staff'] ? BASE_URL . '/admin' : BASE_URL . '/dashboard',
  'role' => $user['role_code'] ?? 'customer',
]);
