<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit, Security};

$userId = Auth::id();
$db = Database::i();

$guestName = null;
$guestEmail = null;
$guestPhone = null;

// Support both form-data and json
$json = Request::jsonBody();
$body = !empty($_POST) ? $_POST : (is_array($json) ? $json : []);

if (!$userId) {
  // Visitor / Guest mode
  $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
  if (!Security::rateLimit('guest-issue:' . $ip, 6, 300)) {
    Response::fail('คุณส่งรายงานปัญหาถี่เกินไป กรุณารอสักครู่ (5 นาที)', 429);
  }
  $guestName = trim((string)($body['guest_name'] ?? 'ผู้เยี่ยมชม'));
  $guestEmail = trim((string)($body['guest_email'] ?? ''));
  $guestPhone = trim((string)($body['guest_phone'] ?? ''));

  if ($guestEmail !== '' && !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
    Response::fail('กรุณาระบุอีเมลให้ถูกต้องสำหรับการติดต่อกลับ', 422);
  }

  // If visitor entered email that belongs to a user, auto-link
  if ($guestEmail !== '') {
    $matched = $db->one("SELECT id FROM users WHERE email = ?", [$guestEmail]);
    if ($matched) {
      $userId = (int)$matched['id'];
    }
  }
} else {
  if (!Security::rateLimit('issue-create:' . $userId, 10, 300)) {
    Response::fail('คุณส่งรายงานปัญหาถี่เกินไป กรุณารอสักครู่ (5 นาที)', 429);
  }
}

$pageUrl = trim((string)($body['page_url'] ?? ''));

$category = trim((string)($body['category'] ?? 'other'));
$subtype = trim((string)($body['subtype'] ?? 'other'));
$subject = trim((string)($body['subject'] ?? ''));
$description = trim((string)($body['description'] ?? ''));
$priority = trim((string)($body['priority'] ?? 'medium'));
$paymentId = !empty($body['payment_id']) ? (int)$body['payment_id'] : null;
$orderId = !empty($body['order_id']) ? (int)$body['order_id'] : null;
$listingId = !empty($body['listing_id']) ? (int)$body['listing_id'] : null;
$disputedAmount = isset($body['disputed_amount']) && $body['disputed_amount'] !== '' ? (float)$body['disputed_amount'] : null;

if (mb_strlen($subject) < 3) {
  Response::fail('กรุณาระบุหัวข้อปัญหาอย่างน้อย 3 ตัวอักษร', 422);
}
if (mb_strlen($description) < 5) {
  Response::fail('กรุณาระบุรายละเอียดปัญหาให้ชัดเจนอย่างน้อย 5 ตัวอักษร', 422);
}

// Validate priority & category
$validCategories = ['money', 'order', 'account', 'listing', 'fraud', 'technical', 'other'];
if (!in_array($category, $validCategories, true)) {
  $category = 'other';
}

$validPriorities = ['low', 'medium', 'high', 'urgent'];
if (!in_array($priority, $validPriorities, true)) {
  $priority = ($category === 'money') ? 'high' : 'medium';
}

// Auto-lookup payment data if payment_id provided
$refundStatus = 'none';
if ($paymentId) {
  $p = $db->one("SELECT id, amount, user_id FROM payments WHERE id = ?", [$paymentId]);
  if ($p) {
    if ($category === 'money' && ($subtype === 'refund_request' || str_contains($subject, 'คืนเงิน') || str_contains($description, 'คืนเงิน'))) {
      $refundStatus = 'requested';
    }
    if ($disputedAmount === null || $disputedAmount <= 0) {
      $disputedAmount = (float)$p['amount'];
    }
  }
}

// Handle file attachment if uploaded
$proofPath = null;
if (!empty($_FILES['proof']) && is_uploaded_file($_FILES['proof']['tmp_name'])) {
  $file = $_FILES['proof'];
  if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 8 * 1024 * 1024) {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/webp' => 'webp',
      'application/pdf' => 'pdf'
    ];
    if (isset($allowed[$mime])) {
      $ext = $allowed[$mime];
      $dir = BELUGA_ROOT . '/storage/private/issues';
      if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
      }
      $filename = bin2hex(random_bytes(20)) . '.' . $ext;
      if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        $proofPath = 'storage/private/issues/' . $filename;
      }
    }
  }
}

// Generate unique ticket number: TK-YYYYMMDD-XXXX
$datePrefix = date('Ymd');
$ticketNo = 'TK-' . $datePrefix . '-' . strtoupper(bin2hex(random_bytes(3)));

// Ensure ticket_no is unique
while ($db->one("SELECT id FROM issue_reports WHERE ticket_no = ?", [$ticketNo])) {
  $ticketNo = 'TK-' . $datePrefix . '-' . strtoupper(bin2hex(random_bytes(3)));
}

// Insert into issue_reports
$db->q(
  "INSERT INTO issue_reports (
    ticket_no, user_id, category, subtype, priority, status, subject, description,
    payment_id, order_id, listing_id, disputed_amount, refund_status, proof_image,
    guest_name, guest_email, guest_phone, page_url
  ) VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
  [
    $ticketNo,
    $userId,
    $category,
    $subtype,
    $priority,
    $subject,
    $description,
    $paymentId,
    $orderId,
    $listingId,
    $disputedAmount,
    $refundStatus,
    $proofPath,
    $guestName,
    $guestEmail,
    $guestPhone,
    $pageUrl
  ]
);

$ticketId = $db->lastId();

// Audit log
Audit::log('issue.create', 'issue_reports', $ticketId, [
  'ticket_no' => $ticketNo,
  'category' => $category,
  'priority' => $priority,
  'disputed_amount' => $disputedAmount,
]);

// Notify founder and staff
$staffUsers = $db->all(
  "SELECT u.id FROM users u
   JOIN roles r ON r.id = u.role_id
   WHERE r.code IN ('founder', 'admin', 'finance') AND u.status = 'active'"
);
$notifTitle = ($category === 'money' ? '🚨 [เรื่องเงินด่วน] ' : '📋 ') . 'รายงานปัญหาใหม่: #' . $ticketNo;
$notifBody = mb_substr($subject, 0, 80) . ($disputedAmount ? ' (ยอด ฿' . number_format($disputedAmount, 2) . ')' : '');

foreach ($staffUsers as $s) {
  $db->q(
    "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_created', ?, ?, ?)",
    [(int)$s['id'], $notifTitle, $notifBody, '/admin/issues?id=' . $ticketId]
  );
}

Response::ok([
  'ticket_id' => $ticketId,
  'ticket_no' => $ticketNo,
  'message' => 'ส่งรายงานปัญหาเรียบร้อยแล้ว เจ้าหน้าที่จะดำเนินการตรวจสอบโดยเร็ว',
]);
