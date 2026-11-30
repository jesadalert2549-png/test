<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('staff.view');
$db = Database::i();
$staff = $db->all("SELECT u.*, r.name_th AS role_name, r.code AS role_code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_staff=1 ORDER BY u.created_at DESC");
$roles = $db->all("SELECT * FROM roles ORDER BY id");
$perms = $db->all("SELECT * FROM permissions ORDER BY code");
$matrix = $db->all("SELECT rp.role_id, rp.permission_id FROM role_permissions rp");
$permByRole = [];
foreach ($matrix as $m) $permByRole[$m['role_id']][$m['permission_id']] = true;
$invites = $db->all("SELECT i.id, i.role_id, i.expires_at, i.used_count, i.max_uses, r.name_th AS role_name
  FROM staff_invitations i JOIN roles r ON r.id=i.role_id ORDER BY i.created_at DESC LIMIT 20");
$active = '/admin/staff';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>ทีมงาน &amp; RBAC</h1>

<div class="glass panel mt-4">
  <div class="row spread mb-4">
    <strong>รหัสเชิญพนักงานแบบใช้ครั้งเดียว</strong>
    <button class="btn btn-primary btn-sm" onclick="createInvite()">+ สร้างรหัสเชิญ</button>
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

<div class="glass panel mt-4" style="overflow-x:auto">
  <h3 class="mb-4">RBAC Matrix — ตรวจสิทธิ์ฝั่ง Server ทุก Request</h3>
  <table class="table">
    <tr>
      <th style="position:sticky;left:0">สิทธิ์</th>
      <?php foreach ($roles as $r): ?><th><?= Security::e(mb_substr($r['name_th'], 0, 12)) ?></th><?php endforeach; ?>
    </tr>
    <?php foreach ($perms as $p): ?>
      <tr>
        <td style="position:sticky;left:0" class="num"><?= Security::e($p['code']) ?></td>
        <?php foreach ($roles as $r): ?>
          <td><?= isset($permByRole[$r['id']][$p['id']]) ? '<span class="badge success">✓</span>' : '<span class="muted">—</span>' ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="glass panel mt-4">
  <h3 class="mb-4">รายชื่อทีมงาน</h3>
  <table class="table">
    <tr><th>ชื่อ</th><th>อีเมล</th><th>บทบาท</th><th>สถานะ</th></tr>
    <?php foreach ($staff as $s): ?>
      <tr>
        <td><strong><?= Security::e(trim($s['first_name'] . ' ' . $s['last_name'])) ?></strong></td>
        <td class="muted"><?= Security::e($s['email']) ?></td>
        <td><span class="badge info"><?= Security::e($s['role_name']) ?></span></td>
        <td><span class="badge <?= $s['status'] === 'active' ? 'success' : 'danger' ?>"><?= Security::e($s['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<script>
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
