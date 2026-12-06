<?php
use Beluga\Core\{Database, Security, Auth};
$db = Database::i();
$embedded = (string)($_GET['embed'] ?? '') === '1';

// Synchronized directly with Admin Package Control: Only active and non-archived packages
$packages = $db->all(
  "SELECT * FROM packages 
   WHERE is_active = 1 AND is_archived = 0 
   ORDER BY sort_order, price ASC"
);

$title = 'เลือกแพ็กเกจสมาชิกและโควตาลงประกาศ — Beluga.com';
$bodyClass = $embedded ? 'dashboard-embed' : '';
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
      แพ็กเกจสมาชิกและระบบส่งเสริมการขายซิงก์เรียลไทม์จากหลังบ้าน 100%
    </div>
    <div class="row" style="gap:var(--sp-2)">
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/dashboard">แดชบอร์ด</a>
      <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">← หน้าแรก</a>
    </div>
  </div>
</header>
<?php endif; ?>

<main class="<?= !$embedded ? 'marketplace-main' : '' ?>" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <div style="text-align:center;max-width:700px;margin:0 auto var(--sp-6);">
    <h1 style="font-size:var(--fs-3xl);font-weight:800;letter-spacing:-.02em;margin-bottom:var(--sp-2);">
      เลือกแพ็กเกจที่ตอบโจทย์อาณาจักรธุรกิจของคุณ
    </h1>
    <p class="muted" style="font-size:var(--fs-md);line-height:1.6;">
      แพ็กเกจที่แสดงตรงกับระบบหลังบ้านแบบเรียลไทม์ (เมื่อแอดมินปิดการขายจะถูกปลดออกจากหน้านี้ทันที)
    </p>
  </div>

  <!-- Package Tier Comparison Grid -->
  <div class="card-grid mb-8" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:var(--sp-5);">
    <?php foreach ($packages as $p): 
      $features = json_decode((string)$p['features_json'], true) ?: [];
      if ($embedded) {
        $features = array_values(array_filter($features, static function ($feature): bool {
          return stripos((string)$feature, 'escrow') === false;
        }));
      }
      $description = (string)($p['description'] ?? '');
      if ($embedded && stripos($description, 'escrow') !== false) $description = '';
      $isFeatured = !empty($p['highlight_color']) || (float)$p['price'] > 500;
    ?>
      <div class="card squircle glass" style="cursor:default;display:flex;flex-direction:column;justify-content:space-between;padding:var(--sp-5);<?= $p['highlight_color'] ? 'border-top:5px solid ' . Security::e($p['highlight_color']) : '' ?>;<?= $isFeatured ? 'box-shadow:var(--sh-3);transform:scale(1.02);' : '' ?>">
        <div>
          <div class="row spread mb-2">
            <strong style="font-size:var(--fs-lg);"><?= Security::e($p['name_th']) ?></strong>
            <span class="badge info"><?= Security::e($p['name_en']) ?></span>
          </div>

          <?php if ($description !== '' || !$embedded): ?>
            <p class="muted" style="font-size:var(--fs-xs);min-height:36px;margin-bottom:var(--sp-3);">
              <?= Security::e($description ?: 'โควตาลงประกาศและสิทธิ์พิเศษสำหรับผู้ขายระดับพรีเมียม') ?>
            </p>
          <?php endif; ?>

          <div style="border-top:1px solid var(--c-line);border-bottom:1px solid var(--c-line);padding:var(--sp-3) 0;margin-bottom:var(--sp-4);">
            <div class="price" style="font-size:var(--fs-3xl);font-weight:800;color:var(--c-primary);">
              ฿<?= number_format((float)$p['price'], 0) ?>
            </div>
            <div class="muted" style="font-size:var(--fs-xs);margin-top:2px;">
              ใช้งานได้ <strong><?= (int)$p['duration_days'] ?></strong> วัน • ไม่มีค่าธรรมเนียมแอบแฝง
            </div>
          </div>

          <!-- Feature Bullets -->
          <ul style="list-style:none;padding:0;margin:0 0 var(--sp-4);font-size:var(--fs-sm);line-height:1.9;">
            <li class="row" style="gap:8px;">
              <span style="color:var(--c-success);font-weight:bold;">✓</span>
              <span>โควตาลงประกาศ: <strong><?= (int)$p['max_listings'] ?></strong> รายการ</span>
            </li>
            <li class="row" style="gap:8px;">
              <span style="color:var(--c-success);font-weight:bold;">✓</span>
              <span>รูปภาพต่อประกาศ: <strong><?= (int)$p['max_images_per_listing'] ?></strong> รูป</span>
            </li>
            <li class="row" style="gap:8px;">
              <span style="color:var(--c-success);font-weight:bold;">✓</span>
              <span>ระบบตรวจสอบสลิปอัตโนมัติ รวดเร็ว 24 ชม.</span>
            </li>
            <?php foreach ($features as $f): ?>
              <li class="row" style="gap:8px;">
                <span style="color:var(--c-primary);font-weight:bold;">✓</span>
                <span><?= Security::e($f) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div>
          <a href="<?= BASE_URL ?>/packages/checkout?package_id=<?= (int)$p['id'] ?><?= $embedded ? '&amp;embed=1' : '' ?>" class="btn <?= $isFeatured ? 'btn-seller' : 'btn-primary' ?> btn-block" style="padding:11px 0;font-size:var(--fs-sm);text-align:center;">
            เลือกแพ็กเกจนี้ → ไปหน้าสรุปคำสั่งซื้อ
          </a>
        </div>
      </div>
    <?php endforeach; if (!$packages): ?>
      <div class="glass panel squircle" style="grid-column:1/-1;text-align:center;padding:var(--sp-8);">
        <p class="muted">ขณะนี้ยังไม่มีแพ็กเกจที่เปิดจำหน่ายจากระบบหลังบ้าน</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Trust Features Table -->
  <?php if (!$embedded): ?>
  <div class="glass panel squircle" style="padding:var(--sp-6);">
    <h3 style="font-size:var(--fs-md);font-weight:700;margin-bottom:var(--sp-3);text-align:center;">
      ทำไมผู้ขายมืออาชีพจึงไว้วางใจ Beluga Empire
    </h3>
    <div class="bento-grid" style="text-align:center;">
      <div class="bento-col-4">
        <div style="font-size:2rem;margin-bottom:6px;">🛡️</div>
        <strong>ปลอดภัย โปร่งใส 100%</strong>
        <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;">ระบบยืนยันตัวตนผู้ขาย ตรวจสอบได้ทุกขั้นตอน</p>
      </div>
      <div class="bento-col-4">
        <div style="font-size:2rem;margin-bottom:6px;">⚡</div>
        <strong>อนุมัติรวดเร็วผ่าน Server</strong>
        <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;">มีระบบตรวจสลิปและเลขอ้างอิงธนาคารแบบ Idempotency ปลอดภัยสูง</p>
      </div>
      <div class="bento-col-4">
        <div style="font-size:2rem;margin-bottom:6px;">📈</div>
        <strong>แดชบอร์ดสถิติครบถ้วน</strong>
        <p class="muted" style="font-size:var(--fs-xs);margin:4px 0 0;">วิเคราะห์ยอดวิว ยอดนัดชม และสถานะปิดการขายได้ทันที</p>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
