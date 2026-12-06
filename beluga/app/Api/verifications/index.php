<?php
declare(strict_types=1);
use Beluga\Core\{RBAC, Database, Response};

RBAC::guard('verifications.review');
$status = (string)($_GET['status'] ?? 'pending');
if (!in_array($status, ['pending', 'approved', 'rejected'], true)) Response::fail('สถานะไม่ถูกต้อง', 422);
$rows = Database::i()->all(
  "SELECT v.id, v.user_id, v.role_type, v.real_first_name, v.real_last_name,
          v.contact_phone, v.contact_address, v.bank_name, v.bank_account_no, v.bank_account_name,
          v.bank_book_path, v.verification_type, v.document_type, v.identifier_masked,
          v.bank_account_masked, v.status, v.review_reason, v.reviewed_at, v.created_at,
          u.first_name, u.last_name, u.email
   FROM user_verifications v JOIN users u ON u.id=v.user_id
   WHERE v.status=? ORDER BY v.created_at DESC LIMIT 100",
  [$status]
);
Response::ok(['verifications' => $rows]);
