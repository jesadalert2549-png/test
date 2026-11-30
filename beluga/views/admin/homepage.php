<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('homepage.view');
$db = Database::i();
$sections = $db->all("SELECT * FROM homepage_sections ORDER BY sort_order");
foreach ($sections as &$s) $s['config'] = json_decode((string)$s['config_json'], true) ?: [];
$components = $db->all("SELECT * FROM component_registry WHERE is_active=1");
$active = '/admin/homepage';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Homepage Visual Builder</h1>
<p class="muted">เพิ่ม/ลบ/ซ่อน/สลับลำดับ Section ของหน้าแรก แล้วกดบันทึกเพื่อเผยแพร่</p>

<div class="row spread mt-4">
  <select class="input" id="addComponent" style="max-width:280px">
    <option value="">+ เพิ่ม Section…</option>
    <?php foreach ($components as $c): ?>
      <option value="<?= Security::e($c['type']) ?>"><?= Security::e($c['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary" onclick="saveSections()">บันทึกหน้าแรก</button>
</div>

<div id="sectionList" class="mt-4"></div>

<script>
const initialSections = <?= json_encode($sections, JSON_UNESCAPED_UNICODE) ?>;
let sections = initialSections.map(s => ({ id: s.id, type: s.component_type, title: s.title, config: s.config, visible: !!+s.is_visible }));

function render() {
  const el = document.getElementById('sectionList');
  if (!sections.length) { el.innerHTML = '<p class="muted glass panel">ยังไม่มี Section — เพิ่มจากเมนูด้านบน</p>'; return; }
  el.innerHTML = sections.map((s, i) => `
    <div class="glass panel mb-2 row spread" data-i="${i}">
      <div class="row">
        <span style="cursor:grab" title="ลากเพื่อสลับ">⠿</span>
        <div>
          <strong>${s.title || s.type}</strong>
          <div class="muted" style="font-size:var(--fs-xs)">${s.type}</div>
        </div>
      </div>
      <div class="row">
        <button class="btn btn-sm btn-ghost" onclick="editSection(${i})">แก้ไข</button>
        <button class="btn btn-sm btn-ghost" onclick="toggleVis(${i})">${s.visible ? '👁 แสดง' : '🚫 ซ่อน'}</button>
        <button class="btn btn-sm btn-danger" onclick="delSection(${i})">ลบ</button>
      </div>
    </div>`).join('');
}
function editSection(i) {
  const s = sections[i];
  const fields = Object.entries(s.config).map(([k, v]) =>
    `<div class="field"><label>${k}</label><input class="input" name="${k}" value="${String(v ?? '').replace(/"/g,'&quot;')}"></div>`).join('');
  BelugaPopup.open({
    title: 'แก้ไข: ' + (s.title || s.type),
    content: `<div class="field"><label>ชื่อ Section</label><input class="input" name="__title" value="${s.title}"></div>${fields}`,
    confirmLabel: 'บันทึก',
    onConfirm: async (ov) => {
      s.title = ov.querySelector('[name=__title]').value;
      ov.querySelectorAll('.popup-body .input').forEach(inp => {
        if (inp.name !== '__title') s.config[inp.name] = inp.value;
      });
      render(); BelugaPopup.close();
    },
  });
}
function toggleVis(i) { sections[i].visible = !sections[i].visible; render(); }
function delSection(i) {
  BelugaPopup.confirm({
    title: 'ลบ Section นี้?', message: 'จะถูกลบออกจากหน้าแรกทันทีเมื่อบันทึก', danger: true,
    onConfirm: async () => { sections.splice(i, 1); render(); },
  });
}
async function saveSections() {
  await BelugaAPI.post('/homepage/save', { sections });
  BelugaToast.success('บันทึกหน้าแรกเรียบร้อย');
}
document.getElementById('addComponent').onchange = (e) => {
  if (!e.target.value) return;
  sections.push({ type: e.target.value, title: e.target.selectedOptions[0].text, config: {}, visible: true });
  e.target.value = ''; render();
};
render();
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
