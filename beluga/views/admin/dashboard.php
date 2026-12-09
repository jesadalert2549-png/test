<?php
use Beluga\Core\{Auth, Database, Security, RBAC, DatabaseMigrator};
DatabaseMigrator::ensureSchema();

$user = Auth::user();
$db = Database::i();
$uid = (int)Auth::id();

$dbMigrationNeeded = false;
$missingErrors = [];

$safeVal = function(string $sql, array $params = [], mixed $fallback = 0) use ($db, &$dbMigrationNeeded, &$missingErrors): mixed {
  try {
    return $db->val($sql, $params) ?? $fallback;
  } catch (\Throwable $e) {
    $dbMigrationNeeded = true;
    $missingErrors[] = $e->getMessage();
    return $fallback;
  }
};

$safeAll = function(string $sql, array $params = [], array $fallback = []) use ($db, &$dbMigrationNeeded, &$missingErrors): array {
  try {
    return $db->all($sql, $params);
  } catch (\Throwable $e) {
    $dbMigrationNeeded = true;
    $missingErrors[] = $e->getMessage();
    return $fallback;
  }
};

// System KPIs
$stats = [
  'commission_earned' => (float)$safeVal("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE payout_status='approved'"),
  'orders_pending_payout' => (int)$safeVal("SELECT COUNT(*) FROM orders WHERE fulfillment_status='completed' AND payout_status='pending'"),
  'listings_pending' => (int)$safeVal("SELECT COUNT(*) FROM listings WHERE status='pending'"),
  'verifications_pending' => (int)$safeVal("SELECT COUNT(*) FROM user_verifications WHERE status='pending'"),
  'issues_open' => (int)$safeVal("SELECT COUNT(*) FROM issue_reports WHERE status IN ('open', 'investigating', 'waiting_user')"),
  'payments_pending' => (int)$safeVal("SELECT COUNT(*) FROM payments WHERE status='pending_verification'"),
  'users_total' => (int)$safeVal("SELECT COUNT(*) FROM users"),
  'active_listings' => (int)$safeVal("SELECT COUNT(*) FROM listings WHERE status='active'"),
];

// Live Traffic Settings (Marketing Booster)
try {
  $trafficSettings = array_column(
    $db->all("SELECT key_name, value_text FROM settings WHERE group_name='site' AND key_name LIKE 'traffic_%'"),
    'value_text',
    'key_name'
  );
} catch (\Throwable $e) {
  $trafficSettings = [];
}
$trafficEnabled = ($trafficSettings['traffic_counter_enabled'] ?? '1') === '1';
$trafficMode = $trafficSettings['traffic_counter_mode'] ?? 'simulated';
$trafficBase = (int)($trafficSettings['traffic_base_count'] ?? 1450);
$trafficFluct = (int)($trafficSettings['traffic_fluctuation_range'] ?? 18);
$trafficMulti = (float)($trafficSettings['traffic_multiplier'] ?? 3.5);

// Admin's own listings (Seller role)
$adminListings = $safeAll(
  "SELECT l.*, c.name_th AS category_name, li.thumb_url, li.file_path
   FROM listings l
   JOIN categories c ON c.id=l.category_id
   LEFT JOIN listing_images li ON li.listing_id=l.id AND li.is_cover=1
   WHERE l.user_id = ?
   ORDER BY l.created_at DESC LIMIT 20",
  [$uid]
);

// Admin's incoming orders to ship (Seller role)
$adminSellerOrders = $safeAll(
  "SELECT o.*, l.title AS listing_title, u.first_name AS buyer_fname, u.last_name AS buyer_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.buyer_id
   WHERE o.seller_id = ?
   ORDER BY o.created_at DESC LIMIT 10",
  [$uid]
);

// Admin's own purchases (Buyer role)
$adminBuyerOrders = $safeAll(
  "SELECT o.*, l.title AS listing_title, u.first_name AS seller_fname, u.last_name AS seller_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.seller_id
   WHERE o.buyer_id = ?
   ORDER BY o.created_at DESC LIMIT 10",
  [$uid]
);

// System Urgent Action Queue (Pending orders)
$urgentOrders = $safeAll(
  "SELECT o.*, l.title AS listing_title, u.first_name AS seller_fname, u.last_name AS seller_lname
   FROM orders o
   JOIN listings l ON l.id=o.listing_id
   JOIN users u ON u.id=o.seller_id
   WHERE o.fulfillment_status='completed' AND o.payout_status='pending'
   ORDER BY o.created_at ASC LIMIT 5"
);

$active = '/admin';
$title = 'ศูนย์ควบคุมระบบหลัก (Super Admin Hub) — Beluga.com';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>

<style>
.admin-hub-card {
  background: var(--c-surface-solid);
  border: 1px solid var(--c-line);
  border-radius: var(--r-xl);
  padding: var(--sp-5);
  box-shadow: var(--sh-1);
  transition: transform 0.18s ease, box-shadow 0.18s ease;
  height: 100%;
  display: flex;
  flex-direction: column;
}
.admin-hub-card:hover {
  box-shadow: 0 8px 24px rgba(0, 113, 227, 0.08);
}
.admin-link-btn {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 14px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: var(--r-md);
  color: #0f172a;
  text-decoration: none;
  font-size: 13px;
  font-weight: 700;
  transition: all 0.15s ease;
  margin-bottom: 8px;
}
.admin-link-btn:last-child {
  margin-bottom: 0;
}
.admin-link-btn:hover {
  background: #ffffff;
  border-color: var(--c-primary);
  color: var(--c-primary);
  transform: translateX(3px);
  box-shadow: 0 2px 8px rgba(0, 113, 227, 0.08);
}
.admin-badge-count {
  font-size: 11px;
  font-weight: 800;
  padding: 2px 8px;
  border-radius: 999px;
}
.admin-search-bar {
  width: 100%;
  padding: 12px 18px 12px 42px;
  border-radius: 14px;
  border: 1px solid #cbd5e1;
  font-size: 14px;
  background: #fff url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="%2394a3b8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>') no-repeat 16px center;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.admin-search-bar:focus {
  border-color: var(--c-primary);
  box-shadow: 0 0 0 3px rgba(0, 113, 227, 0.15);
}
</style>

<!-- Top Welcome & Search Command Center -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);background:linear-gradient(135deg, rgba(255,255,255,0.98), rgba(240,246,255,0.95));border:1px solid rgba(0,113,227,0.18);">
  <div class="row spread mb-4" style="flex-wrap:wrap;gap:16px;align-items:center;">
    <div>
      <div style="display:flex;align-items:center;gap:8px;">
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;color:#090d16;">
          ศูนย์ควบคุมระบบหลัก (Master Control Hub)
        </h1>
        <span class="badge info" style="background:#0071e3;color:#fff;font-size:12px;padding:4px 12px;border-radius:999px;font-weight:700;">
          👑 Full Access
        </span>
      </div>
      <p class="muted" style="margin:4px 0 0;font-size:14px;color:#475569;">
        ยินดีต้อนรับคุณ <?= Security::e($user['first_name']) ?> — จัดการได้ครบทุกระบบในคลิกเดียว ทำงานในหน้าต่างเดิม ไม่ต้องเปิดแท็บใหม่ให้สับสน
      </p>
    </div>

    <!-- Quick Action Shortcut Buttons (No target=_blank) -->
    <div class="row" style="gap:8px;flex-wrap:wrap;">
      <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-primary" style="padding:9px 18px;font-weight:700;font-size:13px;">
        📦 อนุมัติคอมมิชชั่น <?= $stats['orders_pending_payout'] > 0 ? "({$stats['orders_pending_payout']})" : '' ?>
      </a>
      <a href="<?= BASE_URL ?>/admin/issues" class="btn btn-ghost" style="padding:9px 16px;font-weight:700;font-size:13px;border:1px solid #fca5a5;color:#dc2626;background:rgba(239,68,68,0.05);">
        🚨 เคสปัญหา <?= $stats['issues_open'] > 0 ? "({$stats['issues_open']})" : '' ?>
      </a>
      <a href="<?= BASE_URL ?>/admin/verifications" class="btn btn-ghost" style="padding:9px 16px;font-weight:700;font-size:13px;border:1px solid #cbd5e1;background:#fff;">
        ✓ ตรวจ KYC <?= $stats['verifications_pending'] > 0 ? "({$stats['verifications_pending']})" : '' ?>
      </a>
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller" style="padding:9px 18px;font-weight:700;font-size:13px;box-shadow:0 3px 10px rgba(255,107,0,0.25);">
        <span>＋</span> ลงขายสินค้าเอง
      </a>
    </div>
  </div>

  <!-- Database Migration Status Banner -->
  <?php if ($dbMigrationNeeded): ?>
    <div style="background:#fffbeb;border:1.5px solid #f59e0b;border-radius:14px;padding:16px 20px;margin-bottom:20px;color:#92400e;display:flex;align-items:flex-start;gap:12px;box-shadow:0 4px 12px rgba(245,158,11,0.1);">
      <span style="font-size:24px;line-height:1;">⚠️</span>
      <div style="flex:1;">
        <strong style="font-size:15px;display:block;margin-bottom:4px;">ฐานข้อมูลยังต้องการการอัปเดต (Missing Tables / Columns)</strong>
        <div style="font-size:13px;line-height:1.6;">
          ระบบตรวจพบว่าฐานข้อมูลบนเซิร์ฟเวอร์ยังไม่มีบางตารางหรือคอลัมน์ (เช่น <code>issue_reports</code> หรือฟิลด์ใน <code>orders</code>)<br>
          <strong>วิธีแก้ไขด่วน:</strong> เข้า <strong>phpMyAdmin</strong> ของ Hostinger &rarr; ไปที่แท็บ <strong>SQL</strong> &rarr; ก๊อปปี้คำสั่งในไฟล์ <code>beluga/database/fix_missing_production_columns.sql</code> ไปกด <strong>Go</strong> เพื่อสร้างตารางให้ครบ 100%
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Real-time Module Search Filter -->
  <div style="position:relative;margin-bottom:18px;">
    <input type="text" id="adminModuleSearch" class="admin-search-bar" placeholder="🔍 ค้นหาระบบเพื่อคลิกไปได้ทันที... เช่น สลิป, ออเดอร์, คืนเงิน, ยืนยันตัวตน, ประกาศ, สมาชิก, ตั้งค่า..." oninput="filterAdminModules(this.value)">
  </div>

  <!-- 3 Mode Segmented Switcher Tabs (In-place switching) -->
  <div style="display:flex;gap:6px;padding:4px;background:#e2e8f0;border-radius:14px;max-width:580px;">
    <button type="button" class="btn btn-sm" id="tabBtnSystem" onclick="switchAdminTab('system')" style="flex:1;border:none;background:#fff;color:#090d16;font-weight:800;box-shadow:0 2px 6px rgba(0,0,0,0.08);">
      👑 1. ศูนย์ควบคุมระบบหลัก
    </button>
    <button type="button" class="btn btn-sm" id="tabBtnSeller" onclick="switchAdminTab('seller')" style="flex:1;border:none;background:transparent;color:#64748b;font-weight:600;">
      🏪 2. สินค้าที่ฉันลงขาย (<?= count($adminListings) ?>)
    </button>
    <button type="button" class="btn btn-sm" id="tabBtnBuyer" onclick="switchAdminTab('buyer')" style="flex:1;border:none;background:transparent;color:#64748b;font-weight:600;">
      🛒 3. ออเดอร์ที่ฉันซื้อ (<?= count($adminBuyerOrders) ?>)
    </button>
  </div>
</div>

<!-- =========================================================================
     TAB 1: 👑 SYSTEM CONTROL & ALL MODULES
     ========================================================================= -->
<div id="adminTabSystem">

  <!-- Urgent Action Alerts (Actionable in 1-Click) -->
  <?php if ($stats['orders_pending_payout'] > 0 || $stats['issues_open'] > 0 || $stats['verifications_pending'] > 0 || $stats['payments_pending'] > 0): ?>
    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
      
      <?php if ($stats['orders_pending_payout'] > 0): ?>
        <div class="glass panel squircle" style="padding:12px 18px;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.3);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <div class="row" style="gap:10px;align-items:center;">
            <span style="font-size:22px;">💰</span>
            <div>
              <strong style="color:#92400e;font-size:14px;">มี <?= $stats['orders_pending_payout'] ?> ออเดอร์ที่ลูกค้ารับของแล้ว รอกดโอนเงินสุทธิให้ผู้ขาย</strong>
              <div class="muted" style="font-size:12px;color:#b45309;">ระบบจะหักคอมมิชชั่นเข้าแพลตฟอร์ม และบันทึกการจ่ายเงินทันทีเมื่อคุณกดอนุมัติ</div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-primary" style="background:#d97706;border-color:#d97706;font-weight:700;">
            อนุมัติโอนเงินผู้ขาย →
          </a>
        </div>
      <?php endif; ?>

      <?php if ($stats['issues_open'] > 0): ?>
        <div class="glass panel squircle" style="padding:12px 18px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.3);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <div class="row" style="gap:10px;align-items:center;">
            <span style="font-size:22px;">🚨</span>
            <div>
              <strong style="color:#991b1b;font-size:14px;">มี <?= $stats['issues_open'] ?> เรื่องร้องเรียน / ขอคืนเงิน กำลังรอเจ้าหน้าที่ดูแล</strong>
              <div class="muted" style="font-size:12px;color:#b91c1c;">ตรวจสอบข้อพิพาท ตอบข้อความลูกค้า หรือกดอนุมัติคืนเงินในระบบ</div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/admin/issues" class="btn btn-sm btn-ghost" style="color:#dc2626;border-color:#f87171;font-weight:700;background:#fff;">
            ตรวจสอบเคสปัญหา →
          </a>
        </div>
      <?php endif; ?>

      <?php if ($stats['verifications_pending'] > 0): ?>
        <div class="glass panel squircle" style="padding:12px 18px;background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.3);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <div class="row" style="gap:10px;align-items:center;">
            <span style="font-size:22px;">📑</span>
            <div>
              <strong style="color:#1e40af;font-size:14px;">มี <?= $stats['verifications_pending'] ?> สมาชิกส่งเอกสาร KYC &amp; สมุดบัญชีธนาคารรอตรวจ</strong>
              <div class="muted" style="font-size:12px;color:#1d4ed8;">ตรวจสอบความถูกต้องเพื่อติด Badge ยืนยันตัวตนให้ผู้ขาย</div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/admin/verifications" class="btn btn-sm btn-ghost" style="color:#2563eb;border-color:#93c5fd;font-weight:700;background:#fff;">
            ตรวจเอกสาร KYC →
          </a>
        </div>
      <?php endif; ?>

      <?php if ($stats['payments_pending'] > 0): ?>
        <div class="glass panel squircle" style="padding:12px 18px;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.3);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
          <div class="row" style="gap:10px;align-items:center;">
            <span style="font-size:22px;">฿</span>
            <div>
              <strong style="color:#065f46;font-size:14px;">มี <?= $stats['payments_pending'] ?> รายการแจ้งโอนสลิปแพ็กเกจรอการยืนยัน</strong>
              <div class="muted" style="font-size:12px;color:#047857;">ตรวจสอบสลิปและเปิดสิทธิ์การใช้งานให้ผู้ขายทันที</div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/admin/payments" class="btn btn-sm btn-ghost" style="color:#059669;border-color:#6ee7b7;font-weight:700;background:#fff;">
            ตรวจสอบสลิปแพ็กเกจ →
          </a>
        </div>
      <?php endif; ?>

    </div>
  <?php endif; ?>

  <!-- 4 Core Financial & System KPI Cards -->
  <div class="bento-grid mb-5">
    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/orders'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:12px;font-weight:700;">กำไรคอมมิชชั่นเข้าเว็บ (Earned)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-success);margin:6px 0;">
          ฿<?= number_format($stats['commission_earned'], 2) ?>
        </div>
        <span class="badge success" style="font-size:11px;">✓ รายได้แพลตฟอร์มสะสม</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/orders'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:12px;font-weight:700;">ออเดอร์รออนุมัติเงิน (Payout)</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-warning);margin:6px 0;">
          <?= number_format($stats['orders_pending_payout']) ?> <small style="font-size:13px;" class="muted">รายการ</small>
        </div>
        <span class="badge warning" style="font-size:11px;">ลูกค้ารับของแล้ว รอกดโอน</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/listings'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:12px;font-weight:700;">ประกาศสินค้าออนไลน์</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-primary);margin:6px 0;">
          <?= number_format($stats['active_listings']) ?> <small style="font-size:13px;" class="muted">ชิ้น</small>
        </div>
        <span class="badge info" style="font-size:11px;">รออนุมัติ <?= number_format($stats['listings_pending']) ?> รายการ</span>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/admin/issues'" style="cursor:pointer;padding:var(--sp-4);">
        <div class="muted" style="font-size:12px;font-weight:700;">เคสปัญหา &amp; ข้อพิพาทเงิน</div>
        <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:<?= $stats['issues_open'] > 0 ? '#dc2626' : '#64748b' ?>;margin:6px 0;">
          <?= number_format($stats['issues_open']) ?> <small style="font-size:13px;" class="muted">เคสเปิดอยู่</small>
        </div>
        <span class="badge <?= $stats['issues_open'] > 0 ? 'danger' : 'success' ?>" style="font-size:11px;">
          <?= $stats['issues_open'] > 0 ? 'ต้องแก้ไขด่วน' : '✓ ไม่มีเรื่องร้องเรียน' ?>
        </span>
      </div>
    </div>
  </div>

  <!-- =======================================================================
       LIVE TRAFFIC & MARKETING BOOSTER CONTROL HUB (Apple Glass Card)
       ======================================================================= -->
  <div class="glass panel squircle mb-5" style="padding:var(--sp-5);background:linear-gradient(135deg, rgba(255,255,255,0.98), rgba(240,253,244,0.95));border:1.5px solid rgba(16,185,129,0.3);box-shadow:0 8px 24px rgba(16,185,129,0.08);">
    <div class="row spread mb-4" style="flex-wrap:wrap;gap:12px;align-items:center;">
      <div class="row" style="gap:10px;align-items:center;">
        <span style="width:38px;height:38px;border-radius:10px;background:rgba(16,185,129,0.15);color:#059669;display:grid;place-items:center;font-size:20px;">
          🟢
        </span>
        <div>
          <h2 style="font-size:16px;font-weight:800;margin:0;color:#065f46;">
            ศูนย์ควบคุมยอดคนดูสด &amp; การตลาด (Live Traffic &amp; Social Proof)
          </h2>
          <p class="muted" style="margin:2px 0 0;font-size:12px;color:#047857;">
            เลื่อนแสดงยอดคนดูสดอัตโนมัติบนหน้าเว็บ ปรับตัวเลข Make ยอดเพื่อทำการตลาดช่วงแรก และสลับเป็น Real-Time แท้จริงได้ทันที
          </p>
        </div>
      </div>

      <div class="row" style="gap:8px;align-items:center;">
        <span class="badge" id="trafficCurrentModeBadge" style="background:#10b981;color:#fff;font-size:12px;font-weight:700;padding:4px 12px;border-radius:999px;">
          <?= $trafficMode === 'simulated' ? '🟢 โหมดการตลาด (Make ยอด)' : ($trafficMode === 'hybrid' ? '🔵 โหมดผสม (คูณยอด)' : '⚪ โหมดเรียลไทม์แท้ 100%') ?>
        </span>
      </div>
    </div>

    <!-- Mode Selector Pills -->
    <div style="background:#f1f5f9;padding:6px;border-radius:14px;display:flex;gap:6px;margin-bottom:16px;max-width:620px;flex-wrap:wrap;">
      <button type="button" class="btn btn-sm" id="btnModeSimulated" onclick="selectTrafficMode('simulated')" style="flex:1;min-width:160px;font-weight:700;border:none;<?= $trafficMode === 'simulated' ? 'background:#10b981;color:#fff;box-shadow:0 2px 6px rgba(16,185,129,0.3);' : 'background:transparent;color:#475569;' ?>">
        🟢 โหมดการตลาด (Make ยอด)
      </button>
      <button type="button" class="btn btn-sm" id="btnModeHybrid" onclick="selectTrafficMode('hybrid')" style="flex:1;min-width:160px;font-weight:700;border:none;<?= $trafficMode === 'hybrid' ? 'background:#0071e3;color:#fff;box-shadow:0 2px 6px rgba(0,113,227,0.3);' : 'background:transparent;color:#475569;' ?>">
        🔵 โหมดผสม (ยอดจริง x ตัวคูณ)
      </button>
      <button type="button" class="btn btn-sm" id="btnModeRealtime" onclick="selectTrafficMode('realtime')" style="flex:1;min-width:160px;font-weight:700;border:none;<?= $trafficMode === 'realtime' ? 'background:#334155;color:#fff;box-shadow:0 2px 6px rgba(51,65,85,0.3);' : 'background:transparent;color:#475569;' ?>">
        ⚪ เรียลไทม์แท้ 100%
      </button>
    </div>

    <!-- Control Inputs Grid -->
    <div class="bento-grid mb-4">
      <div class="bento-col-4">
        <label style="font-size:12px;font-weight:700;color:#0f172a;display:block;margin-bottom:4px;">
          👥 ยอดผู้เข้าชมฐาน (Base Live Count)
        </label>
        <input type="number" id="inputTrafficBase" class="input num" value="<?= $trafficBase ?>" min="10" max="50000" style="background:#fff;border:1px solid #cbd5e1;font-weight:700;padding:8px 12px;border-radius:10px;">
        <div class="muted" style="font-size:11px;margin-top:2px;">ยอดคนดูเริ่มต้น (ใช้ในโหมดการตลาด)</div>
      </div>

      <div class="bento-col-4">
        <label style="font-size:12px;font-weight:700;color:#0f172a;display:block;margin-bottom:4px;">
          〰️ อัตราแกว่งตัวธรรมชาติ (±คน)
        </label>
        <input type="number" id="inputTrafficFluct" class="input num" value="<?= $trafficFluct ?>" min="0" max="500" style="background:#fff;border:1px solid #cbd5e1;font-weight:700;padding:8px 12px;border-radius:10px;">
        <div class="muted" style="font-size:11px;margin-top:2px;">สุ่มขยับขึ้น/ลงอัตโนมัติให้ดูสมจริงตลอดเวลา</div>
      </div>

      <div class="bento-col-4">
        <label style="font-size:12px;font-weight:700;color:#0f172a;display:block;margin-bottom:4px;">
          ✖️ ตัวคูณยอด (Multiplier สำหรับโหมดผสม)
        </label>
        <input type="number" step="0.1" id="inputTrafficMulti" class="input num" value="<?= $trafficMulti ?>" min="1.0" max="50.0" style="background:#fff;border:1px solid #cbd5e1;font-weight:700;padding:8px 12px;border-radius:10px;">
        <div class="muted" style="font-size:11px;margin-top:2px;">ยอดจริง x ตัวคูณ เช่น 10 คน x 3.5 = 35 คน</div>
      </div>
    </div>

    <!-- Live Preview & Instant Save Bar -->
    <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div class="row" style="gap:12px;align-items:center;">
        <div style="display:flex;align-items:center;gap:6px;font-size:13px;">
          <span style="width:8px;height:8px;border-radius:50%;background:#10b981;box-shadow:0 0 8px #10b981;animation:pulse 1.6s infinite;"></span>
          <span class="muted">ตัวอย่างยอดบนหน้าเว็บขณะนี้:</span>
          <strong style="color:#059669;font-size:15px;" id="adminLivePreviewNumber">กำลังโหลด...</strong>
        </div>

        <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:#0f172a;cursor:pointer;">
          <input type="checkbox" id="chkTrafficEnabled" <?= $trafficEnabled ? 'checked' : '' ?> style="width:16px;height:16px;accent-color:#10b981;">
          เปิดแสดงแถบเลื่อนบนหน้าเว็บ
        </label>
      </div>

      <button type="button" class="btn btn-primary" id="btnSaveTrafficSettings" onclick="saveTrafficSettings()" style="background:#059669;border-color:#059669;padding:9px 24px;font-weight:800;font-size:13px;box-shadow:0 3px 10px rgba(5,150,105,0.25);">
        💾 บันทึกการตั้งค่าทันที
      </button>
    </div>
  </div>

  <!-- =======================================================================
       6 MASTER CONTROL MODULES (ALL SYSTEMS LINKED IN ONE DASHBOARD)
       ======================================================================= -->
  <div style="font-size:12px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:14px;">
    🎛️ แผงผังศูนย์ควบคุมระบบทั้งหมด (Master System Control)
  </div>

  <div class="bento-grid mb-6" id="adminModuleGrid">
    
    <!-- Module 1: คำสั่งซื้อ & การเงินแพลตฟอร์ม -->
    <div class="bento-col-4 admin-module-col" data-keywords="คำสั่งซื้อ ออเดอร์ คอมมิชชั่น โอนเงิน การเงิน สลิป promptpay บัญชี ธนาคาร orders finance payments">
      <div class="admin-hub-card">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">📦</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">คำสั่งซื้อ &amp; การเงิน</h3>
              <div class="muted" style="font-size:11px;">Orders, Payouts &amp; Finance</div>
            </div>
          </div>
          <?php if ($stats['orders_pending_payout'] > 0): ?>
            <span class="badge warning admin-badge-count"><?= $stats['orders_pending_payout'] ?> รอโอน</span>
          <?php endif; ?>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/admin/orders" class="admin-link-btn">
            <span>คำสั่งซื้อ &amp; อนุมัติคอมมิชชั่น</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/finance" class="admin-link-btn">
            <span>การเงิน &amp; กระแสเงินสดแพลตฟอร์ม</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/payments" class="admin-link-btn">
            <span>ศูนย์อนุมัติชำระเงิน &amp; ตรวจสลิป</span>
            <?php if ($stats['payments_pending'] > 0): ?>
              <span class="badge warning admin-badge-count"><?= $stats['payments_pending'] ?></span>
            <?php else: ?>
              <span class="muted">→</span>
            <?php endif; ?>
          </a>
          <a href="<?= BASE_URL ?>/admin/payment-accounts" class="admin-link-btn">
            <span>บัญชีรับเงิน &amp; ตั้งค่า PromptPay QR</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Module 2: ศูนย์รับเรื่องร้องเรียน & ข้อพิพาท -->
    <div class="bento-col-4 admin-module-col" data-keywords="ปัญหา ร้องเรียน คืนเงิน ข้อพิพาท แชท ข้อความ support issues inbox tickets">
      <div class="admin-hub-card">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">🚨</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">ข้อพิพาท &amp; ปัญหา</h3>
              <div class="muted" style="font-size:11px;">Disputes, Tickets &amp; Helpdesk</div>
            </div>
          </div>
          <?php if ($stats['issues_open'] > 0): ?>
            <span class="badge danger admin-badge-count"><?= $stats['issues_open'] ?> เคส</span>
          <?php endif; ?>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/admin/issues" class="admin-link-btn">
            <span>ตั๋วแจ้งปัญหา &amp; ข้อพิพาทคืนเงิน</span>
            <?php if ($stats['issues_open'] > 0): ?>
              <span class="badge danger admin-badge-count"><?= $stats['issues_open'] ?></span>
            <?php else: ?>
              <span class="muted">→</span>
            <?php endif; ?>
          </a>
          <a href="<?= BASE_URL ?>/admin/inbox" class="admin-link-btn">
            <span>กล่องข้อความ &amp; ระบบแชทส่วนกลาง</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/dashboard/issues" class="admin-link-btn">
            <span>ฟอร์มรับแจ้งปัญหา (มุมมองผู้ใช้)</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Module 3: สินค้า & ตลาด Marketplace -->
    <div class="bento-col-4 admin-module-col" data-keywords="สินค้า ประกาศ ร้านค้า หมวดหมู่ แพ็กเกจ boost ดันประกาศ marketplace listings categories packages">
      <div class="admin-hub-card">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">🏪</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">สินค้า &amp; ร้านค้า</h3>
              <div class="muted" style="font-size:11px;">Listings, Categories &amp; Boosts</div>
            </div>
          </div>
          <?php if ($stats['listings_pending'] > 0): ?>
            <span class="badge info admin-badge-count"><?= $stats['listings_pending'] ?> รอตรวจ</span>
          <?php endif; ?>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/admin/listings" class="admin-link-btn">
            <span>ตรวจสอบและอนุมัติประกาศสินค้า</span>
            <?php if ($stats['listings_pending'] > 0): ?>
              <span class="badge info admin-badge-count"><?= $stats['listings_pending'] ?></span>
            <?php else: ?>
              <span class="muted">→</span>
            <?php endif; ?>
          </a>
          <a href="<?= BASE_URL ?>/admin/categories" class="admin-link-btn">
            <span>หมวดหมู่ &amp; จัดการฟิลเตอร์สเปกสินค้า</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/packages" class="admin-link-btn">
            <span>แพ็กเกจร้านค้า Pro Seller &amp; ราคา</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/boosts" class="admin-link-btn">
            <span>สถานะและสถิติการ Boost สินค้า</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Module 4: สมาชิก & ทีมงานความปลอดภัย -->
    <div class="bento-col-4 admin-module-col" data-keywords="สมาชิก ผู้ใช้ บัญชี kyc สมุดบัญชี ทีมงาน แอดมิน staff users verifications">
      <div class="admin-hub-card">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">👥</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">สมาชิก &amp; ทีมงาน</h3>
              <div class="muted" style="font-size:11px;">KYC, Users &amp; Staff Roles</div>
            </div>
          </div>
          <?php if ($stats['verifications_pending'] > 0): ?>
            <span class="badge info admin-badge-count"><?= $stats['verifications_pending'] ?> รอตรวจ</span>
          <?php endif; ?>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/admin/verifications" class="admin-link-btn">
            <span>ตรวจสมุดบัญชี &amp; ยืนยันตัวตน (KYC)</span>
            <?php if ($stats['verifications_pending'] > 0): ?>
              <span class="badge info admin-badge-count"><?= $stats['verifications_pending'] ?></span>
            <?php else: ?>
              <span class="muted">→</span>
            <?php endif; ?>
          </a>
          <a href="<?= BASE_URL ?>/admin/users" class="admin-link-btn">
            <span>จัดการสมาชิกผู้ซื้อ / ผู้ขายทั้งหมด</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/staff" class="admin-link-btn">
            <span>แต่งตั้งทีมงาน &amp; สิทธิ์ Admin ประจำหมวด</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Module 5: เว็บไซต์ & ระบบ CMS -->
    <div class="bento-col-4 admin-module-col" data-keywords="ตั้งค่า เว็บไซต์ homepage หน้าแรก audit logs ความปลอดภัย server system settings media">
      <div class="admin-hub-card">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">⚙️</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">เว็บไซต์ &amp; ระบบ</h3>
              <div class="muted" style="font-size:11px;">Site Config, CMS &amp; Audit Logs</div>
            </div>
          </div>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/admin/settings" class="admin-link-btn">
            <span>ตั้งค่าเว็บไซต์ โลโก้ และข้อมูลติดต่อ</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/homepage" class="admin-link-btn">
            <span>Homepage Builder ออกแบบหน้าแรก</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/media" class="admin-link-btn">
            <span>คลังรูปภาพและมีเดีย Assets</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/audit" class="admin-link-btn">
            <span>บันทึกความปลอดภัย Audit Logs</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/admin/system" class="admin-link-btn">
            <span>สถานะเซิร์ฟเวอร์ &amp; การสำรองข้อมูล</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Module 6: พื้นที่ส่วนตัวของแอดมิน (ร้านค้า & การซื้อของ) -->
    <div class="bento-col-4 admin-module-col" data-keywords="ลงขาย ร้านค้า สินค้าฉัน คำสั่งซื้อฉัน ซื้อของ ตะกร้า seller buyer my store">
      <div class="admin-hub-card" style="background:linear-gradient(135deg, #fff, #faf5ff);border-color:rgba(168,85,247,0.25);">
        <div class="row spread mb-3" style="align-items:center;">
          <div class="row" style="gap:8px;align-items:center;">
            <span style="font-size:24px;">🛍️</span>
            <div>
              <h3 style="font-size:15px;font-weight:800;margin:0;color:#0f172a;">พื้นที่ส่วนตัวของคุณ</h3>
              <div class="muted" style="font-size:11px;">Founder Store &amp; Orders</div>
            </div>
          </div>
        </div>

        <div style="flex:1;">
          <a href="<?= BASE_URL ?>/dashboard/new-listing" class="admin-link-btn" style="background:rgba(255,107,0,0.06);border-color:rgba(255,107,0,0.3);color:#ea580c;">
            <span>＋ ลงขายสินค้าชิ้นใหม่ทันที</span>
            <span>→</span>
          </a>
          <button type="button" onclick="switchAdminTab('seller')" class="admin-link-btn" style="width:100%;text-align:left;">
            <span>สินค้าที่ฉันลงขายเอง (<?= count($adminListings) ?> รายการ)</span>
            <span class="muted">→</span>
          </button>
          <a href="<?= BASE_URL ?>/orders" class="admin-link-btn">
            <span>คำสั่งซื้อที่ฉันซื้อไว้ (<?= count($adminBuyerOrders) ?> รายการ)</span>
            <span class="muted">→</span>
          </a>
          <a href="<?= BASE_URL ?>/" class="admin-link-btn">
            <span>หน้าแรกตลาดสินค้า Marketplace</span>
            <span class="muted">→</span>
          </a>
        </div>
      </div>
    </div>

  </div>

  <!-- Urgent Action Table for Pending Payouts -->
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
                <a href="<?= BASE_URL ?>/listing/<?= (int)$al['id'] ?>" class="btn btn-xs btn-ghost">ดูหน้าเว็บ</a>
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
                <a href="<?= BASE_URL ?>/orders/detail?order_no=<?= urlencode($so['order_no']) ?>" class="btn btn-sm btn-ghost">ดูคำสั่งซื้อ &amp; จัดส่ง →</a>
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
        <p class="muted" style="font-size:13px;margin:2px 0 0;">ติดตามพัสดุและกดยืนยันรับสินค้า</p>
      </div>
      <a href="<?= BASE_URL ?>/orders" class="btn btn-primary">
        📦 ไปหน้าคำสั่งซื้อของฉันทั้งหมด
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
                <strong>#<?= Security::e($bo['order_no']) ?></strong>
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
                <a href="<?= BASE_URL ?>/orders/detail?order_no=<?= urlencode($bo['order_no']) ?>" class="btn btn-sm btn-primary">
                  ดูสถานะ &amp; รับของ →
                </a>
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
// Tab Switching
function switchAdminTab(tab) {
  ['system', 'seller', 'buyer'].forEach(t => {
    const el = document.getElementById('adminTab' + t.charAt(0).toUpperCase() + t.slice(1));
    const btn = document.getElementById('tabBtn' + t.charAt(0).toUpperCase() + t.slice(1));
    if (el) el.style.display = (t === tab) ? 'block' : 'none';
    if (btn) {
      if (t === tab) {
        btn.style.background = '#fff';
        btn.style.color = '#090d16';
        btn.style.fontWeight = '800';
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

// Live Filter Modules Search
function filterAdminModules(query) {
  const q = (query || '').toLowerCase().trim();
  const cols = document.querySelectorAll('.admin-module-col');
  cols.forEach(col => {
    const keywords = (col.getAttribute('data-keywords') || '') + ' ' + (col.textContent || '');
    if (!q || keywords.toLowerCase().includes(q)) {
      col.style.display = 'block';
    } else {
      col.style.display = 'none';
    }
  });
}

// Live Traffic Mode Selection & Marketing Booster
let currentTrafficMode = '<?= $trafficMode ?>';

function selectTrafficMode(mode) {
  currentTrafficMode = mode;
  const modes = [
    { key: 'simulated', id: 'btnModeSimulated', label: '🟢 โหมดการตลาด (Make ยอด)', bg: '#10b981' },
    { key: 'hybrid', id: 'btnModeHybrid', label: '🔵 โหมดผสม (ยอดจริง x ตัวคูณ)', bg: '#0071e3' },
    { key: 'realtime', id: 'btnModeRealtime', label: '⚪ เรียลไทม์แท้ 100%', bg: '#334155' }
  ];

  modes.forEach(m => {
    const btn = document.getElementById(m.id);
    if (btn) {
      if (m.key === mode) {
        btn.style.background = m.bg;
        btn.style.color = '#ffffff';
        btn.style.boxShadow = '0 2px 6px rgba(0,0,0,0.15)';
      } else {
        btn.style.background = 'transparent';
        btn.style.color = '#475569';
        btn.style.boxShadow = 'none';
      }
    }
  });

  const badge = document.getElementById('trafficCurrentModeBadge');
  if (badge) {
    const activeObj = modes.find(m => m.key === mode);
    badge.textContent = activeObj ? activeObj.label : mode;
    badge.style.background = activeObj ? activeObj.bg : '#10b981';
  }
}

async function saveTrafficSettings() {
  const btn = document.getElementById('btnSaveTrafficSettings');
  btn.disabled = true;
  btn.textContent = 'กำลังบันทึก...';

  const baseCount = parseInt(document.getElementById('inputTrafficBase').value) || 1450;
  const fluct = parseInt(document.getElementById('inputTrafficFluct').value) || 18;
  const multi = parseFloat(document.getElementById('inputTrafficMulti').value) || 3.5;
  const enabled = document.getElementById('chkTrafficEnabled').checked;

  try {
    const res = await BelugaAPI.post('/admin/traffic/settings', {
      mode: currentTrafficMode,
      base_count: baseCount,
      fluctuation: fluct,
      multiplier: multi,
      enabled: enabled
    });

    if (window.BelugaToast) {
      BelugaToast.success(res.message || 'บันทึกการตั้งค่ายอดสดเรียบร้อย');
    }
    updateAdminTrafficPreview();
  } catch (err) {
    if (window.BelugaToast) {
      BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
    }
  } finally {
    btn.disabled = false;
    btn.textContent = '💾 บันทึกการตั้งค่าทันที';
  }
}

async function updateAdminTrafficPreview() {
  if (document.hidden) return;
  try {
    const res = await fetch('<?= BASE_URL ?>/api/system/live-traffic');
    if (!res.ok) return;
    const data = await res.json();
    if (data && data.ok) {
      const el = document.getElementById('adminLivePreviewNumber');
      if (el) {
        el.textContent = Number(data.total_online).toLocaleString('th-TH') + ' คนสด';
      }
    }
  } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
  updateAdminTrafficPreview();
  setInterval(updateAdminTrafficPreview, 30000);
});
</script>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
