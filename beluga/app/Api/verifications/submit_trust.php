<?php
declare(strict_types=1);
use Beluga\Core\{Auth, RBAC, Database, Response, Audit, Security};

RBAC::guardUser();
$uid = Auth::id();

if (!Security::rateLimit('verification-submit:' . $uid, 10, 86400)) {
  Response::fail('ส่งข้อมูลยืนยันตัวตนบ่อยเกินไป กรุณารอสักครู่', 429);
}

$roleType = (string)($_POST['role_type'] ?? 'seller');
if (!in_array($roleType, ['buyer', 'seller'], true)) $roleType = 'seller';

$realFirstName = trim((string)($_POST['real_first_name'] ?? ''));
$realLastName = trim((string)($_POST['real_last_name'] ?? ''));
$contactPhone = trim((string)($_POST['contact_phone'] ?? ''));
$contactAddress = trim((string)($_POST['contact_address'] ?? ''));

$bankName = trim((string)($_POST['bank_name'] ?? ''));
$bankAccountNo = preg_replace('/[\s-]+/', '', (string)($_POST['bank_account_no'] ?? ''));
$bankAccountName = trim((string)($_POST['bank_account_name'] ?? ''));

if (mb_strlen($realFirstName) < 2 || mb_strlen($realFirstName) > 100) {
  Response::fail('กรุณาระบุชื่อจริงให้ถูกต้อง (อย่างน้อย 2 ตัวอักษร)', 422);
}
if (mb_strlen($realLastName) < 2 || mb_strlen($realLastName) > 100) {
  Response::fail('กรุณาระบุนามสกุลจริงให้ถูกต้อง (อย่างน้อย 2 ตัวอักษร)', 422);
}
if (mb_strlen($contactPhone) < 9 || mb_strlen($contactPhone) > 30) {
  Response::fail('กรุณาระบุเบอร์โทรศัพท์ที่ติดต่อได้ (9–20 หลัก)', 422);
}
if (mb_strlen($contactAddress) < 5 || mb_strlen($contactAddress) > 1500) {
  Response::fail('กรุณาระบุที่อยู่ที่สามารถติดต่อหรือส่งของได้จริง', 422);
}
if (mb_strlen($bankName) < 2 || mb_strlen($bankName) > 100) {
  Response::fail('กรุณาระบุชื่อธนาคาร', 422);
}
if (!preg_match('/^[0-9]{6,20}$/', $bankAccountNo)) {
  Response::fail('เลขที่บัญชีต้องเป็นตัวเลข 6 ถึง 20 หลัก', 422);
}
if (mb_strlen($bankAccountName) < 2 || mb_strlen($bankAccountName) > 150) {
  Response::fail('กรุณาระบุชื่อบัญชีให้ตรงกับชื่อจริง', 422);
}

// Upload Bank Book Image
$bankBookFile = $_FILES['bank_book'] ?? null;
if (!is_array($bankBookFile) || (int)($bankBookFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  Response::fail('กรุณาแนบภาพถ่ายหน้าสมุดบัญชีธนาคาร', 422);
}
if ((int)$bankBookFile['size'] < 1 || (int)$bankBookFile['size'] > 8 * 1024 * 1024) {
  Response::fail('ไฟล์หน้าสมุดบัญชีต้องมีขนาดไม่เกิน 8 MB', 422);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$fileMime = $finfo->file((string)$bankBookFile['tmp_name']);
$allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
if (!isset($allowedMimes[$fileMime])) {
  Response::fail('ไฟล์หน้าสมุดบัญชีรองรับเฉพาะ JPG, PNG, WEBP หรือ PDF', 415);
}

$directory = BELUGA_ROOT . '/storage/private/verifications';
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
  throw new RuntimeException('Unable to create private verification storage');
}

$ext = $allowedMimes[$fileMime];
$fileName = bin2hex(random_bytes(24)) . '.' . $ext;
$targetPath = $directory . DIRECTORY_SEPARATOR . $fileName;

if (!move_uploaded_file((string)$bankBookFile['tmp_name'], $targetPath)) {
  throw new RuntimeException('ไม่สามารถจัดเก็บไฟล์หน้าสมุดบัญชีได้');
}

$relativeBankBookPath = 'storage/private/verifications/' . $fileName;
$bankAccountMasked = str_repeat('*', max(0, strlen($bankAccountNo) - 4)) . substr($bankAccountNo, -4);

$db = Database::i();

// Update users basic name & phone if empty or sync
$db->q("UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=? AND (phone='' OR phone IS NULL)",
  [$realFirstName, $realLastName, $contactPhone, $uid]);

try {
  $newId = $db->transaction(function () use ($db, $uid, $roleType, $realFirstName, $realLastName, $contactPhone, $contactAddress, $bankName, $bankAccountNo, $bankAccountName, $relativeBankBookPath, $bankAccountMasked): int {
    $insertedId = $db->insert(
      "INSERT INTO user_verifications
        (user_id, role_type, real_first_name, real_last_name, contact_phone, contact_address,
         bank_name, bank_account_no, bank_account_name, bank_book_path,
         verification_type, document_type, document_path, selfie_path, bank_account_masked,
         status, pdpa_consent_at, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,'individual','bank_book',?,'',?,'pending',NOW(),NOW())",
      [$uid, $roleType, $realFirstName, $realLastName, $contactPhone, $contactAddress,
       $bankName, $bankAccountNo, $bankAccountName, $relativeBankBookPath,
       $relativeBankBookPath, $bankAccountMasked]
    );

    Audit::log('verification.submit_trust', 'user_verifications', $insertedId, [
      'role_type' => $roleType,
      'bank_name' => $bankName,
      'bank_account_masked' => $bankAccountMasked,
      'user_id' => $uid,
    ]);

    return $insertedId;
  });
} catch (Throwable $err) {
  if (is_file($targetPath)) unlink($targetPath);
  throw $err;
}

Response::ok([
  'id' => $newId,
  'role_type' => $roleType,
  'status' => 'pending',
  'message' => 'บันทึกข้อมูลเรียบร้อยแล้ว! คุณสามารถเริ่มใช้งานได้ทันที (สถานะ Verified จะแสดงหลังเจ้าหน้าที่ตรวจสอบ)'
]);
