<?php
declare(strict_types=1);
use Beluga\Core\{Auth, RBAC, Database, Response, Audit, Security};

RBAC::guardUser();
if (!Security::rateLimit('verification-submit:' . Auth::id(), 3, 86400)) {
  Response::fail('ส่งคำขอยืนยันตัวตนบ่อยเกินไป กรุณาลองใหม่ภายหลัง', 429);
}
$verificationType = (string)($_POST['verification_type'] ?? '');
$documentType = (string)($_POST['document_type'] ?? '');
$identifier = preg_replace('/\s+/', '', (string)($_POST['identifier'] ?? ''));
$legalName = trim((string)($_POST['legal_name'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$bankName = trim((string)($_POST['bank_name'] ?? ''));
$bankAccount = preg_replace('/[\s-]+/', '', (string)($_POST['bank_account'] ?? ''));
$pdpaConsent = (string)($_POST['pdpa_consent'] ?? '') === '1';
$privacyNoticeVersion = '1.0';
if (!in_array($verificationType, ['individual', 'business'], true)) Response::fail('เลือกประเภทผู้ยืนยันตัวตน', 422);
if (!in_array($documentType, ['national_id', 'business_registration', 'bank_book'], true)) Response::fail('เลือกประเภทเอกสารที่ถูกต้อง', 422);
if ($identifier !== '' && !preg_match('/^[0-9A-Za-z-]{6,30}$/', $identifier)) Response::fail('เลขอ้างอิงต้องมี 6 ถึง 30 ตัวอักษร', 422);
if (mb_strlen($legalName) < 2 || mb_strlen($legalName) > 190) Response::fail('กรุณาระบุชื่อจริงให้ครบถ้วน', 422);
if (mb_strlen($address) < 8 || mb_strlen($address) > 1500) Response::fail('กรุณาระบุที่อยู่ให้ครบถ้วน', 422);
if (mb_strlen($bankName) < 2 || mb_strlen($bankName) > 100) Response::fail('กรุณาระบุชื่อธนาคาร', 422);
if (!preg_match('/^[0-9]{6,20}$/', $bankAccount)) Response::fail('เลขบัญชีต้องเป็นตัวเลข 6 ถึง 20 หลัก', 422);
if (!$pdpaConsent) Response::fail('กรุณาอ่านและยินยอมให้ใช้ข้อมูลเพื่อยืนยันตัวตนก่อนส่งคำขอ', 422);

$encryptionSecret = (string)(getenv('BELUGA_PII_ENCRYPTION_KEY') ?: '');
if (strlen($encryptionSecret) < 32 || !function_exists('openssl_encrypt')) {
  Response::fail('ระบบจัดเก็บข้อมูลส่วนบุคคลยังไม่พร้อม กรุณาตั้งค่า BELUGA_PII_ENCRYPTION_KEY ให้ปลอดภัยก่อน', 503);
}
$encryptionKey = hash('sha256', 'beluga-verification-v1:' . $encryptionSecret, true);
$encryptionIv = random_bytes(12);
$encryptionTag = '';
$personalData = json_encode([
  'legal_name' => $legalName,
  'address' => $address,
  'bank_name' => $bankName,
  'bank_account' => $bankAccount,
], JSON_UNESCAPED_UNICODE);
$encryptedPersonalData = openssl_encrypt(
  (string)$personalData,
  'aes-256-gcm',
  $encryptionKey,
  OPENSSL_RAW_DATA,
  $encryptionIv,
  $encryptionTag,
  'user-verification:' . $privacyNoticeVersion
);
if ($encryptedPersonalData === false) {
  throw new RuntimeException('Unable to encrypt verification data');
}
$personalDataCiphertext = 'v1:' . base64_encode($encryptionIv . $encryptionTag . $encryptedPersonalData);
$bankAccountMasked = str_repeat('*', max(0, strlen($bankAccount) - 4)) . substr($bankAccount, -4);
foreach (['document', 'selfie'] as $field) {
  if (!isset($_FILES[$field]) || !is_array($_FILES[$field]) || (int)$_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
    Response::fail('กรุณาอัปโหลดเอกสารและภาพ Selfie ให้ครบ', 422);
  }
  if ((int)$_FILES[$field]['size'] < 1 || (int)$_FILES[$field]['size'] > 8 * 1024 * 1024) {
    Response::fail('ไฟล์แต่ละไฟล์ต้องมีขนาดไม่เกิน 8 MB', 422);
  }
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$documentMime = $finfo->file((string)$_FILES['document']['tmp_name']);
$selfieMime = $finfo->file((string)$_FILES['selfie']['tmp_name']);
$allowedDocuments = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
$allowedImages = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($allowedDocuments[$documentMime]) || !isset($allowedImages[$selfieMime])) {
  Response::fail('เอกสารรองรับ PDF/JPEG/PNG/WebP และ Selfie รองรับ JPEG/PNG/WebP', 415);
}

$db = Database::i();
$existing = $db->one("SELECT id FROM user_verifications WHERE user_id=? AND status='pending' LIMIT 1", [Auth::id()]);
if ($existing) Response::fail('มีคำขอยืนยันตัวตนที่กำลังรอตรวจสอบอยู่แล้ว', 409);

$directory = BELUGA_ROOT . '/storage/private/verifications';
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
  throw new RuntimeException('Unable to create private verification storage');
}
$documentName = bin2hex(random_bytes(24)) . '.' . $allowedDocuments[$documentMime];
$selfieName = bin2hex(random_bytes(24)) . '.' . $allowedImages[$selfieMime];
$documentPath = $directory . DIRECTORY_SEPARATOR . $documentName;
$selfiePath = $directory . DIRECTORY_SEPARATOR . $selfieName;
if (!move_uploaded_file((string)$_FILES['document']['tmp_name'], $documentPath)) {
  throw new RuntimeException('Unable to store verification document');
}
if (!move_uploaded_file((string)$_FILES['selfie']['tmp_name'], $selfiePath)) {
  unlink($documentPath);
  throw new RuntimeException('Unable to store verification selfie');
}

$relativeDocumentPath = 'storage/private/verifications/' . $documentName;
$relativeSelfiePath = 'storage/private/verifications/' . $selfieName;
$maskedIdentifier = $identifier === '' ? '' : str_repeat('*', max(0, strlen($identifier) - 4)) . substr($identifier, -4);
$identifierHash = $identifier === '' ? '' : hash_hmac('sha256', $identifier, APP_KEY);
try {
  $id = $db->transaction(function () use ($db, $verificationType, $documentType, $relativeDocumentPath, $relativeSelfiePath, $identifierHash, $maskedIdentifier, $identifier, $personalDataCiphertext, $bankAccountMasked, $privacyNoticeVersion): int {
    $newId = $db->insert(
      "INSERT INTO user_verifications
        (user_id, verification_type, document_type, document_path, selfie_path, identifier_hash, identifier_masked,
         personal_data_ciphertext, bank_account_masked, pdpa_consent_at, pdpa_notice_version)
       VALUES (?,?,?,?,?,?,?,?,?,NOW(),?)",
      [Auth::id(), $verificationType, $documentType, $relativeDocumentPath, $relativeSelfiePath, $identifierHash, $maskedIdentifier,
       $personalDataCiphertext, $bankAccountMasked, $privacyNoticeVersion]
    );
    Audit::log('verification.submit', 'user_verifications', $newId, [
      'verification_type' => $verificationType,
      'document_type' => $documentType,
      'identifier_provided' => $identifier !== '',
      'pdpa_notice_version' => $privacyNoticeVersion,
    ]);
    return $newId;
  });
} catch (Throwable $error) {
  if (is_file($documentPath)) unlink($documentPath);
  if (is_file($selfiePath)) unlink($selfiePath);
  throw $error;
}

Response::ok(['id' => $id, 'status' => 'pending', 'message' => 'ส่งเอกสารเพื่อรอตรวจสอบแล้ว']);
