<?php
use Beluga\Core\Security;
$title = 'กำลังปรับปรุงเว็บไซต์ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<div style="display:grid;place-items:center;min-height:100vh;padding:var(--sp-4);text-align:center">
  <div class="glass panel" style="max-width:540px;width:100%">
    <div style="font-size:3rem;margin-bottom:var(--sp-2)">🔧</div>
    <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-2)">ปรับปรุงระบบชั่วคราว</h1>
    <p class="muted" style="line-height:1.7"><?= Security::e($maintenanceMsg ?? 'เว็บไซต์กำลังอยู่ระหว่างการปรับปรุงระบบ กรุณากลับมาใหม่ในภายหลัง') ?></p>
    <div class="mt-4">
      <small class="muted">Beluga.com Maintenance Window</small>
    </div>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
