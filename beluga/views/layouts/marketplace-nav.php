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
$marketplaceAnnouncementBadge = $marketplaceSettings['announcement_badge']
  ?? '⚡ FLASH SALE';
$marketplaceAnnouncementText = $marketplaceSettings['announcement_text']
  ?? 'ฉลองเปิดตัว Beluga Empire! แพ็กเกจร้านค้า Pro Seller ลด 50% วันนี้เท่านั้น';
$marketplaceAnnouncementSubtext = $marketplaceSettings['announcement_subtext']
  ?? 'ปลดล็อกลงประกาศไม่จำกัด + ติด Badge ยืนยันร้านค้า 100%';
$marketplaceAnnouncementCoupon = $marketplaceSettings['announcement_coupon']
  ?? 'PRO50';
$marketplaceAnnouncementCta = $marketplaceSettings['announcement_cta']
  ?? 'อัปเกรดร้านค้าด่วน';
$marketplaceAnnouncementCountdown = !empty($marketplaceSettings['announcement_countdown'])
  && $marketplaceSettings['announcement_countdown'] !== '0';
$marketplaceAnnouncementLink = $marketplaceSettings['announcement_link'] ?? '/packages';
$marketplaceAnnouncementBackground = $marketplaceSettings['announcement_bg']
  ?? 'linear-gradient(90deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%)';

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

// Authenticated user avatar for the header (shown on homepage + all marketplace pages)
$marketplaceAvatarHtml = '';
if (\Beluga\Core\Auth::check()) {
  $marketplaceUser = \Beluga\Core\Auth::user();
  $marketplaceUserName = trim((string)($marketplaceUser['first_name'] ?? '') . ' ' . (string)($marketplaceUser['last_name'] ?? ''));
  $marketplaceUserInitial = mb_substr($marketplaceUserName !== '' ? $marketplaceUserName : 'U', 0, 1);
  $marketplaceAvatarPath = (string)($marketplaceUser['avatar_path'] ?? '');
  $marketplaceAvatar = preg_match('#^uploads/avatars/[a-f0-9]{48}\.(?:jpg|png|webp)$#', $marketplaceAvatarPath) ? $marketplaceAvatarPath : '';
  $marketplaceAvatarSrc = '';
  if ($marketplaceAvatar !== '') {
    $marketplaceAvatarSrc = BASE_URL . '/' . ltrim($marketplaceAvatar, '/');
  }
}
?>
<?php if ($marketplaceAnnouncementEnabled): ?>
  <div id="beluga-top-announcement" class="announcement-bar marketplace-announcement relative z-50 text-white transition-all duration-300 font-sans" style="background:<?= \Beluga\Core\Security::e($marketplaceAnnouncementBackground) ?>;">
    <div class="announcement-bar-inner w-full mx-auto px-3 sm:px-4 py-1.5 flex items-center gap-2 sm:gap-3 text-xs sm:text-[13px]">

      <?php if (!empty($marketplaceAnnouncementBadge)): ?>
        <span class="ann-badge inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold tracking-wide uppercase bg-white/20 border border-white/30 text-amber-200 shrink-0">
          <svg class="w-3 h-3 fill-current text-amber-300" viewBox="0 0 20 20"><path d="M11.3 1.05a1 1 0 00-1.6 0l-7 9.5a1 1 0 00.8 1.59h4.5v6.86a1 1 0 001.7.7l7-9.5a1 1 0 00-.8-1.6h-4.6V1.05z"/></svg>
          <?= \Beluga\Core\Security::e($marketplaceAnnouncementBadge) ?>
        </span>
      <?php endif; ?>

      <a href="<?= BASE_URL . \Beluga\Core\Security::e($marketplaceAnnouncementLink) ?>" class="ann-text-link flex-1 min-w-0 flex items-center justify-center sm:justify-start gap-2 font-medium text-white hover:text-white/90 no-underline">
        <span class="truncate"><?= \Beluga\Core\Security::e($marketplaceAnnouncementText) ?></span>
        <?php if (!empty($marketplaceAnnouncementSubtext)): ?>
          <span class="hidden lg:inline text-white/75 font-normal truncate">| <?= \Beluga\Core\Security::e($marketplaceAnnouncementSubtext) ?></span>
        <?php endif; ?>
      </a>

      <?php if (!empty($marketplaceAnnouncementCoupon)): ?>
        <button type="button" onclick="copyAnnouncementCoupon('<?= \Beluga\Core\Security::e($marketplaceAnnouncementCoupon) ?>', this)" class="ann-coupon hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded bg-black/25 hover:bg-black/40 border border-white/25 text-yellow-300 font-mono text-[11px] font-bold cursor-pointer transition-colors shrink-0" title="คลิกเพื่อคัดลอกโค้ด">
          <span class="text-white/70 font-sans font-normal text-[10px]">โค้ด:</span><span class="coupon-label tracking-wider"><?= \Beluga\Core\Security::e($marketplaceAnnouncementCoupon) ?></span>
        </button>
      <?php endif; ?>

      <a href="<?= BASE_URL . \Beluga\Core\Security::e($marketplaceAnnouncementLink) ?>" class="ann-cta inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white text-blue-900 hover:bg-amber-50 font-bold text-xs shadow-sm hover:shadow transition-all no-underline shrink-0">
        <?= \Beluga\Core\Security::e($marketplaceAnnouncementCta) ?>
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
      </a>

      <button type="button" onclick="dismissAnnouncementBar()" class="ann-close p-1 rounded-full text-white/70 hover:text-white hover:bg-white/20 transition-colors focus:outline-none shrink-0" aria-label="ปิดแถบประกาศ">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>

    </div>
  </div>

  <script>
    (function() {
      try {
        if (sessionStorage.getItem('beluga_announcement_dismissed') === '1') {
          var el = document.getElementById('beluga-top-announcement');
          if (el) el.style.display = 'none';
        }
      } catch (e) {}
    })();

    function copyAnnouncementCoupon(code, btn) {
      if (!code) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(afterCopy).catch(fallback);
      } else { fallback(); }
      function fallback() {
        var input = document.createElement('input');
        input.value = code;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        afterCopy();
      }
      function afterCopy() {
        var label = btn.querySelector('.coupon-label');
        var old = label ? label.textContent : '';
        if (label) label.textContent = 'คัดลอกแล้ว! ✓';
        if (window.BelugaToast && BelugaToast.success) {
          BelugaToast.success('คัดลอกโค้ด ' + code + ' เรียบร้อยแล้ว!');
        }
        setTimeout(function() { if (label) label.textContent = old; }, 2000);
      }
    }

    function dismissAnnouncementBar() {
      var bar = document.getElementById('beluga-top-announcement');
      if (!bar) return;
      bar.style.transition = 'all 0.3s ease-out';
      bar.style.opacity = '0';
      bar.style.transform = 'translateY(-100%)';
      setTimeout(function() {
        bar.style.display = 'none';
        try { sessionStorage.setItem('beluga_announcement_dismissed', '1'); } catch (e) {}
      }, 300);
    }
  </script>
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

    <form action="<?= BASE_URL ?>/search" method="get" class="apple-search-pill" role="search">
      <input type="hidden" name="category" id="categorySelectHidden" value="<?= (int)($marketplaceSelectedCategoryId ?? 0) ?>">
      <div class="apple-search-dropdown-wrap" data-dropdown>
        <button type="button" class="apple-search-dropdown-trigger" data-dropdown-trigger aria-haspopup="listbox" aria-expanded="false" aria-controls="categoryListbox" aria-label="เลือกหมวดหมู่">
          <span class="apple-search-dropdown-value" data-dropdown-value>ทุกหมวด</span>
          <svg class="apple-search-dropdown-chevron" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="apple-search-dropdown-menu" role="listbox" id="categoryListbox" data-dropdown-menu aria-label="เลือกหมวดหมู่">
          <button type="button" class="apple-search-dropdown-item" role="option" data-value="0" data-selected="<?= (int)($marketplaceSelectedCategoryId ?? 0) === 0 ? 'true' : 'false' ?>">ทุกหมวด</button>
          <?php foreach ($marketplaceCategories as $marketplaceCategory): ?>
            <button type="button" class="apple-search-dropdown-item" role="option" data-value="<?= (int)$marketplaceCategory['id'] ?>" data-selected="<?= $marketplaceSelectedCategoryId === (int)$marketplaceCategory['id'] ? 'true' : 'false' ?>"><?= \Beluga\Core\Security::e($marketplaceCategory['name_th']) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <span class="apple-search-divider hidden sm:block"></span>
      <input type="text" name="q" value="<?= \Beluga\Core\Security::e($marketplaceSearchQuery) ?>" placeholder="ค้นหารถยนต์, คอนโด, ไอที..." aria-label="ค้นหา" class="apple-search-input min-w-0 flex-1">
      <button type="submit" class="apple-search-btn shrink-0" aria-label="ค้นหา">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
    </form>

    <div class="row marketplace-header-actions" style="gap:8px;align-items:center;">
      <button type="button" class="kingdom-cart-btn w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors shrink-0" onclick="BelugaCart.openCartPopup()" aria-label="ตะกร้าสินค้า" title="ตะกร้าสินค้า">
        🛒
        <span class="cart-count-badge" data-cart-count style="display:none;">0</span>
      </button>
      <?php if (\Beluga\Core\Auth::check()): ?>
        <a class="w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors shrink-0" href="<?= BASE_URL ?>/orders" aria-label="คำสั่งซื้อของฉัน" title="คำสั่งซื้อของฉัน">
          📦
        </a>
        <a class="w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors shrink-0" href="<?= BASE_URL ?>/chat" aria-label="กล่องข้อความ" title="กล่องข้อความ">
          ✉
          <span class="inbox-count-badge" data-inbox-count style="display:none;">0</span>
        </a>
        <a class="btn btn-sm btn-seller kingdom-post-btn whitespace-nowrap" href="<?= BASE_URL ?>/dashboard/new-listing" style="border-radius:9999px;box-shadow:0 4px 12px rgba(255,107,0,0.25);"><span>＋</span> ลงประกาศ</a>
        <a class="w-9 h-9 flex items-center justify-center rounded-full overflow-hidden bg-gradient-to-br from-blue-500 to-sky-400 text-white font-bold text-sm transition-transform hover:scale-105 shrink-0 ring-2 ring-white shadow-sm" href="<?= BASE_URL ?>/dashboard" aria-label="บัญชีผู้ใช้" title="บัญชีผู้ใช้<?= isset($marketplaceUserName) && $marketplaceUserName !== '' ? ' — ' . \Beluga\Core\Security::e($marketplaceUserName) : '' ?>">
          <?php if ($marketplaceAvatarSrc !== ''): ?>
            <img src="<?= \Beluga\Core\Security::e($marketplaceAvatarSrc) ?>" alt="รูปโปรไฟล์" class="w-full h-full object-cover">
          <?php else: ?>
            <span><?= \Beluga\Core\Security::e($marketplaceUserInitial ?? 'U') ?></span>
          <?php endif; ?>
        </a>
      <?php else: ?>
        <a class="btn btn-sm btn-seller kingdom-post-btn whitespace-nowrap" href="<?= BASE_URL ?>/dashboard/new-listing" onclick="if(!window.BELUGA_AUTH){event.preventDefault();openAuthModal('login');}" style="border-radius:9999px;box-shadow:0 4px 12px rgba(255,107,0,0.25);"><span>＋</span> ลงประกาศ</a>
        <button type="button" class="btn-apple-primary whitespace-nowrap" style="padding:7px 18px;font-size:13px;" onclick="openAuthModal('login')">เข้าสู่ระบบ</button>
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
    <?php include BELUGA_ROOT . '/views/components/live-traffic-pill.php'; ?>
  </nav>
</div>

<script>
(function() {
  // Smart Auto-Hide Header on Scroll (Mobile & Desktop) - Keeps view clean & uncluttered
  var lastScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
  var isNavHidden = false;
  var ticking = false;
  var navWrapper = document.querySelector('.apple-nav-wrapper');
  if (!navWrapper) return;

  function handleNavScroll() {
    var currentScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
    
    // Don't auto-hide if search dropdown, category dropdown, or auth modal is open
    var authOverlay = document.getElementById('authModalOverlay');
    var isAuthModalOpen = authOverlay && authOverlay.style.display && authOverlay.style.display !== 'none';
    var isDropdownOpen = !!document.querySelector('.apple-search-dropdown-wrap.is-open, [data-dropdown-trigger][aria-expanded="true"]');
    if (isAuthModalOpen || isDropdownOpen) {
      if (isNavHidden) {
        navWrapper.classList.remove('nav-hidden');
        isNavHidden = false;
      }
      lastScrollY = currentScrollY;
      ticking = false;
      return;
    }

    var scrollDiff = currentScrollY - lastScrollY;

    // At top of page: always restore nav fully
    if (currentScrollY <= 30) {
      if (isNavHidden) {
        navWrapper.classList.remove('nav-hidden');
        isNavHidden = false;
      }
    } else if (scrollDiff > 8 && currentScrollY > 90) {
      // Scrolling down past threshold -> hide nav smoothly to give full screen view
      if (!isNavHidden) {
        navWrapper.classList.add('nav-hidden');
        isNavHidden = true;
      }
    } else if (scrollDiff < -8) {
      // Scrolling up -> instantly slide nav back down into view
      if (isNavHidden) {
        navWrapper.classList.remove('nav-hidden');
        isNavHidden = false;
      }
    }

    lastScrollY = currentScrollY <= 0 ? 0 : currentScrollY;
    ticking = false;
  }

  window.addEventListener('scroll', function() {
    if (!ticking) {
      window.requestAnimationFrame(handleNavScroll);
      ticking = true;
    }
  }, { passive: true });
})();
</script>