<?php
use Beluga\Core\{Security, RBAC, Auth, Database};

RBAC::guard('issues.view');
$db = Database::i();
$currentUser = Auth::user();

$canManage = RBAC::can('issues.manage');
$canMoneyApprove = RBAC::can('issues.money.approve');
$canClose = RBAC::can('issues.close');

$title = 'ศูนย์รับแจ้งปัญหา & การเงิน (Issue & Dispute Center)';
$active = '/admin/issues';

include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>

<style>
.issue-stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}
.issue-stat-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 14px;
  padding: 16px 20px;
  display: flex;
  flex-direction: column;
  position: relative;
  overflow: hidden;
  transition: transform 0.2s, border-color 0.2s;
}
.issue-stat-card:hover {
  transform: translateY(-2px);
  border-color: rgba(255, 255, 255, 0.2);
}
.issue-stat-card .val {
  font-size: 28px;
  font-weight: 800;
  line-height: 1.2;
  margin-top: 4px;
}
.issue-stat-card .lbl {
  font-size: 13px;
  color: #94a3b8;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 6px;
}
.issue-stat-card.alert-card {
  border-color: rgba(239, 68, 68, 0.4);
  background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(255, 255, 255, 0.03));
}
.issue-stat-card.alert-card .val {
  color: #f87171;
}

.ticket-badge-money {
  background: rgba(239, 68, 68, 0.2);
  color: #fca5a5;
  border: 1px solid rgba(239, 68, 68, 0.4);
  font-weight: 700;
}
.ticket-badge-order {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
  border: 1px solid rgba(59, 130, 246, 0.4);
}
.ticket-badge-account {
  background: rgba(168, 85, 247, 0.2);
  color: #d8b4fe;
  border: 1px solid rgba(168, 85, 247, 0.4);
}

.chat-bubble {
  padding: 12px 16px;
  border-radius: 12px;
  margin-bottom: 12px;
  font-size: 14px;
  line-height: 1.5;
  max-width: 85%;
}
.chat-bubble.user-msg {
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.12);
  align-self: flex-start;
  margin-right: auto;
}
.chat-bubble.admin-msg {
  background: rgba(0, 113, 227, 0.25);
  border: 1px solid rgba(0, 113, 227, 0.4);
  color: #fff;
  align-self: flex-end;
  margin-left: auto;
}
.chat-bubble.internal-msg {
  background: rgba(245, 158, 11, 0.18);
  border: 1px solid rgba(245, 158, 11, 0.45);
  color: #fde68a;
  width: 100%;
  max-width: 100%;
}
</style>

<div class="row spread mb-4" style="align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="font-size:var(--fs-2xl);margin:0;font-weight:800;display:flex;align-items:center;gap:10px;">
      <span>🚨</span> ศูนย์รับแจ้งปัญหา &amp; ข้อพิพาทการเงิน
    </h1>
    <p class="muted" style="margin:4px 0 0;">จัดการรายงานปัญหาจากผู้ใช้ ติดตามเคส ตรวจสอบธุรกรรม และอนุมัติการคืนเงินอย่างปลอดภัย</p>
  </div>
  <div class="row" style="gap:10px;">
    <button class="btn btn-sm btn-ghost" onclick="loadTickets()" style="border:1px solid rgba(255,255,255,0.2);">
      🔄 รีเฟรชข้อมูล
    </button>
  </div>
</div>

<!-- Metrics Top Bar -->
<div class="issue-stats-grid" id="metricsBar">
  <div class="issue-stat-card alert-card">
    <div class="lbl"><span>💳</span> เรื่องเงินรอตรวจสอบ</div>
    <div class="val" id="metricMoneyOpen">0</div>
  </div>
  <div class="issue-stat-card">
    <div class="lbl"><span>📋</span> เคสรอดำเนินการทั้งหมด</div>
    <div class="val" id="metricTotalOpen">0</div>
  </div>
  <div class="issue-stat-card">
    <div class="lbl"><span>⚡</span> ด่วนพิเศษ (Urgent/High)</div>
    <div class="val" id="metricUrgentOpen">0</div>
  </div>
  <div class="issue-stat-card">
    <div class="lbl"><span>👤</span> มอบหมายให้ฉัน</div>
    <div class="val" id="metricAssignedMe">0</div>
  </div>
  <div class="issue-stat-card">
    <div class="lbl"><span>✅</span> แก้ไขเสร็จสิ้นวันนี้</div>
    <div class="val" id="metricResolvedToday">0</div>
  </div>
</div>

<!-- Filter Bar -->
<div class="glass panel mb-4" style="padding:14px 18px;border-radius:14px;">
  <div class="row spread" style="flex-wrap:wrap;gap:12px;align-items:center;">
    <div class="row" style="gap:8px;flex-wrap:wrap;align-items:center;">
      <button class="btn btn-sm btn-primary filter-btn" data-status="" onclick="setFilterStatus('')">ทั้งหมด</button>
      <button class="btn btn-sm btn-danger filter-btn" data-money="1" onclick="toggleMoneyOnly(this)">🚨 เฉพาะเรื่องเงิน</button>
      <button class="btn btn-sm btn-ghost filter-btn" data-status="open" onclick="setFilterStatus('open')">รอตรวจสอบ</button>
      <button class="btn btn-sm btn-ghost filter-btn" data-status="investigating" onclick="setFilterStatus('investigating')">กำลังตรวจสอบ</button>
      <button class="btn btn-sm btn-ghost filter-btn" data-status="waiting_user" onclick="setFilterStatus('waiting_user')">รอข้อมูลผู้ใช้</button>
      <button class="btn btn-sm btn-ghost filter-btn" data-status="resolved" onclick="setFilterStatus('resolved')">แก้ไขเสร็จสิ้น</button>
      <button class="btn btn-sm btn-ghost filter-btn" data-status="closed" onclick="setFilterStatus('closed')">ปิดเคส</button>
    </div>

    <div class="row" style="gap:10px;align-items:center;flex-wrap:wrap;">
      <select id="priorityFilter" class="input" style="padding:6px 12px;height:36px;font-size:13px;" onchange="loadTickets()">
        <option value="">ความเร่งด่วน: ทั้งหมด</option>
        <option value="urgent">🔴 ด่วนที่สุด (Urgent)</option>
        <option value="high">🟠 สูง (High)</option>
        <option value="medium">🟡 ปานกลาง (Medium)</option>
        <option value="low">⚪ ทั่วไป (Low)</option>
      </select>

      <select id="assignedFilter" class="input" style="padding:6px 12px;height:36px;font-size:13px;" onchange="loadTickets()">
        <option value="">ผู้ดูแล: ทั้งหมด</option>
        <option value="me">👤 เคสของฉัน</option>
        <option value="unassigned">⏳ ยังไม่มอบหมาย</option>
      </select>

      <div style="position:relative;width:240px;">
        <input id="searchInput" class="input" placeholder="ค้นหา Ticket, อีเมล, ยอดเงิน..." style="padding:6px 12px;height:36px;font-size:13px;width:100%;" onkeydown="if(event.key==='Enter')loadTickets()">
      </div>
    </div>
  </div>
</div>

<!-- Tickets Table -->
<section class="glass panel squircle" style="padding:var(--sp-4);overflow-x:auto">
  <table class="table" id="issuesTable" style="width:100%;">
    <thead>
      <tr>
        <th style="min-width:140px;">Ticket ID</th>
        <th style="min-width:130px;">หมวดหมู่</th>
        <th style="min-width:240px;">หัวข้อปัญหา</th>
        <th style="min-width:120px;">ยอดเงินที่เกี่ยวข้อง</th>
        <th style="min-width:110px;">ความเร่งด่วน</th>
        <th style="min-width:120px;">สถานะ</th>
        <th style="min-width:160px;">ผู้แจ้ง</th>
        <th style="min-width:130px;">ผู้ดูแลเคส</th>
        <th style="min-width:130px;">วันที่แจ้ง</th>
        <th style="min-width:100px;text-align:right;">การจัดการ</th>
      </tr>
    </thead>
    <tbody>
      <tr><td colspan="10" class="muted" style="text-align:center;padding:32px;">กำลังโหลดรายการ...</td></tr>
    </tbody>
  </table>
</section>

<!-- Detail & Action Room Modal Template -->
<div id="ticketModalContainer"></div>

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

let currentStatusFilter = '';
let currentMoneyOnly = false;
let currentTicketData = null;

const CATEGORY_MAP = {
  money: { label: 'เรื่องเงิน/การชำระ', badge: 'ticket-badge-money', icon: '💰' },
  order: { label: 'คำสั่งซื้อ/จัดส่ง', badge: 'ticket-badge-order', icon: '📦' },
  account: { label: 'ยืนยันตัวตน/บัญชี', badge: 'ticket-badge-account', icon: '👤' },
  listing: { label: 'สินค้า/ประกาศ', badge: 'badge-ghost', icon: '🏷️' },
  fraud: { label: 'รายงานทุจริต', badge: 'ticket-badge-money', icon: '⚠️' },
  technical: { label: 'ระบบ/บั๊ก', badge: 'badge-ghost', icon: '⚙️' },
  other: { label: 'อื่นๆ', badge: 'badge-ghost', icon: '📝' }
};

const STATUS_MAP = {
  open: { label: 'รอตรวจสอบ', badge: 'info', icon: '⏳' },
  investigating: { label: 'กำลังตรวจสอบ', badge: 'warning', icon: '🔍' },
  waiting_user: { label: 'รอข้อมูลผู้ใช้', badge: 'warning', icon: '💬' },
  resolved: { label: 'แก้ไขเสร็จสิ้น', badge: 'success', icon: '✅' },
  closed: { label: 'ปิดเคสเรียบร้อย', badge: 'muted', icon: '🔒' },
  rejected: { label: 'ปฏิเสธคำร้อง', badge: 'danger', icon: '❌' }
};

const PRIORITY_MAP = {
  urgent: { label: 'ด่วนที่สุด', badge: 'danger', icon: '🔴' },
  high: { label: 'สูง', badge: 'danger', icon: '🟠' },
  medium: { label: 'ปานกลาง', badge: 'warning', icon: '🟡' },
  low: { label: 'ต่ำ', badge: 'muted', icon: '⚪' }
};

function setFilterStatus(status) {
  currentStatusFilter = status;
  document.querySelectorAll('.filter-btn[data-status]').forEach(btn => {
    if (btn.getAttribute('data-status') === status) {
      btn.className = 'btn btn-sm btn-primary filter-btn';
    } else {
      btn.className = 'btn btn-sm btn-ghost filter-btn';
    }
  });
  loadTickets();
}

function toggleMoneyOnly(btn) {
  currentMoneyOnly = !currentMoneyOnly;
  if (currentMoneyOnly) {
    btn.className = 'btn btn-sm btn-danger filter-btn';
    btn.style.boxShadow = '0 0 12px rgba(239,68,68,0.5)';
  } else {
    btn.className = 'btn btn-sm btn-ghost filter-btn';
    btn.style.boxShadow = 'none';
  }
  loadTickets();
}

async function loadTickets() {
  const tbody = document.querySelector('#issuesTable tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="muted" style="text-align:center;padding:32px;">กำลังดึงข้อมูลเคส...</td></tr>';

  try {
    const priority = document.getElementById('priorityFilter').value;
    const assigned = document.getElementById('assignedFilter').value;
    const q = document.getElementById('searchInput').value.trim();

    let url = `/issues?1=1`;
    if (currentStatusFilter) url += `&status=${encodeURIComponent(currentStatusFilter)}`;
    if (currentMoneyOnly) url += `&money_only=1`;
    if (priority) url += `&priority=${encodeURIComponent(priority)}`;
    if (assigned) url += `&assigned_to=${encodeURIComponent(assigned)}`;
    if (q) url += `&q=${encodeURIComponent(q)}`;

    const res = await BelugaAPI.get(url);
    if (!res || !res.tickets) {
      tbody.innerHTML = '<tr><td colspan="10" class="muted" style="text-align:center;padding:32px;">ไม่สามารถโหลดข้อมูลได้</td></tr>';
      return;
    }

    // Update metrics
    if (res.metrics) {
      document.getElementById('metricMoneyOpen').textContent = res.metrics.money_open || 0;
      document.getElementById('metricTotalOpen').textContent = res.metrics.total_open || 0;
      document.getElementById('metricUrgentOpen').textContent = res.metrics.urgent_open || 0;
      document.getElementById('metricAssignedMe').textContent = res.metrics.assigned_to_me || 0;
      document.getElementById('metricResolvedToday').textContent = res.metrics.resolved_today || 0;
    }

    if (res.tickets.length === 0) {
      tbody.innerHTML = '<tr><td colspan="10" class="muted" style="text-align:center;padding:32px;">ไม่มีรายการเคสตามเงื่อนไขที่เลือก</td></tr>';
      return;
    }

    tbody.innerHTML = '';
    res.tickets.forEach(t => {
      const row = document.createElement('tr');
      if (t.priority === 'urgent' && ['open', 'investigating'].includes(t.status)) {
        row.style.background = 'rgba(239,68,68,0.06)';
      }

      const catInfo = CATEGORY_MAP[t.category] || CATEGORY_MAP.other;
      const statusInfo = STATUS_MAP[t.status] || { label: t.status, badge: 'muted', icon: '•' };
      const prioInfo = PRIORITY_MAP[t.priority] || PRIORITY_MAP.medium;

      const userDisplayName = (t.user_first_name || t.user_last_name)
        ? `${t.user_first_name || ''} ${t.user_last_name || ''}`.trim()
        : (t.user_email || 'ไม่ระบุชื่อ');

      const staffName = (t.assigned_first_name || t.assigned_last_name)
        ? `${t.assigned_first_name || ''} ${t.assigned_last_name || ''}`.trim()
        : '<span class="muted" style="font-size:12px;">⏳ ยังไม่มอบหมาย</span>';

      const disputedAmt = (t.disputed_amount && Number(t.disputed_amount) > 0)
        ? `<strong style="color:#f87171;font-size:14px;">฿${Number(t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong>`
        : '<span class="muted">—</span>';

      const dateStr = new Date(t.created_at).toLocaleDateString('th-TH', {
        day: '2-digit', month: 'short', year: '2-digit', hour: '2-digit', minute: '2-digit'
      });

      row.innerHTML = `
        <td>
          <strong style="font-size:13px;font-family:monospace;letter-spacing:0.5px;color:#93c5fd;">#${BelugaSecurity.escape(t.ticket_no)}</strong>
          ${t.payment_id ? `<br><small class="badge ticket-badge-money" style="font-size:10px;padding:1px 6px;">PMT #${t.payment_id}</small>` : ''}
          ${t.order_id ? `<br><small class="badge ticket-badge-order" style="font-size:10px;padding:1px 6px;">ORD #${t.order_id}</small>` : ''}
        </td>
        <td>
          <span class="badge ${catInfo.badge}" style="font-size:11px;">${catInfo.icon} ${catInfo.label}</span>
        </td>
        <td>
          <div style="font-weight:700;font-size:14px;color:#f8fafc;max-width:320px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            ${BelugaSecurity.escape(t.subject)}
          </div>
          <div class="muted" style="font-size:12px;max-width:320px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            ${BelugaSecurity.escape(t.description)}
          </div>
          ${t.comment_count > 0 ? `<small class="muted" style="font-size:11px;">💬 ${t.comment_count} ข้อความตอบกลับ</small>` : ''}
        </td>
        <td>${disputedAmt}</td>
        <td>
          <span class="badge ${prioInfo.badge}" style="font-size:11px;">${prioInfo.icon} ${prioInfo.label}</span>
        </td>
        <td>
          <span class="badge ${statusInfo.badge}" style="font-size:11px;">${statusInfo.icon} ${statusInfo.label}</span>
        </td>
        <td>
          <div style="font-size:13px;font-weight:600;">${BelugaSecurity.escape(userDisplayName)}</div>
          <div class="muted" style="font-size:11px;">${BelugaSecurity.escape(t.user_email || '')}</div>
          ${t.user_phone ? `<div class="muted" style="font-size:11px;">📞 ${BelugaSecurity.escape(t.user_phone)}</div>` : ''}
        </td>
        <td>${staffName}</td>
        <td class="muted" style="font-size:12px;">${dateStr}</td>
        <td style="text-align:right;">
          <button class="btn btn-sm btn-primary" onclick="openActionRoom(${t.id})" style="padding:5px 12px;font-weight:700;">
            จัดการเคส ›
          </button>
        </td>
      `;
      tbody.appendChild(row);
    });

  } catch (err) {
    console.error(err);
    tbody.innerHTML = `<tr><td colspan="10" class="muted" style="text-align:center;padding:32px;color:#f87171;">เกิดข้อผิดพลาด: ${BelugaSecurity.escape(err.message)}</td></tr>`;
  }
}

// -------------------------------------------------------------
// ACTION ROOM (Detail & Dispute Center Modal)
// -------------------------------------------------------------
async function openActionRoom(ticketId) {
  try {
    const res = await BelugaAPI.get(`/issues/detail?id=${ticketId}`);
    if (!res || !res.ticket) {
      BelugaToast.error('ไม่พบข้อมูล Ticket นี้');
      return;
    }
    currentTicketData = res;
    renderActionRoomModal(res);
  } catch (err) {
    BelugaToast.error('โหลดข้อมูลเคสไม่สำเร็จ: ' + err.message);
  }
}

function renderActionRoomModal(data) {
  const t = data.ticket;
  const p = data.payment;
  const o = data.order;
  const rep = data.reporter;
  const comments = data.comments || [];
  const staffList = data.staff_list || [];

  const catInfo = CATEGORY_MAP[t.category] || CATEGORY_MAP.other;
  const statusInfo = STATUS_MAP[t.status] || { label: t.status, badge: 'muted', icon: '•' };
  const prioInfo = PRIORITY_MAP[t.priority] || PRIORITY_MAP.medium;

  const repName = (rep && (rep.first_name || rep.last_name))
    ? `${rep.first_name || ''} ${rep.last_name || ''}`.trim()
    : (rep ? rep.email : 'ไม่ระบุ');

  // Staff options
  const staffOptions = staffList.map(s => {
    const sName = `${s.first_name} ${s.last_name} (${s.role_name})`;
    const selected = (t.assigned_to == s.id) ? 'selected' : '';
    return `<option value="${s.id}" ${selected}>${sName}</option>`;
  }).join('');

  // Linked payment info HTML
  let paymentHtml = '';
  if (p) {
    paymentHtml = `
      <div class="panel mb-3" style="padding:14px;border:1px solid rgba(239,68,68,0.3);background:rgba(239,68,68,0.04);border-radius:10px;">
        <div class="row spread" style="align-items:center;">
          <strong style="color:#dc2626;font-size:14px;font-weight:800;">💳 รายการชำระเงินที่เกี่ยวข้อง (#${BelugaSecurity.escape(p.payment_no)})</strong>
          <span class="badge ${p.status === 'paid' ? 'success' : (p.status === 'refunded' ? 'muted' : 'warning')}">${p.status}</span>
        </div>
        <div style="font-size:13px;margin-top:6px;color:#1e293b;line-height:1.6;">
          <div>ยอดที่ชำระ: <strong style="color:#0f172a;font-size:15px;">฿${Number(p.amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong></div>
          <div>แพ็กเกจ: <strong style="color:#0f172a;">${BelugaSecurity.escape(p.package_name || '—')}</strong></div>
          <div>ช่องทาง: <strong style="color:#0f172a;">${BelugaSecurity.escape(p.method)}</strong> | อ้างอิง: <strong style="color:#0f172a;">${BelugaSecurity.escape(p.reference_no || 'ไม่มี')}</strong></div>
        </div>
        <div class="row mt-2" style="gap:8px;">
          ${p.slip_path ? `
            <a href="${BASE_URL}/api/payments/proof?payment_id=${p.id}" target="_blank" class="btn btn-sm btn-ghost" style="font-size:12px;padding:4px 10px;border:1px solid #cbd5e1;background:#fff;">
              🔍 ดูสลิปที่แนบมา
            </a>
          ` : '<span class="muted" style="font-size:12px;">(ไม่มีไฟล์สลิปใน payment)</span>'}
        </div>
      </div>
    `;
  }

  // Linked order info HTML
  let orderHtml = '';
  if (o) {
    orderHtml = `
      <div class="panel mb-3" style="padding:14px;border:1px solid rgba(59,130,246,0.3);background:rgba(59,130,246,0.04);border-radius:10px;">
        <div class="row spread" style="align-items:center;">
          <strong style="color:#2563eb;font-size:14px;font-weight:800;">📦 คำสั่งซื้อที่เกี่ยวข้อง (#${BelugaSecurity.escape(o.order_no)})</strong>
          <span class="badge info">${o.fulfillment_status}</span>
        </div>
        <div style="font-size:13px;margin-top:6px;color:#1e293b;line-height:1.6;">
          <div>สินค้า: <strong style="color:#0f172a;">${BelugaSecurity.escape(o.listing_title || '—')}</strong></div>
          <div>ยอดเงินรวม: <strong style="color:#0f172a;font-size:15px;">฿${Number(o.total_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</strong></div>
          <div>ผู้ซื้อ: ${BelugaSecurity.escape(o.buyer_first_name || '')} (${BelugaSecurity.escape(o.buyer_email || '')})</div>
          <div>ผู้ขาย: ${BelugaSecurity.escape(o.seller_first_name || '')} (${BelugaSecurity.escape(o.seller_email || '')})</div>
        </div>
      </div>
    `;
  }

  // Attached proof image from ticket
  let proofHtml = '';
  if (t.proof_image) {
    proofHtml = `
      <div class="glass panel mb-3" style="padding:12px;border-radius:10px;">
        <div style="font-size:12px;font-weight:700;color:#94a3b8;margin-bottom:6px;">📎 หลักฐานที่แนบมาพร้อมรายงาน:</div>
        <a href="${BASE_URL}/api/issues/file?id=${t.id}&type=proof" target="_blank" class="btn btn-sm btn-ghost" style="border:1px solid rgba(255,255,255,0.2);display:inline-flex;align-items:center;gap:6px;">
          <span>📄</span> เปิดดูหลักฐาน / สลิป
        </a>
      </div>
    `;
  }

  // Comments thread HTML
  let commentsHtml = '';
  if (comments.length === 0) {
    commentsHtml = '<p class="muted" style="text-align:center;padding:16px;font-size:13px;">ยังไม่มีข้อความตอบกลับในเคสนี้</p>';
  } else {
    comments.forEach(c => {
      const isInternal = c.is_internal == 1;
      const isAdmin = c.is_admin == 1;
      const bubbleClass = isInternal ? 'internal-msg' : (isAdmin ? 'admin-msg' : 'user-msg');
      const authorTitle = isInternal
        ? '🔒 [Internal Staff Note] ' + (c.first_name || 'เจ้าหน้าที่')
        : (isAdmin ? '🛡️ แอดมิน: ' + (c.first_name || 'เจ้าหน้าที่') : '👤 ผู้แจ้ง: ' + (c.first_name || repName));

      const timeStr = new Date(c.created_at).toLocaleDateString('th-TH', {
        day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'
      });

      commentsHtml += `
        <div class="chat-bubble ${bubbleClass}">
          <div style="font-size:11px;font-weight:700;opacity:0.85;margin-bottom:4px;display:flex;justify-content:space-between;">
            <span>${BelugaSecurity.escape(authorTitle)}</span>
            <span>${timeStr}</span>
          </div>
          <div style="white-space:pre-wrap;word-break:break-word;">${BelugaSecurity.escape(c.message)}</div>
          ${c.attachment_path ? `
            <div style="margin-top:6px;">
              <a href="${BASE_URL}/api/issues/file?id=${c.id}&type=comment" target="_blank" class="btn btn-sm btn-ghost" style="padding:2px 8px;font-size:11px;border:1px solid rgba(255,255,255,0.2);">
                📎 ดูไฟล์แนบ
              </a>
            </div>
          ` : ''}
        </div>
      `;
    });
  }

  // Modal content
  const content = `
    <div style="display:flex;flex-direction:column;gap:16px;">
      <!-- Header Info -->
      <div class="row spread mb-3" style="align-items:flex-start;flex-wrap:wrap;gap:10px;">
        <div>
          <div class="row" style="gap:8px;align-items:center;">
            <strong style="font-size:18px;color:#0284c7;font-family:monospace;font-weight:800;">#${BelugaSecurity.escape(t.ticket_no)}</strong>
            <span class="badge ${catInfo.badge}">${catInfo.icon} ${catInfo.label}</span>
            <span class="badge ${prioInfo.badge}">${prioInfo.icon} ${prioInfo.label}</span>
            <span class="badge ${statusInfo.badge}">${statusInfo.icon} ${statusInfo.label}</span>
          </div>
          <h3 style="margin:8px 0 2px 0;font-size:18px;font-weight:800;color:#0f172a;">${BelugaSecurity.escape(t.subject)}</h3>
          <div class="muted" style="font-size:12px;color:#64748b;">แจ้งโดย: <strong style="color:#0f172a;">${BelugaSecurity.escape(repName)}</strong> (${BelugaSecurity.escape(rep.email || '')}) ${rep.phone ? '• 📞 ' + BelugaSecurity.escape(rep.phone) : ''}</div>
        </div>
        ${t.disputed_amount && Number(t.disputed_amount) > 0 ? `
          <div style="text-align:right;">
            <div class="muted" style="font-size:11px;color:#64748b;">ยอดเงินที่เกี่ยวข้อง:</div>
            <div style="font-size:24px;font-weight:800;color:#dc2626;">฿${Number(t.disputed_amount).toLocaleString('th-TH', {minimumFractionDigits: 2})}</div>
          </div>
        ` : ''}
      </div>

      <!-- Problem Description Box -->
      <div class="panel mb-3" style="padding:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
        <div style="font-size:12px;font-weight:700;color:#64748b;margin-bottom:4px;">รายละเอียดปัญหาที่ระบุ:</div>
        <div style="font-size:14px;line-height:1.6;color:#1e293b;white-space:pre-wrap;">${BelugaSecurity.escape(t.description)}</div>
      </div>

      ${proofHtml}
      ${paymentHtml}
      ${orderHtml}

      <!-- Admin Control & Action Panel -->
      <div class="glass panel mb-4" style="padding:16px;background:rgba(15,23,42,0.85);border:1px solid rgba(255,255,255,0.15);border-radius:12px;">
        <div style="font-weight:800;font-size:14px;color:#38bdf8;margin-bottom:12px;display:flex;align-items:center;gap:6px;">
          <span>⚡</span> ศูนย์ปฏิบัติการและจัดการข้อพิพาท (Dispute Action Room)
        </div>

        <div class="row spread mb-3" style="flex-wrap:wrap;gap:12px;">
          <!-- Assign Staff -->
          <div style="flex:1;min-width:220px;">
            <label style="font-size:12px;font-weight:700;color:#e2e8f0 !important;display:block;margin-bottom:6px;">👤 ผู้ดูแลรับผิดชอบเคส:</label>
            <div class="row" style="gap:6px;">
              <select id="actionAssignStaff" class="input" style="padding:6px 10px;height:36px;font-size:13px;flex:1;background:#1e293b;color:#f8fafc;border:1px solid #475569;border-radius:6px;">
                <option value="">-- ยังไม่มอบหมาย --</option>
                ${staffOptions}
              </select>
              <button class="btn btn-sm btn-ghost" onclick="assignStaff(${t.id})" style="color:#fff !important;background:rgba(255,255,255,0.12) !important;border:1px solid rgba(255,255,255,0.3) !important;height:36px;">บันทึก</button>
            </div>
          </div>

          <!-- Quick Status Change -->
          <div style="flex:1.5;min-width:260px;">
            <label style="font-size:12px;font-weight:700;color:#e2e8f0 !important;display:block;margin-bottom:6px;">⚡ ปรับสถานะเคสทันที:</label>
            <div class="row" style="gap:6px;flex-wrap:wrap;">
              <button class="btn btn-sm" onclick="updateStatus(${t.id}, 'investigating')" style="color:#fff !important;background:#334155;border:1px solid #475569;">🔍 กำลังตรวจสอบ</button>
              <button class="btn btn-sm" onclick="updateStatus(${t.id}, 'waiting_user')" style="color:#fff !important;background:#334155;border:1px solid #475569;">💬 รอข้อมูลผู้ใช้</button>
              <button class="btn btn-sm btn-primary" onclick="updateStatus(${t.id}, 'resolved')" style="background:#059669;border-color:#059669;">✅ แก้ไขเสร็จสิ้น</button>
              <button class="btn btn-sm btn-danger" onclick="updateStatus(${t.id}, 'closed')" style="background:#dc2626;border-color:#dc2626;">🔒 ปิดเคส</button>
            </div>
          </div>
        </div>

        <!-- Financial Actions (If permitted) -->
        ${data.can_money_approve ? `
          <div style="border-top:1px solid rgba(255,255,255,0.15);padding-top:12px;margin-top:12px;">
            <label style="font-size:12px;font-weight:800;color:#fca5a5 !important;display:block;margin-bottom:8px;">
              💰 การดำเนินการทางการเงิน (Financial Actions):
            </label>
            <div class="row" style="gap:8px;flex-wrap:wrap;">
              ${p && ['pending', 'pending_verification', 'processing'].includes(p.status) ? `
                <button class="btn btn-sm btn-primary" onclick="executeApprovePayment(${t.id}, ${p.id}, ${p.amount})" style="background:#10b981;border-color:#10b981;box-shadow:0 0 10px rgba(16,185,129,0.3);font-weight:700;">
                  ✓ อนุมัติการชำระเงินทันที (ยอด ฿${Number(p.amount).toLocaleString('th-TH')})
                </button>
              ` : ''}

              <button class="btn btn-sm btn-danger" onclick="executeRefundModal(${t.id}, ${Number(t.disputed_amount || (p ? p.amount : 0))})" style="font-weight:700;">
                💸 ดำเนินการคืนเงิน (Refund)
              </button>

              <button class="btn btn-sm btn-ghost" onclick="executeRejectRefund(${t.id})" style="border:1px solid rgba(239,68,68,0.5);color:#fca5a5 !important;background:rgba(239,68,68,0.1) !important;">
                ✕ ปฏิเสธการคืนเงิน
              </button>
            </div>
          </div>
        ` : ''}
      </div>

      <!-- Comments Thread -->
      <div style="margin-top:8px;">
        <h4 style="margin:0 0 12px 0;font-size:15px;font-weight:800;color:#0f172a;">ประวัติการสนทนา &amp; บันทึกเจ้าหน้าที่:</h4>
        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
          ${commentsHtml}
        </div>

        <!-- Add Reply Form -->
        <div class="panel" style="padding:14px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:10px;">
          <textarea id="replyMessageInput" class="input" rows="3" placeholder="พิมพ์ข้อความตอบกลับผู้ใช้ หรือบันทึกโน้ตภายในสำหรับทีม..." style="width:100%;font-size:13px;background:#fff;color:#0f172a;border:1px solid #cbd5e1;border-radius:6px;padding:8px 10px;"></textarea>
          <div class="row spread mt-2" style="align-items:center;flex-wrap:wrap;gap:8px;">
            <label style="font-size:12px;color:#b45309;font-weight:700;display:flex;align-items:center;gap:6px;cursor:pointer;">
              <input type="checkbox" id="replyIsInternal">
              <span>🔒 บันทึกเป็น Internal Note (เห็นเฉพาะเจ้าหน้าที่ ลูกค้าไม่เห็น)</span>
            </label>
            <button class="btn btn-sm btn-primary" onclick="sendReply(${t.id})">
              ส่งข้อความตอบกลับ ›
            </button>
          </div>
        </div>
      </div>
    </div>
  `;

  BelugaPopup.open({
    title: `📋 จัดการเคส: #${t.ticket_no}`,
    size: 'popup-xl',
    content: content,
    confirmLabel: 'ปิดหน้าต่าง',
    onConfirm: () => {
      loadTickets();
    }
  });
}

// -------------------------------------------------------------
// ACTION HANDLERS
// -------------------------------------------------------------
async function assignStaff(ticketId) {
  const staffId = document.getElementById('actionAssignStaff').value;
  try {
    await BelugaAPI.post('/issues/assign', {
      issue_id: ticketId,
      assigned_to: staffId
    });
    BelugaToast.success('มอบหมายเคสเรียบร้อยแล้ว');
    openActionRoom(ticketId);
  } catch (err) {
    BelugaToast.error('เกิดข้อผิดพลาด: ' + err.message);
  }
}

async function updateStatus(ticketId, newStatus) {
  const note = prompt('ระบุบันทึกหรือข้อความแจ้งผู้ใช้ (ถ้ามี):', '');
  if (note === null) return; // User cancelled prompt

  try {
    await BelugaAPI.post('/issues/status', {
      issue_id: ticketId,
      status: newStatus,
      admin_reply: note
    });
    BelugaToast.success('อัปเดตสถานะเป็น ' + (STATUS_MAP[newStatus]?.label || newStatus) + ' เรียบร้อย');
    openActionRoom(ticketId);
  } catch (err) {
    BelugaToast.error('เกิดข้อผิดพลาด: ' + err.message);
  }
}

async function sendReply(ticketId) {
  const msgInput = document.getElementById('replyMessageInput');
  const msg = msgInput.value.trim();
  const isInternal = document.getElementById('replyIsInternal').checked;

  if (!msg) {
    BelugaToast.error('กรุณากรอกข้อความตอบกลับ');
    return;
  }

  try {
    await BelugaAPI.post('/issues/comment', {
      issue_id: ticketId,
      message: msg,
      is_internal: isInternal ? 1 : 0
    });
    BelugaToast.success(isInternal ? 'บันทึก Internal Note เรียบร้อย' : 'ส่งข้อความตอบกลับผู้ใช้แล้ว');
    openActionRoom(ticketId);
  } catch (err) {
    BelugaToast.error('เกิดข้อผิดพลาด: ' + err.message);
  }
}

async function executeApprovePayment(ticketId, paymentId, amount) {
  BelugaPopup.confirm({
    title: 'ยืนยันอนุมัติการชำระเงิน?',
    message: `ต้องการอนุมัติรายการชำระเงิน ยอด ฿${Number(amount).toLocaleString('th-TH', {minimumFractionDigits: 2})} และปิดเคสนี้ใช่หรือไม่?`,
    onConfirm: async () => {
      try {
        const res = await BelugaAPI.post('/issues/money-action', {
          issue_id: ticketId,
          action: 'approve_payment',
          verified_amount: amount
        });
        BelugaToast.success(res.message || 'อนุมัติการชำระเงินเรียบร้อยแล้ว');
        openActionRoom(ticketId);
      } catch (err) {
        BelugaToast.error('อนุมัติไม่สำเร็จ: ' + err.message);
      }
    }
  });
}

function executeRefundModal(ticketId, defaultAmount) {
  BelugaPopup.open({
    title: '💸 ดำเนินการคืนเงิน (Process Refund)',
    content: `
      <div class="field" data-required="1">
        <label>จำนวนเงินที่คืน (บาท) *</label>
        <input class="input num" type="number" step="0.01" name="refund_amount" id="modalRefundAmount" required value="${defaultAmount}">
      </div>
      <div class="field" data-required="1">
        <label>เลขอ้างอิงการโอนคืน (เลขสลิปโอนคืนลูกค้า) *</label>
        <input class="input num" name="refund_reference" id="modalRefundRef" required placeholder="เช่น KBANK-REF-88771122">
      </div>
      <div class="field">
        <label>เหตุผล / บันทึกการคืนเงิน</label>
        <textarea class="input" name="reason" id="modalRefundReason" rows="2" placeholder="เช่น คืนเงินเนื่องจากยอดซ้ำ/ลูกค้ายกเลิกคำสั่งซื้อ"></textarea>
      </div>
    `,
    confirmLabel: 'ยืนยันการคืนเงิน',
    onConfirm: async (ov) => {
      const amt = Number(document.getElementById('modalRefundAmount').value);
      const ref = document.getElementById('modalRefundRef').value.trim();
      const reason = document.getElementById('modalRefundReason').value.trim();

      if (!amt || amt <= 0 || !ref) {
        BelugaToast.error('กรุณาระบุจำนวนเงินและเลขอ้างอิงให้ครบถ้วน');
        return;
      }

      try {
        const res = await BelugaAPI.post('/issues/money-action', {
          issue_id: ticketId,
          action: 'refund',
          refund_amount: amt,
          refund_reference: ref,
          reason: reason
        });
        BelugaToast.success(res.message || 'บันทึกการคืนเงินเรียบร้อย');
        openActionRoom(ticketId);
      } catch (err) {
        BelugaToast.error('เกิดข้อผิดพลาด: ' + err.message);
      }
    }
  });
}

async function executeRejectRefund(ticketId) {
  const reason = prompt('ระบุเหตุผลการปฏิเสธการคืนเงิน:', '');
  if (!reason || reason.trim().length < 5) {
    if (reason !== null) BelugaToast.error('กรุณาระบุเหตุผลอย่างน้อย 5 ตัวอักษร');
    return;
  }

  try {
    const res = await BelugaAPI.post('/issues/money-action', {
      issue_id: ticketId,
      action: 'reject_refund',
      reason: reason.trim()
    });
    BelugaToast.success(res.message || 'ปฏิเสธคำขอคืนเงินเรียบร้อย');
    openActionRoom(ticketId);
  } catch (err) {
    BelugaToast.error('เกิดข้อผิดพลาด: ' + err.message);
  }
}

// Auto-check URL query param on page load (e.g. ?id=123)
window.addEventListener('load', () => {
  loadTickets();
  const params = new URLSearchParams(window.location.search);
  const ticketId = params.get('id');
  if (ticketId) {
    openActionRoom(parseInt(ticketId));
  }
});
</script>
</main>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
