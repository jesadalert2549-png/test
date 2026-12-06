<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Request, Response, Audit, RBAC, DealNotifier};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$payload = Request::jsonBody();
$orderId = (int)($payload['order_id'] ?? 0);
$courierName = trim((string)($payload['courier_name'] ?? ''));
$trackingNo = trim((string)($payload['tracking_no'] ?? ''));

if (!$orderId) {
  Response::fail('ต้องระบุรหัสคำสั่งซื้อ', 422);
}

if ($courierName === '' || $trackingNo === '') {
  Response::fail('กรุณาระบุบริษัทขนส่งและเลขพัสดุ (Tracking No.)', 422);
}

$order = $db->one("SELECT * FROM orders WHERE id=?", [$orderId]);
if (!$order) {
  Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
}

// Only the seller or staff can mark as shipping
if ((int)$order['seller_id'] !== $uid && !Auth::isStaff()) {
  Response::fail('เฉพาะผู้ขายเท่านั้นที่สามารถอัปเดตการจัดส่งได้', 403);
}

if ($order['fulfillment_status'] !== 'pending') {
  Response::fail('คำสั่งซื้อนี้อยู่ในสถานะจัดส่งแล้วหรือเสร็จสิ้นแล้ว', 409);
}

// Default Seller origin location (e.g. Bangkok distribution or seller province)
$sellerOriginLat = 13.7367;
$sellerOriginLng = 100.5231;

$db->transaction(function () use ($db, $orderId, $order, $courierName, $trackingNo, $sellerOriginLat, $sellerOriginLng, $uid) {
  $db->q(
    "UPDATE orders SET courier_name=?, tracking_no=?, fulfillment_status='shipping' WHERE id=?",
    [$courierName, $trackingNo, $orderId]
  );

  $db->insert(
    "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name, lat, lng)
     VALUES (?, 'shipping', 'ผู้ขายจัดส่งพัสดุแล้ว', ?, ?, ?, ?)",
    [
      $orderId,
      "พัสดุถูกส่งมอบให้ {$courierName} เรียบร้อยแล้ว เลขติดตามพัสดุ: {$trackingNo}",
      "ศูนย์กระจายสินค้า {$courierName} ต้นทาง",
      $sellerOriginLat,
      $sellerOriginLng
    ]
  );

  // Notify Buyer and Seller via DealNotifier (Notifications + Chat Room sync)
  DealNotifier::orderShipped($order, $courierName, $trackingNo);

  Audit::log('order.shipping', 'orders', $orderId, [
    'courier_name' => $courierName,
    'tracking_no' => $trackingNo
  ]);
});

Response::ok([
  'status' => 'shipping',
  'courier_name' => $courierName,
  'tracking_no' => $trackingNo,
  'message' => 'บันทึกเลขพัสดุและเปลี่ยนสถานะเป็นกำลังจัดส่งเรียบร้อย'
]);
