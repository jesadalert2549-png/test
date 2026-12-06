<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$verification = $db->one(
  'SELECT id, role_type, real_first_name, real_last_name, contact_phone, contact_address,
          bank_name, bank_account_no, bank_account_name, bank_book_path, status, review_reason, created_at, reviewed_at
   FROM user_verifications WHERE user_id=? ORDER BY created_at DESC LIMIT 1',
  [Auth::id()]
);
$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
$title = 'ข้อมูลความน่าเชื่อถือ & บัญชีร้านค้า — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php if (!$embedded): ?>
  <?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>
<?php else: ?>
<header class="topbar"><div class="brand"><a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a></div><a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/seller">แดชบอร์ดผู้ขาย</a></header>
<?php endif; ?>
<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:760px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <section class="glass panel squircle" style="padding:var(--sp-5)">
    <div class="row spread mb-3">
      <div>
        <h1 style="font-size:var(--fs-2xl);margin:0;font-weight:800;">ข้อมูลความน่าเชื่อถือ &amp; บัญชีธนาคาร</h1>
        <p class="muted" style="margin:4px 0 0;">ตรวจสอบได้ตามตัวได้จริง ไม่ต้องใช้บัตรประชาชน เปิดใช้งานได้ทันที</p>
      </div>
      <?php if ($verification && $verification['status'] === 'approved'): ?>
        <span class="badge success" style="font-size:12px;padding:6px 14px;">✓ ได้รับการยืนยันตัวตนแล้ว (Verified)</span>
      <?php elseif ($verification && $verification['status'] === 'pending'): ?>
        <span class="badge warning" style="font-size:12px;padding:6px 14px;">⏳ รอเจ้าหน้าที่ตรวจสอบ (พร้อมใช้งาน)</span>
      <?php endif; ?>
    </div>

    <?php if ($verification): ?>
      <div class="glass-soft panel mb-4" style="padding:var(--sp-4)">
        <div class="row spread mb-2">
          <strong>สถานะคำขอ: 
            <span class="badge <?= $verification['status'] === 'approved' ? 'success' : ($verification['status'] === 'rejected' ? 'danger' : 'warning') ?>">
              <?= $verification['status'] === 'approved' ? '✓ อนุมัติแล้ว' : ($verification['status'] === 'rejected' ? '✕ ปฏิเสธ' : '⏳ รอตรวจสอบ') ?>
            </span>
          </strong>
          <span class="muted" style="font-size:12px;">ส่งเมื่อ: <?= Security::e(substr((string)$verification['created_at'], 0, 16)) ?></span>
        </div>

        <div style="margin-top:8px;font-size:var(--fs-sm);line-height:1.6;">
          <div>ชื่อ-นามสกุลจริง: <strong><?= Security::e($verification['real_first_name'] . ' ' . $verification['real_last_name']) ?></strong></div>
          <div>เบอร์โทรศัพท์: <strong><?= Security::e($verification['contact_phone']) ?></strong></div>
          <div>ที่อยู่ติดต่อ: <span class="muted"><?= Security::e($verification['contact_address'] ?: '—') ?></span></div>
          <div style="margin-top:6px;padding-top:6px;border-top:1px dashed var(--c-line);">
            ธนาคาร: <strong><?= Security::e($verification['bank_name']) ?></strong> (<?= Security::e($verification['bank_account_no']) ?>)
            - ชื่อบัญชี: <strong><?= Security::e($verification['bank_account_name']) ?></strong>
          </div>
          <?php if (!empty($verification['bank_book_path'])): ?>
            <div style="margin-top:6px;">
              <a href="<?= BASE_URL ?>/api/verifications/file?id=<?= (int)$verification['id'] ?>&kind=bank_book" target="_blank" class="btn btn-xs btn-ghost" style="border:1px solid var(--c-line);">
                📄 ดูภาพหน้าสมุดบัญชีที่แนบไว้
              </a>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($verification['review_reason']): ?>
          <div style="margin-top:10px;padding:10px;background:rgba(255,59,48,0.06);border-left:3px solid var(--c-danger);border-radius:4px;font-size:12px;">
            <strong>ข้อความจากเจ้าหน้าที่:</strong> <?= Security::e($verification['review_reason']) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div style="text-align:center;padding:20px;">
      <button type="button" class="btn btn-primary" onclick="BelugaTrust.open({role: 'seller'})">
        <?= $verification ? '✏️ อัปเดตข้อมูล / ยื่นเอกสารใหม่ (Popup)' : '⚡ ยืนยันข้อมูลตัวตน & บัญชีร้านค้า (Popup)' ?>
      </button>
    </div>
  </section>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
