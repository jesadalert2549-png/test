<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('settings.view');
$db = Database::i();
$rows = $db->all("SELECT * FROM settings WHERE group_name IN ('site','contact','system') ORDER BY group_name, key_name");
$grouped = [];
foreach ($rows as $r) $grouped[$r['group_name']][] = $r;
$maintenance = $db->one("SELECT * FROM maintenance_state WHERE id=1");
$active = '/admin/settings';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
$labels = [
  'site_name' => 'ชื่อเว็บไซต์', 'site_tagline' => 'คำโปรย', 'default_locale' => 'ภาษาเริ่มต้น',
  'email' => 'อีเมลติดต่อ', 'items_per_page' => 'รายการต่อหน้า', 'timezone' => 'เขตเวลา',
  'listing_auto_approve' => 'อนุมัติประกาศขายอัตโนมัติ (1 = เผยแพร่ทันทีไม่ต้องรอตรวจ, 0 = ตรวจสอบก่อน)',
  'payment_auto_approve' => 'อนุมัติแพ็กเกจทันทีเมื่อส่งหลักฐาน (1 = เปิดแพ็กเกจทันที, 0 = รอเจ้าหน้าที่ตรวจ)',
];
?>
<h1>ตั้งค่าเว็บไซต์</h1>
<p class="muted">ค่าที่แก้ไขที่นี่จะมีผลทั้งเว็บทันที — ไม่ต้องแก้โค้ด</p>

<div class="glass panel mt-4">
  <div class="row spread">
    <div>
      <strong>โหมดปรับปรุง (Maintenance Mode)</strong>
      <div class="muted" style="font-size:var(--fs-sm)">เมื่อเปิด ผู้ใช้ทั่วไปจะเห็นหน้าปรับปรุง — ทีมงานยังเข้าหลังบ้านได้</div>
    </div>
    <button class="btn btn-<?= $maintenance['enabled'] ? 'danger' : 'primary' ?> btn-sm"
      onclick="toggleMaintenance(this)">
      <?= $maintenance['enabled'] ? 'ปิดโหมดปรับปรุง' : 'เปิดโหมดปรับปรุง' ?>
    </button>
  </div>
</div>

<?php foreach ($grouped as $g => $items): ?>
  <div class="glass panel mt-4">
    <h3 class="mb-4"><?= ['site' => 'ข้อมูลเว็บไซต์', 'contact' => 'ช่องทางติดต่อ', 'system' => 'ระบบ'][$g] ?? $g ?></h3>
    <form onsubmit="saveSettings(event,'<?= Security::e($g) ?>')">
      <?php foreach ($items as $it): ?>
        <div class="field">
          <label><?= Security::e($labels[$it['key_name']] ?? $it['key_name']) ?></label>
          <input class="input" name="<?= Security::e($it['key_name']) ?>" value="<?= Security::e((string)$it['value_text']) ?>">
        </div>
      <?php endforeach; ?>
      <button class="btn btn-primary" type="submit">บันทึกกลุ่มนี้</button>
    </form>
  </div>
<?php endforeach; ?>

<script>
async function saveSettings(e, group) {
  e.preventDefault();
  const form = e.target, btn = form.querySelector('button[type=submit]');
  const values = {};
  form.querySelectorAll('.input').forEach(i => values[i.name] = i.value);
  btn.disabled = true;
  try {
    await BelugaAPI.post('/settings', { group, values });
    BelugaToast.success('บันทึกการตั้งค่าเรียบร้อยแล้ว');   // only after backend confirm
  } catch (err) { BelugaToast.error(err.message); }
  btn.disabled = false;
}
async function toggleMaintenance(btn) {
  const enable = !btn.classList.contains('btn-danger');
  BelugaPopup.confirm({
    title: enable ? 'เปิดโหมดปรับปรุง?' : 'ปิดโหมดปรับปรุง?',
    message: enable ? 'ผู้ใช้ทั่วไปจะเข้าเว็บไซต์ไม่ได้ชั่วคราว' : 'ผู้ใช้ทั่วไปจะกลับมาใช้เว็บไซต์ได้ตามปกติ',
    danger: enable,
    onConfirm: async () => {
      await BelugaAPI.post('/settings', { group: 'system', values: { maintenance_enabled: enable ? '1' : '0' } });
      BelugaToast.success(enable ? 'เปิดโหมดปรับปรุงแล้ว' : 'ปิดโหมดปรับปรุงแล้ว');
      setTimeout(() => location.reload(), 600);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
