<?php
declare(strict_types=1);

use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit, PaymentProcessor};

RBAC::guard('issues.money.approve');
$db = Database::i();
$staffId = Auth::id();

$json = Request::jsonBody();
$body = !empty($_POST) ? $_POST : (is_array($json) ? $json : []);

$ticketId = (int)($body['issue_id'] ?? $body['id'] ?? 0);
$action = trim((string)($body['action'] ?? ''));

if (!$ticketId) {
  Response::fail('ต้องระบุ ID ของ Ticket', 422);
}

$ticket = $db->one("SELECT * FROM issue_reports WHERE id = ?", [$ticketId]);
if (!$ticket) {
  Response::fail('ไม่พบ Ticket นี้', 404);
}

// -------------------------------------------------------------
// ACTION 1: อนุมัติยอดชำระเงินที่ลูกค้าแจ้งมีปัญหา (Approve Payment)
// -------------------------------------------------------------
if ($action === 'approve_payment') {
  $paymentId = (int)($ticket['payment_id'] ?? 0);
  if (!$paymentId) {
    Response::fail('Ticket นี้ไม่ได้ผูกกับรายการชำระเงินใดๆ', 422);
  }

  $payment = $db->one("SELECT * FROM payments WHERE id = ?", [$paymentId]);
  if (!$payment) {
    Response::fail('ไม่พบรายการชำระเงินในระบบ', 404);
  }

  $referenceNo = trim((string)($body['reference_no'] ?? $payment['reference_no'] ?? ''));
  if ($referenceNo === '') {
    $referenceNo = 'REF-MANUAL-' . date('YmdHis');
  }

  $verifiedAmount = isset($body['verified_amount']) && $body['verified_amount'] !== ''
    ? (float)$body['verified_amount']
    : (float)$payment['amount'];

  $idempotencyKey = 'issue-resolve-' . $ticket['ticket_no'] . '-' . bin2hex(random_bytes(6));

  try {
    $result = PaymentProcessor::processApproval(
      $paymentId,
      $referenceNo,
      $verifiedAmount,
      $idempotencyKey,
      $staffId,
      'อนุมัติผ่านศูนย์แก้ปัญหา Ticket #' . $ticket['ticket_no']
    );

    // Update ticket to resolved
    $db->q(
      "UPDATE issue_reports
       SET status = 'resolved',
           admin_reply = ?,
           resolved_by = ?,
           resolved_at = NOW()
       WHERE id = ?",
      [
        "อนุมัติรายการชำระเงิน #{$payment['payment_no']} ยอด ฿" . number_format($verifiedAmount, 2) . " สำเร็จ พร้อมเปิดใช้งานสิทธิ์เรียบร้อยแล้ว",
        $staffId,
        $ticketId
      ]
    );

    // Add resolution comment
    $db->q(
      "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
       VALUES (?, ?, 1, 0, ?)",
      [
        $ticketId,
        $staffId,
        "💰 [การเงินอนุมัติสำเร็จ] เจ้าหน้าที่ตรวจสอบยอดโอน ฿" . number_format($verifiedAmount, 2) . " (อ้างอิง: {$referenceNo}) เรียบร้อยแล้ว ระบบได้เปิดใช้งานแพ็กเกจ/สิทธิ์ของท่านแล้ว"
      ]
    );

    Audit::log('issue.money_approve_payment', 'issue_reports', $ticketId, [
      'payment_id' => $paymentId,
      'amount' => $verifiedAmount,
      'reference_no' => $referenceNo,
    ]);

    Response::ok([
      'message' => 'อนุมัติการชำระเงินและปิดเคสสำเร็จ',
      'payment_no' => $payment['payment_no']
    ]);
  } catch (\Throwable $e) {
    Response::fail('การอนุมัติการชำระเงินผิดพลาด: ' . $e->getMessage(), 422);
  }
}

// -------------------------------------------------------------
// ACTION 2: ดำเนินการคืนเงิน (Process Refund)
// -------------------------------------------------------------
if ($action === 'refund') {
  $refundAmount = isset($body['refund_amount']) && $body['refund_amount'] !== ''
    ? (float)$body['refund_amount']
    : (float)($ticket['disputed_amount'] ?: 0);

  $refundReference = trim((string)($body['refund_reference'] ?? ''));
  $reason = trim((string)($body['reason'] ?? 'คืนเงินตามคำร้องเรียนปัญหา #' . $ticket['ticket_no']));

  if ($refundAmount <= 0) {
    Response::fail('กรุณาระบุจำนวนเงินที่คืนให้ถูกต้อง', 422);
  }
  if ($refundReference === '') {
    Response::fail('กรุณาระบุเลขอ้างอิงการโอนเงินคืน (เช่น เลขสลิปธนาคาร)', 422);
  }

  // Handle optional refund slip upload
  $refundProofPath = null;
  if (!empty($_FILES['refund_proof']) && is_uploaded_file($_FILES['refund_proof']['tmp_name'])) {
    $file = $_FILES['refund_proof'];
    if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 8 * 1024 * 1024) {
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
      $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
      if (isset($allowed[$mime])) {
        $ext = $allowed[$mime];
        $dir = BELUGA_ROOT . '/storage/private/issues';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $filename = 'refund_' . bin2hex(random_bytes(18)) . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
          $refundProofPath = 'storage/private/issues/' . $filename;
        }
      }
    }
  }

  $paymentId = (int)($ticket['payment_id'] ?? 0);

  $db->transaction(function () use (
    $db, $ticket, $ticketId, $paymentId, $refundAmount, $refundReference, $refundProofPath, $reason, $staffId
  ) {
    // If there is a linked payment in status paid, refund it
    if ($paymentId) {
      $p = $db->one("SELECT * FROM payments WHERE id = ? FOR UPDATE", [$paymentId]);
      if ($p && $p['status'] === 'paid') {
        $db->q("UPDATE payments SET status = 'refunded' WHERE id = ?", [$paymentId]);
        $db->q(
          "INSERT INTO payment_events (payment_id, old_status, new_status, actor_id, note) VALUES (?, 'paid', 'refunded', ?, ?)",
          [$paymentId, $staffId, $reason . " (Ref: {$refundReference})"]
        );
        $db->q("UPDATE user_packages SET status = 'cancelled' WHERE payment_id = ? AND status = 'active'", [$paymentId]);
      }
    }

    // Update ticket
    $db->q(
      "UPDATE issue_reports
       SET status = 'resolved',
           refund_status = 'refunded',
           refund_amount = ?,
           refund_reference = ?,
           refund_proof_path = COALESCE(?, refund_proof_path),
           admin_reply = ?,
           resolved_by = ?,
           resolved_at = NOW()
       WHERE id = ?",
      [
        $refundAmount,
        $refundReference,
        $refundProofPath,
        "คืนเงินจำนวน ฿" . number_format($refundAmount, 2) . " อ้างอิง: {$refundReference} เรียบร้อยแล้ว",
        $staffId,
        $ticketId
      ]
    );

    // Resolution comment
    $msg = "💸 [ดำเนินการคืนเงินเรียบร้อย]\n"
         . "ยอดเงินคืน: ฿" . number_format($refundAmount, 2) . "\n"
         . "เลขอ้างอิงโอนคืน: {$refundReference}\n"
         . "หมายเหตุ: {$reason}";
    $db->q(
      "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message, attachment_path)
       VALUES (?, ?, 1, 0, ?, ?)",
      [$ticketId, $staffId, $msg, $refundProofPath]
    );

    // Notify user
    $db->q(
      "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_refunded', ?, ?, ?)",
      [
        (int)$ticket['user_id'],
        'การคืนเงินสำหรับเคส #' . $ticket['ticket_no'] . ' ดำเนินการแล้ว',
        'ยอดเงินคืน ฿' . number_format($refundAmount, 2) . ' (เลขอ้างอิง: ' . $refundReference . ')',
        '/dashboard/issues?id=' . $ticketId
      ]
    );
  });

  Audit::log('issue.money_refund', 'issue_reports', $ticketId, [
    'refund_amount' => $refundAmount,
    'refund_reference' => $refundReference,
    'payment_id' => $paymentId,
  ]);

  Response::ok([
    'message' => 'บันทึกการคืนเงินและปิดเคสเรียบร้อยแล้ว',
    'refund_amount' => $refundAmount,
    'refund_reference' => $refundReference,
  ]);
}

// -------------------------------------------------------------
// ACTION 3: ปฏิเสธการคืนเงิน (Reject Refund Request)
// -------------------------------------------------------------
if ($action === 'reject_refund') {
  $reason = trim((string)($body['reason'] ?? ''));
  if (mb_strlen($reason) < 5) {
    Response::fail('กรุณาระบุเหตุผลการปฏิเสธการคืนเงินอย่างน้อย 5 ตัวอักษร', 422);
  }

  $db->q(
    "UPDATE issue_reports
     SET refund_status = 'rejected',
         admin_reply = ?,
         status = 'waiting_user'
     WHERE id = ?",
    ["ปฏิเสธคำขอคืนเงิน: " . $reason, $ticketId]
  );

  $db->q(
    "INSERT INTO issue_comments (report_id, author_id, is_admin, is_internal, message)
     VALUES (?, ?, 1, 0, ?)",
    [$ticketId, $staffId, "❌ [ไม่อนุมัติการคืนเงิน]\nเหตุผล: " . $reason]
  );

  Audit::log('issue.money_reject_refund', 'issue_reports', $ticketId, ['reason' => $reason]);

  $db->q(
    "INSERT INTO notifications (user_id, type, title, body, link_url) VALUES (?, 'issue_refund_rejected', ?, ?, ?)",
    [
      (int)$ticket['user_id'],
      'คำขอคืนเงินสำหรับเคส #' . $ticket['ticket_no'] . ' ไม่ได้รับการอนุมัติ',
      mb_substr($reason, 0, 100),
      '/dashboard/issues?id=' . $ticketId
    ]
  );

  Response::ok(['message' => 'ปฏิเสธคำขอคืนเงินเรียบร้อยแล้ว']);
}

Response::fail('ไม่พบ Action ที่ระบุ', 422);
