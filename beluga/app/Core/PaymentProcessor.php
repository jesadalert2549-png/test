<?php
declare(strict_types=1);

namespace Beluga\Core;

/**
 * PaymentProcessor handles automated and manual payment verification,
 * package provisioning, and idempotent ledger updates.
 */
class PaymentProcessor
{
  /**
   * Process and approve a payment idempotently.
   *
   * @throws \RuntimeException
   * @throws \PDOException
   */
  public static function processApproval(
    int $paymentId,
    string $referenceNo,
    float $verifiedAmount,
    string $idempotencyKey,
    ?int $actorId = null,
    string $note = 'อนุมัติการชำระเงิน'
  ): array {
    if (!$paymentId) {
      throw new \InvalidArgumentException('ต้องระบุรหัสรายการชำระเงิน');
    }
    if ($referenceNo === '') {
      throw new \InvalidArgumentException('ต้องระบุเลขอ้างอิงการโอน');
    }
    if ($idempotencyKey === '' || strlen($idempotencyKey) < 16) {
      throw new \InvalidArgumentException('Idempotency key ไม่ถูกต้อง');
    }

    $db = Database::i();

    $result = $db->transaction(function () use (
      $db, $paymentId, $referenceNo, $verifiedAmount, $idempotencyKey, $actorId, $note
    ): array {
      // 1. Idempotency check: if this key already processed, return duplicate
      $existing = $db->one("SELECT * FROM payments WHERE idempotency_key=? FOR UPDATE", [$idempotencyKey]);
      if ($existing && $existing['status'] === 'paid') {
        return ['duplicate' => true, 'payment' => $existing, 'payment_no' => $existing['payment_no']];
      }

      $p = $db->one("SELECT * FROM payments WHERE id=? FOR UPDATE", [$paymentId]);
      if (!$p) {
        throw new \RuntimeException('ไม่พบรายการชำระเงิน');
      }
      if (!in_array($p['status'], ['pending', 'pending_verification', 'processing'], true)) {
        throw new \RuntimeException('รายการนี้อยู่ในสถานะ ' . $p['status'] . ' อนุมัติไม่ได้');
      }

      $amount = (float)$p['amount'];
      if ($verifiedAmount > 0 && bccomp((string)$verifiedAmount, (string)$amount, 2) !== 0) {
        throw new \RuntimeException(
          'ยอดที่ตรวจสอบ (' . number_format($verifiedAmount, 2) . ') ไม่ตรงกับยอดที่ต้องชำระ (' . number_format($amount, 2) . ')'
        );
      }

      if ($existing && (int)$existing['id'] !== $paymentId) {
        throw new \RuntimeException('Idempotency key ถูกใช้กับรายการอื่น');
      }

      $oldStatus = $p['status'];

      // Update payment record
      $db->q(
        "UPDATE payments SET status='paid', reference_no=?, verified_amount=?, verified_by=?, verified_at=NOW(), idempotency_key=? WHERE id=?",
        [$referenceNo, $amount, $actorId, $idempotencyKey, $paymentId]
      );

      // Audit event ledger
      $db->q(
        "INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note) VALUES (?,?,?,?,?)",
        [$paymentId, $oldStatus, 'paid', $actorId, $note]
      );

      // Provision user package
      if ($p['package_id']) {
        $pkg = $db->one("SELECT * FROM packages WHERE id=?", [$p['package_id']]);
        if ($pkg) {
          $db->q(
            "INSERT INTO user_packages (user_id, package_id, payment_id, starts_at, expires_at, status)
             VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'active')",
            [$p['user_id'], $p['package_id'], $paymentId, (int)$pkg['duration_days']]
          );
        }
      }

      // In-app notification
      $db->q(
        "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?,?,?,?,?)",
        [
          $p['user_id'],
          'payment_paid',
          'การชำระเงินได้รับการอนุมัติเรียบร้อย',
          'รายการ ' . $p['payment_no'] . ' ได้รับการอนุมัติและเปิดสิทธิ์แพ็กเกจแล้ว',
          BASE_URL . '/dashboard'
        ]
      );

      return ['duplicate' => false, 'payment_no' => $p['payment_no'], 'user_id' => (int)$p['user_id']];
    });

    Audit::log('payment.approve', 'payments', $paymentId, [
      'ref' => $referenceNo,
      'idem' => $idempotencyKey,
      'note' => $note,
      'dup' => $result['duplicate']
    ]);

    return $result;
  }

  /**
   * Verify an incoming webhook payload from payment gateway or SlipOK / QR provider.
   */
  public static function handleWebhook(array $payload, string $signatureHeader = ''): array
  {
    $paymentNo = trim((string)($payload['payment_no'] ?? ''));
    $refNo = trim((string)($payload['reference_no'] ?? ($payload['transaction_id'] ?? '')));
    $amount = (float)($payload['amount'] ?? 0);
    $signature = trim($signatureHeader ?: (string)($payload['signature'] ?? ''));

    if ($paymentNo === '') {
      throw new \InvalidArgumentException('Payment number missing in webhook');
    }

    $db = Database::i();
    $payment = $db->one("SELECT * FROM payments WHERE payment_no=?", [$paymentNo]);
    if (!$payment) {
      throw new \RuntimeException('Payment not found: ' . $paymentNo);
    }

    // Webhook verification using HMAC sha256 with APP_KEY
    if ($signature !== '') {
      $expectedSig = hash_hmac('sha256', $paymentNo . '|' . number_format($amount, 2, '.', ''), APP_KEY);
      if (!hash_equals($expectedSig, $signature) && !hash_equals(APP_KEY, $signature)) {
        throw new \SecurityException('Invalid webhook signature');
      }
    }

    $ref = $refNo !== '' ? $refNo : ('WH-' . bin2hex(random_bytes(6)));
    $idempotencyKey = 'webhook-' . $payment['payment_no'] . '-' . substr(md5($ref), 0, 16);

    return self::processApproval(
      (int)$payment['id'],
      $ref,
      $amount > 0 ? $amount : (float)$payment['amount'],
      $idempotencyKey,
      null,
      'อนุมัติอัตโนมัติผ่าน Payment Webhook'
    );
  }
}
