<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$embedded = (string)($_GET['embed'] ?? '') === '1';
$paymentNo = trim((string)($_GET['no'] ?? ($no ?? '')));

if ($paymentNo === '') {
  header('Location: ' . BASE_URL . '/packages' . ($embedded ? '?embed=1' : ''));
  exit;
}

$p = $db->one(
  "SELECT p.*, pk.name_th, pk.name_en
   FROM payments p
   LEFT JOIN packages pk ON pk.id = p.package_id
   WHERE p.payment_no = ? AND p.user_id = ?",
  [$paymentNo, $uid]
);
if (!$p) {
  header('Location: ' . BASE_URL . '/packages' . ($embedded ? '?embed=1' : ''));
  exit;
}
if ($p['status'] === 'paid') {
  header('Location: ' . BASE_URL . '/packages/success?no=' . urlencode($paymentNo) . ($embedded ? '&embed=1' : ''));
  exit;
}

$account = json_decode((string)($p['payment_account_snapshot'] ?? ''), true);
$account = is_array($account) ? $account : [];
$qrImageUrl = '';
$qrImagePath = trim((string)($account['qr_image_path'] ?? ''));
if ($qrImagePath !== '') {
  $relativePath = ltrim(str_replace('\\', '/', $qrImagePath), '/');
  $publicRoot = realpath(BELUGA_ROOT . '/public/uploads');
  $qrImage = realpath(BELUGA_ROOT . '/public/' . $relativePath);
  if ($publicRoot !== false && $qrImage !== false
    && str_starts_with($qrImage, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($qrImage)) {
    $qrImageUrl = BASE_URL . '/' . $relativePath;
  }
}

$method = (string)$p['method'];
$methodLabel = [
  'bank_transfer' => 'โอนผ่านบัญชีธนาคาร',
  'qr_promptpay' => 'PromptPay',
  'credit_card' => 'บัตรเครดิต/เดบิต',
  'mobile_banking' => 'Mobile Banking',
  'other' => 'ช่องทางอื่น',
][$method] ?? 'ช่องทางชำระเงิน';
$accountReady = false;
if ($method === 'bank_transfer') {
  $accountReady = trim((string)($account['bank_name'] ?? '')) !== ''
    && trim((string)($account['account_name'] ?? '')) !== ''
    && trim((string)($account['account_number'] ?? '')) !== '';
} elseif ($method === 'qr_promptpay') {
  $accountReady = $qrImageUrl !== '' || trim((string)($account['promptpay'] ?? '')) !== '';
}
$canSubmitProof = in_array($p['status'], ['pending', 'pending_verification'], true) && $accountReady;
$canRetry = in_array($p['status'], ['rejected', 'failed', 'expired', 'refunded'], true)
  && !empty($p['package_id']);
$requestStorageKey = 'beluga-package-request-' . (int)($p['package_id'] ?? 0) . '-' . $method;
$statusLabels = [
  'pending' => 'รอการชำระเงิน',
  'pending_verification' => 'รอตรวจสอบหลักฐาน',
  'processing' => 'กำลังตรวจสอบ',
  'paid' => 'ชำระเงินแล้ว',
  'rejected' => 'หลักฐานถูกปฏิเสธ',
  'failed' => 'ชำระเงินไม่สำเร็จ',
  'expired' => 'รายการหมดอายุ',
  'refunded' => 'คืนเงินแล้ว',
];

$title = 'ชำระเงิน & สถานะรายการ ' . $p['payment_no'] . ' — Beluga.com';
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
    <div style="margin-left:var(--sp-4);" class="muted">ช่องทางชำระเงินที่ระบบตั้งค่าไว้</div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
    </div>
  </div>
</header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:840px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="glass panel squircle mb-4" style="padding:var(--sp-6);text-align:center;">
    <span class="badge <?= $p['status'] === 'paid' ? 'success' : ($p['status'] === 'rejected' || $p['status'] === 'failed' ? 'danger' : 'warning') ?>" id="paymentStatus" style="padding:6px 14px;font-size:var(--fs-xs);">
      <?= Security::e($statusLabels[$p['status']] ?? $p['status']) ?>
    </span>

    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:var(--sp-3) 0 var(--sp-1);">
      ชำระเงินแพ็กเกจ <?= Security::e($p['name_th'] ?? 'Beluga') ?>
    </h1>
    <div class="muted" style="font-size:var(--fs-sm);margin-bottom:var(--sp-4);">
      เลขอ้างอิงรายการ: <strong class="num"><?= Security::e($p['payment_no']) ?></strong>
      <span aria-hidden="true"> · </span><?= Security::e($methodLabel) ?>
    </div>

    <div class="glass-soft panel squircle mb-5" style="max-width:380px;margin:0 auto var(--sp-5);padding:var(--sp-4);background:rgba(10,99,232,0.06);">
      <div class="muted" style="font-size:var(--fs-xs);">ยอดเงินที่ต้องชำระสุทธิ</div>
      <div class="price" style="font-size:var(--fs-3xl);font-weight:800;color:var(--c-primary);">
        ฿<?= number_format((float)$p['amount'], 2) ?>
      </div>
    </div>

    <?php if ($accountReady): ?>
      <div class="glass panel squircle mb-5" style="max-width:440px;margin:0 auto var(--sp-5);padding:var(--sp-5);">
        <?php if ($method === 'qr_promptpay'): ?>
          <h2 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">ชำระผ่าน PromptPay</h2>
          <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
            กรุณาตรวจสอบยอด <?= number_format((float)$p['amount'], 2) ?> บาท ก่อนยืนยันการโอน
          </p>
          <?php if ($qrImageUrl !== ''): ?>
            <div style="background:#fff;padding:16px;border-radius:var(--r-md);display:inline-block;border:1px solid var(--c-line);box-shadow:var(--sh-1);" class="mb-3">
              <img src="<?= Security::e($qrImageUrl) ?>" alt="PromptPay QR ที่ตั้งค่าไว้" style="width:180px;height:180px;display:block;object-fit:contain;">
            </div>
          <?php endif; ?>
          <?php if (trim((string)($account['promptpay'] ?? '')) !== ''): ?>
            <div class="muted" style="font-size:var(--fs-xs);">
              PromptPay ID: <strong class="num"><?= Security::e($account['promptpay']) ?></strong>
            </div>
          <?php endif; ?>
          <?php if (trim((string)($account['account_name'] ?? '')) !== ''): ?>
            <div class="muted" style="font-size:var(--fs-xs);margin-top:4px;">
              ชื่อบัญชี: <strong><?= Security::e($account['account_name']) ?></strong>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <h2 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">รายละเอียดบัญชีรับชำระ</h2>
          <div class="muted" style="font-size:var(--fs-sm);line-height:1.8;">
            ธนาคาร: <strong><?= Security::e($account['bank_name']) ?></strong><br>
            ชื่อบัญชี: <strong><?= Security::e($account['account_name']) ?></strong><br>
            เลขที่บัญชี: <strong class="num"><?= Security::e($account['account_number']) ?></strong>
          </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="badge warning mb-4" role="status" style="white-space:normal;">
        รายการนี้ไม่มีข้อมูลช่องทางรับเงินที่บันทึกไว้ครบถ้วน กรุณาติดต่อทีมงานก่อนชำระเงิน
      </div>
    <?php endif; ?>

    <?php if ($p['status'] === 'rejected' && !empty($p['reject_reason'])): ?>
      <div class="badge danger mb-4" role="alert" style="white-space:normal;">
        เหตุผล: <?= Security::e($p['reject_reason']) ?>
      </div>
    <?php endif; ?>
    <?php if ($canRetry): ?>
      <a class="btn btn-primary mb-4" href="<?= BASE_URL ?>/packages/checkout?package_id=<?= (int)$p['package_id'] ?><?= $embedded ? '&amp;embed=1' : '' ?>">
        เริ่มคำสั่งซื้อใหม่
      </a>
    <?php endif; ?>
    <p id="paymentNotice" class="muted" role="status" style="margin:0 auto var(--sp-4);max-width:560px;font-size:var(--fs-xs);">
      <?php if ($p['status'] === 'pending_verification' || $p['status'] === 'processing'): ?>
        ระบบได้รับข้อมูลแจ้งชำระแล้ว การเปิดสิทธิ์จะเกิดขึ้นหลังเจ้าหน้าที่อนุมัติรายการ
      <?php elseif ($p['status'] === 'paid'): ?>
        รายการนี้ชำระเงินแล้ว
      <?php else: ?>
        หลังโอนเงิน กรุณาส่งเลขอ้างอิงและหลักฐานเพื่อให้เจ้าหน้าที่ตรวจสอบ
      <?php endif; ?>
    </p>

    <?php if ($canSubmitProof): ?>
      <div class="glass panel squircle" style="max-width:500px;margin:0 auto;padding:var(--sp-5);text-align:left;">
        <h2 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
          แจ้งชำระเงิน
        </h2>
        <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
          ระบุเลขอ้างอิงจากหลักฐานจริง ระบบจะส่งรายการเข้าสู่คิวตรวจสอบ
        </p>

        <form id="proofForm" onsubmit="submitProof(event)">
          <input type="hidden" name="payment_no" value="<?= Security::e($p['payment_no']) ?>">
          <div class="field" data-required="1">
            <label for="refNo">เลขอ้างอิงการโอน *</label>
            <input type="text" class="input num" id="refNo" name="reference_no" required minlength="3" maxlength="100" value="<?= Security::e($p['reference_no'] ?? '') ?>" placeholder="เลขอ้างอิงจากรายการโอน">
            <div class="field-error">กรุณาระบุเลขอ้างอิง</div>
          </div>

          <div class="field">
            <label for="slipFile">แนบหลักฐานสลิป (ไม่เกิน 5 MB)</label>
            <input type="file" class="input" id="slipFile" name="slip" accept="image/jpeg,image/png,image/webp">
          </div>

          <button type="submit" class="btn btn-primary btn-block" id="btnProof" style="padding:11px;">
            ✓ แจ้งชำระเงินและส่งตรวจ
          </button>
        </form>
      </div>
    <?php endif; ?>

    <div style="text-align:center;margin-top:20px;">
      <a href="<?= BASE_URL ?>/dashboard/issues?payment_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-ghost" style="color:#fca5a5;border:1px solid rgba(239,68,68,0.3);font-size:12px;padding:6px 14px;">
        🚨 โอนเงินแล้วยอดไม่ปรับ หรือพบปัญหาการชำระเงิน? คลิกแจ้งเจ้าหน้าที่ตรวจสอบด่วน
      </a>
    </div>
  </div>
</main>

<script>
const paymentNumber = <?= json_encode($p['payment_no'], JSON_UNESCAPED_UNICODE) ?>;
const paymentStatusLabels = <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
const successUrl = <?= json_encode(BASE_URL . '/packages/success?no=' . urlencode($p['payment_no']) . ($embedded ? '&embed=1' : '')) ?>;
<?php if ($canRetry): ?>
sessionStorage.removeItem(<?= json_encode($requestStorageKey) ?>);
<?php endif; ?>

async function submitProof(event) {
  event.preventDefault();
  const form = document.getElementById('proofForm');
  const button = document.getElementById('btnProof');
  button.disabled = true;
  button.textContent = 'กำลังบันทึกหลักฐาน...';
  try {
    const response = await BelugaAPI.upload('/payments/proof', new FormData(form));
    if (response.status !== 'pending_verification') {
      throw new Error('เซิร์ฟเวอร์ไม่ได้ยืนยันการรับหลักฐาน');
    }
    document.getElementById('paymentStatus').textContent = paymentStatusLabels.pending_verification;
    document.getElementById('paymentNotice').textContent =
      'ระบบได้รับข้อมูลแจ้งชำระแล้ว การเปิดสิทธิ์จะเกิดขึ้นหลังเจ้าหน้าที่อนุมัติรายการ';
    BelugaToast.success('บันทึกหลักฐานและส่งเข้าคิวตรวจสอบแล้ว');
  } catch (error) {
    BelugaToast.error(error.message || 'บันทึกหลักฐานไม่สำเร็จ');
    button.disabled = false;
    button.textContent = '✓ แจ้งชำระเงินและส่งตรวจ';
  }
}

async function refreshPaymentStatus() {
  if (document.hidden) return;
  try {
    const response = await BelugaAPI.get('/payments/status?payment_no=' + encodeURIComponent(paymentNumber));
    if (response.status === 'paid') {
      location.href = successUrl;
      return;
    }
    if (response.status && paymentStatusLabels[response.status]) {
      document.getElementById('paymentStatus').textContent = paymentStatusLabels[response.status];
    }
  } catch (error) {
    document.getElementById('paymentNotice').textContent =
      'ตรวจสอบสถานะไม่สำเร็จชั่วคราว ระบบจะลองตรวจสอบอีกครั้ง';
    console.error('Payment status refresh failed:', error);
  }
}
setInterval(refreshPaymentStatus, 8000);
document.addEventListener('visibilitychange', () => {
  if (!document.hidden) refreshPaymentStatus();
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
