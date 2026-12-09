<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$user = Auth::user();

// Active Package Info
$pkg = $db->one(
  "SELECT up.*, p.name_th, p.max_listings, p.duration_days
   FROM user_packages up
   JOIN packages p ON p.id = up.package_id
   WHERE up.user_id = ? AND up.status = 'active' AND up.expires_at > NOW()
   ORDER BY up.expires_at DESC LIMIT 1",
  [$uid]
);

$usedQuota = $pkg ? (int)$db->val(
  "SELECT COUNT(*) FROM listings
   WHERE user_id = ? AND package_id = ? AND status IN ('pending','active')",
  [$uid, $pkg['package_id']]
) : 0;

// Upcoming Bookings (As Buyer or Seller)
$upcomingBookings = $db->all(
  "SELECT b.*, l.title, l.price, u.first_name AS seller_name
   FROM bookings b
   JOIN listings l ON l.id = b.listing_id
   JOIN users u ON u.id = b.seller_id
   WHERE b.buyer_id = ?
   ORDER BY b.scheduled_at ASC LIMIT 10",
  [$uid]
);

$myListings = $db->all(
  "SELECT id, title, price, status
   FROM listings
   WHERE user_id = ?
   ORDER BY created_at DESC LIMIT 5",
  [$uid]
);

// Chat threads
$chats = $db->all(
  "SELECT t.*, l.title, u.first_name AS partner_name
   FROM chat_threads t
   LEFT JOIN listings l ON l.id = t.listing_id
   JOIN users u ON u.id = (CASE WHEN t.buyer_id = ? THEN t.seller_id ELSE t.buyer_id END)
   WHERE t.buyer_id = ? OR t.seller_id = ?
   ORDER BY t.last_message_at DESC LIMIT 5",
  [$uid, $uid, $uid]
);

// Recent Buyer Orders
$myRecentOrders = $db->all(
  "SELECT o.*, l.title AS listing_title, li.thumb_url, li.file_path
   FROM orders o
   JOIN listings l ON l.id = o.listing_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   WHERE o.buyer_id = ?
   ORDER BY o.created_at DESC LIMIT 5",
  [$uid]
);

$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
$title = 'แดชบอร์ดผู้ใช้ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="row" style="gap:6px;">
      <a class="btn btn-sm btn-ghost active" href="<?= BASE_URL ?>/dashboard">แดชบอร์ดผู้ใช้</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/orders">📦 คำสั่งซื้อของฉัน</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/seller">แดชบอร์ดผู้ขาย &amp; ร้านค้า</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/inbox">
        กล่องข้อความ
        <span class="badge info" data-inbox-count style="display:none;background:#ff3b30;color:#fff;font-weight:700;border-radius:999px;padding:2px 7px;">0</span>
      </a>
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศขาย</a>
      <?php if (Auth::isStaff()): ?>
        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin">🛡️ Admin Center</a>
      <?php endif; ?>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/logout">ออกจากระบบ</a>
    </div>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Welcome Top Summary Banner -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-5);background:var(--c-surface-strong);">
    <div class="row spread" style="flex-wrap:wrap;gap:var(--sp-3);">
      <div class="row" style="gap:var(--sp-3);">
        <div style="width:54px;height:54px;border-radius:var(--r-full);background:var(--c-primary);color:#fff;display:grid;place-items:center;font-size:var(--fs-xl);font-weight:700;">
          <?= mb_substr($user['first_name'] ?? 'U', 0, 1) ?>
        </div>
        <div>
          <h1 style="font-size:var(--fs-xl);font-weight:800;margin:0;">
            สวัสดี, <?= Security::e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?>
          </h1>
          <div class="muted" style="font-size:var(--fs-xs);">
            <?= Security::e($user['email']) ?> • สมาชิกผู้ซื้อ/ผู้ขาย Beluga
          </div>
        </div>
      </div>

      <div class="row" style="gap:var(--sp-3);">
        <div class="glass-soft panel" style="padding:10px 16px;">
          <div class="muted" style="font-size:var(--fs-2xs)">สถานะแพ็กเกจ</div>
          <strong><?= $pkg ? Security::e($pkg['name_th']) : 'ยังไม่มีแพ็กเกจ' ?></strong>
        </div>
        <div class="glass-soft panel" style="padding:10px 16px;">
          <div class="muted" style="font-size:var(--fs-2xs)">โควตาประกาศคงเหลือ</div>
          <strong class="num"><?= $pkg ? ((int)$pkg['max_listings'] - $usedQuota) : 0 ?> รายการ</strong>
        </div>
        <a href="<?= BASE_URL ?>/packages" class="btn btn-primary" style="padding:10px 18px;">
          <?= $pkg ? 'อัปเกรดแพ็กเกจ' : 'ซื้อแพ็กเกจ' ?>
        </a>
      </div>
    </div>
  </div>

  <div class="bento-grid">
    <!-- Left Column: Upcoming Appointments & Seller Listings -->
    <div class="bento-col-8">
      <!-- 0. My Recent Orders -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-3">
          <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">📦 คำสั่งซื้อล่าสุดของคุณ</h3>
          <a href="<?= BASE_URL ?>/orders" class="muted" style="font-size:var(--fs-xs);">ดูทั้งหมด (<?= count($myRecentOrders) ?>) →</a>
        </div>

        <?php if ($myRecentOrders): ?>
          <div style="overflow-x:auto;">
            <table class="table">
              <tr>
                <th>เลขออเดอร์</th>
                <th>สินค้า</th>
                <th>ยอดชำระ</th>
                <th>สถานะจัดส่ง</th>
                <th></th>
              </tr>
              <?php foreach ($myRecentOrders as $ro): 
                $rStatus = $ro['fulfillment_status'];
                $rBadge = 'info';
                $rText = 'รอจัดส่ง';
                if ($rStatus === 'shipping') { $rBadge = 'info'; $rText = 'กำลังจัดส่ง'; }
                elseif ($rStatus === 'delivered') { $rBadge = 'warning'; $rText = 'ถึงแล้ว (รอตรวจ)'; }
                elseif ($rStatus === 'completed') { $rBadge = 'success'; $rText = 'ได้รับแล้ว'; }
              ?>
                <tr>
                  <td><strong class="num">#<?= Security::e($ro['order_no']) ?></strong></td>
                  <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= Security::e($ro['listing_title']) ?>
                  </td>
                  <td class="num" style="font-weight:700;color:var(--c-primary);">฿<?= number_format((float)$ro['total_amount'], 2) ?></td>
                  <td><span class="badge <?= $rBadge ?>"><?= $rText ?></span></td>
                  <td>
                    <a href="<?= BASE_URL ?>/orders/detail?order_no=<?= urlencode($ro['order_no']) ?>" class="btn btn-sm btn-ghost">
                      ติดตาม →
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>
        <?php else: ?>
          <div style="text-align:center;padding:var(--sp-4);">
            <p class="muted" style="font-size:var(--fs-xs);margin:0 0 8px;">ยังไม่มีคำสั่งซื้อสินค้าในขณะนี้</p>
            <a href="<?= BASE_URL ?>/" class="btn btn-sm btn-ghost">เริ่มเลือกซื้อสินค้า</a>
          </div>
        <?php endif; ?>
      </div>

      <!-- 1. Upcoming Appointments / Test Drives -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-3">
          <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">📅 นัดหมายที่กำลังจะถึง (นัดชม &amp; ทดลองขับ)</h3>
          <span class="muted" style="font-size:var(--fs-xs);"><?= count($upcomingBookings) ?> รายการ</span>
        </div>

        <?php if ($upcomingBookings): ?>
          <div style="overflow-x:auto;">
            <table class="table">
              <tr>
                <th>รายการที่นัดชม</th>
                <th>วัน-เวลานัด</th>
                <th>ผู้ขาย</th>
                <th>สถานะ</th>
              </tr>
              <?php foreach ($upcomingBookings as $b): ?>
                <tr>
                  <td><strong><?= Security::e($b['title']) ?></strong></td>
                  <td class="num muted"><?= Security::e(substr((string)$b['scheduled_at'], 0, 16)) ?></td>
                  <td><?= Security::e($b['seller_name']) ?></td>
                  <td>
                    <span class="badge <?= $b['status'] === 'confirmed' ? 'success' : ($b['status'] === 'pending' ? 'warning' : 'danger') ?>">
                      <?= Security::e($b['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>
        <?php else: ?>
          <p class="muted" style="text-align:center;padding:var(--sp-5);font-size:var(--fs-sm);margin:0;">
            ยังไม่มีนัดหมายที่กำลังจะถึง คุณสามารถนัดชมบ้าน คอนโด หรือนัดลองขับรถได้จากหน้ารายละเอียดสินค้า
          </p>
        <?php endif; ?>
      </div>

      <!-- 2. Recent Seller Listings -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-3">
          <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">ประกาศล่าสุดของคุณ</h3>
          <a href="<?= BASE_URL ?>/dashboard/seller" class="muted" style="font-size:var(--fs-xs);">จัดการประกาศ</a>
        </div>
        <?php if ($myListings): ?>
          <div style="overflow-x:auto;">
            <table class="table">
              <tr>
                <th>รายการ</th>
                <th>ราคา</th>
                <th>สถานะ</th>
                <th></th>
              </tr>
              <?php foreach ($myListings as $listing): ?>
                <tr>
                  <td><strong><?= Security::e($listing['title']) ?></strong></td>
                  <td class="price" style="font-weight:700;color:var(--c-primary);">฿<?= number_format((float)$listing['price'], 0) ?></td>
                  <td>
                    <span class="badge <?= $listing['status'] === 'active' ? 'success' : ($listing['status'] === 'pending' ? 'warning' : 'info') ?>">
                      <?= Security::e($listing['status']) ?>
                    </span>
                  </td>
                  <td>
                    <a href="<?= BASE_URL ?>/listing/<?= (int)$listing['id'] ?>" class="btn btn-sm btn-ghost">ดูประกาศ</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>
        <?php else: ?>
          <p class="muted" style="text-align:center;padding:var(--sp-5);font-size:var(--fs-sm);margin:0;">
            ยังไม่มีประกาศของคุณ เริ่มลงรายการแรกได้จากแดชบอร์ดผู้ขาย
          </p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Column: Recent Messages & Quick Actions -->
    <div class="bento-col-4">
      <!-- Quick Messages -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-3">
          <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">💬 บทสนทนาล่าสุด</h3>
          <a href="<?= BASE_URL ?>/chat" class="muted" style="font-size:var(--fs-xs);">ดูทั้งหมด</a>
        </div>
        <?php foreach ($chats as $c): ?>
          <a href="<?= BASE_URL ?>/chat?thread=<?= (int)$c['id'] ?>" class="card glass-soft mb-2" style="display:block;padding:10px;text-decoration:none;color:inherit;">
            <div class="row spread">
              <strong style="font-size:var(--fs-xs);"><?= Security::e($c['partner_name']) ?></strong>
              <span class="muted" style="font-size:var(--fs-2xs)"><?= Security::e(substr((string)$c['last_message_at'], 5, 11)) ?></span>
            </div>
            <div class="muted" style="font-size:var(--fs-xs);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              เกี่ยวกับ: <?= Security::e($c['title'] ?: 'สอบถามสินค้า') ?>
            </div>
          </a>
        <?php endforeach; if (!$chats): ?>
          <p class="muted" style="text-align:center;padding:var(--sp-4);font-size:var(--fs-xs);">ยังไม่มีแชทใหม่</p>
        <?php endif; ?>
      </div>

      <!-- Quick Actions Widget -->
      <div class="glass panel squircle" style="padding:var(--sp-5);">
        <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">ทางลัดด่วน</h3>
        <a href="<?= BASE_URL ?>/dashboard/seller" class="btn btn-seller btn-block mb-2">+ เปลี่ยนเป็นโหมดผู้ขาย</a>
        <a href="<?= BASE_URL ?>/packages" class="btn btn-ghost btn-block mb-2">ดูแพ็กเกจ &amp; สิทธิประโยชน์</a>
        <a href="<?= BASE_URL ?>/search" class="btn btn-ghost btn-block">ค้นหาสินค้าทั้งหมด</a>
      </div>
    </div>
  </div>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
