<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();

$siteName = (string)($db->val("SELECT value_text FROM settings WHERE group_name='site' AND key_name='site_name'") ?: 'Beluga.com');
$tagline = (string)($db->val("SELECT value_text FROM settings WHERE group_name='site' AND key_name='site_tagline'") ?: 'ศูนย์รวมมหาตลาดครบวงจร อสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง');

$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");
$catIcons = ['estates' => '🏢', 'motors' => '🏎️', 'tech' => '💻', 'everything' => '💎'];
$catBanners = [
  'estates' => ['desc' => 'คอนโดหรู บ้านเดี่ยว วิลล่า และที่ดินทำเลทอง BTS/MRT', 'count' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=1 AND status='active'")],
  'motors' => ['desc' => 'รถยนต์นำเข้า ยานยนต์มือสอง ตรวจสภาพ 200 จุดพร้อมการันตี', 'count' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=2 AND status='active'")],
  'tech' => ['desc' => 'สมาร์ตโฟน แล็ปท็อป แท็บเล็ต อุปกรณ์ไอทีชั้นนำ เช็กสุขภาพแบต', 'count' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=3 AND status='active'")],
  'everything' => ['desc' => 'นาฬิกาแบรนด์เนม สนีกเกอร์ ของสะสมระดับ Rare Item ของแท้ 100%', 'count' => (int)$db->val("SELECT COUNT(*) FROM listings WHERE category_id=4 AND status='active'")],
];

// Daily Recommended / Featured Listings (Real DB)
$feat = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, c.code AS cat_code, c.name_th AS cat_name
   FROM listings l
   JOIN categories c ON c.id=l.category_id WHERE l.status='active'
   ORDER BY l.published_at DESC LIMIT 8");

$menu = $db->all(
  "SELECT n.label, n.url FROM nav_items n
   JOIN nav_menus m ON m.id=n.menu_id
   WHERE m.slug='header' AND n.is_visible=1
     AND (n.permission_code IS NULL)
   ORDER BY n.sort_order");

$title = 'Beluga.com — ' . $tagline;
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<!-- Top Navigation (No Admin Link on Public Screen as required) -->
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;letter-spacing:-.02em;">
    Beluga<span style="color:var(--c-primary)">.com</span>
  </div>
  
  <nav class="row" style="flex:1;gap:6px;margin-left:var(--sp-4);">
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">หน้าแรก</a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/motors">🏎️ ยานยนต์</a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/estates">🏢 อสังหาริมทรัพย์</a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/tech">💻 ไอที</a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/everything">💎 สรรพสิ่ง</a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/packages">แพ็กเกจ</a>
  </nav>

  <div class="row" style="gap:var(--sp-2)">
    <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">
      <span>+</span> ลงประกาศขาย
    </a>
    <?php if (Auth::check()): ?>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ดของฉัน</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/logout">ออกจากระบบ</a>
    <?php else: ?>
      <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/login">เข้าสู่ระบบ / สมาชิก</a>
    <?php endif; ?>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Cross-Category Search Bar -->
  <section class="glass panel squircle mb-6" style="padding:var(--sp-6);box-shadow:var(--sh-2)">
    <div style="text-align:center;max-width:700px;margin:0 auto var(--sp-5);">
      <h1 style="font-size:var(--fs-3xl);font-weight:800;letter-spacing:-.02em;margin-bottom:var(--sp-2);">
        ค้นพบทุกสรรพสิ่งในอาณาจักรเดียว
      </h1>
      <p class="muted" style="font-size:var(--fs-md);margin:0;">
        แพลตฟอร์มตลาดสากลที่เชื่อมต่อผู้ซื้อและผู้ขายผ่านระบบ Escrow ปลอดภัย 100%
      </p>
    </div>

    <form action="<?= BASE_URL ?>/search" method="get" class="row" style="gap:var(--sp-2);background:var(--c-surface-solid);padding:6px;border-radius:var(--r-full);border:1px solid var(--c-line);box-shadow:var(--sh-1)">
      <select name="category" class="input" style="width:160px;border:none;background:transparent;font-weight:600;padding-left:16px;">
        <option value="0">ทุกหมวดหมู่</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['name_th']) ?></option>
        <?php endforeach; ?>
      </select>
      <div style="width:1px;height:24px;background:var(--c-line)"></div>
      <input type="text" name="q" placeholder="ค้นหารถยนต์, คอนโดใกล้รถไฟฟ้า, MacBook M3, นาฬิกา Rolex..." class="input" style="flex:1;border:none;background:transparent;padding-left:12px;">
      <button type="submit" class="btn btn-primary" style="padding:10px 24px;">
        🔍 ค้นหาทันที
      </button>
    </form>
  </section>

  <!-- Bento Grid 4 Main Market Realms -->
  <section class="mb-6">
    <div class="row spread mb-4">
      <div>
        <h2 style="font-size:var(--fs-xl);font-weight:700;margin:0;">4 มหาตลาดหลัก</h2>
        <p class="muted" style="font-size:var(--fs-sm);margin:2px 0 0;">เลือกเข้าชมตลาดที่คุณต้องการ พร้อมตัวกรองสเปกละเอียด</p>
      </div>
      <span class="badge info">Realtime Database Sync</span>
    </div>

    <div class="bento-grid">
      <!-- Motors Card -->
      <div class="bento-col-6">
        <a href="<?= BASE_URL ?>/categories/motors" class="card squircle glass" style="display:block;height:100%;text-decoration:none;color:inherit;padding:var(--sp-5);border-top:4px solid #0a63e8;">
          <div class="row spread mb-2">
            <span style="font-size:2.4rem;">🏎️</span>
            <span class="badge info"><?= $catBanners['motors']['count'] ?> รายการพร้อมขาย</span>
          </div>
          <h3 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:4px;">ตลาดรถยนต์ (Motors)</h3>
          <p class="muted" style="font-size:var(--fs-sm);line-height:1.6;margin-bottom:var(--sp-4);">
            <?= $catBanners['motors']['desc'] ?>
          </p>
          <div class="row" style="gap:6px;flex-wrap:wrap;">
            <span class="tag-pill">✓ ตรวจ 200 จุด</span>
            <span class="tag-pill">✓ การันตีไมล์แท้</span>
            <span class="tag-pill">✓ รถยุโรป / ญี่ปุ่น</span>
            <span class="tag-pill">✓ นัดทดลองขับ</span>
          </div>
        </a>
      </div>

      <!-- Estates Card -->
      <div class="bento-col-6">
        <a href="<?= BASE_URL ?>/categories/estates" class="card squircle glass" style="display:block;height:100%;text-decoration:none;color:inherit;padding:var(--sp-5);border-top:4px solid #16a34a;">
          <div class="row spread mb-2">
            <span style="font-size:2.4rem;">🏢</span>
            <span class="badge success"><?= $catBanners['estates']['count'] ?> โครงการ</span>
          </div>
          <h3 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:4px;">ตลาดอสังหาริมทรัพย์ (Estates)</h3>
          <p class="muted" style="font-size:var(--fs-sm);line-height:1.6;margin-bottom:var(--sp-4);">
            <?= $catBanners['estates']['desc'] ?>
          </p>
          <div class="row" style="gap:6px;flex-wrap:wrap;">
            <span class="tag-pill">✓ ติด BTS/MRT</span>
            <span class="tag-pill">✓ วิวแม่น้ำ</span>
            <span class="tag-pill">✓ ตารางเปรียบเทียบ</span>
            <span class="tag-pill">✓ นัดชมโครงการ</span>
          </div>
        </a>
      </div>

      <!-- Tech Card -->
      <div class="bento-col-6">
        <a href="<?= BASE_URL ?>/categories/tech" class="card squircle glass" style="display:block;height:100%;text-decoration:none;color:inherit;padding:var(--sp-5);border-top:4px solid #8b5cf6;">
          <div class="row spread mb-2">
            <span style="font-size:2.4rem;">💻</span>
            <span class="badge" style="background:rgba(139,92,246,0.12);color:#8b5cf6;"><?= $catBanners['tech']['count'] ?> เครื่อง</span>
          </div>
          <h3 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:4px;">ตลาดมือถือ & ไอที (Tech)</h3>
          <p class="muted" style="font-size:var(--fs-sm);line-height:1.6;margin-bottom:var(--sp-4);">
            <?= $catBanners['tech']['desc'] ?>
          </p>
          <div class="row" style="gap:6px;flex-wrap:wrap;">
            <span class="tag-pill">✓ เช็กสุขภาพแบต</span>
            <span class="tag-pill">✓ สเปกเทียบ Apple</span>
            <span class="tag-pill">✓ ประกันศูนย์เหลือ</span>
            <span class="tag-pill">✓ Escrow ปลอดภัย</span>
          </div>
        </a>
      </div>

      <!-- Everything Card -->
      <div class="bento-col-6">
        <a href="<?= BASE_URL ?>/categories/everything" class="card squircle glass" style="display:block;height:100%;text-decoration:none;color:inherit;padding:var(--sp-5);border-top:4px solid #f59e0b;">
          <div class="row spread mb-2">
            <span style="font-size:2.4rem;">💎</span>
            <span class="badge warning"><?= $catBanners['everything']['count'] ?> ชิ้น</span>
          </div>
          <h3 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:4px;">ตลาดสรรพสิ่ง (Everything)</h3>
          <p class="muted" style="font-size:var(--fs-sm);line-height:1.6;margin-bottom:var(--sp-4);">
            <?= $catBanners['everything']['desc'] ?>
          </p>
          <div class="row" style="gap:6px;flex-wrap:wrap;">
            <span class="tag-pill">✓ นาฬิกาหรู</span>
            <span class="tag-pill">✓ สนีกเกอร์แท้</span>
            <span class="tag-pill">✓ ของสะสม Rare</span>
            <span class="tag-pill">✓ ระบุปีผลิต/สภาพ</span>
          </div>
        </a>
      </div>
    </div>
  </section>

  <!-- Daily Recommended Items (Featured) -->
  <section class="mb-6">
    <div class="row spread mb-4">
      <div>
        <h2 style="font-size:var(--fs-xl);font-weight:700;margin:0;">สินค้าแนะนำประจำวัน (Daily Picks)</h2>
        <p class="muted" style="font-size:var(--fs-sm);margin:2px 0 0;">คัดสรรรายการเด่น ผ่านการยืนยันตัวตนผู้ขายและตรวจสภาพแล้ว</p>
      </div>
      <a href="<?= BASE_URL ?>/search" class="btn btn-sm btn-ghost">ดูทั้งหมด →</a>
    </div>

    <div class="card-grid">
      <?php foreach ($feat as $f): ?>
        <a href="<?= BASE_URL ?>/listing/<?= (int)$f['id'] ?>" class="card squircle glass" style="text-decoration:none;color:inherit;padding:var(--sp-4);">
          <div class="row spread mb-2">
            <span class="badge info"><?= Security::e($f['cat_name']) ?></span>
            <span class="badge-verified">✓ ยืนยันตัวตน</span>
          </div>
          <strong style="display:block;font-size:var(--fs-md);margin-bottom:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= Security::e($f['title']) ?>">
            <?= Security::e($f['title']) ?>
          </strong>
          <div class="price" style="font-size:var(--fs-xl);font-weight:800;color:var(--c-primary);margin-bottom:6px;">
            ฿<?= number_format((float)$f['price'], 0) ?>
          </div>
          <div class="muted" style="font-size:var(--fs-xs)">
            📍 <?= Security::e($f['province'] ?: 'กรุงเทพมหานคร') ?>
          </div>
        </a>
      <?php endforeach; if (!$feat): ?>
        <div class="glass panel" style="grid-column:1/-1;text-align:center;padding:var(--sp-6);">
          <p class="muted">ยังไม่มีรายการประกาศแนะนำ — เริ่มลงประกาศคนแรกได้ทันที</p>
          <a class="btn btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">+ ลงประกาศขาย</a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Seller Callout Banner -->
  <section class="glass panel squircle" style="background:linear-gradient(135deg, rgba(249,115,22,0.1), rgba(10,99,232,0.08));padding:var(--sp-6);text-align:center;">
    <h2 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-2);">พร้อมเปิดร้านหรือขายสินค้าของคุณแล้วหรือยัง?</h2>
    <p class="muted" style="max-width:600px;margin:0 auto var(--sp-4);">
      เข้าร่วมอาณาจักร Beluga เชื่อมโยงกับผู้ซื้อนับล้าน พร้อมระบบ Escrow ดูแลความปลอดภัยทุกยอดชำระ
    </p>
    <div class="row" style="justify-content:center;gap:var(--sp-3);">
      <a href="<?= BASE_URL ?>/packages" class="btn btn-primary">ดูแพ็กเกจลงประกาศ</a>
      <a href="<?= BASE_URL ?>/dashboard/new-listing" class="btn btn-seller">+ เริ่มลงประกาศฟรี</a>
    </div>
  </section>
</main>

<footer class="topbar" style="position:static;margin-top:var(--sp-8);border-top:1px solid var(--c-line);border-bottom:none;padding:var(--sp-6) var(--sp-4);">
  <div style="max-width:1280px;width:100%;margin:0 auto;" class="row spread">
    <div class="muted" style="font-size:var(--fs-sm)">
      © <?= date('Y') ?> Beluga.com — Universal Marketplace Empire. ระบบเชื่อมโยงความปลอดภัยระดับสูง.
    </div>
    <div class="row" style="gap:var(--sp-3)">
      <a href="<?= BASE_URL ?>/categories/motors" class="muted" style="font-size:var(--fs-sm)">ยานยนต์</a>
      <a href="<?= BASE_URL ?>/categories/estates" class="muted" style="font-size:var(--fs-sm)">อสังหาริมทรัพย์</a>
      <a href="<?= BASE_URL ?>/categories/tech" class="muted" style="font-size:var(--fs-sm)">ไอที</a>
      <a href="<?= BASE_URL ?>/categories/everything" class="muted" style="font-size:var(--fs-sm)">สรรพสิ่ง</a>
    </div>
  </div>
</footer>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
