<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit};

RBAC::guard('payments.configure');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$label = trim((string)($payload['label'] ?? ''));
$bankName = trim((string)($payload['bank_name'] ?? ''));
$accountName = trim((string)($payload['account_name'] ?? ''));
$accountNumber = trim((string)($payload['account_number'] ?? ''));
$promptpay = preg_replace('/[^0-9]/', '', (string)($payload['promptpay'] ?? ''));
$qrImagePath = trim((string)($payload['qr_image_path'] ?? ''));
$isPrimary = !empty($payload['is_primary']) ? 1 : 0;
$isActive = array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1;
$sortOrder = max(0, (int)($payload['sort_order'] ?? 0));

if ($bankName === '' && $accountName === '' && $accountNumber === '' && $promptpay === '' && $qrImagePath === '') {
  Response::fail('กรุณากรอกข้อมูลบัญชีรับเงินอย่างน้อยหนึ่งช่อง', 422);
}

$db = Database::i();
$savedId = $id;
$db->transaction(function () use ($db, &$savedId, $label, $bankName, $accountName, $accountNumber, $promptpay, $qrImagePath, $isPrimary, $isActive, $sortOrder) {
  $id = $savedId;
  if ($id > 0) {
    $exists = $db->one("SELECT id FROM payment_accounts WHERE id=?", [$id]);
    if (!$exists) Response::fail('ไม่พบบัญชีรับเงินนี้', 404);
    $db->q(
      "UPDATE payment_accounts SET
        label=?, bank_name=?, account_name=?, account_number=?, promptpay=?,
        qr_image_path=?, is_primary=?, is_active=?, sort_order=?, updated_by=?
       WHERE id=?",
      [$label, $bankName, $accountName, $accountNumber, $promptpay, $qrImagePath ?: null,
       $isPrimary, $isActive, $sortOrder, Auth::id(), $id]
    );
  } else {
    $savedId = $db->insert(
      "INSERT INTO payment_accounts
        (label, bank_name, account_name, account_number, promptpay, qr_image_path, is_primary, is_active, sort_order, updated_by)
       VALUES (?,?,?,?,?,?,?,?,?,?)",
      [$label, $bankName, $accountName, $accountNumber, $promptpay, $qrImagePath ?: null,
       $isPrimary, $isActive, $sortOrder, Auth::id()]
    );
    $id = $savedId;
  }

  if ($isPrimary) {
    $db->q("UPDATE payment_accounts SET is_primary=0 WHERE id<>?", [$id]);
  } elseif (!$db->val("SELECT id FROM payment_accounts WHERE is_primary=1 AND is_active=1 LIMIT 1")) {
    $db->q("UPDATE payment_accounts SET is_primary=1 WHERE id=? AND is_active=1", [$id]);
  }
});
Audit::log('payment_account.save', 'payment_accounts', $savedId, [
  'label' => $label,
  'bank_name' => $bankName,
  'is_primary' => $isPrimary,
  'is_active' => $isActive,
]);
Response::ok(['id' => $savedId]);
