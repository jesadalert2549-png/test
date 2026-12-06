<?php
declare(strict_types=1);
use Beluga\Core\{RBAC, Database, Request, Response};

RBAC::guard('verifications.review');
$id = Request::int('id');
$kind = Request::str('kind');
if ($id < 1 || !in_array($kind, ['document', 'selfie', 'bank_book'], true)) Response::fail('คำขอไฟล์ไม่ถูกต้อง', 422);
$column = $kind === 'bank_book' ? 'bank_book_path' : ($kind === 'document' ? 'document_path' : 'selfie_path');
$relativePath = Database::i()->val("SELECT {$column} FROM user_verifications WHERE id=?", [$id]);
if (!$relativePath && $kind === 'bank_book') {
  $relativePath = Database::i()->val("SELECT document_path FROM user_verifications WHERE id=?", [$id]);
}
if (!$relativePath) Response::fail('ไม่พบเอกสาร', 404);
$base = realpath(BELUGA_ROOT . '/storage/private/verifications');
$file = realpath(BELUGA_ROOT . '/' . $relativePath);
if (!$base || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
  Response::fail('ไม่พบไฟล์เอกสารที่จัดเก็บไว้', 404);
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream';
if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true)) {
  Response::fail('ชนิดไฟล์ไม่อนุญาต', 415);
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="verification-' . $kind . '.' . pathinfo($file, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
