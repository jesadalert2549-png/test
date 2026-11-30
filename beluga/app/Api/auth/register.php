<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Security, Database, Audit, Auth};

/**
 * Public User Registration
 * Open to anyone; creates regular buyer/seller accounts (role_id = NULL, is_staff = 0).
 */
$payload = Request::jsonBody();
$email = Request::email('email') ?? filter_var($payload['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
$firstName = trim((string)(Request::input('first_name') ?? ($payload['first_name'] ?? '')));
$lastName = trim((string)(Request::input('last_name') ?? ($payload['last_name'] ?? '')));
$phone = trim((string)(Request::input('phone') ?? ($payload['phone'] ?? '')));
$password = (string)(Request::input('password') ?? ($payload['password'] ?? ''));

if (!$email) Response::fail('อีเมลไม่ถูกต้อง', 422);
if ($firstName === '') Response::fail('กรุณากรอกชื่อ', 422);
if (strlen($password) < 8) Response::fail('รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร', 422);

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!Security::rateLimit('register:' . $ip, 10, 600)) {
  Response::fail('คุณสมัครสมาชิกบ่อยเกินไป กรุณารอ 10 นาที', 429);
}

$db = Database::i();

if ($db->val("SELECT id FROM users WHERE email=?", [$email])) {
  Response::fail('อีเมลนี้ถูกใช้งานแล้ว', 409);
}

$newId = $db->insert(
  "INSERT INTO users (email, password_hash, first_name, last_name, phone, role_id, is_staff, status)
   VALUES (?,?,?,?,?,NULL,0,'active')",
  [$email, Security::hashPassword($password), $firstName, $lastName, $phone]
);

Audit::log('auth.register', 'user', $newId, ['email' => $email]);

// Auto login after successful registration
$_SESSION['uid'] = $newId;
$_SESSION['role_id'] = null;
$_SESSION['is_staff'] = false;
$_SESSION['login_at'] = time();
$_SESSION['last_activity'] = time();
unset($_SESSION['csrf']);

Response::ok([
  'id' => $newId,
  'redirect' => BASE_URL . '/dashboard'
]);
