<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Security, Database, Audit};

$email = Request::email('email');
$note = trim((string)(Request::input('note') ?? ''));
if (!$email) {
  Response::fail('กรุณากรอกอีเมลให้ถูกต้อง', 422);
}
if (strlen($note) > 1000) {
  $note = substr($note, 0, 1000);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!Security::rateLimit('forgot:' . $ip, 5, 600)) {
  Response::fail('ส่งคำขอถี่เกินกำหนด กรุณารอสักครู่', 429);
}

$db = Database::i();
$user = $db->one("SELECT id, email, first_name FROM users WHERE email=?", [$email]);

// Always respond success to avoid leaking which emails exist
$userId = $user['id'] ?? null;
$userName = $user ? trim(($user['first_name'] ?? '') . ' ' . ($user['email'] ?? '')) : $email;

if ($user) {
  try {
    $db->insert(
      "INSERT INTO password_reset_requests (user_id, email, note, status, created_at)
       VALUES (?, ?, ?, 'pending', NOW())",
      [$userId, $email, $note]
    );
    Audit::log('auth.forgot_password', 'user', (int)$userId, ['email' => $email]);
    // Notify all staff
    $staff = $db->all("SELECT id FROM users WHERE is_staff=1 AND status='active'");
    foreach ($staff as $s) {
      $db->insert(
        "INSERT INTO notifications (user_id, type, title, body, link_url, is_read)
         VALUES (?, 'password_reset_request', ?, ?, ?, 0)",
        [(int)$s['id'], 'คำขอรีเซ็ตรหัสผ่าน', "$userName ขอรีเซ็ตรหัสผ่าน" . ($note !== '' ? " — $note" : ''), '/admin']
      );
    }
  } catch (\Throwable $e) {
    // Table may not exist yet — log and continue so public form still succeeds
  }
}

Response::ok(['message' => 'คำขอถูกส่งเรียบร้อยแล้ว']);
