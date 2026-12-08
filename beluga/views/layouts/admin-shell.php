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
<?= include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div class="topbar" style="background:rgba(12,27,48,0.98);backdrop-filter:blur(20px);color:#fff;border-bottom:1px solid rgba(255,255,255,0.1);">
  <button class="drawer-toggle" data-drawer-toggle aria-label="เมนู" style="color:#fff;">☰</button>
  <div class="brand">
    <a href="<?= BASE_URL ?>/admin" style="color:#fff;text-decoration:none;font-weight:800;font-size:18px;">
      Beluga<span>.com</span>
    </a>
    <span class="badge info" style="margin-left:8px;font-size:11px;background:rgba(0,113,227,0.3);color:#82b4ff;border:1px solid rgba(130,180,255,0.3);">
      👑 SUPER ADMIN
    </span>
  </div>

  <div class="row spread" style="flex:1;">
    <div></div>
    <div class="row" style="gap:10px;align-items:center;">
      <!-- Super Quick Actions -->
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-sm btn-seller" style="padding:6px 14px;font-weight:700;box-shadow:0 3px 10px rgba(255,107,0,0.3);">
        <span>＋</span> ลงขายสินค้าทันที
      </a>
      
      <button type="button" class="kingdom-cart-btn" onclick="BelugaCart.openCartPopup()" aria-label="ตะกร้าสินค้า" title="ตะกร้าสินค้า" style="width:36px;height:36px;background:rgba(255,255,255,0.1);border-color:rgba(255,255,255,0.2);color:#fff;">
        🛒
        <span class="cart-count-badge" data-cart-count style="display:none;">0</span>
      </button>

      <a href="<?= BASE_URL ?>/" class="btn btn-sm btn-ghost" style="color:#e2e8f0;border:1px solid rgba(255,255,255,0.2);padding:6px 12px;" target="_blank">
        🌐 ดูหน้าเว็บหลัก
      </a>

      <div style="border-left:1px solid rgba(255,255,255,0.15);height:24px;margin:0 2px;"></div>

      <span class="muted" style="color:#cbd5e1;font-size:13px;font-weight:600;">
        <?= Security::e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>
      </span>
      <button class="btn btn-sm btn-ghost" style="color:#f87171;padding:6px 10px;" onclick="BelugaAPI.post('/auth/logout').then(()=>location='<?= BASE_URL ?>/login')">ออกจากระบบ</button>
    </div>
  </div>
</div>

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
