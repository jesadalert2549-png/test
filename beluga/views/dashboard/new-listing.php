<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$userProfile = $db->one("SELECT first_name, last_name, phone, email FROM users WHERE id=?", [$uid]);
$defaultOwnerName = trim(($userProfile['first_name'] ?? '') . ' ' . ($userProfile['last_name'] ?? ''));
$defaultOwnerContact = trim((string)($userProfile['phone'] ?? '')) ?: ($userProfile['email'] ?? '');
$editId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
$editingListing = null;
$editingAttrs = [];
$existingImages = [];
if ($editId > 0) {
  $editingListing = $db->one("SELECT * FROM listings WHERE id=? AND user_id=?", [$editId, $uid]);
  if (!$editingListing) {
    http_response_code(404);
    require BELUGA_ROOT . '/views/errors/404.php';
    exit;
  }
  $editingAttrs = json_decode((string)($editingListing['attrs_json'] ?? ''), true) ?: [];
  $imageRows = $db->all(
    "SELECT image_url, thumb_url, file_path, is_cover
     FROM listing_images WHERE listing_id=? ORDER BY sort_order ASC, id ASC",
    [$editId]
  );
  foreach ($imageRows as $image) {
    $imageUrl = (string)($image['image_url'] ?: $image['file_path']);
    if ($imageUrl === '') continue;
    $existingImages[] = [
      'url' => $imageUrl,
      'thumb_url' => (string)($image['thumb_url'] ?: $imageUrl),
      'is_cover' => (int)$image['is_cover'],
    ];
  }
}

$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");
$catId = $editingListing
  ? (int)$editingListing['category_id']
  : (int)($_GET['category'] ?? ($cats[0]['id'] ?? 0));
if ($editingListing && !in_array($catId, array_map(static fn(array $category): int => (int)$category['id'], $cats), true)) {
  $existingCategory = $db->one("SELECT * FROM categories WHERE id=?", [$catId]);
  if ($existingCategory) $cats[] = $existingCategory;
}
if (!in_array($catId, array_map(static fn(array $category): int => (int)$category['id'], $cats), true)) {
  $catId = (int)($cats[0]['id'] ?? 0);
}
$selectedCategoryObj = null;
foreach ($cats as $c) {
  if ((int)$c['id'] === $catId) {
    $selectedCategoryObj = $c;
    break;
  }
}
$selectedCatName = $selectedCategoryObj['name_th'] ?? 'หมวดหมู่นี้';
$selectedCatCode = $selectedCategoryObj['code'] ?? '';
$attrs = $db->all("SELECT * FROM category_attributes WHERE category_id=? ORDER BY sort_order", [$catId]);

// Check active package
$pkg = $db->one(
  "SELECT up.package_id, p.name_th, p.max_listings, p.max_images_per_listing, p.allow_video
   FROM user_packages up
   JOIN packages p ON p.id = up.package_id
   WHERE up.user_id = ? AND up.status = 'active' AND up.expires_at > NOW()
   ORDER BY up.expires_at DESC LIMIT 1",
  [$uid]
);

$used = $pkg ? (int)$db->val(
  "SELECT COUNT(*) FROM listings
   WHERE user_id = ? AND package_id = ? AND status IN ('pending','active')",
  [$uid, $pkg['package_id']]
) : 0;

$maxImages = (int)($pkg['max_images_per_listing'] ?? 5);
$allowVideo = (bool)($pkg['allow_video'] ?? 0);

$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
$title = ($editingListing ? 'แก้ไขประกาศ' : 'ลงประกาศขายสินค้า') . ' — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="muted">
      ระบบสร้างประกาศสินค้าและตรวจสอบคุณภาพก่อนเผยแพร่
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:920px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="row spread mb-4">
    <div>
      <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;"><?= $editingListing ? 'แก้ไขประกาศของคุณ' : 'ลงประกาศขายสินค้า (Sell Listing)' ?></h1>
      <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;"><?= $editingListing ? 'ตรวจสอบข้อมูลและบันทึกการเปลี่ยนแปลง ประกาศจะส่งให้ทีมงานตรวจอีกครั้ง' : 'กำหนดราคา อัปโหลดรูปภาพ วิดีโอรีวิว และระบุข้อมูลจำเพาะอย่างละเอียด' ?></p>
    </div>
    <span class="badge info"><?= $editingListing ? 'แก้ไขประกาศ #' . (int)$editId : 'ตรวจสอบก่อนอนุมัติ' ?></span>
  </div>

  <?php if (!$editingListing && !$pkg): ?>
    <div class="glass panel squircle" style="text-align:center;padding:var(--sp-8);">
      <div style="font-size:3rem;margin-bottom:var(--sp-2);">📦</div>
      <h2 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:var(--sp-2);">คุณยังไม่มีแพ็กเกจลงประกาศที่ใช้งานได้</h2>
      <p class="muted" style="max-width:500px;margin:0 auto var(--sp-4);">
        กรุณาเลือกแพ็กเกจสมาชิกที่เหมาะกับคุณเพื่อรับโควตาลงประกาศ พร้อมเครื่องมือจัดการรูปภาพและวิดีโอ
      </p>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/packages">เลือกแพ็กเกจสมาชิกทันที →</a>
    </div>
  <?php elseif (!$editingListing && $used >= (int)$pkg['max_listings']): ?>
    <div class="glass panel squircle" style="text-align:center;padding:var(--sp-8);">
      <div style="font-size:3rem;margin-bottom:var(--sp-2);">⚠️</div>
      <h2 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:var(--sp-2);">โควตาของแพ็กเกจนี้ถูกใช้ครบแล้ว</h2>
      <p class="muted" style="margin-bottom:var(--sp-4);">
        คุณใช้สิทธิ์ลงประกาศไปแล้ว <?= $used ?> จากทั้งหมด <?= (int)$pkg['max_listings'] ?> รายการ
      </p>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/packages">อัปเกรดหรือซื้อแพ็กเกจเพิ่ม</a>
    </div>
  <?php else: ?>
    <?php if ($editingListing): ?>
      <div class="glass panel squircle mb-4" style="padding:var(--sp-4);">
        <strong>แก้ไขประกาศเดิม</strong>
        <span class="muted"> เมื่อบันทึกแล้ว สถานะจะเปลี่ยนเป็นรอตรวจสอบก่อนเผยแพร่อีกครั้ง</span>
      </div>
    <?php elseif ($pkg): ?>
      <div class="glass panel squircle mb-4 row spread" style="padding:var(--sp-4);background:rgba(10,99,232,0.06);border-color:rgba(10,99,232,0.2);">
        <div>
          <strong style="color:var(--c-primary);font-size:var(--fs-sm);">แพ็กเกจปัจจุบัน: <?= Security::e($pkg['name_th']) ?></strong>
          <div class="muted" style="font-size:var(--fs-xs);">
            โควตาคงเหลือ: <strong><?= (int)$pkg['max_listings'] - $used ?></strong> / <?= (int)$pkg['max_listings'] ?> รายการ •
            รูปภาพสูงสุด <strong><?= $maxImages ?></strong> รูป •
            <?= $allowVideo ? '<span style="color:#0071e3;font-weight:600;">✓ รองรับวิดีโอ (Upload & Embed)</span>' : '<span style="color:#888;">✕ ไม่อนุญาตวิดีโอ (อัปเกรดเป็น Pro เพื่อเปิดใช้งาน)</span>' ?>
          </div>
        </div>
        <span class="badge success">พร้อมใช้งาน</span>
      </div>
    <?php endif; ?>

    <!-- Apple Seller Market Demand Gimmick Widget -->
    <div class="apple-seller-demand-widget" id="sellerDemandWidget">
      <div class="apple-seller-demand-icon">📈</div>
      <div class="apple-seller-demand-body">
        <div class="apple-seller-demand-head">
          <span class="apple-seller-demand-title">ตลาดกำลังมีความต้องการซื้อสูง (High Buyer Demand)</span>
          <span class="apple-seller-demand-badge">Active Market</span>
        </div>
        <div class="apple-seller-demand-desc">
          ขณะนี้มีผู้ซื้อกำลังค้นหาสินค้าในระบบกว่า <strong id="sellerDemandTotalBuyers" style="color:#047857;font-weight:800;">1,450+</strong> คนทั่วประเทศ สินค้าที่คุณกำลังจะลงขายมีโอกาสได้รับการมองเห็นทันทีเมื่อเผยแพร่
        </div>
        <div class="apple-seller-cat-demand" id="sellerSelectedCatDemand">
          <span class="apple-live-pulse-dot"></span>
          <span id="sellerCatDemandText">
            หมวด <strong><?= Security::e($selectedCatName) ?></strong>: กำลังมีผู้เข้าชมสด <strong id="sellerCatOnlineCount">...</strong> คน · มีผู้ค้นหาเฉลี่ย <strong id="sellerCatDailyCount">...</strong> คน/วัน โอกาสปิดการขายรวดเร็วขึ้น!
          </span>
        </div>
      </div>
    </div>

    <!-- Listing Form -->
    <div class="glass panel squircle" style="padding:var(--sp-6);">
      <!-- Step 1: Category Selection -->
      <div class="field mb-4">
        <label style="font-size:var(--fs-md);font-weight:700;margin-bottom:8px;">1. เลือกหมวดหมู่อาณาจักรตลาด</label>
        <div class="row" style="gap:8px;flex-wrap:wrap;">
          <?php
            $catIcons = [
              'motors' => '🏎️', 'estates' => '🏢', 'tech' => '💻', 'fashion' => '👗',
              'home_living' => '🛋️', 'beauty_health' => '💄', 'food_beverage' => '🍱',
              'mom_baby' => '🧸', 'sports_travel' => '⛺', 'everything' => '💎'
            ];
          ?>
          <?php foreach ($cats as $c): ?>
            <?php if ($editingListing): ?>
              <?php if ($catId === (int)$c['id']): ?>
                <span class="btn btn-sm btn-primary"><?= !empty($c['icon']) ? Security::e($c['icon']) : ($catIcons[$c['code']] ?? '📁') ?> <?= Security::e($c['name_th']) ?></span>
              <?php endif; ?>
            <?php else: ?>
              <a href="?<?= $embedded ? 'embed=1&amp;' : '' ?>category=<?= (int)$c['id'] ?>" class="btn btn-sm <?= $catId === (int)$c['id'] ? 'btn-primary' : 'btn-ghost' ?>">
                <?= !empty($c['icon']) ? Security::e($c['icon']) : ($catIcons[$c['code']] ?? '📁') ?>
                <?= Security::e($c['name_th']) ?>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <form id="sellForm" onsubmit="submitListing(event)">
        <!-- Step 2: Basic Details -->
        <h3 style="font-size:var(--fs-md);font-weight:700;margin:var(--sp-5) 0 var(--sp-3);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
          2. ข้อมูลทั่วไปของสินค้า
        </h3>

        <div class="field" data-required="1">
          <label>หัวข้อประกาศ (Title) *</label>
          <input type="text" class="input" name="title" required maxlength="200" value="<?= Security::e($editingListing['title'] ?? '') ?>" placeholder="เช่น 2023 Porsche 911 Carrera S หรือ คอนโด Ashton Chula ชั้น 25">
          <div class="field-error">กรุณาระบุหัวข้อประกาศ</div>
        </div>

        <div class="field" data-required="1">
          <label>รายละเอียดสินค้า (Description) *</label>
          <textarea class="input" name="description" rows="5" required placeholder="อธิบายจุดเด่น, ประวัติการใช้งาน, อุปกรณ์ที่ได้รับ, หรือเงื่อนไขเพิ่มเติมอย่างละเอียด"><?= Security::e($editingListing['description'] ?? '') ?></textarea>
          <div class="field-error">กรุณากรอกรายละเอียดสินค้า</div>
        </div>

        <div class="row" style="gap:var(--sp-4);">
          <div class="field" data-required="1" style="flex:1;">
            <label>ราคาที่ต้องการขาย (บาท) *</label>
            <input type="number" class="input num" name="price" required min="0" step="any" value="<?= Security::e(isset($editingListing['price']) ? (string)$editingListing['price'] : '') ?>" placeholder="0.00">
            <div class="field-error">กรุณาระบุราคาที่ถูกต้อง</div>
          </div>
          <div class="field" style="flex:1;">
            <label>จังหวัดที่ตั้งสินค้า</label>
            <select class="input" name="province">
              <?php if (!empty($editingListing['province']) && !in_array($editingListing['province'], ['กรุงเทพมหานคร','นนทบุรี','ปทุมธานี','เชียงใหม่','ภูเก็ต','ชลบุรี'], true)): ?>
                <option value="<?= Security::e($editingListing['province']) ?>" selected><?= Security::e($editingListing['province']) ?></option>
              <?php endif; ?>
              <?php foreach (['กรุงเทพมหานคร','นนทบุรี','ปทุมธานี','เชียงใหม่','ภูเก็ต','ชลบุรี'] as $province): ?>
                <option value="<?= Security::e($province) ?>" <?= ($editingListing['province'] ?? 'กรุงเทพมหานคร') === $province ? 'selected' : '' ?>><?= Security::e($province) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Owner Information & Contact Channels -->
        <?php $currentCatCode = $db->val("SELECT code FROM categories WHERE id=?", [$catId]); ?>
        <div style="background:rgba(0,113,227,0.03);border:1px solid rgba(0,113,227,0.15);padding:var(--sp-4);border-radius:var(--r-md);margin-bottom:var(--sp-4);">
          <div class="row spread mb-3">
            <label style="font-weight:700;font-size:var(--fs-sm);margin:0;display:flex;align-items:center;gap:6px;">
              <span>👤 ข้อมูลเจ้าของ & ช่องทางติดต่อ (Owner Information)</span>
              <span class="badge info" style="font-size:10px;"><?= $currentCatCode === 'estates' ? 'แสดงในหน้าสินค้า (เฉพาะอสังหาฯ)' : 'ข้อมูลความปลอดภัยภายในระบบ' ?></span>
            </label>
          </div>
          <div class="row" style="gap:var(--sp-4);">
            <div class="field" style="flex:1;">
              <label>ชื่อผู้ลงประกาศ / ร้านค้า *</label>
              <input type="text" class="input" name="owner_name" value="<?= Security::e($editingListing['owner_name'] ?? $defaultOwnerName) ?>" required placeholder="เช่น คุณสมชาย หรือ ร้าน AutoGallery">
              <div class="muted" style="font-size:var(--fs-2xs);margin-top:4px;">ชื่อที่จะแสดงให้ผู้ซื้อเห็นในหน้ารายละเอียด</div>
            </div>
            <div class="field" style="flex:1;">
              <label>ช่องทางติดต่อ (เบอร์โทรศัพท์ / LINE ID) *</label>
              <input type="text" class="input" name="owner_contact" value="<?= Security::e($editingListing['owner_contact'] ?? $defaultOwnerContact) ?>" required placeholder="เช่น 081-234-5678, LINE: @owner_id">
              <div class="muted" style="font-size:var(--fs-2xs);margin-top:4px;">
                <?= $currentCatCode === 'estates' ? '✓ แสดงให้ผู้ซื้อติดต่อและนัดชมอสังหาฯ โดยตรง' : '🔒 ข้อมูลติดต่อภายในสำหรับระบบ (ผู้ซื้อจะติดต่อผ่านแชท Beluga)' ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Step 3: Media Uploads (Images & Video) -->
        <h3 style="font-size:var(--fs-md);font-weight:700;margin:var(--sp-6) 0 var(--sp-3);padding-top:var(--sp-4);border-top:1px solid var(--c-line);display:flex;align-items:center;justify-content:space-between;">
          <span>3. รูปภาพและวิดีโอ (Media Studio)</span>
          <span class="muted" style="font-size:var(--fs-xs);font-weight:normal;">
            รูปภาพ <span id="imgCountText">0</span> / <?= $maxImages ?> รูป
          </span>
        </h3>

        <!-- Interactive Bento Media Dropzone -->
        <div class="field mb-4">
          <div id="dropzone" style="border:2px dashed rgba(0,113,227,0.35);border-radius:var(--r-lg);padding:var(--sp-6);text-align:center;background:rgba(255,255,255,0.4);backdrop-filter:blur(12px);cursor:pointer;transition:all 0.25s var(--ease-spring);" onclick="document.getElementById('fileInput').click()">
            <div style="font-size:2.5rem;margin-bottom:var(--sp-2);">📸</div>
            <div style="font-weight:700;font-size:var(--fs-md);color:var(--c-text);">ลากและวางรูปภาพที่นี่ หรือ <span style="color:var(--c-primary);">คลิกเพื่อเลือกไฟล์</span></div>
            <p class="muted" style="font-size:var(--fs-xs);margin:6px 0 0;">รองรับ JPG, PNG, WEBP (แปลงเป็น WebP อัตโนมัติ • สูงสุด <?= $maxImages ?> รูป • ขนาดไม่เกิน 8MB ต่อรูป)</p>
            <input type="file" id="fileInput" multiple accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" onchange="handleImageFiles(this.files)">
          </div>

          <!-- Upload Progress Bar -->
          <div id="uploadProgress" style="display:none;margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:var(--fs-xs);margin-bottom:4px;">
              <span id="uploadStatusText">กำลังประมวลผลรูปภาพและแปลง WebP...</span>
              <span id="uploadPercent">0%</span>
            </div>
            <div style="height:6px;background:rgba(0,0,0,0.06);border-radius:3px;overflow:hidden;">
              <div id="progressBar" style="width:0%;height:100%;background:var(--c-primary);transition:width 0.2s ease;"></div>
            </div>
          </div>

          <!-- Image Previews Bento Grid -->
          <div id="imageGrid" class="row" style="gap:12px;margin-top:16px;flex-wrap:wrap;min-height:50px;">
            <!-- Uploaded Image Cards will appear here -->
          </div>
        </div>

        <!-- Video Section -->
        <?php if ($allowVideo): ?>
          <div class="field mb-4" style="background:rgba(0,113,227,0.03);border:1px solid rgba(0,113,227,0.15);padding:var(--sp-4);border-radius:var(--r-md);">
            <div class="row spread mb-3">
              <label style="font-weight:700;font-size:var(--fs-sm);margin:0;display:flex;align-items:center;gap:6px;">
                <span>🎬 วิดีโอรีวิวสินค้า (Video Showcase)</span>
                <span class="badge info" style="font-size:10px;">Pro Seller</span>
              </label>
              <div class="row" style="gap:6px;">
                <button type="button" class="btn btn-xs btn-ghost active" id="tabVideoUpload" onclick="switchVideoTab('upload')">อัปโหลดไฟล์ (MP4/WebM)</button>
                <button type="button" class="btn btn-xs btn-ghost" id="tabVideoEmbed" onclick="switchVideoTab('embed')">ลิงก์ YouTube / TikTok</button>
              </div>
            </div>

            <!-- Tab 1: Direct Video Upload -->
            <div id="videoUploadTab">
              <div class="row" style="gap:12px;align-items:center;">
                <input type="file" id="videoFileInput" accept="video/mp4,video/webm,video/quicktime" style="display:none;" onchange="handleVideoUpload(this.files[0])">
                <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('videoFileInput').click()" id="btnPickVideo">
                  📁 เลือกไฟล์วิดีโอ (สูงสุด 50MB)
                </button>
                <span id="videoUploadInfo" class="muted" style="font-size:var(--fs-xs);">ยังไม่ได้เลือกไฟล์วิดีโอ</span>
              </div>
            </div>

            <!-- Tab 2: External Embed Link -->
            <div id="videoEmbedTab" style="display:none;">
              <div class="row" style="gap:8px;">
                <input type="url" id="videoUrlInput" class="input" placeholder="วางลิงก์ เช่น https://www.youtube.com/watch?v=... หรือ https://youtu.be/..." style="flex:1;">
                <button type="button" class="btn btn-sm btn-primary" onclick="verifyAndSetVideoUrl()">ตรวจสอบลิงก์</button>
              </div>
            </div>

            <!-- Video Preview Container -->
            <div id="videoPreviewBox" style="display:none;margin-top:12px;padding:10px;background:rgba(255,255,255,0.7);border-radius:var(--r-md);border:1px solid rgba(0,0,0,0.06);">
              <div class="row spread mb-2">
                <span style="font-size:var(--fs-xs);font-weight:700;" id="videoPreviewTitle">วิดีโอตัวอย่าง</span>
                <button type="button" class="btn btn-xs btn-danger" onclick="removeVideo()">✕ ลบวิดีโอ</button>
              </div>
              <div id="videoPlayerSlot" style="max-width:400px;border-radius:var(--r-sm);overflow:hidden;box-shadow:var(--sh-1);"></div>
            </div>
          </div>
        <?php else: ?>
          <div class="mb-4" style="background:rgba(0,0,0,0.02);border:1px dashed var(--c-line);padding:var(--sp-3) var(--sp-4);border-radius:var(--r-md);display:flex;justify-content:space-between;align-items:center;">
            <div style="font-size:var(--fs-xs);color:var(--c-muted);">
              🎬 <strong>ต้องการใส่วิดีโอรีวิวสินค้า?</strong> แพ็กเกจ Starter ยังไม่รองรับการใส่วิดีโอ
            </div>
            <a href="<?= BASE_URL ?>/packages" class="btn btn-xs btn-ghost" style="color:var(--c-primary);">อัปเกรดเป็น Pro →</a>
          </div>
        <?php endif; ?>

        <!-- Step 4: Category-Specific Attributes -->
        <h3 style="font-size:var(--fs-md);font-weight:700;margin:var(--sp-5) 0 var(--sp-3);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
          4. สเปกเฉพาะหมวดหมู่
        </h3>

        <div class="bento-grid">
          <?php foreach ($attrs as $a):
            $opts = json_decode((string)$a['options_json'], true) ?: [];
            $attributeValue = $editingAttrs[$a['attr_key']] ?? null;
          ?>
            <div class="bento-col-6">
              <div class="field" <?= $a['is_required'] ? 'data-required="1"' : '' ?>>
                <label><?= Security::e($a['attr_label']) ?><?= $a['is_required'] ? ' *' : '' ?></label>
                <?php if (($a['attr_type'] === 'select' || $a['attr_type'] === 'multiselect') && empty($opts)): ?>
                  <input type="text" class="input" name="attr_<?= Security::e($a['attr_key']) ?>" value="<?= Security::e(is_scalar($attributeValue) ? (string)$attributeValue : '') ?>" <?= $a['is_required'] ? 'required' : '' ?> placeholder="ระบุ <?= Security::e($a['attr_label']) ?>">
                <?php elseif ($a['attr_type'] === 'select'): ?>
                  <select class="input" name="attr_<?= Security::e($a['attr_key']) ?>" <?= $a['is_required'] ? 'required' : '' ?>>
                    <option value="">— เลือก —</option>
                    <?php foreach ($opts as $o): ?><option value="<?= Security::e($o) ?>" <?= (string)$attributeValue === (string)$o ? 'selected' : '' ?>><?= Security::e($o) ?></option><?php endforeach; ?>
                  </select>
                <?php elseif ($a['attr_type'] === 'multiselect'): ?>
                  <select class="input" name="attr_<?= Security::e($a['attr_key']) ?>[]" multiple <?= $a['is_required'] ? 'required' : '' ?>>
                    <?php foreach ($opts as $o): ?><option value="<?= Security::e($o) ?>" <?= is_array($attributeValue) && in_array($o, $attributeValue, true) ? 'selected' : '' ?>><?= Security::e($o) ?></option><?php endforeach; ?>
                  </select>
                <?php elseif ($a['attr_type'] === 'boolean'): ?>
                  <select class="input" name="attr_<?= Security::e($a['attr_key']) ?>" <?= $a['is_required'] ? 'required' : '' ?>>
                    <option value="">— เลือก —</option>
                    <option value="1" <?= (string)$attributeValue === '1' ? 'selected' : '' ?>>ใช่</option>
                    <option value="0" <?= (string)$attributeValue === '0' ? 'selected' : '' ?>>ไม่ใช่</option>
                  </select>
                <?php else: ?>
                  <input type="<?= in_array($a['attr_type'], ['number', 'range'], true) ? 'number' : 'text' ?>" <?= in_array($a['attr_type'], ['number', 'range'], true) ? 'step="any"' : '' ?> class="input" name="attr_<?= Security::e($a['attr_key']) ?>" value="<?= Security::e(is_scalar($attributeValue) ? (string)$attributeValue : '') ?>" <?= $a['is_required'] ? 'required' : '' ?> placeholder="<?= Security::e($a['attr_label']) ?>">
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="glass-soft panel" style="padding:var(--sp-3);margin-top:var(--sp-2);">
          <div class="row spread"><strong>ความครบถ้วนของสเปก</strong><span id="specCompletenessValue" class="num">0%</span></div>
          <div style="height:6px;border-radius:999px;background:rgba(0,0,0,.08);overflow:hidden;margin-top:8px;"><div id="specCompletenessBar" style="height:100%;width:0;background:var(--c-primary);transition:width .2s ease;"></div></div>
        </div>

        <!-- Submit Button -->
        <div style="margin-top:var(--sp-6);padding-top:var(--sp-4);border-top:1px solid var(--c-line);" class="row spread">
          <p class="muted" style="font-size:var(--fs-xs);margin:0;">
            เมื่อกดส่ง ประกาศจะเข้าสู่คิวตรวจสอบความถูกต้องโดย Moderator ก่อนเปิดออนไลน์
          </p>
          <div class="row" style="gap:8px;">
            <button type="button" class="btn btn-ghost" onclick="previewListing()">ดูตัวอย่าง</button>
            <button type="submit" class="btn btn-seller" id="subBtn" style="padding:10px 28px;"><?= $editingListing ? 'บันทึกการแก้ไข' : '+ ยืนยันส่งประกาศขาย' ?></button>
          </div>
        </div>
      </form>
    </div>
  <?php endif; ?>
</main>

<script>
// State Management
const maxAllowedImages = <?= $maxImages ?>;
const allowVideo = <?= $allowVideo ? 'true' : 'false' ?>;
const editingListingId = <?= (int)$editId ?>;
let uploadedImages = <?= json_encode($existingImages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '[]' ?>;
let currentVideo = {
  url: <?= json_encode((string)($editingListing['video_path'] ?? $editingListing['video_embed_url'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
  type: <?= json_encode((string)($editingListing['video_type'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
  embed_url: <?= json_encode((string)($editingListing['video_embed_url'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
};
const listingForm = document.getElementById('sellForm');
function updateSpecificationCompleteness() {
  const fields = listingForm ? Array.from(listingForm.querySelectorAll('[name^="attr_"]')).filter(field => !field.name.endsWith('[]') || field.multiple) : [];
  const filled = fields.filter(field => field.multiple ? field.selectedOptions.length > 0 : String(field.value).trim() !== '');
  const percentage = fields.length ? Math.round((filled.length / fields.length) * 100) : 100;
  document.getElementById('specCompletenessValue').textContent = fields.length ? percentage + '%' : 'ไม่มีสเปกเพิ่มเติม';
  document.getElementById('specCompletenessBar').style.width = percentage + '%';
}
function previewListing() {
  const form = document.getElementById('sellForm');
  const escape = value => String(value).replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
  const title = form.elements.title.value.trim() || 'ยังไม่ได้ระบุหัวข้อ';
  const price = form.elements.price.value ? '฿' + Number(form.elements.price.value).toLocaleString('th-TH') : 'ยังไม่ได้ระบุราคา';
  const specs = Array.from(form.querySelectorAll('[name^="attr_"]')).map(field => {
    const label = field.closest('.field')?.querySelector('label')?.textContent || '';
    const value = field.multiple ? Array.from(field.selectedOptions).map(option => option.value).join(', ') : field.value;
    return value ? `<div class="row spread"><span>${escape(label)}</span><strong>${escape(value)}</strong></div>` : '';
  }).filter(Boolean).join('');
  BelugaPopup.open({title: 'ตัวอย่างประกาศ', content: `<h3>${escape(title)}</h3><strong class="price">${escape(price)}</strong><p>${escape(form.elements.description.value || 'ยังไม่ได้ระบุรายละเอียด')}</p><div class="glass-soft panel" style="padding:12px">${specs || '<span class="muted">ยังไม่มีสเปกที่กรอก</span>'}</div><p class="muted">ภาพสินค้า ${uploadedImages.length} ภาพ</p>`, confirmLabel: 'ปิดตัวอย่าง'});
}
if (listingForm) {
  listingForm.addEventListener('input', updateSpecificationCompleteness);
  listingForm.addEventListener('change', updateSpecificationCompleteness);
  updateSpecificationCompleteness();
}

// Drag & Drop Listeners
const dropzone = document.getElementById('dropzone');
if (dropzone) {
  ['dragenter', 'dragover'].forEach(name => {
    dropzone.addEventListener(name, (e) => {
      e.preventDefault();
      dropzone.style.borderColor = 'var(--c-primary)';
      dropzone.style.background = 'rgba(0,113,227,0.08)';
    });
  });
  ['dragleave', 'drop'].forEach(name => {
    dropzone.addEventListener(name, (e) => {
      e.preventDefault();
      dropzone.style.borderColor = 'rgba(0,113,227,0.35)';
      dropzone.style.background = 'rgba(255,255,255,0.4)';
    });
  });
  dropzone.addEventListener('drop', (e) => {
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      handleImageFiles(e.dataTransfer.files);
    }
  });
}

// Upload Images Handler
async function handleImageFiles(files) {
  if (!files || files.length === 0) return;
  const remaining = maxAllowedImages - uploadedImages.length;
  if (remaining <= 0) {
    BelugaToast.error(`คุณใส่รูปภาพครบโควตาสูงสุด (${maxAllowedImages} รูป) แล้ว`);
    return;
  }

  const filesToUpload = Array.from(files).slice(0, remaining);
  if (files.length > remaining) {
    BelugaToast.info(`เลือก ${files.length} รูป แต่แพ็กเกจรองรับเพิ่มได้อีก ${remaining} รูป`);
  }

  const progressWrap = document.getElementById('uploadProgress');
  const progressBar = document.getElementById('progressBar');
  const uploadPercent = document.getElementById('uploadPercent');
  const statusText = document.getElementById('uploadStatusText');

  progressWrap.style.display = 'block';
  progressBar.style.width = '30%';
  uploadPercent.textContent = '30%';
  statusText.textContent = `กำลังอัปโหลดและประมวลผล ${filesToUpload.length} รูป...`;

  const formData = new FormData();
  filesToUpload.forEach(f => formData.append('images[]', f));

  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch('<?= BASE_URL ?>/api/media/upload?action=images', {
      method: 'POST',
      headers: {
        'X-CSRF-Token': csrfToken
      },
      body: formData
    });

    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'การอัปโหลดล้มเหลว');
    }

    progressBar.style.width = '100%';
    uploadPercent.textContent = '100%';

    const newImgs = (data && (data.images || (data.data && data.data.images))) || [];
    newImgs.forEach((img, idx) => {
      const isCover = uploadedImages.length === 0 && idx === 0;
      uploadedImages.push({
        url: img.url,
        thumb_url: img.thumb_url || img.url,
        is_cover: isCover ? 1 : 0
      });
    });

    renderImageGrid();
    BelugaToast.success(`อัปโหลดสำเร็จ ${newImgs.length} รูป`);
    setTimeout(() => { progressWrap.style.display = 'none'; }, 600);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการอัปโหลดรูป');
    progressWrap.style.display = 'none';
  } finally {
    const fileInput = document.getElementById('fileInput');
    if (fileInput) fileInput.value = '';
  }
}

// Render Bento Image Thumbnails
function renderImageGrid() {
  const grid = document.getElementById('imageGrid');
  const countText = document.getElementById('imgCountText');
  if (countText) countText.textContent = uploadedImages.length;
  if (!grid) return;

  grid.innerHTML = '';
  uploadedImages.forEach((img, index) => {
    const card = document.createElement('div');
    card.style.cssText = `
      position: relative;
      width: 130px;
      height: 110px;
      border-radius: var(--r-md);
      overflow: hidden;
      box-shadow: var(--sh-1);
      border: 2px solid ${img.is_cover ? 'var(--c-primary)' : 'rgba(0,0,0,0.08)'};
      background: #f1f3f5;
      transition: all 0.2s ease;
    `;

    card.innerHTML = `
      <img src="<?= BASE_URL ?>/${img.thumb_url || img.url}" style="width:100%;height:100%;object-fit:cover;">
      ${img.is_cover ? `<span style="position:absolute;top:4px;left:4px;background:var(--c-primary);color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px;">ภาพปก</span>` : ''}
      <div style="position:absolute;bottom:4px;right:4px;display:flex;gap:4px;">
        ${!img.is_cover ? `<button type="button" title="ตั้งเป็นภาพปก" onclick="setCoverImage(${index})" style="background:rgba(255,255,255,0.9);border:none;border-radius:4px;padding:3px 5px;font-size:10px;cursor:pointer;box-shadow:var(--sh-1);">⭐️</button>` : ''}
        <button type="button" title="ลบภาพ" onclick="removeImage(${index})" style="background:rgba(255,59,48,0.85);color:#fff;border:none;border-radius:4px;padding:3px 5px;font-size:10px;cursor:pointer;box-shadow:var(--sh-1);">✕</button>
      </div>
    `;
    grid.appendChild(card);
  });
}
renderImageGrid();

function setCoverImage(idx) {
  uploadedImages.forEach((img, i) => {
    img.is_cover = (i === idx) ? 1 : 0;
  });
  renderImageGrid();
}

function removeImage(idx) {
  uploadedImages.splice(idx, 1);
  if (uploadedImages.length > 0 && !uploadedImages.some(i => i.is_cover)) {
    uploadedImages[0].is_cover = 1;
  }
  renderImageGrid();
}

// Video Functions
function switchVideoTab(tab) {
  const upTab = document.getElementById('videoUploadTab');
  const emTab = document.getElementById('videoEmbedTab');
  const btnUp = document.getElementById('tabVideoUpload');
  const btnEm = document.getElementById('tabVideoEmbed');

  if (tab === 'upload') {
    upTab.style.display = 'block';
    emTab.style.display = 'none';
    btnUp.classList.add('active');
    btnEm.classList.remove('active');
  } else {
    upTab.style.display = 'none';
    emTab.style.display = 'block';
    btnEm.classList.add('active');
    btnUp.classList.remove('active');
  }
}

async function handleVideoUpload(file) {
  if (!file) return;
  const info = document.getElementById('videoUploadInfo');
  const btn = document.getElementById('btnPickVideo');
  btn.disabled = true;
  info.textContent = `กำลังอัปโหลด ${file.name} (${(file.size / (1024*1024)).toFixed(1)}MB)...`;

  const formData = new FormData();
  formData.append('video', file);

  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch('<?= BASE_URL ?>/api/media/upload?action=video', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrfToken },
      body: formData
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || 'อัปโหลดวิดีโอล้มเหลว');

    const videoUrl = data?.url || data?.data?.url || '';
    currentVideo = {
      type: 'upload',
      url: videoUrl,
      embed_url: videoUrl
    };
    renderVideoPreview();
    BelugaToast.success('อัปโหลดวิดีโอสำเร็จ');
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการอัปโหลดวิดีโอ');
  } finally {
    btn.disabled = false;
    info.textContent = file.name;
  }
}

async function verifyAndSetVideoUrl() {
  const input = document.getElementById('videoUrlInput');
  const url = input.value.trim();
  if (!url) {
    BelugaToast.error('กรุณาระบุ URL วิดีโอ');
    return;
  }
  try {
    const res = await BelugaAPI.post('/media/upload?action=parse_video', { url: url });
    currentVideo = {
      type: res.type,
      url: res.url,
      embed_url: res.embed_url
    };
    renderVideoPreview();
    BelugaToast.success('ตรวจสอบและเชื่อมโยงวิดีโอเรียบร้อย');
  } catch (err) {
    BelugaToast.error(err.message || 'ไม่สามารถดึงข้อมูลวิดีโอจาก URL นี้ได้');
  }
}

function renderVideoPreview() {
  const box = document.getElementById('videoPreviewBox');
  const slot = document.getElementById('videoPlayerSlot');
  if (!box || !slot) return;

  if (!currentVideo.url) {
    box.style.display = 'none';
    slot.innerHTML = '';
    return;
  }

  box.style.display = 'block';
  if (currentVideo.type === 'youtube' || currentVideo.type === 'vimeo' || currentVideo.type === 'tiktok') {
    slot.innerHTML = `
      <iframe src="${currentVideo.embed_url}" style="width:100%;height:220px;border:none;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
    `;
  } else {
    slot.innerHTML = `
      <video src="<?= BASE_URL ?>/${currentVideo.url}" controls style="width:100%;max-height:220px;background:#000;display:block;"></video>
    `;
  }
}

function removeVideo() {
  currentVideo = { url: '', type: '', embed_url: '' };
  renderVideoPreview();
  const fileInput = document.getElementById('videoFileInput');
  if (fileInput) fileInput.value = '';
  const info = document.getElementById('videoUploadInfo');
  if (info) info.textContent = 'ยังไม่ได้เลือกไฟล์วิดีโอ';
  const urlInput = document.getElementById('videoUrlInput');
  if (urlInput) urlInput.value = '';
  BelugaToast.info('ลบวิดีโอแล้ว');
}

// Submit Entire Listing
async function submitListing(e) {
  e.preventDefault();
  const f = e.target;
  const btn = document.getElementById('subBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังส่งข้อมูล...';

  const attrs = {};
  f.querySelectorAll('[name^=attr_]').forEach(i => {
    const key = i.name.slice(5).replace(/\[\]$/, '');
    if (i.multiple) {
      const selected = Array.from(i.selectedOptions).map(option => option.value);
      if (selected.length) attrs[key] = selected;
    } else if (i.value.trim() !== '') {
      attrs[key] = i.value.trim();
    }
  });

  try {
    await BelugaAPI.post('/listings/save', {
      id: editingListingId || undefined,
      category_id: <?= $catId ?>,
      title: f.title.value.trim(),
      description: f.description.value.trim(),
      price: parseFloat(f.price.value),
      province: f.province.value,
      owner_name: f.owner_name.value.trim(),
      owner_contact: f.owner_contact.value.trim(),
      attrs: attrs,
      images: uploadedImages,
      video_url: currentVideo.url,
      video_type: currentVideo.type,
      video_embed_url: currentVideo.embed_url
    });
    BelugaToast.success(editingListingId ? 'บันทึกการแก้ไขแล้ว ประกาศรอตรวจสอบอีกครั้ง' : 'สร้างประกาศสำเร็จ! รายการอยู่ในสถานะรอตรวจ');
    setTimeout(() => {
      if (window.parent !== window) {
        window.parent.postMessage({type: 'dashboard:navigate', section: 'seller'}, window.location.origin);
      } else {
        window.location.href = '<?= BASE_URL ?>/dashboard/seller';
      }
    }, 500);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการลงประกาศ');
    btn.disabled = false;
    btn.textContent = editingListingId ? 'บันทึกการแก้ไข' : '+ ยืนยันส่งประกาศขาย';
  }
}

// Seller Market Demand Live Presence Poller
(async function initSellerDemand() {
  const catCode = '<?= Security::e($selectedCatCode) ?>';
  const catId = <?= (int)$catId ?>;

  async function loadDemand() {
    if (document.hidden) return;
    try {
      const res = await fetch('<?= BASE_URL ?>/api/system/live-traffic?cat_code=' + encodeURIComponent(catCode) + '&cat_id=' + catId);
      if (!res.ok) return;
      const data = await res.json();
      if (!data || !data.ok) return;

      const totalEl = document.getElementById('sellerDemandTotalBuyers');
      const catCountEl = document.getElementById('sellerCatOnlineCount');
      const catDailyEl = document.getElementById('sellerCatDailyCount');

      if (totalEl && data.total_online) {
        totalEl.textContent = Number(data.total_online).toLocaleString('th-TH') + '+';
      }

      let currentCat = null;
      if (Array.isArray(data.categories)) {
        currentCat = data.categories.find(c => c.code === catCode || c.id === catId);
      }
      if (!currentCat && data.current_cat) {
        currentCat = data.current_cat;
      }

      if (currentCat) {
        if (catCountEl && currentCat.online) {
          catCountEl.textContent = Number(currentCat.online).toLocaleString('th-TH');
        }
        if (catDailyEl && currentCat.daily_visitors) {
          catDailyEl.textContent = Number(currentCat.daily_visitors).toLocaleString('th-TH');
        }
      }
    } catch (e) {}
  }

  loadDemand();
  setInterval(loadDemand, 30000);
})();
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
