<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Audit, Database, RBAC, Request, Response, Security};

$db = Database::i();

if (Request::method() === 'GET') {
  RBAC::guard('payments.view');
  $paymentId = Request::int('payment_id');
  $payment = $paymentId
    ? $db->one("SELECT slip_path FROM payments WHERE id=?", [$paymentId])
    : null;
  $storedPath = (string)($payment['slip_path'] ?? '');
  if (!preg_match('#^storage/private/payments/[a-f0-9]{48}\.(jpg|png|webp)$#', $storedPath, $matches)) {
    Response::fail('ไม่พบหลักฐานการชำระเงิน', 404);
  }
  $privateRoot = realpath(BELUGA_ROOT . '/storage/private/payments');
  $filePath = realpath(BELUGA_ROOT . '/' . $storedPath);
  if ($privateRoot === false || $filePath === false
    || !str_starts_with($filePath, $privateRoot . DIRECTORY_SEPARATOR)
    || !is_file($filePath)) {
    Response::fail('ไม่พบไฟล์หลักฐานการชำระเงิน', 404);
  }
  $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$matches[1]];
  header('Content-Type: ' . $mime);
  header('Content-Disposition: inline; filename="payment-proof-' . $paymentId . '.' . $matches[1] . '"');
  header('Cache-Control: private, no-store, max-age=0');
  header('X-Content-Type-Options: nosniff');
  readfile($filePath);
  exit;
}

if (Request::method() !== 'POST') Response::fail('Method not allowed', 405);
RBAC::guardUser();

$paymentNo = is_string($_POST['payment_no'] ?? null) ? trim($_POST['payment_no']) : '';
$referenceNo = is_string($_POST['reference_no'] ?? null) ? trim($_POST['reference_no']) : '';
if ($paymentNo === '' || strlen($paymentNo) > 30) Response::fail('เลขรายการชำระเงินไม่ถูกต้อง', 422);
if (mb_strlen($referenceNo) < 3 || mb_strlen($referenceNo) > 100 || preg_match('/[\x00-\x1F\x7F]/', $referenceNo)) {
  Response::fail('กรุณาระบุเลขอ้างอิงการโอน 3–100 ตัวอักษร', 422);
}

$uid = Auth::id();
if (!Security::rateLimit('payment-proof:' . $uid, 10, 300)) {
  Response::fail('ส่งหลักฐานถี่เกินไป กรุณารอสักครู่', 429);
}

$payment = $db->one(
  "SELECT id, status, slip_path FROM payments WHERE payment_no=? AND user_id=?",
  [$paymentNo, $uid]
);
if (!$payment) Response::fail('ไม่พบรายการชำระเงิน', 404);
if (!in_array($payment['status'], ['pending', 'pending_verification'], true)) {
  Response::fail('รายการนี้ไม่สามารถส่งหลักฐานในสถานะปัจจุบันได้', 409);
}

$upload = $_FILES['slip'] ?? null;
$newPath = null;
$newFile = null;
$extension = null;
if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
  $uploadError = filter_var($upload['error'] ?? null, FILTER_VALIDATE_INT);
  if ($uploadError !== UPLOAD_ERR_OK) {
    Response::fail('อัปโหลดหลักฐานไม่สำเร็จ', 422);
  }
  $uploadSize = filter_var($upload['size'] ?? null, FILTER_VALIDATE_INT);
  $temporaryPath = $upload['tmp_name'] ?? null;
  if ($uploadSize === false || $uploadSize < 1 || $uploadSize > 5 * 1024 * 1024) {
    Response::fail('ไฟล์หลักฐานต้องมีขนาดไม่เกิน 5 MB', 422);
  }
  if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
    Response::fail('ไฟล์หลักฐานอัปโหลดไม่ถูกต้อง', 422);
  }

  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
  $imageInfo = @getimagesize($temporaryPath);
  $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  if (!isset($extensions[$mime]) || $imageInfo === false || $imageInfo[0] * $imageInfo[1] > 40000000) {
    Response::fail('รองรับเฉพาะภาพสลิป JPEG, PNG หรือ WebP ที่ถูกต้อง', 415);
  }

  $extension = $extensions[$mime];
  $directory = BELUGA_ROOT . '/storage/private/payments';
  if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
    throw new RuntimeException('Unable to create private payment storage');
  }
  $filename = bin2hex(random_bytes(24)) . '.' . $extension;
  $newFile = $directory . DIRECTORY_SEPARATOR . $filename;
  $newPath = 'storage/private/payments/' . $filename;
  if (!move_uploaded_file($temporaryPath, $newFile)) {
    throw new RuntimeException('Unable to store payment proof');
  }
}

try {
  $result = $db->transaction(function () use ($db, $paymentNo, $uid, $referenceNo, $newPath): array {
    $lockedPayment = $db->one(
      "SELECT id, status, slip_path FROM payments WHERE payment_no=? AND user_id=? FOR UPDATE",
      [$paymentNo, $uid]
    );
    if (!$lockedPayment) return ['error' => 'ไม่พบรายการชำระเงิน', 'status' => 404];
    if (!in_array($lockedPayment['status'], ['pending', 'pending_verification'], true)) {
      return ['error' => 'รายการนี้ไม่สามารถส่งหลักฐานในสถานะปัจจุบันได้', 'status' => 409];
    }

    $oldStatus = $lockedPayment['status'];
    $slipPath = $newPath ?? $lockedPayment['slip_path'];
    $db->q(
      "UPDATE payments SET reference_no=?, slip_path=?, status='pending_verification' WHERE id=?",
      [$referenceNo, $slipPath, $lockedPayment['id']]
    );
    $db->q(
      "INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note)
       VALUES (?, ?, 'pending_verification', ?, ?)",
      [
        $lockedPayment['id'],
        $oldStatus,
        $uid,
        $newPath ? 'ส่งหลักฐานการชำระเงิน' : 'ส่งเลขอ้างอิงการชำระเงิน',
      ]
    );

    return [
      'payment_id' => (int)$lockedPayment['id'],
      'old_slip_path' => $lockedPayment['slip_path'],
      'status' => 'pending_verification',
    ];
  });
} catch (Throwable $error) {
  if ($newFile && is_file($newFile)) unlink($newFile);
  throw $error;
}

if (!empty($result['error'])) {
  if ($newFile && is_file($newFile)) unlink($newFile);
  Response::fail($result['error'], (int)$result['status']);
}

if ($newPath && !empty($result['old_slip_path']) && $result['old_slip_path'] !== $newPath) {
  $oldPath = (string)$result['old_slip_path'];
  if (preg_match('#^storage/private/payments/[a-f0-9]{48}\.(?:jpg|png|webp)$#', $oldPath)) {
    $oldFile = realpath(BELUGA_ROOT . '/' . $oldPath);
    $privateRoot = realpath(BELUGA_ROOT . '/storage/private/payments');
    if ($oldFile !== false && $privateRoot !== false
      && str_starts_with($oldFile, $privateRoot . DIRECTORY_SEPARATOR) && is_file($oldFile)) {
      unlink($oldFile);
    }
  }
}

Audit::log('payment.proof.submit', 'payments', (int)$result['payment_id'], [
  'has_slip' => $newPath !== null || !empty($payment['slip_path']),
]);

// Autonomous Payment Verification: If enabled, instantly approve and provision package
$autoApprovePayment = $db->val(
  "SELECT value_text FROM settings WHERE group_name='system' AND key_name='payment_auto_approve'"
);
if ($autoApprovePayment === '1' || $autoApprovePayment === 'true') {
  try {
    $autoIdempotency = 'auto-' . $paymentNo . '-' . substr(md5($referenceNo ?: $paymentNo), 0, 16);
    \Beluga\Core\PaymentProcessor::processApproval(
      (int)$result['payment_id'],
      $referenceNo ?: ('AUTO-' . time()),
      0.0,
      $autoIdempotency,
      null,
      'อนุมัติอัตโนมัติ (Autonomous Instant Mode)'
    );
    Response::ok(['status' => 'paid', 'auto_approved' => true]);
  } catch (\Throwable $e) {
    error_log('Auto payment approval fallback: ' . $e->getMessage());
  }
}

Response::ok(['status' => 'pending_verification']);
