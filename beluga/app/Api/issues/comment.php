<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit, Security};

RBAC::guardUser();
$userId = Auth::id();
$db = Database::i();
$isStaff = RBAC::can('issues.manage');

$json = Request::jsonBody();
$body = !empty($_POST) ? $_POST : (is_array($json) ? $json : []);

$ticketId = (int)($body['issue_id'] ?? $body['ticket_id'] ?? 0);
$message = trim((string)($body['message'] ?? ''));
$isInternal = !empty($body['is_internal']) && $isStaff ? 1 : 0;

if (!$ticketId) {
  Response::fail('ต้องระบุ ID ของ Ticket', 422);
}
if ($message === '') {
  Response::fail('กรุณากรอกข้อความตอบกลับ', 422);
}

$ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
if (!$ticket) {
  Response::fail('ไม่พบ Ticket นี้', 404);
}

// Security: Regular user can only comment on their own ticket
if (!$isStaff && (int)$ticket['user_id'] !== $userId) {
  Response::fail('คุณไม่มีสิทธิ์ตอบกลับ Ticket นี้', 403);
}

// Handle file attachment if any
$attachmentPath = null;
if (!empty($_FILES['attachment']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
  $file = $_FILES['attachment'];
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
        $attachmentPath = 'storage/private/issues/' . $filename;
      }
    }
  }
}

// Insert comment
$db->q(
  "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message, attachment_path)
   VALUES (?, ?, ?, ?, ?, ?)",
  [
    $ticketId,
    $userId,
    $isStaff ? 1 : 0,
    $isInternal,
    $message,
    $attachmentPath
  ]
);
$commentId = $db->lastId();

// Status automation & notifications
if ($isStaff) {
  if (!$isInternal) {
    // Staff answered user publicly
    // If ticket was open, mark investigating or waiting_user
    if ($ticket['status'] === 'open') {
      $db->q("UPDATE issue_reports SET status = 'waiting_user', admin_reply = ? WHERE id = ?", [mb_substr($message, 0, 500), $ticketId]);
    } else {
      $db->q("UPDATE issue_reports SET admin_reply = ? WHERE id = ?", [mb_substr($message, 0, 500), $ticketId]);
    }

    // Notify ticket owner
    $db->q(
      "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_reply', ?, ?, ?)",
      [
        (int)$ticket['user_id'],
        'เจ้าหน้าที่ตอบกลับเคส #' . $ticket['ticket_no'],
        mb_substr($message, 0, 100),
        '/dashboard/issues?id=' . $ticketId
      ]
    );
  }
} else {
  // User responded back
  if ($ticket['status'] === 'waiting_user') {
    $db->q("UPDATE issue_reports SET status = 'investigating' WHERE id = ?", [$ticketId]);
  }

  // Notify assigned staff or admins
  $targetStaffId = !empty($ticket['assigned_to']) ? (int)$ticket['assigned_to'] : null;
  if ($targetStaffId) {
    $db->q(
      "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_reply', ?, ?, ?)",
      [
        $targetStaffId,
        'ผู้ใช้ตอบกลับเคส #' . $ticket['ticket_no'],
        mb_substr($message, 0, 100),
        '/admin/issues?id=' . $ticketId
      ]
    );
  }
}

Response::ok([
  'comment_id' => $commentId,
  'is_internal' => (bool)$isInternal,
  'created_at' => date('Y-m-d H:i:s'),
  'message' => 'ส่งข้อความเรียบร้อยแล้ว',
]);
