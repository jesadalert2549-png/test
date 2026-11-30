<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('audit.view');
$db = Database::i();
$action = (string)($_GET['action'] ?? '');
$params = [];
$where = '';
if ($action !== '') { $where = "WHERE a.action LIKE ?"; $params = [$action . '%']; }
$logs = $db->all("SELECT a.*, u.email FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id $where ORDER BY a.id DESC LIMIT 100", $params);
$actions = $db->all("SELECT DISTINCT SUBSTRING_INDEX(action,'.',1) AS prefix FROM audit_logs ORDER BY prefix");
$chain = Beluga\Core\Audit::verifyChain();
$active = '/admin/audit';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Immutable Audit Logs</h1>
<div class="row mt-2">
  <span class="badge <?= $chain['ok'] ? 'success' : 'danger' ?>">
    <?= $chain['ok'] ? '✓ ลำดับแฮชครบถ้วน (' . (int)$chain['entries'] . ' รายการ)' : '⚠ พบความผิดปกติที่ id #' . (int)$chain['broken_at'] ?>
  </span>
  <span class="muted" style="font-size:var(--fs-sm)">แฮชต่อเนื่อง (tamper-evident) — แก้ไขหรือลบไม่ได้ผ่านแอปพลิเคชัน</span>
</div>

<div class="row mt-4">
  <a class="btn btn-sm <?= $action === '' ? 'btn-primary' : 'btn-ghost' ?>" href="?">ทั้งหมด</a>
  <?php foreach ($actions as $a): ?>
    <a class="btn btn-sm <?= $action === $a['prefix'] ? 'btn-primary' : 'btn-ghost' ?>" href="?action=<?= Security::e($a['prefix']) ?>"><?= Security::e($a['prefix']) ?></a>
  <?php endforeach; ?>
</div>

<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>เวลา</th><th>ผู้กระทำ</th><th>การกระทำ</th><th>เป้าหมาย</th><th>รายละเอียด</th><th>แฮช</th></tr>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td class="muted"><?= Security::e(substr((string)$l['created_at'], 0, 19)) ?></td>
        <td class="muted"><?= Security::e($l['email'] ?: $l['actor_role']) ?></td>
        <td><span class="badge info"><?= Security::e($l['action']) ?></span></td>
        <td class="num"><?= Security::e($l['entity_type']) ?>#<?= (int)$l['entity_id'] ?></td>
        <td class="muted" style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= Security::e($l['details_json']) ?>"><?= Security::e($l['details_json']) ?></td>
        <td class="num muted" title="<?= Security::e($l['this_hash']) ?>"><?= Security::e(substr((string)$l['this_hash'], 0, 10)) ?>…</td>
      </tr>
    <?php endforeach; if (!$logs): ?>
      <tr><td colspan="6" class="muted">ยังไม่มีบันทึก</td></tr>
    <?php endif; ?>
  </table>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
