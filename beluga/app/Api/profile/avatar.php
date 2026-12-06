<?php
declare(strict_types=1);
use Beluga\Core\{Auth, RBAC, Database, Response, Audit, Security};

RBAC::guardUser();
if (!Security::rateLimit('profile-avatar:' . Auth::id(), 10, 3600)) {
  Response::fail('เปลี่ยนรูปโปรไฟล์บ่อยเกินไป กรุณาลองใหม่ภายหลัง', 429);
}
$file = $_FILES['avatar'] ?? null;
if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  Response::fail('กรุณาเลือกรูปโปรไฟล์', 422);
}
if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 4 * 1024 * 1024) {
  Response::fail('รูปโปรไฟล์ต้องมีขนาดไม่เกิน 4 MB', 422);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file((string)$file['tmp_name']);
$imageInfo = @getimagesize((string)$file['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensions[$mime]) || $imageInfo === false || $imageInfo[0] * $imageInfo[1] > 40000000) {
  Response::fail('รองรับเฉพาะไฟล์ภาพ JPEG, PNG หรือ WebP ที่ถูกต้อง', 415);
}

$directory = UPLOAD_DIR . '/avatars';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
  throw new RuntimeException('Unable to create profile image storage');
}
$filename = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
$relativePath = 'uploads/avatars/' . $filename;
$absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file((string)$file['tmp_name'], $absolutePath)) {
  throw new RuntimeException('Unable to store profile image');
}

$db = Database::i();
$oldPath = '';
try {
  $oldPath = (string)($db->val("SELECT avatar_path FROM users WHERE id=?", [Auth::id()]) ?? '');
  $db->transaction(function () use ($db, $relativePath, $mime): void {
    $db->q("UPDATE users SET avatar_path=? WHERE id=?", [$relativePath, Auth::id()]);
    Audit::log('profile.avatar.update', 'users', Auth::id(), ['mime' => $mime]);
  });
} catch (Throwable $error) {
  if (is_file($absolutePath)) unlink($absolutePath);
  throw $error;
}

if (str_starts_with($oldPath, 'uploads/avatars/')) {
  $oldAbsolutePath = BELUGA_ROOT . '/public/' . $oldPath;
  $realDirectory = realpath($directory);
  $realOldPath = realpath($oldAbsolutePath);
  if ($realDirectory && $realOldPath && str_starts_with($realOldPath, $realDirectory . DIRECTORY_SEPARATOR) && is_file($realOldPath)) {
    unlink($realOldPath);
  }
}

Response::ok(['avatar_url' => BASE_URL . '/' . $relativePath]);
