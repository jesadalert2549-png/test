<?php
$active = '/admin/inbox';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>กล่องข้อความกลาง</h1>
<p class="muted">ดูบทสนทนา Beluga Chat และข้อความภายนอกที่บันทึกในระบบ การเปิดอ่านจะถูกบันทึกใน Audit Log และหน้านี้ไม่เปลี่ยนสถานะอ่านของผู้ขาย</p>

<div class="row mt-4" style="gap:var(--sp-2);flex-wrap:wrap;align-items:center;">
  <button type="button" class="btn btn-sm btn-primary" data-source="all">ทั้งหมด</button>
  <button type="button" class="btn btn-sm btn-ghost" data-source="chat">Beluga Chat</button>
  <button type="button" class="btn btn-sm btn-ghost" data-source="external">ช่องทางภายนอก</button>
  <button type="button" class="btn btn-sm btn-ghost" id="adminInboxRefresh" style="margin-left:auto;">รีเฟรช</button>
</div>
<p id="adminInboxStatus" class="muted mt-2" role="status" aria-live="polite"></p>

<div class="row mt-3" style="gap:var(--sp-4);align-items:stretch;flex-wrap:wrap;">
  <section class="card" style="flex:1 1 320px;min-width:280px;max-height:70vh;overflow:auto;" aria-label="รายการบทสนทนา">
    <h2 style="font-size:var(--fs-lg);font-weight:700;">บทสนทนา</h2>
    <div id="adminInboxThreads" class="mt-3"></div>
  </section>
  <section class="card" style="flex:2 1 520px;min-width:300px;min-height:320px;" aria-label="รายละเอียดบทสนทนา">
    <div id="adminInboxDetail" class="muted">เลือกบทสนทนาเพื่อดูข้อความ</div>
  </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const threadsEl = document.getElementById('adminInboxThreads');
  const detailEl = document.getElementById('adminInboxDetail');
  const statusEl = document.getElementById('adminInboxStatus');
  let threads = [];
  let currentSource = 'all';

  const element = (tag, text, className) => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  const threadKey = thread => thread.channel === 'beluga_chat'
    ? `chat:${thread.id}`
    : `external:${thread.seller_id}:${thread.channel}:${thread.conversation}`;

  function renderThreads() {
    threadsEl.replaceChildren();
    if (!threads.length) {
      threadsEl.appendChild(element('p', 'ไม่พบข้อความในแหล่งข้อมูลนี้', 'muted'));
      return;
    }
    threads.forEach((thread, index) => {
      const button = element('button', undefined, 'card');
      button.type = 'button';
      button.dataset.index = String(index);
      button.style.cssText = 'display:block;width:100%;text-align:left;margin-top:var(--sp-2);cursor:pointer;';
      const source = thread.channel === 'beluga_chat' ? 'Beluga Chat' : thread.channel.toUpperCase();
      const people = thread.channel === 'beluga_chat'
        ? `${thread.buyer_name} ↔ ${thread.seller_name}`
        : `${thread.seller_name} · ${thread.external_contact || 'ผู้ติดต่อภายนอก'}`;
      button.appendChild(element('strong', `${source} · #${thread.listing_id || '—'}`));
      button.appendChild(element('div', people, 'muted'));
      button.appendChild(element('div', thread.listing_title || 'ไม่มีประกาศที่เชื่อมโยง', 'muted'));
      button.appendChild(element('div', thread.last_message || 'ยังไม่มีข้อความ', 'mt-2'));
      button.appendChild(element('small', `${thread.message_count || 0} ข้อความ · ${thread.last_at || ''}`, 'muted'));
      threadsEl.appendChild(button);
    });
  }

  function renderMessages(data) {
    detailEl.replaceChildren();
    const isChat = data.source === 'beluga_chat';
    const thread = data.thread || {};
    const title = isChat
      ? `${thread.buyer_name} ↔ ${thread.seller_name}`
      : `${data.source.toUpperCase()} · ${data.seller_name || ''}`;
    detailEl.appendChild(element('h2', title, ''));
    detailEl.appendChild(element('p', thread.listing_title || data.conversation || '', 'muted'));
    detailEl.appendChild(element('p', 'ดูอย่างเดียว · การเข้าถึงข้อความนี้ถูกบันทึกใน Audit Log', 'muted'));
    const messages = element('div');
    messages.style.cssText = 'display:flex;flex-direction:column;gap:var(--sp-2);max-height:55vh;overflow:auto;';
    (data.messages || []).forEach(message => {
      const row = element('article', undefined, 'card');
      const sender = isChat ? message.sender_name : (message.direction === 'inbound' ? message.external_contact : data.seller_name);
      row.appendChild(element('div', `${sender || 'ผู้ติดต่อ'} · ${message.created_at || ''}`, 'muted'));
      row.appendChild(element('p', message.body || '', 'mt-2'));
      messages.appendChild(row);
    });
    detailEl.appendChild(messages);
  }

  async function openThread(thread) {
    detailEl.textContent = 'กำลังโหลดบทสนทนา…';
    try {
      let query;
      if (thread.channel === 'beluga_chat') {
        query = `thread_id=${encodeURIComponent(thread.id)}`;
      } else {
        query = `seller_id=${encodeURIComponent(thread.seller_id)}&channel=${encodeURIComponent(thread.channel)}&conversation=${encodeURIComponent(thread.conversation)}`;
      }
      const result = await BelugaAPI.get('/admin/inbox?' + query);
      renderMessages(result);
    } catch (error) {
      detailEl.textContent = error.message || 'โหลดบทสนทนาไม่สำเร็จ';
    }
  }

  async function loadThreads() {
    statusEl.textContent = 'กำลังโหลดข้อมูล…';
    try {
      const result = await BelugaAPI.get('/admin/inbox?source=' + encodeURIComponent(currentSource));
      threads = result.threads || [];
      renderThreads();
      statusEl.textContent = `พบ ${threads.length} บทสนทนา · ข้อมูลจากฐานข้อมูล`;
    } catch (error) {
      threads = [];
      renderThreads();
      statusEl.textContent = error.message || 'โหลดกล่องข้อความไม่สำเร็จ';
    }
  }

  threadsEl.addEventListener('click', event => {
    const button = event.target.closest('button[data-index]');
    if (button) openThread(threads[Number(button.dataset.index)]);
  });
  document.querySelectorAll('[data-source]').forEach(button => {
    button.addEventListener('click', () => {
      currentSource = button.dataset.source;
      document.querySelectorAll('[data-source]').forEach(tab => {
        tab.className = tab === button ? 'btn btn-sm btn-primary' : 'btn btn-sm btn-ghost';
      });
      loadThreads();
    });
  });
  document.getElementById('adminInboxRefresh').addEventListener('click', loadThreads);
  loadThreads();
}, { once: true });
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
