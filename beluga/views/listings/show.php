<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();
$id = (int)($id ?? 0);

$l = $db->one(
  "SELECT l.*, u.first_name, u.last_name, u.email, u.phone, u.created_at AS member_since,
          c.name_th AS category, c.code AS cat_code, v.user_id AS verified_seller_id
   FROM listings l
   JOIN users u ON u.id = l.user_id
   JOIN categories c ON c.id = l.category_id
   LEFT JOIN (SELECT user_id, MAX(reviewed_at) AS reviewed_at FROM user_verifications
              WHERE status='approved' GROUP BY user_id) v ON v.user_id=l.user_id
   WHERE l.id = ? AND l.status = 'active'",
  [$id]
);

if (!$l) {
  http_response_code(404);
  require BELUGA_ROOT . '/views/errors/404.php';
  exit;
}

$db->q("UPDATE listings SET view_count = view_count + 1 WHERE id = ?", [$id]);
$isFavorite = Auth::check() && (int)$l['user_id'] !== Auth::id()
  ? (bool)$db->val('SELECT 1 FROM listing_favorites WHERE user_id=? AND listing_id=?', [Auth::id(), $id])
  : false;

$attrs = json_decode((string)$l['attrs_json'], true) ?: [];
$attrRows = $db->all("SELECT * FROM category_attributes WHERE category_id = ? ORDER BY sort_order", [$l['category_id']]);
$rawImages = $db->all("SELECT file_path, image_url, thumb_url, is_cover, sort_order FROM listing_images WHERE listing_id = ? ORDER BY is_cover DESC, sort_order ASC, id ASC", [$id]);
$resolveImgUrl = static function(string $path): string {
  if ($path === '') return '';
  if (preg_match('#^https?://#i', $path)) return $path;
  return BASE_URL . '/' . ltrim(str_replace(BELUGA_ROOT . '/public', '', $path), '/');
};

$images = [];
foreach ($rawImages as $img) {
  $imgSrc = !empty($img['image_url']) ? $img['image_url'] : ($img['file_path'] ?? '');
  $thumbSrc = !empty($img['thumb_url']) ? $img['thumb_url'] : $imgSrc;
  $images[] = [
    'file_path' => $resolveImgUrl($imgSrc),
    'thumb_url' => $resolveImgUrl($thumbSrc),
    'is_cover' => $img['is_cover'],
    'sort_order' => $img['sort_order']
  ];
}

// Nearby / Comparable items in same category
$comparables = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, l.category_id, l.boosted_at, l.published_at, l.owner_name,
          u.first_name, u.last_name, u.avatar_path, c.name_th AS cat_name, c.code AS cat_code,
          li.image_url, li.thumb_url, li.file_path, v.user_id AS verified_seller_id
   FROM listings l
   JOIN users u ON u.id = l.user_id
   JOIN categories c ON c.id = l.category_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   LEFT JOIN (SELECT user_id, MAX(reviewed_at) AS reviewed_at FROM user_verifications
              WHERE status='approved' GROUP BY user_id) v ON v.user_id=l.user_id
   WHERE l.category_id = ? AND l.id <> ? AND l.status = 'active'
   ORDER BY l.boosted_at DESC, l.published_at DESC LIMIT 3",
  [$l['category_id'], $id]
);

$userFavIds = [];
if (Auth::check()) {
  $userFavIds = array_column(
    $db->all("SELECT listing_id FROM listing_favorites WHERE user_id = ?", [Auth::id()]),
    'listing_id'
  );
}

$catCode = $l['cat_code'];
$title = $l['title'] . ' — ' . $l['category'] . ' | Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>

<main class="marketplace-main" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)" data-current-listing-id="<?= (int)$l['id'] ?>" data-category-id="<?= (int)$l['category_id'] ?>" data-current-cat-code="<?= Security::e($catCode) ?>">
  <!-- Breadcrumb -->
  <div class="muted mb-4" style="font-size:var(--fs-xs);">
    <a href="<?= BASE_URL ?>/">หน้าแรก</a> / 
    <a href="<?= BASE_URL ?>/categories/<?= Security::e($catCode) ?>"><?= Security::e($l['category']) ?></a> / 
    <span><?= Security::e(mb_substr($l['title'], 0, 40)) ?>...</span>
  </div>

  <div class="row" style="align-items:flex-start;gap:var(--sp-6);flex-wrap:wrap;">
    <!-- Left Column: Gallery & Core Specs -->
    <div style="flex:1;min-width:320px;max-width:820px;">
      <!-- Hero Media Player / Gallery Studio -->
      <div class="glass panel squircle mb-4" style="padding:0;overflow:hidden;background:#05070d;position:relative;box-shadow:var(--sh-2);">
        
        <!-- Video Hero Container (if listing has video) -->
        <?php 
        $hasVideo = (!empty($l['video_embed_url']) || !empty($l['video_path']) || !empty($l['video_url']));
        if ($hasVideo): 
          $rawVideo = !empty($l['video_path']) ? $l['video_path'] : (!empty($l['video_embed_url']) ? $l['video_embed_url'] : ($l['video_url'] ?? ''));
          $vType = (string)($l['video_type'] ?? '');
          $isExternal = in_array($vType, ['youtube', 'vimeo', 'tiktok'], true)
            || str_contains($rawVideo, 'youtube.com')
            || str_contains($rawVideo, 'youtu.be')
            || str_contains($rawVideo, 'vimeo.com')
            || str_contains($rawVideo, 'tiktok.com');

          $videoSrc = '';
          $iframeSrc = '';
          if (!$isExternal) {
            if (str_starts_with($rawVideo, 'http://') || str_starts_with($rawVideo, 'https://')) {
              $videoSrc = $rawVideo;
            } else {
              $cleanRel = ltrim(str_replace(BELUGA_ROOT . '/public', '', $rawVideo), '/');
              $videoSrc = BASE_URL . '/' . $cleanRel;
            }
          } else {
            $iframeSrc = $rawVideo;
            if (str_contains($iframeSrc, 'watch?v=')) {
              preg_match('#[?&]v=([a-zA-Z0-9_-]+)#', $iframeSrc, $vm);
              if (!empty($vm[1])) {
                $iframeSrc = 'https://www.youtube.com/embed/' . $vm[1];
              }
            } elseif (str_contains($iframeSrc, 'youtu.be/')) {
              preg_match('#youtu\.be/([a-zA-Z0-9_-]+)#', $iframeSrc, $vm);
              if (!empty($vm[1])) {
                $iframeSrc = 'https://www.youtube.com/embed/' . $vm[1];
              }
            }
            $vId = '';
            if (preg_match('#embed/([a-zA-Z0-9_-]+)#', $iframeSrc, $vm)) {
              $vId = $vm[1];
            }
            $sep = str_contains($iframeSrc, '?') ? '&' : '?';
            $loopParam = $vId !== '' ? "&loop=1&playlist={$vId}" : '&loop=1';
            $iframeSrc .= $sep . 'autoplay=1&mute=1' . $loopParam . '&playsinline=1&controls=1&rel=0';
          }

          $coverPoster = $images ? Security::e($images[0]['file_path']) : '';
        ?>
          <div id="mediaViewerVideo" style="position:relative;width:100%;background:#000;display:block;">
            <div style="position:relative;padding-top:56.25%;width:100%;overflow:hidden;">
              <?php if ($isExternal && $iframeSrc !== ''): ?>
                <iframe src="<?= Security::e($iframeSrc) ?>" style="position:absolute;top:0;left:0;width:100%;height:100%;border:none;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
              <?php else: ?>
                <video id="heroAmbientVideo"
                       src="<?= Security::e($videoSrc) ?>"
                       <?= $coverPoster ? 'poster="' . $coverPoster . '"' : '' ?>
                       autoplay loop muted playsinline preload="auto"
                       style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;background:#000;display:block;">
                </video>

                <!-- Floating Ambient Quick Controls (Apple Glass Pill) -->
                <div style="position:absolute;bottom:14px;right:14px;z-index:10;display:flex;gap:8px;align-items:center;">
                  <!-- Sound Toggle -->
                  <button type="button" id="btnToggleSound" onclick="toggleHeroSound()" style="background:rgba(0,0,0,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#fff;border:1px solid rgba(255,255,255,0.25);border-radius:20px;padding:6px 14px;font-size:12px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:6px;box-shadow:0 3px 10px rgba(0,0,0,0.35);transition:all 0.15s ease;">
                    <span id="soundIcon" style="font-size:13px;">🔇</span>
                    <span id="soundLabel">เปิดเสียง</span>
                  </button>

                  <!-- Play/Pause Toggle -->
                  <button type="button" id="btnTogglePlay" onclick="toggleHeroPlay()" style="width:34px;height:34px;border-radius:50%;background:rgba(0,0,0,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#fff;border:1px solid rgba(255,255,255,0.25);display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;box-shadow:0 3px 10px rgba(0,0,0,0.35);transition:all 0.15s ease;" title="พัก / เล่น">
                    <span id="playIcon">⏸️</span>
                  </button>

                  <!-- Fullscreen Button -->
                  <button type="button" onclick="openHeroFullscreen()" style="width:34px;height:34px;border-radius:50%;background:rgba(0,0,0,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#fff;border:1px solid rgba(255,255,255,0.25);display:flex;align-items:center;justify-content:center;font-size:14px;cursor:pointer;box-shadow:0 3px 10px rgba(0,0,0,0.35);transition:all 0.15s ease;" title="ขยายเต็มจอ">
                    ⛶
                  </button>
                </div>
              <?php endif; ?>
            </div>

            <!-- Top Left Live Badge -->
            <div style="position:absolute;top:12px;left:12px;z-index:10;display:flex;gap:6px;align-items:center;">
              <span class="badge" style="background:rgba(0,113,227,0.92);backdrop-filter:blur(10px);color:#fff;font-weight:700;font-size:11px;padding:5px 12px;border-radius:20px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 2px 8px rgba(0,0,0,0.3);">
                <span style="width:7px;height:7px;border-radius:50%;background:#4ade80;animation:pulse 1.8s infinite;display:inline-block;"></span>
                🎬 วิดีโอรีวิวสินค้า (กำลังเล่นสด)
              </span>
            </div>
          </div>
        <?php endif; ?>

        <!-- Image Main Hero Container with Thumb Swiper -->
        <div id="mediaViewerImage" style="position:relative;width:100%;max-height:680px;text-align:center;background:#05070d;display:<?= (!empty($l['video_embed_url']) || !empty($l['video_path'])) ? 'none' : 'block' ?>;touch-action:pan-y;">
          <?php if ($images): ?>
            <img id="mainDisplayImage" src="<?= Security::e($images[0]['file_path']) ?>" alt="<?= Security::e($l['title']) ?>" style="width:100%;max-height:680px;object-fit:contain;background:#05070d;cursor:zoom-in;transition:opacity 0.25s ease;user-select:none;-webkit-user-drag:none;" onclick="openFullscreenLightbox(currentImageIndex)">
            
            <?php if (count($images) > 1): ?>
              <button type="button" class="apple-hero-gallery-arrow prev" aria-label="รูปก่อนหน้า" onclick="event.stopPropagation(); navigateHeroGallery(-1);">‹</button>
              <button type="button" class="apple-hero-gallery-arrow next" aria-label="รูปถัดไป" onclick="event.stopPropagation(); navigateHeroGallery(1);">›</button>
              
              <div class="apple-hero-gallery-dots">
                <?php foreach ($images as $imIdx => $im): ?>
                  <span class="hero-dot <?= $imIdx === 0 ? 'active' : '' ?>" id="heroDot-<?= $imIdx ?>" onclick="event.stopPropagation(); selectMediaView('image', <?= $imIdx ?>, galleryImages[<?= $imIdx ?>]);"></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div style="position:absolute;bottom:12px;right:12px;display:flex;gap:8px;z-index:2;">
              <button type="button" class="btn btn-xs" onclick="openFullscreenLightbox(currentImageIndex)" style="background:rgba(0,0,0,0.65);backdrop-filter:blur(8px);color:#fff;border:1px solid rgba(255,255,255,0.2);border-radius:20px;padding:4px 12px;font-size:11px;cursor:pointer;">
                🔍 ดูรูปขนาดเต็ม (<span id="activeImgNum">1</span>/<?= count($images) ?>)
              </button>
            </div>
          <?php else: ?>
            <div style="padding:var(--sp-8);color:#fff;background:linear-gradient(135deg, #1e293b, #0f172a);">
              <div style="font-size:4rem;margin-bottom:var(--sp-2);">
                <?= ['motors' => '🏎️', 'estates' => '🏢', 'tech' => '💻', 'everything' => '💎'][$catCode] ?? '📦' ?>
              </div>
              <div class="muted" style="color:#94a3b8;">ผู้ขายยังไม่ได้เพิ่มภาพสำหรับประกาศนี้</div>
            </div>
          <?php endif; ?>
        </div>

      </div>

      <!-- Thumbnail Strip & Video Switcher -->
      <?php if ((!empty($l['video_embed_url']) || !empty($l['video_path'])) || count($images) > 1): ?>
        <div class="row mb-4" style="gap:10px;overflow-x:auto;padding-bottom:4px;scroll-behavior:smooth;" id="mediaThumbStrip">
          <!-- Video Thumbnail Tab if available -->
          <?php if (!empty($l['video_embed_url']) || !empty($l['video_path'])): ?>
            <div onclick="selectMediaView('video')" id="thumb-video" style="flex-shrink:0;width:96px;height:68px;border-radius:var(--r-md);background:linear-gradient(135deg, #0a63e8, #1d4ed8);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;cursor:pointer;border:2px solid #0a63e8;box-shadow:var(--sh-1);transition:all 0.2s ease;">
              <div style="font-size:1.4rem;">🎬</div>
              <span style="font-size:10px;font-weight:700;">วิดีโอรีวิว</span>
            </div>
          <?php endif; ?>

          <!-- Image Thumbnails -->
          <?php foreach ($images as $idx => $im): ?>
            <div onclick="selectMediaView('image', <?= $idx ?>, '<?= Security::e($im['file_path']) ?>')" id="thumb-img-<?= $idx ?>" class="thumb-item <?= (!empty($l['video_embed_url']) || !empty($l['video_path'])) ? '' : ($idx === 0 ? 'active' : '') ?>" style="flex-shrink:0;width:96px;height:68px;border-radius:var(--r-md);overflow:hidden;border:2px solid <?= ((empty($l['video_embed_url']) && empty($l['video_path'])) && $idx === 0) ? 'var(--c-primary)' : 'rgba(0,0,0,0.1)' ?>;cursor:pointer;position:relative;background:#000;transition:all 0.2s ease;">
              <img src="<?= Security::e($im['thumb_url']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
              <?php if (!empty($im['is_cover'])): ?>
                <span style="position:absolute;bottom:3px;left:3px;background:rgba(0,113,227,0.85);backdrop-filter:blur(4px);color:#fff;font-size:9px;font-weight:700;padding:1px 4px;border-radius:3px;">ปก</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- 1. GENERAL LISTING INFO -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-2">
          <span class="badge info"><?= Security::e($l['category']) ?></span>
          <?php if (!empty($l['verified_seller_id'])): ?><span class="badge-verified">✓ ผู้ขายยืนยันตัวตนแล้ว</span><?php endif; ?>
        </div>
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-2);line-height:1.3;">
          <?= Security::e($l['title']) ?>
        </h1>
        <div class="apple-hero-price" style="margin-bottom:var(--sp-2);">
          <span class="hero-price-currency">฿</span><span class="hero-price-val"><?= number_format((float)$l['price'], 0) ?></span>
        </div>
        <div class="row muted" style="font-size:var(--fs-xs);gap:var(--sp-4);">
          <span>📍 จังหวัด: <strong><?= Security::e($l['province'] ?: 'กรุงเทพมหานคร') ?></strong></span>
          <span>👁️ เข้าชม: <strong class="num"><?= number_format((int)$l['view_count']) ?></strong> ครั้ง</span>
          <span>🕒 เผยแพร่: <?= Security::e(!empty($l['published_at']) ? substr((string)$l['published_at'], 0, 10) : substr((string)$l['created_at'], 0, 10)) ?></span>
        </div>

        <!-- Apple Live Viewing Activity Gimmick & Trust Card -->
        <div class="apple-item-live-proof" id="itemLiveProofBar">
          <div class="apple-live-badge-row">
            <span class="apple-live-pulse-dot"></span>
            <span class="apple-live-label">
              กำลังมี <strong id="itemLiveViewerCount" class="apple-live-count"><?= max(6, 11 + ($l['id'] % 14)) ?></strong> คนกำลังดูสินค้านี้อยู่ขณะนี้
            </span>
            <span class="apple-live-chip-trending" id="itemLiveTrendingBadge">🔥 ได้รับความสนใจสูง</span>
          </div>
          <div class="apple-live-meta-row">
            <span class="apple-live-meta-item">
              💬 สอบถามแล้ว <strong id="itemLiveInquiriesCount"><?= max(1, 2 + ($l['id'] % 6)) ?></strong> ครั้งใน 24 ชม.
            </span>
            <span class="apple-live-dot-sep">·</span>
            <span class="apple-live-meta-item">
              🛡️ Beluga Escrow คุ้มครองความปลอดภัย 100%
            </span>
          </div>
        </div>
      </div>

      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <h2 style="font-size:var(--fs-lg);margin:0 0 var(--sp-3);">ข้อมูลจำเพาะจากผู้ขาย</h2>
        <?php $displayedSpecs = 0; ?>
        <div class="bento-grid">
          <?php foreach ($attrRows as $attribute): ?>
            <?php $value = $attrs[$attribute['attr_key']] ?? null; ?>
            <?php if ($value !== null && $value !== ''): $displayedSpecs++; ?>
              <div class="bento-col-6 glass-soft panel" style="padding:12px;">
                <span class="muted"><?= Security::e($attribute['attr_label']) ?></span>
                <strong style="display:block"><?= Security::e(is_array($value) ? implode(', ', array_map('strval', $value)) : (string)$value) ?></strong>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php if (!$displayedSpecs): ?><p class="muted">ผู้ขายยังไม่ได้ระบุสเปกเพิ่มเติม</p><?php endif; ?>
        <?php $inspection = $attrs['inspection_status'] ?? $attrs['inspection_report'] ?? null; ?>
        <p class="muted" style="margin-bottom:0">ประวัติการตรวจสภาพ: <?= Security::e(is_scalar($inspection) && $inspection !== '' ? (string)$inspection : 'ไม่มีข้อมูลในประกาศ') ?></p>
      </div>

      <!-- Description Body -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <h3 style="font-size:var(--fs-lg);font-weight:700;margin-bottom:var(--sp-3);">รายละเอียดสินค้าจากผู้ขาย</h3>
        <div style="line-height:1.8;white-space:pre-line;color:var(--c-ink-2);">
          <?= Security::e($l['description']) ?>
        </div>
      </div>

      <!-- COMPARABLE ITEMS IN SAME CATEGORY -->
      <?php if ($comparables): ?>
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
          <div class="row spread mb-4">
            <div>
              <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">เปรียบเทียบรายการใกล้เคียงในหมวดนี้</h3>
              <span class="muted" style="font-size:var(--fs-xs);">สำรวจตัวเลือกอื่นในหมวดเดียวกัน หรือกดปุ่ม "เทียบ" เพื่อดูตารางสเปก</span>
            </div>
            <a href="<?= BASE_URL ?>/categories/<?= Security::e($l['cat_code'] ?? '') ?>" class="btn btn-sm btn-ghost">ดูทั้งหมดในหมวดนี้ →</a>
          </div>
          <div class="kingdom-listing-grid" style="grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));gap:16px;">
            <?php foreach ($comparables as $cmp): 
              $cardItem = $cmp;
              $cardCategory = [
                'name_th' => $cmp['cat_name'],
                'code' => $cmp['cat_code'],
              ];
              $cardFavorites = $userFavIds;
              include BELUGA_ROOT . '/views/components/listing-card.php';
            endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Sticky Action Panel: Seller Profile, Purchase, Booking -->
    <aside class="listing-action-sidebar">
      <!-- Seller & Owner Trust Card -->
      <div class="glass panel squircle mb-4" style="box-shadow:var(--sh-2);">
        <div class="row mb-3" style="gap:14px;align-items:center;">
          <div class="seller-avatar-badge">
            <?= mb_substr(!empty($l['owner_name']) ? $l['owner_name'] : $l['first_name'], 0, 1) ?>
          </div>
          <div style="flex:1;min-width:0;">
            <strong style="font-size:var(--fs-md);display:block;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= Security::e(!empty($l['owner_name']) ? $l['owner_name'] : trim($l['first_name'] . ' ' . $l['last_name'])) ?>
            </strong>
            <div style="margin-top:4px;">
              <?php if (!empty($l['verified_seller_id'])): ?>
                <span class="badge-verified" style="font-size:11px;">✓ ผู้ขายยืนยันตัวตนแล้ว</span>
              <?php else: ?>
                <span class="muted" style="font-size:11px;">ผู้ขายบน Beluga</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($catCode === 'estates' && !empty($l['owner_contact'])): ?>
          <!-- Owner Direct Contact Information (Only for Real Estate) -->
          <div class="glass-soft panel mb-3" style="padding:14px;background:rgba(0,113,227,0.06);border:1px solid rgba(0,113,227,0.2);">
            <div style="font-size:var(--fs-2xs);font-weight:700;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px;">
              📞 ช่องทางติดต่อเจ้าของ / ผู้ดูแลโครงการ
            </div>
            <div style="font-size:var(--fs-md);font-weight:700;color:var(--c-ink);word-break:break-all;">
              <?= Security::e($l['owner_contact']) ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Quick Buy & Cart Buttons for E-Commerce / General items -->
        <?php if ($catCode !== 'estates'): ?>
          <?php 
            $listingPayload = [
              'id' => (int)$l['id'],
              'title' => $l['title'],
              'price' => (float)$l['price'],
              'image' => !empty($images[0]['file_path']) ? Security::e($images[0]['file_path']) : '',
              'category' => $l['category'],
              'seller_name' => !empty($l['owner_name']) ? $l['owner_name'] : $l['first_name']
            ];
            $listingJson = json_encode($listingPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
          ?>
          <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:var(--sp-4);">
            <button type="button" class="btn-apple-buy apple-btn-interactive" onclick='BelugaCart.buyNow(<?= $listingJson ?>)'>
              <span>⚡ ซื้อทันที (฿<?= number_format((float)$l['price'], 0) ?>)</span>
            </button>
            <button type="button" class="btn-apple-cart apple-btn-interactive" onclick='BelugaCart.add(<?= $listingJson ?>)'>
              <span>🛒 เพิ่มลงในตะกร้า</span>
            </button>
          </div>
        <?php endif; ?>

        <div class="row spread muted mb-3" style="font-size:var(--fs-xs);padding-top:10px;border-top:1px solid var(--c-line);">
          <span>สมาชิกตั้งแต่: <?= Security::e(substr((string)$l['member_since'], 0, 7)) ?></span>
          <span>หมวด: <?= Security::e($l['category']) ?></span>
        </div>

        <!-- Platform Trust guidance -->
        <div class="glass-soft panel mb-4" style="padding:14px;border-left:3px solid var(--c-primary);background:rgba(10,99,232,0.04);border-radius:12px;">
          <strong style="font-size:var(--fs-sm);color:var(--c-primary);display:block;margin-bottom:4px;">🔒 ความปลอดภัยในการซื้อขายผ่าน Beluga</strong>
          <p class="muted" style="font-size:12px;margin:0;line-height:1.6;">
            <?= $catCode === 'estates' ? 'นัดหมายเข้าชมโครงการจริง พร้อมตรวจสอบเอกสารสิทธิ์ก่อนทำสัญญา' : 'ระบบคุ้มครองการซื้อขาย สั่งซื้อและชำระเงินผ่านแพลตฟอร์มอย่างปลอดภัย พร้อมตรวจสลิปอัตโนมัติ' ?>
          </p>
        </div>

        <?php if (Auth::check() && Auth::id() !== (int)$l['user_id']): ?>
          <div class="row mb-2" style="gap:var(--sp-2)">
            <?php if ($catCode === 'estates' || $catCode === 'motors'): ?>
              <button class="btn btn-primary btn-block apple-btn-interactive" onclick="book(<?= $id ?>)" style="flex:1;">
                📅 <?= $catCode === 'estates' ? 'นัดชมสถานที่' : 'นัดทดลองขับ' ?>
              </button>
            <?php endif; ?>
            <a class="btn btn-seller btn-block apple-btn-interactive" href="<?= BASE_URL ?>/chat?listing=<?= $id ?>" style="flex:1;text-align:center;">
              💬 แชทคุยกับผู้ขาย
            </a>
          </div>
          <button class="btn btn-ghost btn-block" id="favoriteButton" data-favorite="<?= $isFavorite ? '1' : '0' ?>" onclick="toggleFavorite(<?= $id ?>)">
            <?= $isFavorite ? '♥ นำออกจากรายการโปรด' : '♡ เพิ่มในรายการโปรด' ?>
          </button>
        <?php elseif (!Auth::check()): ?>
          <a class="btn btn-primary btn-block mb-2" href="<?= BASE_URL ?>/login">
            เข้าสู่ระบบเพื่อติดต่อ / ส่งข้อความ
          </a>
          <p class="muted" style="text-align:center;font-size:var(--fs-xs);margin:0;">
            เป็นทางเข้าเดียวสำหรับทั้งผู้ซื้อและผู้ขาย
          </p>
        <?php else: ?>
          <div class="glass-soft panel" style="text-align:center;padding:10px;font-size:var(--fs-xs);">
            นี่คือประกาศของคุณเอง
          </div>
        <?php endif; ?>
      </div>

      <!-- Safety Guideline -->
      <div class="glass panel squircle" style="padding:var(--sp-4);font-size:12px;background:rgba(255,255,255,0.92);border:1px solid rgba(0,0,0,0.08);box-shadow:var(--sh-1);">
        <strong style="display:block;margin-bottom:6px;font-size:13px;color:#0f172a;">ข้อควรปฏิบัติเพื่อความปลอดภัย:</strong>
        <ul style="margin:0;padding-left:18px;line-height:1.7;color:#334155;">
          <li>สั่งซื้อและชำระเงินผ่านระบบของ Beluga เพื่อความคุ้มครองสูงสุด</li>
          <li>นัดตรวจรับสินค้าในสถานที่ปลอดภัยหรือศูนย์บริการมาตรฐาน</li>
          <li>ตรวจสอบเลขอ้างอิงประกาศทุกครั้งก่อนทำธุรกรรม</li>
        </ul>
      </div>
    </aside>
  </div>
</main>

<script>
async function toggleFavorite(listingId) {
  const button = document.getElementById('favoriteButton');
  const favorite = button.dataset.favorite !== '1';
  button.disabled = true;
  try {
    const result = await BelugaAPI.post('/listings/favorite', {id: listingId, favorite});
    button.dataset.favorite = result.favorite ? '1' : '0';
    button.textContent = result.favorite ? '♥ นำออกจากรายการโปรด' : '♡ เพิ่มในรายการโปรด';
    BelugaToast.success(result.favorite ? 'เพิ่มรายการโปรดแล้ว' : 'นำออกจากรายการโปรดแล้ว');
  } catch (error) {
    BelugaToast.error(error.message || 'อัปเดตรายการโปรดไม่สำเร็จ');
  } finally { button.disabled = false; }
}
function book(listingId) {
  BelugaPopup.open({
    title: 'นัดชมสินค้า / นัดทดลองขับ',
    content: `
      <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
        เลือกวันและเวลาที่คุณสะดวกเพื่อส่งคำขอนัดหมายไปยังผู้ขาย
      </p>
      <div class="field" data-required="1">
        <label>วันและเวลาที่ต้องการนัดพบ *</label>
        <input class="input" type="datetime-local" name="scheduled_at" required>
        <div class="field-error">กรุณาเลือกวันเวลาที่ยังไม่ผ่านมา</div>
      </div>
      <div class="field">
        <label>สถานที่หรือข้อความเพิ่มเติมถึงผู้ขาย</label>
        <textarea class="input" name="message" rows="3" placeholder="เช่น สะดวกนัดดูรถที่ห้างเดอะมอลล์ หรือ ขอดูโฉนดเพิ่มเติม"></textarea>
      </div>`,
    confirmLabel: 'ยืนยันส่งคำขอนัดหมาย',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) {
        BelugaToast.error('กรุณาระบุวันเวลานัดหมาย');
        return;
      }
      const d = BelugaForm.collect(ov);
      await BelugaAPI.post('/bookings/save', {
        listing_id: listingId,
        scheduled_at: d.scheduled_at.replace('T', ' '),
        message: d.message || '',
      });
      BelugaToast.success('ส่งคำขอนัดหมายเรียบร้อยแล้ว — ผู้ขายจะได้รับการแจ้งเตือน');
      BelugaPopup.close();
    },
  });
}

// Media Gallery Interactive Controls & Lightbox
let currentImageIndex = 0;
const galleryImages = [
  <?php foreach ($images as $im): ?>
    "<?= Security::e($im['file_path']) ?>",
  <?php endforeach; ?>
];

function toggleHeroSound() {
  const vid = document.getElementById('heroAmbientVideo');
  if (!vid) return;
  vid.muted = !vid.muted;
  const icon = document.getElementById('soundIcon');
  const label = document.getElementById('soundLabel');
  if (vid.muted) {
    if (icon) icon.textContent = '🔇';
    if (label) label.textContent = 'เปิดเสียง';
    if (window.BelugaToast) BelugaToast.info('ปิดเสียงวิดีโอแล้ว');
  } else {
    if (icon) icon.textContent = '🔊';
    if (label) label.textContent = 'ปิดเสียง';
    if (window.BelugaToast) BelugaToast.success('เปิดเสียงวิดีโอแล้ว');
  }
}

function toggleHeroPlay() {
  const vid = document.getElementById('heroAmbientVideo');
  if (!vid) return;
  const icon = document.getElementById('playIcon');
  if (vid.paused) {
    vid.play();
    if (icon) icon.textContent = '⏸️';
  } else {
    vid.pause();
    if (icon) icon.textContent = '▶️';
  }
}

function openHeroFullscreen() {
  const vid = document.getElementById('heroAmbientVideo');
  if (!vid) return;
  if (vid.requestFullscreen) {
    vid.requestFullscreen();
  } else if (vid.webkitRequestFullscreen) {
    vid.webkitRequestFullscreen();
  } else if (vid.msRequestFullscreen) {
    vid.msRequestFullscreen();
  }
}

function selectMediaView(type, idx = 0, url = '') {
  const vidEl = document.getElementById('mediaViewerVideo');
  const imgEl = document.getElementById('mediaViewerImage');
  const mainImg = document.getElementById('mainDisplayImage');
  const numLabel = document.getElementById('activeImgNum');
  const vid = document.getElementById('heroAmbientVideo');

  // Reset borders on thumbnails
  document.querySelectorAll('#mediaThumbStrip > div').forEach(el => {
    el.style.borderColor = 'rgba(0,0,0,0.1)';
  });

  if (type === 'video') {
    if (vidEl) vidEl.style.display = 'block';
    if (imgEl) imgEl.style.display = 'none';
    const thumbV = document.getElementById('thumb-video');
    if (thumbV) thumbV.style.borderColor = '#0a63e8';
    if (vid && vid.paused) {
      vid.play().catch(() => {});
    }
  } else {
    if (vidEl) vidEl.style.display = 'none';
    if (imgEl) imgEl.style.display = 'block';
    if (vid && !vid.paused) {
      vid.pause();
    }
    if (mainImg) {
      mainImg.style.opacity = '0.4';
      mainImg.src = url;
      setTimeout(() => { mainImg.style.opacity = '1'; }, 100);
    }
    currentImageIndex = idx;
    if (numLabel) numLabel.textContent = idx + 1;
    const thumbI = document.getElementById('thumb-img-' + idx);
    if (thumbI) thumbI.style.borderColor = 'var(--c-primary)';

    // Update hero gallery dots
    document.querySelectorAll('.apple-hero-gallery-dots .hero-dot').forEach((d, i) => {
      d.classList.toggle('active', i === idx);
    });
  }
}

function navigateHeroGallery(delta) {
  if (!galleryImages.length) return;
  const newIdx = (currentImageIndex + delta + galleryImages.length) % galleryImages.length;
  selectMediaView('image', newIdx, galleryImages[newIdx]);

  const targetThumb = document.getElementById('thumb-img-' + newIdx);
  if (targetThumb) {
    targetThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
  }
}

// Thumb Swiper Gesture on Hero Media Viewer
(function initHeroThumbSwiper() {
  const viewer = document.getElementById('mediaViewerImage');
  if (!viewer) return;

  let startX = 0;
  let startY = 0;
  let isSwiping = false;

  viewer.addEventListener('touchstart', (e) => {
    if (e.touches.length !== 1) return;
    startX = e.touches[0].clientX;
    startY = e.touches[0].clientY;
    isSwiping = false;
  }, { passive: true });

  viewer.addEventListener('touchmove', (e) => {
    if (e.touches.length !== 1) return;
    const dx = e.touches[0].clientX - startX;
    const dy = e.touches[0].clientY - startY;

    if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 10) {
      isSwiping = true;
    }
  }, { passive: true });

  viewer.addEventListener('touchend', (e) => {
    if (!isSwiping) return;
    const endX = e.changedTouches[0].clientX;
    const dx = endX - startX;

    if (Math.abs(dx) > 30) {
      navigateHeroGallery(dx < 0 ? 1 : -1);
    }
    isSwiping = false;
  }, { passive: true });

  // Mouse Drag on Desktop
  viewer.addEventListener('mousedown', (e) => {
    if (e.button !== 0 || e.target.closest('button')) return;
    const mStartX = e.clientX;
    let didMove = false;

    const onMouseMove = (me) => {
      if (Math.abs(me.clientX - mStartX) > 15) {
        didMove = true;
      }
    };

    const onMouseUp = (ue) => {
      window.removeEventListener('mousemove', onMouseMove);
      window.removeEventListener('mouseup', onMouseUp);
      if (didMove) {
        const mDx = ue.clientX - mStartX;
        if (Math.abs(mDx) > 30) {
          navigateHeroGallery(mDx < 0 ? 1 : -1);
        }
      }
    };

    window.addEventListener('mousemove', onMouseMove);
    window.addEventListener('mouseup', onMouseUp);
  });
})();

document.addEventListener('DOMContentLoaded', () => {
  const vid = document.getElementById('heroAmbientVideo');
  if (vid) {
    vid.muted = true;
    const p = vid.play();
    if (p !== undefined) {
      p.catch(() => {
        const resumeOnFirstClick = () => {
          vid.play().catch(() => {});
          document.removeEventListener('click', resumeOnFirstClick);
        };
        document.addEventListener('click', resumeOnFirstClick, { once: true });
      });
    }
  }
});

function openFullscreenLightbox(startIndex = 0) {
  if (!galleryImages.length) return;
  let activeIdx = startIndex;

  const lightbox = document.createElement('div');
  lightbox.id = 'belugaLightbox';
  lightbox.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.92);backdrop-filter:blur(20px);z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;animation:fadeIn 0.2s ease;';

  const renderContent = () => {
    lightbox.innerHTML = `
      <div style="position:absolute;top:20px;left:24px;font-size:14px;font-weight:600;opacity:0.8;font-family:var(--font-mono);">
        รูปที่ ${activeIdx + 1} / ${galleryImages.length}
      </div>
      <button onclick="document.getElementById('belugaLightbox').remove()" style="position:absolute;top:16px;right:24px;background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:20px;width:40px;height:40px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;">✕</button>
      
      <div style="position:relative;max-width:90vw;max-height:80vh;display:flex;align-items:center;justify-content:center;">
        <img src="${galleryImages[activeIdx]}" style="max-width:90vw;max-height:80vh;object-fit:contain;border-radius:var(--r-lg);box-shadow:0 20px 50px rgba(0,0,0,0.5);transition:transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);">
      </div>

      ${galleryImages.length > 1 ? `
        <button id="lbPrev" style="position:absolute;left:20px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:24px;width:48px;height:48px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;">‹</button>
        <button id="lbNext" style="position:absolute;right:20px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:24px;width:48px;height:48px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;">›</button>
      ` : ''}
    `;

    if (galleryImages.length > 1) {
      document.getElementById('lbPrev').onclick = (e) => {
        e.stopPropagation();
        activeIdx = (activeIdx - 1 + galleryImages.length) % galleryImages.length;
        renderContent();
      };
      document.getElementById('lbNext').onclick = (e) => {
        e.stopPropagation();
        activeIdx = (activeIdx + 1) % galleryImages.length;
        renderContent();
      };
    }
  };

  renderContent();
  document.body.appendChild(lightbox);

  const keyHandler = (e) => {
    if (e.key === 'Escape') {
      lightbox.remove();
      document.removeEventListener('keydown', keyHandler);
    } else if (e.key === 'ArrowLeft' && galleryImages.length > 1) {
      activeIdx = (activeIdx - 1 + galleryImages.length) % galleryImages.length;
      renderContent();
    } else if (e.key === 'ArrowRight' && galleryImages.length > 1) {
      activeIdx = (activeIdx + 1) % galleryImages.length;
      renderContent();
    }
  };
  document.addEventListener('keydown', keyHandler);
}

// Synchronize Listing Live Presence Gimmick
if (window.BelugaTraffic && window.BelugaTraffic.onUpdate) {
  window.BelugaTraffic.onUpdate(function(data) {
    if (!data) return;
    const countEl = document.getElementById('itemLiveViewerCount');
    const inqEl = document.getElementById('itemLiveInquiriesCount');
    const trendingEl = document.getElementById('itemLiveTrendingBadge');
    
    if (data.listing_activity) {
      if (countEl && data.listing_activity.online) {
        countEl.textContent = Number(data.listing_activity.online).toLocaleString('th-TH');
      }
      if (inqEl && data.listing_activity.inquiries_today) {
        inqEl.textContent = Number(data.listing_activity.inquiries_today).toLocaleString('th-TH');
      }
      if (trendingEl) {
        trendingEl.style.display = data.listing_activity.is_high_interest ? 'inline-flex' : 'none';
      }
    } else if (data.listing_online && countEl) {
      countEl.textContent = Number(data.listing_online).toLocaleString('th-TH');
    }
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
