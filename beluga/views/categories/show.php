<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();

$code = $code ?? 'motors';
$cat = $db->one("SELECT * FROM categories WHERE code=? AND is_enabled=1", [$code]);
if (!$cat) {
  http_response_code(404);
  require BELUGA_ROOT . '/views/errors/404.php';
  exit;
}

// Filters from Query String
$q = trim((string)($_GET['q'] ?? ''));
$minP = $_GET['min_price'] ?? '';
$maxP = $_GET['max_price'] ?? '';
$sort = (string)($_GET['sort'] ?? 'latest');
if (!in_array($sort, ['latest', 'price_asc', 'price_desc'], true)) $sort = 'latest';

$filterAttributes = $db->all(
  "SELECT * FROM category_attributes WHERE category_id=? AND is_filterable=1 ORDER BY sort_order, id",
  [$cat['id']]
);

$conds = ["l.category_id = ?", "l.status = 'active'"];
$params = [$cat['id']];
$orderBy = match ($sort) {
  'price_asc' => 'l.price ASC, l.boosted_at DESC, l.published_at DESC',
  'price_desc' => 'l.price DESC, l.boosted_at DESC, l.published_at DESC',
  default => 'l.boosted_at DESC, l.published_at DESC',
};

if ($q !== '') {
  $conds[] = "(l.title LIKE ? OR l.description LIKE ?)";
  $like = "%$q%";
  $params[] = $like;
  $params[] = $like;
}
if ($minP !== '' && is_numeric($minP)) {
  $conds[] = "l.price >= ?";
  $params[] = (float)$minP;
}
if ($maxP !== '' && is_numeric($maxP)) {
  $conds[] = "l.price <= ?";
  $params[] = (float)$maxP;
}
foreach ($filterAttributes as $attribute) {
  $key = (string)$attribute['attr_key'];
  $path = '$.' . $key;
  $value = $_GET['attr_' . $key] ?? null;
  if ($attribute['attr_type'] === 'range' || $attribute['attr_type'] === 'number') {
    foreach (['min' => '>=', 'max' => '<='] as $bound => $operator) {
      $boundValue = $_GET['attr_' . $key . '_' . $bound] ?? '';
      if ($boundValue !== '' && is_numeric($boundValue)) {
        $conds[] = "CAST(JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) AS DECIMAL(20,4)) {$operator} ?";
        $params[] = $path;
        $params[] = (float)$boundValue;
      }
    }
    if ($value !== null && $value !== '' && is_numeric($value)) {
      $conds[] = "CAST(JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) AS DECIMAL(20,4)) = ?";
      $params[] = $path;
      $params[] = (float)$value;
    }
    continue;
  }
  if ($attribute['attr_type'] === 'multiselect' && is_array($value)) {
    $options = json_decode((string)$attribute['options_json'], true) ?: [];
    foreach (array_intersect(array_map('strval', $value), $options) as $selected) {
      $conds[] = 'JSON_CONTAINS(JSON_EXTRACT(l.attrs_json, ?), JSON_QUOTE(?))';
      $params[] = $path;
      $params[] = $selected;
    }
    continue;
  }
  if (!is_scalar($value) || (string)$value === '') continue;
  $value = trim((string)$value);
  if (in_array($attribute['attr_type'], ['select', 'boolean'], true)) {
    $options = $attribute['attr_type'] === 'boolean'
      ? ['1', '0']
      : (json_decode((string)$attribute['options_json'], true) ?: []);
    if (!in_array($value, $options, true)) continue;
    $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) = ?";
    $params[] = $path;
    $params[] = $value;
  } else {
    $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) LIKE ?";
    $params[] = $path;
    $params[] = '%' . $value . '%';
  }
}

$listings = $db->all(
  "SELECT l.*, u.first_name, u.last_name, u.avatar_path, u.email, v.user_id AS verified_seller_id,
          li.image_url, li.thumb_url, li.file_path,
          limg.all_gallery_images
   FROM listings l
   JOIN users u ON u.id = l.user_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   LEFT JOIN (
     SELECT listing_id, GROUP_CONCAT(COALESCE(file_path, image_url, thumb_url) ORDER BY is_cover DESC, sort_order ASC, id ASC SEPARATOR '||') AS all_gallery_images
     FROM listing_images
     GROUP BY listing_id
   ) limg ON limg.listing_id = l.id
   LEFT JOIN (SELECT user_id, MAX(reviewed_at) AS reviewed_at FROM user_verifications
              WHERE status='approved' GROUP BY user_id) v ON v.user_id=l.user_id
   WHERE " . implode(' AND ', $conds) . "
   ORDER BY {$orderBy} LIMIT 60",
  $params
);

$attrs = $db->all("SELECT * FROM category_attributes WHERE category_id=? AND is_comparable=1 ORDER BY sort_order", [$cat['id']]);
$activeListingCount = (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=? AND status='active'", [$cat['id']]);

$userFavIds = [];
if (\Beluga\Core\Auth::check()) {
  $userFavIds = array_column(
    $db->all("SELECT listing_id FROM listing_favorites WHERE user_id = ?", [\Beluga\Core\Auth::id()]),
    'listing_id'
  );
}

$catTitles = [
  'motors' => ['icon' => '🏎️', 'title' => 'ตลาดรถยนต์ (Motors)', 'desc' => 'ค้นหารถยนต์และยานยนต์ตามยี่ห้อ รุ่น ปีผลิต เลขไมล์ และสภาพที่ผู้ขายระบุ'],
  'estates' => ['icon' => '🏢', 'title' => 'ตลาดอสังหาริมทรัพย์ (Estates)', 'desc' => 'คอนโดหรู บ้านเดี่ยว พูลวิลล่า และทำเลศักยภาพใกล้แนวรถไฟฟ้า BTS/MRT'],
  'tech' => ['icon' => '💻', 'title' => 'ตลาดมือถือ & ไอที (Tech)', 'desc' => 'สมาร์ตโฟน แล็ปท็อป กล้อง และอุปกรณ์ไอที เช็กสเปกเทียบ Apple และสุขภาพแบตฯ'],
  'everything' => ['icon' => '💎', 'title' => 'ตลาดสรรพสิ่ง (Everything)', 'desc' => 'นาฬิกาหรู สนีกเกอร์ แบรนด์เนม และของสะสม Rare Item แท้ 100%'],
];

$curInfo = $catTitles[$cat['code']] ?? ['icon' => '📁', 'title' => $cat['name_th'], 'desc' => $cat['name_en']];

$title = $curInfo['title'] . ' — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>

<main class="marketplace-main" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)" data-current-cat-code="<?= Security::e($cat['code']) ?>" data-current-cat-id="<?= (int)$cat['id'] ?>">
  <!-- Category Header Hero -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-6);background:var(--c-surface-strong);">
    <div class="row spread" style="align-items:flex-start;flex-wrap:wrap;gap:var(--sp-4);">
      <div>
        <div style="font-size:2.5rem;margin-bottom:var(--sp-2);"><?= $curInfo['icon'] ?></div>
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-1);"><?= Security::e($curInfo['title']) ?></h1>
        <p class="muted" style="margin:0;max-width:640px;line-height:1.6;"><?= Security::e($curInfo['desc']) ?></p>
      </div>
      <div class="row" style="gap:var(--sp-2);align-items:center;flex-wrap:wrap;">
        <!-- Apple Real-Time Category Viewers Gimmick -->
        <div class="apple-cat-live-pill" id="catLivePill" title="สถิติผู้เข้าชมสดในหมวดหมู่นี้">
          <span class="apple-live-pulse-dot"></span>
          <span>กำลังมี <strong id="catLiveShopperCount" class="apple-cat-live-num">...</strong> คนเลือกซื้อในหมวดนี้</span>
        </div>
        <span class="badge info" style="padding:6px 14px;font-size:var(--fs-sm);">พร้อมขาย <?= number_format($activeListingCount) ?> รายการ</span>
        <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/compare">เปรียบเทียบประกาศ</a>
      </div>
    </div>
  </div>

  <div class="row" style="align-items:flex-start;gap:var(--sp-5);">
    <!-- Left Filter Column -->
    <aside class="glass panel squircle" style="width:300px;flex-shrink:0;padding:var(--sp-5);">
      <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-4);">ตัวกรองเฉพาะหมวด</h3>
      <form method="get" action="">
        <input type="hidden" name="sort" value="<?= Security::e($sort) ?>">
        <div class="field">
          <label>ค้นหาคำสำคัญ</label>
          <input type="text" name="q" value="<?= Security::e($q) ?>" class="input" placeholder="พิมพ์ชื่อรุ่น, ทำเล...">
        </div>

        <div class="field">
          <label>ช่วงราคา (บาท)</label>
          <div class="row" style="gap:6px;">
            <input type="number" name="min_price" value="<?= Security::e((string)$minP) ?>" class="input num" placeholder="ต่ำสุด">
            <span class="muted">-</span>
            <input type="number" name="max_price" value="<?= Security::e((string)$maxP) ?>" class="input num" placeholder="สูงสุด">
          </div>
        </div>

        <?php foreach ($filterAttributes as $filterAttribute): ?>
          <?php
            $filterKey = (string)$filterAttribute['attr_key'];
            $filterName = 'attr_' . $filterKey;
            $filterValue = $_GET[$filterName] ?? '';
            $filterOptions = json_decode((string)$filterAttribute['options_json'], true) ?: [];
          ?>
          <div class="field">
            <label><?= Security::e($filterAttribute['attr_label']) ?></label>
            <?php if (in_array($filterAttribute['attr_type'], ['number', 'range'], true)): ?>
              <div class="row" style="gap:6px;">
                <input type="number" step="any" name="<?= Security::e($filterName) ?>_min" value="<?= Security::e((string)($_GET[$filterName . '_min'] ?? '')) ?>" class="input num" placeholder="ต่ำสุด">
                <input type="number" step="any" name="<?= Security::e($filterName) ?>_max" value="<?= Security::e((string)($_GET[$filterName . '_max'] ?? '')) ?>" class="input num" placeholder="สูงสุด">
              </div>
            <?php elseif ($filterAttribute['attr_type'] === 'select' || $filterAttribute['attr_type'] === 'boolean'): ?>
              <select name="<?= Security::e($filterName) ?>" class="input">
                <option value="">ทั้งหมด</option>
                <?php foreach (($filterAttribute['attr_type'] === 'boolean' ? ['1' => 'ใช่', '0' => 'ไม่ใช่'] : $filterOptions) as $optionValue => $optionLabel): ?>
                  <?php if (is_int($optionValue)) $optionValue = $optionLabel; ?>
                  <option value="<?= Security::e((string)$optionValue) ?>" <?= (string)$filterValue === (string)$optionValue ? 'selected' : '' ?>><?= Security::e((string)$optionLabel) ?></option>
                <?php endforeach; ?>
              </select>
            <?php elseif ($filterAttribute['attr_type'] === 'multiselect'): ?>
              <select name="<?= Security::e($filterName) ?>[]" class="input" multiple>
                <?php foreach ($filterOptions as $option): ?>
                  <option value="<?= Security::e((string)$option) ?>" <?= is_array($filterValue) && in_array((string)$option, $filterValue, true) ? 'selected' : '' ?>><?= Security::e((string)$option) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="text" name="<?= Security::e($filterName) ?>" value="<?= Security::e(is_scalar($filterValue) ? (string)$filterValue : '') ?>" class="input">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary btn-block mb-2">กรองผลลัพธ์</button>
        <a href="<?= BASE_URL ?>/categories/<?= Security::e($code) ?>" class="btn btn-ghost btn-block" style="text-align:center;">ล้างตัวกรอง</a>
      </form>
    </aside>

    <!-- Right Listings Feed -->
    <div style="flex:1;">
      <div class="row spread mb-4">
        <div style="font-size:var(--fs-sm);" class="muted">
          แสดง <strong><?= count($listings) ?></strong> รายการในหมวดนี้
        </div>
        <div class="row" style="gap:var(--sp-2)">
          <span class="muted" style="font-size:var(--fs-xs)">เรียงตาม:</span>
          <select class="input" style="padding:4px 10px;font-size:var(--fs-xs);width:auto;" onchange="const url=new URL(location.href);url.searchParams.set('sort',this.value);location.href=url">
            <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>ลงประกาศล่าสุด</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>ราคา: ต่ำไปสูง</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>ราคา: สูงไปต่ำ</option>
          </select>
        </div>
      </div>

      <div class="kingdom-listing-grid">
        <?php foreach ($listings as $l): 
          $cardItem = $l;
          $cardCategory = $cat;
          $cardFavorites = $userFavIds;
          include BELUGA_ROOT . '/views/components/listing-card.php';
        endforeach; if (!$listings): ?>
          <div class="glass panel squircle" style="grid-column:1/-1;text-align:center;padding:var(--sp-8);">
            <div style="font-size:3rem;margin-bottom:var(--sp-3);">🔍</div>
            <h3 style="font-size:var(--fs-lg);font-weight:700;">ไม่พบรายการที่ตรงกับเงื่อนไข</h3>
            <p class="muted" style="margin-bottom:var(--sp-4);">ลองปรับเปลี่ยนตัวกรอง หรือค้นหาด้วยคำอื่น</p>
            <a href="<?= BASE_URL ?>/categories/<?= Security::e($code) ?>" class="btn btn-ghost">รีเซ็ตตัวกรองทั้งหมด</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<script>
// Synchronize Category Shopper Presence Gimmick
if (window.BelugaTraffic && window.BelugaTraffic.onUpdate) {
  window.BelugaTraffic.onUpdate(function(data) {
    if (!data) return;
    const catCode = '<?= Security::e($cat['code']) ?>';
    const shopperCountEl = document.getElementById('catLiveShopperCount');
    
    let currentCat = null;
    if (Array.isArray(data.categories)) {
      currentCat = data.categories.find(c => c.code === catCode);
    }
    if (!currentCat && data.current_cat) {
      currentCat = data.current_cat;
    }

    if (shopperCountEl && currentCat && currentCat.online) {
      shopperCountEl.textContent = Number(currentCat.online).toLocaleString('th-TH');
    }
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
