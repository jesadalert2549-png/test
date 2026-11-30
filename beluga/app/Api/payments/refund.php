<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('payments.refund');

$payload = Request::jsonBody();
$paymentId = (int)($payload['payment_id'] ?? 0);
$reason = trim((string)($payload['reason'] ?? ''));
if (!$paymentId || mb_strlen($reason) < 5) Response::fail('ต้องระบุรายการและเหตุผล', 422);

$db = Database::i();
$db->transaction(function () use ($db, $paymentId, $reason) {
  $p = $db->one("SELECT * FROM payments WHERE id=? FOR UPDATE", [$paymentId]);
  if (!$p) Response::fail('ไม่พบรายการ', 404);
  if ($p['status'] !== 'paid') Response::fail('คืนเงินได้เฉพาะรายการที่จ่ายแล้ว', 409);

  $uid = Beluga\Core\Auth::id();
  $db->q("UPDATE payments SET status='refunded' WHERE id=?", [$paymentId]);
  $db->q("INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note) VALUES (?,?,?,?,?)",
    [$paymentId, 'paid', 'refunded', $uid, $reason]);
  // Cancel active user package from this payment
  $db->q("UPDATE user_packages SET status='cancelled' WHERE payment_id=? AND status='active'", [$paymentId]);
  $db->q("INSERT INTO notifications (user_id, type, title, body) VALUES (?,?,?,?)",
    [$p['user_id'], 'payment_refunded', 'มีการคืนเงิน', 'รายการ ' . $p['payment_no'] . ': ' . $reason]);
});

Audit::log('payment.refund', 'payments', $paymentId, ['reason' => $reason]);
Response::ok();
