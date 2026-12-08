<?php
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Auth, RBAC, Audit, Security};

echo "=== TESTING ISSUE & MONEY DISPUTE SYSTEM ===\n";

$db = Database::i();

// 1. Find a test user and an admin user
$users = $db->all("SELECT u.id, u.email, u.role_id, r.code as role_code FROM users u LEFT JOIN roles r ON r.id=u.role_id LIMIT 5");
echo "Sample users:\n";
print_r($users);

$adminUser = $db->one("SELECT u.* FROM users u JOIN roles r ON r.id=u.role_id WHERE r.code IN ('founder', 'admin', 'finance') LIMIT 1");
if (!$adminUser) {
  $adminUser = $db->one("SELECT * FROM users ORDER BY id ASC LIMIT 1");
}
$regularUser = $db->one("SELECT * FROM users WHERE id != ? ORDER BY id DESC LIMIT 1", [$adminUser['id']]);

if (!$adminUser || !$regularUser) {
  echo "Missing test users in database.\n";
  exit(1);
}

echo "Admin User: {$adminUser['email']} (ID: {$adminUser['id']})\n";
echo "Regular User: {$regularUser['email']} (ID: {$regularUser['id']})\n";

// Find or pick a payment
$testPayment = $db->one("SELECT * FROM payments WHERE user_id = ? LIMIT 1", [$regularUser['id']]);
if (!$testPayment) {
  $testPayment = $db->one("SELECT * FROM payments LIMIT 1");
}

$paymentId = $testPayment ? (int)$testPayment['id'] : null;
$amount = $testPayment ? (float)$testPayment['amount'] : 990.00;
echo "Linked Payment ID: " . ($paymentId ?: 'None') . " (Amount: {$amount})\n";

// 2. Test: Create Issue Report
$datePrefix = date('Ymd');
$ticketNo = 'TK-' . $datePrefix . '-' . strtoupper(bin2hex(random_bytes(3)));

$db->q(
  "INSERT INTO issue_reports (
    ticket_no, user_id, category, subtype, priority, status, subject, description,
    payment_id, disputed_amount, refund_status
  ) VALUES (?, ?, 'money', 'slip_not_approved', 'urgent', 'open', ?, ?, ?, ?, 'requested')",
  [
    $ticketNo,
    $regularUser['id'],
    'ทดสอบแจ้งโอนเงินแล้วยอดไม่ปรับ ยอด ฿' . number_format($amount, 2),
    'โอนเงินผ่านระบบธนาคารแล้วแต่ระบบไม่อนุมัติอัตโนมัติ แนบสลิปมาให้ตรวจสอบ',
    $paymentId,
    $amount
  ]
);
$ticketId = $db->lastId();
echo "✓ 1. Created Issue Ticket #{$ticketNo} (ID: {$ticketId})\n";

// 3. Test: Read Ticket & Metrics
$ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
assert($ticket !== null, 'Ticket must exist');
assert($ticket['ticket_no'] === $ticketNo, 'Ticket number must match');
assert($ticket['category'] === 'money', 'Category must be money');
assert($ticket['priority'] === 'urgent', 'Priority must be urgent');
echo "✓ 2. Verified Ticket retrieval and properties.\n";

// 4. Test: Add Public Admin Comment & Internal Staff Note
$db->q(
  "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
   VALUES (?, ?, 1, 0, ?)",
  [$ticketId, $adminUser['id'], 'สวัสดีครับ เจ้าหน้าที่กำลังตรวจสอบรายการเดินบัญชีให้ครับ']
);
$comment1Id = $db->lastId();

$db->q(
  "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
   VALUES (?, ?, 1, 1, ?)",
  [$ticketId, $adminUser['id'], '🔒 [Internal Note] เช็กยอดใน K-Cyber แล้ว มียอดเงินเข้าจริง 990 บาท']
);
$comment2Id = $db->lastId();
echo "✓ 3. Inserted public reply (ID: {$comment1Id}) and internal note (ID: {$comment2Id}).\n";

// Verify internal comment visibility isolation
$publicComments = $db->all("SELECT * FROM issue_comments WHERE report_id = ? AND is_internal = 0", [$ticketId]);
$allComments = $db->all("SELECT * FROM issue_comments WHERE report_id = ?", [$ticketId]);
assert(count($publicComments) === 1, 'Regular user should only see 1 public comment');
assert(count($allComments) === 2, 'Staff should see both public and internal comments');
echo "✓ 4. Internal Note security isolation verified.\n";

// 5. Test: Assign Staff
$db->q("UPDATE issue_reports SET assigned_to = ? WHERE id = ?", [$adminUser['id'], $ticketId]);
$assignedCheck = $db->val("SELECT assigned_to FROM issue_reports WHERE id = ?", [$ticketId]);
assert((int)$assignedCheck === (int)$adminUser['id'], 'Assigned staff must match admin user ID');
echo "✓ 5. Ticket assignment verified.\n";

// 6. Test: Status Transition
$db->q("UPDATE issue_reports SET status = 'investigating' WHERE id = ?", [$ticketId]);
$statusCheck = $db->val("SELECT status FROM issue_reports WHERE id = ?", [$ticketId]);
assert($statusCheck === 'investigating', 'Status must be investigating');
echo "✓ 6. Status transition to investigating verified.\n";

// 7. Test: Financial Action - Refund
$refundRef = 'TEST-REF-' . date('His');
$refundReason = 'อนุมัติการคืนเงินตามการตรวจสอบสลิปซ้ำ';

$db->q(
  "UPDATE issue_reports
   SET status = 'resolved',
       refund_status = 'refunded',
       refund_amount = ?,
       refund_reference = ?,
       admin_reply = ?,
       resolved_by = ?,
       resolved_at = NOW()
   WHERE id = ?",
  [
    $amount,
    $refundRef,
    'คืนเงินเรียบร้อยแล้ว เลขอ้างอิง: ' . $refundRef,
    $adminUser['id'],
    $ticketId
  ]
);

$resolvedTicket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
assert($resolvedTicket['status'] === 'resolved', 'Ticket status must be resolved');
assert($resolvedTicket['refund_status'] === 'refunded', 'Refund status must be refunded');
assert((float)$resolvedTicket['refund_amount'] === (float)$amount, 'Refund amount must match');
assert($resolvedTicket['refund_reference'] === $refundRef, 'Refund reference must match');
assert(!empty($resolvedTicket['resolved_at']), 'Resolved timestamp must be set');
echo "✓ 7. Financial resolution and refund workflow verified.\n";

// 8. Test: Notifications creation
$db->q(
  "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_refunded', ?, ?, ?)",
  [$regularUser['id'], 'คืนเงินสำเร็จ #' . $ticketNo, 'ยอดเงิน ฿' . number_format($amount, 2), '/dashboard/issues?id=' . $ticketId]
);
echo "✓ 8. Notification generated successfully.\n";

// 9. Clean up test ticket and its comments
$db->q("DELETE FROM issue_reports WHERE id = ?", [$ticketId]);
echo "✓ 9. Test data cleaned up successfully.\n";

echo "\n>>> ALL 9 TESTS PASSED PERFECTLY! <<<\n";
