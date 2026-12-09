<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Security, RBAC, Auth, DealNotifier};

RBAC::guardUser();

$payload = Request::jsonBody();
$isMultipart = str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data');
if ($isMultipart) $payload = $_POST;
$threadId = (int)($payload['thread_id'] ?? 0);
$body = mb_substr(trim((string)($payload['body'] ?? '')), 0, 2000);
$attachment = $isMultipart ? ($_FILES['attachment'] ?? null) : null;
if (!$threadId || ($body === '' && !is_array($attachment))) Response::fail('พิมพ์ข้อความหรือแนบรูปภาพก่อนส่ง', 422);

$db = Database::i();
$t = $db->one("SELECT * FROM chat_threads WHERE id=?", [$threadId]);
if (!$t) Response::fail('ไม่พบบทสนทนา', 404);
$uid = Auth::id();
if ((int)$t['buyer_id'] !== $uid && (int)$t['seller_id'] !== $uid) Response::fail('คุณไม่มีสิทธิ์ในบทสนทนานี้', 403);

if (!Security::rateLimit('chat:' . $uid, 60, 60)) Response::fail('ส่งข้อความถี่เกินไป', 429);

$attachmentPath = null;
$attachmentMime = null;
$attachmentFile = null;
if (is_array($attachment)) {
  if ((int)($attachment['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    Response::fail('อัปโหลดรูปภาพไม่สำเร็จ', 422);
  }
  if ((int)($attachment['size'] ?? 0) < 1 || (int)$attachment['size'] > 5 * 1024 * 1024) {
    Response::fail('รูปภาพในแชทต้องมีขนาดไม่เกิน 5 MB', 422);
  }

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $attachmentMime = $finfo->file((string)$attachment['tmp_name']);
  $imageInfo = @getimagesize((string)$attachment['tmp_name']);
  $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  if (!isset($extensions[$attachmentMime]) || $imageInfo === false || $imageInfo[0] * $imageInfo[1] > 40000000) {
    Response::fail('รองรับเฉพาะภาพ JPEG, PNG หรือ WebP ที่ถูกต้อง', 415);
  }

  $directory = BELUGA_ROOT . '/storage/private/chat';
  if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
    throw new RuntimeException('Unable to create private chat storage');
  }
  $filename = bin2hex(random_bytes(24)) . '.' . $extensions[$attachmentMime];
  $attachmentFile = $directory . DIRECTORY_SEPARATOR . $filename;
  $attachmentPath = 'storage/private/chat/' . $filename;
  if (!move_uploaded_file((string)$attachment['tmp_name'], $attachmentFile)) {
    throw new RuntimeException('Unable to store chat attachment');
  }
}

try {
  $id = $db->transaction(function () use ($db, $threadId, $uid, $body, $attachmentPath, $attachmentMime, $t): int {
    $messageId = $db->insert(
      "INSERT INTO chat_messages (thread_id, sender_id, body, attachment_path, attachment_mime)
       VALUES (?,?,?,?,?)",
      [$threadId, $uid, $body, $attachmentPath, $attachmentMime]
    );
    $db->q("UPDATE chat_threads SET last_message_at=NOW() WHERE id=?", [$threadId]);

    // Send In-App notification to the recipient so they never miss messages
    $recipientId = ((int)$t['buyer_id'] === $uid) ? (int)$t['seller_id'] : (int)$t['buyer_id'];
    if ($recipientId > 0) {
      try {
        $senderName = (string)(Auth::user()['first_name'] ?? 'ผู้ใช้ Beluga');
        $notifPreview = $body !== '' ? mb_substr($body, 0, 80) : '📷 ส่งรูปภาพแนบ';
        DealNotifier::sendNotification(
          $recipientId,
          'chat_message',
          "💬 ข้อความใหม่จาก {$senderName}",
          $notifPreview,
          "/chat?thread={$threadId}"
        );
      } catch (Throwable) {
        // Notification failure should never block chat message delivery
      }
    }

    return $messageId;
  });
} catch (Throwable $error) {
  if ($attachmentFile && is_file($attachmentFile)) unlink($attachmentFile);
  throw $error;
}
Response::ok(['id' => $id]);
