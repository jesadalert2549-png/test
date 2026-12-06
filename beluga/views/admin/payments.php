<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('payments.view');
$db = Database::i();
$status = (string)($_GET['status'] ?? '');
$params = [];
$where = '';
if ($status !== '') { $where = "WHERE p.status=?"; $params = [$status]; }
$payments = $db->all(
  "SELECT p.*, u.email, pk.name_th AS package_name FROM payments p
   JOIN users u ON u.id=p.user_id LEFT JOIN packages pk ON pk.id=p.package_id
   $where ORDER BY FIELD(p.status,'pending','pending_verification','processing','paid','rejected','failed','expired','refunded'), p.created_at DESC LIMIT 100", $params);
$statuses = ['pending', 'pending_verification', 'processing', 'paid', 'rejected', 'failed', 'expired', 'refunded'];
$canApprove = RBAC::can('payments.approve');
$canReject = RBAC::can('payments.reject');
$canRefund = RBAC::can('payments.refund');
$active = '/admin/payments';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Payment Approval Center</h1>
<p class="muted">ทุกการอนุมัติผ่าน Transaction + Idempotency Key — ตรวจยอดและเลขอ้างอิงฝั่ง Server ทุกครั้ง</p>

<div class="row mt-4">
  <a class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-ghost' ?>" href="?">ทั้งหมด</a>
  <?php foreach ($statuses as $s): ?>
    <a class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-ghost' ?>" href="?status=<?= $s ?>"><?= $s ?></a>
  <?php endforeach; ?>
</div>

<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>เลขรายการ</th><th>ผู้ชำระ</th><th>แพ็กเกจ</th><th>ยอด</th><th>อ้างอิง</th><th>หลักฐาน</th><th>สถานะ</th><th></th></tr>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td class="num"><strong><?= Security::e($p['payment_no']) ?></strong></td>
        <td class="muted"><?= Security::e($p['email']) ?></td>
        <td><?= Security::e($p['package_name'] ?? '—') ?></td>
        <td class="price"><strong>฿<?= number_format((float)$p['amount'], 2) ?></strong></td>
        <td class="num"><?= Security::e($p['reference_no'] ?: '—') ?></td>
        <td>
          <?php if (!empty($p['slip_path'])): ?>
            <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/api/payments/proof?payment_id=<?= (int)$p['id'] ?>" target="_blank" rel="noopener noreferrer">ดูสลิป</a>
          <?php else: ?>
            <span class="muted">ไม่มีไฟล์</span>
          <?php endif; ?>
        </td>
        <td><span class="badge <?= in_array($p['status'], ['paid'], true) ? 'success' : (in_array($p['status'], ['rejected', 'failed'], true) ? 'danger' : 'warning') ?>"><?= Security::e($p['status']) ?></span></td>
        <td class="row" style="justify-content:flex-end">
          <?php if ($canApprove && in_array($p['status'], ['pending', 'pending_verification', 'processing'], true)): ?>
            <button class="btn btn-sm btn-primary" onclick='approve(<?= json_encode(["id" => (int)$p["id"], "no" => $p["payment_no"], "amount" => (float)$p["amount"], "email" => $p["email"]], JSON_UNESCAPED_UNICODE) ?>)'>อนุมัติ</button>
          <?php endif; ?>
          <?php if ($canReject && in_array($p['status'], ['pending', 'pending_verification', 'processing'], true)): ?>
            <button class="btn btn-sm btn-danger" onclick="reject(<?= (int)$p['id'] ?>, '<?= Security::e($p['payment_no']) ?>')">ปฏิเสธ</button>
          <?php endif; ?>
          <?php if ($canRefund && $p['status'] === 'paid'): ?>
            <button class="btn btn-sm btn-ghost" onclick="refund(<?= (int)$p['id'] ?>, '<?= Security::e($p['payment_no']) ?>')">คืนเงิน</button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$payments): ?>
      <tr><td colspan="8" class="muted">ไม่มีรายการในสถานะนี้</td></tr>
    <?php endif; ?>
  </table>
</div>

<script>
function approve(p) {
  const idemKey = crypto.randomUUID() + '-' + Date.now();
  BelugaPopup.open({
    title: 'อนุมัติการชำระเงิน ' + p.no,
    content: `
      <p class="muted">ผู้ชำระ: <strong>${p.email}</strong><br>ยอดที่ต้องชำระ: <strong>฿${p.amount.toLocaleString('th-TH', { minimumFractionDigits: 2 })}</strong></p>
      <div class="field" data-required="1">
        <label>เลขอ้างอิงการโอนจากสลิป/ธนาคาร *</label>
        <input class="input num" name="reference_no" required placeholder="เช่น KBANK-TXN-12345678">
        <div class="field-error">กรุณาระบุเลขอ้างอิงที่ตรวจสอบแล้ว</div>
      </div>
      <div class="field" data-required="1">
        <label>ยอดเงินที่ตรวจสอบแล้ว (บาท) *</label>
        <input class="input num" type="number" step="0.01" name="verified_amount" required value="${p.amount}">
        <div class="field-error">ยอดไม่ถูกต้อง</div>
      </div>`,
    confirmLabel: 'ยืนยันการอนุมัติ',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) { BelugaToast.error('กรุณาระบุเลขอ้างอิงและยอดเงิน'); return; }
      const d = BelugaForm.collect(ov);
      await BelugaAPI.post('/payments/approve', {
        payment_id: p.id,
        reference_no: d.reference_no,
        verified_amount: Number(d.verified_amount),
        idempotency_key: idemKey,
      });
      BelugaToast.success('อนุมัติรายการ ' + p.no + ' เรียบร้อย');
      setTimeout(() => location.reload(), 500);
    },
  });
}
function reject(id, no) {
  BelugaPopup.confirm({
    title: 'ปฏิเสธการชำระเงิน ' + no,
    message: 'ระบบจะแจ้งผู้ใช้พร้อมเหตุผลที่ระบุ',
    requireReason: true,
    danger: true, confirmLabel: 'ปฏิเสธรายการ',
    onConfirm: async (reason) => {
      await BelugaAPI.post('/payments/reject', { payment_id: id, reason });
      BelugaToast.success('ปฏิเสธรายการเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
function refund(id, no) {
  BelugaPopup.confirm({
    title: 'คืนเงิน ' + no,
    message: 'แพ็กเกจที่เปิดใช้จากรายการนี้จะถูกยกเลิกทันที',
    requireReason: true, danger: true, confirmLabel: 'ยืนยันคืนเงิน',
    onConfirm: async (reason) => {
      await BelugaAPI.post('/payments/refund', { payment_id: id, reason });
      BelugaToast.success('คืนเงินเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
