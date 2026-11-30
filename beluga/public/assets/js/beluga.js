/* =====================================================================
   BELUGA.SHARED JS — Vanilla modules shared by public + admin.
   Modules: API, Popup, Toast, Drawer, Form, Detail (matched geometry).
   Rules enforced here: no success toast before backend confirmation,
   loading states prevent double submit, ESC/backdrop close, focus mgmt.
   ===================================================================== */
(function () {
  'use strict';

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
        throw new Error(data.error || 'เกิดข้อผิดพลาดจากเซิร์ฟเวอร์ (' + res.status + ')');
      }
      return data;
    },
    get(path) { return this.call(path, { method: 'GET' }); },
    post(path, body) { return this.call(path, { method: 'POST', body }); },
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
        '<div class="popup-head"><div class="popup-title"></div>' +
        '<button class="popup-close" aria-label="ปิด">&times;</button></div>' +
        '<div class="popup-body"></div>' +
        (onConfirm ? '<div class="popup-foot"><button class="btn btn-ghost" data-act="cancel">ยกเลิก</button>' +
          '<button class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-act="confirm"></button></div>' : '') +
        '</div>';
      overlay.querySelector('.popup-title').textContent = title;
      overlay.querySelector('.popup-body').innerHTML = content;
      if (onConfirm) overlay.querySelector('[data-act="confirm"]').textContent = confirmLabel;

      document.body.appendChild(overlay);
      this.current = { overlay, onConfirm, onMount };

      // Focus management
      const firstField = overlay.querySelector('input, select, textarea, button[data-act="confirm"]');
      if (firstField) setTimeout(() => firstField.focus(), 60);

      // Close handlers: X, cancel, backdrop, ESC
      overlay.querySelector('.popup-close').onclick = () => this.close();
      const cancelBtn = overlay.querySelector('[data-act="cancel"]');
      if (cancelBtn) cancelBtn.onclick = () => this.close();
      overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) this.close(); });
      this._escHandler = (e) => { if (e.key === 'Escape') this.close(); };
      document.addEventListener('keydown', this._escHandler);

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
      const o = document.querySelector('.popup-overlay.show');
      if (o) o.remove();
      if (this._escHandler) document.removeEventListener('keydown', this._escHandler);
      if (!silent && this.lastFocus && this.lastFocus.focus) this.lastFocus.focus();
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

      // Swipe to open/close on mobile
      let x0 = null;
      document.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
      document.addEventListener('touchend', (e) => {
        if (x0 === null || window.innerWidth > 900) { x0 = null; return; }
        const dx = e.changedTouches[0].clientX - x0;
        if (x0 < 40 && dx > 60) { drawer.classList.add('mobile-open'); backdrop.classList.add('show'); }
        else if (drawer.classList.contains('mobile-open') && dx < -60) closeMobile();
        x0 = null;
      }, { passive: true });
    },
  };
  window.BelugaDrawer = Drawer;

  /* ---------------- Matched-geometry detail popup ---------------- */
  const Detail = {
    open(cardEl, renderHtml) {
      const doOpen = () => {
        const ov = Popup.open({ title: '', content: renderHtml, size: 'popup-lg' });
        ov.querySelector('.popup').style.viewTransitionName = 'card';
      };
      if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.startViewTransition(doOpen);
      } else {
        doOpen(); // JS fallback — same content, no transition
      }
    },
  };
  window.BelugaDetail = Detail;

  document.addEventListener('DOMContentLoaded', () => Drawer.init());
})();
