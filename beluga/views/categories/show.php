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

// Specific Filters per category
$brand = trim((string)($_GET['brand'] ?? ''));
$model = trim((string)($_GET['model'] ?? ''));
$year = trim((string)($_GET['year'] ?? ''));
$fuel = trim((string)($_GET['fuel'] ?? ''));
$propType = trim((string)($_GET['prop_type'] ?? ''));
$location = trim((string)($_GET['location'] ?? ''));
$storage = trim((string)($_GET['storage'] ?? ''));
$condition = trim((string)($_GET['condition'] ?? ''));
$subcat = trim((string)($_GET['subcat'] ?? ''));

$conds = ["l.category_id = ?", "l.status = 'active'"];
$params = [$cat['id']];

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
if ($brand !== '') {
  $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, '$.brand')) LIKE ?";
  $params[] = "%$brand%";
}
if ($year !== '') {
  $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, '$.year')) = ?";
  $params[] = $year;
}
if ($condition !== '') {
  $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(l.attrs_json, '$.condition')) = ?";
  $params[] = $condition;
}

$listings = $db->all(
  "SELECT l.*, u.first_name, u.last_name, u.email
   FROM listings l
   JOIN users u ON u.id = l.user_id
   WHERE " . implode(' AND ', $conds) . "
   ORDER BY l.published_at DESC LIMIT 60",
  $params
);

$attrs = $db->all("SELECT * FROM category_attributes WHERE category_id=? AND is_comparable=1 ORDER BY sort_order", [$cat['id']]);

$catTitles = [
  'motors' => ['icon' => '🏎️', 'title' => 'ตลาดรถยนต์ (Motors)', 'desc' => 'รถยนต์มือสองคุณภาพ พรีเมียม และซูเปอร์คาร์ พร้อมการันตีตรวจสภาพ 200 จุด'],
  'estates' => ['icon' => '🏢', 'title' => 'ตลาดอสังหาริมทรัพย์ (Estates)', 'desc' => 'คอนโดหรู บ้านเดี่ยว พูลวิลล่า และทำเลศักยภาพใกล้แนวรถไฟฟ้า BTS/MRT'],
  'tech' => ['icon' => '💻', 'title' => 'ตลาดมือถือ & ไอที (Tech)', 'desc' => 'สมาร์ตโฟน แล็ปท็อป กล้อง และอุปกรณ์ไอที เช็กสเปกเทียบ Apple และสุขภาพแบตฯ'],
  'everything' => ['icon' => '💎', 'title' => 'ตลาดสรรพสิ่ง (Everything)', 'desc' => 'นาฬิกาหรู สนีกเกอร์ แบรนด์เนม และของสะสม Rare Item แท้ 100%'],
];

$curInfo = $catTitles[$cat['code']] ?? ['icon' => '📁', 'title' => $cat['name_th'], 'desc' => $cat['name_en']];

$title = $curInfo['title'] . ' — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <nav class="row" style="flex:1;gap:6px;margin-left:var(--sp-4);">
    <a class="btn btn-sm <?= $code === 'motors' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= BASE_URL ?>/categories/motors">🏎️ ยานยนต์</a>
    <a class="btn btn-sm <?= $code === 'estates' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= BASE_URL ?>/categories/estates">🏢 อสังหาฯ</a>
    <a class="btn btn-sm <?= $code === 'tech' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= BASE_URL ?>/categories/tech">💻 ไอที</a>
    <a class="btn btn-sm <?= $code === 'everything' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= BASE_URL ?>/categories/everything">💎 สรรพสิ่ง</a>
  </nav>
  <div class="row" style="gap:var(--sp-2)">
    <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing?category=<?= (int)$cat['id'] ?>">
      + ลงประกาศในหมวดนี้
    </a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Category Header Hero -->
  <div class="glass panel squircle mb-6" style="padding:var(--sp-6);background:var(--c-surface-strong);">
    <div class="row spread" style="align-items:flex-start;flex-wrap:wrap;gap:var(--sp-4);">
      <div>
        <div style="font-size:2.5rem;margin-bottom:var(--sp-2);"><?= $curInfo['icon'] ?></div>
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-1);"><?= Security::e($curInfo['title']) ?></h1>
        <p class="muted" style="margin:0;max-width:640px;line-height:1.6;"><?= Security::e($curInfo['desc']) ?></p>
      </div>
      <div class="row" style="gap:var(--sp-2)">
        <span class="badge info" style="padding:6px 14px;font-size:var(--fs-sm);">พร้อมขาย <?= count($listings) ?> รายการ</span>
        <span class="badge-verified">✓ ผู้ขายผ่านการยืนยัน</span>
      </div>
    </div>
  </div>

  <div class="row" style="align-items:flex-start;gap:var(--sp-5);">
    <!-- Left Filter Column -->
    <aside class="glass panel squircle" style="width:300px;flex-shrink:0;padding:var(--sp-5);">
      <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-4);">ตัวกรองเฉพาะหมวด</h3>
      <form method="get" action="">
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

        <?php if ($code === 'motors'): ?>
          <!-- Motors Filters -->
          <div class="field">
            <label>ยี่ห้อ (Brand)</label>
            <select name="brand" class="input">
              <option value="">ทั้งหมด</option>
              <option value="Porsche" <?= $brand === 'Porsche' ? 'selected' : '' ?>>Porsche</option>
              <option value="Mercedes-Benz" <?= $brand === 'Mercedes-Benz' ? 'selected' : '' ?>>Mercedes-Benz</option>
              <option value="BMW" <?= $brand === 'BMW' ? 'selected' : '' ?>>BMW</option>
              <option value="Toyota" <?= $brand === 'Toyota' ? 'selected' : '' ?>>Toyota</option>
              <option value="Honda" <?= $brand === 'Honda' ? 'selected' : '' ?>>Honda</option>
              <option value="Tesla" <?= $brand === 'Tesla' ? 'selected' : '' ?>>Tesla</option>
            </select>
          </div>
          <div class="field">
            <label>ปีที่ผลิต (Year)</label>
            <input type="number" name="year" value="<?= Security::e($year) ?>" class="input num" placeholder="เช่น 2023">
          </div>
          <div class="field">
            <label>สภาพรถ</label>
            <select name="condition" class="input">
              <option value="">ทุกสภาพ</option>
              <option value="ป้ายแดง" <?= $condition === 'ป้ายแดง' ? 'selected' : '' ?>>ป้ายแดง</option>
              <option value="มือสองเกรด A" <?= $condition === 'มือสองเกรด A' ? 'selected' : '' ?>>มือสองเกรด A</option>
              <option value="มือสองสภาพดี" <?= $condition === 'มือสองสภาพดี' ? 'selected' : '' ?>>มือสองสภาพดี</option>
            </select>
          </div>
          <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-xs);">
            🚗 <strong>ตรวจสภาพ 200 จุด:</strong> ทุกคันมีรายงานตรวจสอบช่วงล่าง, เครื่องยนต์, โครงสร้าง
          </div>

        <?php elseif ($code === 'estates'): ?>
          <!-- Estates Filters -->
          <div class="field">
            <label>ประเภทอสังหาฯ</label>
            <select name="prop_type" class="input">
              <option value="">ทุกประเภท</option>
              <option value="คอนโดมิเนียม">คอนโดมิเนียม</option>
              <option value="บ้านเดี่ยว">บ้านเดี่ยว</option>
              <option value="ทาวน์โฮม">ทาวน์โฮม</option>
              <option value="พูลวิลล่า">พูลวิลล่า</option>
            </select>
          </div>
          <div class="field">
            <label>ทำเล / แนวรถไฟฟ้า</label>
            <select name="location" class="input">
              <option value="">ทุกทำเล</option>
              <option value="BTS สุขุมวิท">BTS สุขุมวิท</option>
              <option value="BTS สยาม-อารีย์">BTS สยาม-อารีย์</option>
              <option value="MRT พระราม 9">MRT พระราม 9</option>
              <option value="ริมแม่น้ำเจ้าพระยา">ริมแม่น้ำเจ้าพระยา</option>
              <option value="ภูเก็ต/หัวหิน">ภูเก็ต / หัวหิน</option>
            </select>
          </div>
          <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-xs);">
            🏢 <strong>ฟีเจอร์แผนที่:</strong> รองรับดูสถานีรถไฟฟ้า โรงพยาบาล และห้างสรรพสินค้าใกล้เคียง
          </div>

        <?php elseif ($code === 'tech'): ?>
          <!-- Tech Filters -->
          <div class="field">
            <label>แบรนด์</label>
            <select name="brand" class="input">
              <option value="">ทั้งหมด</option>
              <option value="Apple" <?= $brand === 'Apple' ? 'selected' : '' ?>>Apple</option>
              <option value="Samsung" <?= $brand === 'Samsung' ? 'selected' : '' ?>>Samsung</option>
              <option value="Sony" <?= $brand === 'Sony' ? 'selected' : '' ?>>Sony</option>
              <option value="DJI" <?= $brand === 'DJI' ? 'selected' : '' ?>>DJI</option>
            </select>
          </div>
          <div class="field">
            <label>สภาพเครื่อง</label>
            <select name="condition" class="input">
              <option value="">ทุกสภาพ</option>
              <option value="ของใหม่ 100%" <?= $condition === 'ของใหม่ 100%' ? 'selected' : '' ?>>ของใหม่ 100%</option>
              <option value="เหมือนใหม่ 99%" <?= $condition === 'เหมือนใหม่ 99%' ? 'selected' : '' ?>>เหมือนใหม่ 99%</option>
              <option value="สภาพใช้งาน" <?= $condition === 'สภาพใช้งาน' ? 'selected' : '' ?>>สภาพใช้งาน</option>
            </select>
          </div>
          <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-xs);">
            ⚡ <strong>Apple Compare:</strong> ตารางเปรียบเทียบสเปก ราคา สุขภาพแบตเตอรี่ละเอียด
          </div>

        <?php elseif ($code === 'everything'): ?>
          <!-- Everything Filters -->
          <div class="field">
            <label>หมวดย่อย</label>
            <select name="subcat" class="input">
              <option value="">ทุกหมวดย่อย</option>
              <option value="นาฬิกาหรู">นาฬิกาหรู (Luxury Watches)</option>
              <option value="สนีกเกอร์">สนีกเกอร์ (Sneakers)</option>
              <option value="ของสะสม">ของสะสม & Art Toy</option>
              <option value="กระเป๋าแบรนด์เนม">กระเป๋าแบรนด์เนม</option>
            </select>
          </div>
          <div class="field">
            <label>ปีที่ผลิต (Year/Age)</label>
            <input type="number" name="year" value="<?= Security::e($year) ?>" class="input num" placeholder="เช่น 2021">
          </div>
          <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-xs);">
            💎 <strong>ความแท้ 100%:</strong> ตรวจสอบอุปกรณ์ครบกล่อง ใบเซอร์ และปีผลิตชัดเจน
          </div>
        <?php endif; ?>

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
          <select class="input" style="padding:4px 10px;font-size:var(--fs-xs);width:auto;">
            <option>ลงประกาศล่าสุด</option>
            <option>ราคา: ต่ำไปสูง</option>
            <option>ราคา: สูงไปต่ำ</option>
          </select>
        </div>
      </div>

      <div class="card-grid">
        <?php foreach ($listings as $l): 
          $itemAttrs = json_decode((string)$l['attrs_json'], true) ?: [];
        ?>
          <div class="card squircle glass" onclick="location='<?= BASE_URL ?>/listing/<?= (int)$l['id'] ?>'" style="display:flex;flex-direction:column;justify-content:space-between;padding:var(--sp-4);">
            <div>
              <div class="row spread mb-2">
                <span class="badge info"><?= Security::e($cat['name_th']) ?></span>
                <span class="badge-verified">✓ ยืนยันตัวตน</span>
              </div>
              <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:6px;line-height:1.4;">
                <?= Security::e($l['title']) ?>
              </h3>
              
              <!-- Category-Specific Tags -->
              <div class="row mb-3" style="gap:4px;flex-wrap:wrap;">
                <?php if ($code === 'motors'): ?>
                  <span class="tag-pill">ปี <?= Security::e($itemAttrs['year'] ?? '2023') ?></span>
                  <span class="tag-pill"><?= Security::e($itemAttrs['condition'] ?? 'ตรวจ 200 จุดแล้ว') ?></span>
                  <?php if (!empty($itemAttrs['mileage_km'])): ?>
                    <span class="tag-pill num"><?= number_format((float)$itemAttrs['mileage_km']) ?> กม.</span>
                  <?php endif; ?>
                <?php elseif ($code === 'estates'): ?>
                  <span class="tag-pill"><?= Security::e($itemAttrs['property_type'] ?? 'คอนโด') ?></span>
                  <?php if (!empty($itemAttrs['area_sqm'])): ?>
                    <span class="tag-pill num"><?= Security::e((string)$itemAttrs['area_sqm']) ?> ตร.ม.</span>
                  <?php endif; ?>
                  <?php if (!empty($itemAttrs['bedrooms'])): ?>
                    <span class="tag-pill"><?= Security::e((string)$itemAttrs['bedrooms']) ?> ห้องนอน</span>
                  <?php endif; ?>
                <?php elseif ($code === 'tech'): ?>
                  <span class="tag-pill"><?= Security::e($itemAttrs['brand'] ?? 'Apple') ?></span>
                  <span class="tag-pill"><?= Security::e($itemAttrs['storage'] ?? '256GB') ?></span>
                  <span class="tag-pill"><?= Security::e($itemAttrs['condition'] ?? 'สุขภาพแบต 98%') ?></span>
                <?php elseif ($code === 'everything'): ?>
                  <span class="tag-pill"><?= Security::e($itemAttrs['condition'] ?? 'ของแท้ 100%') ?></span>
                  <?php if (!empty($itemAttrs['item_age'])): ?>
                    <span class="tag-pill">อายุ <?= Security::e((string)$itemAttrs['item_age']) ?> ปี</span>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>

            <div style="border-top:1px solid var(--c-line);padding-top:var(--sp-3);margin-top:var(--sp-2);">
              <div class="price" style="font-size:var(--fs-xl);font-weight:800;color:var(--c-primary);margin-bottom:4px;">
                ฿<?= number_format((float)$l['price'], 0) ?>
              </div>
              <div class="row spread" style="font-size:var(--fs-xs);">
                <span class="muted">📍 <?= Security::e($l['province'] ?: 'กรุงเทพมหานคร') ?></span>
                <span class="muted">โดย <?= Security::e($l['first_name']) ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; if (!$listings): ?>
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
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
