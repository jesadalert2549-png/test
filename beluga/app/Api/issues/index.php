<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth};

RBAC::guardUser();
$db = Database::i();
$userId = Auth::id();
$isStaff = RBAC::can('issues.view');

if ($isStaff) {
  // Staff view with extensive filters and summary metrics
  $status = Request::str('status', '');
  $category = Request::str('category', '');
  $priority = Request::str('priority', '');
  $assignedTo = Request::str('assigned_to', '');
  $search = trim(Request::str('q', ''));
  $moneyOnly = !empty(Request::str('money_only'));

  $where = ['1=1'];
  $params = [];

  if ($status !== '') {
    $where[] = 'r.status = ?';
    $params[] = $status;
  }
  if ($category !== '') {
    $where[] = 'r.category = ?';
    $params[] = $category;
  }
  if ($priority !== '') {
    $where[] = 'r.priority = ?';
    $params[] = $priority;
  }
  if ($assignedTo !== '') {
    if ($assignedTo === 'unassigned') {
      $where[] = 'r.assigned_to IS NULL';
    } elseif ($assignedTo === 'me') {
      $where[] = 'r.assigned_to = ?';
      $params[] = $userId;
    } else {
      $where[] = 'r.assigned_to = ?';
      $params[] = (int)$assignedTo;
    }
  }
  if ($moneyOnly) {
    $where[] = "(r.category = 'money' OR r.payment_id IS NOT NULL OR r.disputed_amount > 0 OR r.refund_status != 'none')";
  }
  if ($search !== '') {
    $where[] = '(r.ticket_no LIKE ? OR r.subject LIKE ? OR COALESCE(u.email, r.guest_email) LIKE ? OR COALESCE(u.phone, r.guest_phone) LIKE ? OR p.payment_no LIKE ? OR o.order_no LIKE ?)';
    $s = '%' . $search . '%';
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
  }

  $whereSql = implode(' AND ', $where);

  // Tickets list
  $sql = "SELECT r.*,
                 COALESCE(u.email, r.guest_email) AS user_email,
                 COALESCE(u.first_name, r.guest_name, 'ผู้เยี่ยมชม') AS user_first_name,
                 COALESCE(u.last_name, '') AS user_last_name,
                 COALESCE(u.phone, r.guest_phone) AS user_phone,
                 staff.first_name AS assigned_first_name, staff.last_name AS assigned_last_name,
                 p.payment_no, p.amount AS payment_amount, p.status AS payment_status,
                 o.order_no, o.total_amount AS order_amount,
                 (SELECT COUNT(*) FROM issue_comments ic WHERE ic.report_id = r.id) AS comment_count
          FROM issue_reports r
          LEFT JOIN users u ON u.id = r.user_id
          LEFT JOIN users staff ON staff.id = r.assigned_to
          LEFT JOIN payments p ON p.id = r.payment_id
          LEFT JOIN orders o ON o.id = r.order_id
          WHERE {$whereSql}
          ORDER BY
            CASE r.priority
              WHEN 'urgent' THEN 1
              WHEN 'high' THEN 2
              WHEN 'medium' THEN 3
              WHEN 'low' THEN 4
              ELSE 5
            END,
            CASE r.status
              WHEN 'open' THEN 1
              WHEN 'investigating' THEN 2
              WHEN 'waiting_user' THEN 3
              WHEN 'resolved' THEN 4
              WHEN 'closed' THEN 5
              ELSE 6
            END,
            r.created_at DESC
          LIMIT 100";

  try {
    $tickets = $db->all($sql, $params);

    // Metrics summary for admin dashboard top bar
    $metrics = [
      'total_open' => (int)$db->val("SELECT COUNT(*) FROM issue_reports WHERE status IN ('open', 'investigating', 'waiting_user')"),
      'money_open' => (int)$db->val("SELECT COUNT(*) FROM issue_reports WHERE status IN ('open', 'investigating', 'waiting_user') AND (category = 'money' OR payment_id IS NOT NULL OR disputed_amount > 0)"),
      'urgent_open' => (int)$db->val("SELECT COUNT(*) FROM issue_reports WHERE status IN ('open', 'investigating') AND priority IN ('urgent', 'high')"),
      'resolved_today' => (int)$db->val("SELECT COUNT(*) FROM issue_reports WHERE status = 'resolved' AND DATE(resolved_at) = CURDATE()"),
      'assigned_to_me' => (int)$db->val("SELECT COUNT(*) FROM issue_reports WHERE assigned_to = ? AND status IN ('open', 'investigating', 'waiting_user')", [$userId]),
    ];
  } catch (\Throwable $e) {
    $tickets = [];
    $metrics = [
      'total_open' => 0,
      'money_open' => 0,
      'urgent_open' => 0,
      'resolved_today' => 0,
      'assigned_to_me' => 0,
    ];
  }

  Response::ok([
    'is_staff' => true,
    'tickets' => $tickets,
    'metrics' => $metrics,
  ]);
} else {
  // Regular user view - returns only their own tickets
  $sql = "SELECT r.*,
                 p.payment_no, p.amount AS payment_amount, p.status AS payment_status,
                 o.order_no,
                 (SELECT COUNT(*) FROM issue_comments ic WHERE ic.report_id = r.id AND ic.is_internal = 0) AS comment_count
          FROM issue_reports r
          LEFT JOIN payments p ON p.id = r.payment_id
          LEFT JOIN orders o ON o.id = r.order_id
          WHERE r.user_id = ?
          ORDER BY r.created_at DESC
          LIMIT 50";
  $tickets = $db->all($sql, [$userId]);

  Response::ok([
    'is_staff' => false,
    'tickets' => $tickets,
  ]);
}
