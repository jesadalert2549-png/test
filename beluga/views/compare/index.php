<?php
use Beluga\Core\Security;
$title = 'เปรียบเทียบประกาศ — Beluga.com';
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<?php include BELUGA_ROOT . '/views/layouts/marketplace-nav.php'; ?>
<main class="marketplace-main" style="max-width:1280px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <section class="glass panel squircle" style="padding:var(--sp-5);">
    <div class="row spread mb-4">
      <div>
        <h2 style="margin:0;font-size:var(--fs-xl);">เปรียบเทียบข้อมูลจากประกาศจริง</h2>
        <p class="muted" style="margin:4px 0 0;">รายการและสเปกจะแสดงตามข้อมูลที่ผู้ขายระบุไว้</p>
      </div>
      <button type="button" class="btn btn-ghost" data-compare-clear>ล้างรายการเปรียบเทียบ</button>
    </div>
    <div data-compare-matrix aria-live="polite">
      <p class="muted">กำลังโหลดรายการเปรียบเทียบ…</p>
    </div>
  </section>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
