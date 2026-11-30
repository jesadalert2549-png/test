<?php
/**
 * CLI seeder — creates the Founder account + demo packages.
 * Usage: php bin/seed.php founder@beluga.com <password>
 * Run ONCE at deployment. Passwords are hashed with pepper.
 */
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Security};

$email = $argv[1] ?? 'founder@beluga.com';
$password = $argv[2] ?? '';

if (strlen($password) < 8) {
  fwrite(STDERR, "Usage: php bin/seed.php <email> <password-min-8-chars>\n");
  exit(1);
}

$db = Database::i();
$founderRole = (int)$db->val("SELECT id FROM roles WHERE code='founder'");

if ($db->val("SELECT id FROM users WHERE email=?", [$email])) {
  echo "มีบัญชีนี้อยู่แล้ว — ข้าม\n";
} else {
  $db->insert(
    "INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_staff, status)
     VALUES (?,?,?,?,?,?,'active')",
    [$email, Security::hashPassword($password), 'Founder', 'Beluga', $founderRole, 1]);
  echo "สร้างบัญชี Founder: $email\n";
}

// Demo packages (is_active=1 → แสดงในหน้าเลือกแพ็กเกจทันที)
$pkgs = [
  ['แพ็กเกจเริ่มต้น', 'Starter', 0, 30, 1, 3, ['ลงประกาศฟรี 1 รายการ', 'รูปได้ 3 รูป'], '#94a3b8', 1],
  ['แพ็กเกจธุรกิจ', 'Business', 590, 30, 10, 10, ['ลงประกาศ 10 รายการ', 'ไฮไลต์ในหน้าแรก', 'สถิติผู้เข้าชม'], '#0a63e8', 2],
  ['แพ็กเกจพรีเมียม', 'Premium', 1490, 90, 50, 20, ['ลงประกาศ 50 รายการ', 'ปักหมุดหน้าแรก', 'ตารางเปรียบเทียบพิเศษ', 'สนับสนุนลำดับแรก'], '#d97706', 3],
];
foreach ($pkgs as $p) {
  if ($db->val("SELECT id FROM packages WHERE name_th=?", [$p[0]])) continue;
  $db->insert(
    "INSERT INTO packages (name_th, name_en, price, duration_days, max_listings, max_images_per_listing, features_json, highlight_color, sort_order, is_active, created_by)
     VALUES (?,?,?,?,?,?,?,?,?,1,1)",
    [$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], json_encode($p[6], JSON_UNESCAPED_UNICODE), $p[7], $p[8]]);
}
echo "เสร็จสิ้น — เข้าสู่ระบบที่ /beluga/public/login\n";
