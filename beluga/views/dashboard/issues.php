<?php
use Beluga\Core\{Auth, Database, Security, RBAC};

RBAC::guardUser();
$userId = Auth::id();
$db = Database::i();

$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
$title = 'ศูนย์รับแจ้งปัญหา & ข้อพิพาท — Beluga.com';

// Pre-fetch recent payments & orders for easy selection in report form
$recentPayments = $db->all(
  "SELECT id, payment_no, amount, method, status, created_at
   FROM payments
   WHERE user_id = ?
   ORDER BY created_at DESC LIMIT 10",
  [$userId]
);

$recentOrders = $db->all(
  "SELECT o.id, o.order_no, o.total_amount, o.fulfillment_status, l.title AS listing_title, o.created_at
   FROM orders o
   LEFT JOIN listings l ON l.id = o.listing_id
   WHERE o.buyer_id = ? OR o.seller_id = ?
   ORDER BY o.created_at DESC LIMIT 10",
  [$userId, $userId]
);

include BELUGA_ROOT . '/views/layouts/head.php';
?>

<style>
.user-ticket-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 18px;
  padding: 16px 20px;
  margin-bottom: 14px;
  transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s, box-shadow 0.2s;
  cursor: pointer;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
}
.user-ticket-card:hover {
  transform: translateY(-2px);
  border-color: rgba(255, 255, 255, 0.22);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}
.user-ticket-card:active {
  transform: scale(0.99);
}
.chat-msg-user {
  background: rgba(0, 113, 227, 0.25);
  border: 1px solid rgba(0, 113, 227, 0.4);
  color: #fff;
  border-radius: 12px;
  padding: 12px 16px;
  margin-left: auto;
  max-width: 85%;
  font-size: 14px;
}
.chat-msg-admin {
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 12px;
  padding: 12px 16px;
  margin-right: auto;
  max-width: 85%;
  font-size: 14px;
}

/* Custom Wide Modal with Soft Glass styling */
.popup-overlay:has(.modal-ticket-detail) {
  background: rgba(15, 23, 42, 0.45) !important;
  -webkit-backdrop-filter: blur(14px) !important;
  backdrop-filter: blur(14px) !important;
}
.popup.modal-ticket-detail {
  max-width: min(880px, 94vw) !important;
  width: 94% !important;
  max-height: min(88vh, 580px) !important;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.86) 100%) !important;
  -webkit-backdrop-filter: blur(30px) saturate(190%) !important;
  backdrop-filter: blur(30px) saturate(190%) !important;
  color: #0f172a !important;
  border: 1px solid rgba(255, 255, 255, 0.95) !important;
  border-radius: 26px !important;
  box-shadow: 
    0 24px 60px -12px rgba(15, 23, 42, 0.2),
    0 0 0 1px rgba(255, 255, 255, 0.9) inset,
    0 8px 24px -4px rgba(0, 113, 227, 0.08) !important;
  padding: 16px 22px 16px !important;
  display: flex !important;
  flex-direction: column !important;
  position: relative !important;
  overflow: hidden !important;
}
.popup.modal-ticket-detail .popup-drag-handle {
  width: 36px !important;
  height: 4px !important;
  background: rgba(148, 163, 184, 0.45) !important;
  border-radius: 9999px !important;
  margin: -6px auto 8px auto !important;
}
.popup.modal-ticket-detail .popup-head {
  display: flex !important;
  align-items: center !important;
  justify-content: flex-end !important;
  margin-bottom: 0 !important;
  padding-bottom: 0 !important;
  min-height: 0 !important;
}
.popup.modal-ticket-detail .popup-title {
  display: none !important;
}
.popup.modal-ticket-detail .popup-close-btn {
  position: absolute !important;
  top: 14px !important;
  right: 16px !important;
  font-size: 16px !important;
  color: #64748b !important;
  background: rgba(241, 245, 249, 0.85) !important;
  -webkit-backdrop-filter: blur(10px) !important;
  backdrop-filter: blur(10px) !important;
  border: 1px solid rgba(226, 232, 240, 0.85) !important;
  border-radius: 9999px !important;
  width: 30px !important;
  height: 30px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  cursor: pointer !important;
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05) !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
  z-index: 20 !important;
}
.popup.modal-ticket-detail .popup-close-btn:hover {
  background: rgba(255, 255, 255, 0.98) !important;
  color: #0f172a !important;
  transform: scale(1.08) !important;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1) !important;
}
.popup.modal-ticket-detail .popup-close-btn:active {
  transform: scale(0.92) !important;
}
.popup.modal-ticket-detail .popup-body {
  padding: 0 2px 0 0 !important;
  margin: 0 !important;
  flex: 1 1 auto !important;
  min-height: 0 !important;
  overflow-y: auto !important;
}
.popup.modal-ticket-detail .popup-foot {
  display: none !important;
}

/* Custom Soft Glass Scrollbar */
.modal-ticket-detail .custom-glass-scroll::-webkit-scrollbar,
.popup.modal-ticket-detail .popup-body::-webkit-scrollbar {
  width: 5px;
  height: 5px;
}
.modal-ticket-detail .custom-glass-scroll::-webkit-scrollbar-track,
.popup.modal-ticket-detail .popup-body::-webkit-scrollbar-track {
  background: rgba(241, 245, 249, 0.3);
  border-radius: 9999px;
}
.modal-ticket-detail .custom-glass-scroll::-webkit-scrollbar-thumb,
.popup.modal-ticket-detail .popup-body::-webkit-scrollbar-thumb {
  background: rgba(148, 163, 184, 0.45);
  border-radius: 9999px;
  transition: background 0.2s ease;
}
.modal-ticket-detail .custom-glass-scroll::-webkit-scrollbar-thumb:hover,
.popup.modal-ticket-detail .popup-body::-webkit-scrollbar-thumb:hover {
  background: rgba(100, 116, 139, 0.7);
}

/* Mobile Bottom Sheet (iOS / Native App Feel) */
@media (max-width: 768px) {
  .popup-overlay:has(.modal-ticket-detail) {
    align-items: flex-end !important;
    padding: 0 !important;
    background: rgba(15, 23, 42, 0.55) !important;
  }
  .popup.modal-ticket-detail {
    max-width: 100% !important;
    width: 100% !important;
    max-height: 92vh !important;
    height: auto !important;
    border-radius: 28px 28px 0 0 !important;
    border-left: none !important;
    border-right: none !important;
    border-bottom: none !important;
    padding: 12px 16px max(18px, env(safe-area-inset-bottom, 18px)) !important;
    box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.3) !important;
    animation: springSheetUp 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
  }
  .popup.modal-ticket-detail .popup-drag-handle {
    width: 44px !important;
    height: 5px !important;
    background: rgba(148, 163, 184, 0.55) !important;
    border-radius: 9999px !important;
    margin: 0 auto 10px auto !important;
    cursor: grab;
  }
  .popup.modal-ticket-detail .popup-close-btn {
    top: 10px !important;
    right: 14px !important;
    width: 28px !important;
    height: 28px !important;
    font-size: 15px !important;
  }
}

@keyframes springSheetUp {
  from {
    transform: translateY(100%);
    opacity: 0.6;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}
/* New Issue Modal - Soft Glass & Mobile Bottom Sheet */
.popup-overlay:has(.modal-new-issue) {
  background: rgba(15, 23, 42, 0.45) !important;
  -webkit-backdrop-filter: blur(14px) !important;
  backdrop-filter: blur(14px) !important;
}
.popup.modal-new-issue {
  max-width: min(640px, 94vw) !important;
  width: 94% !important;
  max-height: min(90vh, 600px) !important;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.86) 100%) !important;
  -webkit-backdrop-filter: blur(30px) saturate(190%) !important;
  backdrop-filter: blur(30px) saturate(190%) !important;
  color: #0f172a !important;
  border: 1px solid rgba(255, 255, 255, 0.95) !important;
  border-radius: 26px !important;
  box-shadow: 
    0 24px 60px -12px rgba(15, 23, 42, 0.2),
    0 0 0 1px rgba(255, 255, 255, 0.9) inset,
    0 8px 24px -4px rgba(0, 113, 227, 0.08) !important;
  padding: 14px 20px 16px !important;
  display: flex !important;
  flex-direction: column !important;
  position: relative !important;
  overflow: hidden !important;
}
.popup.modal-new-issue .popup-head {
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  margin-bottom: 6px !important;
}
.popup.modal-new-issue .popup-title {
  font-size: 15px !important;
  font-weight: 800 !important;
  color: #0f172a !important;
}
.popup.modal-new-issue .popup-body {
  flex: 1 1 auto !important;
  min-height: 0 !important;
  overflow-y: auto !important;
  padding: 0 4px 6px 0 !important;
}
.popup.modal-new-issue .popup-foot {
  display: flex !important;
  align-items: center !important;
  justify-content: flex-end !important;
  gap: 10px !important;
  margin-top: 6px !important;
  padding-top: 10px !important;
  border-top: 1px solid rgba(226, 232, 240, 0.8) !important;
}
.popup.modal-new-issue .popup-foot .btn {
  border-radius: 9999px !important;
  padding: 8px 22px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.popup.modal-new-issue .popup-foot [data-act="confirm"] {
  background: linear-gradient(135deg, #0071e3 0%, #0056b3 100%) !important;
  color: #fff !important;
  border: 1px solid rgba(255, 255, 255, 0.25) !important;
  box-shadow: 0 4px 14px rgba(0, 113, 227, 0.3) !important;
}
.popup.modal-new-issue .popup-foot [data-act="confirm"]:hover {
  background: linear-gradient(135deg, #0077ed 0%, #0060c7 100%) !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 6px 18px rgba(0, 113, 227, 0.4) !important;
}
.popup.modal-new-issue .popup-foot [data-act="cancel"] {
  background: rgba(241, 245, 249, 0.8) !important;
  color: #475569 !important;
  border: 1px solid rgba(203, 213, 225, 0.8) !important;
}
.popup.modal-new-issue .popup-foot [data-act="cancel"]:hover {
  background: #ffffff !important;
  color: #0f172a !important;
}

@media (max-width: 768px) {
  .popup-overlay:has(.modal-new-issue) {
    align-items: flex-end !important;
    padding: 0 !important;
    background: rgba(15, 23, 42, 0.55) !important;
  }
  .popup.modal-new-issue {
    max-width: 100% !important;
    width: 100% !important;
    max-height: 92vh !important;
    height: auto !important;
    border-radius: 28px 28px 0 0 !important;
    border-left: none !important;
    border-right: none !important;
    border-bottom: none !important;
    padding: 12px 16px max(18px, env(safe-area-inset-bottom, 18px)) !important;
    box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.3) !important;
    animation: springSheetUp 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
  }
  .popup.modal-new-issue .popup-drag-handle {
    width: 44px !important;
    height: 5px !important;
    background: rgba(148, 163, 184, 0.55) !important;
    border-radius: 9999px !important;
    margin: 0 auto 10px auto !important;
    cursor: grab;
  }
  .popup.modal-new-issue .popup-close-btn {
    top: 10px !important;
    right: 14px !important;
    width: 28px !important;
    height: 28px !important;
    font-size: 15px !important;
  }
}
</style>

<?php if (!$embedded): ?>
  <?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>
<?php else: ?>
  <header class="topbar">
    <div class="brand"><a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a></div>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">กลับหน้าหลัก</a>
  </header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:960px;margin:0 auto;padding:var(--sp-6) var(--sp-4);">
  <section class="glass panel squircle" style="padding:var(--sp-5);">
    <div class="row spread mb-4" style="align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <h1 style="font-size:var(--fs-2xl);margin:0;font-weight:800;display:flex;align-items:center;gap:10px;">
          <span>🚨</span> ศูนย์รับแจ้งปัญหา &amp; ข้อพิพาท (Helpdesk)
        </h1>
        <p class="muted" style="margin:4px 0 0;">แจ้งปัญหาเรื่องการเงิน การโอนเงิน คำสั่งซื้อ หรือรายงานการใช้งาน ทีมแอดมินพร้อมดูแล 24 ชม.</p>
      </div>
      <div>
        <button class="btn btn-primary" onclick="openNewIssueModal()" style="font-weight:700;padding:8px 18px;box-shadow:0 4px 14px rgba(0,113,227,0.4);">
          ＋ แจ้งปัญหาใหม่
        </button>
      </div>
    </div>

    <!-- User Tickets List -->
    <div id="userTicketsLoading" class="muted" style="text-align:center;padding:32px;">
      กำลังโหลดรายงานปัญหาของคุณ...
    </div>

    <div id="userTicketsList" style="display:none;"></div>
  </section>
</main>

<!-- New Issue Modal Template & Javascript -->
<script>
function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
const BelugaSecurity = { escape: escapeHtml };

const USER_PAYMENTS = <?= json_encode($recentPayments, JSON_UNESCAPED_UNICODE) ?>;
const USER_ORDERS = <?= json_encode($recentOrders, JSON_UNESCAPED_UNICODE) ?>;

const CAT_LABELS = {
  money: { text: 'เรื่องเงิน/การชำระ', icon: '💰', badge: 'danger' },
  order: { text: 'คำสั่งซื้อ/จัดส่ง', icon: '📦', badge: 'info' },
  account: { text: 'บัญชี/ยืนยันตัวตน', icon: '👤', badge: 'warning' },
  listing: { text: 'สินค้า/ประกาศ', icon: '🏷️', badge: 'muted' },
  fraud: { text: 'รายงานทุจริต', icon: '⚠️', badge: 'danger' },
  technical: { text: 'ระบบ/บั๊ก', icon: '⚙️', badge: 'muted' },
  other: { text: 'อื่นๆ', icon: '📝', badge: 'muted' }
};

const STATUS_LABELS = {
  open: { text: 'รอเจ้าหน้าที่รับเรื่อง', badge: 'info' },
  investigating: { text: 'กำลังตรวจสอบ', badge: 'warning' },
  waiting_user: { text: 'รอข้อมูลเพิ่มเติมจากท่าน', badge: 'warning' },
  resolved: { text: 'แก้ไขเสร็จสิ้นแล้ว', badge: 'success' },
  closed: { text: 'ปิดเคสเรียบร้อย', badge: 'muted' },
  rejected: { text: 'ปฏิเสธคำร้อง', badge: 'danger' }
};

async function loadUserTickets() {
  const loadingEl = document.getElementById('userTicketsLoading');
  const listEl = document.getElementById('userTicketsList');

  try {
    const res = await BelugaAPI.get('/issues');
    loadingEl.style.display = 'none';
    listEl.style.display = 'block';

    if (!res || !res.tickets || res.tickets.length === 0) {
      listEl.innerHTML = `
        <div class="glass-soft panel" style="text-align:center;padding:48px 24px;border-radius:14px;">
          <div style="font-size:40px;margin-bottom:12px;">🎉</div>
          <h3 style="margin:0 0 8px 0;font-weight:700;">ยังไม่มีรายงานปัญหาค้างอยู่ในระบบ</h3>
          <p class="muted" style="margin:0 0 20px 0;font-size:14px;">หากพบปัญหาการชำระเงิน หรือข้อพิพาทใดๆ สามารถคลิกแจ้งปัญหาได้ทันที</p>
          <button class="btn btn-primary" onclick="openNewIssueModal()">＋ แจ้งปัญหาใหม่ตอนนี้</button>
        </div>
      `;
      return;
    }

    let html = '';
    res.tickets.forEach(t => {
      const cat = CAT_LABELS[t.category] || CAT_LABELS.other;
      const st = STATUS_LABELS[t.status] || { text: t.status, badge: 'muted' };
      const dateStr = new Date(t.created_at).toLocaleDateString('th-TH', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
      });

      const amountHtml = (t.disputed_amount && Number(t.disputed_amount) > 0)
        ? `<strong style="color:#f87171;font-size:15px;margin-right:12px;">ยอดเงิน ฿${Number(t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong>`
        : '';

      html += `
        <div class="user-ticket-card" onclick="openUserTicketDetail(${t.id})">
          <div class="flex items-start justify-between gap-2 mb-2 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
              <strong style="font-family:monospace;font-size:13px;color:#93c5fd;">#${BelugaSecurity.escape(t.ticket_no)}</strong>
              <span class="badge ${cat.badge}" style="font-size:11px;border-radius:9999px;">${cat.icon} ${cat.text}</span>
            </div>
            <span class="badge ${st.badge}" style="font-size:11px;padding:3px 10px;border-radius:9999px;">${st.text}</span>
          </div>

          <h3 style="margin:4px 0 6px 0;font-size:15px;font-weight:700;color:#fff;">${BelugaSecurity.escape(t.subject)}</h3>
          <p class="muted" style="margin:0 0 10px 0;font-size:13px;line-height:1.5;max-width:700px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            ${BelugaSecurity.escape(t.description)}
          </p>

          <div class="flex items-center justify-between gap-2 text-xs flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
              ${amountHtml}
              ${t.payment_no ? `<span class="muted">รายการโอน: #${BelugaSecurity.escape(t.payment_no)}</span>` : ''}
              ${t.order_no ? `<span class="muted">ออเดอร์: #${BelugaSecurity.escape(t.order_no)}</span>` : ''}
            </div>
            <div class="muted flex items-center gap-2 flex-wrap">
              <span>แจ้งเมื่อ: ${dateStr}</span>
              ${t.comment_count > 0 ? `<span style="color:#93c5fd;">💬 ${t.comment_count} ข้อความ</span>` : ''}
              <span style="color:#38bdf8;font-weight:600;">คลิกดูรายละเอียด ›</span>
            </div>
          </div>
        </div>
      `;
    });

    listEl.innerHTML = html;

  } catch (err) {
    loadingEl.innerHTML = `<span style="color:#f87171;">เกิดข้อผิดพลาดในการโหลดข้อมูล: ${BelugaSecurity.escape(err.message)}</span>`;
  }
}

// -------------------------------------------------------------
// NEW ISSUE MODAL
// -------------------------------------------------------------
function openNewIssueModal(prefillPaymentId = null) {
  let paymentOptions = '<option value="">-- ไม่เกี่ยวข้องกับรายการชำระเงิน --</option>';
  USER_PAYMENTS.forEach(p => {
    const sel = (prefillPaymentId && prefillPaymentId == p.id) ? 'selected' : '';
    paymentOptions += `<option value="${p.id}" ${sel}>#${p.payment_no} (฿${Number(p.amount).toLocaleString('th-TH')} - ${p.status})</option>`;
  });

  let orderOptions = '<option value="">-- ไม่เกี่ยวข้องกับคำสั่งซื้อ --</option>';
  USER_ORDERS.forEach(o => {
    orderOptions += `<option value="${o.id}">#${o.order_no} (${o.listing_title || 'สินค้า'} - ฿${Number(o.total_amount).toLocaleString('th-TH')})</option>`;
  });

  const content = `
    <form id="newIssueForm" onsubmit="event.preventDefault(); submitNewIssue();" style="padding-top:2px;padding-bottom:12px;">
      <div class="field" data-required="1" style="margin-bottom:10px;">
        <label style="font-weight:700;font-size:12px;color:#334155;margin-bottom:4px;display:block;">ประเภทปัญหาที่ต้องการแจ้ง *</label>
        <select class="input" name="category" id="issueCategory" required onchange="handleCategoryChange(this.value)"
                style="border-radius:12px;padding:8px 12px;font-size:13px;border:1px solid #cbd5e1;background:#fff;width:100%;">
          <option value="money" ${prefillPaymentId ? 'selected' : ''}>💰 เรื่องเงิน / สลิปไม่ผ่าน / ขอคืนเงิน (เร่งด่วน)</option>
          <option value="order">📦 คำสั่งซื้อ / ได้รับสินค้าไม่ตรง / การจัดส่ง</option>
          <option value="account">👤 ยืนยันตัวตน / ข้อมูลบัญชีร้านค้า</option>
          <option value="listing">🏷️ การลงประกาศ / แก้ไขสินค้า</option>
          <option value="fraud">⚠️ รายงานผู้ขายทุจริต / ประกาศหลอกลวง</option>
          <option value="technical">⚙️ แจ้งระบบขัดข้อง / พบบั๊ก</option>
          <option value="other">📝 เรื่องอื่นๆ</option>
        </select>
      </div>

      <!-- Money specific inputs -->
      <div id="moneyGroup" style="background:rgba(254,242,242,0.85);border:1px solid rgba(254,202,202,0.9);border-radius:14px;padding:10px 12px;margin-bottom:10px;">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
          <div class="field" style="margin-bottom:0;">
            <label style="font-weight:700;font-size:11px;color:#991b1b;display:block;margin-bottom:3px;">รายการชำระเงินในระบบ (ถ้ามี):</label>
            <select class="input" name="payment_id" id="issuePaymentId" onchange="autoFillPaymentAmount(this.value)"
                    style="border-radius:10px;padding:6px 8px;font-size:12px;border:1px solid #fca5a5;background:#fff;width:100%;">
              ${paymentOptions}
            </select>
          </div>
          <div class="field" style="margin-bottom:0;">
            <label style="font-weight:700;font-size:11px;color:#991b1b;display:block;margin-bottom:3px;">จำนวนเงินที่พบปัญหา (บาท):</label>
            <input class="input num" type="number" step="0.01" name="disputed_amount" id="issueDisputedAmount" placeholder="เช่น 500.00"
                   style="border-radius:10px;padding:6px 8px;font-size:12px;border:1px solid #fca5a5;background:#fff;width:100%;">
          </div>
        </div>
      </div>

      <!-- Order specific input -->
      <div id="orderGroup" style="display:none;background:rgba(239,246,255,0.85);border:1px solid rgba(191,219,254,0.9);border-radius:14px;padding:10px 12px;margin-bottom:10px;">
        <div class="field" style="margin-bottom:0;">
          <label style="font-weight:700;font-size:11px;color:#1e40af;display:block;margin-bottom:3px;">คำสั่งซื้อที่เกี่ยวข้อง:</label>
          <select class="input" name="order_id" id="issueOrderId"
                  style="border-radius:10px;padding:6px 8px;font-size:12px;border:1px solid #93c5fd;background:#fff;width:100%;">
            ${orderOptions}
          </select>
        </div>
      </div>

      <div class="field" data-required="1" style="margin-bottom:10px;">
        <label style="font-weight:700;font-size:12px;color:#334155;margin-bottom:4px;display:block;">หัวข้อปัญหา *</label>
        <input class="input" name="subject" id="issueSubject" required placeholder="เช่น โอนเงินแล้วยอดไม่ปรับ, ขอเงินคืนจากออเดอร์..."
               style="border-radius:12px;padding:8px 12px;font-size:13px;font-weight:600;border:1px solid #cbd5e1;background:#fff;width:100%;">
      </div>

      <div class="field" data-required="1" style="margin-bottom:10px;">
        <label style="font-weight:700;font-size:12px;color:#334155;margin-bottom:4px;display:block;">รายละเอียดปัญหาให้ชัดเจน *</label>
        <textarea class="input" name="description" id="issueDescription" rows="2" required placeholder="อธิบายสิ่งที่เกิดขึ้น เช่น โอนเงินเวลาเท่าไหร่ บัญชีใด หรือสินค้าที่ได้รับไม่ตรงปกอย่างไร..."
                  style="border-radius:12px;padding:8px 12px;font-size:13px;border:1px solid #cbd5e1;background:#fff;width:100%;resize:none;min-height:55px;"></textarea>
      </div>

      <div class="field" style="margin-bottom:4px;">
        <label style="font-weight:700;font-size:12px;color:#334155;margin-bottom:4px;display:block;">แนบหลักฐาน (สลิปโอนเงิน / ภาพหน้าจอ / รูปสินค้าที่พบปัญหา):</label>
        <label for="issueProof" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:8px 12px;background:rgba(241,245,249,0.85);border:1.5px dashed #cbd5e1;border-radius:12px;cursor:pointer;transition:all 0.2s;" class="hover:bg-slate-100/90 active:scale-98">
          <span style="font-size:16px;">📎</span>
          <span id="issueProofLabel" style="font-size:12px;font-weight:600;color:#475569;">แตะเพื่อแนบรูปภาพ หรือ สลิปโอนเงิน</span>
          <input type="file" name="proof" id="issueProof" accept="image/*,application/pdf" style="display:none;" onchange="handleProofFileChange(this)">
        </label>
        <small class="muted" style="font-size:11px;color:#64748b;display:block;margin-top:3px;">รองรับ JPG, PNG, WebP หรือ PDF ขนาดไม่เกิน 8MB</small>
      </div>
    </form>
  `;

  BelugaPopup.open({
    title: '🚨 แจ้งรายงานปัญหา & ข้อพิพาท',
    size: 'popup-lg modal-new-issue',
    content: content,
    confirmLabel: 'ส่งรายงานปัญหา',
    onMount: (popupEl) => {
      if (popupEl) {
        const bodyEl = popupEl.querySelector('.popup-body') || popupEl;
        bodyEl.scrollTop = 0;
        const closeBtn = popupEl.querySelector('.popup-close-btn') || popupEl.querySelector('.popup-close');
        if (closeBtn) {
          closeBtn.addEventListener('click', () => {
            try { window.parent?.postMessage({ type: 'popup:close' }, '*'); } catch (_) {}
          });
        }
      }
    },
    onConfirm: async () => {
      await submitNewIssue();
    }
  });

  // Trigger initial state
  if (prefillPaymentId) {
    autoFillPaymentAmount(prefillPaymentId);
  }
}

window.handleProofFileChange = function(input) {
  const label = document.getElementById('issueProofLabel');
  if (label && input.files && input.files[0]) {
    label.textContent = '✓ แนบไฟล์แล้ว: ' + input.files[0].name;
    label.style.color = '#059669';
  }
};

function handleCategoryChange(val) {
  const moneyGroup = document.getElementById('moneyGroup');
  const orderGroup = document.getElementById('orderGroup');
  if (moneyGroup) moneyGroup.style.display = (val === 'money') ? 'block' : 'none';
  if (orderGroup) orderGroup.style.display = (val === 'order') ? 'block' : 'none';
}

function autoFillPaymentAmount(paymentId) {
  if (!paymentId) return;
  const p = USER_PAYMENTS.find(item => item.id == paymentId);
  if (p && p.amount) {
    const input = document.getElementById('issueDisputedAmount');
    if (input) input.value = p.amount;
  }
}

async function submitNewIssue() {
  const form = document.getElementById('newIssueForm');
  if (!form) return;

  const subject = document.getElementById('issueSubject').value.trim();
  const desc = document.getElementById('issueDescription').value.trim();

  if (subject.length < 3) {
    BelugaToast.error('กรุณาระบุหัวข้อปัญหาอย่างน้อย 3 ตัวอักษร');
    return;
  }
  if (desc.length < 5) {
    BelugaToast.error('กรุณาระบุรายละเอียดปัญหาอย่างน้อย 5 ตัวอักษร');
    return;
  }

  const formData = new FormData(form);

  try {
    const res = await BelugaAPI.upload('/issues/create', formData);
    BelugaToast.success(res.message || 'ส่งรายงานปัญหาเรียบร้อยแล้ว');
    BelugaPopup.close();
    try { window.parent?.postMessage({ type: 'popup:close' }, '*'); } catch (_) {}
    loadUserTickets();
  } catch (err) {
    BelugaToast.error('ส่งรายงานไม่สำเร็จ: ' + err.message);
  }
}

// -------------------------------------------------------------
// USER TICKET DETAIL & CHAT MODAL
// -------------------------------------------------------------
async function openUserTicketDetail(ticketId) {
  try {
    const res = await BelugaAPI.get(`/issues/detail?id=${ticketId}`);
    if (!res || !res.ticket) {
      BelugaToast.error('ไม่พบรายละเอียดเคสนี้');
      return;
    }
    renderUserTicketDetailModal(res);
  } catch (err) {
    BelugaToast.error('โหลดเคสไม่สำเร็จ: ' + err.message);
  }
}

function renderUserTicketDetailModal(data) {
  const t = data.ticket;
  const p = data.payment;
  const o = data.order;
  const comments = data.comments || [];

  const CAT_TAILWIND = {
    money: { text: 'เรื่องเงิน/การชำระ', icon: '💰', badge: 'bg-rose-50/80 text-rose-700 border border-rose-200/80' },
    order: { text: 'คำสั่งซื้อ/จัดส่ง', icon: '📦', badge: 'bg-blue-50/80 text-blue-700 border border-blue-200/80' },
    account: { text: 'บัญชี/ยืนยันตัวตน', icon: '👤', badge: 'bg-amber-50/80 text-amber-700 border border-amber-200/80' },
    listing: { text: 'ประกาศ/สินค้า', icon: '🏪', badge: 'bg-indigo-50/80 text-indigo-700 border border-indigo-200/80' },
    fraud: { text: 'รายงานทุจริต', icon: '🚨', badge: 'bg-purple-50/80 text-purple-700 border border-purple-200/80' },
    technical: { text: 'ระบบขัดข้อง', icon: '🛠️', badge: 'bg-slate-100/80 text-slate-700 border border-slate-200/80' },
    other: { text: 'อื่นๆ', icon: '📋', badge: 'bg-slate-100/80 text-slate-700 border border-slate-200/80' }
  };

  const STATUS_TAILWIND = {
    open: { text: 'รอเจ้าหน้าที่รับเรื่อง', badge: 'bg-blue-50/80 text-blue-700 border border-blue-200/80' },
    investigating: { text: 'กำลังตรวจสอบ', badge: 'bg-amber-50/80 text-amber-700 border border-amber-200/80' },
    waiting_user: { text: 'รอข้อมูลจากคุณ', badge: 'bg-purple-50/80 text-purple-700 border border-purple-200/80' },
    resolved: { text: 'แก้ไขปัญหาเสร็จสิ้น', badge: 'bg-emerald-50/80 text-emerald-700 border border-emerald-200/80' },
    closed: { text: 'ปิดเคสเรียบร้อย', badge: 'bg-slate-100/80 text-slate-600 border border-slate-200/80' },
    rejected: { text: 'ปฏิเสธคำร้องเรียน', badge: 'bg-rose-50/80 text-rose-700 border border-rose-200/80' }
  };

  const cat = CAT_TAILWIND[t.category] || CAT_TAILWIND.other;
  const st = STATUS_TAILWIND[t.status] || { text: t.status, badge: 'bg-slate-100/80 text-slate-700 border border-slate-200/80' };

  let commentsHtml = '';
  if (comments.length === 0) {
    commentsHtml = '<p class="text-center py-6 text-xs text-slate-400">ยังไม่มีข้อความตอบกลับจากเจ้าหน้าที่</p>';
  } else {
    comments.forEach(c => {
      const isAdmin = c.is_admin == 1;
      const timeStr = new Date(c.created_at).toLocaleDateString('th-TH', {
        day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'
      });

      if (c.message && c.message.includes('🔔 สถานะเปลี่ยนเป็น:')) {
        commentsHtml += `
          <div class="bg-amber-50/85 backdrop-blur-xs border border-amber-200/80 text-amber-950 rounded-2xl p-2.5 text-xs shadow-xs">
            <div class="flex items-center justify-between text-[11px] text-amber-700 font-semibold mb-1">
              <span class="flex items-center gap-1">🔔 อัปเดตสถานะเคส</span>
              <span class="text-[10px] text-amber-600/80">${timeStr}</span>
            </div>
            <div class="text-slate-800 text-xs font-semibold leading-relaxed">${BelugaSecurity.escape(c.message.replace('🔔 สถานะเปลี่ยนเป็น:', 'สถานะ:'))}</div>
          </div>
        `;
      } else if (c.message && c.message.includes('💸 [ดำเนินการคืนเงินเรียบร้อย]')) {
        commentsHtml += `
          <div class="bg-emerald-50/85 backdrop-blur-xs border border-emerald-300/80 text-emerald-950 rounded-2xl p-3 text-xs shadow-xs">
            <div class="flex items-center gap-1.5 font-bold text-emerald-900 text-xs mb-1">
              <span>💸</span> ดำเนินการคืนเงินเรียบร้อยแล้ว
            </div>
            <div class="text-slate-800 text-xs leading-relaxed whitespace-pre-wrap font-medium">${BelugaSecurity.escape(c.message)}</div>
            ${c.attachment_path ? `
              <div class="mt-2">
                <a href="${BASE_URL}/api/issues/file?id=${c.id}&type=comment" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/90 hover:bg-white text-emerald-800 border border-emerald-300/80 rounded-full text-xs font-bold transition shadow-xs hover:scale-[1.02] active:scale-95 cursor-pointer">
                  📄 ดูสลิปหลักฐานการโอนคืน
                </a>
              </div>
            ` : ''}
          </div>
        `;
      } else {
        if (isAdmin) {
          commentsHtml += `
            <div class="bg-white/90 backdrop-blur-sm border border-slate-200/80 shadow-xs rounded-2xl rounded-tl-xs p-3 text-slate-800 max-w-[92%] mr-auto">
              <div class="flex justify-between items-center text-[11px] font-bold text-blue-600 mb-1 gap-2">
                <span class="flex items-center gap-1">🛡️ ${BelugaSecurity.escape(c.first_name || 'เจ้าหน้าที่ Beluga')}</span>
                <span class="text-slate-400 font-normal text-[10px]">${timeStr}</span>
              </div>
              <div class="text-xs md:text-sm text-slate-800 whitespace-pre-wrap leading-relaxed font-normal">${BelugaSecurity.escape(c.message)}</div>
              ${c.attachment_path ? `
                <div class="mt-2">
                  <a href="${BASE_URL}/api/issues/file?id=${c.id}&type=comment" target="_blank"
                     class="inline-flex items-center gap-1.5 px-3 py-1 bg-slate-50/90 hover:bg-white text-slate-700 border border-slate-200/80 rounded-full text-xs font-semibold shadow-xs transition hover:scale-[1.02] active:scale-95">
                    📎 ดูไฟล์แนบ
                  </a>
                </div>
              ` : ''}
            </div>
          `;
        } else {
          commentsHtml += `
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-2xl rounded-tr-xs p-3 shadow-xs max-w-[92%] ml-auto">
              <div class="flex justify-between items-center text-[11px] font-medium text-blue-100 mb-1 gap-2">
                <span>👤 คุณ</span>
                <span class="text-[10px] text-blue-200">${timeStr}</span>
              </div>
              <div class="text-xs md:text-sm text-white whitespace-pre-wrap leading-relaxed">${BelugaSecurity.escape(c.message)}</div>
            </div>
          `;
        }
      }
    });
  }

  // Refund Banner if refunded
  let refundBannerHtml = '';
  if (t.refund_status === 'refunded' || t.refund_reference) {
    refundBannerHtml = `
      <div class="mt-2.5 bg-gradient-to-r from-emerald-50/90 via-emerald-50/70 to-teal-50/80 backdrop-blur-md border border-emerald-200/80 rounded-2xl px-3.5 py-2 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-full bg-emerald-100/90 text-emerald-800 flex items-center justify-center text-xs font-bold shadow-xs flex-shrink-0">
              💸
            </div>
            <div>
              <div class="font-bold text-emerald-950 text-xs">ดำเนินการคืนเงินเสร็จสมบูรณ์ (Refund Processed)</div>
              <div class="text-[11px] text-emerald-800 flex items-center gap-2 flex-wrap">
                <span>เลขอ้างอิง: <strong class="font-mono text-emerald-950">${BelugaSecurity.escape(t.refund_reference || '—')}</strong></span>
                <span class="text-emerald-300">•</span>
                <span>ยอดเงินคืน: <strong class="text-emerald-950 font-bold">฿${Number(t.refund_amount || t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong></span>
              </div>
            </div>
          </div>
          ${t.refund_proof_path ? `
            <div>
              <a href="${BASE_URL}/api/issues/file?id=${t.id}&type=refund_proof" target="_blank"
                 class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/95 hover:bg-white text-emerald-800 font-bold text-[11px] border border-emerald-300/80 rounded-full shadow-xs transition hover:scale-[1.02] active:scale-95 cursor-pointer">
                📄 ดูสลิปหลักฐาน
              </a>
            </div>
          ` : ''}
        </div>
      </div>
    `;
  }

  const content = `
    <div class="w-full text-slate-800" style="font-family: inherit;">
      <!-- Header -->
      <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-200/60 pr-8 md:pr-0">
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-1.5 mb-1 flex-wrap">
            <span class="font-mono text-[10px] md:text-[11px] font-bold text-blue-700 bg-blue-50/90 px-2 py-0.5 rounded-full border border-blue-200/80 shadow-xs">
              #${BelugaSecurity.escape(t.ticket_no)}
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] md:text-[11px] font-bold shadow-xs ${cat.badge}">
              ${cat.icon} ${cat.text}
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] md:text-[11px] font-bold shadow-xs ${st.badge}">
              ${st.text}
            </span>
            ${t.disputed_amount && Number(t.disputed_amount) > 0 ? `
              <span class="md:hidden font-mono text-[10px] font-black text-rose-600 bg-rose-50/90 px-2 py-0.5 rounded-full border border-rose-200/80 shadow-xs">
                ฿${Number(t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}
              </span>
            ` : ''}
          </div>
          <h2 class="text-xs md:text-base font-extrabold text-slate-800 leading-snug m-0">
            ${BelugaSecurity.escape(t.subject)}
          </h2>
        </div>
        ${t.disputed_amount && Number(t.disputed_amount) > 0 ? `
          <div class="hidden md:block text-right pr-8 flex-shrink-0">
            <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-0.5">ยอดเงินที่เกี่ยวข้อง</div>
            <div class="text-base md:text-lg font-black text-rose-600 font-mono tracking-tight">
              ฿${Number(t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}
            </div>
          </div>
        ` : ''}
      </div>

      ${refundBannerHtml}

      <!-- Mobile Segmented Glass Tabs (Hidden on Desktop md:hidden) -->
      <div class="flex md:hidden bg-slate-200/60 backdrop-blur-md p-1 rounded-full mt-2.5 mb-2 border border-slate-300/50 shadow-inner">
        <button type="button" onclick="switchMobileTicketTab('chat')" id="mobileTabBtnChat"
                class="flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-blue-700 bg-white shadow-xs cursor-pointer">
          💬 แชตสนทนา (${comments.length})
        </button>
        <button type="button" onclick="switchMobileTicketTab('details')" id="mobileTabBtnDetails"
                class="flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-slate-500 hover:text-slate-800 cursor-pointer">
          📋 ข้อมูลเคส &amp; หลักฐาน
        </button>
      </div>

      <!-- Responsive 2-Column Grid -->
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 mt-1 md:mt-2.5 items-start">
        
        <!-- Left Column: Details & Evidence (5 cols on desktop, toggled on mobile) -->
        <div id="mobileColDetails" class="hidden md:flex md:col-span-5 flex-col gap-2.5">
          <!-- Description Card -->
          <div class="bg-white/70 backdrop-blur-md border border-white/80 rounded-2xl p-3 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 flex items-center gap-1.5">
              <span>📄</span> รายละเอียดที่คุณแจ้ง
            </div>
            <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-wrap font-medium">
              ${BelugaSecurity.escape(t.description)}
            </div>
            ${t.proof_image ? `
              <div class="mt-2 pt-2 border-t border-slate-100">
                <a href="${BASE_URL}/api/issues/file?id=${t.id}&type=proof" target="_blank"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white hover:bg-slate-50 text-slate-700 font-bold text-[11px] border border-slate-200/90 rounded-full transition shadow-xs hover:scale-[1.02] active:scale-95 cursor-pointer">
                  <span>📎</span> เปิดดูหลักฐานที่แนบไว้
                </a>
              </div>
            ` : ''}
          </div>

          <!-- Admin Resolution (If provided and meaningful) -->
          ${t.admin_reply && t.admin_reply.trim() !== '' && t.admin_reply.trim() !== '-' ? `
            <div class="bg-gradient-to-br from-blue-50/85 to-indigo-50/65 backdrop-blur-md border border-blue-200/80 rounded-2xl p-2.5 shadow-xs">
              <div class="text-[10px] font-bold uppercase tracking-wider text-blue-700 mb-1 flex items-center gap-1.5">
                <span>🛡️</span> สรุปผลจากเจ้าหน้าที่
              </div>
              <div class="text-xs text-blue-950 leading-relaxed whitespace-pre-wrap font-medium">
                ${BelugaSecurity.escape(t.admin_reply)}
              </div>
            </div>
          ` : ''}

          <!-- Linked Payment Details (If available) -->
          ${p ? `
            <div class="bg-white/60 backdrop-blur-md border border-slate-200/70 rounded-2xl p-2.5 text-[11px] text-slate-700 flex flex-col gap-0.5 shadow-xs">
              <div class="font-bold text-slate-800 flex items-center justify-between">
                <span>💳 ข้อมูลการชำระเงิน</span>
                <span class="font-mono text-blue-600 font-bold">#${BelugaSecurity.escape(p.payment_no)}</span>
              </div>
              <div>ยอด: <strong class="text-slate-900 font-bold">฿${Number(p.amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong> • สถานะ: <span class="badge ${p.status === 'paid' ? 'success' : (p.status === 'refunded' ? 'muted' : 'warning')}">${p.status}</span></div>
            </div>
          ` : ''}

          <!-- Linked Order Details (If available) -->
          ${o ? `
            <div class="bg-white/60 backdrop-blur-md border border-slate-200/70 rounded-2xl p-2.5 text-[11px] text-slate-700 flex flex-col gap-0.5 shadow-xs">
              <div class="font-bold text-slate-800 flex items-center justify-between">
                <span>📦 คำสั่งซื้อ</span>
                <span class="font-mono text-blue-600 font-bold">#${BelugaSecurity.escape(o.order_no)}</span>
              </div>
              <div>สินค้า: <strong>${BelugaSecurity.escape(o.listing_title || '—')}</strong></div>
            </div>
          ` : ''}
        </div>

        <!-- Right Column: Conversation Thread & Reply (7 cols on desktop, toggled on mobile) -->
        <div id="mobileColChat" class="flex md:flex md:col-span-7 flex-col gap-2.5">
          <!-- Conversation Box -->
          <div class="bg-slate-50/75 backdrop-blur-md border border-slate-200/80 rounded-2xl p-3 flex flex-col gap-2 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
              <span class="flex items-center gap-1.5">💬 การสนทนากับเจ้าหน้าที่</span>
              <span class="text-slate-400 font-medium">(${comments.length} ข้อความ)</span>
            </div>
            
            <div id="ticketChatMessages" class="flex flex-col gap-2 max-h-[170px] md:max-h-[140px] overflow-y-auto pr-1 custom-glass-scroll">
              ${commentsHtml}
            </div>
          </div>

          <!-- Quick Reply Box -->
          ${!['closed', 'rejected'].includes(t.status) ? `
            <div class="bg-white/85 backdrop-blur-md border border-slate-200/90 rounded-2xl p-2 shadow-xs focus-within:border-blue-500/80 focus-within:ring-2 focus-within:ring-blue-400/20 transition">
              <textarea id="userReplyMsg" rows="2" placeholder="พิมพ์ข้อความตอบกลับแอดมิน..."
                        class="w-full text-xs text-slate-900 placeholder-slate-400 border-none outline-none resize-none p-1 bg-transparent font-medium"></textarea>
              <div class="flex items-center justify-between pt-1.5 border-t border-slate-100/90 mt-0.5">
                <span class="text-[10px] text-slate-400">สนทนากับทีมงานเจ้าหน้าที่ได้โดยตรง</span>
                <button type="button" onclick="sendUserReply(${t.id})"
                        class="inline-flex items-center gap-1 px-4 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 active:scale-95 text-white font-bold text-xs rounded-full shadow-md shadow-blue-500/25 transition cursor-pointer border border-white/20">
                  <span>ส่งข้อความ</span>
                  <span class="text-xs font-bold leading-none">›</span>
                </button>
              </div>
            </div>
          ` : `
            <div class="bg-slate-50/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl p-2.5 text-center text-xs text-slate-500 shadow-xs">
              เคสนี้ปิดเรียบร้อยแล้ว หากพบปัญหาใหม่ กรุณาสร้างรายงานใหม่
            </div>
          `}
        </div>

      </div>

      <!-- Bottom Orderly Action Bar -->
      <div class="mt-3 pt-2.5 border-t border-slate-200/60 flex items-center justify-between">
        <div class="text-[10px] text-slate-400 flex items-center gap-1.5">
          <span class="text-blue-500">🛡️</span> Beluga Support Center • ดูแลตรวจสอบตลอด 24 ชม.
        </div>
        <button type="button" onclick="closeTicketDetailModal()"
                class="inline-flex items-center gap-1.5 px-4.5 py-1.5 bg-slate-100/80 hover:bg-white active:scale-95 text-slate-700 hover:text-slate-900 text-xs font-bold rounded-full border border-slate-300/80 hover:border-slate-400/80 transition shadow-xs cursor-pointer">
          <span>ปิดหน้าต่าง</span>
        </button>
      </div>
    </div>
  `;

  try { window.parent?.postMessage({ type: 'popup:open' }, '*'); } catch (_) {}

  BelugaPopup.open({
    title: `Ticket #${t.ticket_no}`,
    size: 'popup-xl modal-ticket-detail',
    content: content,
    onMount: (popupEl) => {
      if (popupEl) {
        const bodyEl = popupEl.querySelector('.popup-body') || popupEl;
        bodyEl.scrollTop = 0;

        setTimeout(() => {
          const active = popupEl.querySelector(':focus');
          if (active) active.blur();
          if (bodyEl) bodyEl.scrollTop = 0;
        }, 80);

        setTimeout(() => {
          const chatBox = popupEl.querySelector('#ticketChatMessages');
          if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
          }
          if (bodyEl) bodyEl.scrollTop = 0;
        }, 120);

        const closeBtn = popupEl.querySelector('.popup-close-btn') || popupEl.querySelector('.popup-close');
        if (closeBtn) {
          closeBtn.addEventListener('click', () => {
            try { window.parent?.postMessage({ type: 'popup:close' }, '*'); } catch (_) {}
            loadUserTickets();
          });
        }
      }
    }
  });
}

window.closeTicketDetailModal = function() {
  try { window.parent?.postMessage({ type: 'popup:close' }, '*'); } catch (_) {}
  BelugaPopup.close();
  loadUserTickets();
};

window.switchMobileTicketTab = function(tab) {
  const btnChat = document.getElementById('mobileTabBtnChat');
  const btnDetails = document.getElementById('mobileTabBtnDetails');
  const colChat = document.getElementById('mobileColChat');
  const colDetails = document.getElementById('mobileColDetails');

  if (tab === 'chat') {
    if (btnChat) {
      btnChat.className = 'flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-blue-700 bg-white shadow-xs cursor-pointer';
    }
    if (btnDetails) {
      btnDetails.className = 'flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-slate-500 hover:text-slate-800 cursor-pointer';
    }
    if (colChat) {
      colChat.classList.remove('hidden');
      colChat.classList.add('flex');
    }
    if (colDetails) {
      colDetails.classList.add('hidden');
      colDetails.classList.remove('flex');
    }
    setTimeout(() => {
      const chatBox = document.getElementById('ticketChatMessages');
      if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    }, 50);
  } else {
    if (btnDetails) {
      btnDetails.className = 'flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-blue-700 bg-white shadow-xs cursor-pointer';
    }
    if (btnChat) {
      btnChat.className = 'flex-1 py-1.5 px-3 rounded-full text-xs font-bold transition-all text-center text-slate-500 hover:text-slate-800 cursor-pointer';
    }
    if (colDetails) {
      colDetails.classList.remove('hidden');
      colDetails.classList.add('flex');
    }
    if (colChat) {
      colChat.classList.add('hidden');
      colChat.classList.remove('flex');
    }
  }
};

async function sendUserReply(ticketId) {
  const input = document.getElementById('userReplyMsg');
  const msg = input ? input.value.trim() : '';

  if (!msg) {
    BelugaToast.error('กรุณากรอกข้อความ');
    return;
  }

  const btn = document.querySelector('button[onclick*="sendUserReply"]');
  if (btn) btn.disabled = true;

  try {
    await BelugaAPI.post('/issues/comment', {
      issue_id: ticketId,
      message: msg
    });
    BelugaToast.success('ส่งข้อความเรียบร้อยแล้ว');
    openUserTicketDetail(ticketId);
  } catch (err) {
    BelugaToast.error('ส่งข้อความไม่สำเร็จ: ' + err.message);
    if (btn) btn.disabled = false;
  }
}

window.addEventListener('load', () => {
  loadUserTickets();
  const params = new URLSearchParams(window.location.search);
  const pmt = params.get('payment_id');
  if (pmt) {
    openNewIssueModal(pmt);
  }
  const ticketId = params.get('id');
  if (ticketId) {
    openUserTicketDetail(parseInt(ticketId));
  }
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
