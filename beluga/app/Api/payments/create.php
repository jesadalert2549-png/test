<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database, Audit};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);

$packageId = Request::int('package_id') ?: (int)(Request::jsonBody()['package_id'] ?? 0);
if (!$packageId) Response::fail('ต้องเลือกแพ็กเกจ', 422);

$db = Database::i();
$pkg = $db->one("SELECT * FROM packages WHERE id=? AND is_active=1 AND is_archived=0", [$packageId]);
if (!$pkg) Response::fail('แพ็กเกจนี้ไม่เปิดขายแล้ว', 409);

$uid = Beluga\Core\Auth::id();
$no = 'PMT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$idem = hash('sha256', $uid . '|' . $packageId . '|' . $no . APP_KEY);

$id = $db->insert(
  "INSERT INTO payments (payment_no, user_id, package_id, amount, method, status, idempotency_key)
   VALUES (?,?,?,?, 'bank_transfer', 'pending', ?)",
  [$no, $uid, $packageId, (float)$pkg['price'], $idem]);

Audit::log('payment.create', 'payments', $id, ['payment_no' => $no, 'package_id' => $packageId]);
Response::ok(['payment_no' => $no]);
