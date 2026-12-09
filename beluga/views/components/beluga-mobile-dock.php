<?php
/**
 * Beluga Mobile Floating Glass Dock & Smart Action Hub
 * Ultra-ergonomic thumb-zone navigation for mobile users.
 */
use Beluga\Core\{Auth, Database, Security};

$isLoggedIn = Auth::check();
$currentUser = $isLoggedIn ? Auth::user() : null;
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
$currentPath = $requestUri;
if ($basePath !== '' && strpos($currentPath, $basePath) === 0) {
  $currentPath = substr($currentPath, strlen($basePath)) ?: '/';
}

$dockDb = Database::i();
$dockCategories = $dockDb->all("SELECT id, code, name_th, icon FROM categories WHERE is_enabled=1 ORDER BY sort_order, id LIMIT 8");
?>

<!-- =====================================================================
     BELUGA MOBILE FLOATING GLASS DOCK (Mobile Only <= 768px)
     ===================================================================== -->
<nav id="belugaMobileDock" class="beluga-mobile-dock" aria-label="แถบนำทางหลักมือถือ">
  
  <!-- Tab 1: หน้าแรก (Home) -->
  <a href="<?= BASE_URL ?>/" class="dock-item <?= ($currentPath === '/' || $currentPath === '') ? 'is-active' : '' ?>" aria-label="หน้าแรก">
    <div class="dock-icon-wrap">
      <svg class="dock-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
    </div>
    <span class="dock-label">หน้าแรก</span>
  </a>

  <!-- Tab 2: ค้นหา & หมวดหมู่ (Instant Search) -->
  <button type="button" id="dockSearchBtn" class="dock-item" onclick="BelugaMobileDock.openSearch()" aria-label="ค้นหาและหมวดหมู่">
    <div class="dock-icon-wrap">
      <svg class="dock-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/>
        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
    </div>
    <span class="dock-label">ค้นหา</span>
  </button>

  <!-- Tab 3: Action Hub (The Beluga Button) -->
  <div class="dock-center-wrap">
    <button type="button" id="btnMobileActionHub" class="dock-center-btn" onclick="BelugaMobileDock.toggleActionHub()" aria-label="เมนูลัดอัจฉริยะ" title="เมนูลัดด่วน">
      <span class="dock-center-glow"></span>
      <span class="dock-center-icon">⚡</span>
    </button>
  </div>

  <!-- Tab 4: กล่องข้อความ (Chat / Inbox) -->
  <?php if ($isLoggedIn): ?>
    <a href="<?= BASE_URL ?>/chat" class="dock-item <?= (strpos($currentPath, '/chat') === 0) ? 'is-active' : '' ?>" aria-label="กล่องข้อความ">
      <div class="dock-icon-wrap relative">
        <svg class="dock-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span class="dock-badge" data-inbox-count style="display:none;">0</span>
      </div>
      <span class="dock-label">ข้อความ</span>
    </a>
  <?php else: ?>
    <button type="button" class="dock-item" onclick="openAuthModal('login')" aria-label="กล่องข้อความ">
      <div class="dock-icon-wrap">
        <svg class="dock-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
      </div>
      <span class="dock-label">ข้อความ</span>
    </button>
  <?php endif; ?>

  <!-- Tab 5: บัญชีของฉัน (Dashboard / Account) -->
  <?php if ($isLoggedIn): ?>
    <a href="<?= BASE_URL ?>/dashboard" class="dock-item <?= (strpos($currentPath, '/dashboard') === 0 && strpos($currentPath, '/new-listing') === false) ? 'is-active' : '' ?>" aria-label="แดชบอร์ดของฉัน">
      <div class="dock-icon-wrap">
        <?php if (!empty($currentUser['avatar_path']) && file_exists(BELUGA_ROOT . '/public/' . ltrim($currentUser['avatar_path'], '/'))): ?>
          <img src="<?= BASE_URL ?>/<?= Security::e(ltrim($currentUser['avatar_path'], '/')) ?>" alt="" class="dock-avatar-img">
        <?php else: ?>
          <div class="dock-avatar-fallback">
            <?= Security::e(mb_substr($currentUser['first_name'] ?? 'U', 0, 1)) ?>
          </div>
        <?php endif; ?>
      </div>
      <span class="dock-label">บัญชีฉัน</span>
    </a>
  <?php else: ?>
    <button type="button" class="dock-item" onclick="openAuthModal('login')" aria-label="เข้าสู่ระบบ">
      <div class="dock-icon-wrap">
        <svg class="dock-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
      </div>
      <span class="dock-label">เข้าสู่ระบบ</span>
    </button>
  <?php endif; ?>

</nav>


<!-- =====================================================================
     QUICK-JUMP ACTION HUB BOTTOM SHEET (Modal Drawer)
     ===================================================================== -->
<div id="belugaActionSheetBackdrop" class="beluga-sheet-backdrop" onclick="BelugaMobileDock.closeActionHub()">
  <div class="beluga-sheet-panel" onclick="event.stopPropagation()">
    
    <!-- Drag Handle -->
    <div class="sheet-drag-handle" title="ลากหรือแตะเพื่อปิด" onclick="BelugaMobileDock.closeActionHub()"></div>

    <!-- Sheet Header -->
    <div class="sheet-head">
      <div class="sheet-title-group">
        <div class="sheet-icon-badge">⚡</div>
        <div>
          <h3 class="sheet-title">เมนูลัดอัจฉริยะ (Beluga Quick Hub)</h3>
          <p class="sheet-subtitle">เข้าถึงบริการสำคัญได้ใน 1 แตะ สบายมือนิ้วโป้ง</p>
        </div>
      </div>
      <button type="button" class="sheet-close-btn" onclick="BelugaMobileDock.closeActionHub()" aria-label="ปิดเมนูลัด">✕</button>
    </div>

    <!-- Quick Action 6-Grid Cards -->
    <div class="action-grid">
      
      <!-- Card 1: ลงประกาศขายด่วน -->
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="action-card action-card-seller">
        <div class="action-card-icon" style="background:rgba(255,107,0,0.12);color:#ea580c;border:1px solid rgba(255,107,0,0.25);">
          ＋
        </div>
        <div class="action-card-content">
          <div class="action-card-title">ลงประกาศใหม่</div>
          <div class="action-card-desc">ขายสินค้าฟรี เปิดร้านค้าทันที</div>
        </div>
        <div class="action-card-arrow">›</div>
      </a>

      <!-- Card 2: แจ้งปัญหา & ศูนย์ช่วยเหลือ -->
      <button type="button" class="action-card action-card-help" onclick="BelugaMobileDock.closeActionHub(); if(window.BelugaQuickReport) { BelugaQuickReport.open(); } else { window.location.href='<?= BASE_URL ?>/dashboard?section=issues'; }">
        <div class="action-card-icon" style="background:rgba(239,68,68,0.12);color:#dc2626;border:1px solid rgba(239,68,68,0.25);">
          🚨
        </div>
        <div class="action-card-content">
          <div class="action-card-title">แจ้งปัญหา &amp; ขอคืนเงิน</div>
          <div class="action-card-desc">แจ้งปัญหาด่วนพร้อมภาพ &amp; ติดตามเคส</div>
        </div>
        <div class="action-card-arrow">›</div>
      </button>

      <!-- Card 3: คำสั่งซื้อ & พัสดุ -->
      <a href="<?= BASE_URL ?>/dashboard?section=seller" class="action-card">
        <div class="action-card-icon" style="background:rgba(37,99,235,0.12);color:#2563eb;border:1px solid rgba(37,99,235,0.25);">
          📦
        </div>
        <div class="action-card-content">
          <div class="action-card-title">คำสั่งซื้อ &amp; จัดส่ง</div>
          <div class="action-card-desc">เช็กสถานะพัสดุและรายการซื้อ</div>
        </div>
        <div class="action-card-arrow">›</div>
      </a>

      <!-- Card 4: ตะกร้าสินค้า -->
      <button type="button" class="action-card" onclick="BelugaMobileDock.closeActionHub(); BelugaCart.openCartPopup();">
        <div class="action-card-icon" style="background:rgba(16,185,129,0.12);color:#059669;border:1px solid rgba(16,185,129,0.25);">
          🛒
        </div>
        <div class="action-card-content">
          <div class="action-card-title">ตะกร้าสินค้าของฉัน</div>
          <div class="action-card-desc">ชำระเงินหรือดูของที่บันทึกไว้</div>
        </div>
        <div class="action-card-arrow">›</div>
      </button>

      <!-- Card 5: เปรียบเทียบสินค้า -->
      <a href="<?= BASE_URL ?>/compare" class="action-card">
        <div class="action-card-icon" style="background:rgba(99,102,241,0.12);color:#4f46e5;border:1px solid rgba(99,102,241,0.25);">
          ⚖️
        </div>
        <div class="action-card-content">
          <div class="action-card-title">เปรียบเทียบสเปก</div>
          <div class="action-card-desc">เทียบราคาและฟังก์ชันสินค้า</div>
        </div>
        <div class="action-card-arrow">›</div>
      </a>

      <!-- Card 6: ยืนยันตัวตนร้านค้า -->
      <a href="<?= BASE_URL ?>/dashboard?section=verification" class="action-card">
        <div class="action-card-icon" style="background:rgba(14,165,233,0.12);color:#0284c7;border:1px solid rgba(14,165,233,0.25);">
          🛡️
        </div>
        <div class="action-card-content">
          <div class="action-card-title">ยืนยันตัวตนผู้ขาย</div>
          <div class="action-card-desc">รับ Badge ผู้ขายปลอดภัย 100%</div>
        </div>
        <div class="action-card-arrow">›</div>
      </a>

    </div>

    <!-- Bottom Close Pill Button -->
    <div class="sheet-foot">
      <button type="button" class="sheet-dismiss-pill" onclick="BelugaMobileDock.closeActionHub()">
        ✕ ปิดหน้าต่างเมนู
      </button>
    </div>

  </div>
</div>


<!-- =====================================================================
     INSTANT MOBILE SEARCH & CATEGORY SHEET
     ===================================================================== -->
<div id="belugaSearchSheetBackdrop" class="beluga-sheet-backdrop" onclick="BelugaMobileDock.closeSearch()">
  <div class="beluga-sheet-panel" onclick="event.stopPropagation()">
    
    <div class="sheet-drag-handle" onclick="BelugaMobileDock.closeSearch()"></div>

    <!-- Search Box In Thumb Zone -->
    <form action="<?= BASE_URL ?>/search" method="get" class="mobile-search-form" onsubmit="BelugaMobileDock.closeSearch()">
      <div class="mobile-search-bar">
        <span class="mobile-search-icon">🔍</span>
        <input type="text" name="q" id="mobileSearchInput" placeholder="ค้นหารถยนต์, มือถือ, คอนโด..." autocomplete="off" class="mobile-search-input">
        <button type="submit" class="mobile-search-submit-btn">ค้นหา</button>
      </div>
    </form>

    <!-- Quick Category Chips -->
    <div class="mobile-category-section">
      <div class="mobile-category-title">หมวดหมู่ยอดนิยม:</div>
      <div class="mobile-category-chips">
        <a href="<?= BASE_URL ?>/search" class="cat-pill">ทุกหมวดหมู่</a>
        <?php foreach ($dockCategories as $cat): ?>
          <a href="<?= BASE_URL ?>/categories/<?= Security::e($cat['code']) ?>" class="cat-pill">
            <span><?= !empty($cat['icon']) ? Security::e($cat['icon']) : '•' ?></span>
            <span><?= Security::e($cat['name_th']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="sheet-foot" style="margin-top:10px;">
      <button type="button" class="sheet-dismiss-pill" onclick="BelugaMobileDock.closeSearch()">
        ✕ ปิดหน้าต่างค้นหา
      </button>
    </div>

  </div>
</div>


<!-- =====================================================================
     STYLES: SOFT GLASS & ERGONOMIC ANIMATIONS
     ===================================================================== -->
<style>
/* Hide on Desktop screens */
@media (min-width: 769px) {
  #belugaMobileDock,
  #belugaActionSheetBackdrop,
  #belugaSearchSheetBackdrop {
    display: none !important;
  }
}

/* Ensure mobile page content clears the floating dock */
@media (max-width: 768px) {
  body {
    padding-bottom: calc(80px + env(safe-area-inset-bottom, 12px)) !important;
  }
}

/* --------------------------------------------------
   FLOATING GLASS DOCK (Mobile Bottom Bar)
   -------------------------------------------------- */
.beluga-mobile-dock {
  position: fixed;
  bottom: max(12px, env(safe-area-inset-bottom, 12px));
  left: 50%;
  transform: translateX(-50%);
  z-index: 9980;
  width: calc(100% - 24px);
  max-width: 420px;
  height: 62px;
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.90) 0%, rgba(255, 255, 255, 0.78) 100%);
  -webkit-backdrop-filter: blur(28px) saturate(190%);
  backdrop-filter: blur(28px) saturate(190%);
  border: 1.5px solid rgba(255, 255, 255, 0.95);
  border-radius: 9999px;
  box-shadow: 
    0 16px 36px -6px rgba(15, 23, 42, 0.18),
    0 0 0 1px rgba(255, 255, 255, 0.85) inset,
    0 4px 16px rgba(0, 113, 227, 0.08);
  display: flex;
  align-items: center;
  justify-content: space-around;
  padding: 0 6px;
  transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease;
  user-select: none;
  -webkit-user-select: none;
}

/* Auto-Hide State on Fast Down Scroll */
.beluga-mobile-dock.dock-hidden {
  transform: translateX(-50%) translateY(95px) scale(0.96);
  opacity: 0;
  pointer-events: none;
}

/* Dock Navigation Items */
.dock-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  flex: 1;
  min-width: 0;
  height: 100%;
  text-decoration: none;
  background: transparent;
  border: none;
  cursor: pointer;
  color: #64748b;
  padding: 4px 2px;
  transition: color 0.18s, transform 0.18s cubic-bezier(0.16, 1, 0.3, 1);
  -webkit-tap-highlight-color: transparent;
}
.dock-item:active {
  transform: scale(0.88);
  color: #0071e3;
}
.dock-item.is-active {
  color: #0071e3;
  font-weight: 700;
}
.dock-icon-wrap {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 2px;
}
.dock-svg {
  width: 22px;
  height: 22px;
}
.dock-item.is-active .dock-svg {
  stroke: #0071e3;
  stroke-width: 2.4;
}
.dock-label {
  font-size: 10px;
  line-height: 1;
  letter-spacing: -0.1px;
}

/* User Avatar in Dock */
.dock-avatar-img {
  width: 22px;
  height: 22px;
  border-radius: 9999px;
  object-fit: cover;
  border: 1.5px solid #0071e3;
}
.dock-avatar-fallback {
  width: 22px;
  height: 22px;
  border-radius: 9999px;
  background: linear-gradient(135deg, #0071e3 0%, #38bdf8 100%);
  color: #fff;
  font-size: 11px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Unread Badge */
.dock-badge {
  position: absolute;
  top: -4px;
  right: -6px;
  min-width: 14px;
  height: 14px;
  padding: 0 4px;
  background: #ef4444;
  color: #fff;
  font-size: 9px;
  font-weight: 800;
  border-radius: 9999px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
}

/* --------------------------------------------------
   CENTER ACTION HUB BUTTON ("The Beluga Button")
   -------------------------------------------------- */
.dock-center-wrap {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
}
.dock-center-btn {
  width: 48px;
  height: 48px;
  border-radius: 9999px;
  background: linear-gradient(135deg, #0284c7 0%, #0071e3 50%, #1d4ed8 100%);
  border: 2.5px solid #ffffff;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 
    0 8px 20px -2px rgba(0, 113, 227, 0.45),
    0 2px 6px rgba(0, 0, 0, 0.1);
  transform: translateY(-8px);
  transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s;
  -webkit-tap-highlight-color: transparent;
  position: relative;
}
.dock-center-btn:active {
  transform: translateY(-4px) scale(0.92);
  box-shadow: 0 4px 12px rgba(0, 113, 227, 0.3);
}
.dock-center-icon {
  font-size: 20px;
  line-height: 1;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
}
.dock-center-glow {
  position: absolute;
  inset: -2px;
  border-radius: 9999px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.4) 0%, transparent 70%);
  pointer-events: none;
  animation: pulseGlow 2.5s infinite ease-in-out;
}
@keyframes pulseGlow {
  0%, 100% { opacity: 0.5; transform: scale(1); }
  50% { opacity: 0.9; transform: scale(1.1); }
}

/* --------------------------------------------------
   BOTTOM SHEET DRAWER (Action Hub & Search)
   -------------------------------------------------- */
.beluga-sheet-backdrop {
  position: fixed;
  inset: 0;
  z-index: 9990;
  background: rgba(15, 23, 42, 0.45);
  -webkit-backdrop-filter: blur(14px);
  backdrop-filter: blur(14px);
  display: none;
  align-items: flex-end;
  opacity: 0;
  transition: opacity 0.25s ease;
}
.beluga-sheet-backdrop.is-open {
  display: flex;
  opacity: 1;
}

.beluga-sheet-panel {
  width: 100%;
  max-height: 88vh;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.96) 0%, rgba(255, 255, 255, 0.88) 100%);
  -webkit-backdrop-filter: blur(32px) saturate(200%);
  backdrop-filter: blur(32px) saturate(200%);
  border-radius: 28px 28px 0 0;
  border-top: 1.5px solid rgba(255, 255, 255, 0.95);
  box-shadow: 0 -16px 48px rgba(15, 23, 42, 0.25);
  padding: 12px 16px max(24px, env(safe-area-inset-bottom, 24px));
  display: flex;
  flex-direction: column;
  transform: translateY(100%);
  transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1);
  overflow-y: auto;
}
.beluga-sheet-backdrop.is-open .beluga-sheet-panel {
  transform: translateY(0);
}

.sheet-drag-handle {
  width: 44px;
  height: 5px;
  border-radius: 9999px;
  background: rgba(148, 163, 184, 0.5);
  margin: 0 auto 12px auto;
  cursor: grab;
}

.sheet-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid rgba(226, 232, 240, 0.7);
}
.sheet-title-group {
  display: flex;
  align-items: center;
  gap: 10px;
}
.sheet-icon-badge {
  width: 36px;
  height: 36px;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(2, 132, 199, 0.15) 0%, rgba(0, 113, 227, 0.25) 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  border: 1px solid rgba(0, 113, 227, 0.2);
}
.sheet-title {
  font-size: 15px;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
  line-height: 1.2;
}
.sheet-subtitle {
  font-size: 11px;
  color: #64748b;
  margin: 2px 0 0 0;
}
.sheet-close-btn {
  width: 28px;
  height: 28px;
  border-radius: 9999px;
  background: rgba(241, 245, 249, 0.85);
  border: 1px solid rgba(226, 232, 240, 0.8);
  color: #64748b;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

/* Action Cards Grid */
.action-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 8px;
  margin-bottom: 12px;
}
.action-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  background: rgba(255, 255, 255, 0.75);
  border: 1px solid rgba(226, 232, 240, 0.85);
  border-radius: 18px;
  text-decoration: none;
  color: inherit;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
  -webkit-tap-highlight-color: transparent;
}
.action-card:active {
  transform: scale(0.98);
  background: rgba(255, 255, 255, 0.95);
  border-color: #cbd5e1;
}
.action-card-icon {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: 800;
  flex-shrink: 0;
}
.action-card-content {
  flex: 1;
  min-width: 0;
  text-align: left;
}
.action-card-title {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.25;
}
.action-card-desc {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}
.action-card-arrow {
  font-size: 16px;
  color: #94a3b8;
  font-weight: bold;
}

/* Dismiss Pill Button */
.sheet-foot {
  display: flex;
  justify-content: center;
  margin-top: 4px;
}
.sheet-dismiss-pill {
  width: 100%;
  padding: 10px 16px;
  border-radius: 9999px;
  background: rgba(241, 245, 249, 0.9);
  border: 1px solid rgba(203, 213, 225, 0.8);
  color: #475569;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
}
.sheet-dismiss-pill:active {
  transform: scale(0.98);
  background: #ffffff;
  color: #0f172a;
}

/* --------------------------------------------------
   INSTANT MOBILE SEARCH BAR & CATEGORY PILLS
   -------------------------------------------------- */
.mobile-search-form {
  margin-bottom: 14px;
}
.mobile-search-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.9);
  border: 1.5px solid #0071e3;
  box-shadow: 0 4px 16px rgba(0, 113, 227, 0.15);
  border-radius: 9999px;
  padding: 6px 6px 6px 14px;
}
.mobile-search-icon {
  font-size: 16px;
  color: #64748b;
}
.mobile-search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 14px;
  color: #0f172a;
  font-weight: 500;
}
.mobile-search-submit-btn {
  padding: 8px 18px;
  border-radius: 9999px;
  background: linear-gradient(135deg, #0071e3 0%, #0056b3 100%);
  border: none;
  color: #fff;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.mobile-category-section {
  text-align: left;
  margin-bottom: 12px;
}
.mobile-category-title {
  font-size: 12px;
  font-weight: 700;
  color: #475569;
  margin-bottom: 8px;
}
.mobile-category-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  max-height: 180px;
  overflow-y: auto;
}
.cat-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 6px 12px;
  background: rgba(255, 255, 255, 0.85);
  border: 1px solid rgba(203, 213, 225, 0.85);
  border-radius: 9999px;
  font-size: 12px;
  font-weight: 600;
  color: #334155;
  text-decoration: none;
  transition: all 0.18s;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
.cat-pill:active {
  transform: scale(0.95);
  background: #0071e3;
  color: #ffffff;
  border-color: #0071e3;
}
</style>


<!-- =====================================================================
     SCRIPTS: CONTROLLER & SMART AUTO-HIDE
     ===================================================================== -->
<script>
(function() {
  const dock = document.getElementById('belugaMobileDock');
  const actionBackdrop = document.getElementById('belugaActionSheetBackdrop');
  const searchBackdrop = document.getElementById('belugaSearchSheetBackdrop');
  const searchInput = document.getElementById('mobileSearchInput');

  let lastScrollY = window.scrollY;
  let isTicking = false;

  window.BelugaMobileDock = {
    toggleActionHub() {
      if (!actionBackdrop) return;
      if (actionBackdrop.classList.contains('is-open')) {
        this.closeActionHub();
      } else {
        this.openActionHub();
      }
    },
    openActionHub() {
      if (!actionBackdrop) return;
      this.closeSearch();
      actionBackdrop.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    },
    closeActionHub() {
      if (!actionBackdrop) return;
      actionBackdrop.classList.remove('is-open');
      document.body.style.overflow = '';
    },
    openSearch() {
      if (!searchBackdrop) return;
      this.closeActionHub();
      searchBackdrop.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      if (searchInput) {
        setTimeout(() => searchInput.focus(), 150);
      }
    },
    closeSearch() {
      if (!searchBackdrop) return;
      searchBackdrop.classList.remove('is-open');
      document.body.style.overflow = '';
    }
  };

  // Smart Auto-Hide on Fast Downward Scroll
  window.addEventListener('scroll', () => {
    if (!dock) return;
    if (!isTicking) {
      window.requestAnimationFrame(() => {
        const currentY = window.scrollY;
        // Don't hide if near the top
        if (currentY <= 60) {
          dock.classList.remove('dock-hidden');
        } else if (currentY > lastScrollY + 12 && currentY > 150) {
          // Scrolling down -> gently hide
          dock.classList.add('dock-hidden');
        } else if (currentY < lastScrollY - 8) {
          // Scrolling up -> reveal
          dock.classList.remove('dock-hidden');
        }
        lastScrollY = currentY;
        isTicking = false;
      });
      isTicking = true;
    }
  }, { passive: true });

  // If any modal/popup opens, hide the dock so it never collides
  const observer = new MutationObserver(() => {
    const hasOpenPopup = !!document.querySelector('.popup-overlay.show, .qr-glass-backdrop[style*="display: flex"]');
    if (dock) {
      const targetDisplay = hasOpenPopup ? 'none' : '';
      if (dock.style.display !== targetDisplay) {
        dock.style.display = targetDisplay;
      }
    }
  });
  observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });

})();
</script>
