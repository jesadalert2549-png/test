<?php
/**
 * Admin shell: topbar + Universal Drawer (RBAC-filtered) + content.
 * Expects: $title, $active (route key), $contentHtml (rendered body include sets this or $viewFile).
 */
use Beluga\Core\{Auth, RBAC, Security, Database};
$user = Auth::user();

$navItems = [
  ['section' => 'ภาพรวม', 'items' => [
    ['url' => '/admin', 'label' => 'แดชบอร์ด', 'icon' => '⌂', 'perm' => 'admin.access'],
  ]],
  ['section' => 'เว็บไซต์', 'items' => [
    ['url' => '/admin/settings', 'label' => 'ตั้งค่าเว็บไซต์', 'icon' => '⚙', 'perm' => 'settings.view'],
    ['url' => '/admin/homepage', 'label' => 'Homepage Builder', 'icon' => '▦', 'perm' => 'homepage.view'],
    ['url' => '/admin/pages', 'label' => 'Page CMS', 'icon' => '▤', 'perm' => 'pages.view'],
    ['url' => '/admin/navigation', 'label' => 'Navigation', 'icon' => '☰', 'perm' => 'nav.view'],
    ['url' => '/admin/seo', 'label' => 'SEO & Redirects', 'icon' => '◈', 'perm' => 'seo.view'],
  ]],
  ['section' => 'ธุรกิจ', 'items' => [
    ['url' => '/admin/packages', 'label' => 'แพ็กเกจ', 'icon' => '▣', 'perm' => 'packages.view'],
    ['url' => '/admin/payments', 'label' => 'Payment Approval', 'icon' => '฿', 'perm' => 'payments.view'],
    ['url' => '/admin/finance', 'label' => 'การเงินอาณาจักร', 'icon' => '💳', 'perm' => 'payments.view'],
    ['url' => '/admin/listings', 'label' => 'ตรวจประกาศ', 'icon' => '◎', 'perm' => 'listings.view'],
  ]],
  ['section' => 'ผู้คน', 'items' => [
    ['url' => '/admin/users', 'label' => 'ผู้ใช้', 'icon' => '◉', 'perm' => 'users.view'],
    ['url' => '/admin/staff', 'label' => 'ทีมงาน & RBAC', 'icon' => '✦', 'perm' => 'staff.view'],
  ]],
  ['section' => 'ระบบ', 'items' => [
    ['url' => '/admin/audit', 'label' => 'Audit Logs', 'icon' => '⛨', 'perm' => 'audit.view'],
    ['url' => '/admin/system', 'label' => 'สถานะระบบ', 'icon' => '⏣', 'perm' => 'system.status'],
    ['url' => '/admin/universal', 'label' => 'Universal Control', 'icon' => '🌐', 'perm' => 'settings.view'],
    ['url' => '/admin/cms', 'label' => 'Admin CMS', 'icon' => '📝', 'perm' => 'settings.view'],
    ['url' => '/admin/ops', 'label' => 'Marketplace Ops', 'icon' => '📊', 'perm' => 'seo.view'],
    ['url' => '/admin/interactive', 'label' => 'Interactive Hub', 'icon' => '⚡', 'perm' => 'admin.access'],
  ]],
];
?>
<?= include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div class="topbar">
  <button class="drawer-toggle" data-drawer-toggle aria-label="เมนู">☰</button>
  <div class="brand">Beluga<span>.com</span> <small class="muted" style="font-size:var(--fs-xs)">Admin Control Center</small></div>
  <div class="row spread" style="flex:1">
    <div></div>
    <div class="row">
      <span class="badge info"><?= Security::e($user['role_name_th'] ?? '') ?></span>
      <span class="muted"><?= Security::e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></span>
      <button class="btn btn-sm btn-ghost" onclick="BelugaAPI.post('/auth/logout').then(()=>location='<?= BASE_URL ?>/login')">ออกจากระบบ</button>
    </div>
  </div>
</div>
<div class="shell">
  <aside class="drawer" id="adminDrawer">
    <?php foreach ($navItems as $group): ?>
      <?php $visible = array_values(array_filter($group['items'], fn($i) => RBAC::can($i['perm']))); ?>
      <?php if ($visible): ?>
        <div class="nav-group-title"><?= Security::e($group['section']) ?></div>
        <?php foreach ($visible as $i): ?>
          <a class="nav-item <?= ($active ?? '') === $i['url'] ? 'active' : '' ?>"
             href="<?= BASE_URL . Security::e($i['url']) ?>"
             data-tip="<?= Security::e($i['label']) ?>">
            <span><?= $i['icon'] ?></span><span class="nav-label"><?= Security::e($i['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>
  </aside>
  <div class="drawer-backdrop"></div>
  <main class="content">
