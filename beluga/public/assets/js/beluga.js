/* =====================================================================
   BELUGA.SHARED JS — Vanilla modules shared by public + admin.
   Modules: API, Popup, Toast, Drawer, Form, Detail (matched geometry).
   Rules enforced here: no success toast before backend confirmation,
   loading states prevent double submit, ESC/backdrop close, focus mgmt.
   ===================================================================== */
(function () {
  'use strict';

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
  window.escapeHtml = escapeHtml;

  /* ---------------- API ---------------- */
  const API = {
    csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
    async call(path, { method = 'POST', body = null } = {}) {
      const opts = {
        method,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': this.csrf,
          'Accept': 'application/json',
        },
      };
      if (body !== null) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
      const res = await fetch(BELUGA_BASE + '/api' + path, opts);
      let data = {};
      try { data = await res.json(); } catch (_) { /* non-JSON */ }
      if (!res.ok || data.ok === false) {
        const error = new Error(data.error || 'เกิดข้อผิดพลาดจากเซิร์ฟเวอร์ (' + res.status + ')');
        error.data = data;
        throw error;
      }
      return data;
    },
    get(path) { return this.call(path, { method: 'GET' }); },
    post(path, body) { return this.call(path, { method: 'POST', body }); },
    async upload(path, formData) {
      const res = await fetch(BELUGA_BASE + '/api' + path, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': this.csrf,
          'Accept': 'application/json',
        },
        body: formData,
      });
      let data = {};
      try { data = await res.json(); } catch (_) { /* non-JSON */ }
      if (!res.ok || data.ok === false) {
        const error = new Error(data.error || 'เกิดข้อผิดพลาดจากเซิร์ฟเวอร์ (' + res.status + ')');
        error.data = data;
        throw error;
      }
      return data;
    },
  };
  window.BelugaAPI = API;

  /* ---------------- Toast ---------------- */
  function toastStack() {
    let el = document.querySelector('.toast-stack');
    if (!el) {
      el = document.createElement('div');
      el.className = 'toast-stack';
      document.body.appendChild(el);
    }
    return el;
  }
  const Toast = {
    show(message, type = 'success', ms = 3800) {
      const t = document.createElement('div');
      t.className = 'toast ' + type;
      t.textContent = message;
      toastStack().appendChild(t);
      setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 250); }, ms);
    },
    success(m) { this.show(m, 'success'); },
    error(m) { this.show(m, 'error', 5200); },
  };
  window.BelugaToast = Toast;

  /* ---------------- Fluid Physics Engine (Inertia, Gravity & Spring Settle) ---------------- */
  const FluidPhysics = {
    // Apple-calibrated rubber-band resistance
    rubber(delta, factor = 0.72) {
      return Math.pow(Math.abs(delta), factor) * (delta < 0 ? -1 : 1);
    },

    // Run spring simulation: x''(t) + 2*zeta*omega*x'(t) + omega^2*x(t) = 0
    animateSpring({ start = 0, target = 0, initialVelocity = 0, stiffness = 280, damping = 26, mass = 1, onUpdate, onComplete }) {
      let current = start;
      let velocity = initialVelocity;
      let lastTime = performance.now();
      let animFrameId = null;

      function step(now) {
        const dt = Math.min((now - lastTime) / 1000, 0.032); // seconds (capped)
        lastTime = now;

        // Spring force & damping force
        const displacement = current - target;
        const springForce = -stiffness * displacement;
        const dampingForce = -damping * velocity;
        const acceleration = (springForce + dampingForce) / mass;

        velocity += acceleration * dt;
        current += velocity * dt;

        onUpdate(current);

        // Settle threshold condition (rest velocity and distance near zero)
        if (Math.abs(velocity) < 0.2 && Math.abs(current - target) < 0.2) {
          onUpdate(target);
          if (onComplete) onComplete();
          return;
        }

        animFrameId = requestAnimationFrame(step);
      }

      animFrameId = requestAnimationFrame(step);
      return () => cancelAnimationFrame(animFrameId);
    },

    // Attach interactive gesture physics to dismissable modal/popup
    attachDismiss(element, overlay, onClose) {
      if (!element) return;
      let isDragging = false;
      let startY = 0;
      let currentY = 0;
      let lastY = 0;
      let lastT = 0;
      let velocityY = 0;

      const onStart = (e, clientY) => {
        // NEVER start drag if clicking on buttons, links, inputs, or close icons
        if (e && e.target && e.target.closest('button, a, input, select, textarea, .popup-close-btn, .popup-close, [data-act="cancel"], [data-no-drag]')) {
          return;
        }
        if (element.scrollTop > 5) return;
        isDragging = true;
        startY = clientY;
        currentY = 0;
        lastY = clientY;
        lastT = performance.now();
        velocityY = 0;
        element.classList.add('dragging');
      };

      const onMove = (clientY) => {
        if (!isDragging) return;
        const delta = clientY - startY;
        if (Math.abs(delta) < 4) return;
        const now = performance.now();
        const dt = Math.max(1, now - lastT);

        velocityY = (clientY - lastY) / dt;
        lastY = clientY;
        lastT = now;

        if (delta < 0) {
          currentY = -Math.pow(Math.abs(delta), 0.75) * 3;
        } else {
          currentY = delta;
        }

        const scale = Math.max(0.85, 1 - (delta > 0 ? delta * 0.00035 : 0));
        const opacity = Math.max(0.2, 1 - (delta > 0 ? delta * 0.0016 : 0));
        element.style.transform = `translateY(${currentY}px) scale(${scale})`;
        if (overlay) overlay.style.opacity = `${opacity}`;
      };

      const onEnd = () => {
        if (!isDragging) return;
        isDragging = false;
        element.classList.remove('dragging');

        const flickDown = velocityY > 0.48;
        const dragDown = currentY > 120;

        if (flickDown || dragDown) {
          element.style.transform = '';
          if (overlay) overlay.style.opacity = '';
          if (typeof onClose === 'function') onClose();
        } else {
          element.style.transform = '';
          if (overlay) overlay.style.opacity = '';
        }
      };

      // ONLY attach mouse/touch listeners to the actual drag handle pill!
      const handleEl = element.querySelector('.popup-drag-handle');
      if (handleEl) {
        handleEl.addEventListener('mousedown', (e) => onStart(e, e.clientY));
        window.addEventListener('mousemove', (e) => onMove(e.clientY));
        window.addEventListener('mouseup', onEnd);

        handleEl.addEventListener('touchstart', (e) => {
          if (e.touches && e.touches.length === 1) onStart(e, e.touches[0].clientY);
        }, { passive: true });
        handleEl.addEventListener('touchmove', (e) => {
          if (e.touches && e.touches.length === 1) onMove(e.touches[0].clientY);
        }, { passive: true });
        handleEl.addEventListener('touchend', onEnd, { passive: true });
      }
    }
  };
  window.BelugaFluid = FluidPhysics;

  /* ---------------- Smart Popup System ---------------- */
  const Popup = {
    current: null,
    lastFocus: null,

    open({ title = '', content = '', size = '', onMount = null, onConfirm = null, confirmLabel = 'ยืนยัน', danger = false }) {
      this.close(true);
      this.lastFocus = document.activeElement;

      const overlay = document.createElement('div');
      overlay.className = 'popup-overlay show';
      overlay.innerHTML =
        '<div class="popup ' + size + '" role="dialog" aria-modal="true" aria-label="' + title.replace(/"/g, '') + '">' +
        '<div class="popup-drag-handle" title="ลากเพื่อปิด"></div>' +
        '<div class="popup-head"><div class="popup-title"></div>' +
        '<button type="button" class="popup-close-btn" aria-label="ปิด">&times;</button></div>' +
        '<div class="popup-body"></div>' +
        (onConfirm ? '<div class="popup-foot"><button type="button" class="btn btn-ghost" data-act="cancel">ยกเลิก</button>' +
          '<button type="button" class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-act="confirm"></button></div>' : '') +
        '</div>';
      overlay.querySelector('.popup-title').textContent = title;
      overlay.querySelector('.popup-body').innerHTML = content;
      if (onConfirm) overlay.querySelector('[data-act="confirm"]').textContent = confirmLabel;

      document.body.appendChild(overlay);
      this.current = { overlay, onConfirm, onMount };
      try { window.parent?.postMessage({ type: 'popup:open' }, '*'); } catch (_) {}

      // Focus management
      const firstField = overlay.querySelector('input, select, textarea, button[data-act="confirm"]');
      if (firstField) setTimeout(() => firstField.focus(), 60);

      // Instant Close handlers: X, cancel, backdrop, ESC
      const closeBtn = overlay.querySelector('.popup-close-btn') || overlay.querySelector('.popup-close');
      if (closeBtn) {
        closeBtn.type = 'button';
        closeBtn.onclick = (e) => {
          e.preventDefault();
          e.stopPropagation();
          this.close();
        };
      }
      const cancelBtn = overlay.querySelector('[data-act="cancel"]');
      if (cancelBtn) {
        cancelBtn.type = 'button';
        cancelBtn.onclick = (e) => {
          e.preventDefault();
          e.stopPropagation();
          this.close();
        };
      }
      overlay.addEventListener('mousedown', (e) => {
        if (e.target === overlay) {
          e.preventDefault();
          this.close();
        }
      });
      this._escHandler = (e) => { if (e.key === 'Escape') this.close(); };
      document.addEventListener('keydown', this._escHandler);

      // Attach real physics-based swipe-to-dismiss & drag on drag handle only
      const popupCard = overlay.querySelector('.popup');
      if (popupCard) FluidPhysics.attachDismiss(popupCard, overlay, () => this.close());

      if (onMount) onMount(overlay);
      if (onConfirm) {
        const btn = overlay.querySelector('[data-act="confirm"]');
        btn.onclick = async () => {
          if (btn.classList.contains('loading')) return;   // prevent double submit
          btn.classList.add('loading');
          btn.insertAdjacentHTML('afterbegin', '<span class="spinner"></span>');
          try { await onConfirm(overlay, btn); }
          catch (err) { Toast.error(err.message || 'เกิดข้อผิดพลาด'); }
          finally {
            btn.classList.remove('loading');
            const sp = btn.querySelector('.spinner'); if (sp) sp.remove();
          }
        };
      }
      return overlay;
    },

    close(silent = false) {
      // Find all open dynamic popups (excluding #authModalOverlay)
      const overlays = document.querySelectorAll('.popup-overlay.show:not(#authModalOverlay)');
      overlays.forEach(o => {
        o.style.pointerEvents = 'none';
        o.style.display = 'none';
        o.classList.remove('show');
        if (o.parentNode) o.remove();
      });
      try { window.parent?.postMessage({ type: 'popup:close' }, '*'); } catch (_) {}

      if (this._escHandler) document.removeEventListener('keydown', this._escHandler);
      if (!silent && this.lastFocus && this.lastFocus.focus) {
        try { this.lastFocus.focus(); } catch (_) {}
      }
      this.current = null;
    },

    /* Confirmation popup: required reason support + impact preview */
    confirm({ title, message = '', impact = null, requireReason = false, reasonLabel = 'เหตุผล (บังคับ)', danger = false, onConfirm, confirmLabel = 'ยืนยัน' }) {
      let content = '<p class="muted">' + message + '</p>';
      if (impact) {
        content += '<div class="glass-soft panel" style="padding:12px;margin:12px 0"><strong>ผลกระทบที่จะเกิดขึ้น:</strong><ul style="margin:6px 0 0 18px">' +
          impact.map((i) => '<li>' + i + '</li>').join('') + '</ul></div>';
      }
      if (requireReason) {
        content += '<div class="field"><label>' + reasonLabel + '</label>' +
          '<textarea class="input" name="reason" rows="2" placeholder="ระบุเหตุผล (อย่างน้อย 5 ตัวอักษร)"></textarea>' +
          '<div class="field-error">กรุณาระบุเหตุผลอย่างน้อย 5 ตัวอักษร</div></div>';
      }
      this.open({
        title, content, danger, confirmLabel,
        onConfirm: async (overlay) => {
          const reasonEl = overlay.querySelector('[name=reason]');
          const reason = reasonEl ? reasonEl.value.trim() : '';
          if (requireReason && reason.length < 5) {
            const f = reasonEl.closest('.field');
            f.classList.add('has-error');
            return; // stay open until valid
          }
          await onConfirm(reason);
          this.close();
        },
      });
    },
  };
  window.BelugaPopup = Popup;

  /* ---------------- Form helper: validation under inputs ---------------- */
  const Form = {
    validate(overlay) {
      let ok = true;
      overlay.querySelectorAll('.field').forEach((f) => {
        const inp = f.querySelector('.input');
        const err = f.querySelector('.field-error');
        if (!inp || !err) return;
        const required = f.dataset.required === '1' || inp.hasAttribute('required');
        let bad = required && inp.value.trim() === '';
        if (!bad && inp.type === 'email' && inp.value && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(inp.value)) bad = true;
        if (!bad && inp.type === 'password' && inp.value && inp.value.length < 8) bad = true;
        f.classList.toggle('has-error', bad);
        if (bad) ok = false;
      });
      return ok;
    },
    collect(overlay) {
      const data = {};
      overlay.querySelectorAll('.input').forEach((inp) => {
        if (!inp.name) return;
        if (inp.type === 'checkbox') data[inp.name] = inp.checked;
        else if (inp.type === 'number') data[inp.name] = inp.value === '' ? null : Number(inp.value);
        else data[inp.name] = inp.value;
      });
      return data;
    },
    error(overlay, message) {
      Toast.error(message);
    },
  };
  window.BelugaForm = Form;

  /* ---------------- Universal Drawer ---------------- */
  const Drawer = {
    init() {
      const drawer = document.querySelector('.drawer');
      if (!drawer) return;
      const backdrop = document.querySelector('.drawer-backdrop') || (() => {
        const b = document.createElement('div');
        b.className = 'drawer-backdrop';
        document.body.appendChild(b);
        return b;
      })();

      const toggleBtn = document.querySelector('[data-drawer-toggle]');
      if (toggleBtn) toggleBtn.onclick = () => {
        if (window.innerWidth <= 900) {
          drawer.classList.toggle('mobile-open');
          backdrop.classList.toggle('show', drawer.classList.contains('mobile-open'));
        } else {
          drawer.classList.toggle('collapsed');
        }
      };

      const closeMobile = () => { drawer.classList.remove('mobile-open'); backdrop.classList.remove('show'); };
      backdrop.onclick = closeMobile;
      drawer.querySelectorAll('.nav-item').forEach((n) => n.addEventListener('click', closeMobile));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeMobile(); });

      // Real-time Physics-based Drawer Touch Tracking (Follow-your-finger + Inertia)
      let startX = 0, currentX = 0, lastX = 0, lastT = 0, velocityX = 0;
      let isTrackingDrawer = false;
      let drawerWidth = 270;
      let stopDrawerSpring = null;

      document.addEventListener('touchstart', (e) => {
        if (window.innerWidth > 900) return;
        const touch = e.touches[0];
        const isOpen = drawer.classList.contains('mobile-open');

        // Only start tracking if swiping from left edge (< 55px) or drawer is already open
        if (!isOpen && touch.clientX > 55) return;
        if (isOpen && touch.clientX > drawerWidth + 40) return;

        isTrackingDrawer = true;
        startX = touch.clientX;
        currentX = isOpen ? 0 : -drawerWidth;
        lastX = touch.clientX;
        lastT = performance.now();
        velocityX = 0;

        if (stopDrawerSpring) stopDrawerSpring();
        drawer.classList.add('dragging');
      }, { passive: true });

      document.addEventListener('touchmove', (e) => {
        if (!isTrackingDrawer || window.innerWidth > 900) return;
        const touch = e.touches[0];
        const now = performance.now();
        const dt = Math.max(1, now - lastT);

        velocityX = (touch.clientX - lastX) / dt; // px/ms
        lastX = touch.clientX;
        lastT = now;

        const delta = touch.clientX - startX;
        const isOpen = drawer.classList.contains('mobile-open');

        let targetX = isOpen ? Math.min(0, delta) : Math.min(0, -drawerWidth + delta);
        // Rubber-band resistance if dragged past fully open (x > 0)
        if (isOpen && delta > 0) {
          targetX = Math.pow(delta, 0.72) * 2;
        }

        currentX = targetX;
        drawer.style.transform = `translateX(${currentX}px)`;

        // Adjust backdrop opacity in real time according to drawer position
        const progress = Math.max(0, Math.min(1, (currentX + drawerWidth) / drawerWidth));
        backdrop.style.display = 'block';
        backdrop.style.opacity = `${progress}`;
      }, { passive: true });

      document.addEventListener('touchend', () => {
        if (!isTrackingDrawer || window.innerWidth > 900) return;
        isTrackingDrawer = false;
        drawer.classList.remove('dragging');

        const isOpen = drawer.classList.contains('mobile-open');
        const flickOpen = velocityX > 0.42;
        const flickClose = velocityX < -0.42;
        const passedMidpoint = currentX > (-drawerWidth * 0.55);

        const shouldOpen = flickOpen || (!flickClose && passedMidpoint);

        const targetPos = shouldOpen ? 0 : -drawerWidth;
        stopDrawerSpring = FluidPhysics.animateSpring({
          start: currentX,
          target: targetPos,
          initialVelocity: velocityX * 1000,
          stiffness: 280,
          damping: 26,
          onUpdate: (x) => {
            drawer.style.transform = `translateX(${x}px)`;
            const p = Math.max(0, Math.min(1, (x + drawerWidth) / drawerWidth));
            backdrop.style.opacity = `${p}`;
          },
          onComplete: () => {
            drawer.style.transform = '';
            backdrop.style.opacity = '';
            if (shouldOpen) {
              drawer.classList.add('mobile-open');
              backdrop.classList.add('show');
            } else {
              closeMobile();
            }
          }
        });
      }, { passive: true });
    },
  };
  window.BelugaDrawer = Drawer;

  /* ---------------- Matched-geometry detail popup (Shared Element Transition) ---------------- */
  const Detail = {
    open(cardEl, renderHtml) {
      if (cardEl && cardEl.style) cardEl.style.viewTransitionName = 'card';
      const doOpen = () => {
        const ov = Popup.open({ title: '', content: renderHtml, size: 'popup-lg' });
        const p = ov.querySelector('.popup');
        if (p) p.style.viewTransitionName = 'card';
      };
      if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const transition = document.startViewTransition(doOpen);
        transition.finished.finally(() => {
          if (cardEl && cardEl.style) cardEl.style.viewTransitionName = '';
        });
      } else {
        doOpen(); // JS fallback — same content, spring popup
      }
    },
  };
  window.BelugaDetail = Detail;

  document.addEventListener('DOMContentLoaded', () => Drawer.init());
})();


  /* ---------------- Apple-Style Instant Trust Verification Modal ---------------- */
  window.BelugaTrust = {
    open({ role = 'seller', onSuccess = null }) {
      const isSeller = role === 'seller';
      const title = isSeller ? 'ข้อมูลเปิดร้านค้า & ยืนยันความน่าเชื่อถือ' : 'ยืนยันข้อมูลผู้ซื้อ & ที่อยู่จัดส่ง';

      const overlay = BelugaPopup.open({
        title: '',
        size: 'popup-trust',
        content: `
          <div class="trust-modal-head">
            <div class="trust-modal-icon">${isSeller ? '🏪' : '🛡️'}</div>
            <h2 style="font-size:var(--fs-xl);font-weight:800;margin:0 0 4px;color:var(--c-ink);">${title}</h2>
            <p class="muted" style="font-size:var(--fs-xs);margin:0;line-height:1.4;">
              กรอกข้อมูลจริงและแนบสมุดบัญชีเพื่อความปลอดภัย ตรวจสอบได้ และเปิดใช้งานได้ทันที
            </p>
          </div>

          <form id="trustVerificationForm" style="display:flex;flex-direction:column;gap:12px;">
            <input type="hidden" name="role_type" value="${role}">

            <div class="trust-section-title">
              <span>👤 1. ข้อมูลส่วนบุคคล (ตามตัวได้จริง)</span>
            </div>

            <div class="row" style="gap:10px;">
              <div class="field" style="flex:1;">
                <label style="font-size:12px;font-weight:600;">ชื่อจริง *</label>
                <input class="input" name="real_first_name" required placeholder="เช่น สมชาย" autocomplete="given-name">
              </div>
              <div class="field" style="flex:1;">
                <label style="font-size:12px;font-weight:600;">นามสกุลจริง *</label>
                <input class="input" name="real_last_name" required placeholder="เช่น ใจดี" autocomplete="family-name">
              </div>
            </div>

            <div class="field">
              <label style="font-size:12px;font-weight:600;">เบอร์โทรศัพท์ที่ติดต่อได้จริง *</label>
              <input class="input" type="tel" name="contact_phone" required placeholder="08x-xxx-xxxx" autocomplete="tel">
            </div>

            <div class="field">
              <label style="font-size:12px;font-weight:600;">ที่อยู่สำหรับติดต่อ / ส่งของจริง *</label>
              <textarea class="input" name="contact_address" rows="2" required placeholder="บ้านเลขที่ ถนน แขวง/ตำบล เขต/อำเภอ จังหวัด รหัสไปรษณีย์"></textarea>
            </div>

            <div class="trust-section-title">
              <span>🏦 2. บัญชีธนาคาร (ชื่อต้องตรงกับชื่อจริงข้างต้น)</span>
            </div>

            <div class="row" style="gap:10px;">
              <div class="field" style="flex:1;">
                <label style="font-size:12px;font-weight:600;">ธนาคาร *</label>
                <select class="input" name="bank_name" required>
                  <option value="">— เลือกธนาคาร —</option>
                  <option value="กสิกรไทย (KBANK)">กสิกรไทย (KBANK)</option>
                  <option value="ไทยพาณิชย์ (SCB)">ไทยพาณิชย์ (SCB)</option>
                  <option value="กรุงเทพ (BBL)">กรุงเทพ (BBL)</option>
                  <option value="กรุงไทย (KTB)">กรุงไทย (KTB)</option>
                  <option value="กรุงศรีอยุธยา (BAY)">กรุงศรีอยุธยา (BAY)</option>
                  <option value="ทหารไทยธนชาต (TTB)">ทหารไทยธนชาต (TTB)</option>
                  <option value="ออมสิน (GSB)">ออมสิน (GSB)</option>
                  <option value="อื่นๆ">อื่นๆ</option>
                </select>
              </div>
              <div class="field" style="flex:1;">
                <label style="font-size:12px;font-weight:600;">เลขที่บัญชีธนาคาร *</label>
                <input class="input" name="bank_account_no" inputmode="numeric" required placeholder="เฉพาะตัวเลข 10–12 หลัก">
              </div>
            </div>

            <div class="field">
              <label style="font-size:12px;font-weight:600;">ชื่อบัญชีธนาคาร (ต้องตรงกับชื่อ-สกุลจริง) *</label>
              <input class="input" name="bank_account_name" required placeholder="ชื่อ-นามสกุลเจ้าของบัญชี">
            </div>

            <div class="field">
              <label style="font-size:12px;font-weight:600;">📷 ภาพถ่ายหน้าสมุดบัญชี (Bank Book) *</label>
              <div class="trust-upload-drop" onclick="document.getElementById('trustBankBookInput').click()">
                <div style="font-size:24px;margin-bottom:4px;">📖</div>
                <div style="font-size:13px;font-weight:700;color:var(--c-primary);" id="trustBankBookLabel">คลิกเพื่อเลือกรูปหน้าสมุดบัญชี</div>
                <div class="muted" style="font-size:11px;">รองรับ JPG, PNG, WEBP หรือ PDF (ขนาดไม่เกิน 8MB)</div>
                <input type="file" id="trustBankBookInput" name="bank_book" accept="image/jpeg,image/png,image/webp,application/pdf" style="display:none;" required onchange="
                  const f = this.files[0];
                  if (f) document.getElementById('trustBankBookLabel').textContent = '✓ เลือกไฟล์แล้ว: ' + f.name;
                ">
              </div>
            </div>

            <div class="glass-soft panel" style="padding:10px 14px;font-size:11px;color:var(--c-muted);line-height:1.4;border-radius:var(--r-md);">
              💡 <strong>เปิดใช้งานทันที:</strong> เมื่อส่งข้อมูล คุณสามารถเริ่ม${isSeller ? 'ลงประกาศขาย' : 'สั่งซื้อสินค้า'}ได้ทันที และข้อมูลจะถูกส่งเข้าแผงควบคุมของแอดมินเพื่อตรวจสอบและมอบตราสัญลักษณ์ <strong>Verified Badge</strong> ต่อไป
            </div>

            <div class="row" style="gap:8px;margin-top:6px;justify-content:flex-end;">
              <button type="button" class="btn btn-ghost" onclick="BelugaPopup.close()">ยกเลิก</button>
              <button type="submit" class="btn btn-primary" id="btnSubmitTrust" style="padding:10px 24px;">✓ บันทึก &amp; เปิดใช้งานทันที</button>
            </div>
          </form>
        `
      });

      const form = overlay.querySelector('#trustVerificationForm');
      if (form) {
        form.onsubmit = async (e) => {
          e.preventDefault();
          const btn = document.getElementById('btnSubmitTrust');
          btn.disabled = true;
          btn.textContent = 'กำลังบันทึกข้อมูล...';

          const formData = new FormData(form);
          try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(BELUGA_BASE + '/api/verifications/submit-trust', {
              method: 'POST',
              headers: { 'X-CSRF-Token': csrfToken },
              body: formData
            });

            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.error || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');

            BelugaToast.success(data.message || 'บันทึกข้อมูลสำเร็จแล้ว!');
            BelugaPopup.close();

            if (typeof onSuccess === 'function') {
              onSuccess(data);
            } else {
              setTimeout(() => location.reload(), 600);
            }
          } catch (err) {
            BelugaToast.error(err.message || 'บันทึกข้อมูลไม่สำเร็จ');
            btn.disabled = false;
            btn.textContent = '✓ บันทึก & เปิดใช้งานทันที';
          }
        };
      }
    }
  };


  /* ---------------- Apple-Style Cart & Checkout System ---------------- */
  const CART_STORAGE_KEY = 'beluga_cart_v1';

  window.BelugaCart = {
    getItems() {
      try {
        const raw = localStorage.getItem(CART_STORAGE_KEY);
        const parsed = JSON.parse(raw || '[]');
        return Array.isArray(parsed) ? parsed : [];
      } catch (_) {
        return [];
      }
    },

    saveItems(items) {
      localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
      this.updateBadges();
    },

    add(listing) {
      const items = this.getItems();
      const existing = items.find(i => Number(i.id) === Number(listing.id));
      if (existing) {
        BelugaToast.info('สินค้านี้อยู่ในตะกร้าของคุณแล้ว');
        this.openCartPopup();
        return;
      }
      items.push({
        id: Number(listing.id),
        title: listing.title,
        price: Number(listing.price),
        image: listing.image || '',
        category: listing.category || '',
        seller_name: listing.seller_name || '',
        added_at: new Date().toISOString()
      });
      this.saveItems(items);
      BelugaToast.success('เพิ่มลงในตะกร้าเรียบร้อย (' + items.length + ' รายการ)');
    },

    remove(id) {
      let items = this.getItems();
      items = items.filter(i => Number(i.id) !== Number(id));
      this.saveItems(items);
      this.renderCartContent();
    },

    clear() {
      this.saveItems([]);
      this.renderCartContent();
    },

    count() {
      return this.getItems().length;
    },

    updateBadges() {
      const c = this.count();
      document.querySelectorAll('[data-cart-count]').forEach(el => {
        el.textContent = c;
        el.style.display = c > 0 ? 'flex' : 'none';
      });
    },

    openCartPopup() {
      BelugaPopup.open({
        title: '🛒 ตะกร้าสินค้าของคุณ',
        size: 'popup-lg',
        content: '<div id="cartModalContainer"></div>'
      });
      this.renderCartContent();
    },

    renderCartContent() {
      const container = document.getElementById('cartModalContainer');
      if (!container) return;
      const items = this.getItems();

      if (!items.length) {
        container.innerHTML = `
          <div style="text-align:center;padding:48px 20px;">
            <div style="font-size:48px;margin-bottom:12px;">🛍️</div>
            <h3 style="font-size:var(--fs-lg);font-weight:700;margin:0 0 6px;">ตะกร้าสินค้าว่างเปล่า</h3>
            <p class="muted" style="font-size:var(--fs-sm);margin:0 0 20px;">เลือกดูสินค้าที่ชอบแล้วกด "เพิ่มลงตะกร้า" เพื่อเก็บไว้ชำระเงิน</p>
            <button type="button" class="btn btn-primary" onclick="BelugaPopup.close()">เลือกดูสินค้าต่อ</button>
          </div>
        `;
        return;
      }

      const total = items.reduce((acc, cur) => acc + (Number(cur.price) || 0), 0);

      container.innerHTML = `
        <div style="display:flex;flex-direction:column;gap:12px;max-height:420px;overflow-y:auto;padding-right:4px;">
          ${items.map(item => `
            <div class="glass-soft" style="display:flex;align-items:center;gap:14px;padding:12px 16px;border-radius:14px;border:1px solid var(--c-line);">
              <div style="width:64px;height:64px;border-radius:10px;overflow:hidden;background:#f0f2f5;flex-shrink:0;">
                <img src="${item.image || (BELUGA_BASE + '/assets/img/placeholder.svg')}" style="width:100%;height:100%;object-fit:cover;" onerror="this.src='${BELUGA_BASE}/assets/img/placeholder.svg'">
              </div>
              <div style="flex:1;min-width:0;">
                <a href="${BELUGA_BASE}/listing/${item.id}" style="color:inherit;text-decoration:none;font-weight:700;font-size:14px;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden;">
                  ${item.title}
                </a>
                <div class="muted" style="font-size:11px;margin-top:2px;">ผู้ขาย: ${item.seller_name || 'สมาชิก Beluga'}</div>
                <div style="font-size:15px;font-weight:800;color:var(--c-primary);margin-top:4px;">
                  ฿${Number(item.price).toLocaleString('th-TH')}
                </div>
              </div>
              <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end;">
                <button type="button" class="btn btn-sm btn-primary" onclick="BelugaCart.checkoutSingle(${item.id})">สั่งซื้อ</button>
                <button type="button" class="btn btn-xs btn-ghost" onclick="BelugaCart.remove(${item.id})" style="color:var(--c-danger);">ลบ</button>
              </div>
            </div>
          `).join('')}
        </div>

        <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--c-line);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
          <div>
            <div class="muted" style="font-size:12px;">ยอดรวมสินค้าทั้งหมด (${items.length} ชิ้น):</div>
            <div style="font-size:22px;font-weight:800;color:var(--c-primary);">฿${total.toLocaleString('th-TH')}</div>
          </div>
          <div class="row" style="gap:8px;">
            <button type="button" class="btn btn-ghost" onclick="BelugaCart.clear()">ล้างตะกร้า</button>
            <button type="button" class="btn btn-primary" onclick="BelugaCart.checkoutAll()" style="padding:10px 24px;font-weight:700;">ชำระเงินทั้งหมด →</button>
          </div>
        </div>
      `;
    },

    checkoutSingle(id) {
      const items = this.getItems();
      const item = items.find(i => Number(i.id) === Number(id));
      if (!item) return;
      this.openCheckoutModal([item]);
    },

    checkoutAll() {
      const items = this.getItems();
      if (!items.length) return;
      this.openCheckoutModal(items);
    },

    buyNow(listing) {
      this.openCheckoutModal([{
        id: Number(listing.id),
        title: listing.title,
        price: Number(listing.price),
        image: listing.image || '',
        category: listing.category || '',
        seller_name: listing.seller_name || ''
      }]);
    },

    openCheckoutModal(checkoutItems) {
      if (!checkoutItems || !checkoutItems.length) return;
      const totalAmount = checkoutItems.reduce((acc, cur) => acc + (Number(cur.price) || 0), 0);
      const commissionRate = 0.03; // 3% Platform fee
      const commissionAmount = Math.round(totalAmount * commissionRate);

      BelugaPopup.open({
        title: '⚡ สั่งซื้อสินค้า & ชำระเงิน (Checkout)',
        size: 'popup-lg',
        content: `
          <div style="display:flex;flex-direction:column;gap:16px;">
            <div class="glass-soft" style="padding:14px;border-radius:14px;border:1px solid rgba(0,113,227,0.15);background:rgba(0,113,227,0.04);">
              <div style="font-weight:700;font-size:14px;margin-bottom:8px;color:var(--c-primary);">📦 รายการสินค้าที่สั่งซื้อ (${checkoutItems.length} รายการ)</div>
              ${checkoutItems.map(i => `
                <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;">
                  <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:320px;">• ${i.title}</span>
                  <strong>฿${Number(i.price).toLocaleString('th-TH')}</strong>
                </div>
              `).join('')}
              <div style="margin-top:8px;padding-top:8px;border-top:1px dashed var(--c-line);display:flex;justify-content:space-between;font-size:15px;font-weight:800;">
                <span>ยอดชำระสุทธิ:</span>
                <span style="color:var(--c-primary);">฿${totalAmount.toLocaleString('th-TH')}</span>
              </div>
            </div>

            <form id="checkoutSubmitForm" onsubmit="BelugaCart.handleCheckoutSubmit(event, ${JSON.stringify(checkoutItems.map(i => i.id))}, ${totalAmount})">
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div class="field">
                  <label style="font-weight:700;font-size:12px;">👤 ชื่อ-นามสกุล ผู้รับ *</label>
                  <input type="text" class="input" name="shipping_name" required placeholder="เช่น สมชาย ใจดี">
                </div>
                <div class="field">
                  <label style="font-weight:700;font-size:12px;">📞 เบอร์โทรศัพท์ *</label>
                  <input type="tel" class="input" name="shipping_phone" required placeholder="08x-xxx-xxxx">
                </div>
              </div>

              <div class="field" style="margin-bottom:12px;">
                <label style="font-weight:700;font-size:12px;">📍 ที่อยู่สำหรับจัดส่งสินค้า *</label>
                <textarea class="input" name="shipping_address" rows="2" required placeholder="บ้านเลขที่, อาคาร, ถนน, แขวง/ตำบล, เขต/อำเภอ, จังหวัด, รหัสไปรษณีย์"></textarea>
              </div>

              <div class="field" style="margin-bottom:14px;">
                <label style="font-weight:700;font-size:12px;">💳 ช่องทางชำระเงิน</label>
                <div class="glass-soft" style="padding:12px 14px;border-radius:12px;border:1px solid #10b981;background:rgba(16,185,129,0.05);display:flex;align-items:center;gap:12px;">
                  <div style="font-size:26px;">📱</div>
                  <div style="flex:1;">
                    <strong style="color:#065f46;font-size:13px;">พร้อมเพย์ QR Code / โอนเงินผ่านบัญชีธนาคาร</strong>
                    <div class="muted" style="font-size:11px;margin-top:2px;">คุ้มครองด้วย Beluga Escrow แพลตฟอร์มค้ำประกัน ปลอดภัย 100%</div>
                  </div>
                  <input type="hidden" name="payment_method" value="qr_promptpay">
                </div>
              </div>

              <div class="glass-soft" style="padding:10px 14px;border-radius:10px;font-size:11px;color:var(--c-muted);margin-bottom:16px;">
                🛡️ <strong>คุ้มครองโดย Beluga Escrow:</strong> ยอดเงินจะเข้าสู่บัญชีกลางของแพลตฟอร์มอย่างปลอดภัย ผู้ขายจะได้รับเงินเมื่อคุณตรวจรับของเรียบร้อย
              </div>

              <div class="row" style="gap:8px;justify-content:flex-end;">
                <button type="button" class="btn btn-ghost" onclick="BelugaPopup.close()">ยกเลิก</button>
                <button type="submit" class="btn btn-primary" id="btnConfirmPay" style="padding:10px 24px;font-weight:700;">✓ สั่งซื้อ &amp; ไปยังหน้าชำระเงิน (฿${totalAmount.toLocaleString('th-TH')})</button>
              </div>
            </form>
          </div>
        `
      });
    },

    async handleCheckoutSubmit(e, listingIds, totalAmount) {
      e.preventDefault();
      const form = e.target;
      const btn = document.getElementById('btnConfirmPay');
      btn.disabled = true;
      btn.textContent = 'กำลังบันทึกคำสั่งซื้อ...';

      const shippingName = form.elements.shipping_name ? form.elements.shipping_name.value.trim() : '';
      const shippingPhone = form.elements.shipping_phone ? form.elements.shipping_phone.value.trim() : '';
      const address = form.elements.shipping_address ? form.elements.shipping_address.value.trim() : '';
      const paymentMethod = form.elements.payment_method ? form.elements.payment_method.value.trim() : 'qr_promptpay';

      try {
        const firstId = listingIds[0];
        const res = await BelugaAPI.post('/orders/create', {
          listing_id: firstId,
          shipping_name: shippingName,
          shipping_phone: shippingPhone,
          shipping_address: address,
          payment_method: paymentMethod
        });

        // Remove bought items from cart
        let currentItems = this.getItems();
        currentItems = currentItems.filter(i => !listingIds.includes(Number(i.id)));
        this.saveItems(currentItems);

        const orderId = res.order_id;
        const orderNo = res.order_no;
        const targetUrl = res.redirect_url || ((window.BELUGA_BASE || '') + '/orders/detail?order_no=' + encodeURIComponent(orderNo));

        if (window.BelugaPopup) {
          BelugaPopup.close();
        }
        if (window.BelugaToast) {
          BelugaToast.success('🎉 สั่งซื้อสำเร็จ! กำลังนำไปยังหน้ารายละเอียดคำสั่งซื้อ...');
        }

        setTimeout(() => {
          window.location.href = targetUrl;
        }, 400);

      } catch (err) {
        if (window.BelugaToast) {
          BelugaToast.error(err.message || 'เกิดข้อผิดพลาดในการสั่งซื้อ');
        }
        btn.disabled = false;
        btn.textContent = '✓ ยืนยันการสั่งซื้อ';
      }
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    BelugaCart.updateBadges();
  });


  /* ---------------- Apple-Style Inbox Unread Notification System ---------------- */
  window.BelugaInboxBadge = {
    unreadCount: 0,
    intervalTimer: null,

    async fetchUnread() {
      if (document.hidden) return;
      if (!window.BELUGA_AUTH || !window.BELUGA_USER) {
        this.setCount(0);
        return;
      }
      try {
        const res = await BelugaAPI.get('/inbox');
        if (res && res.ok !== false) {
          const totalUnread = Number(res.unread || 0) + Number(res.notifications_unread || 0);
          this.setCount(totalUnread);
        } else {
          this.setCount(0);
        }
      } catch (_) {
        this.setCount(0);
      }
    },

    setCount(count) {
      const isAuth = !!(window.BELUGA_AUTH && window.BELUGA_USER);
      this.unreadCount = isAuth ? Math.max(0, Number(count) || 0) : 0;
      const displayStr = this.unreadCount > 99 ? '99+' : String(this.unreadCount);

      // 1. Update topbar badges: NEVER display if not logged in or count <= 0
      document.querySelectorAll('[data-inbox-count]').forEach(badge => {
        badge.textContent = displayStr;
        badge.style.display = (isAuth && this.unreadCount > 0) ? 'inline-flex' : 'none';
      });

      // 2. Update dashboard drawer badges: NEVER display if not logged in or count <= 0
      document.querySelectorAll('[data-inbox-drawer-count]').forEach(badge => {
        badge.textContent = displayStr + ' ใหม่';
        badge.style.display = (isAuth && this.unreadCount > 0) ? 'inline-block' : 'none';
      });
    },

    init() {
      if (!window.BELUGA_AUTH || !window.BELUGA_USER) {
        this.setCount(0);
        return;
      }
      this.fetchUnread();
      // Poll every 30 seconds only for logged-in user, and refresh immediately when tab becomes visible
      if (!this.intervalTimer) {
        this.intervalTimer = setInterval(() => this.fetchUnread(), 30000);
        document.addEventListener('visibilitychange', () => {
          if (!document.hidden) this.fetchUnread();
        });
      }
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    BelugaInboxBadge.init();
  });


  /* ---------------- Interactive Tracking & Delivery Map Component ---------------- */
  window.BelugaTracker = {
    async open({ orderId = 0, orderNo = '' }) {
      const overlay = BelugaPopup.open({
        title: '',
        size: 'popup-tracking',
        content: `
          <div style="text-align:center;padding:48px 20px;">
            <div class="spinner" style="margin:0 auto 12px;width:34px;height:34px;border:3px solid rgba(0,113,227,0.2);border-top-color:var(--c-primary);border-radius:50%;animation:spin 0.8s linear infinite;"></div>
            <p class="muted" style="font-size:14px;">กำลังเชื่อมต่อแผนที่และข้อมูลพัสดุ...</p>
          </div>
        `
      });

      const body = overlay.querySelector('.popup-body');

      try {
        const query = orderId ? 'order_id=' + orderId : 'order_no=' + encodeURIComponent(orderNo);
        const res = await BelugaAPI.get('/orders/track?' + query);
        const o = res.order;
        const trackings = res.trackings || [];
        const mapPoints = res.map_points || [];

        // Stepper state calculation
        const status = o.fulfillment_status; // pending, shipping, delivered, completed
        const steps = [
          { key: 'pending', title: 'สั่งซื้อแล้ว', done: true, current: status === 'pending' },
          { key: 'shipping', title: 'กำลังจัดส่ง', done: ['shipping','delivered','completed'].includes(status), current: status === 'shipping' },
          { key: 'delivered', title: 'จัดส่งสำเร็จ', done: ['delivered','completed'].includes(status), current: status === 'delivered' },
          { key: 'completed', title: 'ได้รับสินค้าแล้ว', done: status === 'completed', current: status === 'completed' }
        ];

        body.innerHTML = `
          <div class="tracking-header">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
              <div>
                <div style="font-size:11px;font-weight:700;color:var(--c-primary);text-transform:uppercase;letter-spacing:0.5px;">📦 รายละเอียดการจัดส่งพัสดุ</div>
                <h3 style="font-size:18px;font-weight:800;margin:2px 0;color:#0f172a;">${o.order_no}</h3>
                <div class="muted" style="font-size:13px;">สินค้า: <strong>${escapeHtml(o.listing_title)}</strong> (฿${Number(o.total_amount).toLocaleString('th-TH')})</div>
              </div>
              <div style="text-align:right;">
                ${o.courier_name && o.tracking_no ? `
                  <div style="background:#f1f5f9;border-radius:10px;padding:6px 14px;border:1px solid #e2e8f0;">
                    <div style="font-size:11px;color:#64748b;font-weight:600;">ขนส่ง: <strong>${escapeHtml(o.courier_name)}</strong></div>
                    <div style="font-family:monospace;font-size:14px;font-weight:800;color:var(--c-primary);letter-spacing:0.5px;">${escapeHtml(o.tracking_no)}</div>
                  </div>
                ` : `
                  <span class="badge warning" style="font-size:12px;padding:6px 12px;">⏳ ผู้ขายกำลังเตรียมพัสดุ</span>
                `}
              </div>
            </div>
          </div>

          <!-- Stepper -->
          <div class="tracking-stepper">
            ${steps.map((st, idx) => `
              <div class="tracking-step ${st.done ? 'is-done' : ''} ${st.current ? 'is-current' : ''}">
                <div class="tracking-step-dot">${st.done ? '✓' : idx + 1}</div>
                <div class="tracking-step-title">${st.title}</div>
              </div>
            `).join('')}
          </div>

          <!-- Leaflet Interactive Map -->
          <div id="trackingLiveMap" class="tracking-map-container"></div>

          <!-- Timeline & Action buttons -->
          <div class="tracking-timeline-body">
            <div style="font-size:13px;font-weight:700;color:#0f172a;margin-bottom:12px;">📍 ไทม์ไลน์สถานะการขนส่ง (Tracking History)</div>
            ${trackings.slice().reverse().map(t => `
              <div class="timeline-event-item">
                <div class="timeline-dot"></div>
                <div style="flex:1;">
                  <div style="display:flex;justify-content:space-between;align-items:center;">
                    <strong style="font-size:14px;color:#0f172a;">${escapeHtml(t.status_title)}</strong>
                    <span class="muted" style="font-size:11px;">${escapeHtml(t.created_at ? t.created_at.slice(5, 16) : '')}</span>
                  </div>
                  <div class="muted" style="font-size:12px;margin-top:2px;">${escapeHtml(t.status_desc || '')}</div>
                  ${t.location_name ? `<div style="font-size:11px;color:var(--c-primary);margin-top:2px;">📌 ${escapeHtml(t.location_name)}</div>` : ''}
                </div>
              </div>
            `).join('')}
          </div>

          <!-- Bottom Action Buttons -->
          <div style="padding:14px 24px;background:#f8fafc;border-top:1px solid var(--c-line);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div class="muted" style="font-size:12px;">
              📍 ที่อยู่จัดส่ง: ${escapeHtml(o.shipping_address ? (o.shipping_address.length > 45 ? o.shipping_address.slice(0, 45) + '...' : o.shipping_address) : '')}
            </div>

            <div class="row" style="gap:8px;">
              ${res.is_buyer && ['shipping', 'delivered'].includes(status) ? `
                <button type="button" class="btn btn-primary" onclick="BelugaTracker.confirmReceived(${o.id})" style="background:#10b981;border-color:#10b981;font-weight:700;padding:9px 20px;">
                  ✅ ได้รับสินค้าเรียบร้อยแล้ว
                </button>
              ` : ''}
              <button type="button" class="btn btn-ghost" onclick="BelugaPopup.close()">ปิดหน้าต่าง</button>
            </div>
          </div>
        `;

        // Render Leaflet Map
        setTimeout(() => {
          BelugaTracker.renderLeafletMap(mapPoints);
        }, 120);

      } catch (err) {
        body.innerHTML = `<div style="text-align:center;padding:40px;"><p style="color:var(--c-danger);">${err.message || 'ไม่สามารถโหลดข้อมูลการติดตามได้'}</p></div>`;
      }
    },

    renderLeafletMap(points) {
      const mapDiv = document.getElementById('trackingLiveMap');
      if (!mapDiv) return;

      // Ensure Leaflet is loaded
      if (typeof L === 'undefined') {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(link);

        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = () => BelugaTracker.initLeafletInstance(points);
        document.head.appendChild(script);
      } else {
        BelugaTracker.initLeafletInstance(points);
      }
    },

    initLeafletInstance(points) {
      const mapDiv = document.getElementById('trackingLiveMap');
      if (!mapDiv) return;

      // Fallback default coordinates (Bangkok center)
      const defaultCenter = [13.7563, 100.5018];
      const initialCenter = (points && points.length > 0) ? [points[points.length - 1].lat, points[points.length - 1].lng] : defaultCenter;

      const map = L.map('trackingLiveMap', {
        zoomControl: true,
        attributionControl: false
      }).setView(initialCenter, 12);

      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19
      }).addTo(map);

      if (!points || !points.length) {
        L.marker(defaultCenter).addTo(map).bindPopup('<b>ศูนย์กลาง Beluga Platform</b><br>กำลังเตรียมข้อมูลพิกัดการจัดส่ง').openPopup();
        return;
      }

      const latlngs = [];
      points.forEach((p, idx) => {
        const pos = [p.lat, p.lng];
        latlngs.push(pos);

        const isLast = idx === points.length - 1;
        const iconHtml = idx === 0 ? '🏬' : (isLast ? '📍' : '🚚');

        const customIcon = L.divIcon({
          className: 'custom-map-pin',
          html: `<div style="width:34px;height:34px;border-radius:50%;background:${isLast ? '#10b981' : '#0071e3'};color:#fff;display:grid;place-items:center;font-size:16px;box-shadow:0 3px 10px rgba(0,0,0,0.3);border:2px solid #fff;">${iconHtml}</div>`,
          iconSize: [34, 34],
          iconAnchor: [17, 34],
          popupAnchor: [0, -34]
        });

        const marker = L.marker(pos, { icon: customIcon }).addTo(map);
        marker.bindPopup(`<b>${escapeHtml(p.title)}</b><br>${escapeHtml(p.location || '')}<br><span style="font-size:11px;color:#64748b;">${p.time || ''}</span>`);
        if (isLast) marker.openPopup();
      });

      // Draw route connecting line
      if (latlngs.length > 1) {
        L.polyline(latlngs, {
          color: '#0071e3',
          weight: 4,
          opacity: 0.85,
          dashArray: '6, 8'
        }).addTo(map);

        map.fitBounds(L.latLngBounds(latlngs), { padding: [40, 40] });
      }
    },

    async confirmReceived(orderId) {
      BelugaPopup.confirm({
        title: 'ยืนยันได้รับสินค้าเรียบร้อยแล้ว?',
        message: 'เมื่อกดยืนยัน ระบบจะปิดคำสั่งซื้อ และแจ้งไปยังผู้ดูแลระบบเพื่อทำการตรวจสอบและอนุมัติโอนเงินให้ผู้ขายต่อไป',
        confirmLabel: '✓ ยืนยันได้รับสินค้าแล้ว',
        onConfirm: async () => {
          try {
            const res = await BelugaAPI.post('/orders/receive', { order_id: orderId });
            BelugaToast.success(res.message || 'ยืนยันการรับสินค้าสำเร็จ!');
            BelugaPopup.close();
            setTimeout(() => location.reload(), 600);
          } catch (err) {
            BelugaToast.error(err.message || 'ยืนยันไม่สำเร็จ');
          }
        }
      });
    }
  };


  /* ---------------- Apple-Style Listing Cards Interaction ---------------- */
  window.BelugaListing = {
    async toggleFav(button, listingId, event) {
      if (event) {
        event.preventDefault();
        event.stopPropagation();
      }
      if (!listingId) return;
      const isFav = button.getAttribute('data-favorited') === '1';
      const targetState = !isFav;
      button.disabled = true;
      try {
        const res = await BelugaAPI.post('/listings/favorite', { id: listingId, favorite: targetState });
        const fav = !!res.favorite;
        button.setAttribute('data-favorited', fav ? '1' : '0');
        button.classList.toggle('is-favorited', fav);
        const icon = button.querySelector('svg');
        if (icon) {
          icon.setAttribute('fill', fav ? 'currentColor' : 'none');
        }
        if (window.BelugaToast) {
          window.BelugaToast.success(fav ? 'บันทึกในรายการโปรดแล้ว' : 'นำออกจากรายการโปรดแล้ว');
        }
      } catch (err) {
        if (err.status === 401 || (err.message && (err.message.includes('เข้าสู่ระบบ') || err.message.includes('Login') || err.message.includes('auth')))) {
          if (typeof openAuthModal === 'function') {
            openAuthModal('login');
          } else if (window.BelugaToast) {
            window.BelugaToast.info('กรุณาเข้าสู่ระบบเพื่อบันทึกรายการโปรด');
          }
        } else if (window.BelugaToast) {
          window.BelugaToast.error(err.message || 'ไม่สามารถบันทึกรายการโปรดได้');
        }
      } finally {
        button.disabled = false;
      }
    }
  };

  /* ---------------- Apple-Style Scroll Reveal & Ripple Interactions ---------------- */
  window.BelugaAppleInteractions = {
    // 1. Scroll-driven gradual entrance (IntersectionObserver)
    initScrollReveal() {
      // Automatically target common cards, sections, banners and bento items
      const targetSelectors = [
        '.apple-hero-keynote',
        '.apple-bento-item',
        '.apple-product-card',
        '.kingdom-card',
        '.kingdom-listing-card',
        '.kingdom-section',
        '.glass.panel',
        '.card.squircle',
        '.apple-reveal'
      ];

      const elements = document.querySelectorAll(targetSelectors.join(', '));
      if (!('IntersectionObserver' in window)) {
        elements.forEach(el => el.classList.add('is-revealed'));
        return;
      }

      const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-revealed');
            obs.unobserve(entry.target);
          }
        });
      }, {
        root: null,
        rootMargin: '0px 0px -40px 0px',
        threshold: 0.12
      });

      elements.forEach((el, idx) => {
        el.classList.add('apple-reveal');
        // Add subtle natural stagger delay for grid items
        const delayClass = `apple-reveal-delay-${(idx % 4) + 1}`;
        el.classList.add(delayClass);
        observer.observe(el);
      });
    },

    // 2. Ripple wave expanding out from button click point
    initRippleButtons() {
      document.addEventListener('pointerdown', (e) => {
        const targetBtn = e.target.closest('button, .btn, .btn-apple-primary, .btn-apple-secondary, .chat-send-btn, .apple-category-item');
        if (!targetBtn || targetBtn.closest('.popup-close-btn, .popup-close, .dashboard-popup-close')) return;

        targetBtn.classList.add('apple-btn-interactive');

        // Check if light button
        const style = window.getComputedStyle(targetBtn);
        const bg = style.backgroundColor;
        if (bg.includes('255, 255, 255') || bg.includes('245, 245, 247') || targetBtn.classList.contains('btn-ghost') || targetBtn.classList.contains('btn-apple-secondary')) {
          targetBtn.classList.add('apple-btn-light');
        }

        const rect = targetBtn.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const size = Math.max(rect.width, rect.height) * 1.8;

        const wave = document.createElement('span');
        wave.className = 'apple-ripple-wave';
        wave.style.width = `${size}px`;
        wave.style.height = `${size}px`;
        wave.style.left = `${x}px`;
        wave.style.top = `${y}px`;

        targetBtn.appendChild(wave);

        // Remove wave element when animation completes
        wave.addEventListener('animationend', () => {
          wave.remove();
        });
      }, { passive: true });
    },

    init() {
      this.initScrollReveal();
      this.initRippleButtons();
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    BelugaAppleInteractions.init();
  });

  /* ---------------- Global Immediate Close Trigger Delegator ---------------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.popup-close-btn, .popup-close, [data-act="cancel"], [data-popup-close], .btn-close, .modal-close, [onclick*="closeAuthModal"]');
    if (!btn) return;

    e.preventDefault();
    e.stopPropagation();

    // 1. If Auth Modal is active or triggered
    const authOverlay = document.getElementById('authModalOverlay');
    if (btn.closest('#authModalOverlay') || (authOverlay && authOverlay.style.display !== 'none')) {
      if (typeof closeAuthModal === 'function') {
        closeAuthModal();
      } else if (authOverlay) {
        authOverlay.style.pointerEvents = 'none';
        authOverlay.style.display = 'none';
        authOverlay.classList.remove('show');
      }
    }

    // 2. Dynamic Popups
    if (window.BelugaPopup) {
      window.BelugaPopup.close();
    }

    // 3. Dialogs
    const dialog = btn.closest('dialog');
    if (dialog && typeof dialog.close === 'function' && dialog.open) {
      dialog.close();
    }
  }, true);
// =========================================================
// Apple Custom Dropdown — Clean Floating Overlay
// =========================================================
(function () {
  'use strict';

  function initDropdown(dropdown) {
    if (!dropdown) return;
    var trigger = dropdown.querySelector('[data-dropdown-trigger]');
    var menu = dropdown.querySelector('[data-dropdown-menu]');
    var hidden = document.getElementById('categorySelectHidden');
    var valueEl = dropdown.querySelector('[data-dropdown-value]');
    if (!trigger || !menu) return;
    var items = Array.prototype.slice.call(menu.querySelectorAll('.apple-search-dropdown-item'));

    // Set initial selected value from markup
    var initial = menu.querySelector('.apple-search-dropdown-item[data-selected="true"]');
    if (initial) {
      if (valueEl) valueEl.textContent = initial.textContent.trim();
      if (hidden) hidden.value = initial.getAttribute('data-value') || '0';
    }

    function close() {
      dropdown.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function open() {
      // Close other dropdowns first
      closeAllDropdowns();
      dropdown.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      var selected = menu.querySelector('.apple-search-dropdown-item[data-selected="true"]') || items[0];
      if (selected) selected.focus({ preventScroll: true });
    }

    trigger.addEventListener('click', function (e) {
      e.stopPropagation();
      if (dropdown.classList.contains('is-open')) close();
      else open();
    });

    items.forEach(function (item) {
      item.addEventListener('click', function () {
        var value = item.getAttribute('data-value') || '0';
        items.forEach(function (i) { i.setAttribute('data-selected', 'false'); });
        item.setAttribute('data-selected', 'true');
        if (valueEl) valueEl.textContent = item.textContent.trim();
        if (hidden) hidden.value = value;
        close();
        var form = dropdown.closest('form');
        if (form) form.requestSubmit();
      });
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
      if (!dropdown.contains(e.target)) close();
    });

    // Keyboard navigation
    menu.addEventListener('keydown', function (e) {
      var current = menu.querySelector(':focus');
      var idx = items.indexOf(current);
      if (e.key === 'Escape') {
        close();
        trigger.focus({ preventScroll: true });
      } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        var next = items[(idx + 1) % items.length];
        if (next) next.focus();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        var prev = items[(idx - 1 + items.length) % items.length];
        if (prev) prev.focus();
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (current) current.click();
      } else if (e.key === 'Tab') {
        close();
      }
    });

    trigger.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        open();
      } else if (e.key === 'Escape') {
        close();
      }
    });
  }

  function closeAllDropdowns() {
    document.querySelectorAll('.apple-search-dropdown-wrap.is-open').forEach(function (d) {
      d.classList.remove('is-open');
      var trigger = d.querySelector('[data-dropdown-trigger]');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
    });
  }

  // Close any open dropdown whenever clicking outside or opening modal
  document.addEventListener('click', function (e) {
    if (e.target.closest('.apple-search-dropdown-wrap')) return;
    closeAllDropdowns();
  }, true);

  function initAll() {
    document.querySelectorAll('[data-dropdown]').forEach(initDropdown);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
