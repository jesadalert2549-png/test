<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();
$embedded = (string)($_GET['embed'] ?? '') === '1';
$listingId = (int)($_GET['listing'] ?? 0);
$threadId = (int)($_GET['thread'] ?? 0);

// Auto-create/find thread when opening from listing
if ($listingId && !$threadId && php_sapi_name() !== 'cli') {
  $l = $db->one("SELECT * FROM listings WHERE id=? AND status='active'", [$listingId]);
  if (!$l) {
    http_response_code(404);
    require BELUGA_ROOT . '/views/errors/404.php';
    exit;
  }
  $t = $db->one(
    "SELECT * FROM chat_threads WHERE listing_id=? AND buyer_id=? AND seller_id=?",
    [$listingId, $uid, $l['user_id']]
  );
  if (!$t) {
    $tid = $db->insert(
      "INSERT INTO chat_threads (listing_id, buyer_id, seller_id) VALUES (?, ?, ?)",
      [$listingId, $uid, $l['user_id']]
    );
    $threadId = $tid;
  } else {
    $threadId = (int)$t['id'];
  }
  header('Location: ' . BASE_URL . '/chat?thread=' . $threadId);
  exit;
}

$thread = $threadId ? $db->one(
  "SELECT t.*, l.title, l.id AS lid, l.price AS listing_price, l.category_id,
          c.code AS category_code, c.name_th AS category_name,
          li.thumb_url, li.file_path,
          ub.first_name AS buyer_name, ub.last_name AS buyer_lname,
          us.first_name AS seller_name, us.last_name AS seller_lname
   FROM chat_threads t
   LEFT JOIN listings l ON l.id = t.listing_id
   LEFT JOIN categories c ON c.id = l.category_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   JOIN users ub ON ub.id = t.buyer_id
   JOIN users us ON us.id = t.seller_id
   WHERE t.id = ?",
  [$threadId]
) : null;

if ($thread && (int)$thread['buyer_id'] !== $uid && (int)$thread['seller_id'] !== $uid) {
  http_response_code(403);
  exit('ไม่มีสิทธิ์เข้าถึงบทสนทนานี้');
}

$threads = $db->all(
  "SELECT t.*, l.title, ub.first_name AS buyer_name, us.first_name AS seller_name,
          li.thumb_url, li.file_path,
          (SELECT COUNT(*) FROM chat_messages WHERE thread_id=t.id AND sender_id<>? AND is_read=0) AS unread_count
   FROM chat_threads t
   LEFT JOIN listings l ON l.id = t.listing_id
   LEFT JOIN listing_images li ON li.listing_id = l.id AND li.is_cover = 1
   JOIN users ub ON ub.id = t.buyer_id
   JOIN users us ON us.id = t.seller_id
   WHERE t.buyer_id = ? OR t.seller_id = ?
   ORDER BY t.last_message_at DESC LIMIT 40",
  [$uid, $uid, $uid]
);

$isBuyer = $thread && ((int)$thread['buyer_id'] === $uid);
$otherPartyName = $thread ? ($isBuyer ? $thread['seller_name'] : $thread['buyer_name']) : '';

$listingCover = '';
if ($thread && !empty($thread['lid'])) {
  $listingCover = !empty($thread['thumb_url']) ? $thread['thumb_url'] : ($thread['file_path'] ?? '');
  if ($listingCover !== '') $listingCover = BASE_URL . '/' . Security::e(ltrim(str_replace(BELUGA_ROOT . '/public', '', $listingCover), '/'));
}

$hasActiveThread = !empty($thread);
$bodyClass = ($embedded ? 'dashboard-embed ' : '') . 'page-chat ' . ($hasActiveThread ? 'chat-has-active' : 'chat-no-active');
$title = 'แชทเจรจาซื้อขาย — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php if (!$embedded): ?>
  <?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>
<?php else: ?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="muted">
      ห้องสนทนาซื้อขาย Beluga Messenger
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:1280px;margin:0 auto;padding:var(--sp-5) var(--sp-4)">
  <div class="row dashboard-chat-layout" style="align-items:stretch;gap:var(--sp-4);height:calc(100vh - 140px);">
    <!-- Left Thread List -->
    <div class="glass panel squircle dashboard-chat-thread-list" style="width:340px;flex-shrink:0;padding:var(--sp-4);display:flex;flex-direction:column;">
      <div class="row spread mb-3">
        <h3 style="font-size:var(--fs-md);font-weight:700;margin:0;">กล่องข้อความ</h3>
        <span class="muted" style="font-size:11px;"><?= count($threads) ?> บทสนทนา</span>
      </div>
      <div style="flex:1;overflow-y:auto;padding-right:2px;">
        <?php foreach ($threads as $t): 
          $activeClass = (int)$t['id'] === $threadId ? 'active' : '';
          $partner = (int)$t['buyer_id'] === $uid ? $t['seller_name'] : $t['buyer_name'];
          $tImg = !empty($t['thumb_url']) ? $t['thumb_url'] : ($t['file_path'] ?? '');
          if ($tImg !== '') $tImg = BASE_URL . '/' . Security::e(ltrim(str_replace(BELUGA_ROOT . '/public', '', $tImg), '/'));
          $unread = (int)($t['unread_count'] ?? 0);
        ?>
          <a class="nav-item <?= $activeClass ?> squircle mb-2" href="?<?= $embedded ? 'embed=1&amp;' : '' ?>thread=<?= (int)$t['id'] ?>" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--c-line);border-radius:14px;position:relative;text-decoration:none;color:inherit;">
            <div style="width:42px;height:42px;border-radius:10px;overflow:hidden;background:#f0f2f5;flex-shrink:0;">
              <?php if ($tImg): ?>
                <img src="<?= $tImg ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <div style="width:100%;height:100%;display:grid;place-items:center;font-size:18px;">💬</div>
              <?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
              <strong style="display:block;font-size:var(--fs-sm);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.2;">
                <?= Security::e($t['title'] ?: 'สอบถามสินค้า') ?>
              </strong>
              <div class="muted" style="font-size:11px;margin-top:2px;display:flex;justify-content:space-between;">
                <span><?= Security::e($partner) ?></span>
                <span><?= Security::e(substr((string)$t['last_message_at'], 5, 11)) ?></span>
              </div>
            </div>
            <?php if ($unread > 0): ?>
              <span class="cart-count-badge" style="position:static;margin-left:auto;min-width:18px;height:18px;font-size:10px;"><?= $unread ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; if (!$threads): ?>
          <p class="muted" style="text-align:center;padding:var(--sp-6);font-size:var(--fs-xs);">
            ยังไม่มีบทสนทนา สามารถเริ่มแชทได้จากหน้ารายละเอียดสินค้า
          </p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Active conversation -->
    <div class="glass panel squircle dashboard-chat-current" style="flex:1;display:flex;flex-direction:column;padding:0;overflow:hidden;background:rgba(255,255,255,0.95);box-shadow:var(--sh-2);">
      <?php if ($thread): ?>
        <!-- Apple-Style Chat Top Header with Listing Quick Checkout -->
        <div class="apple-chat-header">
          <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <a href="<?= BASE_URL ?>/chat<?= $embedded ? '?embed=1' : '' ?>" class="chat-back-btn" title="กลับไปหน้ารวมข้อความ" aria-label="กลับไปหน้ารวมข้อความ">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
              <span class="chat-back-label">ข้อความ</span>
            </a>
            <?php if (!empty($thread['lid'])): ?>
              <a href="<?= BASE_URL ?>/listing/<?= (int)$thread['lid'] ?>" class="apple-chat-item-card" title="คลิกดูหน้าประกาศสินค้า">
                <?php if ($listingCover): ?>
                  <img src="<?= $listingCover ?>" alt="" class="apple-chat-item-img">
                <?php else: ?>
                  <div class="apple-chat-item-img" style="display:grid;place-items:center;font-size:20px;">📦</div>
                <?php endif; ?>
                <div style="min-width:0;">
                  <strong style="display:block;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px;">
                    <?= Security::e($thread['title']) ?>
                  </strong>
                  <div style="font-size:14px;font-weight:800;color:var(--c-primary);margin-top:1px;">
                    ฿<?= number_format((float)$thread['listing_price'], 0) ?>
                  </div>
                </div>
              </a>
            <?php else: ?>
              <div>
                <strong style="font-size:var(--fs-md);"><?= Security::e($otherPartyName) ?></strong>
                <div class="muted" style="font-size:11px;">การสอบถามทั่วไป</div>
              </div>
            <?php endif; ?>
          </div>

          <!-- Right Action: Buy Now from Chat (for Buyer) or View Status -->
          <div class="row" style="gap:8px;align-items:center;">
            <?php if ($isBuyer && !empty($thread['lid']) && ($thread['category_code'] ?? '') !== 'estates'): 
              $chatListingPayload = [
                'id' => (int)$thread['lid'],
                'title' => $thread['title'],
                'price' => (float)$thread['listing_price'],
                'image' => $listingCover,
                'category' => $thread['category_name'] ?? '',
                'seller_name' => $thread['seller_name'] ?? ''
              ];
              $chatListingJson = json_encode($chatListingPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
              <button type="button" class="btn-apple-buy" onclick='BelugaCart.buyNow(<?= $chatListingJson ?>)' style="padding:8px 16px;font-size:13px;border-radius:10px;">
                <span class="buy-btn-full">⚡ สั่งซื้อจากในแชท (฿<?= number_format((float)$thread['listing_price'], 0) ?>)</span>
                <span class="buy-btn-compact">⚡ สั่งซื้อ</span>
              </button>
            <?php elseif (!empty($thread['lid'])): ?>
              <a href="<?= BASE_URL ?>/listing/<?= (int)$thread['lid'] ?>" class="btn btn-sm btn-ghost" style="border:1px solid var(--c-line);">
                <span class="buy-btn-full">ดูหน้าประกาศ →</span>
                <span class="buy-btn-compact">ดูประกาศ →</span>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="chat-secure-notice" style="padding:6px 16px;background:rgba(0,113,227,0.03);border-bottom:1px solid rgba(0,0,0,0.04);display:flex;align-items:center;justify-content:space-between;font-size:11px;color:var(--c-muted);">
          <span>🔒 <strong>Beluga Secure:</strong> <span class="secure-full">สนทนาและตกลงสั่งซื้อผ่านแพลตฟอร์ม คุ้มครองสูงสุด</span><span class="secure-compact">คุ้มครองคำสั่งซื้อ 100%</span></span>
          <span style="white-space:nowrap;margin-left:6px;">คุยกับ: <strong><?= Security::e($otherPartyName) ?></strong></span>
        </div>

        <!-- Messages Feed (iMessage Style) -->
        <div id="msgs" style="flex:1;overflow-y:auto;padding:16px 16px 24px;background:#fbfbfd;display:flex;flex-direction:column;gap:10px;"></div>
        <p id="chatStatus" class="muted" role="status" aria-live="polite" style="min-height:1.2em;font-size:11px;margin:0;padding:0 20px;"></p>

        <!-- Message Input Row (Apple Pill Composer) -->
        <div style="padding:12px 18px 16px;background:#ffffff;border-top:1px solid rgba(0,0,0,0.06);">
          <div class="dashboard-chat-attachment-preview" id="chatAttachmentPreview" hidden></div>
          <div class="chat-composer-pill">
            <label for="chatAttachmentInput" class="chat-attach-btn" title="แนบรูปภาพ">📷</label>
            <input type="file" id="chatAttachmentInput" accept="image/jpeg,image/png,image/webp" hidden>
            <input type="text" id="msgInput" class="chat-composer-input" placeholder="พิมพ์ข้อความที่นี่..." onkeydown="if(event.key==='Enter')sendMsg()">
            <button class="chat-send-btn" id="sendChatMessage" onclick="sendMsg()" title="ส่งข้อความ">➤</button>
          </div>
        </div>
      <?php else: ?>
        <div style="margin:auto;text-align:center;padding:40px 20px;">
          <div style="font-size:3.5rem;margin-bottom:var(--sp-2);">💬</div>
          <h3 style="font-weight:700;">เลือกบทสนทนาจากรายการทางด้านซ้าย</h3>
          <p class="muted" style="font-size:13px;">หรือเริ่มแชทจากหน้ารายละเอียดสินค้าที่คุณสนใจ</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php if ($thread): ?>
<script>
const THREAD_ID = <?= (int)$threadId ?>;
let lastMsgId = 0;
let chatPollFailed = false;
let isPollingChat = false;

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function pollMsgs() {
  if (document.hidden || isPollingChat) return;
  isPollingChat = true;
  try {
    const r = await BelugaAPI.get('/chat/messages?thread_id=' + THREAD_ID + '&after_id=' + lastMsgId);
    if (r.messages && r.messages.length > 0) {
      const msgsBox = document.getElementById('msgs');
      const isAtBottom = msgsBox.scrollHeight - msgsBox.scrollTop <= msgsBox.clientHeight + 60;

      r.messages.forEach(m => {
        lastMsgId = Math.max(lastMsgId, parseInt(m.id));
        const mine = parseInt(m.sender_id) === <?= (int)$uid ?>;
        const row = document.createElement('div');
        row.style.cssText = `display:flex;flex-direction:column;align-items:${mine ? 'flex-end' : 'flex-start'};`;

        // Check if this message is an automated Deal Status Card
        const isDealCard = m.body && (
          m.body.startsWith('📦 [ดีลคำสั่งซื้อใหม่]') ||
          m.body.startsWith('🚚 [อัปเดตการจัดส่งพัสดุ]') ||
          m.body.startsWith('📍 [พัสดุนำจ่ายสำเร็จ]') ||
          m.body.startsWith('✅ [ดีลสำเร็จ') ||
          m.body.startsWith('💵 [ปิดการซื้อขายสมบูรณ์]') ||
          m.body.startsWith('📅 [ส่งคำขอนัดหมายใหม่]') ||
          m.body.startsWith('📅 [อัปเดตการนัดหมาย]')
        );

        if (isDealCard) {
          const card = document.createElement('div');
          card.className = 'chat-deal-card';

          const lines = m.body.split('\n');
          const headerText = lines[0] || 'การแจ้งเตือนสถานะดีล';
          const restText = lines.slice(1).join('\n');

          const header = document.createElement('div');
          header.className = 'chat-deal-card-header';
          header.innerHTML = `<span>⚡</span> <span>${escapeHtml(headerText)}</span>`;
          card.appendChild(header);

          const cardContent = document.createElement('div');
          cardContent.className = 'chat-deal-card-body';
          cardContent.textContent = restText;
          card.appendChild(cardContent);

          // Extract Order No if available to offer quick tracking action
          const matchOrder = m.body.match(/ORD-\d+-[A-Za-z0-9]+/);
          if (matchOrder) {
            const orderNo = matchOrder[0];
            const actions = document.createElement('div');
            actions.className = 'chat-deal-card-actions';

            const trackBtn = document.createElement('button');
            trackBtn.type = 'button';
            trackBtn.className = 'chat-deal-btn';
            trackBtn.innerHTML = '📦 ดูสถานะพัสดุ &amp; แผนที่';
            trackBtn.onclick = () => BelugaTracker.open({ orderNo: orderNo });
            actions.appendChild(trackBtn);

            card.appendChild(actions);
          }

          const cardMeta = document.createElement('div');
          cardMeta.className = 'muted';
          cardMeta.style.cssText = 'font-size:10px;margin-top:6px;text-align:right;';
          cardMeta.textContent = `${m.created_at ? m.created_at.substr(11, 5) : ''} • ระบบแจ้งเตือนดีล Beluga`;
          card.appendChild(cardMeta);

          msgsBox.appendChild(card);
          return;
        }

        const bubble = document.createElement('div');
        const hasText = !!m.body;
        const hasImage = !!m.attachment_mime;

        bubble.className = mine ? 'chat-bubble-mine' : 'chat-bubble-other';
        if (!hasText && hasImage) {
          bubble.style.cssText = 'padding:2px;background:transparent !important;box-shadow:none !important;border:none !important;max-width:78%;position:relative;';
        } else {
          bubble.style.cssText = 'padding:10px 16px;max-width:78%;position:relative;';
        }

        if (m.attachment_mime) {
          const image = document.createElement('img');
          image.src = BELUGA_BASE + '/api/chat/attachment?message_id=' + encodeURIComponent(m.id);
          image.alt = 'รูปภาพที่แนบ';
          image.loading = 'lazy';
          image.className = 'dashboard-chat-image';
          image.style.cssText = hasText 
            ? 'cursor:pointer;border-radius:12px;margin-bottom:6px;max-width:100%;display:block;' 
            : 'cursor:pointer;border-radius:16px;max-width:100%;box-shadow:0 4px 16px rgba(0,0,0,0.12);display:block;';
          image.onload = () => {
            msgsBox.scrollTop = msgsBox.scrollHeight;
          };
          image.onclick = () => window.open(image.src, '_blank');
          bubble.appendChild(image);
        }

        if (m.body) {
          const text = document.createElement('div');
          text.className = 'chat-bubble-text';
          text.textContent = m.body;
          bubble.appendChild(text);
        }

        const meta = document.createElement('div');
        meta.className = 'muted';
        meta.style.cssText = `font-size:10px;margin-top:3px;padding:0 4px;${mine ? 'text-align:right;' : ''}`;
        meta.textContent = `${m.created_at ? m.created_at.substr(11, 5) : ''} ${mine ? '✓' : '• ' + m.first_name}`;

        row.append(bubble, meta);
        msgsBox.appendChild(row);
      });

      if (isAtBottom || lastMsgId === parseInt(r.messages[r.messages.length - 1].id)) {
        msgsBox.scrollTop = msgsBox.scrollHeight;
      }

      // Update global unread badge counter if inbox badge is present
      if (window.BelugaInboxBadge) {
        window.BelugaInboxBadge.fetchUnread();
      }
    }
    if (chatPollFailed) document.getElementById('chatStatus').textContent = '';
    chatPollFailed = false;
  } catch (err) {
    const status = document.getElementById('chatStatus');
    if (status) {
      status.textContent = err.message || 'โหลดข้อความไม่สำเร็จ กำลังลองอีกครั้ง';
      status.style.color = 'var(--c-danger)';
    }
    chatPollFailed = true;
  } finally {
    isPollingChat = false;
  }
}

async function sendMsg() {
  const inp = document.getElementById('msgInput');
  const val = inp.value.trim();
  const fileInput = document.getElementById('chatAttachmentInput');
  const file = fileInput.files && fileInput.files[0];
  if (!val && !file) return;
  const button = document.getElementById('sendChatMessage');
  button.disabled = true;
  try {
    if (file) {
      const formData = new FormData();
      formData.append('thread_id', String(THREAD_ID));
      formData.append('body', val);
      formData.append('attachment', file);
      await BelugaAPI.upload('/chat/send', formData);
    } else {
      await BelugaAPI.post('/chat/send', { thread_id: THREAD_ID, body: val });
    }
    inp.value = '';
    fileInput.value = '';
    document.getElementById('chatAttachmentPreview').hidden = true;
    document.getElementById('chatAttachmentPreview').replaceChildren();
    document.getElementById('chatStatus').textContent = '';
    document.getElementById('chatStatus').style.color = '';
    await pollMsgs();
    const box = document.getElementById('msgs');
    if (box) {
      box.scrollTop = box.scrollHeight;
      setTimeout(() => { box.scrollTop = box.scrollHeight; }, 150);
    }
  } catch (err) {
    BelugaToast.error(err.message || 'ส่งข้อความไม่สำเร็จ');
  } finally {
    button.disabled = false;
    inp.focus();
  }
}

document.getElementById('chatAttachmentInput').addEventListener('change', event => {
  const file = event.target.files && event.target.files[0];
  const preview = document.getElementById('chatAttachmentPreview');
  preview.replaceChildren();
  if (!file) {
    preview.hidden = true;
    return;
  }
  if (file.size < 1 || file.size > 5 * 1024 * 1024) {
    BelugaToast.error('รูปภาพในแชทต้องมีขนาดไม่เกิน 5 MB');
    event.target.value = '';
    preview.hidden = true;
    return;
  }
  preview.textContent = `📷 แนบรูปภาพ: ${file.name} · ${(file.size / (1024 * 1024)).toFixed(1)} MB`;
  preview.hidden = false;
});

function startChatPolling() {
  if (typeof window.BelugaAPI !== 'undefined') {
    pollMsgs();
    setInterval(pollMsgs, 4000);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) pollMsgs();
    });
  } else {
    setTimeout(startChatPolling, 80);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', startChatPolling);
} else {
  startChatPolling();
}
</script>
<?php endif; ?>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
