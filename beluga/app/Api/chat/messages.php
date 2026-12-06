<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$threadId = Request::int('thread_id');
$uid = Beluga\Core\Auth::id();
$db = Database::i();

$t = $db->one("SELECT * FROM chat_threads WHERE id=?", [$threadId]);
if (!$t || ((int)$t['buyer_id'] !== $uid && (int)$t['seller_id'] !== $uid)) {
  Response::fail('ไม่พบบทสนทนาหรือไม่มีสิทธิ์', 404);
}

$after = Request::int('after_id');
$rows = $db->all(
  "SELECT m.id, m.sender_id, m.body, m.attachment_mime, m.created_at, u.first_name
   FROM chat_messages m JOIN users u ON u.id=m.sender_id
   WHERE m.thread_id=? AND m.id>? ORDER BY m.id ASC LIMIT 200", [$threadId, $after]);

$db->q("UPDATE chat_messages SET is_read=1 WHERE thread_id=? AND sender_id<>? AND is_read=0", [$threadId, $uid]);
Response::ok(['messages' => $rows]);
