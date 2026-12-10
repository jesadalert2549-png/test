<?php
/**
 * Beluga Apple-Style Modern Specular Listing Card Component
 *
 * Variables expected:
 * - $cardItem (array) - listing database row
 * - $cardCategory (optional array or string) - category info or name
 * - $cardFavorites (optional array of int) - list of user's favorited listing IDs
 * - $cardAttrsSchema (optional array) - category attributes schema
 */
use Beluga\Core\Security;

$cardItem = $cardItem ?? $l ?? [];
if (empty($cardItem['id'])) return;

$listingId = (int)$cardItem['id'];
$catId = (int)($cardItem['category_id'] ?? $cardItem['cat_id'] ?? 0);
$catName = is_array($cardCategory ?? null) 
  ? ($cardCategory['name_th'] ?? $cardCategory['name'] ?? '') 
  : (string)($cardCategory ?? $cardItem['cat_name'] ?? $cardItem['category'] ?? '');

$catCode = is_array($cardCategory ?? null) 
  ? ($cardCategory['code'] ?? '') 
  : (string)($cardItem['cat_code'] ?? $cardItem['category_code'] ?? '');

$isFavorited = !empty($cardFavorites) && in_array($listingId, $cardFavorites, true);
if (empty($isFavorited) && !empty($userFavIds) && in_array($listingId, $userFavIds, true)) {
  $isFavorited = true;
}

$isBoosted = !empty($cardItem['boosted_at']);
$isVerified = !empty($cardItem['verified_seller_id']) || !empty($cardItem['is_verified_seller']);

// Category Icons Mapping
$catIcons = [
  'motors' => '🏎️',
  'estates' => '🏢',
  'tech' => '💻',
  'fashion' => '👗',
  'home_living' => '🛋️',
  'beauty_health' => '💄',
  'food_beverage' => '🍱',
  'mom_baby' => '🧸',
  'sports_travel' => '⛺',
  'everything' => '💎',
  'services' => '💼',
  'auction' => '🔨',
];
$catIcon = $catIcons[$catCode] ?? (!empty($cardCategory['icon']) ? $cardCategory['icon'] : (!empty($curInfo['icon']) ? $curInfo['icon'] : '📦'));

// Media Image Resolution
$rawImg = $cardItem['thumb_url'] ?: ($cardItem['image_url'] ?: ($cardItem['file_path'] ?? ''));
$itemImgSrc = '';
if ($rawImg) {
  $rawImgStr = (string)$rawImg;
  if (preg_match('#^https?://#i', $rawImgStr)) {
    $itemImgSrc = $rawImgStr;
  } elseif (str_contains($rawImgStr, 'uploads/')) {
    $itemImgSrc = BASE_URL . '/uploads/' . ltrim(substr($rawImgStr, strpos($rawImgStr, 'uploads/') + 8), '/');
  } elseif (str_contains($rawImgStr, 'public/')) {
    $itemImgSrc = BASE_URL . '/' . ltrim(substr($rawImgStr, strpos($rawImgStr, 'public/') + 7), '/');
  } else {
    $itemImgSrc = BASE_URL . '/' . ltrim($rawImgStr, '/');
  }
}

// Media Video Resolution
$videoSrc = '';
$rawVid = !empty($cardItem['video_path']) ? $cardItem['video_path'] : (!empty($cardItem['video_embed_url']) ? $cardItem['video_embed_url'] : ($cardItem['video_url'] ?? ''));
if ($rawVid) {
  $rawVidStr = (string)$rawVid;
  if (!str_contains($rawVidStr, 'youtube.com') && !str_contains($rawVidStr, 'youtu.be') && !str_contains($rawVidStr, 'vimeo.com') && !str_contains($rawVidStr, 'tiktok.com')) {
    if (preg_match('#^https?://#i', $rawVidStr)) {
      $videoSrc = $rawVidStr;
    } elseif (str_contains($rawVidStr, 'uploads/')) {
      $videoSrc = BASE_URL . '/uploads/' . ltrim(substr($rawVidStr, strpos($rawVidStr, 'uploads/') + 8), '/');
    } elseif (str_contains($rawVidStr, 'public/')) {
      $videoSrc = BASE_URL . '/' . ltrim(substr($rawVidStr, strpos($rawVidStr, 'public/') + 7), '/');
    } else {
      $videoSrc = BASE_URL . '/' . ltrim($rawVidStr, '/');
    }
  }
}

// Collect all gallery images for this card (to loop with video)
$cardGalleryImages = [];
if (!empty($cardItem['all_gallery_images'])) {
  $rawParts = explode('||', (string)$cardItem['all_gallery_images']);
  foreach ($rawParts as $p) {
    $pStr = trim($p);
    if ($pStr === '') continue;
    if (preg_match('#^https?://#i', $pStr)) {
      $cardGalleryImages[] = $pStr;
    } elseif (str_contains($pStr, 'uploads/')) {
      $cardGalleryImages[] = BASE_URL . '/uploads/' . ltrim(substr($pStr, strpos($pStr, 'uploads/') + 8), '/');
    } elseif (str_contains($pStr, 'public/')) {
      $cardGalleryImages[] = BASE_URL . '/' . ltrim(substr($pStr, strpos($pStr, 'public/') + 7), '/');
    } else {
      $cardGalleryImages[] = BASE_URL . '/' . ltrim($pStr, '/');
    }
  }
} elseif ($itemImgSrc) {
  $cardGalleryImages[] = $itemImgSrc;
}
$cardGalleryImages = array_values(array_unique($cardGalleryImages));

// Unified Media List for Hybrid Loop (Video first, then gallery images)
$cardMediaList = [];
if ($videoSrc) {
  $cardMediaList[] = ['type' => 'video', 'src' => $videoSrc];
}
foreach ($cardGalleryImages as $cImg) {
  $cardMediaList[] = ['type' => 'image', 'src' => $cImg];
}
$totalMediaCount = count($cardMediaList);
$hasMultiMedia = ($totalMediaCount > 1);
$hasCycler = ($videoSrc && count($cardGalleryImages) > 0);

// Decode dynamic attributes
$rawAttrs = $cardItem['attrs_json'] ?? [];
$itemAttrs = is_array($rawAttrs) ? $rawAttrs : (json_decode((string)$rawAttrs, true) ?: []);

// Extract Smart Key Highlights
$pillSpecs = [];
$conditionPill = null;

// 1. Condition
if (!empty($itemAttrs['condition'])) {
  $rawCond = (string)$itemAttrs['condition'];
  $shortCond = $rawCond;
  if (str_contains($rawCond, '95-99%') || str_contains($rawCond, 'เหมือนใหม่')) {
    $shortCond = 'มือสอง 99%';
  } elseif (str_contains($rawCond, 'ยังไม่แกะ') || str_contains($rawCond, 'ของใหม่') || str_contains($rawCond, 'ป้ายแดง')) {
    $shortCond = 'มือหนึ่ง';
  } elseif (str_contains($rawCond, '85-94%') || str_contains($rawCond, 'สภาพดีมาก') || str_contains($rawCond, 'สภาพดีเยี่ยม')) {
    $shortCond = 'สภาพดีมาก';
  } elseif (str_contains($rawCond, 'ใช้งาน')) {
    $shortCond = 'มือสองใช้งาน';
  }
  $conditionPill = $shortCond;
}

// 2. Storage / Capacity / RAM (Tech)
if (!empty($itemAttrs['storage'])) {
  $stVal = (string)$itemAttrs['storage'];
  $pillSpecs[] = is_numeric($stVal) ? ($stVal . ' GB') : $stVal;
}
if (!empty($itemAttrs['ram']) && count($pillSpecs) < 2) {
  $ramVal = (string)$itemAttrs['ram'];
  $pillSpecs[] = 'RAM ' . (is_numeric($ramVal) ? ($ramVal . 'GB') : $ramVal);
}
if (!empty($itemAttrs['battery_health']) && count($pillSpecs) < 2) {
  $batVal = (string)$itemAttrs['battery_health'];
  $pillSpecs[] = 'แบต ' . (str_contains($batVal, '%') ? $batVal : $batVal . '%');
}

// 3. Year / Mileage / Fuel (Motors)
if (!empty($itemAttrs['year']) && count($pillSpecs) < 2) {
  $pillSpecs[] = 'ปี ' . $itemAttrs['year'];
}
if (!empty($itemAttrs['mileage_km']) && count($pillSpecs) < 2) {
  $pillSpecs[] = number_format((float)$itemAttrs['mileage_km']) . ' กม.';
}
if (!empty($itemAttrs['fuel_type']) && count($pillSpecs) < 2) {
  $pillSpecs[] = (string)$itemAttrs['fuel_type'];
}

// 4. Property type / Bedrooms / Area (Estates)
if (!empty($itemAttrs['property_type']) && count($pillSpecs) < 2) {
  $pillSpecs[] = (string)$itemAttrs['property_type'];
}
if (!empty($itemAttrs['bedrooms']) && count($pillSpecs) < 2) {
  $pillSpecs[] = $itemAttrs['bedrooms'] . ' นอน';
}
if (!empty($itemAttrs['area_sqm']) && count($pillSpecs) < 2) {
  $pillSpecs[] = $itemAttrs['area_sqm'] . ' ตร.ม.';
}

// 5. Brand (if not already contained in title)
if (!empty($itemAttrs['brand']) && count($pillSpecs) < 2) {
  $brand = (string)$itemAttrs['brand'];
  if (!str_contains(mb_strtolower((string)$cardItem['title']), mb_strtolower($brand))) {
    $pillSpecs[] = $brand;
  }
}

// 6. Watch / Luxury (Everything)
if (!empty($itemAttrs['case_size']) && count($pillSpecs) < 2) {
  $pillSpecs[] = (string)$itemAttrs['case_size'];
}
if (!empty($itemAttrs['box_paper']) && count($pillSpecs) < 2) {
  $pillSpecs[] = (string)$itemAttrs['box_paper'];
}

// 7. General Fallback for other attributes if still under 2 pills
if (count($pillSpecs) < 2) {
  foreach ($itemAttrs as $k => $v) {
    if (in_array($k, ['condition', 'storage', 'ram', 'battery_health', 'year', 'mileage_km', 'fuel_type', 'transmission', 'property_type', 'bedrooms', 'area_sqm', 'province', 'location', 'brand', 'case_size', 'box_paper', 'subcategory', 'model'], true)) {
      continue;
    }
    if (is_scalar($v) && (string)$v !== '') {
      $valStr = trim((string)$v);
      if (mb_strlen($valStr) <= 15 && !in_array($valStr, $pillSpecs, true)) {
        $pillSpecs[] = $valStr;
      }
      if (count($pillSpecs) >= 2) break;
    }
  }
}
$pillSpecs = array_slice(array_unique($pillSpecs), 0, 2);

// Calculate installment estimate (10-month basis)
$price = (float)($cardItem['price'] ?? 0);
$installment = $price >= 3000 ? ceil($price / 10) : 0;
$timeAgo = Security::timeAgo($cardItem['published_at'] ?? $cardItem['created_at'] ?? null);
$province = !empty($cardItem['province']) ? $cardItem['province'] : 'กรุงเทพมหานคร';

// Seller Avatar & Name Resolution (Trust System)
$rawAvatar = $cardItem['avatar_path'] ?? ($cardItem['seller_avatar'] ?? '');
$sellerAvatarSrc = '';
if ($rawAvatar) {
  $rawAvatarStr = (string)$rawAvatar;
  if (preg_match('#^https?://#i', $rawAvatarStr)) {
    $sellerAvatarSrc = $rawAvatarStr;
  } elseif (str_contains($rawAvatarStr, 'uploads/')) {
    $sellerAvatarSrc = BASE_URL . '/uploads/' . ltrim(substr($rawAvatarStr, strpos($rawAvatarStr, 'uploads/') + 8), '/');
  } else {
    $sellerAvatarSrc = BASE_URL . '/' . ltrim($rawAvatarStr, '/');
  }
}

$sellerName = !empty($cardItem['owner_name']) 
  ? $cardItem['owner_name'] 
  : (!empty($cardItem['first_name']) 
      ? trim($cardItem['first_name'] . ' ' . ($cardItem['last_name'] ?? '')) 
      : ($cardItem['seller_name'] ?? 'ผู้ขาย Beluga'));
?>
<div 
  class="apple-listing-card kingdom-listing-card group <?= $videoSrc ? 'has-promo-video' : '' ?>" 
  onclick="if(!event.target.closest('button, a, input, select, textarea, [data-compare-add]')) location='<?= BASE_URL ?>/listing/<?= $listingId ?>'" 
  data-category="<?= Security::e($catCode) ?>"
  data-listing-id="<?= $listingId ?>"
>
  <!-- Media Container with Expanded Apple Frame & Thumb Swiper -->
  <div class="apple-card-media <?= $videoSrc ? 'is-video-media has-promo-video' : '' ?>"
       data-thumb-swiper="<?= $hasMultiMedia ? 'true' : 'false' ?>"
       data-media-list="<?= Security::e(json_encode($cardMediaList, JSON_UNESCAPED_SLASHES)) ?>"
       data-gallery-images="<?= Security::e(json_encode($cardGalleryImages, JSON_UNESCAPED_SLASHES)) ?>"
       data-listing-url="<?= BASE_URL ?>/listing/<?= $listingId ?>"
       data-current-idx="0"
       <?= $hasCycler ? 'data-apple-cycler="true"' : '' ?>>
    <?php if ($videoSrc): ?>
      <video src="<?= Security::e($videoSrc) ?>" 
             <?= $itemImgSrc ? 'poster="' . Security::e($itemImgSrc) . '"' : '' ?>
             autoplay <?= $hasCycler ? '' : 'loop' ?> muted playsinline preload="auto"
             class="apple-card-ambient-video">
      </video>
      <img src="<?= Security::e($cardGalleryImages[0] ?? $itemImgSrc) ?>" 
           alt="<?= Security::e($cardItem['title']) ?>" 
           class="apple-card-cycler-img apple-card-swiper-img" 
           loading="lazy"
           style="opacity:0;">
    <?php elseif ($itemImgSrc): ?>
      <img src="<?= Security::e($itemImgSrc) ?>" 
           alt="<?= Security::e($cardItem['title']) ?>" 
           class="apple-card-swiper-img"
           loading="lazy" 
           onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'apple-card-media-placeholder\'><?= $catIcon ?></div>';">
    <?php else: ?>
      <div class="apple-card-media-placeholder">
        <?= $catIcon ?>
      </div>
    <?php endif; ?>

    <!-- Apple Micro Thumb Progress Dots & Swipe Arrows (if multiple media items) -->
    <?php if ($hasMultiMedia): ?>
      <div class="apple-card-cycle-dots apple-card-thumb-dots" aria-hidden="true">
        <?php for ($dIdx = 0; $dIdx < $totalMediaCount; $dIdx++): ?>
          <span class="apple-cycle-dot <?= $dIdx === 0 ? 'active' : '' ?>"></span>
        <?php endfor; ?>
      </div>
      <span class="apple-card-swipe-badge"><span class="cur-idx">1</span>/<?= $totalMediaCount ?></span>
      
      <button type="button" class="apple-card-thumb-arrow prev" aria-label="รูปก่อนหน้า" onclick="event.preventDefault(); event.stopPropagation(); window.slideAppleCard(this, -1);">‹</button>
      <button type="button" class="apple-card-thumb-arrow next" aria-label="รูปถัดไป" onclick="event.preventDefault(); event.stopPropagation(); window.slideAppleCard(this, 1);">›</button>
    <?php endif; ?>

    <!-- Top-Left Badges Group (Category & Boost) -->
    <div class="apple-card-badges-top-left">
      <?php if ($catName): ?>
        <span class="apple-badge-category" title="หมวดหมู่: <?= Security::e($catName) ?>">
          <?= Security::e($catName) ?>
        </span>
      <?php endif; ?>
      <?php if ($isBoosted): ?>
        <span class="apple-badge-boost" title="ประกาศแนะนำพิเศษ">⚡ แนะนำ</span>
      <?php endif; ?>
    </div>

    <!-- Floating Favorite Heart Button (Top-Right) -->
    <button 
      type="button" 
      class="apple-fav-btn <?= $isFavorited ? 'is-favorited' : '' ?>" 
      data-listing-id="<?= $listingId ?>"
      data-favorited="<?= $isFavorited ? '1' : '0' ?>"
      onclick="BelugaListing.toggleFav(this, <?= $listingId ?>, event);"
      title="<?= $isFavorited ? 'นำออกจากรายการโปรด' : 'บันทึกในรายการโปรด' ?>"
      aria-label="บันทึกรายการโปรด"
    >
      <svg width="15" height="15" viewBox="0 0 24 24" fill="<?= $isFavorited ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
      </svg>
    </button>

    <!-- Verified Seller Badge (Bottom-Left) -->
    <?php if ($isVerified): ?>
      <span class="apple-badge-verified">
        <svg width="12" height="12" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span>ผู้ขายยืนยัน</span>
      </span>
    <?php endif; ?>
  </div>

  <!-- Card Body -->
  <div class="apple-card-body">
    <div>
      <!-- Listing Title (2-line clamp with link) -->
      <a href="<?= BASE_URL ?>/listing/<?= $listingId ?>" class="apple-card-title-link" title="<?= Security::e($cardItem['title']) ?>">
        <strong class="apple-card-title">
          <?= Security::e($cardItem['title']) ?>
        </strong>
      </a>

      <!-- Smart Spec Badges -->
      <div class="apple-spec-container">
        <?php if ($conditionPill): ?>
          <span class="apple-pill-condition"><?= Security::e($conditionPill) ?></span>
        <?php endif; ?>

        <?php foreach ($pillSpecs as $spec): ?>
          <span class="apple-pill-spec"><?= Security::e($spec) ?></span>
        <?php endforeach; ?>

        <?php if (!$conditionPill && empty($pillSpecs)): ?>
          <span class="apple-pill-spec" style="opacity:0.85;">⚡ พร้อมส่งมอบ</span>
        <?php endif; ?>
      </div>
    </div>

    <!-- Card Footer (Price & Meta) -->
    <div class="apple-card-foot">
      <div class="apple-card-price-row">
        <div class="apple-card-price" aria-label="ราคา <?= number_format($price, 0) ?> บาท">
          <?php if ($price > 0): ?>
            <span class="price-currency">฿</span><span class="price-val"><?= number_format($price, 0) ?></span>
          <?php else: ?>
            <span class="price-contact">ติดต่อผู้ขาย</span>
          <?php endif; ?>
        </div>
        <?php if ($installment > 0): ?>
          <span class="apple-card-installment" title="ผ่อนชำระ 0% เริ่มต้น ฿<?= number_format($installment, 0) ?>/เดือน">
            หรือ ฿<?= number_format($installment, 0) ?>/ด.
          </span>
        <?php endif; ?>
      </div>

      <!-- Seller Profile Row (Trust Badge) -->
      <div class="apple-card-seller-row">
        <div class="apple-card-seller-info">
          <div class="apple-card-seller-avatar-wrap">
            <?php if ($sellerAvatarSrc): ?>
              <img src="<?= Security::e($sellerAvatarSrc) ?>" alt="<?= Security::e($sellerName) ?>" class="apple-card-seller-avatar" loading="lazy">
            <?php else: ?>
              <div class="apple-card-seller-avatar-fallback">
                <?= Security::e(mb_substr($sellerName ?: 'U', 0, 1)) ?>
              </div>
            <?php endif; ?>
          </div>
          <span class="apple-card-seller-name" title="ผู้ขาย: <?= Security::e($sellerName) ?>">
            <?= Security::e($sellerName) ?>
          </span>
          <?php if ($isVerified): ?>
            <span class="apple-card-seller-check" title="ผู้ขายยืนยันตัวตนแล้ว">✓</span>
          <?php endif; ?>
        </div>
        <span class="apple-card-time-ago"><?= $timeAgo ?></span>
      </div>

      <div class="apple-card-meta-row" style="margin-top:6px;">
        <div class="apple-card-location" title="ทำเล: <?= Security::e($province) ?>">
          <span>📍 <?= Security::e($province) ?></span>
        </div>

        <!-- Modern Compare Pill Button -->
        <button 
          type="button" 
          class="apple-card-compare-btn" 
          data-compare-add="<?= $listingId ?>" 
          data-category-id="<?= $catId ?>" 
          onclick="event.stopPropagation();"
          title="เพิ่มในตารางเปรียบเทียบสเปก"
          aria-label="เพิ่มในตารางเปรียบเทียบสเปก"
        >
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          <span>เทียบ</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
if (!window.initAppleCardThumbSwipers) {
  window.slideAppleCard = function(btnOrContainer, delta, targetIdx = null) {
    const container = btnOrContainer.closest ? btnOrContainer.closest('.apple-card-media') : btnOrContainer;
    if (!container) return;

    let mediaList = [];
    try {
      mediaList = JSON.parse(container.getAttribute('data-media-list') || '[]');
    } catch (e) { mediaList = []; }

    if (!mediaList.length) {
      try {
        const imgs = JSON.parse(container.getAttribute('data-gallery-images') || '[]');
        mediaList = imgs.map(src => ({ type: 'image', src }));
      } catch (e) { mediaList = []; }
    }
    if (!mediaList.length) return;

    let curIdx = parseInt(container.getAttribute('data-current-idx') || '0', 10);
    let nextIdx = targetIdx !== null ? targetIdx : ((curIdx + delta + mediaList.length) % mediaList.length);
    container.setAttribute('data-current-idx', nextIdx);

    const currentItem = mediaList[nextIdx];
    const video = container.querySelector('.apple-card-ambient-video');
    const img = container.querySelector('.apple-card-cycler-img') || container.querySelector('.apple-card-swiper-img') || container.querySelector('img');

    if (currentItem && currentItem.type === 'video') {
      // 1. Smoothly switch to Video
      if (img) {
        img.style.opacity = '0';
      }
      if (video) {
        video.style.opacity = '1';
        video.currentTime = 0;
        const playPromise = video.play();
        if (playPromise !== undefined) {
          playPromise.catch(() => {});
        }
      }
    } else {
      // 2. Smoothly switch to Image
      if (video) {
        video.style.opacity = '0';
        video.pause();
      }
      if (img && currentItem) {
        img.style.opacity = '0.4';
        img.src = currentItem.src;
        requestAnimationFrame(() => {
          setTimeout(() => { img.style.opacity = '1'; }, 30);
        });
      }
    }

    // Update Dots indicator
    const dots = container.querySelectorAll('.apple-cycle-dot');
    dots.forEach((d, i) => {
      d.classList.toggle('active', i === nextIdx);
    });

    // Update Counter Badge (e.g. 1/2 -> 2/2)
    const badgeCur = container.querySelector('.cur-idx');
    if (badgeCur) badgeCur.textContent = (nextIdx + 1);

    // If container has an active auto scheduler, trigger schedule for next step
    if (typeof container._appleScheduleLoop === 'function') {
      container._appleScheduleLoop();
    }
  };

  window.initAppleCardThumbSwipers = function() {
    const swiperContainers = document.querySelectorAll('[data-thumb-swiper="true"]:not([data-swiper-ready])');
    swiperContainers.forEach((container, cardIndex) => {
      container.setAttribute('data-swiper-ready', '1');

      let startX = 0;
      let startY = 0;
      let isSwiping = false;

      let mediaList = [];
      try {
        mediaList = JSON.parse(container.getAttribute('data-media-list') || '[]');
      } catch (e) { mediaList = []; }

      if (!mediaList.length) {
        try {
          const imgs = JSON.parse(container.getAttribute('data-gallery-images') || '[]');
          mediaList = imgs.map(src => ({ type: 'image', src }));
        } catch (e) { mediaList = []; }
      }

      if (mediaList.length > 1) {
        let isCardVisible = true;
        let isCardPaused = false;
        let pauseTimer = null;
        let loopTimer = null;

        const requestCardPause = (duration = 7000) => {
          isCardPaused = true;
          if (pauseTimer) clearTimeout(pauseTimer);
          if (loopTimer) clearTimeout(loopTimer);
          pauseTimer = setTimeout(() => {
            isCardPaused = false;
            scheduleNextLoop();
          }, duration);
        };

        const scheduleNextLoop = () => {
          if (loopTimer) clearTimeout(loopTimer);
          if (!isCardVisible || isCardPaused || document.hidden) return;

          const curIdx = parseInt(container.getAttribute('data-current-idx') || '0', 10);
          const currentItem = mediaList[curIdx];

          // Exactly as requested: Video 3s -> Photo 3s -> Video 3s -> Photo 3s ...
          const waitTime = (currentItem && currentItem.type === 'video') ? 3000 : 3000;

          loopTimer = setTimeout(() => {
            if (!isCardVisible || isCardPaused || document.hidden) {
              scheduleNextLoop();
              return;
            }
            window.slideAppleCard(container, 1);
          }, waitTime);
        };

        container._appleLoopTimer = loopTimer;
        container._appleScheduleLoop = scheduleNextLoop;

        // Video ended event listener (if video finishes before 3s or naturally reaches end)
        const video = container.querySelector('.apple-card-ambient-video');
        if (video) {
          video.addEventListener('ended', () => {
            const curIdx = parseInt(container.getAttribute('data-current-idx') || '0', 10);
            if (mediaList[curIdx] && mediaList[curIdx].type === 'video') {
              if (!isCardPaused && isCardVisible && !document.hidden) {
                if (loopTimer) clearTimeout(loopTimer);
                window.slideAppleCard(container, 1);
              }
            }
          });
        }

        // Start initial auto-loop
        scheduleNextLoop();

        // Desktop hover pause
        container.addEventListener('mouseenter', () => {
          isCardPaused = true;
          if (loopTimer) clearTimeout(loopTimer);
        });
        container.addEventListener('mouseleave', () => {
          isCardPaused = false;
          scheduleNextLoop();
        });

        // Touch gesture pause
        container.addEventListener('touchstart', () => {
          requestCardPause(7000);
        }, { passive: true });

        // Arrow button click pause
        container.querySelectorAll('.apple-card-thumb-arrow').forEach(btn => {
          btn.addEventListener('click', () => {
            requestCardPause(7000);
          });
        });

        // IntersectionObserver: only loop when in visible viewport (saves battery & CPU)
        if ('IntersectionObserver' in window) {
          const cardObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
              isCardVisible = entry.isIntersecting;
              if (isCardVisible) {
                const curIdx = parseInt(container.getAttribute('data-current-idx') || '0', 10);
                if (mediaList[curIdx] && mediaList[curIdx].type === 'video') {
                  const vid = container.querySelector('.apple-card-ambient-video');
                  if (vid) vid.play().catch(() => {});
                }
                scheduleNextLoop();
              } else {
                if (loopTimer) clearTimeout(loopTimer);
                const vid = container.querySelector('.apple-card-ambient-video');
                if (vid) vid.pause();
              }
            });
          }, { threshold: 0.15 });
          cardObserver.observe(container);
        }

        // Tab visibility change
        document.addEventListener('visibilitychange', () => {
          if (document.hidden) {
            if (loopTimer) clearTimeout(loopTimer);
            const vid = container.querySelector('.apple-card-ambient-video');
            if (vid) vid.pause();
          } else if (isCardVisible && !isCardPaused) {
            const curIdx = parseInt(container.getAttribute('data-current-idx') || '0', 10);
            if (mediaList[curIdx] && mediaList[curIdx].type === 'video') {
              const vid = container.querySelector('.apple-card-ambient-video');
              if (vid) vid.play().catch(() => {});
            }
            scheduleNextLoop();
          }
        });
      }

      // Touch thumb gestures (mobile)
      container.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1) return;
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
        isSwiping = false;
      }, { passive: true });

      container.addEventListener('touchmove', (e) => {
        if (e.touches.length !== 1) return;
        const dx = e.touches[0].clientX - startX;
        const dy = e.touches[0].clientY - startY;

        if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 10) {
          isSwiping = true;
        }
      }, { passive: true });

      container.addEventListener('touchend', (e) => {
        if (!isSwiping) return;
        const endX = e.changedTouches[0].clientX;
        const dx = endX - startX;

        if (Math.abs(dx) > 30) {
          window.slideAppleCard(container, dx < 0 ? 1 : -1);
        }
        isSwiping = false;
      }, { passive: true });

      // Mouse drag gesture (desktop)
      container.addEventListener('mousedown', (e) => {
        if (e.button !== 0 || e.target.closest('.apple-card-thumb-arrow') || e.target.closest('.apple-fav-btn')) return;
        const mStartX = e.clientX;
        let didMove = false;

        const onMouseMove = (me) => {
          if (Math.abs(me.clientX - mStartX) > 12) {
            didMove = true;
          }
        };

        const onMouseUp = (ue) => {
          window.removeEventListener('mousemove', onMouseMove);
          window.removeEventListener('mouseup', onMouseUp);
          if (didMove) {
            const mDx = ue.clientX - mStartX;
            if (Math.abs(mDx) > 30) {
              window.slideAppleCard(container, mDx < 0 ? 1 : -1);
            }
          }
        };

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
      });
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initAppleCardThumbSwipers);
  } else {
    window.initAppleCardThumbSwipers();
  }
} else {
  window.initAppleCardThumbSwipers();
}
</script>
