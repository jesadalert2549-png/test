<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Security, RBAC};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$orderNo = trim((string)($_GET['order_no'] ?? ''));
$orderId = (int)($_GET['id'] ?? ($_GET['order_id'] ?? 0));

if ($orderId <= 0 && $orderNo === '') {
  header('Location: ' . BASE_URL . '/orders');
  exit;
}

$where = $orderId > 0 ? 'o.id = ?' : 'o.order_no = ?';
$param = $orderId > 0 ? $orderId : $orderNo;

$order = $db->one(
  "SELECT o.*, 
          l.id AS listing_real_id, l.title AS listing_title, l.price AS listing_price,
          c.name_th AS category_name, c.code AS category_code,
          ub.first_name AS buyer_fname, ub.last_name AS buyer_lname, ub.email AS buyer_email, ub.phone AS buyer_phone,
          us.id AS seller_user_id, us.first_name AS seller_fname, us.last_name AS seller_lname, us.email AS seller_email, us.phone AS seller_phone,
          li.thumb_url, li.file_path
   FROM orders o
   JOIN listings l ON l.id = o.listing_id
   LEFT JOIN categories c ON c.id = l.category_id
   JOIN users ub ON ub.id = o.buyer_id
   JOIN users us ON us.id = o.seller_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   WHERE {$where}",
  [$param]
);

if (!$order) {
  header('Location: ' . BASE_URL . '/orders');
  exit;
}

// Access guard: buyer, seller, or staff
$isBuyer = (int)$order['buyer_id'] === $uid;
$isSeller = (int)$order['seller_id'] === $uid;
$isStaff = Auth::isStaff();

if (!$isBuyer && !$isSeller && !$isStaff) {
  http_response_code(403);
  echo "คุณไม่มีสิทธิ์เข้าถึงคำสั่งซื้อนี้";
  exit;
}

// Trackings
$trackings = $db->all(
  "SELECT * FROM order_trackings WHERE order_id = ? ORDER BY id ASC",
  [(int)$order['id']]
);

// Payment Account snapshot / Active Account for QR
$paymentAccount = $db->one(
  "SELECT bank_name, account_name, account_number, promptpay, qr_image_path
   FROM payment_accounts
   WHERE is_active=1
   ORDER BY is_primary DESC, sort_order ASC, id ASC
   LIMIT 1"
);

// Clean image
$img = !empty($order['thumb_url']) ? $order['thumb_url'] : ($order['file_path'] ?? '');
if ($img !== '') {
  $img = BASE_URL . '/' . ltrim(str_replace(BELUGA_ROOT . '/public', '', $img), '/');
} else {
  $img = BASE_URL . '/assets/img/placeholder.svg';
}

// Step logic
$fStatus = $order['fulfillment_status'];
$pStatus = $order['payment_status'];

$steps = [
  [
    'key' => 'placed',
    'title' => 'สั่งซื้อแล้ว',
    'desc' => substr((string)$order['created_at'], 0, 16),
    'done' => true,
    'current' => ($fStatus === 'pending' && $pStatus === 'pending')
  ],
  [
    'key' => 'paid',
    'title' => 'ชำระเงินเรียบร้อย',
    'desc' => 'คุ้มครองผ่าน Beluga Escrow',
    'done' => ($pStatus === 'paid'),
    'current' => ($pStatus === 'paid' && $fStatus === 'pending')
  ],
  [
    'key' => 'shipping',
    'title' => 'กำลังจัดส่งพัสดุ',
    'desc' => $order['tracking_no'] ? ($order['courier_name'] . ' ' . $order['tracking_no']) : 'รอผู้ขายจัดส่ง',
    'done' => in_array($fStatus, ['shipping', 'delivered', 'completed'], true),
    'current' => ($fStatus === 'shipping')
  ],
  [
    'key' => 'completed',
    'title' => 'ได้รับสินค้าแล้ว',
    'desc' => ($fStatus === 'completed') ? 'สำเร็จสิ้นสุด' : 'รอผู้ซื้อตรวจรับ',
    'done' => ($fStatus === 'completed'),
    'current' => in_array($fStatus, ['delivered', 'completed'], true)
  ],
];

// Map points
$mapPoints = [];
foreach ($trackings as $t) {
  if ($t['lat'] !== null && $t['lng'] !== null) {
    $mapPoints[] = [
      'title' => $t['status_title'],
      'desc' => $t['status_desc'],
      'location' => $t['location_name'],
      'lat' => (float)$t['lat'],
      'lng' => (float)$t['lng'],
      'time' => substr((string)$t['created_at'], 11, 5)
    ];
  }
}

$title = 'คำสั่งซื้อ #' . $order['order_no'] . ' — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
include BELUGA_ROOT . '/views/layouts/marketplace-nav.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
/* Print Styles */
@media print {
  .marketplace-site-header, .beluga-mobile-dock, .order-action-bar, .order-tabs-nav, #btnReportIssue, #tab-tracking, #tab-payment, .no-print {
    display: none !important;
  }
  #tab-items {
    display: block !important;
  }
  body, main {
    background: #fff !important;
    padding: 0 !important;
    margin: 0 !important;
  }
  .glass, .card {
    box-shadow: none !important;
    border: 1px solid #ccc !important;
  }
}

.order-stepper-wrap {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  position: relative;
  margin: 20px 0 28px;
}
@media (max-width: 640px) {
  .order-stepper-wrap {
    grid-template-columns: 1fr;
    gap: 14px;
  }
}
.order-step-item {
  background: var(--c-surface-solid);
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  padding: 14px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  transition: all 0.2s ease;
}
.order-step-item.is-done {
  border-color: rgba(16, 185, 129, 0.4);
  background: rgba(16, 185, 129, 0.04);
}
.order-step-item.is-current {
  border-color: var(--c-primary);
  background: rgba(0, 113, 227, 0.06);
  box-shadow: 0 4px 14px rgba(0, 113, 227, 0.12);
}
.order-step-circle {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #e2e8f0;
  color: #64748b;
  display: grid;
  place-items: center;
  font-weight: 800;
  font-size: 14px;
  flex-shrink: 0;
}
.order-step-item.is-done .order-step-circle {
  background: #10b981;
  color: #fff;
}
.order-step-item.is-current .order-step-circle {
  background: var(--c-primary);
  color: #fff;
}
.order-tab-btn {
  padding: 12px 20px;
  font-weight: 700;
  font-size: 14px;
  border: none;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  border-bottom: 3px solid transparent;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.order-tab-btn.is-active {
  color: var(--c-primary);
  border-bottom-color: var(--c-primary);
}
.tracking-map-box {
  width: 100%;
  height: 300px;
  border-radius: var(--r-lg);
  overflow: hidden;
  border: 1px solid var(--c-line);
  margin-top: 14px;
}
.timeline-dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: var(--c-primary);
  border: 2px solid #fff;
  box-shadow: 0 0 0 2px var(--c-primary);
  margin-top: 5px;
  flex-shrink: 0;
}
</style>

<main class="marketplace-main" style="max-width:1040px;margin:0 auto;padding:var(--sp-6) var(--sp-4);">
  
  <!-- Top Breadcrumb & Actions -->
  <div class="row spread mb-4 no-print" style="flex-wrap:wrap;gap:12px;">
    <div class="row" style="gap:10px;align-items:center;">
      <a href="<?= BASE_URL ?>/orders" class="btn btn-sm btn-ghost" style="padding:6px 14px;">
        ← คำสั่งซื้อของฉัน
      </a>
      <span class="muted" style="font-size:var(--fs-sm);">/ รายละเอียดคำสั่งซื้อ</span>
    </div>
    <div class="row" style="gap:8px;">
      <button type="button" class="btn btn-sm btn-ghost" onclick="window.print()">
        🖨️ พิมพ์ใบเสร็จ
      </button>
      <a href="<?= BASE_URL ?>/dashboard/issues?order_id=<?= (int)$order['id'] ?>" class="btn btn-sm btn-ghost" style="color:var(--c-danger);">
        🚩 แจ้งปัญหา / ข้อพิพาท
      </a>
    </div>
  </div>

  <!-- Order Title Header Card -->
  <div class="glass panel squircle mb-5" style="padding:var(--sp-5);background:var(--c-surface-solid);box-shadow:var(--sh-1);">
    <div class="row spread" style="align-items:flex-start;flex-wrap:wrap;gap:16px;">
      <div>
        <div class="row" style="gap:10px;align-items:center;margin-bottom:6px;">
          <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;color:#0f172a;">
            คำสั่งซื้อ #<?= Security::e($order['order_no']) ?>
          </h1>
          <button type="button" class="btn btn-xs btn-ghost" onclick="navigator.clipboard.writeText('<?= Security::e($order['order_no']) ?>'); BelugaToast.success('คัดลอกเลขออเดอร์แล้ว');" title="คัดลอกเลขอ้างอิง">
            📋 คัดลอก
          </button>
        </div>
        <div class="muted" style="font-size:var(--fs-xs);">
          สั่งซื้อเมื่อ: <strong class="num"><?= Security::e(substr((string)$order['created_at'], 0, 16)) ?></strong>
          <span aria-hidden="true"> · </span>
          ผู้ซื้อ: <?= Security::e(trim($order['buyer_fname'] . ' ' . $order['buyer_lname'])) ?>
          <span aria-hidden="true"> · </span>
          ผู้ขาย: <?= Security::e(trim($order['seller_fname'] . ' ' . $order['seller_lname'])) ?>
        </div>
      </div>

      <div style="text-align:right;">
        <?php
        $badgeClass = 'info';
        $statusLabel = 'รอการจัดส่ง';
        if ($fStatus === 'shipping') {
          $badgeClass = 'info';
          $statusLabel = '🚚 อยู่ระหว่างจัดส่ง';
        } elseif ($fStatus === 'delivered') {
          $badgeClass = 'warning';
          $statusLabel = '📍 พัสดุถึงแล้ว (รอตรวจรับ)';
        } elseif ($fStatus === 'completed') {
          $badgeClass = 'success';
          $statusLabel = '✅ ได้รับสินค้าเรียบร้อย';
        } elseif ($fStatus === 'cancelled') {
          $badgeClass = 'danger';
          $statusLabel = '❌ ยกเลิกคำสั่งซื้อ';
        }
        ?>
        <span class="badge <?= $badgeClass ?>" style="font-size:14px;padding:6px 16px;border-radius:999px;">
          <?= $statusLabel ?>
        </span>
        <div style="margin-top:6px;font-size:var(--fs-lg);font-weight:800;color:var(--c-primary);">
          ฿<?= number_format((float)$order['total_amount'], 2) ?>
        </div>
      </div>
    </div>

    <!-- 4-Stage Visual Stepper -->
    <div class="order-stepper-wrap no-print">
      <?php foreach ($steps as $idx => $st): ?>
        <div class="order-step-item <?= $st['done'] ? 'is-done' : '' ?> <?= $st['current'] ? 'is-current' : '' ?>">
          <div class="order-step-circle">
            <?= $st['done'] ? '✓' : ($idx + 1) ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:13px;color:#0f172a;line-height:1.2;"><?= $st['title'] ?></div>
            <div class="muted" style="font-size:11px;margin-top:2px;"><?= $st['desc'] ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Divided Tabs Navigation (ไม่งง เข้าใจง่าย) -->
  <div class="order-tabs-nav no-print" style="display:flex;border-bottom:2px solid var(--c-line);margin-bottom:24px;gap:8px;overflow-x:auto;">
    <button type="button" class="order-tab-btn is-active" id="tabBtnTracking" onclick="switchOrderTab('tracking')">
      <span>🚚 ติดตามการจัดส่ง &amp; พัสดุ</span>
    </button>
    <button type="button" class="order-tab-btn" id="tabBtnItems" onclick="switchOrderTab('items')">
      <span>🛍️ รายการสินค้า &amp; ยอดเงิน</span>
    </button>
    <button type="button" class="order-tab-btn" id="tabBtnPayment" onclick="switchOrderTab('payment')">
      <span>💳 ข้อมูลชำระเงิน &amp; สลิป</span>
    </button>
  </div>

  <!-- TAB 1: ติดตามการจัดส่ง & พัสดุ -->
  <div id="tabContentTracking" class="order-tab-content">
    
    <!-- Delivery Alert if goods are delivered -->
    <?php if ($isBuyer && in_array($fStatus, ['shipping', 'delivered'], true)): ?>
      <div class="glass panel squircle mb-5" style="padding:var(--sp-5);background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.3);">
        <div class="row spread" style="flex-wrap:wrap;gap:14px;align-items:center;">
          <div>
            <h3 style="font-size:16px;font-weight:800;color:#065f46;margin:0 0 4px;">
              <?= $fStatus === 'delivered' ? '📦 พัสดุถูกนำจ่ายถึงที่อยู่แล้ว!' : '🚚 พัสดุอยู่ระหว่างการจัดส่ง' ?>
            </h3>
            <p class="muted" style="margin:0;font-size:13px;color:#047857;">
              กรุณาตรวจสอบสินค้าให้ถูกต้อง หากได้รับสินค้าและตรวจสอบเรียบร้อยแล้ว ให้กดปุ่มเพื่อปล่อยยอดเงินให้ผู้ขาย
            </p>
          </div>
          <button type="button" class="btn btn-primary" onclick="confirmOrderReceive(<?= (int)$order['id'] ?>)" style="background:#10b981;border-color:#10b981;padding:12px 24px;font-weight:800;font-size:14px;box-shadow:0 4px 14px rgba(16,185,129,0.3);">
            ✓ ฉันได้รับสินค้าแล้ว (ยืนยันรับของ)
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bento-grid">
      <!-- Shipping Courier & Recipient Details -->
      <div class="bento-col-6">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);height:100%;">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">
            📦 ข้อมูลการจัดส่ง (Shipping Information)
          </div>

          <div style="background:#f8fafc;padding:14px;border-radius:12px;border:1px solid #e2e8f0;margin-bottom:14px;">
            <div class="muted" style="font-size:12px;">บริษัทขนส่ง:</div>
            <div style="font-size:16px;font-weight:800;color:#0f172a;margin-bottom:8px;">
              <?= Security::e($order['courier_name'] ?: 'ผู้ขายกำลังเตรียมจัดส่ง') ?>
            </div>

            <div class="muted" style="font-size:12px;">หมายเลขพัสดุ (Tracking Number):</div>
            <?php if (!empty($order['tracking_no'])): ?>
              <div class="row" style="gap:8px;align-items:center;margin-top:2px;">
                <code style="font-size:16px;font-weight:800;color:var(--c-primary);background:#eff6ff;padding:4px 10px;border-radius:6px;">
                  <?= Security::e($order['tracking_no']) ?>
                </code>
                <button type="button" class="btn btn-xs btn-ghost" onclick="navigator.clipboard.writeText('<?= Security::e($order['tracking_no']) ?>'); BelugaToast.success('คัดลอกเลขพัสดุแล้ว');">
                  📋 คัดลอก
                </button>
              </div>
            <?php else: ?>
              <div class="muted" style="font-size:13px;font-style:italic;">ยังไม่มีเลขพัสดุ (ผู้ขายยังไม่ได้บันทึกการส่ง)</div>
            <?php endif; ?>
          </div>

          <div style="border-top:1px dashed var(--c-line);padding-top:12px;">
            <div style="font-weight:700;font-size:13px;color:#0f172a;margin-bottom:4px;">📍 ที่อยู่สำหรับจัดส่งสินค้า</div>
            <div style="font-size:14px;font-weight:700;color:#1e293b;"><?= Security::e($order['shipping_name'] ?: ($order['buyer_fname'] . ' ' . $order['buyer_lname'])) ?></div>
            <?php if (!empty($order['shipping_phone'])): ?>
              <div class="muted" style="font-size:12px;">โทร: <?= Security::e($order['shipping_phone']) ?></div>
            <?php endif; ?>
            <div class="muted" style="font-size:13px;margin-top:4px;line-height:1.5;">
              <?= nl2br(Security::e($order['shipping_address'])) ?>
            </div>
            <?php if (!empty($order['order_notes'])): ?>
              <div style="margin-top:8px;padding:8px;background:#f1f5f9;border-radius:8px;font-size:12px;color:#475569;">
                <strong>หมายเหตุเพิ่มเติม:</strong> <?= Security::e($order['order_notes']) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Live Tracking Timeline & Route Map -->
      <div class="bento-col-6">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">
            🗺️ เส้นทางและสถานะพัสดุแบบสด (Live Status)
          </div>

          <!-- Leaflet Map Container -->
          <div id="orderDetailPageMap" class="tracking-map-box"></div>

          <!-- Timeline items -->
          <div style="margin-top:16px;">
            <div style="font-size:13px;font-weight:700;color:#0f172a;margin-bottom:10px;">ไทม์ไลน์สถานะพัสดุ (Tracking History)</div>
            <?php if ($trackings): ?>
              <div style="display:flex;flex-direction:column;gap:14px;">
                <?php foreach (array_reverse($trackings) as $idx => $t): ?>
                  <div style="display:flex;gap:12px;align-items:flex-start;">
                    <div class="timeline-dot" style="background:<?= $idx === 0 ? '#10b981' : 'var(--c-primary)' ?>;"></div>
                    <div style="flex:1;">
                      <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong style="font-size:13px;color:#0f172a;"><?= Security::e($t['status_title']) ?></strong>
                        <span class="muted" style="font-size:11px;"><?= Security::e(substr((string)$t['created_at'], 5, 11)) ?></span>
                      </div>
                      <?php if (!empty($t['status_desc'])): ?>
                        <div class="muted" style="font-size:12px;margin-top:2px;"><?= Security::e($t['status_desc']) ?></div>
                      <?php endif; ?>
                      <?php if (!empty($t['location_name'])): ?>
                        <div style="font-size:11px;color:var(--c-primary);margin-top:2px;">📌 <?= Security::e($t['location_name']) ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="muted" style="font-size:13px;text-align:center;padding:16px;">ยังไม่มีข้อมูลไทม์ไลน์เพิ่มเติม</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: รายการสินค้า & ผู้ขาย & ใบเสร็จ -->
  <div id="tabContentItems" class="order-tab-content" style="display:none;">
    <div class="bento-grid">
      <!-- Item Details & Seller Profile -->
      <div class="bento-col-7">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">
            🛍️ สินค้าในคำสั่งซื้อ (Ordered Product)
          </div>

          <div style="display:flex;gap:16px;align-items:center;padding-bottom:16px;border-bottom:1px solid var(--c-line);">
            <img src="<?= Security::e($img) ?>" alt="<?= Security::e($order['listing_title']) ?>" style="width:96px;height:96px;object-fit:cover;border-radius:12px;border:1px solid var(--c-line);">
            <div style="flex:1;">
              <span class="badge info" style="font-size:11px;margin-bottom:4px;"><?= Security::e($order['category_name'] ?: 'สินค้า') ?></span>
              <h2 style="font-size:18px;font-weight:800;margin:4px 0 6px;color:#0f172a;">
                <a href="<?= BASE_URL ?>/listing/<?= (int)$order['listing_real_id'] ?>" style="color:inherit;text-decoration:none;" target="_blank">
                  <?= Security::e($order['listing_title']) ?> ↗
                </a>
              </h2>
              <div class="price" style="font-size:18px;font-weight:800;color:var(--c-primary);">
                ฿<?= number_format((float)$order['listing_price'], 2) ?>
              </div>
            </div>
          </div>

          <!-- Seller Info & Direct Chat Button -->
          <div style="margin-top:16px;background:#f8fafc;padding:16px;border-radius:12px;border:1px solid #e2e8f0;">
            <div class="row spread" style="align-items:center;flex-wrap:wrap;gap:12px;">
              <div class="row" style="gap:12px;align-items:center;">
                <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#ff6b00,#ea580c);color:#fff;display:grid;place-items:center;font-weight:800;">
                  <?= Security::e(mb_substr($order['seller_fname'] ?: 'S', 0, 1)) ?>
                </div>
                <div>
                  <div style="font-size:11px;color:#64748b;font-weight:600;">ผู้ขายสินค้า (Seller)</div>
                  <strong style="font-size:14px;color:#0f172a;"><?= Security::e(trim($order['seller_fname'] . ' ' . $order['seller_lname'])) ?></strong>
                  <div class="muted" style="font-size:11px;"><?= Security::e($order['seller_email']) ?></div>
                </div>
              </div>

              <div class="row" style="gap:8px;">
                <a href="<?= BASE_URL ?>/chat?listing_id=<?= (int)$order['listing_real_id'] ?>&seller_id=<?= (int)$order['seller_user_id'] ?>" class="btn btn-sm btn-primary" style="padding:8px 18px;font-weight:700;">
                  💬 แชทกับผู้ขาย
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Financial Breakdown / Invoice Receipt -->
      <div class="bento-col-5">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">
            🧾 สรุปยอดเงิน (Financial Summary)
          </div>

          <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
            <div class="row spread">
              <span class="muted">ราคาสินค้า:</span>
              <strong class="num">฿<?= number_format((float)$order['total_amount'], 2) ?></strong>
            </div>
            <div class="row spread">
              <span class="muted">ค่าจัดส่งพัสดุ:</span>
              <strong class="num" style="color:var(--c-success);">฿0.00 (ฟรี)</strong>
            </div>
            <div class="row spread">
              <span class="muted">คุ้มครอง Beluga Escrow:</span>
              <strong style="color:var(--c-primary);">ฟรี</strong>
            </div>
            <div style="border-top:1px dashed var(--c-line);padding-top:10px;margin-top:4px;" class="row spread">
              <span style="font-size:15px;font-weight:800;color:#0f172a;">ยอดชำระสุทธิ:</span>
              <span class="price" style="font-size:20px;font-weight:800;color:var(--c-primary);">
                ฿<?= number_format((float)$order['total_amount'], 2) ?>
              </span>
            </div>
          </div>

          <div style="margin-top:16px;background:rgba(0,113,227,0.05);border:1px solid rgba(0,113,227,0.15);border-radius:10px;padding:12px;font-size:12px;color:#1e40af;">
            🛡️ <strong>คุ้มครองความปลอดภัย 100%:</strong> ผู้ซื้อจะได้รับสินค้าที่ถูกต้องตามประกาศก่อน ผู้ขายจึงจะได้รับเงิน
          </div>

          <div style="margin-top:16px;">
            <button type="button" class="btn btn-block btn-ghost" onclick="window.print()" style="font-size:13px;padding:10px;">
              🖨️ พิมพ์ใบเสร็จรับเงิน
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: ข้อมูลชำระเงิน & สลิป (Payment & Slip) -->
  <div id="tabContentPayment" class="order-tab-content" style="display:none;">
    <div class="bento-grid">
      <!-- QR Code & Official Beluga Account -->
      <div class="bento-col-6">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);text-align:center;">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">
            📲 บัญชีกลางรับชำระเงิน (Beluga Escrow Account)
          </div>

          <div style="background:#f8fafc;padding:16px;border-radius:16px;border:1px solid #e2e8f0;display:inline-block;margin-bottom:14px;">
            <?php 
            $promptpayNo = !empty($paymentAccount['promptpay']) ? preg_replace('/[^0-9]/', '', $paymentAccount['promptpay']) : '0959065867';
            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=PROMPTPAY:' . urlencode($promptpayNo) . '?amount=' . urlencode((string)$order['total_amount']);
            ?>
            <img src="<?= $qrApiUrl ?>" alt="QR PromptPay" style="width:200px;height:200px;display:block;margin:0 auto;border-radius:8px;">
            <div style="font-size:12px;font-weight:700;color:var(--c-primary);margin-top:8px;">PromptPay QR Code</div>
            <div class="num" style="font-size:13px;font-weight:800;color:#0f172a;margin-top:2px;"><?= Security::e($promptpayNo) ?></div>
          </div>

          <div style="text-align:left;background:#fff;border:1px solid var(--c-line);border-radius:12px;padding:14px;font-size:13px;">
            <div class="row spread mb-2">
              <span class="muted">ช่องทางที่เลือก:</span>
              <strong>พร้อมเพย์ / โอนเงินผ่านธนาคาร</strong>
            </div>
            <div class="row spread mb-2">
              <span class="muted">สถานะการชำระ:</span>
              <span class="badge <?= $order['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                <?= $order['payment_status'] === 'paid' ? '✓ ชำระแล้ว' : 'รอชำระเงิน' ?>
              </span>
            </div>
            <?php if (!empty($order['paid_at'])): ?>
              <div class="row spread">
                <span class="muted">วันที่และเวลาชำระ:</span>
                <span class="num"><?= Security::e(substr((string)$order['paid_at'], 0, 16)) ?></span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Payment Proof / Slip Upload -->
      <div class="bento-col-6">
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);background:var(--c-surface-solid);">
          <div style="font-size:11px;font-weight:800;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">
            🧾 หลักฐานการโอนเงิน (Payment Slip)
          </div>

          <?php if (!empty($order['slip_path'])): ?>
            <!-- Already has slip -->
            <div style="background:#f8fafc;padding:16px;border-radius:12px;border:1px solid #e2e8f0;margin-bottom:16px;text-align:center;">
              <div class="badge success mb-3" style="font-size:12px;padding:6px 14px;">
                ✓ แนบหลักฐานการโอนเงินแล้ว
              </div>
              <div style="margin-bottom:12px;">
                <a href="<?= BASE_URL ?>/api/orders/proof?order_id=<?= (int)$order['id'] ?>" target="_blank" class="btn btn-sm btn-ghost">
                  🔍 คลิกดูภาพสลิปขนาดเต็ม
                </a>
              </div>
              <iframe src="<?= BASE_URL ?>/api/orders/proof?order_id=<?= (int)$order['id'] ?>" style="width:100%;height:220px;border:1px solid var(--c-line);border-radius:8px;background:#fff;" title="สลิปการโอนเงิน"></iframe>
            </div>
          <?php endif; ?>

          <?php if ($isBuyer): ?>
            <!-- Slip upload form -->
            <div style="background:#fff;border:1px solid var(--c-line);border-radius:12px;padding:16px;">
              <h3 style="font-size:14px;font-weight:800;color:#0f172a;margin:0 0 4px;">
                <?= !empty($order['slip_path']) ? 'อัปเดตสลิปโอนเงินใหม่' : 'แนบสลิปโอนเงิน' ?>
              </h3>
              <p class="muted" style="font-size:12px;margin:0 0 12px;">
                แนบรูปสลิปจากแอปธนาคารของคุณเพื่อยืนยันรายการ (รองรับไฟล์ JPEG, PNG, WebP ขนาดไม่เกิน 5 MB)
              </p>

              <form id="orderSlipForm" onsubmit="uploadOrderSlip(event, <?= (int)$order['id'] ?>)">
                <div class="field mb-3">
                  <input type="file" class="input" name="slip" id="orderSlipInput" accept="image/jpeg,image/png,image/webp" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="btnUploadSlip" style="padding:10px;font-weight:700;">
                  📤 อัปโหลดสลิปยืนยัน
                </button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

</main>

<script>
// Tab Switching
function switchOrderTab(tabName) {
  const tabs = ['tracking', 'items', 'payment'];
  tabs.forEach(t => {
    const btn = document.getElementById('tabBtn' + t.charAt(0).toUpperCase() + t.slice(1));
    const content = document.getElementById('tabContent' + t.charAt(0).toUpperCase() + t.slice(1));
    if (btn) btn.classList.toggle('is-active', t === tabName);
    if (content) content.style.display = (t === tabName) ? 'block' : 'none';
  });

  if (tabName === 'tracking') {
    setTimeout(initOrderMap, 100);
  }
}

// Leaflet Map Initialization
let orderMapInstance = null;
const orderMapPoints = <?= json_encode($mapPoints, JSON_UNESCAPED_UNICODE) ?>;

function initOrderMap() {
  const mapDiv = document.getElementById('orderDetailPageMap');
  if (!mapDiv || orderMapInstance) return;

  const defaultCenter = [13.7563, 100.5018];
  const initialCenter = (orderMapPoints && orderMapPoints.length > 0)
    ? [orderMapPoints[orderMapPoints.length - 1].lat, orderMapPoints[orderMapPoints.length - 1].lng]
    : defaultCenter;

  orderMapInstance = L.map('orderDetailPageMap', {
    zoomControl: true,
    attributionControl: false
  }).setView(initialCenter, 12);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19
  }).addTo(orderMapInstance);

  if (!orderMapPoints || !orderMapPoints.length) {
    L.marker(defaultCenter).addTo(orderMapInstance)
      .bindPopup('<b>ศูนย์กลาง Beluga Platform</b><br>กำลังเตรียมข้อมูลพิกัดการจัดส่ง')
      .openPopup();
    return;
  }

  const latlngs = [];
  orderMapPoints.forEach((p, idx) => {
    const pos = [p.lat, p.lng];
    latlngs.push(pos);
    const isLast = idx === orderMapPoints.length - 1;
    const iconHtml = idx === 0 ? '🏬' : (isLast ? '📍' : '🚚');

    const customIcon = L.divIcon({
      className: 'custom-map-pin',
      html: `<div style="width:32px;height:32px;border-radius:50%;background:${isLast ? '#10b981' : '#0071e3'};color:#fff;display:grid;place-items:center;font-size:15px;box-shadow:0 3px 10px rgba(0,0,0,0.3);border:2px solid #fff;">${iconHtml}</div>`,
      iconSize: [32, 32],
      iconAnchor: [16, 32],
      popupAnchor: [0, -32]
    });

    const marker = L.marker(pos, { icon: customIcon }).addTo(orderMapInstance);
    marker.bindPopup(`<b>${p.title}</b><br>${p.location || ''}<br><span style="font-size:11px;color:#64748b;">${p.time || ''}</span>`);
    if (isLast) marker.openPopup();
  });

  if (latlngs.length > 1) {
    L.polyline(latlngs, {
      color: '#0071e3',
      weight: 4,
      opacity: 0.85,
      dashArray: '6, 8'
    }).addTo(orderMapInstance);
    orderMapInstance.fitBounds(L.latLngBounds(latlngs), { padding: [40, 40] });
  }
}

// Confirm Order Receipt
async function confirmOrderReceive(orderId) {
  if (!confirm('ยืนยันว่าคุณได้รับสินค้าและตรวจสอบสภาพเรียบร้อยแล้ว?\nระบบจะทำการปิดคำสั่งซื้อและดำเนินการโอนเงินให้ผู้ขายต่อไป')) {
    return;
  }
  try {
    const res = await BelugaAPI.post('/orders/receive', { order_id: orderId });
    if (window.BelugaToast) {
      BelugaToast.success(res.message || 'ยืนยันการรับสินค้าสำเร็จ!');
    }
    setTimeout(() => location.reload(), 800);
  } catch (err) {
    if (window.BelugaToast) {
      BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการยืนยัน');
    }
  }
}

// Upload Slip
async function uploadOrderSlip(e, orderId) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('btnUploadSlip');
  const fileInput = document.getElementById('orderSlipInput');

  if (!fileInput.files || !fileInput.files[0]) {
    alert('กรุณาเลือกไฟล์สลิป');
    return;
  }

  btn.disabled = true;
  btn.textContent = 'กำลังอัปโหลดสลิป...';

  const formData = new FormData();
  formData.append('order_id', orderId);
  formData.append('slip', fileInput.files[0]);

  try {
    const res = await BelugaAPI.upload('/orders/proof', formData);
    if (window.BelugaToast) {
      BelugaToast.success(res.message || 'บันทึกสลิปสำเร็จ!');
    }
    setTimeout(() => location.reload(), 800);
  } catch (err) {
    if (window.BelugaToast) {
      BelugaToast.error(err.message || 'อัปโหลดสลิปไม่สำเร็จ');
    }
    btn.disabled = false;
    btn.textContent = '📤 อัปโหลดสลิปยืนยัน';
  }
}

// Auto init on load
document.addEventListener('DOMContentLoaded', () => {
  initOrderMap();
});
</script>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
