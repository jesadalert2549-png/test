<!-- iOS 27 Soft-Glass Auth Modal — Apple-style login experience -->
<div id="authModalOverlay" class="popup-overlay" style="display:none;align-items:center;justify-content:center;">
  <div id="authModalDialog" class="auth-modal-glass">
    <div class="popup-drag-handle" title="ลากเพื่อปิดตามแรงฟิสิกส์" aria-hidden="true"></div>
    <button type="button" onclick="closeAuthModal()" class="popup-close-btn" aria-label="ปิด">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>

    <div class="text-center">
      <div class="auth-logo-badge">
        <svg viewBox="0 0 48 48" width="30" height="30" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 29c7 7 16 10 25 5 4-2 7-6 9-11-4 2-8 3-12 2 2-6 0-12-4-16 0 7-4 12-10 14-6 2-10 4-8 6z" fill="#ffffff" stroke="none"/><circle cx="31" cy="24" r="1.6" fill="#0071e3"/><path d="M33 17c2-4 5-6 9-6-1 5-3 8-7 10"/></svg>
      </div>
      <div class="text-[24px] font-extrabold tracking-tight leading-tight text-[#1d1d1f]">Beluga<span style="color:#0071e3;">.com</span></div>
      <p id="authModalSubtitle" class="text-[13px] text-[#86868b] mt-1.5">เข้าสู่ระบบสะดวก รวดเร็ว และปลอดภัย</p>
    </div>

    <div class="segmented-wrap" role="tablist" aria-label="เลือกประเภทบัญชี">
      <button type="button" class="segmented-tab is-active" id="modalTabLogin" onclick="modalTab('login')" role="tab" aria-selected="true" aria-pressed="true">เข้าสู่ระบบ</button>
      <button type="button" class="segmented-tab" id="modalTabRegister" onclick="modalTab('register')" role="tab" aria-selected="false" aria-pressed="false">สมัครสมาชิก</button>
      <button type="button" class="segmented-tab" id="modalTabInvite" onclick="modalTab('invite')" role="tab" aria-selected="false" aria-pressed="false">รหัสเชิญ</button>
    </div>

    <div id="modalSocialSection">
      <div class="social-row" role="group" aria-label="เข้าสู่ระบบด้วย">
        <button type="button" class="social-btn social-google" onclick="doSocialLogin('google')" aria-label="ดำเนินการต่อด้วย Google" title="Google">
          <span class="social-icon social-google-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.9h5.4a4.6 4.6 0 0 1-2 3v2.7h3.3c1.9-1.8 2.9-4.4 2.9-7.6z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.7c-.9.6-2.1 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3v2.7A10 10 0 0 0 12 22z"/><path fill="#FBBC05" d="M6.4 13.8A6 6 0 0 1 6.1 12c0-.6.1-1.2.3-1.8V7.5H3A10 10 0 0 0 2 12c0 1.6.4 3.1 1 4.5l3.4-2.7z"/><path fill="#EA4335" d="M12 6.1c1.5 0 2.8.5 3.8 1.5l2.9-2.9A10 10 0 0 0 3 7.5l3.4 2.7C7.2 7.9 9.4 6.1 12 6.1z"/></svg>
          </span>
        </button>
        <button type="button" class="social-btn social-line" onclick="doSocialLogin('line')" aria-label="ดำเนินการต่อด้วย LINE" title="LINE">
          <span class="social-icon line-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img" fill="none"><path fill="#fff" d="M12 2C6.48 2 2 5.86 2 10.9c0 4.02 3.57 7.4 8.39 7.98.35.04.81.15.93.35.11.18.09.45.04.66l-.29.98c-.04.17-.15.67.59.36 1.01-.4 4.27-2.53 5.86-4.31 3.55-2.13 5.47-5.26 5.47-8.04C22 5.86 17.52 2 12 2z"/><circle cx="7.6" cy="10.9" r="1.55" fill="#06C755"/><circle cx="12" cy="10.9" r="1.55" fill="#06C755"/><circle cx="16.4" cy="10.9" r="1.55" fill="#06C755"/></svg>
          </span>
        </button>
        <button type="button" class="social-btn social-facebook" onclick="doSocialLogin('facebook')" aria-label="ดำเนินการต่อด้วย Facebook" title="Facebook">
          <span class="social-icon facebook-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img" fill="none"><path fill="#fff" d="M14.5 13.5H17V8.7h-2.5v-2c0-.7.3-1.3 1.4-1.3H17.3V2.9c-.8-.1-1.7-.2-2.6-.2-2.8 0-4.7 1.7-4.7 4.8v3H6.9v4.8H10v7h4.5v-7h2.5l.5-4.8z"/></svg>
          </span>
        </button>
      </div>
      <div class="divider-label"><span>หรือใช้อีเมลและรหัสผ่าน</span></div>
    </div>

    <form id="modalFormLogin" onsubmit="doModalLogin(event)" class="space-y-3.5">
      <div class="field" data-required="1">
        <label for="modalEmail">อีเมลบัญชีของคุณ</label>
        <input id="modalEmail" class="auth-input" type="email" name="email" required autocomplete="email" placeholder="name@example.com">
        <div class="field-error">กรุณาระบุอีเมลที่ถูกต้อง</div>
      </div>
      <div class="field" data-required="1">
        <div class="flex items-center justify-between mb-2">
          <label for="modalPasswordInput">รหัสผ่าน</label>
          <a href="#" onclick="openForgotPasswordModal();return false;" class="forgot-link">ลืมรหัสผ่าน?</a>
        </div>
        <div class="password-wrap">
          <input class="auth-input pr-12" type="password" id="modalPasswordInput" name="password" required autocomplete="current-password" placeholder="••••••••">
          <button type="button" class="password-toggle" id="modalPasswordToggle" aria-label="แสดงหรือซ่อนรหัสผ่าน" aria-pressed="false" onclick="togglePasswordVisibility('modalPasswordInput','modalPasswordToggle')">
            <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
        </div>
        <div class="field-error">กรุณาระบุรหัสผ่าน</div>
      </div>
      <button class="auth-submit" type="submit" id="modalLoginBtn">เข้าสู่ระบบด้วยอีเมล</button>
    </form>

    <form id="modalFormRegister" onsubmit="doModalRegister(event)" style="display:none;" class="space-y-3.5">
      <div class="grid grid-cols-2 gap-2.5">
        <div class="field" data-required="1">
          <label>ชื่อจริง *</label>
          <input class="auth-input" name="first_name" required placeholder="สมชาย">
        </div>
        <div class="field">
          <label>นามสกุล</label>
          <input class="auth-input" name="last_name" placeholder="ใจดี">
        </div>
      </div>
      <div class="field" data-required="1">
        <label>อีเมล *</label>
        <input class="auth-input" type="email" name="email" required placeholder="user@domain.com">
      </div>
      <div class="field" data-required="1">
        <label>เบอร์โทรศัพท์ติดต่อ</label>
        <input class="auth-input" name="phone" placeholder="081-xxx-xxxx">
      </div>
      <div class="field" data-required="1">
        <label>ตั้งรหัสผ่าน (8+ ตัวอักษร) *</label>
        <input class="auth-input" type="password" name="password" required minlength="8" placeholder="••••••••">
      </div>
      <button class="auth-submit" type="submit" id="modalRegBtn">+ สร้างบัญชีผู้ซื้อ/ผู้ขาย</button>
    </form>

    <form id="modalFormInvite" onsubmit="doModalInvite(event)" style="display:none;" class="space-y-3.5">
      <div class="invite-callout">
        <div class="invite-callout-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <div class="invite-callout-text">
          <div class="invite-callout-title">เฉพาะทีมงานที่ได้รับรหัสเชิญ</div>
          <div class="invite-callout-body">รหัสเชิญใช้ได้เพียง <strong>1 ครั้ง</strong> เพื่อสร้างบัญชีหลังบ้านตามสิทธิ์ RBAC</div>
        </div>
      </div>
      <div class="field" data-required="1">
        <label>รหัสเชิญปลอดภัย (BLG-...) *</label>
        <input class="auth-input" name="code" required placeholder="BLG-xxxxxxxxxxxx">
        <div class="field-error">กรุณาระบุรหัสเชิญ</div>
      </div>
      <div class="field" data-required="1">
        <label>อีเมลพนักงาน *</label>
        <input class="auth-input" type="email" name="email" required placeholder="staff@beluga.com">
      </div>
      <div class="grid grid-cols-2 gap-2.5">
        <div class="field" data-required="1">
          <label>ชื่อจริง *</label>
          <input class="auth-input" name="first_name" required>
        </div>
        <div class="field">
          <label>นามสกุล</label>
          <input class="auth-input" name="last_name">
        </div>
      </div>
      <div class="field" data-required="1">
        <label>ตั้งรหัสผ่านความปลอดภัยสูง (8+ ตัวอักษร) *</label>
        <input class="auth-input" type="password" name="password" required minlength="8">
      </div>
      <button class="auth-submit" type="submit" id="modalInviteBtn">ยืนยันสิทธิ์ &amp; เปิดบัญชีทีมงาน</button>
    </form>

    <div class="text-center mt-5 pt-4 border-t border-[#ececef]">
      <small class="text-[11px] text-[#86868b]">ระบบเชื่อมต่อความปลอดภัยระดับสูง 256-bit SSL</small>
    </div>
  </div>
</div>

<div id="forgotPasswordOverlay" class="popup-overlay" style="display:none;align-items:center;justify-content:center;">
  <div id="forgotPasswordDialog" class="auth-modal-glass" style="max-width:400px;">
    <button type="button" onclick="closeForgotPasswordModal()" class="popup-close-btn" aria-label="ปิด">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <div class="text-center mb-5">
      <div class="auth-logo-badge">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </div>
      <h3 class="m-0 text-[19px] font-bold text-[#1d1d1f]">ขอลืมรหัสผ่าน</h3>
      <p class="text-[12px] text-[#86868b] mt-1.5 mb-0">แอดมินจะตรวจสอบและรีเซ็ตรหัสผ่านของคุณ</p>
    </div>
    <form onsubmit="submitForgotPassword(event)" class="space-y-3.5">
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">อีเมลบัญชีของคุณ *</label>
        <input id="forgotEmail" class="auth-input" type="email" required placeholder="name@example.com" autocomplete="email">
      </div>
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">รายละเอียดเพิ่มเติม (ไม่บังคับ)</label>
        <textarea id="forgotNote" rows="3" placeholder="อธิบายเพิ่มเติมได้ถ้ามี..." class="auth-input" style="resize:vertical;min-height:72px;"></textarea>
      </div>
      <button type="submit" id="forgotSubmitBtn" class="auth-submit">ส่งคำขอให้แอดมิน</button>
      <button type="button" onclick="closeForgotPasswordModal()" class="auth-submit-ghost">ยกเลิก</button>
    </form>
  </div>
</div>

<script>
function openAuthModal(initialTab = 'login') {
  const overlay = document.getElementById('authModalOverlay');
  const dialog = document.getElementById('authModalDialog');
  if (!overlay || !dialog) return;
  document.removeEventListener('keydown', onAuthModalKeyDown);

  overlay.classList.remove('closing');
  dialog.classList.remove('closing');
  overlay.style.pointerEvents = '';
  overlay.style.display = 'flex';
  void overlay.offsetWidth;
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
  const forgotOverlay = document.getElementById('forgotPasswordOverlay');
  if (forgotOverlay) {
    forgotOverlay.addEventListener('mousedown', (e) => {
      if (e.target === forgotOverlay) { e.preventDefault(); closeForgotPasswordModal(); }
    });
    forgotOverlay.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeForgotPasswordModal();
    });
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
  
  document.querySelectorAll('#modalSocialSection .social-btn').forEach((btn) => {
    const name = btn.getAttribute('onclick')?.match(/'(google|line|facebook)'/)?.[1] || '';
    if (!name) return;
    btn.setAttribute('aria-label', `${isRegister ? 'สมัครสมาชิกด้วย' : 'ดำเนินการต่อด้วย'} ${name.charAt(0).toUpperCase() + name.slice(1)}`);
  });

  const subtitle = document.getElementById('authModalSubtitle');
  if (subtitle) {
    if (isLogin) subtitle.textContent = 'เข้าสู่ระบบสะดวก รวดเร็ว และปลอดภัย';
    else if (isRegister) subtitle.textContent = 'สมัครสมาชิกใหม่เพื่อลงประกาศและซื้อขาย';
    else subtitle.textContent = 'ประตูเข้าสู่ระบบสำหรับทีมงานที่มีรหัสเชิญ';
  }

  ['Login', 'Register', 'Invite'].forEach(t => {
    const el = document.getElementById('modalTab' + t);
    if (!el) return;
    const active = which === t.toLowerCase();
    el.classList.toggle('is-active', active);
    el.setAttribute('aria-pressed', active ? 'true' : 'false'); el.setAttribute('aria-selected', active ? 'true' : 'false');
  });
}

function togglePasswordVisibility(inputId, toggleId) {
  try {
    const input = document.getElementById(inputId);
    const btn = document.getElementById(toggleId);
    if (!input || !btn) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    const eyeOn = btn.querySelector('.eye-on');
    const eyeOff = btn.querySelector('.eye-off');
    if (eyeOn) eyeOn.style.display = isHidden ? 'none' : '';
    if (eyeOff) eyeOff.style.display = isHidden ? '' : 'none';
    const label = isHidden ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน';
    btn.setAttribute('aria-label', label);
    btn.setAttribute('aria-pressed', String(isHidden));
    try { input.focus({ preventScroll: true }); } catch (_) { input.focus(); }
  } catch (_) { /* noop */ }
}

function openForgotPasswordModal() {
  const overlay = document.getElementById('forgotPasswordOverlay');
  if (!overlay) return;
  const emailInput = document.getElementById('forgotEmail');
  const loginEmail = document.querySelector('#modalFormLogin input[name="email"]');
  if (loginEmail && loginEmail.value && emailInput) emailInput.value = loginEmail.value;
  overlay.style.display = 'flex';
  void overlay.offsetWidth;
  overlay.classList.add('show');
  if (emailInput) setTimeout(() => emailInput.focus(), 80);
}

function closeForgotPasswordModal() {
  const overlay = document.getElementById('forgotPasswordOverlay');
  if (!overlay) return;
  overlay.classList.remove('show');
  overlay.style.display = 'none';
}

async function submitForgotPassword(e) {
  e.preventDefault();
  const email = document.getElementById('forgotEmail').value.trim();
  const note = document.getElementById('forgotNote').value.trim();
  const btn = document.getElementById('forgotSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'กำลังส่งคำขอ...';
  try {
    await BelugaAPI.post('/auth/forgot-password', { email, note });
    BelugaToast.success('ส่งคำขอเรียบร้อยแล้ว แอดมินจะตรวจสอบและดำเนินการให้');
    closeForgotPasswordModal();
  } catch (err) {
    BelugaToast.error(err.message || 'ไม่สามารถส่งคำขอได้');
  } finally {
    btn.disabled = false;
    btn.textContent = 'ส่งคำขอให้แอดมิน';
  }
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

