<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth};

RBAC::guardUser();
$db = Database::i();
$userId = Auth::id();
$isStaff = RBAC::can('issues.view');

$ticketId = Request::int('id');
$ticketNo = trim(Request::str('ticket_no', ''));

if (!$ticketId && $ticketNo === '') {
  Response::fail('ต้องระบุ ID หรือหมายเลข Ticket', 422);
}

$ticket = $ticketId
  ? $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId])
  : $db->one("SELECT * FROM issue_reports WHERE ticket_no = ?", [$ticketNo]);

if (!$ticket) {
  Response::fail('ไม่พบรายงานปัญหานี้', 404);
}

$ticketId = (int)$ticket['id'];

// Check permission
if (!$isStaff && (int)$ticket['user_id'] !== $userId) {
  Response::fail('คุณไม่มีสิทธิ์เข้าถึงรายงานปัญหานี้', 403);
}

// User (reporter) details
$reporter = null;
if (!empty($ticket['user_id'])) {
  $reporter = $db->one("SELECT id, email, first_name, last_name, phone, role_id, created_at FROM users WHERE id = ?", [(int)$ticket['user_id']]);
}
if (!$reporter) {
  $reporter = [
    'id' => null,
    'email' => $ticket['guest_email'] ?: '—',
    'first_name' => $ticket['guest_name'] ?: 'ผู้เยี่ยมชม (Guest)',
    'last_name' => '',
    'phone' => $ticket['guest_phone'] ?: '',
    'role_id' => null,
    'created_at' => null,
  ];
}

// Linked payment details
$payment = null;
if (!empty($ticket['payment_id'])) {
  $payment = $db->one(
    "SELECT p.*, pk.name_th AS package_name, pk.price AS package_price
     FROM payments p
     LEFT JOIN packages pk ON pk.id = p.package_id
     WHERE p.id = ?",
    [(int)$ticket['payment_id']]
  );
}

// Linked order details
$order = null;
if (!empty($ticket['order_id'])) {
  $order = $db->one(
    "SELECT o.*, l.title AS listing_title,
            b.first_name AS buyer_first_name, b.last_name AS buyer_last_name, b.email AS buyer_email,
            s.first_name AS seller_first_name, s.last_name AS seller_last_name, s.email AS seller_email
     FROM orders o
     LEFT JOIN listings l ON l.id = o.listing_id
     LEFT JOIN users b ON b.id = o.buyer_id
     LEFT JOIN users s ON s.id = o.seller_id
     WHERE o.id = ?",
    [(int)$ticket['order_id']]
  );
}

// Linked listing details
$listing = null;
if (!empty($ticket['listing_id'])) {
  $listing = $db->one(
    "SELECT id, title, price, status, views_count FROM listings WHERE id = ?",
    [(int)$ticket['listing_id']]
  );
}

// Assigned staff
$assignedStaff = null;
if (!empty($ticket['assigned_to'])) {
  $assignedStaff = $db->one(
    "SELECT id, first_name, last_name, email FROM users WHERE id = ?",
    [(int)$ticket['assigned_to']]
  );
}

// Resolved by
$resolvedBy = null;
if (!empty($ticket['resolved_by'])) {
  $resolvedBy = $db->one(
    "SELECT id, first_name, last_name, email FROM users WHERE id = ?",
    [(int)$ticket['resolved_by']]
  );
}

// Comments thread
$commentWhere = $isStaff ? "WHERE ic.report_id = ?" : "WHERE ic.report_id = ? AND ic.is_internal = 0";
$comments = $db->all(
  "SELECT ic.*, u.first_name, u.last_name, u.email, r.code AS role_code, r.name_th AS role_name
   FROM issue_comments ic
   LEFT JOIN users u ON u.id = ic.author_id
   LEFT JOIN roles r ON r.id = u.role_id
   {$commentWhere}
   ORDER BY ic.created_at ASC",
  [$ticketId]
);

// If staff, also fetch available staff members for reassigning
$staffList = [];
if ($isStaff) {
  $staffList = $db->all(
    "SELECT u.id, u.first_name, u.last_name, r.name_th AS role_name
     FROM users u
     JOIN roles r ON r.id = u.role_id
     WHERE r.code IN ('founder', 'admin', 'finance', 'payadmin', 'support', 'moderator')
       AND u.status = 'active'
     ORDER BY u.first_name ASC"
  );
}

Response::ok([
  'ticket' => $ticket,
  'reporter' => $reporter,
  'payment' => $payment,
  'order' => $order,
  'listing' => $listing,
  'assigned_staff' => $assignedStaff,
  'resolved_by' => $resolvedBy,
  'comments' => $comments,
  'staff_list' => $staffList,
  'can_manage' => RBAC::can('issues.manage'),
  'can_money_approve' => RBAC::can('issues.money.approve'),
  'can_close' => RBAC::can('issues.close'),
]);
