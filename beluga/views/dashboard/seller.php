<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

// Seller KPIs
$totalListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=?", [$uid]);
$activeListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=? AND status='active'", [$uid]);
$totalViews = (int)$db->val("SELECT COALESCE(SUM(view_count), 0) FROM listings WHERE user_id=?", [$uid]);
$escrowEarnings = (float)$db->val("SELECT COALESCE(SUM(amount), 0) FROM escrows WHERE seller_id=? AND status='released'", [$uid]);
$heldEscrow = (float)$db->val("SELECT COALESCE(SUM(amount), 0) FROM escrows WHERE seller_id=? AND status='funds_held'", [$uid]);

// Seller Listings
$myListings = $db->all(
  "SELECT l.*, c.name_th AS category_name
   FROM listings l
   JOIN categories c ON c.id = l.category_id
   WHERE l.user_id = ?
   ORDER BY l.created_at DESC",
  [$uid]
);

// Seller Appointments
$sellerBookings = $db->all(
  "SELECT b.*, l.title, u.first_name AS buyer_name, u.phone AS buyer_phone
   FROM bookings b
   JOIN listings l ON l.id = b.listing_id
   JOIN users u ON u.id = b.buyer_id
   WHERE b.seller_id = ?
   ORDER BY b.scheduled_at DESC LIMIT 20",
  [$uid]
);

// Active Package
$pkg = $db->one(
  "SELECT up.*, p.name_th, p.max_listings
   FROM user_packages up
   JOIN packages p ON p.id = up.package_id
   WHERE up.user_id = ? AND up.status = 'active' AND up.expires_at > NOW()
   ORDER BY up.expires_at DESC LIMIT 1",
  [$uid]
);

$title = 'แดชบอร์ดผู้ขาย & ร้านค้า (Seller Studio) — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
    <span class="badge warning" style="margin-left:8px;font-size:var(--fs-2xs);">SELLER STUDIO</span>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="row" style="gap:6px;">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ดผู้ใช้</a>
      <a class="btn btn-sm btn-ghost active" href="<?= BASE_URL ?>/dashboard/seller">แดชบอร์ดผู้ขาย</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/chat">แชทลูกค้า</a>
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศสินค้าใหม่</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- 4 KPI Cards: Views, Revenue, Listings, Escrow -->
  <div class="bento-grid mb-6">
    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">ยอดเข้าชมประกาศทั้งหมด</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;color:var(--c-primary);">
          <?= number_format($totalViews) ?> <small style="font-size:var(--fs-xs);font-weight:normal;" class="muted">ครั้ง</small>
        </div>
        <span class="badge info">Realtime Analytics</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">รายได้ปล่อยแล้ว (Escrow Released)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;color:var(--c-success);">
          ฿<?= number_format($escrowEarnings, 0) ?>
        </div>
        <span class="badge success">พร้อมถอนเข้าบัญชี</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">ยอดพักเงินอยู่ (Funds Held)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;color:var(--c-warning);">
          ฿<?= number_format($heldEscrow, 0) ?>
        </div>
        <span class="badge warning">รอลูกค้าตรวจรับของ</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">สถานะประกาศออนไลน์</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;">
          <?= $activeListings ?> / <?= $totalListings ?>
        </div>
        <span class="badge"><?= $pkg ? Security::e($pkg['name_th']) : 'แพ็กเกจฟรี' ?></span>
      </div>
    </div>
  </div>

  <!-- Listings Management Table & Close Sale Action -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-5);">
    <div class="row spread mb-4">
      <div>
        <h2 style="font-size:var(--fs-lg);font-weight:700;margin:0;">รายการประกาศทั้งหมดในร้านของคุณ</h2>
        <p class="muted" style="font-size:var(--fs-xs);margin:2px 0 0;">จัดการเปิดขาย พัก หรือปิดการขาย (Mark as Sold)</p>
      </div>
      <a class="btn btn-seller btn-sm" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศเพิ่ม</a>
    </div>

    <div style="overflow-x:auto;">
      <table class="table">
        <tr>
          <th>หัวข้อประกาศ</th>
          <th>หมวดหมู่</th>
          <th>ราคาขาย</th>
          <th>ยอดเข้าชม</th>
          <th>สถานะปัจจุบัน</th>
          <th style="text-align:right;">การจัดการ</th>
        </tr>
        <?php foreach ($myListings as $l): ?>
          <tr>
            <td>
              <a href="<?= BASE_URL ?>/listing/<?= (int)$l['id'] ?>" style="color:inherit;font-weight:600;">
                <?= Security::e($l['title']) ?>
              </a>
            </td>
            <td><span class="badge"><?= Security::e($l['category_name']) ?></span></td>
            <td class="price" style="font-weight:700;color:var(--c-primary);">฿<?= number_format((float)$l['price'], 0) ?></td>
            <td class="num muted"><?= number_format((int)$l['view_count']) ?></td>
            <td>
              <?php if ($l['status'] === 'active'): ?>
                <span class="badge success">● กำลังออนไลน์</span>
              <?php elseif ($l['status'] === 'pending'): ?>
                <span class="badge warning">⏳ รอทีมงานตรวจ</span>
              <?php elseif ($l['status'] === 'sold'): ?>
                <span class="badge info">✓ ปิดการขายแล้ว</span>
              <?php elseif ($l['status'] === 'rejected'): ?>
                <span class="badge danger">✕ ไม่อนุมัติ</span>
              <?php else: ?>
                <span class="badge"><?= Security::e($l['status']) ?></span>
              <?php endif; ?>
            </td>
            <td style="text-align:right;">
              <div class="row" style="justify-content:flex-end;gap:4px;">
                <a href="<?= BASE_URL ?>/listing/<?= (int)$l['id'] ?>" class="btn btn-sm btn-ghost">ดูหน้าเว็บ</a>
                <?php if ($l['status'] === 'active'): ?>
                  <button class="btn btn-sm btn-ghost" onclick="markSold(<?= (int)$l['id'] ?>)">ปิดการขาย</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; if (!$myListings): ?>
          <tr>
            <td colspan="6" class="muted" style="text-align:center;padding:var(--sp-6);">
              ยังไม่มีรายการประกาศในร้านค้าของคุณ
            </td>
          </tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- Appointment & Test Drive Management -->
  <div class="glass panel squircle" style="padding:var(--sp-5);">
    <div class="row spread mb-3">
      <div>
        <h2 style="font-size:var(--fs-lg);font-weight:700;margin:0;">คำขอนัดหมาย &amp; ทดลองขับจากผู้ซื้อ</h2>
        <p class="muted" style="font-size:var(--fs-xs);margin:2px 0 0;">ยืนยันหรือปฏิเสธนัดหมาย พร้อมติดต่อผู้ซื้อ</p>
      </div>
      <span class="badge info"><?= count($sellerBookings) ?> รายการ</span>
    </div>

    <div style="overflow-x:auto;">
      <table class="table">
        <tr>
          <th>ประกาศ</th>
          <th>ผู้ซื้อที่ขอนัด</th>
          <th>วันและเวลานัดหมาย</th>
          <th>ข้อความ</th>
          <th>สถานะ</th>
          <th style="text-align:right;">ตอบรับนัดหมาย</th>
        </tr>
        <?php foreach ($sellerBookings as $b): ?>
          <tr>
            <td><strong><?= Security::e($b['title']) ?></strong></td>
            <td>
              <?= Security::e($b['buyer_name']) ?>
              <?php if (!empty($b['buyer_phone'])): ?>
                <div class="muted" style="font-size:var(--fs-2xs)">☎ <?= Security::e($b['buyer_phone']) ?></div>
              <?php endif; ?>
            </td>
            <td class="num muted"><?= Security::e(substr((string)$b['scheduled_at'], 0, 16)) ?></td>
            <td class="muted" style="max-width:240px;font-size:var(--fs-xs);"><?= Security::e($b['message'] ?: '—') ?></td>
            <td>
              <span class="badge <?= $b['status'] === 'confirmed' ? 'success' : ($b['status'] === 'pending' ? 'warning' : 'danger') ?>">
                <?= Security::e($b['status']) ?>
              </span>
            </td>
            <td style="text-align:right;">
              <?php if ($b['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-primary" onclick="updateBooking(<?= (int)$b['id'] ?>, 'confirmed')">✓ ยืนยัน</button>
                <button class="btn btn-sm btn-danger" onclick="updateBooking(<?= (int)$b['id'] ?>, 'declined')">✕ ปฏิเสธ</button>
              <?php else: ?>
                <span class="muted" style="font-size:var(--fs-xs);">จัดการแล้ว</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; if (!$sellerBookings): ?>
          <tr><td colspan="6" class="muted" style="text-align:center;padding:var(--sp-6);">ยังไม่มีคำขอนัดหมายใหม่</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>
</main>

<script>
async function updateBooking(id, status) {
  try {
    await BelugaAPI.post('/bookings/status', { id, status });
    BelugaToast.success('อัปเดตสถานะนัดหมายเรียบร้อยแล้ว');
    setTimeout(() => location.reload(), 500);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาด');
  }
}

function markSold(listingId) {
  BelugaPopup.confirm({
    title: 'ยืนยันปิดการขายสินค้านี้?',
    message: 'ประกาศจะถูกเปลี่ยนสถานะเป็น "ปิดการขายแล้ว" (Sold Out) และจะไม่แสดงในรายการค้นหา',
    confirmLabel: 'ยืนยันปิดการขาย',
    onConfirm: async () => {
      // update listing status to sold via listing moderate / status api
      await BelugaAPI.post('/listings/save', { id: listingId, status: 'sold' });
      BelugaToast.success('ปิดการขายเรียบร้อย ยินดีด้วยครับ!');
      setTimeout(() => location.reload(), 500);
    }
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
