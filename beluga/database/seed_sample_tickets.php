<?php
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

$db = Database::i();

// Ensure test tickets exist
$existing = $db->val("SELECT COUNT(*) FROM issue_reports");
if ($existing > 0) {
  echo "Found {$existing} existing tickets. No need to seed.\n";
  exit;
}

$user = $db->one("SELECT * FROM users WHERE email != 'founder@beluga.com' LIMIT 1");
if (!$user) {
  $user = $db->one("SELECT * FROM users LIMIT 1");
}

$payment = $db->one("SELECT * FROM payments WHERE status IN ('pending', 'pending_verification') LIMIT 1");
if (!$payment) {
  $payment = $db->one("SELECT * FROM payments LIMIT 1");
}

$order = $db->one("SELECT * FROM orders LIMIT 1");

// 1. Money Issue
$db->q(
  "INSERT INTO issue_reports (
    ticket_no, user_id, category, subtype, priority, status, subject, description,
    payment_id, disputed_amount, refund_status
  ) VALUES (?, ?, 'money', 'slip_not_approved', 'urgent', 'open', ?, ?, ?, ?, 'requested')",
  [
    'TK-' . date('Ymd') . '-A101',
    $user['id'],
    'โอนเงินค่าแพ็กเกจแล้ว ยอดไม่ปรับอัตโนมัติ (ยอด ฿1,500.00)',
    'แจ้งโอนเงินผ่าน K-Bank เมื่อเวลา 14:32 น. เลขอ้างอิง TXN99887766 แนบสลิปมาแล้วแต่ระบบยังขึ้นรอตรวจสอบ รบกวนเจ้าหน้าที่ช่วยอนุมัติให้ด้วยครับ',
    $payment ? (int)$payment['id'] : null,
    1500.00
  ]
);

// 2. Order Issue
$db->q(
  "INSERT INTO issue_reports (
    ticket_no, user_id, category, subtype, priority, status, subject, description,
    order_id, disputed_amount, refund_status
  ) VALUES (?, ?, 'order', 'not_as_described', 'high', 'investigating', ?, ?, ?, ?, 'none')",
  [
    'TK-' . date('Ymd') . '-B202',
    $user['id'],
    'สินค้าที่ได้รับไม่ตรงกับภาพและสเปกที่ระบุในประกาศ',
    'สั่งซื้อโทรศัพท์มือถือ แต่ได้รับของมีตำหนิและรอยแตกรอบตัวเครื่อง ขอเปิดข้อพิพาทและระงับการโอนเงินให้ผู้ขายชั่วคราวครับ',
    $order ? (int)$order['id'] : null,
    4500.00
  ]
);

// 3. General Issue
$db->q(
  "INSERT INTO issue_reports (
    ticket_no, user_id, category, subtype, priority, status, subject, description
  ) VALUES (?, ?, 'account', 'kyc_update', 'medium', 'open', ?, ?)",
  [
    'TK-' . date('Ymd') . '-C303',
    $user['id'],
    'ต้องการขอแก้ไขข้อมูลสมุดบัญชีสำหรับรับเงินโอน',
    'ผมได้ทำการเปลี่ยนเลขที่บัญชีธนาคารใหม่ ต้องการส่งเอกสารหน้าสมุดบัญชีเล่มใหม่ให้แอดมินช่วยอัปเดตและตรวจยืนยันให้ครับ'
  ]
);

echo "✓ 3 sample tickets created successfully!\n";
