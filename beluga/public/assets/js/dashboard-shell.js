(() => {
  const shell = document.getElementById('userDashboardShell');
  if (!shell) return;

  const frame = document.getElementById('dashboardContentFrame');
  const frameLoading = document.getElementById('dashboardFrameLoading');
  const drawer = document.getElementById('userDashboardDrawer');
  const backdrop = document.getElementById('dashboardDrawerBackdrop');
  const menuToggle = document.getElementById('dashboardMenuToggle');
  const popup = document.getElementById('dashboardPopup');
  const popupFrame = document.getElementById('dashboardPopupFrame');
  const popupTitle = document.getElementById('dashboardPopupTitle');
  const popupSubtitle = document.getElementById('dashboardPopupSubtitle');
  const profilePopup = document.getElementById('dashboardProfilePopup');
  const avatarInput = document.getElementById('dashboardAvatarInput');
  const avatarStatus = document.getElementById('dashboardAvatarStatus');
  const base = window.BELUGA_BASE || '';
  const basePath = new URL(base || '/', window.location.origin).pathname.replace(/\/$/, '');
  const contentPaths = {
    overview: '/dashboard/content/overview',
    seller: '/dashboard/content/seller',
    'new-listing': '/dashboard/content/new-listing',
    verification: '/dashboard/content/verification',
    issues: '/dashboard/content/issues',
  };
  const routeSections = {
    '/dashboard': 'overview',
    '/dashboard/seller': 'seller',
    '/dashboard/new-listing': 'new-listing',
    '/dashboard/verification': 'verification',
    '/dashboard/issues': 'issues',
  };
  const popupRoutes = {
    '/dashboard/inbox': 'inbox',
    '/dashboard/chat': 'chat',
    '/dashboard/profile': 'profile',
    '/dashboard/packages': 'packages',
    '/chat': 'chat',
  };
  const popupDetails = {
    inbox: {title: 'กล่องข้อความ', subtitle: 'บทสนทนาและการแจ้งเตือนของคุณ', src: '/dashboard/content/inbox?embed=1'},
    chat: {title: 'แชท', subtitle: 'สนทนากับผู้ซื้อและผู้ขายโดยไม่ออกจากแดชบอร์ด', src: '/chat?embed=1'},
    packages: {title: 'แพ็กเกจร้านค้า', subtitle: 'เลือกแพ็กเกจและแจ้งชำระโดยไม่ออกจากแดชบอร์ด', src: '/packages?embed=1'},
  };
  let currentSection = shell.dataset.section || 'overview';
  let currentPopup = '';
  let pendingScrollTarget = '';

  function setDrawerOpen(open) {
    const mobile = window.matchMedia('(max-width: 900px)').matches;
    if (mobile) {
      drawer.classList.toggle('is-open', open);
      backdrop.classList.toggle('is-visible', open);
      document.body.classList.toggle('dashboard-drawer-open', open);
    } else {
      shell.classList.toggle('is-collapsed', !open);
      document.body.classList.remove('dashboard-drawer-open');
    }
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'ปิดเมนู' : 'เปิดเมนู');
  }

  function closePopup() {
    if (popup.open) popup.close();
    if (profilePopup.open) profilePopup.close();
    currentPopup = '';
    popupFrame.src = 'about:blank';
  }

  function setLocation(section, popupName, extra = {}, push = true) {
    const url = new URL(base + '/dashboard', window.location.origin);
    if (section !== 'overview') url.searchParams.set('section', section);
    if (popupName) url.searchParams.set('popup', popupName);
    Object.entries(extra).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, String(value));
    });
    const method = push ? 'pushState' : 'replaceState';
    window.history[method]({section, popup: popupName || ''}, '', url.pathname + url.search);
  }

  function activateSection(section, options = {}) {
    if (!contentPaths[section]) return;
    closePopup();
    currentSection = section;
    pendingScrollTarget = options.scrollTarget || '';
    document.querySelectorAll('[data-dashboard-section]').forEach(button => {
      button.classList.toggle('is-active', button.dataset.dashboardSection === section);
      button.setAttribute('aria-current', button.dataset.dashboardSection === section ? 'page' : 'false');
    });
    const title = document.querySelector(`[data-dashboard-section="${CSS.escape(section)}"] span:last-child`);
    document.getElementById('dashboardTopbarTitle').textContent = title ? title.textContent : 'พื้นที่ของฉัน';

    const url = new URL(base + contentPaths[section], window.location.origin);
    url.searchParams.set('embed', '1');
    if (section === 'new-listing' && options.editId) url.searchParams.set('edit', String(options.editId));
    frameLoading.classList.add('is-visible');
    frame.classList.remove('is-entering');
    if (frame.src !== url.href) frame.src = url.href;
    else {
      frameLoading.classList.remove('is-visible');
      if (pendingScrollTarget) sendScrollTarget();
    }
    if (options.updateHistory !== false) {
      const extra = section === 'new-listing' && options.editId ? {edit: options.editId} : {};
      setLocation(section, '', extra, options.push !== false);
    }
    if (window.matchMedia('(max-width: 900px)').matches) setDrawerOpen(false);
  }

  function sendScrollTarget() {
    if (!pendingScrollTarget) return;
    try {
      frame.contentWindow.postMessage({type: 'dashboard:scroll', target: pendingScrollTarget}, window.location.origin);
    } catch (error) {
      frameLoading.classList.remove('is-visible');
    }
    pendingScrollTarget = '';
  }

  function openPopup(name, options = {}) {
    if (name === 'profile') {
      if (popup.open) popup.close();
      currentPopup = 'profile';
      if (!profilePopup.open) profilePopup.showModal();
    } else if (popupDetails[name]) {
      if (profilePopup.open) profilePopup.close();
      currentPopup = name;
      popupTitle.textContent = popupDetails[name].title;
      popupSubtitle.textContent = popupDetails[name].subtitle;
      const src = base + (options.src || popupDetails[name].src);
      if (popupFrame.src !== src) popupFrame.src = src;
      if (!popup.open) popup.showModal();
    } else {
      return;
    }

    function updateAvatar(url) {
      document.querySelectorAll('.dashboard-avatar-button, .dashboard-profile-avatar, .dashboard-profile-avatar-large').forEach(container => {
        let image = container.querySelector('img');
        if (!image) {
          image = document.createElement('img');
          container.appendChild(image);
        }
        image.src = url;
        image.alt = 'รูปโปรไฟล์';
        image.hidden = false;
        const initials = container.querySelector('span');
        if (initials) initials.hidden = true;
      });
    }

    async function uploadAvatar(file) {
      if (!file) return;
      if (file.size < 1 || file.size > 4 * 1024 * 1024) {
        avatarStatus.textContent = 'รูปโปรไฟล์ต้องมีขนาดไม่เกิน 4 MB';
        return;
      }

      const formData = new FormData();
      formData.append('avatar', file);
      avatarStatus.textContent = 'กำลังบันทึกรูปโปรไฟล์…';
      avatarInput.disabled = true;
      try {
        const result = await window.BelugaAPI.upload('/profile/avatar', formData);
        if (!result.ok || !result.data?.avatar_url) {
          throw new Error(result.error || 'บันทึกรูปโปรไฟล์ไม่สำเร็จ');
        }
        updateAvatar(result.data.avatar_url);
        avatarStatus.textContent = 'อัปเดตรูปโปรไฟล์แล้ว';
        if (window.BelugaToast) window.BelugaToast.success('อัปเดตรูปโปรไฟล์แล้ว');
      } catch (error) {
        avatarStatus.textContent = error.message || 'บันทึกรูปโปรไฟล์ไม่สำเร็จ';
        if (window.BelugaToast) window.BelugaToast.error(avatarStatus.textContent);
      } finally {
        avatarInput.disabled = false;
        avatarInput.value = '';
      }
    }
    if (window.matchMedia('(max-width: 900px)').matches) setDrawerOpen(false);
    if (options.updateHistory !== false) setLocation(currentSection, name, options.params || {}, options.push !== false);
  }

  function handleRoute(pathname, search = '') {
    const url = new URL(pathname + search, window.location.origin);
    const appPath = url.pathname.startsWith(basePath) ? url.pathname.slice(basePath.length) || '/' : url.pathname;
    const popupName = url.searchParams.get('popup') || popupRoutes[appPath] || '';
    let section = url.searchParams.get('section') || routeSections[appPath] || 'overview';
    if (appPath === '/dashboard/inbox' || appPath === '/dashboard/chat' || appPath === '/dashboard/profile' || appPath === '/chat') {
      section = url.searchParams.get('section') || 'overview';
    }
    const editId = url.searchParams.get('edit');
    activateSection(section, {updateHistory: false, editId});
    if (popupName) {
      const params = {};
      url.searchParams.forEach((value, key) => {
        if (!['popup', 'section', 'embed'].includes(key)) params[key] = value;
      });
      if (popupName === 'chat') {
        const chatUrl = new URL(base + '/chat?embed=1', window.location.origin);
        url.searchParams.forEach((value, key) => {
          if (!['popup', 'section', 'embed'].includes(key)) chatUrl.searchParams.set(key, value);
        });
        openPopup('chat', {updateHistory: false, src: chatUrl.pathname.slice(basePath.length) + chatUrl.search});
      } else if (popupName === 'inbox' && params.thread_id) {
        const inboxUrl = new URL(base + popupDetails.inbox.src, window.location.origin);
        url.searchParams.forEach((value, key) => {
          if (!['popup', 'section', 'embed'].includes(key)) inboxUrl.searchParams.set(key, value);
        });
        openPopup('inbox', {updateHistory: false, src: inboxUrl.pathname.slice(basePath.length) + inboxUrl.search});
      } else {
        openPopup(popupName, {updateHistory: false, params});
      }
    } else {
      closePopup();
    }
  }

  document.getElementById('dashboardMenuToggle').addEventListener('click', () => {
    const open = window.matchMedia('(max-width: 900px)').matches
      ? !drawer.classList.contains('is-open')
      : shell.classList.contains('is-collapsed');
    setDrawerOpen(open);
  });
  backdrop.addEventListener('click', () => setDrawerOpen(false));
  document.querySelectorAll('[data-dashboard-section]').forEach(button => {
    const label = button.querySelector('span:last-child')?.textContent?.trim() || 'แดชบอร์ด';
    button.setAttribute('aria-label', label);
    button.title = label;
    button.addEventListener('click', () => activateSection(button.dataset.dashboardSection, {
      scrollTarget: button.dataset.scrollTarget || '',
    }));
  });
  document.querySelectorAll('[data-dashboard-popup]').forEach(button => {
    button.addEventListener('click', () => openPopup(button.dataset.dashboardPopup));
  });
  document.getElementById('dashboardPopupClose').addEventListener('click', () => {
    closePopup();
    setLocation(currentSection, '', {}, true);
  });
  popup.addEventListener('click', event => {
    if (event.target === popup) {
      closePopup();
      setLocation(currentSection, '', {}, false);
    }
  });
  profilePopup.addEventListener('click', event => {
    if (event.target === profilePopup) profilePopup.close();
  });
  popup.addEventListener('close', () => {
    popupFrame.src = 'about:blank';
    if (currentPopup !== '') {
      currentPopup = '';
      setLocation(currentSection, '', {}, false);
    }
  });
  profilePopup.addEventListener('close', () => {
    if (currentPopup === 'profile') {
      currentPopup = '';
      setLocation(currentSection, '', {}, false);
    }
  });
  document.querySelectorAll('[data-close-dialog="dashboardProfilePopup"]').forEach(button => {
    button.addEventListener('click', () => profilePopup.close());
  });
  avatarInput.addEventListener('change', () => uploadAvatar(avatarInput.files?.[0]));
  frame.addEventListener('load', () => {
    frameLoading.classList.remove('is-visible');
    frame.classList.remove('is-entering');
    void frame.offsetWidth;
    frame.classList.add('is-entering');
    sendScrollTarget();
  });
  window.addEventListener('message', event => {
    if (event.origin !== window.location.origin || !event.data) return;
    if (event.data.type === 'dashboard:close-popup') {
      if (!popup.open && !profilePopup.open) return;
      closePopup();
      setLocation(currentSection, '', {}, false);
      return;
    }
    if (event.data.type !== 'dashboard:navigate') return;
    if (event.data.popup) {
      const params = event.data.params || {};
      const popupRoute = event.data.route || (popupDetails[event.data.popup] && popupDetails[event.data.popup].src);
      openPopup(event.data.popup, {src: popupRoute, params});
      return;
    }
    if (event.data.section && contentPaths[event.data.section]) {
      activateSection(event.data.section, {editId: event.data.editId, scrollTarget: event.data.scrollTarget || ''});
    }
  });
  window.addEventListener('popstate', () => handleRoute(window.location.pathname, window.location.search));
  window.addEventListener('resize', () => {
    if (!window.matchMedia('(max-width: 900px)').matches) {
      drawer.classList.remove('is-open');
      backdrop.classList.remove('is-visible');
      document.body.classList.remove('dashboard-drawer-open');
    }
  });
  window.addEventListener('keydown', event => {
    if (event.key === 'Escape' && drawer.classList.contains('is-open')) setDrawerOpen(false);
  });

  handleRoute(window.location.pathname, window.location.search);
})();
