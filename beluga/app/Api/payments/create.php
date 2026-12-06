<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit, Auth, PackagePricing};

if (!Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$payload = Request::jsonBody();
$packageId = filter_var($payload['package_id'] ?? null, FILTER_VALIDATE_INT);
if ($packageId === false || $packageId < 1) Response::fail('ต้องเลือกแพ็กเกจ', 422);
$packageId = (int)$packageId;

$methodValue = $payload['method'] ?? null;
if (!is_string($methodValue)) Response::fail('ช่องทางชำระเงินไม่ถูกต้อง', 422);
$method = trim($methodValue);
if (!in_array($method, ['bank_transfer', 'qr_promptpay'], true)) {
  Response::fail('ช่องทางชำระเงินนี้ยังไม่เปิดให้บริการ', 422);
}

$tokenValue = $payload['request_token'] ?? null;
if (!is_string($tokenValue)) Response::fail('รหัสคำสั่งซื้อไม่ถูกต้อง กรุณาลองใหม่', 422);
$requestToken = trim($tokenValue);
if (!preg_match('/^[A-Za-z0-9._-]{16,128}$/', $requestToken)) {
  Response::fail('รหัสคำสั่งซื้อไม่ถูกต้อง กรุณาลองใหม่', 422);
}

$db = Database::i();
$uid = Auth::id();
$requestKey = hash_hmac('sha256', $uid . '|' . $requestToken, APP_KEY);
$existing = $db->one(
  "SELECT payment_no, package_id, method, amount
   FROM payments WHERE request_key=?",
  [$requestKey]
);
if ($existing) {
  if ((int)$existing['package_id'] !== $packageId || $existing['method'] !== $method) {
    Response::fail('รหัสคำสั่งซื้อนี้ถูกใช้กับข้อมูลอื่นแล้ว', 409);
  }
  if ((float)$existing['amount'] <= 0) {
    Response::fail('แพ็กเกจฟรีไม่ต้องชำระเงิน กรุณาเปิดใช้งานจากหน้าสรุปแพ็กเกจ', 409);
  }
  Response::ok([
    'payment_no' => $existing['payment_no'],
    'amount' => (float)$existing['amount'],
    'duplicate' => true,
  ]);
}

$pkg = $db->one("SELECT * FROM packages WHERE id=? AND is_active=1 AND is_archived=0", [$packageId]);
if (!$pkg) Response::fail('แพ็กเกจนี้ไม่เปิดขายแล้ว', 409);
if ((float)$pkg['price'] <= 0) {
  Response::fail('แพ็กเกจฟรีไม่ต้องชำระเงิน กรุณาเปิดใช้งานจากหน้าสรุปแพ็กเกจ', 409);
}

$account = $db->one(
  "SELECT bank_name, account_name, account_number, promptpay, qr_image_path
   FROM payment_accounts
   WHERE is_active=1
   ORDER BY is_primary DESC, sort_order ASC, id ASC
   LIMIT 1"
);
if (!$account) Response::fail('ยังไม่มีบัญชีรับชำระเงินที่เปิดใช้งาน', 409);

$hasBankAccount = trim((string)$account['bank_name']) !== ''
  && trim((string)$account['account_name']) !== ''
  && trim((string)$account['account_number']) !== '';
$hasPromptPay = trim((string)$account['promptpay']) !== '';
$qrImagePath = trim((string)($account['qr_image_path'] ?? ''));
$hasQrImage = false;
if ($qrImagePath !== '') {
  $relativePath = ltrim(str_replace('\\', '/', $qrImagePath), '/');
  $publicRoot = realpath(BELUGA_ROOT . '/public/uploads');
  $qrImage = realpath(BELUGA_ROOT . '/public/' . $relativePath);
  $hasQrImage = $publicRoot !== false
    && $qrImage !== false
    && str_starts_with($qrImage, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($qrImage);
}

if (($method === 'bank_transfer' && !$hasBankAccount)
  || ($method === 'qr_promptpay' && !$hasPromptPay && !$hasQrImage)) {
  Response::fail('ช่องทางชำระเงินนี้ยังไม่พร้อมใช้งาน กรุณาเลือกช่องทางอื่น', 409);
}

$quote = PackagePricing::quote((float)$pkg['price']);
$accountSnapshot = [
  'bank_name' => (string)$account['bank_name'],
  'account_name' => (string)$account['account_name'],
  'account_number' => (string)$account['account_number'],
  'promptpay' => (string)$account['promptpay'],
  'qr_image_path' => $hasQrImage ? $relativePath : '',
];

try {
  $result = $db->transaction(function () use ($db, $uid, $packageId, $method, $requestKey, $quote, $accountSnapshot): array {
    $paymentNo = 'PMT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $approvalKey = hash('sha256', random_bytes(32));
    $id = $db->insert(
      "INSERT INTO payments
         (payment_no, user_id, package_id, amount, subtotal_amount, vat_amount, method, status, idempotency_key, request_key, payment_account_snapshot)
       VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
      [
        $paymentNo,
        $uid,
        $packageId,
        $quote['total'],
        $quote['subtotal'],
        $quote['vat'],
        $method,
        $approvalKey,
        $requestKey,
        json_encode($accountSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
      ]
    );
    $db->q(
      "INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note)
       VALUES (?, 'new', 'pending', ?, 'สร้างคำสั่งซื้อแพ็กเกจ')",
      [$id, $uid]
    );
    Audit::log('payment.create', 'payments', $id, [
      'payment_no' => $paymentNo,
      'package_id' => $packageId,
      'method' => $method,
    ]);

    return [
      'payment_id' => $id,
      'payment_no' => $paymentNo,
      'amount' => $quote['total'],
      'duplicate' => false,
    ];
  });
} catch (PDOException $error) {
  if ($error->getCode() !== '23000') throw $error;
  $existingPayment = $db->one(
    "SELECT payment_no, package_id, method, amount FROM payments WHERE request_key=?",
    [$requestKey]
  );
  if (!$existingPayment) throw $error;
  if ((int)$existingPayment['package_id'] !== $packageId || $existingPayment['method'] !== $method) {
    Response::fail('รหัสคำสั่งซื้อนี้ถูกใช้กับข้อมูลอื่นแล้ว', 409);
  }
  $result = [
    'payment_no' => $existingPayment['payment_no'],
    'amount' => (float)$existingPayment['amount'],
    'duplicate' => true,
  ];
}

Response::ok([
  'payment_no' => $result['payment_no'],
  'amount' => (float)$result['amount'],
  'duplicate' => (bool)$result['duplicate'],
]);
