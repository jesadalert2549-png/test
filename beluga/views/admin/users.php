<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('users.view');
$db = Database::i();

$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$roleFilter = trim((string)($_GET['role'] ?? ''));

$conds = [];
$params = [];

if ($q !== '') {
  $conds[] = "(u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.phone LIKE ?)";
  $like = "%$q%";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

if ($statusFilter !== '') {
  $conds[] = "u.status = ?";
  $params[] = $statusFilter;
}

if ($roleFilter !== '') {
  if ($roleFilter === 'customer') {
    $conds[] = "u.role_id IS NULL";
  } elseif ($roleFilter === 'staff') {
    $conds[] = "u.is_staff = 1";
  } else {
    $conds[] = "u.role_id = ?";
    $params[] = (int)$roleFilter;
  }
}

$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$users = $db->all("
  SELECT u.*, r.name_th AS role_name, r.code AS role_code
  FROM users u
  LEFT JOIN roles r ON r.id = u.role_id
  $where
  ORDER BY u.created_at DESC
  LIMIT 150
", $params);

$roles = $db->all("SELECT id, code, name_th FROM roles ORDER BY id");

// Statistics counts
$totalUsers = (int)$db->val("SELECT COUNT(*) FROM users");
$activeUsers = (int)$db->val("SELECT COUNT(*) FROM users WHERE status='active'");
$suspendedUsers = (int)$db->val("SELECT COUNT(*) FROM users WHERE status='suspended'");
$staffUsers = (int)$db->val("SELECT COUNT(*) FROM users WHERE is_staff=1");
$customerUsers = (int)$db->val("SELECT COUNT(*) FROM users WHERE role_id IS NULL");

$active = '/admin/users';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>

<div class="row spread" style="margin-bottom:var(--sp-4);">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0 0 var(--sp-1);">ศูนย์บริหารจัดการผู้ใช้งาน</h1>
    <p class="muted" style="margin:0;">จัดการบัญชีสมาชิก สิทธิ์พนักงาน กำหนดบทบาท RBAC และสถานะความปลอดภัย</p>
  </div>
  <div>
    <button class="btn btn-primary" onclick="editUser()">
      <span>+</span> เพิ่มผู้ใช้งานใหม่
    </button>
  </div>
</div>

<!-- Overview Stats Cards -->
<div class="card-grid mb-6" style="grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--sp-3);">
  <div class="card" onclick="filterBy('','')">
    <div class="muted" style="font-size:var(--fs-xs);">ผู้ใช้ทั้งหมดในระบบ</div>
    <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-ink);"><?= number_format($totalUsers) ?></div>
  </div>
  <div class="card" onclick="filterBy('status','active')">
    <div class="muted" style="font-size:var(--fs-xs);display:flex;align-items:center;gap:4px;">
      <span style="color:#15803d;">●</span> ใช้งานปกติ (Active)
    </div>
    <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:#15803d;"><?= number_format($activeUsers) ?></div>
  </div>
  <div class="card" onclick="filterBy('status','suspended')">
    <div class="muted" style="font-size:var(--fs-xs);display:flex;align-items:center;gap:4px;">
      <span style="color:#b91c1c;">●</span> ระงับการใช้งาน (Suspended)
    </div>
    <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:#b91c1c;"><?= number_format($suspendedUsers) ?></div>
  </div>
  <div class="card" onclick="filterBy('role','staff')">
    <div class="muted" style="font-size:var(--fs-xs);display:flex;align-items:center;gap:4px;">
      <span style="color:var(--c-primary);">✦</span> ทีมงาน &amp; แอดมิน (Staff)
    </div>
    <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-primary);"><?= number_format($staffUsers) ?></div>
  </div>
  <div class="card" onclick="filterBy('role','customer')">
    <div class="muted" style="font-size:var(--fs-xs);display:flex;align-items:center;gap:4px;">
      <span>👤</span> ลูกค้าทั่วไป (Customer)
    </div>
    <div class="price" style="font-size:var(--fs-2xl);font-weight:800;color:var(--c-ink-2);"><?= number_format($customerUsers) ?></div>
  </div>
</div>

<!-- Filters Bar -->
<div class="glass panel mb-4" style="padding:var(--sp-4);">
  <form method="get" class="row" style="gap:var(--sp-3);flex-wrap:wrap;align-items:center;">
    <div style="flex:1;min-width:260px;">
      <input class="input" name="q" value="<?= Security::e($q) ?>" placeholder="🔍 ค้นหาชื่อ นามสกุล อีเมล หรือเบอร์โทร...">
    </div>
    <div style="min-width:160px;">
      <select class="input" name="status">
        <option value="">— ทุกสถานะ —</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>ใช้งานปกติ (Active)</option>
        <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>ถูกระงับ (Suspended)</option>
      </select>
    </div>
    <div style="min-width:180px;">
      <select class="input" name="role">
        <option value="">— ทุกบทบาท —</option>
        <option value="customer" <?= $roleFilter === 'customer' ? 'selected' : '' ?>>ลูกค้าทั่วไป (Customer)</option>
        <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : '' ?>>ทีมงานทั้งหมด (All Staff)</option>
        <optgroup label="บทบาทเฉพาะ">
          <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>" <?= $roleFilter == $r['id'] ? 'selected' : '' ?>><?= Security::e($r['name_th']) ?></option>
          <?php endforeach; ?>
        </optgroup>
      </select>
    </div>
    <div class="row" style="gap:var(--sp-2);">
      <button type="submit" class="btn btn-primary">ค้นหา</button>
      <?php if ($q !== '' || $statusFilter !== '' || $roleFilter !== ''): ?>
        <a href="<?= BASE_URL ?>/admin/users" class="btn btn-ghost">ล้างตัวกรอง</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Users Table -->
<div class="glass panel" style="overflow-x:auto;padding:0;">
  <table class="table" style="margin:0;">
    <thead>
      <tr style="border-bottom:1px solid var(--c-line);">
        <th>ข้อมูลผู้ใช้</th>
        <th>อีเมล / บัญชี</th>
        <th>เบอร์ติดต่อ</th>
        <th>บทบาท (RBAC)</th>
        <th>สถานะ</th>
        <th>ลงทะเบียนเมื่อ</th>
        <th style="text-align:right;">การดำเนินการ</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($users)): ?>
        <tr>
          <td colspan="7" style="text-align:center;padding:var(--sp-8);" class="muted">
            <div style="font-size:2rem;margin-bottom:var(--sp-2);">🔍</div>
            <div>ไม่พบข้อมูลผู้ใช้ที่ตรงกับเงื่อนไข</div>
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($users as $u): ?>
          <?php
            $isSelf = (int)$u['id'] === (int)Auth::id();
            $isFounder = ($u['role_id'] == 1 || $u['email'] === 'founder@beluga.com');
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:50%;background:<?= $u['is_staff'] ? 'linear-gradient(135deg,var(--c-primary),#8b5cf6)' : 'rgba(15,23,42,0.08)' ?>;color:<?= $u['is_staff'] ? '#fff' : 'var(--c-ink)' ?>;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">
                  <?= strtoupper(mb_substr($u['first_name'] ?: ($u['email'] ?: 'U'), 0, 1, 'UTF-8')) ?>
                </div>
                <div>
                  <strong><?= Security::e(trim($u['first_name'] . ' ' . $u['last_name']) ?: '—') ?></strong>
                  <?php if ($isSelf): ?>
                    <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:10px;padding:2px 6px;margin-left:4px;">คุณ (บัญชีปัจจุบัน)</span>
                  <?php endif; ?>
                  <div class="muted" style="font-size:var(--fs-xs);">ID: #<?= (int)$u['id'] ?></div>
                </div>
              </div>
            </td>
            <td>
              <code style="background:transparent;padding:0;font-size:var(--fs-sm);color:var(--c-ink);"><?= Security::e($u['email']) ?></code>
            </td>
            <td class="muted" style="font-size:var(--fs-sm);">
              <?= $u['phone'] ? Security::e($u['phone']) : '<span class="muted">—</span>' ?>
            </td>
            <td>
              <?php if (!empty($u['role_name'])): ?>
                <span class="badge info" style="font-weight:600;">
                  <?= $isFounder ? '👑 ' : '🛡️ ' ?><?= Security::e($u['role_name']) ?>
                </span>
              <?php else: ?>
                <span class="badge" style="background:rgba(15,23,42,0.04);color:var(--c-ink-2);">ลูกค้าทั่วไป</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($u['status'] === 'active'): ?>
                <span class="badge success">● ใช้งานปกติ</span>
              <?php elseif ($u['status'] === 'suspended'): ?>
                <span class="badge danger">✕ ระงับใช้งาน</span>
              <?php else: ?>
                <span class="badge"><?= Security::e($u['status']) ?></span>
              <?php endif; ?>
            </td>
            <td class="muted" style="font-size:var(--fs-xs);">
              <?= Security::e(substr((string)$u['created_at'], 0, 16)) ?>
            </td>
            <td>
              <div class="row" style="justify-content:flex-end;gap:6px;">
                <button class="btn btn-sm btn-ghost" onclick='editUser(<?= json_encode([
                  "id" => (int)$u["id"],
                  "email" => $u["email"],
                  "first_name" => $u["first_name"],
                  "last_name" => $u["last_name"],
                  "phone" => $u["phone"],
                  "role_id" => $u["role_id"],
                  "is_staff" => (int)$u["is_staff"],
                ], JSON_UNESCAPED_UNICODE) ?>)'>
                  แก้ไข
                </button>

                <?php if (!$isSelf): ?>
                  <button class="btn btn-sm btn-ghost <?= $u['status'] === 'active' ? 'btn-danger-soft' : '' ?>"
                          onclick="suspendUser(<?= (int)$u['id'] ?>, '<?= Security::e($u['email']) ?>', '<?= Security::e($u['status']) ?>')">
                    <?= $u['status'] === 'active' ? 'ระงับ' : 'ปลดระงับ' ?>
                  </button>

                  <?php if (!$isFounder): ?>
                    <button class="btn btn-sm btn-ghost" style="color:var(--c-danger);"
                            onclick="deleteUser(<?= (int)$u['id'] ?>, '<?= Security::e($u['email']) ?>')">
                      ลบ
                    </button>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
const ROLES = <?= json_encode($roles, JSON_UNESCAPED_UNICODE) ?>;
const CURRENT_USER_ID = <?= (int)Auth::id() ?>;

function filterBy(key, val) {
  const url = new URL(window.location.href);
  if (key) {
    url.searchParams.set(key, val);
  } else {
    url.searchParams.delete('status');
    url.searchParams.delete('role');
    url.searchParams.delete('q');
  }
  window.location.href = url.toString();
}

function editUser(u = null) {
  const isNew = !u;
  const isSelf = u && (u.id === CURRENT_USER_ID);

  BelugaPopup.open({
    title: isNew ? 'เพิ่มผู้ใช้งานใหม่' : ('แก้ไขข้อมูลผู้ใช้: ' + (u.email || '')),
    content: `
      <div class="field" data-required="1">
        <label>อีเมล (Email) *</label>
        <input class="input" type="email" name="email" required value="${u?.email || ''}" placeholder="example@domain.com">
        <div class="field-error">กรุณากรอกอีเมลที่ถูกต้อง</div>
      </div>
      <div class="row" style="gap:var(--sp-3);">
        <div class="field" data-required="1" style="flex:1">
          <label>ชื่อ (First Name) *</label>
          <input class="input" name="first_name" required value="${u?.first_name || ''}" placeholder="ชื่อจริง">
          <div class="field-error">กรุณาระบุชื่อ</div>
        </div>
        <div class="field" style="flex:1">
          <label>นามสกุล (Last Name)</label>
          <input class="input" name="last_name" value="${u?.last_name || ''}" placeholder="นามสกุล">
        </div>
      </div>
      <div class="field">
        <label>เบอร์โทรศัพท์ (Phone)</label>
        <input class="input" type="tel" name="phone" value="${u?.phone || ''}" placeholder="08xxxxxxxx">
      </div>
      <div class="field">
        <label>บทบาทในระบบ (Role / RBAC)</label>
        <select class="input" name="role_id" ${isSelf ? 'disabled' : ''}>
          <option value="">— ลูกค้าทั่วไป (Customer) —</option>
          ${ROLES.map(r => `<option value="${r.id}" ${u?.role_id == r.id ? 'selected' : ''}>${r.name_th}</option>`).join('')}
        </select>
        ${isSelf ? '<div class="muted" style="font-size:11px;margin-top:4px;">* ระบบไม่อนุญาตให้แก้ไขบทบาทของตนเองเพื่อความปลอดภัย</div>' : ''}
      </div>
      <div class="field">
        <label>รหัสผ่าน ${isNew ? '*' : '(เว้นว่างไว้หากไม่ต้องการเปลี่ยน)'}</label>
        <input class="input" type="password" name="password" ${isNew ? 'required' : ''} placeholder="${isNew ? 'ความยาวอย่างน้อย 8 ตัวอักษร' : 'ตั้งรหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)'}">
        <div class="field-error">รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร</div>
      </div>`,
    confirmLabel: isNew ? 'สร้างผู้ใช้' : 'บันทึกการเปลี่ยนแปลง',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) {
        BelugaToast.error('กรุณาตรวจสอบข้อมูลให้ครบถ้วนและถูกต้อง');
        return;
      }
      const d = BelugaForm.collect(ov);
      d.id = isNew ? 0 : u.id;
      if (isSelf) {
        d.role_id = u.role_id; // prevent self-elevation rejection
      }
      try {
        await BelugaAPI.post('/users/save', d);
        BelugaToast.success(isNew ? 'สร้างบัญชีผู้ใช้ใหม่เรียบร้อย' : 'บันทึกข้อมูลเรียบร้อยแล้ว');
        setTimeout(() => location.reload(), 500);
      } catch (err) {
        BelugaToast.error(err.message || 'บันทึกไม่สำเร็จ');
      }
    },
  });
}

function suspendUser(id, email, status) {
  const suspending = (status === 'active');
  BelugaPopup.confirm({
    title: (suspending ? 'ระงับบัญชีผู้ใช้: ' : 'ปลดระงับบัญชีผู้ใช้: ') + email,
    danger: suspending,
    message: suspending
      ? 'เมื่อระงับแล้ว บัญชีนี้จะไม่สามารถเข้าสู่ระบบและไม่สามารถทำธุรกรรมในระบบได้'
      : 'ผู้ใช้จะสามารถเข้าสู่ระบบและใช้งานระบบได้ตามปกติทันที',
    requireReason: suspending,
    reasonLabel: 'เหตุผลในการระงับ (บังคับระบุอย่างน้อย 5 ตัวอักษร)',
    confirmLabel: suspending ? 'ยืนยันระงับบัญชี' : 'ปลดระงับบัญชี',
    onConfirm: async (reason) => {
      try {
        await BelugaAPI.post('/users/suspend', {
          id,
          status: suspending ? 'suspended' : 'active',
          reason: reason || 'Admin action'
        });
        BelugaToast.success(suspending ? 'ระงับบัญชีเรียบร้อยแล้ว' : 'ปลดระงับบัญชีเรียบร้อยแล้ว');
        setTimeout(() => location.reload(), 500);
      } catch (err) {
        BelugaToast.error(err.message || 'ไม่สามารถเปลี่ยนสถานะได้');
      }
    },
  });
}

function deleteUser(id, email) {
  BelugaPopup.confirm({
    title: 'ยืนยันการลบบัญชีผู้ใช้: ' + email + '?',
    danger: true,
    message: 'การลบนี้จะไม่สามารถกู้คืนได้ และเซสชันการเข้าสู่ระบบทั้งหมดของผู้ใช้จะถูกยกเลิกทันที',
    confirmLabel: 'ลบผู้ใช้ถาวร',
    onConfirm: async () => {
      try {
        await BelugaAPI.post('/users/delete', { id });
        BelugaToast.success('ลบบัญชีผู้ใช้เรียบร้อยแล้ว');
        setTimeout(() => location.reload(), 500);
      } catch (err) {
        BelugaToast.error(err.message || 'ลบผู้ใช้ไม่สำเร็จ');
      }
    },
  });
}
</script>

<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
