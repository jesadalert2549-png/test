<?php
declare(strict_types=1);
use Beluga\Core\{RBAC, Database, Request, Response, Auth, Audit};

RBAC::guard('verifications.review');
$payload = Request::jsonBody();
$id = filter_var($payload['id'] ?? 0, FILTER_VALIDATE_INT);
$decision = (string)($payload['decision'] ?? '');
$reason = trim((string)($payload['reason'] ?? ''));
if (!$id || !in_array($decision, ['approved', 'rejected'], true)) Response::fail('ข้อมูลการตรวจสอบไม่ถูกต้อง', 422);
if ($decision === 'rejected' && mb_strlen($reason) < 5) Response::fail('กรุณาระบุเหตุผลการปฏิเสธอย่างน้อย 5 ตัวอักษร', 422);
if (mb_strlen($reason) > 500) Response::fail('เหตุผลยาวเกิน 500 ตัวอักษร', 422);

$db = Database::i();
$db->transaction(function () use ($db, $id, $decision, $reason): void {
  $row = $db->one('SELECT id, user_id, status FROM user_verifications WHERE id=? FOR UPDATE', [$id]);
  if (!$row) Response::fail('ไม่พบคำขอยืนยันตัวตน', 404);
  if ($row['status'] !== 'pending') Response::fail('คำขอนี้ได้รับการตรวจสอบแล้ว', 409);
  $db->q(
    'UPDATE user_verifications SET status=?, review_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?',
    [$decision, $reason, Auth::id(), $id]
  );
  Audit::log('verification.' . $decision, 'user_verifications', (int)$id, [
    'subject_user_id' => (int)$row['user_id'],
    'reason' => $reason,
  ]);
});
Response::ok(['id' => (int)$id, 'status' => $decision]);
