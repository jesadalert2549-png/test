<?php $title = '403 — ไม่มีสิทธิ์'; include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div style="display:grid;place-items:center;min-height:100vh;text-align:center">
  <div>
    <h1 style="font-size:var(--fs-hero)">403</h1>
    <p class="muted">คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (ตรวจสิทธิ์ฝั่ง Server)</p>
    <a class="btn btn-primary mt-4" href="<?= BASE_URL ?>/admin">กลับ Admin Center</a>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
