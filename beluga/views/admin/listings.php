<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('listings.view');
$db = Database::i();
$status = (string)($_GET['status'] ?? 'pending');
$params = [$status];
$listings = $db->all(
  "SELECT l.*, u.email, c.name_th AS category FROM listings l
   JOIN users u ON u.id=l.user_id JOIN categories c ON c.id=l.category_id
   WHERE l.status=? ORDER BY l.created_at ASC LIMIT 100", $params);
$active = '/admin/listings';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>ตรวจประกาศ</h1>
<div class="row mt-4">
  <?php foreach (['pending', 'active', 'rejected', 'expired', 'sold'] as $s): ?>
    <a class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-ghost' ?>" href="?status=<?= $s ?>"><?= $s ?></a>
  <?php endforeach; ?>
</div>
<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>หัวข้อ</th><th>หมวด</th><th>ราคา</th><th>ผู้ลง</th><th></th></tr>
    <?php foreach ($listings as $l): ?>
      <tr>
        <td><strong><?= Security::e($l['title']) ?></strong></td>
        <td><?= Security::e($l['category']) ?></td>
        <td class="price">฿<?= number_format((float)$l['price'], 0) ?></td>
        <td class="muted"><?= Security::e($l['email']) ?></td>
        <td class="row" style="justify-content:flex-end">
          <?php if (RBAC::can('listings.moderate') && $status === 'pending'): ?>
            <button class="btn btn-sm btn-primary" onclick="decide(<?= (int)$l['id'] ?>, 'approve', '<?= Security::e($l['title']) ?>')">อนุมัติ</button>
            <button class="btn btn-sm btn-danger" onclick="decide(<?= (int)$l['id'] ?>, 'reject', '<?= Security::e($l['title']) ?>')">ปฏิเสธ</button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$listings): ?>
      <tr><td colspan="5" class="muted">ไม่มีประกาศในสถานะนี้</td></tr>
    <?php endif; ?>
  </table>
</div>
<script>
function decide(id, decision, title) {
  BelugaPopup.confirm({
    title: (decision === 'approve' ? 'อนุมัติ' : 'ปฏิเสธ') + 'ประกาศ "' + title + '"',
    danger: decision === 'reject',
    requireReason: decision === 'reject',
    confirmLabel: decision === 'approve' ? 'อนุมัติประกาศ' : 'ปฏิเสธประกาศ',
    onConfirm: async (reason) => {
      await BelugaAPI.post('/listings/moderate', { id, decision, reason });
      BelugaToast.success('บันทึกผลตรวจเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
