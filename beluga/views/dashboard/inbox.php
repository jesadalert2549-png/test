<?php
use Beluga\Core\{Auth, Security, RBAC};
RBAC::guardUser();
$uid = Auth::id();
$embedded = (string)($_GET['embed'] ?? '') === '1';
$bodyClass = $embedded ? 'dashboard-embed' : '';
$title = 'กล่องข้อความ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand"><a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a></div>
  <div class="row spread" style="flex:1"><strong>กล่องข้อความรวม</strong><a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard/seller">แดชบอร์ดผู้ขาย</a></div>
</header>
<main style="max-width:1280px;margin:0 auto;padding:var(--sp-5) var(--sp-4)">
  <section class="glass panel squircle" style="display:grid;grid-template-columns:minmax(260px,340px) minmax(0,1fr);gap:var(--sp-4);padding:var(--sp-4);min-height:70vh">
    <aside style="border-right:1px solid var(--c-line);padding-right:var(--sp-3);min-width:0">
      <div class="row spread mb-3"><h1 style="font-size:var(--fs-lg);margin:0">บทสนทนา</h1><span class="badge info" id="inboxUnread">0 ยังไม่อ่าน</span></div>
      <div id="inboxThreads" aria-live="polite"><p class="muted">กำลังโหลดบทสนทนา…</p></div>
    </aside>
    <section id="inboxConversation" style="min-width:0">
      <div class="muted" style="padding:var(--sp-6);text-align:center">เลือกบทสนทนาเพื่อดูข้อความ</div>
    </section>
  </section>
</main>
<script>
let inboxData = [];
let currentConversation = null;
let lastUnreadCount = null;
const quickReplies = ['สินค้ายังอยู่ครับ', 'สะดวกนัดดูของวันไหนครับ', 'ขอรายละเอียดเพิ่มเติมได้ครับ'];
function safeText(value) { return String(value || ''); }
async function loadInbox() {
  if (document.hidden) return;
  try {
    const result = await BelugaAPI.get('/inbox');
    inboxData = result.threads || [];
    document.getElementById('inboxUnread').textContent = `ข้อความ ${result.unread || 0} · แจ้งเตือน ${result.notifications_unread || 0}`;
    if (lastUnreadCount !== null && Number(result.unread || 0) > lastUnreadCount) BelugaToast.show('มีข้อความใหม่จากลูกค้า', 'info');
    lastUnreadCount = Number(result.unread || 0);
    const list = document.getElementById('inboxThreads');
    list.replaceChildren();
    if (!inboxData.length) {
      const empty = document.createElement('p'); empty.className = 'muted'; empty.textContent = 'ยังไม่มีข้อความจากลูกค้า'; list.appendChild(empty); return;
    }
    inboxData.forEach(thread => {
      const button = document.createElement('button');
      button.type = 'button'; button.className = 'nav-item squircle mb-2';
      button.style.cssText = 'display:block;width:100%;text-align:left;padding:12px;border:1px solid var(--c-line);background:var(--c-surface-solid)';
      const source = thread.channel === 'beluga_chat' ? '💬 Beluga Chat' : ({line: '🟢 LINE', whatsapp: '🟢 WhatsApp', facebook: '🔵 Facebook Messenger', phone: '📞 โทรศัพท์'}[thread.channel] || thread.channel);
      const heading = document.createElement('strong'); heading.textContent = `${source} · ${thread.listing_title || thread.contact_name || 'ข้อความใหม่'}`;
      const preview = document.createElement('div'); preview.className = 'muted'; preview.style.cssText = 'font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap'; preview.textContent = thread.last_message || thread.contact_name || '';
      const count = document.createElement('span'); count.className = 'badge info'; count.textContent = `${thread.unread || 0} ใหม่`;
      button.append(heading, preview, count);
      button.addEventListener('click', () => openConversation(thread));
      list.appendChild(button);
    });
  } catch (error) { document.getElementById('inboxThreads').textContent = error.message || 'โหลดกล่องข้อความไม่สำเร็จ'; }
}
async function openConversation(thread) {
  currentConversation = thread;
  const panel = document.getElementById('inboxConversation');
  panel.textContent = 'กำลังโหลดข้อความ…';
  try {
    const query = thread.channel === 'beluga_chat'
      ? 'thread_id=' + encodeURIComponent(thread.id)
      : 'channel=' + encodeURIComponent(thread.channel) + '&conversation=' + encodeURIComponent(thread.conversation);
    const result = await BelugaAPI.get('/inbox?' + query);
    panel.replaceChildren();
    const heading = document.createElement('h2'); heading.style.fontSize = 'var(--fs-lg)';
    heading.textContent = `${thread.listing_title || 'ข้อความ'} · ${thread.contact_name || 'ผู้ติดต่อ'}`;
    panel.appendChild(heading);
    const feed = document.createElement('div'); feed.style.cssText = 'max-height:48vh;overflow:auto;border:1px solid var(--c-line);border-radius:16px;padding:12px;margin:12px 0';
    (result.messages || []).forEach(message => {
      const isDealCard = message.body && (
        message.body.startsWith('📦 [ดีลคำสั่งซื้อใหม่]') ||
        message.body.startsWith('🚚 [อัปเดตการจัดส่งพัสดุ]') ||
        message.body.startsWith('📍 [พัสดุนำจ่ายสำเร็จ]') ||
        message.body.startsWith('✅ [ดีลสำเร็จ') ||
        message.body.startsWith('💵 [ปิดการซื้อขายสมบูรณ์]') ||
        message.body.startsWith('📅 [ส่งคำขอนัดหมายใหม่]') ||
        message.body.startsWith('📅 [อัปเดตการนัดหมาย]')
      );

      if (isDealCard) {
        const card = document.createElement('div');
        card.className = 'chat-deal-card';
        card.style.margin = '8px auto';
        card.style.width = '96%';

        const lines = message.body.split('\n');
        const headerText = lines[0] || 'การแจ้งเตือนสถานะดีล';
        const restText = lines.slice(1).join('\n');

        const header = document.createElement('div');
        header.className = 'chat-deal-card-header';
        header.textContent = '⚡ ' + headerText;
        card.appendChild(header);

        const cardContent = document.createElement('div');
        cardContent.className = 'chat-deal-card-body';
        cardContent.textContent = restText;
        card.appendChild(cardContent);

        const matchOrder = message.body.match(/ORD-\d+-[A-Za-z0-9]+/);
        if (matchOrder && window.BelugaTracker) {
          const orderNo = matchOrder[0];
          const actions = document.createElement('div');
          actions.className = 'chat-deal-card-actions';

          const trackBtn = document.createElement('button');
          trackBtn.type = 'button';
          trackBtn.className = 'chat-deal-btn';
          trackBtn.textContent = '📦 ดูสถานะพัสดุ & แผนที่';
          trackBtn.onclick = () => BelugaTracker.open({ orderNo: orderNo });
          actions.appendChild(trackBtn);

          card.appendChild(actions);
        }

        feed.appendChild(card);
        return;
      }

      const bubble = document.createElement('div'); bubble.className = 'glass-soft panel'; bubble.style.padding = '10px';
      if (message.body) {
        const text = document.createElement('div'); text.textContent = message.body; bubble.appendChild(text);
      }
      if (message.attachment_mime) {
        const image = document.createElement('img');
        image.src = BELUGA_BASE + '/api/chat/attachment?message_id=' + encodeURIComponent(message.id);
        image.alt = 'รูปภาพที่แนบ'; image.loading = 'lazy';
        image.style.cssText = 'display:block;max-width:min(240px,65vw);max-height:240px;object-fit:contain;border-radius:12px;margin-top:8px';
        bubble.appendChild(image);
      }
      feed.appendChild(bubble);
    });
    panel.appendChild(feed);
    if (thread.channel === 'beluga_chat') {
      const canned = document.createElement('div'); canned.className = 'row'; canned.style.cssText = 'gap:6px;flex-wrap:wrap;margin-bottom:8px';
      quickReplies.forEach(text => {
        const chip = document.createElement('button'); chip.type = 'button'; chip.className = 'btn btn-xs btn-ghost'; chip.textContent = text;
        chip.addEventListener('click', () => sendReply(text)); canned.appendChild(chip);
      });
      panel.appendChild(canned);
      const form = document.createElement('form'); form.className = 'row'; form.style.gap = '8px';
      const input = document.createElement('input'); input.className = 'input'; input.name = 'message'; input.maxLength = 2000; input.required = true; input.placeholder = 'พิมพ์ข้อความตอบกลับ'; input.style.flex = '1';
      const send = document.createElement('button'); send.type = 'submit'; send.className = 'btn btn-primary'; send.textContent = 'ส่งข้อความ';
      input.required = false;
      const file = document.createElement('input'); file.type = 'file'; file.accept = 'image/jpeg,image/png,image/webp'; file.hidden = true; file.id = 'inboxChatImage';
      const attach = document.createElement('label'); attach.htmlFor = file.id; attach.className = 'btn btn-ghost'; attach.textContent = '＋ รูป';
      file.addEventListener('change', () => {
        const selected = file.files && file.files[0];
        attach.textContent = selected ? `แนบแล้ว · ${(selected.size / (1024 * 1024)).toFixed(1)} MB` : '＋ รูป';
      });
      form.append(attach, file, input, send);
      form.addEventListener('submit', event => { event.preventDefault(); sendReply(input.value, file.files[0]); });
      panel.appendChild(form);
    } else {
      const message = `สอบถามประกาศ ${thread.listing_title || ''} ${thread.listing_id ? '(รหัส ' + thread.listing_id + ')' : ''}`.trim();
      const target = safeText(thread.external_contact);
      let href = '';
      if (thread.channel === 'whatsapp') href = `https://wa.me/${encodeURIComponent(target.replace(/\D/g, ''))}?text=${encodeURIComponent(message)}`;
      if (thread.channel === 'line') href = `https://line.me/R/oaMessage/${encodeURIComponent(target)}/?${encodeURIComponent(message)}`;
      if (thread.channel === 'facebook') href = `https://m.me/${encodeURIComponent(target)}`;
      if (thread.channel === 'phone') href = `tel:${encodeURIComponent(target)}`;
      const open = document.createElement('a'); open.className = 'btn btn-primary'; open.href = href; open.target = thread.channel === 'phone' ? '_self' : '_blank'; open.rel = 'noopener'; open.textContent = thread.channel === 'phone' ? 'โทรกลับ' : `เปิดตอบใน ${thread.channel}`;
      panel.appendChild(open);
      if (thread.channel === 'facebook') {
        const note = document.createElement('p'); note.className = 'muted'; note.textContent = 'Facebook ไม่รองรับการเติมข้อความล่วงหน้าผ่านลิงก์นี้'; panel.appendChild(note);
      }
    }
    await loadInbox();
  } catch (error) { panel.textContent = error.message || 'เปิดบทสนทนาไม่สำเร็จ'; }
}
async function sendReply(text, image = null) {
  const message = String(text || '').trim();
  if ((!message && !image) || !currentConversation || currentConversation.channel !== 'beluga_chat') return;
  try {
    if (image) {
      if (image.size < 1 || image.size > 5 * 1024 * 1024) throw new Error('รูปภาพในแชทต้องมีขนาดไม่เกิน 5 MB');
      const formData = new FormData();
      formData.append('thread_id', String(currentConversation.id));
      formData.append('body', message);
      formData.append('attachment', image);
      await BelugaAPI.upload('/chat/send', formData);
    } else {
      await BelugaAPI.post('/chat/send', {thread_id: Number(currentConversation.id), body: message});
    }
    await openConversation(currentConversation);
  } catch (error) { BelugaToast.error(error.message || 'ส่งข้อความไม่สำเร็จ'); }
}
loadInbox();
setInterval(loadInbox, 30000);
document.addEventListener('visibilitychange', () => {
  if (!document.hidden) loadInbox();
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
