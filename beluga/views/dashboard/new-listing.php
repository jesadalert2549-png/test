<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

$cats = $db->all("SELECT * FROM categories WHERE is_enabled=1 ORDER BY sort_order");
$catId = (int)($_GET['category'] ?? ($cats[0]['id'] ?? 0));
$attrs = $db->all("SELECT * FROM category_attributes WHERE category_id=? ORDER BY sort_order", [$catId]);

// Check active package
$pkg = $db->one(
  "SELECT up.package_id, p.name_th, p.max_listings, p.max_images_per_listing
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

$title = 'ลงประกาศขายสินค้า — Beluga.com';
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

<main style="max-width:880px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div class="row spread mb-4">
    <div>
      <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ลงประกาศขายสินค้า (Sell Listing)</h1>
      <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">กำหนดราคา อัปโหลดรูปภาพ และระบุข้อมูลจำเพาะอย่างแม่นยำ</p>
    </div>
    <span class="badge info">ตรวจสภาพก่อนอนุมัติ</span>
  </div>

  <?php if (!$pkg): ?>
    <div class="glass panel squircle" style="text-align:center;padding:var(--sp-8);">
      <div style="font-size:3rem;margin-bottom:var(--sp-2);">📦</div>
      <h2 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:var(--sp-2);">คุณยังไม่มีแพ็กเกจลงประกาศที่ใช้งานได้</h2>
      <p class="muted" style="max-width:500px;margin:0 auto var(--sp-4);">
        กรุณาเลือกแพ็กเกจสมาชิกที่เหมาะกับคุณเพื่อรับโควตาลงประกาศ พร้อมฟีเจอร์ไฮไลต์และ Escrow ปลอดภัย
      </p>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/packages">เลือกแพ็กเกจสมาชิกทันที →</a>
    </div>
  <?php elseif ($used >= (int)$pkg['max_listings']): ?>
    <div class="glass panel squircle" style="text-align:center;padding:var(--sp-8);">
      <div style="font-size:3rem;margin-bottom:var(--sp-2);">⚠️</div>
      <h2 style="font-size:var(--fs-xl);font-weight:700;margin-bottom:var(--sp-2);">โควตาของแพ็กเกจนี้ถูกใช้ครบแล้ว</h2>
      <p class="muted" style="margin-bottom:var(--sp-4);">
        คุณใช้สิทธิ์ลงประกาศไปแล้ว <?= $used ?> จากทั้งหมด <?= (int)$pkg['max_listings'] ?> รายการ
      </p>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/packages">อัปเกรดหรือซื้อแพ็กเกจเพิ่ม</a>
    </div>
  <?php else: ?>
    <!-- Quota Status Banner -->
    <div class="glass panel squircle mb-4 row spread" style="padding:var(--sp-4);background:rgba(10,99,232,0.06);border-color:rgba(10,99,232,0.2);">
      <div>
        <strong style="color:var(--c-primary);font-size:var(--fs-sm);">แพ็กเกจปัจจุบัน: <?= Security::e($pkg['name_th']) ?></strong>
        <div class="muted" style="font-size:var(--fs-xs);">โควตาคงเหลือ: <strong><?= (int)$pkg['max_listings'] - $used ?></strong> / <?= (int)$pkg['max_listings'] ?> รายการ • รูปภาพสูงสุด <?= (int)$pkg['max_images_per_listing'] ?> รูป/ประกาศ</div>
      </div>
      <span class="badge success">พร้อมใช้งาน</span>
    </div>

    <!-- Listing Form -->
    <div class="glass panel squircle" style="padding:var(--sp-6);">
      <!-- Step 1: Category Selection -->
      <div class="field mb-4">
        <label style="font-size:var(--fs-md);font-weight:700;margin-bottom:8px;">1. เลือกหมวดหมู่อาณาจักรตลาด</label>
        <div class="row" style="gap:8px;flex-wrap:wrap;">
          <?php foreach ($cats as $c): ?>
            <a href="?category=<?= (int)$c['id'] ?>" class="btn btn-sm <?= $catId === (int)$c['id'] ? 'btn-primary' : 'btn-ghost' ?>">
              <?= ['estates' => '🏢', 'motors' => '🏎️', 'tech' => '💻', 'everything' => '💎'][$c['code']] ?? '📁' ?>
              <?= Security::e($c['name_th']) ?>
            </a>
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
          <input type="text" class="input" name="title" required maxlength="200" placeholder="เช่น 2023 Porsche 911 Carrera S หรือ คอนโด Ashton Chula ชั้น 25">
          <div class="field-error">กรุณาระบุหัวข้อประกาศ</div>
        </div>

        <div class="field" data-required="1">
          <label>รายละเอียดสินค้า (Description) *</label>
          <textarea class="input" name="description" rows="5" required placeholder="อธิบายจุดเด่น, ประวัติการใช้งาน, อุปกรณ์ที่ได้รับ, หรือเงื่อนไขเพิ่มเติมอย่างละเอียด"></textarea>
          <div class="field-error">กรุณากรอกรายละเอียดสินค้า</div>
        </div>

        <div class="row" style="gap:var(--sp-4);">
          <div class="field" data-required="1" style="flex:1;">
            <label>ราคาที่ต้องการขาย (บาท) *</label>
            <input type="number" class="input num" name="price" required min="0" placeholder="0.00">
            <div class="field-error">กรุณาระบุราคาที่ถูกต้อง</div>
          </div>
          <div class="field" style="flex:1;">
            <label>จังหวัดที่ตั้งสินค้า</label>
            <select class="input" name="province">
              <option value="กรุงเทพมหานคร">กรุงเทพมหานคร</option>
              <option value="นนทบุรี">นนทบุรี</option>
              <option value="ปทุมธานี">ปทุมธานี</option>
              <option value="เชียงใหม่">เชียงใหม่</option>
              <option value="ภูเก็ต">ภูเก็ต</option>
              <option value="ชลบุรี">ชลบุรี</option>
            </select>
          </div>
        </div>

        <!-- Step 3: Category-Specific Attributes -->
        <h3 style="font-size:var(--fs-md);font-weight:700;margin:var(--sp-5) 0 var(--sp-3);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
          3. สเปกเฉพาะหมวดหมู่
        </h3>

        <div class="bento-grid">
          <?php foreach ($attrs as $a): 
            $opts = json_decode((string)$a['options_json'], true) ?: [];
          ?>
            <div class="bento-col-6">
              <div class="field" <?= $a['is_required'] ? 'data-required="1"' : '' ?>>
                <label><?= Security::e($a['attr_label']) ?><?= $a['is_required'] ? ' *' : '' ?></label>
                <?php if ($a['attr_type'] === 'select' && $opts): ?>
                  <select class="input" name="attr_<?= Security::e($a['attr_key']) ?>" <?= $a['is_required'] ? 'required' : '' ?>>
                    <option value="">— เลือก —</option>
                    <?php foreach ($opts as $o): ?><option value="<?= Security::e($o) ?>"><?= Security::e($o) ?></option><?php endforeach; ?>
                  </select>
                <?php else: ?>
                  <input type="<?= $a['attr_type'] === 'number' ? 'number' : 'text' ?>" class="input" name="attr_<?= Security::e($a['attr_key']) ?>" <?= $a['is_required'] ? 'required' : '' ?> placeholder="<?= Security::e($a['attr_label']) ?>">
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Submit Button -->
        <div style="margin-top:var(--sp-6);padding-top:var(--sp-4);border-top:1px solid var(--c-line);" class="row spread">
          <p class="muted" style="font-size:var(--fs-xs);margin:0;">
            เมื่อกดส่ง ประกาศจะเข้าสู่คิวตรวจสอบความถูกต้องโดย Moderator ก่อนเปิดออนไลน์
          </p>
          <button type="submit" class="btn btn-seller" id="subBtn" style="padding:10px 28px;">
            + ยืนยันส่งประกาศขาย
          </button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</main>

<script>
async function submitListing(e) {
  e.preventDefault();
  const f = e.target;
  const btn = document.getElementById('subBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังส่งข้อมูล...';

  const attrs = {};
  f.querySelectorAll('[name^=attr_]').forEach(i => {
    if (i.value.trim() !== '') attrs[i.name.slice(5)] = i.value.trim();
  });

  try {
    await BelugaAPI.post('/listings/save', {
      category_id: <?= $catId ?>,
      title: f.title.value.trim(),
      description: f.description.value.trim(),
      price: parseFloat(f.price.value),
      province: f.province.value,
      attrs: attrs,
    });
    BelugaToast.success('สร้างประกาศสำเร็จ! รายการอยู่ในสถานะรอตรวจ');
    setTimeout(() => location = '<?= BASE_URL ?>/dashboard', 600);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการลงประกาศ');
    btn.disabled = false;
    btn.textContent = '+ ยืนยันส่งประกาศขาย';
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
