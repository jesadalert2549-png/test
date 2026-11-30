<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

$listingId = (int)($_GET['listing'] ?? 0);
$listing = $listingId ? $db->one(
  "SELECT l.*, c.name_th AS category, u.first_name, u.last_name
   FROM listings l
   JOIN categories c ON c.id = l.category_id
   JOIN users u ON u.id = l.user_id
   WHERE l.id = ? AND l.status = 'active'",
  [$listingId]
) : null;

$title = 'นัดชมโครงการ & ทดลองขับ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div></div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:760px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="glass panel squircle mb-4" style="padding:var(--sp-6);">
    <div style="font-size:2.5rem;margin-bottom:var(--sp-2);">📅</div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-1);">
      นัดชมโครงการ &amp; ทดลองขับ (Appointment &amp; Test Drive)
    </h1>
    <p class="muted" style="margin:0 0 var(--sp-4);line-height:1.6;">
      เลือกวัน เวลา และระบุสถานที่นัดพบกับผู้ขายโดยตรง ระบบจะส่งการแจ้งเตือนและบันทึกในแดชบอร์ดของทั้งสองฝ่าย
    </p>

    <?php if ($listing): ?>
      <div class="glass-soft panel mb-4" style="padding:16px;border-left:4px solid var(--c-primary);">
        <div class="row spread mb-1">
          <span class="badge info"><?= Security::e($listing['category']) ?></span>
          <span class="price" style="font-weight:700;color:var(--c-primary);">฿<?= number_format((float)$listing['price'], 0) ?></span>
        </div>
        <strong style="font-size:var(--fs-md);display:block;margin-bottom:4px;"><?= Security::e($listing['title']) ?></strong>
        <div class="muted" style="font-size:var(--fs-xs);">
          ผู้ขาย: <?= Security::e(trim($listing['first_name'] . ' ' . $listing['last_name'])) ?> • ที่ตั้ง: <?= Security::e($listing['province'] ?: 'กรุงเทพมหานคร') ?>
        </div>
      </div>
    <?php endif; ?>

    <form id="bookingForm" onsubmit="submitBooking(event)">
      <?php if (!$listing): ?>
        <div class="field" data-required="1">
          <label>เลือกรหัสหรือรายการประกาศ *</label>
          <input type="number" class="input num" name="listing_id" required placeholder="ใส่รหัส Listing ID (เช่น 1, 2...)">
        </div>
      <?php else: ?>
        <input type="hidden" name="listing_id" value="<?= (int)$listing['id'] ?>">
      <?php endif; ?>

      <div class="row" style="gap:var(--sp-4);">
        <div class="field" data-required="1" style="flex:1;">
          <label>วันที่และเวลาที่ต้องการนัดพบ *</label>
          <input type="datetime-local" class="input" name="scheduled_at" required>
          <div class="field-error">กรุณาระบุวันเวลา</div>
        </div>
        <div class="field" style="flex:1;">
          <label>สถานที่นัดพบที่สะดวก</label>
          <input type="text" class="input" name="location_hint" placeholder="เช่น บริเวณหน้าล็อบบี้ หรือศูนย์บริการ">
        </div>
      </div>

      <div class="field">
        <label>ข้อความหรือคำถามที่ต้องการถามผู้ขายก่อนนัดพบ</label>
        <textarea class="input" name="message" rows="4" placeholder="เช่น ขอดูเอกสารเล่มทะเบียนรถตัวจริง, ขอนัดทดลองขับระยะสั้น 3 กม., สอบถามค่าส่วนกลางคอนโด"></textarea>
      </div>

      <div class="glass-soft panel mb-4" style="padding:12px;font-size:var(--fs-xs);">
        🛡️ <strong>คำแนะนำด้านความปลอดภัย:</strong> ควรนัดดูสินค้าในสถานที่สาธารณะที่มีผู้คนสัญจร หรือโชว์รูม และไม่ควรชำระค่าธรรมเนียมใดๆ นอกระบบก่อนเห็นสินค้าจริง
      </div>

      <div class="row spread">
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-ghost">ยกเลิก</a>
        <button type="submit" class="btn btn-primary" id="btnBook" style="padding:10px 24px;">
          ✓ ส่งคำขอนัดหมายไปยังผู้ขาย
        </button>
      </div>
    </form>
  </div>
</main>

<script>
async function submitBooking(e) {
  e.preventDefault();
  const f = e.target;
  const btn = document.getElementById('btnBook');
  btn.disabled = true;
  btn.textContent = 'กำลังส่งข้อมูล...';

  try {
    await BelugaAPI.post('/bookings/save', {
      listing_id: parseInt(f.listing_id.value),
      scheduled_at: f.scheduled_at.value.replace('T', ' '),
      message: (f.location_hint.value ? '[สถานที่: ' + f.location_hint.value + '] ' : '') + f.message.value,
    });
    BelugaToast.success('ส่งคำขอนัดหมายเรียบร้อยแล้ว!');
    setTimeout(() => location = '<?= BASE_URL ?>/dashboard', 700);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการสร้างนัดหมาย');
    btn.disabled = false;
    btn.textContent = '✓ ส่งคำขอนัดหมายไปยังผู้ขาย';
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
