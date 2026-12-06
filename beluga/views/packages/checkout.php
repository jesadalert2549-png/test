<?php
use Beluga\Core\{Auth, Database, PackagePricing, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$embedded = (string)($_GET['embed'] ?? '') === '1';

$pkgId = (int)($_GET['package_id'] ?? ($package_id ?? 0));
if (!$pkgId) {
  $pkg = $db->one("SELECT * FROM packages WHERE is_active=1 AND is_archived=0 LIMIT 1");
} else {
  $pkg = $db->one("SELECT * FROM packages WHERE id=? AND is_active=1 AND is_archived=0", [$pkgId]);
}

if (!$pkg) {
  header('Location: ' . BASE_URL . '/packages' . ($embedded ? '?embed=1' : ''));
  exit;
}

$quote = PackagePricing::quote((float)$pkg['price']);
$subtotal = $quote['subtotal'];
$vat = $quote['vat'];
$discount = 0.00;
$total = $quote['total'] - $discount;
$isFree = $subtotal === 0.0;

$paymentAccount = $db->one(
  "SELECT bank_name, account_name, account_number, promptpay, qr_image_path
   FROM payment_accounts
   WHERE is_active=1
   ORDER BY is_primary DESC, sort_order ASC, id ASC
   LIMIT 1"
);
$paymentMethods = [];
if (!$isFree && $paymentAccount
  && trim((string)$paymentAccount['bank_name']) !== ''
  && trim((string)$paymentAccount['account_name']) !== ''
  && trim((string)$paymentAccount['account_number']) !== '') {
  $paymentMethods[] = [
    'value' => 'bank_transfer',
    'label' => 'โอนเงินผ่านบัญชีธนาคาร',
    'description' => 'แนบเลขอ้างอิง และส่งหลักฐานให้เจ้าหน้าที่ตรวจสอบ',
    'icon' => '🏦',
  ];
}
$promptPayReady = !$isFree && $paymentAccount && trim((string)$paymentAccount['promptpay']) !== '';
$qrImagePath = trim((string)($paymentAccount['qr_image_path'] ?? ''));
if ($qrImagePath !== '') {
  $relativePath = ltrim(str_replace('\\', '/', $qrImagePath), '/');
  $publicRoot = realpath(BELUGA_ROOT . '/public/uploads');
  $qrImage = realpath(BELUGA_ROOT . '/public/' . $relativePath);
  $promptPayReady = $promptPayReady || (
    $publicRoot !== false
    && $qrImage !== false
    && str_starts_with($qrImage, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($qrImage)
  );
}
if ($promptPayReady) {
  $paymentMethods[] = [
    'value' => 'qr_promptpay',
    'label' => 'PromptPay',
    'description' => 'ชำระด้วย QR ที่ตั้งค่าไว้หรือ PromptPay ID',
    'icon' => '📱',
  ];
}

$title = 'สรุปคำสั่งซื้อแพ็กเกจ (Checkout) — Beluga.com';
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
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/packages">← เลือกแพ็กเกจใหม่</a>
    </div>
  </div>
</header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:960px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-4);">
    สรุปคำสั่งซื้อแพ็กเกจ (Order Checkout)
  </h1>

  <div class="row" style="align-items:flex-start;gap:var(--sp-5);flex-wrap:wrap;">
    <!-- Left Column: Package Details & Method Selection -->
    <div style="flex:1;min-width:320px;">
      <!-- Selected Package Overview -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-2">
          <strong style="font-size:var(--fs-lg);"><?= Security::e($pkg['name_th']) ?> (<?= Security::e($pkg['name_en']) ?>)</strong>
          <span class="badge info">ระยะเวลา <?= (int)$pkg['duration_days'] ?> วัน</span>
        </div>
        <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
          <?= Security::e($pkg['description'] ?: 'แพ็กเกจโควตาลงประกาศระดับมาตรฐานสากล') ?>
        </p>

        <div class="glass-soft panel" style="padding:12px;font-size:var(--fs-xs);">
          <ul style="margin:0;padding-left:18px;line-height:1.7;">
            <li>โควตาลงประกาศ: <strong><?= (int)$pkg['max_listings'] ?> รายการ</strong></li>
            <li>โควตารูปภาพ: <strong><?= (int)$pkg['max_images_per_listing'] ?> รูป/ประกาศ</strong></li>
            <li>ระบบความปลอดภัยและตรวจสลิปทันใจ</li>
          </ul>
        </div>
      </div>

      <!-- Payment Method Selection -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">
          เลือกวิธีการชำระเงิน
        </h3>

        <?php if ($paymentMethods): ?>
          <div class="field">
            <?php foreach ($paymentMethods as $index => $paymentMethod): ?>
              <label class="glass-soft panel row mb-2" style="padding:12px;cursor:pointer;border:2px solid <?= $index === 0 ? 'var(--c-primary)' : 'transparent' ?>;">
                <input type="radio" name="pay_method" value="<?= Security::e($paymentMethod['value']) ?>" <?= $index === 0 ? 'checked' : '' ?> style="margin-right:10px;">
                <div style="flex:1;">
                  <strong><?= Security::e($paymentMethod['label']) ?></strong>
                  <div class="muted" style="font-size:var(--fs-2xs)"><?= Security::e($paymentMethod['description']) ?></div>
                </div>
                <span style="font-size:1.5rem;"><?= Security::e($paymentMethod['icon']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        <?php elseif ($isFree): ?>
          <p class="badge success" role="status">แพ็กเกจนี้ไม่มีค่าใช้จ่าย สามารถเปิดใช้งานได้ทันที</p>
        <?php else: ?>
          <p class="badge warning">ขณะนี้ยังไม่มีช่องทางชำระเงินที่พร้อมใช้งาน กรุณาติดต่อทีมงาน</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Column: Cost Breakdown & Confirm -->
    <div style="width:340px;flex-shrink:0;">
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);box-shadow:var(--sh-2);">
        <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-4);">
          สรุปยอดชำระเงิน
        </h3>

        <div class="row spread mb-2" style="font-size:var(--fs-sm);">
          <span class="muted">ราคาแพ็กเกจ</span>
          <span class="num">฿<?= number_format($subtotal, 2) ?></span>
        </div>
        <div class="row spread mb-2" style="font-size:var(--fs-sm);">
          <span class="muted">ภาษีมูลค่าเพิ่ม (VAT 7%)</span>
          <span class="num">฿<?= number_format($vat, 2) ?></span>
        </div>
        <div class="row spread mb-3" style="font-size:var(--fs-sm);">
          <span class="muted">ส่วนลดโปรโมชัน</span>
          <span class="num" style="color:var(--c-success);">-฿0.00</span>
        </div>

        <div class="row spread pt-3" style="border-top:1px solid var(--c-line);margin-bottom:var(--sp-4);">
          <strong style="font-size:var(--fs-md);">ยอดสุทธิรวมทั้งสิ้น</strong>
          <span class="price" style="font-size:var(--fs-xl);font-weight:800;color:var(--c-primary);">
            ฿<?= number_format($total, 2) ?>
          </span>
        </div>

        <button class="btn btn-seller btn-block" onclick="<?= $isFree ? 'activateFreePackage()' : 'createPayment()' ?>" id="btnCheckout" <?= !$isFree && !$paymentMethods ? 'disabled' : '' ?> style="padding:12px 0;font-size:var(--fs-md);">
          <?= $isFree ? 'เปิดใช้งานแพ็กเกจฟรี' : 'ชำระเงินทันที ฿' . number_format($total, 2) . ' →' ?>
        </button>
        <p id="packageActivationNotice" class="muted" role="status" aria-live="polite" style="text-align:center;font-size:var(--fs-xs);"></p>

        <p class="muted" style="text-align:center;font-size:var(--fs-2xs);margin:12px 0 0;line-height:1.5;">
          🔒 ข้อมูลการทำธุรกรรมของคุณได้รับการปกป้องด้วยการเข้ารหัส 256-bit SSL มาตรฐานสูงสุด
        </p>
      </div>
    </div>
  </div>
</main>

<script>
async function activateFreePackage() {
  const btn = document.getElementById('btnCheckout');
  btn.disabled = true;
  btn.textContent = 'กำลังเปิดใช้งาน...';
  try {
    const result = await BelugaAPI.post('/packages/activate', {
      package_id: <?= (int)$pkg['id'] ?>,
    });
    const notice = document.getElementById('packageActivationNotice');
    if (result.activated) {
      notice.textContent = 'เปิดใช้งานแพ็กเกจ ' + result.package_name + ' แล้ว';
      btn.textContent = 'เปิดใช้งานแล้ว';
      BelugaToast.success(notice.textContent);
    } else if (result.already_active) {
      notice.textContent = 'คุณมีแพ็กเกจ ' + result.package_name + ' ใช้งานอยู่แล้ว';
      btn.textContent = 'มีแพ็กเกจใช้งานอยู่แล้ว';
      BelugaToast.success(notice.textContent);
    } else {
      throw new Error('เซิร์ฟเวอร์ไม่ได้ยืนยันการเปิดใช้งานแพ็กเกจ');
    }
  } catch (error) {
    BelugaToast.error(error.message || 'เปิดใช้งานแพ็กเกจไม่สำเร็จ');
    btn.disabled = false;
    btn.textContent = 'เปิดใช้งานแพ็กเกจฟรี';
  }
}

async function createPayment() {
  const btn = document.getElementById('btnCheckout');
  const method = document.querySelector('input[name="pay_method"]:checked')?.value;
  if (!method) {
    BelugaToast.error('กรุณาเลือกช่องทางชำระเงินที่พร้อมใช้งาน');
    return;
  }
  const tokenKey = 'beluga-package-request-<?= (int)$pkg['id'] ?>-' + method;
  let requestToken = sessionStorage.getItem(tokenKey);
  if (!requestToken) {
    requestToken = crypto.randomUUID
      ? crypto.randomUUID()
      : Array.from(crypto.getRandomValues(new Uint8Array(16)), value => value.toString(16).padStart(2, '0')).join('');
    sessionStorage.setItem(tokenKey, requestToken);
  }
  btn.disabled = true;
  btn.textContent = 'กำลังออกใบเรียกชำระ...';

  try {
    const r = await BelugaAPI.post('/payments/create', {
      package_id: <?= (int)$pkg['id'] ?>,
      method,
      request_token: requestToken,
    });
    if (!r.payment_no) throw new Error('เซิร์ฟเวอร์ไม่ได้ส่งเลขรายการชำระเงินกลับมา');
    location.href = '<?= BASE_URL ?>/packages/payment?no='
      + encodeURIComponent(r.payment_no)
      + <?= json_encode($embedded ? '&embed=1' : '') ?>;
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการออกคำสั่งซื้อ');
    btn.disabled = false;
    btn.textContent = 'ชำระเงินทันที ฿<?= number_format($total, 2) ?> →';
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
