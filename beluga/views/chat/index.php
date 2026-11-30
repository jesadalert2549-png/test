<?php
use Beluga\Core\{Auth, Database, Security, RBAC};
RBAC::guardUser();
$db = Database::i();
$uid = Auth::id();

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
  "SELECT t.*, l.title, l.id AS lid, l.price AS listing_price,
          ub.first_name AS buyer_name, ub.last_name AS buyer_lname,
          us.first_name AS seller_name, us.last_name AS seller_lname
   FROM chat_threads t
   LEFT JOIN listings l ON l.id = t.listing_id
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
  "SELECT t.*, l.title, ub.first_name AS buyer_name, us.first_name AS seller_name
   FROM chat_threads t
   LEFT JOIN listings l ON l.id = t.listing_id
   JOIN users ub ON ub.id = t.buyer_id
   JOIN users us ON us.id = t.seller_id
   WHERE t.buyer_id = ? OR t.seller_id = ?
   ORDER BY t.last_message_at DESC LIMIT 40",
  [$uid, $uid]
);

$escrow = $thread ? $db->one("SELECT * FROM escrows WHERE thread_id = ? ORDER BY id DESC LIMIT 1", [$threadId]) : null;

$isBuyer = $thread && ((int)$thread['buyer_id'] === $uid);
$otherPartyName = $thread ? ($isBuyer ? $thread['seller_name'] : $thread['buyer_name']) : '';

$title = 'แชทเจรจา & ชำระเงิน Escrow — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <div class="brand" style="font-size:var(--fs-xl);font-weight:800;">
    <a href="<?= BASE_URL ?>/" style="color:inherit;text-decoration:none;">Beluga<span>.com</span></a>
  </div>
  <div class="row spread" style="flex:1">
    <div style="margin-left:var(--sp-4);" class="muted">
      ห้องแชทเจรจาซื้อขาย &amp; ระบบพักเงินปลอดภัย Beluga Escrow
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>

<main style="max-width:1280px;margin:0 auto;padding:var(--sp-5) var(--sp-4)">
  <div class="row" style="align-items:stretch;gap:var(--sp-4);height:calc(100vh - 140px);">
    <!-- Left Thread List -->
    <div class="glass panel squircle" style="width:340px;flex-shrink:0;padding:var(--sp-4);display:flex;flex-direction:column;">
      <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);">กล่องข้อความทั้งหมด</h3>
      <div style="flex:1;overflow-y:auto;">
        <?php foreach ($threads as $t): 
          $activeClass = (int)$t['id'] === $threadId ? 'active' : '';
          $partner = (int)$t['buyer_id'] === $uid ? $t['seller_name'] : $t['buyer_name'];
        ?>
          <a class="nav-item <?= $activeClass ?> squircle mb-2" href="?thread=<?= (int)$t['id'] ?>" style="display:block;padding:10px 14px;border:1px solid var(--c-line);">
            <strong style="display:block;font-size:var(--fs-sm);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= Security::e($t['title'] ?: 'สอบถามสินค้า') ?>
            </strong>
            <div class="row spread muted" style="font-size:var(--fs-2xs);margin-top:4px;">
              <span>สนทนากับ: <?= Security::e($partner) ?></span>
              <span><?= Security::e(substr((string)$t['last_message_at'], 5, 11)) ?></span>
            </div>
          </a>
        <?php endforeach; if (!$threads): ?>
          <p class="muted" style="text-align:center;padding:var(--sp-6);font-size:var(--fs-xs);">
            ยังไม่มีบทสนทนา สามารถเริ่มแชทได้จากหน้ารายละเอียดสินค้า
          </p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Center & Right: Active Chat & Escrow Controller -->
    <div class="glass panel squircle" style="flex:1;display:flex;flex-direction:column;padding:var(--sp-4);overflow:hidden;">
      <?php if ($thread): ?>
        <!-- Top Chat Header & Listing Summary -->
        <div class="row spread mb-3 pb-3" style="border-bottom:1px solid var(--c-line);padding-bottom:12px;">
          <div>
            <div class="row" style="gap:8px;">
              <strong style="font-size:var(--fs-md);"><?= Security::e($thread['title']) ?></strong>
              <span class="badge info"><?= $isBuyer ? 'คุณเป็นผู้ซื้อ' : 'คุณเป็นผู้ขาย' ?></span>
            </div>
            <div class="muted" style="font-size:var(--fs-xs);">
              กำลังสนทนากับ <strong><?= Security::e($otherPartyName) ?></strong> • ราคาอ้างอิง: ฿<?= number_format((float)$thread['listing_price'], 0) ?>
            </div>
          </div>

          <!-- Escrow Status Badge -->
          <div>
            <?php if ($escrow): ?>
              <?php if ($escrow['status'] === 'funds_held'): ?>
                <span class="badge warning" style="padding:6px 12px;">🔒 Escrow พักเงินแล้ว ฿<?= number_format((float)$escrow['amount'], 0) ?></span>
              <?php elseif ($escrow['status'] === 'released'): ?>
                <span class="badge success" style="padding:6px 12px;">✓ เงินถูกปล่อยเรียบร้อย ฿<?= number_format((float)$escrow['amount'], 0) ?></span>
              <?php elseif ($escrow['status'] === 'refunded'): ?>
                <span class="badge danger" style="padding:6px 12px;">↩ คืนเงินสำเร็จ</span>
              <?php endif; ?>
            <?php else: ?>
              <span class="badge">ยังไม่มี Escrow ในบทสนทนานี้</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Escrow Offer Box Banner -->
        <div class="glass-soft panel mb-3" style="padding:10px 14px;background:rgba(10,99,232,0.05);display:flex;align-items:center;justify-content:space-between;border-radius:var(--r-md);">
          <div style="font-size:var(--fs-xs);line-height:1.4;">
            <strong>🛡️ Beluga Safe Escrow:</strong> ผู้ซื้อเปิด Escrow เพื่อโอนเงินเข้าพักในระบบกลาง เมื่อตรวจรับสินค้าเรียบร้อย จึงกดยืนยันปล่อยเงินให้ผู้ขาย
          </div>
          <div class="row" style="gap:6px;">
            <?php if ($isBuyer && (!$escrow || $escrow['status'] === 'released' || $escrow['status'] === 'refunded')): ?>
              <button class="btn btn-sm btn-primary" onclick="openOffer()">🔒 ยื่นข้อเสนอราคา &amp; พักเงิน Escrow</button>
            <?php endif; ?>
            <?php if ($escrow && $escrow['status'] === 'funds_held' && $isBuyer): ?>
              <button class="btn btn-sm btn-primary" onclick="releaseEscrow(<?= (int)$escrow['id'] ?>)">✅ ตรวจรับของแล้ว ปล่อยเงิน</button>
            <?php endif; ?>
          </div>
        </div>

        <!-- Messages Feed -->
        <div id="msgs" style="flex:1;overflow-y:auto;padding:var(--sp-3);background:var(--c-surface-solid);border-radius:var(--r-md);border:1px solid var(--c-line);margin-bottom:var(--sp-3);"></div>

        <!-- Message Input Row -->
        <div class="row" style="gap:var(--sp-2);">
          <input type="text" id="msgInput" class="input" placeholder="พิมพ์ข้อความเจรจา ยื่นข้อเสนอ หรือสอบถามเพิ่มเติม..." style="flex:1;" onkeydown="if(event.key==='Enter')sendMsg()">
          <button class="btn btn-primary" onclick="sendMsg()" style="padding:10px 20px;">ส่งข้อความ</button>
        </div>
      <?php else: ?>
        <div style="margin:auto;text-align:center;">
          <div style="font-size:3rem;margin-bottom:var(--sp-2);">💬</div>
          <h3>เลือกบทสนทนาจากรายการทางด้านซ้าย</h3>
          <p class="muted">หรือเริ่มแชทจากหน้ารายละเอียดสินค้าที่คุณสนใจ</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php if ($thread): ?>
<script>
const THREAD_ID = <?= (int)$threadId ?>;
let lastMsgId = 0;

async function pollMsgs() {
  try {
    const r = await BelugaAPI.get('/chat/messages?thread_id=' + THREAD_ID + '&after_id=' + lastMsgId);
    if (r.messages && r.messages.length > 0) {
      r.messages.forEach(m => {
        lastMsgId = Math.max(lastMsgId, parseInt(m.id));
        const mine = parseInt(m.sender_id) === <?= (int)$uid ?>;
        const bubble = `
          <div style="margin:8px 0;text-align:${mine ? 'right' : 'left'}">
            <div class="glass-soft" style="display:inline-block;padding:8px 14px;max-width:70%;border-radius:var(--r-md);text-align:left;background:${mine ? 'var(--c-primary)' : 'var(--c-surface-strong)'};color:${mine ? '#fff' : 'inherit'}">
              ${m.body.replace(/</g, '&lt;')}
            </div>
            <div class="muted" style="font-size:10px;margin-top:2px;">
              ${mine ? 'คุณ' : m.first_name} • ${m.created_at.substr(11, 5)}
            </div>
          </div>`;
        document.getElementById('msgs').insertAdjacentHTML('beforeend', bubble);
      });
      const box = document.getElementById('msgs');
      box.scrollTop = box.scrollHeight;
    }
  } catch (err) {}
}

async function sendMsg() {
  const inp = document.getElementById('msgInput');
  const val = inp.value.trim();
  if (!val) return;
  inp.value = '';
  try {
    await BelugaAPI.post('/chat/send', { thread_id: THREAD_ID, body: val });
    pollMsgs();
  } catch (err) {
    BelugaToast.error(err.message || 'ส่งข้อความไม่สำเร็จ');
  }
}

function openOffer() {
  BelugaPopup.open({
    title: 'กล่องยื่นข้อเสนอ &amp; เปิดเงินพัก Escrow',
    content: `
      <p class="muted" style="font-size:var(--fs-xs);margin-bottom:var(--sp-3);">
        เงินจำนวนนี้จะถูกพักไว้ในระบบกลางอย่างปลอดภัย และผู้ขายจะยังไม่ได้รับเงินจนกว่าคุณจะได้รับสินค้า
      </p>
      <div class="field" data-required="1">
        <label>ยอดเงินข้อเสนอ (บาท) *</label>
        <input class="input num" type="number" name="amount" required min="1" value="<?= (float)$thread['listing_price'] ?>">
        <div class="field-error">กรุณาระบุจำนวนเงิน</div>
      </div>`,
    confirmLabel: 'ยืนยันเปิด Escrow',
    onConfirm: async (ov) => {
      const d = BelugaForm.collect(ov);
      if (!d.amount || d.amount <= 0) {
        BelugaToast.error('ยอดเงินไม่ถูกต้อง');
        return;
      }
      await BelugaAPI.post('/escrow/open', {
        thread_id: THREAD_ID,
        amount: parseFloat(d.amount)
      });
      BelugaToast.success('เปิด Escrow สำเร็จ เงินถูกพักในระบบแล้ว');
      setTimeout(() => location.reload(), 600);
    }
  });
}

function releaseEscrow(escrowId) {
  BelugaPopup.confirm({
    title: 'ยืนยันตรวจรับสินค้า &amp; ปล่อยเงินให้ผู้ขาย?',
    message: 'เมื่อยืนยันแล้ว เงินจะถูกโอนไปยังกระเป๋าของผู้ขายทันที และรายการนี้จะปิดสมบูรณ์',
    danger: true,
    confirmLabel: 'ยืนยันปล่อยเงินทันที',
    onConfirm: async () => {
      await BelugaAPI.post('/escrow/release', { id: escrowId, action: 'release' });
      BelugaToast.success('ปล่อยเงินให้ผู้ขายเรียบร้อยแล้ว ขอบคุณที่ไว้วางใจ Beluga');
      setTimeout(() => location.reload(), 600);
    }
  });
}

setInterval(pollMsgs, 3000);
pollMsgs();
</script>
<?php endif; ?>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
