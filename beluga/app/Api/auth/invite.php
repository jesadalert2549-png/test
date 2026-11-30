<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Security, Database, Audit};

/**
 * Redeem a one-time staff invitation code.
 * Raw code is never stored — we verify against code_hash only.
 */
$code  = Request::str('code');
$email = Request::email('email');
$password = Request::str('password');
$firstName = Request::str('first_name');
$lastName = Request::str('last_name');

if ($code === '' || !$email || strlen($password) < 8) {
  Response::fail('ข้อมูลไม่ครบ หรือรหัสผ่านสั้นกว่า 8 ตัวอักษร', 422);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!Security::rateLimit('invite:' . $ip, 5, 600)) {
  Response::fail('พยายามหลายครั้งเกินไป ลองอีกครั้งใน 10 นาที', 429);
}

$codeHash = hash('sha256', $code . APP_KEY);
$db = Database::i();

$inv = $db->one(
  "SELECT * FROM staff_invitations WHERE code_hash=? FOR UPDATE", [$codeHash]);

if (!$inv) Response::fail('รหัสเชิญไม่ถูกต้อง', 404);
if ($inv['used_count'] >= $inv['max_uses']) Response::fail('รหัสเชิญนี้ถูกใช้ไปแล้ว', 410);
if (strtotime((string)$inv['expires_at']) < time()) Response::fail('รหัสเชิญหมดอายุแล้ว', 410);
if ($db->val("SELECT id FROM users WHERE email=?", [$email])) {
  Response::fail('อีเมลนี้มีบัญชีอยู่แล้ว', 409);
}

$userId = $db->transaction(function () use ($db, $inv, $email, $password, $firstName, $lastName) {
  $uid = $db->insert(
    "INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_staff, status)
     VALUES (?,?,?,?,?,1,'active')",
    [$email, Security::hashPassword($password), $firstName, $lastName, (int)$inv['role_id']]
  );
  $db->q(
    "UPDATE staff_invitations SET used_count=used_count+1, used_by=?, used_at=NOW()
     WHERE id=? AND used_count < max_uses",
    [$uid, $inv['id']]
  );
  return $uid;
});

Audit::log('staff.redeem_invite', 'user', $userId, ['invitation_id' => (int)$inv['id']]);
Response::ok(['redirect' => BASE_URL . '/admin']);
