<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('settings.edit');
$db = Database::i();
$channels = [];
foreach ($db->all("SELECT channel, is_enabled FROM notification_channels WHERE channel IN ('line','whatsapp','facebook','phone')") as $channel) {
  $channels[$channel['channel']] = (bool)$channel['is_enabled'];
}
$channelLabels = ['line' => 'LINE OA / LINE ID', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook Messenger', 'phone' => 'เบอร์โทรศัพท์ / ขอให้โทรกลับ'];
$active = '/admin/integrations';
$title = 'ช่องทางข้อความ';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<div class="mb-4"><h1 style="font-size:var(--fs-2xl);margin:0">ช่องทางข้อความ</h1><p class="muted">ตั้งค่าช่องทางจริงผ่าน HMAC-signed webhook bridge; ไม่แสดงข้อความตัวอย่างหรือข้อมูลจำลอง</p></div>
<div class="glass panel squircle" style="padding:var(--sp-4)">
  <p>Endpoint สำหรับ adapter ของผู้ให้บริการ: <code><?= Security::e(BASE_URL) ?>/api/integrations/inbound</code></p>
  <p class="muted">แต่ละ event ต้องส่ง JSON พร้อม channel, event_id, timestamp (Unix), seller_id, contact, conversation_id และ body พร้อม Header <code>X-Beluga-Signature: sha256=&lt;HMAC-SHA256 ของ raw body&gt;</code> ภายใน 5 นาที</p>
  <div style="overflow-x:auto"><table class="table"><thead><tr><th>ช่องทาง</th><th>สถานะ</th><th>จัดการ</th></tr></thead><tbody>
  <?php foreach ($channelLabels as $code => $label): ?>
    <tr>
      <td><?= Security::e($label) ?></td>
      <td><span class="badge <?= !empty($channels[$code]) ? 'success' : '' ?>"><?= !empty($channels[$code]) ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span></td>
      <td class="row" style="gap:8px">
        <button class="btn btn-sm btn-ghost" onclick="configureChannel('<?= Security::e($code) ?>','<?= !empty($channels[$code]) ? 'disable' : 'enable' ?>')"><?= !empty($channels[$code]) ? 'ปิด' : 'เปิด' ?></button>
        <button class="btn btn-sm btn-primary" onclick="configureChannel('<?= Security::e($code) ?>','rotate')">สร้าง/หมุน Secret</button>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<script>
async function configureChannel(channel, action) {
  if (action === 'disable' && !confirm('ปิดรับข้อความจากช่องทางนี้?')) return;
  try {
    const result = await BelugaAPI.post('/integrations/configure', {channel, action});
    if (result.secret) {
      const secret = result.secret;
      const overlay = document.createElement('div');
      overlay.className = 'glass-soft panel';
      overlay.style.cssText = 'position:fixed;z-index:2000;inset:auto 16px 16px 16px;padding:18px;word-break:break-all';
      const title = document.createElement('strong'); title.textContent = 'คัดลอก Secret นี้ไปตั้งค่าใน adapter ทันที — จะแสดงครั้งนี้ครั้งเดียว';
      const value = document.createElement('code'); value.textContent = secret;
      const close = document.createElement('button'); close.className = 'btn btn-sm btn-primary'; close.textContent = 'รับทราบ'; close.onclick = () => overlay.remove();
      overlay.append(title, document.createElement('br'), value, document.createElement('br'), close);
      document.body.appendChild(overlay);
      await navigator.clipboard?.writeText(secret).catch(() => {});
    }
    BelugaToast.success('อัปเดตช่องทางแล้ว');
    if (!result.secret) location.reload();
  } catch (error) { BelugaToast.error(error.message || 'ตั้งค่าช่องทางไม่สำเร็จ'); }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
