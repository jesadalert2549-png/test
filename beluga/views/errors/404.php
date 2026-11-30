<?php $title = '404 — ไม่พบหน้า'; include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div style="display:grid;place-items:center;min-height:100vh;text-align:center">
  <div>
    <h1 style="font-size:var(--fs-hero)">404</h1>
    <p class="muted">ไม่พบหน้าที่คุณค้นหา</p>
    <a class="btn btn-primary mt-4" href="<?= BASE_URL ?>/">กลับหน้าแรก</a>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
