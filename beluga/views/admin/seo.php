<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('seo.view');
$db = Database::i();
$rows = $db->all("SELECT key_name, value_text FROM settings WHERE group_name='seo'");
$seo = array_column($rows, 'value_text', 'key_name');
$redirects = $db->all("SELECT * FROM redirects ORDER BY created_at DESC");
$active = '/admin/seo';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>SEO &amp; Redirects</h1>
<div class="glass panel mt-4">
  <h3 class="mb-4">ค่าเริ่มต้น Meta</h3>
  <div class="field"><label>Default Title</label><input class="input" id="seo_title" value="<?= Security::e($seo['seo_default_title'] ?? '') ?>"></div>
  <div class="field"><label>Default Description</label><input class="input" id="seo_desc" value="<?= Security::e($seo['seo_default_description'] ?? '') ?>"></div>
  <div class="field"><label>OG Image URL</label><input class="input" id="og_img" value="<?= Security::e($seo['og_default_image'] ?? '') ?>"></div>
  <button class="btn btn-primary" onclick="saveMeta()">บันทึก Meta</button>
</div>

<div class="glass panel mt-4">
  <h3 class="mb-4">301 Redirects (ป้องกัน Traffic เสียหายเมื่อเปลี่ยน Slug)</h3>
  <table class="table">
    <tr><th>จาก</th><th>ไป</th><th>รหัส</th></tr>
    <?php foreach ($redirects as $r): ?>
      <tr><td class="num"><?= Security::e($r['from_path']) ?></td><td class="num"><?= Security::e($r['to_path']) ?></td><td><?= (int)$r['status_code'] ?></td></tr>
    <?php endforeach; if (!$redirects): ?>
      <tr><td colspan="3" class="muted">ยังไม่มี Redirect (ระบบจะสร้างให้อัตโนมัติเมื่อ Slug ของหน้าถูกเปลี่ยน)</td></tr>
    <?php endif; ?>
  </table>
  <div class="row mt-4">
    <input class="input" id="red_from" placeholder="/old-path" style="max-width:220px">
    <input class="input" id="red_to" placeholder="/new-path" style="max-width:220px">
    <button class="btn btn-primary" onclick="addRedirect()">เพิ่ม Redirect</button>
  </div>
</div>

<script>
async function saveMeta() {
  await BelugaAPI.post('/seo/save', {
    seo_default_title: seo_title.value,
    seo_default_description: seo_desc.value,
    og_default_image: og_img.value,
  });
  BelugaToast.success('บันทึก Meta เรียบร้อย');
}
async function addRedirect() {
  const from = red_from.value.trim(), to = red_to.value.trim();
  if (!from || !to) { BelugaToast.error('กรอก path ต้นทางและปลายทาง'); return; }
  await BelugaAPI.post('/seo/save', { redirects: [{ from, to, code: 301 }] });
  BelugaToast.success('เพิ่ม Redirect เรียบร้อย');
  setTimeout(() => location.reload(), 500);
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
