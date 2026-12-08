<?php
/**
 * Beluga Quick Report & Helpdesk Widget (Floating Button + Soft Glass Interactive Popup)
 * Features Apple-inspired squircles, frosted soft glass aesthetic, bold high-contrast typography,
 * and a spacious wide layout designed to eliminate scrolling on standard displays.
 */
use Beluga\Core\{Auth, Security, Database};

// Do not render Quick Report floating button or modal inside embedded iframe (prevents duplicate in dashboard)
if (!empty($_GET['embed']) || (isset($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], 'embed=1'))) {
  return;
}

$currentUser = Auth::user();
$isLoggedIn = !empty($currentUser);
$recentPayments = [];

if ($isLoggedIn) {
  try {
    $db = Database::i();
    $recentPayments = $db->all(
      "SELECT id, payment_no, amount, status, created_at
       FROM payments
       WHERE user_id = ?
       ORDER BY created_at DESC
       LIMIT 5",
      [(int)$currentUser['id']]
    );
  } catch (Throwable $e) {
    $recentPayments = [];
  }
}
?>

<style>
/* ==========================================================================
   Apple Soft Glass Aesthetic, Curvature & High-Contrast Typography
   Tailwind CSS compatible classes and Specular Soft Glass styling
   ========================================================================== */
.qr-glass-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.42);
  -webkit-backdrop-filter: blur(28px) saturate(180%);
  backdrop-filter: blur(28px) saturate(180%);
  z-index: 99999;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 16px;
  animation: qrFadeIn 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes qrFadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes qrSpringOpen {
  0% { opacity: 0; transform: scale(0.96) translateY(12px); }
  100% { opacity: 1; transform: scale(1) translateY(0); }
}

.qr-glass-modal {
  background: rgba(255, 255, 255, 0.88) !important;
  -webkit-backdrop-filter: blur(40px) saturate(190%) !important;
  backdrop-filter: blur(40px) saturate(190%) !important;
  border: 1.5px solid rgba(255, 255, 255, 0.9) !important;
  border-radius: 32px !important;
  max-width: 1100px !important;
  width: 95vw !important;
  box-shadow: 0 35px 90px -15px rgba(15, 23, 42, 0.28), 0 0 0 1px rgba(255, 255, 255, 0.8) inset, 0 12px 30px -6px rgba(0, 0, 0, 0.05) !important;
  overflow: hidden !important;
  animation: qrSpringOpen 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards;
  color: #0f172a !important;
  font-family: inherit;
  display: flex;
  flex-direction: column;
}

/* Category Touch Cards (Apple Style Rounded Squircles) */
.qr-cat-card {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 14px;
  border-radius: 16px !important;
  border: 2px solid #cbd5e1;
  background: rgba(255, 255, 255, 0.75);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  color: #0f172a !important;
  font-weight: 900 !important;
  font-size: 14px !important;
  user-select: none;
}
.qr-cat-card:hover {
  background: #ffffff;
  border-color: #64748b;
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
}
.qr-cat-card:active {
  transform: scale(0.97);
}
.qr-cat-card.is-selected {
  border-color: #0284c7 !important;
  background: rgba(240, 249, 255, 0.95) !important;
  color: #0369a1 !important;
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.2) !important;
}

/* 1-Tap Suggestion Pills (Apple Rounded Capsules) */
.qr-tag-pill {
  font-size: 12.5px !important;
  font-weight: 800 !important;
  padding: 4px 12px !important;
  background: rgba(241, 245, 249, 0.95) !important;
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 9999px !important;
  cursor: pointer !important;
  color: #0f172a !important;
  transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1) !important;
  user-select: none !important;
  line-height: 1.2 !important;
}
.qr-tag-pill:hover {
  background: #0284c7 !important;
  color: #ffffff !important;
  border-color: #0284c7 !important;
  transform: translateY(-1.5px) !important;
}
.qr-tag-pill:active {
  transform: scale(0.95) !important;
}

/* Apple Smooth Inputs & High-Contrast Typography */
.qr-label {
  display: block;
  font-size: 14px !important;
  font-weight: 900 !important;
  color: #0f172a !important;
  margin-bottom: 4px;
  letter-spacing: -0.2px;
}
.qr-label-danger {
  display: block;
  font-size: 13.5px !important;
  font-weight: 900 !important;
  color: #991b1b !important;
  margin-bottom: 4px;
  letter-spacing: -0.2px;
}

.qr-input {
  width: 100%;
  height: 40px;
  padding: 0 14px;
  font-size: 14.5px !important;
  font-weight: 700 !important;
  color: #0f172a !important;
  background: rgba(255, 255, 255, 0.92);
  border: 2px solid #cbd5e1 !important;
  border-radius: 14px !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  outline: none;
  box-sizing: border-box;
}
.qr-input:focus {
  background: #ffffff;
  border-color: #0284c7 !important;
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.2) !important;
}
.qr-input::placeholder {
  color: #64748b !important;
  font-weight: 600 !important;
}

.qr-textarea {
  width: 100%;
  padding: 8px 14px;
  font-size: 14px !important;
  font-weight: 700 !important;
  color: #0f172a !important;
  background: rgba(255, 255, 255, 0.92);
  border: 2px solid #cbd5e1 !important;
  border-radius: 14px !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  outline: none;
  resize: vertical;
  line-height: 1.45;
  box-sizing: border-box;
}
.qr-textarea:focus {
  background: #ffffff;
  border-color: #0284c7 !important;
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.2) !important;
}
.qr-textarea::placeholder {
  color: #64748b !important;
  font-weight: 600 !important;
}

/* Apple Rounded Action Buttons (Curved Pills) */
.qr-btn-submit {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 32px !important;
  font-size: 15px !important;
  font-weight: 900 !important;
  background: linear-gradient(180deg, #0284c7 0%, #0369a1 100%) !important;
  color: #ffffff !important;
  border: none;
  border-radius: 9999px !important;
  cursor: pointer;
  box-shadow: 0 8px 22px rgba(2, 132, 199, 0.35), inset 0 1px 1px rgba(255, 255, 255, 0.4) !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  letter-spacing: -0.2px;
}
.qr-btn-submit:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 28px rgba(2, 132, 199, 0.42), inset 0 1px 1px rgba(255, 255, 255, 0.45) !important;
  background: linear-gradient(180deg, #0369a1 0%, #075985 100%) !important;
}
.qr-btn-submit:active {
  transform: scale(0.97);
}

.qr-btn-cancel {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 22px !important;
  font-size: 14px !important;
  font-weight: 800 !important;
  background: rgba(148, 163, 184, 0.16) !important;
  backdrop-filter: blur(12px) !important;
  -webkit-backdrop-filter: blur(12px) !important;
  color: #0f172a !important;
  border: 1.5px solid rgba(148, 163, 184, 0.35) !important;
  border-radius: 9999px !important;
  cursor: pointer;
  transition: all 0.18s ease;
}
.qr-btn-cancel:hover {
  background: rgba(148, 163, 184, 0.28) !important;
  color: #0284c7 !important;
}
.qr-btn-cancel:active {
  transform: scale(0.97);
}

.qr-close-pill {
  background: rgba(15, 23, 42, 0.06) !important;
  border: 1.5px solid rgba(15, 23, 42, 0.12) !important;
  color: #0f172a !important;
  width: 36px;
  height: 36px;
  border-radius: 9999px !important;
  cursor: pointer;
  font-size: 16px !important;
  font-weight: 900 !important;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
  outline: none;
}
.qr-close-pill:hover {
  background: rgba(15, 23, 42, 0.12) !important;
  transform: scale(1.08);
}
.qr-close-pill:active {
  transform: scale(0.95);
}

/* Custom Sleek Scrollbar */
#qrBodyScroll::-webkit-scrollbar {
  width: 6px;
}
#qrBodyScroll::-webkit-scrollbar-track {
  background: transparent;
}
#qrBodyScroll::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 9999px;
}
#qrBodyScroll::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* 2-Column Responsive Layout for Wide No-Scroll Popup */
.qr-grid-layout {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: 22px;
  align-items: stretch;
}

.qr-contact-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 22px;
  align-items: start;
}

@media (max-width: 900px) {
  .qr-grid-layout {
    grid-template-columns: 1fr;
    gap: 16px;
  }
}

@media (max-width: 768px) {
  .qr-contact-grid {
    grid-template-columns: 1fr !important;
    gap: 18px !important;
  }
}

@keyframes qrMobileSlideUp {
  0% { transform: translateY(100%); opacity: 0; }
  100% { transform: translateY(0); opacity: 1; }
}

.qr-mobile-drag-handle {
  display: none;
}

@media (max-width: 768px) {
  #belugaFabWrapper {
    display: none !important;
  }

  .qr-glass-backdrop {
    align-items: flex-end !important;
    justify-content: center !important;
    padding: 0 !important;
  }

  .qr-glass-modal {
    width: 100vw !important;
    max-width: 100vw !important;
    max-height: 90vh !important;
    border-radius: 26px 26px 0 0 !important;
    border-bottom: none !important;
    border-left: none !important;
    border-right: none !important;
    animation: qrMobileSlideUp 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
  }

  .qr-mobile-drag-handle {
    display: block !important;
    width: 44px;
    height: 5px;
    border-radius: 9999px;
    background: #cbd5e1;
    margin: 10px auto 4px;
    cursor: pointer;
  }

  .qr-modal-header {
    padding: 10px 16px !important;
  }

  .qr-modal-title {
    font-size: 16px !important;
  }

  .qr-modal-subtitle {
    display: none !important;
  }

  .qr-guest-grid {
    grid-template-columns: 1fr !important;
    gap: 8px !important;
  }

  #qrBodyScroll {
    padding: 10px 16px 30px !important;
    max-height: calc(90vh - 120px) !important;
  }
}
</style>

<!-- Quick Report Floating Action Button (Bottom Right) -->
<div id="belugaFabWrapper" style="position:fixed;bottom:24px;right:24px;z-index:9990;display:flex;flex-direction:column;align-items:flex-end;gap:8px;">
  <!-- Tooltip Bubble -->
  <div id="belugaFabTooltip" style="background:#0f172a;color:#fff;padding:7px 16px;border-radius:20px;font-size:13px;font-weight:800;box-shadow:0 8px 22px rgba(0,0,0,0.3);display:none;align-items:center;gap:8px;border:1.5px solid rgba(255,255,255,0.22);animation:qrFadeIn 0.2s ease;">
    <span>🚨 มีปัญหาเรื่องเงินหรือการใช้งาน?</span>
    <span style="color:#38bdf8;font-weight:900;">คลิกแจ้งด่วน</span>
  </div>

  <button type="button" id="btnQuickReportFab" onclick="BelugaQuickReport.open()" aria-label="ศูนย์ช่วยเหลือและแจ้งปัญหาด่วน"
          style="display:flex;align-items:center;gap:11px;background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);color:#fff;border:2px solid rgba(255,255,255,0.35);padding:12px 24px;border-radius:9999px;font-size:15px;font-weight:900;cursor:pointer;box-shadow:0 12px 32px rgba(15,23,42,0.45), 0 0 20px rgba(56,189,248,0.3);transition:all 0.25s cubic-bezier(0.16, 1, 0.3, 1);">
    <!-- Pulsing Live Dot -->
    <span style="position:relative;display:flex;height:12px;width:12px;">
      <span style="animation:ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;position:absolute;display:inline-flex;height:100%;width:100%;border-radius:9999px;background:#ef4444;opacity:0.75;"></span>
      <span style="position:relative;display:inline-flex;border-radius:9999px;height:12px;width:12px;background:#ef4444;"></span>
    </span>
    <span style="font-size:18px;">🚨</span>
    <span class="fab-label" style="letter-spacing:-0.2px;">แจ้งปัญหา &amp; ช่วยเหลือ</span>
  </button>
</div>

<!-- Quick Report Soft Glass Modal Popup -->
<div id="belugaQuickReportModal" class="qr-glass-backdrop" onclick="if(event.target===this)BelugaQuickReport.close()">
  <div class="qr-glass-modal">
    <div class="qr-mobile-drag-handle" onclick="BelugaQuickReport.close()"></div>
    
    <!-- Seamless Apple Soft Glass Header -->
    <div class="qr-modal-header" style="background:rgba(255,255,255,0.76);backdrop-filter:blur(28px) saturate(190%);-webkit-backdrop-filter:blur(28px) saturate(190%);padding:14px 24px;display:flex;align-items:center;justify-content:space-between;border-bottom:1.5px solid rgba(226,232,240,0.85);box-shadow:0 4px 20px rgba(0,0,0,0.02);">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:42px;height:42px;border-radius:14px;background:rgba(239,68,68,0.12);border:2px solid rgba(239,68,68,0.25);display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 4px 14px rgba(239,68,68,0.15);">
          🚨
        </div>
        <div>
          <h3 class="qr-modal-title text-lg md:text-xl font-black text-slate-900 tracking-tight" style="margin:0;font-size:19px;font-weight:900;color:#0f172a;letter-spacing:-0.3px;">ศูนย์ช่วยเหลือ &amp; แจ้งปัญหาด่วน (Express Helpdesk)</h3>
          <p class="qr-modal-subtitle text-xs md:text-sm font-bold text-slate-700 mt-0.5" style="margin:2px 0 0;font-size:13px;font-weight:700;color:#334155;">ทีมงานแอดมินและการเงินพร้อมดูแลและแก้ไขเคสให้โดยเร็ว ตลอด 24 ชม.</p>
        </div>
      </div>
      <button type="button" onclick="BelugaQuickReport.close()" aria-label="ปิดหน้าต่าง" class="qr-close-pill">
        ✕
      </button>
    </div>

    <!-- Apple iOS Segmented Control Pill Bar -->
    <div style="padding:10px 24px 2px;">
      <div style="display:flex;background:rgba(226, 232, 240, 0.65);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);padding:4px;border-radius:9999px;gap:6px;border:1.5px solid rgba(255, 255, 255, 0.95);box-shadow:inset 0 1px 3px rgba(0,0,0,0.06);">
        <button type="button" id="tabBtnReport" onclick="BelugaQuickReport.switchTab('report')"
                style="flex:1;padding:8px 18px;border:none;border-radius:9999px;font-size:14px;font-weight:900;cursor:pointer;background:#ffffff;color:#0f172a;box-shadow:0 4px 12px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.04);transition:all 0.2s cubic-bezier(0.16, 1, 0.3, 1);">
          📝 แจ้งปัญหาทันที (Express Ticket)
        </button>
        <button type="button" id="tabBtnContact" onclick="BelugaQuickReport.switchTab('contact')"
                style="flex:1;padding:8px 18px;border:none;border-radius:9999px;font-size:14px;font-weight:900;cursor:pointer;background:transparent;color:#475569;box-shadow:none;transition:all 0.2s cubic-bezier(0.16, 1, 0.3, 1);">
          ⚡ ติดต่อด่วน &amp; คำถามพบบ่อย (Direct Contact)
        </button>
      </div>
    </div>

    <!-- Body Container (Sized generously to prevent scrolling on desktop) -->
    <div id="qrBodyScroll" style="max-height:calc(92vh - 110px);overflow-y:auto;padding:12px 24px 18px;">

      <!-- TAB 1: EXPRESS TICKET FORM (WIDE 2-COLUMN NO-SCROLL LAYOUT) -->
      <div id="tabContentReport">
        <form id="qrReportForm" onsubmit="BelugaQuickReport.submit(event)">
          <div class="qr-grid-layout">
            
            <!-- LEFT COLUMN: Categories, Subject & Details -->
            <div style="display:flex;flex-direction:column;gap:10px;">
              
              <!-- User / Guest Identity Banner -->
              <?php if ($isLoggedIn): ?>
                <div style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1.5px solid #cbd5e1;border-radius:14px;padding:6px 14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                  <div style="font-size:13.5px;">
                    <span style="color:#475569;font-weight:800;">ผู้แจ้ง:</span>
                    <strong style="color:#0f172a;font-weight:900;margin-left:4px;"><?= Security::e(trim(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?: $currentUser['email']) ?></strong>
                    <span style="color:#0369a1;font-weight:900;font-size:11.5px;margin-left:8px;background:#e0f2fe;border:1px solid #bae6fd;padding:2px 8px;border-radius:9999px;">สมาชิกในระบบ</span>
                  </div>
                  <span style="font-size:13px;color:#0f172a;font-weight:800;"><?= Security::e($currentUser['email'] ?? '') ?></span>
                </div>
              <?php else: ?>
                <div style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1.5px solid #cbd5e1;border-radius:14px;padding:8px 14px;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                  <div style="font-size:13.5px;font-weight:900;color:#0f172a;margin-bottom:6px;">👤 ข้อมูลผู้ติดต่อ (ยังไม่ได้เข้าสู่ระบบ):</div>
                  <div class="qr-guest-grid" style="display:grid;grid-template-columns:1fr 1.2fr 1fr;gap:8px;">
                    <input type="text" id="qrGuestName" class="qr-input" placeholder="ชื่อของคุณ" style="height:38px;font-size:13.5px;">
                    <input type="email" id="qrGuestEmail" class="qr-input" placeholder="อีเมลสำหรับตอบกลับ *" required style="height:38px;font-size:13.5px;">
                    <input type="tel" id="qrGuestPhone" class="qr-input" placeholder="เบอร์โทรติดต่อ" style="height:38px;font-size:13.5px;">
                  </div>
                </div>
              <?php endif; ?>

              <!-- Category Selection (Apple Touch Cards 2x2 Grid) -->
              <div>
                <label class="qr-label">เลือกหมวดหมู่ปัญหา: *</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                  <label class="qr-cat-card is-selected" id="catCard_money" onclick="BelugaQuickReport.selectCategory('money')">
                    <input type="radio" name="qrCategory" value="money" checked style="display:none;">
                    <span style="font-size:20px;">💰</span>
                    <span>เรื่องเงิน / สลิปโอน</span>
                  </label>
                  <label class="qr-cat-card" id="catCard_order" onclick="BelugaQuickReport.selectCategory('order')">
                    <input type="radio" name="qrCategory" value="order" style="display:none;">
                    <span style="font-size:20px;">📦</span>
                    <span>คำสั่งซื้อ / แพ็กเกจ</span>
                  </label>
                  <label class="qr-cat-card" id="catCard_account" onclick="BelugaQuickReport.selectCategory('account')">
                    <input type="radio" name="qrCategory" value="account" style="display:none;">
                    <span style="font-size:20px;">👤</span>
                    <span>บัญชี / เข้าระบบ</span>
                  </label>
                  <label class="qr-cat-card" id="catCard_technical" onclick="BelugaQuickReport.selectCategory('technical')">
                    <input type="radio" name="qrCategory" value="technical" style="display:none;">
                    <span style="font-size:20px;">🛠️</span>
                    <span>ระบบขัดข้อง / บั๊ก</span>
                  </label>
                </div>
              </div>

              <!-- Linked Payment Selection & Disputed Amount in Money Category -->
              <div id="qrMoneySection" style="display:grid;grid-template-columns:1fr 140px;gap:8px;">
                <div id="qrPaymentSelectGroup">
                  <label class="qr-label-danger">💳 ผูกรายการชำระเงิน (ถ้ามี):</label>
                  <select id="qrPaymentId" class="qr-input" onchange="BelugaQuickReport.onPaymentSelected(this)"
                          style="border-color:#fca5a5 !important;background:#fff5f5;color:#991b1b !important;font-weight:800;height:40px;font-size:13.5px;">
                    <option value="">-- ไม่ระบุ / เป็นปัญหาทั่วไป --</option>
                    <?php foreach ($recentPayments as $rp): ?>
                      <option value="<?= (int)$rp['id'] ?>" data-amount="<?= (float)$rp['amount'] ?>">
                        #<?= Security::e($rp['payment_no']) ?> (฿<?= number_format((float)$rp['amount'], 2) ?>) - <?= Security::e($rp['status']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div id="qrAmountGroup">
                  <label class="qr-label-danger">ยอดเงิน (บาท):</label>
                  <input type="number" step="0.01" id="qrDisputedAmount" class="qr-input" placeholder="0.00"
                         style="border-color:#fca5a5 !important;background:#fff5f5;color:#991b1b !important;font-size:14.5px !important;font-weight:900;height:40px;text-align:right;">
                </div>
              </div>

              <!-- Quick Suggestion Tags for Fast Topic Selection -->
              <div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                  <label class="qr-label" style="margin-bottom:0;">หัวข้อปัญหา: *</label>
                  <span style="font-size:12px;color:#475569;font-weight:800;">(แตะแท็กเพื่อใส่หัวข้อด่วน)</span>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px;">
                  <button type="button" class="qr-tag-pill" onclick="BelugaQuickReport.fillSubject('โอนเงินแล้วยอดไม่ปรับ / สลิปไม่ผ่าน')">+ สลิปไม่ผ่าน</button>
                  <button type="button" class="qr-tag-pill" onclick="BelugaQuickReport.fillSubject('ซื้อแพ็กเกจแล้วยังไม่ได้สิทธิ์ใช้งาน')">+ สิทธิ์แพ็กเกจ</button>
                  <button type="button" class="qr-tag-pill" onclick="BelugaQuickReport.fillSubject('ต้องการขอคืนเงิน (Refund)')">+ ขอคืนเงิน</button>
                  <button type="button" class="qr-tag-pill" onclick="BelugaQuickReport.fillSubject('ได้รับสินค้าไม่ตรงปก / ผู้ขายไม่ส่งของ')">+ สินค้าไม่ตรงปก</button>
                  <button type="button" class="qr-tag-pill" onclick="BelugaQuickReport.fillSubject('พบปุ่มหรือหน้าเว็บแสดงผลผิดปกติ')">+ บั๊กหน้าเว็บ</button>
                </div>
                <input type="text" id="qrSubject" class="qr-input" placeholder="ระบุหัวข้อปัญหา เช่น โอนเงินแล้วยอดไม่ปรับ..." required>
              </div>

            </div>

            <!-- RIGHT COLUMN: Detailed Description, File Upload & SLA Box -->
            <div style="display:flex;flex-direction:column;gap:10px;justify-content:space-between;">
              
              <!-- Detailed Description Textarea -->
              <div>
                <label class="qr-label">รายละเอียดปัญหาที่เกิดขึ้น: *</label>
                <textarea id="qrDescription" class="qr-textarea" rows="2" style="min-height:72px;height:72px;" placeholder="อธิบายสิ่งที่เกิดขึ้น เช่น โอนเงินเวลาใด เลขออเดอร์ใด หรือสิ่งที่ต้องการให้แอดมินช่วยเหลือ..." required></textarea>
              </div>

              <!-- File Upload Drop Zone (Apple Squircle) -->
              <div>
                <label class="qr-label">📎 แนบสลิปโอนเงิน หรือภาพหน้าจอ:</label>
                <div id="qrDropZone" onclick="document.getElementById('qrProofFile').click()"
                     style="border:2px dashed #94a3b8;background:rgba(255, 255, 255, 0.8);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-radius:16px;padding:10px 14px;text-align:center;cursor:pointer;transition:all 0.2s;">
                  <input type="file" id="qrProofFile" accept="image/*,application/pdf" style="display:none;" onchange="BelugaQuickReport.handleFileSelect(this)">
                  <div id="qrDropPrompt">
                    <span style="font-size:22px;">📁</span>
                    <div style="font-size:13.5px;font-weight:900;color:#0f172a;margin-top:2px;">คลิกเพื่อเลือกไฟล์ หรือลากรูปมาวางที่นี่</div>
                    <div style="font-size:11.5px;color:#475569;font-weight:700;margin-top:1px;">รองรับ JPG, PNG หรือ PDF (ไม่เกิน 8MB)</div>
                  </div>
                  <div id="qrFilePreview" style="display:none;align-items:center;justify-content:center;gap:8px;">
                    <span style="font-size:20px;">📄</span>
                    <span id="qrFileName" style="font-size:13.5px;font-weight:900;color:#0284c7;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:240px;"></span>
                    <button type="button" onclick="event.stopPropagation();BelugaQuickReport.clearFile()"
                            style="background:#fee2e2;color:#dc2626;border:none;border-radius:9999px;padding:4px 12px;font-size:12px;font-weight:900;cursor:pointer;">ลบไฟล์</button>
                  </div>
                </div>
              </div>

              <!-- Current Page Context Tag & SLA Card -->
              <div style="display:flex;flex-direction:column;gap:6px;">
                <div style="background:rgba(240, 253, 244, 0.9);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border:1.5px solid #86efac;border-radius:14px;padding:6px 12px;font-size:12px;color:#14532d;font-weight:800;display:flex;align-items:center;gap:6px;">
                  <span style="font-size:14px;">📍</span>
                  <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    หน้าปัจจุบัน: <strong id="qrCurrentPageUrl" style="font-family:monospace;color:#14532d;font-weight:900;"></strong>
                  </span>
                </div>
                <div style="background:rgba(248, 250, 252, 0.9);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border:1.5px solid #cbd5e1;border-radius:14px;padding:6px 12px;font-size:12px;color:#0f172a;font-weight:800;display:flex;align-items:center;gap:6px;">
                  <span style="font-size:14px;">⚡</span>
                  <span>ทีมงานตอบกลับเฉลี่ยภายใน 5-15 นาที • รับประกันการตรวจสอบทุกเคส</span>
                </div>
              </div>

            </div>

          </div>

          <!-- Bottom Action Buttons Bar (Full Width, Apple Pills) -->
          <div style="display:flex;align-items:center;justify-content:flex-end;gap:12px;margin-top:10px;padding-top:10px;border-top:1.5px solid rgba(203, 213, 225, 0.8);">
            <button type="button" onclick="BelugaQuickReport.close()" class="qr-btn-cancel">
              ยกเลิก
            </button>
            <button type="submit" id="qrSubmitBtn" class="qr-btn-submit">
              <span>🚀</span>
              <span>ส่งรายงานปัญหาด่วน</span>
            </button>
          </div>
        </form>
        </form>

        <!-- Success Message State (Hidden Initially) -->
        <div id="qrSuccessBox" style="display:none;text-align:center;padding:36px 20px;">
          <div style="width:72px;height:72px;background:#dcfce7;border:3px solid #86efac;border-radius:9999px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-size:36px;box-shadow:0 8px 24px rgba(34,197,94,0.25);">
            ✓
          </div>
          <h4 style="margin:0 0 8px 0;font-size:24px;font-weight:900;color:#0f172a;letter-spacing:-0.3px;">ส่งรายงานปัญหาเรียบร้อยแล้ว</h4>
          <p style="margin:0 0 20px 0;font-size:15px;color:#334155;font-weight:700;">เจ้าหน้าที่ฝ่ายการเงินและซัพพอร์ตได้รับข้อมูลแล้ว กำลังดำเนินการตรวจสอบเคสของคุณ</p>
          <div style="background:rgba(255, 255, 255, 0.9);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:2px solid #cbd5e1;border-radius:24px;padding:18px 28px;margin-bottom:26px;display:inline-block;box-shadow:0 4px 16px rgba(0,0,0,0.04);">
            <span style="font-size:14px;color:#475569;font-weight:800;">หมายเลขเคสอ้างอิงของคุณ:</span>
            <div id="qrSuccessTicketNo" style="font-size:26px;font-weight:900;color:#0284c7;font-family:monospace;margin-top:4px;"></div>
          </div>
          <div style="display:flex;justify-content:center;gap:14px;">
            <?php if ($isLoggedIn): ?>
              <a href="<?= BASE_URL ?>/dashboard?section=issues" class="qr-btn-submit" style="text-decoration:none;padding:13px 32px;">
                📋 ดูสถานะเคสของฉัน
              </a>
            <?php endif; ?>
            <button type="button" onclick="BelugaQuickReport.resetAndClose()" class="qr-btn-cancel" style="padding:13px 28px;">
              ปิดหน้าต่าง
            </button>
          </div>
        </div>
      </div>

      <!-- TAB 2: FAST CONTACT & EMERGENCY CHANNELS (WIDE 2-COLUMN) -->
      <div id="tabContentContact" style="display:none;">
        <div class="qr-contact-grid">
          
          <!-- Direct Channels -->
          <div style="display:flex;flex-direction:column;gap:14px;">
            <div style="font-size:16px;font-weight:900;color:#0f172a;margin-bottom:2px;">ช่องทางติดต่อด่วนพิเศษ:</div>
            
            <!-- LINE Official -->
            <a href="https://line.me" target="_blank" rel="noopener noreferrer"
               style="text-decoration:none;display:flex;align-items:center;gap:16px;background:linear-gradient(135deg, #06c755 0%, #05a847 100%);color:#fff;padding:16px 22px;border-radius:24px;box-shadow:0 10px 26px rgba(6,199,85,0.32);transition:transform 0.18s;">
              <span style="font-size:34px;">💬</span>
              <div>
                <strong style="display:block;font-size:17px;font-weight:900;">LINE Official</strong>
                <span style="font-size:14px;opacity:0.95;font-weight:700;">@belugathailand (แอดมินตอบแชทไว)</span>
              </div>
            </a>

            <!-- Emergency Phone -->
            <a href="tel:021234567"
               style="text-decoration:none;display:flex;align-items:center;gap:16px;background:linear-gradient(135deg, #0284c7 0%, #0369a1 100%);color:#fff;padding:16px 22px;border-radius:24px;box-shadow:0 10px 26px rgba(2,132,199,0.32);transition:transform 0.18s;">
              <span style="font-size:34px;">📞</span>
              <div>
                <strong style="display:block;font-size:17px;font-weight:900;">สายด่วนเรื่องเงิน &amp; บัญชี</strong>
                <span style="font-size:14px;opacity:0.95;font-weight:700;">02-123-4567 (ดูแลตลอด 24 ชั่วโมง)</span>
              </div>
            </a>

            <!-- Service Times & Email -->
            <div style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1.5px solid #cbd5e1;border-radius:22px;padding:18px;box-shadow:0 2px 8px rgba(0,0,0,0.03);">
              <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;font-size:14.5px;color:#0f172a;font-weight:800;">
                <span style="font-size:20px;">⏱️</span>
                <span>เวลาทำการฝ่ายการเงิน: <strong style="color:#0f172a;font-weight:900;">เปิดบริการทุกวัน ตลอด 24 ชั่วโมง</strong></span>
              </div>
              <div style="display:flex;align-items:center;gap:10px;font-size:14.5px;color:#0f172a;font-weight:800;">
                <span style="font-size:20px;">📧</span>
                <span>อีเมลศูนย์บริการ: <strong style="color:#0284c7;font-weight:900;">support@beluga.com</strong></span>
              </div>
            </div>
          </div>

          <!-- Frequently Asked Questions (FAQ) -->
          <div>
            <div style="font-size:16px;font-weight:900;color:#0f172a;margin-bottom:12px;">คำถามที่พบบ่อย (FAQ):</div>
            <div style="display:flex;flex-direction:column;gap:10px;">
              <details style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1.5px solid #cbd5e1;border-radius:20px;padding:14px 18px;font-size:14.5px;cursor:pointer;">
                <summary style="font-weight:900;color:#0f172a;">โอนเงินแล้วยอดจะปรับภายในกี่นาที?</summary>
                <p style="margin:10px 0 0;color:#1e293b;font-size:14px;line-height:1.6;font-weight:700;">ระบบตรวจสลิปอัตโนมัติจะปรับยอดภายใน 1–3 นาที หากเกิน 5 นาที สามารถใช้แท็บ "แจ้งปัญหาทันที" เพื่อให้เจ้าหน้าที่ตรวจสอบให้ทันทีครับ</p>
              </details>

              <details style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1.5px solid #cbd5e1;border-radius:20px;padding:14px 18px;font-size:14.5px;cursor:pointer;">
                <summary style="font-weight:900;color:#0f172a;">การขอคืนเงิน (Refund) ใช้เวลาตรวจสอบกี่วัน?</summary>
                <p style="margin:10px 0 0;color:#1e293b;font-size:14px;line-height:1.6;font-weight:700;">เมื่อแจ้งขอคืนเงิน เจ้าหน้าที่ฝ่ายการเงินจะดำเนินการตรวจสอบข้อมูลและโอนคืนเข้าบัญชีเดิมของท่านภายใน 24 ชั่วโมง</p>
              </details>

              <details style="background:rgba(255, 255, 255, 0.85);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1.5px solid #cbd5e1;border-radius:20px;padding:14px 18px;font-size:14.5px;cursor:pointer;">
                <summary style="font-weight:900;color:#0f172a;">หากถูกระงับบัญชีหรือลืมรหัสผ่านต้องทำอย่างไร?</summary>
                <p style="margin:10px 0 0;color:#1e293b;font-size:14px;line-height:1.6;font-weight:700;">สามารถแจ้งผ่านแบบฟอร์มนี้โดยเลือกหมวดหมู่ "บัญชี/เข้าสู่ระบบ" พร้อมระบุอีเมลที่ใช้สมัคร เจ้าหน้าที่จะส่งลิงก์รีเซ็ตรหัสผ่านให้ครับ</p>
              </details>
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>

<script>
// If inside an iframe, remove widget immediately
if (window.self !== window.top) {
  document.getElementById('belugaFabWrapper')?.remove();
  document.getElementById('belugaQuickReportModal')?.remove();
}

window.BelugaQuickReport = (() => {
  const modal = document.getElementById('belugaQuickReportModal');
  const tooltip = document.getElementById('belugaFabTooltip');
  const fabBtn = document.getElementById('btnQuickReportFab');
  let selectedFile = null;

  // Tooltip hover
  if (fabBtn && tooltip) {
    fabBtn.addEventListener('mouseenter', () => tooltip.style.display = 'flex');
    fabBtn.addEventListener('mouseleave', () => tooltip.style.display = 'none');
  }

  // Setup Drag & Drop on file zone
  const dropZone = document.getElementById('qrDropZone');
  if (dropZone) {
    ['dragenter', 'dragover'].forEach(eventName => {
      dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropZone.style.borderColor = '#0284c7';
        dropZone.style.background = '#f0f9ff';
      });
    });
    ['dragleave', 'drop'].forEach(eventName => {
      dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropZone.style.borderColor = '#94a3b8';
        dropZone.style.background = 'rgba(248, 250, 252, 0.85)';
      });
    });
    dropZone.addEventListener('drop', (e) => {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        BelugaQuickReport.setFile(e.dataTransfer.files[0]);
      }
    });
  }

  return {
    open() {
      if (!modal) return;
      const pathEl = document.getElementById('qrCurrentPageUrl');
      if (pathEl) {
        pathEl.textContent = window.location.pathname + window.location.search;
      }
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      this.switchTab('report');
    },

    close() {
      if (!modal) return;
      modal.style.display = 'none';
      document.body.style.overflow = '';
    },

    switchTab(tab) {
      const tabReport = document.getElementById('tabContentReport');
      const tabContact = document.getElementById('tabContentContact');
      const btnReport = document.getElementById('tabBtnReport');
      const btnContact = document.getElementById('tabBtnContact');

      if (tab === 'report') {
        if (tabReport) tabReport.style.display = 'block';
        if (tabContact) tabContact.style.display = 'none';
        if (btnReport) {
          btnReport.style.background = '#ffffff';
          btnReport.style.color = '#0f172a';
          btnReport.style.boxShadow = '0 4px 14px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.04)';
        }
        if (btnContact) {
          btnContact.style.background = 'transparent';
          btnContact.style.color = '#475569';
          btnContact.style.boxShadow = 'none';
        }
      } else {
        if (tabReport) tabReport.style.display = 'none';
        if (tabContact) tabContact.style.display = 'block';
        if (btnContact) {
          btnContact.style.background = '#ffffff';
          btnContact.style.color = '#0f172a';
          btnContact.style.boxShadow = '0 4px 14px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.04)';
        }
        if (btnReport) {
          btnReport.style.background = 'transparent';
          btnReport.style.color = '#475569';
          btnReport.style.boxShadow = 'none';
        }
      }
    },

    selectCategory(cat) {
      const radio = document.querySelector(`input[name="qrCategory"][value="${cat}"]`);
      if (radio) {
        radio.checked = true;
      }

      // Update card visual states
      document.querySelectorAll('.qr-cat-card').forEach(card => {
        card.classList.remove('is-selected');
      });
      const targetCard = document.getElementById(`catCard_${cat}`);
      if (targetCard) {
        targetCard.classList.add('is-selected');
      }

      // Toggle money section
      const moneySection = document.getElementById('qrMoneySection');
      if (moneySection) {
        moneySection.style.display = (cat === 'money') ? 'grid' : 'none';
      }
    },

    onPaymentSelected(select) {
      const opt = select.options[select.selectedIndex];
      const amountInput = document.getElementById('qrDisputedAmount');
      if (opt && opt.dataset.amount && amountInput) {
        amountInput.value = opt.dataset.amount;
      }
    },

    fillSubject(text) {
      const subjectInput = document.getElementById('qrSubject');
      if (subjectInput) {
        subjectInput.value = text;
        subjectInput.focus();
      }
    },

    setFile(file) {
      selectedFile = file;
      const prompt = document.getElementById('qrDropPrompt');
      const preview = document.getElementById('qrFilePreview');
      const nameEl = document.getElementById('qrFileName');
      if (prompt) prompt.style.display = 'none';
      if (preview) preview.style.display = 'flex';
      if (nameEl) nameEl.textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
    },

    handleFileSelect(input) {
      if (input.files && input.files[0]) {
        this.setFile(input.files[0]);
      }
    },

    clearFile() {
      selectedFile = null;
      const input = document.getElementById('qrProofFile');
      if (input) input.value = '';
      const prompt = document.getElementById('qrDropPrompt');
      const preview = document.getElementById('qrFilePreview');
      if (prompt) prompt.style.display = 'block';
      if (preview) preview.style.display = 'none';
    },

    async submit(e) {
      e.preventDefault();
      const submitBtn = document.getElementById('qrSubmitBtn');
      const origText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '⏳ กำลังส่งข้อมูล...';

      try {
        const formData = new FormData();
        const catRadio = document.querySelector('input[name="qrCategory"]:checked');
        const category = catRadio ? catRadio.value : 'money';
        const subject = document.getElementById('qrSubject').value.trim();
        const description = document.getElementById('qrDescription').value.trim();
        const disputedAmount = document.getElementById('qrDisputedAmount') ? document.getElementById('qrDisputedAmount').value : '';
        const paymentSelect = document.getElementById('qrPaymentId');
        const paymentId = paymentSelect ? paymentSelect.value : '';

        formData.append('category', category);
        formData.append('subject', subject);
        formData.append('description', description);
        formData.append('page_url', window.location.href);
        if (disputedAmount) formData.append('disputed_amount', disputedAmount);
        if (paymentId) formData.append('payment_id', paymentId);

        // Guest info if exists
        const guestName = document.getElementById('qrGuestName');
        const guestEmail = document.getElementById('qrGuestEmail');
        const guestPhone = document.getElementById('qrGuestPhone');
        if (guestName && guestName.value) formData.append('guest_name', guestName.value.trim());
        if (guestEmail && guestEmail.value) formData.append('guest_email', guestEmail.value.trim());
        if (guestPhone && guestPhone.value) formData.append('guest_phone', guestPhone.value.trim());

        if (selectedFile) {
          formData.append('proof', selectedFile);
        }

        const csrfToken = window.BELUGA_CSRF || (document.querySelector('meta[name="csrf-token"]')?.content) || '<?= Security::csrfToken() ?>';
        formData.append('_csrf', csrfToken);

        let data;
        if (window.BelugaAPI && typeof window.BelugaAPI.upload === 'function') {
          data = await BelugaAPI.upload('/issues/create', formData);
        } else {
          const res = await fetch('<?= BASE_URL ?>/api/issues/create', {
            method: 'POST',
            body: formData,
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-Token': csrfToken,
              'Accept': 'application/json'
            }
          });
          data = await res.json();
          if (!res.ok || data.ok === false) {
            throw new Error(data.error || data.message || 'ส่งข้อมูลไม่สำเร็จ');
          }
        }

        // Show success state
        document.getElementById('qrReportForm').style.display = 'none';
        document.getElementById('qrSuccessBox').style.display = 'block';
        document.getElementById('qrSuccessTicketNo').textContent = '#' + (data.ticket_no || data.data?.ticket_no || 'TICKET-OK');

        if (typeof BelugaToast !== 'undefined') {
          BelugaToast.success('ส่งรายงานปัญหาเรียบร้อยแล้ว');
        }
      } catch (err) {
        alert('เกิดข้อผิดพลาด: ' + err.message);
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origText;
      }
    },

    resetAndClose() {
      const form = document.getElementById('qrReportForm');
      if (form) form.reset();
      this.clearFile();
      document.getElementById('qrReportForm').style.display = 'block';
      document.getElementById('qrSuccessBox').style.display = 'none';
      this.close();
    }
  };
})();

// Close on ESC key or backdrop click
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') BelugaQuickReport.close();
});
document.getElementById('belugaQuickReportModal')?.addEventListener('click', (e) => {
  if (e.target === document.getElementById('belugaQuickReportModal')) {
    BelugaQuickReport.close();
  }
});
</script>
