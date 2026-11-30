<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$payload = Request::jsonBody();
$threadId = (int)($payload['thread_id'] ?? 0);
$amount = (float)($payload['amount'] ?? 0);

if (!$threadId || $amount <= 0) Response::fail('ข้อมูลไม่ครบหรือจำนวนเงินไม่ถูกต้อง', 422);

$db = Database::i();
$t = $db->one("SELECT * FROM chat_threads WHERE id=?", [$threadId]);
if (!$t || !$t['listing_id']) Response::fail('บทสนทนานี้ไม่ผูกกับประกาศ', 404);

$uid = Beluga\Core\Auth::id();
if ((int)$t['buyer_id'] !== $uid) Response::fail('เฉพาะผู้ซื้อเท่านั้นที่เปิด Escrow ได้', 403);

$exists = $db->val("SELECT id FROM escrows WHERE thread_id=? AND status NOT IN ('cancelled','released','refunded')", [$threadId]);
if ($exists) Response::fail('มีรายการ Escrow ที่ยังดำเนินการอยู่แล้ว', 409);

$id = $db->insert(
  "INSERT INTO escrows (thread_id, listing_id, buyer_id, seller_id, amount, status) VALUES (?,?,?,?,?,'funds_held')",
  [$threadId, $t['listing_id'], $uid, $t['seller_id'], $amount]);

Audit::log('escrow.open', 'escrows', $id, ['amount' => $amount]);
Response::ok(['id' => $id]);
