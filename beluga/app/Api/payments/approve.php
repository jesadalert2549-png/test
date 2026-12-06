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

try {
  $result = \Beluga\Core\PaymentProcessor::processApproval(
    $paymentId,
    $referenceNo,
    $verifiedAmount,
    $idempotencyKey,
    Beluga\Core\Auth::id(),
    'อนุมัติโดยเจ้าหน้าที่'
  );
  Response::ok(['payment_no' => $result['payment_no'] ?? null, 'duplicate' => $result['duplicate'] ?? false]);
} catch (\InvalidArgumentException $e) {
  Response::fail($e->getMessage(), 422);
} catch (\RuntimeException $e) {
  $code = str_contains($e->getMessage(), 'ไม่พบ') ? 404 : 409;
  Response::fail($e->getMessage(), $code);
} catch (\PDOException $e) {
  if ($e->getCode() === '23000') {
    Response::fail('รายการนี้ถูกประมวลผลไปแล้ว (ป้องกันการอนุมัติซ้ำ)', 409);
  }
  throw $e;
}
