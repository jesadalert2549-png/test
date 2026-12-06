<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Request, Response, Audit, RBAC, DealNotifier};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$payload = Request::jsonBody();
$orderId = (int)($payload['order_id'] ?? 0);

if (!$orderId) {
  Response::fail('ต้องระบุรหัสคำสั่งซื้อ', 422);
}

$order = $db->one("SELECT * FROM orders WHERE id=?", [$orderId]);
if (!$order) {
  Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
}

// Only the buyer may confirm receipt of goods
if ((int)$order['buyer_id'] !== $uid && !Auth::isStaff()) {
  Response::fail('เฉพาะผู้ซื้อเท่านั้นที่สามารถกดยืนยันการรับสินค้าได้', 403);
}

if (!in_array($order['fulfillment_status'], ['shipping', 'delivered'], true)) {
  Response::fail('คำสั่งซื้อนี้ยังไม่ได้จัดส่งหรือเสร็จสิ้นไปแล้ว', 409);
}

$buyerLat = 13.7850;
$buyerLng = 100.5650;

$db->transaction(function () use ($db, $orderId, $order, $buyerLat, $buyerLng, $uid) {
  // Mark fulfillment completed. Note: payout_status remains 'pending' until Admin approves!
  $db->q(
    "UPDATE orders SET fulfillment_status='completed' WHERE id=?",
    [$orderId]
  );

  $db->insert(
    "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name, lat, lng)
     VALUES (?, 'completed', 'ผู้ซื้อตรวจรับสินค้าเรียบร้อยแล้ว', 'ผู้ซื้อได้กดยืนยันการรับสินค้าเรียบร้อย รายการเข้าสู่คิวรอแอดมินอนุมัติโอนเงินและหักคอมมิชชั่น', 'ที่อยู่ผู้รับ', ?, ?)",
    [$orderId, $buyerLat, $buyerLng]
  );

  // Notify Seller and Buyer via DealNotifier (Notifications + Chat Room sync)
  DealNotifier::orderReceived($order);

  Audit::log('order.receive_confirm', 'orders', $orderId, [
    'buyer_id' => $uid,
    'total_amount' => $order['total_amount'],
    'seller_net_amount' => $order['seller_net_amount'],
    'commission_amount' => $order['commission_amount']
  ]);
});

Response::ok([
  'status' => 'completed',
  'message' => 'ยืนยันการรับสินค้าเรียบร้อยแล้ว! ขอบคุณที่ไว้วางใจ Beluga'
]);
