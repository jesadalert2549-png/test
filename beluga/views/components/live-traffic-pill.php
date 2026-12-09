<?php
/**
 * Beluga Apple Minimalist Live Presence Pill & Global Real-Time Traffic Engine
 * Discreet, high-credibility gimmick replacing heavy banners.
 */
use Beluga\Core\Database;

$pillDb = Database::i();
$trafficSettings = array_column(
  $pillDb->all("SELECT key_name, value_text FROM settings WHERE group_name='site' AND key_name LIKE 'traffic_%'"),
  'value_text',
  'key_name'
);

$trafficEnabled = ($trafficSettings['traffic_counter_enabled'] ?? '1') === '1';
if (!$trafficEnabled) return;

$baseCount = (int)($trafficSettings['traffic_base_count'] ?? 1450);
$categories = $pillDb->all("SELECT id, code, name_th, icon FROM categories WHERE is_enabled=1 ORDER BY sort_order ASC, id ASC LIMIT 6");
?>

<!-- Apple Compact Live Presence Pill -->
<div class="apple-category-item beluga-nav-live-pill" id="belugaNavLivePill" tabindex="0" role="status" aria-haspopup="dialog" aria-expanded="false" aria-label="สถิติผู้เข้าชมสดเรียลไทม์">
  <span class="beluga-live-dot"></span>
  <span class="beluga-live-text">
    <strong id="navLiveTotalCount" class="beluga-live-num"><?= number_format($baseCount) ?></strong>
    <span class="beluga-live-sub">คนออนไลน์</span>
  </span>

  <!-- Elegant Apple Glass Popover Card -->
  <div class="beluga-live-popover" id="belugaLivePopover" role="tooltip" aria-hidden="true">
    <div class="beluga-popover-header">
      <div class="beluga-popover-pulse">
        <span class="beluga-live-dot"></span>
      </div>
      <div>
        <div class="beluga-popover-title">ผู้เข้าชมตลาด Beluga ขณะนี้</div>
        <div class="beluga-popover-caption">ข้อมูลสดเรียลไทม์ · สถิติความสนใจซื้อขาย</div>
      </div>
    </div>

    <div class="beluga-popover-body">
      <div class="beluga-popover-stat-row total-highlight">
        <span>🌐 ผู้เข้าชมรวมทั่วประเทศ</span>
        <strong id="popoverTotalCount"><?= number_format($baseCount) ?> คน</strong>
      </div>
      <div class="beluga-popover-cats" id="popoverCatList">
        <?php foreach ($categories as $idx => $c): 
          $initialCount = max(10, (int)round($baseCount * (0.35 / (1 + $idx * 0.4))));
        ?>
          <a href="<?= BASE_URL ?>/categories/<?= htmlspecialchars($c['code']) ?>" class="beluga-popover-cat-item">
            <span class="cat-label"><?= !empty($c['icon']) ? $c['icon'] . ' ' : '📦 ' ?><?= htmlspecialchars($c['name_th']) ?></span>
            <span class="cat-count" data-popover-cat="<?= htmlspecialchars($c['code']) ?>"><?= number_format($initialCount) ?> คน</span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="beluga-popover-footer">
      <div class="beluga-popover-badge">
        <svg width="13" height="13" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd" />
        </svg>
        <span>Beluga Escrow · ซื้อขายปลอดภัย 100%</span>
      </div>
    </div>
  </div>
</div>

<style>
/* Apple Compact Live Presence Pill in Nav Ribbon */
.beluga-nav-live-pill {
  position: relative;
  display: inline-flex !important;
  align-items: center !important;
  gap: 7px !important;
  background: rgba(16, 185, 129, 0.08) !important;
  border: 1px solid rgba(16, 185, 129, 0.28) !important;
  color: #065f46 !important;
  border-radius: 9999px !important;
  padding: 5px 12px 5px 10px !important;
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
  user-select: none;
  flex-shrink: 0;
  text-decoration: none !important;
  font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, sans-serif !important;
}

.beluga-nav-live-pill:hover,
.beluga-nav-live-pill:focus-visible {
  background: rgba(16, 185, 129, 0.15) !important;
  border-color: rgba(16, 185, 129, 0.45) !important;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
  outline: none;
}

.beluga-live-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6);
  animation: belugaPulseDot 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
  flex-shrink: 0;
}

@keyframes belugaPulseDot {
  0% {
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    transform: scale(0.95);
  }
  70% {
    box-shadow: 0 0 0 7px rgba(16, 185, 129, 0);
    transform: scale(1.05);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    transform: scale(0.95);
  }
}

.beluga-live-text {
  display: inline-flex;
  align-items: baseline;
  gap: 4px;
  font-size: 12px;
  white-space: nowrap;
}

.beluga-live-num {
  font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", monospace;
  font-weight: 800;
  color: #047857;
  letter-spacing: -0.01em;
}

.beluga-live-sub {
  font-size: 11px;
  font-weight: 600;
  opacity: 0.88;
}

/* Apple Refined Frosted Popover Card */
.beluga-live-popover {
  position: fixed !important;
  width: 280px;
  background: rgba(255, 255, 255, 0.96) !important;
  backdrop-filter: blur(24px) saturate(180%);
  -webkit-backdrop-filter: blur(24px) saturate(180%);
  border: 1px solid rgba(0, 0, 0, 0.1) !important;
  border-radius: 16px;
  box-shadow: 0 16px 36px -6px rgba(0, 0, 0, 0.22), 0 0 0 1px rgba(0, 0, 0, 0.05);
  padding: 14px;
  opacity: 0;
  visibility: hidden;
  transform: translateY(6px) scale(0.97);
  transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  z-index: 100000 !important;
  text-align: left;
  cursor: default;
  pointer-events: none;
}

.beluga-live-popover.is-open {
  opacity: 1 !important;
  visibility: visible !important;
  transform: translateY(0) scale(1) !important;
  pointer-events: auto !important;
}

.beluga-popover-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 10px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.06);
}

.beluga-popover-pulse {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: rgba(16, 185, 129, 0.12);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.beluga-popover-title {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.25;
}

.beluga-popover-caption {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}

.beluga-popover-body {
  padding: 10px 0 8px;
}

.beluga-popover-stat-row.total-highlight {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 8px;
  background: rgba(16, 185, 129, 0.07);
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  color: #065f46;
  margin-bottom: 8px;
}

.beluga-popover-stat-row strong {
  font-weight: 800;
}

.beluga-popover-cats {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.beluga-popover-cat-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 5px 8px;
  border-radius: 6px;
  font-size: 12px;
  color: #334155;
  text-decoration: none;
  transition: background 0.15s ease;
}

.beluga-popover-cat-item:hover {
  background: rgba(0, 0, 0, 0.04);
  color: #0284c7;
}

.beluga-popover-cat-item .cat-label {
  font-weight: 500;
}

.beluga-popover-cat-item .cat-count {
  font-weight: 700;
  font-size: 11.5px;
  color: #047857;
  font-family: -apple-system, monospace;
}

.beluga-popover-footer {
  padding-top: 8px;
  border-top: 1px solid rgba(0, 0, 0, 0.06);
}

.beluga-popover-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 600;
  color: #0284c7;
}

@media (max-width: 640px) {
  .beluga-live-popover {
    right: auto;
    left: 0;
    width: 260px;
  }
}
</style>

<script>
/**
 * Global Beluga Traffic Engine
 * Lightweight, synchronized, context-aware presence manager.
 */
window.BelugaTraffic = (function() {
  let latestData = null;
  const callbacks = [];
  let isFetching = false;
  let timer = null;

  async function fetchTraffic() {
    if (document.hidden || isFetching) return;
    isFetching = true;

    // Detect context from current page
    const params = new URLSearchParams();
    const mainEl = document.querySelector('main');
    const listingId = mainEl ? mainEl.getAttribute('data-current-listing-id') : null;
    const catCode = mainEl ? mainEl.getAttribute('data-current-cat-code') : null;

    if (listingId) params.append('listing_id', listingId);
    if (catCode) params.append('cat_code', catCode);

    try {
      const url = '<?= BASE_URL ?>/api/system/live-traffic' + (params.toString() ? ('?' + params.toString()) : '');
      const res = await fetch(url);
      if (!res.ok) return;
      const data = await res.json();
      if (!data || !data.ok) return;

      latestData = data;
      dispatch(data);
    } catch (e) {
      // Gentle fail
    } finally {
      isFetching = false;
    }
  }

  function dispatch(data) {
    // 1. Update nav presence pill
    const totalEl = document.getElementById('navLiveTotalCount');
    const popTotalEl = document.getElementById('popoverTotalCount');
    if (totalEl && data.total_online) {
      totalEl.textContent = Number(data.total_online).toLocaleString('th-TH');
    }
    if (popTotalEl && data.total_online) {
      popTotalEl.textContent = Number(data.total_online).toLocaleString('th-TH') + ' คน';
    }

    // 2. Update category counts in popover
    if (Array.isArray(data.categories)) {
      data.categories.forEach(cat => {
        const catEls = document.querySelectorAll(`[data-popover-cat="${cat.code}"]`);
        catEls.forEach(el => {
          el.textContent = Number(cat.online).toLocaleString('th-TH') + ' คน';
        });
      });
    }

    // 3. Notify page-level listeners (listing detail, category, sell screen)
    callbacks.forEach(fn => {
      try { fn(data); } catch (err) { console.error('Traffic callback err:', err); }
    });
  }

  function init() {
    const pill = document.getElementById('belugaNavLivePill');
    const pop = document.getElementById('belugaLivePopover');

    // Break out of overflow: hidden containers by appending to body
    if (pop && pop.parentElement !== document.body) {
      document.body.appendChild(pop);
    }

    function positionPopover() {
      if (!pill || !pop) return;
      const rect = pill.getBoundingClientRect();
      const popWidth = 280;
      let left = rect.right - popWidth;
      if (left < 10) left = 10;
      if (left + popWidth > window.innerWidth - 10) {
        left = window.innerWidth - popWidth - 10;
      }
      pop.style.top = (rect.bottom + 8) + 'px';
      pop.style.left = left + 'px';
      pop.style.right = 'auto';
    }

    if (pill && pop) {
      pill.addEventListener('mouseenter', function() {
        positionPopover();
        pop.classList.add('is-open');
        pill.setAttribute('aria-expanded', 'true');
      });
      pill.addEventListener('mouseleave', function() {
        setTimeout(() => {
          if (!pop.matches(':hover') && !pill.matches(':hover')) {
            pop.classList.remove('is-open');
            pill.setAttribute('aria-expanded', 'false');
          }
        }, 150);
      });
      pop.addEventListener('mouseleave', function() {
        setTimeout(() => {
          if (!pop.matches(':hover') && !pill.matches(':hover')) {
            pop.classList.remove('is-open');
            pill.setAttribute('aria-expanded', 'false');
          }
        }, 150);
      });

      pill.addEventListener('click', function(e) {
        e.stopPropagation();
        positionPopover();
        const isOpen = pop.classList.toggle('is-open');
        pill.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });

      document.addEventListener('click', function(e) {
        if (!pill.contains(e.target) && !pop.contains(e.target)) {
          pop.classList.remove('is-open');
          pill.setAttribute('aria-expanded', 'false');
        }
      });

      window.addEventListener('scroll', function() {
        if (pop.classList.contains('is-open')) {
          positionPopover();
        }
      }, { passive: true });
      window.addEventListener('resize', function() {
        if (pop.classList.contains('is-open')) {
          positionPopover();
        }
      }, { passive: true });
    }

    // Start polling smoothly (30s interval + pause when tab is inactive)
    fetchTraffic();
    timer = setInterval(fetchTraffic, 30000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  return {
    getData: () => latestData,
    onUpdate: (fn) => {
      callbacks.push(fn);
      if (latestData) fn(latestData);
    },
    refresh: fetchTraffic
  };
})();
</script>
