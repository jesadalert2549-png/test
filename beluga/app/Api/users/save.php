<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit, Security};

RBAC::guard('users.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$email = Request::email('email') ?? ($payload['email'] ?? null);
$firstName = trim((string)($payload['first_name'] ?? ''));
$lastName = trim((string)($payload['last_name'] ?? ''));
$phone = trim((string)($payload['phone'] ?? ''));
$password = (string)($payload['password'] ?? '');
$roleId = isset($payload['role_id']) && $payload['role_id'] !== '' ? (int)$payload['role_id'] : null;

if (!$email) Response::fail('อีเมลไม่ถูกต้อง', 422);
if ($firstName === '') Response::fail('กรุณากรอกชื่อ', 422);

$db = Database::i();
$uid = Beluga\Core\Auth::id();

if ($id > 0) {
  $old = $db->one("SELECT * FROM users WHERE id=?", [$id]);
  if (!$old) Response::fail('ไม่พบผู้ใช้', 404);
  RBAC::assertNotSelfRoleChange($id, $roleId);   // no self-elevation

  $db->transaction(function () use ($db, $id, $email, $firstName, $lastName, $phone, $password, $roleId) {
    $db->q("UPDATE users SET email=?, first_name=?, last_name=?, phone=? WHERE id=?",
      [$email, $firstName, $lastName, $phone, $id]);
    $db->q("UPDATE users SET role_id=?, is_staff=? WHERE id=?", [$roleId, $roleId ? 1 : 0, $id]);
    if ($password !== '') {
      if (strlen($password) < 8) Response::fail('รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร', 422);
      $db->q("UPDATE users SET password_hash=? WHERE id=?", [Security::hashPassword($password), $id]);
    }
  });
  Audit::log('users.update', 'user', $id, ['role_changed' => $old['role_id'] != $roleId, 'password_reset' => $password !== '']);
  Response::ok(['id' => $id]);
} else {
  if (strlen($password) < 8) Response::fail('รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร', 422);
  if ($db->val("SELECT id FROM users WHERE email=?", [$email])) Response::fail('อีเมลนี้ถูกใช้แล้ว', 409);
  $newId = $db->insert(
    "INSERT INTO users (email, password_hash, first_name, last_name, phone, role_id, is_staff)
     VALUES (?,?,?,?,?,?,?)",
    [$email, Security::hashPassword($password), $firstName, $lastName, $phone, $roleId, $roleId ? 1 : 0]);
  Audit::log('users.create', 'user', $newId, ['email' => $email]);
  Response::ok(['id' => $newId]);
}
