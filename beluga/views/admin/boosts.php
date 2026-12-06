<?php
use Beluga\Core\{Database, Security};

$db = Database::i();
$boosts = $db->all(
  "SELECT l.id, l.title, l.price, l.status, l.boosted_at, l.boost_count,
          c.name_th AS category_name, u.first_name, u.last_name
   FROM listings l
   JOIN categories c ON c.id=l.category_id
   JOIN users u ON u.id=l.user_id
   WHERE l.boosted_at IS NOT NULL OR l.boost_count > 0
   ORDER BY l.boosted_at DESC, l.id DESC
   LIMIT 200"
);
$active = '/admin/boosts';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>สถานะ Boost ประกาศ</h1>
<p class="muted">รายการนี้แสดงเฉพาะข้อมูล Boost ที่บันทึกใน listings จริง ไม่มีข้อมูลตัวอย่าง</p>

<div class="card mt-4" style="overflow-x:auto;">
  <table class="data-table">
    <thead>
      <tr>
        <th>ประกาศ</th>
        <th>หมวดหมู่</th>
        <th>ผู้ขาย</th>
        <th>ราคา</th>
        <th>สถานะ</th>
        <th>จำนวน Boost</th>
        <th>Boost ล่าสุด</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($boosts as $listing): ?>
        <tr>
          <td>
            <a href="<?= BASE_URL ?>/listing/<?= (int)$listing['id'] ?>" target="_blank" rel="noopener">
              <?= Security::e($listing['title']) ?>
            </a>
            <div class="muted">#<?= (int)$listing['id'] ?></div>
          </td>
          <td><?= Security::e($listing['category_name']) ?></td>
          <td><?= Security::e(trim($listing['first_name'] . ' ' . $listing['last_name'])) ?></td>
          <td class="price"><?= number_format((float)$listing['price'], 2) ?> ฿</td>
          <td><span class="badge"><?= Security::e($listing['status']) ?></span></td>
          <td class="price"><?= number_format((int)$listing['boost_count']) ?></td>
          <td><?= $listing['boosted_at'] ? Security::e($listing['boosted_at']) : 'ยังไม่มีเวลาบันทึก' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$boosts): ?>
        <tr><td colspan="7" class="muted">ยังไม่มีประกาศที่ถูก Boost</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
