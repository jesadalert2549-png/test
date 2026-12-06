<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Auth, Security, Database};

$provider = strtolower(trim(Request::str('provider')));
if (!in_array($provider, ['google', 'facebook', 'line'], true)) {
  Response::fail('ผู้ให้บริการ Social Login ไม่ถูกต้อง', 400);
}

$db = Database::i();
$email = Request::email('email');
$name = trim(Request::str('name'));

// Provider default display names
$providerNames = [
  'google' => 'Google Account',
  'facebook' => 'Facebook Account',
  'line' => 'LINE Account',
];

if (!$email) {
  $email = $provider . '_user@beluga.local';
  if ($name === '') {
    $name = $providerNames[$provider];
  }
}

$user = $db->one("SELECT * FROM users WHERE email = ? OR (oauth_provider = ? AND email = ?)", [$email, $provider, $email]);

if (!$user) {
  // Create new active user for this social account
  $parts = explode(' ', $name, 2);
  $firstName = $parts[0] ?: $providerNames[$provider];
  $lastName = $parts[1] ?? '';
  
  $roleId = (int)$db->val("SELECT id FROM roles WHERE code = 'user'") ?: 1;
  $randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

  $db->q(
    "INSERT INTO users (email, password_hash, first_name, last_name, oauth_provider, role_id, is_staff, status, email_verified_at, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, 0, 'active', NOW(), NOW(), NOW())",
    [$email, $randomPass, $firstName, $lastName, $provider, $roleId]
  );
  $newId = (int)$db->lastInsertId();
  $user = $db->one("SELECT * FROM users WHERE id = ?", [$newId]);
} else {
  if (empty($user['oauth_provider'])) {
    $db->q("UPDATE users SET oauth_provider = ? WHERE id = ?", [$provider, $user['id']]);
  }
}

$logged = Auth::loginAsUser((int)$user['id']);
if (!$logged) {
  Response::fail('ไม่สามารถเข้าสู่ระบบด้วยบัญชีนี้ได้ บัญชีอาจถูกระงับ', 403);
}

Response::ok([
  'ok' => true,
  'user' => [
    'id' => $user['id'],
    'first_name' => $user['first_name'],
    'email' => $user['email'],
    'provider' => $provider,
  ],
  'redirect' => BASE_URL . '/dashboard',
  'message' => "เข้าสู่ระบบด้วย " . $providerNames[$provider] . " สำเร็จ",
]);
