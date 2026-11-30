<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit, Security};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$payload = Request::jsonBody();
$threadId = (int)($payload['thread_id'] ?? 0);
$body = mb_substr(trim((string)($payload['body'] ?? '')), 0, 2000);
if (!$threadId || $body === '') Response::fail('กรุณาพิมพ์ข้อความ', 422);

$db = Database::i();
$t = $db->one("SELECT * FROM chat_threads WHERE id=?", [$threadId]);
if (!$t) Response::fail('ไม่พบบทสนทนา', 404);
$uid = Beluga\Core\Auth::id();
if ((int)$t['buyer_id'] !== $uid && (int)$t['seller_id'] !== $uid) Response::fail('คุณไม่มีสิทธิ์ในบทสนทนานี้', 403);

if (!Security::rateLimit('chat:' . $uid, 60, 60)) Response::fail('ส่งข้อความถี่เกินไป', 429);

$id = $db->insert("INSERT INTO chat_messages (thread_id, sender_id, body) VALUES (?,?,?)", [$threadId, $uid, $body]);
$db->q("UPDATE chat_threads SET last_message_at=NOW() WHERE id=?", [$threadId]);
Response::ok(['id' => $id]);
