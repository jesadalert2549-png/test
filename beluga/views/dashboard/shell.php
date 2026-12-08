<?php
use Beluga\Core\{Auth, RBAC, Security};

RBAC::guardUser();
$user = Auth::user();
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
$path = $basePath !== '' && strpos($requestPath, $basePath) === 0
  ? substr($requestPath, strlen($basePath)) ?: '/'
  : $requestPath;
$pathSections = [
  '/dashboard' => 'overview',
  '/dashboard/seller' => 'seller',
  '/dashboard/new-listing' => 'new-listing',
  '/dashboard/verification' => 'verification',
  '/dashboard/issues' => 'issues',
  '/dashboard/inbox' => 'overview',
  '/dashboard/chat' => 'overview',
  '/dashboard/profile' => 'overview',
];
$allowedSections = ['overview', 'seller', 'new-listing', 'verification', 'issues'];
$section = (string)($_GET['section'] ?? ($pathSections[$path] ?? 'overview'));
if (!in_array($section, $allowedSections, true)) $section = 'overview';
$popup = (string)($_GET['popup'] ?? '');
if ($popup === '' && $path === '/dashboard/inbox') $popup = 'inbox';
if ($popup === '' && $path === '/dashboard/chat') $popup = 'chat';
if ($popup === '' && $path === '/dashboard/profile') $popup = 'profile';
if ($popup === '' && $path === '/dashboard/packages') $popup = 'packages';
if (!in_array($popup, ['', 'inbox', 'chat', 'profile', 'packages'], true)) $popup = '';

$sectionFiles = [
  'overview' => 'overview',
  'seller' => 'seller',
  'new-listing' => 'new-listing',
  'verification' => 'verification',
  'issues' => 'issues',
];
$contentUrl = BASE_URL . '/dashboard/content/' . $sectionFiles[$section] . '?embed=1';
$editId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
if ($section === 'new-listing' && $editId > 0) $contentUrl .= '&edit=' . $editId;

$userName = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? ''));
$initial = mb_substr($userName !== '' ? $userName : 'U', 0, 1);
$avatarPath = (string)($user['avatar_path'] ?? '');
$avatar = preg_match('#^uploads/avatars/[a-f0-9]{48}\.(?:jpg|png|webp)$#', $avatarPath) ? $avatarPath : '';
$title = 'พื้นที่ของฉัน — Beluga.com';
$bodyClass = 'dashboard-shell';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<div class="user-dashboard-shell" id="userDashboardShell" data-section="<?= Security::e($section) ?>" data-popup="<?= Security::e($popup) ?>">
  <header class="dashboard-topbar">
    <button class="dashboard-menu-toggle" type="button" aria-label="เปิดเมนู" aria-controls="userDashboardDrawer" aria-expanded="false" id="dashboardMenuToggle">☰</button>
    <a class="dashboard-brand" href="<?= BASE_URL ?>/">Beluga<span>.com</span></a>
    <div class="dashboard-topbar-title" id="dashboardTopbarTitle">พื้นที่ของฉัน</div>
    <button class="dashboard-icon-button" type="button" data-dashboard-popup="inbox" aria-label="เปิดกล่องข้อความ">
      ✉
      <span class="inbox-count-badge" data-inbox-count style="display:none;">0</span>
    </button>
    <button class="dashboard-avatar-button" type="button" data-dashboard-popup="profile" aria-label="จัดการโปรไฟล์">
      <?php if ($avatar !== ''): ?>
        <img src="<?= BASE_URL . '/' . Security::e(ltrim($avatar, '/')) ?>" alt="">
      <?php else: ?>
        <span><?= Security::e($initial) ?></span>
      <?php endif; ?>
    </button>
  </header>

  <div class="dashboard-shell-body">
    <div class="dashboard-drawer-backdrop" id="dashboardDrawerBackdrop"></div>
    <aside class="user-dashboard-drawer" id="userDashboardDrawer" aria-label="เมนูพื้นที่ของฉัน">
      <div class="dashboard-drawer-profile">
        <button type="button" class="dashboard-profile-summary" data-dashboard-popup="profile">
          <span class="dashboard-profile-avatar">
            <?php if ($avatar !== ''): ?>
              <img src="<?= BASE_URL . '/' . Security::e(ltrim($avatar, '/')) ?>" alt="">
            <?php else: ?>
              <span><?= Security::e($initial) ?></span>
            <?php endif; ?>
          </span>
          <span class="dashboard-profile-copy">
            <strong><?= Security::e($userName ?: 'บัญชีของฉัน') ?></strong>
            <small><?= Security::e($user['email'] ?? '') ?></small>
          </span>
          <span class="dashboard-profile-edit" aria-hidden="true">›</span>
        </button>
      </div>

      <nav class="dashboard-drawer-nav">
        <div class="dashboard-nav-group">
          <p>ภาพรวม</p>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="overview">
            <span class="dashboard-nav-icon">⌂</span><span>แดชบอร์ดผู้ใช้</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="seller">
            <span class="dashboard-nav-icon">▣</span><span>แดชบอร์ดผู้ขาย</span>
          </button>
        </div>

        <div class="dashboard-nav-group">
          <p>ร้านค้าของฉัน</p>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="new-listing">
            <span class="dashboard-nav-icon">＋</span><span>ลงประกาศใหม่</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="seller" data-scroll-target="sellerListings">
            <span class="dashboard-nav-icon">▤</span><span>จัดการประกาศ</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-popup="packages">
            <span class="dashboard-nav-icon">◇</span><span>แพ็กเกจและโควตา</span>
          </button>
        </div>

        <div class="dashboard-nav-group">
          <p>การติดต่อและบัญชี</p>
          <button type="button" class="dashboard-nav-item" data-dashboard-popup="inbox">
            <span class="dashboard-nav-icon">✉</span><span>กล่องข้อความ</span>
            <span class="inbox-drawer-badge" data-inbox-drawer-count style="display:none;">0 ใหม่</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-popup="chat">
            <span class="dashboard-nav-icon">◌</span><span>แชท</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="verification">
            <span class="dashboard-nav-icon">✓</span><span>ยืนยันตัวตน</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-section="issues">
            <span class="dashboard-nav-icon">🚨</span><span>แจ้งปัญหา &amp; ข้อพิพาท</span>
          </button>
          <button type="button" class="dashboard-nav-item" data-dashboard-popup="profile">
            <span class="dashboard-nav-icon">◎</span><span>โปรไฟล์และรูปภาพ</span>
          </button>
        </div>
      </nav>

      <div class="dashboard-drawer-bottom">
        <?php if (Auth::isStaff()): ?>
          <a class="dashboard-nav-item" href="<?= BASE_URL ?>/admin"><span class="dashboard-nav-icon">⛨</span><span>Admin Center</span></a>
        <?php endif; ?>
        <a class="dashboard-nav-item dashboard-logout" href="<?= BASE_URL ?>/logout"><span class="dashboard-nav-icon">↪</span><span>ออกจากระบบ</span></a>
      </div>
    </aside>

    <main class="dashboard-shell-main">
      <div class="dashboard-content-frame-wrap">
        <div class="dashboard-frame-loading" id="dashboardFrameLoading"><span></span><span>กำลังเปิดส่วนนี้…</span></div>
        <iframe
          id="dashboardContentFrame"
          class="dashboard-content-frame"
          src="<?= Security::e($contentUrl) ?>"
          title="เนื้อหาแดชบอร์ด"
          loading="eager"
        ></iframe>
      </div>
    </main>
  </div>

  <dialog class="dashboard-popup" id="dashboardPopup" aria-labelledby="dashboardPopupTitle">
    <div class="dashboard-popup-header">
      <div>
        <h2 id="dashboardPopupTitle">กล่องข้อความ</h2>
        <p id="dashboardPopupSubtitle">บทสนทนาและการแจ้งเตือนของคุณ</p>
      </div>
      <button type="button" class="dashboard-popup-close" id="dashboardPopupClose" aria-label="ปิดหน้าต่าง">×</button>
    </div>
    <iframe id="dashboardPopupFrame" title="หน้าต่างพื้นที่ของฉัน" loading="lazy"></iframe>
  </dialog>

  <dialog class="dashboard-popup dashboard-profile-popup" id="dashboardProfilePopup" aria-labelledby="dashboardProfileTitle">
    <div class="dashboard-popup-header">
      <div>
        <h2 id="dashboardProfileTitle">โปรไฟล์ของฉัน</h2>
        <p>จัดการรูปโปรไฟล์และข้อมูลบัญชี</p>
      </div>
      <button type="button" class="dashboard-popup-close" data-close-dialog="dashboardProfilePopup" aria-label="ปิดหน้าต่าง">×</button>
    </div>
    <div class="dashboard-profile-content">
      <div class="dashboard-profile-avatar-large">
        <?php if ($avatar !== ''): ?>
          <img id="dashboardProfilePreview" src="<?= BASE_URL . '/' . Security::e(ltrim($avatar, '/')) ?>" alt="รูปโปรไฟล์">
        <?php else: ?>
          <span id="dashboardProfileInitial"><?= Security::e($initial) ?></span>
          <img id="dashboardProfilePreview" src="" alt="รูปโปรไฟล์" hidden>
        <?php endif; ?>
      </div>
      <div>
        <strong><?= Security::e($userName ?: 'บัญชีของฉัน') ?></strong>
        <p class="muted"><?= Security::e($user['email'] ?? '') ?></p>
        <form id="dashboardAvatarForm">
          <label class="btn btn-primary" for="dashboardAvatarInput">เปลี่ยนรูปโปรไฟล์</label>
          <input id="dashboardAvatarInput" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" hidden>
          <p id="dashboardAvatarStatus" class="muted" role="status" aria-live="polite"></p>
        </form>
      </div>
    </div>
  </dialog>
</div>
<script src="<?= BASE_URL ?>/assets/js/dashboard-shell.js?v=<?= filemtime(BELUGA_ROOT . '/public/assets/js/dashboard-shell.js') ?>"></script>
<script>
// Bulletproof inline handler for issues section
document.addEventListener('DOMContentLoaded', () => {
  const issuesBtn = document.querySelector('[data-dashboard-section="issues"]');
  if (issuesBtn) {
    issuesBtn.addEventListener('click', () => {
      const frame = document.getElementById('dashboardContentFrame');
      const base = window.BELUGA_BASE || '';
      if (frame) {
        const targetUrl = base + '/dashboard/content/issues?embed=1';
        const loading = document.getElementById('dashboardFrameLoading');
        if (loading) loading.classList.add('is-visible');
        frame.src = targetUrl;

        document.querySelectorAll('[data-dashboard-section]').forEach(b => {
          const isTarget = b.dataset.dashboardSection === 'issues';
          b.classList.toggle('is-active', isTarget);
          b.setAttribute('aria-current', isTarget ? 'page' : 'false');
        });
        const topbarTitle = document.getElementById('dashboardTopbarTitle');
        if (topbarTitle) topbarTitle.textContent = 'แจ้งปัญหา & ข้อพิพาท';
        const url = new URL(window.location.href);
        url.searchParams.set('section', 'issues');
        window.history.pushState({section: 'issues'}, '', url.pathname + url.search);
        if (window.matchMedia('(max-width: 900px)').matches) {
          const drawer = document.getElementById('userDashboardDrawer');
          const backdrop = document.getElementById('dashboardDrawerBackdrop');
          if (drawer) drawer.classList.remove('is-open');
          if (backdrop) backdrop.classList.remove('is-visible');
          document.body.classList.remove('dashboard-drawer-open');
        }
      }
    });
  }

  // Hide FAB when modal opens inside iframe
  window.addEventListener('message', (e) => {
    const fab = document.getElementById('belugaFabWrapper');
    if (!fab) return;
    if (e.data?.type === 'popup:open') {
      fab.style.display = 'none';
    } else if (e.data?.type === 'popup:close') {
      fab.style.display = 'flex';
    }
  });
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
