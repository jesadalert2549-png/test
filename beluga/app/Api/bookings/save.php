<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit, Security, DealNotifier};

RBAC_GATE: {
  if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);
}

$payload = Request::jsonBody();
$listingId = (int)($payload['listing_id'] ?? 0);
$scheduledAt = trim((string)($payload['scheduled_at'] ?? ''));
$message = mb_substr(trim((string)($payload['message'] ?? '')), 0, 500);

$dt = DateTime::createFromFormat('Y-m-d H:i', $scheduledAt);
if (!$listingId || !$dt || $dt->getTimestamp() < time()) {
  Response::fail('กรุณาเลือกวันและเวลานัดชมที่ยังไม่ผ่านมา', 422);
}

$db = Database::i();
$l = $db->one("SELECT id, user_id FROM listings WHERE id=? AND status='active'", [$listingId]);
if (!$l) Response::fail('ไม่พบประกาศนี้ หรือประกาศยังไม่เปิดให้นัดชม', 404);
if ((int)$l['user_id'] === Beluga\Core\Auth::id()) Response::fail('นี่คือประกาศของคุณเอง', 400);

$buyerId = Beluga\Core\Auth::id();
if (!Security::rateLimit('booking:' . $buyerId, 10, 3600)) {
  Response::fail('คุณสร้างคำขอนัดชมบ่อยเกินไป ลองอีกครั้งภายหลัง', 429);
}

$id = $db->insert(
  "INSERT INTO bookings (listing_id, buyer_id, seller_id, scheduled_at, message) VALUES (?,?,?,?,?)",
  [$listingId, $buyerId, (int)$l['user_id'], $dt->format('Y-m-d H:i:s'), $message]);

$bookingRecord = [
  'listing_id' => $listingId,
  'buyer_id' => $buyerId,
  'seller_id' => (int)$l['user_id'],
  'scheduled_at' => $dt->format('Y-m-d H:i:s'),
  'message' => $message
];
DealNotifier::bookingCreated($id, $bookingRecord, $l);

Audit::log('booking.create', 'bookings', $id, ['listing_id' => $listingId]);
Response::ok(['id' => $id]);
