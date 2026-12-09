<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('media.manage');

$db = Database::i();
$assets = $db->all("SELECT * FROM site_assets ORDER BY asset_key");
$assetMap = array_column($assets, null, 'asset_key');
$active = '/admin/media';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';

$baseMediaItems = [
  'site_logo' => ['title' => 'โลโก้เว็บไซต์', 'hint' => 'แนะนำ PNG/WebP ขนาด 400×120px', 'accept' => 'image/jpeg,image/png,image/webp'],
  'site_favicon' => ['title' => 'Favicon', 'hint' => 'แนะนำ PNG/WebP ขนาด 64×64px', 'accept' => 'image/jpeg,image/png,image/webp,image/x-icon'],
  'homepage_hero' => ['title' => 'ภาพ Hero หน้าหลัก', 'hint' => 'แนะนำ 1600×900px หรือวิดีโอลูป MP4/WebM', 'accept' => 'image/jpeg,image/png,image/webp,video/mp4,video/webm'],
  'homepage_banner' => ['title' => 'แบนเนอร์หน้าหลัก', 'hint' => 'แนะนำ 1600×400px หรือวิดีโอลูป MP4/WebM', 'accept' => 'image/jpeg,image/png,image/webp,video/mp4,video/webm'],
  'seller_banner' => ['title' => 'แบนเนอร์ผู้ขาย', 'hint' => 'แนะนำ 1200×360px', 'accept' => 'image/jpeg,image/png,image/webp'],
];

$allCats = $db->all("SELECT code, name_th, icon FROM categories WHERE is_enabled=1 ORDER BY sort_order, id");
foreach ($allCats as $catItem) {
  $baseMediaItems['category_' . $catItem['code']] = [
    'title' => (!empty($catItem['icon']) ? $catItem['icon'] . ' ' : '') . 'หมวดหมู่: ' . $catItem['name_th'],
    'hint' => 'รองรับรูปภาพ 1200×800px หรือไฟล์วิดีโอลูป MP4/WebM (ขนาดไม่เกิน 50MB) เพื่อเพิ่มมิติภาพเคลื่อนไหว',
    'accept' => 'image/jpeg,image/png,image/webp,video/mp4,video/webm',
  ];
}
$mediaItems = $baseMediaItems;
?>
<div class="row spread mb-4">
  <div>
    <h1>Media Manager</h1>
    <p class="muted">อัปโหลดและจัดการรูปโลโก้ แบนเนอร์ ภาพ และวิดีโอลูปประจำหมวดหมู่อาณาจักร</p>
  </div>
  <a href="<?= BASE_URL ?>/" target="_blank" class="btn btn-ghost btn-sm">ดูหน้าเว็บไซต์</a>
</div>

<div class="card-grid">
  <?php foreach ($mediaItems as $key => $item):
    $asset = $assetMap[$key] ?? null;
    $isAssetVideo = $asset && preg_match('/\.(mp4|webm|mov)$/i', (string)$asset['file_path']);
  ?>
    <div class="card" style="cursor:default">
      <div class="row spread mb-3">
        <strong><?= Security::e($item['title']) ?></strong>
        <?php if ($isAssetVideo): ?>
          <span class="badge" style="background:#0284c7;color:#fff;">▶ วิดีโอลูป Video</span>
        <?php else: ?>
          <span class="badge <?= $asset ? 'success' : '' ?>"><?= $asset ? 'มีไฟล์แล้ว' : 'ยังไม่มีไฟล์' ?></span>
        <?php endif; ?>
      </div>
      <div class="media-preview" style="height:150px;border-radius:16px;border:1px solid var(--c-line);background:#0f172a;display:grid;place-items:center;overflow:hidden;margin-bottom:12px;position:relative;">
        <?php if ($isAssetVideo): ?>
          <video src="<?= BASE_URL ?>/<?= Security::e($asset['file_path']) ?>" autoplay loop muted playsinline style="width:100%;height:100%;object-fit:cover;"></video>
        <?php elseif ($asset): ?>
          <img src="<?= BASE_URL ?>/<?= Security::e($asset['thumb_path'] ?: $asset['file_path']) ?>" alt="<?= Security::e($asset['alt_text']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <span class="muted" style="font-size:var(--fs-sm);color:#94a3b8;">ยังไม่อัปโหลด</span>
        <?php endif; ?>
      </div>
      <p class="muted" style="font-size:var(--fs-xs);margin:0 0 10px"><?= Security::e($item['hint']) ?></p>
      <input type="file" id="media_<?= Security::e($key) ?>" accept="<?= Security::e($item['accept'] ?? 'image/*,video/mp4,video/webm') ?>" hidden>
      <div class="row">
        <button class="btn btn-sm btn-primary" type="button" onclick="document.getElementById('media_<?= Security::e($key) ?>').click()">
          <?= $asset ? 'เปลี่ยนไฟล์ (รูป/วิดีโอ)' : 'อัปโหลดไฟล์ (รูป/วิดีโอ)' ?>
        </button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.querySelectorAll('input[type=file][id^="media_"]').forEach(input => {
  input.addEventListener('change', async () => {
    if (!input.files.length) return;
    const assetKey = input.id.replace('media_', '');
    const fd = new FormData();
    fd.append('asset_key', assetKey);
    fd.append('alt_text', assetKey.replaceAll('_', ' '));
    fd.append('file', input.files[0]);
    try {
      const res = await fetch(BELUGA_BASE + '/api/media/admin-upload', {
        method: 'POST',
        headers: {
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: fd,
      });
      const data = await res.json();
      if (!res.ok || data.ok === false) throw new Error(data.error || 'อัปโหลดไม่สำเร็จ');
      BelugaToast.success('อัปโหลดสื่อเรียบร้อย');
      setTimeout(() => location.reload(), 500);
    } catch (err) {
      BelugaToast.error(err.message);
    }
  });
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
