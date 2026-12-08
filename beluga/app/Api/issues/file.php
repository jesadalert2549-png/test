<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Security};

RBAC::guardUser();
$userId = Auth::id();
$isStaff = RBAC::can('issues.view');
$db = Database::i();

$id = Request::int('id');
$type = Request::str('type', 'proof'); // 'proof', 'comment', 'refund_proof'

if (!$id) {
  Response::fail('ต้องระบุ ID', 422);
}

$filePath = null;

if ($type === 'comment') {
  $comment = $db->one("SELECT c.*, r.user_id AS ticket_owner_id FROM issue_comments c JOIN issue_reports r ON r.id = c.report_id WHERE c.id = ?", [$id]);
  if (!$comment) {
    Response::fail('ไม่พบไฟล์แนบ', 404);
  }
  if (!$isStaff && (int)$comment['ticket_owner_id'] !== $userId) {
    Response::fail('ไม่มีสิทธิ์เข้าถึงไฟล์นี้', 403);
  }
  $filePath = $comment['attachment_path'];
} else {
  $ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$id]);
  if (!$ticket) {
    Response::fail('ไม่พบรายงานปัญหานี้', 404);
  }
  if (!$isStaff && (int)$ticket['user_id'] !== $userId) {
    Response::fail('ไม่มีสิทธิ์เข้าถึงไฟล์นี้', 403);
  }
  $filePath = ($type === 'refund_proof') ? $ticket['refund_proof_path'] : $ticket['proof_image'];
}

if (!$filePath) {
  Response::fail('ไม่มีไฟล์แนบในรายการนี้', 404);
}

$fullPath = realpath(BELUGA_ROOT . '/' . $filePath);
$privateRoot = realpath(BELUGA_ROOT . '/storage/private/issues');

if ($fullPath === false || $privateRoot === false || !str_starts_with($fullPath, $privateRoot) || !is_file($fullPath)) {
  Response::fail('ไม่พบไฟล์ที่ระบุในระบบจัดเก็บ', 404);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($fullPath) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
