<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Response, Database};

if (!Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);
$messageId = filter_var($_GET['message_id'] ?? 0, FILTER_VALIDATE_INT);
if (!$messageId || $messageId < 1) Response::fail('ไม่พบไฟล์แนบ', 404);

$uid = Auth::id();
$message = Database::i()->one(
  "SELECT m.attachment_path, m.attachment_mime
   FROM chat_messages m
   JOIN chat_threads t ON t.id=m.thread_id
   WHERE m.id=? AND (t.buyer_id=? OR t.seller_id=?)",
  [$messageId, $uid, $uid]
);
if (!$message || empty($message['attachment_path'])) Response::fail('ไม่พบไฟล์แนบหรือไม่มีสิทธิ์เข้าถึง', 404);

$allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$mime = (string)$message['attachment_mime'];
$relativePath = (string)$message['attachment_path'];
if (!isset($allowedTypes[$mime]) || !str_starts_with($relativePath, 'storage/private/chat/')) {
  Response::fail('ไฟล์แนบไม่ถูกต้อง', 404);
}

$privateDirectory = realpath(BELUGA_ROOT . '/storage/private/chat');
$filePath = realpath(BELUGA_ROOT . '/' . $relativePath);
if (!$privateDirectory || !$filePath || !str_starts_with($filePath, $privateDirectory . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
  Response::fail('ไม่พบไฟล์แนบ', 404);
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($filePath));
header('Content-Disposition: inline; filename="chat-image.' . $allowedTypes[$mime] . '"');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
readfile($filePath);
exit;
