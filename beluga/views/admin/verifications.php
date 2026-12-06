<?php
use Beluga\Core\{Security, RBAC};
RBAC::guard('verifications.review');
$title = 'ตรวจสอบยืนยันตัวตนผู้ใช้ & บัญชีธนาคาร';
$active = '/admin/verifications';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);margin:0;font-weight:800;">ตรวจสอบข้อมูลความน่าเชื่อถือ & สมุดบัญชี</h1>
    <p class="muted" style="margin:4px 0 0;">ตรวจสอบชื่อจริง ที่อยู่ เบอร์โทร และหน้าสมุดบัญชีธนาคาร เพื่ออนุมัติตราสัญลักษณ์ Verified Badge</p>
  </div>
  <select id="verificationStatus" class="input" style="width:auto;font-weight:700;" onchange="loadVerifications()">
    <option value="pending">⏳ รอตรวจสอบ (Pending)</option>
    <option value="approved">✅ อนุมัติแล้ว (Verified)</option>
    <option value="rejected">❌ ปฏิเสธ (Rejected)</option>
  </select>
</div>

<section class="glass panel squircle" style="padding:var(--sp-4);overflow-x:auto">
  <table class="table" id="verificationTable" style="width:100%;">
    <thead>
      <tr>
        <th style="min-width:140px;">ผู้ใช้ในระบบ</th>
        <th style="min-width:90px;">บทบาท</th>
        <th style="min-width:180px;">ข้อมูลจริง &amp; ติดต่อ</th>
        <th style="min-width:200px;">บัญชีธนาคารที่ผูก</th>
        <th style="min-width:130px;">หน้าสมุดบัญชี</th>
        <th style="min-width:140px;">วันที่ส่ง</th>
        <th style="min-width:150px;text-align:right;">การจัดการ</th>
      </tr>
    </thead>
    <tbody>
      <tr><td colspan="7" class="muted" style="text-align:center;padding:24px;">กำลังโหลดข้อมูล...</td></tr>
    </tbody>
  </table>
</section>

<script>
async function loadVerifications() {
  const body = document.querySelector('#verificationTable tbody');
  body.innerHTML = '<tr><td colspan="7" class="muted" style="text-align:center;padding:24px;">กำลังโหลดข้อมูล...</td></tr>';
  
  try {
    const statusVal = document.getElementById('verificationStatus').value;
    const result = await BelugaAPI.get('/verifications?status=' + encodeURIComponent(statusVal));
    
    if (!result.verifications || !result.verifications.length) {
      body.innerHTML = '<tr><td colspan="7" class="muted" style="text-align:center;padding:32px;">ไม่มีรายการในสถานะนี้</td></tr>';
      return;
    }

    body.innerHTML = '';
    result.verifications.forEach(item => {
      const row = document.createElement('tr');
      
      const realName = (item.real_first_name || item.real_last_name) 
        ? `${item.real_first_name} ${item.real_last_name}` 
        : `${item.first_name} ${item.last_name}`;
      
      const roleBadge = item.role_type === 'buyer' 
        ? '<span class="badge info" style="font-size:10px;">🛒 ผู้ซื้อ</span>' 
        : '<span class="badge warning" style="font-size:10px;">🏪 ผู้ขาย</span>';

      const fileUrl = `${BELUGA_BASE}/api/verifications/file?id=${item.id}&kind=bank_book`;

      row.innerHTML = `
        <td>
          <strong>${escapeHtml(item.first_name)} ${escapeHtml(item.last_name || '')}</strong>
          <div class="muted" style="font-size:11px;">${escapeHtml(item.email)}</div>
          <div class="muted" style="font-size:10px;">User #${item.user_id}</div>
        </td>
        <td>${roleBadge}</td>
        <td>
          <div style="font-weight:700;color:var(--c-ink);">${escapeHtml(realName)}</div>
          <div style="font-size:12px;color:var(--c-primary);font-weight:600;">📞 ${escapeHtml(item.contact_phone || '—')}</div>
          <div class="muted" style="font-size:11px;max-width:240px;line-height:1.3;margin-top:2px;" title="${escapeHtml(item.contact_address || '')}">
            📍 ${escapeHtml(item.contact_address ? (item.contact_address.length > 50 ? item.contact_address.slice(0, 50) + '...' : item.contact_address) : '—')}
          </div>
        </td>
        <td>
          <div style="font-weight:700;">🏦 ${escapeHtml(item.bank_name || '—')}</div>
          <div style="font-family:monospace;font-size:13px;font-weight:700;color:var(--c-ink);letter-spacing:0.5px;">${escapeHtml(item.bank_account_no || item.bank_account_masked || '—')}</div>
          <div class="muted" style="font-size:11px;">ชื่อ: ${escapeHtml(item.bank_account_name || realName)}</div>
        </td>
        <td>
          <a href="${fileUrl}" target="_blank" rel="noopener" class="btn btn-xs btn-ghost" style="border:1px solid var(--c-line);gap:4px;display:inline-flex;align-items:center;">
            📄 ดูหน้าสมุดบัญชี
          </a>
        </td>
        <td class="muted" style="font-size:11px;">
          ${escapeHtml(item.created_at ? item.created_at.slice(0, 16) : '—')}
        </td>
        <td style="text-align:right;">
          ${item.status === 'pending' ? `
            <div class="row" style="gap:6px;justify-content:flex-end;">
              <button type="button" class="btn btn-xs btn-primary" onclick="reviewVerification(${item.id}, 'approved')">✓ อนุมัติ</button>
              <button type="button" class="btn btn-xs btn-danger" onclick="reviewVerification(${item.id}, 'rejected')">✕ ปฏิเสธ</button>
            </div>
          ` : `
            <span class="badge ${item.status === 'approved' ? 'success' : 'danger'}">
              ${item.status === 'approved' ? '✓ อนุมัติแล้ว' : '✕ ปฏิเสธแล้ว'}
            </span>
            ${item.review_reason ? `<div class="muted" style="font-size:10px;margin-top:4px;">เหตุผล: ${escapeHtml(item.review_reason)}</div>` : ''}
          `}
        </td>
      `;

      body.appendChild(row);
    });
  } catch (error) {
    body.innerHTML = `<tr><td colspan="7" style="color:var(--c-danger);text-align:center;padding:24px;">${error.message || 'โหลดคำขอไม่สำเร็จ'}</td></tr>`;
  }
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function reviewVerification(id, decision) {
  BelugaPopup.confirm({
    title: decision === 'approved' ? 'ยืนยันอนุมัติและมอบตรา Verified?' : 'ปฏิเสธคำขอยืนยันตัวตน?',
    message: decision === 'approved' 
      ? 'เมื่ออนุมัติ ผู้ใช้จะได้รับตราสัญลักษณ์ "✓ ผู้ขายยืนยันตัวตนแล้ว" โชว์ที่หน้าร้านและประกาศทันที'
      : 'กรุณาระบุเหตุผลการปฏิเสธเพื่อให้ผู้ใช้แก้ไขข้อมูลและส่งใหม่ได้',
    requireReason: decision === 'rejected',
    reasonLabel: 'เหตุผลการปฏิเสธ (เช่น รูปสมุดบัญชีไม่ชัดเจน หรือชื่อบัญชีไม่ตรง)',
    confirmLabel: decision === 'approved' ? 'ยืนยันอนุมัติ' : 'ยืนยันปฏิเสธ',
    danger: decision === 'rejected',
    onConfirm: async (overlay, btn) => {
      const reasonInput = overlay.querySelector('[name=reason]');
      const reason = reasonInput ? reasonInput.value.trim() : '';
      try {
        await BelugaAPI.post('/verifications/review', {id, decision, reason});
        BelugaToast.success(decision === 'approved' ? 'อนุมัติเรียบร้อย ผู้ใช้ได้รับสถานะ Verified แล้ว' : 'ปฏิเสธคำขอแล้ว');
        loadVerifications();
      } catch (error) { 
        BelugaToast.error(error.message || 'บันทึกผลตรวจไม่สำเร็จ'); 
      }
    }
  });
}

loadVerifications();
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
