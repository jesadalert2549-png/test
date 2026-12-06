<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('listings.view');
$db = Database::i();
$status = (string)($_GET['status'] ?? 'pending');
$listings = $db->all(
  "SELECT l.*, u.email, c.name_th AS category,
          (SELECT COALESCE(NULLIF(li.thumb_url,''), NULLIF(li.image_url,''), li.file_path)
           FROM listing_images li WHERE li.listing_id=l.id
           ORDER BY li.is_cover DESC, li.sort_order ASC, li.id ASC LIMIT 1) AS cover_path,
          (SELECT COUNT(*) FROM listing_images li WHERE li.listing_id=l.id) AS image_count
   FROM listings l
   JOIN users u ON u.id=l.user_id JOIN categories c ON c.id=l.category_id
   WHERE l.status=? ORDER BY l.created_at ASC LIMIT 100", [$status]);
$categoryIds = array_values(array_unique(array_map(static fn(array $listing): int => (int)$listing['category_id'], $listings)));
$attributeLabels = [];
if ($categoryIds) {
  $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
  foreach ($db->all(
    "SELECT category_id, attr_key, attr_label FROM category_attributes WHERE category_id IN ($placeholders)",
    $categoryIds
  ) as $attribute) {
    $attributeLabels[(int)$attribute['category_id']][(string)$attribute['attr_key']] = (string)$attribute['attr_label'];
  }
}
$active = '/admin/listings';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>ตรวจประกาศ</h1>
<div class="row mt-4">
  <?php foreach (['pending', 'active', 'rejected', 'expired', 'sold'] as $s): ?>
    <a class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-ghost' ?>" href="?status=<?= $s ?>"><?= $s ?></a>
  <?php endforeach; ?>
</div>
<div class="glass panel mt-4" style="overflow-x:auto">
  <table class="table">
    <tr><th>ประกาศ</th><th>หมวด / สถานะ</th><th>ราคา</th><th>สเปก</th><th>เจ้าของ / ช่องทางติดต่อ</th><th>ผู้ลง (บัญชี)</th><th>Boost</th><th></th></tr>
    <?php foreach ($listings as $l): ?>
      <?php
      $coverPath = str_replace('\\', '/', (string)($l['cover_path'] ?? ''));
      $coverUrl = preg_match('#^https?://#i', $coverPath)
        ? $coverPath
        : (strpos(ltrim($coverPath, '/'), 'uploads/') === 0 ? BASE_URL . '/' . ltrim($coverPath, '/') : '');
      $attributes = json_decode((string)$l['attrs_json'], true);
      $attributes = is_array($attributes) ? $attributes : [];
      $displaySpecs = [];
      foreach ($attributes as $key => $value) {
        if ($value === null || $value === '' || $value === []) continue;
        if (is_array($value)) {
          $value = implode(', ', array_map('strval', array_filter($value, 'is_scalar')));
          if ($value === '') continue;
        }
        if (!is_scalar($value)) continue;
        $displaySpecs[] = [
          'label' => $attributeLabels[(int)$l['category_id']][$key] ?? (string)$key,
          'value' => (string)$value,
        ];
      }
      ?>
      <tr>
        <td>
          <?php if ($coverUrl !== ''): ?>
            <img src="<?= Security::e($coverUrl) ?>" alt="" loading="lazy" style="width:76px;height:56px;object-fit:cover;border-radius:12px;border:1px solid var(--border);">
          <?php else: ?>
            <div class="muted" style="width:76px;height:56px;display:grid;place-items:center;border:1px solid var(--border);border-radius:12px;">ไม่มีรูป</div>
          <?php endif; ?>
          <strong><a href="<?= BASE_URL ?>/listing/<?= (int)$l['id'] ?>" target="_blank" rel="noopener"><?= Security::e($l['title']) ?></a></strong>
          <div class="muted">#<?= (int)$l['id'] ?> · <?= number_format((int)$l['image_count']) ?> รูป</div>
        </td>
        <td><?= Security::e($l['category']) ?><div class="muted"><?= Security::e($l['status']) ?></div></td>
        <td class="price">฿<?= number_format((float)$l['price'], 0) ?></td>
        <td>
          <?php foreach (array_slice($displaySpecs, 0, 5) as $spec): ?>
            <div><span class="muted"><?= Security::e($spec['label']) ?>:</span> <?= Security::e($spec['value']) ?></div>
          <?php endforeach; ?>
          <?php if (!$displaySpecs): ?><span class="muted">ไม่มีสเปกที่บันทึก</span><?php endif; ?>
        </td>
        <td>
          <div style="font-weight:600;"><?= Security::e($l['owner_name'] ?: '-') ?></div>
          <div class="muted" style="font-size:12px;"><?= Security::e($l['owner_contact'] ?: '-') ?></div>
        </td>
        <td class="muted"><?= Security::e($l['email']) ?></td>
        <td>
          <?php if (!empty($l['boosted_at'])): ?>
            <span class="badge">Boost #<?= number_format((int)$l['boost_count']) ?></span>
            <div class="muted"><?= Security::e($l['boosted_at']) ?></div>
          <?php else: ?>
            <span class="muted">ยังไม่เคย Boost</span>
          <?php endif; ?>
        </td>
        <td class="row" style="justify-content:flex-end">
          <?php if (RBAC::can('listings.moderate') && $status === 'pending'): ?>
            <button class="btn btn-sm btn-primary" data-listing-id="<?= (int)$l['id'] ?>" data-decision="approve" data-title="<?= Security::e($l['title']) ?>">อนุมัติ</button>
            <button class="btn btn-sm btn-danger" data-listing-id="<?= (int)$l['id'] ?>" data-decision="reject" data-title="<?= Security::e($l['title']) ?>">ปฏิเสธ</button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if (!$listings): ?>
      <tr><td colspan="8" class="muted">ไม่มีประกาศในสถานะนี้</td></tr>
    <?php endif; ?>
  </table>
</div>
<script>
async function decide(id, decision, title) {
  BelugaPopup.confirm({
    title: (decision === 'approve' ? 'อนุมัติ' : 'ปฏิเสธ') + 'ประกาศ "' + title + '"',
    danger: decision === 'reject',
    requireReason: decision === 'reject',
    confirmLabel: decision === 'approve' ? 'อนุมัติประกาศ' : 'ปฏิเสธประกาศ',
    onConfirm: async (reason) => {
      await BelugaAPI.post('/listings/moderate', { id, decision, reason });
      BelugaToast.success('บันทึกผลตรวจเรียบร้อย'); setTimeout(() => location.reload(), 500);
    },
  });
}
document.querySelectorAll('[data-listing-id][data-decision]').forEach(button => {
  button.addEventListener('click', () => decide(
    Number(button.dataset.listingId),
    button.dataset.decision,
    button.dataset.title || ''
  ));
});
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
