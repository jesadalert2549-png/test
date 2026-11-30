<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$status = in_array($payload['status'] ?? '', ['confirmed', 'rescheduled', 'completed', 'cancelled', 'declined'], true)
  ? $payload['status'] : '';

if (!$id || !$status) Response::fail('ข้อมูลไม่ครบ', 422);

$db = Database::i();
$b = $db->one("SELECT * FROM bookings WHERE id=?", [$id]);
if (!$b) Response::fail('ไม่พบการนัดหมาย', 404);
if ((int)$b['seller_id'] !== Beluga\Core\Auth::id() && (int)$b['buyer_id'] !== Beluga\Core\Auth::id()) {
  Response::fail('คุณไม่ใช่คู่สัญญาของการนัดหมายนี้', 403);
}

$db->q("UPDATE bookings SET status=? WHERE id=?", [$status, $id]);
$other = ((int)$b['buyer_id'] === Beluga\Core\Auth::id()) ? (int)$b['seller_id'] : (int)$b['buyer_id'];
$db->q("INSERT INTO notifications (user_id, type, title, body) VALUES (?,?,?,?)",
  [$other, 'booking_' . $status, 'สถานะการนัดชมเปลี่ยนเป็น: ' . $status, '']);

Audit::log('booking.status', 'bookings', $id, ['status' => $status]);
Response::ok();
