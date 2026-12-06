<?php
$marketplaceDb = \Beluga\Core\Database::i();
$marketplaceSettings = isset($settings) && is_array($settings)
  ? $settings
  : array_column($marketplaceDb->all("SELECT key_name, value_text FROM settings WHERE group_name='site'"), 'value_text', 'key_name');
$marketplaceCategories = isset($cats) && is_array($cats)
  ? $cats
  : $marketplaceDb->all("SELECT id, code, name_th, icon FROM categories WHERE is_enabled=1 ORDER BY sort_order, id");
$marketplaceLogo = isset($logoAsset)
  ? $logoAsset
  : $marketplaceDb->one("SELECT file_path FROM site_assets WHERE asset_key='site_logo' AND is_active=1");

$marketplaceSiteName = $marketplaceSettings['site_name'] ?? 'Beluga.com';
$marketplaceAnnouncementEnabled = !empty($marketplaceSettings['announcement_enabled'])
  && $marketplaceSettings['announcement_enabled'] !== '0';
$marketplaceAnnouncementText = $marketplaceSettings['announcement_text']
  ?? 'ยินดีต้อนรับสู่อาณาจักร Beluga';
$marketplaceAnnouncementLink = $marketplaceSettings['announcement_link'] ?? '/packages';
$marketplaceAnnouncementBackground = $marketplaceSettings['announcement_bg']
  ?? 'var(--c-primary)';

$marketplaceRequestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$marketplaceBasePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
if ($marketplaceBasePath !== '' && strpos($marketplaceRequestPath, $marketplaceBasePath) === 0) {
  $marketplaceRequestPath = substr($marketplaceRequestPath, strlen($marketplaceBasePath)) ?: '/';
}
$marketplaceActiveCategoryCode = (string)($cat['code']
  ?? $activeSearchCategory['code']
  ?? $l['cat_code']
  ?? '');
if ($marketplaceActiveCategoryCode === '' && strpos($marketplaceRequestPath, '/categories/') === 0) {
  $marketplaceActiveCategoryCode = rawurldecode(substr($marketplaceRequestPath, strlen('/categories/')));
}
$marketplaceSelectedCategoryId = (int)($cat['id']
  ?? $activeSearchCategory['id']
  ?? $l['category_id']
  ?? 0);
$marketplaceSearchQuery = isset($q) && is_scalar($q) ? (string)$q : '';
?>
<?php if ($marketplaceAnnouncementEnabled): ?>
  <div class="announcement-bar marketplace-announcement" style="background:<?= \Beluga\Core\Security::e($marketplaceAnnouncementBackground) ?>;color:#fff;text-align:center;padding:8px 16px;font-size:var(--fs-xs);font-weight:600;letter-spacing:.01em;box-shadow:0 1px 4px rgba(0,0,0,.06);">
    <a href="<?= BASE_URL . \Beluga\Core\Security::e($marketplaceAnnouncementLink) ?>" style="color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
      <span><?= \Beluga\Core\Security::e($marketplaceAnnouncementText) ?></span>
      <span class="marketplace-announcement-link">ดูรายละเอียด →</span>
    </a>
  </div>
<?php endif; ?>

<div class="marketplace-site-header apple-nav-wrapper">
  <header class="apple-floating-nav">
    <div class="brand" style="display:flex;align-items:center;">
      <a href="<?= BASE_URL ?>/" aria-label="<?= \Beluga\Core\Security::e($marketplaceSiteName) ?> หน้าแรก" style="display:flex;align-items:center;text-decoration:none;gap:8px;">
        <?php if ($marketplaceLogo): ?>
          <img src="<?= BASE_URL ?>/<?= \Beluga\Core\Security::e($marketplaceLogo['file_path']) ?>" alt="" style="height:36px;width:auto;object-fit:contain;">
        <?php else: ?>
          <span class="kingdom-whale" aria-hidden="true" style="width:34px;height:34px;display:grid;place-items:center;background:linear-gradient(135deg,#0071e3,#42a5f5);border-radius:10px;color:#fff;box-shadow:0 2px 8px rgba(0,113,227,0.3);">
            <svg viewBox="0 0 48 48" style="width:22px;height:22px;"><path d="M6 29c7 7 16 10 25 5 4-2 7-6 9-11-4 2-8 3-12 2 2-6 0-12-4-16 0 7-4 12-10 14-6 2-10 4-8 6z" fill="currentColor"/><circle cx="31" cy="24" r="1.5" fill="#fff"/><path d="M33 17c2-4 5-6 9-6-1 5-3 8-7 10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
          </span>
          <span class="kingdom-brand-copy" style="font-size:1.25rem;font-weight:800;letter-spacing:-0.02em;color:#1d1d1f;"><?= \Beluga\Core\Security::e(explode('.', $marketplaceSiteName)[0]) ?><span style="color:var(--apple-blue);">.<?= \Beluga\Core\Security::e(explode('.', $marketplaceSiteName)[1] ?? 'com') ?></span></span>
        <?php endif; ?>
      </a>
    </div>

    <form action="<?= BASE_URL ?>/search" method="get" class="apple-search-pill">
      <select name="category" aria-label="หมวดหมู่" style="border:none;background:transparent;font-size:12.5px;font-weight:600;color:#515154;outline:none;cursor:pointer;padding-right:4px;">
        <option value="0">ทุกหมวด</option>
        <?php foreach ($marketplaceCategories as $marketplaceCategory): ?>
          <option value="<?= (int)$marketplaceCategory['id'] ?>" <?= $marketplaceSelectedCategoryId === (int)$marketplaceCategory['id'] ? 'selected' : '' ?>><?= \Beluga\Core\Security::e($marketplaceCategory['name_th']) ?></option>
        <?php endforeach; ?>
      </select>
      <span style="color:#cbd5e1;font-size:12px;">|</span>
      <input type="text" name="q" value="<?= \Beluga\Core\Security::e($marketplaceSearchQuery) ?>" placeholder="ค้นหารถยนต์, คอนโด, ไอที..." aria-label="ค้นหา">
      <button type="submit" class="apple-search-btn" aria-label="ค้นหา">
        <span>⌕</span> ค้นหา
      </button>
    </form>

    <div class="row marketplace-header-actions" style="gap:10px;align-items:center;">
      <button type="button" class="kingdom-cart-btn" onclick="BelugaCart.openCartPopup()" aria-label="ตะกร้าสินค้า" title="ตะกร้าสินค้า" style="border-radius:9999px;">
        🛒
        <span class="cart-count-badge" data-cart-count style="display:none;">0</span>
      </button>
      <?php if (\Beluga\Core\Auth::check()): ?>
        <a class="kingdom-inbox-btn" href="<?= BASE_URL ?>/chat" aria-label="กล่องข้อความ" title="กล่องข้อความและการแจ้งเตือน" style="border-radius:9999px;">
          ✉
          <span class="inbox-count-badge" data-inbox-count style="display:none;">0</span>
        </a>
        <a class="btn btn-sm btn-seller kingdom-post-btn" href="<?= BASE_URL ?>/dashboard/new-listing" style="border-radius:9999px;box-shadow:0 4px 12px rgba(255,107,0,0.25);"><span>＋</span> ลงประกาศ</a>
        <a class="kingdom-account" href="<?= BASE_URL ?>/dashboard" aria-label="บัญชีผู้ใช้" style="border-radius:9999px;">👤</a>
      <?php else: ?>
        <a class="btn-apple-primary" href="<?= BASE_URL ?>/login" onclick="event.preventDefault();openAuthModal('login');" style="padding:6px 16px;font-size:13px;">เข้าสู่ระบบ</a>
        <a class="btn btn-sm btn-seller kingdom-post-btn" href="<?= BASE_URL ?>/dashboard/new-listing" onclick="if(!window.BELUGA_AUTH){event.preventDefault();openAuthModal('login');}" style="border-radius:9999px;"><span>＋</span> ลงประกาศ</a>
        <a class="kingdom-account" href="<?= BASE_URL ?>/login" onclick="event.preventDefault();openAuthModal('login');" aria-label="เข้าสู่ระบบ" style="border-radius:9999px;">👤</a>
      <?php endif; ?>
    </div>
  </header>

  <nav class="apple-category-ribbon" aria-label="หมวดหมู่อาณาจักร">
    <a href="<?= BASE_URL ?>/" class="apple-category-item <?= $marketplaceRequestPath === '/' ? 'active' : '' ?>" <?= $marketplaceRequestPath === '/' ? 'aria-current="page"' : '' ?>>หน้าแรกอาณาจักร</a>
    <?php foreach ($marketplaceCategories as $marketplaceCategory): ?>
      <?php $marketplaceCategoryActive = $marketplaceActiveCategoryCode === (string)$marketplaceCategory['code']; ?>
      <a href="<?= BASE_URL ?>/categories/<?= \Beluga\Core\Security::e($marketplaceCategory['code']) ?>" class="apple-category-item <?= $marketplaceCategoryActive ? 'active' : '' ?>" <?= $marketplaceCategoryActive ? 'aria-current="page"' : '' ?>>
        <?= !empty($marketplaceCategory['icon']) ? \Beluga\Core\Security::e($marketplaceCategory['icon']) . ' ' : '' ?><?= \Beluga\Core\Security::e($marketplaceCategory['name_th']) ?>
      </a>
    <?php endforeach; ?>
    <a href="<?= BASE_URL ?>/compare" class="apple-category-item <?= $marketplaceRequestPath === '/compare' ? 'active' : '' ?>" <?= $marketplaceRequestPath === '/compare' ? 'aria-current="page"' : '' ?>>⚖ เปรียบเทียบประกาศ</a>
  </nav>
</div>
