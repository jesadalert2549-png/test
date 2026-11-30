<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('users.suspend');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$status = in_array($payload['status'] ?? '', ['active', 'suspended', 'banned'], true) ? $payload['status'] : null;
$reason = trim((string)($payload['reason'] ?? ''));

if (!$id || !$status) Response::fail('ข้อมูลไม่ครบ', 422);
if ($status !== 'active' && $reason === '') Response::fail('ต้องระบุเหตุผลในการระงับ', 422);
if ($id === Beluga\Core\Auth::id()) Response::fail('ห้ามระงับบัญชีตัวเอง', 403);

Database::i()->q("UPDATE users SET status=? WHERE id=?", [$status, $id]);
Audit::log('users.' . $status, 'user', $id, ['reason' => $reason]);
Response::ok();
