<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('payments.reject');

$payload = Request::jsonBody();
$paymentId = (int)($payload['payment_id'] ?? 0);
$reason = trim((string)($payload['reason'] ?? ''));

if (!$paymentId) Response::fail('ต้องระบุรายการ', 422);
if (mb_strlen($reason) < 5) Response::fail('ต้องระบุเหตุผลการปฏิเสธ (อย่างน้อย 5 ตัวอักษร)', 422); // forced reason

$db = Database::i();
$db->transaction(function () use ($db, $paymentId, $reason) {
  $p = $db->one("SELECT * FROM payments WHERE id=? FOR UPDATE", [$paymentId]);
  if (!$p) Response::fail('ไม่พบรายการ', 404);
  if (!in_array($p['status'], ['pending', 'pending_verification', 'processing'], true)) {
    Response::fail('รายการอยู่ในสถานะ ' . $p['status'] . ' ปฏิเสธไม่ได้', 409);
  }
  $uid = Beluga\Core\Auth::id();
  $db->q("UPDATE payments SET status='rejected', reject_reason=?, verified_by=? WHERE id=?", [$reason, $uid, $paymentId]);
  $db->q("INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note) VALUES (?,?,?,?,?)",
    [$paymentId, $p['status'], 'rejected', $uid, $reason]);
  $db->q("INSERT INTO notifications (user_id, type, title, body) VALUES (?,?,?,?)",
    [$p['user_id'], 'payment_rejected', 'การชำระเงินถูกปฏิเสธ',
     'รายการ ' . $p['payment_no'] . ': ' . $reason]);
});

Audit::log('payment.reject', 'payments', $paymentId, ['reason' => $reason]);
Response::ok();
