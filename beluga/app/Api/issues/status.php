<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit};

RBAC::guard('issues.manage');
$db = Database::i();
$staffId = Auth::id();

$body = Request::jsonBody();
$ticketId = (int)($body['issue_id'] ?? $body['id'] ?? 0);
$status = trim((string)($body['status'] ?? ''));
$adminReply = isset($body['admin_reply']) ? trim((string)$body['admin_reply']) : null;
$internalNote = isset($body['internal_note']) ? trim((string)$body['internal_note']) : null;

if (!$ticketId) {
  Response::fail('ต้องระบุ ID ของ Ticket', 422);
}

$allowedStatuses = ['open', 'investigating', 'waiting_user', 'resolved', 'closed', 'rejected'];
if (!in_array($status, $allowedStatuses, true)) {
  Response::fail('สถานะไม่ถูกต้อง', 422);
}

// Check close permission if closing or rejecting
if (in_array($status, ['closed', 'rejected'], true) && !RBAC::can('issues.close')) {
  Response::fail('คุณไม่มีสิทธิ์ปิดหรือปฏิเสธเคสนี้ (ต้องมีสิทธิ์ issues.close)', 403);
}

$ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
if (!$ticket) {
  Response::fail('ไม่พบ Ticket นี้', 404);
}

$oldStatus = $ticket['status'];
$updates = ['status = ?'];
$params = [$status];

if (in_array($status, ['resolved', 'closed', 'rejected'], true)) {
  $updates[] = 'resolved_by = ?';
  $params[] = $staffId;
  $updates[] = 'resolved_at = NOW()';
}

if ($adminReply !== null && $adminReply !== '') {
  $updates[] = 'admin_reply = ?';
  $params[] = $adminReply;
}

if ($internalNote !== null && $internalNote !== '') {
  $updates[] = 'internal_note = ?';
  $params[] = $internalNote;
}

$params[] = $ticketId;
$updateSql = implode(', ', $updates);
$db->q("UPDATE issue_reports SET {$updateSql} WHERE id = ?", $params);

// Add automatic comment to thread
$statusTh = [
  'open' => 'เปิดเคสใหม่',
  'investigating' => 'กำลังตรวจสอบข้อมูล',
  'waiting_user' => 'รอข้อมูลเพิ่มเติมจากผู้ใช้',
  'resolved' => 'แก้ไขปัญหาเสร็จสิ้น',
  'closed' => 'ปิดเคสเรียบร้อย',
  'rejected' => 'ปฏิเสธคำร้องเรียน'
][$status] ?? $status;

$statusMessage = "🔔 สถานะเปลี่ยนเป็น: {$statusTh}" . ($adminReply ? "\nรายละเอียด: {$adminReply}" : '');
$db->q(
  "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
   VALUES (?, ?, 1, 0, ?)",
  [$ticketId, $staffId, $statusMessage]
);

// If internal note provided, save internal comment
if ($internalNote !== null && $internalNote !== '') {
  $db->q(
    "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
     VALUES (?, ?, 1, 1, ?)",
    [$ticketId, $staffId, '🔒 [Internal Note] ' . $internalNote]
  );
}

// Log audit
Audit::log('issue.status_change', 'issue_reports', $ticketId, [
  'old_status' => $oldStatus,
  'new_status' => $status,
  'admin_reply' => $adminReply,
]);

// Notify user
$db->q(
  "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_status', ?, ?, ?)",
  [
    (int)$ticket['user_id'],
    'อัปเดตสถานะเคส #' . $ticket['ticket_no'] . ': ' . $statusTh,
    $adminReply ?: "สถานะเคสของท่านได้รับการปรับปรุงเป็น {$statusTh}",
    '/dashboard/issues?id=' . $ticketId
  ]
);

Response::ok([
  'status' => $status,
  'message' => 'อัปเดตสถานะเคสเรียบร้อยแล้ว'
]);
