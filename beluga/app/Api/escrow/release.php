<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$action = in_array($payload['action'] ?? '', ['release', 'refund'], true) ? $payload['action'] : 'release';
if (!$id) Response::fail('ต้องระบุ Escrow', 422);

$db = Database::i();
$e = $db->one("SELECT * FROM escrows WHERE id=? FOR UPDATE", [$id]);
if (!$e) Response::fail('ไม่พบ Escrow', 404);
$uid = Beluga\Core\Auth::id();

// Only the buyer may release; refund requires buyer initiation too (disputes go to staff separately)
if ((int)$e['buyer_id'] !== $uid) Response::fail('เฉพาะผู้ซื้อที่ยืนยันปล่อยเงิน/คืนเงินได้', 403);
if ($e['status'] !== 'funds_held') Response::fail('Escrow ไม่อยู่ในสถานะที่ทำรายการได้', 409);

$newStatus = $action === 'release' ? 'released' : 'refunded';
$db->q("UPDATE escrows SET status=?, released_at=" . ($action === 'release' ? 'NOW()' : 'NULL') . " WHERE id=?", [$newStatus, $id]);
$db->q("INSERT INTO notifications (user_id, type, title, body) VALUES (?,?,?,?)",
  [$e['seller_id'], 'escrow_' . $newStatus, $action === 'release' ? 'ผู้ซื้อยืนยันรับสินค้า ปล่อยเงินแล้ว' : 'มีการคืนเงิน Escrow', '']);

Audit::log('escrow.' . $action, 'escrows', $id, []);
Response::ok(['status' => $newStatus]);
