<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('staff.invite');

$payload = Request::jsonBody();
$roleId = Request::int('role_id') ?: (int)($payload['role_id'] ?? 0);
$expiresInHours = min(max((int)(Request::input('expires_hours') ?? ($payload['expires_hours'] ?? 48)), 1), 168);
$email = Request::email('email') ?? filter_var($payload['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null;

if (!$roleId) Response::fail('ต้องเลือกบทบาท', 422);
if (!Database::i()->val("SELECT id FROM roles WHERE id=?", [$roleId])) Response::fail('ไม่พบบทบาทนี้', 404);

// One-time, random, hashed code
$rawCode = 'BLG-' . bin2hex(random_bytes(10));
$codeHash = hash('sha256', $rawCode . APP_KEY);

$id = Database::i()->insert(
  "INSERT INTO staff_invitations (code_hash, role_id, created_by, email, max_uses, expires_at)
   VALUES (?,?,?,?,1, DATE_ADD(NOW(), INTERVAL ? HOUR))",
  [$codeHash, $roleId, Beluga\Core\Auth::id(), $email ?: '', $expiresInHours]
);

Audit::log('staff.create_invite', 'staff_invitations', $id, ['role_id' => $roleId]);

// Return raw code ONCE — never stored in plaintext
Response::ok(['code' => $rawCode, 'expires_at' => date('c', strtotime("+$expiresInHours hours"))]);
