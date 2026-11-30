<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('users.view');
$db = Database::i();
$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($q !== '') { $where = "WHERE u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?"; $like = "%$q%"; $params = [$like, $like, $like]; }
$users = $db->all("SELECT u.*, r.name_th AS role_name FROM users u LEFT JOIN roles r ON r.id=u.role_id $where ORDER BY u.created_at DESC LIMIT 100", $params);
$roles = $db->all("SELECT id, name_th FROM roles ORDER BY id");
$active = '/admin/users';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>จัดการผู้ใช้</h1>
<div class="row mt-4">
  <form method="get" style="flex:1;display:flex;gap:8px;max-width:420px">
    <input class="input" name="q" value="<?= Security::e($q) ?>" placeholder="ค้นหาอีเมล / ชื่อ">
    <button class="btn btn-primary">ค้นหา</button>
  </form>
  <button class="btn btn-primary" onclick="editUser()">+ เพิ่มผู้ใช้</button>
</div>

<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>ชื่อ</th><th>อีเมล</th><th>บทบาท</th><th>สถานะ</th><th></th></tr>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= Security::e(trim($u['first_name'] . ' ' . $u['last_name'])) ?></strong></td>
        <td class="muted"><?= Security::e($u['email']) ?></td>
        <td><?= Security::e($u['role_name'] ?? 'ลูกค้า') ?></td>
        <td><span class="badge <?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= Security::e($u['status']) ?></span></td>
        <td class="row" style="justify-content:flex-end">
          <button class="btn btn-sm btn-ghost" onclick='editUser(<?= json_encode(["id" => (int)$u["id"], "email" => $u["email"], "first_name" => $u["first_name"], "last_name" => $u["last_name"], "phone" => $u["phone"], "role_id" => $u["role_id"]], JSON_UNESCAPED_UNICODE) ?>)'>แก้ไข</button>
          <?php if ((int)$u['id'] !== (int)Auth::id()): ?>
            <button class="btn btn-sm btn-ghost" onclick="suspendUser(<?= (int)$u['id'] ?>, '<?= Security::e($u['email']) ?>', '<?= Security::e($u['status']) ?>')">
              <?= $u['status'] === 'active' ? 'ระงับ' : 'ปลดระงับ' ?>
            </button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<script>
const ROLES = <?= json_encode($roles, JSON_UNESCAPED_UNICODE) ?>;
function editUser(u = null) {
  const isNew = !u;
  BelugaPopup.open({
    title: isNew ? 'เพิ่มผู้ใช้' : 'แก้ไขผู้ใช้: ' + (u.email || ''),
    content: `
      <div class="field" data-required="1"><label>อีเมล *</label><input class="input" type="email" name="email" required value="${u?.email || ''}"><div class="field-error">อีเมลไม่ถูกต้อง</div></div>
      <div class="row">
        <div class="field" data-required="1" style="flex:1"><label>ชื่อ *</label><input class="input" name="first_name" required value="${u?.first_name || ''}"></div>
        <div class="field" style="flex:1"><label>นามสกุล</label><input class="input" name="last_name" value="${u?.last_name || ''}"></div>
      </div>
      <div class="field"><label>เบอร์โทร</label><input class="input" name="phone" value="${u?.phone || ''}"></div>
      <div class="field"><label>บทบาท (RBAC)</label>
        <select class="input" name="role_id">
          <option value="">— ลูกค้าทั่วไป —</option>
          ${ROLES.map(r => `<option value="${r.id}" ${u?.role_id == r.id ? 'selected' : ''}>${r.name_th}</option>`).join('')}
        </select></div>
      <div class="field"><label>รหัสผ่าน ${isNew ? '*' : '(เว้นว่าง = ไม่เปลี่ยน)'}</label><input class="input" type="password" name="password" ${isNew ? 'required' : ''}><div class="field-error">อย่างน้อย 8 ตัวอักษร</div></div>`,
    confirmLabel: isNew ? 'สร้างผู้ใช้' : 'บันทึก',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) { BelugaToast.error('ตรวจสอบข้อมูลให้ครบและถูกต้อง'); return; }
      const d = BelugaForm.collect(ov);
      d.id = isNew ? 0 : u.id;
      await BelugaAPI.post('/users/save', d);
      BelugaToast.success(isNew ? 'สร้างผู้ใช้เรียบร้อย' : 'บันทึกเรียบร้อย');
      setTimeout(() => location.reload(), 500);
    },
  });
}
function suspendUser(id, email, status) {
  const suspending = status === 'active';
  BelugaPopup.confirm({
    title: (suspending ? 'ระงับบัญชี ' : 'ปลดระงับบัญชี ') + email,
    danger: suspending,
    message: suspending ? 'ผู้ใช้จะเข้าสู่ระบบไม่ได้ทันที' : 'ผู้ใช้จะกลับมาใช้งานได้ตามปกติ',
    requireReason: suspending,
    confirmLabel: suspending ? 'ระงับบัญชี' : 'ปลดระงับ',
    onConfirm: async (reason) => {
      await BelugaAPI.post('/users/suspend', { id, status: suspending ? 'suspended' : 'active', reason });
      BelugaToast.success('บันทึกสถานะเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
