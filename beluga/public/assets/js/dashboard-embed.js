(() => {
  if (window.parent === window) return;

  const base = window.BELUGA_BASE || '';
  const basePath = new URL(base || '/', window.location.origin).pathname.replace(/\/$/, '');
  const routes = {
    '/dashboard': {section: 'overview'},
    '/dashboard/seller': {section: 'seller'},
    '/dashboard/new-listing': {section: 'new-listing'},
    '/dashboard/verification': {section: 'verification'},
    '/dashboard/inbox': {popup: 'inbox', route: '/dashboard/content/inbox?embed=1'},
    '/dashboard/chat': {popup: 'chat', route: '/chat?embed=1'},
    '/dashboard/profile': {popup: 'profile'},
    '/chat': {popup: 'chat'},
    '/packages': {popup: 'packages', route: '/packages?embed=1'},
  };

  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const target = event.target instanceof Element ? event.target : null;
    const link = target && target.closest('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download')) return;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    const pathname = url.pathname.startsWith(basePath)
      ? url.pathname.slice(basePath.length) || '/'
      : url.pathname;
    if (url.searchParams.get('embed') === '1'
      && ['/packages/checkout', '/packages/payment', '/packages/success'].includes(pathname)) return;
    const route = routes[pathname];
    if (!route) {
      if (pathname.startsWith('/dashboard/content/') && url.searchParams.get('embed') === '1') return;
      event.preventDefault();
      window.parent.location.assign(url.href);
      return;
    }

    event.preventDefault();
    window.parent.postMessage({
      type: 'dashboard:navigate',
      section: route.section,
      popup: route.popup,
      route: route.route || (route.popup === 'chat' ? pathname + url.search : undefined),
      editId: pathname === '/dashboard/new-listing' ? url.searchParams.get('edit') : undefined,
      scrollTarget: url.searchParams.get('scroll') || '',
      params: Object.fromEntries(url.searchParams.entries()),
    }, window.location.origin);
  });

  window.addEventListener('message', event => {
    if (event.origin !== window.location.origin || !event.data || event.data.type !== 'dashboard:scroll') return;
    const target = document.getElementById(String(event.data.target || ''));
    if (target) target.scrollIntoView({behavior: 'smooth', block: 'start'});
  });

  window.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      window.parent.postMessage({type: 'dashboard:close-popup'}, window.location.origin);
    }
  });
})();
