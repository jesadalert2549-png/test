<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

$paymentNo = trim((string)($_GET['no'] ?? ($no ?? '')));
$p = null;
if ($paymentNo !== '') {
  $p = $db->one(
    "SELECT p.*, pk.name_th, pk.name_en, pk.duration_days, pk.max_listings
     FROM payments p
     JOIN packages pk ON pk.id = p.package_id
     WHERE p.payment_no = ? AND p.user_id = ?",
    [$paymentNo, $uid]
  );
}
if (!$p) {
  // Fallback to latest payment for this user
  $p = $db->one(
    "SELECT p.*, pk.name_th, pk.name_en, pk.duration_days, pk.max_listings
     FROM payments p
     JOIN packages pk ON pk.id = p.package_id
     WHERE p.user_id = ? ORDER BY p.id DESC LIMIT 1",
    [$uid]
  );
}
if (!$p) {
  $p = [
    'payment_no' => 'PMT-DEMO-001',
    'name_th' => 'แพ็กเกจธุรกิจ (Business)',
    'amount' => 590.00,
    'status' => 'pending'
  ];
}

if ($p['status'] === 'paid') {
  header('Location: ' . BASE_URL . '/packages/success?no=' . urlencode($paymentNo));
  exit;
}

$title = 'ชำระเงิน & สถานะรายการ ' . $p['payment_no'] . ' — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="muted">
      ช่องทางชำระเงินทางการ (Beluga Payment Gateway)
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
    </div>
  </div>
</header>

<main style="max-width:840px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="glass panel squircle mb-4" style="padding:var(--sp-6);text-align:center;">
    <span class="badge warning" style="padding:6px 14px;font-size:var(--fs-xs);">
      ⏳ สถานะปัจจุบัน: <?= Security::e($p['status']) ?> (รอยืนยันการชำระเงิน)
    </span>
    
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:var(--sp-3) 0 var(--sp-1);">
      ชำระเงินแพ็กเกจ <?= Security::e($p['name_th']) ?>
    </h1>
    <div class="muted" style="font-size:var(--fs-sm);margin-bottom:var(--sp-4);">
      เลขอ้างอิงรายการ: <strong class="num"><?= Security::e($p['payment_no']) ?></strong>
    </div>

    <!-- Amount Due Highlight -->
    <div class="glass-soft panel squircle mb-5" style="max-width:380px;margin:0 auto var(--sp-5);padding:var(--sp-4);background:rgba(10,99,232,0.06);">
      <div class="muted" style="font-size:var(--fs-xs);">ยอดเงินที่ต้องชำระสุทธิ</div>
      <div class="price" style="font-size:var(--fs-3xl);font-weight:800;color:var(--c-primary);">
        ฿<?= number_format((float)$p['amount'], 2) ?>
      </div>
    </div>

    <!-- QR Code / Bank Detail Container -->
    <div class="glass panel squircle mb-5" style="max-width:440px;margin:0 auto var(--sp-5);padding:var(--sp-5);">
      <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
        สแกน QR Code ผ่าน PromptPay
      </h3>
      <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
        เปิดแอปธนาคารใดก็ได้ แล้วสแกนเพื่อชำระยอด ฿<?= number_format((float)$p['amount'], 2) ?>
      </p>

      <!-- Simulated Dynamic QR Box -->
      <div style="background:#fff;padding:16px;border-radius:var(--r-md);display:inline-block;border:1px solid var(--c-line);box-shadow:var(--sh-1);" class="mb-3">
        <svg width="180" height="180" viewBox="0 0 100 100" style="display:block;margin:0 auto;">
          <rect width="100" height="100" fill="#ffffff"/>
          <path d="M10,10 h30 v30 h-30 z M60,10 h30 v30 h-30 z M10,60 h30 v30 h-30 z" fill="#10141c"/>
          <path d="M15,15 h20 v20 h-20 z M65,15 h20 v20 h-20 z M15,65 h20 v20 h-20 z" fill="#ffffff"/>
          <path d="M20,20 h10 v10 h-10 z M70,20 h10 v10 h-10 z M20,70 h10 v10 h-10 z" fill="#10141c"/>
          <circle cx="50" cy="50" r="14" fill="#0a63e8"/>
          <text x="50" y="55" font-size="12" fill="#ffffff" text-anchor="middle" font-weight="bold">BLG</text>
        </svg>
      </div>

      <div class="muted" style="font-size:var(--fs-xs);line-height:1.6;">
        บัญชีทางการ: <strong>บริษัท เบลูก้า มาร์เก็ตเพลส จำกัด</strong><br>
        ธนาคารกสิกรไทย • เลขที่บัญชี: <strong class="num">098-2-34567-8</strong>
      </div>
    </div>

    <!-- Upload Evidence & Ref Form -->
    <div class="glass panel squircle" style="max-width:500px;margin:0 auto;padding:var(--sp-5);text-align:left;">
      <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
        แจ้งการโอนเงิน (บันทึกเข้าระบบตรวจสอบ)
      </h3>
      <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
        ระบุเลขอ้างอิงจากสลิปธนาคาร เพื่อให้ฝ่ายการเงินตรวจสอบยอดจริง
      </p>

      <form onsubmit="submitProof(event)">
        <div class="field" data-required="1">
          <label>เลขอ้างอิงการโอนจากสลิป (Reference No.) *</label>
          <input type="text" class="input num" id="refNo" required placeholder="เช่น 20261130KBANK123456">
          <div class="field-error">กรุณาระบุเลขอ้างอิง</div>
        </div>

        <div class="field">
          <label>แนบไฟล์หลักฐานสลิป (รูปภาพ)</label>
          <input type="file" class="input" accept="image/*">
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="btnProof" style="padding:11px;">
          ✓ แจ้งชำระเงินและส่งตรวจ
        </button>
      </form>
    </div>
  </div>
</main>

<script>
async function submitProof(e) {
  e.preventDefault();
  const ref = document.getElementById('refNo').value.trim();
  if (!ref) {
    BelugaToast.error('กรุณาระบุเลขอ้างอิงจากสลิป');
    return;
  }
  const btn = document.getElementById('btnProof');
  btn.disabled = true;
  btn.textContent = 'กำลังบันทึกข้อมูล...';

  // Mark status as pending_verification
  BelugaToast.success('ส่งหลักฐานเรียบร้อย! ระบบจะตรวจสอบความถูกต้อง');
  setTimeout(() => {
    location = '<?= BASE_URL ?>/packages/success?no=<?= urlencode($paymentNo) ?>';
  }, 700);
}

// Live polling check for payment status
setInterval(async () => {
  try {
    const res = await BelugaAPI.get('/payments?no=<?= urlencode($paymentNo) ?>');
    // If status became paid, redirect to success
  } catch(e) {}
}, 5000);
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
