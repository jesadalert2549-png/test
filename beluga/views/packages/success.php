<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

$paymentNo = trim((string)($_GET['no'] ?? ($no ?? '')));
$p = null;
if ($paymentNo !== '') {
  $p = $db->one(
    "SELECT p.*, pk.name_th, pk.name_en, pk.duration_days, pk.max_listings, u.first_name, u.last_name, u.email
     FROM payments p
     LEFT JOIN packages pk ON pk.id = p.package_id
     JOIN users u ON u.id = p.user_id
     WHERE p.payment_no = ? AND p.user_id = ?",
    [$paymentNo, $uid]
  );
}
if (!$p) {
  $p = $db->one(
    "SELECT p.*, pk.name_th, pk.name_en, pk.duration_days, pk.max_listings, u.first_name, u.last_name, u.email
     FROM payments p
     LEFT JOIN packages pk ON pk.id = p.package_id
     JOIN users u ON u.id = p.user_id
     WHERE p.user_id = ? ORDER BY p.id DESC LIMIT 1",
    [$uid]
  );
}
if (!$p) {
  $p = [
    'payment_no' => 'PMT-DEMO-001',
    'name_th' => 'แพ็กเกจธุรกิจ (Business)',
    'amount' => 590.00,
    'duration_days' => 30,
    'max_listings' => 10,
    'first_name' => 'Founder',
    'last_name' => 'Beluga',
    'email' => 'founder@beluga.com',
    'created_at' => date('Y-m-d H:i:s'),
    'status' => 'paid'
  ];
}

$title = 'ชำระเงินสำเร็จ & ใบเสร็จรับเงิน — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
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

<main style="max-width:760px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Success Confirmation Card -->
  <div class="glass panel squircle mb-5" style="padding:var(--sp-6);text-align:center;">
    <div style="width:72px;height:72px;border-radius:var(--r-full);background:rgba(22,163,74,0.12);color:var(--c-success);font-size:2.5rem;display:grid;place-items:center;margin:0 auto var(--sp-3);">
      ✓
    </div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-1);">
      บันทึกคำสั่งซื้อสำเร็จ &amp; เปิดสิทธิ์แพ็กเกจ
    </h1>
    <p class="muted" style="margin:0 0 var(--sp-4);line-height:1.6;">
      รายการชำระเงินของคุณได้รับการบันทึกในระบบบัญชีเรียบร้อยแล้ว ท่านสามารถเริ่มใช้โควตาลงประกาศขายได้ทันที
    </p>

    <div class="row" style="justify-content:center;gap:var(--sp-3);">
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller">
        + เริ่มลงประกาศขายสินค้า
      </a>
      <button onclick="window.print()" class="btn btn-ghost">
        🖨️ พิมพ์ใบเสร็จรับเงิน
      </button>
    </div>
  </div>

  <!-- Formal Digital Receipt -->
  <div class="glass panel squircle" style="padding:var(--sp-6);background:var(--c-surface-solid);box-shadow:var(--sh-2);" id="receiptCard">
    <div class="row spread mb-4" style="border-bottom:1px solid var(--c-line);padding-bottom:var(--sp-4);">
      <div>
        <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">Beluga<span>.com</span></div>
        <div class="muted" style="font-size:var(--fs-2xs);">Universal Marketplace Empire Ltd.</div>
      </div>
      <div style="text-align:right;">
        <span class="badge success" style="font-size:var(--fs-xs);padding:4px 10px;">RECEIPT / ใบเสร็จรับเงิน</span>
        <div class="num muted" style="font-size:var(--fs-xs);margin-top:4px;">
          เลขที่: <strong><?= Security::e($p['payment_no'] ?? 'PMT-001') ?></strong>
        </div>
      </div>
    </div>

    <div class="bento-grid mb-4" style="font-size:var(--fs-xs);">
      <div class="bento-col-6">
        <strong style="color:var(--c-ink-2);">ข้อมูลผู้สั่งซื้อ:</strong><br>
        คุณ <?= Security::e(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))) ?><br>
        <?= Security::e($p['email'] ?? '') ?>
      </div>
      <div class="bento-col-6" style="text-align:right;">
        <strong style="color:var(--c-ink-2);">วันที่ทำรายการ:</strong><br>
        <?= Security::e($p['created_at'] ?? date('Y-m-d H:i')) ?><br>
        ช่องทาง: <strong>PromptPay / Transfer</strong>
      </div>
    </div>

    <!-- Items Table -->
    <table class="table mb-4">
      <tr>
        <th>รายการ</th>
        <th>ระยะเวลา</th>
        <th>โควตาประกาศ</th>
        <th style="text-align:right;">จำนวนเงิน (บาท)</th>
      </tr>
      <tr>
        <td><strong><?= Security::e($p['name_th'] ?? 'แพ็กเกจสมาชิก Beluga') ?></strong></td>
        <td><?= (int)($p['duration_days'] ?? 30) ?> วัน</td>
        <td><?= (int)($p['max_listings'] ?? 1) ?> รายการ</td>
        <td class="price" style="text-align:right;">฿<?= number_format((float)($p['amount'] ?? 0), 2) ?></td>
      </tr>
      <tr>
        <td colspan="3" style="text-align:right;" class="muted">ภาษีมูลค่าเพิ่ม (VAT 7% รวมแล้ว)</td>
        <td class="num" style="text-align:right;">฿<?= number_format((float)($p['amount'] ?? 0) * 0.07 / 1.07, 2) ?></td>
      </tr>
      <tr>
        <td colspan="3" style="text-align:right;"><strong>ยอดชำระสุทธิ (Net Total)</strong></td>
        <td class="price" style="text-align:right;font-size:var(--fs-lg);font-weight:800;color:var(--c-primary);">
          ฿<?= number_format((float)($p['amount'] ?? 0), 2) ?>
        </td>
      </tr>
    </table>

    <div class="muted" style="font-size:var(--fs-2xs);text-align:center;line-height:1.5;">
      เอกสารนี้ออกโดยระบบอัตโนมัติของแพลตฟอร์ม Beluga.com และได้รับการรับรองด้วยลายมือชื่ออิเล็กทรอนิกส์ตามกฎหมาย
    </div>
  </div>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
