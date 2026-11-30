<?php
use Beluga\Core\{Security, Auth, Database};
// Single Unified Entrance for regular users, sellers, and internal staff
// No public link revealing admin presence anywhere
if (Auth::check()) {
  header('Location: ' . BASE_URL . (Auth::isStaff() ? '/admin' : '/dashboard'));
  exit;
}
$db = Database::i();
$invite = !empty($_GET['invite']);
$title = 'เข้าสู่ระบบ & สมัครสมาชิก (iOS 27 Auth) — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<div style="display:grid;place-items:center;min-height:100vh;padding:var(--sp-4);background:radial-gradient(1200px 600px at 50% 10%, rgba(10,99,232,0.12), transparent 70%);">
  <!-- iOS 27 Fluid Popup Card -->
  <div class="glass panel squircle" style="max-width:440px;width:100%;box-shadow:var(--sh-3);padding:var(--sp-6);animation:popIn var(--dur-base) var(--ease-spring);">
    <div style="text-align:center;margin-bottom:var(--sp-4);">
      <div class="brand" style="font-size:var(--fs-2xl);font-weight:800;letter-spacing:-.02em;">
        Beluga<span>.com</span>
      </div>
      <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;">
        ศูนย์รวมมหาตลาดสากล &amp; ประตูเข้าสู่ระบบเพียงหนึ่งเดียว
      </p>
    </div>

    <!-- Segmented Control Tabs iOS 27 Style -->
    <div class="glass-soft mb-4" style="display:flex;padding:4px;border-radius:var(--r-full);background:rgba(16,20,28,0.06);">
      <button class="btn btn-sm btn-primary" id="tabLogin" style="flex:1;border:none;box-shadow:none;" onclick="tab('login')">
        เข้าสู่ระบบ
      </button>
      <button class="btn btn-sm btn-ghost" id="tabRegister" style="flex:1;border:none;" onclick="tab('register')">
        สมัครสมาชิก
      </button>
      <button class="btn btn-sm btn-ghost" id="tabInvite" style="flex:1;border:none;" onclick="tab('invite')">
        รหัสเชิญทีมงาน
      </button>
    </div>

    <!-- 1. LOGIN FORM -->
    <form id="formLogin" onsubmit="doLogin(event)">
      <div class="field" data-required="1">
        <label>อีเมลบัญชีของคุณ</label>
        <input class="input" type="email" name="email" required autocomplete="email" placeholder="name@example.com">
        <div class="field-error">กรุณาระบุอีเมลที่ถูกต้อง</div>
      </div>
      <div class="field" data-required="1">
        <div class="row spread">
          <label style="margin:0;">รหัสผ่าน</label>
          <a href="#" onclick="BelugaToast.show('กรุณาติดต่อทีมงานเพื่อขอรีเซ็ตรหัสผ่าน');return false;" class="muted" style="font-size:var(--fs-2xs)">ลืมรหัสผ่าน?</a>
        </div>
        <input class="input mt-2" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        <div class="field-error">กรุณาระบุรหัสผ่าน</div>
      </div>
      <button class="btn btn-primary btn-block" type="submit" id="loginBtn" style="padding:11px;">
        เข้าสู่ระบบทันที
      </button>
    </form>

    <!-- 2. REGISTER USER FORM -->
    <form id="formRegister" onsubmit="doRegister(event)" style="display:none;">
      <div class="row" style="gap:var(--sp-2);">
        <div class="field" data-required="1" style="flex:1;">
          <label>ชื่อ *</label>
          <input class="input" name="first_name" required placeholder="สมชาย">
        </div>
        <div class="field" style="flex:1;">
          <label>นามสกุล</label>
          <input class="input" name="last_name" placeholder="ใจดี">
        </div>
      </div>
      <div class="field" data-required="1">
        <label>อีเมล *</label>
        <input class="input" type="email" name="email" required placeholder="user@domain.com">
      </div>
      <div class="field" data-required="1">
        <label>เบอร์โทรศัพท์ติดต่อ</label>
        <input class="input num" name="phone" placeholder="081-xxx-xxxx">
      </div>
      <div class="field" data-required="1">
        <label>ตั้งรหัสผ่าน (8+ ตัวอักษร) *</label>
        <input class="input" type="password" name="password" required minlength="8" placeholder="••••••••">
      </div>
      <button class="btn btn-seller btn-block" type="submit" id="regBtn" style="padding:11px;">
        + สร้างบัญชีผู้ซื้อ/ผู้ขาย
      </button>
    </form>

    <!-- 3. STAFF ONE-TIME INVITATION REDEEM -->
    <form id="formInvite" onsubmit="doInvite(event)" style="display:none;">
      <div class="glass-soft panel mb-3" style="padding:10px;font-size:var(--fs-2xs);border-left:3px solid var(--c-primary);">
        🔐 <strong>เฉพาะทีมงานที่ได้รับรหัสเชิญ:</strong> รหัสเชิญสามารถใช้ได้เพียง 1 ครั้งเท่านั้นเพื่อสร้างบัญชีหลังบ้านตามสิทธิ์ RBAC
      </div>
      <div class="field" data-required="1">
        <label>รหัสเชิญปลอดภัย (BLG-...) *</label>
        <input class="input num" name="code" required placeholder="BLG-xxxxxxxxxxxx">
        <div class="field-error">กรุณาระบุรหัสเชิญ</div>
      </div>
      <div class="field" data-required="1">
        <label>อีเมลพนักงาน *</label>
        <input class="input" type="email" name="email" required placeholder="staff@beluga.com">
      </div>
      <div class="row" style="gap:var(--sp-2);">
        <div class="field" data-required="1" style="flex:1;">
          <label>ชื่อจริง *</label>
          <input class="input" name="first_name" required>
        </div>
        <div class="field" style="flex:1;">
          <label>นามสกุล</label>
          <input class="input" name="last_name">
        </div>
      </div>
      <div class="field" data-required="1">
        <label>ตั้งรหัสผ่านความปลอดภัยสูง (8+ ตัวอักษร) *</label>
        <input class="input" type="password" name="password" required minlength="8">
      </div>
      <button class="btn btn-primary btn-block" type="submit" id="inviteBtn" style="padding:11px;">
        ยืนยันสิทธิ์ &amp; เปิดบัญชีทีมงาน
      </button>
    </form>

    <div style="text-align:center;margin-top:var(--sp-4);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
      <a href="<?= BASE_URL ?>/" class="muted" style="font-size:var(--fs-xs);">← กลับสู่หน้าหลักของตลาด</a>
    </div>
  </div>
</div>

<script>
function tab(which) {
  document.getElementById('formLogin').style.display = which === 'login' ? '' : 'none';
  document.getElementById('formRegister').style.display = which === 'register' ? '' : 'none';
  document.getElementById('formInvite').style.display = which === 'invite' ? '' : 'none';

  ['Login', 'Register', 'Invite'].forEach(t => {
    const el = document.getElementById('tab' + t);
    const active = which === t.toLowerCase();
    el.classList.toggle('btn-primary', active);
    el.classList.toggle('btn-ghost', !active);
  });
}

async function doLogin(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังตรวจสอบสิทธิ์...';

  try {
    const r = await BelugaAPI.post('/auth/login', {
      email: form.email.value.trim(),
      password: form.password.value,
    });
    BelugaToast.success('เข้าสู่ระบบสำเร็จ');
    setTimeout(() => location = r.redirect, 400);
  } catch (err) {
    BelugaToast.error(err.message || 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
    btn.disabled = false;
    btn.textContent = 'เข้าสู่ระบบทันที';
  }
}

async function doRegister(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('regBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังลงทะเบียน...';

  try {
    const r = await BelugaAPI.post('/auth/register', {
      email: form.email.value.trim(),
      first_name: form.first_name.value.trim(),
      last_name: form.last_name.value.trim(),
      phone: form.phone.value.trim(),
      password: form.password.value,
    });
    BelugaToast.success('สร้างบัญชีสำเร็จ! กำลังเข้าสู่ระบบ...');
    setTimeout(() => location = r.redirect || '<?= BASE_URL ?>/dashboard', 500);
  } catch (err) {
    BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการสมัครสมาชิก');
    btn.disabled = false;
    btn.textContent = '+ สร้างบัญชีผู้ซื้อ/ผู้ขาย';
  }
}

async function doInvite(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('inviteBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังยืนยันรหัสเชิญ...';

  try {
    const r = await BelugaAPI.post('/auth/invite', {
      code: form.code.value.trim(),
      email: form.email.value.trim(),
      first_name: form.first_name.value.trim(),
      last_name: form.last_name.value.trim(),
      password: form.password.value,
    });
    BelugaToast.success('เปิดสิทธิ์ทีมงานสำเร็จ! กำลังพาท่านเข้าสู่ระบบ');
    setTimeout(() => location = r.redirect, 500);
  } catch (err) {
    BelugaToast.error(err.message || 'รหัสเชิญไม่ถูกต้องหรือหมดอายุแล้ว');
    btn.disabled = false;
    btn.textContent = 'ยืนยันสิทธิ์ & เปิดบัญชีทีมงาน';
  }
}

<?php if ($invite): ?>tab('invite');<?php endif; ?>
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
