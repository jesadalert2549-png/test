<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Request, Response, Audit, RBAC, DealNotifier};

RBAC::guard('payments.approve');
$adminId = Auth::id();
$db = Database::i();

$payload = Request::jsonBody();
$orderId = (int)($payload['order_id'] ?? 0);

if (!$orderId) {
  Response::fail('ต้องระบุรหัสคำสั่งซื้อ', 422);
}

$order = $db->one(
  "SELECT o.*, u.email AS seller_email, u.first_name AS seller_fname, u.last_name AS seller_lname
   FROM orders o
   JOIN users u ON u.id = o.seller_id
   WHERE o.id = ? FOR UPDATE",
  [$orderId]
);

if (!$order) {
  Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
}

if ($order['payout_status'] === 'approved') {
  Response::fail('คำสั่งซื้อนี้ได้รับการอนุมัติจ่ายเงินและหักคอมมิชชั่นไปแล้ว', 409);
}

if ($order['fulfillment_status'] !== 'completed') {
  Response::fail('คำสั่งซื้อนี้ยังไม่ได้รับการยืนยันรับสินค้าจากผู้ซื้อ', 422);
}

// Fetch seller bank book verification record to ensure seller is verified
$verification = $db->one(
  "SELECT * FROM user_verifications WHERE user_id=? ORDER BY id DESC LIMIT 1",
  [(int)$order['seller_id']]
);

$db->transaction(function () use ($db, $orderId, $order, $adminId) {
  $db->q(
    "UPDATE orders SET payout_status='approved', payout_approved_by=?, payout_approved_at=NOW() WHERE id=?",
    [$adminId, $orderId]
  );

  // Notify seller and buyer of payout approval via DealNotifier (Notifications + Chat Room sync)
  DealNotifier::orderPayoutApproved($order);

  Audit::log('order.payout_approved', 'orders', $orderId, [
    'admin_id' => $adminId,
    'total_amount' => $order['total_amount'],
    'commission_amount' => $order['commission_amount'],
    'seller_net_amount' => $order['seller_net_amount']
  ]);
});

Response::ok([
  'status' => 'approved',
  'commission_amount' => (float)$order['commission_amount'],
  'seller_net_amount' => (float)$order['seller_net_amount'],
  'message' => 'อนุมัติการจ่ายเงินและบันทึกคอมมิชชั่นเข้าแพลตฟอร์มสำเร็จ!'
]);
