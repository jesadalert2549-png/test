<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Request, Response, RBAC};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$orderId = Request::int('order_id');
$orderNo = Request::str('order_no');

$where = "WHERE 1=1";
$params = [];

if ($orderId > 0) {
  $where .= " AND o.id = ?";
  $params[] = $orderId;
} elseif ($orderNo !== '') {
  $where .= " AND o.order_no = ?";
  $params[] = $orderNo;
} else {
  Response::fail('ต้องระบุ order_id หรือ order_no', 422);
}

$order = $db->one(
  "SELECT o.*, l.title AS listing_title, l.price AS listing_price,
          c.name_th AS category_name,
          ub.first_name AS buyer_fname, ub.last_name AS buyer_lname, ub.email AS buyer_email,
          us.first_name AS seller_fname, us.last_name AS seller_lname, us.email AS seller_email,
          li.thumb_url, li.file_path
   FROM orders o
   JOIN listings l ON l.id = o.listing_id
   JOIN categories c ON c.id = l.category_id
   JOIN users ub ON ub.id = o.buyer_id
   JOIN users us ON us.id = o.seller_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   {$where}",
  $params
);

if (!$order) {
  Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
}

// Access guard: buyer, seller, or staff
if ((int)$order['buyer_id'] !== $uid && (int)$order['seller_id'] !== $uid && !Auth::isStaff()) {
  Response::fail('ไม่มีสิทธิ์ดูข้อมูลคำสั่งซื้อนี้', 403);
}

$trackings = $db->all(
  "SELECT * FROM order_trackings WHERE order_id = ? ORDER BY id ASC",
  [(int)$order['id']]
);

// Format clean image URL
$img = !empty($order['thumb_url']) ? $order['thumb_url'] : ($order['file_path'] ?? '');
if ($img !== '') $img = BASE_URL . '/' . ltrim(str_replace(BELUGA_ROOT . '/public', '', $img), '/');
$order['listing_image'] = $img;

// Coordinates for the route map
$mapPoints = [];
foreach ($trackings as $t) {
  if ($t['lat'] !== null && $t['lng'] !== null) {
    $mapPoints[] = [
      'title' => $t['status_title'],
      'desc' => $t['status_desc'],
      'location' => $t['location_name'],
      'lat' => (float)$t['lat'],
      'lng' => (float)$t['lng'],
      'time' => substr((string)$t['created_at'], 11, 5)
    ];
  }
}

Response::ok([
  'order' => $order,
  'trackings' => $trackings,
  'map_points' => $mapPoints,
  'is_buyer' => (int)$order['buyer_id'] === $uid,
  'is_seller' => (int)$order['seller_id'] === $uid
]);
