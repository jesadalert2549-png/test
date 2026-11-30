<?php $title = 'เกิดข้อผิดพลาด'; include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div style="display:grid;place-items:center;min-height:100vh;text-align:center">
  <div>
    <h1 style="font-size:var(--fs-hero)">เกิดข้อผิดพลาด</h1>
    <p class="muted">ระบบบันทึกเหตุการณ์ไว้ใน log แล้ว — ทีมงานจะแก้ไขโดยเร็ว</p>
    <a class="btn btn-primary mt-4" href="<?= BASE_URL ?>/">กลับหน้าแรก</a>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
