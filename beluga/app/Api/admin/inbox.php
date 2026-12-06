<?php
declare(strict_types=1);
use Beluga\Core\{Audit, Database, RBAC, Request, Response};

RBAC::guard('inbox.view');
$db = Database::i();
$threadId = Request::int('thread_id');
$channel = Request::str('channel');
$conversation = Request::str('conversation');
$sellerId = Request::int('seller_id');

if ($threadId > 0) {
  $thread = $db->one(
    "SELECT t.id, t.listing_id, COALESCE(l.title, 'ประกาศที่ไม่พร้อมใช้งาน') AS listing_title,
            t.buyer_id, CONCAT(b.first_name, ' ', b.last_name) AS buyer_name,
            t.seller_id, CONCAT(s.first_name, ' ', s.last_name) AS seller_name,
            t.last_message_at
     FROM chat_threads t
     LEFT JOIN listings l ON l.id=t.listing_id
     JOIN users b ON b.id=t.buyer_id
     JOIN users s ON s.id=t.seller_id
     WHERE t.id=?",
    [$threadId]
  );
  if (!$thread) Response::fail('ไม่พบบทสนทนานี้', 404);
  $messages = $db->all(
    "SELECT m.id, m.sender_id, CONCAT(u.first_name, ' ', u.last_name) AS sender_name,
            m.body, m.created_at
     FROM chat_messages m
     JOIN users u ON u.id=m.sender_id
     WHERE m.thread_id=?
     ORDER BY m.id ASC
     LIMIT 200",
    [$threadId]
  );
  Audit::log('admin.inbox.view', 'chat_threads', $threadId, ['message_count' => count($messages)]);
  Response::ok(['source' => 'beluga_chat', 'thread' => $thread, 'messages' => $messages]);
}

if ($channel !== '' || $conversation !== '' || $sellerId > 0) {
  if (!in_array($channel, ['line', 'whatsapp', 'facebook', 'phone'], true) || $conversation === '' || $sellerId < 1) {
    Response::fail('บทสนทนาภายนอกไม่ถูกต้อง', 422);
  }
  $messages = $db->all(
    "SELECT id, seller_id, listing_id, channel, external_contact, external_reference,
            direction, body, created_at
     FROM omnichannel_messages
     WHERE seller_id=? AND channel=? AND external_reference=?
     ORDER BY id ASC
     LIMIT 200",
    [$sellerId, $channel, $conversation]
  );
  if (!$messages) Response::fail('ไม่พบบทสนทนานี้', 404);
  $seller = $db->one(
    'SELECT first_name, last_name FROM users WHERE id=?',
    [$sellerId]
  );
  Audit::log('admin.inbox.view', 'omnichannel_messages', null, [
    'seller_id' => $sellerId,
    'channel' => $channel,
    'message_count' => count($messages),
  ]);
  Response::ok([
    'source' => $channel,
    'seller_name' => trim(($seller['first_name'] ?? '') . ' ' . ($seller['last_name'] ?? '')),
    'conversation' => $conversation,
    'messages' => $messages,
  ]);
}

$source = Request::str('source');
if ($source !== '' && !in_array($source, ['all', 'chat', 'external'], true)) {
  Response::fail('ตัวกรองกล่องข้อความไม่ถูกต้อง', 422);
}
$chatThreads = [];
$externalThreads = [];
if ($source === '' || $source === 'all' || $source === 'chat') {
  $chatThreads = $db->all(
    "SELECT t.id, 'beluga_chat' AS channel, t.listing_id,
            COALESCE(l.title, 'ประกาศที่ไม่พร้อมใช้งาน') AS listing_title,
            t.buyer_id, CONCAT(b.first_name, ' ', b.last_name) AS buyer_name,
            t.seller_id, CONCAT(s.first_name, ' ', s.last_name) AS seller_name,
            (SELECT body FROM chat_messages WHERE thread_id=t.id ORDER BY id DESC LIMIT 1) AS last_message,
            (SELECT COUNT(*) FROM chat_messages WHERE thread_id=t.id) AS message_count,
            (SELECT COUNT(*) FROM chat_messages WHERE thread_id=t.id AND is_read=0) AS unread,
            COALESCE(t.last_message_at, t.created_at) AS last_at
     FROM chat_threads t
     LEFT JOIN listings l ON l.id=t.listing_id
     JOIN users b ON b.id=t.buyer_id
     JOIN users s ON s.id=t.seller_id
     ORDER BY last_at DESC
     LIMIT 100"
  );
}
if ($source === '' || $source === 'all' || $source === 'external') {
  $externalThreads = $db->all(
    "SELECT m.seller_id, CONCAT(u.first_name, ' ', u.last_name) AS seller_name,
            m.channel, m.external_reference AS conversation,
            MAX(m.external_contact) AS external_contact,
            MAX(m.listing_id) AS listing_id,
            MAX(l.title) AS listing_title,
            (SELECT body FROM omnichannel_messages latest
             WHERE latest.seller_id=m.seller_id AND latest.channel=m.channel
               AND latest.external_reference=m.external_reference
             ORDER BY latest.id DESC LIMIT 1) AS last_message,
            COUNT(*) AS message_count,
            SUM(m.direction='inbound' AND m.is_read=0) AS unread,
            MAX(m.created_at) AS last_at
     FROM omnichannel_messages m
     JOIN users u ON u.id=m.seller_id
     LEFT JOIN listings l ON l.id=m.listing_id
     GROUP BY m.seller_id, m.channel, m.external_reference, u.first_name, u.last_name
     ORDER BY last_at DESC
     LIMIT 100"
  );
}

$threads = array_merge($chatThreads, $externalThreads);
usort($threads, static fn(array $a, array $b): int => strcmp((string)$b['last_at'], (string)$a['last_at']));
Audit::log('admin.inbox.list', 'inbox', null, ['thread_count' => count($threads), 'source' => $source ?: 'all']);
Response::ok(['threads' => $threads]);
