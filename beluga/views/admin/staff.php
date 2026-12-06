<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('staff.view');
$db = Database::i();

// Fetch staff and their assigned categories
$staff = $db->all("SELECT u.*, r.name_th AS role_name, r.code AS role_code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_staff=1 ORDER BY u.created_at DESC");

// Fetch all categories for assignment modal
$allCategories = $db->all("SELECT id, name_th, code, code AS slug FROM categories ORDER BY sort_order ASC, name_th ASC");

// Fetch assigned categories map: staff_id => array of category objects
$assignedCatsRaw = $db->all("
  SELECT sc.user_id, c.id AS category_id, c.name_th
  FROM staff_categories sc
  JOIN categories c ON c.id=sc.category_id
");
$staffCatsMap = [];
foreach ($assignedCatsRaw as $ac) {
  $staffCatsMap[$ac['user_id']][] = $ac;
}

$roles = $db->all("SELECT * FROM roles ORDER BY id");
$perms = $db->all("SELECT * FROM permissions ORDER BY code");
$matrix = $db->all("SELECT rp.role_id, rp.permission_id FROM role_permissions rp");
$permByRole = [];
foreach ($matrix as $m) $permByRole[$m['role_id']][$m['permission_id']] = true;
$invites = $db->all("SELECT i.id, i.role_id, i.expires_at, i.used_count, i.max_uses, r.name_th AS role_name
  FROM staff_invitations i JOIN roles r ON r.id=i.role_id ORDER BY i.created_at DESC LIMIT 20");
$active = '/admin/staff';
$title = 'การจัดการทีมงาน & มอบหมายหมวดหมู่ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>

<div class="row spread mb-4" style="align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ทีมงาน &amp; แอดมินประจำหมวดหมู่</h1>
    <p class="muted" style="margin:4px 0 0;font-size:14px;">มอบหมายให้ผู้เชี่ยวชาญดูแลและลงขายเฉพาะหมวดหมู่ที่ตนถนัด เช่น แอดมินมือถือ, แอดมินยานยนต์</p>
  </div>
  <button class="btn btn-primary btn-sm" onclick="createInvite()" style="padding:10px 18px;font-weight:700;">
    ＋ เชิญทีมงานใหม่
  </button>
</div>

<!-- Category Specialist Delegation Section -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <div class="row spread mb-4">
    <div>
      <h2 style="font-size:var(--fs-lg);font-weight:700;margin:0;">รายชื่อทีมงานและการมอบหมายหมวดหมู่</h2>
      <p class="muted" style="font-size:13px;margin:2px 0 0;">แอดมินที่ได้รับมอบหมายหมวดหมู่จะสามารถลงขายและจัดการสินค้าในหมวดหมู่นั้นได้ทันทีโดยไม่ต้องรออนุมัติ</p>
    </div>
  </div>

  <div style="overflow-x:auto;">
    <table class="table" style="width:100%;">
      <thead>
        <tr>
          <th>ชื่อ - สกุล</th>
          <th>อีเมล</th>
          <th>บทบาท</th>
          <th>หมวดหมู่ที่รับผิดชอบ (Specialist)</th>
          <th>สถานะ</th>
          <th style="text-align:right;">การมอบหมาย</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($staff as $s): 
          $sCats = $staffCatsMap[$s['id']] ?? [];
        ?>
          <tr>
            <td>
              <strong><?= Security::e(trim($s['first_name'] . ' ' . $s['last_name'])) ?></strong>
              <?php if ($s['role_code'] === 'admin'): ?>
                <span class="badge" style="background:#0071e3;color:#fff;font-size:10px;margin-left:4px;">Super Admin</span>
              <?php endif; ?>
            </td>
            <td class="muted"><?= Security::e($s['email']) ?></td>
            <td><span class="badge info"><?= Security::e($s['role_name']) ?></span></td>
            <td>
              <?php if ($s['role_code'] === 'admin'): ?>
                <span class="badge success" style="font-weight:600;">👑 ทุกหมวดหมู่ (Super Admin)</span>
              <?php elseif (!empty($sCats)): ?>
                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                  <?php foreach ($sCats as $c): ?>
                    <span class="badge info" style="font-size:11px;"><?= Security::e($c['name_th']) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <span class="muted" style="font-size:12px;">— ยังไม่ได้ระบุหมวดหมู่ —</span>
              <?php endif; ?>
            </td>
            <td><span class="badge <?= $s['status'] === 'active' ? 'success' : 'danger' ?>"><?= Security::e($s['status']) ?></span></td>
            <td style="text-align:right;">
              <?php if ($s['role_code'] !== 'admin'): ?>
                <button type="button" class="btn btn-xs btn-primary" onclick="openAssignCategoryModal(<?= (int)$s['id'] ?>, '<?= Security::e(addslashes($s['first_name'] . ' ' . $s['last_name'])) ?>', <?= htmlspecialchars(json_encode(array_column($sCats, 'category_id')), ENT_QUOTES, 'UTF-8') ?>)">
                  ⚙️ มอบหมายหมวดหมู่
                </button>
              <?php else: ?>
                <span class="muted" style="font-size:12px;">สิทธิ์ครอบคลุมทั้งหมด</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Invites Card -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <div class="row spread mb-4">
    <strong style="font-size:16px;">รหัสเชิญพนักงานแบบใช้ครั้งเดียว (One-Time Invite Codes)</strong>
    <button class="btn btn-ghost btn-sm" onclick="createInvite()">+ สร้างรหัสเชิญ</button>
  </div>
  <table class="table">
    <tr><th>บทบาท</th><th>ใช้แล้ว</th><th>หมดอายุ</th><th>สถานะ</th></tr>
    <?php foreach ($invites as $i): ?>
      <tr>
        <td><?= Security::e($i['role_name']) ?></td>
        <td class="num"><?= (int)$i['used_count'] ?>/<?= (int)$i['max_uses'] ?></td>
        <td class="muted"><?= Security::e(substr((string)$i['expires_at'], 0, 16)) ?></td>
        <td><span class="badge <?= $i['used_count'] ? '' : 'info' ?>"><?= $i['used_count'] ? 'ใช้แล้ว' : (strtotime((string)$i['expires_at']) > time() ? 'พร้อมใช้' : 'หมดอายุ') ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<!-- RBAC Server Matrix -->
<div class="glass panel squircle mb-4" style="padding:var(--sp-5);overflow-x:auto;">
  <h3 class="mb-4" style="font-size:16px;font-weight:700;">RBAC Matrix — สิทธิ์ฝั่ง Server ป้องกันการละเมิดระบบ</h3>
  <table class="table">
    <tr>
      <th style="position:sticky;left:0;background:var(--c-surface);">สิทธิ์</th>
      <?php foreach ($roles as $r): ?><th><?= Security::e(mb_substr($r['name_th'], 0, 12)) ?></th><?php endforeach; ?>
    </tr>
    <?php foreach ($perms as $p): ?>
      <tr>
        <td style="position:sticky;left:0;background:var(--c-surface);" class="num"><?= Security::e($p['code']) ?></td>
        <?php foreach ($roles as $r): ?>
          <td><?= isset($permByRole[$r['id']][$p['id']]) ? '<span class="badge success">✓</span>' : '<span class="muted">—</span>' ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<!-- Assign Category Modal Script -->
<script>
const allCategoriesList = <?= json_encode($allCategories) ?>;

function openAssignCategoryModal(staffId, staffName, currentCatIds) {
  currentCatIds = currentCatIds || [];
  
  let catCheckboxes = '';
  allCategoriesList.forEach(c => {
    const isChecked = currentCatIds.includes(Number(c.id)) ? 'checked' : '';
    catCheckboxes += `
      <label style="display:flex;align-items:center;gap:10px;padding:8px 12px;background:rgba(255,255,255,0.7);border-radius:8px;border:1px solid #e2e8f0;cursor:pointer;">
        <input type="checkbox" name="category_ids[]" value="${c.id}" ${isChecked} style="width:18px;height:18px;cursor:pointer;">
        <span style="font-weight:600;font-size:14px;color:#1e293b;">${c.name_th}</span>
      </label>
    `;
  });

  BelugaPopup.open({
    title: `⚙️ มอบหมายหมวดหมู่ให้: ${staffName}`,
    size: 'popup-md',
    content: `
      <p class="muted" style="margin-bottom:14px;font-size:13px;">
        เลือกหมวดหมู่ที่ต้องการให้แอดมินท่านนี้ดูแลเป็นพิเศษ แอดมินจะสามารถลงขายสินค้าและจัดการรายการในหมวดนี้ได้ทันที:
      </p>
      <form id="assignCatForm" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));gap:8px;max-height:360px;overflow-y:auto;padding:4px;">
        <input type="hidden" name="staff_id" value="${staffId}">
        ${catCheckboxes}
      </form>
    `,
    confirmLabel: 'บันทึกการมอบหมาย',
    onConfirm: async (ov) => {
      const form = ov.querySelector('#assignCatForm');
      const formData = new FormData(form);
      const res = await BelugaAPI.post('/staff/assign-category', formData);
      if (res.ok) {
        BelugaToast.success(res.message || 'บันทึกเรียบร้อย');
        setTimeout(() => location.reload(), 600);
      } else {
        BelugaToast.error(res.error || 'เกิดข้อผิดพลาดในการบันทึก');
      }
    }
  });
}

async function createInvite() {
  BelugaPopup.open({
    title: 'สร้างรหัสเชิญพนักงาน',
    content: `
      <div class="field" data-required="1"><label>บทบาท *</label>
        <select class="input" name="role_id" required>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int)$r['id'] ?>"><?= Security::e($r['name_th']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="field"><label>หมดอายุใน (ชั่วโมง)</label><input class="input" type="number" name="expires_hours" value="48" min="1" max="168"></div>`,
    confirmLabel: 'สร้างรหัส',
    onConfirm: async (ov) => {
      const d = BelugaForm.collect(ov);
      const r = await BelugaAPI.post('/staff/invite', d);
      BelugaPopup.open({
        title: 'รหัสเชิญของคุณ (แสดงครั้งเดียว)',
        content: `<p class="muted">คัดลอกรหัสนี้ส่งให้พนักงาน — ระบบเก็บเฉพาะแฮช ไม่สามารถดูซ้ำได้</p>
          <input class="input num" value="${r.code}" readonly onclick="this.select()">
          <p class="muted" style="font-size:var(--fs-xs);margin-top:8px">หมดอายุ: ${new Date(r.expires_at).toLocaleString('th-TH')}</p>`,
      });
    },
  });
}
</script>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
