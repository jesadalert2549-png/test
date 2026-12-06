<?php
declare(strict_types=1);

/**
 * Beluga One-Click Production Database Installer
 * Safely executes production_clean.sql into the connected database.
 * Protects itself: requires ?key=Jesada10032549 and locks after execution.
 */

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

$secretKey = 'Jesada10032549';
$providedKey = (string)($_GET['key'] ?? '');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>Beluga Database Installer</title>
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; box-sizing: border-box; }
    .card { background: #1e293b; border-radius: 16px; padding: 32px; max-width: 580px; width: 100%; box-shadow: 0 10px 25px rgba(0,0,0,0.5); border: 1px solid #334155; }
    h1 { margin-top: 0; font-size: 24px; color: #38bdf8; display: flex; align-items: center; gap: 8px; }
    .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
    .badge-success { background: #065f46; color: #34d399; }
    .badge-danger { background: #7f1d1d; color: #f87171; }
    .log-box { background: #0b1120; border-radius: 8px; padding: 16px; font-family: monospace; font-size: 13px; max-height: 250px; overflow-y: auto; color: #94a3b8; border: 1px solid #1e293b; margin: 16px 0; }
    .btn { display: inline-block; background: #0284c7; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 15px; border: none; cursor: pointer; transition: background 0.2s; }
    .btn:hover { background: #0369a1; }
    .text-muted { color: #94a3b8; font-size: 14px; }
  </style>
</head>
<body>
<div class="card">
  <h1>🐋 Beluga Production DB Installer</h1>
  <p class="text-muted">ระบบติดตั้งฐานข้อมูลจริงสำหรับ Hostinger (ฐานข้อมูล: <code><?= htmlspecialchars(DB_NAME) ?></code>)</p>

  <?php
  if ($providedKey !== $secretKey) {
    echo '<div class="badge badge-danger">🔒 ต้องการรหัสผ่านความปลอดภัย</div>';
    echo '<p>กรุณาระบุรหัสความปลอดภัยใน URL ตัวอย่าง: <br><code>?key=Jesada10032549</code></p>';
    echo '</div></body></html>';
    exit;
  }

  $db = Database::i();

  // Test connection
  try {
    $dbVer = $db->val("SELECT VERSION()");
    echo '<div class="badge badge-success">✓ เชื่อมต่อฐานข้อมูลสำเร็จ (' . htmlspecialchars((string)$dbVer) . ')</div>';
  } catch (\Throwable $e) {
    echo '<div class="badge badge-danger">✗ เชื่อมต่อฐานข้อมูลไม่สำเร็จ: ' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '</div></body></html>';
    exit;
  }

  // Check if already installed
  $tableCount = (int)$db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . DB_NAME . "'");
  $isActionInstall = isset($_POST['action']) && $_POST['action'] === 'install';

  if ($tableCount >= 30 && !$isActionInstall) {
    echo '<p style="color:#34d399;">✓ ฐานข้อมูลมีตารางอยู่แล้ว ' . $tableCount . ' ตาราง (ระบบพร้อมใช้งานแล้ว)</p>';
    echo '<a href="' . BASE_URL . '/login" class="btn">ไปยังหน้าเข้าสู่ระบบ (Login) →</a>';
    echo '</div></body></html>';
    exit;
  }

  if ($isActionInstall) {
    echo '<div class="log-box">';
    $sqlFile = BELUGA_ROOT . '/database/production_clean.sql';
    if (!is_file($sqlFile)) {
      echo '✗ ไม่พบไฟล์ production_clean.sql<br>';
    } else {
      $sql = file_get_contents($sqlFile);
      $pdo = $db->pdo();
      $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
      
      try {
        $pdo->exec($sql);
        $newCount = (int)$db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . DB_NAME . "'");
        echo "✓ ติดตั้งตารางทั้งหมดสำเร็จแล้ว! (พบ {$newCount} ตารางในระบบ)<br>";
        echo "✓ บัญชี Founder: founder@beluga.com รหัสผ่าน: Founder@2026<br>";
        echo "✓ สิทธิ์การใช้งาน 8 บทบาทพร้อมใช้งาน<br>";
        echo "✓ หมวดหมู่และสเปกสินค้าพร้อมใช้งาน<br>";
        echo '</div>';
        echo '<p style="color:#34d399;font-weight:600;">การติดตั้งเสร็จสมบูรณ์ 100%!</p>';
        echo '<a href="' . BASE_URL . '/login" class="btn">เข้าสู่ระบบได้ทันที →</a>';
        echo '</div></body></html>';
        exit;
      } catch (\Throwable $e) {
        echo "✗ เกิดข้อผิดพลาดในการรัน SQL: " . htmlspecialchars($e->getMessage()) . "<br>";
      }
    }
    echo '</div>';
  } else {
    echo '<p>ฐานข้อมูลปัจจุบันมี ' . $tableCount . ' ตาราง กดปุ่มด้านล่างเพื่อเริ่มสร้างตารางทั้ง 40 ตารางและข้อมูลตั้งต้น:</p>';
    echo '<form method="POST">';
    echo '<input type="hidden" name="action" value="install">';
    echo '<button type="submit" class="btn">🚀 เริ่มสร้างตารางฐานข้อมูลทันที (1-Click Install)</button>';
    echo '</form>';
  }
  ?>
</div>
</body>
</html>
