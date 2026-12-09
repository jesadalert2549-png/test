<?php
/**
 * Admin shell: Modern Apple-style Minimal Drawer + Topbar with Quick Super Admin Actions
 * Expects: $title, $active (route key), $contentHtml (rendered body include sets this or $viewFile).
 */
use Beluga\Core\{Auth, RBAC, Security, Database};
$user = Auth::user();

$navItems = [
  ['section' => '👑 บริหารระบบหลัก', 'items' => [
    ['url' => '/admin', 'label' => 'แดชบอร์ดภาพรวม', 'icon' => '⌂', 'perm' => 'admin.access'],
    ['url' => '/admin/orders', 'label' => 'คำสั่งซื้อ & คอมมิชชั่น', 'icon' => '📦', 'perm' => 'payments.view'],
    ['url' => '/admin/finance', 'label' => 'การเงิน & กระแสเงินสด', 'icon' => '💳', 'perm' => 'payments.view'],
    ['url' => '/admin/payments', 'label' => 'ศูนย์อนุมัติชำระเงิน', 'icon' => '฿', 'perm' => 'payments.view'],
    ['url' => '/admin/issues', 'label' => 'ศูนย์รับแจ้งปัญหา & การเงิน', 'icon' => '🚨', 'perm' => 'issues.view'],
    ['url' => '/admin/inbox', 'label' => 'กล่องข้อความรวม', 'icon' => '✉', 'perm' => 'inbox.view'],
  ]],
  ['section' => '🏪 สินค้า & ประกาศ', 'items' => [
    ['url' => '/admin/listings', 'label' => 'ตรวจสอบประกาศสินค้า', 'icon' => '◎', 'perm' => 'listings.view'],
    ['url' => '/admin/categories', 'label' => 'หมวดหมู่ & สเปกสินค้า', 'icon' => '⌕', 'perm' => 'categories.attributes'],
    ['url' => '/admin/packages', 'label' => 'แพ็กเกจสมาชิก', 'icon' => '▣', 'perm' => 'packages.view'],
    ['url' => '/admin/boosts', 'label' => 'สถานะ Boost สินค้า', 'icon' => '↟', 'perm' => 'listings.view'],
  ]],
  ['section' => '👥 สมาชิก & ทีมงาน', 'items' => [
    ['url' => '/admin/verifications', 'label' => 'ยืนยันตัวตน & สมุดบัญชี', 'icon' => '✓', 'perm' => 'verifications.review'],
    ['url' => '/admin/users', 'label' => 'จัดการสมาชิกทั้งหมด', 'icon' => '◉', 'perm' => 'users.view'],
    ['url' => '/admin/staff', 'label' => 'ทีมงาน & แอดมินประจำหมวด', 'icon' => '✦', 'perm' => 'staff.view'],
  ]],
  ['section' => '⚙️ เว็บไซต์ & ระบบ', 'items' => [
    ['url' => '/admin/settings', 'label' => 'ตั้งค่าเว็บไซต์', 'icon' => '⚙', 'perm' => 'settings.view'],
    ['url' => '/admin/homepage', 'label' => 'Homepage Builder', 'icon' => '▦', 'perm' => 'homepage.view'],
    ['url' => '/admin/media', 'label' => 'มีเดีย & รูปภาพ', 'icon' => '▧', 'perm' => 'media.manage'],
    ['url' => '/admin/payment-accounts', 'label' => 'บัญชีรับเงิน & QR Code', 'icon' => '🏦', 'perm' => 'payments.configure'],
    ['url' => '/admin/audit', 'label' => 'บันทึก Audit Logs', 'icon' => '⛨', 'perm' => 'audit.view'],
    ['url' => '/admin/system', 'label' => 'สถานะความปลอดภัยระบบ', 'icon' => '⏣', 'perm' => 'system.status'],
  ]],
];
?>
<?php include BELUGA_ROOT . '/views/layouts/head.php'; ?>

<style>
/* Apple Admin Topbar Crystal-Clear High-Contrast Styling */
.apple-admin-header {
  background: #091322 !important;
  border-bottom: 1px solid rgba(255, 255, 255, 0.16) !important;
  height: 64px !important;
  min-height: 64px !important;
  display: flex !important;
  align-items: center !important;
  padding: 0 18px !important;
  position: sticky !important;
  top: 0 !important;
  z-index: 100 !important;
  color: #ffffff !important;
}
.apple-admin-header a,
.apple-admin-header button,
.apple-admin-header select,
.apple-admin-header span,
.apple-admin-header div {
  font-family: inherit;
}
.apple-admin-header .admin-brand-title {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-weight: 800 !important;
  font-size: 18px !important;
  letter-spacing: -0.02em !important;
}
.apple-admin-header .admin-brand-dot {
  color: #38bdf8 !important;
  -webkit-text-fill-color: #38bdf8 !important;
}
.apple-admin-header .admin-badge-super {
  display: inline-flex !important;
  align-items: center !important;
  gap: 5px !important;
  padding: 4px 12px !important;
  border-radius: 999px !important;
  background: rgba(245, 158, 11, 0.25) !important;
  border: 1.5px solid #f59e0b !important;
  color: #fef08a !important;
  -webkit-text-fill-color: #fef08a !important;
  font-size: 11px !important;
  font-weight: 800 !important;
  letter-spacing: 0.5px !important;
  box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3) !important;
}
.apple-admin-header .admin-badge-super * {
  color: #fef08a !important;
  -webkit-text-fill-color: #fef08a !important;
  font-weight: 800 !important;
}
.apple-admin-header .admin-quick-jump-box {
  display: flex !important;
  align-items: center !important;
  background: rgba(255, 255, 255, 0.15) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.3) !important;
  border-radius: 999px !important;
  padding: 3px 12px 3px 10px !important;
  box-shadow: 0 1px 4px rgba(0,0,0,0.2) !important;
}
.apple-admin-header .admin-quick-jump-select {
  background: transparent !important;
  border: none !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-size: 13px !important;
  font-weight: 800 !important;
  outline: none !important;
  cursor: pointer !important;
  padding: 2px 0 !important;
}
.apple-admin-header .admin-quick-jump-select option {
  background: #ffffff !important;
  color: #0f172a !important;
  -webkit-text-fill-color: #0f172a !important;
  font-weight: 700 !important;
  font-size: 13px !important;
  padding: 6px !important;
}
.apple-admin-header .admin-btn-sell {
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  padding: 7px 18px !important;
  border-radius: 999px !important;
  background: linear-gradient(135deg, #ff6b00 0%, #ea580c 100%) !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-size: 13px !important;
  font-weight: 800 !important;
  text-decoration: none !important;
  border: none !important;
  box-shadow: 0 3px 12px rgba(255, 107, 0, 0.45) !important;
}
.apple-admin-header .admin-btn-sell * {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-weight: 800 !important;
}
.apple-admin-header .admin-btn-cart {
  width: 38px !important;
  height: 38px !important;
  border-radius: 999px !important;
  background: rgba(255, 255, 255, 0.14) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.3) !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  cursor: pointer !important;
  font-size: 16px !important;
}
.apple-admin-header .admin-btn-site {
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  padding: 7px 16px !important;
  border-radius: 999px !important;
  background: rgba(255, 255, 255, 0.16) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.35) !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-size: 13px !important;
  font-weight: 800 !important;
  text-decoration: none !important;
}
.apple-admin-header .admin-btn-site * {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-weight: 800 !important;
}
.apple-admin-header .admin-btn-site:hover {
  background: #ffffff !important;
  border-color: #ffffff !important;
  color: #0f172a !important;
  -webkit-text-fill-color: #0f172a !important;
}
.apple-admin-header .admin-btn-site:hover * {
  color: #0f172a !important;
  -webkit-text-fill-color: #0f172a !important;
}
.apple-admin-header .admin-user-pill {
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
  padding: 4px 14px 4px 6px !important;
  border-radius: 999px !important;
  background: rgba(255, 255, 255, 0.12) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.28) !important;
  color: #ffffff !important;
}
.apple-admin-header .admin-user-name {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-size: 13px !important;
  font-weight: 800 !important;
}
.apple-admin-header .admin-btn-logout {
  display: inline-flex !important;
  align-items: center !important;
  gap: 4px !important;
  padding: 6px 14px !important;
  border-radius: 999px !important;
  background: rgba(239, 68, 68, 0.25) !important;
  border: 1.5px solid #ef4444 !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-size: 12px !important;
  font-weight: 800 !important;
  cursor: pointer !important;
}
.apple-admin-header .admin-btn-logout * {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
  font-weight: 800 !important;
}
.apple-admin-header .admin-btn-logout:hover {
  background: #ef4444 !important;
  border-color: #ef4444 !important;
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
}
.apple-admin-header .admin-btn-logout:hover * {
  color: #ffffff !important;
  -webkit-text-fill-color: #ffffff !important;
}

/* Sidebar High Contrast */
#adminDrawer {
  background: #ffffff !important;
  border-right: 1px solid #e2e8f0 !important;
}
#adminDrawer .nav-group-title {
  color: #475569 !important;
  font-size: 11px !important;
  font-weight: 800 !important;
  text-transform: uppercase !important;
  letter-spacing: 0.5px !important;
}
#adminDrawer .nav-item {
  color: #0f172a !important;
  font-size: 13px !important;
  font-weight: 700 !important;
  border-radius: 10px !important;
  transition: all 0.15s ease !important;
}
#adminDrawer .nav-item:hover {
  background: #f1f5f9 !important;
  color: #0071e3 !important;
}
#adminDrawer .nav-item.active {
  background: rgba(0, 113, 227, 0.1) !important;
  color: #0071e3 !important;
  font-weight: 800 !important;
}
</style>

<header class="topbar apple-admin-header">
  
  <!-- Left Side: Drawer Toggle + Brand + Super Admin Badge + Quick Jump -->
  <div style="display:flex;align-items:center;gap:12px;">
    <button class="drawer-toggle" data-drawer-toggle aria-label="เปิดเมนูด้านข้าง" style="width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:rgba(255,255,255,0.1);border:1.5px solid rgba(255,255,255,0.2);color:#fff;cursor:pointer;">
      <svg style="width:20px;height:20px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <div style="display:flex;align-items:center;gap:10px;">
      <a href="<?= BASE_URL ?>/admin" style="display:flex;align-items:center;gap:8px;text-decoration:none;">
        <span style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#0071e3,#38bdf8);display:grid;place-items:center;color:#fff;box-shadow:0 2px 8px rgba(0,113,227,0.35);">
          <svg viewBox="0 0 48 48" style="width:19px;height:19px;"><path d="M6 29c7 7 16 10 25 5 4-2 7-6 9-11-4 2-8 3-12 2 2-6 0-12-4-16 0 7-4 12-10 14-6 2-10 4-8 6z" fill="currentColor"/><circle cx="31" cy="24" r="1.5" fill="#fff"/></svg>
        </span>
        <span class="admin-brand-title">Beluga<span class="admin-brand-dot">.com</span></span>
      </a>

      <div class="admin-badge-super">
        <span>👑</span>
        <span>SUPER ADMIN</span>
      </div>
    </div>

    <!-- Apple-Style Quick Jump Pill Dropdown -->
    <div style="display:flex;align-items:center;margin-left:8px;">
      <div class="admin-quick-jump-box">
        <span style="font-size:12px;margin-right:6px;color:#fbbf24;">⚡</span>
        <select onchange="if(this.value) location.href=this.value;" class="admin-quick-jump-select">
          <option value="">ทางลัดด่วน (Quick Jump)...</option>
          <option value="<?= BASE_URL ?>/admin">⌂ แดชบอร์ดศูนย์ควบคุมหลัก</option>
          <option value="<?= BASE_URL ?>/admin/orders">📦 คำสั่งซื้อ &amp; อนุมัติคอมมิชชั่น</option>
          <option value="<?= BASE_URL ?>/admin/finance">💳 การเงิน &amp; กระแสเงินสด</option>
          <option value="<?= BASE_URL ?>/admin/payments">฿ ศูนย์อนุมัติชำระเงิน &amp; ตรวจสลิป</option>
          <option value="<?= BASE_URL ?>/admin/issues">🚨 ศูนย์รับแจ้งปัญหา &amp; ข้อพิพาท</option>
          <option value="<?= BASE_URL ?>/admin/inbox">✉ กล่องข้อความรวม</option>
          <option value="<?= BASE_URL ?>/admin/listings">◎ ตรวจสอบประกาศสินค้า</option>
          <option value="<?= BASE_URL ?>/admin/categories">🏷️ หมวดหมู่ &amp; สเปกสินค้า</option>
          <option value="<?= BASE_URL ?>/admin/packages">▣ แพ็กเกจร้านค้า Pro Seller</option>
          <option value="<?= BASE_URL ?>/admin/boosts">↟ สถานะ Boost สินค้า</option>
          <option value="<?= BASE_URL ?>/admin/verifications">✓ ตรวจสมุดบัญชี &amp; ยืนยันตัวตน</option>
          <option value="<?= BASE_URL ?>/admin/users">👥 จัดการสมาชิกทั้งหมด</option>
          <option value="<?= BASE_URL ?>/admin/staff">✦ ทีมงาน &amp; สิทธิ์ Admin</option>
          <option value="<?= BASE_URL ?>/admin/settings">⚙️ ตั้งค่าเว็บไซต์ &amp; แพลตฟอร์ม</option>
          <option value="<?= BASE_URL ?>/admin/homepage">▦ Homepage Builder</option>
          <option value="<?= BASE_URL ?>/admin/payment-accounts">🏦 บัญชีรับเงิน &amp; PromptPay QR</option>
          <option value="<?= BASE_URL ?>/admin/audit">⛨ บันทึกความปลอดภัย Audit Logs</option>
          <option value="<?= BASE_URL ?>/admin/system">⏣ สถานะระบบ &amp; เซิร์ฟเวอร์</option>
          <option value="<?= BASE_URL ?>/orders">🛒 คำสั่งซื้อที่ฉันซื้อไว้</option>
          <option value="<?= BASE_URL ?>/">🌐 หน้าแรกเว็บไซต์</option>
        </select>
      </div>
    </div>
  </div>

  <!-- Right Side: Action Pills + Cart + Marketplace + User + Logout -->
  <div style="display:flex;align-items:center;gap:10px;margin-left:auto;">
    <!-- + ลงขายสินค้าทันที -->
    <a href="<?= BASE_URL ?>/dashboard/new-listing" class="admin-btn-sell">
      <span style="font-size:15px;line-height:1;">＋</span>
      <span>ลงขายสินค้าทันที</span>
    </a>

    <!-- Cart Button -->
    <button type="button" class="kingdom-cart-btn admin-btn-cart" onclick="BelugaCart.openCartPopup()" aria-label="ตะกร้าสินค้า" title="ตะกร้าสินค้า">
      🛒
      <span class="cart-count-badge" data-cart-count style="display:none;">0</span>
    </button>

    <!-- ดูหน้าเว็บหลัก (Apple Frosted Pill with crisp white label) -->
    <a href="<?= BASE_URL ?>/" class="admin-btn-site">
      <span style="font-size:14px;">🌐</span>
      <span>ดูหน้าเว็บหลัก</span>
    </a>

    <div style="height:22px;width:1.5px;background:rgba(255,255,255,0.2);margin:0 2px;"></div>

    <!-- User Profile Capsule -->
    <div class="admin-user-pill">
      <div style="width:26px;height:26px;border-radius:50%;background:linear-gradient(135deg,#0071e3,#42a5f5);color:#fff;display:grid;place-items:center;font-size:12px;font-weight:800;">
        <?= Security::e(mb_substr($user['first_name'] ?? 'A', 0, 1)) ?>
      </div>
      <span class="admin-user-name">
        <?= Security::e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>
      </span>
    </div>

    <!-- Logout Button (Apple Red Tinted Pill) -->
    <button type="button" onclick="BelugaAPI.post('/auth/logout').then(()=>location='<?= BASE_URL ?>/login')" class="admin-btn-logout">
      <span>ออกจากระบบ</span>
    </button>
  </div>
</header>

<div class="shell">
  <aside class="drawer" id="adminDrawer" style="background:#ffffff;border-right:1px solid var(--c-line);">
    <?php foreach ($navItems as $group): ?>
      <?php $visible = array_values(array_filter($group['items'], fn($i) => RBAC::can($i['perm']))); ?>
      <?php if ($visible): ?>
        <div class="nav-group-title" style="font-size:11px;font-weight:800;letter-spacing:0.5px;color:#64748b;margin-top:16px;"><?= Security::e($group['section']) ?></div>
        <?php foreach ($visible as $i): ?>
          <a class="nav-item <?= ($active ?? '') === $i['url'] ? 'active' : '' ?>"
             href="<?= BASE_URL . Security::e($i['url']) ?>"
             data-tip="<?= Security::e($i['label']) ?>"
             style="border-radius:10px;padding:8px 12px;margin-bottom:2px;font-size:14px;font-weight:600;">
            <span style="font-size:16px;"><?= $i['icon'] ?></span><span class="nav-label"><?= Security::e($i['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>
  </aside>
  <div class="drawer-backdrop"></div>
  <main class="content">
