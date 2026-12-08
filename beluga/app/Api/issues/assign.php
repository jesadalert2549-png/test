<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit};

RBAC::guard('issues.manage');
$db = Database::i();

$body = Request::jsonBody();
$ticketId = (int)($body['issue_id'] ?? $body['id'] ?? 0);
$assignedTo = isset($body['assigned_to']) && $body['assigned_to'] !== '' ? (int)$body['assigned_to'] : null;

if (!$ticketId) {
  Response::fail('ต้องระบุ ID ของ Ticket', 422);
}

$ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
if (!$ticket) {
  Response::fail('ไม่พบ Ticket นี้', 404);
}

$staffName = 'ไม่ระบุ';
if ($assignedTo) {
  $staff = $db->one("SELECT id, first_name, last_name, email FROM users WHERE id = ?", [$assignedTo]);
  if (!$staff) {
    Response::fail('ไม่พบเจ้าหน้าที่ที่ระบุ', 404);
  }
  $staffName = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')) ?: $staff['email'];
}

$db->q("UPDATE issue_reports SET assigned_to = ? WHERE id = ?", [$assignedTo, $ticketId]);

// Log internal note
$actorId = Auth::id();
$noteMsg = $assignedTo
  ? "📌 มอบหมายเคสให้: {$staffName}"
  : "📌 ยกเลิกการมอบหมายผู้ดูแลเคส";

$db->q(
  "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
   VALUES (?, ?, 1, 1, ?)",
  [$ticketId, $actorId, $noteMsg]
);

Audit::log('issue.assign', 'issue_reports', $ticketId, [
  'assigned_to' => $assignedTo,
  'staff_name' => $staffName,
]);

// If assigned to another person, notify them
if ($assignedTo && $assignedTo !== $actorId) {
  $db->q(
    "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_assigned', ?, ?, ?)",
    [
      $assignedTo,
      'คุณได้รับมอบหมายเคส #' . $ticket['ticket_no'],
      'หัวข้อ: ' . mb_substr($ticket['subject'], 0, 80),
      '/admin/issues?id=' . $ticketId
    ]
  );
}

Response::ok([
  'assigned_to' => $assignedTo,
  'staff_name' => $staffName,
  'message' => 'มอบหมายเคสเรียบร้อยแล้ว'
]);
