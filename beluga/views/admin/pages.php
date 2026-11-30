<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('pages.view');
$db = Database::i();
$pages = $db->all("SELECT p.id, p.slug, p.title, p.status, p.publish_at, p.updated_at,
  (SELECT MAX(version_no) FROM page_versions v WHERE v.page_id=p.id) AS versions
  FROM pages p ORDER BY p.updated_at DESC");
$active = '/admin/pages';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Page CMS</h1>
<div class="row spread mt-2">
  <p class="muted">สร้าง/แก้ไข/Duplicate หน้า, Draft/Published/Schedule, Preview, Rollback เวอร์ชัน</p>
  <button class="btn btn-primary" onclick="editPage()">+ สร้างหน้าใหม่</button>
</div>

<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>ชื่อหน้า</th><th>Slug</th><th>สถานะ</th><th>เวอร์ชัน</th><th>อัปเดต</th><th></th></tr>
    <?php foreach ($pages as $p): ?>
      <tr>
        <td><strong><?= Security::e($p['title']) ?></strong></td>
        <td class="num">/<?= Security::e($p['slug']) ?></td>
        <td><span class="badge <?= $p['status'] === 'published' ? 'success' : ($p['status'] === 'scheduled' ? 'info' : '') ?>"><?= Security::e($p['status']) ?></span></td>
        <td class="num"><?= (int)$p['versions'] ?></td>
        <td class="muted"><?= Security::e(substr((string)$p['updated_at'], 0, 16)) ?></td>
        <td class="row" style="justify-content:flex-end">
          <a class="btn btn-sm btn-ghost" target="_blank" href="<?= BASE_URL ?>/<?= Security::e($p['slug']) ?>">Preview</a>
          <button class="btn btn-sm btn-ghost" onclick='editPage(<?= json_encode($p, JSON_UNESCAPED_UNICODE) ?>)'>แก้ไข</button>
          <button class="btn btn-sm btn-ghost" onclick="rollback(<?= (int)$p['id'] ?>)">Rollback</button>
          <button class="btn btn-sm btn-danger" onclick="delPage(<?= (int)$p['id'] ?>, '<?= Security::e($p['title']) ?>')">ลบ</button>
        </td>
      </tr>
    <?php endforeach; if (!$pages): ?>
      <tr><td colspan="6" class="muted">ยังไม่มีหน้า — กด "สร้างหน้าใหม่"</td></tr>
    <?php endif; ?>
  </table>
</div>

<script>
function editPage(p = null) {
  const isNew = !p;
  BelugaPopup.open({
    title: isNew ? 'สร้างหน้าใหม่' : 'แก้ไขหน้า: ' + (p.title || ''),
    size: 'popup-lg',
    content: `
      <div class="field"><label>หัวเรื่อง *</label><input class="input" name="title" required value="${p?.title || ''}"></div>
      <div class="field"><label>Slug (เช่น about) *</label><input class="input" name="slug" required pattern="[a-z0-9\\-]+" value="${p?.slug || ''}"></div>
      <div class="field"><label>เนื้อหา HTML</label><textarea class="input" name="content_html" rows="8"></textarea></div>
      <div class="row">
        <div class="field" style="flex:1"><label>สถานะ</label>
          <select class="input" name="status">
            <option value="draft">Draft</option><option value="published">Published</option>
            <option value="scheduled">Scheduled</option>
          </select>
        </div>
        <div class="field" style="flex:1"><label>เผยแพร่เมื่อ (Schedule)</label><input class="input" type="datetime-local" name="publish_at"></div>
      </div>
      <div class="field"><label>SEO Title</label><input class="input" name="seo_title"></div>
      <div class="field"><label>SEO Description</label><input class="input" name="seo_description"></div>`,
    confirmLabel: isNew ? 'สร้างหน้า' : 'บันทึก',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) { BelugaToast.error('กรุณากรอกข้อมูลให้ถูกต้อง'); return; }
      const d = BelugaForm.collect(ov);
      d.id = isNew ? 0 : p.id;
      await BelugaAPI.post('/pages/save', d);
      BelugaToast.success(isNew ? 'สร้างหน้าเรียบร้อย' : 'บันทึกหน้าเรียบร้อย');
      setTimeout(() => location.reload(), 500);
    },
  });
}
async function rollback(pageId) {
  const r = await BelugaAPI.get('/pages/versions?id=' + pageId).catch(() => null);
  BelugaPopup.confirm({
    title: 'ย้อนกลับเวอร์ชัน', message: 'ยืนยัน Rollback หน้านี้ไปยังเวอร์ชันล่าสุดก่อนแก้ไข?',
    onConfirm: async () => {
      await BelugaAPI.post('/pages/rollback', { page_id: pageId, version_no: 0 });
      BelugaToast.success('Rollback เรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
function delPage(id, title) {
  BelugaPopup.confirm({
    title: 'ลบหน้า "' + title + '"?', danger: true,
    message: 'การลบจะย้อนกลับไม่ได้ แต่ Redirect จะไม่ถูกสร้างอัตโนมัติ',
    onConfirm: async () => {
      await BelugaAPI.post('/pages/delete', { id });
      BelugaToast.success('ลบหน้าเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
