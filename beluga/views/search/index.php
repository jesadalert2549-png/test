<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();

$q = trim((string)($_GET['q'] ?? ''));
$catId = (int)($_GET['category'] ?? 0);
$minP = $_GET['min_price'] ?? '';
$maxP = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'latest';

$conds = ["l.status = 'active'"];
$params = [];

if ($q !== '') {
  // Support both full-text and fallback like
  $conds[] = "(MATCH(l.title, l.description) AGAINST(? IN NATURAL LANGUAGE MODE) OR l.title LIKE ? OR l.description LIKE ?)";
  $params[] = $q;
  $params[] = "%$q%";
  $params[] = "%$q%";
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

$orderBy = "l.published_at DESC";
if ($sort === 'price_asc') $orderBy = "l.price ASC";
if ($sort === 'price_desc') $orderBy = "l.price DESC";

$results = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, c.id AS cat_id, c.code AS cat_code, c.name_th AS category, u.first_name
   FROM listings l
   JOIN categories c ON c.id = l.category_id
   JOIN users u ON u.id = l.user_id
   WHERE " . implode(' AND ', $conds) . "
   ORDER BY $orderBy LIMIT 80",
  $params
);

if ($q !== '') {
  $db->q("INSERT INTO search_queries (user_id, q, category_id, result_count) VALUES (?, ?, ?, ?)",
    [Auth::id(), $q, $catId ?: null, count($results)]);
}

$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");

// Count per category tab
$catCounts = [];
foreach ($cats as $c) {
  $catCounts[$c['id']] = (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=? AND status='active'", [$c['id']]);
}

$title = ($q ? "ผลการค้นหา \"$q\"" : "ค้นหาข้ามทุกอาณาจักร") . " — Beluga.com";
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div></div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศขาย</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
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
        <a href="<?= BASE_URL ?>/search?q=<?= urlencode($q) ?>&category=0" class="btn btn-sm <?= $catId === 0 ? 'btn-primary' : 'btn-ghost' ?>">
          ทั้งหมด (<?= count($results) ?>)
        </a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= BASE_URL ?>/search?q=<?= urlencode($q) ?>&category=<?= (int)$c['id'] ?>" class="btn btn-sm <?= $catId === (int)$c['id'] ? 'btn-primary' : 'btn-ghost' ?>">
            <?= Security::e($c['name_th']) ?> (<?= $catCounts[$c['id']] ?? 0 ?>)
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Secondary Filters: Price Range & Sort Order -->
      <div class="row spread" style="flex-wrap:wrap;gap:var(--sp-2);padding-top:var(--sp-2);border-top:1px solid var(--c-line);">
        <div class="row" style="gap:6px;">
          <span class="muted" style="font-size:var(--fs-xs)">ช่วงราคา:</span>
          <input type="number" name="min_price" value="<?= Security::e((string)$minP) ?>" placeholder="ต่ำสุด" class="input num" style="width:110px;padding:4px 8px;font-size:var(--fs-xs);">
          <span class="muted">-</span>
          <input type="number" name="max_price" value="<?= Security::e((string)$maxP) ?>" placeholder="สูงสุด" class="input num" style="width:110px;padding:4px 8px;font-size:var(--fs-xs);">
          <button type="submit" class="btn btn-sm btn-ghost">กรอง</button>
        </div>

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

  <div class="card-grid">
    <?php foreach ($results as $r): 
      $attrs = json_decode((string)$r['attrs_json'], true) ?: [];
    ?>
      <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/listing/<?= (int)$r['id'] ?>'" style="display:flex;flex-direction:column;justify-content:space-between;padding:var(--sp-4);">
        <div>
          <div class="row spread mb-2">
            <span class="badge info"><?= Security::e($r['category']) ?></span>
            <span class="badge-verified">✓ ยืนยันตัวตน</span>
          </div>
          <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:6px;line-height:1.4;">
            <?= Security::e($r['title']) ?>
          </h3>
          <div class="row mb-2" style="gap:4px;flex-wrap:wrap;">
            <?php if (!empty($attrs['brand'])): ?><span class="tag-pill"><?= Security::e($attrs['brand']) ?></span><?php endif; ?>
            <?php if (!empty($attrs['year'])): ?><span class="tag-pill">ปี <?= Security::e($attrs['year']) ?></span><?php endif; ?>
            <?php if (!empty($attrs['condition'])): ?><span class="tag-pill"><?= Security::e($attrs['condition']) ?></span><?php endif; ?>
          </div>
        </div>
        <div style="border-top:1px solid var(--c-line);padding-top:var(--sp-3);">
          <div class="price" style="font-size:var(--fs-xl);font-weight:800;color:var(--c-primary);margin-bottom:4px;">
            ฿<?= number_format((float)$r['price'], 0) ?>
          </div>
          <div class="row spread" style="font-size:var(--fs-xs);">
            <span class="muted">📍 <?= Security::e($r['province'] ?: 'กรุงเทพมหานคร') ?></span>
            <span class="muted">โดย <?= Security::e($r['first_name']) ?></span>
          </div>
        </div>
      </div>
    <?php endforeach; if (!$results): ?>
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
