<?php
declare(strict_types=1);
use Beluga\Core\{Auth, RBAC, Database, Request, Response};

RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$threadId = Request::int('thread_id');
$channel = Request::str('channel');
$conversation = Request::str('conversation');

if ($threadId > 0) {
  $thread = $db->one('SELECT id FROM chat_threads WHERE id=? AND (buyer_id=? OR seller_id=?)', [$threadId, $uid, $uid]);
  if (!$thread) Response::fail('ไม่พบบทสนทนาหรือไม่มีสิทธิ์', 404);
  $messages = $db->all(
    'SELECT m.id, m.sender_id, m.body, m.attachment_mime, m.created_at, u.first_name
     FROM chat_messages m JOIN users u ON u.id=m.sender_id
     WHERE m.thread_id=? ORDER BY m.id ASC LIMIT 200',
    [$threadId]
  );
  $db->q('UPDATE chat_messages SET is_read=1 WHERE thread_id=? AND sender_id<>? AND is_read=0', [$threadId, $uid]);
  Response::ok(['messages' => $messages, 'channel' => 'beluga_chat']);
}
if ($channel !== '' || $conversation !== '') {
  if (!in_array($channel, ['line', 'whatsapp', 'facebook', 'phone'], true) || $conversation === '') {
    Response::fail('บทสนทนาภายนอกไม่ถูกต้อง', 422);
  }
  $messages = $db->all(
    'SELECT id, seller_id, listing_id, channel, external_contact, external_reference, direction, body, is_read, created_at
     FROM omnichannel_messages WHERE seller_id=? AND channel=? AND external_reference=? ORDER BY id ASC LIMIT 200',
    [$uid, $channel, $conversation]
  );
  if (!$messages) Response::fail('ไม่พบบทสนทนานี้', 404);
  $db->q(
    'UPDATE omnichannel_messages SET is_read=1 WHERE seller_id=? AND channel=? AND external_reference=? AND direction="inbound" AND is_read=0',
    [$uid, $channel, $conversation]
  );
  Response::ok(['messages' => $messages, 'channel' => $channel]);
}

$chatThreads = $db->all(
  "SELECT t.id, 'beluga_chat' AS channel, t.listing_id, COALESCE(l.title, 'ประกาศที่ไม่พร้อมใช้งาน') AS listing_title,
          IF(t.buyer_id=?, CONCAT(ub.first_name, ' ', ub.last_name), CONCAT(us.first_name, ' ', us.last_name)) AS contact_name,
          IF(t.buyer_id=?, us.phone, ub.phone) AS external_contact,
          (SELECT CASE WHEN body='' AND attachment_path IS NOT NULL THEN 'ส่งรูปภาพ' ELSE body END
           FROM chat_messages WHERE thread_id=t.id ORDER BY id DESC LIMIT 1) AS last_message,
          t.last_message_at AS last_at,
          (SELECT COUNT(*) FROM chat_messages WHERE thread_id=t.id AND sender_id<>? AND is_read=0) AS unread
   FROM chat_threads t
   LEFT JOIN listings l ON l.id=t.listing_id
   JOIN users ub ON ub.id=t.buyer_id
   JOIN users us ON us.id=t.seller_id
   WHERE t.buyer_id=? OR t.seller_id=?
   ORDER BY t.last_message_at DESC LIMIT 50",
  [$uid, $uid, $uid, $uid, $uid]
);
$externalThreads = $db->all(
  "SELECT channel, external_reference AS conversation, MAX(external_contact) AS external_contact,
          MAX(listing_id) AS listing_id, MAX(created_at) AS last_at,
          SUM(direction='inbound' AND is_read=0) AS unread
   FROM omnichannel_messages WHERE seller_id=? GROUP BY channel, external_reference
   ORDER BY last_at DESC LIMIT 50",
  [$uid]
);
foreach ($externalThreads as &$thread) {
  $thread['last_message'] = $db->val(
    'SELECT body FROM omnichannel_messages WHERE seller_id=? AND channel=? AND external_reference=? ORDER BY id DESC LIMIT 1',
    [$uid, $thread['channel'], $thread['conversation']]
  );
  $thread['listing_title'] = $thread['listing_id']
    ? $db->val('SELECT title FROM listings WHERE id=? AND user_id=?', [$thread['listing_id'], $uid])
    : null;
  $thread['contact_name'] = $thread['external_contact'];
}
unset($thread);
$notificationsUnread = (int)$db->val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$uid]);
Response::ok([
  'threads' => array_merge($chatThreads, $externalThreads),
  'notifications_unread' => $notificationsUnread,
  'unread' => array_sum(array_map(static fn(array $thread): int => (int)$thread['unread'], $chatThreads))
    + array_sum(array_map(static fn(array $thread): int => (int)$thread['unread'], $externalThreads)),
]);
