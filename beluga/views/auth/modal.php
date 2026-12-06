<!-- iOS 27 Fluid Auth Modal / Popup Component (Spring Physics) -->
<div id="authModalOverlay" class="popup-overlay" style="display:none;align-items:center;justify-content:center;">
  <div class="glass panel squircle popup" id="authModalDialog" style="max-width:440px;width:100%;box-shadow:var(--sh-3);padding:var(--sp-6);position:relative;background:rgba(255,255,255,0.96);">
    
    <!-- Fluid Drag Handle indicator -->
    <div class="popup-drag-handle" title="ลากเพื่อปิดตามแรงฟิสิกส์"></div>
    
    <!-- Close button with tactile spring -->
    <button type="button" onclick="closeAuthModal()" class="popup-close-btn" aria-label="ปิด">&times;</button>

    <div style="text-align:center;margin-bottom:var(--sp-4);">
      <div class="brand" style="font-size:var(--fs-2xl);font-weight:800;letter-spacing:-.02em;">
        Beluga<span style="color:var(--c-primary)">.com</span>
      </div>
      <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;" id="authModalSubtitle">
        เข้าสู่ระบบหรือสมัครสมาชิกง่ายดายในคลิกเดียว
      </p>
    </div>

    <!-- Segmented Control Tabs iOS 27 Style -->
    <div class="glass-soft mb-4" style="display:flex;padding:4px;border-radius:var(--r-full);background:rgba(16,20,28,0.06);">
      <button class="btn btn-sm btn-primary" id="modalTabLogin" style="flex:1;border:none;box-shadow:none;" onclick="modalTab('login')">
        เข้าสู่ระบบ
      </button>
      <button class="btn btn-sm btn-ghost" id="modalTabRegister" style="flex:1;border:none;" onclick="modalTab('register')">
        สมัครสมาชิก
      </button>
      <button class="btn btn-sm btn-ghost" id="modalTabInvite" style="flex:1;border:none;" onclick="modalTab('invite')">
        รหัสเชิญทีมงาน
      </button>
    </div>

    <!-- PRIMARY SOCIAL LOGIN OPTIONS (Google, Facebook, LINE - Displayed First) -->
    <div id="modalSocialSection" class="social-login" style="margin-bottom:var(--sp-4);">
      <button type="button" class="social-btn social-google" onclick="doSocialLogin('google')" style="width:100%;margin-bottom:8px;">
        <span class="social-icon social-google-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" role="img"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.9h5.4a4.6 4.6 0 0 1-2 3v2.7h3.3c1.9-1.8 2.9-4.4 2.9-7.6z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.7c-.9.6-2.1 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3v2.7A10 10 0 0 0 12 22z"/><path fill="#FBBC05" d="M6.4 13.8A6 6 0 0 1 6.1 12c0-.6.1-1.2.3-1.8V7.5H3A10 10 0 0 0 2 12c0 1.6.4 3.1 1 4.5l3.4-2.7z"/><path fill="#EA4335" d="M12 6.1c1.5 0 2.8.5 3.8 1.5l2.9-2.9A10 10 0 0 0 3 7.5l3.4 2.7C7.2 7.9 9.4 6.1 12 6.1z"/></svg>
        </span>
        <span id="socialGoogleLabel">ดำเนินการต่อด้วย Google</span>
      </button>

      <div class="social-grid">
        <button type="button" class="social-btn social-line" onclick="doSocialLogin('line')">
          <span class="social-icon line-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img"><path fill="#06C755" d="M21.8 10.6c0-4.4-4.4-7.9-9.8-7.9S2.2 6.2 2.2 10.6c0 3.9 3.5 7.2 8.1 7.8.3.1.7.2.8.5.1.3 0 .7 0 1l-.1.7c0 .2-.2.8.7.4.9-.4 4.9-2.9 6.7-5 1.2-1.4 1.9-3 1.9-5.4z"/><path fill="#fff" d="M8.2 12.8H6.6v-4h1.6v4zm1.2-4v4H8.1v-4h1.3zm4.2 4h-3v-4h1.2v3h1.8v1zm2.8-4v1.2h-1.8v.5h1.8v1.1h-1.8v.5h1.8V13h-3.1v-4.2h3.1z"/></svg>
          </span>
          <span>LINE</span>
        </button>

        <button type="button" class="social-btn social-facebook" onclick="doSocialLogin('facebook')">
          <span class="social-icon facebook-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img"><circle cx="12" cy="12" r="10" fill="#1877F2"/><path fill="#fff" d="M14.8 12.9l.4-2.7h-2.6V8.5c0-.7.4-1.4 1.5-1.4H15V4.8s-.9-.2-1.8-.2c-1.8 0-3 1.1-3 3.1v2.5H7.9v2.7h2.3V19h2.8v-6.1h2.0z"/></svg>
          </span>
          <span>Facebook</span>
        </button>
      </div>

      <div class="social-login-label" style="margin:16px 0 14px;">
        <span>หรือใช้อีเมลและรหัสผ่าน</span>
      </div>
    </div>

    <!-- 1. LOGIN FORM -->
    <form id="modalFormLogin" onsubmit="doModalLogin(event)">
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
      <button class="btn btn-primary btn-block" type="submit" id="modalLoginBtn" style="padding:11px;">
        เข้าสู่ระบบด้วยอีเมล
      </button>
    </form>

    <!-- 2. REGISTER USER FORM -->
    <form id="modalFormRegister" onsubmit="doModalRegister(event)" style="display:none;">
      <div class="row" style="gap:var(--sp-2);">
        <div class="field" data-required="1" style="flex:1;">
          <label>ชื่อจริง *</label>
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
      <button class="btn btn-seller btn-block" type="submit" id="modalRegBtn" style="padding:11px;">
        + สร้างบัญชีผู้ซื้อ/ผู้ขาย
      </button>
    </form>

    <!-- 3. STAFF ONE-TIME INVITATION REDEEM -->
    <form id="modalFormInvite" onsubmit="doModalInvite(event)" style="display:none;">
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
      <button class="btn btn-primary btn-block" type="submit" id="modalInviteBtn" style="padding:11px;">
        ยืนยันสิทธิ์ &amp; เปิดบัญชีทีมงาน
      </button>
    </form>

    <div style="text-align:center;margin-top:var(--sp-4);padding-top:var(--sp-3);border-top:1px solid var(--c-line);">
      <small class="muted" style="font-size:var(--fs-xs);">ระบบเชื่อมต่อความปลอดภัยระดับสูง 256-bit SSL</small>
    </div>
  </div>
</div>

<script>
function openAuthModal(initialTab = 'login') {
  const overlay = document.getElementById('authModalOverlay');
  const dialog = document.getElementById('authModalDialog');
  if (!overlay || !dialog) return;
  
  overlay.classList.remove('closing');
  dialog.classList.remove('closing');
  overlay.style.display = 'flex';
  void dialog.offsetWidth;
  overlay.classList.add('show');
  
  modalTab(initialTab);
  document.addEventListener('keydown', onAuthModalKeyDown);
}

function closeAuthModal() {
  const overlay = document.getElementById('authModalOverlay');
  const dialog = document.getElementById('authModalDialog');
  if (!overlay) return;
  
  overlay.style.pointerEvents = 'none';
  overlay.style.display = 'none';
  overlay.classList.remove('show', 'closing');
  if (dialog) {
    dialog.classList.remove('closing');
    dialog.style.transform = '';
  }
  document.removeEventListener('keydown', onAuthModalKeyDown);
}

window.openAuthModal = openAuthModal;
window.closeAuthModal = closeAuthModal;

function onAuthModalKeyDown(e) {
  if (e.key === 'Escape') closeAuthModal();
}

// Close on backdrop click & attach Fluid Dismiss
document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.getElementById('authModalOverlay');
  const dialog = document.getElementById('authModalDialog');
  if (overlay && dialog) {
    overlay.addEventListener('mousedown', (e) => {
      if (e.target === overlay) {
        e.preventDefault();
        closeAuthModal();
      }
    });
    if (window.BelugaFluid) {
      BelugaFluid.attachDismiss(dialog, overlay, () => closeAuthModal());
    }
  }
});

function modalTab(which) {
  const isLogin = which === 'login';
  const isRegister = which === 'register';
  const isInvite = which === 'invite';

  document.getElementById('modalFormLogin').style.display = isLogin ? '' : 'none';
  document.getElementById('modalFormRegister').style.display = isRegister ? '' : 'none';
  document.getElementById('modalFormInvite').style.display = isInvite ? '' : 'none';

  // Social login visible for both login & register
  const socialSection = document.getElementById('modalSocialSection');
  if (socialSection) {
    socialSection.style.display = (isLogin || isRegister) ? '' : 'none';
  }
  
  const googleLabel = document.getElementById('socialGoogleLabel');
  if (googleLabel) {
    googleLabel.textContent = isRegister ? 'สมัครสมาชิกด้วย Google' : 'ดำเนินการต่อด้วย Google';
  }

  const subtitle = document.getElementById('authModalSubtitle');
  if (subtitle) {
    if (isLogin) subtitle.textContent = 'เข้าสู่ระบบสะดวก รวดเร็ว และปลอดภัย';
    else if (isRegister) subtitle.textContent = 'สมัครสมาชิกใหม่เพื่อลงประกาศและซื้อขาย';
    else subtitle.textContent = 'ประตูเข้าสู่ระบบสำหรับทีมงานที่มีรหัสเชิญ';
  }

  ['Login', 'Register', 'Invite'].forEach(t => {
    const el = document.getElementById('modalTab' + t);
    const active = which === t.toLowerCase();
    el.classList.toggle('btn-primary', active);
    el.classList.toggle('btn-ghost', !active);
  });
}

// Unified Social Login handler (Google, LINE, Facebook)
async function doSocialLogin(provider) {
  const providerNames = {
    google: 'Google',
    facebook: 'Facebook',
    line: 'LINE'
  };
  const providerTitle = providerNames[provider] || provider;
  
  if (window.BelugaToast) {
    window.BelugaToast.show(`กำลังเชื่อมต่อกับ ${providerTitle}...`);
  }

  try {
    const res = await BelugaAPI.post('/auth/social', {
      provider: provider,
      email: `${provider}_user@beluga.local`,
      name: `${providerTitle} User`
    });

    if (res && (res.ok || res.status === 'ok')) {
      if (window.BelugaToast) {
        window.BelugaToast.success(`เข้าสู่ระบบด้วย ${providerTitle} สำเร็จ!`);
      }
      setTimeout(() => {
        window.location.href = res.redirect || (window.BELUGA_BASE + '/dashboard');
      }, 500);
    } else {
      throw new Error(res.error || `ไม่สามารถเข้าสู่ระบบด้วย ${providerTitle} ได้`);
    }
  } catch (err) {
    if (window.BelugaToast) {
      window.BelugaToast.error(err.message || `เกิดข้อผิดพลาดในการเชื่อมต่อ ${providerTitle}`);
    }
  }
}

async function doModalLogin(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('modalLoginBtn');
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
    btn.textContent = 'เข้าสู่ระบบด้วยอีเมล';
  }
}

async function doModalRegister(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('modalRegBtn');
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

async function doModalInvite(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('modalInviteBtn');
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
</script>
