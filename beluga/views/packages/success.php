<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$uid = Auth::id();
$embedded = (string)($_GET['embed'] ?? '') === '1';
$paymentNo = trim((string)($_GET['no'] ?? ($no ?? '')));
if ($paymentNo === '') {
  header('Location: ' . BASE_URL . '/packages' . ($embedded ? '?embed=1' : ''));
  exit;
}

$p = Database::i()->one(
  "SELECT p.*, pk.name_th, pk.duration_days, pk.max_listings, u.first_name, u.last_name, u.email
   FROM payments p
   LEFT JOIN packages pk ON pk.id = p.package_id
   JOIN users u ON u.id = p.user_id
   WHERE p.payment_no = ? AND p.user_id = ?",
  [$paymentNo, $uid]
);
if (!$p) {
  header('Location: ' . BASE_URL . '/packages' . ($embedded ? '?embed=1' : ''));
  exit;
}
if ($p['status'] !== 'paid') {
  header('Location: ' . BASE_URL . '/packages/payment?no=' . urlencode($paymentNo) . ($embedded ? '&embed=1' : ''));
  exit;
}

$amount = (float)$p['amount'];
$subtotal = $p['subtotal_amount'] !== null ? (float)$p['subtotal_amount'] : $amount;
$vat = $p['vat_amount'] !== null ? (float)$p['vat_amount'] : 0.0;
$methodLabels = [
  'bank_transfer' => 'โอนผ่านบัญชีธนาคาร',
  'qr_promptpay' => 'PromptPay',
  'credit_card' => 'บัตรเครดิต/เดบิต',
  'mobile_banking' => 'Mobile Banking',
  'other' => 'ช่องทางอื่น',
];
$methodLabel = $methodLabels[$p['method']] ?? 'ช่องทางชำระเงิน';
$title = 'ชำระเงินสำเร็จ & ใบเสร็จรับเงิน — Beluga.com';
$bodyClass = $embedded ? 'dashboard-embed' : '';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php if (!$embedded): ?>
  <?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>
<?php else: ?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div></div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">ไปยังแดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:760px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="glass panel squircle mb-5" style="padding:var(--sp-6);text-align:center;">
    <div style="width:72px;height:72px;border-radius:var(--r-full);background:rgba(22,163,74,0.12);color:var(--c-success);font-size:2.5rem;display:grid;place-items:center;margin:0 auto var(--sp-3);">
      ✓
    </div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-1);">
      ยืนยันการชำระเงินสำเร็จ
    </h1>
    <p class="muted" style="margin:0 0 var(--sp-4);line-height:1.6;">
      ระบบอนุมัติรายการแล้วและเปิดสิทธิ์แพ็กเกจให้บัญชีของคุณเรียบร้อย
    </p>

    <div class="row" style="justify-content:center;gap:var(--sp-3);">
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller">+ เริ่มลงประกาศขายสินค้า</a>
      <button onclick="window.print()" class="btn btn-ghost">พิมพ์ใบเสร็จ</button>
    </div>
  </div>

  <div class="glass panel squircle" style="padding:var(--sp-6);background:var(--c-surface-solid);box-shadow:var(--sh-2);" id="receiptCard">
    <div class="row spread mb-4" style="border-bottom:1px solid var(--c-line);padding-bottom:var(--sp-4);">
      <div>
        <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">Beluga<span>.com</span></div>
        <div class="muted" style="font-size:var(--fs-2xs);">ใบเสร็จรับเงินสำหรับคำสั่งซื้อแพ็กเกจ</div>
      </div>
      <div style="text-align:right;">
        <span class="badge success" style="font-size:var(--fs-xs);padding:4px 10px;">ชำระแล้ว</span>
        <div class="num muted" style="font-size:var(--fs-xs);margin-top:4px;">
          เลขที่: <strong><?= Security::e($p['payment_no']) ?></strong>
        </div>
      </div>
    </div>

    <div class="bento-grid mb-4" style="font-size:var(--fs-xs);">
      <div class="bento-col-6">
        <strong style="color:var(--c-ink-2);">ข้อมูลผู้สั่งซื้อ:</strong><br>
        <?= Security::e(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))) ?><br>
        <?= Security::e($p['email']) ?>
      </div>
      <div class="bento-col-6" style="text-align:right;">
        <strong style="color:var(--c-ink-2);">วันที่ทำรายการ:</strong><br>
        <?= Security::e($p['created_at']) ?><br>
        ช่องทาง: <strong><?= Security::e($methodLabel) ?></strong>
      </div>
    </div>

    <table class="table mb-4">
      <tr>
        <th>รายการ</th>
        <th>ระยะเวลา</th>
        <th>โควตาประกาศ</th>
        <th style="text-align:right;">จำนวนเงิน (บาท)</th>
      </tr>
      <tr>
        <td><strong><?= Security::e($p['name_th'] ?? 'แพ็กเกจสมาชิก Beluga') ?></strong></td>
        <td><?= (int)($p['duration_days'] ?? 0) ?> วัน</td>
        <td><?= (int)($p['max_listings'] ?? 0) ?> รายการ</td>
        <td class="price" style="text-align:right;">฿<?= number_format($subtotal, 2) ?></td>
      </tr>
      <?php if ($vat > 0): ?>
        <tr>
          <td colspan="3" style="text-align:right;" class="muted">ภาษีมูลค่าเพิ่ม (VAT)</td>
          <td class="num" style="text-align:right;">฿<?= number_format($vat, 2) ?></td>
        </tr>
      <?php endif; ?>
      <tr>
        <td colspan="3" style="text-align:right;"><strong>ยอดชำระสุทธิ</strong></td>
        <td class="price" style="text-align:right;font-size:var(--fs-lg);font-weight:800;color:var(--c-primary);">
          ฿<?= number_format($amount, 2) ?>
        </td>
      </tr>
    </table>

    <div class="muted" style="font-size:var(--fs-2xs);text-align:center;line-height:1.5;">
      ใบเสร็จนี้อ้างอิงจากรายการชำระเงินจริงที่ได้รับการอนุมัติในระบบ
    </div>
  </div>
</main>
<script>
sessionStorage.removeItem(
  'beluga-package-request-<?= (int)($p['package_id'] ?? 0) ?>-<?= Security::e($p['method']) ?>'
);
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
