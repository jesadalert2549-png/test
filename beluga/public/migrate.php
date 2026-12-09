<?php
declare(strict_types=1);

define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{DatabaseMigrator, Auth};

$result = DatabaseMigrator::ensureSchema();
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>อัปเดตฐานข้อมูลระบบ — Beluga.com</title>
  <style>
    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      background: #0f172a;
      color: #f8fafc;
      display: grid;
      place-items: center;
      min-height: 100vh;
      margin: 0;
      padding: 20px;
      box-sizing: border-box;
    }
    .box {
      background: #1e293b;
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 20px;
      padding: 36px 32px;
      max-width: 540px;
      width: 100%;
      text-align: center;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }
    .icon {
      width: 64px;
      height: 64px;
      border-radius: 18px;
      background: linear-gradient(135deg, #10b981, #059669);
      display: grid;
      place-items: center;
      font-size: 32px;
      margin: 0 auto 20px;
      box-shadow: 0 8px 24px rgba(16, 185, 129, 0.35);
    }
    h1 {
      font-size: 22px;
      font-weight: 800;
      margin: 0 0 10px;
      color: #ffffff;
    }
    p {
      color: #94a3b8;
      font-size: 14px;
      line-height: 1.6;
      margin: 0 0 24px;
    }
    .status-badge {
      display: inline-block;
      padding: 6px 14px;
      background: rgba(16, 185, 129, 0.15);
      border: 1px solid #10b981;
      color: #34d399;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 24px;
    }
    .btn {
      display: inline-block;
      background: #0071e3;
      color: #ffffff;
      text-decoration: none;
      font-weight: 700;
      font-size: 15px;
      padding: 12px 28px;
      border-radius: 999px;
      transition: background 0.15s ease, transform 0.15s ease;
      box-shadow: 0 4px 16px rgba(0, 113, 227, 0.35);
    }
    .btn:hover {
      background: #0077ed;
      transform: translateY(-1px);
    }
  </style>
</head>
<body>
  <div class="box">
    <div class="icon">✓</div>
    <h1>ฐานข้อมูลระบบพร้อมใช้งาน 100%</h1>
    <p>ระบบได้ตรวจสอบและสร้างตารางรวมถึงคอลัมน์ที่ขาดหาย (Orders, Issue Reports, Traffic Booster, etc.) ให้ครบถ้วนสมบูรณ์แล้ว</p>
    <div class="status-badge">
      สถานะ: <?= $result['status'] === 'up_to_date' ? 'ตารางและคอลัมน์ครบถ้วนอยู่แล้ว' : ('อัปเดตคำสั่งใหม่สำเร็จ ' . $result['changes'] . ' รายการ') ?>
    </div>
    <div>
      <a href="<?= BASE_URL ?>/admin" class="btn">ไปยังหน้าควบคุม Admin ทันที →</a>
    </div>
  </div>
</body>
</html>
