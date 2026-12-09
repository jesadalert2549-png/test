<?php
use Beluga\Core\{Database, Security, Auth, SearchParser};
$db = Database::i();

$q = trim((string)($_GET['q'] ?? ''));
$parsedQuery = SearchParser::parse($q);
$categoryParam = (string)($_GET['category'] ?? '');
$catId = ctype_digit($categoryParam) ? (int)$categoryParam : 0;
$forceAllCategories = $categoryParam === 'all';
$rawMinPrice = $_GET['min_price'] ?? '';
$rawMaxPrice = $_GET['max_price'] ?? '';
$minP = $rawMinPrice !== '' ? $rawMinPrice : ($parsedQuery['min_price'] ?? '');
$maxP = $rawMaxPrice !== '' ? $rawMaxPrice : ($parsedQuery['max_price'] ?? '');
$sort = $_GET['sort'] ?? 'latest';

if ($catId < 1 && !$forceAllCategories && $parsedQuery['category']) {
  $catId = (int)($db->val('SELECT id FROM categories WHERE code=? AND is_enabled=1', [$parsedQuery['category']]) ?? 0);
}
$activeSearchCategory = $catId
  ? $db->one('SELECT id, code, name_th FROM categories WHERE id=? AND is_enabled=1', [$catId])
  : null;
$selectedAttributes = $catId
  ? $db->all('SELECT * FROM category_attributes WHERE category_id=? AND is_filterable=1 ORDER BY sort_order, id', [$catId])
  : [];
$dynamicValues = [];
foreach ($selectedAttributes as $attribute) {
  $key = (string)$attribute['attr_key'];
  $value = $_GET['attr_' . $key] ?? null;
  if ($value === null && $parsedQuery['year'] && $key === 'year') $value = $parsedQuery['year'];
  if ($value === null && $parsedQuery['condition'] && $key === 'condition') $value = $parsedQuery['condition'];
  if ($value === null && $parsedQuery['location'] && in_array($key, ['location', 'area'], true)) $value = $parsedQuery['location'];
  $dynamicValues[$key] = $value;
}

$conds = ["l.status = 'active'"];
$params = [];

if ($parsedQuery['search_text'] !== '') {
  // Support both full-text and fallback like
  $conds[] = "(MATCH(l.title, l.description) AGAINST(? IN NATURAL LANGUAGE MODE) OR l.title LIKE ? OR l.description LIKE ?)";
  $params[] = $parsedQuery['search_text'];
  $params[] = '%' . $parsedQuery['search_text'] . '%';
  $params[] = '%' . $parsedQuery['search_text'] . '%';
}
if ($catId > 0) {
  $conds[] = "l.category_id = ?";
  $params[] = $catId;
}
if ($minP !== '' && is_numeric($minP)) {
  $conds[] = "l.price >= ?";
  $params[] = (float)$minP;
}
if ($maxP !== '' && is_numeric($maxP)) {
  $conds[] = "l.price <= ?";
  $params[] = (float)$maxP;
}
$filterChips = [];
if ($activeSearchCategory) {
  $filterChips[] = 'หมวด: ' . $activeSearchCategory['name_th'];
}
if ($minP !== '' && is_numeric($minP)) $filterChips[] = 'ราคาตั้งแต่ ' . number_format((float)$minP) . ' ฿';
if ($maxP !== '' && is_numeric($maxP)) $filterChips[] = 'ราคา ≤ ' . number_format((float)$maxP) . ' ฿';
if ($parsedQuery['condition']) $filterChips[] = 'สภาพ: ' . $parsedQuery['condition'];
if ($parsedQuery['year']) $filterChips[] = 'ปี ' . $parsedQuery['year'];
if ($parsedQuery['location']) $filterChips[] = 'ทำเล: ' . $parsedQuery['location'];

foreach ($selectedAttributes as $attribute) {
  $key = (string)$attribute['attr_key'];
  $path = '$.' . $key;
  $value = $dynamicValues[$key] ?? null;
  if (in_array($attribute['attr_type'], ['number', 'range'], true)) {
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
  } elseif ($attribute['attr_type'] === 'multiselect' && is_array($value)) {
    $options = json_decode((string)$attribute['options_json'], true) ?: [];
    foreach (array_intersect(array_map('strval', $value), $options) as $selected) {
      $conds[] = 'JSON_CONTAINS(JSON_EXTRACT(l.attrs_json, ?), JSON_QUOTE(?))';
      $params[] = $path;
      $params[] = $selected;
    }
  } elseif (is_scalar($value) && (string)$value !== '') {
    $value = trim((string)$value);
    if (in_array($attribute['attr_type'], ['select', 'boolean'], true)) {
      $options = $attribute['attr_type'] === 'boolean' ? ['0', '1'] : (json_decode((string)$attribute['options_json'], true) ?: []);
      if (in_array($value, $options, true)) {
        $conds[] = 'JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) = ?';
        $params[] = $path;
        $params[] = $value;
      }
    } else {
      $conds[] = 'JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, ?)) LIKE ?';
      $params[] = $path;
      $params[] = '%' . $value . '%';
    }
  }
}

$orderBy = "l.published_at DESC";
if ($sort === 'latest') $orderBy = "l.boosted_at DESC, l.published_at DESC";
if ($sort === 'price_asc') $orderBy = "l.price ASC, l.boosted_at DESC, l.published_at DESC";
if ($sort === 'price_desc') $orderBy = "l.price DESC, l.boosted_at DESC, l.published_at DESC";

$results = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, l.boosted_at, l.published_at, l.owner_name,
          l.video_embed_url, l.video_path, l.video_url, l.video_type,
          c.id AS cat_id, c.code AS cat_code, c.name_th AS category,
          u.first_name, u.last_name, u.avatar_path,
          v.user_id AS verified_seller_id,
          li.image_url, li.thumb_url, li.file_path,
          limg.all_gallery_images
   FROM listings l
   JOIN categories c ON c.id = l.category_id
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
   ORDER BY $orderBy LIMIT 80",
  $params
);

$userFavIds = [];
if (Auth::check()) {
  $userFavIds = array_column(
    $db->all("SELECT listing_id FROM listing_favorites WHERE user_id = ?", [Auth::id()]),
    'listing_id'
  );
}

if ($q !== '') {
  $db->q("INSERT INTO search_queries (user_id, q, category_id, result_count) VALUES (?, ?, ?, ?)",
    [Auth::id(), $q, $catId ?: null, count($results)]);
}

$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");
$comparableAttributes = [];
foreach ($db->all('SELECT category_id, attr_key, attr_label FROM category_attributes WHERE is_comparable=1 ORDER BY sort_order') as $attribute) {
  $comparableAttributes[(int)$attribute['category_id']][] = $attribute;
}

// Count per category tab
$catCounts = [];
foreach ($cats as $c) {
  $catCounts[$c['id']] = (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=? AND status='active'", [$c['id']]);
}

$title = ($q ? "ผลการค้นหา \"$q\"" : "ค้นหาข้ามทุกอาณาจักร") . " — Beluga.com";
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>

<main class="marketplace-main" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Big Search Bar with Tabs -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-6);">
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-4);text-align:center;">
      ผลการค้นหาข้ามทุกอาณาจักร (Universal Search)
    </h1>

    <form method="get" action="<?= BASE_URL ?>/search">
      <div class="row mb-4" style="gap:var(--sp-2);background:var(--c-surface-solid);padding:6px;border-radius:var(--r-full);border:1px solid var(--c-line);box-shadow:var(--sh-1)">
        <input type="text" name="q" value="<?= Security::e($q) ?>" placeholder="ค้นหารถยนต์, คอนโดใกล้รถไฟฟ้า, iPhone 15, นาฬิกา Rolex..." class="input" style="flex:1;border:none;background:transparent;padding-left:18px;">
        <button type="submit" class="btn btn-primary" style="padding:10px 24px;">ค้นหา</button>
      </div>

      <!-- Category Filter Tabs -->
      <div class="row mb-3" style="gap:6px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/search?q=<?= urlencode($q) ?>&category=all" class="btn btn-sm <?= $catId === 0 ? 'btn-primary' : 'btn-ghost' ?>">
          ทั้งหมด (<?= number_format((int)$db->val("SELECT COUNT(*) FROM listings WHERE status='active'")) ?>)
        </a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= BASE_URL ?>/search?q=<?= urlencode($q) ?>&category=<?= (int)$c['id'] ?>" class="btn btn-sm <?= $catId === (int)$c['id'] ? 'btn-primary' : 'btn-ghost' ?>">
            <?= Security::e($c['name_th']) ?> (<?= $catCounts[$c['id']] ?? 0 ?>)
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($filterChips): ?>
        <div class="row mb-3" style="gap:6px;flex-wrap:wrap;" aria-label="ระบบเข้าใจการค้นหา">
          <?php foreach ($filterChips as $chip): ?><span class="badge info"><?= Security::e($chip) ?></span><?php endforeach; ?>
          <?php if ($parsedQuery['search_text'] !== ''): ?><span class="badge"><?= Security::e('คำค้น: ' . $parsedQuery['search_text']) ?></span><?php endif; ?>
          <a class="btn btn-xs btn-ghost" href="<?= BASE_URL ?>/search">ล้างเงื่อนไข</a>
        </div>
      <?php endif; ?>

      <!-- Secondary Filters: Price Range & Sort Order -->
      <div class="row spread" style="flex-wrap:wrap;gap:var(--sp-2);padding-top:var(--sp-2);border-top:1px solid var(--c-line);">
        <div class="row" style="gap:6px;">
          <span class="muted" style="font-size:var(--fs-xs)">ช่วงราคา:</span>
          <input type="number" name="min_price" value="<?= Security::e((string)$minP) ?>" placeholder="ต่ำสุด" class="input num" style="width:110px;padding:4px 8px;font-size:var(--fs-xs);">
          <span class="muted">-</span>
          <input type="number" name="max_price" value="<?= Security::e((string)$maxP) ?>" placeholder="สูงสุด" class="input num" style="width:110px;padding:4px 8px;font-size:var(--fs-xs);">
          <button type="submit" class="btn btn-sm btn-ghost">กรอง</button>
        </div>
        <?php foreach ($selectedAttributes as $attribute): ?>
          <?php
            $key = (string)$attribute['attr_key'];
            $filterValue = $dynamicValues[$key] ?? '';
            $options = json_decode((string)$attribute['options_json'], true) ?: [];
          ?>
          <div class="field">
            <label><?= Security::e($attribute['attr_label']) ?></label>
            <?php if (in_array($attribute['attr_type'], ['number', 'range'], true)): ?>
              <div class="row" style="gap:6px;">
                <input type="number" step="any" name="attr_<?= Security::e($key) ?>_min" value="<?= Security::e((string)($_GET['attr_' . $key . '_min'] ?? '')) ?>" placeholder="ต่ำสุด" class="input num" style="width:110px;">
                <input type="number" step="any" name="attr_<?= Security::e($key) ?>_max" value="<?= Security::e((string)($_GET['attr_' . $key . '_max'] ?? '')) ?>" placeholder="สูงสุด" class="input num" style="width:110px;">
              </div>
            <?php elseif (in_array($attribute['attr_type'], ['select', 'boolean'], true)): ?>
              <select name="attr_<?= Security::e($key) ?>" class="input">
                <option value="">ทั้งหมด</option>
                <?php foreach (($attribute['attr_type'] === 'boolean' ? ['1' => 'ใช่', '0' => 'ไม่ใช่'] : $options) as $optionValue => $optionLabel): ?>
                  <?php if (is_int($optionValue)) $optionValue = $optionLabel; ?>
                  <option value="<?= Security::e((string)$optionValue) ?>" <?= (string)$filterValue === (string)$optionValue ? 'selected' : '' ?>><?= Security::e((string)$optionLabel) ?></option>
                <?php endforeach; ?>
              </select>
            <?php elseif ($attribute['attr_type'] === 'multiselect'): ?>
              <select name="attr_<?= Security::e($key) ?>[]" class="input" multiple>
                <?php foreach ($options as $option): ?><option value="<?= Security::e((string)$option) ?>" <?= is_array($filterValue) && in_array((string)$option, $filterValue, true) ? 'selected' : '' ?>><?= Security::e((string)$option) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="text" name="attr_<?= Security::e($key) ?>" value="<?= Security::e(is_scalar($filterValue) ? (string)$filterValue : '') ?>" class="input">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <div class="row" style="gap:6px;">
          <span class="muted" style="font-size:var(--fs-xs)">จัดเรียง:</span>
          <select name="sort" class="input" style="padding:4px 10px;font-size:var(--fs-xs);width:auto;" onchange="this.form.submit()">
            <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>ประกาศล่าสุด</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>ราคา: ต่ำไปสูง</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>ราคา: สูงไปต่ำ</option>
          </select>
        </div>
      </div>
    </form>
  </div>

  <!-- Search Results Cards -->
  <div class="row spread mb-4">
    <div class="muted" style="font-size:var(--fs-sm);">
      พบ <strong><?= count($results) ?></strong> รายการที่ตรงกับคำค้นหา
    </div>
  </div>

  <div class="kingdom-listing-grid">
    <?php foreach ($results as $r): 
      $cardItem = $r;
      $cardCategory = [
        'name_th' => $r['category'],
        'code' => $r['cat_code'],
      ];
      $cardFavorites = $userFavIds;
      include BELUGA_ROOT . '/views/components/listing-card.php';
    endforeach; if (!$results): ?>
      <div class="glass panel squircle" style="grid-column:1/-1;text-align:center;padding:var(--sp-8);">
        <div style="font-size:3rem;margin-bottom:var(--sp-3);">🔎</div>
        <h3 style="font-size:var(--fs-lg);font-weight:700;">ไม่พบรายการประกาศที่ตรงกับคำค้นหา</h3>
        <p class="muted" style="margin-bottom:var(--sp-4);">ลองปรับคำค้นหาให้กว้างขึ้น หรือค้นหาตามหมวดหมู่</p>
        <a href="<?= BASE_URL ?>/" class="btn btn-primary">กลับหน้าแรก</a>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
