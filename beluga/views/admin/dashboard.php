<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
$user = Auth::user();
$db = Database::i();
$uid = (int)Auth::id();

// System KPIs
$stats = [
  'commission_earned' => (float)$db->val("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE payout_status='approved'"),
  'orders_pending_payout' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE fulfillment_status='completed' AND payout_status='pending'"),
  'listings_pending' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE status='pending'"),
  'verifications_pending' => (int)$db->val("SELECT COUNT(*) FROM user_verifications WHERE status='pending'"),
  'users_total' => (int)$db->val("SELECT COUNT(*) FROM users"),
  'active_listings' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE status='active'"),
];

// Admin's own listings (Seller role)
$adminListings = $db->all(
  "SELECT l.*, c.name_th AS category_name, li.thumb_url, li.file_path
   FROM listings l
   JOIN categories c ON c.id=l.category_id
   LEFT JOIN listing_images li ON li.listing_id=l.id AND li.is_cover=1
   WHERE l.user_id = ?
   ORDER BY l.created_at DESC LIMIT 20",
  [$uid]
);

// Admin's incoming orders to ship (Seller role)
$adminSellerOrders = $db->all(
  "SELECT o.*, l.title AS listing_title, u.first_name AS buyer_fname, u.last_name AS buyer_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.buyer_id
   WHERE o.seller_id = ?
   ORDER BY o.created_at DESC LIMIT 10",
  [$uid]
);

// Admin's own purchases (Buyer role)
$adminBuyerOrders = $db->all(
  "SELECT o.*, l.title AS listing_title, u.first_name AS seller_fname, u.last_name AS seller_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.seller_id
   WHERE o.buyer_id = ?
   ORDER BY o.created_at DESC LIMIT 10",
  [$uid]
);

// System Urgent Action Queue (Pending orders & KYC)
$urgentOrders = $db->all(
  "SELECT o.*, l.title AS listing_title, u.first_name AS seller_fname, u.last_name AS seller_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.seller_id
   WHERE o.fulfillment_status='completed' AND o.payout_status='pending'
   ORDER BY o.created_at ASC LIMIT 5"
);

$active = '/admin';
$title = 'Super Admin Hub — Beluga.com';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>

<!-- Top Welcome & Role Switcher Banner -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);background:linear-gradient(135deg, rgba(255,255,255,0.95), rgba(240,244,250,0.95));border:1px solid rgba(0,113,227,0.15);">
  <div class="row spread" style="flex-wrap:wrap;gap:16px;align-items:center;">
    <div>
      <div style="display:flex;align-items:center;gap:8px;">
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;color:#090d16;">
          Super Admin Hub
        </h1>
        <span class="badge info" style="background:#0071e3;color:#fff;font-size:12px;padding:3px 10px;border-radius:999px;">
          👑 Full Access
        </span>
      </div>
      <p class="muted" style="margin:4px 0 0;font-size:14px;">
        สวัสดีคุณ <?= Security::e($user['first_name']) ?> — จัดการทุกอย่างได้ในที่เดียว ทั้งบริหารระบบ ลงขายสินค้าเอง และติดตามออเดอร์ซื้อของ
      </p>
    </div>

    <!-- Quick Action Shortcut -->
    <div class="row" style="gap:10px;">
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller" style="padding:10px 22px;font-weight:700;box-shadow:0 4px 14px rgba(255,107,0,0.3);">
        <span>＋</span> ลงขายสินค้าชิ้นใหม่
      </a>
      <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-primary" style="padding:10px 20px;font-weight:700;">
        📦 อนุมัติคอมมิชชั่น
      </a>
    </div>
  </div>

  <!-- 3 Mode Segmented Switcher Tabs (Apple Style) -->
  <div style="display:flex;gap:6px;margin-top:20px;padding:4px;background:#e2e8f0;border-radius:14px;max-width:540px;">
    <button type="button" class="btn btn-sm active" id="tabBtnSystem" onclick="switchAdminTab('system')" style="flex:1;border:none;background:#fff;color:#090d16;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.08);">
      👑 1. บริหารระบบ
    </button>
    <button type="button" class="btn btn-sm" id="tabBtnSeller" onclick="switchAdminTab('seller')" style="flex:1;border:none;background:transparent;color:#64748b;font-weight:600;">
      🏪 2. ร้านค้า &amp; สินค้าของฉัน (<?= count($adminListings) ?>)
    </button>
    <button type="button" class="btn btn-sm" id="tabBtnBuyer" onclick="switchAdminTab('buyer')" style="flex:1;border:none;background:transparent;color:#64748b;font-weight:600;">
      🛒 3. ออเดอร์ซื้อของฉัน (<?= count($adminBuyerOrders) ?>)
    </button>
  </div>
</div>

<!-- =========================================================================
     TAB 1: 👑 SYSTEM CONTROL & FINANCIAL OVERVIEW
     ========================================================================= -->
<div id="adminTabSystem">
  <!-- 4 Core Financial & System KPI Cards -->
  <div class="bento-grid mb-6">
    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/orders'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:13px;font-weight:600;">กำไรคอมมิชชั่นเข้าเว็บ (Earned)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-success);margin:6px 0;">
          ฿<?= number_format($stats['commission_earned'], 2) ?>
        </div>
        <span class="badge success">✓ เงินเข้าแพลตฟอร์มแล้ว</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/orders'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:13px;font-weight:600;">ออเดอร์รออนุมัติเงิน (Payout)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-warning);margin:6px 0;">
          <?= number_format($stats['orders_pending_payout']) ?> <small style="font-size:13px;" class="muted">รายการ</small>
        </div>
        <span class="badge warning">ลูกค้ารับของแล้ว รอกดโอน</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/listings'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:13px;font-weight:600;">ประกาศสินค้าออนไลน์</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-primary);margin:6px 0;">
          <?= number_format($stats['active_listings']) ?> <small style="font-size:13px;" class="muted">ชิ้น</small>
        </div>
        <span class="badge info">รอตรวจ <?= number_format($stats['listings_pending']) ?> รายการ</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/verifications'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:13px;font-weight:600;">สมุดบัญชี &amp; ยืนยันตัวตนรอตรวจ</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:#090d16;margin:6px 0;">
          <?= number_format($stats['verifications_pending']) ?> <small style="font-size:13px;" class="muted">คน</small>
        </div>
        <span class="badge">สมาชิกทั้งหมด <?= number_format($stats['users_total']) ?></span>
      </div>
    </div>
  </div>

  <!-- Urgent Action Queue -->
  <?php if ($urgentOrders): ?>
    <div class="glass panel squircle mb-5" style="padding:var(--sp-5);border-left:4px solid var(--c-warning);">
      <div class="row spread mb-3">
        <div>
          <h2 style="font-size:var(--fs-md);font-weight:700;margin:0;">⚡ รายการรอดำเนินการด่วน: ผู้ซื้อรับของแล้ว รออนุมัติเงิน</h2>
          <p class="muted" style="font-size:13px;margin:2px 0 0;">กดอนุมัติเพื่อตัดคอมมิชชั่นเข้าเว็บ และโอนเงินสุทธิให้ผู้ขาย</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-ghost">ดูทั้งหมด →</a>
      </div>
      <div style="overflow-x:auto;">
        <table class="table" style="width:100%;">
          <tr>
            <th>คำสั่งซื้อ</th>
            <th>สินค้า</th>
            <th>ผู้ขาย</th>
            <th>ยอดรวม</th>
            <th>คอมมิชชั่น (+เข้าเว็บ)</th>
            <th>ยอดสุทธิผู้ขาย</th>
            <th style="text-align:right;">การอนุมัติ</th>
          </tr>
          <?php foreach ($urgentOrders as $uo): ?>
            <tr>
              <td><strong><?= Security::e($uo['order_no']) ?></strong></td>
              <td><?= Security::e($uo['listing_title']) ?></td>
              <td><?= Security::e($uo['seller_fname'] . ' ' . $uo['seller_lname']) ?></td>
              <td><strong>฿<?= number_format((float)$uo['total_amount'], 2) ?></strong></td>
              <td><span style="color:var(--c-success);font-weight:800;">+฿<?= number_format((float)$uo['commission_amount'], 2) ?></span></td>
              <td><span style="color:var(--c-primary);font-weight:700;">฿<?= number_format((float)$uo['seller_net_amount'], 2) ?></span></td>
              <td style="text-align:right;">
                <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-primary">💰 กดอนุมัติเงิน</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- Clean Shortcut Hub -->
  <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
    <h2 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">ศูนย์ควบคุมด่วน (Management Shortcuts)</h2>
    <div class="row" style="gap:10px;flex-wrap:wrap;">
      <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
        📦 คำสั่งซื้อ &amp; คอมมิชชั่น
      </a>
      <a href="<?= BASE_URL ?>/admin/verifications" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
        ✓ ตรวจสมุดบัญชี &amp; ยืนยันตัวตน
      </a>
      <a href="<?= BASE_URL ?>/admin/categories" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
        ⚙️ จัดการตัวกรอง &amp; สเปกสินค้า
      </a>
      <a href="<?= BASE_URL ?>/admin/staff" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
        ✦ ทีมงาน &amp; แอดมินประจำหมวด
      </a>
      <a href="<?= BASE_URL ?>/admin/settings" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
        🛠️ ตั้งค่าเว็บไซต์ &amp; แพลตฟอร์ม
      </a>
    </div>
  </div>
</div>

<!-- =========================================================================
     TAB 2: 🏪 MY STORE & SELLER MANAGER (ADMIN AS SELLER)
     ========================================================================= -->
<div id="adminTabSeller" style="display:none;">
  <div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
    <div class="row spread mb-4">
      <div>
        <h2 style="font-size:var(--fs-lg);font-weight:800;margin:0;">สินค้าที่แอดมินลงขายเอง</h2>
        <p class="muted" style="font-size:13px;margin:2px 0 0;">สิทธิ์แอดมิน: ลงขายได้ทุกหมวด ไม่อั้น ไม่ติดแพ็กเกจ และอนุมัติออนไลน์ทันที</p>
      </div>
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller" style="font-weight:700;">
        <span>＋</span> ลงขายสินค้าทันที
      </a>
    </div>

    <!-- Admin Listings Table -->
    <div style="overflow-x:auto;">
      <table class="table" style="width:100%;">
        <thead>
          <tr>
            <th>สินค้า</th>
            <th>หมวดหมู่</th>
            <th>ราคา</th>
            <th>ยอดเข้าชม</th>
            <th>สถานะ</th>
            <th style="text-align:right;">การจัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($adminListings as $al): 
            $alImg = !empty($al['thumb_url']) ? $al['thumb_url'] : ($al['file_path'] ?? '');
            if ($alImg !== '') $alImg = BASE_URL . '/' . Security::e(ltrim(str_replace(BELUGA_ROOT . '/public', '', $alImg), '/'));
          ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div style="width:44px;height:44px;border-radius:8px;overflow:hidden;background:#f1f5f9;flex-shrink:0;">
                    <?php if ($alImg): ?>
                      <img src="<?= $alImg ?>" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                      <div style="width:100%;height:100%;display:grid;place-items:center;">📦</div>
                    <?php endif; ?>
                  </div>
                  <div>
                    <strong style="font-size:14px;"><?= Security::e($al['title']) ?></strong>
                    <div class="muted" style="font-size:11px;">ลงเมื่อ <?= Security::e(substr((string)$al['created_at'], 0, 10)) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge info" style="font-size:11px;"><?= Security::e($al['category_name']) ?></span></td>
              <td><strong class="price" style="font-size:15px;color:var(--c-primary);">฿<?= number_format((float)$al['price'], 0) ?></strong></td>
              <td class="num muted"><?= number_format((int)$al['view_count']) ?> ครั้ง</td>
              <td>
                <span class="badge <?= $al['status'] === 'active' ? 'success' : ($al['status'] === 'sold' ? 'info' : 'warning') ?>">
                  <?= $al['status'] === 'active' ? '✓ ออนไลน์' : ($al['status'] === 'sold' ? 'ปิดการขาย' : 'รอตรวจ') ?>
                </span>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <a href="<?= BASE_URL ?>/listing/<?= (int)$al['id'] ?>" class="btn btn-xs btn-ghost" target="_blank">ดูหน้าเว็บ</a>
                <a href="<?= BASE_URL ?>/dashboard/new-listing?edit=<?= (int)$al['id'] ?>" class="btn btn-xs btn-primary">✏️ แก้ไข</a>
              </td>
            </tr>
          <?php endforeach; if (!$adminListings): ?>
            <tr><td colspan="6" class="muted" style="text-align:center;padding:32px;">คุณยังไม่ได้ลงขายสินค้าใดๆ คลิกปุ่ม "ลงขายสินค้าทันที" เพื่อเริ่มลงของ</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Admin Orders to Ship (if people bought from admin) -->
  <?php if ($adminSellerOrders): ?>
    <div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
      <h2 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">📦 ออเดอร์ที่ลูกค้าสั่งซื้อสินค้าของคุณ</h2>
      <div style="overflow-x:auto;">
        <table class="table" style="width:100%;">
          <tr>
            <th>เลขคำสั่งซื้อ</th>
            <th>สินค้า</th>
            <th>ผู้ซื้อ</th>
            <th>ยอดเงินสุทธิ</th>
            <th>สถานะจัดส่ง</th>
            <th style="text-align:right;">การจัดส่ง</th>
          </tr>
          <?php foreach ($adminSellerOrders as $so): ?>
            <tr>
              <td><strong><?= Security::e($so['order_no']) ?></strong></td>
              <td><?= Security::e($so['listing_title']) ?></td>
              <td><?= Security::e($so['buyer_fname'] . ' ' . $so['buyer_lname']) ?></td>
              <td><strong style="color:var(--c-primary);">฿<?= number_format((float)$so['seller_net_amount'], 2) ?></strong></td>
              <td><span class="badge info"><?= Security::e($so['fulfillment_status']) ?></span></td>
              <td style="text-align:right;">
                <button type="button" class="btn btn-sm btn-ghost" onclick="BelugaTracker.open({orderId: <?= (int)$so['id'] ?>})">🗺️ แผนที่พัสดุ</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- =========================================================================
     TAB 3: 🛒 MY PURCHASES & ORDER TRACKING (ADMIN AS BUYER)
     ========================================================================= -->
<div id="adminTabBuyer" style="display:none;">
  <div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
    <div class="row spread mb-4">
      <div>
        <h2 style="font-size:var(--fs-lg);font-weight:800;margin:0;">รายการสินค้าที่แอดมินสั่งซื้อ</h2>
        <p class="muted" style="font-size:13px;margin:2px 0 0;">ติดตามพัสดุผ่านแผนที่สด (Live Route Map) และกดยืนยันรับสินค้า</p>
      </div>
      <a href="<?= BASE_URL ?>/" class="btn btn-primary" target="_blank">
        🛍️ ไปเลือกซื้อสินค้าในตลาด
      </a>
    </div>

    <div style="overflow-x:auto;">
      <table class="table" style="width:100%;">
        <thead>
          <tr>
            <th>คำสั่งซื้อ</th>
            <th>สินค้าที่ซื้อ</th>
            <th>ผู้ขาย</th>
            <th>ยอดเงิน</th>
            <th>สถานะจัดส่ง</th>
            <th style="text-align:right;">ติดตามพัสดุ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($adminBuyerOrders as $bo): ?>
            <tr>
              <td>
                <strong><?= Security::e($bo['order_no']) ?></strong>
                <div class="muted" style="font-size:11px;"><?= Security::e(substr((string)$bo['created_at'], 5, 11)) ?></div>
              </td>
              <td><strong><?= Security::e($bo['listing_title']) ?></strong></td>
              <td><?= Security::e($bo['seller_fname'] . ' ' . $bo['seller_lname']) ?></td>
              <td><strong class="price" style="color:var(--c-primary);">฿<?= number_format((float)$bo['total_amount'], 2) ?></strong></td>
              <td>
                <span class="badge <?= $bo['fulfillment_status'] === 'completed' ? 'success' : 'info' ?>">
                  <?= $bo['fulfillment_status'] === 'completed' ? '✓ ได้รับแล้ว' : '🚚 ' . $bo['fulfillment_status'] ?>
                </span>
              </td>
              <td style="text-align:right;">
                <button type="button" class="btn btn-sm btn-primary" onclick="BelugaTracker.open({orderId: <?= (int)$bo['id'] ?>})">
                  🗺️ ดูแผนที่พัสดุ &amp; รับของ
                </button>
              </td>
            </tr>
          <?php endforeach; if (!$adminBuyerOrders): ?>
            <tr><td colspan="6" class="muted" style="text-align:center;padding:32px;">คุณยังไม่มีประวัติการสั่งซื้อสินค้า</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function switchAdminTab(tab) {
  ['system', 'seller', 'buyer'].forEach(t => {
    const el = document.getElementById('adminTab' + t.charAt(0).toUpperCase() + t.slice(1));
    const btn = document.getElementById('tabBtn' + t.charAt(0).toUpperCase() + t.slice(1));
    if (el) el.style.display = (t === tab) ? 'block' : 'none';
    if (btn) {
      if (t === tab) {
        btn.style.background = '#fff';
        btn.style.color = '#090d16';
        btn.style.fontWeight = '700';
        btn.style.boxShadow = '0 2px 6px rgba(0,0,0,0.08)';
      } else {
        btn.style.background = 'transparent';
        btn.style.color = '#64748b';
        btn.style.fontWeight = '600';
        btn.style.boxShadow = 'none';
      }
    }
  });
}
</script>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
