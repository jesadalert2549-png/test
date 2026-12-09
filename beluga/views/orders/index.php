<?php
declare(strict_types=1);
use Beluga\Core\{Auth, Database, Security, RBAC};

RBAC::guardUser();
$uid = Auth::id();
$db = Database::i();

$tab = trim((string)($_GET['tab'] ?? 'all'));
if (!in_array($tab, ['all', 'pending', 'shipping', 'completed'], true)) {
  $tab = 'all';
}

$whereClause = "WHERE o.buyer_id = ?";
$params = [$uid];

if ($tab === 'pending') {
  $whereClause .= " AND o.fulfillment_status = 'pending'";
} elseif ($tab === 'shipping') {
  $whereClause .= " AND o.fulfillment_status IN ('shipping', 'delivered')";
} elseif ($tab === 'completed') {
  $whereClause .= " AND o.fulfillment_status = 'completed'";
}

// KPI Counts
$countAll = (int)$db->val("SELECT COUNT(*) FROM orders WHERE buyer_id=?", [$uid]);
$countPending = (int)$db->val("SELECT COUNT(*) FROM orders WHERE buyer_id=? AND fulfillment_status='pending'", [$uid]);
$countShipping = (int)$db->val("SELECT COUNT(*) FROM orders WHERE buyer_id=? AND fulfillment_status IN ('shipping', 'delivered')", [$uid]);
$countCompleted = (int)$db->val("SELECT COUNT(*) FROM orders WHERE buyer_id=? AND fulfillment_status='completed'", [$uid]);

$orders = $db->all(
  "SELECT o.*, 
          l.id AS listing_real_id, l.title AS listing_title, l.price AS listing_price,
          c.name_th AS category_name,
          us.first_name AS seller_fname, us.last_name AS seller_lname,
          li.thumb_url, li.file_path
   FROM orders o
   JOIN listings l ON l.id = o.listing_id
   LEFT JOIN categories c ON c.id = l.category_id
   JOIN users us ON us.id = o.seller_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   {$whereClause}
   ORDER BY o.created_at DESC LIMIT 50",
  $params
);

$title = 'คำสั่งซื้อของฉัน — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
include BELUGA_ROOT . '/views/layouts/marketplace-nav.php';
?>

<main class="marketplace-main" style="max-width:1040px;margin:0 auto;padding:var(--sp-6) var(--sp-4);">
  
  <div class="row spread mb-4" style="align-items:flex-end;flex-wrap:wrap;gap:12px;">
    <div>
      <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;color:#0f172a;">
        📦 คำสั่งซื้อของฉัน (My Orders)
      </h1>
      <p class="muted" style="margin:4px 0 0;font-size:var(--fs-sm);">
        ติดตามสถานะพัสดุ ตรวจสอบรายการสินค้าที่สั่งซื้อ และจัดการการชำระเงินทั้งหมดของคุณ
      </p>
    </div>
    <div>
      <a href="<?= BASE_URL ?>/" class="btn btn-sm btn-ghost">
        ← เลือกซื้อสินค้าเพิ่ม
      </a>
    </div>
  </div>

  <!-- 4 Summary KPI Cards -->
  <div class="bento-grid mb-5">
    <div class="bento-col-3">
      <a href="<?= BASE_URL ?>/orders?tab=all" class="card squircle glass" style="display:block;padding:var(--sp-4);text-decoration:none;color:inherit;<?= $tab === 'all' ? 'border-color:var(--c-primary);box-shadow:var(--sh-1);' : '' ?>">
        <div class="muted" style="font-size:11px;font-weight:700;">คำสั่งซื้อทั้งหมด</div>
        <div style="font-size:24px;font-weight:800;color:var(--c-primary);margin:4px 0;"><?= number_format($countAll) ?></div>
        <div class="muted" style="font-size:11px;">ประวัติทั้งหมด</div>
      </a>
    </div>

    <div class="bento-col-3">
      <a href="<?= BASE_URL ?>/orders?tab=pending" class="card squircle glass" style="display:block;padding:var(--sp-4);text-decoration:none;color:inherit;<?= $tab === 'pending' ? 'border-color:var(--c-primary);box-shadow:var(--sh-1);' : '' ?>">
        <div class="muted" style="font-size:11px;font-weight:700;">รอผู้ขายจัดส่ง</div>
        <div style="font-size:24px;font-weight:800;color:#eab308;margin:4px 0;"><?= number_format($countPending) ?></div>
        <div class="muted" style="font-size:11px;">กำลังเตรียมพัสดุ</div>
      </a>
    </div>

    <div class="bento-col-3">
      <a href="<?= BASE_URL ?>/orders?tab=shipping" class="card squircle glass" style="display:block;padding:var(--sp-4);text-decoration:none;color:inherit;<?= $tab === 'shipping' ? 'border-color:var(--c-primary);box-shadow:var(--sh-1);' : '' ?>">
        <div class="muted" style="font-size:11px;font-weight:700;">อยู่ระหว่างจัดส่ง</div>
        <div style="font-size:24px;font-weight:800;color:#0284c7;margin:4px 0;"><?= number_format($countShipping) ?></div>
        <div class="muted" style="font-size:11px;">พัสดุกำลังเดินทาง</div>
      </a>
    </div>

    <div class="bento-col-3">
      <a href="<?= BASE_URL ?>/orders?tab=completed" class="card squircle glass" style="display:block;padding:var(--sp-4);text-decoration:none;color:inherit;<?= $tab === 'completed' ? 'border-color:var(--c-primary);box-shadow:var(--sh-1);' : '' ?>">
        <div class="muted" style="font-size:11px;font-weight:700;">สำเร็จเรียบร้อย</div>
        <div style="font-size:24px;font-weight:800;color:#10b981;margin:4px 0;"><?= number_format($countCompleted) ?></div>
        <div class="muted" style="font-size:11px;">ได้รับสินค้าแล้ว</div>
      </a>
    </div>
  </div>

  <!-- Filter Pills -->
  <div style="display:flex;gap:8px;margin-bottom:20px;overflow-x:auto;">
    <a href="<?= BASE_URL ?>/orders?tab=all" class="btn btn-sm <?= $tab === 'all' ? 'btn-primary' : 'btn-ghost' ?>">
      ทั้งหมด (<?= $countAll ?>)
    </a>
    <a href="<?= BASE_URL ?>/orders?tab=pending" class="btn btn-sm <?= $tab === 'pending' ? 'btn-primary' : 'btn-ghost' ?>">
      ⏳ รอจัดส่ง (<?= $countPending ?>)
    </a>
    <a href="<?= BASE_URL ?>/orders?tab=shipping" class="btn btn-sm <?= $tab === 'shipping' ? 'btn-primary' : 'btn-ghost' ?>">
      🚚 อยู่ระหว่างจัดส่ง (<?= $countShipping ?>)
    </a>
    <a href="<?= BASE_URL ?>/orders?tab=completed" class="btn btn-sm <?= $tab === 'completed' ? 'btn-primary' : 'btn-ghost' ?>">
      ✅ สำเร็จแล้ว (<?= $countCompleted ?>)
    </a>
  </div>

  <!-- Orders List -->
  <?php if ($orders): ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <?php foreach ($orders as $o): 
        $img = !empty($o['thumb_url']) ? $o['thumb_url'] : ($o['file_path'] ?? '');
        if ($img !== '') {
          $img = BASE_URL . '/' . ltrim(str_replace(BELUGA_ROOT . '/public', '', $img), '/');
        } else {
          $img = BASE_URL . '/assets/img/placeholder.svg';
        }

        $fStatus = $o['fulfillment_status'];
        $badgeClass = 'info';
        $statusText = 'รอผู้ขายจัดส่ง';
        if ($fStatus === 'shipping') {
          $badgeClass = 'info';
          $statusText = '🚚 กำลังจัดส่ง';
        } elseif ($fStatus === 'delivered') {
          $badgeClass = 'warning';
          $statusText = '📍 พัสดุถึงแล้ว (รอตรวจรับ)';
        } elseif ($fStatus === 'completed') {
          $badgeClass = 'success';
          $statusText = '✅ ได้รับสินค้าแล้ว';
        } elseif ($fStatus === 'cancelled') {
          $badgeClass = 'danger';
          $statusText = '❌ ยกเลิกแล้ว';
        }
      ?>
        <div class="glass panel squircle" style="padding:var(--sp-5);background:var(--c-surface-solid);box-shadow:var(--sh-1);transition:transform 0.15s ease;">
          <div class="row spread mb-3" style="border-bottom:1px solid var(--c-line);padding-bottom:12px;flex-wrap:wrap;gap:8px;">
            <div class="row" style="gap:8px;align-items:center;">
              <span class="muted" style="font-size:12px;">เลขออเดอร์:</span>
              <strong style="font-size:13px;color:#0f172a;">#<?= Security::e($o['order_no']) ?></strong>
              <span class="muted" style="font-size:12px;">• <?= Security::e(substr((string)$o['created_at'], 0, 16)) ?></span>
            </div>
            <div>
              <span class="badge <?= $badgeClass ?>" style="font-size:12px;padding:4px 12px;border-radius:999px;">
                <?= $statusText ?>
              </span>
            </div>
          </div>

          <div class="row spread" style="align-items:center;flex-wrap:wrap;gap:16px;">
            <div class="row" style="gap:16px;align-items:center;flex:1;min-width:280px;">
              <img src="<?= Security::e($img) ?>" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid var(--c-line);flex-shrink:0;">
              <div>
                <span class="badge" style="font-size:10px;background:#f1f5f9;color:#64748b;margin-bottom:2px;"><?= Security::e($o['category_name'] ?: 'สินค้า') ?></span>
                <h3 style="font-size:15px;font-weight:700;margin:2px 0;color:#0f172a;line-height:1.3;">
                  <?= Security::e($o['listing_title']) ?>
                </h3>
                <div class="muted" style="font-size:12px;">
                  ผู้ขาย: <?= Security::e(trim($o['seller_fname'] . ' ' . $o['seller_lname'])) ?>
                  <?php if (!empty($o['tracking_no'])): ?>
                    <span aria-hidden="true"> · </span>ขนส่ง: <strong><?= Security::e($o['courier_name']) ?></strong> (<?= Security::e($o['tracking_no']) ?>)
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div style="text-align:right;min-width:160px;">
              <div class="price" style="font-size:18px;font-weight:800;color:var(--c-primary);margin-bottom:8px;">
                ฿<?= number_format((float)$o['total_amount'], 2) ?>
              </div>
              <div class="row" style="gap:8px;justify-content:flex-end;">
                <a href="<?= BASE_URL ?>/orders/detail?order_no=<?= urlencode($o['order_no']) ?>" class="btn btn-sm btn-primary" style="padding:8px 16px;font-weight:700;">
                  ดูรายละเอียด &amp; ติดตาม →
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="glass panel squircle" style="text-align:center;padding:48px 20px;background:var(--c-surface-solid);">
      <div style="font-size:48px;margin-bottom:12px;">🛍️</div>
      <h3 style="font-size:18px;font-weight:800;color:#0f172a;margin:0 0 6px;">ไม่พบรายการคำสั่งซื้อ</h3>
      <p class="muted" style="font-size:13px;margin:0 0 20px;">คุณยังไม่มีคำสั่งซื้อในหมวดนี้ เริ่มเลือกชมสินค้าในอาณาจักร Beluga ได้เลย</p>
      <a href="<?= BASE_URL ?>/" class="btn btn-primary" style="padding:10px 24px;font-weight:700;">
        เลือกซื้อสินค้าหน้าแรก
      </a>
    </div>
  <?php endif; ?>

</main>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
