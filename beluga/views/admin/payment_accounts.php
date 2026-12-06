<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('payments.configure');

$db = Database::i();
$accounts = $db->all("SELECT * FROM payment_accounts ORDER BY is_primary DESC, sort_order ASC, id ASC");
$active = '/admin/payment-accounts';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1>บัญชีรับเงิน & QR PromptPay</h1>
    <p class="muted">ตั้งค่าบัญชีหลัก ธนาคาร PromptPay และ QR ที่ลูกค้าเห็นหน้าชำระเงิน</p>
  </div>
  <button class="btn btn-primary" onclick="openAccount()">+ เพิ่มบัญชีรับเงิน</button>
</div>

<div class="glass panel mb-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>ชื่อรายการ</th><th>ธนาคาร</th><th>เลขบัญชี</th><th>PromptPay</th><th>QR</th><th>สถานะ</th><th></th></tr>
    <?php foreach ($accounts as $a): ?>
      <tr>
        <td>
          <strong><?= Security::e($a['label'] ?: 'บัญชีรับเงิน') ?></strong>
          <?= $a['is_primary'] ? '<span class="badge success" style="margin-left:6px">บัญชีหลัก</span>' : '' ?>
        </td>
        <td><?= Security::e($a['bank_name'] ?: '—') ?></td>
        <td class="num"><?= Security::e($a['account_number'] ?: '—') ?></td>
        <td class="num"><?= Security::e($a['promptpay'] ?: '—') ?></td>
        <td><?= $a['qr_image_path'] ? '<span class="badge success">มี QR</span>' : '<span class="badge">ไม่มี QR</span>' ?></td>
        <td><span class="badge <?= $a['is_active'] ? 'success' : 'danger' ?>"><?= $a['is_active'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span></td>
        <td class="row" style="justify-content:flex-end">
          <button class="btn btn-sm btn-ghost" onclick='openAccount(<?= json_encode($a, JSON_UNESCAPED_UNICODE) ?>)'>แก้ไข</button>
          <?php if (!$a['is_primary']): ?>
            <button class="btn btn-sm btn-primary" onclick="accountAction(<?= (int)$a['id'] ?>,'primary')">ตั้งเป็นหลัก</button>
          <?php endif; ?>
          <button class="btn btn-sm btn-ghost" onclick="accountAction(<?= (int)$a['id'] ?>,'toggle')"><?= $a['is_active'] ? 'ปิด' : 'เปิด' ?></button>
          <button class="btn btn-sm btn-danger" onclick="accountAction(<?= (int)$a['id'] ?>,'delete')">ลบ</button>
        </td>
      </tr>
    <?php endforeach; if (!$accounts): ?>
      <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">ยังไม่มีบัญชีรับเงิน กรุณาเพิ่มบัญชีหลักก่อน</td></tr>
    <?php endif; ?>
  </table>
</div>

<script>
function openAccount(account = null) {
  const p = account || {};
  BelugaPopup.open({
    title: p.id ? 'แก้ไขบัญชีรับเงิน' : 'เพิ่มบัญชีรับเงิน',
    size: 'popup-lg',
    content: `
      <div class="row" style="gap:10px">
        <div class="field" style="flex:1"><label>ชื่อรายการ *</label><input class="input" name="label" value="${String(p.label || '').replace(/"/g,'&quot;')}" placeholder="บัญชีหลัก"></div>
        <div class="field" style="flex:1"><label>ธนาคาร *</label><input class="input" name="bank_name" value="${String(p.bank_name || '').replace(/"/g,'&quot;')}" placeholder="กสิกรไทย"></div>
      </div>
      <div class="row" style="gap:10px">
        <div class="field" style="flex:1"><label>ชื่อบัญชี *</label><input class="input" name="account_name" value="${String(p.account_name || '').replace(/"/g,'&quot;')}" placeholder="บริษัท ... จำกัด"></div>
        <div class="field" style="flex:1"><label>เลขบัญชี *</label><input class="input num" name="account_number" value="${String(p.account_number || '').replace(/"/g,'&quot;')}" placeholder="098-2-34567-8"></div>
      </div>
      <div class="row" style="gap:10px">
        <div class="field" style="flex:1"><label>หมายเลข PromptPay</label><input class="input num" name="promptpay" value="${String(p.promptpay || '').replace(/"/g,'&quot;')}" placeholder="0812345678"></div>
        <div class="field" style="flex:1"><label>ลำดับแสดงผล</label><input class="input num" type="number" name="sort_order" value="${p.sort_order || 0}" min="0"></div>
      </div>
      <div class="field"><label>รูป QR (อัปโหลดจาก Media Manager หรือวาง path)</label><input class="input" name="qr_image_path" value="${String(p.qr_image_path || '').replace(/"/g,'&quot;')}" placeholder="uploads/images/2026/01/qr.webp"></div>
      <input type="file" id="accountQrFile" accept="image/jpeg,image/png,image/webp" hidden>
      <button type="button" class="btn btn-sm btn-ghost mb-3" onclick="document.getElementById('accountQrFile').click()">อัปโหลด QR ใหม่</button>
      <label class="row muted" style="font-size:var(--fs-sm);gap:8px"><input type="checkbox" name="is_primary" ${p.is_primary ? 'checked' : ''}> ตั้งเป็นบัญชีหลัก</label>
      <label class="row muted" style="font-size:var(--fs-sm);gap:8px;margin-top:8px"><input type="checkbox" name="is_active" ${p.is_active === undefined || p.is_active ? 'checked' : ''}> เปิดใช้งาน</label>
    `,
    confirmLabel: p.id ? 'บันทึกบัญชี' : 'สร้างบัญชี',
    onConfirm: async (ov) => {
      const get = name => ov.querySelector('[name=' + name + ']');
      const d = {
        id: p.id || 0,
        label: get('label').value.trim(),
        bank_name: get('bank_name').value.trim(),
        account_name: get('account_name').value.trim(),
        account_number: get('account_number').value.trim(),
        promptpay: get('promptpay').value.trim(),
        qr_image_path: get('qr_image_path').value.trim(),
        sort_order: Number(get('sort_order').value || 0),
        is_primary: get('is_primary').checked,
        is_active: get('is_active').checked,
      };
      if (!d.bank_name && !d.account_name && !d.account_number && !d.promptpay) {
        BelugaToast.error('กรุณากรอกข้อมูลบัญชีอย่างน้อยหนึ่งช่อง');
        return;
      }
      await BelugaAPI.post('/payments/accounts/save', d);
      BelugaToast.success('บันทึกบัญชีรับเงินเรียบร้อย');
      setTimeout(() => location.reload(), 500);
    },
  });
  setTimeout(() => {
    const input = document.getElementById('accountQrFile');
    if (!input) return;
    input.onchange = async () => {
      if (!input.files.length) return;
      const fd = new FormData();
      fd.append('asset_key', 'payment_qr_' + (p.id || 'new'));
      fd.append('alt_text', 'Payment QR');
      fd.append('file', input.files[0]);
      try {
        const res = await fetch(BELUGA_BASE + '/api/media/admin-upload', {
          method: 'POST',
          headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest'},
          body: fd,
        });
        const data = await res.json();
        if (!res.ok || data.ok === false) throw new Error(data.error || 'อัปโหลด QR ไม่สำเร็จ');
        const pathInput = document.querySelector('#authModalDialog [name=qr_image_path]') || document.querySelector('.popup [name=qr_image_path]');
        if (pathInput) pathInput.value = data.url;
        BelugaToast.success('อัปโหลด QR เรียบร้อย');
      } catch (err) { BelugaToast.error(err.message); }
    };
  }, 50);
}

async function accountAction(id, action) {
  if (action === 'delete') {
    BelugaPopup.confirm({
      title: 'ลบบัญชีรับเงิน?',
      message: 'ข้อมูลบัญชีนี้จะถูกลบออกจากระบบทันที',
      danger: true,
      onConfirm: async () => {
        await BelugaAPI.post('/payments/accounts/action', { id, action });
        BelugaToast.success('ดำเนินการเรียบร้อย');
        setTimeout(() => location.reload(), 500);
      },
    });
    return;
  }
  await BelugaAPI.post('/payments/accounts/action', { id, action });
  BelugaToast.success(action === 'primary' ? 'ตั้งบัญชีหลักเรียบร้อย' : 'อัปเดตสถานะเรียบร้อย');
  setTimeout(() => location.reload(), 500);
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
