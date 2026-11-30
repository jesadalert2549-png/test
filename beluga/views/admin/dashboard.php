<?php
use Beluga\Core\{Auth, Database, Security};
$user = Auth::user();
$db = Database::i();
$stats = [
  'users' => (int)$db->val("SELECT COUNT(*) FROM users"),
  'listings_pending' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE status='pending'"),
  'payments_pending' => (int)$db->val("SELECT COUNT(*) FROM payments WHERE status IN ('pending','pending_verification','processing')"),
  'bookings' => (int)$db->val("SELECT COUNT(*) FROM bookings"),
];
$active = '/admin';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>แดชบอร์ดภาพรวม</h1>
<p class="muted">สวัสดี <?= Security::e($user['first_name']) ?> — นี่คือภาพรวมระบบทั้งหมดของ Beluga.com</p>
<div class="card-grid mt-4">
  <?php foreach ($stats as $label => $val): ?>
    <div class="card" onclick="location='<?= BASE_URL ?>/admin/<?= $label === 'payments_pending' ? 'payments' : ($label === 'listings_pending' ? 'listings' : 'dashboard') ?>'">
      <div class="muted" style="font-size:var(--fs-sm)"><?= ['users' => 'ผู้ใช้ทั้งหมด', 'listings_pending' => 'ประกาศรอตรวจ', 'payments_pending' => 'รอยืนยันชำระเงิน', 'bookings' => 'คำขอนัดชม'][$label] ?></div>
      <div class="price" style="font-size:var(--fs-3xl);font-weight:700"><?= number_format($val) ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
