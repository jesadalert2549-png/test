<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('admin.access');
$db = Database::i();

$active = '/admin/interactive';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ศูนย์โต้ตอบ Liquid Glass (Interactive Hub)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">
      One Click → One Clear Action → One Simple Popup: ทดสอบและแสดงผลพฤติกรรม UI/UX สไตล์ iOS 27 ทุกรูปแบบ
    </p>
  </div>
</div>

<!-- 1. Smart Popups Showcase -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
    1. ระบบ Smart Popups ครบ 4 ระดับ (Apple / iOS 27 Physics)
  </h3>
  <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-4);">
    ทุก Popup รองรับ Focus Trap, ESC/Backdrop Close, Loading State ป้องกันกดซ้ำ, Validation ใต้ช่อง และ Toast ผลลัพธ์จริง
  </p>

  <div class="row" style="gap:var(--sp-3);flex-wrap:wrap;">
    <!-- Quick Action Popup -->
    <button class="btn btn-primary" onclick="demoQuickAction()">
      ⚡ 1. Quick Action Popup
    </button>

    <!-- Confirmation with Reason Popup -->
    <button class="btn btn-danger" onclick="demoConfirmation()">
      ⚠️ 2. Confirmation Popup (บังคับระบุเหตุผล)
    </button>

    <!-- Advanced Form Matrix Popup -->
    <button class="btn btn-seller" onclick="demoAdvancedForm()">
      ⚙️ 3. Advanced Form Popup (RBAC Matrix)
    </button>

    <!-- Matched Geometry Detail Card Expansion -->
    <button class="btn btn-ghost" onclick="demoMatchedGeometry(this)">
      ✨ 4. Matched Geometry Transition Card
    </button>
  </div>
</div>

<!-- 2. Toast Notifications Showcase -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
    2. Toast Notifications System (ห้ามแจ้งเตือนก่อน Backend ยืนยัน)
  </h3>
  <div class="row" style="gap:var(--sp-3);flex-wrap:wrap;">
    <button class="btn btn-sm btn-ghost" onclick="BelugaToast.success('✓ ทำรายการอนุมัติเงินสำเร็จ (HTTP 200)')">
      แสดง Toast สำเร็จ (Success)
    </button>
    <button class="btn btn-sm btn-ghost" onclick="BelugaToast.error('✕ ยอดเงินที่ระบุไม่ตรงกับฐานข้อมูล (HTTP 422)')">
      แสดง Toast ข้อผิดพลาด (Error)
    </button>
  </div>
</div>

<!-- 3. Drawer Navigation & Spring Physics Control -->
<div class="glass panel squircle" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-2);">
    3. Universal Drawer Navigation Controller
  </h3>
  <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
    ทดสอบการพับ Sidebar ย่อเหลือเฉพาะ Icon + Tooltip หรือสไลด์แบบ Mobile Drawer
  </p>
  <button class="btn btn-primary btn-sm" onclick="document.querySelector('[data-drawer-toggle]').click()">
    ☰ สลับสถานะพับ Sidebar (Collapse / Expand)
  </button>
</div>

<script>
function demoQuickAction() {
  BelugaPopup.open({
    title: 'Quick Action: เพิ่มหมวดหมู่ด่วน',
    content: `
      <div class="field" data-required="1">
        <label>ชื่อหมวดหมู่ภาษาไทย *</label>
        <input class="input" name="cat_name" required placeholder="เช่น รถหรูนำเข้า">
        <div class="field-error">กรุณาระบุชื่อหมวด</div>
      </div>
      <div class="field">
        <label>ไอคอนสัญลักษณ์</label>
        <input class="input" name="cat_icon" placeholder="เช่น 🏎️ หรือ 💎">
      </div>`,
    confirmLabel: 'บันทึกหมวดใหม่',
    onConfirm: async (ov) => {
      if (!BelugaForm.validate(ov)) return;
      await new Promise(r => setTimeout(r, 600)); // simulate backend confirm
      BelugaToast.success('เพิ่มหมวดหมู่สำเร็จ');
      BelugaPopup.close();
    }
  });
}

function demoConfirmation() {
  BelugaPopup.confirm({
    title: 'ปฏิเสธรายการชำระเงิน PMT-DEMO-001?',
    message: 'การปฏิเสธจะทำให้คำสั่งซื้อยกเลิกและส่งข้อความแจ้งเตือนผู้ซื้อทันที',
    impact: ['ผู้ซื้อจะไม่ได้รับสิทธิ์แพ็กเกจ', 'ประวัติจะถูกบันทึกใน Audit Logs'],
    danger: true,
    requireReason: true,
    reasonLabel: 'ระบุเหตุผลการปฏิเสธ (บังคับอย่างน้อย 5 ตัวอักษร) *',
    confirmLabel: 'ยืนยันการปฏิเสธ',
    onConfirm: async (reason) => {
      await new Promise(r => setTimeout(r, 600));
      BelugaToast.success('ปฏิเสธรายการเรียบร้อย เหตุผล: ' + reason);
    }
  });
}

function demoAdvancedForm() {
  BelugaPopup.open({
    title: 'Advanced Form: สร้างรหัสเชิญพนักงาน &amp; กำหนดบทบาท',
    size: 'popup-lg',
    content: `
      <div class="bento-grid">
        <div class="bento-col-6">
          <div class="field" data-required="1">
            <label>บทบาทหน้าที่ (Role) *</label>
            <select class="input" name="role_id">
              <option value="2">Administrator</option>
              <option value="3">Finance Officer</option>
              <option value="4">Payment Administrator</option>
              <option value="5">Content Moderator</option>
            </select>
          </div>
        </div>
        <div class="bento-col-6">
          <div class="field">
            <label>อายุของรหัสเชิญ (ชั่วโมง)</label>
            <input class="input num" type="number" name="hours" value="48">
          </div>
        </div>
      </div>
      <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-xs);">
        🛡️ รหัสเชิญจะถูกแฮช SHA-256 ในฐานข้อมูล และสามารถใช้ได้เพียงครั้งเดียว
      </div>`,
    confirmLabel: 'สร้างรหัสเชิญเดี๋ยวนี้',
    onConfirm: async (ov) => {
      await new Promise(r => setTimeout(r, 600));
      BelugaToast.success('สร้างรหัสเชิญสำเร็จ (One-Time Code Generated)');
      BelugaPopup.close();
    }
  });
}

function demoMatchedGeometry(btn) {
  BelugaDetail.open(btn, `
    <div style="padding:var(--sp-2);">
      <span class="badge info">Matched Geometry Expansion</span>
      <h2 style="font-size:var(--fs-xl);font-weight:800;margin:var(--sp-2) 0;">
        ขยายการ์ดเป็นรายละเอียดแบบต่อเนื่อง (View Transitions API)
      </h2>
      <p class="muted" style="line-height:1.6;font-size:var(--fs-sm);">
        เมื่อกดที่การ์ด ระบบจะขยายต่อเนื่องเป็น Detail View อย่างนุ่มนวล พร้อมระบบ Fallback รองรับเบราว์เซอร์ทุกรุ่น
      </p>
      <div class="row spread pt-3" style="border-top:1px solid var(--c-line);">
        <button class="btn btn-ghost" onclick="BelugaPopup.close()">ปิดหน้าต่าง</button>
        <button class="btn btn-primary" onclick="BelugaToast.success('ดำเนินการสำเร็จ');BelugaPopup.close();">ตกลง</button>
      </div>
    </div>
  `);
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
