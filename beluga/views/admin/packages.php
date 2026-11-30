<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('packages.view');
$db = Database::i();
$packages = $db->all("SELECT * FROM packages WHERE is_archived=0 ORDER BY sort_order, id");
$active = '/admin/packages';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Package Management</h1>
<p class="muted">การเปิด/ปิดการขายที่นี่จะซิงก์กับหน้าเลือกแพ็กเกจสาธารณะทันที (is_active)</p>
<div class="row spread mt-2">
  <div></div>
  <button class="btn btn-primary" onclick="editPkg()">+ เพิ่มแพ็กเกจ</button>
</div>

<div class="card-grid mt-4">
  <?php foreach ($packages as $p): ?>
    <div class="card" style="cursor:default">
      <div class="row spread">
        <strong><?= Security::e($p['name_th']) ?></strong>
        <span class="badge <?= $p['is_active'] ? 'success' : '' ?>"><?= $p['is_active'] ? 'เปิดขาย' : 'ปิดขาย' ?></span>
      </div>
      <div class="price" style="font-size:var(--fs-2xl);font-weight:700;margin:8px 0">฿<?= number_format((float)$p['price'], 0) ?><small class="muted" style="font-size:var(--fs-sm)"> / <?= (int)$p['duration_days'] ?> วัน</small></div>
      <ul class="muted" style="font-size:var(--fs-sm);margin:8px 0;padding-left:18px">
        <li>ลงประกาศได้ <?= (int)$p['max_listings'] ?> รายการ</li>
        <?php foreach ((json_decode((string)$p['features_json'], true) ?: []) as $f): ?><li><?= Security::e($f) ?></li><?php endforeach; ?>
      </ul>
      <div class="row mt-2">
        <button class="btn btn-sm btn-ghost" onclick='editPkg(<?= json_encode(["id" => (int)$p["id"], "name_th" => $p["name_th"], "price" => (float)$p["price"], "duration_days" => (int)$p["duration_days"], "max_listings" => (int)$p["max_listings"], "features" => json_decode((string)$p["features_json"], true) ?: [], "is_active" => (bool)$p["is_active"]], JSON_UNESCAPED_UNICODE) ?>)'>แก้ไข</button>
        <button class="btn btn-sm btn-ghost" onclick="toggleActive(<?= (int)$p['id'] ?>, <?= $p['is_active'] ? 'false' : 'true' ?>)"><?= $p['is_active'] ? 'ปิดขาย' : 'เปิดขาย' ?></button>
        <button class="btn btn-sm btn-danger" onclick="archivePkg(<?= (int)$p['id'] ?>, '<?= Security::e($p['name_th']) ?>')">Archive</button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
function editPkg(p = null) {
  const isNew = !p;
  BelugaPopup.open({
    title: isNew ? 'เพิ่มแพ็กเกจ' : 'แก้ไขแพ็กเกจ: ' + (p.name_th || ''),
    content: `
      <div class="field" data-required="1"><label>ชื่อ (ไทย) *</label><input class="input" name="name_th" required value="${p?.name_th || ''}"></div>
      <div class="row">
        <div class="field" style="flex:1"><label>ราคา (บาท)</label><input class="input" type="number" name="price" value="${p?.price ?? 0}" min="0"></div>
        <div class="field" style="flex:1"><label>ระยะเวลา (วัน)</label><input class="input" type="number" name="duration_days" value="${p?.duration_days ?? 30}" min="1"></div>
        <div class="field" style="flex:1"><label>โควตาประกาศ</label><input class="input" type="number" name="max_listings" value="${p?.max_listings ?? 1}" min="1"></div>
      </div>
      <div class="field"><label>Features (หนึ่งบรรทัดต่อข้อ)</label><textarea class="input" name="features" rows="4">${(p?.features || []).join('\n')}</textarea></div>
      <label class="row muted" style="font-size:var(--fs-sm)"><input type="checkbox" name="is_active" ${p?.is_active ?? true ? 'checked' : ''}> เปิดขาย (ซิงก์หน้าสาธารณะ)</label>`,
    confirmLabel: isNew ? 'สร้างแพ็กเกจ' : 'บันทึก',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) { BelugaToast.error('กรอกชื่อแพ็กเกจก่อน'); return; }
      const d = BelugaForm.collect(ov);
      d.id = isNew ? 0 : p.id;
      d.features = (d.features || '').split('\n').map(s => s.trim()).filter(Boolean);
      await BelugaAPI.post('/packages/save', d);
      BelugaToast.success('บันทึกแพ็กเกจเรียบร้อย');
      setTimeout(() => location.reload(), 500);
    },
  });
}
const PKG_NAMES = <?= json_encode(array_column($packages, 'name_th', 'id'), JSON_UNESCAPED_UNICODE) ?>;
async function toggleActive(id, active) {
  await BelugaAPI.post('/packages/save', { id, name_th: PKG_NAMES[id], is_active: active, features: [] });
  BelugaToast.success('อัปเดตสถานะการขายแล้ว'); setTimeout(() => location.reload(), 500);
}
function archivePkg(id, name) {
  BelugaPopup.confirm({
    title: 'Archive "' + name + '"?', danger: true,
    impact: ['ซ่อนจากหน้าเลือกแพ็กเกจสาธารณะทันที', 'แพ็กเกจที่ผู้ใช้ถืออยู่จะยังใช้ได้จนหมดอายุ'],
    onConfirm: async () => {
      await BelugaAPI.post('/packages/archive', { id });
      BelugaToast.success('Archive เรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
