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
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">Homepage Visual Builder (No-Code Blocks)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">
      เพิ่ม/ลบ/ซ่อน/สลับลำดับ Section ของหน้าแรก และแก้ไขพาดหัว แบนเนอร์ ปุ่มกดแบบเรียลไทม์
    </p>
  </div>
  <div class="row" style="gap:var(--sp-2)">
    <a href="<?= BASE_URL ?>/" target="_blank" class="btn btn-ghost btn-sm">👁️ ดูหน้าเว็บจริง</a>
    <button class="btn btn-primary btn-sm" onclick="saveSections()">✓ บันทึกการเปลี่ยนแปลงหน้าแรก</button>
  </div>
</div>

<div class="glass panel squircle mb-4">
  <div class="row spread">
    <div class="row" style="gap:var(--sp-3)">
      <label style="font-weight:700;margin:0;">+ เพิ่มบล็อกใหม่ในหน้าแรก:</label>
      <select class="input" id="addComponent" style="width:280px;padding:8px 14px;">
        <option value="">— เลือกประเภทบล็อก —</option>
        <?php foreach ($components as $c): ?>
          <option value="<?= Security::e($c['type']) ?>"><?= Security::e($c['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <span class="muted" style="font-size:var(--fs-xs);">คลิกปุ่ม "ขึ้น / ลง" เพื่อสลับตำแหน่งการแสดงผล</span>
  </div>
</div>

<div id="sectionList"></div>

<script>
const initialSections = <?= json_encode($sections, JSON_UNESCAPED_UNICODE) ?>;
let sections = initialSections.map(s => ({
  id: s.id,
  type: s.component_type,
  title: s.title,
  config: s.config || {},
  visible: !!+s.is_visible
}));

function render() {
  const el = document.getElementById('sectionList');
  if (!sections.length) {
    el.innerHTML = '<div class="glass panel squircle text-center py-6 muted"><p>ยังไม่มี Section — กรุณาเลือกเพิ่มบล็อกจากเมนูด้านบน</p></div>';
    return;
  }
  el.innerHTML = sections.map((s, i) => `
    <div class="glass panel squircle mb-3 row spread" data-i="${i}" style="padding:14px 20px;border-left:4px solid ${s.visible ? 'var(--c-primary)' : 'var(--c-line)'};background:${s.visible ? 'rgba(255,255,255,0.92)' : 'rgba(240,243,248,0.6)'};">
      <div class="row" style="gap:14px;">
        <div class="row" style="gap:4px;">
          <button type="button" class="btn btn-sm btn-ghost" onclick="moveSection(${i}, -1)" ${i === 0 ? 'disabled style="opacity:0.3"' : ''} title="เลื่อนขึ้น">▲</button>
          <button type="button" class="btn btn-sm btn-ghost" onclick="moveSection(${i}, 1)" ${i === sections.length - 1 ? 'disabled style="opacity:0.3"' : ''} title="เลื่อนลง">▼</button>
        </div>
        <div>
          <div class="row" style="gap:8px;">
            <strong style="font-size:var(--fs-md);">${s.title || s.type}</strong>
            <span class="badge ${s.visible ? 'info' : ''}">${s.type}</span>
          </div>
          <div class="muted" style="font-size:var(--fs-xs);margin-top:2px;">
            ${s.config.headline ? 'พาดหัว: ' + s.config.headline : (s.type === 'category_grid' ? 'ตาราง 4 มหาตลาดหลัก' : 'บล็อกเนื้อหาหน้าแรก')}
          </div>
        </div>
      </div>
      <div class="row" style="gap:6px;">
        <button class="btn btn-sm btn-primary" onclick="editSection(${i})">✏️ ปรับแต่งเนื้อหา</button>
        <button class="btn btn-sm btn-ghost" onclick="toggleVis(${i})">${s.visible ? '👁 แสดงผล' : '🚫 ซ่อนไว้'}</button>
        <button class="btn btn-sm btn-danger" onclick="delSection(${i})">ลบ</button>
      </div>
    </div>`).join('');
}

function moveSection(index, direction) {
  const newIndex = index + direction;
  if (newIndex < 0 || newIndex >= sections.length) return;
  const temp = sections[index];
  sections[index] = sections[newIndex];
  sections[newIndex] = temp;
  render();
}

function editSection(i) {
  const s = sections[i];
  let fieldsHtml = '';

  if (s.type === 'hero') {
    fieldsHtml = `
      <div class="field"><label>พาดหัวใหญ่ (Headline) *</label><input class="input" name="headline" value="${String(s.config.headline || 'ค้นพบทุกสรรพสิ่งในอาณาจักรเดียว').replace(/"/g,'&quot;')}"></div>
      <div class="field"><label>คำโปรยรอง (Sub-headline)</label><input class="input" name="sub" value="${String(s.config.sub || '').replace(/"/g,'&quot;')}"></div>
      <div class="row" style="gap:10px;">
        <div class="field" style="flex:1;"><label>ข้อความปุ่มค้นหา</label><input class="input" name="cta_label" value="${String(s.config.cta_label || 'ค้นหาทันที').replace(/"/g,'&quot;')}"></div>
        <div class="field" style="flex:1;"><label>ลิงก์ปลายทาง</label><input class="input" name="cta_url" value="${String(s.config.cta_url || '/search').replace(/"/g,'&quot;')}"></div>
      </div>`;
  } else if (s.type === 'cta_banner') {
    fieldsHtml = `
      <div class="field"><label>พาดหัวแบนเนอร์ *</label><input class="input" name="headline" value="${String(s.config.headline || 'พร้อมเปิดร้านหรือขายสินค้าของคุณแล้วหรือยัง?').replace(/"/g,'&quot;')}"></div>
      <div class="field"><label>ลิงก์ปุ่ม (URL)</label><input class="input" name="cta_url" value="${String(s.config.cta_url || '/packages').replace(/"/g,'&quot;')}"></div>`;
  } else if (s.type === 'featured_listings') {
    fieldsHtml = `
      <div class="field"><label>จำนวนประกาศที่ต้องการแสดง</label><input class="input num" type="number" name="limit" value="${s.config.limit || 8}" min="4" max="24"></div>`;
  } else if (s.type === 'rich_text') {
    fieldsHtml = `
      <div class="field"><label>เนื้อหา HTML อิสระ</label><textarea class="input" name="html" rows="6">${String(s.config.html || '').replace(/</g,'&lt;')}</textarea></div>`;
  } else {
    fieldsHtml = Object.entries(s.config).map(([k, v]) =>
      `<div class="field"><label>${k}</label><input class="input" name="${k}" value="${String(v ?? '').replace(/"/g,'&quot;')}"></div>`).join('');
  }

  BelugaPopup.open({
    title: 'ปรับแต่งบล็อก: ' + (s.title || s.type),
    size: 'popup-lg',
    content: `
      <div class="field" data-required="1">
        <label>ชื่อบล็อก (แสดงในแอดมิน) *</label>
        <input class="input" name="__title" value="${String(s.title || '').replace(/"/g,'&quot;')}" required>
      </div>
      ${fieldsHtml}
    `,
    confirmLabel: 'บันทึกบล็อกนี้',
    onConfirm: async (ov) => {
      s.title = ov.querySelector('[name=__title]').value.trim();
      ov.querySelectorAll('.popup-body .input').forEach(inp => {
        if (inp.name !== '__title') s.config[inp.name] = inp.value;
      });
      render();
      BelugaPopup.close();
      BelugaToast.success('อัปเดตบล็อกในหน่วยความจำเรียบร้อย อย่าลืมกด "บันทึกการเปลี่ยนแปลงหน้าแรก"');
    },
  });
}

function toggleVis(i) {
  sections[i].visible = !sections[i].visible;
  render();
}

function delSection(i) {
  BelugaPopup.confirm({
    title: 'ลบบล็อกนี้ออกจากหน้าแรก?',
    message: 'บล็อกนี้จะถูกลบออกจากหน้าแรกอย่างถาวรเมื่อท่านกดบันทึก',
    danger: true,
    confirmLabel: 'ยืนยันการลบ',
    onConfirm: async () => {
      sections.splice(i, 1);
      render();
    },
  });
}

async function saveSections() {
  try {
    await BelugaAPI.post('/homepage/save', { sections });
    BelugaToast.success('บันทึกหน้าแรกสำเร็จ! หน้าเว็บจริงอัปเดตทันที');
  } catch (err) {
    BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
  }
}

document.getElementById('addComponent').onchange = (e) => {
  if (!e.target.value) return;
  const type = e.target.value;
  const name = e.target.selectedOptions[0].text;
  let defConfig = {};
  if (type === 'hero') defConfig = { headline: 'ค้นพบทุกสรรพสิ่งในอาณาจักรเดียว', sub: 'ศูนย์รวมตลาดครบวงจร', cta_label: 'ค้นหาทันที', cta_url: '/search' };
  if (type === 'cta_banner') defConfig = { headline: 'พร้อมเปิดร้านหรือขายสินค้าของคุณแล้วหรือยัง?', cta_url: '/packages' };
  if (type === 'featured_listings') defConfig = { limit: 8 };
  
  sections.push({
    type: type,
    title: name,
    config: defConfig,
    visible: true
  });
  e.target.value = '';
  render();
};

render();
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
