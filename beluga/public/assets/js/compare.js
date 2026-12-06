(function () {
  'use strict';
  const key = 'beluga.compare.v1';

  const read = () => {
    try {
      const value = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(value) ? value.filter(item => Number.isInteger(Number(item.id)) && Number(item.id) > 0).slice(0, 5) : [];
    } catch (_) {
      return [];
    }
  };

  const write = items => {
    localStorage.setItem(key, JSON.stringify(items));
    renderTray();
  };

  const load = async items => {
    if (!items.length) return [];
    const query = items.map(item => item.id).join(',');
    const result = await BelugaAPI.get('/compare/listings?ids=' + encodeURIComponent(query));
    return result.listings || [];
  };

  function getCurrentListingContext() {
    const mainEl = document.querySelector('[data-current-listing-id]');
    if (!mainEl) return null;
    const id = Number(mainEl.dataset.currentListingId);
    const categoryId = Number(mainEl.dataset.categoryId);
    return (id && id > 0) ? { id, categoryId } : null;
  }

  function syncButtons() {
    const items = read();
    const ids = new Set(items.map(i => Number(i.id)));
    document.querySelectorAll('[data-compare-add]').forEach(button => {
      const id = Number(button.dataset.compareAdd);
      if (ids.has(id)) {
        button.innerHTML = '✓ เทียบแล้ว';
        button.classList.add('is-compared');
      } else {
        if (button.classList.contains('is-compared')) {
          button.classList.remove('is-compared');
          button.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg><span>เทียบ</span>';
        }
      }
    });
  }

  function renderTray() {
    syncButtons();
    let tray = document.getElementById('compareTray');
    const items = read();
    if (!items.length) {
      if (tray) tray.remove();
      return;
    }
    if (!tray) {
      tray = document.createElement('aside');
      tray.id = 'compareTray';
      tray.className = 'glass panel squircle';
      tray.style.cssText = 'position:fixed;z-index:calc(var(--z-popup) - 1);left:50%;bottom:18px;transform:translateX(-50%);width:min(720px,calc(100vw - 24px));padding:12px 16px;box-shadow:0 12px 36px rgba(15,23,42,.2);backdrop-filter:blur(18px);';
      document.body.appendChild(tray);
    }
    tray.innerHTML = '<div class="row spread" style="gap:12px"><div><strong>เปรียบเทียบ ' + items.length + '/5</strong><div data-compare-preview class="muted" style="font-size:12px">กำลังโหลด…</div></div><div class="row" style="gap:8px"><button type="button" class="btn btn-primary btn-sm" data-compare-open-popup>ดูเปรียบเทียบ</button><button type="button" class="btn btn-ghost btn-sm" data-compare-clear>ล้าง</button></div></div>';

    tray.querySelector('[data-compare-clear]').addEventListener('click', () => write([]));
    tray.querySelector('[data-compare-open-popup]').addEventListener('click', () => {
      openCompareModal(items.map(i => i.id));
    });

    load(items).then(listings => {
      const preview = tray && tray.querySelector('[data-compare-preview]');
      if (preview) preview.textContent = listings.map(listing => listing.title).join(' · ');
    }).catch(error => {
      const preview = tray && tray.querySelector('[data-compare-preview]');
      if (preview) preview.textContent = error.message || 'โหลดรายการเปรียบเทียบไม่สำเร็จ';
    });
  }

  function add(id, categoryId) {
    const items = read();
    if (items.some(item => Number(item.id) === id)) return;
    if (items.length >= 5) {
      BelugaToast.error('เปรียบเทียบได้สูงสุด 5 รายการ');
      return;
    }
    if (items.length && Number(items[0].categoryId) !== categoryId) {
      BelugaToast.error('เลือกประกาศในหมวดเดียวกันเพื่อเปรียบเทียบสเปก');
      return;
    }
    items.push({ id, categoryId });
    write(items);
    BelugaToast.success('เพิ่มรายการเพื่อเปรียบเทียบแล้ว');
  }

  /* ---------------- Fast In-Page Compare Popup ---------------- */
  async function openCompareModal(listingIds, currentId = null) {
    if (!listingIds || !listingIds.length) return;
    const uniqueIds = Array.from(new Set(listingIds.map(Number)));

    // Open initial loading modal
    const overlay = BelugaPopup.open({
      title: '⚡ เปรียบเทียบสเปกและราคา',
      size: 'popup-xl',
      content: '<div style="text-align:center;padding:40px 20px;"><div class="spinner" style="margin:0 auto 12px;width:32px;height:32px;border:3px solid rgba(0,113,227,0.2);border-top-color:var(--c-primary);border-radius:50%;animation:spin 0.8s linear infinite;"></div><p class="muted">กำลังดึงข้อมูลสเปกเพื่อเปรียบเทียบ...</p></div>'
    });

    const body = overlay.querySelector('.popup-body');

    try {
      const query = uniqueIds.join(',');
      const res = await BelugaAPI.get('/compare/listings?ids=' + encodeURIComponent(query));
      const listings = res.listings || [];

      if (!listings.length) {
        body.innerHTML = '<div style="text-align:center;padding:30px;"><p class="muted">ไม่พบข้อมูลประกาศสำหรับการเปรียบเทียบ</p></div>';
        return;
      }

      // If currentId is given, make sure it is at index 0 (first column)
      if (currentId) {
        const cIdx = listings.findIndex(l => Number(l.id) === Number(currentId));
        if (cIdx > 0) {
          const [cur] = listings.splice(cIdx, 1);
          listings.unshift(cur);
        }
      }

      renderPopupMatrix(listings, body, currentId, overlay);
    } catch (err) {
      body.innerHTML = '<div style="text-align:center;padding:30px;"><p style="color:var(--c-danger);">' + (err.message || 'ไม่สามารถโหลดข้อมูลเปรียบเทียบได้') + '</p></div>';
    }
  }

  function renderPopupMatrix(listings, container, currentId, overlay) {
    const sameCategory = listings.every(item => Number(item.category_id) === Number(listings[0].category_id));
    const hasAreas = sameCategory && listings[0].category_code === 'estates'
      && listings.every(item => Number(item.attrs.area_sqm) > 0);
    const metrics = listings.map(item => hasAreas ? Number(item.price) / Number(item.attrs.area_sqm) : Number(item.price));
    const minPrice = Math.min(...listings.map(item => Number(item.price)));
    const bestValue = Math.min(...metrics);

    const wrap = document.createElement('div');
    wrap.className = 'compare-popup-table-wrap';

    const table = document.createElement('table');
    table.className = 'compare-popup-table';

    // 1. Header row (Images, Titles, Badges, Links, Remove buttons)
    const header = document.createElement('tr');
    const corner = document.createElement('th');
    corner.className = 'compare-row-title';
    corner.innerHTML = '<div style="font-weight:800;color:var(--c-primary);font-size:13px;">รายการเปรียบเทียบ<br><span class="muted" style="font-size:11px;font-weight:normal;">(' + listings.length + ' รายการ)</span></div>';
    header.appendChild(corner);

    listings.forEach((item, index) => {
      const isCur = currentId && Number(item.id) === Number(currentId);
      const cell = document.createElement('th');
      cell.className = 'compare-col-header' + (isCur ? ' is-current' : '');

      const imgSrc = item.thumb_url || item.image_url || item.file_path || (BELUGA_BASE + '/assets/img/placeholder.svg');

      let badgesHtml = '';
      if (isCur) {
        badgesHtml += '<div class="compare-badge-current">📍 กำลังดูอยู่</div>';
      }
      if (Number(item.price) === minPrice && listings.length > 1) {
        badgesHtml += '<div><span class="badge info" style="font-size:10px;">🏷️ ราคาต่ำสุด</span></div>';
      }
      if (metrics[index] === bestValue && listings.length > 1 && !badgesHtml.includes('ราคาต่ำสุด')) {
        badgesHtml += '<div><span class="badge success" style="font-size:10px;">✨ คุ้มค่าที่สุด</span></div>';
      }

      cell.innerHTML = `
        <div style="display:flex;flex-direction:column;gap:6px;">
          ${badgesHtml}
          <div style="width:100%;height:120px;border-radius:var(--r-md);overflow:hidden;background:#f0f2f5;position:relative;">
            <img src="${imgSrc}" style="width:100%;height:100%;object-fit:cover;" onerror="this.src='${BELUGA_BASE}/assets/img/placeholder.svg'">
            ${!isCur ? `<button type="button" title="นำออกจากการเปรียบเทียบ" data-compare-remove="${item.id}" style="position:absolute;top:4px;right:4px;background:rgba(0,0,0,0.65);color:#fff;border:none;border-radius:50%;width:22px;height:22px;cursor:pointer;font-size:11px;display:grid;place-items:center;transition:background 0.2s;">✕</button>` : ''}
          </div>
          <strong style="font-size:var(--fs-sm);line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-top:2px;">
            <a href="${BELUGA_BASE}/listing/${item.id}" style="color:inherit;text-decoration:none;">${escapeHtml(item.title)}</a>
          </strong>
          <div style="font-size:var(--fs-md);font-weight:800;color:var(--c-primary);">
            ฿${Number(item.price).toLocaleString('th-TH')}
          </div>
          ${!isCur ? `<a href="${BELUGA_BASE}/listing/${item.id}" class="btn btn-xs btn-ghost" style="margin-top:2px;text-align:center;">เปิดดูหน้านี้ →</a>` : '<span class="muted" style="font-size:11px;text-align:center;">(หน้านี้เปิดอยู่)</span>'}
        </div>
      `;

      // Remove button listener
      const rmBtn = cell.querySelector('[data-compare-remove]');
      if (rmBtn) {
        rmBtn.onclick = (e) => {
          e.stopPropagation();
          const nextListings = listings.filter(l => Number(l.id) !== Number(item.id));
          if (!nextListings.length) {
            BelugaPopup.close();
            return;
          }
          renderPopupMatrix(nextListings, container, currentId, overlay);
        };
      }

      header.appendChild(cell);
    });
    table.appendChild(header);

    // 2. Data Specification Rows
    const allSpecs = new Map();
    listings.forEach(item => {
      if (Array.isArray(item.specifications)) {
        item.specifications.forEach(spec => allSpecs.set(spec.attr_key, spec.attr_label));
      }
    });

    const rows = [
      ['ราคาขาย', item => '฿' + Number(item.price).toLocaleString('th-TH')],
      [hasAreas ? 'ราคาต่อ ตร.ม.' : 'ราคาอ้างอิง', (item, index) => hasAreas ? '฿' + metrics[index].toLocaleString('th-TH', { maximumFractionDigits: 2 }) + '/ตร.ม.' : '฿' + Number(item.price).toLocaleString('th-TH')],
      ['ทำเล / จังหวัด', item => item.province || 'ไม่ระบุ'],
      ['ผู้ขาย', item => (item.first_name || '') + ' ' + (item.last_name || '')],
      ['ยืนยันตัวตน', item => item.verified_seller_id ? '✓ ยืนยันแล้ว' : 'ยังไม่ยืนยัน'],
    ];

    allSpecs.forEach((label, key) => rows.push([label, item => item.attrs[key] ?? '—']));

    rows.forEach(([label, getter]) => {
      const row = document.createElement('tr');
      const title = document.createElement('th');
      title.className = 'compare-row-title';
      title.textContent = label;
      row.appendChild(title);

      listings.forEach((item, index) => {
        const isCur = currentId && Number(item.id) === Number(currentId);
        const cell = document.createElement('td');
        if (isCur) cell.className = 'is-current';
        const val = getter(item, index);
        cell.textContent = Array.isArray(val) ? val.join(', ') : String(val ?? '—');
        row.appendChild(cell);
      });

      table.appendChild(row);
    });

    wrap.appendChild(table);
    container.replaceChildren(wrap);
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, char => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    }[char]));
  }

  /* ---------------- Matrix for standalone /compare page ---------------- */
  function renderMatrix(listings, target) {
    if (!listings.length) {
      target.textContent = 'ยังไม่มีรายการที่เลือกไว้ กลับไปค้นหาแล้วกด “เปรียบเทียบ” บนการ์ดประกาศ';
      return;
    }
    const sameCategory = listings.every(item => Number(item.category_id) === Number(listings[0].category_id));
    const hasAreas = sameCategory && listings[0].category_code === 'estates'
      && listings.every(item => Number(item.attrs.area_sqm) > 0);
    const metrics = listings.map(item => hasAreas ? Number(item.price) / Number(item.attrs.area_sqm) : Number(item.price));
    const minPrice = Math.min(...listings.map(item => Number(item.price)));
    const bestValue = Math.min(...metrics);
    const table = document.createElement('div');
    table.style.cssText = 'overflow-x:auto';
    const grid = document.createElement('table');
    grid.className = 'table';
    grid.style.minWidth = '760px';
    const header = document.createElement('tr');
    const corner = document.createElement('th');
    corner.textContent = 'ข้อมูล';
    header.appendChild(corner);
    listings.forEach((item, index) => {
      const cell = document.createElement('th');
      const link = document.createElement('a');
      link.href = BELUGA_BASE + '/listing/' + item.id;
      link.textContent = item.title;
      cell.appendChild(link);
      if (Number(item.price) === minPrice) {
        const badge = document.createElement('span');
        badge.className = 'badge info';
        badge.textContent = 'ราคาต่ำสุด';
        cell.appendChild(document.createElement('br'));
        cell.appendChild(badge);
      }
      if (metrics[index] === bestValue) {
        const badge = document.createElement('span');
        badge.className = 'badge success';
        badge.textContent = 'คุ้มค่าที่สุด';
        cell.appendChild(document.createElement('br'));
        cell.appendChild(badge);
      }
      header.appendChild(cell);
    });
    grid.appendChild(header);
    const allSpecs = new Map();
    listings.forEach(item => item.specifications.forEach(spec => allSpecs.set(spec.attr_key, spec.attr_label)));
    const rows = [
      ['ราคาขาย', item => '฿' + Number(item.price).toLocaleString('th-TH')],
      [hasAreas ? 'ราคาต่อ ตร.ม.' : 'ราคาอ้างอิง', (item, index) => hasAreas ? '฿' + metrics[index].toLocaleString('th-TH', { maximumFractionDigits: 2 }) + '/ตร.ม.' : '฿' + Number(item.price).toLocaleString('th-TH')],
      ['ผู้ขาย', item => item.first_name + ' ' + (item.last_name || '')],
      ['ยืนยันตัวตน', item => item.verified_seller_id ? 'ยืนยันแล้ว' : 'ยังไม่ยืนยัน'],
      ['ประวัติตรวจสภาพ', item => item.attrs.inspection_status || item.attrs.inspection_report || 'ไม่มีข้อมูลในประกาศ'],
    ];
    allSpecs.forEach((label, key) => rows.push([label, item => item.attrs[key] ?? '—']));
    rows.forEach(([label, getter]) => {
      const row = document.createElement('tr');
      const title = document.createElement('th');
      title.textContent = label;
      row.appendChild(title);
      listings.forEach((item, index) => {
        const cell = document.createElement('td');
        const value = getter(item, index);
        cell.textContent = Array.isArray(value) ? value.join(', ') : String(value);
        row.appendChild(cell);
      });
      grid.appendChild(row);
    });
    table.appendChild(grid);
    target.replaceChildren(table);
  }

  /* ---------------- Global Click Handler ---------------- */
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-compare-add]');
    if (button) {
      event.preventDefault();
      event.stopPropagation();
      const targetId = Number(button.dataset.compareAdd);
      const categoryId = Number(button.dataset.categoryId);

      // Check if user is inside a listing detail page
      const currentContext = getCurrentListingContext();
      if (currentContext && currentContext.id) {
        // If they click on another listing from the current listing page:
        // Automatically open the side-by-side comparison popup with the current listing + target listing!
        const compareIds = [currentContext.id];
        if (targetId && targetId !== currentContext.id) {
          compareIds.push(targetId);
        }
        openCompareModal(compareIds, currentContext.id);
        return;
      }

      // Default behavior on catalog/search pages
      add(targetId, categoryId);
      button.textContent = '✓ เพิ่มแล้ว';
      button.disabled = true;
      return;
    }

    if (event.target.closest('[data-compare-clear]')) write([]);
  }, true);

  // Expose global helper if needed
  window.BelugaCompare = {
    openModal: openCompareModal,
    add,
    read,
    write
  };

  document.addEventListener('DOMContentLoaded', async () => {
    renderTray();
    const target = document.querySelector('[data-compare-matrix]');
    if (target) {
      try {
        const listings = await load(read());
        renderMatrix(listings, target);
      } catch (error) {
        target.textContent = error.message || 'โหลดข้อมูลเปรียบเทียบไม่สำเร็จ';
      }
    }
  });
})();
