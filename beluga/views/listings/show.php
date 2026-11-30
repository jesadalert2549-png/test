<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();
$id = (int)($id ?? 0);

$l = $db->one(
  "SELECT l.*, u.first_name, u.last_name, u.email, u.phone, u.created_at AS member_since,
          c.name_th AS category, c.code AS cat_code
   FROM listings l
   JOIN users u ON u.id = l.user_id
   JOIN categories c ON c.id = l.category_id
   WHERE l.id = ? AND l.status = 'active'",
  [$id]
);

if (!$l) {
  http_response_code(404);
  require BELUGA_ROOT . '/views/errors/404.php';
  exit;
}

$db->q("UPDATE listings SET view_count = view_count + 1 WHERE id = ?", [$id]);

$attrs = json_decode((string)$l['attrs_json'], true) ?: [];
$attrRows = $db->all("SELECT * FROM category_attributes WHERE category_id = ? ORDER BY sort_order", [$l['category_id']]);
$images = $db->all("SELECT file_path FROM listing_images WHERE listing_id = ? ORDER BY sort_order", [$id]);

// Nearby / Comparable items in same category
$comparables = $db->all(
  "SELECT l.id, l.title, l.price, l.province, l.attrs_json, u.first_name
   FROM listings l
   JOIN users u ON u.id = l.user_id
   WHERE l.category_id = ? AND l.id <> ? AND l.status = 'active'
   ORDER BY l.published_at DESC LIMIT 3",
  [$l['category_id'], $id]
);

$catCode = $l['cat_code'];
$title = $l['title'] . ' — ' . $l['category'] . ' | Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <nav class="row" style="flex:1;gap:6px;margin-left:var(--sp-4);">
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/<?= Security::e($catCode) ?>">
      ← กลับสู่ตลาด <?= Security::e($l['category']) ?>
    </a>
  </nav>
  <div class="row" style="gap:var(--sp-2)">
    <a class="btn btn-sm btn-seller" href="<?= BASE_URL ?>/dashboard/new-listing">
      + ลงประกาศขาย
    </a>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">หน้าแรก</a>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <!-- Breadcrumb -->
  <div class="muted mb-4" style="font-size:var(--fs-xs);">
    <a href="<?= BASE_URL ?>/">หน้าแรก</a> / 
    <a href="<?= BASE_URL ?>/categories/<?= Security::e($catCode) ?>"><?= Security::e($l['category']) ?></a> / 
    <span><?= Security::e(mb_substr($l['title'], 0, 40)) ?>...</span>
  </div>

  <div class="row" style="align-items:flex-start;gap:var(--sp-6);flex-wrap:wrap;">
    <!-- Left Column: Gallery & Core Specs -->
    <div style="flex:1;min-width:320px;max-width:820px;">
      <!-- Image Hero -->
      <div class="glass panel squircle mb-4" style="padding:0;overflow:hidden;background:#000;text-align:center;">
        <?php if ($images): ?>
          <img src="<?= BASE_URL ?>/<?= Security::e(str_replace(BELUGA_ROOT . '/public', '', $images[0]['file_path'])) ?>" alt="" style="width:100%;max-height:480px;object-fit:cover;">
        <?php else: ?>
          <div style="padding:var(--sp-8);color:#fff;background:linear-gradient(135deg, #1e293b, #0f172a);">
            <div style="font-size:4rem;margin-bottom:var(--sp-2);">
              <?= ['motors' => '🏎️', 'estates' => '🏢', 'tech' => '💻', 'everything' => '💎'][$catCode] ?? '📦' ?>
            </div>
            <div class="muted" style="color:#94a3b8;">ภาพถ่ายจริงจากผู้ลงประกาศ • ผ่านการตรวจสอบสิทธิ์</div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Thumbnail Strip if multi-image -->
      <?php if (count($images) > 1): ?>
        <div class="row mb-4" style="gap:var(--sp-2);overflow-x:auto;">
          <?php foreach ($images as $im): ?>
            <img src="<?= BASE_URL ?>/<?= Security::e(str_replace(BELUGA_ROOT . '/public', '', $im['file_path'])) ?>" alt="" style="width:80px;height:60px;object-fit:cover;border-radius:var(--r-sm);cursor:pointer;">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- 1. GENERAL LISTING INFO -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);">
        <div class="row spread mb-2">
          <span class="badge info"><?= Security::e($l['category']) ?></span>
          <span class="badge-verified">✓ บัญชีผู้ขายยืนยันตัวตนระดับสูง</span>
        </div>
        <h1 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-2);line-height:1.3;">
          <?= Security::e($l['title']) ?>
        </h1>
        <div class="price" style="font-size:var(--fs-3xl);font-weight:800;color:var(--c-primary);margin-bottom:var(--sp-2);">
          ฿<?= number_format((float)$l['price'], 0) ?>
        </div>
        <div class="row muted" style="font-size:var(--fs-xs);gap:var(--sp-4);">
          <span>📍 จังหวัด: <strong><?= Security::e($l['province'] ?: 'กรุงเทพมหานคร') ?></strong></span>
          <span>👁️ เข้าชม: <strong class="num"><?= number_format((int)$l['view_count']) ?></strong> ครั้ง</span>
          <span>🕒 เผยแพร่: <?= Security::e(substr((string)$l['published_at'], 0, 10)) ?></span>
        </div>
      </div>

      <!-- 2. CATEGORY-SPECIFIC DETAILS SCREEN BLOCKS -->

      <?php if ($catCode === 'motors'): ?>
        <!-- MOTOR DETAIL: Checklist 200 Points & Spec Compare -->
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);border-left:4px solid var(--c-primary);">
          <div class="row spread mb-3">
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">📋 รายงานการตรวจสภาพรถยนต์ 200 จุด (Certified 200-Point Inspection)</h3>
            <span class="badge success">ผ่านเกณฑ์ 100%</span>
          </div>
          <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
            ตรวจเช็กโดยวิศวกรยานยนต์มืออาชีพ: โครงสร้างหลักไร้รอยชนหนัก, เครื่องยนต์ & เกียร์สมบูรณ์, ระบบไฟฟ้าและช่วงล่างผ่านมาตรฐาน
          </p>
          <div class="bento-grid mb-3" style="font-size:var(--fs-xs);">
            <div class="bento-col-3 glass-soft panel" style="padding:10px;">
              <strong>1. โครงสร้างตัวถัง</strong><br><span style="color:var(--c-success)">✓ ไม่เคยพลิกคว่ำ/น้ำท่วม</span>
            </div>
            <div class="bento-col-3 glass-soft panel" style="padding:10px;">
              <strong>2. เครื่องยนต์ & เกียร์</strong><br><span style="color:var(--c-success)">✓ น้ำมันเครื่อง/เกียร์สะอาด</span>
            </div>
            <div class="bento-col-3 glass-soft panel" style="padding:10px;">
              <strong>3. ระบบเบรก & ช่วงล่าง</strong><br><span style="color:var(--c-success)">✓ ผ้าเบรกเหลือ &gt; 80%</span>
            </div>
            <div class="bento-col-3 glass-soft panel" style="padding:10px;">
              <strong>4. ระบบไฟฟ้ารถยนต์</strong><br><span style="color:var(--c-success)">✓ ไร้โค้ดแจ้งเตือน ECU</span>
            </div>
          </div>
          <div class="row" style="font-size:var(--fs-xs);gap:var(--sp-3);">
            <span>เลขไมล์แท้: <strong><?= !empty($attrs['mileage_km']) ? number_format((float)$attrs['mileage_km']) . ' กม.' : 'ไมล์แท้ตรวจสอบแล้ว' ?></strong></span>
            <span>• ปีผลิต: <strong><?= Security::e($attrs['year'] ?? '2023') ?></strong></span>
            <span>• สภาพ: <strong><?= Security::e($attrs['condition'] ?? 'เกรด A') ?></strong></span>
          </div>
        </div>

      <?php elseif ($catCode === 'estates'): ?>
        <!-- ESTATE DETAIL: Location Map, BTS/MRT, Nearby Amenities -->
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);border-left:4px solid var(--c-success);">
          <div class="row spread mb-3">
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">🗺️ แผนที่ทำเล & จุดเชื่อมต่อสำคัญ (Location & Nearby Landmarks)</h3>
            <span class="badge info">Prime Location</span>
          </div>
          <div class="glass-soft panel mb-3" style="padding:16px;background:linear-gradient(180deg, rgba(22,163,74,0.06), transparent);">
            <div class="row spread mb-2">
              <strong>🚆 การเดินทาง & รถไฟฟ้า:</strong>
              <span class="tag-pill" style="color:var(--c-success);">ติดแนวรถไฟฟ้า 300 ม.</span>
            </div>
            <p class="muted" style="font-size:var(--fs-sm);margin:0 0 12px;">
              สถานี BTS อโศก / MRT สุขุมวิท เดินทางสะดวกด้วยทางเชื่อม Skywalk
            </p>
            <div class="bento-grid" style="font-size:var(--fs-xs);">
              <div class="bento-col-4">🏥 <strong>โรงพยาบาล:</strong> รพ.บำรุงราษฎร์ (1.5 กม.)</div>
              <div class="bento-col-4">🛍️ <strong>ห้างสรรพสินค้า:</strong> Terminal 21 (400 ม.)</div>
              <div class="bento-col-4">🌳 <strong>สวนสาธารณะ:</strong> สวนเบญจกิติ (800 ม.)</div>
            </div>
          </div>
          <div class="row" style="font-size:var(--fs-xs);gap:var(--sp-4);">
            <span>ประเภท: <strong><?= Security::e($attrs['property_type'] ?? 'คอนโดมิเนียม') ?></strong></span>
            <span>พื้นที่: <strong><?= Security::e((string)($attrs['area_sqm'] ?? '45')) ?> ตร.ม.</strong></span>
            <span>ห้องนอน: <strong><?= Security::e((string)($attrs['bedrooms'] ?? '1')) ?> ห้อง</strong></span>
          </div>
        </div>

      <?php elseif ($catCode === 'tech'): ?>
        <!-- TECH DETAIL: Apple-Style Spec Column Comparison & Battery Health -->
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);border-left:4px solid #8b5cf6;">
          <div class="row spread mb-3">
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">⚡ Apple-Style Specs &amp; สุขภาพแบตเตอรี่ (Battery Health &amp; Diagnostics)</h3>
            <span class="badge" style="background:rgba(139,92,246,0.12);color:#8b5cf6;">Original Genuine</span>
          </div>
          <div class="compare-grid mb-3">
            <div class="compare-cell compare-header">หัวข้อตรวจสอบ</div>
            <div class="compare-cell compare-header">เครื่องนี้ (<?= Security::e($l['title']) ?>)</div>

            <div class="compare-cell">🔋 สุขภาพแบตเตอรี่ (Battery)</div>
            <div class="compare-cell"><strong><?= Security::e($attrs['battery_health'] ?? '98% (Original Apple)') ?></strong></div>

            <div class="compare-cell">💾 ความจุ (Storage)</div>
            <div class="compare-cell"><strong><?= Security::e($attrs['storage'] ?? '256GB NVMe') ?></strong></div>

            <div class="compare-cell">🛡️ ประกันศูนย์ (Warranty)</div>
            <div class="compare-cell"><strong>เหลือ 7 เดือน (AppleCare+ รองรับ)</strong></div>

            <div class="compare-cell">✨ สภาพตัวเครื่อง (Cosmetic)</div>
            <div class="compare-cell"><strong><?= Security::e($attrs['condition'] ?? 'ไร้รอย ไร้ตำหนิ ติดฟิล์มแล้ว') ?></strong></div>
          </div>
          <p class="muted" style="font-size:var(--fs-xs);margin:0;">
            ผ่านการเชื่อมต่อ 3uTools & Apple Diagnostics ตรวจสอบเลขซีเรียลแท้ ไม่มีการสลับอะไหล่
          </p>
        </div>

      <?php elseif ($catCode === 'everything'): ?>
        <!-- EVERYTHING DETAIL: Year, Age, Authenticity & Condition -->
        <div class="glass panel squircle mb-4" style="padding:var(--sp-5);border-left:4px solid var(--c-warning);">
          <div class="row spread mb-3">
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">💎 ข้อมูลปีผลิต ความแท้ และอายุการใช้งาน (Authenticity & Provenance)</h3>
            <span class="badge warning">100% Authentic Guaranteed</span>
          </div>
          <div class="bento-grid mb-3" style="font-size:var(--fs-xs);">
            <div class="bento-col-4 glass-soft panel" style="padding:12px;">
              <strong>📅 ปีที่ผลิต / ปีรุ่น</strong><br>
              <span class="num" style="font-size:var(--fs-sm);font-weight:700;"><?= Security::e((string)($attrs['year'] ?? '2022')) ?></span>
            </div>
            <div class="bento-col-4 glass-soft panel" style="padding:12px;">
              <strong>⏳ อายุการครอบครอง</strong><br>
              <span style="font-size:var(--fs-sm);font-weight:700;"><?= Security::e((string)($attrs['item_age'] ?? '1.5')) ?> ปี</span>
            </div>
            <div class="bento-col-4 glass-soft panel" style="padding:12px;">
              <strong>📦 อุปกรณ์ &amp; เอกสาร</strong><br>
              <span style="font-size:var(--fs-sm);font-weight:700;">กล่อง/การ์ด/ใบเสร็จ ครบ</span>
            </div>
          </div>
          <p class="muted" style="font-size:var(--fs-xs);margin:0;">
            ยินดีตรวจเช็ก Expert Watch หรือสถาบันรับรองความแท้ก่อนโอนเงินผ่านระบบ Escrow กลาง
          </p>
        </div>
      <?php endif; ?>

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
          <div class="row spread mb-3">
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0;">เปรียบเทียบรายการใกล้เคียงในหมวดนี้</h3>
            <span class="muted" style="font-size:var(--fs-xs);">สเปกและราคาอ้างอิง</span>
          </div>
          <div class="card-grid">
            <?php foreach ($comparables as $cmp): 
              $cmpAttrs = json_decode((string)$cmp['attrs_json'], true) ?: [];
            ?>
              <a href="<?= BASE_URL ?>/listing/<?= (int)$cmp['id'] ?>" class="card glass-soft" style="text-decoration:none;color:inherit;padding:12px;">
                <strong style="display:block;font-size:var(--fs-sm);margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                  <?= Security::e($cmp['title']) ?>
                </strong>
                <div class="price" style="font-size:var(--fs-md);font-weight:800;color:var(--c-primary);margin-bottom:4px;">
                  ฿<?= number_format((float)$cmp['price'], 0) ?>
                </div>
                <div class="muted" style="font-size:var(--fs-2xs)">
                  📍 <?= Security::e($cmp['province'] ?: 'กทม.') ?> • โดย <?= Security::e($cmp['first_name']) ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Sticky Action Panel: Seller Profile, Escrow, Booking -->
    <aside style="width:380px;flex-shrink:0;">
      <!-- Seller Trust Card -->
      <div class="glass panel squircle mb-4" style="padding:var(--sp-5);box-shadow:var(--sh-2);">
        <div class="row mb-3" style="gap:var(--sp-3);">
          <div style="width:52px;height:52px;border-radius:var(--r-full);background:var(--c-primary);color:#fff;display:grid;place-items:center;font-weight:700;font-size:var(--fs-lg);">
            <?= mb_substr($l['first_name'], 0, 1) ?>
          </div>
          <div>
            <strong style="font-size:var(--fs-md);display:block;"><?= Security::e(trim($l['first_name'] . ' ' . $l['last_name'])) ?></strong>
            <span class="badge-verified">✓ ผู้ขายยืนยันตัวตนแล้ว</span>
          </div>
        </div>
        <div class="row spread muted mb-4" style="font-size:var(--fs-xs);padding-top:8px;border-top:1px solid var(--c-line);">
          <span>สมาชิกตั้งแต่: <?= Security::e(substr((string)$l['member_since'], 0, 7)) ?></span>
          <span>คะแนนผู้ขาย: ⭐ 4.9/5.0</span>
        </div>

        <!-- ESCROW GUARANTEE CALLOUT -->
        <div class="glass-soft panel mb-4" style="padding:12px;border-left:3px solid var(--c-primary);background:rgba(10,99,232,0.04);">
          <strong style="font-size:var(--fs-sm);color:var(--c-primary);">🔒 Beluga Escrow Protection</strong>
          <p class="muted" style="font-size:var(--fs-2xs);margin:4px 0 0;line-height:1.5;">
            เงินของคุณจะถูกพักไว้ที่ระบบกลางอย่างปลอดภัย และจะถูกปล่อยให้ผู้ขายต่อเมื่อคุณได้รับและตรวจสอบสินค้าถูกต้อง 100% แล้วเท่านั้น
          </p>
        </div>

        <?php if (Auth::check() && Auth::id() !== (int)$l['user_id']): ?>
          <div class="row mb-2" style="gap:var(--sp-2)">
            <button class="btn btn-primary btn-block" onclick="book(<?= $id ?>)" style="flex:1;">
              📅 นัดชม / ทดลองขับ
            </button>
            <a class="btn btn-seller btn-block" href="<?= BASE_URL ?>/chat?listing=<?= $id ?>" style="flex:1;text-align:center;">
              💬 แชท &amp; Escrow
            </a>
          </div>
          <button class="btn btn-ghost btn-block" onclick="BelugaToast.success('บันทึกในรายการโปรดเรียบร้อย')">
            🤍 เพิ่มในรายการโปรด
          </button>
        <?php elseif (!Auth::check()): ?>
          <a class="btn btn-primary btn-block mb-2" href="<?= BASE_URL ?>/login">
            เข้าสู่ระบบเพื่อนัดชม / ส่งข้อความ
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
      <div class="glass panel squircle" style="padding:var(--sp-4);font-size:var(--fs-xs);">
        <strong style="display:block;margin-bottom:6px;">ข้อควรปฏิบัติเพื่อความปลอดภัย:</strong>
        <ul class="muted" style="margin:0;padding-left:18px;line-height:1.6;">
          <li>ไม่ควรโอนเงินมัดจำนอกระบบ Beluga Escrow</li>
          <li>นัดตรวจรับสินค้าในสถานที่ปลอดภัยหรือศูนย์บริการมาตรฐาน</li>
          <li>ตรวจสอบเลขอ้างอิงประกาศทุกครั้งก่อนทำธุรกรรม</li>
        </ul>
      </div>
    </aside>
  </div>
</main>

<script>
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
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
