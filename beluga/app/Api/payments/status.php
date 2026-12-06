<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Request, Response, Database};

if (!Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);
$paymentNo = Request::str('payment_no');
if ($paymentNo === '') Response::fail('ต้องระบุเลขรายการชำระเงิน', 422);

$payment = Database::i()->one(
  "SELECT payment_no, amount, status, reject_reason
   FROM payments WHERE payment_no=? AND user_id=?",
  [$paymentNo, Auth::id()]
);
if (!$payment) Response::fail('ไม่พบรายการชำระเงิน', 404);

Response::ok([
  'payment_no' => $payment['payment_no'],
  'amount' => (float)$payment['amount'],
  'status' => $payment['status'],
  'reject_reason' => $payment['reject_reason'],
]);
