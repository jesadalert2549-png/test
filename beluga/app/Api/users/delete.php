<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit, Auth};

RBAC::guard('users.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);

if (!$id) {
  Response::fail('ข้อมูลไม่ถูกต้อง', 422);
}

if ($id === (int)Auth::id()) {
  Response::fail('ห้ามลบบัญชีของตัวเอง', 403);
}

$db = Database::i();
$user = $db->one("SELECT * FROM users WHERE id=?", [$id]);
if (!$user) {
  Response::fail('ไม่พบผู้ใช้ในระบบ', 404);
}

// Founder Protection: cannot delete founder account
if ($user['role_id'] == 1 || $user['email'] === 'founder@beluga.com') {
  Response::fail('ไม่สามารถลบบัญชีผู้ก่อตั้ง (Founder) ได้', 403);
}

try {
  $db->transaction(function() use ($db, $id) {
    // Delete related user sessions
    $db->q("DELETE FROM user_sessions WHERE user_id=?", [$id]);
    // Delete user (Foreign keys configured as ON DELETE CASCADE/SET NULL will handle dependencies)
    $db->q("DELETE FROM users WHERE id=?", [$id]);
  });

  Audit::log('users.delete', 'user', $id, [
    'email' => $user['email'],
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'role_id' => $user['role_id'],
  ]);

  Response::ok(['id' => $id]);
} catch (\Throwable $e) {
  Response::fail('ไม่สามารถลบผู้ใช้ได้เนื่องจากมีข้อมูลธุรกรรมที่ผูกไว้: ' . $e->getMessage(), 500);
}
