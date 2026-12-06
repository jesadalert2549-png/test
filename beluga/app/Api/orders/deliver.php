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

if ((int)$order['seller_id'] !== $uid && !Auth::isStaff()) {
  Response::fail('เฉพาะผู้ขายเท่านั้นที่สามารถอัปเดตสถานะจัดส่งสำเร็จได้', 403);
}

if ($order['fulfillment_status'] !== 'shipping') {
  Response::fail('คำสั่งซื้อต้องอยู่ในสถานะกำลังจัดส่งก่อนจึงจะแจ้งจัดส่งสำเร็จได้', 409);
}

// Destination location (approaching buyer destination)
$destLat = 13.7800;
$destLng = 100.5600;

$db->transaction(function () use ($db, $orderId, $order, $destLat, $destLng) {
  $db->q(
    "UPDATE orders SET fulfillment_status='delivered' WHERE id=?",
    [$orderId]
  );

  $db->insert(
    "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name, lat, lng)
     VALUES (?, 'delivered', 'พัสดุจัดส่งถึงปลายทางแล้ว', 'พนักงานนำส่งพัสดุถึงที่อยู่จัดส่งของผู้ซื้อเรียบร้อยแล้ว กรุณาตรวจสอบและกดยืนยันรับสินค้า', 'สาขาปลายทาง / ที่อยู่ผู้รับ', ?, ?)",
    [$orderId, $destLat, $destLng]
  );

  // Notify Buyer and Seller via DealNotifier (Notifications + Chat Room sync)
  DealNotifier::orderDelivered($order);

  Audit::log('order.delivered', 'orders', $orderId, []);
});

Response::ok([
  'status' => 'delivered',
  'message' => 'อัปเดตสถานะเป็นพัสดุจัดส่งสำเร็จแล้ว'
]);
