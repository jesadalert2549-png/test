<?php
use Beluga\Core\{Database, Security, RBAC, Auth};
RBAC::guard('settings.view');
$db = Database::i();

$maintenance = $db->one("SELECT * FROM maintenance_state WHERE id=1");
$settings = $db->all("SELECT * FROM settings WHERE is_secret=0 ORDER BY group_name, key_name");

$active = '/admin/universal';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="row spread mb-4">
  <div>
    <h1 style="font-size:var(--fs-2xl);font-weight:800;margin:0;">ศูนย์ควบคุมเว็บไซต์สากล (Universal Control)</h1>
    <p class="muted" style="font-size:var(--fs-sm);margin:4px 0 0;">
      Drawer Navigation แบบพับและสไลด์บนมือถือ, ภาพรวมทั้งระบบ, ตั้งค่าเว็บไซต์ และโหมดปิดปรับปรุง
    </p>
  </div>
  <button class="btn btn-<?= $maintenance['enabled'] ? 'danger' : 'primary' ?>" onclick="toggleMaintenanceMode()">
    <?= $maintenance['enabled'] ? '🔴 ปิดโหมดปรับปรุง (เปิดเว็บ)' : '🟡 เปิดโหมดปิดปรับปรุง' ?>
  </button>
</div>

<!-- Maintenance Mode Controller -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);border-left:5px solid <?= $maintenance['enabled'] ? 'var(--c-danger)' : 'var(--c-success)' ?>;">
  <div class="row spread">
    <div>
      <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">
        สถานะการให้บริการ: <?= $maintenance['enabled'] ? '<span style="color:var(--c-danger)">กำลังปิดปรับปรุง (Maintenance 503)</span>' : '<span style="color:var(--c-success)">เปิดให้บริการตามปกติ (Online 200)</span>' ?>
      </h3>
      <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;">
        เมื่อเปิดโหมดปรับปรุง ผู้ใช้ทั่วไปจะเห็นหน้า 503 สวยงาม ขณะที่ทีมงานหลังบ้านสามารถทำงานได้ตามปกติ 100%
      </p>
    </div>
  </div>
</div>

<!-- Universal Drawer & Responsive Physics Preview -->
<div class="glass panel squircle mb-5" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">
    พฤติกรรม Universal Drawer Navigation
  </h3>
  <div class="bento-grid" style="font-size:var(--fs-xs);">
    <div class="bento-col-4 glass-soft panel" style="padding:14px;">
      <strong>🖥️ Desktop Mode (≥ 901px):</strong>
      <p class="muted" style="margin:6px 0 0;line-height:1.6;">
        Collapsible Drawer ย่อเหลือเฉพาะ Icon พร้อม Tooltip เมื่อคลิกปุ่ม ☰ มุมซ้ายบน
      </p>
    </div>
    <div class="bento-col-4 glass-soft panel" style="padding:14px;">
      <strong>📱 Mobile Mode (≤ 900px):</strong>
      <p class="muted" style="margin:6px 0 0;line-height:1.6;">
        Slide-in Drawer สไลด์นุ่มนวลด้วย Spring Motion รองรับ Swipe Gesture, ESC, และ Backdrop
      </p>
    </div>
    <div class="bento-col-4 glass-soft panel" style="padding:14px;">
      <strong>🛡️ RBAC Dynamic Filter:</strong>
      <p class="muted" style="margin:6px 0 0;line-height:1.6;">
        ซ่อนเมนูที่ผู้ใช้ไม่มีสิทธิ์เข้าถึงโดยอัตโนมัติ พร้อมการตรวจสิทธิ์ฝั่ง Server
      </p>
    </div>
  </div>
</div>

<!-- All System Settings Grid -->
<div class="glass panel squircle" style="padding:var(--sp-5);">
  <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-4);">การตั้งค่าระบบหลักทั้งหมด</h3>
  <table class="table">
    <tr>
      <th>กลุ่ม (Group)</th>
      <th>ตัวแปร (Key)</th>
      <th>ค่าปัจจุบัน (Value)</th>
      <th>แก้ไขล่าสุด</th>
    </tr>
    <?php foreach ($settings as $s): ?>
      <tr>
        <td><span class="badge info"><?= Security::e($s['group_name']) ?></span></td>
        <td><code><?= Security::e($s['key_name']) ?></code></td>
        <td><strong><?= Security::e($s['value_text']) ?></strong></td>
        <td class="muted" style="font-size:var(--fs-xs);"><?= Security::e(substr((string)$s['updated_at'], 0, 16)) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<script>
function toggleMaintenanceMode() {
  const current = <?= $maintenance['enabled'] ? 'true' : 'false' ?>;
  BelugaPopup.confirm({
    title: current ? 'เปิดให้บริการเว็บไซต์?' : 'เปิดโหมดปิดปรับปรุงระบบ?',
    message: current ? 'ผู้ใช้งานทั่วไปจะกลับมาใช้งานเว็บไซต์ได้ตามปกติ' : 'ผู้ใช้งานทั่วไปจะได้รับหน้า 503 ปรับปรุงระบบชั่วคราว',
    danger: !current,
    confirmLabel: current ? 'ยืนยันเปิดเว็บไซต์' : 'ยืนยันปิดปรับปรุง',
    onConfirm: async () => {
      await BelugaAPI.post('/settings', {
        group: 'system',
        values: { maintenance_enabled: current ? '0' : '1' }
      });
      BelugaToast.success('อัปเดตสถานะเว็บไซต์สำเร็จ');
      setTimeout(() => location.reload(), 500);
    }
  });
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
