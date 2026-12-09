<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Audit, Database, RBAC, Request, Response, Security};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

if (Request::method() === 'GET') {
  $orderId = Request::int('order_id');
  $orderNo = Request::str('order_no');
  if (!$orderId && $orderNo === '') {
    Response::fail('ต้องระบุ order_id หรือ order_no', 422);
  }
  $where = $orderId ? 'id=?' : 'order_no=?';
  $param = $orderId ?: $orderNo;
  $order = $db->one("SELECT id, buyer_id, seller_id, slip_path FROM orders WHERE {$where}", [$param]);
  if (!$order) {
    Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
  }
  if ((int)$order['buyer_id'] !== $uid && (int)$order['seller_id'] !== $uid && !Auth::isStaff()) {
    Response::fail('ไม่มีสิทธิ์เข้าถึงหลักฐานการชำระเงินนี้', 403);
  }

  $storedPath = (string)($order['slip_path'] ?? '');
  if (!preg_match('#^storage/private/orders/[a-f0-9]{48}\.(jpg|png|webp)$#', $storedPath, $matches)) {
    Response::fail('ยังไม่มีหลักฐานการชำระเงินสำหรับคำสั่งซื้อนี้', 404);
  }
  $privateRoot = realpath(BELUGA_ROOT . '/storage/private/orders');
  $filePath = realpath(BELUGA_ROOT . '/' . $storedPath);
  if ($privateRoot === false || $filePath === false
    || !str_starts_with($filePath, $privateRoot . DIRECTORY_SEPARATOR)
    || !is_file($filePath)) {
    Response::fail('ไม่พบไฟล์หลักฐานในระบบ', 404);
  }

  $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$matches[1]];
  header('Content-Type: ' . $mime);
  header('Content-Disposition: inline; filename="order-slip-' . $order['id'] . '.' . $matches[1] . '"');
  header('Cache-Control: private, no-store, max-age=0');
  header('X-Content-Type-Options: nosniff');
  readfile($filePath);
  exit;
}

if (Request::method() !== 'POST') {
  Response::fail('Method not allowed', 405);
}

$orderId = (int)($_POST['order_id'] ?? 0);
$orderNo = trim((string)($_POST['order_no'] ?? ''));

if (!$orderId && $orderNo === '') {
  Response::fail('ต้องระบุรหัสคำสั่งซื้อ', 422);
}

$where = $orderId ? 'id=?' : 'order_no=?';
$param = $orderId ?: $orderNo;
$order = $db->one("SELECT * FROM orders WHERE {$where}", [$param]);
if (!$order) {
  Response::fail('ไม่พบคำสั่งซื้อนี้', 404);
}

// Only buyer or staff can upload slip
if ((int)$order['buyer_id'] !== $uid && !Auth::isStaff()) {
  Response::fail('เฉพาะผู้ซื้อเท่านั้นที่สามารถส่งหลักฐานการชำระเงินได้', 403);
}

$upload = $_FILES['slip'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
  Response::fail('กรุณาเลือกไฟล์สลิปหรือหลักฐานการโอน', 422);
}

$uploadError = filter_var($upload['error'] ?? null, FILTER_VALIDATE_INT);
if ($uploadError !== UPLOAD_ERR_OK) {
  Response::fail('อัปโหลดหลักฐานไม่สำเร็จ (ข้อผิดพลาดรหัส ' . $uploadError . ')', 422);
}

$uploadSize = filter_var($upload['size'] ?? null, FILTER_VALIDATE_INT);
$temporaryPath = $upload['tmp_name'] ?? null;
if ($uploadSize === false || $uploadSize < 1 || $uploadSize > 5 * 1024 * 1024) {
  Response::fail('ไฟล์หลักฐานต้องมีขนาดไม่เกิน 5 MB', 422);
}

if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
  Response::fail('ไฟล์หลักฐานอัปโหลดไม่ถูกต้อง', 422);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
$imageInfo = @getimagesize($temporaryPath);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensions[$mime]) || $imageInfo === false || $imageInfo[0] * $imageInfo[1] > 40000000) {
  Response::fail('รองรับเฉพาะภาพสลิป JPEG, PNG หรือ WebP ที่ถูกต้อง', 415);
}

$extension = $extensions[$mime];
$directory = BELUGA_ROOT . '/storage/private/orders';
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
  throw new RuntimeException('Unable to create private order storage');
}

$filename = bin2hex(random_bytes(24)) . '.' . $extension;
$newFile = $directory . DIRECTORY_SEPARATOR . $filename;
$newPath = 'storage/private/orders/' . $filename;
if (!move_uploaded_file($temporaryPath, $newFile)) {
  throw new RuntimeException('Unable to store order slip proof');
}

// Update DB
$orderId = (int)$order['id'];
$db->transaction(function () use ($db, $orderId, $newPath, $uid, $order) {
  $db->q(
    "UPDATE orders SET slip_path=?, payment_status='paid', paid_at=COALESCE(paid_at, NOW()) WHERE id=?",
    [$newPath, $orderId]
  );

  $db->insert(
    "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name)
     VALUES (?, 'slip_uploaded', 'แนบสลิปชำระเงินเรียบร้อย', 'ผู้ซื้อได้ส่งหลักฐานการชำระเงินแล้ว ระบบกำลังดำเนินการตรวจสอบ', 'ระบบรับชำระเงิน Beluga Escrow')",
    [$orderId]
  );

  Audit::log('order.slip_uploaded', 'orders', $orderId, [
    'order_no' => $order['order_no'],
    'buyer_id' => $uid,
    'slip' => $newPath
  ]);
});

Response::ok([
  'message' => 'บันทึกหลักฐานการชำระเงินเรียบร้อยแล้ว',
  'slip_path' => $newPath,
  'slip_url' => BASE_URL . '/api/orders/proof?order_id=' . $orderId
]);
