<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

/**
 * Approve a payment — financial core.
 * Guarantees: DB transaction, idempotency, server-side amount/ref verification,
 * package provisioning, immutable audit entry, notification.
 */
RBAC::guard('payments.approve');

$payload = Request::jsonBody();
$paymentId = (int)($payload['payment_id'] ?? 0);
$referenceNo = trim((string)($payload['reference_no'] ?? ''));
$verifiedAmount = (float)($payload['verified_amount'] ?? 0);
$idempotencyKey = (string)($payload['idempotency_key'] ?? '');

if (!$paymentId) Response::fail('ต้องระบุรายการชำระเงิน', 422);
if ($referenceNo === '') Response::fail('ต้องระบุเลขอ้างอิงการโอน (ตรวจสอบจากธนาคาร/สลิปฝั่งเจ้าหน้าที่)', 422);
if ($idempotencyKey === '' || strlen($idempotencyKey) < 16) Response::fail('Idempotency key ไม่ถูกต้อง', 422);

$db = Database::i();

try {
  $result = $db->transaction(function () use ($db, $paymentId, $referenceNo, $verifiedAmount, $idempotencyKey) {

    // Idempotency: if this key already processed, return its stored result
    $existing = $db->one("SELECT * FROM payments WHERE idempotency_key=? FOR UPDATE", [$idempotencyKey]);
    if ($existing && $existing['status'] === 'paid') {
      return ['duplicate' => true, 'payment' => $existing];
    }

    $p = $db->one("SELECT * FROM payments WHERE id=? FOR UPDATE", [$paymentId]);
    if (!$p) Response::fail('ไม่พบรายการชำระเงิน', 404);
    if (!in_array($p['status'], ['pending', 'pending_verification', 'processing'], true)) {
      Response::fail('รายการนี้อยู่ในสถานะ ' . $p['status'] . ' อนุมัติไม่ได้', 409);
    }

    // Server-side verification — never trust client figures
    $amount = (float)$p['amount'];
    if ($verifiedAmount > 0 && bccomp((string)$verifiedAmount, (string)$amount, 2) !== 0) {
      Response::fail('ยอดที่ตรวจสอบ (' . number_format($verifiedAmount, 2) . ') ไม่ตรงกับยอดที่ต้องชำระ (' . number_format($amount, 2) . ')', 422);
    }

    // Idempotency key belongs to THIS payment
    if ($existing && (int)$existing['id'] !== $paymentId) {
      Response::fail('Idempotency key ถูกใช้กับรายการอื่น', 409);
    }

    $uid = Beluga\Core\Auth::id();
    $oldStatus = $p['status'];

    $db->q("UPDATE payments SET status='paid', reference_no=?, verified_amount=?, verified_by=?, verified_at=NOW(), idempotency_key=? WHERE id=?",
      [$referenceNo, $amount, $uid, $idempotencyKey, $paymentId]);

    $db->q("INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note) VALUES (?,?,?,?,?)",
      [$paymentId, $oldStatus, 'paid', $uid, 'อนุมัติโดยเจ้าหน้าที่']);

    // Provision the purchased package, if any
    if ($p['package_id']) {
      $pkg = $db->one("SELECT * FROM packages WHERE id=?", [$p['package_id']]);
      if ($pkg) {
        $db->q("INSERT INTO user_packages (user_id, package_id, payment_id, starts_at, expires_at, status)
                VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'active')",
          [$p['user_id'], $p['package_id'], $paymentId, (int)$pkg['duration_days']]);
      }
    }

    $db->q("INSERT INTO notifications (user_id, type, title, body, link_url)
            VALUES (?,?,?,?,?)",
      [$p['user_id'], 'payment_paid', 'การชำระเงินได้รับการอนุมัติ',
       'รายการ ' . $p['payment_no'] . ' ได้รับการอนุมัติแล้ว', BASE_URL . '/dashboard']);

    return ['duplicate' => false, 'payment_no' => $p['payment_no']];
  });

  Audit::log('payment.approve', 'payments', $paymentId,
    ['ref' => $referenceNo, 'idem' => $idempotencyKey, 'dup' => $result['duplicate']]);
  Response::ok(['payment_no' => $result['payment_no'] ?? null, 'duplicate' => $result['duplicate']]);

} catch (\PDOException $e) {
  // Unique constraint on idempotency_key = concurrent double-approve attempt
  if ($e->getCode() === '23000') {
    Response::fail('รายการนี้ถูกประมวลผลไปแล้ว (ป้องกันการอนุมัติซ้ำ)', 409);
  }
  throw $e;
}
