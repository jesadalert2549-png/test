<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();

// Fetch all dynamic settings
$settingsRows = $db->all("SELECT key_name, value_text FROM settings WHERE group_name='site'");
$settings = array_column($settingsRows, 'value_text', 'key_name');

$logoAsset = $db->one("SELECT file_path FROM site_assets WHERE asset_key='site_logo' AND is_active=1");
$heroAsset = $db->one("SELECT file_path FROM site_assets WHERE asset_key='homepage_hero' AND is_active=1");
$bannerAsset = $db->one("SELECT file_path FROM site_assets WHERE asset_key='homepage_banner' AND is_active=1");

$siteName = !empty($settings['site_name']) ? $settings['site_name'] : 'Beluga.com';
$tagline = !empty($settings['site_tagline']) ? $settings['site_tagline'] : 'ศูนย์รวมมหาตลาดครบวงจร อสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง';

// Top Announcement Bar settings
$announcementEnabled = !empty($settings['announcement_enabled']) && $settings['announcement_enabled'] !== '0';
$announcementText = !empty($settings['announcement_text']) ? $settings['announcement_text'] : '🎉 ยินดีต้อนรับสู่อาณาจักร Beluga ซื้อขายปลอดภัย โปร่งใส ตรวจสอบได้';
$announcementLink = !empty($settings['announcement_link']) ? $settings['announcement_link'] : '/packages';
$announcementBg = !empty($settings['announcement_bg']) ? $settings['announcement_bg'] : 'linear-gradient(90deg, var(--c-primary) 0%, #00c6ff 100%)';

// Active categories & real stats
$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");
$catCounts = [];
foreach ($cats as $c) {
  $catCounts[$c['code']] = (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=? AND status='active'", [$c['id']]);
}

$totalListingCount = (int)$db->val("SELECT COUNT(*) FROM listings WHERE status='active'");
$totalUserCount = (int)$db->val("SELECT COUNT(*) FROM users WHERE status='active'");
$verifiedSellerCount = (int)$db->val("SELECT COUNT(DISTINCT user_id) FROM user_verifications WHERE status='approved'");
$categoryAttributeCount = (int)$db->val(
  "SELECT COUNT(*) FROM category_attributes WHERE category_id IN (SELECT id FROM categories WHERE is_enabled=1)"
);
$categoryAttributes = [];
foreach ($db->all(
  "SELECT category_id, attr_label FROM category_attributes WHERE category_id IN (SELECT id FROM categories WHERE is_enabled=1) ORDER BY sort_order, id"
) as $attribute) {
  $categoryAttributes[(int)$attribute['category_id']][] = $attribute['attr_label'];
}
foreach ($cats as $c) {
  $asset = $db->one("SELECT file_path FROM site_assets WHERE asset_key=? AND is_active=1", ['category_' . $c['code']]);
  $catAssets[$c['code']] = $asset['file_path'] ?? null;
}

// Collect gallery images for category bento cards auto-slide
$catGalleryMap = [];
$catImagesQuery = $db->all("
  SELECT c.code, COALESCE(NULLIF(li.file_path, ''), li.image_url) AS img_url
  FROM listing_images li
  JOIN listings l ON l.id = li.listing_id
  JOIN categories c ON c.id = l.category_id
  WHERE l.status = 'active' AND (li.file_path IS NOT NULL OR li.image_url IS NOT NULL)
  ORDER BY li.is_cover DESC, l.boosted_at DESC, l.id DESC
");
foreach ($catImagesQuery as $ciRow) {
  $cCode = $ciRow['code'];
  $rawImg = trim((string)$ciRow['img_url']);
  if ($rawImg === '') continue;
  if (!preg_match('#^https?://#i', $rawImg)) {
    $rawImg = BASE_URL . '/' . ltrim($rawImg, '/');
  }
  if (!isset($catGalleryMap[$cCode])) {
    $catGalleryMap[$cCode] = [];
  }
  if (!in_array($rawImg, $catGalleryMap[$cCode], true) && count($catGalleryMap[$cCode]) < 6) {
    $catGalleryMap[$cCode][] = $rawImg;
  }
}

// Recommended & All Active Listings (Real DB)
$allListings = $db->all(
  "SELECT l.id, l.category_id, l.title, l.price, l.province, l.attrs_json, l.boosted_at, l.published_at, l.owner_name,
          l.video_embed_url, l.video_path, l.video_url, l.video_type,
          c.code AS cat_code, c.name_th AS cat_name,
          li.file_path, li.image_url, li.thumb_url,
          limg.all_gallery_images,
          u.first_name, u.last_name, u.avatar_path,
          v.user_id AS verified_seller_id
   FROM listings l
   JOIN categories c ON c.id=l.category_id
   JOIN users u ON u.id=l.user_id
   LEFT JOIN listing_images li ON li.listing_id=l.id AND li.is_cover=1
   LEFT JOIN (
     SELECT listing_id, GROUP_CONCAT(COALESCE(file_path, image_url, thumb_url) ORDER BY is_cover DESC, sort_order ASC, id ASC SEPARATOR '||') AS all_gallery_images
     FROM listing_images
     GROUP BY listing_id
   ) limg ON limg.listing_id=l.id
   LEFT JOIN (SELECT user_id, MAX(reviewed_at) AS reviewed_at FROM user_verifications
              WHERE status='approved' GROUP BY user_id) v ON v.user_id=l.user_id
   WHERE l.status='active'
   ORDER BY l.boosted_at DESC, l.published_at DESC LIMIT 40"
);
$feat = array_slice($allListings, 0, 8);

$userFavIds = [];
if (Auth::check()) {
  $userFavIds = array_column(
    $db->all("SELECT listing_id FROM listing_favorites WHERE user_id = ?", [Auth::id()]),
    'listing_id'
  );
}

// Navigation menu
$menu = $db->all(
  "SELECT n.label, n.url FROM nav_items n
   JOIN nav_menus m ON m.id=n.menu_id
   WHERE m.slug='header' AND n.is_visible=1
     AND (n.permission_code IS NULL)
   ORDER BY n.sort_order"
);

// Homepage Sections from Visual Builder
$sections = $db->all(
  "SELECT * FROM homepage_sections WHERE is_visible=1 ORDER BY sort_order ASC"
);
foreach ($sections as &$sec) {
  $sec['config'] = json_decode((string)$sec['config_json'], true) ?: [];
}
unset($sec);

$title = $siteName . ' — ' . $tagline;
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>

<main class="marketplace-main" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">

  <?php if ($sections): ?>
    <!-- DYNAMIC HOMEPAGE SECTIONS FROM VISUAL BUILDER -->
    <?php foreach ($sections as $s): 
      $cfg = $s['config'];
      $type = $s['component_type'];
    ?>
      <?php if ($type === 'hero'): ?>
        <!-- Apple Keynote Style Hero Section -->
        <section class="apple-hero-keynote">
          <div class="apple-hero-tag">
            <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--apple-blue);animation:pulse 2s infinite;"></span>
            <span><?= number_format($totalListingCount) ?> รายการคุณภาพพร้อมส่งมอบ</span>
          </div>
          
          <h1 class="apple-hero-headline">
            ศูนย์รวมมหาตลาดครบวงจร<br>
            <span class="apple-hero-headline-gradient">อสังหาฯ ยานยนต์ ไอที และสินค้าพรีเมียม</span>
          </h1>
          
          <p class="apple-hero-sub">
            สัมผัสประสบการณ์ซื้อขายระดับพรีเมียม ปลอดภัย โปร่งใส ค้นหาและเปรียบเทียบสเปกได้ง่ายดายในที่เดียว
          </p>

          <form action="<?= BASE_URL ?>/search" method="get" class="apple-search-pill" style="max-width:680px;margin:0 auto 20px;padding:6px 8px 6px 20px;background:#ffffff;box-shadow:0 8px 24px rgba(0,0,0,0.06);border:1px solid rgba(0,0,0,0.08);">
            <select name="category" class="input" style="width:140px;border:none;background:transparent;font-weight:600;font-size:13px;color:#1d1d1f;cursor:pointer;">
              <option value="0">ทุกหมวดหมู่</option>
              <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['name_th']) ?></option>
              <?php endforeach; ?>
            </select>
            <span style="color:#cbd5e1;">|</span>
            <input type="text" name="q" placeholder="ค้นหารถยนต์, คอนโด, MacBook, iPhone, Rolex..." class="input" style="flex:1;border:none;background:transparent;padding-left:12px;font-size:14px;">
            <button type="submit" class="btn-apple-primary" style="padding:10px 24px;border-radius:9999px;">
              <span>⌕</span> ค้นหา
            </button>
          </form>

          <div class="kingdom-popular" style="margin-top:16px;">
            <span style="color:#86868b;font-size:12px;font-weight:600;">ค้นหายอดนิยม:</span>
            <a href="<?= BASE_URL ?>/search?q=คอนโดติด BTS" class="apple-category-item" style="display:inline-flex;">คอนโดติด BTS</a>
            <a href="<?= BASE_URL ?>/search?q=รถไฟฟ้า มือสอง" class="apple-category-item" style="display:inline-flex;">รถไฟฟ้า EV</a>
            <a href="<?= BASE_URL ?>/search?q=iPhone 16 Pro Max" class="apple-category-item" style="display:inline-flex;">iPhone 16 Pro Max</a>
            <a href="<?= BASE_URL ?>/search?q=Rolex" class="apple-category-item" style="display:inline-flex;">Rolex</a>
          </div>
        </section>

      <?php elseif ($type === 'category_grid'): ?>
        <!-- Bento Grid Main Market Realms -->
        <section class="kingdom-section mb-6">
          <div class="kingdom-section-head mb-4">
            <div>
              <h2>เลือกอาณาจักรหมวดหมู่</h2>
              <p class="muted">เริ่มต้นสำรวจตลาดเฉพาะของคุณ พร้อมตัวกรองและข้อมูลสเปก</p>
            </div>
            <span class="kingdom-count"><?= count($cats) ?> หมวดหมู่ที่เปิด <b>•</b> <?= $categoryAttributeCount ?> ฟิลด์สเปก</span>
          </div>

          <div class="kingdom-bento">
            <?php 
              $catColors = [
                'motors' => ['icon' => '🏎️', 'color' => 'var(--c-primary)', 'bg' => 'rgba(240,247,255,0.55)'],
                'estates' => ['icon' => '🏢', 'color' => 'var(--c-success)', 'bg' => 'rgba(240,253,244,0.55)'],
                'tech' => ['icon' => '💻', 'color' => 'var(--c-primary)', 'bg' => 'rgba(240,247,255,0.55)'],
                'fashion' => ['icon' => '👗', 'color' => 'var(--c-seller)', 'bg' => 'rgba(255,247,237,0.55)'],
                'home_living' => ['icon' => '🛋️', 'color' => 'var(--c-primary)', 'bg' => 'rgba(240,247,255,0.55)'],
                'beauty_health' => ['icon' => '💄', 'color' => 'var(--c-danger)', 'bg' => 'rgba(255,241,242,0.55)'],
                'food_beverage' => ['icon' => '🍱', 'color' => 'var(--c-warning)', 'bg' => 'rgba(254,243,199,0.55)'],
                'mom_baby' => ['icon' => '🧸', 'color' => 'var(--c-seller)', 'bg' => 'rgba(255,247,237,0.55)'],
                'sports_travel' => ['icon' => '⛺', 'color' => 'var(--c-success)', 'bg' => 'rgba(240,253,244,0.55)'],
                'everything' => ['icon' => '💎', 'color' => 'var(--c-seller)', 'bg' => 'rgba(255,247,237,0.55)'],
              ];
            ?>
            <?php foreach ($cats as $c): 
              $theme = $catColors[$c['code']] ?? ['icon' => (!empty($c['icon']) ? $c['icon'] : '📦'), 'color' => 'var(--c-primary)', 'bg' => '#ffffff'];
            ?>
              <?php
                $kingdomClass = 'kingdom-' . Security::e($c['code']);
                $titles = [
                  'estates' => ['Beluga Estates', 'อสังหาริมทรัพย์', 'สำรวจประกาศบ้าน คอนโด และที่ดิน', 'เข้าสู่หมวดอสังหาฯ'],
                  'motors' => ['Beluga Motors', 'รถยนต์ & ยานยนต์', 'สำรวจรถยนต์และยานยนต์', 'เข้าสู่หมวดรถยนต์'],
                  'tech' => ['Beluga Tech', 'อิเล็กทรอนิกส์ & ไอที', 'คอมพิวเตอร์ มือถือ แกดเจ็ต', 'เข้าสู่หมวดไอที'],
                  'fashion' => ['Beluga Fashion', 'แฟชั่น & เครื่องแต่งกาย', 'เสื้อผ้า รองเท้า กระเป๋า นาฬิกา', 'เข้าสู่หมวดแฟชั่น'],
                  'home_living' => ['Beluga Home', 'บ้าน & การอยู่อาศัย', 'เฟอร์นิเจอร์ ของแต่งบ้าน เครื่องใช้ไฟฟ้า', 'เข้าสู่หมวดบ้าน'],
                  'beauty_health' => ['Beluga Beauty', 'ความงาม & สุขภาพ', 'สกินแคร์ เครื่องสำอาง อาหารเสริม', 'เข้าสู่หมวดความงาม'],
                  'food_beverage' => ['Beluga Food', 'อาหาร & เครื่องดื่ม', 'อาหารแห้ง ขนม เครื่องดื่ม วัตถุดิบ', 'เข้าสู่หมวดอาหาร'],
                  'mom_baby' => ['Beluga Kids', 'แม่และเด็ก & ของเล่น', 'ของใช้เด็ก นมผง ของเล่นเสริมพัฒนาการ', 'เข้าสู่หมวดแม่และเด็ก'],
                  'sports_travel' => ['Beluga Sports', 'กีฬา & การเดินทาง', 'อุปกรณ์กีฬา แคมป์ปิ้ง กระเป๋าเดินทาง', 'เข้าสู่หมวดกีฬา'],
                  'everything' => ['Beluga Everything', 'ตลาดสรรพสิ่ง', 'ค้นหาสินค้าหลากหลายประเภท', 'สำรวจสรรพสิ่ง'],
                ];
                $titleInfo = $titles[$c['code']] ?? ['Beluga ' . $c['name_en'], $c['name_th'], 'ยืนยันตัวตนผู้ขาย', 'เข้าสู่หมวดหมู่'];
                $assetPath = $catAssets[$c['code']] ?? null;
                $isVideo = $assetPath && preg_match('/\.(mp4|webm|mov)$/i', (string)$assetPath);
                
                // Assemble category image list for auto-slide
                $cGallery = $catGalleryMap[$c['code']] ?? [];
                if ($assetPath && !$isVideo) {
                  $mainAssetUrl = preg_match('#^https?://#i', $assetPath) ? $assetPath : (BASE_URL . '/' . ltrim($assetPath, '/'));
                  if (!in_array($mainAssetUrl, $cGallery, true)) {
                    array_unshift($cGallery, $mainAssetUrl);
                  }
                }
                $hasMultiImages = count($cGallery) > 1 && !$isVideo;
              ?>
              <a href="<?= BASE_URL ?>/categories/<?= Security::e($c['code']) ?>" class="kingdom-card <?= $kingdomClass ?>">
                <div class="kingdom-card-media">
                  <?php if ($isVideo): ?>
                    <video src="<?= BASE_URL ?>/<?= Security::e($assetPath) ?>" autoplay loop muted playsinline preload="auto" class="kingdom-video-loop"></video>
                    <span class="kingdom-media-badge">▶ Video Loop</span>
                  <?php elseif ($hasMultiImages): ?>
                    <div class="kingdom-card-cycler" data-category-cycler="true">
                      <?php foreach ($cGallery as $cgIdx => $cgImg): ?>
                        <img src="<?= Security::e($cgImg) ?>" alt="<?= Security::e($titleInfo[1]) ?>" class="kingdom-cycler-img <?= $cgIdx === 0 ? 'is-active' : '' ?>" loading="lazy">
                      <?php endforeach; ?>
                      <div class="kingdom-cycler-dots" aria-hidden="true">
                        <?php foreach ($cGallery as $cgIdx => $cgImg): ?>
                          <span class="kingdom-cycler-dot <?= $cgIdx === 0 ? 'is-active' : '' ?>"></span>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php elseif (!empty($cGallery[0])): ?>
                    <img src="<?= Security::e($cGallery[0]) ?>" alt="<?= Security::e($titleInfo[1]) ?>" loading="lazy">
                  <?php elseif ($assetPath): ?>
                    <img src="<?= BASE_URL ?>/<?= Security::e($assetPath) ?>" alt="<?= Security::e($titleInfo[1]) ?>" loading="lazy">
                  <?php else: ?>
                    <div class="kingdom-card-placeholder"><?= $theme['icon'] ?></div>
                  <?php endif ?>
                  <span class="kingdom-glass-label"><?= $theme['icon'] ?> <?= Security::e($c['name_th']) ?></span>
                  
                  <div class="kingdom-media-title-overlay">
                    <span><?= Security::e($titleInfo[0]) ?></span>
                    <h3><?= Security::e($titleInfo[1]) ?></h3>
                  </div>
                </div>
                <div class="kingdom-card-body">
                  <div class="kingdom-card-title-row">
                    <span class="muted" style="font-size: 11px;">พบ <?= $catCounts[$c['code']] ?? 0 ?> รายการในหมวดนี้</span>
                    <span class="kingdom-card-count"><?= $catCounts[$c['code']] ?? 0 ?> รายการ</span>
                  </div>
                  <p>ศูนย์รวม<?= Security::e($c['name_th']) ?> พร้อมค้นหาตามสเปกและฟิลเตอร์เฉพาะ</p>
                  <?php if (!empty($categoryAttributes[(int)$c['id']])): ?>
                    <div class="kingdom-card-pills">
                      <?php foreach (array_slice($categoryAttributes[(int)$c['id']], 0, 3) as $attributeLabel): ?>
                        <span><?= Security::e($attributeLabel) ?></span>
                      <?php endforeach ?>
                    </div>
                  <?php endif ?>
                  <div class="kingdom-card-foot">
                    <span class="kingdom-verified"><?= Security::e($titleInfo[2]) ?></span>
                    <strong><?= Security::e($titleInfo[3]) ?> <b>↗</b></strong>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>

          <div class="kingdom-expand-grid">
            <a href="<?= BASE_URL ?>/search?category=work"><span>💼</span><strong>งาน &amp; ฟรีแลนซ์</strong><b>→</b></a>
            <a href="<?= BASE_URL ?>/search?category=business"><span>🏪</span><strong>ธุรกิจ &amp; แฟรนไชส์</strong><b>→</b></a>
            <a href="<?= BASE_URL ?>/search?category=b2b"><span>⚙️</span><strong>เครื่องจักร &amp; B2B</strong><b>→</b></a>
            <a href="<?= BASE_URL ?>/search?category=pet"><span>🌾</span><strong>สัตว์เลี้ยง &amp; เกษตร</strong><b>→</b></a>
          </div>
        </section>

      <?php elseif ($type === 'featured_listings'): ?>
        <!-- Daily Recommended Items (Featured) -->
        <section class="kingdom-trending mb-6">
          <div class="kingdom-trending-head mb-4">
            <div>
              <h2>รายการยอดนิยมล่าสุดทั่วอาณาจักร</h2>
              <p class="muted">ประกาศออนไลน์ล่าสุดจากผู้ขายในแต่ละหมวดหมู่</p>
            </div>
            <div class="kingdom-tabs" role="tablist" aria-label="กรองรายการยอดนิยม">
              <button type="button" class="active" data-filter="all">ทั้งหมด</button>
              <button type="button" data-filter="estates">อสังหาฯ</button>
              <button type="button" data-filter="motors">รถยนต์</button>
              <button type="button" data-filter="tech">มือถือ</button>
              <button type="button" data-filter="everything">สรรพสิ่ง</button>
            </div>
          </div>

          <div class="kingdom-trending-grid">
            <?php foreach ($feat as $f): 
              $cardItem = $f;
              $cardCategory = [
                'name_th' => $f['cat_name'],
                'code' => $f['cat_code'],
              ];
              $cardFavorites = $userFavIds;
              include BELUGA_ROOT . '/views/components/listing-card.php';
            endforeach; if (!$feat): ?>
              <div class="glass panel kingdom-empty" style="grid-column:1/-1;text-align:center;padding:var(--sp-6);">
                <p class="muted">ยังไม่มีรายการประกาศแนะนำ — เริ่มลงประกาศคนแรกได้ทันที</p>
                <a class="btn btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศขาย</a>
              </div>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($type === 'discovery_showcase' || $type === 'cta_banner'): ?>
        <!-- Beluga All-in-One Curated Discovery Realm (Replaces cta_banner) -->
        <section class="beluga-discovery-realm mb-8" id="belugaDiscoveryRealm">
          <div class="discovery-header mb-4">
            <div>
              <div class="discovery-header-tag">
                <span class="apple-live-pulse-dot"></span>
                <span>รวมทุกสิ่งในอาณาจักร</span>
              </div>
              <h2 class="discovery-title">เลือกสรรทุกสิ่งในที่เดียว (All-in-One Showcase)</h2>
              <p class="muted">สำหรับคนชอบสไลด์ดูเพลินๆ ไม่ต้องพิมพ์ค้นหา ไม่ต้องกดเปลี่ยนหมวดให้เสียเวลา ปัดเลื่อนดูไอเทมที่ถูกใจได้ทันที</p>
            </div>
            <div class="discovery-header-action">
              <span class="discovery-live-badge">
                🔥 กำลังมีผู้เลือกชมสด <strong id="discoveryLiveBrowsers"><?= max(140, 310 + ($totalListingCount * 8)) ?></strong> คน
              </span>
            </div>
          </div>

          <!-- Fast Instant Filter Chips Strip -->
          <div class="discovery-filter-strip-wrap mb-4">
            <div class="discovery-filter-strip" id="discoveryFilterStrip" role="tablist" aria-label="กรองสินค้าทันใจ">
              <button type="button" class="discovery-pill active" data-discovery-filter="all" onclick="filterDiscovery('all', this)">✨ รวมทุกหมวด (<?= count($allListings) ?>)</button>
              <?php 
                $fCatLabels = [
                  'motors' => '🏎️ ยานยนต์ & รถหรู',
                  'estates' => '🏢 คอนโด & บ้านหรู',
                  'tech' => '💻 สมาร์ตโฟน & ไอที',
                  'everything' => '💎 สรรพสิ่ง & แบรนด์เนม',
                  'sports_travel' => '⛺ กีฬา & แคมป์ปิ้ง'
                ];
                foreach ($fCatLabels as $fCode => $fLabel):
                  $fMatches = count(array_filter($allListings, fn($itm) => ($itm['cat_code'] ?? '') === $fCode));
                  if ($fMatches <= 0) continue;
              ?>
                <button type="button" class="discovery-pill" data-discovery-filter="<?= $fCode ?>" onclick="filterDiscovery('<?= $fCode ?>', this)">
                  <?= $fLabel ?> (<?= $fMatches ?>)
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 1. Horizontal Swipe Slider ("สไลด์เลื่อนหาเอาในนี้เผื่อถูกใจ") -->
          <div class="discovery-carousel-container mb-6">
            <div class="discovery-carousel-header mb-2">
              <span style="font-size:13px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:6px;">
                <span>👉</span> สไลด์เลื่อนชมรายการแนะนำ (ปัดนิ้วโป้งดูรูปใน Card ได้เลย)
              </span>
              <div class="discovery-carousel-controls">
                <button type="button" class="discovery-carousel-arrow prev" onclick="scrollDiscoveryTrack(-1)" aria-label="เลื่อนซ้าย">‹</button>
                <button type="button" class="discovery-carousel-arrow next" onclick="scrollDiscoveryTrack(1)" aria-label="เลื่อนขวา">›</button>
              </div>
            </div>

            <div class="discovery-carousel-track" id="discoveryTrack">
              <?php foreach ($allListings as $item): 
                $cardItem = $item;
                $cardCategory = [
                  'name_th' => $item['cat_name'],
                  'code' => $item['cat_code'],
                ];
                $cardFavorites = $userFavIds;
              ?>
                <div class="discovery-slide-item" data-category-code="<?= Security::e($item['cat_code']) ?>">
                  <?php include BELUGA_ROOT . '/views/components/listing-card.php'; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 2. Grid Overview -->
          <div class="row spread mb-3" style="align-items:center;">
            <span style="font-size:13px;font-weight:700;color:#1e293b;">📌 รายการคัดสรรทั้งหมดในมุมมองกริด</span>
            <span class="muted" style="font-size:12px;">รองรับการปัดนิ้วโป้งดูรูปภาพได้ทุกการ์ด</span>
          </div>

          <div class="kingdom-listing-grid" id="discoveryGrid">
            <?php foreach ($allListings as $item): 
              $cardItem = $item;
              $cardCategory = [
                'name_th' => $item['cat_name'],
                'code' => $item['cat_code'],
              ];
              $cardFavorites = $userFavIds;
            ?>
              <div class="discovery-grid-item" data-category-code="<?= Security::e($item['cat_code']) ?>">
                <?php include BELUGA_ROOT . '/views/components/listing-card.php'; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

      <?php elseif ($type === 'rich_text'): ?>
        <!-- Rich Text Block -->
        <section class="glass panel squircle mb-6">
          <div style="line-height:1.7;">
            <?= $cfg['html'] ?? '' ?>
          </div>
        </section>
      <?php endif; ?>

    <?php endforeach; ?>

  <?php endif; ?>

</main>

<footer class="kingdom-footer">
  <div class="kingdom-footer-inner">
    <div class="kingdom-footer-brand">
      <span class="kingdom-footer-mark">🐋</span>
      <div><strong>Beluga.com</strong><span>เบลูก้า • อาณาจักรซื้อขาย</span></div>
    </div>
    <div class="kingdom-footer-links">
      <div><strong>อาณาจักรหลัก</strong><a href="<?= BASE_URL ?>/categories/estates">อสังหาริมทรัพย์</a><a href="<?= BASE_URL ?>/categories/motors">รถยนต์ &amp; มอเตอร์</a><a href="<?= BASE_URL ?>/categories/tech">มือถือ &amp; ไอที</a><a href="<?= BASE_URL ?>/categories/everything">สรรพสิ่ง</a></div>
      <div><strong>Beluga</strong><a href="<?= BASE_URL ?>/packages">แพ็กเกจร้านค้า</a><a href="<?= BASE_URL ?>/dashboard/new-listing">ลงประกาศขาย</a><a href="<?= BASE_URL ?>/search">ค้นหารายการ</a></div>
      <div><strong>ศูนย์ช่วยเหลือ</strong><a href="<?= BASE_URL ?>/search">ค้นหาข้อมูล</a><a href="<?= BASE_URL ?>/packages">แพ็กเกจและบริการ</a><a href="<?= BASE_URL ?>/dashboard">ศูนย์ผู้ใช้</a></div>
    </div>
  </div>
  <div class="kingdom-footer-bottom">© <?= date('Y') ?> <?= Security::e($siteName) ?> — Universal Marketplace Empire.</div>
</footer>

<?php 
// Include iOS 27 Fluid Auth Modal component
require_once BELUGA_ROOT . '/views/auth/modal.php'; 
?>
<?php if (!Auth::check() && (!empty($_GET['auth']) || !empty($_GET['login']) || !empty($_GET['invite']))): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  openAuthModal('<?= !empty($_GET['invite']) ? 'invite' : (!empty($_GET['register']) ? 'register' : 'login') ?>');
});
</script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.kingdom-tabs button').forEach(button => {
    button.addEventListener('click', () => {
      document.querySelectorAll('.kingdom-tabs button').forEach(b => b.classList.remove('active'));
      button.classList.add('active');
      const filter = button.dataset.filter;
      document.querySelectorAll('.kingdom-listing-card').forEach(card => {
        card.style.display = filter === 'all' || card.dataset.category === filter ? '' : 'none';
      });
    });
  });

  // Real-time Platform Counter Animation & Live Polling
  function animateValue(el, start, end, duration = 800) {
    if (!el || start === end) return;
    const range = end - start;
    const startTime = performance.now();
    function update(now) {
      const elapsed = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      // Ease out cubic
      const ease = 1 - Math.pow(1 - progress, 3);
      const current = Math.round(start + range * ease);
      el.textContent = current.toLocaleString('th-TH');
      if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
  }

  async function pollPlatformStats() {
    try {
      const res = await fetch(BELUGA_BASE + '/api/homepage/stats');
      if (!res.ok) return;
      const data = await res.json();
      if (!data || !data.ok) return;

      const userEl = document.getElementById('statUsers');
      const listingEl = document.getElementById('statListings');
      const verifiedEl = document.getElementById('statVerified');

      if (userEl && typeof data.users === 'number') {
        const cur = parseInt(userEl.textContent.replace(/,/g, ''), 10) || 0;
        if (cur !== data.users) animateValue(userEl, cur, data.users);
      }
      if (listingEl && typeof data.listings === 'number') {
        const cur = parseInt(listingEl.textContent.replace(/,/g, ''), 10) || 0;
        if (cur !== data.listings) animateValue(listingEl, cur, data.listings);
      }
      if (verifiedEl && typeof data.verified_sellers === 'number') {
        const cur = parseInt(verifiedEl.textContent.replace(/,/g, ''), 10) || 0;
        if (cur !== data.verified_sellers) animateValue(verifiedEl, cur, data.verified_sellers);
      }
    } catch (_) {}
  }

  // Poll every 10 seconds for real-time live count updates
  setInterval(pollPlatformStats, 10000);
});

// Discovery Realm Instant Filtering & Track Scrolling
function filterDiscovery(code, btn) {
  document.querySelectorAll('#discoveryFilterStrip .discovery-pill').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');

  const slides = document.querySelectorAll('#discoveryTrack .discovery-slide-item');
  const gridItems = document.querySelectorAll('#discoveryGrid .discovery-grid-item');

  slides.forEach(item => {
    const itemCat = item.getAttribute('data-category-code');
    const show = (code === 'all' || itemCat === code);
    item.style.display = show ? 'block' : 'none';
  });

  gridItems.forEach(item => {
    const itemCat = item.getAttribute('data-category-code');
    const show = (code === 'all' || itemCat === code);
    item.style.display = show ? 'block' : 'none';
  });

  const track = document.getElementById('discoveryTrack');
  if (track) track.scrollTo({ left: 0, behavior: 'smooth' });
}

function scrollDiscoveryTrack(dir) {
  const track = document.getElementById('discoveryTrack');
  if (!track) return;
  const cardWidth = 300;
  track.scrollBy({ left: dir * cardWidth * 1.3, behavior: 'smooth' });
}

// Category Bento Cards Auto-Cycler (Image Slideshow & Smooth Loop)
(function() {
  function initCategoryBentoCyclers() {
    const cyclers = document.querySelectorAll('.kingdom-card-cycler');
    if (!cyclers.length) return;

    cyclers.forEach((container, cardIndex) => {
      const images = container.querySelectorAll('.kingdom-cycler-img');
      const dots = container.querySelectorAll('.kingdom-cycler-dot');
      if (images.length <= 1) return;

      let curIdx = 0;
      let timer = null;
      let isVisible = true;
      let isHovered = false;

      function step() {
        if (!isVisible || isHovered) return;
        curIdx = (curIdx + 1) % images.length;
        images.forEach((img, i) => img.classList.toggle('is-active', i === curIdx));
        dots.forEach((dot, i) => dot.classList.toggle('is-active', i === curIdx));
      }

      // Stagger intervals between cards (3.6s, 4.2s, 4.8s) so they transition naturally
      const intervalTime = 3600 + (cardIndex % 3) * 600;

      function startTimer() {
        if (timer) clearInterval(timer);
        timer = setInterval(step, intervalTime);
      }

      startTimer();

      // Pause on hover (desktop)
      const parentCard = container.closest('.kingdom-card');
      if (parentCard) {
        parentCard.addEventListener('mouseenter', () => { isHovered = true; });
        parentCard.addEventListener('mouseleave', () => { isHovered = false; });
      }

      // IntersectionObserver for mobile performance and battery conservation
      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            isVisible = entry.isIntersecting;
          });
        }, { threshold: 0.1 });
        observer.observe(container);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCategoryBentoCyclers);
  } else {
    initCategoryBentoCyclers();
  }
})();
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
