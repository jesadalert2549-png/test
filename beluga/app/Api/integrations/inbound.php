<?php
declare(strict_types=1);
use Beluga\Core\{Database, Response, Security};

$rawBody = file_get_contents('php://input');
if ($rawBody === false || $rawBody === '') Response::fail('Webhook body is empty', 400);
$payload = json_decode($rawBody, true);
if (!is_array($payload)) Response::fail('Webhook JSON is invalid', 400);
$channel = is_string($payload['channel'] ?? null) ? trim($payload['channel']) : '';
if (!in_array($channel, ['line', 'whatsapp', 'facebook', 'phone'], true)) Response::fail('Unsupported channel', 422);

$db = Database::i();
$channelConfig = $db->one('SELECT id, config_json FROM notification_channels WHERE channel=? AND is_enabled=1', [$channel]);
if (!$channelConfig) Response::fail('Integration channel is not enabled', 404);
$decodedConfig = json_decode((string)$channelConfig['config_json'], true);
$config = is_array($decodedConfig) ? $decodedConfig : [];
$secret = (string)($config['webhook_secret'] ?? '');
if ($secret === '') Response::fail('Integration secret is not configured', 503);
$signature = trim((string)($_SERVER['HTTP_X_BELUGA_SIGNATURE'] ?? ''));
if (str_starts_with($signature, 'sha256=')) $signature = substr($signature, 7);
$expectedSignature = hash_hmac('sha256', $rawBody, $secret);
if ($signature === '' || !hash_equals($expectedSignature, $signature)) Response::fail('Invalid webhook signature', 401);

$timestamp = filter_var($payload['timestamp'] ?? null, FILTER_VALIDATE_INT);
$eventId = is_string($payload['event_id'] ?? null) ? trim($payload['event_id']) : '';
$sellerId = filter_var($payload['seller_id'] ?? null, FILTER_VALIDATE_INT);
$contact = is_string($payload['contact'] ?? null) ? trim($payload['contact']) : '';
$body = is_string($payload['body'] ?? null) ? trim($payload['body']) : '';
$conversationInput = $payload['conversation_id'] ?? $contact;
$conversation = is_string($conversationInput) ? trim($conversationInput) : '';
$listingId = filter_var($payload['listing_id'] ?? null, FILTER_VALIDATE_INT);
if (!$timestamp || abs(time() - $timestamp) > 300) Response::fail('Webhook timestamp is stale', 401);
if ($eventId === '' || mb_strlen($eventId) > 190 || !$sellerId || $contact === '' || mb_strlen($contact) > 255 || $body === '' || mb_strlen($body) > 2000) {
  Response::fail('Webhook event fields are invalid', 422);
}
if ($conversation === '' || mb_strlen($conversation) > 255) Response::fail('Conversation reference is invalid', 422);
if (in_array($channel, ['whatsapp', 'phone'], true) && !preg_match('/^[+0-9().\-\s]{5,40}$/', $contact)) {
  Response::fail('Contact number is invalid', 422);
}
if (in_array($channel, ['line', 'facebook'], true) && !preg_match('/^[A-Za-z0-9_@.:-]{1,255}$/', $contact)) {
  Response::fail('Contact identifier is invalid', 422);
}
if (!$db->val("SELECT id FROM users WHERE id=? AND status='active'", [$sellerId])) Response::fail('Seller account is not active', 404);
if ($listingId !== false && $listingId !== null) {
  $listing = $db->one('SELECT id FROM listings WHERE id=? AND user_id=?', [$listingId, $sellerId]);
  if (!$listing) Response::fail('Listing does not belong to this seller', 422);
} else {
  $listingId = null;
}
if (!Security::rateLimit('integration:' . $channel . ':' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 120, 60)) {
  Response::fail('Webhook rate limit exceeded', 429);
}

$result = $db->transaction(function () use ($db, $sellerId, $listingId, $channel, $contact, $conversation, $eventId, $body): array {
  $inserted = $db->q(
    "INSERT IGNORE INTO omnichannel_messages
      (seller_id, listing_id, channel, external_contact, external_reference, external_event_id, direction, body, is_read)
     VALUES (?,?,?,?,?,?,'inbound',?,0)",
    [$sellerId, $listingId, $channel, $contact, $conversation, $eventId, $body]
  )->rowCount();
  if ($inserted === 0) return ['duplicate' => true];
  $listingTitle = $listingId ? (string)$db->val('SELECT title FROM listings WHERE id=?', [$listingId]) : '';
  $channelLabel = ['line' => 'LINE', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook Messenger', 'phone' => 'โทรศัพท์'][$channel];
  $db->insert(
    'INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?,?,?,?,?)',
    [$sellerId, 'omnichannel_message', 'ข้อความใหม่จาก ' . $channelLabel, $body,
      '/dashboard/inbox?channel=' . rawurlencode($channel) . '&conversation=' . rawurlencode($conversation)]
  );
  return ['duplicate' => false, 'listing_title' => $listingTitle];
});
Response::ok($result);
