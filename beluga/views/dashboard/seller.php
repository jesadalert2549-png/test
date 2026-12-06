<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$chatUnreadCount = (int)$db->val(
  "SELECT COUNT(*) FROM chat_messages m JOIN chat_threads t ON t.id=m.thread_id
   WHERE (t.buyer_id=? OR t.seller_id=?) AND m.sender_id<>? AND m.is_read=0",
  [$uid, $uid, $uid]
);
$externalUnreadCount = (int)$db->val(
  "SELECT COUNT(*) FROM omnichannel_messages WHERE seller_id=? AND direction='inbound' AND is_read=0",
  [$uid]
);
$inboxUnreadCount = $chatUnreadCount + $externalUnreadCount;

// Seller KPIs
$totalListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=?", [$uid]);
$activeListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=? AND status='active'", [$uid]);
$totalViews = (int)$db->val("SELECT COALESCE(SUM(view_count), 0) FROM listings WHERE user_id=?", [$uid]);
$pendingListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=? AND status='pending'", [$uid]);
$soldListings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE user_id=? AND status='sold'", [$uid]);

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

// Seller Orders & Shipments
$sellerOrders = $db->all(
  "SELECT o.*, l.title AS listing_title, li.thumb_url, li.file_path,
          u.first_name AS buyer_fname, u.last_name AS buyer_lname, u.phone AS buyer_phone
   FROM orders o
   JOIN listings l ON l.id = o.listing_id
   JOIN users u ON u.id = o.buyer_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   WHERE o.seller_id = ?
   ORDER BY o.created_at DESC LIMIT 50",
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

$currentUser = Auth::user();
$isVerifiedSeller = (bool)$db->val("SELECT 1 FROM user_verifications WHERE user_id=? AND status='approved' LIMIT 1", [$uid]);

$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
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
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/inbox">
        กล่องข้อความ 
        <span class="badge info" data-inbox-count style="<?= $inboxUnreadCount > 0 ? '' : 'display:none;' ?>background:#ff3b30;color:#fff;font-weight:700;border-radius:999px;padding:2px 7px;"><?= $inboxUnreadCount ?></span>
      </a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/verification">ยืนยันตัวตน</a>
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศสินค้าใหม่</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Seller Profile & Store Identity Card (Instant Realtime Avatar Upload) -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-4) var(--sp-5);display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;border:1px solid rgba(0,0,0,0.08);background:#ffffff;">
    <div style="display:flex;align-items:center;gap:16px;min-width:0;">
      <div style="position:relative;width:68px;height:68px;border-radius:50%;overflow:hidden;box-shadow:0 3px 12px rgba(0,0,0,0.1);background:#f1f5f9;display:grid;place-items:center;font-size:26px;font-weight:700;color:var(--c-primary);border:2px solid #ffffff;flex-shrink:0;">
        <?php if (!empty($currentUser['avatar_path'])): ?>
          <img id="sellerAvatarImg" src="<?= BASE_URL ?>/<?= Security::e(ltrim($currentUser['avatar_path'], '/')) ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
          <span id="sellerAvatarInit" style="display:none;"><?= mb_substr($currentUser['first_name'] ?? 'S', 0, 1) ?></span>
        <?php else: ?>
          <span id="sellerAvatarInit"><?= mb_substr($currentUser['first_name'] ?? 'S', 0, 1) ?></span>
          <img id="sellerAvatarImg" src="" alt="Avatar" style="width:100%;height:100%;object-fit:cover;display:none;">
        <?php endif; ?>
      </div>
      <div style="min-width:0;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <h2 style="font-size:var(--fs-lg);font-weight:800;margin:0;"><?= Security::e(trim(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? ''))) ?></h2>
          <?php if (!empty($isVerifiedSeller)): ?>
            <span class="badge success" style="font-size:11px;">✓ ผู้ขายยืนยันตัวตนแล้ว</span>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/dashboard/verification" class="badge warning" style="font-size:11px;text-decoration:none;">⚡ ยืนยันตัวตนเพิ่มความน่าเชื่อถือ</a>
          <?php endif; ?>
        </div>
        <p class="muted" style="font-size:var(--fs-xs);margin:3px 0 0;">
          💡 รูปโปรไฟล์ของคุณจะแสดงบนการ์ดสินค้าทุกใบในหน้าแรกและการค้นหาทันที (เปลี่ยนได้เองโดยไม่ต้องรออนุมัติ)
        </p>
      </div>
    </div>
    <div style="flex-shrink:0;">
      <input type="file" id="sellerAvatarFileInput" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="uploadSellerAvatar(this)">
      <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('sellerAvatarFileInput').click()" id="sellerAvatarUploadBtn" style="border-radius:9999px;padding:8px 18px;">
        📷 เปลี่ยนรูปโปรไฟล์ทันที
      </button>
    </div>
  </div>

  <!-- 4 KPI Cards: Views, Active, Review, Sold -->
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
        <div class="muted" style="font-size:var(--fs-xs);">ประกาศออนไลน์</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;color:var(--c-success);">
          <?= number_format($activeListings) ?>
        </div>
        <span class="badge success">จาก <?= number_format($totalListings) ?> รายการทั้งหมด</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">รอตรวจสอบ</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;color:var(--c-warning);">
          <?= number_format($pendingListings) ?>
        </div>
        <span class="badge warning">กำลังรอทีมงานตรวจ</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" style="cursor:default;padding:var(--sp-4);">
        <div class="muted" style="font-size:var(--fs-xs);">ปิดการขายแล้ว</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;margin:6px 0;">
          <?= number_format($soldListings) ?>
        </div>
        <span class="badge info"><?= $pkg ? Security::e($pkg['name_th']) : 'แพ็กเกจฟรี' ?></span>
      </div>
    </div>
  </div>

  <!-- Listings Management Table & Close Sale Action -->
  <div id="sellerListings" class="glass panel squircle mb-6" style="padding:var(--sp-5);scroll-margin-top:24px;">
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
                <a href="<?= BASE_URL ?>/dashboard/new-listing?edit=<?= (int)$l['id'] ?>" class="btn btn-sm btn-ghost">แก้ไข</a>
                <a href="<?= BASE_URL ?>/listing/<?= (int)$l['id'] ?>" class="btn btn-sm btn-ghost">ดูหน้าเว็บ</a>
                <?php if ($l['status'] === 'active'): ?>
                  <?php
                    $boostNextAt = !empty($l['boosted_at']) ? strtotime((string)$l['boosted_at'] . ' +12 hours') : 0;
                    $boostReady = $boostNextAt <= time();
                  ?>
                  <button class="btn btn-sm btn-primary" onclick="boostListing(<?= (int)$l['id'] ?>)" <?= !$boostReady ? 'disabled title="ดันได้อีกครั้ง ' . Security::e(date('d/m H:i', $boostNextAt)) . '"' : '' ?>>
                    <?= $boostReady ? '🚀 ดันประกาศ' : 'ดันได้ ' . Security::e(date('d/m H:i', $boostNextAt)) ?>
                  </button>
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

  <!-- SELLER ORDERS & SHIPMENTS -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-5);" id="sellerOrders">
    <div class="row spread mb-3">
      <div>
        <h2 style="font-size:var(--fs-lg);font-weight:700;margin:0;">📦 คำสั่งซื้อและการจัดส่งพัสดุ</h2>
        <p class="muted" style="font-size:var(--fs-xs);margin:2px 0 0;">ใส่เลขพัสดุ เปลี่ยนสถานะการจัดส่ง และติดตามสถานะเงินสุทธิหลังหักคอมมิชชั่น</p>
      </div>
      <span class="badge info"><?= count($sellerOrders) ?> รายการ</span>
    </div>

    <div style="overflow-x:auto;">
      <table class="table">
        <tr>
          <th>คำสั่งซื้อ</th>
          <th>สินค้า &amp; ผู้ซื้อ</th>
          <th>ยอดขายสุทธิ</th>
          <th>ข้อมูลขนส่ง</th>
          <th>สถานะพัสดุ</th>
          <th>การเงิน</th>
          <th style="text-align:right;">การจัดการจัดส่ง</th>
        </tr>
        <?php foreach ($sellerOrders as $ord): 
          $oImg = !empty($ord['thumb_url']) ? $ord['thumb_url'] : ($ord['file_path'] ?? '');
          if ($oImg !== '') $oImg = BASE_URL . '/' . Security::e(ltrim(str_replace(BELUGA_ROOT . '/public', '', $oImg), '/'));
        ?>
          <tr>
            <td>
              <strong><?= Security::e($ord['order_no']) ?></strong>
              <div class="muted" style="font-size:11px;"><?= Security::e(substr((string)$ord['created_at'], 5, 11)) ?></div>
            </td>
            <td>
              <div style="display:flex;align-items:center;gap:8px;">
                <?php if ($oImg): ?>
                  <img src="<?= $oImg ?>" style="width:38px;height:38px;border-radius:6px;object-fit:cover;">
                <?php endif; ?>
                <div>
                  <strong><?= Security::e($ord['listing_title']) ?></strong>
                  <div class="muted" style="font-size:11px;">
                    ผู้รับ: <?= Security::e($ord['shipping_name'] ?: ($ord['buyer_fname'] . ' ' . $ord['buyer_lname'])) ?>
                    (<?= Security::e($ord['shipping_phone'] ?: ($ord['buyer_phone'] ?: '—')) ?>)
                  </div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-size:14px;font-weight:800;color:var(--c-primary);">฿<?= number_format((float)$ord['seller_net_amount'], 2) ?></div>
              <div class="muted" style="font-size:10px;">หักคอมมิชชั่น <?= (float)$ord['commission_rate'] ?>% (฿<?= number_format((float)$ord['commission_amount'], 2) ?>)</div>
            </td>
            <td>
              <?php if (!empty($ord['tracking_no'])): ?>
                <strong><?= Security::e($ord['courier_name']) ?></strong>
                <div style="font-family:monospace;font-size:12px;color:var(--c-primary);font-weight:700;"><?= Security::e($ord['tracking_no']) ?></div>
              <?php else: ?>
                <span class="muted" style="font-size:12px;">ยังไม่ระบุเลขพัสดุ</span>
              <?php endif; ?>
            </td>
            <td>
              <?php 
                $st = $ord['fulfillment_status'];
                $stBadge = match ($st) {
                  'pending' => ['warning', 'รอเตรียมจัดส่ง'],
                  'shipping' => ['info', '🚚 กำลังจัดส่ง'],
                  'delivered' => ['success', '📦 จัดส่งสำเร็จ'],
                  'completed' => ['success', '✓ ลูกค้ารับของแล้ว'],
                  default => ['danger', $st]
                };
              ?>
              <span class="badge <?= $stBadge[0] ?>"><?= $stBadge[1] ?></span>
            </td>
            <td>
              <?php if ($ord['payout_status'] === 'approved'): ?>
                <span class="badge success">✓ โอนเงินแล้ว</span>
              <?php elseif ($ord['fulfillment_status'] === 'completed'): ?>
                <span class="badge warning">⏳ รอแอดมินอนุมัติเงิน</span>
              <?php else: ?>
                <span class="muted" style="font-size:11px;">รอรับสินค้า</span>
              <?php endif; ?>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <?php if ($ord['fulfillment_status'] === 'pending'): ?>
                <button type="button" class="btn btn-sm btn-primary" onclick="openShipModal(<?= (int)$ord['id'] ?>, '<?= Security::e($ord['order_no']) ?>')">
                  🚚 ใส่เลขพัสดุ &amp; กำลังส่ง
                </button>
              <?php elseif ($ord['fulfillment_status'] === 'shipping'): ?>
                <button type="button" class="btn btn-sm btn-primary" style="background:#10b981;border-color:#10b981;" onclick="markDelivered(<?= (int)$ord['id'] ?>)">
                  📦 จัดส่งสำเร็จ
                </button>
              <?php endif; ?>
              <button type="button" class="btn btn-sm btn-ghost" onclick="BelugaTracker.open({orderId: <?= (int)$ord['id'] ?>})">
                🗺️ ดูแผนที่
              </button>
            </td>
          </tr>
        <?php endforeach; if (!$sellerOrders): ?>
          <tr><td colspan="7" class="muted" style="text-align:center;padding:var(--sp-6);">ยังไม่มีคำสั่งซื้อเข้ามาในขณะนี้</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>
</main>

<script>
async function boostListing(id) {
  BelugaPopup.confirm({
    title: 'ดันประกาศขึ้นรายการล่าสุด?',
    message: 'ประกาศจะถูกจัดลำดับสูงขึ้นในหมวดและผลการค้นหา สามารถดันซ้ำได้ทุก 12 ชั่วโมง',
    onConfirm: async () => {
      try {
        await BelugaAPI.post('/listings/boost', {id});
        BelugaToast.success('ดันประกาศสำเร็จ');
        location.reload();
      } catch (error) {
        const nextAt = error.data && error.data.next_at;
        BelugaToast.error(nextAt ? `${error.message} (ครั้งถัดไป ${new Date(nextAt).toLocaleString('th-TH')})` : (error.message || 'ดันประกาศไม่สำเร็จ'));
      }
    }
  });
}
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

function openShipModal(orderId, orderNo) {
  BelugaPopup.open({
    title: '🚚 บันทึกข้อมูลการจัดส่งพัสดุ',
    size: 'popup',
    content: `
      <form id="sellerShipForm" onsubmit="handleShipSubmit(event, ${orderId})">
        <div class="muted mb-3" style="font-size:13px;">คำสั่งซื้อ: <strong>${orderNo}</strong></div>
        <div class="field mb-3">
          <label style="font-size:12px;font-weight:700;">บริษัทขนส่งพัสดุ *</label>
          <select class="input" name="courier_name" required>
            <option value="">— เลือกขนส่ง —</option>
            <option value="Flash Express">Flash Express</option>
            <option value="Kerry Express">Kerry Express (KEX)</option>
            <option value="ไปรษณีย์ไทย (EMS)">ไปรษณีย์ไทย (EMS)</option>
            <option value="J&T Express">J&T Express</option>
            <option value="Shopee Xpress (SPX)">Shopee Xpress (SPX)</option>
            <option value="Ninja Van">Ninja Van</option>
            <option value="ส่งด่วน Lalamove / Grab">ส่งด่วน Lalamove / Grab</option>
            <option value="อื่นๆ">อื่นๆ</option>
          </select>
        </div>
        <div class="field mb-4">
          <label style="font-size:12px;font-weight:700;">เลขติดตามพัสดุ (Tracking Number) *</label>
          <input type="text" class="input" name="tracking_no" required placeholder="เช่น TH0123456789A" style="font-family:monospace;letter-spacing:0.5px;">
        </div>
        <div class="row" style="gap:8px;justify-content:flex-end;">
          <button type="button" class="btn btn-ghost" onclick="BelugaPopup.close()">ยกเลิก</button>
          <button type="submit" class="btn btn-primary" id="btnConfirmShip" style="padding:10px 24px;">✓ บันทึก &amp; เปลี่ยนเป็นกำลังจัดส่ง</button>
        </div>
      </form>
    `
  });
}

async function handleShipSubmit(e, orderId) {
  e.preventDefault();
  const f = e.target;
  const btn = document.getElementById('btnConfirmShip');
  btn.disabled = true;
  btn.textContent = 'กำลังบันทึก...';

  try {
    const res = await BelugaAPI.post('/orders/ship', {
      order_id: orderId,
      courier_name: f.courier_name.value.trim(),
      tracking_no: f.tracking_no.value.trim()
    });
    BelugaToast.success(res.message || 'บันทึกการจัดส่งสำเร็จ!');
    BelugaPopup.close();
    setTimeout(() => location.reload(), 600);
  } catch (err) {
    BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
    btn.disabled = false;
    btn.textContent = '✓ บันทึก & เปลี่ยนเป็นกำลังจัดส่ง';
  }
}

async function markDelivered(orderId) {
  BelugaPopup.confirm({
    title: 'ยืนยันพัสดุจัดส่งสำเร็จแล้ว?',
    message: 'ระบบจะส่งแจ้งเตือนไปยังผู้ซื้อว่าพัสดุถูกจัดส่งถึงที่หมายแล้ว เพื่อให้ผู้ซื้อเข้ามากดยืนยันการรับสินค้า',
    confirmLabel: '✓ ยืนยันจัดส่งสำเร็จ',
    onConfirm: async () => {
      try {
        const res = await BelugaAPI.post('/orders/deliver', { order_id: orderId });
        BelugaToast.success(res.message || 'อัปเดตสถานะสำเร็จ!');
        setTimeout(() => location.reload(), 600);
      } catch (err) {
        BelugaToast.error(err.message || 'อัปเดตไม่สำเร็จ');
      }
    }
  });
}
async function uploadSellerAvatar(input) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  const btn = document.getElementById('sellerAvatarUploadBtn');
  const prevText = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'กำลังอัปโหลดรูป...';

  const formData = new FormData();
  formData.append('avatar', file);

  try {
    const res = await fetch(window.BELUGA_BASE + '/api/profile/avatar', {
      method: 'POST',
      body: formData,
    });
    const data = await res.json();
    if (data && data.ok) {
      const img = document.getElementById('sellerAvatarImg');
      const init = document.getElementById('sellerAvatarInit');
      if (img) {
        img.src = data.avatar_url + '?t=' + Date.now();
        img.style.display = 'block';
      }
      if (init) init.style.display = 'none';
      if (window.BelugaToast) {
        window.BelugaToast.success('เปลี่ยนรูปโปรไฟล์เรียบร้อยแล้ว และอัปเดตบนหน้าการ์ดทันที!');
      }
    } else {
      throw new Error(data.error || 'อัปโหลดรูปโปรไฟล์ไม่สำเร็จ');
    }
  } catch (err) {
    if (window.BelugaToast) {
      window.BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการอัปโหลดรูปโปรไฟล์');
    }
  } finally {
    btn.disabled = false;
    btn.textContent = prevText;
    input.value = '';
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
