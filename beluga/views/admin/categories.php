<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('categories.attributes');
$db = Database::i();
$categories = $db->all('SELECT id, code, name_th, name_en, icon, sort_order, is_enabled FROM categories ORDER BY sort_order, name_th');
$categoryId = (int)($_GET['category_id'] ?? ($categories[0]['id'] ?? 0));
$selectedCategory = null;
foreach ($categories as $category) {
  if ((int)$category['id'] === $categoryId) $selectedCategory = $category;
}
if (!$selectedCategory && $categories) {
  $selectedCategory = $categories[0];
  $categoryId = (int)$selectedCategory['id'];
}
$attributes = $categoryId
  ? $db->all('SELECT * FROM category_attributes WHERE category_id=? ORDER BY sort_order, id', [$categoryId])
  : [];
$active = '/admin/categories';
$title = 'ตัวกรองและสเปกหมวดหมู่';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ตัวกรอง สเปก และหมวดหมู่</h1>
    <p class="muted" style="margin:4px 0 0;">จัดการหมวดหมู่หลัก เปิด-ปิดออนไลน์ เพิ่ม/แก้ไขหมวดหมู่ และกำหนดฟิลด์ตัวกรอง/สเปกเจาะลึก</p>
  </div>
  <div class="row" style="gap:8px;">
    <button class="btn btn-seller" type="button" onclick="openCategoryModal()">+ เพิ่มหมวดหมู่ใหม่</button>
    <button class="btn btn-primary" type="button" onclick="resetAttributeForm()">+ เพิ่มฟิลด์สเปก</button>
  </div>
</div>

<!-- Category Selector & Status Card -->
<div class="glass panel squircle mb-4" style="padding:var(--sp-4);">
  <div class="row spread" style="flex-wrap:wrap;gap:12px;align-items:center;">
    <div style="flex:1;min-width:260px;">
      <label for="categorySelect" style="font-weight:700;display:block;margin-bottom:6px;">เลือกหมวดหมู่ที่ต้องการจัดการ</label>
      <select id="categorySelect" class="input" onchange="location.href='<?= BASE_URL ?>/admin/categories?category_id='+encodeURIComponent(this.value)">
        <?php foreach ($categories as $category): ?>
          <option value="<?= (int)$category['id'] ?>" <?= (int)$category['id'] === $categoryId ? 'selected' : '' ?>>
            <?= Security::e($category['icon']) ?> <?= Security::e($category['name_th']) ?> (<?= Security::e($category['code']) ?>) <?= $category['is_enabled'] ? '— [เปิดออนไลน์]' : '— [ปิดอยู่]' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($selectedCategory): ?>
      <div class="row" style="gap:10px;align-items:center;background:rgba(255,255,255,0.6);padding:10px 14px;border-radius:var(--r-md);border:1px solid var(--c-line);">
        <div>
          <strong style="font-size:var(--fs-sm);display:block;"><?= Security::e($selectedCategory['icon']) ?> <?= Security::e($selectedCategory['name_th']) ?> (<?= Security::e($selectedCategory['name_en']) ?>)</strong>
          <span class="muted" style="font-size:var(--fs-xs);">รหัส: <code><?= Security::e($selectedCategory['code']) ?></code> · ลำดับ: <?= (int)$selectedCategory['sort_order'] ?></span>
        </div>
        <button type="button" class="btn btn-xs btn-ghost" onclick='editSelectedCategory(<?= json_encode($selectedCategory, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>✏️ แก้ไขหมวด</button>
        <button type="button" class="btn btn-xs <?= $selectedCategory['is_enabled'] ? 'btn-danger' : 'btn-primary' ?>" onclick="toggleCategoryQuick(<?= (int)$selectedCategory['id'] ?>, <?= $selectedCategory['is_enabled'] ? 0 : 1 ?>)">
          <?= $selectedCategory['is_enabled'] ? '✕ ปิดออนไลน์' : '✓ เปิดออนไลน์' ?>
        </button>
      </div>
    <?php endif; ?>
  </div>
</div>
<div class="bento-grid">
  <section class="bento-col-5">
    <div class="glass panel squircle" style="padding:var(--sp-4);">
      <h2 id="attributeFormTitle" style="font-size:var(--fs-lg);margin:0 0 var(--sp-3);">เพิ่มฟิลด์</h2>
      <form id="attributeForm" onsubmit="saveAttribute(event)">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="category_id" value="<?= $categoryId ?>">
        <div class="field"><label for="attrKey">รหัสฟิลด์</label><input id="attrKey" name="attr_key" class="input" maxlength="80" pattern="[a-z][a-z0-9_]{0,79}" required placeholder="เช่น battery_health"></div>
        <div class="field"><label for="attrLabel">ชื่อที่แสดง</label><input id="attrLabel" name="attr_label" class="input" maxlength="100" required placeholder="เช่น สุขภาพแบตเตอรี่"></div>
        <div class="field"><label for="attrType">ชนิดข้อมูล</label>
          <select id="attrType" name="attr_type" class="input" onchange="updateOptionsVisibility()">
            <option value="text">ข้อความ</option><option value="number">ตัวเลข</option><option value="select">เลือกหนึ่งค่า</option>
            <option value="multiselect">เลือกหลายค่า</option><option value="boolean">ใช่/ไม่ใช่</option><option value="range">ช่วงตัวเลข</option>
          </select>
        </div>
        <div class="field" id="attributeOptionsField" hidden>
          <label for="attrOptions">ตัวเลือก (หนึ่งค่าต่อบรรทัด)</label>
          <textarea id="attrOptions" class="input" rows="5" placeholder="ค่าแรก&#10;ค่าที่สอง"></textarea>
        </div>
        <div class="field"><label for="attrOrder">ลำดับ</label><input id="attrOrder" name="sort_order" class="input" type="number" min="0" max="65535" value="0"></div>
        <div class="field">
          <label><input type="checkbox" name="is_required"> บังคับกรอกในประกาศ</label>
          <label><input type="checkbox" name="is_filterable" checked> แสดงเป็นตัวกรอง</label>
          <label><input type="checkbox" name="is_comparable" checked> แสดงในการเปรียบเทียบ</label>
        </div>
        <div class="row" style="gap:8px;"><button class="btn btn-primary" type="submit">บันทึกฟิลด์</button><button class="btn btn-ghost" type="button" onclick="resetAttributeForm()">ล้าง</button></div>
      </form>
    </div>
  </section>
  <section class="bento-col-7">
    <div class="glass panel squircle" style="padding:var(--sp-4);">
      <h2 style="font-size:var(--fs-lg);margin:0 0 var(--sp-3);">ฟิลด์ในหมวดนี้ (<?= count($attributes) ?>)</h2>
      <?php if (!$attributes): ?><p class="muted">ยังไม่มีฟิลด์ที่กำหนด</p><?php else: ?>
        <div style="overflow-x:auto;"><table class="table">
          <thead><tr><th>ฟิลด์</th><th>ชนิด</th><th>สถานะ</th><th>การจัดการ</th></tr></thead>
          <tbody>
          <?php foreach ($attributes as $attribute): ?>
            <?php $attribute['options'] = json_decode((string)$attribute['options_json'], true) ?: []; ?>
            <tr>
              <td><strong><?= Security::e($attribute['attr_label']) ?></strong><br><code><?= Security::e($attribute['attr_key']) ?></code></td>
              <td><?= Security::e($attribute['attr_type']) ?></td>
              <td class="muted"><?= $attribute['is_required'] ? 'บังคับ' : 'ไม่บังคับ' ?> · <?= $attribute['is_filterable'] ? 'กรองได้' : 'ไม่กรอง' ?> · <?= $attribute['is_comparable'] ? 'เปรียบเทียบได้' : 'ไม่เปรียบเทียบ' ?></td>
              <td class="row" style="gap:6px;white-space:nowrap;">
                <button class="btn btn-xs btn-ghost" type="button" onclick='editAttribute(<?= json_encode($attribute, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>แก้ไข</button>
                <button class="btn btn-xs btn-danger" type="button" onclick="deleteAttribute(<?= (int)$attribute['id'] ?>)">ลบ</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </section>
</div>
<script>
const attributeCategoryId = <?= $categoryId ?>;
function updateOptionsVisibility() {
  document.getElementById('attributeOptionsField').hidden = !['select', 'multiselect'].includes(document.getElementById('attrType').value);
}
function resetAttributeForm() {
  const form = document.getElementById('attributeForm');
  form.reset();
  form.elements.id.value = '';
  form.elements.category_id.value = attributeCategoryId;
  document.getElementById('attributeFormTitle').textContent = 'เพิ่มฟิลด์';
  updateOptionsVisibility();
}
function editAttribute(attribute) {
  const form = document.getElementById('attributeForm');
  form.elements.id.value = attribute.id;
  form.elements.category_id.value = attribute.category_id;
  form.elements.attr_key.value = attribute.attr_key;
  form.elements.attr_label.value = attribute.attr_label;
  form.elements.attr_type.value = attribute.attr_type;
  form.elements.sort_order.value = attribute.sort_order;
  form.elements.is_required.checked = !!Number(attribute.is_required);
  form.elements.is_filterable.checked = !!Number(attribute.is_filterable);
  form.elements.is_comparable.checked = !!Number(attribute.is_comparable);
  document.getElementById('attrOptions').value = (attribute.options || []).join('\n');
  document.getElementById('attributeFormTitle').textContent = 'แก้ไขฟิลด์';
  updateOptionsVisibility();
  form.scrollIntoView({behavior: 'smooth', block: 'start'});
}
async function saveAttribute(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const values = new FormData(form);
  const payload = Object.fromEntries(values.entries());
  payload.category_id = Number(payload.category_id);
  payload.id = Number(payload.id || 0);
  payload.sort_order = Number(payload.sort_order);
  payload.is_required = form.elements.is_required.checked;
  payload.is_filterable = form.elements.is_filterable.checked;
  payload.is_comparable = form.elements.is_comparable.checked;
  payload.options = document.getElementById('attrOptions').value.split(/\r?\n/).map(value => value.trim()).filter(Boolean);
  try {
    await BelugaAPI.post('/categories/attributes/save', payload);
    BelugaToast.success('บันทึกฟิลด์แล้ว');
    location.reload();
  } catch (error) {
    BelugaToast.error(error.message || 'บันทึกไม่สำเร็จ');
  }
}
async function deleteAttribute(id) {
  if (!confirm('ยืนยันลบฟิลด์นี้? ค่าที่บันทึกไว้ในประกาศเดิมจะยังคงอยู่')) return;
  try {
    await BelugaAPI.post('/categories/attributes/save', {action: 'delete', id, category_id: attributeCategoryId});
    BelugaToast.success('ลบฟิลด์แล้ว');
    location.reload();
  } catch (error) {
    BelugaToast.error(error.message || 'ลบไม่สำเร็จ');
  }
}
updateOptionsVisibility();

// Category CRUD Modal functions
function openCategoryModal(cat = null) {
  const isEdit = !!cat;
  BelugaPopup.open({
    title: isEdit ? '✏️ แก้ไขหมวดหมู่: ' + cat.name_th : '＋ เพิ่มหมวดหมู่ใหม่',
    content: `
      <div class="field" data-required="1">
        <label>ชื่อหมวดหมู่ภาษาไทย (Thai Name) *</label>
        <input class="input" type="text" name="name_th" required value="${cat ? cat.name_th : ''}" placeholder="เช่น เครื่องใช้ไฟฟ้า & บ้าน">
        <div class="field-error">กรุณาระบุชื่อหมวดหมู่ภาษาไทย</div>
      </div>
      <div class="field">
        <label>ชื่อหมวดหมู่ภาษาอังกฤษ (English Name)</label>
        <input class="input" type="text" name="name_en" value="${cat ? (cat.name_en || '') : ''}" placeholder="เช่น Appliances & Home">
      </div>
      <div class="row" style="gap:12px;">
        <div class="field" style="flex:1;">
          <label>รหัสหมวด (Slug / Code) *</label>
          <input class="input num" type="text" name="code" required value="${cat ? cat.code : ''}" placeholder="เช่น home_living" pattern="[a-z0-9_]{2,50}">
          <div class="muted" style="font-size:11px;margin-top:2px;">อังกฤษตัวพิมพ์เล็ก, ตัวเลข หรือ _</div>
        </div>
        <div class="field" style="width:90px;">
          <label>ไอคอน</label>
          <input class="input" type="text" name="icon" value="${cat ? (cat.icon || '📁') : '📁'}" style="text-align:center;font-size:1.3rem;">
        </div>
        <div class="field" style="width:90px;">
          <label>ลำดับ</label>
          <input class="input num" type="number" name="sort_order" value="${cat ? cat.sort_order : 10}" min="0">
        </div>
      </div>
      <div class="field">
        <label>หมวดย่อย (Subcategories) — พิมพ์คั่นด้วยเครื่องหมายจุลภาค (,)</label>
        <textarea class="input" name="subcategories_csv" rows="3" placeholder="เช่น คอมพิวเตอร์, โน้ตบุ๊ก, แท็บเล็ต, อะไหล่"></textarea>
        <div class="muted" style="font-size:11px;margin-top:2px;">ระบบจะนำไปสร้างเป็น Attribute หมวดย่อยเพื่อใช้กรองและลงประกาศอัตโนมัติ</div>
      </div>
      <div class="field">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="is_enabled" ${cat && Number(cat.is_enabled) ? 'checked' : (!cat ? 'checked' : '')}>
          <span>เปิดใช้งานบนหน้าเว็บทันที (Active Online)</span>
        </label>
      </div>`,
    confirmLabel: isEdit ? 'บันทึกการแก้ไข' : 'สร้างหมวดหมู่ใหม่',
    onConfirm: async (ov) => {
      const d = BelugaForm.collect(ov);
      if (!d.name_th || !d.code) {
        BelugaToast.error('กรุณากรอกชื่อและรหัสหมวดหมู่ให้ครบถ้วน');
        return;
      }
      const subs = (d.subcategories_csv || '').split(',').map(s => s.trim()).filter(Boolean);
      await BelugaAPI.post('/categories/save', {
        id: cat ? cat.id : 0,
        name_th: d.name_th,
        name_en: d.name_en || '',
        code: d.code.toLowerCase(),
        icon: d.icon || '📁',
        sort_order: parseInt(d.sort_order, 10) || 0,
        is_enabled: d.is_enabled ? 1 : 0,
        subcategories: subs
      });
      BelugaToast.success(isEdit ? 'แก้ไขหมวดหมู่สำเร็จ' : 'เพิ่มหมวดหมู่ใหม่สำเร็จ');
      setTimeout(() => location.reload(), 500);
    }
  });
}

function editSelectedCategory(cat) {
  openCategoryModal(cat);
}

async function toggleCategoryQuick(id, isEnabled) {
  try {
    await BelugaAPI.post('/categories/toggle', { id, is_enabled: isEnabled ? 1 : 0 });
    BelugaToast.success(isEnabled ? 'เปิดหมวดหมู่บนหน้าเว็บแล้ว' : 'ปิดหมวดหมู่แล้ว');
    setTimeout(() => location.reload(), 500);
  } catch (err) {
    BelugaToast.error(err.message || 'เปลี่ยนสถานะไม่สำเร็จ');
  }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
