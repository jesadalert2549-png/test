<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('settings.view');
$db = Database::i();

$siteSettings = $db->all("SELECT * FROM settings WHERE group_name='site'");
$settingsMap = array_column($siteSettings, 'value_text', 'key_name');

$categories = $db->all("SELECT * FROM categories ORDER BY sort_order ASC");
$attributeCounts = [];
foreach ($db->all(
  'SELECT category_id, COUNT(*) AS total, SUM(is_filterable=1) AS filterable
   FROM category_attributes GROUP BY category_id'
) as $row) {
  $attributeCounts[(int)$row['category_id']] = $row;
}

$active = '/admin/cms';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">No-Code Website Studio (Admin CMS)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">
      ปรับแต่งแบรนด์ โทนสี แถบประกาศแจ้งเตือนด้านบน และเปิด-ปิดตลาด 8 หมวดหมู่ได้ทันที 100% โดยไม่ต้องแตะต้องโค้ด
    </p>
  </div>
  <button class="btn btn-primary" onclick="saveCms()">✓ บันทึกการเปลี่ยนแปลงทั้งหมด</button>
</div>

<!-- 1. Theme Color & Announcement Bar Studio -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
    🎨 1. ตัวปรับแต่งธีม &amp; โทนสีเว็บไซต์ (Live Theme Customizer)
  </h3>
  <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-4);">
    เมื่อเปลี่ยนสี ปุ่ม ไฮไลต์ และองค์ประกอบทั้งหน้าบ้านจะเปลี่ยนตามแบบไดนามิกทันที
  </p>

  <div class="bento-grid mb-4">
    <div class="bento-col-6">
      <div class="field">
        <label>โทนสีหลักของระบบ (Primary Accent Color)</label>
        <div class="row" style="gap:10px;">
          <input type="color" id="primary_color_picker" value="<?= Security::e($settingsMap['primary_color'] ?? '#0071e3') ?>" style="width:48px;height:42px;border:none;border-radius:var(--r-sm);cursor:pointer;padding:0;background:transparent;" oninput="document.getElementById('primary_color').value = this.value">
          <input type="text" id="primary_color" class="input num" value="<?= Security::e($settingsMap['primary_color'] ?? '#0071e3') ?>" style="flex:1;" oninput="document.getElementById('primary_color_picker').value = this.value">
        </div>
      </div>
    </div>

    <div class="bento-col-6">
      <div class="field">
        <label>โทนสีปุ่มผู้ขาย / Action เด่น (Seller Accent Color)</label>
        <div class="row" style="gap:10px;">
          <input type="color" id="seller_color_picker" value="<?= Security::e($settingsMap['seller_color'] ?? '#ff6b00') ?>" style="width:48px;height:42px;border:none;border-radius:var(--r-sm);cursor:pointer;padding:0;background:transparent;" oninput="document.getElementById('seller_color').value = this.value">
          <input type="text" id="seller_color" class="input num" value="<?= Security::e($settingsMap['seller_color'] ?? '#ff6b00') ?>" style="flex:1;" oninput="document.getElementById('seller_color_picker').value = this.value">
        </div>
      </div>
    </div>
  </div>

  <h4 style="font-size:var(--fs-sm);font-weight:700;margin:var(--sp-4) 0 var(--sp-2);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
    📢 แถบโปรโมชั่นและสร้างรายได้บนสุด (Top Promotion &amp; Monetization Bar)
  </h4>
  <div class="bento-grid">
    <div class="bento-col-3">
      <div class="field">
        <label>การแสดงผล</label>
        <select id="announcement_enabled" class="input">
          <option value="1" <?= (!empty($settingsMap['announcement_enabled']) && $settingsMap['announcement_enabled'] !== '0') ? 'selected' : '' ?>>✓ เปิดแสดงผล</option>
          <option value="0" <?= (isset($settingsMap['announcement_enabled']) && $settingsMap['announcement_enabled'] === '0') ? 'selected' : '' ?>>✕ ซ่อนไว้</option>
        </select>
      </div>
    </div>

    <div class="bento-col-3">
      <div class="field">
        <label>ป้ายแท็ก (Badge / Campaign Pill)</label>
        <input type="text" id="announcement_badge" class="input" value="<?= Security::e($settingsMap['announcement_badge'] ?? '⚡ FLASH SALE') ?>" placeholder="เช่น ⚡ FLASH SALE, 🔥 ดีลเด่น">
      </div>
    </div>

    <div class="bento-col-6">
      <div class="field">
        <label>ข้อความโปรโมชั่นหลัก (Announcement Text)</label>
        <input type="text" id="announcement_text" class="input" value="<?= Security::e($settingsMap['announcement_text'] ?? 'ฉลองเปิดตัว Beluga Empire! แพ็กเกจร้านค้า Pro Seller ลด 50% วันนี้เท่านั้น') ?>">
      </div>
    </div>

    <div class="bento-col-6">
      <div class="field">
        <label>ข้อความรอง / สิทธิประโยชน์ย่อย (Subtext)</label>
        <input type="text" id="announcement_subtext" class="input" value="<?= Security::e($settingsMap['announcement_subtext'] ?? 'ปลดล็อกลงประกาศไม่จำกัด + ติด Badge ยืนยันร้านค้า 100%') ?>" placeholder="เช่น ปลดล็อกลงประกาศไม่จำกัด">
      </div>
    </div>

    <div class="bento-col-2">
      <div class="field">
        <label>โค้ดคูปองส่วนลด</label>
        <input type="text" id="announcement_coupon" class="input" value="<?= Security::e($settingsMap['announcement_coupon'] ?? 'PRO50') ?>" placeholder="PRO50">
      </div>
    </div>

    <div class="bento-col-2">
      <div class="field">
        <label>นับถอยหลังเร่งด่วน</label>
        <select id="announcement_countdown" class="input">
          <option value="1" <?= (!empty($settingsMap['announcement_countdown']) && $settingsMap['announcement_countdown'] !== '0') ? 'selected' : '' ?>>✓ เปิด Countdown</option>
          <option value="0" <?= (isset($settingsMap['announcement_countdown']) && $settingsMap['announcement_countdown'] === '0') ? 'selected' : '' ?>>✕ ปิด</option>
        </select>
      </div>
    </div>

    <div class="bento-col-2">
      <div class="field">
        <label>ข้อความปุ่ม Action (CTA)</label>
        <input type="text" id="announcement_cta" class="input" value="<?= Security::e($settingsMap['announcement_cta'] ?? 'อัปเกรดร้านค้าด่วน') ?>" placeholder="เช่น อัปเกรดร้านค้าด่วน">
      </div>
    </div>

    <div class="bento-col-6">
      <div class="field">
        <label>ลิงก์ปลายทางเมื่อกดประกาศ (Link URL)</label>
        <input type="text" id="announcement_link" class="input" value="<?= Security::e($settingsMap['announcement_link'] ?? '/packages') ?>">
      </div>
    </div>

    <div class="bento-col-6">
      <div class="field">
        <label>สีพื้นหลังแถบประกาศ (CSS Gradient / Color)</label>
        <div style="display:flex;gap:8px;align-items:center;">
          <input type="text" id="announcement_bg" class="input" style="flex:1;" value="<?= Security::e($settingsMap['announcement_bg'] ?? 'linear-gradient(90deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%)') ?>">
          <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('announcement_bg').value='linear-gradient(90deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%)'" title="Beluga Blue">💙 ฟ้า</button>
          <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('announcement_bg').value='linear-gradient(90deg, #b91c1c 0%, #ea580c 50%, #d97706 100%)'" title="Flash Sale Fire">🔥 เพลิง</button>
          <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('announcement_bg').value='linear-gradient(90deg, #090d16 0%, #1e1b4b 50%, #090d16 100%)'" title="Dark VIP Gold">✨ VIP</button>
          <button type="button" class="btn btn-sm btn-ghost" onclick="document.getElementById('announcement_bg').value='linear-gradient(90deg, #065f46 0%, #059669 50%, #10b981 100%)'" title="Emerald Safe">🛡️ เขียว</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 2. Headline & Portal Branding -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">
    🏛️ 2. พาดหัวและข้อความหลักของอาณาจักร
  </h3>
  <div class="bento-grid">
    <div class="bento-col-6">
      <div class="field">
        <label>ชื่อเว็บไซต์ (Site Name)</label>
        <input type="text" id="site_name" class="input" value="<?= Security::e($settingsMap['site_name'] ?? 'Beluga.com') ?>">
      </div>
    </div>
    <div class="bento-col-6">
      <div class="field">
        <label>ภาษาเริ่มต้น (Default Locale)</label>
        <select id="default_locale" class="input">
          <option value="th" <?= ($settingsMap['default_locale'] ?? 'th') === 'th' ? 'selected' : '' ?>>ภาษาไทย (th-TH)</option>
          <option value="en" <?= ($settingsMap['default_locale'] ?? '') === 'en' ? 'selected' : '' ?>>English (en-US)</option>
        </select>
      </div>
    </div>
    <div class="bento-col-12">
      <div class="field">
        <label>คำโปรยเว็บไซต์ (Tagline / Portal Headline)</label>
        <input type="text" id="site_tagline" class="input" value="<?= Security::e($settingsMap['site_tagline'] ?? 'ศูนย์รวมมหาตลาดครบวงจร อสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง') ?>">
      </div>
    </div>
  </div>
</div>

<!-- 3. Category Toggles & Feature Flags -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <div class="row spread mb-3">
    <div>
      <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">
        🛒 3. สวิตช์เปิด-ปิดมหาตลาดทั้งหมด (สลับเปิด-ปิดแบบ Real-time)
      </h3>
      <span class="muted" style="font-size:var(--fs-xs);">คลิกสวิตช์เพื่อเปิดหรือซ่อนจากหน้าแรกและเมนูค้นหาทันที หรือคลิก "จัดการสเปก" เพื่อเจาะลึกฟีเจอร์รายหมวด</span>
    </div>
    <a href="<?= BASE_URL ?>/admin/categories" class="btn btn-sm btn-seller">+ เพิ่ม / บริหารสเปกหมวดหมู่</a>
  </div>

  <table class="table">
    <tr>
      <th>รหัสหมวด</th>
      <th>ชื่อหมวดหมู่ (ไทย/อังกฤษ)</th>
      <th>ฟีเจอร์เด่นเฉพาะหมวด</th>
      <th>สถานะการเปิดออนไลน์</th>
      <th style="text-align:right;">การจัดการสเปก</th>
    </tr>
    <?php foreach ($categories as $cat): ?>
      <tr>
        <td class="num"><code><?= Security::e($cat['code']) ?></code></td>
        <td>
          <strong><?= Security::e($cat['name_th']) ?></strong>
          <span class="muted" style="font-size:var(--fs-xs);">(<?= Security::e($cat['name_en']) ?>)</span>
        </td>
        <td class="muted" style="font-size:var(--fs-xs);">
          <?= (int)($attributeCounts[(int)$cat['id']]['total'] ?? 0) ?> ฟิลด์สเปก · <?= (int)($attributeCounts[(int)$cat['id']]['filterable'] ?? 0) ?> ตัวกรอง
        </td>
        <td>
          <label class="row" style="gap:6px;cursor:pointer;">
            <input type="checkbox" class="cat-toggle" data-id="<?= (int)$cat['id'] ?>" <?= $cat['is_enabled'] ? 'checked' : '' ?> onchange="toggleCategory(<?= (int)$cat['id'] ?>, this.checked, this)">
            <span class="badge <?= $cat['is_enabled'] ? 'success' : '' ?>" id="badge_cat_<?= (int)$cat['id'] ?>">
              <?= $cat['is_enabled'] ? '✓ เปิดใช้งานออนไลน์' : '✕ ปิดชั่วคราว' ?>
            </span>
          </label>
        </td>
        <td style="text-align:right;">
          <a class="btn btn-xs btn-ghost" href="<?= BASE_URL ?>/admin/categories?category_id=<?= (int)$cat['id'] ?>">
            ⚙️ จัดการสเปก/ตัวกรอง
          </a>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<script>
async function saveCms() {
  try {
    await BelugaAPI.post('/settings', {
      group: 'site',
      values: {
        site_name: document.getElementById('site_name').value.trim(),
        site_tagline: document.getElementById('site_tagline').value.trim(),
        default_locale: document.getElementById('default_locale').value,
        primary_color: document.getElementById('primary_color').value.trim(),
        seller_color: document.getElementById('seller_color').value.trim(),
        announcement_enabled: document.getElementById('announcement_enabled').value,
        announcement_badge: document.getElementById('announcement_badge').value.trim(),
        announcement_text: document.getElementById('announcement_text').value.trim(),
        announcement_subtext: document.getElementById('announcement_subtext').value.trim(),
        announcement_coupon: document.getElementById('announcement_coupon').value.trim(),
        announcement_countdown: document.getElementById('announcement_countdown').value,
        announcement_cta: document.getElementById('announcement_cta').value.trim(),
        announcement_link: document.getElementById('announcement_link').value.trim(),
        announcement_bg: document.getElementById('announcement_bg').value.trim(),
      }
    });
    BelugaToast.success('บันทึกการตั้งค่า No-Code Studio เรียบร้อยแล้ว!');
    setTimeout(() => location.reload(), 600);
  } catch (err) {
    BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
  }
}

async function toggleCategory(id, isEnabled, checkboxEl) {
  try {
    await BelugaAPI.post('/categories/toggle', {
      id: id,
      is_enabled: isEnabled ? 1 : 0
    });
    const badge = document.getElementById('badge_cat_' + id);
    if (badge) {
      badge.textContent = isEnabled ? '✓ เปิดใช้งานออนไลน์' : '✕ ปิดชั่วคราว';
      badge.className = 'badge ' + (isEnabled ? 'success' : '');
    }
    BelugaToast.success(isEnabled ? 'เปิดหมวดหมู่บนหน้าเว็บแล้ว' : 'ซ่อนหมวดหมู่จากหน้าเว็บแล้ว');
  } catch (err) {
    BelugaToast.error(err.message || 'เปลี่ยนสถานะไม่สำเร็จ');
    checkboxEl.checked = !isEnabled; // Revert
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
