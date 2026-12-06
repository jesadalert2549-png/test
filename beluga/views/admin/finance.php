<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('payments.view');
$db = Database::i();

// Financial Metrics
$totalRevenue = (float)$db->val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='paid'");
$pendingRevenue = (float)$db->val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status IN ('pending','pending_verification','processing')");
$todayRevenue = (float)$db->val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status='paid' AND DATE(created_at) = CURDATE()");
$totalSubscribers = (int)$db->val("SELECT COUNT(DISTINCT user_id) FROM user_packages WHERE status='active'");

// Financial Ledger (Recent Transactions)
$ledger = $db->all(
  "SELECT p.id, p.payment_no, p.amount, p.status, p.reference_no, p.created_at,
          u.email, pk.name_th AS package_name
   FROM payments p
   JOIN users u ON u.id = p.user_id
   LEFT JOIN packages pk ON pk.id = p.package_id
   ORDER BY p.created_at DESC LIMIT 50"
);

$active = '/admin/payments';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ระบบการเงินอาณาจักร (Empire Finance)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">ภาพรวมกระแสเงินสด รายได้จากแพ็กเกจสมาชิก และประวัติธุรกรรมทั้งหมด</p>
  </div>
  <div class="row" style="gap:var(--sp-2)">
    <a href="<?= BASE_URL ?>/admin/payments" class="btn btn-sm btn-primary">ศูนย์อนุมัติชำระเงิน →</a>
  </div>
</div>

<!-- 4 Financial KPI Cards -->
<div class="bento-grid mb-6">
  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">กระแสเงินสดสะสม (Total Revenue)</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-success);margin:6px 0;">
        ฿<?= number_format($totalRevenue, 2) ?>
      </div>
      <span class="badge success">ชำระแล้วเรียบร้อย</span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">รอยืนยันตรวจสอบ (Pending)</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-warning);margin:6px 0;">
        ฿<?= number_format($pendingRevenue, 2) ?>
      </div>
      <span class="badge warning">รอฝ่ายการเงินตรวจ</span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">รายได้วันนี้ (Today's Revenue)</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-primary);margin:6px 0;">
        ฿<?= number_format($todayRevenue, 2) ?>
      </div>
      <span class="badge info">ยอดรับประจำวัน</span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">ร้านค้าสมาชิก (Active Subscriptions)</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;">
        <?= number_format($totalSubscribers) ?>
      </div>
      <span class="badge">ร้านค้าพร้อมใช้งาน</span>
    </div>
  </div>
</div>

<!-- Transactions Ledger -->
<div class="glass panel squircle mb-6" style="padding:var(--sp-5);">
  <div class="row spread mb-4">
    <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">บัญชีแยกประเภทรายการชำระเงิน (Payments Ledger)</h3>
    <span class="badge info">Realtime Transactions</span>
  </div>

  <div style="overflow-x:auto;">
    <table class="table">
      <tr>
        <th>เลขที่รายการ</th>
        <th>ผู้ชำระเงิน</th>
        <th>แพ็กเกจ</th>
        <th>จำนวนเงิน</th>
        <th>เลขอ้างอิงธนาคาร</th>
        <th>สถานะ</th>
        <th>วันที่ทำรายการ</th>
      </tr>
      <?php foreach ($ledger as $item): ?>
        <tr>
          <td class="num"><strong><?= Security::e($item['payment_no']) ?></strong></td>
          <td class="muted"><?= Security::e($item['email']) ?></td>
          <td><?= Security::e($item['package_name'] ?: 'แพ็กเกจสมาชิก') ?></td>
          <td class="price" style="font-weight:700;color:var(--c-primary);">฿<?= number_format((float)$item['amount'], 2) ?></td>
          <td class="num muted"><?= Security::e($item['reference_no'] ?: '—') ?></td>
          <td>
            <span class="badge <?= $item['status'] === 'paid' ? 'success' : ($item['status'] === 'rejected' ? 'danger' : 'warning') ?>">
              <?= Security::e($item['status']) ?>
            </span>
          </td>
          <td class="muted" style="font-size:var(--fs-xs);"><?= Security::e(substr((string)$item['created_at'], 0, 16)) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
