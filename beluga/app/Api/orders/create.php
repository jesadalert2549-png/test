<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Request, Response, Audit, RBAC, DealNotifier};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$payload = Request::jsonBody();
$listingId = (int)($payload['listing_id'] ?? 0);
$shippingName = trim((string)($payload['shipping_name'] ?? ''));
$shippingPhone = trim((string)($payload['shipping_phone'] ?? ''));
$shippingAddress = trim((string)($payload['shipping_address'] ?? ''));
$paymentMethod = trim((string)($payload['payment_method'] ?? 'qr_promptpay'));
$orderNotes = trim((string)($payload['order_notes'] ?? ''));

if (!$listingId) {
  Response::fail('ไม่พบรหัสสินค้าที่ต้องการสั่งซื้อ', 422);
}

if ($shippingAddress === '') {
  Response::fail('กรุณาระบุที่อยู่สำหรับจัดส่งสินค้า', 422);
}

$listing = $db->one("SELECT * FROM listings WHERE id=? AND status='active'", [$listingId]);
if (!$listing) {
  Response::fail('สินค้านี้ไม่พร้อมจำหน่ายหรือถูกปิดไปแล้ว', 404);
}

if ((int)$listing['user_id'] === $uid) {
  Response::fail('คุณไม่สามารถสั่งซื้อสินค้าของตัวเองได้', 422);
}

// User details fallback
if ($shippingName === '') {
  $user = Auth::user();
  $shippingName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
  if ($shippingName === '') $shippingName = 'ผู้สั่งซื้อ Beluga';
}

$totalAmount = (float)$listing['price'];
$commissionRate = 5.00; // 5% Platform fee
$commissionAmount = round($totalAmount * ($commissionRate / 100), 2);
$sellerNetAmount = round($totalAmount - $commissionAmount, 2);

$orderNo = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

$orderId = $db->transaction(function () use (
  $db, $orderNo, $listingId, $uid, $listing, $totalAmount,
  $commissionRate, $commissionAmount, $sellerNetAmount,
  $shippingName, $shippingPhone, $shippingAddress, $paymentMethod, $orderNotes
): int {
  $id = $db->insert(
    "INSERT INTO orders 
      (order_no, listing_id, buyer_id, seller_id, total_amount, commission_rate, commission_amount, seller_net_amount,
       shipping_name, shipping_phone, shipping_address, order_notes, payment_status, payment_method, fulfillment_status, payout_status, paid_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paid', ?, 'pending', 'pending', NOW())",
    [
      $orderNo, $listingId, $uid, (int)$listing['user_id'], $totalAmount,
      $commissionRate, $commissionAmount, $sellerNetAmount,
      $shippingName, $shippingPhone, $shippingAddress, $orderNotes, $paymentMethod
    ]
  );

  // Initial tracking event: Order Paid & Waiting for Seller to Ship
  $db->insert(
    "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name, lat, lng)
     VALUES (?, 'order_created', 'ชำระเงินสำเร็จแล้ว', 'ระบบได้รับยอดชำระเงินเรียบร้อย รอผู้ขายเตรียมจัดส่งสินค้า', 'ศูนย์กลาง Beluga Platform', 13.7563, 100.5018)",
    [$id]
  );

  // Send Dual-Party Deal Notification and insert system card into Chat Room
  $createdOrder = [
    'id' => $id,
    'order_no' => $orderNo,
    'listing_id' => $listingId,
    'buyer_id' => $uid,
    'seller_id' => (int)$listing['user_id'],
    'total_amount' => $totalAmount,
    'seller_net_amount' => $sellerNetAmount,
    'shipping_name' => $shippingName,
    'shipping_phone' => $shippingPhone
  ];
  DealNotifier::orderCreated($createdOrder, $listing);

  Audit::log('order.created', 'orders', $id, [
    'order_no' => $orderNo,
    'total_amount' => $totalAmount,
    'commission_amount' => $commissionAmount,
    'seller_net_amount' => $sellerNetAmount
  ]);

  return $id;
});

Response::ok([
  'order_id' => $orderId,
  'order_no' => $orderNo,
  'total_amount' => $totalAmount,
  'commission_amount' => $commissionAmount,
  'seller_net_amount' => $sellerNetAmount,
  'redirect_url' => BASE_URL . '/orders/detail?order_no=' . urlencode($orderNo),
  'message' => 'สร้างคำสั่งซื้อและบันทึกการชำระเงินเรียบร้อยแล้ว'
]);
