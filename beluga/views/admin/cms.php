<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('settings.view');
$db = Database::i();

$siteSettings = $db->all("SELECT * FROM settings WHERE group_name='site'");
$settingsMap = array_column($siteSettings, 'value_text', 'key_name');

$categories = $db->all("SELECT * FROM categories ORDER BY sort_order ASC");

$active = '/admin/cms';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ระบบหลังบ้านควบคุมเว็บไซต์ (Admin CMS)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">แก้ไขพาดหัวหน้าแรก เปิด-ปิดหมวดหมู่ ฟีเจอร์เฉพาะหมวด ธีม และ SEO โดยไม่ต้องแก้โค้ด</p>
  </div>
  <button class="btn btn-primary" onclick="saveCms()">✓ บันทึกการเปลี่ยนแปลงทั้งหมด</button>
</div>

<!-- 1. Headline & Portal Branding -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">
    1. พาดหัวและข้อความหลักของอาณาจักร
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
          <option value="th" selected>ภาษาไทย (th-TH)</option>
          <option value="en">English (en-US)</option>
        </select>
      </div>
    </div>
    <div class="bento-col-12">
      <div class="field">
        <label>คำโปรยเว็บไซต์ (Tagline / Portal Headline)</label>
        <input type="text" id="site_tagline" class="input" value="<?= Security::e($settingsMap['site_tagline'] ?? 'ศูนย์รวมตลาดอสังหาฯ ยานยนต์ ไอที และสรรพสิ่ง') ?>">
      </div>
    </div>
  </div>
</div>

<!-- 2. Category Toggles & Feature Flags -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <div class="row spread mb-3">
    <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">
      2. เปิด-ปิดหมวดหมู่ &amp; ฟีเจอร์เฉพาะหมวด
    </h3>
    <span class="muted" style="font-size:var(--fs-xs);">เฉพาะหมวดที่ Backend พร้อมจริง</span>
  </div>

  <table class="table">
    <tr>
      <th>รหัสหมวด</th>
      <th>ชื่อหมวดหมู่ (ไทย/อังกฤษ)</th>
      <th>ฟีเจอร์เด่นเฉพาะหมวด</th>
      <th>สถานะการเปิดใช้งาน</th>
    </tr>
    <?php foreach ($categories as $cat): ?>
      <tr>
        <td class="num"><code><?= Security::e($cat['code']) ?></code></td>
        <td>
          <strong><?= Security::e($cat['name_th']) ?></strong>
          <span class="muted" style="font-size:var(--fs-xs);">(<?= Security::e($cat['name_en']) ?>)</span>
        </td>
        <td class="muted" style="font-size:var(--fs-xs);">
          <?= ['estates' => 'แผนที่ BTS/MRT, คอนโด, พื้นที่ ตร.ม.', 'motors' => 'เช็กลิสต์ 200 จุด, สเปกไมล์, ทดลองขับ', 'tech' => 'สเปก Apple Compare, เช็กสุขภาพแบต', 'everything' => 'ของสะสม Rare, ปีผลิต, ตรวจแท้'][$cat['code']] ?? 'หมวดหมู่ขยายอนาคต' ?>
        </td>
        <td>
          <label class="row" style="gap:6px;cursor:pointer;">
            <input type="checkbox" class="cat-toggle" data-id="<?= (int)$cat['id'] ?>" <?= $cat['is_enabled'] ? 'checked' : '' ?>>
            <span class="badge <?= $cat['is_enabled'] ? 'success' : '' ?>">
              <?= $cat['is_enabled'] ? 'เปิดใช้งานออนไลน์' : 'ปิดชั่วคราว' ?>
            </span>
          </label>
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
      }
    });
    BelugaToast.success('บันทึกการตั้งค่า CMS เรียบร้อยแล้ว!');
  } catch (err) {
    BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
