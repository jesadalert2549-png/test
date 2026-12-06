<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Audit, Database, Request, Response, RBAC, Security};

RBAC::guardUser();
$packageId = Request::int('package_id');
if ($packageId < 1) Response::fail('ต้องเลือกแพ็กเกจ', 422);

$userId = Auth::id();
if (!Security::rateLimit('package-free-activation:' . $userId, 5, 3600)) {
  Response::fail('มีการเปิดใช้งานแพ็กเกจบ่อยเกินไป กรุณาลองใหม่ภายหลัง', 429);
}

$db = Database::i();
$result = $db->transaction(function () use ($db, $userId, $packageId): array {
  if (!$db->one("SELECT id FROM users WHERE id=? FOR UPDATE", [$userId])) {
    return ['error' => 'ไม่พบบัญชีผู้ใช้', 'status' => 404];
  }

  $package = $db->one(
    "SELECT id, name_th, price, duration_days
     FROM packages WHERE id=? AND is_active=1 AND is_archived=0 FOR UPDATE",
    [$packageId]
  );
  if (!$package) return ['error' => 'แพ็กเกจนี้ไม่เปิดใช้งานแล้ว', 'status' => 409];
  if ((float)$package['price'] !== 0.0) {
    return ['error' => 'แพ็กเกจนี้มีค่าใช้จ่าย กรุณาดำเนินการชำระเงิน', 'status' => 409];
  }
  if ((int)$package['duration_days'] < 1) {
    return ['error' => 'ระยะเวลาแพ็กเกจไม่ถูกต้อง กรุณาติดต่อทีมงาน', 'status' => 409];
  }

  $activePackage = $db->one(
    "SELECT p.name_th, up.expires_at
     FROM user_packages up
     JOIN packages p ON p.id=up.package_id
     WHERE up.user_id=? AND up.status='active' AND up.expires_at>NOW()
     ORDER BY up.expires_at DESC LIMIT 1",
    [$userId]
  );
  if ($activePackage) {
    return [
      'already_active' => true,
      'package_name' => $activePackage['name_th'],
      'expires_at' => $activePackage['expires_at'],
    ];
  }

  $userPackageId = $db->insert(
    "INSERT INTO user_packages (user_id, package_id, payment_id, starts_at, expires_at, status)
     VALUES (?, ?, NULL, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'active')",
    [$userId, $packageId, (int)$package['duration_days']]
  );
  $expiresAt = (string)$db->val("SELECT expires_at FROM user_packages WHERE id=?", [$userPackageId]);
  $db->q(
    "INSERT INTO notifications (user_id, type, title, body, link_url)
     VALUES (?, 'package_activated', ?, ?, ?)",
    [
      $userId,
      'เปิดใช้งานแพ็กเกจแล้ว',
      'แพ็กเกจ ' . $package['name_th'] . ' พร้อมใช้งาน',
      BASE_URL . '/dashboard',
    ]
  );
  Audit::log('package.free.activate', 'user_packages', $userPackageId, [
    'package_id' => $packageId,
    'duration_days' => (int)$package['duration_days'],
  ]);

  return [
    'activated' => true,
    'package_name' => $package['name_th'],
    'expires_at' => $expiresAt,
  ];
});

if (!empty($result['error'])) Response::fail($result['error'], (int)$result['status']);
Response::ok($result);
