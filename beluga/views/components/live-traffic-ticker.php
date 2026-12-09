<?php
/**
 * Beluga Apple Live Presence & Real-Time Category Views Ticker
 * Ultra-smooth infinite marquee with live polling (No page refresh needed).
 */
use Beluga\Core\Database;

$tickerDb = Database::i();
$trafficSettings = array_column(
  $tickerDb->all("SELECT key_name, value_text FROM settings WHERE group_name='site' AND key_name LIKE 'traffic_%'"),
  'value_text',
  'key_name'
);

$tickerEnabled = ($trafficSettings['traffic_counter_enabled'] ?? '1') === '1';
if (!$tickerEnabled) return;

$baseCount = (int)($trafficSettings['traffic_base_count'] ?? 1450);
$categories = $tickerDb->all("SELECT id, code, name_th, icon FROM categories WHERE is_enabled=1 ORDER BY sort_order ASC, id ASC LIMIT 8");

$catIcons = [
  'motors' => '🏎️',
  'estates' => '🏢',
  'tech' => '💻',
  'fashion' => '👗',
  'everything' => '💎',
  'home_living' => '🛋️',
  'services' => '💼',
  'auction' => '🔨'
];
?>

<!-- Apple Live Presence Marquee Bar -->
<div id="belugaLiveTickerWrap" class="beluga-live-ticker-wrap" aria-label="สถิติผู้เข้าชมสดเรียลไทม์">
  <div class="beluga-live-ticker-track" id="belugaLiveTickerTrack">
    
    <!-- Track Loop Part 1 -->
    <div class="beluga-live-ticker-content" id="tickerContentA">
      <!-- Total Live Viewers -->
      <div class="ticker-item ticker-item-total">
        <span class="ticker-pulse-dot"></span>
        <span class="ticker-label">กำลังเข้าชมสด:</span>
        <strong class="ticker-num" id="liveTotalCountA"><?= number_format($baseCount) ?></strong>
        <span class="ticker-unit">คนทั่วประเทศ</span>
      </div>

      <span class="ticker-sep">·</span>

      <!-- Dynamic Categories -->
      <?php foreach ($categories as $idx => $c): 
        $icon = !empty($c['icon']) ? $c['icon'] : ($catIcons[$c['code']] ?? '📦');
        $initialCatCount = max(10, (int)round($baseCount * (0.35 / (1 + $idx * 0.4))));
      ?>
        <a href="<?= BASE_URL ?>/categories/<?= htmlspecialchars($c['code']) ?>" class="ticker-item ticker-cat-link">
          <span class="ticker-cat-icon"><?= $icon ?></span>
          <strong class="ticker-num" data-cat-live="<?= htmlspecialchars($c['code']) ?>"><?= number_format($initialCatCount) ?></strong>
          <span class="ticker-label">คนกำลังดู<?= htmlspecialchars($c['name_th']) ?></span>
        </a>
        <span class="ticker-sep">·</span>
      <?php endforeach; ?>

      <!-- Safe Commerce Guarantee Badge -->
      <div class="ticker-item ticker-badge-guarantee">
        <span>🛡️ Beluga Escrow คุ้มครองความปลอดภัย 100%</span>
      </div>
    </div>

    <!-- Track Loop Part 2 (Exact Clone for Infinite Seamless 60fps Loop) -->
    <div class="beluga-live-ticker-content" id="tickerContentB" aria-hidden="true">
      <div class="ticker-item ticker-item-total">
        <span class="ticker-pulse-dot"></span>
        <span class="ticker-label">กำลังเข้าชมสด:</span>
        <strong class="ticker-num" id="liveTotalCountB"><?= number_format($baseCount) ?></strong>
        <span class="ticker-unit">คนทั่วประเทศ</span>
      </div>

      <span class="ticker-sep">·</span>

      <?php foreach ($categories as $idx => $c): 
        $icon = !empty($c['icon']) ? $c['icon'] : ($catIcons[$c['code']] ?? '📦');
        $initialCatCount = max(10, (int)round($baseCount * (0.35 / (1 + $idx * 0.4))));
      ?>
        <a href="<?= BASE_URL ?>/categories/<?= htmlspecialchars($c['code']) ?>" class="ticker-item ticker-cat-link">
          <span class="ticker-cat-icon"><?= $icon ?></span>
          <strong class="ticker-num" data-cat-live-b="<?= htmlspecialchars($c['code']) ?>"><?= number_format($initialCatCount) ?></strong>
          <span class="ticker-label">คนกำลังดู<?= htmlspecialchars($c['name_th']) ?></span>
        </a>
        <span class="ticker-sep">·</span>
      <?php endforeach; ?>

      <div class="ticker-item ticker-badge-guarantee">
        <span>🛡️ Beluga Escrow คุ้มครองความปลอดภัย 100%</span>
      </div>
    </div>

  </div>
</div>

<style>
.beluga-live-ticker-wrap {
  width: 100%;
  background: rgba(15, 23, 42, 0.94);
  backdrop-filter: blur(16px) saturate(180%);
  -webkit-backdrop-filter: blur(16px) saturate(180%);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  height: 38px;
  overflow: hidden;
  position: relative;
  z-index: 30;
  display: flex;
  align-items: center;
}

.beluga-live-ticker-track {
  display: flex;
  width: max-content;
  will-change: transform;
  animation: belugaLiveMarquee 42s linear infinite;
}

.beluga-live-ticker-track:hover {
  animation-play-state: paused;
}

@keyframes belugaLiveMarquee {
  0% { transform: translate3d(0, 0, 0); }
  100% { transform: translate3d(-50%, 0, 0); }
}

.beluga-live-ticker-content {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 0 12px;
  white-space: nowrap;
}

.ticker-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 600;
  color: #e2e8f0;
  text-decoration: none;
  transition: color 0.15s ease;
}

.ticker-item-total {
  background: rgba(16, 185, 129, 0.12);
  border: 1px solid rgba(16, 185, 129, 0.3);
  padding: 3px 10px;
  border-radius: 999px;
  color: #34d399;
}

.ticker-pulse-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  box-shadow: 0 0 8px #10b981;
  animation: pulse 1.6s infinite ease-in-out;
}

.ticker-cat-link:hover {
  color: #38bdf8;
}

.ticker-cat-icon {
  font-size: 13px;
}

.ticker-num {
  font-family: var(--font-mono, monospace);
  font-weight: 800;
  color: #ffffff;
  transition: all 0.3s ease;
}

.ticker-item-total .ticker-num {
  color: #34d399;
  font-size: 13px;
}

.ticker-unit {
  font-size: 11px;
  opacity: 0.8;
}

.ticker-sep {
  color: rgba(255, 255, 255, 0.2);
  font-weight: 800;
}

.ticker-badge-guarantee {
  background: rgba(0, 113, 227, 0.12);
  border: 1px solid rgba(0, 113, 227, 0.25);
  padding: 3px 10px;
  border-radius: 999px;
  color: #93c5fd;
  font-size: 11px;
}
</style>

<script>
(function() {
  let isUpdating = false;

  async function fetchLiveTrafficData() {
    if (document.hidden || isUpdating) return;
    isUpdating = true;
    try {
      const res = await fetch('<?= BASE_URL ?>/api/system/live-traffic');
      if (!res.ok) return;
      const data = await res.json();
      if (!data || !data.ok) return;

      const total = data.total_online;
      const formattedTotal = Number(total).toLocaleString('th-TH');

      const elTotA = document.getElementById('liveTotalCountA');
      const elTotB = document.getElementById('liveTotalCountB');
      if (elTotA) elTotA.textContent = formattedTotal;
      if (elTotB) elTotB.textContent = formattedTotal;

      if (Array.isArray(data.categories)) {
        data.categories.forEach(cat => {
          const formattedCat = Number(cat.online).toLocaleString('th-TH');
          document.querySelectorAll(`[data-cat-live="${cat.code}"]`).forEach(el => {
            el.textContent = formattedCat;
          });
          document.querySelectorAll(`[data-cat-live-b="${cat.code}"]`).forEach(el => {
            el.textContent = formattedCat;
          });
        });
      }
    } catch (e) {
      // Silent fail on network blip
    } finally {
      isUpdating = false;
    }
  }

  // Poll live count smoothly without overloading server (30s interval + pause on inactive tab)
  setInterval(fetchLiveTrafficData, 30000);
})();
</script>
