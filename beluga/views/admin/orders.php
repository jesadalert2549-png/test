<?php
use Beluga\Core\{Database, Security, RBAC, Auth, DatabaseMigrator};
RBAC::guard('payments.view');
DatabaseMigrator::ensureSchema();
$db = Database::i();

// Metrics
$dbMigrationNeeded = false;
try {
  $totalOrdersCount = (int)$db->val("SELECT COUNT(*) FROM orders");
  $totalVolume = (float)$db->val("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status='paid'");
  $totalCommissionEarned = (float)$db->val("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE payout_status='approved'");
  $pendingPayoutAmount = (float)$db->val("SELECT COALESCE(SUM(seller_net_amount), 0) FROM orders WHERE fulfillment_status='completed' AND payout_status='pending'");

  // Orders list
  $orders = $db->all(
    "SELECT o.*, l.title AS listing_title,
            ub.first_name AS buyer_fname, ub.last_name AS buyer_lname, ub.email AS buyer_email,
            us.first_name AS seller_fname, us.last_name AS seller_lname, us.email AS seller_email,
            v.bank_name, v.bank_account_no, v.bank_account_name, v.bank_book_path
     FROM orders o
     JOIN listings l ON l.id = o.listing_id
     JOIN users ub ON ub.id = o.buyer_id
     JOIN users us ON us.id = o.seller_id
     LEFT JOIN (SELECT * FROM user_verifications WHERE status='approved' ORDER BY id DESC) v ON v.user_id = o.seller_id
     ORDER BY o.created_at DESC LIMIT 100"
  );
} catch (\Throwable $e) {
  $dbMigrationNeeded = true;
  $totalOrdersCount = 0;
  $totalVolume = 0.0;
  $totalCommissionEarned = 0.0;
  $pendingPayoutAmount = 0.0;
  $orders = [];
}

$active = '/admin/orders';
$title = 'จัดการคำสั่งซื้อ & อนุมัติคอมมิชชั่น';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ศูนย์คำสั่งซื้อ &amp; อนุมัติคอมมิชชั่น (Orders &amp; Commission)</h1>
    <p class="muted" style="margin:4px 0 0;">ตรวจสอบคำสั่งซื้อทั้งหมด ติดตามพัสดุ และกดอนุมัติโอนเงินสุทธิให้ผู้ขายพร้อมหักคอมมิชชั่นเข้าแพลตฟอร์ม</p>
  </div>
</div>

<!-- 4 KPI Cards -->
<div class="bento-grid mb-6">
  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">คำสั่งซื้อทั้งหมด</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-primary);margin:6px 0;">
        <?= number_format($totalOrdersCount) ?> <small style="font-size:var(--fs-xs);font-weight:normal;" class="muted">ออเดอร์</small>
      </div>
      <span class="badge info">ยอดขายรวม ฿<?= number_format($totalVolume, 2) ?></span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">กำไรคอมมิชชั่นที่เก็บได้แล้ว</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-success);margin:6px 0;">
        ฿<?= number_format($totalCommissionEarned, 2) ?>
      </div>
      <span class="badge success">✓ เงินเข้าแพลตฟอร์มแล้ว</span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">ยอดรออนุมัติโอนให้ผู้ขาย</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-warning);margin:6px 0;">
        ฿<?= number_format($pendingPayoutAmount, 2) ?>
      </div>
      <span class="badge warning">ลูกค้ารับของแล้ว รอกดโอน</span>
    </div>
  </div>

  <div class="bento-col-3">
    <div class="card squircle glass" style="padding:var(--sp-4);">
      <div class="muted" style="font-size:var(--fs-xs);">อัตราคอมมิชชั่นเฉลี่ย</div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-ink);margin:6px 0;">
        5.00%
      </div>
      <span class="badge info">หักอัตโนมัติต่อออเดอร์</span>
    </div>
  </div>
</div>

<section class="glass panel squircle" style="padding:var(--sp-4);overflow-x:auto">
  <table class="table" style="width:100%;">
    <thead>
      <tr>
        <th>เลขที่คำสั่งซื้อ</th>
        <th>สินค้า &amp; ผู้ซื้อ</th>
        <th>ผู้ขาย &amp; บัญชีรับเงิน</th>
        <th>ยอดชำระ</th>
        <th>คอมมิชชั่น (เข้าเว็บ)</th>
        <th>ยอดสุทธิผู้ขาย</th>
        <th>สถานะพัสดุ</th>
        <th>การโอนเงิน (Payout)</th>
        <th style="text-align:right;">การจัดการ</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td>
            <strong><?= Security::e($o['order_no']) ?></strong>
            <div class="muted" style="font-size:11px;"><?= Security::e(substr((string)$o['created_at'], 5, 11)) ?></div>
          </td>
          <td>
            <strong style="display:block;max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= Security::e($o['listing_title']) ?>
            </strong>
            <div class="muted" style="font-size:11px;">
              ผู้ซื้อ: <?= Security::e($o['buyer_fname'] . ' ' . $o['buyer_lname']) ?>
            </div>
            <div class="muted" style="font-size:10px;">
              📍 <?= Security::e($o['shipping_address'] ? (mb_substr($o['shipping_address'], 0, 30) . '...') : '—') ?>
            </div>
          </td>
          <td>
            <strong><?= Security::e($o['seller_fname'] . ' ' . $o['seller_lname']) ?></strong>
            <div class="muted" style="font-size:11px;">
              🏦 <?= Security::e($o['bank_name'] ?: 'ยังไม่ระบุธนาคาร') ?>
            </div>
            <div style="font-family:monospace;font-size:12px;font-weight:700;color:var(--c-ink);">
              <?= Security::e($o['bank_account_no'] ?: '—') ?>
            </div>
            <?php if (!empty($o['bank_book_path'])): ?>
              <a href="<?= BASE_URL ?>/<?= Security::e($o['bank_book_path']) ?>" target="_blank" class="muted" style="font-size:10px;text-decoration:underline;">
                📄 ดูหน้าสมุดบัญชี
              </a>
            <?php endif; ?>
          </td>
          <td>
            <strong style="font-size:14px;">฿<?= number_format((float)$o['total_amount'], 2) ?></strong>
          </td>
          <td>
            <span style="color:var(--c-success);font-weight:800;font-size:14px;">+฿<?= number_format((float)$o['commission_amount'], 2) ?></span>
            <div class="muted" style="font-size:10px;">(<?= (float)$o['commission_rate'] ?>%)</div>
          </td>
          <td>
            <span style="font-weight:700;color:var(--c-primary);font-size:14px;">฿<?= number_format((float)$o['seller_net_amount'], 2) ?></span>
          </td>
          <td>
            <?php 
              $st = $o['fulfillment_status'];
              $badge = match ($st) {
                'pending' => ['warning', 'รอจัดส่ง'],
                'shipping' => ['info', '🚚 กำลังส่ง'],
                'delivered' => ['success', '📦 จัดส่งแล้ว'],
                'completed' => ['success', '✓ รับของแล้ว'],
                default => ['danger', $st]
              };
            ?>
            <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
            <?php if ($o['tracking_no']): ?>
              <div class="muted" style="font-size:10px;font-family:monospace;"><?= Security::e($o['tracking_no']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($o['payout_status'] === 'approved'): ?>
              <span class="badge success">✓ อนุมัติโอนแล้ว</span>
              <div class="muted" style="font-size:10px;"><?= Security::e(substr((string)$o['payout_approved_at'], 5, 11)) ?></div>
            <?php else: ?>
              <span class="badge warning">⏳ รออนุมัติ</span>
            <?php endif; ?>
          </td>
          <td style="text-align:right;white-space:nowrap;">
            <?php if ($o['fulfillment_status'] === 'completed' && $o['payout_status'] !== 'approved'): ?>
              <button type="button" class="btn btn-sm btn-primary" onclick="approveOrderPayout(<?= (int)$o['id'] ?>, '<?= Security::e($o['order_no']) ?>', <?= (float)$o['seller_net_amount'] ?>, <?= (float)$o['commission_amount'] ?>)">
                💰 อนุมัติโอนเงิน
              </button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-ghost" onclick="BelugaTracker.open({orderId: <?= (int)$o['id'] ?>})">
              🗺️ แผนที่
            </button>
          </td>
        </tr>
      <?php endforeach; if (!$orders): ?>
        <tr><td colspan="9" class="muted" style="text-align:center;padding:32px;">ยังไม่มีรายการคำสั่งซื้อ</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</section>

<script>
function approveOrderPayout(orderId, orderNo, netAmount, commissionAmount) {
  BelugaPopup.confirm({
    title: 'อนุมัติจ่ายเงินและหักคอมมิชชั่น?',
    message: `คำสั่งซื้อ: <strong>${orderNo}</strong><br>• ระบบจะบันทึกรายได้คอมมิชชั่นเข้าเว็บ: <strong>+฿${commissionAmount.toLocaleString('th-TH', {minimumFractionDigits:2})}</strong><br>• โอนเงินสุทธิให้ผู้ขาย: <strong>฿${netAmount.toLocaleString('th-TH', {minimumFractionDigits:2})}</strong>`,
    confirmLabel: '✓ ยืนยันอนุมัติจ่ายเงินทันที',
    onConfirm: async () => {
      try {
        const res = await BelugaAPI.post('/admin/orders/payout', { order_id: orderId });
        BelugaToast.success(res.message || 'อนุมัติการจ่ายเงินสำเร็จ!');
        setTimeout(() => location.reload(), 600);
      } catch (err) {
        BelugaToast.error(err.message || 'อนุมัติไม่สำเร็จ');
      }
    }
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
