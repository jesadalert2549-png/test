<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('nav.view');
$db = Database::i();
$menus = $db->all("SELECT * FROM nav_menus ORDER BY id");
$menuId = (int)($_GET['menu'] ?? 0);
if (!$menuId && $menus) $menuId = (int)$menus[0]['id'];
$items = $menuId ? $db->all("SELECT * FROM nav_items WHERE menu_id=? ORDER BY sort_order", [$menuId]) : [];
$currentMenuSlug = '';
foreach ($menus as $m) {
  if ((int)$m['id'] === $menuId) {
    $currentMenuSlug = $m['slug'];
    break;
  }
}
$perms = $db->all("SELECT code FROM permissions ORDER BY code");
$active = '/admin/navigation';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Navigation Manager</h1>
<div class="row mt-4">
  <?php foreach ($menus as $m): ?>
    <a class="btn btn-sm <?= $m['id'] == $menuId ? 'btn-primary' : 'btn-ghost' ?>" href="?menu=<?= (int)$m['id'] ?>"><?= Security::e($m['title']) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($menuId): ?>
<div class="glass panel mt-4">
  <div class="row spread mb-4">
    <strong>รายการเมนู (ลำดับตามที่แสดง)</strong>
    <button class="btn btn-sm btn-primary" onclick="addItem()">+ เพิ่มรายการ</button>
  </div>
  <div id="itemList"></div>
  <button class="btn btn-primary mt-4" onclick="saveMenu()">บันทึกเมนู</button>
</div>

<script>
const PERMS = <?= json_encode(array_column($perms, 'code')) ?>;
let items = <?= json_encode($items, JSON_UNESCAPED_UNICODE) ?>;
function render() {
  const el = document.getElementById('itemList');
  el.innerHTML = items.map((it, i) => `
    <div class="glass-soft panel mb-2 row spread" style="padding:10px 14px">
      <div class="row" style="flex:1;gap:8px">
        <input class="input" name="label" placeholder="ชื่อเมนู" value="${it.label}" style="max-width:180px">
        <input class="input" name="url" placeholder="URL" value="${it.url}" style="max-width:220px">
        <select class="input" name="permission_code" style="max-width:200px">
          <option value="">— ไม่จำกัดสิทธิ์ —</option>
          ${PERMS.map(p => `<option value="${p}" ${it.permission_code === p ? 'selected' : ''}>${p}</option>`).join('')}
        </select>
      </div>
      <div class="row">
        <label class="row muted" style="font-size:var(--fs-xs)"><input type="checkbox" name="visible" ${it.is_visible ? 'checked' : ''}> แสดง</label>
        <button class="btn btn-sm btn-danger" onclick="delItem(${i})">ลบ</button>
      </div>
    </div>`).join('');
  if (!items.length) el.innerHTML = '<p class="muted">ยังไม่มีรายการ</p>';
}
function addItem() { items.push({ label: '', url: '#', permission_code: '', is_visible: 1 }); render(); }
function delItem(i) { items.splice(i, 1); render(); }
async function saveMenu() {
  document.querySelectorAll('#itemList .glass-soft').forEach((row, i) => {
    items[i].label = row.querySelector('[name=label]').value;
    items[i].url = row.querySelector('[name=url]').value;
    items[i].permission_code = row.querySelector('[name=permission_code]').value;
    items[i].visible = row.querySelector('[name=visible]').checked;
  });
  const currentMenu = <?= json_encode($currentMenuSlug ?? '') ?>;
  await BelugaAPI.post('/nav/save', { menu: currentMenu, items });
  BelugaToast.success('บันทึกเมนูเรียบร้อย');
}
render();
</script>
<?php endif; ?>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
